"""LearnPro LMS views (representative).

One view per demo feature, with role checks: students learn, instructors
teach (dashboard, builder, roster, grades, attendance), admins run the
platform (reports, coupons, announcements).
"""
import csv
from functools import wraps

from django.contrib import messages
from django.contrib.auth.decorators import login_required
from django.db.models import Avg, Count, Q, Sum
from django.db.models.functions import TruncMonth
from django.http import HttpResponse, JsonResponse
from django.shortcuts import get_object_or_404, redirect, render
from django.utils import timezone
from django.views.decorators.http import require_POST

from . import forms, models


def role_required(*roles):
    """Allow only the given profile roles (admin always passes)."""
    def decorator(view):
        @wraps(view)
        @login_required
        def wrapper(request, *args, **kwargs):
            profile = getattr(request.user, "profile", None)
            if not profile or (profile.role not in roles and not profile.is_admin):
                messages.error(request, "That area is for " + " / ".join(roles) + " accounts.")
                return redirect("catalogue")
            return view(request, *args, **kwargs)
        return wrapper
    return decorator


instructor_only = role_required("instructor")
admin_only = role_required("admin")


# 1 — Catalogue: search / filter / sort ------------------------------------
def catalogue(request):
    courses = (models.Course.objects.filter(published=True)
               .select_related("instructor")
               .annotate(learners=Count("enrolments", distinct=True),
                         rating=Avg("reviews__stars")))
    q = request.GET.get("q", "").strip()
    if q:
        courses = courses.filter(Q(title__icontains=q) | Q(category__icontains=q)
                                 | Q(instructor__first_name__icontains=q))
    if request.GET.get("category"):
        courses = courses.filter(category=request.GET["category"])
    if request.GET.get("level"):
        courses = courses.filter(level=request.GET["level"])
    sort = {"rating": "-rating", "low": "price", "high": "-price",
            "title": "title"}.get(request.GET.get("sort"), "-learners")
    courses = courses.order_by(sort)
    enrolled = wishlist = set()
    if request.user.is_authenticated:
        enrolled = set(request.user.enrolments.values_list("course_id", flat=True))
        wishlist = set(request.user.wishlist.values_list("course_id", flat=True))
    return render(request, "lms/catalogue.html", {
        "courses": courses, "enrolled": enrolled, "wishlist": wishlist,
        "categories": models.Course.objects.values_list("category", flat=True).distinct()})


# 2 — Course detail with curriculum ----------------------------------------
def course_detail(request, slug):
    course = get_object_or_404(
        models.Course.objects.prefetch_related("modules__lessons", "reviews"),
        slug=slug, published=True)
    enrolled = (request.user.is_authenticated and
                course.enrolments.filter(student=request.user).exists())
    return render(request, "lms/course_detail.html",
                  {"course": course, "enrolled": enrolled})


# 3 + 17 + 18 — Enrolment checkout with coupon, invoice, notification -----
@login_required
@require_POST
def enrol(request, slug):
    course = get_object_or_404(models.Course, slug=slug, published=True)
    if course.enrolments.filter(student=request.user).exists():
        messages.info(request, "You are already enrolled.")
        return redirect("learn", slug=slug)
    coupon = None
    code = request.POST.get("coupon", "").strip().upper()
    if code:
        coupon = models.Coupon.objects.filter(code=code).first()
        if not coupon or not coupon.is_valid():
            messages.error(request, "That coupon is not valid or has expired.")
            return redirect("course-detail", slug=slug)
    total = course.price - (coupon.discount_for(course.price) if coupon else 0)
    # A real build charges `total` via a gateway here, then marks paid.
    invoice = models.Invoice.objects.create(
        student=request.user, course=course, amount=total, coupon=coupon)
    invoice.mark_paid()
    if coupon:
        coupon.uses += 1
        coupon.save(update_fields=["uses"])
    models.Enrolment.objects.create(student=request.user, course=course)
    models.Notification.push(
        request.user,
        f"Enrolled in “{course.title}”. Invoice {invoice.number} is paid.",
        course.get_absolute_url())
    messages.success(request, f"Enrolled in {course.title} — invoice {invoice.number}.")
    return redirect("learn", slug=slug)


# 4 — Lesson player with progress ------------------------------------------
@login_required
def learn(request, slug):
    course = get_object_or_404(models.Course, slug=slug)
    if not course.enrolments.filter(student=request.user).exists():
        return redirect("course-detail", slug=slug)
    lessons = models.Lesson.objects.filter(module__course=course).select_related("module")
    current = lessons.filter(id=request.GET.get("lesson")).first() or lessons.first()
    done_ids = set(request.user.lesson_progress
                   .filter(lesson__in=lessons, completed=True)
                   .values_list("lesson_id", flat=True))
    done, total, pct = course.progress_for(request.user)
    return render(request, "lms/learn.html", {
        "course": course, "lessons": lessons, "current": current,
        "done_ids": done_ids, "done": done, "total": total, "pct": pct})


@login_required
@require_POST
def complete_lesson(request, lesson_id):
    lesson = get_object_or_404(models.Lesson, id=lesson_id)
    progress, _ = models.LessonProgress.objects.get_or_create(
        user=request.user, lesson=lesson)
    progress.completed = not progress.completed
    progress.watched_seconds = int(request.POST.get("watched", 0) or 0)
    progress.save()
    course = lesson.module.course
    if course.progress_for(request.user)[2] == 100:
        models.Notification.push(
            request.user, f"🏆 You completed “{course.title}” — certificate ready.",
            "/certificates/")
    return JsonResponse({"completed": progress.completed,
                         "pct": course.progress_for(request.user)[2]})


# 5 — Auto-graded quiz ------------------------------------------------------
@login_required
def quiz(request, quiz_id):
    quiz_obj = get_object_or_404(
        models.Quiz.objects.prefetch_related("questions"), id=quiz_id)
    result = None
    if request.method == "POST":
        answers = {str(q.id): request.POST.get(f"q{q.id}", -1)
                   for q in quiz_obj.questions.all()}
        attempt = models.QuizAttempt.objects.create(
            quiz=quiz_obj, student=request.user, answers=answers)
        attempt.grade()
        result = attempt
        models.Notification.push(
            request.user,
            f"Quiz graded instantly: {attempt.score}/{attempt.total} on {quiz_obj.title}.")
    return render(request, "lms/quiz.html", {"quiz": quiz_obj, "result": result})


# 6 — Assignments: submit + grade ------------------------------------------
@login_required
def assignments(request):
    if request.method == "POST" and request.POST.get("action") == "submit":
        form = forms.SubmissionForm(request.POST)
        if form.is_valid():
            sub = form.save(commit=False)
            sub.student = request.user
            sub.save()
            messages.success(request, "Assignment submitted — now in the grading queue.")
            return redirect("assignments")
    return render(request, "lms/assignments.html", {
        "assignments": models.Assignment.objects.select_related("course"),
        "form": forms.SubmissionForm(),
        "queue": models.Submission.objects.select_related("assignment", "student")
                       .order_by("grade", "-submitted_at")})


@instructor_only
@require_POST
def grade_submission(request, submission_id):
    sub = get_object_or_404(models.Submission, id=submission_id)
    form = forms.GradeForm(request.POST, instance=sub)
    if form.is_valid():
        sub = form.save(commit=False)
        sub.graded_at = timezone.now()
        sub.save()
        models.Notification.push(
            sub.student,
            f"Assignment “{sub.assignment.title}” graded {sub.grade}/100.")
        messages.success(request, f"Grade saved for {sub.student}.")
    else:
        messages.error(request, "Enter a mark between 0 and 100.")
    return redirect("assignments")


# 7 — Certificates ----------------------------------------------------------
@login_required
def certificates(request):
    if request.method == "POST":  # claim
        course = get_object_or_404(models.Course, id=request.POST.get("course"))
        if course.progress_for(request.user)[2] == 100:
            cert, created = models.Certificate.objects.get_or_create(
                student=request.user, course=course)
            if created:
                models.Notification.push(
                    request.user, f"🏆 Certificate issued for “{course.title}”.")
            messages.success(request, f"Certificate {cert.code} ready.")
        else:
            messages.error(request, "Finish every lesson to unlock this certificate.")
        return redirect("certificates")
    enrolled = models.Course.objects.filter(enrolments__student=request.user)
    rows = [(c, c.progress_for(request.user)) for c in enrolled]
    return render(request, "lms/certificates.html", {
        "certificates": request.user.certificates.select_related("course"),
        "progress_rows": rows})


@login_required
def download_certificate(request, code):
    cert = get_object_or_404(models.Certificate, code=code, student=request.user)
    body = (f"LEARNPRO LMS — CERTIFICATE OF COMPLETION (concept-build demo)\n\n"
            f"This certifies that {request.user.get_full_name() or request.user}\n"
            f"has successfully completed: {cert.course.title}\n"
            f"Issued: {cert.issued_at:%Y-%m-%d}\nVerification code: {cert.code}\n")
    response = HttpResponse(body, content_type="text/plain")
    response["Content-Disposition"] = 'attachment; filename="learnpro-certificate.txt"'
    return response


# 8 — Discussion forum ------------------------------------------------------
@login_required
def forum(request):
    if request.method == "POST":
        form = forms.ThreadForm(request.POST)
        if form.is_valid():
            thread = form.save(commit=False)
            thread.author = request.user
            thread.save()
            return redirect("forum")
    return render(request, "lms/forum.html", {
        "threads": models.ForumThread.objects.select_related("author")
                           .prefetch_related("replies__author", "likes"),
        "form": forms.ThreadForm()})


@login_required
@require_POST
def forum_reply(request, thread_id):
    thread = get_object_or_404(models.ForumThread, id=thread_id)
    form = forms.ReplyForm(request.POST)
    if form.is_valid():
        reply = form.save(commit=False)
        reply.thread, reply.author = thread, request.user
        reply.save()
    return redirect("forum")


@login_required
@require_POST
def forum_like(request, thread_id):
    thread = get_object_or_404(models.ForumThread, id=thread_id)
    if thread.likes.filter(id=request.user.id).exists():
        thread.likes.remove(request.user)
    else:
        thread.likes.add(request.user)
    return JsonResponse({"likes": thread.likes.count()})


# 9 — Live classes ----------------------------------------------------------
@login_required
def live_classes(request):
    if request.method == "POST":  # instructor schedules a session
        if not request.user.profile.is_instructor:
            messages.error(request, "Only instructors can schedule live classes.")
            return redirect("live-classes")
        form = forms.LiveClassForm(request.POST)
        if form.is_valid():
            session = form.save(commit=False)
            session.host = request.user
            session.save()
            messages.success(request, "Live class published to the schedule.")
            return redirect("live-classes")
    return render(request, "lms/live_classes.html", {
        "sessions": models.LiveClass.objects.filter(starts_at__gte=timezone.now())
                            .select_related("course", "host").prefetch_related("rsvps"),
        "form": forms.LiveClassForm()})


@login_required
@require_POST
def live_rsvp(request, session_id):
    session = get_object_or_404(models.LiveClass, id=session_id)
    if session.rsvps.filter(id=request.user.id).exists():
        session.rsvps.remove(request.user)
        reserved = False
    elif session.seats_left:
        session.rsvps.add(request.user)
        reserved = True
        models.Notification.push(
            request.user, f"Seat reserved for live class “{session.title}”.")
    else:
        messages.error(request, "That session is full.")
        return redirect("live-classes")
    messages.success(request, "Seat reserved." if reserved else "RSVP cancelled.")
    return redirect("live-classes")


# 10 — Instructor dashboard -------------------------------------------------
@instructor_only
def instructor_dashboard(request):
    courses = models.Course.objects.filter(instructor=request.user)
    return render(request, "lms/instructor_dashboard.html", {
        "courses": courses.annotate(learners=Count("enrolments", distinct=True))
                          .order_by("-learners"),
        "total_learners": models.Enrolment.objects.filter(course__in=courses).count(),
        "revenue": models.Invoice.objects.filter(
            course__in=courses, status=models.Invoice.Status.PAID)
            .aggregate(v=Sum("amount"))["v"] or 0,
        "to_grade": models.Submission.objects.filter(
            assignment__course__in=courses, grade__isnull=True).count(),
        "recent": models.Enrolment.objects.filter(course__in=courses)
                          .select_related("student", "course")[:5]})


# 11 — Course builder -------------------------------------------------------
@instructor_only
def course_builder(request):
    if request.method == "POST":
        form = forms.LessonForm(request.POST)
        if form.is_valid() and form.cleaned_data["module"].course.instructor == request.user:
            lesson = form.save()
            course = lesson.module.course
            for enrolment in course.enrolments.select_related("student"):
                models.Notification.push(
                    enrolment.student,
                    f"New lesson “{lesson.title}” added to {course.title}.")
            messages.success(request, "Lesson added — live in the curriculum and player.")
            return redirect("course-builder")
        messages.error(request, "Check the lesson details (your own courses only).")
    return render(request, "lms/course_builder.html", {
        "form": forms.LessonForm(),
        "courses": models.Course.objects.filter(instructor=request.user)
                           .prefetch_related("modules__lessons")})


# 12 — Student roster -------------------------------------------------------
@instructor_only
def roster(request):
    students = (models.Enrolment.objects
                .filter(course__instructor=request.user)
                .select_related("student", "course"))
    q = request.GET.get("q", "").strip()
    if q:
        students = students.filter(student__first_name__icontains=q)
    if request.GET.get("course"):
        students = students.filter(course_id=request.GET["course"])
    rows = [(e, e.course.progress_for(e.student)) for e in students]
    return render(request, "lms/roster.html", {"rows": rows})


# 13 — Grades book ----------------------------------------------------------
@instructor_only
def grades_book(request):
    if request.method == "POST":  # inline mark edit
        sub = get_object_or_404(models.Submission, id=request.POST.get("submission"))
        form = forms.GradeForm(request.POST, instance=sub)
        if form.is_valid():
            form.save()
            messages.success(request, f"Grade updated for {sub.student}.")
        return redirect("grades-book")
    submissions = (models.Submission.objects
                   .filter(assignment__course__instructor=request.user)
                   .select_related("student", "assignment"))
    attempts = (models.QuizAttempt.objects
                .filter(quiz__course__instructor=request.user)
                .select_related("student", "quiz"))
    return render(request, "lms/grades_book.html", {
        "submissions": submissions, "attempts": attempts,
        "quiz_avg": attempts.aggregate(v=Avg("score"))["v"],
        "assignment_avg": submissions.filter(grade__isnull=False)
                                     .aggregate(v=Avg("grade"))["v"]})


# 14 — Attendance -----------------------------------------------------------
@instructor_only
def attendance(request):
    date = request.GET.get("date") or timezone.localdate().isoformat()
    enrolments = (models.Enrolment.objects
                  .filter(course__instructor=request.user)
                  .select_related("student", "course"))
    if request.method == "POST":
        for e in enrolments:
            mark = request.POST.get(f"mark-{e.id}")
            if mark in models.Attendance.Mark.values:
                models.Attendance.objects.update_or_create(
                    student=e.student, course=e.course, date=date,
                    defaults={"mark": mark})
        messages.success(request, f"Attendance saved for {date}.")
        return redirect(f"/attendance/?date={date}")
    marks = {(a.student_id, a.course_id): a.mark
             for a in models.Attendance.objects.filter(date=date)}
    rows = [(e, marks.get((e.student_id, e.course_id), "Present")) for e in enrolments]
    present = sum(1 for _, m in rows if m in ("Present", "Late"))
    rate = round(present * 100 / len(rows)) if rows else 0
    return render(request, "lms/attendance.html",
                  {"rows": rows, "date": date, "rate": rate})


# 15 — Announcements --------------------------------------------------------
@login_required
def announcements(request):
    if request.method == "POST":
        if not request.user.profile.is_instructor:
            messages.error(request, "Only instructors and admins can announce.")
            return redirect("announcements")
        form = forms.AnnouncementForm(request.POST)
        if form.is_valid():
            post = form.save(commit=False)
            post.author = request.user
            post.save()
            # Fan out a notification to every student.
            students = models.Profile.objects.filter(
                role=models.Profile.Role.STUDENT).select_related("user")
            models.Notification.objects.bulk_create([
                models.Notification(user=p.user, text=f"📣 Announcement: {post.title}")
                for p in students])
            messages.success(request, "Announcement published to all learners.")
            return redirect("announcements")
    return render(request, "lms/announcements.html", {
        "announcements": models.Announcement.objects.select_related("author"),
        "form": forms.AnnouncementForm()})


# 16 — Notifications --------------------------------------------------------
@login_required
def notifications(request):
    if request.method == "POST":
        if request.POST.get("id"):
            request.user.notifications.filter(id=request.POST["id"]).update(read=True)
        else:
            request.user.notifications.update(read=True)
        return redirect("notifications")
    return render(request, "lms/notifications.html", {
        "notifications": request.user.notifications.all(),
        "unread": request.user.notifications.filter(read=False).count()})


# 17 — Payments & invoices --------------------------------------------------
@login_required
def payments(request):
    invoices = request.user.invoices.select_related("course")
    return render(request, "lms/payments.html", {
        "invoices": invoices,
        "paid_total": invoices.filter(status=models.Invoice.Status.PAID)
                              .aggregate(v=Sum("amount"))["v"] or 0,
        "due_total": invoices.filter(status=models.Invoice.Status.PENDING)
                             .aggregate(v=Sum("amount"))["v"] or 0})


@login_required
@require_POST
def pay_invoice(request, number):
    invoice = get_object_or_404(models.Invoice, number=number, student=request.user)
    invoice.mark_paid()  # gateway confirmation plugs in here
    models.Notification.push(
        request.user, f"Payment received for {invoice.number} ({invoice.amount}).")
    messages.success(request, f"{invoice.number} paid — thank you!")
    return redirect("payments")


@login_required
def download_invoice(request, number):
    invoice = get_object_or_404(models.Invoice, number=number, student=request.user)
    body = (f"LEARNPRO LMS — INVOICE (concept-build demo)\n\nInvoice: {invoice.number}\n"
            f"Course: {invoice.course.title}\nAmount: {invoice.amount}\n"
            f"Status: {invoice.status}\n")
    response = HttpResponse(body, content_type="text/plain")
    response["Content-Disposition"] = f'attachment; filename="{invoice.number}.txt"'
    return response


# 18 — Coupons --------------------------------------------------------------
@admin_only
def coupons(request):
    if request.method == "POST":
        if request.POST.get("toggle"):
            coupon = get_object_or_404(models.Coupon, id=request.POST["toggle"])
            coupon.active = not coupon.active
            coupon.save(update_fields=["active"])
        else:
            form = forms.CouponForm(request.POST)
            if form.is_valid():
                form.save()
                messages.success(request, "Coupon created.")
        return redirect("coupons")
    return render(request, "lms/coupons.html",
                  {"coupons": models.Coupon.objects.all(), "form": forms.CouponForm()})


def validate_coupon(request):
    """AJAX check used by the checkout form."""
    code = request.GET.get("code", "").strip().upper()
    coupon = models.Coupon.objects.filter(code=code).first()
    if coupon and coupon.is_valid():
        return JsonResponse({"valid": True, "percent_off": coupon.percent_off})
    return JsonResponse({"valid": False})


# 19 — Wishlist -------------------------------------------------------------
@login_required
@require_POST
def toggle_wishlist(request, course_id):
    course = get_object_or_404(models.Course, id=course_id)
    item, created = models.WishlistItem.objects.get_or_create(
        student=request.user, course=course)
    if not created:
        item.delete()
    return JsonResponse({"wishlisted": created})


@login_required
def wishlist(request):
    return render(request, "lms/wishlist.html", {
        "courses": models.Course.objects.filter(wishlisted_by__student=request.user)})


# 20 — Reviews --------------------------------------------------------------
@login_required
def reviews(request):
    if request.method == "POST":
        form = forms.ReviewForm(request.POST)
        if form.is_valid():
            review = form.save(commit=False)
            review.student = request.user
            review.save()
            messages.success(
                request,
                f"Review published — {review.course.title} now averages "
                f"{review.course.average_rating:.1f}★.")
            return redirect("reviews")
    return render(request, "lms/reviews.html", {
        "reviews": models.Review.objects.select_related("course", "student")[:20],
        "form": forms.ReviewForm()})


# 21 — Admin reports & charts + CSV export ----------------------------------
@admin_only
def reports(request):
    monthly_enrolments = (models.Enrolment.objects
                          .annotate(month=TruncMonth("enrolled_at"))
                          .values("month").annotate(n=Count("id")).order_by("month"))
    monthly_revenue = (models.Invoice.objects
                       .filter(status=models.Invoice.Status.PAID)
                       .annotate(month=TruncMonth("created_at"))
                       .values("month").annotate(total=Sum("amount")).order_by("month"))
    by_category = (models.Course.objects.values("category")
                   .annotate(learners=Count("enrolments")).order_by("-learners"))
    if request.GET.get("export") == "csv":
        response = HttpResponse(content_type="text/csv")
        response["Content-Disposition"] = 'attachment; filename="learnpro-report.csv"'
        writer = csv.writer(response)
        writer.writerow(["Month", "Enrolments"])
        for row in monthly_enrolments:
            writer.writerow([row["month"].strftime("%Y-%m"), row["n"]])
        return response
    return render(request, "lms/reports.html", {
        "monthly_enrolments": list(monthly_enrolments),
        "monthly_revenue": list(monthly_revenue),
        "by_category": by_category,
        "total_learners": models.Enrolment.objects.count(),
        "average_rating": models.Review.objects.aggregate(v=Avg("stars"))["v"] or 0})


# 22 — Settings & profile ---------------------------------------------------
@login_required
def settings_view(request):
    profile, _ = models.Profile.objects.get_or_create(user=request.user)
    if request.method == "POST":
        form = forms.ProfileForm(request.POST, instance=profile)
        if form.is_valid():
            form.save()
            request.user.first_name = form.cleaned_data["first_name"]
            request.user.email = form.cleaned_data["email"]
            request.user.save(update_fields=["first_name", "email"])
            models.Notification.push(request.user, "Profile updated.")
            messages.success(request, "Profile saved.")
            return redirect("settings")
    else:
        form = forms.ProfileForm(instance=profile, initial={
            "first_name": request.user.first_name, "email": request.user.email})
    return render(request, "lms/settings.html", {"form": form, "profile": profile})

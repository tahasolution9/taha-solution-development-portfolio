"""ScholarPath views (sample): catalog, enrolment, progress, quiz grading."""
from django.contrib.auth.decorators import login_required
from django.db.models import Count, Q
from django.http import HttpResponse, JsonResponse
from django.shortcuts import get_object_or_404, redirect, render
from django.views.decorators.http import require_POST

from .models import (
    Assignment, Bookmark, Course, Enrollment, Lesson, LessonProgress,
    QuizAttempt, Submission,
)


def catalog(request):
    """Search + level/category filtering, annotated with lesson counts."""
    courses = Course.objects.filter(is_published=True).annotate(
        lesson_count=Count("lessons"))
    q = request.GET.get("q", "").strip()
    if q:
        courses = courses.filter(Q(title__icontains=q) | Q(category__icontains=q))
    if level := request.GET.get("level"):
        courses = courses.filter(level=level)
    if category := request.GET.get("category"):
        courses = courses.filter(category=category)
    return render(request, "courses/catalog.html", {"courses": courses})


@login_required
@require_POST
def enrol(request, course_id):
    course = get_object_or_404(Course, pk=course_id, is_published=True)
    Enrollment.objects.get_or_create(student=request.user, course=course)
    return redirect("my-learning")


@login_required
@require_POST
def toggle_bookmark(request, course_id):
    course = get_object_or_404(Course, pk=course_id)
    bookmark, created = Bookmark.objects.get_or_create(
        student=request.user, course=course)
    if not created:
        bookmark.delete()
    return JsonResponse({"bookmarked": created})


@login_required
@require_POST
def complete_lesson(request, lesson_id):
    lesson = get_object_or_404(Lesson, pk=lesson_id)
    LessonProgress.objects.get_or_create(student=request.user, lesson=lesson)
    done = LessonProgress.objects.filter(
        student=request.user, lesson__course=lesson.course).count()
    total = lesson.course.lessons.count()
    return JsonResponse({"done": done, "total": total,
                         "percent": round(done / total * 100) if total else 0})


@login_required
def quiz(request, course_id):
    course = get_object_or_404(Course, pk=course_id)
    questions = course.questions.all()
    if request.method == "POST":
        score = sum(
            1 for question in questions
            if request.POST.get(f"q{question.id}") == str(question.correct_index)
        )
        QuizAttempt.objects.create(student=request.user, course=course,
                                   score=score, total=questions.count())
        return render(request, "courses/quiz_result.html",
                      {"course": course, "score": score, "total": questions.count()})
    return render(request, "courses/quiz.html",
                  {"course": course, "questions": questions})


@login_required
@require_POST
def submit_assignment(request, assignment_id):
    assignment = get_object_or_404(Assignment, pk=assignment_id)
    answer = request.POST.get("answer", "").strip()
    if len(answer) < 5:
        return JsonResponse({"error": "Answer is too short."}, status=422)
    Submission.objects.update_or_create(
        assignment=assignment, student=request.user,
        defaults={"answer": answer})
    return JsonResponse({"ok": True})


@login_required
def certificate(request, course_id):
    """Unlocked only when every lesson in the course is complete."""
    course = get_object_or_404(Course, pk=course_id)
    total = course.lessons.count()
    done = LessonProgress.objects.filter(
        student=request.user, lesson__course=course).count()
    if done < total:
        return HttpResponse("Complete all lessons first.", status=403)
    text = (f"ScholarPath Certificate (Sample)\n\n"
            f"{request.user.get_full_name() or request.user.username} "
            f"completed {course.title}.")
    response = HttpResponse(text, content_type="text/plain")
    response["Content-Disposition"] = 'attachment; filename="certificate.txt"'
    return response

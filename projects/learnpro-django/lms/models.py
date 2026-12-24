"""LearnPro LMS models (representative Django code for the concept build).

Three roles — student, instructor, admin — share one User model with a
Profile carrying the role. Every demo feature maps to a model here.
"""
import secrets
from decimal import Decimal

from django.conf import settings
from django.db import models
from django.db.models import Avg
from django.urls import reverse
from django.utils import timezone

User = settings.AUTH_USER_MODEL


class Profile(models.Model):
    """Role + preferences for a user (feature 22: settings & profile)."""

    class Role(models.TextChoices):
        STUDENT = "student", "Student"
        INSTRUCTOR = "instructor", "Instructor"
        ADMIN = "admin", "Admin"

    user = models.OneToOneField(User, on_delete=models.CASCADE, related_name="profile")
    role = models.CharField(max_length=12, choices=Role.choices, default=Role.STUDENT)
    city = models.CharField(max_length=80, blank=True)
    learning_goal = models.CharField(max_length=160, blank=True)
    email_alerts = models.BooleanField(default=True)
    weekly_digest = models.BooleanField(default=True)
    public_profile = models.BooleanField(default=False)

    @property
    def is_instructor(self):
        return self.role in (self.Role.INSTRUCTOR, self.Role.ADMIN)

    @property
    def is_admin(self):
        return self.role == self.Role.ADMIN

    def __str__(self):
        return f"{self.user} ({self.role})"


class Course(models.Model):
    """Catalogue item (features 1-2)."""

    class Level(models.TextChoices):
        BEGINNER = "Beginner"
        INTERMEDIATE = "Intermediate"
        ADVANCED = "Advanced"

    title = models.CharField(max_length=160)
    slug = models.SlugField(unique=True)
    category = models.CharField(max_length=60, db_index=True)
    level = models.CharField(max_length=14, choices=Level.choices)
    description = models.TextField()
    instructor = models.ForeignKey(User, on_delete=models.PROTECT, related_name="taught_courses")
    price = models.DecimalField(max_digits=8, decimal_places=2)
    compare_at_price = models.DecimalField(max_digits=8, decimal_places=2, null=True, blank=True)
    estimated_hours = models.PositiveIntegerField(default=10)
    published = models.BooleanField(default=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["-created_at"]

    def get_absolute_url(self):
        return reverse("course-detail", kwargs={"slug": self.slug})

    @property
    def learner_count(self):
        return self.enrolments.count()

    @property
    def average_rating(self):
        return self.reviews.aggregate(v=Avg("stars"))["v"] or 0

    @property
    def lesson_count(self):
        return Lesson.objects.filter(module__course=self).count()

    def progress_for(self, user):
        """(done, total, percent) for the lesson player / certificates."""
        total = self.lesson_count
        done = LessonProgress.objects.filter(
            user=user, lesson__module__course=self, completed=True).count()
        return done, total, (round(done * 100 / total) if total else 0)

    def __str__(self):
        return self.title


class Module(models.Model):
    course = models.ForeignKey(Course, on_delete=models.CASCADE, related_name="modules")
    title = models.CharField(max_length=160)
    position = models.PositiveIntegerField(default=0)

    class Meta:
        ordering = ["position"]


class Lesson(models.Model):
    """One playable lesson (features 4, 11 course builder)."""

    module = models.ForeignKey(Module, on_delete=models.CASCADE, related_name="lessons")
    title = models.CharField(max_length=180)
    video_url = models.URLField(blank=True)
    duration_minutes = models.PositiveIntegerField(default=15)
    position = models.PositiveIntegerField(default=0)
    is_preview = models.BooleanField(default=False)

    class Meta:
        ordering = ["position"]

    def __str__(self):
        return self.title


class Enrolment(models.Model):
    """Feature 3: enrolment (created by checkout, with an invoice)."""

    student = models.ForeignKey(User, on_delete=models.CASCADE, related_name="enrolments")
    course = models.ForeignKey(Course, on_delete=models.CASCADE, related_name="enrolments")
    enrolled_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        unique_together = ("student", "course")


class LessonProgress(models.Model):
    """Feature 4: per-lesson completion + playback position."""

    user = models.ForeignKey(User, on_delete=models.CASCADE, related_name="lesson_progress")
    lesson = models.ForeignKey(Lesson, on_delete=models.CASCADE, related_name="progress_rows")
    completed = models.BooleanField(default=False)
    watched_seconds = models.PositiveIntegerField(default=0)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        unique_together = ("user", "lesson")


class Quiz(models.Model):
    course = models.ForeignKey(Course, on_delete=models.CASCADE, related_name="quizzes")
    title = models.CharField(max_length=160)
    pass_percent = models.PositiveIntegerField(default=60)


class Question(models.Model):
    quiz = models.ForeignKey(Quiz, on_delete=models.CASCADE, related_name="questions")
    text = models.CharField(max_length=300)
    choices = models.JSONField(default=list)          # ["A", "B", "C", "D"]
    correct_index = models.PositiveIntegerField()
    explanation = models.TextField(blank=True)


class QuizAttempt(models.Model):
    """Feature 5: auto-graded attempt."""

    quiz = models.ForeignKey(Quiz, on_delete=models.CASCADE, related_name="attempts")
    student = models.ForeignKey(User, on_delete=models.CASCADE, related_name="quiz_attempts")
    answers = models.JSONField(default=dict)           # {question_id: chosen_index}
    score = models.PositiveIntegerField(default=0)
    total = models.PositiveIntegerField(default=0)
    taken_at = models.DateTimeField(auto_now_add=True)

    @property
    def percent(self):
        return round(self.score * 100 / self.total) if self.total else 0

    def grade(self):
        questions = list(self.quiz.questions.all())
        self.total = len(questions)
        self.score = sum(
            1 for q in questions
            if int(self.answers.get(str(q.id), -1)) == q.correct_index)
        self.save(update_fields=["score", "total"])
        return self.score


class Assignment(models.Model):
    course = models.ForeignKey(Course, on_delete=models.CASCADE, related_name="assignments")
    title = models.CharField(max_length=180)
    brief = models.TextField(blank=True)
    due_at = models.DateTimeField()
    points = models.PositiveIntegerField(default=100)


class Submission(models.Model):
    """Feature 6: student submission + instructor grading."""

    assignment = models.ForeignKey(Assignment, on_delete=models.CASCADE, related_name="submissions")
    student = models.ForeignKey(User, on_delete=models.CASCADE, related_name="submissions")
    body = models.TextField()
    submitted_at = models.DateTimeField(auto_now_add=True)
    grade = models.PositiveIntegerField(null=True, blank=True)
    feedback = models.TextField(blank=True)
    graded_at = models.DateTimeField(null=True, blank=True)

    @property
    def is_graded(self):
        return self.grade is not None


class Certificate(models.Model):
    """Feature 7: issued at 100% lesson completion."""

    student = models.ForeignKey(User, on_delete=models.CASCADE, related_name="certificates")
    course = models.ForeignKey(Course, on_delete=models.CASCADE, related_name="certificates")
    code = models.CharField(max_length=24, unique=True, editable=False)
    issued_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        unique_together = ("student", "course")

    def save(self, *args, **kwargs):
        if not self.code:
            self.code = "LP-CERT-" + secrets.token_hex(2).upper()
        super().save(*args, **kwargs)


class ForumThread(models.Model):
    """Feature 8: discussion forum."""

    author = models.ForeignKey(User, on_delete=models.CASCADE, related_name="threads")
    course = models.ForeignKey(Course, on_delete=models.CASCADE, null=True, blank=True,
                               related_name="threads")
    title = models.CharField(max_length=200)
    body = models.TextField()
    likes = models.ManyToManyField(User, blank=True, related_name="liked_threads")
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["-created_at"]


class ForumReply(models.Model):
    thread = models.ForeignKey(ForumThread, on_delete=models.CASCADE, related_name="replies")
    author = models.ForeignKey(User, on_delete=models.CASCADE, related_name="forum_replies")
    body = models.TextField()
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["created_at"]


class LiveClass(models.Model):
    """Feature 9: scheduled live session with RSVP seats."""

    course = models.ForeignKey(Course, on_delete=models.CASCADE, related_name="live_classes")
    host = models.ForeignKey(User, on_delete=models.PROTECT, related_name="hosted_classes")
    title = models.CharField(max_length=180)
    starts_at = models.DateTimeField()
    ends_at = models.DateTimeField()
    join_url = models.URLField(blank=True)
    seats = models.PositiveIntegerField(default=50)
    rsvps = models.ManyToManyField(User, blank=True, related_name="live_rsvps")

    class Meta:
        ordering = ["starts_at"]

    @property
    def seats_left(self):
        return max(0, self.seats - self.rsvps.count())


class Attendance(models.Model):
    """Feature 14: daily register."""

    class Mark(models.TextChoices):
        PRESENT = "Present"
        LATE = "Late"
        ABSENT = "Absent"

    student = models.ForeignKey(User, on_delete=models.CASCADE, related_name="attendance_rows")
    course = models.ForeignKey(Course, on_delete=models.CASCADE, related_name="attendance_rows")
    date = models.DateField(default=timezone.localdate)
    mark = models.CharField(max_length=8, choices=Mark.choices, default=Mark.PRESENT)

    class Meta:
        unique_together = ("student", "course", "date")


class Announcement(models.Model):
    """Feature 15: broadcast to all learners."""

    author = models.ForeignKey(User, on_delete=models.CASCADE, related_name="announcements")
    title = models.CharField(max_length=200)
    body = models.TextField()
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["-created_at"]


class Notification(models.Model):
    """Feature 16: per-user alerts with read state."""

    user = models.ForeignKey(User, on_delete=models.CASCADE, related_name="notifications")
    text = models.CharField(max_length=300)
    url = models.CharField(max_length=300, blank=True)
    read = models.BooleanField(default=False)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["-created_at"]

    @classmethod
    def push(cls, user, text, url=""):
        return cls.objects.create(user=user, text=text, url=url)


class Coupon(models.Model):
    """Feature 18: percentage discount codes."""

    code = models.CharField(max_length=32, unique=True)
    percent_off = models.PositiveIntegerField()
    active = models.BooleanField(default=True)
    uses = models.PositiveIntegerField(default=0)
    expires_at = models.DateTimeField(null=True, blank=True)

    def is_valid(self):
        return self.active and (self.expires_at is None or self.expires_at > timezone.now())

    def discount_for(self, price):
        return (Decimal(price) * self.percent_off / 100).quantize(Decimal("0.01"))


class Invoice(models.Model):
    """Feature 17: payments & invoices (gateway plugs in at pay())."""

    class Status(models.TextChoices):
        PENDING = "Pending"
        PAID = "Paid"
        REFUNDED = "Refunded"

    number = models.CharField(max_length=20, unique=True, editable=False)
    student = models.ForeignKey(User, on_delete=models.CASCADE, related_name="invoices")
    course = models.ForeignKey(Course, on_delete=models.PROTECT, related_name="invoices")
    amount = models.DecimalField(max_digits=8, decimal_places=2)
    coupon = models.ForeignKey(Coupon, on_delete=models.SET_NULL, null=True, blank=True)
    status = models.CharField(max_length=10, choices=Status.choices, default=Status.PENDING)
    created_at = models.DateTimeField(auto_now_add=True)
    paid_at = models.DateTimeField(null=True, blank=True)

    class Meta:
        ordering = ["-created_at"]

    def save(self, *args, **kwargs):
        if not self.number:
            self.number = "INV-" + secrets.token_hex(3).upper()
        super().save(*args, **kwargs)

    def mark_paid(self):
        self.status = self.Status.PAID
        self.paid_at = timezone.now()
        self.save(update_fields=["status", "paid_at"])


class WishlistItem(models.Model):
    """Feature 19."""

    student = models.ForeignKey(User, on_delete=models.CASCADE, related_name="wishlist")
    course = models.ForeignKey(Course, on_delete=models.CASCADE, related_name="wishlisted_by")
    added_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        unique_together = ("student", "course")


class Review(models.Model):
    """Feature 20: star reviews feeding Course.average_rating."""

    course = models.ForeignKey(Course, on_delete=models.CASCADE, related_name="reviews")
    student = models.ForeignKey(User, on_delete=models.CASCADE, related_name="reviews")
    stars = models.PositiveSmallIntegerField()  # 1-5, validated in the form
    body = models.TextField()
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["-created_at"]

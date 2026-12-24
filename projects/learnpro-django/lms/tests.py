"""Representative tests: quiz grading, coupons, certificate gate."""
from decimal import Decimal

from django.contrib.auth import get_user_model
from django.test import TestCase
from django.utils import timezone

from . import models

User = get_user_model()


class LearnProTests(TestCase):
    def setUp(self):
        self.instructor = User.objects.create_user("teacher")
        self.student = User.objects.create_user("student")
        self.course = models.Course.objects.create(
            title="Python & Django", slug="python-django", category="Programming",
            level="Intermediate", description="Demo", instructor=self.instructor,
            price=Decimal("79"))
        module = models.Module.objects.create(course=self.course, title="Module 1")
        self.lesson = models.Lesson.objects.create(module=module, title="Welcome")

    def test_quiz_auto_grades(self):
        quiz = models.Quiz.objects.create(course=self.course, title="Checkpoint")
        q = models.Question.objects.create(
            quiz=quiz, text="2+2?", choices=["3", "4"], correct_index=1)
        attempt = models.QuizAttempt.objects.create(
            quiz=quiz, student=self.student, answers={str(q.id): 1})
        self.assertEqual(attempt.grade(), 1)
        self.assertEqual(attempt.percent, 100)

    def test_coupon_discount(self):
        coupon = models.Coupon.objects.create(code="LEARN20", percent_off=20)
        self.assertTrue(coupon.is_valid())
        self.assertEqual(coupon.discount_for(Decimal("79")), Decimal("15.80"))

    def test_certificate_needs_full_completion(self):
        self.assertEqual(self.course.progress_for(self.student)[2], 0)
        models.LessonProgress.objects.create(
            user=self.student, lesson=self.lesson, completed=True)
        self.assertEqual(self.course.progress_for(self.student)[2], 100)
        cert = models.Certificate.objects.create(
            student=self.student, course=self.course)
        self.assertTrue(cert.code.startswith("LP-CERT-"))

    def test_invoice_number_and_payment(self):
        invoice = models.Invoice.objects.create(
            student=self.student, course=self.course, amount=Decimal("79"))
        self.assertTrue(invoice.number.startswith("INV-"))
        invoice.mark_paid()
        self.assertEqual(invoice.status, models.Invoice.Status.PAID)
        self.assertIsNotNone(invoice.paid_at)
        self.assertLessEqual(invoice.paid_at, timezone.now())

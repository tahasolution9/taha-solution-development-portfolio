"""Django-admin registration so staff can manage the LMS."""
from django.contrib import admin

from . import models

for model in (models.Profile, models.Course, models.Module, models.Lesson,
              models.Enrolment, models.Quiz, models.Assignment,
              models.Submission, models.Certificate, models.LiveClass,
              models.Attendance, models.Announcement, models.Invoice,
              models.Coupon, models.Review):
    admin.site.register(model)

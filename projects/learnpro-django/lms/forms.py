"""Validated forms for the LearnPro concept build."""
from django import forms

from . import models


class LessonForm(forms.ModelForm):
    """Course builder: add a lesson (feature 11)."""

    class Meta:
        model = models.Lesson
        fields = ["module", "title", "video_url", "duration_minutes", "is_preview"]


class LiveClassForm(forms.ModelForm):
    class Meta:
        model = models.LiveClass
        fields = ["course", "title", "starts_at", "ends_at", "join_url", "seats"]


class SubmissionForm(forms.ModelForm):
    class Meta:
        model = models.Submission
        fields = ["assignment", "body"]


class GradeForm(forms.ModelForm):
    class Meta:
        model = models.Submission
        fields = ["grade", "feedback"]

    def clean_grade(self):
        grade = self.cleaned_data["grade"]
        if grade is not None and not 0 <= grade <= 100:
            raise forms.ValidationError("Enter a mark between 0 and 100.")
        return grade


class ThreadForm(forms.ModelForm):
    class Meta:
        model = models.ForumThread
        fields = ["course", "title", "body"]


class ReplyForm(forms.ModelForm):
    class Meta:
        model = models.ForumReply
        fields = ["body"]


class AnnouncementForm(forms.ModelForm):
    class Meta:
        model = models.Announcement
        fields = ["title", "body"]


class CouponForm(forms.ModelForm):
    class Meta:
        model = models.Coupon
        fields = ["code", "percent_off", "expires_at"]

    def clean_code(self):
        return self.cleaned_data["code"].strip().upper()

    def clean_percent_off(self):
        pct = self.cleaned_data["percent_off"]
        if not 1 <= pct <= 90:
            raise forms.ValidationError("Discount must be between 1% and 90%.")
        return pct


class ReviewForm(forms.ModelForm):
    class Meta:
        model = models.Review
        fields = ["course", "stars", "body"]

    def clean_stars(self):
        stars = self.cleaned_data["stars"]
        if not 1 <= stars <= 5:
            raise forms.ValidationError("Rating must be 1-5 stars.")
        return stars


class ProfileForm(forms.ModelForm):
    first_name = forms.CharField(required=False)
    email = forms.EmailField()

    class Meta:
        model = models.Profile
        fields = ["city", "learning_goal", "email_alerts",
                  "weekly_digest", "public_profile"]

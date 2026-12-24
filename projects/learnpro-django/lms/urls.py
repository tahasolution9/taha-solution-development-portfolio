"""Named routes for all 22 LearnPro features."""
from django.contrib.auth import views as auth_views
from django.urls import path

from . import views

urlpatterns = [
    # Auth
    path("login/", auth_views.LoginView.as_view(template_name="lms/login.html"), name="login"),
    path("logout/", auth_views.LogoutView.as_view(), name="logout"),
    # Student
    path("", views.catalogue, name="catalogue"),                              # 1
    path("courses/<slug:slug>/", views.course_detail, name="course-detail"),   # 2
    path("courses/<slug:slug>/enrol/", views.enrol, name="enrol"),             # 3
    path("learn/<slug:slug>/", views.learn, name="learn"),                     # 4
    path("lessons/<int:lesson_id>/complete/", views.complete_lesson,
         name="complete-lesson"),                                              # 4
    path("quizzes/<int:quiz_id>/", views.quiz, name="quiz"),                   # 5
    path("assignments/", views.assignments, name="assignments"),               # 6
    path("assignments/<int:submission_id>/grade/", views.grade_submission,
         name="grade-submission"),                                             # 6
    path("certificates/", views.certificates, name="certificates"),            # 7
    path("certificates/<str:code>/download/", views.download_certificate,
         name="download-certificate"),                                          # 7
    path("forum/", views.forum, name="forum"),                                 # 8
    path("forum/<int:thread_id>/reply/", views.forum_reply, name="forum-reply"),
    path("forum/<int:thread_id>/like/", views.forum_like, name="forum-like"),
    path("live-classes/", views.live_classes, name="live-classes"),            # 9
    path("live-classes/<int:session_id>/rsvp/", views.live_rsvp, name="live-rsvp"),
    # Instructor
    path("instructor/", views.instructor_dashboard, name="instructor-dashboard"),  # 10
    path("instructor/builder/", views.course_builder, name="course-builder"),      # 11
    path("instructor/roster/", views.roster, name="roster"),                       # 12
    path("instructor/grades/", views.grades_book, name="grades-book"),             # 13
    path("attendance/", views.attendance, name="attendance"),                      # 14
    # Admin & account
    path("announcements/", views.announcements, name="announcements"),         # 15
    path("notifications/", views.notifications, name="notifications"),         # 16
    path("payments/", views.payments, name="payments"),                        # 17
    path("payments/<str:number>/pay/", views.pay_invoice, name="pay-invoice"),
    path("payments/<str:number>/download/", views.download_invoice,
         name="download-invoice"),
    path("coupons/", views.coupons, name="coupons"),                           # 18
    path("coupons/validate/", views.validate_coupon, name="validate-coupon"),
    path("wishlist/", views.wishlist, name="wishlist"),                        # 19
    path("wishlist/<int:course_id>/toggle/", views.toggle_wishlist,
         name="toggle-wishlist"),
    path("reviews/", views.reviews, name="reviews"),                           # 20
    path("reports/", views.reports, name="reports"),                           # 21
    path("settings/", views.settings_view, name="settings"),                   # 22
]

from django.urls import path

from . import views

urlpatterns = [
    path("", views.catalog, name="catalog"),
    path("courses/<int:course_id>/enrol/", views.enrol, name="enrol"),
    path("courses/<int:course_id>/bookmark/", views.toggle_bookmark, name="bookmark"),
    path("courses/<int:course_id>/quiz/", views.quiz, name="quiz"),
    path("courses/<int:course_id>/certificate/", views.certificate, name="certificate"),
    path("lessons/<int:lesson_id>/complete/", views.complete_lesson, name="complete-lesson"),
    path("assignments/<int:assignment_id>/submit/", views.submit_assignment, name="submit-assignment"),
]

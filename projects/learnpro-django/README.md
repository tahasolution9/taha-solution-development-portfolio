# LearnPro LMS — Learning Management System (Django concept build)

Fictional concept build by **Taha Solutions**. Interactive demo:
`docs/demos/learnpro-django/` in this repository. LearnPro, its courses,
people and payments are demo data — not a real school or product.

Bigger than the ScholarPath concept: three roles (**student, instructor,
admin**) and a full LMS workflow end to end.

**Stack:** Django 5, Django ORM, class- & function-based views, auth with
role permissions, forms & validation, aggregation queries for reports,
CSV export. Representative code — models, views and URLs that mirror the
demo, ready to grow into a production project (add templates/DRF, a payment
gateway and a video provider).

**Features (22):**
1. Course catalogue with search, category/level filters & sorting
2. Course detail page with module-by-module curriculum
3. Enrolment flow (invoice + notification created)
4. Lesson player with progress tracking (`LessonProgress`)
5. Auto-graded quizzes with instant score & explanations
6. Assignments: student submission + instructor grading
7. Certificates unlocked on completion, with verification code
8. Discussion forum: threads, replies, likes
9. Live class schedule with RSVP
10. Instructor dashboard (KPIs, recent enrolments)
11. Course builder: add modules/lessons to a curriculum
12. Student roster with search & course filter
13. Grades book with editable marks & class averages
14. Attendance register (present / late / absent) with rates
15. Announcements broadcast to learners
16. Notifications centre with unread count & mark-read
17. Payments & invoices (pay pending, download)
18. Coupons: validate, apply discount, create codes
19. Wishlist
20. Reviews with live rating average
21. Admin reports (enrolments/revenue by month, category split) + CSV export
22. Settings & profile editing with preferences

**Layout**

```
learnpro/   project package (settings, root urls, wsgi)
lms/        the LMS app
  models.py   Profile/roles, Course, Module, Lesson, Enrolment, progress,
              Quiz/Question/Attempt, Assignment/Submission, Certificate,
              ForumThread/Reply, LiveClass/RSVP, Attendance, Announcement,
              Notification, Invoice, Coupon, WishlistItem, Review
  views.py    catalogue, detail, enrol/checkout, player, quiz, assignments,
              certificates, forum, live classes, instructor dashboard,
              builder, roster, grades, attendance, announcements,
              notifications, payments, coupons, reports, settings
  urls.py     named routes for every feature above
  forms.py    validated forms (lesson, assignment, review, coupon, profile…)
  admin.py    Django-admin registration for staff
  tests.py    representative tests (quiz grading, coupon, certificate)
requirements.txt
```

**Run locally (representative):**

```bash
pip install -r requirements.txt
python manage.py migrate   # manage.py omitted from this concept extract
python manage.py runserver
```

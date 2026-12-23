# EduCore — School Management System (Laravel sample)

> **Fictional sample project by Taha Solutions.** EduCore is not a real
> school: every student, teacher, fee, grade and route in the demo and seed
> data is invented to demonstrate Laravel development.

**Interactive demo:** `docs/demos/educore-laravel/index.html` in this
repository. The demo runs entirely client-side with in-memory sample data.

**Stack:** Laravel, Eloquent, Blade, MySQL, auth middleware, policies/gates
by role (admin / teacher / parent), form-request validation, query scopes.

## Features (18)

1. **Dashboard KPIs** — enrolment, teachers, average attendance, fee collection.
2. **Student list** — search by name/roll, filter by class/section.
3. **Add / edit student** — validated name, class, guardian and phone.
4. **Teachers directory** — subject search, class-teacher assignment.
5. **Classes & sections** — enrolment, room, class teacher.
6. **Attendance** — present/absent/late marking with live percentage.
7. **Timetable** — weekly periods per class.
8. **Grades entry + GPA** — 0–100 marks, grade letters, 4.0-scale GPA.
9. **Report card** — per-student view with print/PDF layout.
10. **Fees & invoices** — balances, Paid/Partial/Unpaid, record payment.
11. **Exams** — schedule plus ranked published results.
12. **Library** — book catalogue, issue/return, availability.
13. **Transport** — routes, stops, driver, seat occupancy.
14. **Notice board** — audience-targeted announcements, post notice.
15. **Parent portal** — child attendance, grades, fees, parent notices.
16. **Reports & charts** — attendance, fees, GPA, enrolment (canvas).
17. **Role switcher** — admin / teacher / parent menus and permissions.
18. **Global search + toasts** — students, teachers, books, notices.

## Backend in this folder

- `routes/web.php` — role-gated route groups (`role:admin|teacher|parent`).
- `app/Http/Controllers/EduCoreController.php` — dashboard, students,
  attendance, grades/GPA, fees/payments, library, notices, parent portal,
  reports and global search endpoints with validation.
- `database/migrations/2026_12_23_000001_create_educore_tables.php` —
  students, teachers, classes, attendance, grades, invoices, payments,
  books, book_issues, routes, notices and exams tables.

## Run it (full Laravel app)

```bash
composer create-project laravel/laravel educore
# copy routes/, app/ and database/migrations/ from this folder in,
# configure .env (MySQL), then:
php artisan migrate --seed
php artisan serve
```

Sample data only — replace the seeders with real school data before any
production use, and add authentication (e.g. Laravel Breeze) plus the
`role` middleware referenced in the routes.

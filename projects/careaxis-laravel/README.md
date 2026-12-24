# CareAxis — Hospital Management System (Laravel concept build)

> **Concept build by Taha Solutions.** CareAxis is a fictional hospital:
> every patient, doctor, medicine, invoice and record in the demo and seed
> examples is invented to demonstrate Laravel development. Not for clinical use.

**Interactive demo:** `docs/demos/careaxis-laravel/index.html` in this
repository — single self-contained HTML file, in-memory demo data.

**Stack:** Laravel, Eloquent, Blade, MySQL, auth middleware, policies/gates
by role (admin / doctor / nurse / reception / pharmacist), form-request
validation, query scopes, database transactions for bed assignment,
dispensing and payments.

## Features (24)

1. Dashboard KPIs & live queues
2. Patient registration
3. Patient search & filters
4. Appointment booking
5. Appointment check-in / cancel
6. Doctor schedules
7. Departments directory
8. Wards & beds occupancy
9. Admissions & discharges
10. Bed assignment on admit
11. Pharmacy inventory & low-stock alerts
12. Prescriptions & dispensing
13. Lab test queue
14. Lab results entry
15. Billing & invoices
16. Payments & balances
17. Staff roster & shifts
18. Emergency triage queue (priority-sorted)
19. Medical records view
20. Reports & charts
21. Notifications centre
22. Roles & permissions view
23. Global search
24. Settings, print discharge summary & audit log

## Backend in this folder

- `routes/web.php` — role-gated route groups (`role:admin|doctor|nurse|reception|pharmacist`).
- `app/Http/Controllers/CareAxisController.php` — dashboard, patients,
  appointments, admissions/beds, pharmacy/prescriptions, lab, billing/
  payments, triage, records, reports, notifications, settings, audit and
  global-search endpoints with validation and transactions.
- `app/Models/` — `Patient`, `Appointment`, `Bed`, `Prescription`,
  `LabTest`, `Invoice` Eloquent models with relationships and scopes.
- `database/migrations/2026_12_24_000001_create_careaxis_tables.php` —
  departments, doctors, patients, appointments, beds, admissions,
  medicines, prescriptions, lab_tests, invoices, payments, staff,
  triage_entries, notifications and audit_logs tables.

## Run it (full Laravel app)

```bash
composer create-project laravel/laravel careaxis
# copy routes/, app/ and database/migrations/ from this folder in,
# configure .env (MySQL), then:
php artisan migrate --seed
php artisan serve
```

Sample data only — add authentication (e.g. Laravel Breeze) plus the
`role` middleware referenced in the routes, and replace seeders with real
hospital data before any production use. A real deployment would also need
medical-data compliance review (access logging, encryption at rest,
retention policy) for its jurisdiction.

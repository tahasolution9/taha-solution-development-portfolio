# MediQueue — Clinic Appointment System (PHP sample)

Fictional sample project by Taha Solutions. Interactive demo:
`docs/demos/mediqueue-php/` in this repository.

**Stack:** PHP 8, MySQL, PDO (prepared statements), session auth, CSRF tokens.

**Features (10):** doctor search · specialty filter · rating/fee sorting ·
live slot availability · validated booking · double-booking prevention
(transaction + unique constraint) · my appointments · cancellation ·
front-desk queue & stats · reminder preferences.

**Code:** `src/Database.php` (PDO factory), `src/AppointmentService.php`
(booking rules), `public/index.php` (front controller / router).

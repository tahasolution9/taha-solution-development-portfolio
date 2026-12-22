# Taha Solutions — Development Portfolio

A development portfolio by **Taha Solutions** (Lahore): web development across
PHP, Laravel, Django and Full Stack, plus WordPress, Shopify, Webflow, UI/UX
and QA / software testing (3 years of experience).

> **Every project in this repository is a fictional sample/concept build**
> created from scratch for this portfolio. No client work, client names,
> testimonials or results are shown.

## The Two-Door Studio

The portfolio site (`docs/`) is designed as a studio with two doors. One
switch re-renders the whole experience for two audiences:

- **🚪 Client Lounge** (non-technical) — warm editorial design, plain
  language, business benefits and outcomes: what you get and why it matters.
- **⚙ Developer Workshop** (technical) — dark blueprint design, monospace
  type, stack details, architecture notes and feature checklists.

Same projects, same builder — presented the way each visitor thinks.

## Sample projects (8–10 working features each)

| Project | Stack | What it is | Features |
|---|---|---|---|
| [MediQueue](projects/mediqueue-php/) | PHP · MySQL | Clinic appointment system | 10 |
| [FleetPulse](projects/fleetpulse-laravel/) | Laravel | Logistics & shipment dashboard | 10 |
| [ScholarPath](projects/scholarpath-django/) | Django | Online learning platform | 10 |
| [TableTide](projects/tabletide-fullstack/) | Node · Express · PostgreSQL | Restaurant reservations & ordering | 10 |

Each project has:

- an **interactive front-end demo** in `docs/demos/<project>/` that runs in
  the browser with sample data (search, filtering, forms with validation,
  state saved to `localStorage` where relevant), and
- **representative backend code** in `projects/<project>/` — routing, models,
  migrations/schema, validation, auth and business rules — written for code
  review.

### MediQueue — PHP (10 features)
1. Doctor search by name
2. Specialty filter
3. Sorting by rating / fee
4. Live time-slot availability (booked slots disabled)
5. Appointment booking with form validation
6. Double-booking prevention (transaction + unique constraint)
7. My appointments list (persisted)
8. Appointment cancellation
9. Front-desk queue & clinic stats dashboard
10. Reminder preferences (SMS / email / call)

### FleetPulse — Laravel (10 features)
1. Operations KPI dashboard
2. Shipment search
3. Status filtering
4. Create shipment (validated form)
5. Status pipeline advancement
6. Driver assignment to pending shipments
7. Route cost planner (distance, fuel, tolls, handling)
8. Delayed-shipment alerts
9. Pending-assignment alerts
10. CSV export of shipments

### ScholarPath — Django (10 features)
1. Course catalog with search
2. Level & category filters
3. Course enrolment
4. Bookmarks
5. Lesson player with lesson navigation
6. Mark-complete with progress bar
7. Auto-graded quiz
8. Assignments & deadlines list
9. Assignment submission with validation
10. Progress dashboard & certificate unlock/download

### TableTide — Full Stack (10 features)
1. Menu browsing with search
2. Category filter + vegetarian toggle
3. Favourites (persisted)
4. Table reservation with time slots (full slots disabled)
5. Reservation validation & confirmation reference
6. Cart with quantity controls
7. Promo code (`TIDE10` = 10% off)
8. Checkout with order type selection
9. Live order tracking timeline
10. Order status simulation (staff-side advancement)

## Services

PHP · Laravel · Django · Full Stack · WordPress · Shopify · Webflow ·
UI/UX · QA / Software Testing (functional & regression testing,
cross-device checks on Windows, Android, iPhone and Mac).

## Repository structure

```
docs/                    Portfolio website (GitHub Pages root)
  index.html             The Two-Door Studio
  assets/                Styles + mode-switch logic
  demos/                 Interactive demo for each sample project
projects/                Backend code for each sample project
  mediqueue-php/         PHP: PDO, services, front controller
  fleetpulse-laravel/    Laravel: routes, controller, model, migration
  scholarpath-django/    Django: models, views, urls
  tabletide-fullstack/   Node/Express API + PostgreSQL schema
```

## Running locally

No build step and no external dependencies. Serve the folder with any static
server, e.g. `python3 -m http.server` from the repository root, then open
`docs/`. The demos also work opened directly as files.

## Contact

Available for freelance projects via Guru — search **Taha Solutions**.

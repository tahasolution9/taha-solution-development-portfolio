# Taha Solutions — Development Portfolio

**Technology. Innovation. Growth.**

A development portfolio by **Taha Solutions** (Lahore): web development across
PHP, Laravel, Django and Full Stack, plus WordPress, Shopify, Webflow, UI/UX
and QA / software testing (3 years of experience).

Live site: https://tahasolution9.github.io/taha-solution-development-portfolio/

The site follows the Taha Solutions Website Improvement Plan: a clear hero
("We Build Digital Solutions That Move Businesses Forward") with Get a Free
Quote / Explore Our Work calls to action, full navigation (Home, Services,
Industries, Portfolio, About, Process, Insights, FAQ, Contact), industries
demonstrated by the sample builds, structured case studies, an About teaser plus a separate
intro page (`docs/about.html`) for Tanseer Nasir, Founder & CEO of Taha Solutions, a
Why-Choose section, a 5-stage process with client deliverables, FAQs, a
quote-enquiry form (validates locally and generates a copy-ready summary —
no data is sent or stored), an Insights page with original articles, and
individual pages for key services. The Taha Solutions logo is embedded as an
optimised data URI so the site stays fully static.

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

## Services — the Studio Rooms

The site's services section ("Studio Rooms") lists 42 services in 7 rooms:
the 41 services from Taha's Guru profile (snapshot 2026-12-22) plus QA
testing (3 years of experience; not yet listed on Guru). Visitors can
filter by room or search; Client Lounge shows plain-language benefits,
Developer Workshop shows tools/stack, and development cards link to the
live sample demos above where one exists.

- **Web Development (10):** PHP Website Design & Development · Laravel Web
  Development · Django Web Development · Full Stack Web Development ·
  Python Development · Web Developer | Modern & Responsive · WordPress
  Website Development · Shopify Store Design & Development · Webflow
  Website Design & Development · Website Speed Optimization
- **Graphic Design (16):** Creative Graphic Designer | Logos, Brand ·
  Modern Minimalist Logo Design · Background Removal & Image Editing ·
  Business Banner Design and Magazine Ad · Social Media Post Design ·
  Instagram Post Design · Facebook Post Design · YouTube Thumbnail Design ·
  Business Card Design · Flyer Design · Professional Brochure Design ·
  Company Profile Design · Professional Packaging Design · Product Label
  Design · Book Cover Design · Professional 3D Modeling, Product Design
- **UI/UX (2):** Modern UI/UX Design · Figma UI/UX Design & Prototyping
- **Video & Animation (5):** AI Video Creation | Professional AI Ads ·
  Professional Video Editing · E-commerce Product Video Creation ·
  Professional Wedding Video Editing · 2D & 3D Animation for Explainer Videos
- **Writing & Documents (5):** SEO Article, Blog Posts & Blog Customize ·
  Language Translation · PDF Editing & Document Management · Professional
  Resume Writing · Professional PowerPoint Presentation
- **Marketing & Data (3):** Digital Marketing Expert Facebook|TikTok ·
  Lead Generation & Data Scraping Expert · R&D of Small Animal Veterinarians
- **QA Testing (1):** QA / Software Testing (functional & regression
  testing, cross-device checks on Windows, Android, iPhone and Mac)

## Repository structure

```
docs/                    Portfolio website (GitHub Pages root)
  index.html             Home: hero, Studio Rooms, industries, case studies,
                         about, process, insights teaser, FAQ, quote form
  about.html             Personal introduction — Tanseer Nasir, Founder & CEO of Taha Solutions
  insights.html          Original articles (QA, speed, choosing a stack)
  services/              Individual service pages (PHP, Laravel, Django,
                         Full Stack, WordPress, Shopify, Webflow, QA,
                         UI/UX, Logo & Graphic Design)
  sitemap.xml, robots.txt
  assets/                Styles + mode-switch / rooms / form logic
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

Available for freelance projects via Guru — [Taha Solutions on Guru.com](https://www.guru.com/freelancers/taha-solutions).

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
demonstrated by the concept builds, structured case studies, an About teaser plus a separate
intro page (`docs/about.html`) for Tanseer Nasir, Founder & CEO of Taha Solutions, a
Why-Choose section, a 5-stage process with client deliverables, FAQs, a
quote-enquiry form (validates locally and generates a copy-ready summary —
no data is sent or stored), an Insights page with original articles, and
individual pages for key services. The Taha Solutions logo is embedded as an
optimised data URI so the site stays fully static.

> **Every project in this repository is a fictional concept/concept build**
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

## Concept projects (10–32 working features each)

| Project | Stack | What it is | Features |
|---|---|---|---|
| [MediQueue](projects/mediqueue-php/) | PHP · MySQL | Clinic appointment system | 10 |
| [FleetPulse](projects/fleetpulse-laravel/) | Laravel | Logistics & shipment dashboard | 10 |
| [ScholarPath](projects/scholarpath-django/) | Django | Online learning platform | 10 |
| [TableTide](projects/tabletide-fullstack/) | Node · Express · PostgreSQL | Restaurant reservations & ordering | 10 |
| [ShopSphere](projects/shopsphere-woocommerce/) | WordPress · WooCommerce | E-commerce store | 12 |
| [PropertyNest](projects/propertynest-laravel/) | Laravel | Real estate platform | 12 |
| [InvoiceFlow](projects/invoiceflow-django/) | Django | SaaS invoicing & billing | 12 |
| [FitTrack Studio](projects/fittrack-fullstack/) | Node · Express · PostgreSQL | Gym & fitness booking | 12 |
| [HelpDesk Pro](projects/helpdeskpro-php/) | PHP · MySQL | Customer support ticketing | 12 |
| [TravelNest](projects/travelnest-fullstack/) | Node · Express · PostgreSQL | Travel booking platform | 18 |
| [EduCore](projects/educore-laravel/) | Laravel | School management system | 18 |
| [FoodDash](projects/fooddash-django/) | Django | Food delivery platform | 18 |
| [SalonBook](projects/salonbook-php/) | PHP · MySQL | Salon & spa booking | 18 |
| [ClientFlow CRM](projects/clientflow-fullstack/) | Full Stack · Node | CRM & sales pipeline system | 24 |
| [CareAxis](projects/careaxis-laravel/) | Laravel | Hospital management system | 24 |
| [LearnPro LMS](projects/learnpro-django/) | Django | Learning management system | 22 |
| [DinePOS](projects/dinepos-php/) | PHP · MySQL | Restaurant POS & inventory | 22 |
| [NexaBot](projects/nexabot-ai/) | AI & Automation | AI chatbot for e-commerce support | 26 |
| [PredictIQ](projects/predictiq-ai/) | AI & Automation | ML forecasting & recommendations | 22 |
| [SmartLayer](projects/smartlayer-ai/) | AI & Automation | AI integration layer | 24 |
| [FlowForge](projects/flowforge-ai/) | AI & Automation | Workflow automation builder | 28 |
| [CreativeMind](projects/creativemind-ai/) | AI & Automation | AI content & image studio | 24 |
| [PulseFit](projects/pulsefit-android/) | Android · Kotlin | Android fitness & health app | 28 |
| [AuraBank](projects/aurabank-ios/) | iOS · SwiftUI | iOS mobile banking app | 26 |
| [Wanderly](projects/wanderly-crossplatform/) | Cross-Platform · Flutter | Cross-platform travel app — Android + iOS | 28 |
| [NimbusOps](projects/nimbusops-cloud/) | Cloud · Terraform | Cloud management & deployment dashboard | 24 |
| [DeployFlow](projects/deployflow-devops/) | DevOps · CI/CD | DevOps CI/CD & monitoring platform | 24 |
| [SenseGrid](projects/sensegrid-iot/) | IoT · MQTT | IoT smart factory dashboard | 24 |
| [VoltEdge](projects/voltedge-embedded/) | Embedded · C / ESP32 | Embedded systems control & simulator | 26 |
| [PawNest](projects/pawnest-wordpress/) | WordPress · WooCommerce | Pet store & veterinary booking | 32 |
| [LexVault](projects/lexvault-cloud/) | Cloud · Terraform · AWS | Secure legal document vault | 32 |
| [AgroSense](projects/agrosense-iot/) | IoT · MQTT · ESP32 | Smart irrigation & farm monitoring | 32 |
| [BrandForge](projects/brandforge-design/) | Design · Brand Identity | Brand identity & graphic design studio | 32 |
| [ReelCraft](projects/reelcraft-video/) | Video · Animation | Video editing & animation studio | 32 |
| [TestPilot](projects/testpilot-qa/) | QA · Software Testing | QA testing command centre | 32 |

Each project has:

- an **interactive front-end demo** in `docs/demos/<project>/` that runs in
  the browser with demo data (search, filtering, forms with validation,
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

### ShopSphere — WordPress / WooCommerce (12 features)
1. Product catalogue (14 demo products, categories, ratings)
2. Live search
3. Category + price filters and sorting
4. Quick view with quantity and variant picker
5. Cart with quantity editing and totals
6. Coupon codes with validation (`WELCOME10`, `FREESHIP`)
7. Wishlist
8. Multi-step checkout with validation
9. Order placement and confirmation numbering
10. My orders with status timeline
11. Product reviews (read + submit)
12. Stock badges and admin stats with low-stock alerts

### PropertyNest — Laravel (12 features)
1. Property listings grid with status badges
2. Keyword / area search
3. Type, price and beds filters plus sorting
4. Map-style area browse (clickable zones)
5. Property detail view with agent card
6. Favourites
7. Viewing booking with clash validation and cancellation
8. Agent profiles
9. Mortgage calculator
10. Saved searches
11. Enquiry inbox
12. Admin listing approvals with KPIs

### InvoiceFlow — Django (12 features)
1. Dashboard KPIs (outstanding, paid, overdue, clients)
2. Clients management with validation
3. Invoice search and status filtering
4. Dynamic line items
5. Tax calculation
6. PDF-style invoice preview and print
7. Payment recording (full/partial) and history
8. Recurring invoices with next-occurrence generation
9. Expenses tracker
10. Reports with invoiced-vs-paid chart
11. Overdue payment reminders log
12. Roles (Admin/Accountant/Viewer) and business settings

### FitTrack Studio — Full Stack (12 features)
1. Weekly class schedule with day/type filters
2. Booking with capacity, spots-left and waitlist
3. My bookings and cancellation with waitlist promotion
4. Membership plans and upgrade
5. Trainer profiles
6. Goal-based workout plans
7. Progress tracker with chart
8. Payments and billing status
9. Notifications
10. Class check-in and streaks
11. Admin occupancy KPIs and add-class
12. Profile and goals settings

### HelpDesk Pro — PHP (12 features)
1. Agent dashboard KPIs
2. Ticket queue with search, filters and sorting
3. Create ticket with validation
4. Conversation thread with internal notes
5. Priority management
6. Agent assignment and my-tickets filter
7. SLA timers with breach highlighting
8. Canned replies with placeholders
9. Knowledge base with search and helpful votes
10. Customer portal (own tickets only)
11. Reports by category and priority
12. Roles (Admin/Agent/Customer) and team workload

## Services — the Studio Rooms

The site's services section lists 54 services in 11 groups: web
development, graphic design, UI/UX, video & animation, writing &
documents, marketing & data, QA testing, AI & automation, mobile app
development, cloud & DevOps, and IoT & embedded. Visitors can
filter by room or search; Client Lounge shows plain-language benefits,
Developer Workshop shows tools/stack, and development cards link to the
live concept demos above where one exists.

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

## Creative Work gallery

`docs/creative-work.html` is a gallery of design, writing and marketing
work — 13 categories, each opening a detail view with the finished pieces
at full size and a deliverables list. Filter tabs split the gallery into
Design (5), Writing & Documents (5) and Marketing & Video (3), and the
matching Studio Rooms service cards link straight to their category
(`creative-work.html#<slug>`). Images are optimised WebP data URIs in
`docs/assets/creative-data.js`, so the site stays fully static and
text-only; the product-video category shows an animated key-frame preview,
with the full MP4 available on request and in the Guru portfolio.

- **Design:** Background Removal & Product Image Editing ·
  Business Banner & Magazine Ad Design · YouTube Thumbnail Design ·
  Business Card Design (front & back) · Flyer Design
- **Writing & Documents:** SEO Article Writing with Meta & Keyword Sheet ·
  English to Urdu Translation · PDF Editing & Document Formatting ·
  Professional Resume Writing · Pitch Deck & Presentation Design
- **Marketing & Video:** Facebook, Instagram & TikTok Ad Creative +
  Campaign Plan · E-commerce Product Videos (3 vertical films:
  sneaker and perfume presenter films, playable on the site, plus an
  18-second animated film) ·
  Small-Animal Veterinary Research Report

## Repository structure

```
docs/                    Portfolio website (GitHub Pages root)
  index.html             Home: hero, Studio Rooms, industries, case studies,
                         about, process, insights teaser, FAQ, quote form
  about.html             Personal introduction — Tanseer Nasir, Founder & CEO of Taha Solutions
  insights.html          Original articles (QA, speed, choosing a stack)
  creative-work.html     Creative Work gallery — 13 design/writing/marketing
                         categories with full pieces in a detail view
  services/              Individual service pages (PHP, Laravel, Django,
                         Full Stack, WordPress, Shopify, Webflow, QA,
                         UI/UX, Logo & Graphic Design)
  sitemap.xml, robots.txt
  assets/                Styles + mode-switch / rooms / form logic +
                         creative-data.js (gallery images as WebP data URIs)
  demos/                 Interactive demo for each concept project
projects/                Backend code for each concept project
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

## Industries page (standing rule)

`docs/industries.html` lists every industry demonstrated by a concept build
(currently 24; homepage shows 3 featured). **Update the Industries page as
new demos are built daily** — add the new sector card with its demo link,
keep the homepage at 3 featured, and only list industries backed by a real
demo or listed service.

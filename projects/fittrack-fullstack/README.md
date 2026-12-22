# FitTrack Studio — Gym & Fitness Booking (Full Stack sample)

Fictional sample project by Taha Solutions. All classes, trainers, plans
and prices are invented for demonstration. Interactive demo:
`docs/demos/fittrack-fullstack/index.html` in this repository (the demo
runs entirely client-side with `localStorage`; this folder holds the
matching backend it is modelled on).

**Stack:** Node.js, Express, PostgreSQL, JWT auth, transactional booking
with capacity checks and waitlist promotion.

**Features (12):**

1. Weekly class schedule (timetable with day/type filters)
2. Class booking with capacity, spots-left and waitlist when full
3. My bookings list with cancel — freeing a spot promotes the waitlist
4. Membership plans — choose/upgrade with visible membership status
5. Trainer profiles with specialties and their classes
6. Goal-based workout plans (generated weekly plan, mark workouts done)
7. Progress tracker (log weight/workouts, progress bars and chart)
8. Payments & billing status (invoices, simulated pay-now)
9. Notifications panel (confirmations/reminders, mark as read)
10. Check-in simulation for today's booked class with streak counter
11. Admin view (class occupancy KPIs, add-class form, member count)
12. Profile & goals settings form with validation

**File map:**

- `server/index.js` — Express REST API: JWT auth middleware (login is a
  documented stub), class/trainer listings, transactional booking
  (`SELECT … FOR UPDATE` capacity check, waitlist when full, promotion
  on cancel), check-in, memberships, payments, progress logs and an
  admin overview. Prices are always read from the database, never
  trusted from the client.
- `db/schema.sql` — PostgreSQL schema: `users`, `trainers`, `classes`,
  `bookings`, `membership_plans`, `memberships`, `progress_logs`,
  `payments`, with constraints and indexes.
- Demo: `../../docs/demos/fittrack-fullstack/index.html`

**Run notes (sample):**

```bash
createdb fittrack
psql fittrack < db/schema.sql
npm install express pg jsonwebtoken
DATABASE_URL=postgres://localhost/fittrack JWT_SECRET=change-me node server/index.js
```

The API listens on `PORT` (default 3000). Seed `membership_plans`,
`trainers` and `classes` rows before booking; in production, verify
passwords with bcrypt before issuing JWTs.

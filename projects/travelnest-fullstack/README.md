# TravelNest — Travel Booking (Full Stack Sample)

A fictional travel booking platform sample: hotels + flights search, room/seat
selection, multi-step checkout, coupons, refunds, itinerary builder, reviews,
currency conversion and an admin dashboard.

- **Live demo:** `docs/demos/travelnest-fullstack/index.html` — single-file
  interactive demo with 18 working features (JavaScript state + localStorage).
- **Backend (this folder):** Node.js + Express REST API with PostgreSQL.

> Sample project for portfolio purposes. All hotels, airlines, prices and
> reviews are fictional. No real bookings or payments are processed.

## The 18 features

1. Destination search
2. Filters (type / price / rating)
3. Sorting (price, rating, name)
4. Hotel + flight cards (14 listings in the demo)
5. Detail modal with amenities
6. Room / seat-class selection
7. Date & guest picker with validation
8. Price calculation with taxes (12%) & service fee (5%)
9. Coupon codes — `TRAVEL10` (10% off), `FREEBAG` (free checked baggage on flights)
10. Wishlist
11. Multi-step booking checkout (traveller → payment → review)
12. Booking confirmation with reference (e.g. `TN-8F3K2A`)
13. My Trips list
14. Cancellation with refund calculation (14+ days 90% · 7–13 days 70% · 3–6 days 40% · <3 days 10%)
15. Itinerary builder (activities, 3-day plan, time-clash checks, totals)
16. Reviews + add your own review
17. Currency converter (USD / PKR / EUR / GBP, sample rates)
18. Admin dashboard (revenue, bookings, pending approvals, approve/cancel)

Plus toast notifications throughout the demo.

## Backend

| File | Purpose |
| --- | --- |
| `server.js` | Express API: validation, pricing, coupon, refund and admin logic |
| `schema.sql` | PostgreSQL tables (`listings`, `listing_options`, `bookings`, `wishlist`, `reviews`, `activities`, `itinerary_items`) + fictional seed data |

### Run locally

```bash
npm install express pg cors
createdb travelnest
psql postgres://localhost/travelnest -f schema.sql
DATABASE_URL=postgres://localhost/travelnest node server.js
# API on http://localhost:4000
```

### API routes

| Method | Route | Description |
| --- | --- | --- |
| GET | `/api/listings?search=&type=&minRating=&maxPrice=&sort=` | Search / filter / sort listings |
| GET | `/api/listings/:id` | Listing detail + options + reviews |
| POST | `/api/quote` | Price breakdown (base, baggage, discount, taxes, fee, total) |
| POST | `/api/bookings` | Create a booking, returns reference + price |
| GET | `/api/bookings?email=` | My Trips for a guest |
| POST | `/api/bookings/:reference/cancel` | Cancel with refund calculation |
| GET/POST/DELETE | `/api/wishlist` | Wishlist management |
| POST | `/api/listings/:id/reviews` | Add a review (validated 1–5 stars) |
| GET/PUT | `/api/itinerary` | 3-day itinerary plan (time-clash checked) |
| GET | `/api/convert?amount=&from=&to=` | Currency conversion (USD/PKR/EUR/GBP) |
| GET | `/api/admin/stats` | Revenue, counts, average booking value |
| GET | `/api/admin/bookings` | All bookings for the admin table |
| PATCH | `/api/admin/bookings/:reference` | Approve / cancel a booking |

### Pricing rules (shared by demo + API)

- Hotel base = nightly rate × room multiplier × nights
- Flight base = fare × seat-class multiplier × passengers, plus $35/passenger
  checked baggage (waived with `FREEBAG`)
- `TRAVEL10` takes 10% off the base; then 12% taxes + 5% service fee apply
- Refunds: 90% / 70% / 40% / 10% depending on days before check-in/departure

### Production notes

A live deployment would add: user authentication (JWT), admin route
protection, a real payment provider (e.g. Stripe) for charges/refunds,
live FX rates, and email confirmations. Those integration points are marked
with `NOTE:` comments in `server.js`.

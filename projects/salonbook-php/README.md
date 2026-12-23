# SalonBook — Salon & Spa Booking (PHP/MySQL)

Sample project by **Taha Solutions**. A complete booking system for a salon/spa:
services catalogue, stylist profiles, live slot availability, packages,
memberships, gift cards, coupons, loyalty points, reminders, reviews and an
admin day-schedule with revenue stats.

**Live demo:** `docs/demos/salonbook-php/index.html` (single-file, fictional data,
18 working features). This folder is the real backend behind it.

## Stack
- PHP 8 (no framework), PDO with prepared statements
- MySQL 8 / MariaDB
- **WordPress-ready:** the `SalonBook` class in `index.php` has zero framework
  dependencies — wrap it in a plugin shortcode or `register_rest_route()` and
  reuse the site's database credentials.

## Setup
```bash
mysql -u root -p < schema.sql          # creates DB, tables, seed data
DB_HOST=127.0.0.1 DB_NAME=salonbook DB_USER=root DB_PASS=secret \
  php -S localhost:8000 index.php
```

## API (JSON)
| Route | Method | Purpose |
|---|---|---|
| `?route=services&category=Hair&q=balayage` | GET | Catalogue search/filter |
| `?route=stylists` | GET | Stylist profiles + ratings |
| `?route=slots&stylist_id=1&date=2026-12-24&duration=60` | GET | Free time slots |
| `?route=book` | POST | Create booking (see below) |
| `?route=reschedule` / `?route=cancel` | POST | Move / cancel appointment |
| `?route=schedule&date=2026-12-24` | GET | Admin day view |
| `?route=revenue` | GET | Last-7-days revenue for the chart |

Booking body:
```json
{ "name": "Ayesha Khan", "phone": "0324-1234567", "service_id": 2,
  "stylist_id": 1, "date": "2026-12-24", "time": "11:00",
  "coupon": "GLOW20", "gift_card": "GIFT-1000",
  "redeem_points": true, "pay": "now" }
```

## How the hard parts work
- **No double-booking:** `book()` runs in a transaction and locks overlapping
  confirmed appointments for that stylist (`SELECT … FOR UPDATE`) before
  inserting; overlap test is `starts_at < new_end AND ends_at > new_start`,
  so back-to-back appointments are allowed but true clashes are rejected.
- **Pricing stack:** coupon % → loyalty points (1 pt = Rs 1) → gift-card
  balance, each capped so the total never goes below zero; all inside the
  same transaction, so a failed booking never burns points or gift balance.
- **Loyalty:** earn 1 point per Rs 100 spent; every earn/redeem is written to
  `loyalty_ledger` for audit.
- **Payments:** `pay: "now"` → `paid`, otherwise `pay_at_salon`; cancelling a
  paid booking flips it to `refunded`.
- **Admin toggles:** services/staff `is_active` flags hide them from booking
  instantly without deleting history.

## Files
- `index.php` — `SalonBook` class + tiny JSON router
- `schema.sql` — tables (services, stylists, clients, appointments, packages,
  memberships, gift_cards, coupons, loyalty_ledger, reviews) + seed data

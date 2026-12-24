# DinePOS — Restaurant POS & Inventory (PHP / MySQL)

> **Concept build.** DinePOS and the demo restaurant "Azure Fork" are fictional,
> created by Taha Solutions to demonstrate a restaurant point-of-sale system.
> No real restaurant, orders, customers or payments are involved.

A PHP 8 / MySQL 8 point-of-sale and back-office system for a single restaurant:
floor and table management, a kitchen display queue, billing with split bills,
recipe-driven inventory deduction, suppliers and purchase orders, staff shifts,
loyalty points, reservations, delivery orders, sales reports and a day-end
Z report — with an audit log over every money- or stock-moving action.

**Live demo:** `docs/demos/dinepos-php/index.html` — a single self-contained
HTML file running the same 22 features on fictional in-browser demo data.

## The 22 features

1. POS order screen with menu categories & search
2. Cart with per-line modifiers (spice level, paid extras, quantity)
3. Table management floor view (seat / reserve / cleaning / available)
4. Kitchen display queue with ticket timers and urgency flags
5. Order status flow: New → Preparing → Ready → Served → Completed
6. Billing with split-bill calculator (equal shares, rounding-safe)
7. Discounts, promo codes, tax and service charge
8. Cash & card payments with change calculation
9. Printable receipt view
10. Inventory stock levels against par levels
11. Low-stock alerts (threshold configurable in settings)
12. Suppliers directory
13. Purchase orders: Draft → Sent → Received (receiving adds stock)
14. Recipes with automatic ingredient deduction when an order is fired
15. Staff shifts with clock in / out
16. Customer loyalty points, tiers, earning and redemption
17. Reservations (book / confirm / seat / cancel)
18. Delivery orders with rider assignment and status flow
19. Sales reports: hourly curve, category mix, top dishes, payment mix
20. Day-end Z report (cash vs card, discounts, tax, open orders)
21. Settings: restaurant name, currency, tax, service, loyalty rate, thresholds
22. Audit log of every significant action

## Architecture

```
projects/dinepos-php/
├── README.md               ← this file
├── schema.sql              ← MySQL 8 schema + seed data (Azure Fork demo)
├── public/
│   └── index.php           ← front controller: routing, JSON responses, auth gate
└── src/
    ├── Database.php        ← PDO connection factory (prepared statements only)
    └── PosService.php      ← domain service: orders, billing, stock, Z report
```

- **No framework, no Composer dependencies** — plain PHP 8.1+ with PDO, so it
  runs on ordinary shared hosting. The front controller routes
  `METHOD /path` pairs to `PosService` methods and always answers JSON.
- **Transactions where money or stock moves.** Firing an order inserts the
  order, its lines and modifiers, deducts every recipe ingredient and writes
  the audit entry in one transaction — the kitchen never sees a ticket whose
  stock was not deducted, and stock never moves without an order.
- **Prices are snapshotted** onto order lines at fire time, so editing the
  menu never rewrites yesterday's bills or Z report.
- **Money is stored as integer minor units** (paisa) in the schema; the demo
  UI displays whole rupees. Tax/service/discount maths lives in one place
  (`PosService::billTotals`) so POS, receipt and Z report always agree.
- **Audit log** rows are append-only and written inside the same transaction
  as the action they describe.

## Running it for real

1. Create the database and load the schema:
   `mysql -u root -p < schema.sql`
2. Set credentials via environment variables (never commit them):
   `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
3. Serve the front controller:
   `php -S localhost:8000 -t public`
4. Point the POS front end at the JSON endpoints, e.g.
   `POST /api/orders`, `PATCH /api/orders/{id}/status`,
   `POST /api/orders/{id}/pay`, `GET /api/reports/z`.

Authentication (staff PIN / session), card-terminal integration and
multi-branch support are intentionally out of scope for this concept build;
the `staff` table and audit log are shaped so they can be added without
schema changes.

## Demo data honesty

Menu prices, stock levels, staff, customers, suppliers and sales figures in
both the demo page and `schema.sql` seed data are invented for demonstration.

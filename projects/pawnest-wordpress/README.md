# PawNest — Pet Store & Veterinary Booking Platform

> **Concept build — fictional brand, demo data.** PawNest was designed and built
> by **Taha Solutions** as a portfolio concept showing a complete
> WordPress + WooCommerce build for a pet store that also runs a veterinary
> clinic, grooming salon and loyalty programme. No real business, orders or
> payments are involved.

**Live demo:** `docs/demos/pawnest-wordpress/index.html` — a single
self-contained interactive page (inline CSS/JS, no external assets) that
recreates the customer-facing experience in the browser, including cart,
checkout, appointment booking, pet profiles and loyalty points, with
`localStorage` persistence standing in for the WordPress database.

**This folder** holds the representative production backend code that would
power the real site, written for code review: a WordPress plugin
(`pawnest-store.php`) plus focused classes for booking, loyalty and the REST
API under `includes/`.

## Stack

| Layer | Technology |
|---|---|
| CMS / commerce | WordPress 6.x + WooCommerce 8.x |
| Language | PHP 8.2 (strict types, typed returns) |
| Storefront | Custom theme (cream / warm orange / teal), block + classic templates |
| Data | WooCommerce products/orders; custom post types for pets, appointments, vaccination reminders |
| API | WordPress REST API (`pawnest/v1` namespace) for booking & loyalty |
| Payments | WooCommerce gateways (card, bank transfer, cash on delivery) |
| Subscriptions | WooCommerce Subscriptions-compatible autoship discount logic |
| Email | WooCommerce transactional email + reminder cron (`wp_schedule_event`) |

## Features (32)

Every feature below is implemented and usable in the interactive demo;
the PHP in this folder shows how the same behaviour is enforced server-side
in production.

1. **Sticky header & navigation** — logo, section links, wishlist/cart badges with live counts, and a mobile burger menu; fully responsive layout.
2. **Hero banner** — warm orange/amber + teal gradient hero with an inline-SVG paw-pattern, dual calls to action (shop / book a vet) and a "today's clinic board" card.
3. **Animated stats counters** — pets served, products, vets & groomers and average rating count up on load.
4. **Shop product grid** — 12 demo products with name, price, category, star rating, review count and imagery tiles.
5. **Stock & sale badges** — in-stock / low-stock ("only N left") / out-of-stock states, sale savings badges, and sold-out products cannot be added to cart.
6. **Live product search** — instant keyword filtering across product names and categories, with a result count and empty state.
7. **Category filter** — chip filters (Food, Toys, Beds & Homes, Care, Accessories) that combine with search.
8. **Product sorting** — featured, price low→high, price high→low, top rated, and name A–Z.
9. **Wishlist** — heart toggle on every product, header wishlist count, and a "wishlist only" shop filter.
10. **Product quick-view modal** — description, rating, stock, savings, PawPoints earn preview, add-to-cart and wishlist actions without leaving the shop.
11. **Cart drawer** — slide-in cart with line items, quantity +/− controls, item removal and live line totals.
12. **Free-shipping progress bar** — shows how much more to spend to unlock free delivery over $50 (otherwise $4.99), reflected in totals.
13. **Coupon code** — `PAW10` applies 10% off the subtotal, with success/error feedback; invalid codes are rejected.
14. **PawPoints redemption** — redeem 200 loyalty points for $10 off at cart, blocked with a message when the balance is too low.
15. **Checkout form with validation** — name, email, address and phone validated field-by-field with inline errors; payment method choice (COD / card / bank transfer).
16. **Order confirmation** — generated order number (e.g. `PN-2026-123456`), itemised totals, payment method, PawPoints earned and delivery estimate; cart clears after ordering.
17. **Grooming price calculator** — package + pet-size surcharge + optional add-ons (de-shedding, teeth, flea bath) with a live itemised quote, addable to cart.
18. **Autoship subscription toggle** — pick a food product, quantity and delivery frequency; toggling autoship applies a 15% discount with per-delivery and per-year savings, added to cart as a subscription line.
19. **Vet appointment booking** — choose veterinarian, service (with prices), date and a time slot; pre-booked slots are disabled in the slot picker.
20. **Appointment validation & confirmation** — name, pet, future-date and slot are validated with inline errors; successful bookings confirm via toast and appear in "My appointments".
21. **My appointments list** — upcoming appointments sorted by date/time with vet, service and status, each cancellable (which frees the slot again).
22. **Pet profile manager (add)** — add a pet with name, species, age and weight, validated (age 0–40, weight 0.1–120 kg).
23. **Pet profile list & delete** — species-icon profile cards with age/weight, deletable; the vaccination form's pet dropdown stays in sync.
24. **Vaccination reminders (add)** — reminder per pet and vaccine type (rabies, DHPP, FVRCP, etc.) with a due date.
25. **Vaccination tracking** — due-in/overdue badges (flagged within 14 days), mark-complete and delete actions.
26. **Loyalty programme display** — PawPoints balance, membership tier (Bronze/Silver/Gold), progress bar to the next tier, and a balance that grows automatically with every order (1 point per $1).
27. **Customer reviews** — review cards with star ratings, reviewer name and pet, in a responsive grid.
28. **Add-review form** — name, 1–5 star rating and review text with validation; new reviews publish instantly at the top of the list.
29. **FAQ accordion** — smooth expand/collapse answers on delivery, rescheduling, autoship, returns and PawPoints.
30. **Newsletter signup** — email validation with inline error and a welcome toast offering 10% off.
31. **Toast notifications** — non-blocking success/error feedback for cart, wishlist, booking, coupon, order and form actions.
32. **Persistence** — cart, wishlist, pet profiles, appointments, vaccination reminders and PawPoints persist in `localStorage` across page refreshes (in production: WooCommerce sessions + user meta / custom post types).

## Architecture

```
pawnest-wordpress/
├── pawnest-store.php          # Plugin bootstrap: CPTs, hooks, coupon, cron
├── includes/
│   ├── class-booking.php      # Appointment availability, validation, booking, cancellation
│   ├── class-loyalty.php      # PawPoints earn/redeem, tiers, WooCommerce order hooks
│   └── class-rest-api.php     # pawnest/v1 REST routes (slots, book, pets, points)
└── README.md
```

**How the demo and the code relate**

- The demo page is the *storefront experience*: everything a customer sees
  and clicks, recreated client-side so it can be tried instantly with no
  install. Demo data (products, vets, slots) is seeded in JavaScript;
  `localStorage` replaces the database.
- The PHP is the *production counterpart*: the same rules (slot conflicts,
  coupon value, points earn/redeem rates, validation ranges) enforced
  server-side inside WordPress/WooCommerce, where they cannot be tampered
  with. For example, the demo greys out booked slots; `class-booking.php`
  re-checks availability inside a locked query before saving, and the REST
  layer exposes the identical operations to the theme and a future mobile app.
- Pricing rules are shared constants in spirit: free shipping ≥ $50,
  `PAW10` = 10%, autoship = 15%, 1 point per $1, 200 points = $10.

**Data model (production)**

- WooCommerce `product` / `shop_order` — catalogue, cart, checkout, coupons.
- `pawnest_pet` CPT — pet profiles owned by a customer (`_owner_id`, species, age, weight).
- `pawnest_appointment` CPT — vet bookings (`_vet_id`, `_service`, `_date`, `_slot`, `_status`).
- `pawnest_vaccination` CPT — reminders (`_pet_id`, `_vaccine`, `_due_date`, `_done`).
- User meta `_pawnest_points` — loyalty balance, with an audit log table
  (`wp_pawnest_points_log`) recording every earn/redeem event.

## Running the demo

Open `docs/demos/pawnest-wordpress/index.html` in any browser — no build
step, no server, no external assets. Try coupon `PAW10`, book a vet slot,
add a pet, then refresh the page to see persistence in action.

## Notes

Concept build by Taha Solutions (WordPress / WooCommerce development).
Fictional brand and demo data throughout; prices in USD for illustration.

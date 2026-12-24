# Wanderly — Cross-Platform Travel App (Concept build)

A fictional Flutter / React Native style travel app shown in **two phone frames
side by side — Android and iOS — running the same app on one shared state**.
Heart a destination, book a trip, switch language or toggle dark mode on either
phone and the other updates instantly, with a live sync-activity feed between
the frames.

- **Live demo:** `docs/demos/wanderly-crossplatform/index.html` — single
  self-contained HTML file (inline CSS/JS, no external assets or CDN),
  responsive, state persisted in `localStorage`, with a reset button.
- **App source (this folder):** representative Flutter/Dart code in
  `lib/main.dart` mirroring the demo's models, shared-state store, pricing
  rules and screens.

> Concept build for portfolio purposes. Wanderly is a fictional brand; all
> destinations, prices, reviews and payments are sample/mock data. No real
> bookings or payments are processed.

## The 28 features

1. Dual Android + iOS phone frames with one shared, synced state and a live sync-activity log
2. Destination search (name / country / category)
3. Filters — category chips, budget, minimum rating
4. Sorting — popularity, price low→high / high→low, top rated
5. Destination cards (8 places) with rating, review count, weather and price
6. Destination detail screen with description and highlights
7. 4-day weather widget (mock forecast per destination)
8. Traveller reviews + post your own star review
9. Interactive mock map with tappable destination pins
10. Wishlist that syncs between both phones
11. 3-step booking flow (dates & guests → payment → review) with a shared draft — start on one phone, finish on the other
12. Calendar date-range picker (January 2027 mock)
13. Travellers steppers — adults, children, rooms, airport-transfer toggle
14. Price calculation — nights × rooms, 12% taxes, 5% service fee, transfer
15. Promo codes — `WANDER10` (10% off stays), `FLYFREE` (free airport transfer)
16. Payments mock — card with validation, wallet, or points + card
17. Booking confirmation with reference (e.g. `WND-7K2QX`) and reward points
18. My Trips list (seeded trip + new bookings, visible on both phones)
19. Cancellation with tiered refunds (14+ days 90% · 7–13 days 70% · 3–6 days 40% · <3 days 10%)
20. Itinerary builder — add/remove activities by day and time, running cost total, clear plan
21. Share/copy — destination, trip summary and full itinerary to clipboard
22. Currency converter (USD / PKR / EUR / GBP / AED, sample rates) + display-currency switch that re-prices the whole app
23. Language toggle EN ⇄ اردو (Urdu labels), synced across devices
24. Notifications inbox with unread badges and mark-all-read, synced
25. Profile editing (name/email) + Wanderly Rewards points balance
26. Support chat with FAQ quick questions and keyword auto-replies, synced
27. Offline mode toggle — cached trips/saved places, booking and chat paused
28. Dark mode toggle, applied to both phones

Plus toast notifications throughout and a demo-data reset.

## How the sync works

One `state` object (wishlist, trips, itinerary, notifications, reviews,
profile, settings, booking draft) drives both phone renders. Navigation,
search and filters are per-phone — like two devices signed in to the same
account — while every data change re-renders both phones and appends to the
sync log. In the real app this maps to one Flutter/React Native codebase with
a shared account backend (e.g. Firebase / REST + push notifications).

## Project structure

| File | Purpose |
| --- | --- |
| `lib/main.dart` | Representative Flutter app: `Destination`/`Trip` models, `WanderlyStore` (ChangeNotifier shared state), pricing/promo/refund logic, currency + i18n helpers, Explore/Detail/Booking/Trips screens |

### Run the demo

Open `docs/demos/wanderly-crossplatform/index.html` in any browser, or serve
the `docs/` folder with any static host.

### Run the Flutter app (full project)

```bash
flutter create wanderly && cp lib/main.dart wanderly/lib/main.dart
cd wanderly && flutter run   # Android or iOS device/emulator
```

### Pricing rules (shared by demo + Dart)

- Base = nightly rate × nights × rooms; `WANDER10` takes 10% off the base
- Airport transfer $25, free with `FLYFREE`
- Then 12% taxes + 5% service fee; reward points = 1 per $1 spent
- Refunds: 90% / 70% / 40% / 10% depending on days before check-in

## Production notes

A production build would add: real maps SDK (Google Maps/Mapbox), live
inventory and payments (Stripe), push notifications (FCM/APNs), offline cache
with background sync, full Urdu localisation with RTL layout, and store
release pipelines for Google Play and the App Store from the single codebase.

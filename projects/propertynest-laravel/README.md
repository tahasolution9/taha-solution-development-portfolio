# PropertyNest — Real Estate Platform (Laravel sample)

> **Fictional sample project by Taha Solutions.** PropertyNest is not a real
> business: every property, price, agent and area statistic in the demo and
> seed data is invented to demonstrate Laravel development. Nothing here is
> a real listing, valuation or lending offer.

**Interactive demo:** `docs/demos/propertynest-laravel/index.html` in this
repository (open it in a browser, or view it from the portfolio site). The
demo runs entirely client-side; favourites, viewings, enquiries, saved
searches and admin decisions persist in `localStorage`.

**Stack:** Laravel, Eloquent, Blade, MySQL, auth middleware, policies/gates
(`can:moderate-listings`), form validation, query scopes.

## Features (12)

1. **Property listings grid** — 12 sample listings with price, beds/baths,
   area, type and status badges (For sale / New / Reduced / Under offer).
2. **Search** by keyword or area across title, area, type and features.
3. **Filters + sorting** — type, price range (Rs lakh/crore bands), minimum
   bedrooms; sort by price, beds or floor area.
4. **Area browse** — a map-style panel of clickable neighbourhood zones
   (CSS grid, no external map tiles) that filters the listings.
5. **Property detail view** — gallery placeholders, features list, agent card,
   shortcuts to book a viewing / enquire / estimate a mortgage.
6. **Favourites** — toggle on any card, dedicated favourites view, persisted.
7. **Viewing booking** — date/time validation (future date, slot clash
   check), "my viewings" list with cancel.
8. **Agent profiles** — rating, patch and live-listing count, plus a
   contact-agent enquiry form.
9. **Mortgage calculator** — price, deposit %, rate and term → monthly
   payment, amount borrowed, total interest and total repaid.
10. **Saved searches** — save the current filters, re-apply in one tap, delete.
11. **Enquiry inbox** — sent enquiries listed with status (Sent / Replied).
12. **Admin approvals** — pending-listing queue with approve/reject and KPI
    stats (live, pending, favourites, viewings); approved listings publish
    straight to the grid.

## File map

```
docs/demos/propertynest-laravel/index.html        Interactive browser demo (12 features)
projects/propertynest-laravel/
├── routes/web.php                               Public, auth and admin route groups
├── app/Http/Controllers/PropertyController.php  Search/filter/sort queries, area zones,
│                                                detail view, validated listing submission
├── app/Models/Property.php                      Relationships, scopes (approved, search,
│                                                priceBetween, minBeds…), price formatter
├── database/migrations/
│   └── 2026_12_22_000001_create_properties_table.php
│                                                agents, properties, favourites, viewings,
│                                                enquiries, saved_searches
└── README.md                                    This file
```

The controller/model/migration shown are representative of the full build:
the remaining controllers referenced in `routes/web.php` (favourites,
viewings, enquiries, saved searches, mortgage, admin approvals) follow the
same validation + Eloquent patterns.

## Run notes

The demo needs no build step — open
`docs/demos/propertynest-laravel/index.html` in any modern browser.

To run the Laravel side in a fresh Laravel app: copy `routes/web.php`, the
controller, model and migration into the matching folders, point `.env` at a
MySQL database, then:

```bash
php artisan migrate
php artisan serve
```

Prices are stored as `price_lakh` (100 lakh = 1 crore) so bands and sorting
stay integer-simple; `Property::$formatted_price` renders them for display.

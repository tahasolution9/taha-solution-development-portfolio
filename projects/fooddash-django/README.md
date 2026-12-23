# FoodDash — Food Delivery (Django Sample)

Fictional sample project by **Taha Solutions**, built to demonstrate Django
development. All restaurants, orders and figures are demo data — no real food,
orders or payments.

**Live demo:** `docs/demos/fooddash-django/index.html` (single-file interactive
front end in the Taha Solutions navy/blue/cyan theme).

## Features (18, all working in the demo)
1. Restaurant search (name, cuisine, dish)
2. Cuisine filters + sort (rating / speed / fee / minimum) + open-now toggle
3. Restaurant detail & menu
4. Menu item variants (Regular/Large/Family) + add-ons
5. Cart with quantities (one restaurant per order)
6. Promo codes — `FOOD20` (20% off, cap Rs 400), `FREEDEL` (free delivery)
7. Checkout with saved address + payment method (cash / card / wallet)
8. Order placement & confirmation
9. Live tracking timeline with status advance
10. Offers page (one-tap promo apply)
11. Favourites
12. Reorder a past order
13. Star ratings & reviews (updates restaurant rating)
14. Address book CRUD with default address
15. Wallet balance, top-ups, transactions, pay-from-wallet
16. Rider view — assigned orders, pick up, mark delivered, earnings
17. Admin orders management (status + rider assignment)
18. Admin menu availability toggles + 7-day sales analytics chart

## Backend (Django)
`fooddash/models.py` — Restaurant, MenuItem, ItemVariant, AddOn, Favourite,
Address, PromoCode, Wallet, WalletTransaction, Order, OrderItem, Review.
Order status flows Placed → Confirmed → Preparing → On the way → Delivered.

`fooddash/views.py` — JSON API views: search/filter/sort, menu detail,
favourites, promo validation, atomic checkout with wallet debit and
minimum-order check, tracking, reorder, reviews, address CRUD, wallet top-up,
rider queue, admin analytics and menu toggles.

`fooddash/urls.py` — routes under `/api/` (include in project URLconf).

## Run locally
```bash
pip install django
django-admin startproject config .
# add "fooddash" to INSTALLED_APPS, include fooddash.urls under api/
python manage.py makemigrations fooddash && python manage.py migrate
python manage.py runserver
```

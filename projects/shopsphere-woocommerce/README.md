# ShopSphere — E-commerce Store (WordPress / WooCommerce sample)

Fictional sample project by Taha Solutions. ShopSphere is not a real store:
all products, prices, reviews, orders and sales figures are sample data
created to demonstrate WooCommerce development. No real client work or
results are claimed.

Interactive demo: `docs/demos/shopsphere-woocommerce/index.html` in this
repository (open it in a browser, or via the portfolio's ShopSphere demo
link once published).

**Stack:** WordPress, WooCommerce, PHP (hooks, filters, shortcodes, AJAX),
WordPress REST API, user/post meta, sanitization & escaping, nonce checks.
The browser demo mirrors the same flows client-side with localStorage.

## Features (12)

1. Product catalogue grid — 14 sample products with categories, prices and ratings
2. Live search as you type
3. Category + price-range filters and sorting (price, rating, name)
4. Product quick-view/detail modal with quantity and size/colour variant picker
5. Cart page with quantity editing, remove and totals
6. Coupon codes (`WELCOME10`, `FREESHIP`) with validation
7. Wishlist toggle + wishlist view
8. Multi-step checkout with validation (details → payment method → review)
9. Order placement + order confirmation with order number
10. My Orders list with status timeline advancement
11. Product reviews — read and submit, with the rating updating live
12. Stock badges (in stock / low / out) + admin stats view (revenue, orders,
    top products, low-stock alerts, weekly revenue bar chart)

## File map

| File | What it is |
|---|---|
| `shopsphere-store.php` | Representative custom WooCommerce plugin: plugin header, stock-badge hooks (`woocommerce_single_product_summary`, shop loop), custom coupon validation filter (`woocommerce_coupon_is_valid`), `[shopsphere_wishlist]` shortcode, nonce-protected AJAX wishlist toggle, low-stock `admin_notices`, and REST routes `GET /wp-json/shopsphere/v1/orders` and `GET /wp-json/shopsphere/v1/stats`. |
| `README.md` | This file. |
| `../../docs/demos/shopsphere-woocommerce/index.html` | Standalone interactive demo of all 12 features (client-side, localStorage). |
| `../../docs/demos/shared.css` | Shared demo framework styles the demo builds on. |

Catalogue, cart, checkout, orders and reviews are WooCommerce core
responsibilities; the plugin shows the custom layer a store would add on
top — stock badges, promotion rules, wishlist and reporting endpoints.
All plugin input is sanitized (`absint`, `sanitize_text_field`,
`wp_unslash`), all output escaped (`esc_html`, `esc_attr`, `esc_url`,
`wp_kses_post`), AJAX is nonce-checked, and REST routes use permission
callbacks (logged-in customers see only their own orders; stats require
the `manage_woocommerce` capability).

## Run notes

Demo (no setup): open `docs/demos/shopsphere-woocommerce/index.html` in a
browser. Cart, wishlist, orders, reviews and stock changes persist in
localStorage; clearing site data resets the sample.

Plugin (representative code):

1. Use a local/staging WordPress site with WooCommerce installed and active.
2. Copy `shopsphere-store.php` into `wp-content/plugins/shopsphere-store/`.
3. Activate **ShopSphere Store (Sample)** under Plugins.
4. Create the `WELCOME10` (10% off) and `FREESHIP` (free shipping) coupons
   under WooCommerce → Marketing → Coupons to exercise the validation rules.
5. Add `[shopsphere_wishlist]` to a page to render a logged-in user's
   wishlist; visit `/wp-json/shopsphere/v1/stats` as a shop manager for
   the stats endpoint.

This is demonstration code for a fictional sample — review and harden it
before any production use.

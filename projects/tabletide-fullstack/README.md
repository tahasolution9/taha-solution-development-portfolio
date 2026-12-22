# TableTide — Restaurant Reservations & Ordering (Full Stack sample)

Fictional sample project by Taha Solutions. Interactive demo:
`docs/demos/tabletide-fullstack/` in this repository.

**Stack:** Node.js, Express, PostgreSQL, JWT auth, transactional checkout.

**Features (10):** menu search · category/vegetarian filters · favourites ·
table reservation with slots · validated confirmation · cart with
quantities · promo codes · checkout with order types · live order
tracking · staff status advancement.

**Code:** `server/index.js` (REST API), `db/schema.sql` (PostgreSQL schema).
Prices are always read from the database at checkout, never trusted from
the client.

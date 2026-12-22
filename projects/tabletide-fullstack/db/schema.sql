-- TableTide schema (sample) — PostgreSQL
CREATE TABLE users (
    id            SERIAL PRIMARY KEY,
    name          TEXT NOT NULL,
    email         TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'customer' CHECK (role IN ('customer','staff')),
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE menu_items (
    id            SERIAL PRIMARY KEY,
    name          TEXT NOT NULL,
    category      TEXT NOT NULL,
    description   TEXT NOT NULL DEFAULT '',
    price         INTEGER NOT NULL CHECK (price >= 0),  -- whole rupees
    is_vegetarian BOOLEAN NOT NULL DEFAULT FALSE,
    rating        NUMERIC(2,1) NOT NULL DEFAULT 5.0,
    is_available  BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE reservations (
    id               SERIAL PRIMARY KEY,
    reference        TEXT UNIQUE NOT NULL DEFAULT 'RES-' || substr(md5(random()::text), 1, 6),
    reservation_date DATE NOT NULL,
    slot             TEXT NOT NULL,
    guests           INTEGER NOT NULL CHECK (guests BETWEEN 1 AND 30),
    name             TEXT NOT NULL,
    phone            TEXT NOT NULL,
    seating          TEXT NOT NULL DEFAULT 'Indoor',
    created_at       TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (reservation_date, slot, seating)  -- no double-booked slots
);

CREATE TABLE orders (
    id         SERIAL PRIMARY KEY,
    reference  TEXT UNIQUE NOT NULL DEFAULT 'TT-' || substr(md5(random()::text), 1, 6),
    user_id    INTEGER NOT NULL REFERENCES users(id),
    order_type TEXT NOT NULL CHECK (order_type IN ('dine_in','takeaway','delivery')),
    subtotal   INTEGER NOT NULL,
    discount   INTEGER NOT NULL DEFAULT 0,
    total      INTEGER NOT NULL,
    status     TEXT NOT NULL DEFAULT 'received'
               CHECK (status IN ('received','preparing','quality_check','ready','delivered')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE order_items (
    order_id     INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    menu_item_id INTEGER NOT NULL REFERENCES menu_items(id),
    qty          INTEGER NOT NULL CHECK (qty BETWEEN 1 AND 20),
    unit_price   INTEGER NOT NULL,
    PRIMARY KEY (order_id, menu_item_id)
);

CREATE TABLE favourites (
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    menu_item_id INTEGER NOT NULL REFERENCES menu_items(id) ON DELETE CASCADE,
    PRIMARY KEY (user_id, menu_item_id)
);

CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_menu_category ON menu_items(category) WHERE is_available;

-- TravelNest — PostgreSQL schema (fictional sample project)
-- Apply with:  psql "$DATABASE_URL" -f schema.sql

BEGIN;

CREATE TABLE IF NOT EXISTS listings (
    id            TEXT PRIMARY KEY,               -- e.g. 'h1' hotel, 'f1' flight
    type          TEXT NOT NULL CHECK (type IN ('hotel', 'flight')),
    name          TEXT NOT NULL,
    place         TEXT NOT NULL,                  -- city / route description
    tag           TEXT,
    description   TEXT,
    amenities     TEXT[] NOT NULL DEFAULT '{}',
    base_price    NUMERIC(10, 2) NOT NULL CHECK (base_price >= 0),  -- USD / night or / person
    rating        NUMERIC(2, 1) NOT NULL DEFAULT 0 CHECK (rating BETWEEN 0 AND 5),
    review_count  INTEGER NOT NULL DEFAULT 0,
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS listing_options (
    id                SERIAL PRIMARY KEY,
    listing_id        TEXT NOT NULL REFERENCES listings (id) ON DELETE CASCADE,
    name              TEXT NOT NULL,              -- room type or seat class
    note              TEXT,
    price_multiplier  NUMERIC(5, 2) NOT NULL DEFAULT 1 CHECK (price_multiplier > 0),
    capacity          INTEGER NOT NULL DEFAULT 2 CHECK (capacity BETWEEN 1 AND 6),
    UNIQUE (listing_id, name)
);

CREATE TABLE IF NOT EXISTS bookings (
    id              SERIAL PRIMARY KEY,
    reference       TEXT NOT NULL UNIQUE,         -- e.g. TN-8F3K2A
    listing_id      TEXT NOT NULL REFERENCES listings (id),
    option_id       INTEGER NOT NULL REFERENCES listing_options (id),
    guest_name      TEXT NOT NULL,
    email           TEXT NOT NULL,
    phone           TEXT NOT NULL,
    notes           TEXT,
    checkin         DATE NOT NULL,                -- check-in or departure date
    checkout        DATE NOT NULL,                -- equals checkin for flights
    guests          INTEGER NOT NULL CHECK (guests BETWEEN 1 AND 6),
    coupons         TEXT[] NOT NULL DEFAULT '{}', -- e.g. {TRAVEL10,FREEBAG}
    payment_method  TEXT NOT NULL DEFAULT 'card',
    base_amount     NUMERIC(10, 2) NOT NULL,
    baggage_amount  NUMERIC(10, 2) NOT NULL DEFAULT 0,
    discount_amount NUMERIC(10, 2) NOT NULL DEFAULT 0,
    taxes           NUMERIC(10, 2) NOT NULL DEFAULT 0,   -- 12%
    service_fee     NUMERIC(10, 2) NOT NULL DEFAULT 0,   -- 5%
    total           NUMERIC(10, 2) NOT NULL,
    status          TEXT NOT NULL DEFAULT 'confirmed'
                    CHECK (status IN ('pending', 'confirmed', 'cancelled')),
    refund_amount   NUMERIC(10, 2),
    refund_pct      INTEGER CHECK (refund_pct BETWEEN 0 AND 100),
    cancelled_at    TIMESTAMPTZ,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT now(),
    CHECK (checkout >= checkin)
);
CREATE INDEX IF NOT EXISTS idx_bookings_email  ON bookings (email);
CREATE INDEX IF NOT EXISTS idx_bookings_status ON bookings (status);

CREATE TABLE IF NOT EXISTS wishlist (
    email       TEXT NOT NULL,
    listing_id  TEXT NOT NULL REFERENCES listings (id) ON DELETE CASCADE,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (email, listing_id)
);

CREATE TABLE IF NOT EXISTS reviews (
    id          SERIAL PRIMARY KEY,
    listing_id  TEXT NOT NULL REFERENCES listings (id) ON DELETE CASCADE,
    author      TEXT NOT NULL,
    rating      INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    body        TEXT NOT NULL CHECK (char_length(body) >= 4),
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_reviews_listing ON reviews (listing_id);

CREATE TABLE IF NOT EXISTS activities (
    id      TEXT PRIMARY KEY,
    name    TEXT NOT NULL,
    hours   NUMERIC(4, 1) NOT NULL CHECK (hours > 0),
    cost    NUMERIC(10, 2) NOT NULL CHECK (cost >= 0)   -- USD per person
);

CREATE TABLE IF NOT EXISTS itinerary_items (
    id           SERIAL PRIMARY KEY,
    email        TEXT NOT NULL,
    day_index    INTEGER NOT NULL CHECK (day_index BETWEEN 0 AND 2),  -- 3-day plan
    activity_id  TEXT NOT NULL REFERENCES activities (id),
    start_time   TIME NOT NULL,
    created_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (email, day_index, start_time)          -- no two activities at the same time
);
CREATE INDEX IF NOT EXISTS idx_itinerary_email ON itinerary_items (email);

-- ---------- Sample seed data (fictional) ----------
INSERT INTO listings (id, type, name, place, tag, description, amenities, base_price, rating, review_count) VALUES
  ('h1', 'hotel',  'Azure Bay Resort & Spa',     'Maldives · North Malé Atoll', 'Beachfront',     'Overwater villas and a private lagoon (sample).', ARRAY['Private beach','Infinity pool','Breakfast','Wi-Fi','Spa'], 420, 4.9, 1284),
  ('h2', 'hotel',  'The Grand Crescent Hotel',   'Lahore, Pakistan · Gulberg',  'City favourite', 'Five-star city hotel with rooftop dining (sample).', ARRAY['Rooftop restaurant','Gym','Wi-Fi','Parking'], 95, 4.7, 862),
  ('h3', 'hotel',  'Pinecrest Mountain Lodge',   'Hunza Valley, Pakistan',      'Mountain view',  'Wooden lodge facing snow peaks (sample).', ARRAY['Bonfire deck','Guided hikes','Breakfast'], 68, 4.8, 431),
  ('h4', 'hotel',  'Skyline Suites Dubai',       'Dubai, UAE · Downtown',       'Skyline view',   'High-rise suites near the fountains (sample).', ARRAY['Rooftop pool','Gym','Wi-Fi','Concierge'], 210, 4.6, 1930),
  ('f1', 'flight', 'SkyNest Air SN-204',         'Lahore (LHE) → Dubai (DXB)',  'Non-stop · 3h 25m', 'Morning non-stop with meals (sample).', ARRAY['Meal','Entertainment','Wi-Fi'], 189, 4.6, 3402),
  ('f2', 'flight', 'Indus Wings IW-118',         'Karachi (KHI) → Lahore (LHE)','Non-stop · 1h 45m', 'Domestic hop with flexible changes (sample).', ARRAY['Snack & drink'], 62, 4.4, 1876),
  ('f3', 'flight', 'Crescent Airways CA-77',     'Islamabad (ISB) → London (LHR)','Non-stop · 7h 50m','Long-haul service, two meals (sample).', ARRAY['2 meals','Movies','Wi-Fi'], 485, 4.7, 2950)
ON CONFLICT (id) DO NOTHING;

INSERT INTO listing_options (listing_id, name, note, price_multiplier, capacity) VALUES
  ('h1', 'Deluxe King Room',   'Garden view · 42 m²',        1.00, 2),
  ('h1', 'Overwater Villa',    'Lagoon deck · glass floor',  1.80, 3),
  ('h1', 'Family Suite',       '2 bedrooms · lounge',        2.40, 5),
  ('h2', 'Standard Room',      'City view · 30 m²',          1.00, 2),
  ('h2', 'Executive Room',     'Lounge access',              1.50, 2),
  ('h2', 'Presidential Suite', 'Terrace · butler service',   3.20, 4),
  ('f1', 'Economy',            'Standard seat · 7 kg cabin', 1.00, 6),
  ('f1', 'Premium Economy',    'Extra legroom',              1.60, 6),
  ('f1', 'Business',           'Lie-flat · lounge access',   3.10, 6),
  ('f3', 'Economy',            '31-inch seat pitch',         1.00, 6),
  ('f3', 'Business',           'Lie-flat suite · lounge',    3.40, 6)
ON CONFLICT (listing_id, name) DO NOTHING;

INSERT INTO activities (id, name, hours, cost) VALUES
  ('a1', 'Old City Heritage Walk',          3.0, 25),
  ('a2', 'Street Food Tasting Tour',        2.5, 35),
  ('a3', 'Sunset Harbour Cruise',           2.0, 49),
  ('a4', 'Local Art & Craft Workshop',      2.0, 30),
  ('a5', 'Sunrise Viewpoint Hike',          4.0, 20),
  ('a6', 'Grand Bazaar Shopping Trip',      3.0, 15),
  ('a7', 'Spa & Hammam Session',            1.5, 55),
  ('a8', 'Photography Walk with Guide',     2.0, 40)
ON CONFLICT (id) DO NOTHING;

COMMIT;

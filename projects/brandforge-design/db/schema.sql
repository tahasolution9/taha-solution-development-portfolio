-- BrandForge — PostgreSQL schema (representative)
-- Concept build by Taha Solutions · Fictional brand, demo data

CREATE TABLE clients (
    id          BIGSERIAL PRIMARY KEY,
    name        TEXT        NOT NULL,
    email       TEXT        NOT NULL UNIQUE,
    whatsapp    TEXT,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE brand_kits (
    id          BIGSERIAL PRIMARY KEY,
    client_id   BIGINT REFERENCES clients(id) ON DELETE SET NULL,
    name        TEXT        NOT NULL,
    brand_name  TEXT        NOT NULL,
    tagline     TEXT        NOT NULL DEFAULT '',
    mark_index  SMALLINT    NOT NULL DEFAULT 0 CHECK (mark_index BETWEEN 0 AND 5),
    font_index  SMALLINT    NOT NULL DEFAULT 0 CHECK (font_index BETWEEN 0 AND 3),
    primary_hex CHAR(7)     NOT NULL CHECK (primary_hex ~ '^#[0-9A-Fa-f]{6}$'),
    accent_hex  CHAR(7)     NOT NULL CHECK (accent_hex  ~ '^#[0-9A-Fa-f]{6}$'),
    ink_hex     CHAR(7)     NOT NULL CHECK (ink_hex     ~ '^#[0-9A-Fa-f]{6}$'),
    cream_hex   CHAR(7)     NOT NULL DEFAULT '#FFF6EC',
    gold_hex    CHAR(7)     NOT NULL DEFAULT '#E9A13B',
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE templates (
    id          BIGSERIAL PRIMARY KEY,
    name        TEXT NOT NULL,
    category    TEXT NOT NULL CHECK (category IN
                  ('Logo','Social','Print','Packaging','Book','YouTube')),
    keywords    TEXT NOT NULL DEFAULT '',
    gradient    TEXT NOT NULL DEFAULT ''
);

CREATE TABLE favourites (
    client_id   BIGINT NOT NULL REFERENCES clients(id)   ON DELETE CASCADE,
    template_id BIGINT NOT NULL REFERENCES templates(id) ON DELETE CASCADE,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (client_id, template_id)
);

CREATE TABLE orders (
    id          BIGSERIAL PRIMARY KEY,
    client_id   BIGINT REFERENCES clients(id) ON DELETE SET NULL,
    brand_kit_id BIGINT REFERENCES brand_kits(id) ON DELETE SET NULL,
    service     TEXT NOT NULL CHECK (service IN
                  ('Logo & Graphic Design','Social Media Design','Business Card',
                   'Flyer','Packaging / Label','Book Cover','YouTube Thumbnail',
                   'Full Brand Kit')),
    budget_usd  NUMERIC(10,2) CHECK (budget_usd IS NULL OR budget_usd >= 5),
    message     TEXT NOT NULL CHECK (char_length(message) >= 10),
    status      TEXT NOT NULL DEFAULT 'brief_received' CHECK (status IN
                  ('brief_received','in_design','in_revision','delivered','closed')),
    quoted_usd  NUMERIC(10,2),
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE order_services (
    order_id    BIGINT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    service     TEXT   NOT NULL,
    price_usd   NUMERIC(10,2) NOT NULL CHECK (price_usd >= 0),
    PRIMARY KEY (order_id, service)
);

CREATE TABLE revisions (
    id          BIGSERIAL PRIMARY KEY,
    order_id    BIGINT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    round       SMALLINT NOT NULL CHECK (round >= 1),
    note        TEXT NOT NULL,
    done        BOOLEAN NOT NULL DEFAULT FALSE,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (order_id, round)
);

CREATE TABLE deliverables (
    id          BIGSERIAL PRIMARY KEY,
    order_id    BIGINT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    label       TEXT NOT NULL,
    ready       BOOLEAN NOT NULL DEFAULT FALSE,
    file_url    TEXT,
    UNIQUE (order_id, label)
);

CREATE INDEX idx_brand_kits_client  ON brand_kits(client_id);
CREATE INDEX idx_orders_status      ON orders(status);
CREATE INDEX idx_revisions_order    ON revisions(order_id);
CREATE INDEX idx_deliverables_order ON deliverables(order_id);
CREATE INDEX idx_templates_category ON templates(category);

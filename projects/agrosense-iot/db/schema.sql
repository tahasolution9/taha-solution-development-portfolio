-- AgroSense database schema (concept build — fictional brand, demo code)
-- SQLite/PostgreSQL-compatible core tables for zones, nodes, readings,
-- irrigation events, schedules, fertiliser tasks and alerts.

CREATE TABLE zones (
    id            TEXT PRIMARY KEY,          -- 'A'..'F'
    name          TEXT NOT NULL,
    crop          TEXT NOT NULL,
    area_acres    REAL NOT NULL,
    auto_threshold_pct REAL NOT NULL DEFAULT 28
);

CREATE TABLE sensor_nodes (
    id            TEXT PRIMARY KEY,          -- 'SM-03'
    zone_id       TEXT NOT NULL REFERENCES zones(id),
    node_type     TEXT NOT NULL,             -- soil_moisture | temp_humidity | flow | weather
    battery_pct   INTEGER NOT NULL DEFAULT 100,
    last_seen_at  INTEGER                    -- unix epoch of last MQTT message
);

CREATE TABLE readings (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    node_id           TEXT NOT NULL REFERENCES sensor_nodes(id),
    zone_id           TEXT NOT NULL REFERENCES zones(id),
    soil_moisture_pct REAL NOT NULL,
    temperature_c     REAL,
    humidity_pct      REAL,
    battery_pct       INTEGER,
    rssi_dbm          INTEGER,
    recorded_at       INTEGER NOT NULL
);
CREATE INDEX idx_readings_zone_time ON readings (zone_id, recorded_at DESC);

CREATE TABLE irrigation_events (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    zone_id       TEXT NOT NULL REFERENCES zones(id),
    started_at    INTEGER NOT NULL,
    duration_min  INTEGER NOT NULL,
    litres        INTEGER NOT NULL,
    mode          TEXT NOT NULL              -- manual | scheduled | auto
);

CREATE TABLE schedules (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    zone_id       TEXT NOT NULL REFERENCES zones(id),
    days          TEXT NOT NULL,             -- 'Mon,Wed,Fri'
    start_time    TEXT NOT NULL,             -- '06:00'
    duration_min  INTEGER NOT NULL DEFAULT 30,
    enabled       INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE fertiliser_tasks (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    zone_id       TEXT REFERENCES zones(id),
    task          TEXT NOT NULL,
    due_date      TEXT NOT NULL,
    amount_kg     REAL,
    done          INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE alerts (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    zone_id       TEXT REFERENCES zones(id),
    kind          TEXT NOT NULL,             -- dry | battery | pump_fault | info
    message       TEXT NOT NULL,
    created_at    INTEGER NOT NULL,
    resolved      INTEGER NOT NULL DEFAULT 0
);

-- Seed the six demo zones (matches the dashboard demo data)
INSERT INTO zones (id, name, crop, area_acres) VALUES
    ('A', 'Zone A — North Wheat',   'Wheat',      14),
    ('B', 'Zone B — Cotton Rows',   'Cotton',     11),
    ('C', 'Zone C — Maize Block',   'Maize',      16),
    ('D', 'Zone D — Orchard Edge',  'Citrus',      8),
    ('E', 'Zone E — Vegetable Beds','Vegetables',  6),
    ('F', 'Zone F — Sugarcane',     'Sugarcane',  18);

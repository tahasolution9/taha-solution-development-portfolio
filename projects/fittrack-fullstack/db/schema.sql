-- FitTrack Studio schema (fictional sample) — PostgreSQL
-- Gym/fitness class booking: users, trainers, classes, bookings,
-- memberships, progress logs and payments.

CREATE TABLE users (
    id            SERIAL PRIMARY KEY,
    name          TEXT NOT NULL,
    email         TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'member' CHECK (role IN ('member','admin')),
    level         TEXT NOT NULL DEFAULT 'Beginner'
                  CHECK (level IN ('Beginner','Intermediate','Advanced')),
    goal          TEXT NOT NULL DEFAULT 'Build muscle',
    target_weight NUMERIC(5,1) CHECK (target_weight BETWEEN 30 AND 300),
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE trainers (
    id         SERIAL PRIMARY KEY,
    name       TEXT NOT NULL,
    specialty  TEXT NOT NULL,
    experience TEXT NOT NULL DEFAULT '',
    rating     NUMERIC(2,1) NOT NULL DEFAULT 5.0 CHECK (rating BETWEEN 0 AND 5)
);

CREATE TABLE classes (
    id         SERIAL PRIMARY KEY,
    name       TEXT NOT NULL,
    type       TEXT NOT NULL CHECK (type IN ('Strength','Cardio','HIIT','Yoga','Spin','Pilates')),
    day        TEXT NOT NULL CHECK (day IN ('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')),
    starts_at  TIME NOT NULL,
    trainer_id INTEGER NOT NULL REFERENCES trainers(id),
    capacity   INTEGER NOT NULL CHECK (capacity BETWEEN 1 AND 100),
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE bookings (
    id         SERIAL PRIMARY KEY,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    class_id   INTEGER NOT NULL REFERENCES classes(id) ON DELETE CASCADE,
    status     TEXT NOT NULL DEFAULT 'booked' CHECK (status IN ('booked','waitlist','cancelled')),
    checked_in BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (user_id, class_id)  -- one active booking/waitlist spot per member per class
);

CREATE TABLE membership_plans (
    id            TEXT PRIMARY KEY,               -- 'basic' | 'pro' | 'elite'
    name          TEXT NOT NULL,
    monthly_price INTEGER NOT NULL CHECK (monthly_price >= 0)  -- whole rupees
);

CREATE TABLE memberships (
    id         SERIAL PRIMARY KEY,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    plan_id    TEXT NOT NULL REFERENCES membership_plans(id),
    status     TEXT NOT NULL DEFAULT 'pending_payment'
               CHECK (status IN ('pending_payment','active','cancelled')),
    started_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (user_id)  -- one current membership per member
);

CREATE TABLE progress_logs (
    id         SERIAL PRIMARY KEY,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    weight_kg  NUMERIC(5,1) NOT NULL CHECK (weight_kg BETWEEN 30 AND 300),
    workouts   INTEGER NOT NULL DEFAULT 0 CHECK (workouts BETWEEN 0 AND 14),
    logged_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE payments (
    id          SERIAL PRIMARY KEY,
    reference   TEXT UNIQUE NOT NULL DEFAULT 'INV-' || substr(md5(random()::text), 1, 6),
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    description TEXT NOT NULL,
    amount      INTEGER NOT NULL CHECK (amount >= 0),  -- whole rupees, set server-side
    status      TEXT NOT NULL DEFAULT 'unpaid' CHECK (status IN ('unpaid','paid')),
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    paid_at     TIMESTAMPTZ
);

CREATE INDEX idx_classes_day_type   ON classes(day, type);
CREATE INDEX idx_bookings_class     ON bookings(class_id, status);
CREATE INDEX idx_bookings_user      ON bookings(user_id);
CREATE INDEX idx_progress_user      ON progress_logs(user_id, logged_at);
CREATE INDEX idx_payments_user      ON payments(user_id, status);

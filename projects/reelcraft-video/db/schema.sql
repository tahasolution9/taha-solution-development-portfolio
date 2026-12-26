-- ReelCraft — production Postgres schema (representative).
-- Concept build by Taha Solutions. Fictional brand, demo data.
-- Maps to api/server.js + api/render-jobs.js.

CREATE TYPE project_type AS ENUM ('wedding', 'product', 'explainer', 'ad', 'ai');
CREATE TYPE scene_type   AS ENUM ('hook', 'product', 'demo', 'wedding',
                                  'explainer', 'testimonial', 'cta');
CREATE TYPE render_status AS ENUM ('queued', 'rendering', 'complete', 'cancelled', 'failed');
CREATE TYPE brief_status  AS ENUM ('new', 'quoted', 'accepted', 'declined');

CREATE TABLE clients (
    id          BIGSERIAL PRIMARY KEY,
    name        TEXT NOT NULL,
    email       CITEXT NOT NULL UNIQUE,
    whatsapp    TEXT,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE projects (
    id             BIGSERIAL PRIMARY KEY,
    client_id      BIGINT REFERENCES clients(id) ON DELETE SET NULL,
    name           TEXT NOT NULL,
    type           project_type NOT NULL,
    title_overlay  TEXT,
    caption_text   TEXT,
    caption_style  TEXT NOT NULL DEFAULT 'bold'
                   CHECK (caption_style IN ('bold', 'classic', 'neon', 'minimal')),
    grade_preset   TEXT NOT NULL DEFAULT 'warm'
                   CHECK (grade_preset IN ('none', 'warm', 'cinema', 'vivid', 'mono')),
    music_track    TEXT,
    music_volume   SMALLINT NOT NULL DEFAULT 70 CHECK (music_volume BETWEEN 0 AND 100),
    aspect_ratio   TEXT NOT NULL DEFAULT '16:9' CHECK (aspect_ratio IN ('16:9', '9:16', '1:1')),
    transition     TEXT NOT NULL DEFAULT 'fade'
                   CHECK (transition IN ('fade', 'zoom', 'slide', 'none')),
    watermark_on   BOOLEAN NOT NULL DEFAULT TRUE,
    watermark_pos  TEXT NOT NULL DEFAULT 'wm-tr',
    client_approved BOOLEAN NOT NULL DEFAULT FALSE,
    approved_at    TIMESTAMPTZ,
    poster_thumbnail_url TEXT,
    created_at     TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at     TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- Ordered timeline clips; position is rewritten on reorder (feature 5).
CREATE TABLE timeline_clips (
    id           BIGSERIAL PRIMARY KEY,
    project_id   BIGINT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    position     SMALLINT NOT NULL,
    scene        scene_type NOT NULL,
    duration_sec SMALLINT NOT NULL CHECK (duration_sec BETWEEN 2 AND 15),
    UNIQUE (project_id, position)
);

CREATE TABLE revision_comments (
    id          BIGSERIAL PRIMARY KEY,
    project_id  BIGINT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    author      TEXT NOT NULL DEFAULT 'client',
    body        TEXT NOT NULL CHECK (char_length(body) BETWEEN 1 AND 140),
    at_sec      NUMERIC(8, 2) NOT NULL DEFAULT 0,
    resolved    BOOLEAN NOT NULL DEFAULT FALSE,
    resolved_at TIMESTAMPTZ,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE render_jobs (
    id               BIGSERIAL PRIMARY KEY,
    project_id       BIGINT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    resolution       SMALLINT NOT NULL CHECK (resolution IN (720, 1080, 2160)),
    format           TEXT NOT NULL CHECK (format IN ('mp4', 'mov', 'webm', 'gif')),
    grade_preset     TEXT NOT NULL,
    duration_sec     SMALLINT NOT NULL,
    estimated_size_mb NUMERIC(10, 1) NOT NULL,
    actual_size_mb   NUMERIC(10, 1),
    status           render_status NOT NULL DEFAULT 'queued',
    progress         SMALLINT NOT NULL DEFAULT 0 CHECK (progress BETWEEN 0 AND 100),
    output_url       TEXT,
    created_at       TIMESTAMPTZ NOT NULL DEFAULT now(),
    completed_at     TIMESTAMPTZ
);

CREATE TABLE delivery_checklist_items (
    id          BIGSERIAL PRIMARY KEY,
    project_id  BIGINT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    label       TEXT NOT NULL,
    done        BOOLEAN NOT NULL DEFAULT FALSE,
    done_at     TIMESTAMPTZ,
    UNIQUE (project_id, label)
);

CREATE TABLE briefs (
    id          BIGSERIAL PRIMARY KEY,
    name        TEXT NOT NULL,
    email       CITEXT NOT NULL,
    video_type  TEXT NOT NULL,
    budget_usd  NUMERIC(10, 2),
    message     TEXT NOT NULL CHECK (char_length(message) >= 20),
    estimate_usd NUMERIC(10, 2),
    status      brief_status NOT NULL DEFAULT 'new',
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX idx_projects_type        ON projects (type);
CREATE INDEX idx_clips_project_pos    ON timeline_clips (project_id, position);
CREATE INDEX idx_comments_project     ON revision_comments (project_id, resolved);
CREATE INDEX idx_renders_project      ON render_jobs (project_id, status);
CREATE INDEX idx_briefs_status        ON briefs (status, created_at DESC);

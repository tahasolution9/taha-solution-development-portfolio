-- ClientFlow CRM — concept build (fictional brand, demo data only)
-- PostgreSQL schema for the representative Node/Express backend.
-- All seed people, companies and figures below are invented for demonstration.

CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS citext;

CREATE TABLE IF NOT EXISTS workspaces (
  id          UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  name        TEXT NOT NULL DEFAULT 'ClientFlow CRM',
  currency    TEXT NOT NULL DEFAULT '$',
  accent      TEXT NOT NULL DEFAULT 'cyan' CHECK (accent IN ('cyan', 'blue', 'teal')),
  created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS users (
  id            UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  workspace_id  UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
  name          TEXT NOT NULL,
  email         CITEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,               -- bcrypt hash, never plaintext
  role          TEXT NOT NULL DEFAULT 'Sales Rep'
                CHECK (role IN ('Admin', 'Sales Rep', 'Viewer')),
  created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS role_permissions (
  role       TEXT NOT NULL CHECK (role IN ('Admin', 'Sales Rep', 'Viewer')),
  permission TEXT NOT NULL,
  allowed    BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (role, permission)
);

CREATE TABLE IF NOT EXISTS companies (
  id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  workspace_id UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
  name         TEXT NOT NULL,
  industry     TEXT,
  city         TEXT,
  employee_count INTEGER CHECK (employee_count > 0),
  created_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (workspace_id, name)
);

CREATE TABLE IF NOT EXISTS contacts (
  id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  workspace_id UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
  company_id   UUID REFERENCES companies(id) ON DELETE SET NULL,
  name         TEXT NOT NULL,
  email        CITEXT,
  status       TEXT NOT NULL DEFAULT 'Lead'
               CHECK (status IN ('Lead', 'Qualified', 'Customer', 'Churned')),
  engagement   SMALLINT NOT NULL DEFAULT 5 CHECK (engagement BETWEEN 0 AND 10),
  lead_score   SMALLINT NOT NULL DEFAULT 0 CHECK (lead_score BETWEEN 0 AND 100),
  created_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_at   TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_contacts_workspace_status ON contacts (workspace_id, status);
CREATE INDEX IF NOT EXISTS idx_contacts_search ON contacts
  USING gin (to_tsvector('simple', name || ' ' || coalesce(email::text, '')));

CREATE TABLE IF NOT EXISTS tags (
  id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  workspace_id UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
  name         TEXT NOT NULL,
  UNIQUE (workspace_id, name)
);

CREATE TABLE IF NOT EXISTS contact_tags (
  contact_id UUID NOT NULL REFERENCES contacts(id) ON DELETE CASCADE,
  tag_id     UUID NOT NULL REFERENCES tags(id) ON DELETE CASCADE,
  PRIMARY KEY (contact_id, tag_id)
);

CREATE TABLE IF NOT EXISTS deals (
  id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  workspace_id UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
  company_id   UUID REFERENCES companies(id) ON DELETE SET NULL,
  contact_id   UUID REFERENCES contacts(id) ON DELETE SET NULL,
  owner_id     UUID REFERENCES users(id) ON DELETE SET NULL,
  title        TEXT NOT NULL,
  value_cents  BIGINT NOT NULL DEFAULT 0 CHECK (value_cents >= 0),
  stage        TEXT NOT NULL DEFAULT 'Lead'
               CHECK (stage IN ('Lead', 'Qualified', 'Proposal', 'Negotiation', 'Won', 'Lost')),
  close_date   DATE,
  created_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_at   TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_deals_workspace_stage ON deals (workspace_id, stage);

CREATE TABLE IF NOT EXISTS tasks (
  id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  workspace_id UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
  assignee_id  UUID REFERENCES users(id) ON DELETE SET NULL,
  contact_id   UUID REFERENCES contacts(id) ON DELETE SET NULL,
  deal_id      UUID REFERENCES deals(id) ON DELETE SET NULL,
  title        TEXT NOT NULL,
  due_date     DATE NOT NULL,
  priority     TEXT NOT NULL DEFAULT 'Medium' CHECK (priority IN ('Low', 'Medium', 'High')),
  done         BOOLEAN NOT NULL DEFAULT FALSE,
  created_at   TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_tasks_due ON tasks (workspace_id, due_date) WHERE NOT done;

CREATE TABLE IF NOT EXISTS notes (
  id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  workspace_id UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
  author_id    UUID REFERENCES users(id) ON DELETE SET NULL,
  contact_id   UUID REFERENCES contacts(id) ON DELETE SET NULL,
  title        TEXT NOT NULL,
  body         TEXT NOT NULL DEFAULT '',
  pinned       BOOLEAN NOT NULL DEFAULT FALSE,
  created_at   TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS activities (
  id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  workspace_id UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
  actor_id     UUID REFERENCES users(id) ON DELETE SET NULL,
  contact_id   UUID REFERENCES contacts(id) ON DELETE SET NULL,
  deal_id      UUID REFERENCES deals(id) ON DELETE SET NULL,
  kind         TEXT NOT NULL DEFAULT 'note',  -- call | email | meeting | stage_change | system
  body         TEXT NOT NULL,
  created_at   TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS email_templates (
  id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  workspace_id UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
  slug         TEXT NOT NULL,
  subject      TEXT NOT NULL,   -- supports {{name}} {{company}} {{sender}}
  body         TEXT NOT NULL,
  UNIQUE (workspace_id, slug)
);

CREATE TABLE IF NOT EXISTS notifications (
  id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  workspace_id UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
  user_id      UUID REFERENCES users(id) ON DELETE CASCADE,
  body         TEXT NOT NULL,
  read_at      TIMESTAMPTZ,
  created_at   TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS audit_log (
  id           BIGSERIAL PRIMARY KEY,
  workspace_id UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
  actor_id     UUID REFERENCES users(id) ON DELETE SET NULL,
  action       TEXT NOT NULL,   -- e.g. 'deal.stage_changed', 'contact.imported'
  detail       JSONB NOT NULL DEFAULT '{}'::jsonb,
  created_at   TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_audit_workspace_time ON audit_log (workspace_id, created_at DESC);

-- ---------------------------------------------------------------------------
-- Fictional demo seed (matches the interactive concept-build demo)
-- ---------------------------------------------------------------------------
INSERT INTO workspaces (id, name) VALUES
  ('00000000-0000-4000-8000-000000000001', 'ClientFlow CRM')
ON CONFLICT (id) DO NOTHING;

INSERT INTO companies (workspace_id, name, industry, city, employee_count) VALUES
  ('00000000-0000-4000-8000-000000000001', 'Northwind Studio',   'Design agency',   'Austin',   42),
  ('00000000-0000-4000-8000-000000000001', 'BrightMart Retail',  'Retail',          'Chicago', 180),
  ('00000000-0000-4000-8000-000000000001', 'Harbor Legal Group', 'Legal',           'Boston',   65),
  ('00000000-0000-4000-8000-000000000001', 'Summit Fitness',     'Health & fitness','Denver',   30),
  ('00000000-0000-4000-8000-000000000001', 'PixelForge Games',   'Gaming',          'Seattle',  95),
  ('00000000-0000-4000-8000-000000000001', 'GreenLeaf Organics', 'Food & beverage', 'Portland', 54)
ON CONFLICT (workspace_id, name) DO NOTHING;

INSERT INTO role_permissions (role, permission, allowed) VALUES
  ('Admin',     'view', TRUE),  ('Admin',     'create', TRUE),
  ('Admin',     'edit', TRUE),  ('Admin',     'delete', TRUE),
  ('Admin',     'export', TRUE),('Admin',     'manage_team', TRUE),
  ('Admin',     'settings', TRUE),
  ('Sales Rep', 'view', TRUE),  ('Sales Rep', 'create', TRUE),
  ('Sales Rep', 'edit', TRUE),  ('Sales Rep', 'delete', FALSE),
  ('Sales Rep', 'export', TRUE),('Sales Rep', 'manage_team', FALSE),
  ('Sales Rep', 'settings', FALSE),
  ('Viewer',    'view', TRUE),  ('Viewer',    'create', FALSE),
  ('Viewer',    'edit', FALSE), ('Viewer',    'delete', FALSE),
  ('Viewer',    'export', FALSE),('Viewer',  'manage_team', FALSE),
  ('Viewer',    'settings', FALSE)
ON CONFLICT (role, permission) DO NOTHING;

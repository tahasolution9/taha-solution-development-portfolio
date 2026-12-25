-- LexVault PostgreSQL schema (concept build — fictional brand, demo data)
-- Firms, users, matters, versioned documents, share links and an
-- append-only audit log.

CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS citext;

CREATE TABLE firms (
  id            UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  name          TEXT NOT NULL,
  slug          TEXT UNIQUE NOT NULL,
  plan          TEXT NOT NULL DEFAULT 'chambers'
                CHECK (plan IN ('vault', 'chambers', 'firmwide')),
  region        TEXT NOT NULL DEFAULT 'eu-west-2',
  retention_years INT NOT NULL DEFAULT 6,
  created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE users (
  id            UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  firm_id       UUID NOT NULL REFERENCES firms(id),
  name          TEXT NOT NULL,
  email         CITEXT NOT NULL,
  role          TEXT NOT NULL CHECK (role IN
                ('partner','associate','paralegal','external_counsel','auditor')),
  status        TEXT NOT NULL DEFAULT 'invited'
                CHECK (status IN ('invited','active','deactivated')),
  mfa_enrolled  BOOLEAN NOT NULL DEFAULT FALSE,
  expires_at    TIMESTAMPTZ,            -- external counsel auto-expire
  created_at    TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (firm_id, email)
);

-- Role x permission matrix (mirrors the demo's access-control grid)
CREATE TABLE role_permissions (
  role       TEXT NOT NULL,
  permission TEXT NOT NULL CHECK (permission IN
             ('view','download','upload','share_external','delete','manage_users')),
  allowed    BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (role, permission)
);

INSERT INTO role_permissions (role, permission, allowed) VALUES
  ('partner','view',TRUE),('partner','download',TRUE),('partner','upload',TRUE),
  ('partner','share_external',TRUE),('partner','delete',TRUE),('partner','manage_users',TRUE),
  ('associate','view',TRUE),('associate','download',TRUE),('associate','upload',TRUE),
  ('associate','share_external',TRUE),
  ('paralegal','view',TRUE),('paralegal','download',TRUE),('paralegal','upload',TRUE),
  ('external_counsel','view',TRUE),('external_counsel','download',TRUE),
  ('auditor','view',TRUE);

CREATE TABLE matters (
  id          UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  firm_id     UUID NOT NULL REFERENCES firms(id),
  ref         TEXT NOT NULL,                       -- e.g. HV-2026-041
  title       TEXT NOT NULL,
  client      TEXT NOT NULL,
  practice_area TEXT NOT NULL,
  lead_user_id UUID REFERENCES users(id),
  status      TEXT NOT NULL DEFAULT 'open'
              CHECK (status IN ('open','discovery','in_court','closing','closed')),
  legal_hold  BOOLEAN NOT NULL DEFAULT FALSE,
  closed_at   TIMESTAMPTZ,
  created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (firm_id, ref)
);

CREATE TABLE documents (
  id            UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  matter_id     UUID NOT NULL REFERENCES matters(id),
  name          TEXT NOT NULL,
  file_type     TEXT NOT NULL,
  current_version INT NOT NULL DEFAULT 1,
  deleted_at    TIMESTAMPTZ,                       -- recycle bin / undo
  created_by    UUID REFERENCES users(id),
  created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE document_versions (
  id            UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  document_id   UUID NOT NULL REFERENCES documents(id),
  version       INT NOT NULL,
  s3_key        TEXT NOT NULL,                     -- firms/{slug}/matters/{ref}/{uuid}
  s3_version_id TEXT,                              -- S3 object version
  size_bytes    BIGINT NOT NULL,
  sha256        TEXT NOT NULL,
  change_note   TEXT,
  uploaded_by   UUID REFERENCES users(id),
  created_at    TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (document_id, version)
);

CREATE TABLE share_links (
  id            UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  document_id   UUID NOT NULL REFERENCES documents(id),
  token_hash    TEXT UNIQUE NOT NULL,              -- SHA-256 of the bearer token
  permission    TEXT NOT NULL CHECK (permission IN
                ('view','view_download','comment','edit')),
  recipient_email TEXT,
  require_signin BOOLEAN NOT NULL DEFAULT TRUE,
  expires_at    TIMESTAMPTZ NOT NULL,
  revoked_at    TIMESTAMPTZ,
  created_by    UUID REFERENCES users(id),
  created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- Append-only audit log: the application role gets INSERT/SELECT only.
CREATE TABLE audit_events (
  id          BIGSERIAL PRIMARY KEY,
  firm_id     UUID NOT NULL REFERENCES firms(id),
  actor_id    UUID REFERENCES users(id),
  actor_label TEXT NOT NULL,                       -- survives user deletion
  action      TEXT NOT NULL,                       -- upload, share.create, backup.run...
  target      TEXT,
  metadata    JSONB NOT NULL DEFAULT '{}',
  ip_address  INET,
  created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX idx_matters_firm_status   ON matters (firm_id, status);
CREATE INDEX idx_documents_matter      ON documents (matter_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_versions_document     ON document_versions (document_id, version DESC);
CREATE INDEX idx_share_links_expiry    ON share_links (expires_at) WHERE revoked_at IS NULL;
CREATE INDEX idx_audit_firm_time       ON audit_events (firm_id, created_at DESC);

-- REVOKE UPDATE, DELETE ON audit_events FROM lexvault_app;
-- GRANT  INSERT, SELECT ON audit_events TO lexvault_app;

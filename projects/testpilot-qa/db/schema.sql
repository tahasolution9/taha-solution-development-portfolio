-- TestPilot QA command centre — PostgreSQL schema (concept build, fictional brand)
CREATE TABLE test_cases (
  id         SERIAL PRIMARY KEY,
  title      TEXT NOT NULL,
  module     TEXT NOT NULL,               -- Auth | Checkout | Search | Profile | Payments | API
  priority   TEXT NOT NULL DEFAULT 'Medium'
             CHECK (priority IN ('Critical','High','Medium','Low')),
  steps      TEXT NOT NULL DEFAULT '',
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE builds (
  id          SERIAL PRIMARY KEY,
  version     TEXT NOT NULL,              -- e.g. 'v2.4.0 (build 312)'
  note        TEXT NOT NULL DEFAULT '',
  environment TEXT NOT NULL DEFAULT 'Staging'
              CHECK (environment IN ('Staging','Production')),
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE test_runs (
  id          SERIAL PRIMARY KEY,
  name        TEXT NOT NULL,
  environment TEXT NOT NULL DEFAULT 'Staging'
              CHECK (environment IN ('Staging','Production')),
  build_id    INTEGER REFERENCES builds(id),
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE run_results (
  run_id       INTEGER NOT NULL REFERENCES test_runs(id) ON DELETE CASCADE,
  test_case_id INTEGER NOT NULL REFERENCES test_cases(id) ON DELETE CASCADE,
  result       TEXT CHECK (result IN ('Pass','Fail','Blocked')),
  evidence_url TEXT,                      -- screenshot / recording link
  executed_at  TIMESTAMPTZ,
  PRIMARY KEY (run_id, test_case_id)
);

CREATE TABLE bugs (
  id         SERIAL PRIMARY KEY,
  title      TEXT NOT NULL,
  severity   TEXT NOT NULL DEFAULT 'Medium'
             CHECK (severity IN ('Critical','High','Medium','Low')),
  status     TEXT NOT NULL DEFAULT 'New'
             CHECK (status IN ('New','In Progress','Fixed','Retest','Closed')),
  assignee   TEXT,
  build_id   INTEGER REFERENCES builds(id),
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),  -- defect ageing = CURRENT_DATE - created_at
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE device_matrix (
  id       SERIAL PRIMARY KEY,
  platform TEXT NOT NULL,                 -- Windows 11 | Android 14 | iPhone iOS 17 | Mac macOS
  browser  TEXT NOT NULL,                 -- Chrome | Edge | Firefox | Safari | Samsung Internet
  tested   BOOLEAN NOT NULL DEFAULT FALSE,
  UNIQUE (platform, browser)
);

CREATE TABLE exploratory_sessions (
  id         SERIAL PRIMARY KEY,
  charter    TEXT NOT NULL,
  notes      TEXT NOT NULL DEFAULT '',
  minutes    INTEGER NOT NULL DEFAULT 25,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_bugs_status_severity ON bugs (status, severity);
CREATE INDEX idx_run_results_run ON run_results (run_id, result);

INSERT INTO device_matrix (platform, browser, tested) VALUES
  ('Windows 11','Chrome',TRUE), ('Windows 11','Edge',TRUE), ('Windows 11','Firefox',FALSE),
  ('Android 14','Chrome',TRUE), ('Android 14','Samsung Internet',TRUE),
  ('iPhone iOS 17','Safari',FALSE), ('iPhone iOS 17','Chrome',TRUE),
  ('Mac macOS','Safari',TRUE), ('Mac macOS','Chrome',FALSE), ('Mac macOS','Firefox',TRUE);

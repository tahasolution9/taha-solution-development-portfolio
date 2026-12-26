// TestPilot — representative Node/Express API (concept build, fictional brand)
// The live demo is fully client-side; this shows the production-shaped backend.
"use strict";
const express = require("express");
const { Pool } = require("pg");
const testRuns = require("./test-runs");

const app = express();
const pool = new Pool({ connectionString: process.env.DATABASE_URL });
app.use(express.json());
app.use((req, _res, next) => { req.db = pool; next(); });

app.get("/api/health", (_req, res) => res.json({ ok: true, service: "testpilot-qa" }));

// Dashboard KPIs: pass rate, open bugs by severity, device coverage
app.get("/api/dashboard", async (req, res, next) => {
  try {
    const [results, bugs, devices] = await Promise.all([
      req.db.query(`SELECT result, COUNT(*)::int AS n FROM run_results
                    WHERE run_id = (SELECT MAX(id) FROM test_runs) GROUP BY result`),
      req.db.query(`SELECT severity, COUNT(*)::int AS n FROM bugs
                    WHERE status <> 'Closed' GROUP BY severity`),
      req.db.query(`SELECT COUNT(*) FILTER (WHERE tested)::int AS tested,
                           COUNT(*)::int AS total FROM device_matrix`),
    ]);
    const by = Object.fromEntries(results.rows.map(r => [r.result, r.n]));
    const done = (by.Pass || 0) + (by.Fail || 0) + (by.Blocked || 0);
    res.json({
      passRate: done ? Math.round((by.Pass || 0) / done * 100) : 0,
      results: by,
      openBugsBySeverity: Object.fromEntries(bugs.rows.map(r => [r.severity, r.n])),
      deviceCoverage: devices.rows[0].total
        ? Math.round(devices.rows[0].tested / devices.rows[0].total * 100) : 0,
    });
  } catch (e) { next(e); }
});

// Release readiness: same formula as the demo calculator
app.post("/api/readiness", (req, res) => {
  const { passRate = 0, openCritical = 0, coverage = 0, smokePassed = false } = req.body || {};
  let score = Math.round(passRate * 0.5 + coverage * 0.3 + (smokePassed ? 20 : 0) - openCritical * 15);
  score = Math.max(0, Math.min(100, score));
  const verdict = openCritical > 0 ? "do-not-release"
    : score >= 85 ? "release-ready" : score >= 65 ? "release-with-caution" : "not-ready";
  res.json({ score, verdict });
});

// QA engagement quote: smoke $15 / full pass $49 / multi-platform $99
app.post("/api/quote", (req, res) => {
  const { scope = "full", platforms = ["Windows"], retestRounds = 0 } = req.body || {};
  const base = { smoke: 15, full: 49, multi: 99 }[scope] ?? 49;
  const total = base + Math.max(0, platforms.length - 1) * 15 + Math.max(0, retestRounds) * 10;
  res.json({ currency: "USD", base, platforms, retestRounds, total });
});

app.use("/api", testRuns);
app.use((err, _req, res, _next) => res.status(500).json({ error: err.message }));

if (require.main === module) {
  const port = process.env.PORT || 3000;
  app.listen(port, () => console.log(`TestPilot API on :${port}`));
}
module.exports = app;

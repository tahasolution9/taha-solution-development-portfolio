// TestPilot routes: test cases, runs/execution, bugs, device matrix, builds.
// Representative Express router (concept build, fictional brand, demo data).
"use strict";
const express = require("express");
const router = express.Router();
const PRIORITIES = ["Critical", "High", "Medium", "Low"];
const SEVERITIES = PRIORITIES;
const BUG_STATUSES = ["New", "In Progress", "Fixed", "Retest", "Closed"];
const RESULTS = ["Pass", "Fail", "Blocked"];

/* ---- Test case library: search + module/priority filter, CRUD ---- */
router.get("/test-cases", async (req, res, next) => {
  try {
    const { q = "", module: mod = "", priority = "" } = req.query;
    const { rows } = await req.db.query(
      `SELECT * FROM test_cases
        WHERE ($1 = '' OR title ILIKE '%' || $1 || '%' OR steps ILIKE '%' || $1 || '%')
          AND ($2 = '' OR module = $2) AND ($3 = '' OR priority = $3)
        ORDER BY id`, [q, mod, priority]);
    res.json(rows);
  } catch (e) { next(e); }
});
router.post("/test-cases", async (req, res, next) => {
  try {
    const { title, module: mod, priority = "Medium", steps = "" } = req.body || {};
    if (!title || !PRIORITIES.includes(priority))
      return res.status(422).json({ error: "title and a valid priority are required" });
    const { rows } = await req.db.query(
      "INSERT INTO test_cases (title, module, priority, steps) VALUES ($1,$2,$3,$4) RETURNING *",
      [title, mod, priority, steps]);
    res.status(201).json(rows[0]);
  } catch (e) { next(e); }
});
router.put("/test-cases/:id", async (req, res, next) => {
  try {
    const { title, module: mod, priority, steps } = req.body || {};
    const { rows } = await req.db.query(
      `UPDATE test_cases SET title=$1, module=$2, priority=$3, steps=$4
        WHERE id=$5 RETURNING *`, [title, mod, priority, steps, req.params.id]);
    rows.length ? res.json(rows[0]) : res.status(404).json({ error: "test case not found" });
  } catch (e) { next(e); }
});
router.delete("/test-cases/:id", async (req, res, next) => {
  try {
    await req.db.query("DELETE FROM test_cases WHERE id=$1", [req.params.id]);
    res.status(204).end();
  } catch (e) { next(e); }
});

/* ---- Runs: builder, regression suites, Pass/Fail/Blocked execution ---- */
router.post("/runs", async (req, res, next) => {
  try {
    const { name = "Test run", environment = "Staging", caseIds = [], suite = null } = req.body || {};
    let ids = caseIds;
    if (suite) { // regression selector: priority or module suite, or full
      const { rows } = await req.db.query(
        "SELECT id FROM test_cases WHERE $1='all' OR priority=$1 OR module=$1", [suite]);
      ids = rows.map(r => r.id);
    }
    if (!ids.length) return res.status(422).json({ error: "select at least one test case" });
    const run = (await req.db.query(
      "INSERT INTO test_runs (name, environment) VALUES ($1,$2) RETURNING *",
      [name, environment])).rows[0];
    for (const caseId of ids)
      await req.db.query("INSERT INTO run_results (run_id, test_case_id) VALUES ($1,$2)",
        [run.id, caseId]);
    res.status(201).json({ ...run, caseIds: ids });
  } catch (e) { next(e); }
});
router.patch("/runs/:runId/results/:caseId", async (req, res, next) => {
  try {
    const { result, evidenceUrl = null } = req.body || {};
    if (!RESULTS.includes(result))
      return res.status(422).json({ error: "result must be Pass, Fail or Blocked" });
    const { rows } = await req.db.query(
      `UPDATE run_results SET result=$1, evidence_url=$2, executed_at=NOW()
        WHERE run_id=$3 AND test_case_id=$4 RETURNING *`,
      [result, evidenceUrl, req.params.runId, req.params.caseId]);
    rows.length ? res.json(rows[0]) : res.status(404).json({ error: "run case not found" });
  } catch (e) { next(e); }
});

/* ---- Bugs: add/edit, severity & status workflow, search/filter/sort ---- */
router.get("/bugs", async (req, res, next) => {
  try {
    const { q = "", status = "", sort = "severity" } = req.query;
    const order = sort === "age" ? "created_at ASC" : sort === "title" ? "title ASC"
      : "CASE severity WHEN 'Critical' THEN 0 WHEN 'High' THEN 1 WHEN 'Medium' THEN 2 ELSE 3 END";
    const { rows } = await req.db.query(
      `SELECT *, (CURRENT_DATE - created_at::date) AS age_days FROM bugs
        WHERE ($1='' OR title ILIKE '%'||$1||'%' OR assignee ILIKE '%'||$1||'%')
          AND ($2='' OR status=$2) ORDER BY ${order}`, [q, status]);
    res.json(rows);
  } catch (e) { next(e); }
});
router.post("/bugs", async (req, res, next) => {
  try {
    const { title, severity = "Medium", status = "New", assignee = null } = req.body || {};
    if (!title || !SEVERITIES.includes(severity) || !BUG_STATUSES.includes(status))
      return res.status(422).json({ error: "title, valid severity and status are required" });
    const { rows } = await req.db.query(
      "INSERT INTO bugs (title, severity, status, assignee) VALUES ($1,$2,$3,$4) RETURNING *",
      [title, severity, status, assignee]);
    res.status(201).json(rows[0]);
  } catch (e) { next(e); }
});
router.patch("/bugs/:id", async (req, res, next) => {
  try {
    const { title, severity, status, assignee } = req.body || {};
    if (status && !BUG_STATUSES.includes(status))
      return res.status(422).json({ error: "invalid bug status" });
    const { rows } = await req.db.query(
      `UPDATE bugs SET title=COALESCE($1,title), severity=COALESCE($2,severity),
              status=COALESCE($3,status), assignee=COALESCE($4,assignee), updated_at=NOW()
        WHERE id=$5 RETURNING *`, [title, severity, status, assignee, req.params.id]);
    rows.length ? res.json(rows[0]) : res.status(404).json({ error: "bug not found" });
  } catch (e) { next(e); }
});

/* ---- Device matrix (Windows/Android/iPhone/Mac) & builds ---- */
router.get("/devices", async (req, res, next) => {
  try { res.json((await req.db.query("SELECT * FROM device_matrix ORDER BY platform, browser")).rows); }
  catch (e) { next(e); }
});
router.patch("/devices/:id", async (req, res, next) => {
  try {
    const { rows } = await req.db.query(
      "UPDATE device_matrix SET tested=$1 WHERE id=$2 RETURNING *",
      [!!(req.body || {}).tested, req.params.id]);
    rows.length ? res.json(rows[0]) : res.status(404).json({ error: "device row not found" });
  } catch (e) { next(e); }
});
router.post("/builds", async (req, res, next) => {
  try {
    const { version, note = "", environment = "Staging" } = req.body || {};
    if (!version) return res.status(422).json({ error: "version is required" });
    const { rows } = await req.db.query(
      "INSERT INTO builds (version, note, environment) VALUES ($1,$2,$3) RETURNING *",
      [version, note, environment]);
    res.status(201).json(rows[0]);
  } catch (e) { next(e); }
});

module.exports = router;

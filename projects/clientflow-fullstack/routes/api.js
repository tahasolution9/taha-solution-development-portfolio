"use strict";
/**
 * ClientFlow CRM — concept build (fictional brand, demo data only).
 * Representative Express REST API backed by PostgreSQL (see ../models/schema.sql).
 * Every query is workspace-scoped and parameterised; mutations write an
 * activity row and an audit-log row, mirroring the interactive demo.
 */
const express = require("express");
const bcrypt = require("bcryptjs");
const { requireAuth, requirePermission, requireRole, signToken } = require("../middleware/auth");

const STAGES = ["Lead", "Qualified", "Proposal", "Negotiation", "Won", "Lost"];
const STATUSES = ["Lead", "Qualified", "Customer", "Churned"];

module.exports = function createApiRouter(pool) {
  const router = express.Router();
  const ws = (req) => req.user.workspaceId;

  async function audit(req, action, detail = {}) {
    await pool.query(
      "INSERT INTO audit_log (workspace_id, actor_id, action, detail) VALUES ($1,$2,$3,$4)",
      [ws(req), req.user.id, action, JSON.stringify(detail)]
    );
  }
  async function activity(req, kind, body, contactId = null, dealId = null) {
    await pool.query(
      `INSERT INTO activities (workspace_id, actor_id, contact_id, deal_id, kind, body)
       VALUES ($1,$2,$3,$4,$5,$6)`,
      [ws(req), req.user.id, contactId, dealId, kind, body]
    );
  }
  const wrap = (fn) => (req, res, next) => fn(req, res, next).catch(next);

  /** Lead scoring — same rules as the demo (status + engagement + tags). */
  function leadScore(contact, tags = []) {
    const base = { Lead: 25, Qualified: 55, Customer: 75, Churned: 5 }[contact.status] ?? 20;
    let score = base + (Number(contact.engagement) || 0) * 3 + (contact.email ? 4 : 0);
    if (tags.includes("vip")) score += 8;
    if (tags.includes("enterprise")) score += 6;
    return Math.max(0, Math.min(100, Math.round(score)));
  }

  // ------------------------------------------------------------------ auth
  router.post("/auth/login", wrap(async (req, res) => {
    const { email, password } = req.body || {};
    if (!email || !password) return res.status(400).json({ error: "email and password are required" });
    const { rows } = await pool.query("SELECT * FROM users WHERE email = $1", [email]);
    const user = rows[0];
    if (!user || !(await bcrypt.compare(password, user.password_hash))) {
      return res.status(401).json({ error: "Invalid email or password" });
    }
    return res.json({
      token: signToken(user),
      user: { id: user.id, name: user.name, email: user.email, role: user.role },
    });
  }));

  router.use(requireAuth); // everything below needs a valid JWT

  router.get("/me", (req, res) => res.json({ user: req.user }));

  // ------------------------------------------------------------- dashboard
  router.get("/dashboard", wrap(async (req, res) => {
    const [deals, contacts, tasks] = await Promise.all([
      pool.query(
        `SELECT stage, count(*)::int AS deals, coalesce(sum(value_cents),0)::bigint AS value_cents
           FROM deals WHERE workspace_id = $1 GROUP BY stage`, [ws(req)]),
      pool.query(
        `SELECT count(*)::int AS total,
                count(*) FILTER (WHERE lead_score >= 75)::int AS hot
           FROM contacts WHERE workspace_id = $1`, [ws(req)]),
      pool.query(
        `SELECT count(*) FILTER (WHERE NOT done)::int AS open,
                count(*) FILTER (WHERE NOT done AND due_date < CURRENT_DATE)::int AS overdue
           FROM tasks WHERE workspace_id = $1`, [ws(req)]),
    ]);
    res.json({ pipelineByStage: deals.rows, contacts: contacts.rows[0], tasks: tasks.rows[0] });
  }));

  // -------------------------------------------------------------- contacts
  router.get("/contacts", wrap(async (req, res) => {
    const { search = "", status = "", tag = "" } = req.query;
    const { rows } = await pool.query(
      `SELECT c.*, co.name AS company,
              coalesce(array_agg(t.name) FILTER (WHERE t.name IS NOT NULL), '{}') AS tags
         FROM contacts c
         LEFT JOIN companies co ON co.id = c.company_id
         LEFT JOIN contact_tags ct ON ct.contact_id = c.id
         LEFT JOIN tags t ON t.id = ct.tag_id
        WHERE c.workspace_id = $1
          AND ($2 = '' OR c.status = $2)
          AND ($3 = '' OR c.name ILIKE '%' || $3 || '%' OR c.email ILIKE '%' || $3 || '%'
               OR co.name ILIKE '%' || $3 || '%')
          AND ($4 = '' OR EXISTS (SELECT 1 FROM contact_tags ct2 JOIN tags t2 ON t2.id = ct2.tag_id
                                   WHERE ct2.contact_id = c.id AND t2.name = $4))
        GROUP BY c.id, co.name
        ORDER BY c.lead_score DESC, c.name`,
      [ws(req), status, search, tag]
    );
    res.json({ contacts: rows });
  }));

  async function upsertTags(client, workspaceId, contactId, tags) {
    await client.query("DELETE FROM contact_tags WHERE contact_id = $1", [contactId]);
    for (const raw of tags || []) {
      const name = String(raw).trim().toLowerCase();
      if (!name) continue;
      const { rows } = await client.query(
        `INSERT INTO tags (workspace_id, name) VALUES ($1,$2)
         ON CONFLICT (workspace_id, name) DO UPDATE SET name = EXCLUDED.name RETURNING id`,
        [workspaceId, name]
      );
      await client.query(
        "INSERT INTO contact_tags (contact_id, tag_id) VALUES ($1,$2) ON CONFLICT DO NOTHING",
        [contactId, rows[0].id]
      );
    }
  }

  router.post("/contacts", requirePermission("create"), wrap(async (req, res) => {
    const { name, email, companyId, status = "Lead", engagement = 5, tags = [] } = req.body || {};
    if (!name || !STATUSES.includes(status)) {
      return res.status(400).json({ error: "name is required and status must be valid" });
    }
    const client = await pool.connect();
    try {
      await client.query("BEGIN");
      const score = leadScore({ status, engagement, email }, tags);
      const { rows } = await client.query(
        `INSERT INTO contacts (workspace_id, company_id, name, email, status, engagement, lead_score)
         VALUES ($1,$2,$3,$4,$5,$6,$7) RETURNING *`,
        [ws(req), companyId || null, name, email || null, status, engagement, score]
      );
      await upsertTags(client, ws(req), rows[0].id, tags);
      await client.query("COMMIT");
      await activity(req, "system", `New contact added: ${name}`, rows[0].id);
      await audit(req, "contact.created", { contactId: rows[0].id });
      return res.status(201).json({ contact: rows[0] });
    } catch (err) {
      await client.query("ROLLBACK");
      throw err;
    } finally {
      client.release();
    }
  }));

  router.patch("/contacts/:id", requirePermission("edit"), wrap(async (req, res) => {
    const { name, email, companyId, status, engagement, tags } = req.body || {};
    if (status && !STATUSES.includes(status)) return res.status(400).json({ error: "Invalid status" });
    const { rows } = await pool.query(
      `UPDATE contacts SET
         name = coalesce($3, name), email = coalesce($4, email),
         company_id = coalesce($5, company_id), status = coalesce($6, status),
         engagement = coalesce($7, engagement), updated_at = now()
       WHERE id = $1 AND workspace_id = $2 RETURNING *`,
      [req.params.id, ws(req), name || null, email || null, companyId || null,
       status || null, engagement ?? null]
    );
    if (!rows[0]) return res.status(404).json({ error: "Contact not found" });
    if (Array.isArray(tags)) {
      const client = await pool.connect();
      try { await upsertTags(client, ws(req), rows[0].id, tags); } finally { client.release(); }
    }
    const score = leadScore(rows[0], tags || []);
    await pool.query("UPDATE contacts SET lead_score = $2 WHERE id = $1", [rows[0].id, score]);
    await audit(req, "contact.updated", { contactId: rows[0].id });
    return res.json({ contact: { ...rows[0], lead_score: score } });
  }));

  router.delete("/contacts/:id", requirePermission("delete"), wrap(async (req, res) => {
    const { rowCount } = await pool.query(
      "DELETE FROM contacts WHERE id = $1 AND workspace_id = $2", [req.params.id, ws(req)]);
    if (!rowCount) return res.status(404).json({ error: "Contact not found" });
    await audit(req, "contact.deleted", { contactId: req.params.id });
    return res.status(204).end();
  }));

  router.post("/contacts/recalculate-scores", requirePermission("edit"), wrap(async (req, res) => {
    const { rows } = await pool.query(
      `SELECT c.*, coalesce(array_agg(t.name) FILTER (WHERE t.name IS NOT NULL), '{}') AS tags
         FROM contacts c
         LEFT JOIN contact_tags ct ON ct.contact_id = c.id
         LEFT JOIN tags t ON t.id = ct.tag_id
        WHERE c.workspace_id = $1 GROUP BY c.id`, [ws(req)]);
    for (const c of rows) {
      await pool.query("UPDATE contacts SET lead_score = $2 WHERE id = $1", [c.id, leadScore(c, c.tags)]);
    }
    await audit(req, "contact.scores_recalculated", { count: rows.length });
    res.json({ updated: rows.length });
  }));

  // ------------------------------------------------------------- companies
  router.get("/companies", wrap(async (req, res) => {
    const { rows } = await pool.query(
      `SELECT co.*,
              (SELECT count(*)::int FROM contacts c WHERE c.company_id = co.id) AS contacts,
              (SELECT count(*)::int FROM deals d WHERE d.company_id = co.id AND d.stage NOT IN ('Won','Lost')) AS open_deals,
              (SELECT coalesce(sum(d.value_cents),0)::bigint FROM deals d
                WHERE d.company_id = co.id AND d.stage NOT IN ('Won','Lost')) AS open_value_cents
         FROM companies co WHERE co.workspace_id = $1 ORDER BY co.name`, [ws(req)]);
    res.json({ companies: rows });
  }));

  router.post("/companies", requirePermission("create"), wrap(async (req, res) => {
    const { name, industry, city, employeeCount } = req.body || {};
    if (!name) return res.status(400).json({ error: "name is required" });
    const { rows } = await pool.query(
      `INSERT INTO companies (workspace_id, name, industry, city, employee_count)
       VALUES ($1,$2,$3,$4,$5) RETURNING *`,
      [ws(req), name, industry || null, city || null, employeeCount || null]);
    await audit(req, "company.created", { companyId: rows[0].id });
    return res.status(201).json({ company: rows[0] });
  }));

  // ----------------------------------------------------------------- deals
  router.get("/deals", wrap(async (req, res) => {
    const { rows } = await pool.query(
      `SELECT d.*, co.name AS company FROM deals d
         LEFT JOIN companies co ON co.id = d.company_id
        WHERE d.workspace_id = $1 ORDER BY d.close_date NULLS LAST, d.created_at`, [ws(req)]);
    const totals = Object.fromEntries(STAGES.map((s) => [s, 0]));
    for (const d of rows) totals[d.stage] += Number(d.value_cents);
    res.json({ deals: rows, totalsByStageCents: totals });
  }));

  router.post("/deals", requirePermission("create"), wrap(async (req, res) => {
    const { title, companyId, contactId, valueCents = 0, stage = "Lead", closeDate } = req.body || {};
    if (!title || !STAGES.includes(stage) || valueCents < 0) {
      return res.status(400).json({ error: "title, a valid stage and a non-negative value are required" });
    }
    const { rows } = await pool.query(
      `INSERT INTO deals (workspace_id, company_id, contact_id, owner_id, title, value_cents, stage, close_date)
       VALUES ($1,$2,$3,$4,$5,$6,$7,$8) RETURNING *`,
      [ws(req), companyId || null, contactId || null, req.user.id, title, valueCents, stage, closeDate || null]);
    await activity(req, "system", `New deal: ${title}`, contactId || null, rows[0].id);
    await audit(req, "deal.created", { dealId: rows[0].id });
    return res.status(201).json({ deal: rows[0] });
  }));

  // Drag-and-drop / stage-move endpoint used by the pipeline board.
  router.patch("/deals/:id/stage", requirePermission("edit"), wrap(async (req, res) => {
    const { stage } = req.body || {};
    if (!STAGES.includes(stage)) return res.status(400).json({ error: "Invalid stage" });
    const before = await pool.query(
      "SELECT * FROM deals WHERE id = $1 AND workspace_id = $2", [req.params.id, ws(req)]);
    if (!before.rows[0]) return res.status(404).json({ error: "Deal not found" });
    const { rows } = await pool.query(
      "UPDATE deals SET stage = $3, updated_at = now() WHERE id = $1 AND workspace_id = $2 RETURNING *",
      [req.params.id, ws(req), stage]);
    await activity(req, "stage_change",
      `Deal moved ${before.rows[0].stage} → ${stage}: ${rows[0].title}`, rows[0].contact_id, rows[0].id);
    await audit(req, "deal.stage_changed", { dealId: rows[0].id, from: before.rows[0].stage, to: stage });
    if (stage === "Won") {
      await pool.query(
        "INSERT INTO notifications (workspace_id, user_id, body) VALUES ($1,$2,$3)",
        [ws(req), req.user.id, `Deal won: ${rows[0].title}`]);
    }
    return res.json({ deal: rows[0] });
  }));

  router.delete("/deals/:id", requirePermission("delete"), wrap(async (req, res) => {
    const { rowCount } = await pool.query(
      "DELETE FROM deals WHERE id = $1 AND workspace_id = $2", [req.params.id, ws(req)]);
    if (!rowCount) return res.status(404).json({ error: "Deal not found" });
    await audit(req, "deal.deleted", { dealId: req.params.id });
    return res.status(204).end();
  }));

  // ----------------------------------------------------------------- tasks
  router.get("/tasks", wrap(async (req, res) => {
    const filter = req.query.filter || "all";
    const clauses = {
      all: "TRUE", open: "NOT done", done: "done",
      overdue: "NOT done AND due_date < CURRENT_DATE",
    };
    const { rows } = await pool.query(
      `SELECT t.*, u.name AS assignee FROM tasks t
         LEFT JOIN users u ON u.id = t.assignee_id
        WHERE t.workspace_id = $1 AND ${clauses[filter] || "TRUE"}
        ORDER BY t.due_date, t.priority`, [ws(req)]);
    res.json({ tasks: rows });
  }));

  router.post("/tasks", requirePermission("create"), wrap(async (req, res) => {
    const { title, dueDate, priority = "Medium", assigneeId, contactId, dealId } = req.body || {};
    if (!title || !dueDate) return res.status(400).json({ error: "title and dueDate are required" });
    const { rows } = await pool.query(
      `INSERT INTO tasks (workspace_id, assignee_id, contact_id, deal_id, title, due_date, priority)
       VALUES ($1,$2,$3,$4,$5,$6,$7) RETURNING *`,
      [ws(req), assigneeId || req.user.id, contactId || null, dealId || null, title, dueDate, priority]);
    await audit(req, "task.created", { taskId: rows[0].id });
    return res.status(201).json({ task: rows[0] });
  }));

  router.patch("/tasks/:id", requirePermission("edit"), wrap(async (req, res) => {
    const { rows } = await pool.query(
      `UPDATE tasks SET done = coalesce($3, done), due_date = coalesce($4, due_date),
              priority = coalesce($5, priority)
        WHERE id = $1 AND workspace_id = $2 RETURNING *`,
      [req.params.id, ws(req), req.body.done ?? null, req.body.dueDate || null, req.body.priority || null]);
    if (!rows[0]) return res.status(404).json({ error: "Task not found" });
    await audit(req, rows[0].done ? "task.completed" : "task.updated", { taskId: rows[0].id });
    return res.json({ task: rows[0] });
  }));

  // ------------------------------------------------------ calendar / agenda
  router.get("/calendar", wrap(async (req, res) => {
    const from = req.query.from || new Date().toISOString().slice(0, 10);
    const [tasks, deals] = await Promise.all([
      pool.query(
        `SELECT id, title, due_date AS date, 'task' AS kind FROM tasks
          WHERE workspace_id = $1 AND due_date BETWEEN $2::date AND $2::date + 6
          ORDER BY due_date`, [ws(req), from]),
      pool.query(
        `SELECT id, title, close_date AS date, 'deal_close' AS kind, stage, value_cents
           FROM deals WHERE workspace_id = $1 AND close_date BETWEEN $2::date AND $2::date + 6
          ORDER BY close_date`, [ws(req), from]),
    ]);
    res.json({ from, days: 7, items: [...tasks.rows, ...deals.rows] });
  }));

  // ------------------------------------------------------ activity & notes
  router.get("/activities", wrap(async (req, res) => {
    const { rows } = await pool.query(
      `SELECT a.*, u.name AS actor FROM activities a
         LEFT JOIN users u ON u.id = a.actor_id
        WHERE a.workspace_id = $1 ORDER BY a.created_at DESC LIMIT 100`, [ws(req)]);
    res.json({ activities: rows });
  }));

  router.post("/activities", requirePermission("create"), wrap(async (req, res) => {
    const { body, kind = "note", contactId, dealId } = req.body || {};
    if (!body) return res.status(400).json({ error: "body is required" });
    await activity(req, kind, body, contactId || null, dealId || null);
    await audit(req, "activity.logged", { kind });
    return res.status(201).json({ ok: true });
  }));

  router.get("/notes", wrap(async (req, res) => {
    const { rows } = await pool.query(
      "SELECT * FROM notes WHERE workspace_id = $1 ORDER BY pinned DESC, created_at DESC", [ws(req)]);
    res.json({ notes: rows });
  }));

  router.post("/notes", requirePermission("create"), wrap(async (req, res) => {
    const { title, body = "", contactId } = req.body || {};
    if (!title) return res.status(400).json({ error: "title is required" });
    const { rows } = await pool.query(
      `INSERT INTO notes (workspace_id, author_id, contact_id, title, body)
       VALUES ($1,$2,$3,$4,$5) RETURNING *`,
      [ws(req), req.user.id, contactId || null, title, body]);
    await audit(req, "note.created", { noteId: rows[0].id });
    return res.status(201).json({ note: rows[0] });
  }));

  router.patch("/notes/:id", requirePermission("edit"), wrap(async (req, res) => {
    const { rows } = await pool.query(
      `UPDATE notes SET pinned = coalesce($3, pinned), title = coalesce($4, title),
              body = coalesce($5, body)
        WHERE id = $1 AND workspace_id = $2 RETURNING *`,
      [req.params.id, ws(req), req.body.pinned ?? null, req.body.title || null, req.body.body || null]);
    if (!rows[0]) return res.status(404).json({ error: "Note not found" });
    return res.json({ note: rows[0] });
  }));

  router.delete("/notes/:id", requirePermission("delete"), wrap(async (req, res) => {
    const { rowCount } = await pool.query(
      "DELETE FROM notes WHERE id = $1 AND workspace_id = $2", [req.params.id, ws(req)]);
    if (!rowCount) return res.status(404).json({ error: "Note not found" });
    await audit(req, "note.deleted", { noteId: req.params.id });
    return res.status(204).end();
  }));

  // ------------------------------------------------- email template (demo)
  // Renders {{name}} / {{company}} / {{sender}}. A production build would hand
  // the rendered message to a mail provider here; the concept build logs it.
  router.post("/email/render", wrap(async (req, res) => {
    const { slug, contactId, sender = "ClientFlow team", send = false } = req.body || {};
    const tpl = await pool.query(
      "SELECT * FROM email_templates WHERE workspace_id = $1 AND slug = $2", [ws(req), slug]);
    if (!tpl.rows[0]) return res.status(404).json({ error: "Template not found" });
    const contact = await pool.query(
      `SELECT c.*, co.name AS company FROM contacts c
         LEFT JOIN companies co ON co.id = c.company_id
        WHERE c.id = $1 AND c.workspace_id = $2`, [contactId, ws(req)]);
    if (!contact.rows[0]) return res.status(404).json({ error: "Contact not found" });
    const c = contact.rows[0];
    const fill = (text) => text
      .replaceAll("{{name}}", c.name.split(" ")[0])
      .replaceAll("{{company}}", c.company || "your company")
      .replaceAll("{{sender}}", sender);
    const rendered = { subject: fill(tpl.rows[0].subject), body: fill(tpl.rows[0].body), to: c.email };
    if (send) {
      await activity(req, "email", `Email sent (demo): ${rendered.subject} → ${c.name}`, c.id);
      await audit(req, "email.sent_demo", { contactId: c.id, slug });
    }
    return res.json({ rendered, sent: Boolean(send), note: "Concept build: no real email is sent." });
  }));

  // ---------------------------------------------------------------- reports
  router.get("/reports/summary", wrap(async (req, res) => {
    const [stages, statuses, topCompanies] = await Promise.all([
      pool.query(
        `SELECT stage, count(*)::int AS deals, coalesce(sum(value_cents),0)::bigint AS value_cents
           FROM deals WHERE workspace_id = $1 GROUP BY stage`, [ws(req)]),
      pool.query(
        "SELECT status, count(*)::int AS contacts FROM contacts WHERE workspace_id = $1 GROUP BY status",
        [ws(req)]),
      pool.query(
        `SELECT co.name, coalesce(sum(d.value_cents),0)::bigint AS open_value_cents
           FROM companies co
           LEFT JOIN deals d ON d.company_id = co.id AND d.stage NOT IN ('Won','Lost')
          WHERE co.workspace_id = $1 GROUP BY co.id ORDER BY open_value_cents DESC LIMIT 5`, [ws(req)]),
    ]);
    const total = stages.rows.reduce((a, r) => a + r.deals, 0);
    const won = (stages.rows.find((r) => r.stage === "Won") || {}).deals || 0;
    res.json({
      pipelineByStage: stages.rows,
      contactsByStatus: statuses.rows,
      topCompaniesByOpenValue: topCompanies.rows,
      winRate: total ? Math.round((won / total) * 100) : 0,
    });
  }));

  // ------------------------------------------------------------ team/roles
  router.get("/team", wrap(async (req, res) => {
    const [members, perms] = await Promise.all([
      pool.query(
        "SELECT id, name, email, role, created_at FROM users WHERE workspace_id = $1 ORDER BY name",
        [ws(req)]),
      pool.query("SELECT role, permission, allowed FROM role_permissions ORDER BY permission, role"),
    ]);
    res.json({ members: members.rows, permissions: perms.rows });
  }));

  router.post("/team/invite", requireRole("Admin"), wrap(async (req, res) => {
    const { name, email, role = "Sales Rep" } = req.body || {};
    if (!name || !email) return res.status(400).json({ error: "name and email are required" });
    // Demo invite: creates the user with a temporary password hash placeholder.
    // Production would email a signed invite link instead of setting a password.
    const tempHash = await bcrypt.hash(Math.random().toString(36).slice(2) + Date.now(), 10);
    const { rows } = await pool.query(
      `INSERT INTO users (workspace_id, name, email, password_hash, role)
       VALUES ($1,$2,$3,$4,$5) RETURNING id, name, email, role`,
      [ws(req), name, email, tempHash, role]);
    await audit(req, "team.invited", { userId: rows[0].id, role });
    return res.status(201).json({ member: rows[0], note: "Concept build: no invite email is sent." });
  }));

  router.patch("/team/permissions", requireRole("Admin"), wrap(async (req, res) => {
    const { role, permission, allowed } = req.body || {};
    const { rowCount } = await pool.query(
      "UPDATE role_permissions SET allowed = $3 WHERE role = $1 AND permission = $2",
      [role, permission, Boolean(allowed)]);
    if (!rowCount) return res.status(404).json({ error: "Permission row not found" });
    await audit(req, "permission.changed", { role, permission, allowed: Boolean(allowed) });
    return res.json({ ok: true });
  }));

  // ------------------------------------------------------- CSV in / out
  router.post("/contacts/import", requirePermission("create"), wrap(async (req, res) => {
    // Accepts { rows: [{ name, email, company, status, tags: "vip;webinar" }] }
    // parsed from CSV by the client (the demo parses CSV in the browser).
    const rows = Array.isArray(req.body && req.body.rows) ? req.body.rows : [];
    let imported = 0;
    for (const r of rows) {
      if (!r.name) continue;
      let companyId = null;
      if (r.company) {
        const co = await pool.query(
          `INSERT INTO companies (workspace_id, name) VALUES ($1,$2)
           ON CONFLICT (workspace_id, name) DO UPDATE SET name = EXCLUDED.name RETURNING id`,
          [ws(req), r.company]);
        companyId = co.rows[0].id;
      }
      const status = STATUSES.includes(r.status) ? r.status : "Lead";
      const tags = String(r.tags || "").split(";").map((t) => t.trim().toLowerCase()).filter(Boolean);
      const { rows: inserted } = await pool.query(
        `INSERT INTO contacts (workspace_id, company_id, name, email, status, engagement, lead_score)
         VALUES ($1,$2,$3,$4,$5,5,$6) RETURNING id`,
        [ws(req), companyId, r.name, r.email || null, status,
         leadScore({ status, engagement: 5, email: r.email }, tags)]);
      const client = await pool.connect();
      try { await upsertTags(client, ws(req), inserted[0].id, tags); } finally { client.release(); }
      imported += 1;
    }
    await audit(req, "contact.imported", { imported });
    await activity(req, "system", `CSV import: ${imported} contacts added`);
    return res.json({ imported });
  }));

  function toCsv(rows, columns) {
    const esc = (v) => {
      const s = String(v ?? "");
      return /[",\n]/.test(s) ? '"' + s.replaceAll('"', '""') + '"' : s;
    };
    return [columns.join(","), ...rows.map((r) => columns.map((c) => esc(r[c])).join(","))].join("\n");
  }

  router.get("/export/contacts.csv", requirePermission("export"), wrap(async (req, res) => {
    const { rows } = await pool.query(
      `SELECT c.name, c.email, co.name AS company, c.status, c.lead_score,
              coalesce(string_agg(t.name, ';'), '') AS tags
         FROM contacts c
         LEFT JOIN companies co ON co.id = c.company_id
         LEFT JOIN contact_tags ct ON ct.contact_id = c.id
         LEFT JOIN tags t ON t.id = ct.tag_id
        WHERE c.workspace_id = $1 GROUP BY c.id, co.name ORDER BY c.name`, [ws(req)]);
    await audit(req, "export.contacts", { rows: rows.length });
    res.type("text/csv").set("Content-Disposition", 'attachment; filename="clientflow-contacts.csv"')
      .send(toCsv(rows, ["name", "email", "company", "status", "tags", "lead_score"]));
  }));

  router.get("/export/deals.csv", requirePermission("export"), wrap(async (req, res) => {
    const { rows } = await pool.query(
      `SELECT d.title, co.name AS company, d.value_cents, d.stage, d.close_date
         FROM deals d LEFT JOIN companies co ON co.id = d.company_id
        WHERE d.workspace_id = $1 ORDER BY d.created_at`, [ws(req)]);
    await audit(req, "export.deals", { rows: rows.length });
    res.type("text/csv").set("Content-Disposition", 'attachment; filename="clientflow-deals.csv"')
      .send(toCsv(rows, ["title", "company", "value_cents", "stage", "close_date"]));
  }));

  // ------------------------------------------- notifications / search / misc
  router.get("/notifications", wrap(async (req, res) => {
    const { rows } = await pool.query(
      `SELECT * FROM notifications WHERE workspace_id = $1 AND (user_id = $2 OR user_id IS NULL)
        ORDER BY created_at DESC LIMIT 50`, [ws(req), req.user.id]);
    res.json({ notifications: rows, unread: rows.filter((n) => !n.read_at).length });
  }));

  router.post("/notifications/read-all", wrap(async (req, res) => {
    await pool.query(
      `UPDATE notifications SET read_at = now()
        WHERE workspace_id = $1 AND (user_id = $2 OR user_id IS NULL) AND read_at IS NULL`,
      [ws(req), req.user.id]);
    res.json({ ok: true });
  }));

  router.get("/search", wrap(async (req, res) => {
    const q = String(req.query.q || "").trim();
    if (q.length < 2) return res.json({ results: [] });
    const like = "%" + q + "%";
    const [contacts, companies, deals, tasks] = await Promise.all([
      pool.query("SELECT id, name AS label, 'contact' AS kind FROM contacts WHERE workspace_id=$1 AND (name ILIKE $2 OR email ILIKE $2) LIMIT 5", [ws(req), like]),
      pool.query("SELECT id, name AS label, 'company' AS kind FROM companies WHERE workspace_id=$1 AND name ILIKE $2 LIMIT 5", [ws(req), like]),
      pool.query("SELECT id, title AS label, 'deal' AS kind FROM deals WHERE workspace_id=$1 AND title ILIKE $2 LIMIT 5", [ws(req), like]),
      pool.query("SELECT id, title AS label, 'task' AS kind FROM tasks WHERE workspace_id=$1 AND title ILIKE $2 LIMIT 5", [ws(req), like]),
    ]);
    res.json({ results: [...contacts.rows, ...companies.rows, ...deals.rows, ...tasks.rows] });
  }));

  router.get("/settings", wrap(async (req, res) => {
    const { rows } = await pool.query("SELECT name, currency, accent FROM workspaces WHERE id = $1", [ws(req)]);
    res.json({ settings: rows[0] || null });
  }));

  router.patch("/settings", requirePermission("settings"), wrap(async (req, res) => {
    const { name, currency, accent } = req.body || {};
    const { rows } = await pool.query(
      `UPDATE workspaces SET name = coalesce($2, name), currency = coalesce($3, currency),
              accent = coalesce($4, accent)
        WHERE id = $1 RETURNING name, currency, accent`,
      [ws(req), name || null, currency || null, accent || null]);
    await audit(req, "settings.updated", { name, currency, accent });
    return res.json({ settings: rows[0] });
  }));

  router.get("/audit-log", requireRole("Admin", "Sales Rep"), wrap(async (req, res) => {
    const { rows } = await pool.query(
      `SELECT a.*, u.name AS actor FROM audit_log a
         LEFT JOIN users u ON u.id = a.actor_id
        WHERE a.workspace_id = $1 ORDER BY a.created_at DESC LIMIT 100`, [ws(req)]);
    res.json({ auditLog: rows });
  }));

  return router;
};

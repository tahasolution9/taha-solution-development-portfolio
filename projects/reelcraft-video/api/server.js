"use strict";
/**
 * ReelCraft — API server (representative backend code).
 * Concept build by Taha Solutions. Fictional brand, demo data.
 *
 * Express-style REST API backing the ReelCraft studio demo:
 * project library, timeline projects, revision comments, client
 * approval, pricing estimates, render queue and brief intake.
 * Persistence is in-memory here; ../db/schema.sql shows the
 * production Postgres schema this maps to.
 *
 * Run:  npm install express && node api/server.js
 */
const express = require("express");
const { RenderQueue, estimateFileSizeMb } = require("./render-jobs");

const app = express();
app.use(express.json({ limit: "1mb" }));

/* ---------------- In-memory demo store ---------------- */
const projects = [
  { id: 1, name: "Aurelia Glow Serum Launch", type: "product", durationSec: 30 },
  { id: 2, name: "Sara & Daniyal — Wedding Highlight", type: "wedding", durationSec: 225 },
  { id: 3, name: "FinchPay App Explainer", type: "explainer", durationSec: 75 },
  { id: 4, name: "Velocity Sneakers — 15s Ad", type: "ad", durationSec: 15 },
  { id: 5, name: "AI Avatar Course Promo", type: "ai", durationSec: 45 },
];
const timelines = new Map(); // projectId -> saved studio state
const comments = [];         // {id, projectId, text, atSec, resolved}
const approvals = new Map(); // projectId -> boolean
const briefs = [];
let commentSeq = 0;
let briefSeq = 0;

const renderQueue = new RenderQueue({
  onProgress: (job) => console.log(`[render #${job.id}] ${job.status} ${job.progress}%`),
});

/* ---------------- Project library ---------------- */
// GET /api/projects?type=wedding&q=serum  (search + filter)
app.get("/api/projects", (req, res) => {
  const { type, q } = req.query;
  let list = projects;
  if (type && type !== "all") list = list.filter((p) => p.type === type);
  if (q) {
    const needle = String(q).toLowerCase();
    list = list.filter((p) => p.name.toLowerCase().includes(needle));
  }
  res.json({ projects: list, total: list.length });
});

/* ---------------- Timeline save / load ---------------- */
// PUT /api/projects/:id/timeline  {clips, title, caption, grade, music, ...}
app.put("/api/projects/:id/timeline", (req, res) => {
  const { clips } = req.body || {};
  if (!Array.isArray(clips) || clips.length === 0) {
    return res.status(422).json({ error: "timeline must contain at least one clip" });
  }
  timelines.set(req.params.id, { ...req.body, savedAt: new Date().toISOString() });
  res.json({ ok: true, clips: clips.length });
});

app.get("/api/projects/:id/timeline", (req, res) => {
  const saved = timelines.get(req.params.id);
  if (!saved) return res.status(404).json({ error: "no saved timeline for this project" });
  res.json(saved);
});

/* ---------------- Revision comments ---------------- */
app.get("/api/projects/:id/comments", (req, res) => {
  res.json({ comments: comments.filter((c) => c.projectId === req.params.id) });
});

app.post("/api/projects/:id/comments", (req, res) => {
  const { text, atSec } = req.body || {};
  if (!text || String(text).trim().length === 0) {
    return res.status(422).json({ error: "comment text is required" });
  }
  const comment = {
    id: ++commentSeq,
    projectId: req.params.id,
    text: String(text).trim().slice(0, 140),
    atSec: Number(atSec) || 0,
    resolved: false,
    createdAt: new Date().toISOString(),
  };
  comments.push(comment);
  res.status(201).json(comment);
});

app.patch("/api/comments/:id", (req, res) => {
  const comment = comments.find((c) => c.id === Number(req.params.id));
  if (!comment) return res.status(404).json({ error: "comment not found" });
  if (typeof req.body.resolved === "boolean") comment.resolved = req.body.resolved;
  res.json(comment);
});

/* ---------------- Client approval ---------------- */
app.put("/api/projects/:id/approval", (req, res) => {
  const approved = Boolean(req.body && req.body.approved);
  approvals.set(req.params.id, approved);
  res.json({ projectId: req.params.id, approved });
});

/* ---------------- Export estimate + render queue ---------------- */
// POST /api/export/estimate {durationSec, resolution, format}
app.post("/api/export/estimate", (req, res) => {
  const { durationSec, resolution = 1080, format = "mp4" } = req.body || {};
  if (!(durationSec > 0)) return res.status(422).json({ error: "durationSec must be positive" });
  res.json({ estimatedSizeMb: estimateFileSizeMb({ durationSec, resolution, format }) });
});

// POST /api/renders {projectId, projectName, clips, resolution, format, grade}
app.post("/api/renders", (req, res) => {
  try {
    const job = renderQueue.enqueue(req.body || {});
    res.status(202).json(job);
  } catch (err) {
    res.status(err.status || 500).json({ error: err.message });
  }
});

app.get("/api/renders/:id", (req, res) => {
  const job = renderQueue.get(req.params.id);
  if (!job) return res.status(404).json({ error: "render job not found" });
  res.json(job);
});

app.delete("/api/renders/:id", (req, res) => {
  const job = renderQueue.cancel(req.params.id);
  if (!job) return res.status(404).json({ error: "render job not found" });
  res.json(job);
});

/* ---------------- Pricing calculator ---------------- */
const PACKAGES = { product: 39, professional: 49, explainer: 99, wedding: 149, ai: 59 };
// POST /api/pricing/estimate {package, minutes, revisions, captions, thumbnail, rush}
app.post("/api/pricing/estimate", (req, res) => {
  const b = req.body || {};
  const base = PACKAGES[b.package];
  if (!base) return res.status(422).json({ error: "unknown package" });
  const minutes = Math.min(10, Math.max(0.5, Number(b.minutes) || 1));
  const revisions = Math.min(6, Math.max(1, Number(b.revisions) || 2));
  let subtotal = base
    + Math.max(0, minutes - 1) * 25
    + Math.max(0, revisions - 2) * 10
    + (b.captions ? 15 : 0)
    + (b.thumbnail ? 10 : 0);
  const rushFee = b.rush ? Math.round(subtotal * 0.4) : 0;
  res.json({ base, subtotal, rushFee, totalUsd: subtotal + rushFee, currency: "USD" });
});

/* ---------------- Brief intake (mirrors demo validation) ---------------- */
app.post("/api/briefs", (req, res) => {
  const { name, email, type, message, budgetUsd } = req.body || {};
  const errors = [];
  if (!name || String(name).trim().length < 2) errors.push("name is required");
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email || "")) errors.push("valid email is required");
  if (!type) errors.push("video type is required");
  if (!message || String(message).trim().length < 20) {
    errors.push("message must be at least 20 characters");
  }
  if (errors.length) return res.status(422).json({ errors });

  const brief = {
    id: ++briefSeq, name, email, type, message,
    budgetUsd: Number(budgetUsd) || null,
    status: "new", createdAt: new Date().toISOString(),
  };
  briefs.push(brief);
  // Demo hands off to WhatsApp; production would also email the studio.
  const whatsappText = encodeURIComponent(
    `New ReelCraft brief #${brief.id}\nName: ${name}\nType: ${type}\n${message}`
  );
  res.status(201).json({ brief, whatsappUrl: `https://wa.me/923241016136?text=${whatsappText}` });
});

app.get("/api/health", (_req, res) => res.json({ ok: true, service: "reelcraft-api" }));

if (require.main === module) {
  const port = process.env.PORT || 4310;
  app.listen(port, () => console.log(`ReelCraft API listening on :${port}`));
}

module.exports = app;

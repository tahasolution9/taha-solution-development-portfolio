"use strict";
/**
 * BrandForge API (representative Express server).
 * Concept build by Taha Solutions — fictional brand, demo data.
 * The browser demo runs standalone; this shows the production wiring.
 *
 * Run:  npm install express && node api/server.js   (PORT env, default 4100)
 */
const express = require("express");
const store = require("./brandkits");

const app = express();
app.use(express.json({ limit: "100kb" }));

const WHATSAPP_NUMBER = "923241016136"; // Taha Solutions published number
const HEX = /^#[0-9a-fA-F]{6}$/;
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

app.get("/api/health", (_req, res) => res.json({ ok: true, service: "brandforge" }));

app.get("/api/palettes", (_req, res) => res.json({ palettes: store.PALETTES }));

app.get("/api/templates", (req, res) => {
  res.json({ templates: store.searchTemplates({ cat: req.query.cat, q: req.query.q }) });
});

app.post("/api/contrast", (req, res) => {
  const { fg, bg } = req.body || {};
  if (!HEX.test(fg || "") || !HEX.test(bg || "")) {
    return res.status(422).json({ error: "fg and bg must be #RRGGBB hex colours" });
  }
  res.json(store.contrastRatio(fg, bg));
});

app.post("/api/quote", (req, res) => {
  const { services, revisions } = req.body || {};
  if (!Array.isArray(services) || services.length === 0) {
    return res.status(422).json({ error: "services must be a non-empty array" });
  }
  res.json(store.quote({ services, revisions: Number(revisions) || 0 }));
});

/* Brand kits */
app.get("/api/brand-kits", (_req, res) => res.json({ kits: store.listKits() }));

app.post("/api/brand-kits", (req, res) => {
  const { name, state } = req.body || {};
  if (!name || !state || typeof state !== "object") {
    return res.status(422).json({ error: "name and state are required" });
  }
  res.status(201).json(store.createKit({ name: String(name).slice(0, 80), state }));
});

app.get("/api/brand-kits/:id", (req, res) => {
  const kit = store.getKit(req.params.id);
  if (!kit) return res.status(404).json({ error: "brand kit not found" });
  res.json(kit);
});

app.delete("/api/brand-kits/:id", (req, res) => {
  if (!store.deleteKit(req.params.id)) {
    return res.status(404).json({ error: "brand kit not found" });
  }
  res.status(204).end();
});

/* Orders + WhatsApp handoff */
app.post("/api/orders", (req, res) => {
  const { name, email, service, budget, message } = req.body || {};
  const errors = [];
  if (!name || String(name).trim().length < 2) errors.push("name");
  if (!EMAIL.test(email || "")) errors.push("valid email");
  if (!service) errors.push("service");
  if (!message || String(message).trim().length < 10) errors.push("project details (10+ characters)");
  if (errors.length) return res.status(422).json({ error: "Please add: " + errors.join(", ") });

  const order = store.createOrder({
    name: String(name).trim(),
    email: String(email).trim(),
    service,
    budget: budget ? Number(budget) : null,
    message: String(message).trim(),
  });

  const text =
    `Assalam o Alaikum Taha Solutions! Main ${order.name} hoon. Service: ${order.service}` +
    (order.budget ? `. Budget: $${order.budget}` : "") +
    `. Project: ${order.message} (BrandForge demo se bheja gaya)`;

  res.status(201).json({
    order,
    whatsapp: `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(text)}`,
  });
});

app.get("/api/orders/:id/revisions", (req, res) => {
  const order = store.getOrder(req.params.id);
  if (!order) return res.status(404).json({ error: "order not found" });
  res.json({ revisions: order.revisions });
});

app.post("/api/orders/:id/revisions", (req, res) => {
  const note = (req.body || {}).note;
  if (!note || String(note).trim().length < 3) {
    return res.status(422).json({ error: "revision note is required" });
  }
  const revision = store.addRevision(req.params.id, String(note).trim());
  if (!revision) return res.status(404).json({ error: "order not found" });
  res.status(201).json(revision);
});

app.use((_req, res) => res.status(404).json({ error: "not found" }));

if (require.main === module) {
  const port = process.env.PORT || 4100;
  app.listen(port, () => console.log(`BrandForge API listening on :${port}`));
}

module.exports = app;

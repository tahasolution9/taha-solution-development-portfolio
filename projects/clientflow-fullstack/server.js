"use strict";
/**
 * ClientFlow CRM — concept build (fictional brand, demo data only).
 * Representative full-stack Node entry point: Express + PostgreSQL.
 *
 * Run locally:
 *   npm install
 *   createdb clientflow
 *   psql postgres://localhost/clientflow -f models/schema.sql
 *   DATABASE_URL=postgres://localhost/clientflow JWT_SECRET=change-me node server.js
 */
const express = require("express");
const cors = require("cors");
const { Pool } = require("pg");
const createApiRouter = require("./routes/api");

const pool = new Pool({
  connectionString: process.env.DATABASE_URL || "postgres://localhost/clientflow",
});

const app = express();
app.disable("x-powered-by");
app.use(cors({ origin: process.env.CORS_ORIGIN || true }));
app.use(express.json({ limit: "1mb" })); // CSV imports arrive as parsed JSON rows

app.get("/health", async (req, res) => {
  try {
    await pool.query("SELECT 1");
    res.json({ ok: true, service: "clientflow-crm", conceptBuild: true });
  } catch (err) {
    res.status(503).json({ ok: false, error: "Database unavailable" });
  }
});

app.use("/api", createApiRouter(pool));

app.use("/api", (req, res) => res.status(404).json({ error: "Route not found" }));

// Central error handler — never leak stack traces or SQL to clients.
// eslint-disable-next-line no-unused-vars
app.use((err, req, res, next) => {
  console.error(err);
  if (err.code === "23505") return res.status(409).json({ error: "That record already exists" });
  if (err.code === "23503") return res.status(400).json({ error: "Related record does not exist" });
  return res.status(500).json({ error: "Internal server error" });
});

const port = Number(process.env.PORT) || 4000;
if (require.main === module) {
  app.listen(port, () => console.log(`ClientFlow CRM API (concept build) on http://localhost:${port}`));
}

module.exports = { app, pool };

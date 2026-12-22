// FitTrack Studio API (fictional sample) — Express + PostgreSQL
// Gym/fitness booking: classes, capacity-checked bookings with waitlist,
// memberships, progress tracking, payments and check-in.
import express from "express";
import pg from "pg";
import jwt from "jsonwebtoken";

const app = express();
app.use(express.json());

const pool = new pg.Pool({ connectionString: process.env.DATABASE_URL });

// ---------- helpers ----------
const wrap = (fn) => (req, res, next) => fn(req, res, next).catch(next);

// JWT auth middleware: verifies the Bearer token issued at login and
// attaches { id, role } to req.user. (Login itself is a stub below —
// in production the password is checked against password_hash with
// bcrypt, then a token is signed with JWT_SECRET.)
function requireAuth(req, res, next) {
  const token = (req.headers.authorization || "").replace("Bearer ", "");
  try {
    req.user = jwt.verify(token, process.env.JWT_SECRET);
    next();
  } catch {
    res.status(401).json({ error: "Please sign in." });
  }
}

function requireAdmin(req, res, next) {
  if (req.user?.role !== "admin") {
    return res.status(403).json({ error: "Admin access only." });
  }
  next();
}

app.get("/api/health", (req, res) => res.json({ ok: true, service: "fittrack" }));

// ---------- auth (stub) ----------
// Sample only: a real deployment verifies email + bcrypt password hash
// against the users table, then returns jwt.sign({ id, role }, JWT_SECRET).
app.post("/api/auth/login", wrap(async (req, res) => {
  const { email } = req.body;
  if (!email) return res.status(422).json({ error: "Email is required." });
  const { rows } = await pool.query(
    "SELECT id, name, role FROM users WHERE email = $1",
    [email]
  );
  if (!rows.length) return res.status(401).json({ error: "Invalid credentials." });
  const token = jwt.sign(
    { id: rows[0].id, role: rows[0].role },
    process.env.JWT_SECRET,
    { expiresIn: "7d" }
  );
  res.json({ token, user: rows[0] });
}));

// ---------- classes ----------
app.get("/api/classes", wrap(async (req, res) => {
  const { day = "", type = "" } = req.query;
  const { rows } = await pool.query(
    `SELECT c.*, t.name AS trainer_name,
            COUNT(b.id) FILTER (WHERE b.status = 'booked')   AS booked,
            COUNT(b.id) FILTER (WHERE b.status = 'waitlist') AS waitlisted,
            c.capacity - COUNT(b.id) FILTER (WHERE b.status = 'booked') AS spots_left
       FROM classes c
       JOIN trainers t ON t.id = c.trainer_id
       LEFT JOIN bookings b ON b.class_id = c.id
      WHERE ($1 = '' OR c.day = $1)
        AND ($2 = '' OR c.type = $2)
      GROUP BY c.id, t.name
      ORDER BY array_position(
                 ARRAY['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'],
                 c.day), c.starts_at`,
    [day, type]
  );
  res.json({ classes: rows });
}));

app.get("/api/trainers", wrap(async (req, res) => {
  const { rows } = await pool.query(
    `SELECT t.*,
            COALESCE(json_agg(json_build_object(
              'id', c.id, 'name', c.name, 'day', c.day, 'starts_at', c.starts_at)
              ORDER BY c.starts_at) FILTER (WHERE c.id IS NOT NULL), '[]') AS classes
       FROM trainers t
       LEFT JOIN classes c ON c.trainer_id = t.id
      GROUP BY t.id
      ORDER BY t.rating DESC`
  );
  res.json({ trainers: rows });
}));

app.post("/api/classes", requireAuth, requireAdmin, wrap(async (req, res) => {
  const { name, type, day, startsAt, trainerId, capacity } = req.body;
  if (!name || name.trim().length < 3) {
    return res.status(422).json({ error: "Give the class a name." });
  }
  if (!(capacity >= 1 && capacity <= 100)) {
    return res.status(422).json({ error: "Capacity must be 1–100." });
  }
  const { rows } = await pool.query(
    `INSERT INTO classes (name, type, day, starts_at, trainer_id, capacity)
     VALUES ($1, $2, $3, $4, $5, $6) RETURNING *`,
    [name.trim(), type, day, startsAt, trainerId, capacity]
  );
  res.status(201).json({ class: rows[0] });
}));

// ---------- bookings (transactional, capacity-checked) ----------
app.get("/api/bookings/mine", requireAuth, wrap(async (req, res) => {
  const { rows } = await pool.query(
    `SELECT b.id, b.status, b.checked_in, c.name, c.type, c.day, c.starts_at,
            t.name AS trainer_name
       FROM bookings b
       JOIN classes c ON c.id = b.class_id
       JOIN trainers t ON t.id = c.trainer_id
      WHERE b.user_id = $1 AND b.status <> 'cancelled'
      ORDER BY b.created_at DESC`,
    [req.user.id]
  );
  res.json({ bookings: rows });
}));

app.post("/api/bookings", requireAuth, wrap(async (req, res) => {
  const { classId } = req.body;
  const client = await pool.connect();
  try {
    await client.query("BEGIN");
    // Lock the class row so two members cannot take the last spot at once.
    const cls = await client.query(
      "SELECT capacity FROM classes WHERE id = $1 FOR UPDATE",
      [classId]
    );
    if (!cls.rows.length) {
      await client.query("ROLLBACK");
      return res.status(404).json({ error: "Class not found." });
    }
    const { rows: counts } = await client.query(
      `SELECT COUNT(*) FILTER (WHERE status = 'booked')   AS booked,
              COUNT(*) FILTER (WHERE status = 'waitlist') AS waitlisted
         FROM bookings WHERE class_id = $1`,
      [classId]
    );
    const booked = Number(counts[0].booked);
    const status = booked < cls.rows[0].capacity ? "booked" : "waitlist";
    const { rows } = await client.query(
      `INSERT INTO bookings (user_id, class_id, status) VALUES ($1, $2, $3)
       ON CONFLICT (user_id, class_id)
       DO UPDATE SET status = EXCLUDED.status, checked_in = FALSE
       RETURNING id, status`,
      [req.user.id, classId, status]
    );
    await client.query("COMMIT");
    res.status(201).json({
      booking: rows[0],
      waitlistPosition: status === "waitlist" ? Number(counts[0].waitlisted) + 1 : null,
    });
  } catch (err) {
    await client.query("ROLLBACK");
    throw err;
  } finally {
    client.release();
  }
}));

app.delete("/api/bookings/:id", requireAuth, wrap(async (req, res) => {
  const client = await pool.connect();
  try {
    await client.query("BEGIN");
    const { rows } = await client.query(
      `UPDATE bookings SET status = 'cancelled'
        WHERE id = $1 AND user_id = $2 AND status <> 'cancelled'
        RETURNING class_id, status`,
      [req.params.id, req.user.id]
    );
    if (!rows.length) {
      await client.query("ROLLBACK");
      return res.status(404).json({ error: "Booking not found." });
    }
    // Freeing a booked spot promotes the longest-waiting member.
    let promoted = null;
    if (rows[0].status === "booked") {
      const next = await client.query(
        `UPDATE bookings SET status = 'booked'
          WHERE id = (SELECT id FROM bookings
                       WHERE class_id = $1 AND status = 'waitlist'
                       ORDER BY created_at LIMIT 1)
          RETURNING id, user_id`,
        [rows[0].class_id]
      );
      promoted = next.rows[0] || null;
    }
    await client.query("COMMIT");
    res.json({ cancelled: true, promoted });
  } catch (err) {
    await client.query("ROLLBACK");
    throw err;
  } finally {
    client.release();
  }
}));

app.post("/api/bookings/:id/check-in", requireAuth, wrap(async (req, res) => {
  const { rows } = await pool.query(
    `UPDATE bookings b SET checked_in = TRUE
       FROM classes c
      WHERE b.id = $1 AND b.user_id = $2 AND b.status = 'booked'
        AND c.id = b.class_id
        AND c.day = trim(to_char(now(), 'Day'))  -- only today's class
      RETURNING b.id, b.checked_in`,
    [req.params.id, req.user.id]
  );
  if (!rows.length) {
    return res.status(422).json({ error: "No booked class for today to check in to." });
  }
  res.json({ booking: rows[0] });
}));

// ---------- memberships & payments ----------
app.get("/api/memberships/plans", wrap(async (req, res) => {
  const { rows } = await pool.query(
    "SELECT * FROM membership_plans ORDER BY monthly_price"
  );
  res.json({ plans: rows });
}));

app.post("/api/memberships/choose", requireAuth, wrap(async (req, res) => {
  const { planId } = req.body;
  const client = await pool.connect();
  try {
    await client.query("BEGIN");
    // Price is always read from the database, never trusted from the client.
    const plan = await client.query(
      "SELECT * FROM membership_plans WHERE id = $1",
      [planId]
    );
    if (!plan.rows.length) {
      await client.query("ROLLBACK");
      return res.status(422).json({ error: "Unknown plan." });
    }
    await client.query(
      `INSERT INTO memberships (user_id, plan_id, status)
       VALUES ($1, $2, 'pending_payment')
       ON CONFLICT (user_id)
       DO UPDATE SET plan_id = EXCLUDED.plan_id, status = 'pending_payment'`,
      [req.user.id, planId]
    );
    const { rows } = await client.query(
      `INSERT INTO payments (user_id, description, amount)
       VALUES ($1, $2, $3) RETURNING reference, amount, status`,
      [req.user.id, `${plan.rows[0].name} membership — first month`, plan.rows[0].monthly_price]
    );
    await client.query("COMMIT");
    res.status(201).json({ invoice: rows[0], membershipStatus: "pending_payment" });
  } catch (err) {
    await client.query("ROLLBACK");
    throw err;
  } finally {
    client.release();
  }
}));

app.get("/api/payments/mine", requireAuth, wrap(async (req, res) => {
  const { rows } = await pool.query(
    `SELECT reference, description, amount, status, created_at, paid_at
       FROM payments WHERE user_id = $1 ORDER BY created_at DESC`,
    [req.user.id]
  );
  res.json({ payments: rows });
}));

// Simulated payment: marks the invoice paid and activates the membership.
app.post("/api/payments/:reference/pay", requireAuth, wrap(async (req, res) => {
  const client = await pool.connect();
  try {
    await client.query("BEGIN");
    const { rows } = await client.query(
      `UPDATE payments SET status = 'paid', paid_at = now()
        WHERE reference = $1 AND user_id = $2 AND status = 'unpaid'
        RETURNING reference, amount, status`,
      [req.params.reference, req.user.id]
    );
    if (!rows.length) {
      await client.query("ROLLBACK");
      return res.status(404).json({ error: "Unpaid invoice not found." });
    }
    await client.query(
      "UPDATE memberships SET status = 'active' WHERE user_id = $1",
      [req.user.id]
    );
    await client.query("COMMIT");
    res.json({ payment: rows[0], membershipStatus: "active" });
  } catch (err) {
    await client.query("ROLLBACK");
    throw err;
  } finally {
    client.release();
  }
}));

// ---------- progress ----------
app.get("/api/progress/mine", requireAuth, wrap(async (req, res) => {
  const { rows } = await pool.query(
    `SELECT weight_kg, workouts, logged_at
       FROM progress_logs WHERE user_id = $1
      ORDER BY logged_at DESC LIMIT 30`,
    [req.user.id]
  );
  res.json({ progress: rows });
}));

app.post("/api/progress", requireAuth, wrap(async (req, res) => {
  const weight = Number(req.body.weightKg);
  const workouts = Number(req.body.workouts);
  if (!(weight >= 30 && weight <= 300)) {
    return res.status(422).json({ error: "Enter a weight between 30 and 300 kg." });
  }
  if (!(workouts >= 0 && workouts <= 14)) {
    return res.status(422).json({ error: "Workouts must be 0–14." });
  }
  const { rows } = await pool.query(
    `INSERT INTO progress_logs (user_id, weight_kg, workouts)
     VALUES ($1, $2, $3) RETURNING weight_kg, workouts, logged_at`,
    [req.user.id, weight, workouts]
  );
  res.status(201).json({ entry: rows[0] });
}));

// ---------- admin ----------
app.get("/api/admin/overview", requireAuth, requireAdmin, wrap(async (req, res) => {
  const { rows } = await pool.query(
    `SELECT
       (SELECT COUNT(*) FROM users WHERE role = 'member')        AS members,
       (SELECT COUNT(*) FROM classes)                            AS classes,
       (SELECT COUNT(*) FROM bookings WHERE status = 'booked')   AS booked,
       (SELECT COALESCE(SUM(capacity), 0) FROM classes)          AS capacity,
       (SELECT COALESCE(SUM(amount), 0) FROM payments
         WHERE status = 'paid')                                  AS revenue`
  );
  const r = rows[0];
  res.json({
    ...r,
    occupancyPct: Number(r.capacity)
      ? Math.round((Number(r.booked) / Number(r.capacity)) * 100)
      : 0,
  });
}));

// ---------- errors ----------
app.use((err, req, res, next) => {
  console.error(err);
  res.status(500).json({ error: "Something went wrong. Please try again." });
});

const port = process.env.PORT || 3000;
app.listen(port, () => console.log(`FitTrack Studio API listening on :${port}`));

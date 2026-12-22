// TableTide API (sample) — Express + PostgreSQL
// Reservations, menu, cart checkout and order tracking.
import express from "express";
import pg from "pg";
import jwt from "jsonwebtoken";

const app = express();
app.use(express.json());

const pool = new pg.Pool({ connectionString: process.env.DATABASE_URL });

// ---------- helpers ----------
const wrap = (fn) => (req, res, next) => fn(req, res, next).catch(next);

function requireAuth(req, res, next) {
  const token = (req.headers.authorization || "").replace("Bearer ", "");
  try {
    req.user = jwt.verify(token, process.env.JWT_SECRET);
    next();
  } catch {
    res.status(401).json({ error: "Please sign in." });
  }
}

function validatePhone(phone) {
  return /^0\d{3}-?\d{7}$/.test(phone || "");
}

// ---------- menu ----------
app.get("/api/menu", wrap(async (req, res) => {
  const { q = "", category = "", veg = "" } = req.query;
  const { rows } = await pool.query(
    `SELECT * FROM menu_items
      WHERE is_available
        AND ($1 = '' OR category = $1)
        AND ($2 = '' OR name ILIKE '%' || $2 || '%')
        AND ($3 = '' OR is_vegetarian)
      ORDER BY category, name`,
    [category, q, veg]
  );
  res.json({ items: rows });
}));

// ---------- reservations ----------
app.post("/api/reservations", wrap(async (req, res) => {
  const { date, slot, guests, name, phone, seating } = req.body;
  if (!name || name.trim().length < 3) {
    return res.status(422).json({ error: "Please enter your name." });
  }
  if (!validatePhone(phone)) {
    return res.status(422).json({ error: "Enter a valid mobile number." });
  }
  // UNIQUE(reservation_date, slot, seating) prevents double-booking a slot.
  try {
    const { rows } = await pool.query(
      `INSERT INTO reservations (reservation_date, slot, guests, name, phone, seating)
       VALUES ($1, $2, $3, $4, $5, $6)
       RETURNING id, reference`,
      [date, slot, guests, name.trim(), phone, seating]
    );
    res.status(201).json({ reservation: rows[0] });
  } catch (err) {
    if (err.code === "23505") { // unique_violation
      return res.status(409).json({ error: "That slot was just taken. Pick another." });
    }
    throw err;
  }
}));

// ---------- orders (transactional checkout) ----------
const PROMOS = { TIDE10: 0.10 };

app.post("/api/orders", requireAuth, wrap(async (req, res) => {
  const { items, promoCode, orderType } = req.body; // items: [{menuItemId, qty}]
  if (!Array.isArray(items) || items.length === 0) {
    return res.status(422).json({ error: "Your cart is empty." });
  }

  const client = await pool.connect();
  try {
    await client.query("BEGIN");

    // Prices are read from the DB — never trusted from the client.
    let subtotal = 0;
    const lines = [];
    for (const item of items) {
      const { rows } = await client.query(
        "SELECT id, name, price FROM menu_items WHERE id = $1 AND is_available",
        [item.menuItemId]
      );
      if (!rows[0]) throw Object.assign(new Error("Item unavailable."), { status: 422 });
      const qty = Math.max(1, Math.min(20, item.qty | 0));
      subtotal += rows[0].price * qty;
      lines.push({ ...rows[0], qty });
    }

    const discount = Math.round(subtotal * (PROMOS[promoCode] || 0));
    const total = subtotal - discount;

    const { rows: orderRows } = await client.query(
      `INSERT INTO orders (user_id, order_type, subtotal, discount, total, status)
       VALUES ($1, $2, $3, $4, $5, 'received') RETURNING id, reference`,
      [req.user.id, orderType, subtotal, discount, total]
    );
    const order = orderRows[0];

    for (const line of lines) {
      await client.query(
        "INSERT INTO order_items (order_id, menu_item_id, qty, unit_price) VALUES ($1,$2,$3,$4)",
        [order.id, line.id, line.qty, line.price]
      );
    }

    await client.query("COMMIT");
    res.status(201).json({ order, total });
  } catch (err) {
    await client.query("ROLLBACK");
    res.status(err.status || 500).json({ error: err.message });
  } finally {
    client.release();
  }
}));

// ---------- order tracking ----------
const ORDER_STAGES = ["received", "preparing", "quality_check", "ready", "delivered"];

app.get("/api/orders/:reference", requireAuth, wrap(async (req, res) => {
  const { rows } = await pool.query(
    "SELECT reference, status, order_type, total, created_at FROM orders WHERE reference = $1 AND user_id = $2",
    [req.params.reference, req.user.id]
  );
  if (!rows[0]) return res.status(404).json({ error: "Order not found." });
  res.json({ order: rows[0], stageIndex: ORDER_STAGES.indexOf(rows[0].status) });
}));

// Staff advance an order one stage at a time.
app.patch("/api/orders/:reference/advance", requireAuth, wrap(async (req, res) => {
  if (req.user.role !== "staff") return res.status(403).json({ error: "Staff only." });
  const { rows } = await pool.query(
    "SELECT id, status FROM orders WHERE reference = $1", [req.params.reference]);
  if (!rows[0]) return res.status(404).json({ error: "Order not found." });
  const next = ORDER_STAGES[ORDER_STAGES.indexOf(rows[0].status) + 1];
  if (!next) return res.status(422).json({ error: "Order already delivered." });
  await pool.query("UPDATE orders SET status = $1 WHERE id = $2", [next, rows[0].id]);
  res.json({ status: next });
}));

// ---------- favourites ----------
app.post("/api/favourites/:menuItemId", requireAuth, wrap(async (req, res) => {
  const { rowCount } = await pool.query(
    `INSERT INTO favourites (user_id, menu_item_id) VALUES ($1, $2)
     ON CONFLICT DO NOTHING`,
    [req.user.id, req.params.menuItemId]
  );
  if (rowCount === 0) {
    await pool.query(
      "DELETE FROM favourites WHERE user_id = $1 AND menu_item_id = $2",
      [req.user.id, req.params.menuItemId]
    );
    return res.json({ favourite: false });
  }
  res.json({ favourite: true });
}));

app.use((err, req, res, next) => {
  console.error(err);
  res.status(500).json({ error: "Something went wrong." });
});

app.listen(process.env.PORT || 3000, () => console.log("TableTide API listening"));

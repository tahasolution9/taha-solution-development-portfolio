/**
 * TravelNest — travel booking API (sample / portfolio project)
 * Stack: Node.js + Express + PostgreSQL (pg)
 *
 * This is a fictional sample backend built to show API design, validation,
 * pricing and refund logic. It is not connected to any real hotel, airline
 * or payment provider.
 *
 * Run:  npm install express pg cors dotenv
 *       DATABASE_URL=postgres://user:pass@localhost:5432/travelnest node server.js
 * Then: psql "$DATABASE_URL" -f schema.sql
 */
"use strict";

const express = require("express");
const cors = require("cors");
const crypto = require("crypto");
const { Pool } = require("pg");

const app = express();
app.use(cors());
app.use(express.json());

const pool = new Pool({ connectionString: process.env.DATABASE_URL });
const PORT = process.env.PORT || 4000;

/* ---------------- Constants (mirror the demo's pricing rules) ---------------- */
const TAX_RATE = 0.12;        // 12% taxes
const SERVICE_RATE = 0.05;    // 5% service fee
const BAGGAGE_FEE = 35;       // USD per passenger, flights only
const COUPONS = {
  TRAVEL10: { type: "percent", value: 10, appliesTo: ["hotel", "flight"] },
  FREEBAG:  { type: "free_baggage", value: 0, appliesTo: ["flight"] },
};
const RATES = { USD: 1, PKR: 278, EUR: 0.92, GBP: 0.79 }; // sample FX rates

/* ---------------- Helpers ---------------- */
const round2 = (n) => Math.round(n * 100) / 100;
const isEmail = (s) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(s || ""));
const todayISO = () => new Date().toISOString().slice(0, 10);
const daysBetween = (a, b) => Math.round((new Date(b) - new Date(a)) / 86400000);
const makeRef = () => "TN-" + crypto.randomBytes(3).toString("hex").toUpperCase();

function bad(res, message, status = 400) {
  return res.status(status).json({ error: message });
}

/** Price a booking exactly like the front-end demo does. */
function priceBooking({ listing, option, nights, guests, coupons = [] }) {
  const unit = round2(listing.base_price * option.price_multiplier);
  const base = listing.type === "hotel" ? unit * nights : unit * guests;

  let baggage = 0;
  if (listing.type === "flight") {
    baggage = coupons.includes("FREEBAG") ? 0 : BAGGAGE_FEE * guests;
  }
  const discount = coupons.includes("TRAVEL10") ? base * 0.1 : 0;
  const taxable = base - discount + baggage;
  const taxes = taxable * TAX_RATE;
  const serviceFee = taxable * SERVICE_RATE;

  return {
    unitPrice: round2(unit),
    base: round2(base),
    baggage: round2(baggage),
    discount: round2(discount),
    taxes: round2(taxes),
    serviceFee: round2(serviceFee),
    total: round2(taxable + taxes + serviceFee),
  };
}

/** Refund tiers: 14+ days 90% · 7-13 days 70% · 3-6 days 40% · <3 days 10% · past 0%. */
function refundQuote(total, checkinISO) {
  const days = daysBetween(todayISO(), checkinISO);
  const pct = days >= 14 ? 90 : days >= 7 ? 70 : days >= 3 ? 40 : days >= 0 ? 10 : 0;
  const refund = round2((total * pct) / 100);
  return { daysUntilTrip: days, refundPct: pct, refund, cancellationFee: round2(total - refund) };
}

/** Validate dates/guests/coupons for a listing + option. Returns error string or null. */
function validateBookingInput({ listing, option, checkin, checkout, guests, coupons = [] }) {
  if (!checkin) return "checkin date is required";
  if (checkin < todayISO()) return "checkin cannot be in the past";
  if (listing.type === "hotel") {
    if (!checkout) return "checkout date is required for hotels";
    if (checkout <= checkin) return "checkout must be after checkin";
  }
  if (!Number.isInteger(guests) || guests < 1) return "guests must be at least 1";
  if (guests > 6) return "maximum 6 guests per booking";
  if (guests > option.capacity) return `this option fits up to ${option.capacity} guests`;
  for (const code of coupons) {
    const coupon = COUPONS[code];
    if (!coupon) return `invalid coupon code: ${code}`;
    if (!coupon.appliesTo.includes(listing.type)) {
      return `coupon ${code} does not apply to ${listing.type} bookings`;
    }
  }
  return null;
}

async function getListingAndOption(listingId, optionId) {
  const { rows: listings } = await pool.query("SELECT * FROM listings WHERE id = $1", [listingId]);
  if (!listings.length) return {};
  const { rows: options } = await pool.query(
    "SELECT * FROM listing_options WHERE id = $1 AND listing_id = $2", [optionId, listingId]);
  return { listing: listings[0], option: options[0] };
}

/* ---------------- Listings: search, filters, sort ---------------- */
// GET /api/listings?search=dubai&type=hotel&minRating=4.5&maxPrice=300&sort=price-asc
app.get("/api/listings", async (req, res) => {
  const { search = "", type = "", minRating = 0, maxPrice = 100000, sort = "featured" } = req.query;
  const sorts = {
    "price-asc": "base_price ASC",
    "price-desc": "base_price DESC",
    rating: "rating DESC",
    name: "name ASC",
    featured: "rating DESC, review_count DESC",
  };
  const { rows } = await pool.query(
    `SELECT * FROM listings
      WHERE ($1 = '' OR name ILIKE '%' || $1 || '%' OR place ILIKE '%' || $1 || '%')
        AND ($2 = '' OR type = $2)
        AND rating >= $3 AND base_price <= $4
      ORDER BY ${sorts[sort] || sorts.featured}`,
    [search, type, Number(minRating), Number(maxPrice)]
  );
  res.json({ count: rows.length, listings: rows });
});

// GET /api/listings/:id  (detail + room/seat options + reviews)
app.get("/api/listings/:id", async (req, res) => {
  const { rows } = await pool.query("SELECT * FROM listings WHERE id = $1", [req.params.id]);
  if (!rows.length) return bad(res, "listing not found", 404);
  const { rows: options } = await pool.query(
    "SELECT * FROM listing_options WHERE listing_id = $1 ORDER BY price_multiplier", [req.params.id]);
  const { rows: reviews } = await pool.query(
    "SELECT id, author, rating, body, created_at FROM reviews WHERE listing_id = $1 ORDER BY created_at DESC LIMIT 50",
    [req.params.id]);
  res.json({ listing: rows[0], options, reviews });
});

/* ---------------- Price quote (no booking created) ---------------- */
// POST /api/quote { listingId, optionId, checkin, checkout, guests, coupons }
app.post("/api/quote", async (req, res) => {
  const { listingId, optionId, checkin, checkout, guests, coupons = [] } = req.body || {};
  const { listing, option } = await getListingAndOption(listingId, optionId);
  if (!listing) return bad(res, "listing not found", 404);
  if (!option) return bad(res, "option not found for this listing", 404);
  const error = validateBookingInput({ listing, option, checkin, checkout, guests, coupons });
  if (error) return bad(res, error);
  const nights = listing.type === "hotel" ? daysBetween(checkin, checkout) : 1;
  res.json({ nights, ...priceBooking({ listing, option, nights, guests, coupons }) });
});

/* ---------------- Bookings ---------------- */
// POST /api/bookings { listingId, optionId, checkin, checkout, guests, coupons,
//                      guestName, email, phone, paymentMethod, notes }
app.post("/api/bookings", async (req, res) => {
  const b = req.body || {};
  if (!b.guestName || b.guestName.trim().length < 2) return bad(res, "guestName is required");
  if (!isEmail(b.email)) return bad(res, "a valid email is required");
  if (String(b.phone || "").replace(/\D/g, "").length < 7) return bad(res, "a valid phone is required");

  const { listing, option } = await getListingAndOption(b.listingId, b.optionId);
  if (!listing) return bad(res, "listing not found", 404);
  if (!option) return bad(res, "option not found for this listing", 404);
  const coupons = Array.isArray(b.coupons) ? b.coupons.map((c) => String(c).toUpperCase()) : [];
  const error = validateBookingInput({ ...b, listing, option, coupons });
  if (error) return bad(res, error);

  const nights = listing.type === "hotel" ? daysBetween(b.checkin, b.checkout) : 1;
  const price = priceBooking({ listing, option, nights, guests: b.guests, coupons });
  const reference = makeRef();

  // NOTE: a real system would charge the card here via a payment provider
  // (e.g. Stripe) and only insert the booking after a successful charge.
  const { rows } = await pool.query(
    `INSERT INTO bookings
       (reference, listing_id, option_id, guest_name, email, phone, notes,
        checkin, checkout, guests, coupons, payment_method,
        base_amount, baggage_amount, discount_amount, taxes, service_fee, total, status)
     VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,$15,$16,$17,$18,'confirmed')
     RETURNING *`,
    [reference, listing.id, option.id, b.guestName.trim(), b.email, b.phone, b.notes || null,
     b.checkin, listing.type === "hotel" ? b.checkout : b.checkin, b.guests, coupons,
     b.paymentMethod || "card", price.base, price.baggage, price.discount,
     price.taxes, price.serviceFee, price.total]
  );
  res.status(201).json({ booking: rows[0], price });
});

// GET /api/bookings?email=you@example.com   (My Trips)
app.get("/api/bookings", async (req, res) => {
  if (!isEmail(req.query.email)) return bad(res, "a valid email query parameter is required");
  const { rows } = await pool.query(
    `SELECT b.*, l.name AS listing_name, l.type AS listing_type, o.name AS option_name
       FROM bookings b
       JOIN listings l ON l.id = b.listing_id
       JOIN listing_options o ON o.id = b.option_id
      WHERE b.email = $1 ORDER BY b.created_at DESC`,
    [req.query.email]
  );
  res.json({ count: rows.length, bookings: rows });
});

// POST /api/bookings/:reference/cancel  { email }  -> refund calculation + cancellation
app.post("/api/bookings/:reference/cancel", async (req, res) => {
  const { rows } = await pool.query(
    "SELECT * FROM bookings WHERE reference = $1", [req.params.reference]);
  if (!rows.length) return bad(res, "booking not found", 404);
  const booking = rows[0];
  if (booking.email !== (req.body || {}).email) return bad(res, "email does not match this booking", 403);
  if (booking.status === "cancelled") return bad(res, "booking is already cancelled", 409);

  const quote = refundQuote(Number(booking.total), booking.checkin.toISOString().slice(0, 10));
  const { rows: updated } = await pool.query(
    `UPDATE bookings SET status = 'cancelled', refund_amount = $2, refund_pct = $3,
            cancelled_at = now()
      WHERE reference = $1 RETURNING *`,
    [booking.reference, quote.refund, quote.refundPct]
  );
  // NOTE: a real system would issue the refund via the payment provider here.
  res.json({ booking: updated[0], ...quote });
});

/* ---------------- Wishlist ---------------- */
// GET /api/wishlist?email=...   POST /api/wishlist { email, listingId }   DELETE /api/wishlist { email, listingId }
app.get("/api/wishlist", async (req, res) => {
  if (!isEmail(req.query.email)) return bad(res, "a valid email query parameter is required");
  const { rows } = await pool.query(
    `SELECT l.* FROM wishlist w JOIN listings l ON l.id = w.listing_id
      WHERE w.email = $1 ORDER BY w.created_at DESC`, [req.query.email]);
  res.json({ count: rows.length, listings: rows });
});
app.post("/api/wishlist", async (req, res) => {
  const { email, listingId } = req.body || {};
  if (!isEmail(email) || !listingId) return bad(res, "email and listingId are required");
  await pool.query(
    "INSERT INTO wishlist (email, listing_id) VALUES ($1,$2) ON CONFLICT DO NOTHING",
    [email, listingId]);
  res.status(201).json({ saved: true });
});
app.delete("/api/wishlist", async (req, res) => {
  const { email, listingId } = req.body || {};
  await pool.query("DELETE FROM wishlist WHERE email = $1 AND listing_id = $2", [email, listingId]);
  res.json({ removed: true });
});

/* ---------------- Reviews ---------------- */
// POST /api/listings/:id/reviews { author, rating, body }
app.post("/api/listings/:id/reviews", async (req, res) => {
  const { author, rating, body } = req.body || {};
  if (!author || author.trim().length < 2) return bad(res, "author name is required");
  if (!Number.isInteger(rating) || rating < 1 || rating > 5) return bad(res, "rating must be 1-5");
  if (!body || body.trim().length < 4) return bad(res, "review text is too short");
  const { rows } = await pool.query(
    `INSERT INTO reviews (listing_id, author, rating, body) VALUES ($1,$2,$3,$4) RETURNING *`,
    [req.params.id, author.trim(), rating, body.trim()]
  );
  res.status(201).json({ review: rows[0] });
});

/* ---------------- Itinerary builder ---------------- */
// GET /api/itinerary?email=...   PUT /api/itinerary { email, days: [[{activityId,time}],[],[]] }
app.get("/api/itinerary", async (req, res) => {
  if (!isEmail(req.query.email)) return bad(res, "a valid email query parameter is required");
  const { rows } = await pool.query(
    `SELECT i.day_index, i.start_time, a.* FROM itinerary_items i
       JOIN activities a ON a.id = i.activity_id
      WHERE i.email = $1 ORDER BY i.day_index, i.start_time`, [req.query.email]);
  const days = [[], [], []];
  for (const row of rows) days[row.day_index].push(row);
  res.json({ days });
});
app.put("/api/itinerary", async (req, res) => {
  const { email, days } = req.body || {};
  if (!isEmail(email) || !Array.isArray(days) || days.length !== 3) {
    return bad(res, "email and a 3-day plan are required");
  }
  const client = await pool.connect();
  try {
    await client.query("BEGIN");
    await client.query("DELETE FROM itinerary_items WHERE email = $1", [email]);
    for (let d = 0; d < 3; d++) {
      const seenTimes = new Set();
      for (const item of days[d]) {
        if (seenTimes.has(item.time)) throw new Error(`time clash on day ${d + 1} at ${item.time}`);
        seenTimes.add(item.time);
        await client.query(
          "INSERT INTO itinerary_items (email, day_index, activity_id, start_time) VALUES ($1,$2,$3,$4)",
          [email, d, item.activityId, item.time]);
      }
    }
    await client.query("COMMIT");
    res.json({ saved: true });
  } catch (err) {
    await client.query("ROLLBACK");
    bad(res, err.message);
  } finally {
    client.release();
  }
});

/* ---------------- Currency converter ---------------- */
// GET /api/convert?amount=100&from=USD&to=PKR
app.get("/api/convert", (req, res) => {
  const amount = Number(req.query.amount);
  const from = String(req.query.from || "USD").toUpperCase();
  const to = String(req.query.to || "PKR").toUpperCase();
  if (!(amount >= 0) || !RATES[from] || !RATES[to]) {
    return bad(res, "provide amount >= 0 and from/to in USD, PKR, EUR, GBP");
  }
  res.json({ amount, from, to, converted: round2((amount / RATES[from]) * RATES[to]), rates: RATES });
});

/* ---------------- Admin dashboard ---------------- */
// GET /api/admin/stats   GET /api/admin/bookings   PATCH /api/admin/bookings/:reference { status }
// NOTE: a real deployment must protect these with admin authentication.
app.get("/api/admin/stats", async (_req, res) => {
  const { rows } = await pool.query(
    `SELECT COUNT(*)::int AS total_bookings,
            COUNT(*) FILTER (WHERE status = 'pending')::int AS pending,
            COUNT(*) FILTER (WHERE status = 'confirmed')::int AS confirmed,
            COALESCE(SUM(total) FILTER (WHERE status = 'confirmed'), 0) AS confirmed_revenue,
            COALESCE(AVG(total) FILTER (WHERE status = 'confirmed'), 0) AS average_booking_value
       FROM bookings`);
  res.json(rows[0]);
});
app.get("/api/admin/bookings", async (_req, res) => {
  const { rows } = await pool.query(
    `SELECT b.*, l.name AS listing_name FROM bookings b
       JOIN listings l ON l.id = b.listing_id
      ORDER BY b.created_at DESC LIMIT 200`);
  res.json({ count: rows.length, bookings: rows });
});
app.patch("/api/admin/bookings/:reference", async (req, res) => {
  const { status } = req.body || {};
  if (!["pending", "confirmed", "cancelled"].includes(status)) {
    return bad(res, "status must be pending, confirmed or cancelled");
  }
  const { rows } = await pool.query(
    "UPDATE bookings SET status = $2 WHERE reference = $1 RETURNING *",
    [req.params.reference, status]);
  if (!rows.length) return bad(res, "booking not found", 404);
  res.json({ booking: rows[0] });
});

app.get("/api/health", (_req, res) => res.json({ ok: true, service: "travelnest-sample" }));

app.listen(PORT, () => console.log(`TravelNest sample API listening on http://localhost:${PORT}`));

"use strict";
/**
 * BrandForge data layer (representative).
 * In production these functions would query PostgreSQL via db/schema.sql;
 * here they use an in-memory store so the API runs with zero setup.
 */

const PALETTES = [
  { primary: "#E85D4D", accent: "#B8325F", ink: "#2B2320", cream: "#FFF6EC", gold: "#E9A13B" },
  { primary: "#D1495B", accent: "#7C2D4E", ink: "#33272A", cream: "#FFF1E6", gold: "#F2A65A" },
  { primary: "#E07A3F", accent: "#9C3848", ink: "#2E2118", cream: "#FDF3E3", gold: "#C98A2D" },
  { primary: "#C94F6D", accent: "#6E1E3C", ink: "#2B2320", cream: "#FFF0F0", gold: "#E9A13B" },
  { primary: "#E4572E", accent: "#A4133C", ink: "#241A15", cream: "#FFF6EC", gold: "#F2B705" },
  { primary: "#B8325F", accent: "#E85D4D", ink: "#33272A", cream: "#FFEFE6", gold: "#D98E4A" },
];

const TEMPLATES = [
  { name: "Café Minimal", cat: "Logo", desc: "cafe coffee bakery" },
  { name: "Sale Burst", cat: "Social", desc: "sale offer discount shop" },
  { name: "Wedding Elegance", cat: "Print", desc: "wedding invitation flyer" },
  { name: "Jam Jar Label", cat: "Packaging", desc: "jam honey label jar" },
  { name: "Bold Thumbnail", cat: "YouTube", desc: "youtube video bold title" },
  { name: "Novel Cover", cat: "Book", desc: "novel book cover story" },
  { name: "Real Estate Post", cat: "Social", desc: "property house real estate" },
  { name: "Luxury Card", cat: "Print", desc: "business card luxury gold" },
];

const SERVICE_PRICES = {
  "Logo & Graphic Design": 15,
  "Social Media Design pack": 25,
  "Business Card": 10,
  Flyer: 10,
  "Packaging / Label": 20,
  "Book Cover": 18,
  "YouTube Thumbnail pack": 12,
};

const kits = new Map();
let kitSeq = 0;
const orders = new Map();
let orderSeq = 0;

function listKits() {
  return [...kits.values()];
}

function createKit({ name, state }) {
  const kit = { id: ++kitSeq, name, state, createdAt: new Date().toISOString() };
  kits.set(kit.id, kit);
  return kit;
}

function getKit(id) {
  return kits.get(Number(id)) || null;
}

function deleteKit(id) {
  return kits.delete(Number(id));
}

function searchTemplates({ cat = "All", q = "" } = {}) {
  const needle = String(q).trim().toLowerCase();
  return TEMPLATES.filter(
    (t) =>
      (cat === "All" || t.cat === cat) &&
      (!needle || `${t.name} ${t.cat} ${t.desc}`.toLowerCase().includes(needle))
  );
}

/** WCAG 2.x relative-luminance contrast ratio between two hex colours. */
function contrastRatio(fg, bg) {
  const lum = (hex) => {
    const c = hex.replace("#", "");
    const [r, g, b] = [0, 2, 4].map((i) => {
      const v = parseInt(c.substr(i, 2), 16) / 255;
      return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
  };
  const [l1, l2] = [lum(fg), lum(bg)];
  const ratio = (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
  const grade =
    ratio >= 7 ? "AAA" : ratio >= 4.5 ? "AA" : ratio >= 3 ? "AA large text only" : "Fail";
  return { ratio: Number(ratio.toFixed(2)), grade };
}

/** Package quote: service prices + $5/revision round, 15% off for 4+ services. */
function quote({ services = [], revisions = 0 } = {}) {
  const lines = services
    .filter((s) => s in SERVICE_PRICES)
    .map((s) => ({ service: s, price: SERVICE_PRICES[s] }));
  let total = lines.reduce((sum, l) => sum + l.price, 0) + Math.max(0, revisions) * 5;
  let discount = 0;
  if (lines.length >= 4) {
    discount = Math.round(total * 0.15);
    total -= discount;
  }
  return { lines, revisions, discount, total, currency: "USD" };
}

function createOrder(brief) {
  const order = {
    id: ++orderSeq,
    ...brief,
    status: "brief_received",
    revisions: [{ round: 1, note: "First concepts", done: false }],
    createdAt: new Date().toISOString(),
  };
  orders.set(order.id, order);
  return order;
}

function getOrder(id) {
  return orders.get(Number(id)) || null;
}

function addRevision(orderId, note) {
  const order = getOrder(orderId);
  if (!order) return null;
  const revision = { round: order.revisions.length + 1, note, done: false };
  order.revisions.push(revision);
  return revision;
}

module.exports = {
  PALETTES,
  TEMPLATES,
  SERVICE_PRICES,
  listKits,
  createKit,
  getKit,
  deleteKit,
  searchTemplates,
  contrastRatio,
  quote,
  createOrder,
  getOrder,
  addRevision,
};

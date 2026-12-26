# BrandForge — Brand Identity & Graphic Design Studio (Concept Build)

> **Concept build by Taha Solutions · Fictional brand, demo data.**
> BrandForge is a fictional brand identity & graphic design studio platform built as a
> portfolio concept. It covers Logo & Graphic Design, Social Media Design, Business Card,
> Flyer, Packaging/Label, Book Cover and YouTube Thumbnail services.

- **Live demo:** `docs/demos/brandforge-design/index.html` (single self-contained HTML file,
  inline CSS/JS, inline SVG artwork, no external assets or CDN)
- **Colour scheme:** coral / rose + warm cream + charcoal (deliberately not blue)
- **Backend (representative):** Node/Express-style API in `api/`, PostgreSQL schema in `db/`.
  The demo itself runs fully in the browser (localStorage for saved kits); the API shows how
  the same product would be wired to a real server.

## What it does

Type a client brand name once and every deliverable updates live: logo lockups and
variations, business card, social post (3 sizes), flyer, packaging label, book cover and
YouTube thumbnail. Palettes can be generated or hand-picked, checked for WCAG contrast, and
exported as an SVG logo or CSS variables. A template gallery, pricing calculator, revision
tracker, deliverables checklist and a validated order brief with WhatsApp handoff complete
the studio workflow.

## 32 features

1. Live brand name & tagline editor updating every lockup
2. Logo mark picker with six inline SVG marks
3. Colour palette generator with curated palettes
4. Custom colour pickers for primary, accent and ink
5. Click-to-copy hex codes
6. Font pairing picker with four pairings
7. Logo variations viewer (primary, stacked, mono, reverse)
8. Business card designer (person, role, phone)
9. Business card flip front/back
10. Social post designer (headline and subtext)
11. Social size switcher (square, story, landscape)
12. Flyer designer (title, date, venue)
13. Packaging label preview (product, descriptor, weight)
14. Book cover preview (title, author, genre)
15. YouTube thumbnail preview (title and badge)
16. Save brand kits to localStorage
17. Load and delete saved brand kits
18. Export logo as downloadable SVG
19. Export palette as CSS variables (copy or download)
20. WCAG contrast checker
21. Mockup gallery filter by category
22. Template search
23. Favourite templates toggle
24. Pricing package calculator with bundle discount
25. Revision tracker (add and complete rounds)
26. Deliverables checklist with progress bar
27. Order brief form with validation
28. WhatsApp handoff link built from the brief
29. Toast notifications
30. Undo last design change
31. Reset to defaults
32. Print brand sheet

## Project structure

```
brandforge-design/
├── README.md          ← this file
├── api/
│   ├── server.js      ← Express app: routes, validation, pricing, contrast, exports
│   └── brandkits.js   ← in-memory brand-kit store + palette/template data layer
└── db/
    └── schema.sql     ← PostgreSQL schema (clients, brand_kits, orders, revisions, …)
```

## API overview (representative)

| Method | Route | Purpose |
|---|---|---|
| GET | `/api/health` | Service health check |
| GET | `/api/palettes` | Curated colour palettes |
| GET | `/api/templates?cat=&q=` | Template gallery with filter + search |
| POST | `/api/contrast` | WCAG contrast ratio for two hex colours |
| POST | `/api/quote` | Package price with bundle discount |
| GET/POST | `/api/brand-kits` | List / save brand kits |
| GET/DELETE | `/api/brand-kits/:id` | Load / delete a brand kit |
| POST | `/api/orders` | Validate an order brief, return WhatsApp handoff link |
| GET | `/api/orders/:id/revisions` | Revision rounds for an order |
| POST | `/api/orders/:id/revisions` | Add a revision round |

## Running the backend (optional)

The demo needs no server — just open the HTML file. To run the representative API:

```bash
cd projects/brandforge-design
npm init -y && npm install express
node api/server.js        # listens on PORT (default 4100)
```

## Notes

- All brands, people, prices and turnaround copy in the demo are fictional/illustrative.
- WhatsApp handoff points to Taha Solutions' published number for real enquiries.
- Accessibility: labelled controls, keyboard-flippable business card, aria-live toasts and
  progress text, responsive layout that stacks on mobile.

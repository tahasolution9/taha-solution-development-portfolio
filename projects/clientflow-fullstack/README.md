# ClientFlow CRM — Concept Build (Full Stack Node)

A fictional CRM concept build: contacts, companies, a drag-and-drop deals
pipeline, tasks, calendar agenda, lead scoring, email templates, reports,
team roles, CSV import/export, notifications and an audit log.

- **Live demo:** `docs/demos/clientflow-fullstack/index.html` — a single
  self-contained HTML file with **24 working features** (JavaScript state +
  localStorage, no build step, no external assets).
- **Backend (this folder):** representative Node.js + Express REST API with
  PostgreSQL and JWT auth, mirroring the demo's data model and rules.

> **Concept build.** ClientFlow is an invented brand made for portfolio
> demonstration. All people, companies, deals and figures are fictional demo
> data — this is not a real client project, no real email is sent, and no
> real customer data is processed.

## The 24 working features (demo)

1. Dashboard KPIs (live-computed: open pipeline, won revenue, contacts, tasks)
2. Contacts — add / edit / delete
3. Contact search & status filter
4. Companies directory + add company (with contact / open-deal rollups)
5. Deals pipeline — drag & drop between stages, plus ← → stage-move buttons
6. Deal value totals per stage & overall pipeline / won totals
7. Tasks with due dates, priorities, assignees and overdue flags
8. Calendar — 7-day agenda of tasks and deal close dates, week navigation
9. Activity timeline (auto-logged events + manual logging)
10. Notes — add, pin, delete
11. Email template composer with `{{name}}` / `{{company}}` / `{{sender}}`
    variables, live preview, copy, and demo send (nothing is actually sent)
12. Lead scoring — hot / warm / cold bands, score bars, recalculate
13. Tags — filter chips, add via the contact form
14. Reports — canvas bar chart, conversion funnel, status breakdown,
    top companies by open deal value
15. Team members + invite (demo)
16. Roles & permissions matrix (Admin / Sales Rep / Viewer, toggleable)
17. Import contacts from CSV (file upload or paste, with sample CSV)
18. Export contacts & deals to CSV (browser download)
19. Notifications panel with unread badge and mark-all-read
20. Global search across contacts, companies, deals and tasks
21. Workspace settings (name & currency, applied across the demo)
22. Dark / light theme + accent-colour switch (cyan / blue / teal)
23. Audit log of every create, edit, move, import, export and settings change
24. localStorage persistence + one-click reset to the fictional seed data

The same numbered list is shown in the demo footer.

## Backend

| File | Purpose |
| --- | --- |
| `server.js` | Express app entry point, health check, error handling |
| `routes/api.js` | REST API: auth, dashboard, contacts, companies, deals, tasks, calendar, activity, notes, email templates, reports, team/roles, CSV import/export, notifications, global search, settings, audit log |
| `middleware/auth.js` | JWT verification (`requireAuth`), role guard (`requireRole`), permission guard (`requirePermission`) |
| `models/schema.sql` | PostgreSQL schema (workspaces, users, companies, contacts, tags, deals, tasks, notes, activities, email templates, notifications, audit log) + fictional seed data |
| `package.json` | Dependencies: express, pg, jsonwebtoken, bcryptjs, cors |

Design notes:

- Every query is **workspace-scoped** and **parameterised** (no string-built SQL
  values); money is stored as integer `value_cents`.
- Mutations write both an **activity** row (user-facing timeline) and an
  **audit-log** row (who changed what), matching the demo behaviour.
- Lead scoring uses the same rules in the demo and the API: status base
  (Lead 25 / Qualified 55 / Customer 75 / Churned 5) + engagement × 3 +
  tag bonuses (vip +8, enterprise +6) + email present +4, capped at 100.
- Passwords are bcrypt-hashed; API access uses short-lived JWT bearer tokens
  with role/permission checks per route.
- Email "send" in this concept build only renders the template and logs it;
  a production build would hand the rendered message to a mail provider.

### Run locally

```bash
npm install
createdb clientflow
psql postgres://localhost/clientflow -f models/schema.sql
DATABASE_URL=postgres://localhost/clientflow JWT_SECRET=change-me npm start
# API on http://localhost:4000  (GET /health to verify)
```

### API routes (all under `/api`, JWT required except login)

| Method | Route | Description |
| --- | --- | --- |
| POST | `/auth/login` | Email + password → JWT |
| GET | `/dashboard` | Pipeline by stage, contact & task KPIs |
| GET/POST | `/contacts?search=&status=&tag=` | List (search/filter) / create contact |
| PATCH/DELETE | `/contacts/:id` | Edit / delete contact (tags + rescore) |
| POST | `/contacts/recalculate-scores` | Recompute all lead scores |
| GET/POST | `/companies` | Companies with contact & open-deal rollups / create |
| GET/POST | `/deals` | Deals + per-stage value totals / create |
| PATCH | `/deals/:id/stage` | Pipeline stage move (drag & drop) |
| DELETE | `/deals/:id` | Delete deal |
| GET/POST/PATCH | `/tasks?filter=all\|open\|overdue\|done`, `/tasks/:id` | Tasks with due dates |
| GET | `/calendar?from=YYYY-MM-DD` | 7-day agenda (tasks + deal closes) |
| GET/POST | `/activities`, `/notes` (+ PATCH/DELETE `/notes/:id`) | Timeline & notes |
| POST | `/email/render` | Render template variables; optional demo send |
| GET | `/reports/summary` | Funnel, win rate, status & company breakdowns |
| GET/POST/PATCH | `/team`, `/team/invite`, `/team/permissions` | Team & roles |
| POST | `/contacts/import` | Import parsed CSV rows |
| GET | `/export/contacts.csv`, `/export/deals.csv` | CSV downloads |
| GET/POST | `/notifications`, `/notifications/read-all` | Notifications |
| GET | `/search?q=` | Global search |
| GET/PATCH | `/settings` | Workspace name / currency / accent |
| GET | `/audit-log` | Audit trail |

## Demo data

The demo seeds 8 fictional contacts, 6 companies, 10 deals across five
pipeline stages, 6 tasks, 4 team members, notes, activities and
notifications. Dates are generated relative to "today" so due/overdue and
closing-soon states always look right. Changes persist in the browser's
localStorage only and can be reset from Settings.

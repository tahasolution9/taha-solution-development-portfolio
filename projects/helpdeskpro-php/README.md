# HelpDesk Pro — Customer Support Ticketing (PHP sample)

Fictional sample project by Taha Solutions. All customers, agents and
tickets are invented. Interactive demo: `docs/demos/helpdeskpro-php/`
in this repository (client-side replica of the features below, with
data in `localStorage`).

**Stack:** PHP 8, MySQL, PDO (prepared statements, native prepares),
session auth, CSRF tokens, role-based permissions (Admin / Agent /
Customer).

**Features (12):**

1. Agent dashboard KPIs — open, pending, resolved today, average
   first-response time.
2. Ticket queue with search, status/priority filters and sorting
   (SLA deadline, priority, newest, oldest).
3. Create-ticket form with server-side validation (subject, category,
   priority, description).
4. Ticket detail view with conversation thread and reply box;
   staff-only internal notes.
5. Priority management with colour badges — SLA targets follow the
   priority, so deadlines recalculate on change.
6. Agent assignment/reassignment (admins assign anyone, agents
   self-assign only), "my tickets" filter, and least-loaded
   auto-assignment.
7. SLA timers — first-response and resolution deadlines per priority
   (Urgent 1h/4h, High 4h/24h, Medium 8h/48h, Low 24h/72h) with
   breach highlighting.
8. Canned replies with `{customer}` / `{ticket}` / `{agent}`
   placeholders, plus add-your-own templates.
9. Knowledge base — searchable articles, article reader, one helpful
   vote per user.
10. Customer portal — customers see and reply to only their own
    tickets (enforced in the SQL `WHERE` clause, not just the UI).
11. Reports — tickets by category and priority, resolution totals and
    average resolution time.
12. Roles & team — Admin/Agent/Customer permission checks on every
    route, team list with active/resolved workload.

**Code:**

- `public/index.php` — front controller / router: session auth, role
  guards, CSRF checks, JSON responses per route.
- `src/TicketService.php` — ticketing rules: validation, queue
  search/filter/sort (whitelisted sort columns), reply status
  transitions, priority/status changes, assignment rules and
  auto-assignment, SLA calculation, canned replies, knowledge base,
  portal scoping, reports, team workload.
- `src/Database.php` — PDO factory; credentials from `DB_HOST`,
  `DB_NAME`, `DB_USER`, `DB_PASS` environment variables.

**Database sketch (MySQL):** `users(id, name, email, password_hash,
role)`, `tickets(id, code, customer_id, agent_id, subject, category,
priority, status, created_at, first_response_at, resolved_at)`,
`ticket_messages(id, ticket_id, author_id, body, is_internal,
created_at)`, `canned_replies(id, title, body)`,
`kb_articles(id, title, category, body)`,
`article_votes(article_id, user_id, helpful, PRIMARY KEY(article_id,
user_id))`.

**Run notes:** create the schema above in MySQL, set the `DB_*`
environment variables, then serve the front controller with PHP's
built-in server, e.g. `php -S localhost:8000 -t public` and call
routes such as `/?route=queue&status=Open&sort=sla`. A login endpoint
(not included in this sample) sets `$_SESSION['user_id']`,
`$_SESSION['user_name']` and `$_SESSION['role']` after
`password_verify()`; POST routes expect the session CSRF token.

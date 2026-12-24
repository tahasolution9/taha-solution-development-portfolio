# NimbusOps — Cloud Management Dashboard (Concept build)

Fictional cloud control-plane concept by **Taha Solutions**. Interactive demo:
`docs/demos/nimbusops-cloud/` in this repository — a single self-contained
HTML file (inline CSS/JS, no external assets), dark ops-console style,
responsive. Every control works in the browser against demo data; nothing
connects to a real cloud account.

**Stack represented:** cloud compute / object storage / managed databases,
load balancer + auto-scaling, DNS & SSL, firewall security groups,
Terraform (`main.tf` in this folder is a representative slice of the
infrastructure the dashboard manages), CI/CD deployments, centralised
logging, alerting and audit.

## Features (24)

1. **Overview KPIs** — running servers, avg CPU/memory, requests/min, month-to-date spend, firing alerts
2. **Servers list** — launch, start, stop, restart and terminate instances
3. **Live CPU/RAM + network charts** — canvas charts ticking every 2 seconds from fleet state
4. **Regions selector** — US East / EU West / AP South / AP Southeast scope filters servers, buckets and databases
5. **Storage buckets** — create/delete, public/private toggle, size & cost per bucket
6. **Databases** — PostgreSQL/MySQL/Redis/ClickHouse cards, storage bars, snapshot, restart, copy endpoint
7. **Load balancer** — target health, request share, drain / return to service, routing-algorithm switch
8. **Auto-scaling** — desired-capacity slider, min/max, CPU target, traffic-spike and quiet-night simulation with cost estimate
9. **Deployments** — deploy with progress, history table, one-click rollback
10. **Cost breakdown** — per-service bars, budget bar, rightsizing tip
11. **Forecast calculator** — servers / storage / bandwidth sliders + database and support tiers → monthly & yearly estimate
12. **Alerts** — severity cards, acknowledge / resolve, state filters, test alert, sidebar firing badge
13. **Logs viewer** — level + text filters, live tail with pause/resume, export to `.txt`
14. **Backups** — schedule editor (frequency/time/retention), back-up-now, restore-to-staging drill, RPO/RTO posture
15. **Domains & DNS** — add/delete A, AAAA, CNAME, MX and TXT records with TTL
16. **SSL status** — expiry countdowns, auto-renew state, renew-now
17. **Team & roles** — invite by email, Owner/Admin/Developer/Viewer role changes, remove members
18. **API keys** — generate scoped keys (shown once, copyable), revoke
19. **Firewall rules** — add, enable/disable and delete security-group rules
20. **Notifications** — bell with unread count, panel, mark-all-read; new events arrive from actions
21. **Settings** — workspace rename, MFA / alert-routing / patching / report toggles, session timeout, guarded danger zone
22. **Global search** — searches servers, buckets, databases, domains, keys, members and deployments; jumps to the right view (`/` shortcut)
23. **Audit log** — every action taken in the console is recorded, with CSV export
24. **Ops console** — terminal with `help`, `status`, `servers`, `cost`, `alerts` and `deploy <app>` commands

## Files

- `../../docs/demos/nimbusops-cloud/index.html` — the interactive demo
- `main.tf` — representative Terraform for the VPC, auto-scaling web tier,
  load balancer, database, bucket and firewall rules shown in the console

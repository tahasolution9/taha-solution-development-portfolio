# DeployFlow — DevOps CI/CD & Monitoring Platform (Concept Build)

Fictional concept build by **Taha Solutions** for DevOps / Cloud & CI-CD services.
**24 working features** in one self-contained interactive demo (mock data only — no real
servers, secrets or deployments).

Live demo: `docs/demos/deployflow-devops/` (single HTML file, inline CSS/JS, no external assets)

Ship safely, watch everything, roll back in one click: pipelines, environments,
containers, Kubernetes, live metrics, incidents, flags, secrets and audit — in a
dark, industry-style DevOps console.

## Features (24)

1. **Overview dashboard** — uptime, deploys/week, pipeline success, open incidents, service health, latest runs
2. **Pipelines list** — 6 services with status filter chips (success / running / failed / queued), branch + commit info
3. **Run / retry pipeline** — animated 5 stages (Checkout → Build → Test → Quality gate → Deploy) with live progress
4. **Build logs streaming (mock)** — timestamped terminal stream with pause/resume, clear, copy, and per-pipeline log view incl. failure output
5. **Create pipeline** — modal form adds a new queued pipeline
6. **Environments** — development / staging / production cards with version, health, commit, deployer
7. **Promote between environments** — dev → staging → production, with production approval modal when approvals are on
8. **Rollback** — one-click production rollback from Environments or any past Release, traffic-shift simulation
9. **Smoke tests & environment logs** — per-environment actions with results
10. **Containers** — status, CPU/memory bars, uptime, restart counts, container log viewer, prune unused images
11. **Container scale & restart** — replica +/− (CPU responds), restart clears degraded state
12. **Kubernetes pods** — namespace filter, pod status (Running / Pending / CrashLoopBackOff), ready counts, nodes
13. **Pod restart & describe** — fix the crash-looping pod, `kubectl describe`-style detail modal
14. **Live metrics charts** — canvas charts for p95 latency (with 800ms alert line), error rate and throughput, ticking every 2s with pause
15. **Incidents** — list with severity/status, resolve, acknowledge, escalate to Eng Lead
16. **Declare incident** — form pages the on-call primary and adds INC entry + notification
17. **Alert rules** — toggle rules on/off, create new rules (target + notify channel)
18. **Releases history** — timeline with notes, live/superseded/testing states, cut a new release
19. **Feature flags** — on/off kill switch, gradual rollout sliders (0–100%), create new flags
20. **Secrets manager (mock)** — masked values, reveal/hide, rotate, add secret; values are clearly demo-only
21. **Artifact registry** — filter/search images, AAB and ML model artifacts, copy pull reference, CVE scan simulation
22. **Test reports** — 5 suites, pass-rate bars, coverage, re-run failed tests until green
23. **Code quality gates** — rating A, coverage/duplication/smells/vulnerabilities, gate conditions, re-run analysis
24. **On-call roster, notifications, audit log, global search & settings** — swap primary, test page, escalation policy; mark notifications read; every demo action writes an audit entry with CSV export; search across pipelines/containers/pods/incidents/flags/secrets/artifacts/releases/alerts; deploy-freeze, approval, auto-rollback, canary % and retention settings that actually affect promotions/runs

## Representative production setup

This folder also contains the kind of config a real DeployFlow-style setup would use:

- `.github/workflows/ci.yml` — GitHub Actions CI: lint, test, quality gate, Docker build & push, staging deploy, manual-approval production deploy with canary + auto-rollback note
- `Dockerfile` — multi-stage Node build, non-root user, healthcheck

## Notes

- Concept build: fictional brand "DeployFlow", all data is invented demo data.
- Single self-contained HTML file — no CDN, no external assets, responsive with mobile sidebar.
- Built by Taha Solutions (Lahore) — DevOps, Cloud, CI/CD, web, mobile, AI and QA services.

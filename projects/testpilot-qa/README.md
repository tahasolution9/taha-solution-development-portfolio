# TestPilot — QA / Software Testing Command Centre

**Concept build by Taha Solutions · Fictional brand, demo data**

TestPilot is a fictional QA command centre covering the **QA Software Testing**
service: functional & regression testing across **Windows, Android, iPhone and
Mac**. It manages a test case library, test runs with Pass/Fail/Blocked
execution, a bug tracker with severity/status workflow, a device & browser
coverage matrix, regression suites, smoke tests and a release-readiness gate.

- **Live demo:** `docs/demos/testpilot-qa/index.html` (single self-contained
  HTML file, inline CSS/JS, inline SVG artwork, no external assets/CDN;
  teal/emerald + lime on warm off-white). State persists in `localStorage`.
- **Backend (representative):** Node/Express-style API in `api/`, PostgreSQL
  schema in `db/schema.sql`. The demo runs fully client-side; the API shows
  how the same domain would be served in production.

## 32 features

1. Test case library live search
2. Test case module & priority filters
3. Add test case
4. Edit & delete test case
5. Test run builder (select cases)
6. Run execution — Pass / Fail / Blocked with live progress
7. Bug tracker — add bug
8. Bug edit — severity & status workflow
9. Bug search, filter & sort
10. Device & browser matrix toggles (Windows / Android / iPhone / Mac)
11. Regression suite selector
12. Smoke test quick-run simulation
13. Live dashboard KPIs & charts (CSS bars + conic-gradient donut)
14. Release readiness score calculator
15. Test plan generator
16. Exploratory session timer + notes
17. Screenshot / evidence checklist
18. Defect ageing list
19. Assignee workload view
20. CSV export (bugs & test cases, download)
21. Report summary copy & print
22. Environment switcher (Staging / Production)
23. Build / version tracker
24. Checklist templates (login / checkout / forms)
25. Accessibility checks list
26. Performance budget checker
27. API test cases with status-code expectations
28. Saved state (localStorage)
29. Reset demo data
30. Toast notifications
31. Quote / engagement calculator
32. Contact brief form validation + WhatsApp handoff

## Indicative QA pricing (starter, as shown in the demo)

| Package | From |
|---|---|
| Smoke test | $15 |
| Full functional pass | $49 |
| Multi-platform pass (Windows / Android / iPhone / Mac) | $99 |

Extra platforms and retest rounds are added in the demo calculator; final
quote after a short discovery chat.

## Backend structure

```
api/server.js      Express app: health, dashboard KPIs, readiness, quote
api/test-runs.js   Test cases CRUD, runs, execution results, bugs, devices
db/schema.sql      PostgreSQL schema (cases, runs, results, bugs, builds…)
```

Run (representative): `npm i express pg && DATABASE_URL=postgres://… node api/server.js`

## Notes

Fictional brand and demo data only — no real client, product or test results.
Built fresh as a portfolio concept build for Taha Solutions.

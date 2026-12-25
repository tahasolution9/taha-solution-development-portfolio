# LexVault — Secure Cloud Document Vault for Law Firms

> **Concept build — fictional brand, demo data.** LexVault and Hartley & Vane LLP are invented for portfolio purposes. No real client data is used anywhere in this project.

LexVault is a cloud document vault designed for law firms: every legal matter gets its own encrypted workspace, documents are versioned and watermarked, external sharing happens through signed expiring links, and every action lands in an immutable audit log. This repository contains the representative backend and infrastructure code behind the interactive front-end demo.

**Live demo:** `docs/demos/lexvault-cloud/index.html` in the Taha Solutions website repo — a single self-contained page (inline CSS/JS, no external assets) with a burgundy/plum + gold design.

## Stack

- **Front end:** vanilla HTML/CSS/JS single-file demo (sidebar dashboard, modals, toasts, localStorage persistence)
- **API:** Node.js + Express (`api/server.js`) — JWT auth middleware, presigned S3 uploads, signed share links, audit logging
- **Database:** PostgreSQL (`db/schema.sql`) — firms, users, matters, documents, versions, share links, audit events
- **Infrastructure:** Terraform (`main.tf`) — S3 with versioning + KMS encryption, lifecycle rules, IAM least-privilege roles, CloudFront delivery, VPC basics, backup vault
- **Cloud services modelled:** S3, KMS, IAM, CloudFront, RDS PostgreSQL, AWS Backup

## Implemented features (32)

1. Animated overview stat counters — storage used, active matters, firm users and 90-day uptime count up on load.
2. Storage visualisation — usage bar against plan quota, practice-area breakdown legend and an SVG storage-growth chart.
3. Global search across matters and documents from the top bar, with jump-to-section results.
4. Matters list with live text search and status filter (Open, Discovery, In court, Closing, Closed).
5. Add-matter form that creates a new encrypted matter workspace with a generated reference.
6. Matter detail modal showing client, lead partner and filed documents, plus an advance-status workflow button.
7. Document library with text search, file-type filter and sorting by recency, name, size or version count.
8. Upload simulation with an animated progress bar that adds the new document to the library.
9. Document preview modal with watermark notice and a simulated watermarked download action.
10. Per-document version history panel listing version, author, date and change note.
11. Delete document with an undo toast that restores the row.
12. Secure share-link generator with permission picker, expiry picker and optional recipient sign-in requirement.
13. Copy-link button with clipboard copy and visible "Copied" feedback.
14. Active share-links list with one-click revoke.
15. Access-control matrix — role × permission toggles (Partner, Associate, Paralegal, External counsel, Read-only auditor).
16. Invite-user form that adds the invitee to the firm user list with an Invited status.
17. Inline role change per user via dropdown.
18. Deactivate and reactivate users, with session-revocation messaging.
19. Live audit log that records actions taken in the demo (uploads, shares, role changes, backups) with text filtering.
20. Audit-log CSV export that downloads the current event list.
21. Retention policy settings — closed-matter retention period, legal-hold override and auto-archive toggle.
22. Backup schedule picker (15-minute, hourly, 6-hourly or daily).
23. "Run backup now" simulation with staged progress (snapshot, encrypt, cross-region copy, verify).
24. Restore-point list with per-point restore requests; completed manual backups appear as new restore points.
25. Encryption status panel — AES-256/KMS at rest, TLS 1.3 in transit, key rotation and customer-managed-key toggle.
26. Region selector (London, Frankfurt, N. Virginia, Sydney, UAE) showing measured latency per region.
27. Billing and plan usage panel with storage, seats and share-link consumption bars.
28. Upgrade calculator — seat and storage sliders plus plan tier produce a live monthly estimate.
29. Alerts and notifications panel with unread badge and mark-all-read.
30. Firm settings toggles — MFA enforcement, SSO, watermarking, DLP scanning, weekly digest and auto-lock.
31. Toast notifications confirming every significant action.
32. localStorage persistence of demo state (matters, documents, users, shares, audit, settings) with a reset-to-seed option.

## Architecture

- **Matter workspaces** are logical containers; each maps to an S3 prefix (`firms/{firmId}/matters/{matterRef}/`) encrypted with a per-firm KMS key.
- **Uploads** never pass through the API: the client requests a presigned URL, uploads directly to S3, then confirms metadata so a document + first version row are written.
- **Downloads and previews** are served through CloudFront with signed URLs; the API stamps a watermark record and writes an audit event first.
- **Share links** are random tokens stored hashed in PostgreSQL with permission scope and expiry; opening one is audit-logged before any bytes are served.
- **Audit events** are append-only (no UPDATE/DELETE grants for the app role) and exportable as CSV for compliance reviews.
- **Backups** run on the chosen schedule via AWS Backup with cross-region copy and a 35-day point-in-time restore window; S3 versioning + lifecycle rules move cold matter data to infrequent-access and archive tiers.
- **Access control** is role-based: the matrix in the demo mirrors the `role_permissions` seed data enforced by API middleware.

## Repository layout

- `main.tf` — Terraform for the vault bucket, KMS key, IAM roles, CloudFront distribution, VPC basics and backup plan
- `api/server.js` — Express API: auth middleware, matters, presigned uploads, share links, audit log
- `db/schema.sql` — PostgreSQL schema and role-permission seed data

## Notes

- This is a portfolio concept build by **Taha Solutions** demonstrating cloud setup & deployment work: infrastructure as code, secure file handling, RBAC, auditability and backup/restore design.
- Secrets are never committed; the API reads configuration from environment variables and Terraform variables are supplied per environment.

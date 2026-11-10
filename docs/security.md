# Repair Smart Security

- Resolve shop and branch access from server-verified staff memberships. Authorize every route, sync command, export, file, settings write, and administrative action. Never trust a shop or branch ID from browser state as proof of access.
- Scope shop-owned tables, files, caches, and queued work. Exercise PostgreSQL row-level security with the actual non-owner runtime role in integration tests. Use separate privileges for migrations.
- Use HTTPS, secure session cookies, CSRF protection, audited staff access changes, and request rate limits. Require renewed sign-in before replay if a session expires. Fail closed when shop or branch access has been revoked.
- Separate internal job references from high-entropy public tracking tokens. Limit the public payload to customer-safe status data. Keep tokens out of analytics and request logs where practical, use a restrictive referrer policy, and support token rotation. Use private, short-lived access for sensitive files when files are introduced.
- On authorized staff devices, keep only the offline data needed for intake and updates. Partition it by shop, branch, and staff user. Treat browser storage as sensitive and document screen-lock and shared-device practices. Clear synced local data at logout, and handle pending records through an explicit sync or recovery flow before handing the device to another user.
- Keep secrets and provider credentials server-side. Record consent and delivery results, redact phone numbers and tracking credentials in technical logs, and audit shop settings and repair changes.
- Back up PostgreSQL and test restoration before production. Use synthetic shop, customer, phone, and repair data in development and CI.

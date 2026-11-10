# Repair Smart Architecture

The [technical design](technical-design.md) defines the implementation contracts. Use the [phased implementation plan](phased-implementation-plan.md) for task order and verification. The consolidated day-one scope and pilot defaults are in [Launch boundaries](launch-boundaries.md).

## Application and interfaces

Use one Laravel application. Laravel owns authenticated actions, validation, policies, status transitions, audit events, tracking, and message delivery. PostgreSQL is the source of truth. Keep a shop, branch, user membership, customer, device, repair, status event, and notification delivery as separate records. A device can return for many repairs.

- Blade and Tailwind render small public pages, including shop branding and guest tracking. Guest tracking fetches fresh data online and returns only the public status and timeline.
- The counter uses a cached, data-free app shell and small TypeScript modules built with Vite. It reads and writes local job data through IndexedDB and talks to Laravel through compact JSON endpoints. This is the installable PWA surface.
- Filament supplies online platform and shop administration for branding, branch settings, staff, and status labels. The `/platform` panel is platform-admin only. The `/shop/{shopSlug}` panel is owner-only and tenant-aware. Both share the Fortify session guard. Front desk uses the counter. Platform provisioning creates the shop directory, settings, first branch, and default statuses in one transaction; suspension disables access while retaining data. First owners join through a digest-only, email-bound, one-time invitation; public registration stays disabled. Owners invite front desk with shop-scoped branch grants, disable memberships or individual grants, and cannot remove the last active owner. Owners create, rename, deactivate, and reactivate branches without deleting history; inactive branches stop granting access. Shop branding is edited in the owner panel; logos are decoded, re-encoded to a bounded WebP derivative, stored with a content digest, and served from a public immutable route while originals remain private. Owners also edit staff/public status labels and the collection-ready SMS preference without changing stable status keys or transitions. Customers and devices are tenant-scoped; phones normalize to E.164 and remain non-unique, and devices use shop-matching customer references. Repairs carry shop-matching branch/customer/device/status keys, per-branch display numbers, versions, and immutable status events with public-label snapshots. Intake input is validated before persistence, including active branch, customer/device ownership, bounded text, E.164 phone, and SMS-recipient requirements. Persistence runs in one tenant transaction with a branch lock, allocating the display number and writing the repair, first Received event, and audit atomically. Status changes use the canonical server-side graph with a branch/repair lock, expected version, immutable public-label snapshot, and audit. Operational lookup is branch-authorized, returns bounded projections, and keeps shared-phone matches explicit for staff selection. The counter API is a versioned, session-and-CSRF-protected JSON boundary with same-origin checks, bounded bodies, request IDs, and private no-store responses. Its session scope returns enabled memberships and authorized active branches with deterministic ordering; platform privilege alone adds no shop access. Replayed commands resolve an append-only, shop-scoped operation receipt with a canonical shop/branch/actor/type/command digest before mutable repair state is checked. The intake command validates a bounded envelope, normalizes the API shape, and records its minimal receipt in the same tenant transaction as the repair. Status commands resolve replay first, then use the shared version-checked transition action and return typed conflict details. Owner-panel tenant requests run inside a tenant transaction so RLS-protected configuration remains available. Share Laravel permissions and actions between Filament and the counter.

Public views live under `resources/views/public` and use the Vite entries `resources/css/public.css` and `resources/js/public.js`. Counter assets are reserved under `resources/counter` for F07-01. Filament panel assets stay in Filament's own paths and must not be included in the public or counter entries. `GET /` serves the minimal public landing and `GET /up` is the liveness route.

## Shop and branch isolation

A shop is the tenant. Derive the current shop from a verified membership for staff requests and use the shop slug and an unguessable token for public tracking. Each shop has its own logo, colors, status labels, branches, and staff memberships. Business records use application-generated UUIDv7 keys. Tenant references carry the shop ID, and shop-matching composite foreign keys reject a branch or membership from another shop in PostgreSQL before application validation runs. Use scoped queries, authorization policies, and PostgreSQL row-level security for tenant tables. The runtime database role has no row-security bypass privileges. Apply tenant context within a database transaction and verify it cannot leak across requests or queue jobs. Branch and job assignment checks remain part of Laravel authorization.

Private files and cache keys carry tenant scope. Queue payloads carry verified shop context. Separate platform shop provisioning from routine access to shop customer records.

Privileged actions write safe audit events with action, actor, target, changed field names, a bounded summary, and a request ID. Web requests carry a bounded request ID into logs and exception reports. A shared redaction layer removes sensitive context keys, phone/token patterns, and exception payload details before log handlers write them.

## Asset caching and updates

1. During the first connected setup, register the service worker over HTTPS and precache the core shell and its versioned CSS, JS, icons, and manifest resources. Prefer system fonts, small icons, and compressed, size-limited logos. Report readiness after the cache and initial authorized local data are ready.
2. Serve content-hashed assets cache-first. Keep app data separate from assets. Once warm, fetch compact text records and cursor-based deltas, use conditional requests where useful, and fetch large media only when requested. A refreshed install can reuse unchanged hashes. Browser storage can be evicted or cleared, which requires a connected setup again.
3. When an updated worker detects a new release, show **Update available**. Download missing assets when the user accepts. Finish or persist in-progress edits, activate the new shell once its resources are complete, and reload through the new worker. Preserve IndexedDB and the pending queue across upgrades. If the download fails, keep serving the current build. Handle other open tabs before retiring assets or incompatible local schema versions.

Proposed pilot budget is at most 200 KB encoded bodies for the initial core shell assets, zero unchanged static asset bytes on a warm open with the cache intact, and at most 10 KB total encoded HTTP body bytes for a typical single-job text intake, status update, or tracking refresh. Measure cold setup, release updates, initial shop bootstrap, headers, and media separately.

## Offline writes and sync

- Bootstrap while signed in online on an authorized staff device. Cache the minimum needed records for the current shop and branch. Scope the local database and queue to the staff user and prevent another login from seeing or submitting those records. Use a 24-hour offline access period for the pilot and warn before logout or a shop switch if writes are pending.
- Save intake and status commands transactionally to IndexedDB with a unique operation ID, local job ID, and expected server version for updates. Show **Saved on this device**, **Synced**, or **Needs attention**. Status changes on a new job wait for the corresponding intake to sync.
- Sync on startup, reconnection, focus, and eligible retries while the app is open. Use Background Sync as an enhancement where supported. Resume the same queue after reauthentication by the same authorized user. Use bounded retries with backoff.
- The server validates current shop, branch, role, data, and workflow rules on replay. Store the operation ID and outcome in the same transaction as the job change. A repeated request returns the original result. Reject stale updates with a conflict, show the newer status, and let staff resolve it explicitly.
- Record customer-visible changes and intended SMS events in the same server transaction as the accepted write. An offline job's tracking link becomes usable after sync. Keep public tracking responses out of shared caches.

## SMS delivery

Write a durable notification outbox item once per triggering event. A queue worker sends after commit through a Ghana-capable provider adapter and records delivery status. Use provider idempotency or reconciliation when available. Treat an ambiguous provider timeout as a delivery state to reconcile before retrying. Record failures for staff follow-up without rolling back the repair. Use normalized phone numbers and record the customer's SMS preference at intake.

## References

- [Laravel database](https://laravel.com/framework/docs/database)
- [PostgreSQL row security](https://www.postgresql.org/docs/current/ddl-rowsecurity.html)
- [Filament overview](https://filamentphp.com/docs/5.x/introduction/overview)
- [MDN PWA caching](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Caching)
- [MDN IndexedDB](https://developer.mozilla.org/en-US/docs/Web/API/IndexedDB_API)
- [MDN Background Sync](https://developer.mozilla.org/en-US/docs/Web/API/Background_Synchronization_API)

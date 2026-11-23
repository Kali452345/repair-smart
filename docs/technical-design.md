# Repair Smart Technical Design

Status **implementation baseline**

Companion [Phased implementation plan](phased-implementation-plan.md)

## 1 Product scope and defaults

| Topic | Launch decision |
|---|---|
| Customer outcome | Follow one repair on a branded page by opening an SMS or staff-shared tracking link. The link works on a borrowed browser. |
| Staff outcome | Create a customer and device intake and advance a repair at the counter, including when the internet drops after initial setup. |
| Shop outcome | Platform staff provision independent shops. Owners configure branding, staff, branches and status labels in their own shop. |
| Pilot | Working default: one live ProFix Tech branch with front-desk/owner accounts, pending owner confirmation of the branch and participants. Two shops and two branches are mandatory in staging. ADR-100 authorizes optional limited technician accounts and staff device labels; real printer/staff checks remain. |
| Public tracking | Public status label and public status timeline only. Opening the link online fetches the latest accepted change. Update on explicit refresh and when the page returns to focus, with a short cooldown. |
| SMS | Queue an intake confirmation and, by default, the first ready-for-collection message when the shop enables collection messaging and the customer opts in. Capture SMS preference at intake. SMS is an MVP launch gate. |
| Initial language and timezone | English UI, Africa/Accra display timezone and Ghana phone number defaults. Persist timestamps as UTC and send ISO 8601 UTC. |
| Mobile | Every launch workflow usable at 360 px. Use installable counter PWA for staff and lightweight public HTML for guests. |
| Later | WhatsApp, printed customer claim slips and customer sign-in, technician assignments/notes, quotes, payment, inventory, booking, warranty, reporting and SaaS billing. See [Future Optimization](future-optimization.md). |

This design expands the [brief](../PROJECT_BRIEF.md) and [decisions](decisions.md). The consolidated launch boundary and owner-input list is in [Launch boundaries](launch-boundaries.md). Treat the numerical limits below as pilot engineering defaults. Change a limit with a documented reason and an acceptance test. The deployment domain, SMS credentials and approved sender IDs, transactional email credentials, and actual pilot accounts are external inputs. Fixture values support development and staging.

## 2 Runtime and code boundaries

| Layer | Baseline and responsibility |
|---|---|
| Backend | PHP 8.4 with Laravel 13. Laravel owns business rules, authorization, validation, transactions, audit, session auth, queue scheduling and server-side HTML. Verify supported patch versions and dependency resolution at task F00-02. |
| Database | PostgreSQL 18 with separate migration and runtime credentials. Use PostgreSQL in local development, CI and staging for consistent row security and concurrency behavior. |
| Public surface | Blade, Tailwind, and a small enhancement for refresh. Guest tracking works as an HTML request without JavaScript. Build public assets separately from Filament and the counter. |
| Counter | TypeScript, Vite, Tailwind, native browser APIs, IndexedDB and a service worker. Use one app shell and small view modules. Use native form controls where they cover the interaction. |
| Admin | Filament 5 for online platform and shop panels. Use Laravel actions and policies for mutations. Keep admin JS and styles out of the counter precache manifest. |
| Build and tests | Node 24 LTS, npm lockfile, Composer lockfile, Laravel PHPUnit feature tests, Vitest for counter logic and Playwright for browser acceptance. Exact toolchain pins are in [Toolchain baseline](toolchain.md); local service setup is in [Local development](local-development.md). |
| Operations | One web application, one PostgreSQL database, one database queue worker and one scheduler at pilot scale. Use an S3-compatible private object disk for logos in production. Serve only sanitized public logo derivatives via an application route or an equivalently controlled asset origin. |

Prefer the Laravel project's normal entry points. Place server-side actions in `app/Actions` by concern, request validation in `app/Http/Requests`, resource serialization in `app/Http/Resources`, and permissions in `app/Policies`. Place tenant transaction setup and context in `app/Tenancy`. Put the counter entry and modules under `resources/counter`, Blade under `resources/views`, and queue jobs under `app/Jobs`. Add `routes/counter.php` for session-backed counter JSON. Route controllers and Filament actions call the same domain actions. Browser rules provide fast feedback and server rules decide outcomes.

Use forward-compatible migrations and bounded releases. Keep the counter API at `v1` through the pilot. Pin build assets by content hash. Deploy changes in an order that supports the current and prior client, including offline commands queued by an older version.

## 3 Routes and permissions

| Route or surface | Access and intent |
|---|---|
| `GET /` | Public product entry or default shop directory-free landing. Provide a sign-in link. |
| `GET /s/{shopSlug}` | Branded public shop entry. Keep the slug immutable after provisioning for stable links. |
| `GET /s/{shopSlug}/t/{token}` | Public bearer link to one repair. Lookup by slug and token digest. Apply public throttling and privacy headers. |
| `GET /s/{shopSlug}/logo/{digest}` | Public sanitized logo derivative for that shop and current digest. Content-versioned. |
| `GET /login` and `POST /login` | Session sign-in, CSRF, rate limiting and session rotation. Return only to approved same-origin routes. |
| `POST /logout` | Invalidate the session and rotate CSRF. Counter first resolves or locks pending records per section 8. |

F02-05 provides these with Fortify session authentication: sign-in and logout, five-per-minute sign-in throttling, session regeneration, secure production cookies, password reset through the configured mailer, and same-origin intended redirects. Open staff registration is disabled. `/account` is the temporary authenticated landing until F03 adds the platform and shop panels. First platform administrators are created with `php artisan platform:create-admin`; no seeded production password exists.
| `GET /invite/{token}` and `POST /invite/{token}` | Render and redeem a time-limited invitation after explicit submission. GET does not consume the token. |
| `/platform` | Platform admin panel for provisioning, activation and platform operations. Filament panel `platform`, platform-admin only. |
| `/shop/{shopSlug}/admin` | Owner admin panel scoped to the selected shop. Redirects to the canonical Filament tenant panel at `/shop/{shopSlug}`. |
| `/counter/` | Generic cacheable shell, independent of staff identity and shop. Open a branch after online bootstrap. |
| `/counter/sw.js` and `/counter/release.json` | Same-origin worker and lightweight release metadata. Never include staff data. |
| `/api/counter/v1/*` | Same-origin session cookies, CSRF on writes, live authorization, and private JSON. Described in section 7. |
| `GET /counter/shops/{shopSlug}/branches/{branchId}/repairs/{repairId}/label` | Session-authenticated, current branch authorization, bounded format selection, minimal private/no-store HTML. Native printing; never part of the public shell precache. |
| `GET /up` | Minimal liveness check. Use separate internal readiness checks for database and worker health. |

| Action | Platform admin | Shop owner | Front desk | Technician |
|---|---|---|---|---|
| Provision or suspend a shop | Yes, audited | No | No | No |
| Edit shop branding, branches or workflow labels | No by default | Own shop | No | No |
| Invite or revoke staff and grant branch access | Initial owner invite only | Own shop | No | No |
| Read repair work/status/history | No through platform role alone | Own shop and branches | Assigned branches | Assigned branches, reference lookup |
| Read customer contacts / search customers | No through platform role alone | Own shop | Assigned branches | No |
| Register intake | Separate valid shop membership required | Own shop | Assigned branches | No |
| Update status / resolve status sync conflicts | Separate valid shop membership required | Own shop | Assigned branches | Assigned branches |
| Print minimal device label | Separate valid shop membership required | Own shop | Assigned branches | Assigned branches |
| Share customer tracking link | Separate valid shop membership required | Own shop | Assigned branches | No |
| Reveal agreed repair unlock | Separate valid shop membership required | Own shop | Assigned branches | Assigned branches, explicit reveal only |
| Save or delete unlock details | Separate valid shop membership required | Own shop | Assigned branches | No |
| Review SMS status | Sanitized operational metrics only | Own shop | Relevant jobs in assigned branches | No |

Do not infer access from a selected shop or branch in the UI. Every panel route, action, resource lookup, session change, queue job, and media path resolves its own scope. An authenticated user can have memberships in more than one shop. Shop switching is explicit. Platform admin is a separate privilege and conveys no tenant data access.

## 4 Tenant context and security boundaries

1. Resolve a staff identity from the session. Query the narrow access directory with that user's ID and requested shop slug. Check active shop, active membership and active branch grant. For owners, enumerate active branches in the authorized shop. For guests, resolve only the active public shop directory entry by exact slug. Verify branch, role and job action independently of RLS.
2. Use one Laravel-managed PostgreSQL transaction for tenant-owned reads and writes. Set `app.shop_id` via a parameterized transaction-local `set_config` call before tenant queries. Use the same connection for the whole operation. Restore or clear request-level scope in a `finally` path. Never set a tenant as connection-wide state.
3. Apply `ENABLE ROW LEVEL SECURITY` and `FORCE ROW LEVEL SECURITY` to tenant-owned relations. Use shop equality in both `USING` and `WITH CHECK` and treat a missing or empty setting as null. The runtime role is neither table owner nor superuser and lacks `BYPASSRLS`. Bootstrap identity and public shop resolution deliberately use the narrow directory tables with explicit predicates. They expose no customer, repair or credential payload.
4. Queue jobs carry only trusted shop and work identifiers from an internal producer. Job execution establishes tenant context anew. Worker work discovery sees shop and outbox IDs and operational timing only. HTTP requests never use an elevated migration or queue-maintenance connection.
5. Use shop-matching composite foreign keys to block a repair referencing another tenant's customer, device, branch or status. Constrain the device to the selected customer as well. Resolve membership grants from the directory and active branch state inside tenant context. Include the branch in repair-scoped child relations and indexes where it supports safe lookup. RLS is the shop boundary. Laravel policy and scoped queries enforce branch and role access.
6. Suppress tracking tokens, customer phones, names, complaints, invitation codes, CSRF tokens, unlock details and provider secrets in infrastructure access logs, error reports and analytics. Configure route-template logging at the ingress. Use HTTPS, secure HTTP-only session cookies, CSRF and rate-limited sign-in. The owner's ADR-098 amendment permits optional agreed unlock credentials only in the separate encrypted, repair-specific server store; never ordinary intake commands or offline storage.
7. Revoke staff by disabling the membership or branch grant. A revoked user fails online authorization immediately. A device already offline can retain permitted data until its lease expires or it reconnects. Document device lock, browser profile and lost-device procedures. Test on two staff identities and two tenants before pilot.
8. Launch intake is text-only. A public logo upload is limited to JPEG, PNG or WebP, checked by image decoding, and capped at 2 MiB source and 2,048 px per dimension. Re-encode a derivative at up to 256 px per dimension and 32 KiB, strip metadata and reject failure. Use the new digest only after storage succeeds. Retire orphaned files separately. Keep original uploads off public paths.

`App\Tenancy\TenantContext` is the single tenant transaction entry point. It is container-scoped, accepts only UUID shop IDs, allows same-shop re-entry, rejects a different shop, and clears both request state and the database setting on exit. Tenant code must use the default connection.

`App\Tenancy\ShopAccessResolver` performs the pre-context directory lookup. It resolves an enabled user and shop by exact slug, requires an enabled membership, reads branches inside `TenantContext`, gives owners all active branches, and gives front desk only enabled grants to active branches. `ShopPolicy` and `BranchPolicy` expose view, manage, and operate decisions; the platform-admin flag never grants shop access.

`App\Http\Middleware\AssignRequestId` gives every web request a bounded request ID, shares it through the scoped log context, returns it in the response, and keeps it in exception reports. `App\Logging\SensitiveDataRedactor` redacts sensitive context keys, phone/token patterns, and exception payloads before Monolog writes. `App\Audit\AuditLogger` stores action, actor, target, changed field names, a safe summary, and the request ID without copying customer values.

F11-01 adds a consolidated authorization matrix across counter API, panels, tracking/invitation tokens, and restricted-role SQL. It binds invitation redemption to the invited email even when no account exists, adds per-actor panel tests, and checks every denial against a business-table snapshot. Evidence: `reports/security/2026-11-11-813996f-authorization-matrix.md`.

F11-02 reviews privacy/logging across access logs, exceptions, audit events, queued jobs, caches, and provider calls. The redactor now covers free-form emails, international phone numbers, session/CSRF/OTP keys, token paths, and search terms; SMS recipient/payload stay encrypted and jobs carry UUIDs only; counter/tracking/invitation responses stay private/no-store; the worker cache stays public-only. Production reverse-proxy access logs must mask token paths and omit query strings. Evidence: `reports/security/2026-11-11-62edd0a-privacy-logging.md`.

## 5 Data model and constraints

Use application-generated UUIDs for shop and business records and client-generated UUIDs for counter operation and repair IDs. Enforce uniqueness and foreign keys in PostgreSQL. Framework user IDs may keep Laravel defaults. Expose versions and counters as integers where bounded. Encode 64-bit cursor numbers as decimal strings in JSON. Do not expose database sequence keys as credentials.

| Relation | Required shape and invariants |
|---|---|
| `users` | Laravel identity, normalized unique email, password hash, platform role flag and enabled state. Owner and staff are membership roles. |
| `shops` | ID, immutable unique lowercase slug matching `[a-z0-9]+(-[a-z0-9]+)*` up to 40 characters, display name up to 80, enabled state. Narrow public and auth directory. |
| `shop_memberships` | Unique shop and user, enum role `owner`, `front_desk` or `technician`, enabled state and timestamps. Narrow authorization directory. Block removing the last active owner and prevent staff invitations from demoting an existing owner. |
| `membership_branch_grants` | Unique membership and branch, shop-matching references. Front desk and technicians need active grants. Owners get all active branches in their shop. |
| `shop_invitations` | Shop, role, target normalized email, authorized grant list, digest of a random token, expiry, used or revoked time, creator. One-time redeem transaction. Existing user must authenticate as that email. Default expiry 48 hours. No token in logs. |
| `shop_settings` | One row per shop. Brand display fields, approved color, logo digest and path, default collection SMS flag, monotonic revision. Store approved sender configuration server-side. |
| `branches` | ID, shop, name, active flag, next display number and branch change cursor. Unique active identifier within a shop. Deactivate to retain history. |
| `repair_statuses` | Unique shop and stable key, staff label, public label, order, active flag. Use fixed launch transitions. Preserve keys and historical public labels. |
| `customers` | ID, shop, customer name, optional normalized phone, timestamps. Names up to 80 characters. Phone is a contact field and can be shared. |
| `devices` | ID, shop, customer ID, device type, make, model, optional manufacturer `model_code` (64 characters) and optional lock state. Device history attaches to this record when a verified existing device is chosen. Catalog updates do not rewrite snapshots. |
| `repairs` | Client UUID, shop, branch, customer, device, branch display reference, complaint, optional condition note, status key, version, SMS preference and recipient snapshot, created and updated timestamps. Unique branch and display number. Version starts at 1. |
| `repair_status_events` | ID, shop, branch, repair, repair version, from and to status, public label snapshot, actor, server time. Unique repair and version. Intake creates the first event. |
| `tracking_access` | One active token per repair. Keep SHA-256 token digest for public lookup and encrypted token for authorized sharing and SMS. Include shop, branch, rotation and revocation timestamps. |
| `counter_operations` | Shop, branch, actor, operation UUID, normalized command hash, accepted operation type, repair ID, resulting version and acceptance timestamp. Unique shop and operation UUID. Store minimal receipt fields. |
| `branch_changes` | Shop, branch, monotonic branch sequence, repair ID, event kind and server timestamp. Unique branch and sequence. Retain 30 days for pilot. Use no customer text in this change index. |
| `sms_outbox` | Shop, branch, repair, event key, state, attempts, next due time, provider message ID, send lease, recipient and message data protected server-side, error classification and timestamps. Unique repair and event key. |
| `sms_work_index` | Work discovery relation with shop ID, outbox ID and due time only. Restrict enumeration to internal scheduler work. Use same transaction as the outbox state change. |
| `audit_events` | Shop where applicable, branch where applicable, actor, action, target type and ID, safe changed field names or summaries, request ID, server time. Audit membership, branding, branch, status, token rotation and provider configuration. |

Add keys for `(shop_id,id)` and scoped references where used. Index active repair list by shop, branch, update time and ID, changes by branch and sequence, public lookup by shop and digest, outbox eligibility by state and due time, and customer contact search by shop and normalized phone where authorized. Add immutable actor and timestamp facts to accepted repair changes. Use foreign-key restrict or deactivation for historical data and document recovery and deletion procedures before real customer use.

F03-02 implements `shop_settings` and `repair_statuses` with forced shop RLS. `ShopProvisioner` creates the shop, settings, first branch, and eight default statuses in one transaction. `ShopLifecycle` suspends or reactivates the directory flag without deleting data.

F03-03 implements `shop_invitations` with a SHA-256 token digest, 48-hour expiry, email binding, one-time row-locked redemption, copy-once operator URL, and safe audit events. Invitation preview/redeem routes use no-store and no-referrer headers.

F03-04 adds `shop_invitation_branches` with shop-matching composite keys. Front-desk invitations require active branch grants, redemption creates the grants atomically, and the owner panel manages memberships/grants through `StaffManager`. The last active owner cannot be deactivated.

F03-05 runs owner-panel tenant requests inside `TenantContext` and adds `BranchManager` plus `/shop/{shopSlug}/branches`. Branch deactivation retains the row and grants but removes operational access; the only active branch cannot be deactivated while the shop is enabled.

F03-06 adds owner branding through `BrandingManager` and a re-encoding `LogoProcessor`. JPEG/PNG/WebP inputs are capped at 2 MiB and 2,048 px, re-encoded to a 256 px WebP derivative no larger than 32 KiB, and served at `/s/{shopSlug}/logo/{digest}` with immutable caching. Originals stay private and temporary; failures preserve existing branding.

F03-07 adds owner workflow settings through `WorkflowManager` and `/shop/{shopSlug}/workflow`. It edits the collection SMS flag and staff/public labels for the fixed status dictionary, requires the full key set, increments the settings revision, audits the change, and renders labels as escaped text.

F04-01 adds tenant-scoped `customers` and `devices`. Phones normalize to E.164 through the Ghana-default libphonenumber-lite normalizer, remain nullable and non-unique, and devices use a shop-matching composite customer key. Both tables have forced shop RLS.

F04-02 adds branch display/change counters, tenant-scoped `repairs`, and immutable `repair_status_events`. Repairs use shop-matching branch/customer/device/status keys, positive per-branch display numbers, positive versions, and forced RLS. Events snapshot public labels and are unique per repair version. A migration backfills missing default statuses for existing shops under tenant context.

F04-03 adds `IntakeValidator` and `ValidatedIntake`. The validator checks an active shop branch, exactly one existing-or-new customer and device shape, customer/device ownership, bounded text, E.164 phones, and the SMS recipient requirement before F04-04 persists anything.

F04-04 adds `CreateRepair`. It runs one tenant transaction, locks the branch row, allocates the per-branch display number, creates/reuses customer and device, inserts repair version 1, writes the first Received event with a public-label snapshot, and audits the intake atomically.

F04-05 adds the canonical status graph and `ChangeRepairStatus`. It locks the branch and repair, checks the expected version, rejects same/invalid/terminal transitions, increments once, snapshots the target public label, writes the event, and audits in one tenant transaction.

F04-06 adds `RepairLookup` for owner and branch-scoped staff search with capped, limited projections and explicit ambiguous-phone results. Intake validation now requires an actor with branch access and limits front-desk existing-customer selection to customers with history in that branch.

F05-01 registers `/api/counter/v1` behind the `counter` middleware group: request ID, private no-store headers, explicit JSON acceptance, 8 KiB command limit, same-origin verification, web session/CSRF, and auth. Counter exceptions use the bounded JSON error envelope. Only `/session` (identity and CSRF token) and a `501` command placeholder exist at this checkpoint; F05-02 onward adds scope, receipts, commands, deltas, and detail routes.

F05-02 extends `/session` with enabled shop memberships and authorized active branches. Owners see all active branches, front desk sees only enabled active grants, empty front-desk scopes are omitted, and the platform flag alone adds no shop access. Shops/branches are ordered by name then ID for deterministic client selection.

F05-03 adds `counter_operations` with forced shop RLS, a shop-scoped operation UUID, canonical command digest, actor, command type, optional repair, deterministic JSON result, and acceptance time. `CommandDigest` sorts associative keys recursively, preserves list order, and includes shop/branch/actor/type. `OperationReceipts` re-checks live branch access, returns exact replays, and throws `OperationIdReusedException` for changed payload/actor/branch reuses. Command routes remain a placeholder until F05-04/F05-05.

F05-04 wires `POST /shops/{shopSlug}/branches/{branchId}/commands` for `type=intake`. `CounterCommandValidator` rejects authority/unknown fields and maps the contract's device `type`/`brand` to internal fields. `CounterCommandHandler` resolves the active branch, checks an exact receipt replay first, runs `IntakeValidator`/`CreateRepair`, and records the minimal receipt in one transaction. Exact replay returns the original receipt; changed scope returns `409 OP_ID_REUSED`; status commands remain `501` until F05-05.

F05-05 wires `type=set_status` through `ChangeRepairStatus`. The handler resolves an exact receipt before loading the repair or checking its version, then runs the shared branch/repair lock, expected-version check, transition graph, event, and audit, and records the minimal receipt in the same transaction. Stale versions return `409 VERSION_CONFLICT` with `error.details.current_version` and `current_status`.

F05-06 adds `repair_changes` and the branch feed. `RepairChangeLog` appends an upsert/removal and advances `branches.change_cursor` under the branch lock; collected jobs emit removals. Bootstrap locks the branch for a consistent watermark plus up to 100 recent non-collected repairs, and deltas return up to 50 ordered changes with cursor, settings revision, and lease metadata. Cursors below `change_floor` or above the watermark return `409 RESET_REQUIRED`.

F05-07 adds authorized detail, explicit-mode lookup, and config routes. Detail returns a bounded staff projection with version/status/allowed transitions and customer/device contact only on that route. Lookup reuses `RepairLookup` with `mode=customer|repair`, capped results, and query-parameter redaction. Config returns settings revision, brand, statuses, and transitions.

F05-08 closes the counter contract with per-user/IP throttles (session/lookup 60/min; reads and commands 120/min), `429 RATE_LIMITED` plus `Retry-After`, and an end-to-end HTTP test covering login, bootstrap, intake, lost-response replay, status, changes, lookup, detail, and config. Response-size budgets are session/receipt < 2 KiB, detail/config < 4 KiB, lookup < 8 KiB, and bootstrap/deltas < 32 KiB on synthetic fixtures. Evidence: `reports/api/2026-11-10-055d9d0-counter-http-contract.md`.

F06-01 adds `repair_tracking_tokens` with forced shop RLS, a unique SHA-256 digest, an encrypted recoverable token, rotation/revocation timestamps, and a partial unique current token per repair. `TrackingTokenIssuer` generates a 24-byte URL-safe token inside the intake transaction; `TrackingTokenResolver` resolves current tokens by shop and digest. The receipt, model serialization, and audit omit the plaintext/digest payload.

F06-02 adds the public branded entry at `/s/{shopSlug}`. It resolves an enabled shop, reads settings inside `TenantContext`, renders the name/validated brand color/current logo derivative with the same-origin public CSS bundle, marks the page noindex, and returns a generic 404 for suspended/unknown shops.

F06-03 adds `/s/{shopSlug}/t/{token}`. It resolves a current token by shop/digest, loads the repair's immutable events in `TenantContext`, and renders only shop branding plus public event labels/times. UTC `datetime` attributes and `SHOP_TIMEZONE` display labels are used. `ProtectTrackingResponse` adds no-store/no-referrer/noindex headers, and a 30/min per-IP+shop limiter bounds requests.

F06-04 adds the authorized counter tracking-link route. It reuses branch/shop authorization, reveals the current token only in the response, builds the URL from trusted `app.url` via `TrackingLinks`, and returns only `repair_id`/`url` with sensitive-response headers. Host/X-Forwarded-Host spoofing does not affect the generated origin.

F06-05 adds owner-only `TrackingTokenManager` rotation/revocation under a repair-row lock, retaining old rows with `rotated_at`/`revoked_at` and auditing safe field names. The owner panel page at `/shop/{tenant}/tracking-links` lists recent repairs, rotates/revokes links, and shows the new URL once. The partial unique index keeps exactly one current token per repair; public resolution rejects rotated/revoked tokens generically.

F06-06 adds `ProtectPublicPageResponse` to the shop entry, referrer/noindex headers to the logo derivative, per-IP+shop throttles for the shop/tracking pages, and path redaction for tracking/invite tokens. Public pages remain server-rendered, plain-text, and same-origin; tests inspect headers, asset hosts, and redacted URLs. Evidence: `reports/tracking/2026-11-10-ebc71b2-public-privacy.md`.

F07-01 adds the dedicated `resources/counter` Vite entry: strict TypeScript, native shell modules, and a separate Tailwind CSS bundle. `GET /counter` serves a public, data-free shell with a no-JS fallback. Vitest covers view logic and Playwright loads the shell at 360x800 using the host Chrome channel. Filament assets remain outside both Vite entries.

F07-02 adds `CounterController` startup/selection. It loads `/session` and the selected branch bootstrap, renders loading/unauth/no-membership/ready/error states, keeps the active shop/branch in a persistent header, clears stale bootstrap data on switches, and stores only the selected scope per user in `sessionStorage`. Sign-out POSTs `/logout`, clears scope, and returns to the sign-in state. Vitest covers the state machine; Chrome evidence verifies multi-shop/branch switching and sign-out.

F07-03 renders the scoped repair queue from bootstrap `recent`: reference, device summary, staff label, version, and update time. Local search/status filtering hides rows without a server call; empty-branch and filtered-empty states have distinct copy. New intake and job links are explicit placeholders for F07-04/F07-05. Queue data stays in memory; only the selected scope is persisted.

F07-04 adds the intake form: labeled Customer/Device/Fault/SMS sections, new/existing selection, inline errors with first-invalid focus, duplicate-submit protection, and the bounded counter command envelope. Success shows the receipt, returns to the queue, and reloads bootstrap. Client validation is UX only; server tenant/ownership/phone rules remain authoritative. Drafts and commands stay in memory.

F07-05 adds the job detail screen and versioned status actions. Detail includes the immutable latest public event and server-approved transitions. Each `set_status` command uses the detail version as `expected_version`; success refreshes detail/bootstrap silently. `409 VERSION_CONFLICT` shows the attempted status/version beside the current server values and offers Reload latest; 403/404 keep the screen with an access explanation, and 401/419 return to sign-in.

F07-06 adds the detail share panel. `Get tracking link` calls the authorized link route on demand and keeps the URL in controller memory only. Clipboard copy is attempted with a readonly manual fallback; `navigator.share` is used only when present and invoked from its own button. Accepted intake opens the new repair detail with a saved/share notice and silently refreshes the queue bootstrap.

F07-07 closes the online counter phase with committed Playwright flows against a reset, seeded test database and the compiled build. The suite uses port 8010 with a matching `APP_URL`, Chrome at 360x800, serial execution, and clipboard permissions. It covers staff/owner scope, keyboard intake and status changes, long-label wrapping, copy/guest tracking, front-desk branch denial, keyboard filtering, and logout. Evidence: `reports/counter/2026-11-10-97a858c-mobile-keyboard.md`.

F08-01 adds `repair-smart-counter` IndexedDB schema version 1 with metadata, scopes, summaries, drafts, commands, receipts, and cursors. One user/shop/branch namespace is active at a time; scoped records use `scopeKey` indexes. The controller opens the matching scope, autosaves a typed intake draft, keeps the form on storage failure, deletes the draft after success, and closes the scope on sign-out. Cached summaries and sync remain for F08-02 onward.

F08-02 saves the full bootstrap snapshot and capped summaries atomically with the branch cursor and lease metadata. `leaseState` enforces the 24-hour expiry and a five-minute clock-floor tolerance; `bootstrapReady` and `precacheReady` remain separate. A network bootstrap failure opens a valid local snapshot read-only, with intake/status actions disabled; expired or clock-rollback leases show a reconnect message and keep queued records.

F08-03 adds offline intake. The client generates repair/operation UUIDs, writes an immutable pending intake command plus an optimistic `LOCAL-...` summary and deletes the draft in one IndexedDB transaction, and safely falls back to that path on retryable network/5xx failures. Pending rows are visible with a sync label, expose no detail/tracking link, survive a storage reload, and remain ahead of server rows after a later bootstrap. Status changes stay read-only offline until F08-04.

F08-04 stores status commands before sending and links each to the latest pending command for the same repair. `expectedVersion` is the accepted detail version plus pending status commands; statuses after a pending intake wait for it, a second status waits for the first, and unrelated repairs remain ready. Online commands receive receipts and become `accepted`; offline/blocked commands stay `pending` with optimistic summaries; conflicts/rejections block further commands for that repair until F08-07.

F08-05 adds the single-writer sync runner. Web Locks wraps a 30-second IndexedDB lease with an owner/fence; stale writers fail with `SYNC_LEASE_LOST`. The runner drains ready commands FIFO, stores receipts, marks accepted/conflict/rejected, retries network/5xx failures with deterministic exponential backoff, and leaves authentication failures pending. Startup, online/focus, and a manual `Sync now` action trigger it; reconnect auto-syncs a pending offline intake.

F08-06 completes accepted commands atomically with their receipt, fenced state, and non-pending summary, then pulls delta pages until caught up. `applyChanges()` updates summaries and the branch cursor in one transaction, skips older projections/pending versions, and prevents cursor regression. `RESET_REQUIRED` fetches a fresh bootstrap, replaces authorized summaries, and preserves drafts, commands, and pending summaries.

F08-07 persists conflict/rejection error details on commands and surfaces them in a queue `Needs attention` section with local intent, error code, server version/status, and attempt count. Use server state resolves the issue and closes dependents for explicit re-entry; Retry latest opens current detail or prefills a corrected intake. Resolution never mutates the original payload/attempts, and every replacement receives a new operation ID.

F08-08 pauses sync on `401`/`419`, keeps the queue visible with a same-user sign-in path, and resumes pending work after reauthentication. `prepareIdentity()` clears synchronized summaries/cursors/receipts/accepted commands when a different user signs in while retaining scoped drafts/pending/conflict work. A confirmed discard action clears local pending work; `403`/`404` writes become rejected issues instead of retry loops.

F08-09 closes Phase 08 with a state-transition matrix covering pending, sending, synced, auth-paused, invalid, and conflict states plus unavailable API, lost/interrupted responses, replay, quota, retained refresh data, identity switching, reset, and revoked writes. Sync is foreground-only (startup, online, focus, manual) and does not depend on Background Sync; full offline navigation/installability remains Phase 10. Evidence: `reports/counter/2026-11-11-9b2034f-offline-state-gate.md`.

F09-01 adds `sms_outbox` with forced shop RLS, unique `(shop_id, repair_id, event_key)`, delivery state/attempt/lease fields, encrypted and hidden recipient/payload, sanitized error/result fields, and partial due/expired-lease indexes. `dueForDispatch()` is internal-worker-only; no SMS/outbox HTTP route exists. Intents, provider adapter, claiming, and retries start in F09-02.

### Intake fields and data decisions

- The form requires a customer name for new customers, device type, brand, model, and complaint. Use bounds of 40 characters for brand and model, 500 for complaint, and 250 for the optional condition note. Use `phone` nullable and `lock_state` optional with `unknown`, `locked` and `unlocked`. Normalize Ghana numbers with a validated phone library and store E.164. Require a valid phone when SMS is enabled. Record consent as a repair preference with staff actor and timestamp.
- The user chooses `New customer` or picks a known authorized customer by ID. The same phone number can belong to multiple customers. Present candidate matches online and require an explicit selection. Offline intake permits a new customer entry or an eligible locally available choice. Keep customer search branch-constrained for front desk and expose only the minimum fields needed to select. Never auto-merge customers.
- Allow optional existing device selection only if it belongs to the selected customer and is visible to the actor. Otherwise create a device for that intake. Client UI labels indicate when an offline choice may require review at sync.
- Display reference uses a server-issued branch counter, for example `RS-000123`. Include branch name in staff screens and keep reference uniqueness within branch. While pending show a local reference derived from the repair UUID. Display references are separate from public tokens.
- The server commits customer, device, repair, initial status, token, receipt, change sequence, audit and SMS intent atomically. A rolled-back intake leaves no partial customer, SMS or tracking record.

## 6 Repair workflow and tracking

| Status key | Default label | Allowed next keys |
|---|---|---|
| `received` | Received | `diagnosing`, `in_progress`, `unrepairable` |
| `diagnosing` | Under Diagnosis | `awaiting_parts`, `in_progress`, `unrepairable` |
| `awaiting_parts` | Awaiting Parts | `in_progress`, `unrepairable` |
| `in_progress` | In Progress | `awaiting_parts`, `testing`, `unrepairable` |
| `testing` | Testing | `in_progress`, `ready`, `unrepairable` |
| `ready` | Ready for Collection | `collected`, `in_progress` |
| `unrepairable` | Unrepairable | `collected`, `diagnosing` |
| `collected` | Collected | Terminal |

Owners may configure staff and public labels per status at launch. Keep the stable key and transition graph controlled by the app until custom transition editing is designed. Prevent repeat same-status writes. A return to `ready` does not create a second collection SMS for the same repair. Commit audit, public event, branch change and any SMS intent together. Server commit time and repair version order the public timeline. A public event label is snapshotted when accepted so later label changes do not rewrite past events.

Generate a 24-byte cryptographically random token and encode as unpadded base64url. Only current tokens match. Give owners an audited rotation action for a compromised link and make the old URL fail. Render tracking with `Cache-Control: private, no-store`, `Referrer-Policy: no-referrer` and a no-index directive. Use trusted configured origin to build links. Apply the same generic not-found treatment for missing shop, suspended shop, malformed or unknown token and revoked token. Initial tracking limits are 30 requests per minute per IP per shop with a bounded global rate limit. Use local-only assets and keep tokens out of third-party analytics and outbound referers.

Project only shop display branding, current public label, public event label and event time. Use current event snapshot for the current status and timestamp. Omit customer name, phone, serial, complaint, employee identity, internal notes, money and private images. A successful status change is visible on next refresh. There is no websocket or periodic polling requirement for the public page.

F11-03 verifies contention and rollback with committed fixtures and two real runtime connections: duplicate `(shop_id, op_id)` receipts fail with `23505`, branch/repair/outbox/token locks block a second writer with `55P03`, stale repair versions conflict after the first commit, and a forced repair transaction rollback leaves no partial side effects. Evidence: `reports/recovery/2026-11-11-dfc07d7-race-failure.md`.

## 7 Counter API contract

All counter JSON routes use Laravel's web session and CSRF middleware, explicit JSON acceptance, a same-origin origin policy, `Cache-Control: private, no-store` and a trusted request ID. Keep auth and operational data out of HTTP caches and Cache Storage. An expired session returns JSON, so the sync runner can pause and retain the queue.

| Endpoint relative to `/api/counter/v1` | Request and response |
|---|---|
| `GET /session` | Verify session, return own user identity, CSRF token for the current session, and authorized shops and branch choices. Regenerate the token after login. Keep the token in memory. `F05-02` sorts shops and branches by name then ID for a deterministic default. |
| `GET /catalog?q={term}&type={type}&limit={n}&offset={n}` | Return published global device-catalog entries for authorized staff, bounded to 50. Include key specs and a first active product image URL; never include board media, customer data, or unlicensed images. Keep it out of bootstrap and public tracking. |
| `GET /shops/{slug}/branches/{branchId}/bootstrap` | Return user, shop and branch IDs, branch name, settings revision and public brand projection, status dictionary, allowed transitions, latest branch cursor, recent working set, server time and offline lease expiry. |
| `GET /shops/{slug}/branches/{branchId}/changes?after={cursor}` | Authorize and return up to 50 ordered items, next cursor, whether more remain, current settings revision and lease renewal for an authenticated session. Return an empty page when there is no delta. |
| `GET /shops/{slug}/branches/{branchId}/config` | Return current status labels and branding when the client observes a settings revision change. |
| `GET /shops/{slug}/branches/{branchId}/lookup?q={term}` | Search authorized customers or repairs by explicit lookup mode. Limit to 20 results, use bounded inputs, throttle requests and redact query strings. Use local search while offline. |
| `GET /shops/{slug}/branches/{branchId}/repairs/{repairId}` | Return authorized job details and version. Use this route to inspect an uncached repair or show the server version of a conflicting job. |
| `GET /shops/{slug}/branches/{branchId}/repairs/{repairId}/tracking-link` | Return the current public URL to an authorized online staff member for copy/share. Treat the response as sensitive and keep it out of client persistent storage. |
| `PUT`, `POST`, `DELETE /shops/{slug}/branches/{branchId}/repairs/{repairId}/unlock` | Optional online save, explicit reveal, or clear. All require JSON (including `{}` for reveal/clear), CSRF and live branch authorization. Save requires kind, value and customer agreement. Never enter the offline command protocol. |
| `POST /shops/{slug}/branches/{branchId}/commands` | Accept one bounded command. Enforce CSRF and scope. Return the same minimal success receipt for an exact authorized replay. |

### Command envelope

```json
{
  "op_id": "2d64d135-2956-4dce-82b8-000000000001",
  "type": "intake",
  "repair_id": "2d64d135-2956-4dce-82b8-000000000002",
  "expected_version": null,
  "data": {
    "customer": { "name": "Test Customer", "phone": "+233240000000" },
    "device": { "type": "phone", "brand": "Example", "model": "Demo 1", "lock_state": "unknown" },
    "complaint": "Will not charge",
    "sms_opt_in": true
  }
}
```

An intake can send `customer: { "id": "<uuid>" }` for a known customer and `device: { "id": "<uuid>" }` for a verified device. A status command uses `type: "set_status"`, a positive `expected_version` and `data: { "status": "in_progress" }`. Validate disjoint shapes and reject unknown mutation fields. The route and session determine shop, branch and actor. The client sends no authority fields. Limit command bodies to 8 KiB at the app boundary and accept text only.

A success uses HTTP 200 and a minimal receipt with `op_id`, `repair_id`, `version`, `reference` and `accepted_at`. The first response and replay use the same receipt. Pull updates for the latest projection and retrieve a tracking URL separately on explicit staff action. Keep receipts available for the repair lifetime, subject to production retention decisions.

| Outcome | API response | Browser behavior |
|---|---|---|
| Accepted or exact authorized replay | `200` receipt | Mark the operation acknowledged, merge without downgrading any newer server version, then pull changes. |
| Auth or CSRF expired | `401` or `419` JSON | Pause. Require same authorized user to sign in. Refresh the session before replay. |
| Forbidden action or revoked branch access | `403` or scope-safe `404` | Pause affected scope, retain the pending queue for authorized recovery, show a generic access message. |
| Invalid input or transition | `422` with code and bounded field errors | Mark Needs attention. Allow correction through a new operation ID. Do not change the old command in place. |
| Version mismatch | `409 VERSION_CONFLICT` with latest allowed status and version | Fetch authorized details, show both values, and offer use server version or a new permitted change. |
| Operation ID reused with a different command | `409 OP_ID_REUSED` | Preserve the original result. Stop and report this as an invariant violation. |
| Cursor too old or invalid for scope | `409 RESET_REQUIRED` | Rebuild the authorized working set without clearing pending operations. |
| Rate-limited | `429` with `Retry-After` | Wait within a bounded retry policy. |
| Network error, interrupted response, or temporary server error | No receipt or `5xx` | Preserve the exact bytes or normalized immutable command and replay with the same operation ID. |

Use `{ "error": { "code": "VERSION_CONFLICT", "message": "...", "fields": {}, "details": { "current_version": 2, "current_status": "diagnosing" } }, "request_id": "..." }` for JSON errors. The `details` object is optional and narrowly typed for conflicts; other errors omit it. Never return exception stack traces. HTTP 403 and 404 distinctions must not reveal out-of-scope jobs.

### Transaction and cursor rules

1. Start the tenant transaction and verify live authority. Serialize branch writes by locking the branch row first. Recheck access and active branch in the transaction. For status changes, lock the repair second and validate expected version and transition. Keep external I/O out of this transaction.
2. After locking the branch, look up `op_id` before validating today's mutable repair state. Hash validated, deterministic normalized JSON with recursively sorted object keys, route scope and actor. An exact replay still needs current authorization. If there is no receipt, run the domain action and insert the receipt with `ON CONFLICT DO NOTHING RETURNING` in the same transaction. A conflict with another transaction rolls back the entire attempted action before re-reading the winning receipt in a new authorized transaction. Reject mismatched scope, actor or digest.
3. Advance the per-branch counter and append a change in the same transaction as the repair write. Sequence order follows commit visibility because branch writers take the same row lock. Serialize the next cursor from the last returned row. Do not advance past a page that failed to persist locally.
4. A bootstrap uses a single consistent read snapshot for the watermark and its working set. Read up to 100 active repairs ordered newest first by update time and ID. The first sync applies changes after the bootstrap cursor. Records outside the working set remain accessible via authorized online lookup. Change pages emit a minimal repair projection upsert or a removal for an archived or collected record. Do not replace a newer known version with an older projection.
5. Use small list summaries with reference, device summary, status, version and update time. Fetch complaint and customer contact on authorized job detail when needed. Avoid bulk local storage of contacts. Cap unpinned cached summaries at 150 per scope and never evict pending jobs or drafts. Keep unacknowledged local edits separate from canonical records.
6. A committed operation ID is permanent for the retention lifetime of the repair. Do not discard an unknown-outcome command after a restart. An exact retry following a network timeout is the normal recovery path.

### Worked replay and delta example

1. An operator saves intake operation A locally with repair R. The browser sends A, the server commits repair R at version 1 and branch sequence 41, and the response is lost. The browser retains A and resends the same payload. The server returns A's original receipt. The browser stores the receipt before releasing the next dependent operation.
2. Operation B tries to advance R to `in_progress` at version 1. Another workstation already changed R to `diagnosing` at version 2. Return `VERSION_CONFLICT` and show the two statuses. If the staff member chooses to continue to In Progress, create operation C using expected version 2. B remains a historical failed attempt.
3. A client at cursor `"40"` asks for changes. The server can return upserts for sequences `"41"`, `"42"` and `"43"` for the same repair. The client applies a bounded projection with version checks and commits `"43"` as the cursor in the same local transaction. If the transaction fails, fetch again from `"40"`.

A delta response shape is `{ "changes": [{ "seq": "41", "kind": "upsert", "repair_id": "<uuid>", "repair": { "reference": "RS-000123", "device_summary": "Example Demo 1", "status": "received", "version": 1, "updated_at": "2026-11-10T09:00:00Z" } }], "next_cursor": "41", "has_more": false, "settings_revision": 1, "lease_expires_at": "2026-11-11T09:00:00Z" }`. A removal includes the same identity, sequence and repair version. Treat a requested cursor behind the retained feed floor or beyond the branch watermark as `RESET_REQUIRED`.

## 8 Counter UI and offline persistence

### Screens and states

| Screen | Content and behavior |
|---|---|
| Start and sign in | Show cached shell. If ready and lease is valid, open the last authorized branch. A fresh device requires internet and a staff sign-in. Explain when offline setup is incomplete or storage is unavailable. |
| Shop and branch selector | List verified choices, remember the current selection, and confirm shop or branch switches when writes are pending. Show the shop and branch in the persistent counter header. |
| Repair queue | Show search, status filter, pending count, and New intake action. Display status and sync state separately. Present skeleton, empty, failed, offline and filtered-empty states. Search the local working set offline and label it as limited. |
| New intake | Sections for Customer, Device, Fault, and SMS preference. Use named labels, inline validation, telephone keyboard and one Save repair action. Keep a draft locally on authorized devices. Focus the first invalid field. Disable duplicate submits while a local transaction is pending. |
| Job detail | Show branch, display reference, versioned status and sync state. Offer allowed next states and a separate action to copy the verified tracking link when online. Show SMS delivery summary only to authorized staff. |
| Pending and conflicts | Show operation type, queued time and state, with retry or review. Keep healthy jobs syncing while one job is blocked. Show local intent and server status for conflicts. Require an explicit choice before replacing or discarding intent. |
| Settings and install | Show offline readiness, pending count, last sync time, current release, install help and update status. Provide one user-controlled update action. |
| Public repair timeline | Show shop name or sanitized logo, status, time, chronological public history and refresh control. Keep token error pages generic. When refresh fails, keep existing page visible with its last known time. |
| Owner admin | Provide only shop profile, branches, memberships, status labels, token rotation and SMS operational visibility. Keep privileged platform provisioning in its own panel. |

Keep English copy concise. At 360 px use one column for intake and detail, a persistent text-and-icon connection indicator, and visible feedback for queued, saved, synced and failed states. Ensure keyboard operation, programmatic labels, visible focus, accessible status announcements and readable contrast. Do not rely on color alone. Keep input focus during reconnection. Use a minimum 44 px target for primary touch actions. Respect reduced motion.

### IndexedDB and sync rules

- Use separate metadata and scope storage. Scope by authenticated user ID, shop ID and branch ID. Store schema version, offline lease metadata, branch cursor, minimal server summaries, drafts, immutable operations and receipts. Use a versioned migration path and retain queued writes through every migration. Cache only the data authorized for this device. A service worker caches static resources, never authenticated responses.
- Initial online bootstrap and complete core precache are both required for the readiness flag. Use a 24-hour offline lease from the last authenticated successful scope check. Use persisted expiry and a last observed clock floor to detect obvious clock rollback. Treat this lease as a device UI control, separate from server authorization. A managed browser profile and OS screen lock are required for offline use. Access granted before an outage cannot be revoked remotely until connectivity returns or the lease expires.
- After lease expiry, lock the local view and pause new writes. Preserve pending operations. Require online reauth as the same authorized user. When switching identity or signing out, clear synchronized local records and lock the pending queue to the original user. Require explicit discard or an authorized reauth/recovery flow for pending writes. Explain pending count before any action that discards work. A shared kiosk profile is outside the offline pilot.
- Generate the repair UUID and operation UUID using the browser crypto API. Save a draft or command and its optimistic view in one IndexedDB transaction. Display local success only after the transaction completes. A pending job uses a local reference and no active public link.
- Keep one writer/sync runner per scope using an exclusive browser lock where supported and an expiring transactional IndexedDB lease with owner and fencing checks as fallback. A crash can be recovered by another tab. Idempotent server operations protect the lost-response case. Maintain FIFO for each repair and let independent repairs progress.
- For a new job, send intake before dependent statuses. Predict versions in queued status commands from the accepted base plus earlier queued statuses. If a predecessor fails or conflicts, block only dependent commands. Corrections generate new IDs and explicitly rebuild dependent intent against the latest server version. Preserve the original attempts until the user resolves them.
- Trigger sync on online startup, reachability recovery, foreground and an explicit Retry action. Use actual request success to confirm connectivity. Retry transient errors with jittered delays starting at 1 second and capped at 60 seconds while open. Pause for auth, permission, schema and validation errors. Supported background execution may attempt the same gated runner after capability and session checks. Foreground recovery is the cross-browser guarantee.
- Report quota failure and keep the form available for recovery. Store no photos, secrets, passcodes, or bearer tracking links in IndexedDB. Request persistent storage when the browser supports it. If all browser storage is cleared, recover server-accepted data with a new online bootstrap. Unsynced device-only data can be lost.

F11-04 makes device/data failures actionable. Storage errors map to reload/close-tabs/free-space/unavailable guidance with a `Retry storage` action; the queue stays usable online. Pending work is retained until an explicit confirmed discard. Browser flows prove tab-close recovery and discard; unit tests cover quota, lease expiry, invalid schema, auth pause, and conflict states. Evidence: `reports/recovery/2026-11-11-5f4a77d-device-data-failure.md`.

F17-04 adds an optional counter device picker. It loads a bounded published-only catalog, caches text/spec metadata in an additive IndexedDB v3 store, filters locally, and prefills the existing type/make/model fields. Manual edits or no selection leave the original free-text command shape and v1 digest unchanged; catalog data is not added to bootstrap or public tracking.

F11-05 adds accessibility verification: role/name and keyboard/focus smoke checks, 44 px touch targets, sampled AA contrast (muted counter text darkened to stone-600), non-color status text, and 200% CSS zoom at 360 px. Counter API rate limits are config-bound and raised only in the isolated E2E process. Evidence: `reports/browser/2026-11-11-5f4a77d-accessibility.md`.

F11-06 adds a 30-session benchmark and tuning. `CounterFeed::bootstrap()` now uses a shared branch lock so read snapshots proceed concurrently while writers keep the exclusive branch lock; the lookup query gains `(shop_id, branch_id, display_number)`. On a 2-vCPU/1.9-GiB host with 100 repairs, bootstrap p95 fell from ~1.2 s to ~0.74 s; intake/status p95 stayed ~1.7-2.0 s under 30 simultaneous writers, which is serialized by design. Worker throughput was ~77 messages/s with a no-op provider. The remaining read latency is host CPU/process contention, not a missing query index; production sizing must use a larger staging host and an HTTP load test. Evidence: `reports/performance/2026-11-11-6366bbe-data-queue.md`.

F11-07 verifies deployment compatibility with a frozen v1 command envelope and an additive index migration rollback/up against a seeded repair. Existing F10-06/F10-07 flows cover old pending work, update failure, and previous-release asset retention; IndexedDB remains forward-only, so a rollback needs a v2-compatible bundle or explicit data discard. Evidence: `reports/recovery/2026-11-11-bdce71b-deployment-compatibility.md`.

## 9 PWA cache and release protocol

Use a stable, identity-free `/counter/` shell route and a worker scoped to `/counter/`. Do not put private content in the shell or precache HTML returned after auth. Scope worker routing to the shell, manifest resources and allowlisted immutable counter assets. Let API, login, Filament, public token and other requests use normal network behavior. A fresh online session can retrieve and cache the core asset set on its first successful setup.

ADR-101 separates installed **navigation** from worker control: manifest scope is now `/`, retaining id/start `/counter` and the same manifest URL. Sign-in, password recovery, account and management stay within the same-origin installed experience. Worker registration, cache allowlist and offline lease/command rules remain counter-only. Shared public install/viewport metadata contains no identity; the manifest stays stateless and revalidates. Only the exact server-allowed `/counter` return hint affects counter sign-in; ordinary account/admin/invitation redirects remain intact. The native mobile navigation disclosure exposes existing authorized links, flushes the ordinary draft when opened, and ignores events from a detached view. Existing transient-unlock unload protection remains.

| Resource | Cache behavior |
|---|---|
| Generic shell and content-hashed core assets | Cache-first for the pinned release. Use an explicit asset allowlist. Serve the shell offline for counter navigation. |
| Web manifest and install icons | Version manifest metadata and icon references. Include install icons, standalone display, start URL and scope. |
| Worker script and release manifest | Revalidate. Keep the manifest small with release ID, shell URL, compatible API version, core asset URLs, content digests and lengths. Check on startup and foreground with a minimum 30-minute interval, and use a conditional request. |
| Shop logos | Small, public content-versioned derivatives. Load only the current shop's digest. Reuse until the digest changes. |
| API, auth and tracking data | Network with private no-store. The counter explicitly persists permitted fields in IndexedDB. |

1. A first setup stages all core files, verifies status, same-origin URLs and expected integrity, then stores the active release pointer. Show readiness only after branch bootstrap. A failed setup leaves a retryable incomplete state.
2. Detect a changed manifest and show **Update available**. Keep the active release pointer stable even if the browser updates the worker script in the background. Use a loader compatible with both active and target release formats. Dismiss or defer leaves current assets and queued commands intact.
3. When the user accepts, persist drafts and pause new sync claims while preparing. Stage the target release by fetching missing hashes only and verifying each asset. On failure keep the pointer and existing cache, resume the runner, and report a retryable error. Avoid broad `skipWaiting` or cache deletion on install.
4. Coordinate tabs with BroadcastChannel and a shared update lock. Require open counter tabs to persist drafts and stop claiming work before switching. If a tab fails to acknowledge, prompt the user to close other tabs and defer the switch. Atomically write the release pointer after staging and use a fresh navigation through the worker. Surviving old tabs may finish safe compatible work using their retained assets.
5. Keep previous assets until prior tabs are gone and a successful new start has been confirmed. Prune only cache keys owned by Repair Smart and only assets no retained release references. Never delete IndexedDB during release cleanup. Rollback the pointer to a verified compatible release if startup fails and the database schema supports it. The server keeps the previous shell and asset paths available during rollback.
6. Use first-visit and warm-run measurements on a production build. Targets are at most 200 KB encoded bodies for the initial core shell assets, zero unchanged static asset bytes on a cache-intact warm open, and at most 10 KB encoded request plus response bodies for one typical text operation. Report HTTP headers, TLS, initial data, logo downloads and updates separately. Establish fixtures and device/network settings in the test report.

F10-01 adds the counter manifest and install metadata. `/counter/manifest.webmanifest` declares `/counter` as id/start/scope, standalone display, brand colors, and 192/512 normal/maskable icons; the shell links it plus a 180 Apple touch icon. Static PWA files live under `/pwa/` so a `public/counter/` directory cannot shadow the app route. `install.ts` defers `beforeinstallprompt` until an explicit click and opens Android/iOS instructions when no prompt exists; accepted installs hide the control. No service worker/cache is added yet (F10-02/F10-03). Evidence: `reports/browser/2026-11-11-635393f-counter-manifest.md`.

The later ADR-101 amendment widens installed navigation scope to `/` while preserving the `/counter` identity/start and counter-only worker. ADR-103 moves installation into home/auth/counter headers and shares the small data-free module and native device-specific modal guide. Delegated events survive counter header replacement; accepted/standalone installation hides the action. The release descriptor follows the shared install chunk recursively; public/auth bundles and private responses remain outside the worker allowlist. Guest tracking does not show a staff-app install action. See [install header evidence](../reports/browser/2026-11-21-install-header-and-guide.md).

F10-02 generates `public/build/counter-release.json` after `vite build`. The Node script collects the counter JS/CSS, static/dynamic imports, entry CSS, and emitted images/fonts; validates same-origin `/build/assets/...` paths; rejects missing files, non-counter imports, Filament/admin assets, and unsupported API/shell values; and computes encoded bytes, SHA-256 digests, a deterministic release ID, and total bytes. The descriptor is gitignored and consumed by F10-03; F10-05 will serve/check it at `/counter/release.json`. Evidence: `reports/browser/2026-11-11-1f9569d-release-descriptor.md`.

F10-03 adds the counter-scoped service worker. `/counter/sw.js` is served from `resources/counter/sw.js` with `Service-Worker-Allowed: /counter`; production builds register it with scope `/counter` (dev skips). It caches the generic shell, the F10-02 descriptor, and only descriptor-listed `/build/assets/...` files after byte/SHA-256 verification. API, guest tracking, auth/login, Filament/admin, manifest/icons, cross-origin, and non-GET requests pass through. Install failures are retryable; a `RETRY_CACHE` message exposes ready/failed feedback for F10-04. No `skipWaiting`/update activation yet. Evidence: `reports/browser/2026-11-11-49f434e-worker-cache.md`.

F10-04 adds shell-level offline readiness and cold reopen. A status strip outside auth/bootstrap shows preparing/caching/ready/storage-warning/error, verifies shell/descriptor/assets against the release descriptor, and retries via `RETRY_CACHE` over a message channel, `online`, or `controllerchange`. The counter persists the last session and selected scope in IndexedDB metadata; on a network/5xx session failure it reopens that scope and lets the existing bootstrap lease decide access. Sign-out clears the saved session/scope; 401/419 clears the session. Evidence: `reports/browser/2026-11-11-377ab93-offline-ready.md`.

F10-05 adds conditional release discovery. `/counter/release.json` serves the build descriptor with a strong ETag/Last-Modified and 304s for matching validators. The counter checks on startup/focus/visibility/online with a 30-minute cooldown, compares the server release to the cached descriptor, and shows one dismissible `A new counter version is available` banner. It never switches caches or calls `skipWaiting`; F10-06 owns acceptance/staging/activation. Evidence: `reports/browser/2026-11-11-a5b3c7d-release-discovery.md`.

F10-06 adds pointer-based update staging/activation. After an explicit **Update**, the counter saves an open draft, pauses new sync claims, waits for an in-flight sync, and asks the worker to stage the new descriptor. The worker caches the shell in a per-release cache, reuses only digest-verified global assets, fetches missing/changed files, and stores `/counter/staged-release/<release>.json`. A separate `ACTIVATE_UPDATE` re-verifies everything, writes `/counter/active-release.json` atomically, and the page reloads. Any failure leaves the old pointer and app usable and resumes sync. Multi-tab coordination and migrations remain F10-07. Evidence: `reports/browser/2026-11-11-67f8fa7-update-activation.md`.

F10-07 coordinates updates across counter tabs and adds forward-only IndexedDB migrations. Before staging and again before the pointer switch, every known tab must acknowledge as idle within 1.5 seconds; busy or unresponsive tabs defer the update, while a clean `tab-bye` removes a closed tab. Once activated, the release is broadcast and other tabs reload. The database moves to version 2 with additive indexes/metadata only, preserving queued commands; stale connections close on `versionchange` and old-version opens fail closed with `SCHEMA_OUTDATED`. The pointer records `previous_release`/`previous_shell_cache`, and old shells/assets are retained. Rollback is forward-only: the previous bundle cannot open a version-2 database. Evidence: `reports/browser/2026-11-11-10cf16c-multitab-migrations.md`.

F10-08 measured the published budgets on build `sha256-2ed27c...e32c`: cold core shell assets 32,128 B gzip (raw 143,065 B), warm static assets 0 B, one intake command 425 B gzip, one status command 309 B gzip, guest tracking HTML 1,168 B gzip, and a conditional release check at 304/0 B. A synthetic accepted update fetched only a new 9,154 B gzip asset plus a 1,540 B gzip shell. The repeatable harness is `COUNTER_BANDWIDTH=1 npm run test:e2e -- --grep "bandwidth budget"`; evidence is in `reports/bandwidth/2026-11-11-2ed27c-bandwidth.md`. Production must enable gzip/brotli and serve content-hashed `/build/assets/*` with immutable caching; otherwise the local guest refresh re-sends the 9,154 B gzip public CSS (a documented 322 B exception if counted with the 1,168 B HTML).

F10-09 verifies foreground-only recovery and installed-like mobile behavior. The counter registers no Background Sync tags; pending intake syncs on startup/online/focus/manual triggers. Deleting the shell/asset/meta caches while offline makes the readiness strip fail closed with `Offline setup is incomplete. Retry when online.`; reconnecting repairs automatically and returns to `Offline ready`. Chrome Pixel 7 emulation and a focused WebKit iPhone 13 flow both reopen the saved branch offline from the cached shell. Physical Android/iOS installation, OS backgrounding, and the real handset SMS check remain launch gates. Evidence: `reports/browser/2026-11-11-d24abea-connectivity-recovery.md`.

## 10 SMS outbox and delivery

- Define `SmsProvider` with a normalized `send` result and a `lookupStatus` capability where supported. Use a deterministic fake in automated tests. Use Hubtel Business SMS as the first integration candidate, conditional on approved sender, actual account endpoints, and a staging send. Keep per-shop sender IDs and credential references in protected server configuration. Provision them through the platform operator and keep raw secrets outside application settings screens. Check provider docs for the real host, auth, schema, sender requirements, and receipt support. Keep provider transport behind the adapter.
- Record an outbox event for confirmed intake and the first transition into `ready` if the shop enables collection messaging. Collection messaging defaults to enabled for the pilot, and the owner can disable it in shop settings. Check current repair preference and recipient availability. Allow an audited owner opt-out for an existing repair and recheck it when claiming an unsent message. Use short plain-text templates with the shop name and configured HTTPS tracking URL. Omit customer names, device details and internal notes. Measure actual SMS segmentation with the real domain before launch. Keep notification event and operation IDs out of user-visible links.
- Insert event, unique event key and due work index in the same transaction as the repair write. An after-commit dispatch may reduce latency. A scheduled sweep recovers work that was committed before dispatch, and may safely enqueue duplicate jobs.
- A worker checks active shop and SMS state, claims a pending row in a short tenant transaction, writes a send lease and commits. Send outside the transaction. Record provider acceptance and message ID in a new scoped transaction. Success at provider acceptance is distinct from confirmed handset delivery.
- States are `pending`, `sending`, `accepted`, `delivered`, `retry_wait`, `failed`, `ambiguous` and `suppressed`. Retry clearly unaccepted transient failures up to four total attempts with 1, 5 and 30 minute delays. Respect a longer provider Retry-After. Suppress a not-yet-sent event if consent is revoked or the shop is suspended. Classify invalid recipient and credentials errors for operator action.
- A timeout after possible provider acceptance, an expired sending lease, or a crash between send and recording outcome becomes `ambiguous`. Reconcile via trusted provider status or a verified receipt when available. Avoid blind resend. Require an audited operator decision for an unresolved attempt. Track failure separately from the repair's status.
- Use authenticated provider receipts only after verifying the provider's supported signature or other trustworthy mechanism. Prefer polling by known message ID if callback authentication is inadequate. Handle duplicates and out-of-order delivery states without regressing delivery status. Keep credentials in environment or protected server configuration and log only sanitized classifications and correlation IDs.

F09-02 wires transactional notification intents. Intake creates a pending `intake` row only when consent and a recipient exist; the first transition into `ready` creates one `ready_for_collection` row, or a suppressed row with `collection_sms_disabled`/`no_tracking_link` when ineligible. Payloads contain only the template key, shop name, and trusted tracking URL. Deterministic `(shop_id, repair_id, event_key)` values plus `firstOrCreate` keep command replay and repeated Ready transitions idempotent. An audited owner opt-out clears consent and suppresses pending/retry rows with `owner_opt_out`; disabling collection messaging suppresses queued ready rows. The worker must recheck consent/shop state before provider I/O (F09-04). Evidence: `reports/sms/2026-11-11-c99ee5a-intent-insertion.md`.

F09-03 adds deterministic plain-text templates and the typed provider boundary. Templates contain only the shop name and trusted tracking URL. `SmsMessage` takes normalized E.164; provider-specific formatting stays in the adapter. `SmsProvider` returns `accepted` (provider took responsibility plus message ID), `failed` (known rejection with bounded code/message and optional retry delay), or `ambiguous` (uncertain outcome, never blindly resent). `FakeSmsProvider` makes worker tests deterministic. F09-04 wires claiming/provider I/O; F09-06 adds the real Hubtel adapter. Evidence: `reports/sms/2026-11-11-94d8c63-templates-provider.md`.

F09-04 adds internal dispatch and worker claiming. `sms:dispatch-due` runs every minute, iterates enabled shops under explicit tenant context, and dispatches `ProcessSmsOutboxMessage` for due rows; new intents also dispatch after commit, with the sweep as recovery. A claim locks the row in a short transaction, rejects a live lease, reclaims an expired `sending` lease, increments attempts, and sets a 60-second owner/expiry. Template rendering and provider I/O run outside the lock; a fenced result transaction records accepted/failed/ambiguous only for the current owner. `UnconfiguredSmsProvider` fails closed until F09-06. Evidence: `reports/sms/2026-11-11-2f551c1-dispatch-claiming.md`.

F09-05 adds retry and recovery policy. Retryable failures use 1/5/30-minute backoff and a four-attempt cap; a longer provider Retry-After wins. Ambiguous outcomes never retry automatically, and an expired `sending` lease becomes ambiguous rather than being reclaimed for resend. Immediately before provider I/O the worker rechecks shop/branch/consent/recipient/collection/status and suppresses with a bounded reason when ineligible. Owners can explicitly retry (attempts reset) or close an ambiguous row from the Tracking links page, with sanitized audit. Evidence: `reports/sms/2026-11-11-bedb69c-retries-ambiguous.md`.

F09-06 implements the Hubtel Business SMS adapter after verifying the current public send/status docs. It binds only with complete `HUBTEL_SMS_*` configuration, otherwise the fail-closed provider remains. Requests use HTTPS, Basic auth, PascalCase `From`/`To`/`Content`, a 1-11 alphanumeric sender, the E.164 number without `+`, and bounded timeouts. Documented SMS/HTTP results map to stable sanitized outcomes: invalid destination/source/content/parameters/credit stop; 429/5xx retry; missing IDs, malformed/unknown bodies, 408, and connection errors are ambiguous. Status lookup is available for F09-07. Evidence: `reports/sms/2026-11-11-4dd51b5-hubtel-adapter.md`.

F09-07 adds polling-only delivery reconciliation. `sms:reconcile-delivery` checks accepted rows with a provider ID at most once per minute per shop (50/shop), marks `last_status_checked_at` in a short transaction, calls the authenticated status lookup outside locks, and applies only `accepted → delivered/failed` transitions. Delivered/failed are terminal, so duplicate/delayed statuses cannot regress them; repair state is untouched. No SMS callback route is registered. The owner Tracking links table shows the latest safe status and delivered time. Evidence: `reports/sms/2026-11-11-cf798f5-delivery-reconciliation.md`.

## 11 Production and recovery gates

- Separate local, CI, staging, and production credentials and data. Use synthetic staging tenants. Set real TLS, APP_URL, trusted hosts/proxies, cookie security, upload limits, rate limits, mail and SMS credentials from a secret store. Use test recipients in staging.
- Deploy assets before publishing a new release manifest. Apply additive schema changes before dependent code. Use a least-privileged runtime login and a separate migration job. Restart queue workers after deploy and confirm scheduled sweep, app readiness and queue progress. The selected target and capability gate are recorded in [deployment-target.md](deployment-target.md); the build/migrate/publish/rollback sequence is in [deployment-runbook.md](deployment-runbook.md).
- Back up the application encryption key separately under approved restricted access. Restore with the correct key so existing tracking links and encrypted delivery records remain usable.
- Configure database backup daily for the pilot and validate retention with the owner. Restore to an isolated environment before launch. Verify shop boundaries, repair timelines and unsent outbox state after restore. Disable outbound SMS during restoration. Target an evidenced recovery under four hours. Record RPO and incident ownership in the runbook.
- Observe auth failures, counter rejects and conflicts, oldest pending SMS age, ambiguous delivery, server errors, database and worker health, and backup age. Use structured IDs and counts. Never log customer payloads. Verify a known test alert reaches the pilot operator.
- Before real customer data, confirm contact consent, retention, incident escalation, shop activation process, sender and mail readiness, physical device practices, and recovery ownership. Keep manual intake available as a shop continuity procedure while proving the pilot.
- Launch acceptance requires two-tenant isolation, one real handset SMS, an offline intake across app restart, a lost-response replay, a stale-write conflict, a user-approved upgrade with pending work, and a verified staging restore.

Local production-hardening (2026-11-14): private `ops:preflight` checks configuration/migrations/runtime RLS, and `ops:health` reads scheduler/worker probes, queue/SMS aggregate timing, storage and reported off-host backup age. `SMS_DELIVERY_ENABLED=false` preserves delivery intents during isolated recovery. See [Operations](operations-runbook.md), [Backup/restore](backup-restore-runbook.md) and [Readiness decision](production-readiness.md). Reset/tracking security links use validated APP_URL, and production Host trust is exact. These local controls do not close live launch gates.

## Primary implementation references

- [Laravel 13 release notes](https://laravel.com/framework/docs/13.x/releases)
- [Laravel queues](https://laravel.com/framework/docs/queues)
- [Filament installation](https://filamentphp.com/docs/5.x/introduction/installation)
- [Node.js support schedule](https://nodejs.org/en/about/previous-releases)
- [PostgreSQL row security](https://www.postgresql.org/docs/current/ddl-rowsecurity.html)
- [MDN service worker lifecycle and cache](https://developer.mozilla.org/en-US/docs/Web/API/Service_Worker_API/Using_Service_Workers)
- [MDN IndexedDB](https://developer.mozilla.org/en-US/docs/Web/API/IndexedDB_API)
- [MDN Background Sync](https://developer.mozilla.org/en-US/docs/Web/API/Background_Synchronization_API)
- [Hubtel developer documentation](https://code.hubtel.com/docs)

F17 phone-focus expansion (2026-11-16, ADR-097): catalog reads accept bounded word queries and offset pages (50 maximum, exact total/has_more, stable ID-tied ordering). Queries match model-code facts as well as aliases. Default pages distribute makes; the staff UI uses explicit Search all models/Enter, brand shortcuts and previous/next. Only the latest page is cached, selected entry state is retained separately while browsing, and catalog selection chooses New device and autosaves. Browser connectivity is a hint; failed requests retain saved models. Identifier-only data is separate from a full specification/photo dataset. No bootstrap, tenant scope, IndexedDB version or queued-command digest changes.

## Owner workflow amendment — 2026-11-16 (ADR-098)

The counter intake now keeps five panels mounted (Customer → Device → Fault → Unlock → Review), reveals one at a time and validates before Next. Previous retains values. The normal draft whitelist now includes the step; reopening intake restores the scoped draft, unless staff already edited the fresh form. Catalog selection is a device subview. The outer counter fits the dynamic viewport with the existing scope/status strips accounted for; long results, zoom, short screens and on-screen keyboards retain internal scrolling and visible navigation.

ADR-100 adds a focused technician screen, private device-label route and explicit Device-step name/code search. The optional `device.model_code` is normalized only when nonempty and persists as a device snapshot; legacy command digests stay stable. The catalog's request version allows explicit searches during an initial load and discards older completions before updating results/cache. Open picker state sizes only the results list, keeping the wizard controls visible. See [Technician handoff](technician-handoff.md) for the full permission and printing contract.

Returning-customer intake still creates a new repair with an explicitly selected customer/device. The separate Check existing repair action searches authorized repair reference/name/full phone, opens existing detail/history and sends no intake command. Staff detail includes the last 50 status events; public tracking continues to project public labels/times only. Tracking scope excludes new IMEI/serial/location capture.

Optional unlock details use migration 000037 and `RepairUnlocks`: encrypted, hidden, shop-RLS-protected, repair-specific records with actor-recorded agreement and a 30-day expiry. Save is a separate online request after the original atomic intake receipt, so frozen v1 commands and offline queues remain compatible. Failure of the optional request does not turn an accepted intake into a failed repair. Save/reveal/clear lock branch then repair and reauthorize every time. Collection deletes access details transactionally; daily purge removes expired rows. The client editor uses Pointer Events plus keyboard-operable dots and standard masked inputs without form names. Values stay out of the draft whitelist and queued payloads; transient values defer PWA activation and prompt before page unload. See security.md and ADR-098 for the bounded retention/recovery rules.

ADR-099 moves only the data-free counter shell/manifest/worker/release GET/HEAD resources to `routes/counter-public.php`, registered with request IDs outside the web/session group. Browser manifest discovery had created anonymous cookies that could overwrite staff sessions in WebKit; static PWA responses now issue none and need no session/database. Counter API authorization/CSRF/Origin/session routes, worker cache protocol, release IDs and command replay remain intact.

## Customer quote and payment preview

ADR-104 adds online branch totals and repair finance endpoints under the existing authenticated counter boundary. Owners and front-desk staff with current branch access can publish revisions, record quote answers and record cash or Mobile Money. Owner reversal appends a compensating entry. Quote and payment tables have forced shop RLS and shop-matching repair keys. Writes lock the repair row. Payment and quote operation IDs fence retried form submissions. Totals include collected jobs and use the latest accepted quote per repair.

The legacy tracking view includes device make and model. A separate /q capability, stored by digest with an encrypted recovery value, exposes quote review and the payment summary. It is tied to the underlying tracking token's rotation and revocation. Customer quote decisions use an explicit CSRF-protected POST and require the current revision. No customer identity, merchant reference, internal notes or unlock values enter the public projection. A quote revision's text is written for the customer.

The quote SMS action previews a template and records a durable outbox intent. Disabled delivery creates a suppressed record that can be tested without a provider. Delivery requires current contact eligibility and the recorded staff confirmation, and stale revisions are suppressed before provider I/O. Finance is online. The existing offline intake and status flows retain their separate behavior. Final billing, custody controls, refunds and AI remain outside this preview slice.

ADR-105 separates job detail into Overview, Quote, Payments, Device & notes and History. The counter refreshes finance on foreground events and a 15-second visible-tab interval. A repair-scoped response generation prevents an earlier GET from overwriting an explicit save. Refresh preserves edited entries and displays stale-state feedback. The queue joins recent quote decisions to its selected branch, with a bounded eight-entry list. A response note is optional and belongs to the exact quote revision.

The post-login redirect checks access to intended platform or shop routes using the same identity and tenant rules as the admin panels. If a remembered page is unavailable to the account that just signed in, the account page presents permitted workspaces. Direct restricted visits still return 403 with recovery links.

# Repair Smart Security

- Resolve shop and branch access from server-verified staff memberships through the directory resolver. Authorize every route, sync command, export, file, settings write, and administrative action. Never trust a shop or branch ID from browser state as proof of access. Keep platform administration separate; the platform flag alone must not grant tenant data access.

- Keep the Filament platform and shop panels isolated. Platform access requires the platform-admin flag; shop panel access requires an enabled owner membership and the tenant in the URL. Front-desk staff use the counter, not owner administration. Filament authenticated and tenant middleware are persistent so Livewire requests re-check access.

- Provision shops atomically with their settings, first branch, default statuses, and audit event in one transaction. Suspend by disabling the shop directory flag, never by deleting tenant data; all access resolution filters disabled shops. Keep `shop_settings` and `repair_statuses` under forced shop RLS.

- Store only hashed invitation tokens. Show the copy-once URL to the authorized operator, never log it, and serve invitation pages with no-store and no-referrer headers. Redeem with a row lock, bind the target email to the existing authenticated identity or create the invited account, mark the invitation used only with the membership write, and fail closed for expired, revoked, used, wrong-identity, and suspended-shop cases.

- Store front-desk invitation branches in a shop-matching join table. Re-check active branches at redemption and again when enabling a grant. Treat the owner's selected branch set as the enabled set, disable rather than delete removed grants, and never allow the last active owner membership to be deactivated.

- Run authenticated owner-panel tenant requests inside `TenantContext` so branch/settings/status reads pass RLS. Keep inactive branch rows and grants for history, exclude inactive branches from access resolution, reject edits to inactive branches, and reject deactivating the only active branch while the shop is enabled.

- For shop logos, accept only decoded JPEG/PNG/WebP up to 2 MiB and 2,048 px, re-encode to a metadata-free WebP derivative at most 256 px and 32 KiB, and keep originals on the private temporary disk. Serve only the content-digested derivative on an enabled shop route with immutable caching and `nosniff`; preserve the previous branding if processing or storage fails.

- Store workflow labels as plain text and render them escaped in Blade and Filament. Keep status keys, order, and transitions application-controlled; require the full shop dictionary on save, increment the settings revision, and audit label/SMS changes.

- Store customer phones as validated E.164 strings, keep them nullable and non-unique, and never log raw contact values. Enforce device ownership with shop-matching composite keys and keep customers/devices under forced shop RLS.

- Keep repairs and status events under forced shop RLS. Enforce shop-matching branch/customer/device/status references, constrain a device to its selected customer, and treat status events as immutable with snapshotted public labels.

- Validate intake before persistence: active shop branch, exactly one existing-or-new customer/device shape, customer-scoped device ownership, bounded text, E.164 contact data, and a recipient whenever SMS is enabled. Validation is side-effect free; the persistence action owns the transaction.

- Persist intake in one tenant transaction with a branch row lock: allocate the per-branch display number, create/reuse customer and device, insert repair version 1, first status event, and audit together. A failure must roll back every new record and the counter increment.

- Change status only through the canonical server-side graph with a branch lock, repair lock, expected version, and single increment. Stale versions, same-status writes, invalid/terminal transitions, inactive branches, and inactive target statuses fail closed; the accepted event snapshots its public label and shares the transaction with audit.

- Authorize operational lookup by actor, shop, and active branch. Return only bounded ID/name/phone customer projections and capped repair projections; front-desk customer search is limited to customers with branch history. Ambiguous phone matches stay separate and require explicit selection.

- Keep the counter API under `/api/counter/v1` behind the session, CSRF, auth, request-ID, explicit JSON acceptance, same-origin, 8 KiB body-limit, and private no-store boundary. Reject cross-site, non-JSON, oversized, anonymous, and expired-session requests with the bounded JSON error envelope. Session scope returns only enabled memberships and authorized active branches resolved through `ShopAccessResolver`; the platform flag alone adds no shop access.

- Store counter operation receipts append-only with forced shop RLS, a shop-scoped operation UUID, and a canonical digest over the shop/branch/actor/type/command. Re-verify live branch access before returning a replay; reject a changed payload, actor, or branch as `OP_ID_REUSED` and preserve the original receipt.

- Reject client authority fields and unknown mutation fields at the command boundary. Normalize the documented intake shape before domain validation. Resolve the receipt before writes, run validation and the atomic repair action, and record the receipt in the same transaction. Return only the minimal receipt, never a full customer/repair payload.

- For status commands, resolve an exact receipt before loading current repair state, then enforce the expected version and transition graph under the shared branch/repair locks. Return `409 VERSION_CONFLICT` with only the current version/status details; keep out-of-scope repairs generic 404s.

- Append branch change rows in the same transaction as repair writes, under the branch lock, and keep them under forced shop RLS. Bootstrap with a branch lock so the cursor and working set are consistent. Bound delta pages and reset stale/future cursors instead of returning gaps. Do not log customer search text or full delta payloads.

- Keep detail/lookup/config projections minimal and branch-authorized. Return contact data only on authorized detail, cap lookup results, require an explicit lookup mode, and redact `q`/query/search terms from logged or reported URLs.

- Apply per-session/IP throttles to counter routes (lookup/session 60/min; reads/commands 120/min) and return `429 RATE_LIMITED` with `Retry-After`. Keep response budgets bounded and re-measure them when projections grow.
- Store tracking tokens as a unique SHA-256 digest plus an encrypted recoverable form under forced shop RLS. Enforce one current token per repair, resolve only current tokens by shop/digest, and never expose plaintext or digest in ordinary responses, audit summaries, or model serialization.

- Keep the public shop entry limited to enabled-shop name/branding and the sanitized logo derivative. Read settings inside `TenantContext`, revalidate the color, use same-origin assets, mark the page noindex, and return a generic 404 for suspended/unknown shops.

- Public tracking pages resolve only current tokens by shop/digest and project only public event labels/times plus shop branding. Return generic 404s for any token/shop failure, apply no-store/no-referrer/noindex/nosniff, render server-side without JavaScript, and throttle per IP+shop.

- Generate staff tracking links only for an authorized active branch/repair, reveal the current token only in that response, and build the URL from trusted `app.url` rather than request headers. Mark the response no-store/no-referrer/nosniff and never log/audit the token.

- Restrict rotation/revocation to owners, serialize them with a repair-row lock, and keep old token rows with rotated/revoked timestamps. Audit action names/actor only; never store the token, digest, or full URL in audit. Show a rotated URL once in the owner panel.

- Protect public pages with no-store/no-referrer/noindex/nosniff headers, per-IP+shop throttles, path redaction for tracking/invite tokens, plain-text escaped labels, and same-origin assets only. The content-digested logo keeps an immutable cache but refuses referrers and indexing.

- Keep counter startup scope in memory except for the selected shop slug/branch ID in per-user `sessionStorage`; never persist bootstrap, customer, repair, or token data there. Resolve stored scope against the fresh session, clear it on sign-out, ignore stale bootstrap responses, and escape server labels.

- Render the queue only from the current bootstrap working set, filter it locally, and reset the view on scope switches. Do not persist queue/customer data or send search terms to the server.

- Treat client intake validation as UX only; the server still enforces branch access, customer/device ownership, E.164 phone rules, SMS recipient requirements, and bounded fields. Disable repeated submits, use the session CSRF token, and keep drafts/commands in memory until the offline design.

- Load job detail through the authorized branch/repair route before each versioned change; do not trust queue versions. Show only the bounded staff projection, disable repeated status submits, and keep conflict/access explanations free of out-of-scope data. Trust the server's current transition graph and version.

- Fetch tracking links only on explicit staff action, keep them in controller memory, and clear them on back/scope switch/sign-out. Never persist a token in browser storage or the cached shell. Prefer clipboard copy, but always expose a manually copyable readonly URL when permission is denied or unsupported.

- Scope IndexedDB records by authenticated user, shop, and branch, and open only one namespace at a time. Do not store tracking tokens, passcodes, photos, or secrets in IndexedDB. Surface storage/quota failures without discarding the operator's form, and close the active storage scope on sign-out while retaining data for the later recovery rules.

- Treat the 24-hour offline lease as a device UI control, not server authorization. Persist a clock floor, fail closed on expiry or obvious rollback, and keep offline access read-only until durable command queues and sync exist. Do not delete queued records merely because a lease expired.

- Store offline intake as an immutable operation with a locally generated UUID and an optimistic summary. Do not show a final reference or tracking link until the server accepts it. Fall back to local storage only for retryable network/5xx failures; validation, authorization, conflict, and invariant errors must stay visible for correction.

- Persist status commands with their accepted base version, predecessor, and predicted version before sending. Never send a dependent status ahead of a pending intake or earlier status; mark conflicts/rejections so dependent work does not silently advance. The server remains the final transition/version authority.

- Allow one sync writer per scope using a Web Lock plus an expiring IndexedDB lease with a monotonic fence. Reject stale-fence acknowledgements, reset leftover syncing commands for safe idempotent replay, and use deterministic bounded backoff. Stop on auth expiry and preserve pending work.

- Commit receipts, accepted command state, and summaries in one transaction, and apply deltas with their cursor in one transaction. Never move a cursor backwards or overwrite a newer/pending projection with an older server row. On RESET_REQUIRED replace only authorized summaries and retain drafts and queued work.

- Persist conflict/rejection details and resolve them explicitly: never mutate a rejected operation's payload or attempt history. Close dependent commands for re-entry instead of replaying them blindly, and issue a new operation ID for every corrected/replacement action.

- Pause sync on session/scope loss and require the same user to reauthenticate before resuming. On identity switch, clear synchronized records while retaining pending/draft records in their original scoped namespace. Require explicit confirmation before discarding pending work, and mark revoked writes rejected rather than retrying.

- Keep SMS delivery records under forced shop RLS with encrypted, hidden recipient/payload fields. Enforce a shop-matching unique repair/event key, restrict due-work discovery to internal workers, and never add a public/counter outbox route. Back up the application key separately because delivery recovery depends on it.

- Keep SMS intent payloads to the template key, shop name, and trusted tracking URL; never include customer names, device details, complaints, or internal notes. Suppress rather than delete unsent rows, require an owner for repair-level opt-out, audit the change without phone/token values, and recheck consent/shop state immediately before provider I/O.

- Keep provider results bounded and sanitized: accepted requires a provider ID, failed/ambiguous carry short classifications, and provider payloads or raw recipient numbers never enter logs. Keep E.164 normalization outside provider adapters, and use the fake provider only in tests/local explicit-fake states.

- Discover due SMS work only through the internal server-side sweep and scoped worker jobs. Claim with a short-lived owner lease, reject live-lease duplicates, reclaim only expired leases, and fence result writes to the current owner. Never hold a database transaction open during provider I/O, and fail closed with an unconfigured provider until the real adapter is bound.

- Recheck shop, branch, consent, recipient, collection setting, and Ready status immediately before provider I/O; suppress with a bounded reason instead of sending when any check fails. Never blind-resend an ambiguous or abandoned message; require an owner decision to retry or close it, and keep provider payloads/recipient numbers out of operator output and logs.

- Use the provider's POST endpoint with Basic auth only; never put credentials in query strings or URLs. Require HTTPS, validate the sender, strip the E.164 plus only inside the adapter, and map provider responses to stable sanitized outcomes. Do not log or return provider response bodies, recipient numbers, or credentials.

- Reconcile delivery by authenticated provider lookup, not a public callback route. Apply only monotonic accepted → delivered/failed transitions, make delivered/failed terminal for automatic polling, and show only sanitized status/error summaries to owners.

- Keep the counter manifest, icons, and install guidance data-free. Do not place private/tenant content in static PWA resources, and do not serve static files from a path that shadows an app route.

- Generate the counter release descriptor from an explicit counter-only asset closure. Reject missing files, non-same-origin/traversal paths, non-counter imports, and Filament/admin assets; keep the descriptor free of tenant, staff, token, and credential data.

- Scope the counter service worker to `/counter`, cache only the generic shell and descriptor-verified immutable counter assets, and pass through API, guest tracking, auth/login, Filament/admin, manifest/icons, cross-origin, and non-GET requests. Never cache staff JSON, token pages, or admin responses.

- Persist the last counter session/scope in IndexedDB only for cold offline reopen; clear it on sign-out and on 401/419. The stored CSRF token is not a standalone credential, and the saved identity must only be used on a managed, locked device profile until the lease expires.

- Release discovery may read only the public build descriptor; keep it data-free, conditional, and separate from private API/session responses. Never switch the active cache on discovery alone.

- Stage updates only after explicit user action: save pending drafts, pause new claims, verify every staged asset by byte/digest, and switch the active pointer only after full verification. On failure keep the old pointer and never leave a partially verified release active.

- Require every known counter tab to positively acknowledge as idle before staging and before the pointer switch. Treat a busy/unresponsive tab as a deferral; a closed tab is removed via `tab-bye`. Keep IndexedDB migrations additive and forward-only, close stale connections on `versionchange`, and fail stale tabs closed with a reload instruction rather than allowing a downgrade or data deletion.

- Do not depend on Background Sync for pending work; use foreground startup/online/focus/manual triggers. If the service-worker caches are evicted, the readiness UI must fail closed (not claim offline-ready) until the cache is repaired, and reconnecting must recover through the authenticated same-origin path.

- Bind invitation redemption to the invited email: a signed-in user whose email does not match (case-insensitive) or who is disabled must be rejected before any account or membership is created, even when the invited email has no existing account. Show sign-out guidance rather than the create-account form.

- Redact free-form emails, international phone numbers, session/CSRF/OTP keys, tracking/invitation token paths, and search query terms from application logs, exception context, and audit summaries. Do not log free-form customer/device/complaint text; the redactor cannot safely infer arbitrary names.
- Do not add analytics, session replay, or error-reporting SDKs without a privacy review. Production reverse-proxy access logs must omit query strings and mask `/s/{shop}/t/*` and `/invite/*`; the application cannot rewrite upstream logs. Verify the host configuration in staging.
- Keep SMS recipient/payload encrypted in `sms_outbox`, jobs limited to UUID references, counter/tracking/invitation responses private/no-store, and the service worker cache limited to public assets. Treat IndexedDB as local staff data on a managed, locked device.

- On storage failure, never auto-discard local work. Show specific close-tabs/free-space/reload/unavailable guidance with a retry action, and warn that unavailable/corrupt browser storage may mean irrecoverable local loss. Only an explicit confirmed discard may remove pending work.
- Keep the consolidated authorization matrix (`AuthorizationMatrixTest`) current when adding routes, panels, commands, token types, or RLS tables. Every denied path must be checked for no business-table side effects, and SQL isolation must run as the restricted runtime role.
- Scope shop-owned tables, files, caches, and queued work. Exercise PostgreSQL row-level security with the actual non-owner runtime role in integration tests. Use separate privileges for migrations.
- Use HTTPS, secure session cookies, CSRF protection, audited staff access changes, and request rate limits. Fortify supplies session sign-in, five-per-minute login throttling, session regeneration, and same-origin intended redirects. Open staff registration is disabled. Disabled users are rejected at sign-in and logged out of existing sessions. Require renewed sign-in before replay if a session expires. Fail closed when shop or branch access has been revoked.
- Separate internal job references from high-entropy public tracking tokens. Limit the public payload to customer-safe status data. Keep tokens out of analytics and request logs where practical, use a restrictive referrer policy, and support token rotation. Use private, short-lived access for sensitive files when files are introduced.
- On authorized staff devices, keep only the offline data needed for intake and updates. Partition it by shop, branch, and staff user. Treat browser storage as sensitive and document screen-lock and shared-device practices. Clear synced local data at logout, and handle pending records through an explicit sync or recovery flow before handing the device to another user.
- Keep secrets and provider credentials server-side. Record consent and delivery results, redact phone numbers and tracking credentials in technical logs, and audit shop settings and repair changes. Audit rows store action, actor, target, changed field names, a safe summary, and the request ID, never raw customer values. Log redaction covers sensitive context keys, common phone/token patterns, and exception payloads.
- Create the first platform administrator only through the guarded `platform:create-admin` command. Do not seed a production password or commit one to the repository. Password reset uses the configured transactional mailer; local development uses the log driver.
- Back up PostgreSQL and test restoration before production. Use synthetic shop, customer, phone, and repair data in development and CI. Use the identities in [Staging fixtures](fixtures.md) and keep fixture secrets local.

## Optional device unlock details — owner amendment, 2026-11-16

ADR-098 supersedes the original blanket passcode exclusion only for this optional repair workflow. Require explicit customer agreement and live staff/shop/branch authorization for every save, reveal and clear. PINs preserve leading zeros; device passwords preserve whitespace; patterns store a validated ordered sequence of distinct dots. Never inherit access details when reusing a device for a new repair.

`repair_unlocks` has forced shop RLS, a composite repair/shop foreign key and an encrypted, serialization-hidden value. Lock branch then repair consistently with status changes. Ordinary detail exposes only method/expiry; explicit reveal is audited without values and served private/no-store behind JSON, Origin, session/CSRF and throttling. Redact unlock/PIN/pattern keys. Do not include values in intake commands, drafts, summaries, public tracking, SMS, telemetry or audit payloads.

The browser holds unsaved/revealed details only in the current editor, preserves them through ordinary rerenders, clears them on leaving the repair/scope, warns before tab reload/close and defers app updates while they are present. Capture requires a connection; if it fails after repair acceptance, keep the accepted repair and tell staff to check/add access details online. Do not silently queue credentials.

Delete on collection or explicit removal. Expired values cannot be revealed after 30 days; the daily `repairs:purge-unlocks` task deletes expired rows even for disabled shops. Backups can retain earlier encrypted rows until their separate retention expires: keep application-key custody separate, keep recovery delivery paused, and run the purge before reopening a restored service. See the backup/restore runbook. This is not a claim that deletion can erase an existing backup.

Public counter/PWA shell, manifest, worker and release-descriptor GET/HEAD routes are stateless (`routes/counter-public.php`, ADR-099). They contain no authenticated data and never initialize sessions or issue cookies. This prevents anonymous manifest-discovery loads from replacing staff session cookies. Global trusted-host/security checks and request IDs remain. Authenticated counter APIs stay in their existing session/CSRF/Origin/auth/throttled group; do not move customer data or mutation routes into the public file.

## Technician handoff amendment (ADR-100)

Technicians require an enabled membership and active branch grant on every server request, including labels, lookup, detail, status and unlock reveal. Their detail projection omits customer contacts and SMS preference; reference-only lookup omits customer/device IDs and rejects customer-name/phone search. Deny new intake before receipt replay, customer-directory reads, guest-link sharing, unlock saves/deletes and owner/platform panels. Existing agreed unlock values require the same explicit audited reveal as other authorized staff; never print them. Offline session validation recognizes the role without granting new capabilities, and queued writes retain existing live authorization/version fences.

The physical reference is a sequential identifier scoped by shop/branch, **not an access credential**. Label URLs require staff authentication and current branch authorization, carry private/no-store/no-referrer/noindex headers and are not precached. Print only shop/branch, reference, device/model code and received date. Keep customer names/phones, faults/condition notes, tracking bearer tokens and unlock details off the page and print spool. A handwritten tag follows the same rules. Customer claim codes and guest printed slips are separate deferred work.

Owner invitations cannot be used to demote an existing owner through the new staff role selector. Redemption locks the shop and membership and rejects any owner-to-staff replacement, preserving last-owner protection. Migration rollback refuses to remove the technician enum value while technician memberships/invitations remain; do not silently promote or delete those records.
## Installed navigation and mobile layout amendment (ADR-101)

Manifest navigation scope `/` keeps same-origin authentication/account pages inside the installed app. This grants no data access or root offline caching: the worker still controls `/counter`, handles only its data-free shell/allowlisted assets, and passes API/auth/admin/guest requests to the network. The manifest URL/id/start remain stable; shared head metadata includes no user/shop data, and its stateless route cannot issue cookies. Sensitive pages retain their existing session, CSRF, privacy and authorization middleware.

Accept the sign-in `return_to` hint only when its value is the exact string `/counter`, storing a server constant in the intended session. Ignore arbitrary URLs/paths and array values; keep the existing safe intended-redirect response. Mobile menu links derive from the authenticated shop role, with server policies still deciding access. Opening that menu flushes only the existing secret-free draft whitelist; detached events cannot write another view's draft. Do not clear storage or pending writes to refresh an installed app's metadata.

# AGENTS.md - Repair Smart

## Purpose of This File

This file is the persistent operating manual and handoff document for AI coding agents working on this project.

The project owner may switch between AI coding assistants, local tools, and fresh chat sessions. Therefore, no AI should assume conversation history is available.

Core rule: never rely on chat memory for project state. Record important decisions, progress, errors, fixes, experiments, and unfinished work in the repository.

## Project Mission

Help electronics repair shops check in devices through unreliable connections and let customers track progress through a secure link and SMS.

## Project Profile

- Project type: Web application
- Baseline stack: PHP / Laravel, PostgreSQL, Blade / Tailwind CSS, TypeScript / Vite PWA, Filament
- Generated: 2026-11-10

Update this section when the project direction or stack changes.

## Planned Features

- Multi-shop onboarding and branding
- Branch-scoped staff access
- Offline intake and status changes
- Guest live tracking
- Day-one SMS
- User-controlled PWA updates


## Expected Project Structure

- app/ for Laravel domain logic and policies
- resources/ for Blade and the PWA
- database/ for migrations and local/CI role setup
- scripts/ for repeatable local and CI setup
- tests/ for automated tests
- docs/ and logs/ for project memory


## Non-Negotiable Rules

- Read this file before changing code.
- Inspect the actual implementation before proposing or making changes.
- Do not assume current API, package, framework, platform, or provider behavior when the information may have changed.
- For version-sensitive behavior, verify against official documentation or primary sources.
- State when something is an inference rather than a confirmed fact.
- Do not silently replace real behavior with mock/sample data in user-facing flows.
- Mock data is allowed only when clearly isolated for tests, fixtures, or explicit demo states.
- Do not overwrite working implementation without understanding why it exists.
- Do not delete contextual docs, logs, failed attempts, or handoff notes just to make the repository cleaner.
- Treat PROJECT_BRIEF.md as the launch baseline. Read docs/future-optimization.md for deferred work.
- Derive tenant and branch access on the server
- Keep counter screens usable offline
- Preserve pending writes across reloads and upgrades
- Record scope changes in docs/decisions.md

## Mandatory First-Run Procedure

Before changing code, every AI must:

1. Read `AGENTS.md` completely or at least all sections relevant to the task.
2. Read `CLAUDE.md` when using Claude or Claude-compatible tooling.
3. Read `PROJECT_BRIEF.md`, the assigned task in `docs/phased-implementation-plan.md`, and the applicable section of `docs/technical-design.md`.
4. Inspect the current Git branch and working tree.
5. Inspect recent commits when the repository has Git history.
6. Read `logs/handoff.md`.
7. Read the latest entries in `logs/progress.md`.
8. Read `docs/decisions.md` if the task involves architecture or technology choices.
9. Read `logs/errors.md` if the task touches an area with known problems.
10. Inspect the actual current implementation before editing.
11. Verify current external documentation for APIs, packages, providers, or platform behavior that may have changed.

Never assume a file exists because an earlier AI said it existed. Check the repository.

## Choosing the Right Approach

AI defaults to the most common solution in its training data. The most common solution usually works, but it is often not the best fit for this project. "It technically works" is not the goal; "it works well for this project's real constraints" is.

### Project Constraints and Context

- Support 360px mobile screens
- Budget warm text-only actions in kilobytes
- Keep public tracking responses free of customer identifiers
- Send SMS only after server commit
- Scope local data by shop branch and staff session

Before implementing a non-trivial technical choice (API, algorithm, library, protocol, storage, or OS integration):

1. Re-read the constraints above and the purpose of the feature in `PROJECT_BRIEF.md`. Know *why* the feature exists, not only *what* was asked.
2. Consider more than the first familiar option. Ask: is there a newer, faster, less invasive, or hardware-accelerated alternative that fits these constraints?
3. Read the Remarks, warnings, and "recommended alternative" notes in the official docs, not only the function signature. Official docs often say when *not* to use an API.
4. Prefer the least invasive mechanism that meets the need: observe instead of intercept, read instead of write, async instead of blocking, scoped instead of global.
5. Match strength to purpose: use security-grade tools where security matters, and faster/lighter tools where it does not. Look for cheap pre-checks that skip expensive work entirely.
6. Consider hidden costs that do not show up in a quick test: latency, blocking/freezing behavior, resource use, failure modes, security exposure, and maintenance burden.
7. When real options exist, present them briefly as "use A when..., use B when..." with a recommendation for this project. Do not bury the choice in exhaustive detail.
8. Record the choice and the rejected alternatives in `docs/decisions.md`.

If the purpose or constraints are unclear and the choice materially changes the result, ask the owner instead of silently picking the generic default.

## Repository Documentation Structure

Maintain this structure as the project grows:

```text
docs/
  architecture.md
  technical-design.md
  toolchain.md
  local-development.md
  launch-boundaries.md
  fixtures.md
  external-inputs.md
  verification-and-release.md
  phased-implementation-plan.md
  decisions.md
  security.md
  testing.md
  troubleshooting.md
  known-issues.md
logs/
  progress.md
  errors.md
  experiments.md
  handoff.md
  pilot-feedback.md
reports/
  README.md
  browser/
  bandwidth/
  recovery/
```

Create missing files when needed. Do not create unnecessary documentation for trivial changes, but important work must be recorded.

## Progress Logging

After meaningful work, update `logs/progress.md`.

Each entry should answer:

- What was worked on?
- What changed?
- Why was it changed?
- What was verified?
- What remains unfinished?
- What should the next AI do?

Use concise entries, but include enough detail that a new AI can continue without repeating investigation.

## Error and Fix Logging

Record significant errors in `logs/errors.md`.

Include:

- Date
- Area
- Symptoms
- Environment
- Exact relevant error text
- Root cause
- Failed attempts
- Working fix
- Verification
- Related files
- Status: `OPEN` or `RESOLVED`

Do not mark a problem resolved until the fix has been tested.

## Decision Log

Record important architecture, dependency, platform, data-flow, persistence, and security decisions in `docs/decisions.md`.

Use this shape:

```markdown
## ADR-001 - Short decision title

### Decision
What was decided.

### Context
Why the decision was needed.

### Alternatives considered
- Option A
- Option B

### Why this was selected
Explain the tradeoff.

### Revisit when
What evidence would justify changing it.
```

Do not silently change major architecture. Document the change first or immediately after the change.

## Handoff Rules

Update `logs/handoff.md` at the end of major work sessions.

It should always show:

- Current branch
- Last verified build/test
- Current phase
- Working features
- In progress
- Broken or risky areas
- Last change
- Last test
- Known blockers
- Recommended next task
- Files most relevant to the next task

## Git Workflow

- Keep commits focused and descriptive.
- Do not commit dependencies, generated caches, local build output, logs from tools, archives, or large binary artifacts unless the project explicitly tracks them.
- Do not rewrite history or reset work unless the project owner explicitly asks.
- Do not revert unrelated dirty worktree changes.
- Run relevant verification before committing.
- Record the commit hash in `logs/handoff.md` after an important committed checkpoint.

## Verification Rules

- Run `npm run build` after TypeScript, routing, server, API, or bundling changes.
- Run `npm test` or the nearest available test command after logic changes.
- Run `npm run lint` when available after UI, API, or shared-library changes.
- Verify changed user flows in a browser at desktop and mobile widths.
- For data changes, verify the rendered UI uses the intended backend/source of truth.

Useful commands for this preset:

- `Planned after framework setup: composer install`
- `npm ci`
- `npm run dev`
- `npm run build`
- `php artisan test`

Replace placeholder commands with real project commands once the stack is initialized.

## Architecture Rules

- Keep UI components focused on rendering state and dispatching actions.
- Keep database/API access in server routes, loaders, actions, or service modules.
- Do not duplicate business rules across unrelated client components.
- Use shared schema/types for API contracts when the stack supports it.
- Document important data-flow decisions in `docs/architecture.md` or `docs/decisions.md`.

## Security Rules

- Never expose server-only credentials to client bundles.
- Validate and authorize all server route inputs.
- Keep redirects constrained to relative paths or approved hosts.
- Do not disable TLS verification.
- Rate-limit expensive public routes when the project exposes them.

## UI Rules

- Build the actual working product surface first, not a marketing landing page, unless the task is explicitly marketing.
- Keep workflows practical, clear, and efficient for repeated use.
- Use visible instructional text sparingly and only where it helps the user complete the task.
- Verify that UI text does not overflow at desktop and mobile widths.
- Keep accessibility, keyboard behavior, loading states, empty states, and error states in scope for user-facing work.

## When Fixing Bugs

Use this cycle:

```text
Observe -> Reproduce -> Capture evidence -> Identify root cause -> Make the smallest reasonable fix -> Test -> Record result
```

Do not rewrite an entire subsystem because of one error until the root cause is understood.

## Failed Approaches

When an approach fails, document it in `logs/experiments.md`, `logs/errors.md`, or `docs/decisions.md`.

Include:

- Why it was attempted
- What failed
- Evidence
- Why it was rejected
- When it should be reconsidered

## Session-End Procedure

At the end of meaningful work:

1. Verify the project state.
2. Run relevant tests/builds.
3. Update `logs/progress.md`.
4. Update `logs/errors.md` for new significant issues.
5. Update `docs/decisions.md` for architectural choices.
6. Update `logs/experiments.md` for benchmarks or experiments.
7. Update `logs/handoff.md` with the exact stopping point.
8. Commit when appropriate and allowed by the owner.

## Current Project Status

### Current Phase

Phase 00 through Phase 11 are complete locally. F09-01 through F09-07 are complete; F09-08 real staging/handset delivery is **blocked** by pending EXT-004/EXT-006/EXT-007/EXT-008, so the Phase 09 gate remains open. Phase 10 closed the PWA shell through foreground/mobile recovery; physical Android/iOS install and the real SMS handset remain launch checks. Phase 11 closed authorization, privacy/logging, race/rollback, device/data failures, accessibility, performance, deployment compatibility, and the full regression gate locally. Phase 12 has started: F12-01 recorded a managed Laravel/PaaS preference, but paid provisioning is not approved and custom PostgreSQL migrator/runtime role support is unproven, so F12-01 is **blocked**. F12-03 provider-agnostic deployment automation is complete and verified locally; F12-04/F12-05 now have executable preflight/monitoring, a recovery delivery pause, runbooks and a verified local synthetic restore; live staging evidence remains blocked on F12-01. Separately, the owner approved a post-launch Phase 17 device catalog/repair knowledge base; F17-01 foundation, F17-02 media/platform curation, F17-03 import/API, and F17-04 counter picker are complete, and F17-05 repair knowledge base is next. F01-06 GitHub Actions execution remains deferred because of the account billing issue (ADR-014). See [logs/handoff.md](logs/handoff.md) and [logs/errors.md](logs/errors.md) for the exact state.

### Working Features

- The 2026-11-21 install amendment (ADR-103) puts Install app in home/auth/counter headers with shared device-specific native guidance, click-only prompt/fallback, delegated rerender-safe controls and standalone hiding. Verified 149 frontend, 15 PHP / 147 assertions, full Chrome30/gated skip, WebKit9 existing plus corrected install case and final focused1/1; 48 actual-preview captures and 32 state measurements. See reports/browser/2026-11-21-install-header-and-guide.md and latest handoff. Customer status/history tracking is testable without login; accounts/finance/AI remain planned and preview SMS off. Physical installation/provider/production gates remain open; preserve preview data and all uncommitted work.

- The 2026-11-18 owner mobile amendment (ADR-101) compacts sign-in to a 28px brand/form gap, keeps same-origin sign-in/account/management inside installed navigation, and returns counter sign-in directly to the workspace. Manifest id/start/URL are stable; worker/cache remain counter-only and pending data unchanged. Mobile menu, draft flush, readable controls, safe areas, landscape and 200% wrapping are verified. Latest: 382 PHP / 6812 assertions, 144 frontend, full 29 Chrome / gated skip and 9 WebKit, final focused 3 Chrome / 2 WebKit, 44 live-preview layouts and a separate installed desktop Chrome fixture. Physical Android WebAPK refresh/keyboard remains a handset check. See reports/browser/2026-11-18-mobile-adaptation-and-installed-navigation.md and current handoff; preserve preview data and uncommitted work.

- The 2026-11-17 owner amendment (ADR-100) adds branch-granted Technician accounts, reference-entry workbench, private thermal/small/A4 device labels and a handwritten no-printer fallback; no customer contacts/intake/tracking sharing/unlock edits/admin for technicians. Device-step direct name/code search and optional model-code snapshots preserve old commands. Camon 17 is reviewed as CG6/CG6j; CJ6 is unverified. Slow initial catalog responses are version-fenced; ordinary picker/device layouts fit Chrome/WebKit phone/desktop. Verified 380 PHP / 6789 assertions, 143 frontend, 4 converter, 27 Chrome plus one gated skip, 7 WebKit; see reports/browser/2026-11-17-technician-handoff-and-model-codes.md and latest handoff. Physical printer/production gates remain open; preserve the uncommitted tree and isolated preview.

- The 2026-11-16 owner workflow amendment adds five-step intake/draft recovery, a separate existing-repair visit/status history, optional encrypted online PIN/pattern/password with no offline/public credentials, and stateless public PWA files to prevent WebKit session replacement. Normal home/sign-in/intake fit phone/desktop viewports with zoom fallback. See ADR-098/099 and reports/browser/2026-11-16-guided-intake-and-return-visits.md; production gates remain open.

- The 2026-11-14 visual redesign covers public/auth/tracking/counter and isolated Filament panels with a shared forest/ivory/lime identity, local fonts/SVG avatars, real working-set summaries and responsive workflows. See reports/browser/2026-11-14-visual-redesign.md and latest logs/handoff.md; all changes remain local/uncommitted.

- Project memory structure and AI operating instructions exist.
- The launch brief, technical design, phased plan, decisions, launch boundaries, fixture inventory, external-input register, verification ownership, reporting templates, pinned toolchain baseline, and local development setup exist.
- PHP 8.4.27, Composer 2.11.2, Node 24.22.2/npm 11.19.1, and PostgreSQL 18.6 are installed and verified locally.
- The Laravel 13.42.0 scaffold is installed and the Laravel CLI runs.
- The local environment uses PostgreSQL, database sessions/cache/queue, log mail, private local storage, and committed Composer/npm lockfiles.
- Separate migrator and runtime PostgreSQL roles are configured; runtime DML works and schema creation/alteration is denied.
- The public landing, public Tailwind/Vite bundle, and `/up` liveness route load from the compiled build; no third-party font assets are used.
- PHPUnit runs against the isolated `repair_smart_test` PostgreSQL database, Pint passes, and a database-down run fails instead of falling back to SQLite.
- `.github/workflows/ci.yml` implements the PHP/PostgreSQL and frontend jobs with pinned actions and synthetic credentials; the full sequence passes locally.
- A documented clean checkout installs, migrates, builds, tests, formats, and serves `/` and `/up` from a fresh worktree.
- The tenant directory uses UUIDv7 keys and shop-matching composite foreign keys; PostgreSQL rejects cross-shop memberships and branch grants.
- `App\Tenancy\TenantContext` sets a parameterized transaction-local `app.shop_id`, reuses one connection, rejects nested shop switching, and clears state and the setting on exit.
- `branches` has forced RLS with a fail-closed shop policy; the runtime role sees zero rows without context and cannot read or write another shop.
- `ShopAccessResolver`, `ShopPolicy`, and `BranchPolicy` resolve enabled memberships, owner branches, and front-desk grants without granting platform admins tenant access.
- Fortify session authentication provides sign-in, logout, password reset, throttling, session regeneration, disabled-user cleanup, and same-origin intended redirects. Open registration is disabled, and `platform:create-admin` bootstraps the first platform administrator without a seeded password.
- Reusable `TenantFixtures` cover Alpha/Beta shops, branches, owners, front desk, multi-shop, disabled membership, disabled grant, and inactive branch cases for HTTP and RLS tests.
- Audit events, request IDs, and log/exception redaction cover the Phase 02 security baseline; the Phase 02 gate passes.
- Filament 5.11.2 platform (`/platform`) and owner shop (`/shop/{slug}`) panels share Fortify auth, isolate platform and tenant access, and keep Filament assets out of the public/counter bundles.
- Platform `/platform/shops` provisions shops atomically with settings, a first branch, default statuses, and audit; suspend/reactivate retains all data. `shop_settings` and `repair_statuses` have forced shop RLS.
- One-time owner invitations use SHA-256 token digests, 48-hour expiry, copy-once platform URLs, email-bound redemption, row locking, no-store/no-referrer responses, and safe audit events.
- Owner staff management uses shop-scoped branch-grant invitations, immediate grant/membership deactivation, cross-shop rejection, audit events, and last-active-owner protection.
- Owner branch lifecycle, branding/sanitized logos, workflow labels/SMS preferences, and independent Alpha/Beta onboarding are complete and evidenced in the Phase 03 report.
- Customers and devices are tenant-scoped with Ghana-default E.164 normalization, nullable non-unique phones, composite ownership keys, and forced RLS.
- Repairs use per-branch display numbers, positive versions, shop-matching branch/customer/device/status keys, and immutable status events with public-label snapshots under forced RLS.
- Intake validation and `CreateRepair` enforce actor branch access, explicit new/existing selection, SMS recipient rules, and branch-locked atomic persistence.
- `ChangeRepairStatus` implements the canonical transition graph with version conflicts, branch/repair locks, label snapshots, and audit.
- `RepairLookup` provides owner/owner-branch customer search and capped repair projections; all cross-scope paths are denied. Phase 04 gate passes.
- `/api/counter/v1` is a versioned JSON boundary with request IDs, private no-store responses, explicit JSON acceptance, same-origin checks, an 8 KiB body cap, session/CSRF auth, and bounded error envelopes.
- `GET /session` returns staff identity, the session CSRF token, and enabled shops with authorized active branches; owners get all active branches, front desk gets enabled grants, and the platform flag alone adds no shop access.
- `counter_operations` stores append-only, shop-scoped receipts with canonical digests, exact replay, changed-scope rejection, forced RLS, and immutable model writes.
- The intake command route validates a bounded envelope, rejects authority fields, runs the shared atomic intake action, and records its minimal receipt in the same transaction.
- The status command route resolves exact replay before mutable state, uses the shared version-checked transition action, and returns typed `VERSION_CONFLICT` details.
- `repair_changes` and `branches.change_cursor` provide a gap-free branch feed; bootstrap snapshots and capped deltas include settings/lease metadata, collected removals, and `RESET_REQUIRED` cursor handling.
- Authorized detail, explicit-mode lookup, and config routes expose bounded staff projections under the same branch scope; lookup query terms are redacted from logs.
- Counter routes are throttled; the full authenticated HTTP contract, lost-response replay, response-size budgets, and documented error codes are covered by tests and the Phase 05 gate.
- Tracking tokens are 24-byte URL-safe values issued in the intake transaction, stored as a unique digest plus encrypted recoverable form under RLS, with shop-scoped resolution and safe audit.
- `/s/{shopSlug}` renders enabled-shop name/brand color/sanitized logo with same-origin CSS, noindex, and generic 404 for suspended/unknown shops.
- `/s/{shopSlug}/t/{token}` resolves current tokens and renders a server-side public timeline with immutable event labels/times, UTC/local timestamps, privacy headers, and throttling.
- The counter tracking-link route returns the current link only to authorized branch/repair scope, builds it from trusted `app.url`, and marks the response sensitive/no-store.
- Owners can rotate/revoke links from the shop panel; rotation retires the old token under a repair lock, leaves one current token, audits safely, and shows the replacement once.
- Public pages enforce privacy headers, throttles, token path redaction, same-origin assets, and escaped/no-JS rendering; privacy evidence is recorded.
- F06-07 verified the staff-to-guest handoff in headless Chrome at 360 px, including two status refreshes and private-field omission; the Phase 06 gate is complete.
- The counter has a public data-free shell at `/counter`, strict TypeScript, native view modules, a separate CSS bundle, and passing typecheck/unit/e2e/build checks; Filament stays out.
- Scoped startup loads session/bootstrap, renders loading/unauth/no-membership/ready/error states, keeps shop/branch in a persistent header, clears stale data on switches, and signs out to login.
- The repair queue renders bootstrap rows with staff labels, local search/status filtering, visible counts, distinct empty/filtered-empty states, and intake/detail entries.
- The intake form supports new/existing selection, inline validation/focus, duplicate-submit protection, command receipts, and a refreshed queue; Chrome evidence verifies a phone-less SMS-off intake.
- Job detail fetches the current version/latest public event, offers server-approved transitions, blocks duplicate submits, shows operator intent beside `VERSION_CONFLICT` server values, and verifies the public timeline handoff in Chrome.
- Accepted intake opens the new detail; staff can fetch, copy, or natively share the tracking link, with a manual-copy fallback when clipboard permission is denied. The token stays transient and is cleared on back/scope switch/sign-out.
- Committed Playwright flows exercise the compiled counter at 360x800 with a reset/seeded test database: owner intake/status/copy/guest tracking/logout, front-desk scope and Annex denial, keyboard order, long labels, and anonymous sign-in. The Phase 07 gate is complete locally.
- IndexedDB schema version 1 stores metadata, scopes, summaries, drafts, commands, receipts, and cursors; one user/shop/branch namespace is active at a time, intake drafts autosave, and storage/quota failures keep the form and online counter usable.
- The full bootstrap snapshot, 100-summary cap, cursor, clock floor, and 24-hour lease persist atomically; a valid lease opens a read-only offline queue, while expiry/rollback fails closed and retains queued records.
- Offline intake stores an immutable command and optimistic `LOCAL-...` summary in one transaction, survives reload, keeps pending rows across later bootstraps, and safely falls back only for retryable network/5xx failures.
- Status commands persist with base/predicted versions and predecessor links; online commands store receipts and acceptance, offline/blocked commands stay pending, and conflicts/rejections block only the affected repair.
- A single sync writer per scope drains ready commands under a Web Lock/IndexedDB lease with fenced acknowledgements, deterministic backoff, automatic reconnect triggers, and a manual Sync now action.
- Accepted commands commit receipts/state/summaries atomically; delta pages advance summaries and the cursor together with version protection, idempotent replay, and RESET_REQUIRED recovery that retains pending work.
- Conflicts/rejections persist with typed errors and appear in a queue Needs attention section; staff can use server state, retry from current detail, or correct a rejected intake with a new operation while preserving attempts.
- Auth loss pauses sync with a same-user sign-in path; identity switches clear synchronized records while retaining scoped pending work; discard requires confirmation; revoked writes become rejected issues.
- The Phase 08 gate covers pending/sending/synced/auth-paused/invalid/conflict states, unavailable/lost/replayed/retained/quota/reset/revocation paths, and foreground-only startup/online/focus/manual sync. Full offline navigation/installability remains Phase 10.
- `sms_outbox` is tenant-scoped with forced RLS, encrypted/hidden recipient and payload, a unique repair/event key, delivery/attempt/lease fields, partial due/expired-lease indexes, and internal-only due discovery.
- Intake and the first Ready transition write notification intents inside the repair transaction; ineligible collection messages are suppressed with a reason, and replay/second-Ready stays one event per type. Owners can turn off future repair SMS with an audited action, and disabling collection messaging suppresses queued ready rows.
- Deterministic intake/Ready templates contain only the shop name and trusted tracking URL. The typed provider contract distinguishes accepted, failed, and ambiguous outcomes, carries bounded provider IDs/errors, and has a deterministic test fake.
- `sms:dispatch-due` sweeps enabled shops every minute; jobs claim due rows with a 60-second owner/lease, send outside the lock, and record accepted/failed/ambiguous under a stale-owner fence. The unconfigured provider fails closed until F09-06.
- Retryable failures back off 1/5/30 minutes up to four attempts; provider Retry-After can lengthen a delay. Ambiguous/abandoned sends never auto-resend. Pre-I/O eligibility rechecks suppress stale consent/shop/branch/status, and owners can explicitly retry or close ambiguous deliveries from the Tracking links page.
- The Hubtel Business SMS adapter is config-bound (Basic auth, HTTPS, timeouts), maps documented provider statuses/HTTP errors into sanitized accepted/permanent/retryable/ambiguous outcomes, and supports message-status lookup. Incomplete config keeps the fail-closed provider.
- `sms:reconcile-delivery` polls accepted messages at most once per minute per shop, applies only monotonic accepted → delivered/failed transitions, keeps delivered/failed terminal, and exposes safe owner status. No SMS callback route is registered.
- F09-08 attempted the real staging/handset check; no Hubtel credentials/sender or approved handset/staging host exist, so no real message was sent. The Phase 09 gate is open and recorded in [docs/verification-and-release.md](docs/verification-and-release.md#phase-09-gate).
- The counter has a data-free `/counter`-scoped manifest, 192/512 normal and maskable icons, a 180 Apple touch icon, and install guidance that uses a deferred prompt only after click and falls back to Android/iOS instructions. Static PWA assets live under `/pwa/` to avoid route shadowing.
- `npm run build` generates `public/build/counter-release.json` with a deterministic release ID, shell/API metadata, counter-only asset URLs, encoded bytes, and SHA-256 digests. Missing/disallowed/admin assets fail the build.
- `/counter/sw.js` is a counter-scoped production worker that caches the shell, release descriptor, and descriptor-verified assets only; API, guest token, auth, admin, manifest/icons, cross-origin, and non-GET traffic pass through. A `RETRY_CACHE` message supports readiness retries.
- A shell status strip shows offline preparation/readiness/retry/storage warnings. The last session/scope persists in IndexedDB for cold offline reopen; sign-out clears it and 401 clears the session.
- `/counter/release.json` supports ETag/Last-Modified/304. The counter checks it at startup/foreground with a 30-minute cooldown and shows one dismissible update banner without switching the active cache.
- An accepted update saves an open draft, pauses new sync claims, stages only missing/changed assets with byte/SHA-256 verification, switches `/counter/active-release.json` atomically, and reloads. Failures keep the old pointer/build and resume sync. Per-release shell caches isolate old/new shells.
- Every known counter tab must acknowledge as idle before staging and before the pointer switch; busy/unresponsive tabs defer the update, closed tabs do not. Activation broadcasts to other tabs, which reload onto the same release. Old shells/assets are retained and the pointer records the previous release.
- IndexedDB is at version 2; migrations are additive, preserve queued commands, and stale connections fail closed with `SCHEMA_OUTDATED` and reload guidance.
- F10-08 measured cold core shell assets at 32,128 B gzip, warm static assets at 0 B, intake at 425 B gzip, status at 309 B gzip, guest tracking HTML at 1,168 B gzip, conditional checks at 304/0 B, and an accepted update at only new assets. Production must enable compression and immutable `/build/assets/*` caching. Evidence is in [reports/bandwidth/2026-11-11-2ed27c-bandwidth.md](reports/bandwidth/2026-11-11-2ed27c-bandwidth.md).
- F10-09 verified foreground-only recovery without Background Sync, cache-eviction fail-closed/recovery, and installed-like offline reopen in Chrome Pixel 7 and WebKit iPhone 13 emulation. The Phase 10 gate is complete locally; physical device/install checks and the real SMS handset remain launch gates. Evidence is in [reports/browser/2026-11-11-d24abea-connectivity-recovery.md](reports/browser/2026-11-11-d24abea-connectivity-recovery.md).
- F11-01 added the consolidated counter/panel/token/SQL authorization matrix, per-actor panel tests, no-side-effect snapshots, and restricted-role RLS isolation. It fixed an invitation gap where a signed-in wrong user could create an invited account when the email had no existing user. Evidence is in [reports/security/2026-11-11-813996f-authorization-matrix.md](reports/security/2026-11-11-813996f-authorization-matrix.md).
- F11-02 strengthened redaction for free-form emails, international phones, session/CSRF/OTP values, token paths, and search terms; verified encrypted SMS/outbox and UUID-only job payloads, private/no-store responses, no analytics, no SMS callback route, and the external access-log requirement. Evidence is in [reports/security/2026-11-11-62edd0a-privacy-logging.md](reports/security/2026-11-11-62edd0a-privacy-logging.md).
- F11-03 added deterministic two-connection contention tests for duplicate receipts, display-number allocation, same-repair versions, worker claims, token rotation, and forced repair rollback. Evidence is in [reports/recovery/2026-11-11-dfc07d7-race-failure.md](reports/recovery/2026-11-11-dfc07d7-race-failure.md).
- F11-04 added actionable storage failure/retry states, explicit data-loss wording, tab-close and discard browser flows, and E2E-only login/counter rate-limit overrides. Evidence is in [reports/recovery/2026-11-11-5f4a77d-device-data-failure.md](reports/recovery/2026-11-11-5f4a77d-device-data-failure.md).
- F11-05 added accessibility/zoom smoke coverage, fixed muted-text contrast to AA, and verified 44 px targets, keyboard/focus order, roles/names, and 200% zoom at 360 px. Evidence is in [reports/browser/2026-11-11-5f4a77d-accessibility.md](reports/browser/2026-11-11-5f4a77d-accessibility.md).
- F11-06 added the 30-session benchmark, switched bootstrap to a shared branch lock, added the lookup index, and measured bootstrap p95 down from ~1.2 s to ~0.74 s. Evidence is in [reports/performance/2026-11-11-6366bbe-data-queue.md](reports/performance/2026-11-11-6366bbe-data-queue.md).
- F11-07 added frozen v1 command replay, verified the additive lookup-index migration with a seeded repair, and consolidated update/worker/asset compatibility evidence. IndexedDB remains forward-only; a rollback needs a v2-compatible bundle or data discard. Evidence is in [reports/recovery/2026-11-11-bdce71b-deployment-compatibility.md](reports/recovery/2026-11-11-bdce71b-deployment-compatibility.md).
- F11-08 ran the full regression (328 PHP tests / 3040 assertions, 112 unit, 18 Chrome E2E, bandwidth, WebKit, build) and closed the Phase 11 gate locally. Launch is not approved; real SMS, CI, physical devices, staging/proxy/load, backups, and policy gates remain open. Evidence is in [reports/release/2026-11-11-a9b06f2-regression-gate.md](reports/release/2026-11-11-a9b06f2-regression-gate.md).
- F12-01 recorded a managed Laravel/PaaS target, the hard custom PostgreSQL migrator/runtime role gate, candidate categories, cost/retention/restore expectations, and owners in [docs/deployment-target.md](docs/deployment-target.md). Paid provisioning is not approved, so F12-01 is blocked. No provider account or paid resource was created.
- F12-03 added provider-agnostic build/migrate/publish/rollback/smoke scripts, a release manifest, and the [deployment runbook](docs/deployment-runbook.md). Two clean builds of the same commit, a live deploy, and a rollback were verified locally. Evidence is in [reports/release/2026-11-11-6b45a02-deployment-automation.md](reports/release/2026-11-11-6b45a02-deployment-automation.md).
- F17-01 added the optional global device catalog foundation: entries, image/license metadata, nullable `devices.catalog_device_id`, models, and a compatibility test. Free-text device snapshots remain authoritative. No third-party data or images were ingested. See [docs/device-catalog.md](docs/device-catalog.md) and ADR-090.
- F17-02 added the catalog image pipeline and platform curation: sanitized WebP derivatives, private originals/board media, license/attribution metadata, takedown, platform-admin policies/preview, and platform resources for entries and images.
- F17-03 added a draft-only JSON/CSV catalog importer and a bounded authenticated catalog endpoint for staff, plus a public product-image route.
- F17-04 added the optional counter catalog picker, local search/image preview, additive IndexedDB v3 cache, optional catalog link on new-device commands, and frozen-v1 digest compatibility. No repair KB or production catalog data yet.

### In Progress

- F12-04/F12-05: local ops preflight/health/heartbeats, delivery recovery pause, monitoring/restore runbooks and synthetic isolated restore are verified. Real operator alerts, approved-host restore and staging evidence remain blocked on F12-01 and external inputs. See docs/production-readiness.md.
- Phase 17 F17-05 repair knowledge base. A 1,103-entry phone-focused bundle is available in database/catalog/phone-focus and reviewed in the isolated preview (ADR-096/097): 1,092 requested-brand phone identifiers plus eight laptops and three Google phones. Bounded full-catalog search/paging and offline saved-page filtering work; actual pilot coverage, full specifications, optional photo licensing and a richer permissioned feed remain open. Photos no longer block sourced text publication. See docs/catalog-sources.md and latest logs/handoff.md.

### Not Yet Implemented

- Staging/production provisioning, physical Android/iOS install/home-screen checks, old-release cache cleanup, real handset SMS evidence, CI execution, production launch gates, repair KB, shop-private KB, and parts inventory.
- F01-06 GitHub Actions execution and job inspection remain a launch gate deferred under ADR-014.

### Known Risks

- GitHub Actions cannot start any workflow due to the account billing issue; CI evidence is unavailable until it is resolved.
- The GitHub CLI token lacks the `workflow` scope and was exposed during troubleshooting; refresh/revoke it.
- External API, framework, package, or platform behavior may change over time.
- Windows tooling is documented but unverified.
- PHP 8.4 leaves active support on 2026-12-31; Node 24 is Maintenance LTS. Revisit before those support windows become a constraint.
- Owner policy and external inputs remain open for SMS consent/retention, production hosting, SMS sender approval, incident ownership, and pilot participants. See [docs/launch-boundaries.md](docs/launch-boundaries.md) and [docs/external-inputs.md](docs/external-inputs.md).
- The host `/tmp` quota is tight; use the home-cache temp paths in [docs/local-development.md](docs/local-development.md).
- Missing verification commands can cause agents to assume success without evidence.
- Sparse handoff notes can make future sessions repeat work.

## Definition of Done

A feature is complete only when:

- Implementation exists.
- The chosen approach fits the documented project constraints, not only the most common approach, and meaningful tradeoffs are recorded.
- Relevant tests exist or testing is explicitly documented as not practical.
- Build/check commands pass where available.
- The real user-facing or developer-facing path is verified.
- Errors are handled.
- Important limitations are documented.
- Progress is logged.
- Handoff state is updated.

## Fast Start for a New AI Chat

```text
1. Read AGENTS.md.
2. Read CLAUDE.md if using Claude.
3. Read PROJECT_BRIEF.md.
4. Read logs/handoff.md.
5. Read latest logs/progress.md entries.
6. Inspect git status and recent commits.
7. Inspect relevant source files.
8. Make the requested change.
9. Test it.
10. Log the result.
11. Update handoff.md.
```

## Golden Rules

1. Read before editing.
2. Verify assumptions against current official sources.
3. Choose the best-fit approach for this project, not the most common one.
4. Do not trust chat history to preserve project state.
5. Write important knowledge into the repository.
6. Log errors and their real fixes.
7. Record failed approaches.
8. Use small, understandable changes.
9. Test the real affected path.
10. Do not silently change architecture.
11. Protect secrets, user data, and local machine state.
12. Leave the project ready for another AI to continue.

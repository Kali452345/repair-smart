# Repair Smart Launch Acceptance Checks

The [phased implementation plan](phased-implementation-plan.md) adds task-level checks, phase gates and handoff requirements. Use these acceptance checks to review the combined release. The day-one scope, pilot defaults, and owner inputs are in [Launch boundaries](launch-boundaries.md). Use the synthetic identities in [Staging fixtures](fixtures.md) for tenant and branch checks.

The canonical command registry and evidence ownership are frozen in [Verification and release ownership](verification-and-release.md). Record verified command results in `logs/progress.md` and link detailed browser, bandwidth, and recovery evidence from `reports/`. The same sequence is implemented in [.github/workflows/ci.yml](../.github/workflows/ci.yml); GitHub Actions is currently blocked by an account billing issue.

## Test runner baseline (F01-05)

The counter front-end has separate checks: `npm run typecheck` (strict TypeScript), `npm run test:unit` (Vitest view/state/queue/intake/detail/link, IndexedDB/lease/identity, command dependency, sync-runner, receipt completion, delta reconciliation, conflict resolution, auth pause, discard, and offline-state logic with jsdom/fake-indexeddb), `npm run test:e2e` (4 committed Playwright flows through `scripts/run-e2e.sh` against the isolated test database at 360x800 in Chrome), and `npm run build`. The PHP suite includes `SmsOutboxSchemaTest` for encrypted delivery content, tenant RLS, unique event keys, due discovery/indexes, cross-shop rejection, and repair/outbox rollback, plus `SmsIntentTest` for transactional intake/ready intents, safe payloads, replay/second-Ready idempotency, collection suppression, owner opt-out, shop-toggle suppression, rollback, and the owner panel action, `SmsTemplateProviderTest` for deterministic templates, provider result classification, E.164 boundaries, and the fake provider, and `SmsDispatchTest` for scheduled discovery, duplicate-job claims, abandoned-lease ambiguity, stale-owner fencing, accepted/failed/ambiguous recording, lost-dispatch recovery, the dispatch command, and fail-closed provider behavior, `SmsRetryTest` for backoff/attempt caps, provider Retry-After, lost-response safety, pre-I/O eligibility suppression, repair validity through failure, and owner reconciliation/UI, `HubtelSmsProviderTest` for request shape/basic auth, success, documented status mapping, retryable/ambiguous transport outcomes, status lookup, config binding, and sanitized errors, and `SmsDeliveryReconciliationTest` for delivered/failed transitions, duplicate/delayed status safety, poll windows, cross-shop polling, the command, no callback route, and owner status display. `CounterShellTest` and `tests/js/install.test.ts` cover the counter manifest, icon dimensions, shell links, deferred prompt, standalone/appinstalled hiding, and no-prompt fallback. `tests/js/release-descriptor.test.ts` covers the build-time counter release descriptor, recursive assets, sizes/digests, determinism, changed builds, and rejection of missing/disallowed/admin assets. Authenticated multi-shop/branch switching, queue/filter/empty states, intake success/validation, detail/status/conflict behavior, link copy/native-share/fallback behavior, keyboard focus order, long labels, branch denial, logout, IndexedDB scope isolation, draft recovery, bootstrap/lease persistence, read-only offline fallback, offline pending intake, storage reload, durable status receipts, command dependency ordering, single-writer leases/fencing, retry/backoff, lost-response replay, automatic reconnect sync, atomic delta/cursor updates, version protection, reset retention, explicit conflict resolution, rejected-intake correction, auth pause, identity-switch cleanup, cross-user isolation, explicit discard, revoked-write rejection, pending/sending/synced/auth/invalid/conflict states, and foreground-only online/focus/manual triggers are covered by controller tests and the compiled-build browser suite. The PHP suite remains the backend source of truth. The Phase 09 real staging/handset delivery is blocked by pending EXT-004/EXT-006/EXT-007/EXT-008 and must pass before launch; automated outbox checks do not replace it. The local host is memory-constrained; the E2E suite uses IPv4 loopback, generous timeouts, and an anonymous warm-up first.

The application tests run against a dedicated PostgreSQL database, `repair_smart_test`, not SQLite. The database uses the same migrator/runtime role shape as local development:

- `repair_smart_migrator` owns the test schema and runs migrations.
- `repair_smart_runtime` is the test application role.
- `tests/TestCase.php` forces `DB_CONNECTION=pgsql`, the test host/port, and `DB_DATABASE=repair_smart_test`, so an exported development database name cannot redirect tests.
- `tests/Feature/PostgresConnectionTest.php` asserts the PostgreSQL driver, test database name, a successful query, and PostgreSQL 18.6.
- `tests/Feature/BranchRowLevelSecurityTest.php` asserts forced branch RLS, the runtime role's lack of ownership and `BYPASSRLS`, empty or missing context, alternate-shop reads, and cross-shop inserts and updates.
- `tests/Feature/ShopAccessTest.php` covers owner and front-desk directory resolution, branch-scoped policies, disabled membership, user, shop, grant, and branch cases, and platform-admin denial without membership.
- `tests/Feature/AuthenticationTest.php` covers sign-in, session regeneration, throttling, logout invalidation, disabled-user session cleanup, same-origin intended redirects, registration denial, password-reset mail, and password reset with a token.
- `tests/Feature/PlatformAdminCommandTest.php` covers the prompted and generated first-admin bootstrap, the existing-admin guard, and duplicate-email refusal.
- `tests/Support/TenantFixtures.php` builds the Alpha/Beta baseline and negative cases with a random per-run password. `tests/Feature/TenantFixtureTest.php` applies that set to HTTP sign-in, shop policies, and direct RLS checks.
- `tests/Feature/AuditLoggerTest.php` covers successful and denied privileged actions, safe field names, request IDs, summary redaction, and cross-shop branch rejection.
- `tests/Feature/RequestIdAndRedactionTest.php` covers request-ID propagation, error responses, log context/message redaction, and safe exception payloads.
- `tests/Feature/FilamentPanelAccessTest.php` covers platform-admin panel access, owner shop-panel access, cross-shop tenant denial, front-desk denial, owner/platform separation, guest login redirects, and account-page panel links.
- `tests/Feature/ShopProvisioningTest.php` covers atomic shop creation, settings/status/RLS creation, independent shops, duplicate slugs, forced rollback, suspend/reactivate access, audit events, management pages, and the Filament create action.
- `tests/Feature/InvitationTest.php` covers token digests, 48-hour expiry, GET preview safety, new-owner redemption, existing-user login binding, wrong identity, expiry, revocation, suspension, one-time reuse, copy-once UI, no-store/no-referrer headers, and safe audit metadata.
- `tests/Feature/StaffManagementTest.php` covers front-desk invitation grants, Main-only access, immediate grant revocation, membership deactivation, cross-shop service and database rejection, deactivated-branch redemption rejection, owner-panel staff pages, the invite action, and last-owner protection.
- `tests/Feature/BranchLifecycleTest.php` covers owner create/rename/deactivate/reactivate, duplicate active names, last-active-branch protection with platform suspension exception, immediate staff access loss, retained grant history, stale inactive-branch writes/selections, owner-panel pages, and the Filament create action under panel tenant context.
- `tests/Feature/BrandingTest.php` covers name/color revisions, PNG/JPEG/WebP derivatives, public digest serving, wrong-shop/wrong-digest/suspended denial, old-derivative cleanup, SVG/disguised/corrupt/oversized rejection, storage-failure preservation, and the owner settings page/action.
- `tests/Feature/WorkflowSettingsTest.php` covers label/SMS updates, revision and audit, Alpha/Beta isolation, stable-key/full-dictionary validation, escaped script text, and the owner workflow page/save action.
- `tests/Feature/CustomerDeviceTest.php` covers Ghana E.164 normalization, invalid phone rejection, shared phone values, device ownership/lock state, cross-shop device rejection, tenant RLS, and the database E.164 check.
- `tests/Feature/RepairSchemaTest.php` covers display references and branch counters, duplicate branch display numbers, duplicate event versions, cross-shop repair references, device/customer ownership, and repair/event RLS.
- `tests/Feature/IntakeValidationTest.php` covers valid new and existing selections, no-phone intakes, SMS recipient requirements, wrong customer/device pairs, cross-shop customer/branch selection, disjoint shapes, and oversized fields.
- `tests/Feature/RepairIntakeTest.php` covers atomic new customer/device/repair/event/audit creation, distinct branch references, existing record reuse, no-phone intake, and rollback of new records and the display counter on failure.
- `tests/Feature/RepairStatusTransitionTest.php` table-tests every allowed transition, invalid pairs, same-status and terminal rejection, stale-version conflict, single version increment, event snapshots, and unchanged state on failure.
- `tests/Feature/RepairLookupTest.php` covers owner vs branch-scoped staff search, customer/repair projections, ambiguous shared phones, cross-branch denial, existing-customer branch access, capped results, and short-term rejection.
- `tests/Feature/CounterApiMiddlewareTest.php` covers JSON acceptance, anonymous/expired sessions, cross-origin and fetch-site rejection, unsafe origin/content-type requirements, 8 KiB body rejection, authenticated controller reachability, request IDs, and private no-store error headers.
- `tests/Feature/CounterSessionScopeTest.php` covers Main-only, multi-shop, owner, platform-admin, disabled membership/grant/inactive-branch, private headers, CSRF token, and deterministic shop/branch ordering.
- `tests/Feature/OperationReceiptTest.php` covers canonical key ordering/list order, exact replay, changed payload/actor/branch rejection, shop-scoped uniqueness, receipt immutability, tenant RLS, and live-authorization rechecks.
- `tests/Feature/CounterIntakeCommandTest.php` covers minimal receipt responses, atomic repair/event/customer/device/receipt creation, exact replay, failed-then-corrected transactions, changed-payload `409 OP_ID_REUSED`, authority/unknown-field rejection, invalid JSON, cross-shop/branch denial, suspended shops, and the status-command placeholder.
- `tests/Feature/CounterStatusCommandTest.php` covers status receipts/version increments, exact status replay, replay after later changes, stale-version `409 VERSION_CONFLICT` details, same-expected-version success/conflict, changed-payload rejection, invalid transitions/statuses, missing versions, and cross-branch denial.
- `tests/Feature/CounterBootstrapDeltaTest.php` covers authorized bootstrap snapshots, recent working sets, bootstrap-plus-delta exactly-once coverage, 50-item paging with `has_more`, cursor floor/watermark resets, malformed cursors, contiguous branch sequences, collected removals, and branch/shop/suspension scope.
- `tests/Feature/CounterDetailLookupConfigTest.php` covers bounded detail projections, cross-branch/shop/unknown denial, explicit customer/repair lookup, front-desk branch history constraints, invalid mode/term rejection, config revision/brand/status/transition output, and exact response fields.
- `tests/Feature/CounterHttpContractTest.php` covers authenticated full-flow requests, lost-response intake/status replay, database counts, per-route response-size budgets, synthetic `419` mapping, and lookup `429` with `Retry-After`.
- `tests/Feature/TrackingTokenTest.php` covers URL-safe token formation, digest lookup, encrypted storage, shop scoping, failed/rolled-back intake, duplicate-current rejection, audit/receipt omission, and model serialization.
- `tests/Feature/PublicShopEntryTest.php` covers Alpha/Beta brand separation, color/logo updates, noindex, same-origin derivative rendering, and generic 404 for unknown/suspended shops.
- `tests/Feature/PublicTrackingTest.php` covers public-only field projection, protective headers, refresh-visible status changes, UTC/local timestamps, escaped labels, token/shop failures, and per-IP+shop throttling.
- `tests/Feature/CounterTrackingLinkTest.php` covers authorized link contents, trusted-origin/host-spoof resistance, wrong branch/shop/unauthenticated/suspended failures, sensitive headers, public link usability, and token-free audit.
- `tests/Feature/TrackingTokenRotationTest.php` covers owner rotation/revocation, old/new link resolution, single-current-token state, idempotent revocation, front-desk denial, database uniqueness, token-free audit, and owner-panel actions.
- Public privacy coverage spans `PublicShopEntryTest`, `PublicTrackingTest`, `CounterTrackingLinkTest`, `RequestIdAndRedactionTest`, and `BrandingTest`: headers, throttles, same-origin assets, token path redaction, and no-script rendering.
- The public landing and `/up` have feature coverage in `tests/Feature/ExampleTest.php`.

Create or refresh the test database and run the checks:

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
. /home/ubuntu/.config/repair-smart/migrator-db.env
set +a

./scripts/setup-test-database.sh
composer test
composer lint
```

`npm run build` is required after public asset changes and before browser acceptance runs. The landing page remains PHP-testable without a build.

Planned TypeScript and browser commands are introduced with the counter entry in F07-01: `npm run typecheck`, `npm run test:unit`, and `npm run test:e2e`. They are not configured yet.

If PostgreSQL is unavailable, the run must fail with a connection error rather than falling back to SQLite. A stopped cluster or unreachable test database is the failure check for this task.

Run tenant isolation checks on PostgreSQL with the runtime database role. Use the expected fixtures in [Staging fixtures](fixtures.md).

| Area | Test and expected result |
|---|---|
| Core workflow | At 360 px, create an intake, update its status, and open its link in a private browser session. The branded page shows the current public timeline. |
| Tenant and branch boundaries | Set up two shops with different logos and two branches in one shop. Try cross-shop reads and writes through direct URLs, API requests, the sync queue, public tokens, and file references. Try branch-restricted actions with an unauthorized staff account. Each request is denied and data stays isolated. |
| Offline intake | Sign in, complete initial setup, disconnect, create a job and update it, then close and reopen the app. Both changes remain pending. Restore a usable connection and verify the operations reach the server in order. |
| Replay and conflict | Interrupt the response after a successful commit and retry. The retry yields the same repair and one SMS event. Update an existing job on two devices and confirm that a stale status change requires explicit resolution. |
| Session and device boundary | Expire the staff session and resume after the same authorized user signs in. Confirm that another user cannot see or replay that queue. Remove branch membership and verify the server rejects pending writes for that branch. |
| SMS | Verify intake link delivery and the collection-ready message using the selected provider and test recipients. Simulate a timeout and a provider failure. Retrying a sync command produces one outbox record and delivery status is visible. |
| Bandwidth | Measure a first visit and a warm reopen separately. Initial core shell assets stay within 200 KB encoded bodies. With the cache intact, warm open transfers zero unchanged static asset bytes. Measure encoded request and response bodies against the proposed 10 KB budget for each ordinary text-only job action or tracking refresh. Record initial sync, headers, updates, and media separately. |
| Update | With an unsynced intake, detect a new release and dismiss the prompt. The old build keeps working. Accept the prompt, check that unchanged assets are reused, reload into the new build, and sync the original intake once. Exercise interrupted downloads and two open tabs. |
| Browser coverage | Check the supported Android and iOS browsers on real devices. Disable or simulate lack of Background Sync and verify the app resumes syncing when open again. Confirm cache loss prompts a connected setup. |

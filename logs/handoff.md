# Repair Smart Handoff

## Current phase

**Phase 00 through Phase 11 are complete locally. F09-01 through F09-07 are complete; F09-08 real staging delivery is blocked, so the Phase 09 gate remains open. Phase 11 is complete locally; launch is not approved. F12-01 is blocked on owner vendor/cost approval and PostgreSQL role-capability proof. F12-03 provider-agnostic deployment automation is complete locally. The owner also approved a post-launch Phase 17 device catalog/repair KB; F17-01 foundation, F17-02 media/curation, F17-03 import/API, and F17-04 counter picker are complete.** **Next task: F17-05 repair knowledge base after the owner supplies the first 20–50 device list and photos/permissions; F12-04/F12-05 runbooks remain provider-agnostic and blocked on F12-01 for live evidence.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F17-05 in the [phased plan](../docs/phased-implementation-plan.md#f17-05-add-the-repair-knowledge-base).
2. Read [Device catalog and repair knowledge base](../docs/device-catalog.md), [ADR-090](../docs/decisions.md#adr-090---optional-curated-device-catalog-and-private-repair-knowledge-base), and the deployment runbook.
3. Read [Deployment runbook](../docs/deployment-runbook.md), [Deployment target](../docs/deployment-target.md), [ADR-088](../docs/decisions.md#adr-088---managed-paas-preference-with-a-custom-postgresql-role-gate), [ADR-089](../docs/decisions.md#adr-089---immutable-release-artifacts-with-asset-first-descriptor-last-deployment), [External inputs](../docs/external-inputs.md), and the Phase 12 gate in [Verification and release](../docs/verification-and-release.md#phase-12-gate-in-progress).
4. Inspect `resources/counter/catalog.ts`, `resources/counter/views/intake.ts`, `resources/counter/app.ts`, `resources/counter/storage.ts`, `app/Repairs/IntakeValidator.php`, `app/Counter/CounterCommandValidator.php`, `tests/js/catalog.test.ts`, `tests/Feature/CounterCatalogCommandTest.php`, `tests/e2e/counter-flow.spec.ts`, and `reports/browser/2026-11-11-f17-04-catalog-picker.md`.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `8370421` (`Add optional counter catalog picker`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: clean after the F17-04 commit/push.

## Phase 04 result

Added:

- `customers` and `devices` with UUIDs, shop keys, bounded fields, nullable non-unique E.164 phone, lock state, shop-matching ownership, and forced RLS.
- `App\Customers\PhoneNormalizer` using `giggsey/libphonenumber-for-php-lite` 9.0.43 with default region `GH`.
- `branches.next_display_number` and `branches.change_cursor`.
- `repairs` with per-branch display numbers, positive versions, status keys, complaint/condition bounds, SMS preference/recipient snapshot, and shop-matching branch/customer/device/status references.
- `repair_status_events` with immutable versioned history, public-label snapshots, actor, and server time.
- Forced repair/event RLS plus a status backfill for existing shops.
- `IntakeValidator`/`ValidatedIntake` with actor branch access, explicit existing-or-new customer/device selection, ownership checks, bounded text, E.164 phones, and SMS recipient rules.
- `CreateRepair` with one tenant transaction, branch lock, display allocation, customer/device create-or-reuse, repair version 1, Received event, and audit.
- `RepairStatusTransitions` and `ChangeRepairStatus` with branch/repair locks, expected-version conflict, single increment, label snapshot, event, and audit.
- `RepairLookup` with owner/owner-branch customer search, capped repair projections, normalized phone search, and cross-scope denial.
- `RepairAtomicityTest` and `RepairConcurrencyTest` for history snapshots, failed writes, end-to-end scope, and branch-lock serialization.
- `/api/counter/v1` session and command routes with the `counter` middleware group, private headers, JSON-only errors, and a temporary `501` command placeholder.
- Private session scope with owner/front-desk branch resolution, deterministic ordering, CSRF token, and platform separation.
- Append-only `counter_operations` receipts with canonical shop/branch/actor/type/command digests, exact replay, changed-scope rejection, forced RLS, and immutable model writes.
- The bounded intake command route with authority-field rejection, contract-shape normalization, atomic repair/receipt writes, and minimal receipt responses.
- Versioned status commands with receipt-first replay, shared transition/audit logic, and typed `VERSION_CONFLICT` details.
- A gap-free branch change feed with consistent bootstrap snapshots, 50-item deltas, collected removals, settings/lease metadata, and cursor resets.
- Authorized repair detail, explicit customer/repair lookup, and config snapshots with query-term redaction.
- Per-route rate limits, synthetic 419 coverage, 429 + `Retry-After`, full authenticated flow, lost-response replay, and response-size budgets.
- Transactional tracking-token issuance with digest lookup, encrypted recovery, one-current-token enforcement, and safe audit/receipt omission.
- Public branded shop entry with validated color, sanitized logo, same-origin CSS, noindex, and generic not-found handling.
- Token-resolved public timeline with immutable public labels/times, UTC/local timestamps, privacy headers, no-JS rendering, and per-IP+shop throttling.
- Authorized tracking-link sharing with trusted-origin URL generation, sensitive headers, and token-free audit.
- Owner-only rotation/revocation under a repair lock, with single-current-token enforcement, safe audit, and owner-panel actions.
- Public privacy headers, per-shop throttles, token path redaction, same-origin assets, and privacy evidence.
- Staff-to-guest Chrome handoff at 360 px: staff login -> intake -> tracking link -> two status refreshes, with no private fields in the guest DOM.
- A public data-free `/counter` shell with strict TypeScript, a separate CSS bundle, Vitest/Playwright checks, and no Filament references.
- Scoped startup with session/bootstrap, persistent shop/branch header, selection, retry, no-membership, and sign-out; Chrome evidence at 360x800.
- A scoped repair queue with staff labels, local search/status filtering, distinct empty states, and placeholder intake/detail actions; Chrome evidence at 360x800.

Verification:

| Command | Result |
|---|---|
| `php artisan test --filter='RepairAtomicityTest\|RepairConcurrencyTest'` | 4 tests, 22 assertions passed |
| Public privacy focused suite | All passed |
| `composer test` | 235 tests, 1830 assertions passed |
| Guest Chrome handoff | 360x800 screenshots and DOM before/after two status changes |
| Counter front-end checks | typecheck, 14 Vitest, 1 Playwright, build passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |
| `php artisan migrate --database=pgsql_migration` | Nothing to migrate |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |

Behavior proven:

- All 18 allowed transitions increment once and snapshot the target public label.
- Invalid/same/terminal/stale writes leave status, version, history, and audit unchanged.
- Later label edits do not rewrite historical event text.
- Failed history writes roll back status/version/audit.
- Intake, transition, and lookup work end to end; cross-branch/shop access is denied.
- One branch-locked connection blocks a second (`55P03`) and the second reads the committed counter afterward.
- Phase 04 gate is complete locally; CI remains deferred under ADR-014.

## F12-01 status (blocked)

- Owner selected a managed Laravel/PaaS target on 2026-11-11.
- Paid provisioning is **not approved**; no provider account, domain, or paid resource was created.
- The target must support a separate migrator role and a non-owner runtime role with forced RLS. A managed database with only fixed read-only/read-write users is not approved without proof.
- Pending: vendor/plan/monthly cost approval, role-capability confirmation, EXT-001/EXT-002 domains, EXT-003/EXT-004 hosting, EXT-012/EXT-013 backups/restore ownership, EXT-014 incident owner.
- Full requirements/candidates/checklist: [docs/deployment-target.md](../docs/deployment-target.md).
- ADR-088 records the preference and the gate.

## F12-03 result

Provider-agnostic deployment automation is implemented and verified locally:

- `scripts/build-release.sh` builds from `git archive` and lockfiles.
- `scripts/migrate-release.sh` runs migrations through the migrator connection with a role-separation guard.
- `scripts/publish-release.sh` verifies assets before copying the counter descriptor, switches `current` atomically, restarts workers, and smoke tests.
- `scripts/rollback-release.sh` switches back without reversing migrations.
- `docs/deployment-runbook.md` documents the release model, supervision, rollback, retention, and provider mapping.
- Evidence: `reports/release/2026-11-11-6b45a02-deployment-automation.md`.
- No host was provisioned; staging evidence remains F12-02/F12-08.

## F12-04/F12-05 requirements

- F12-04: observe scheduler heartbeat, queue lag, oldest pending/ambiguous SMS, auth failures, server errors, storage and backup age; define a test alert and operator ownership.
- F12-05: define PostgreSQL/object/key backup and isolated restore steps, outbound SMS disabled, reconciliation, and under-four-hour recovery evidence.
- Keep both provider-agnostic until F12-01 is approved; document what requires a live host.
- Do not provision or claim staging evidence.

## F17-01 result

- Added global `device_catalog_entries` and `catalog_images` tables plus nullable `devices.catalog_device_id`.
- Models: `DeviceCatalogEntry`, `CatalogImage`; `Device::catalogDevice()`.
- Free-text device snapshots remain authoritative; catalog edits/retirement/deletion do not rewrite or delete devices.
- Added `DeviceCatalogFoundationTest` (2 tests, 10 assertions).
- Added `docs/device-catalog.md`, ADR-090, and Phase 17 to the plan.
- No images, specs, board files, or parts data were ingested.

## F17-02 result

- `CatalogImageProcessor` validates JPEG/PNG/WebP up to 5 MiB/3,000 px, strips metadata by re-encoding, stores a private original plus 640/128 WebP derivatives, and keeps board media private.
- Platform resources: `/platform/device-catalog` and `/platform/catalog-images`; publish requires a source and active image; retire keeps the entry; delete removes files and nulls device links.
- Platform-admin policies and `/catalog-images/{image}/preview` with `private, no-store`.
- Takedown deletes all files and keeps the metadata row for audit.
- Tests: `CatalogImageProcessorTest` (5), `CatalogPanelAccessTest` (4), including a Livewire create flow.
- A synthetic demo entry/image exists in the preview DB only; no production data.

## F17-03 result

- `catalog:import` accepts a directory with `catalog.json`, a JSON file, or CSV; imports drafts only; `--dry-run` and `--update-drafts` are supported.
- Rejects remote images, path traversal, invalid types, missing sources, oversized/invalid images, duplicate slugs, and duplicate digests.
- `GET /api/counter/v1/catalog` is available to authorized staff with at least one enabled shop/branch scope; published-only, bounded limit, search/type filters, product image URL, no board media.
- `/catalog-images/{id}` serves public product images with immutable caching; board images remain platform-admin previews.
- Tests: `CatalogImportCommandTest` (4), `CounterCatalogApiTest` (4), plus the earlier catalog suites; 19 catalog tests / 103 assertions.
- No production catalog data or counter picker yet.

## F17-04 result

- Optional catalog search/picker on intake; local filtering, product image preview, selected-device card, manual clear.
- IndexedDB v3 additive `catalog` store with a 24-hour text/spec cache; no image blobs.
- Offline cached catalog works without the API; empty/error catalogs fall back to free text.
- Selecting a published entry prefills type/brand/model and sends `catalog_device_id`; manual edits clear it.
- Frozen v1 command shape/digest remains `a6d4ab47...` when no catalog is selected.
- Draft/retired catalog IDs are rejected; the selected device stores the optional FK.
- Tests: `catalog.test.ts` (3), picker/startup tests, storage v3 cache, `CounterCatalogCommandTest` (3), seeded-catalog E2E at 360 px.
- Evidence: `reports/browser/2026-11-11-f17-04-catalog-picker.md`.

## F17-05 requirements

- Add global KB articles linked to catalog entries, common faults, part numbers, and private board media.
- Platform-admin curation; authorized staff read; board media private/no-store.
- Keep KB content out of bootstrap, public tracking, and PWA cache.
- Defer shop-private KB to F17-06 with separate RLS tables.
- Test publish/read authorization, private media, and public-surface omission.

## Deferred CI gate

GitHub Actions still cannot start any workflow. Runs end in `startup_failure` with zero jobs because of the owner's GitHub billing issue. The workflow, pins, and local equivalents are committed and must be run and inspected before staging or launch. Do not describe CI as green. See [logs/errors.md](errors.md).

## Completed features

- Laravel 13.42.0 scaffold with Composer and npm lockfiles.
- Two-role PostgreSQL local/test databases; runtime DML allowed, schema changes denied.
- Public landing, public Vite bundle, `/up` liveness.
- PHPUnit on isolated PostgreSQL; Pint; Composer test/lint scripts.
- CI workflow ready with synthetic credentials and dependency caches.
- Documented clean-checkout setup verified from a fresh worktree.
- Tenant directory, context, and forced branch/settings/status RLS.
- Directory resolution, owner/front-desk policies, and platform-admin separation.
- Fortify authentication, password reset, throttling, disabled-user handling, same-origin redirects, and guarded first-admin bootstrap.
- Alpha/Beta fixtures and phase-gate evidence.
- Audit events, request IDs, and sensitive-data redaction.
- Filament platform/shop panels, provisioning/lifecycle, owner invitations, staff grants, branch lifecycle, branding/logos, and workflow/SMS settings.
- Independent two-shop onboarding verification.
- Customers/devices, Ghana E.164 normalization, repairs, immutable events, validated atomic intake, versioned transitions, branch-scoped lookup, and Phase 04 verification.
- The `/api/counter/v1` route group with session/CSRF auth, JSON/origin/body guards, request IDs, private no-store headers, bounded errors, and deterministic session scope.
- Append-only counter operation receipts with canonical command digests, exact replay, changed-scope rejection, forced RLS, and immutable writes.
- Provider-agnostic immutable build, separate migrations, asset-first/descriptor-last publish, atomic release switch, worker restart, smoke test, and code-only rollback.
- Optional global device catalog foundation with license/attribution image metadata, nullable device link, and text-snapshot compatibility test.
- Catalog image pipeline and platform-admin curation with sanitized WebP derivatives, private originals/board media, takedown, public-safe preview, and platform policies.
- Draft-only JSON/CSV catalog importer and authenticated, published-only catalog endpoint with public product images.
- Optional counter catalog picker with local search/image preview, additive IndexedDB v3 cache, optional catalog link, and frozen-v1 digest compatibility.

## In progress

- F12-04/F12-05 monitoring and backup/restore runbooks (provider-agnostic; live staging evidence blocked on F12-01).
- Phase 17 F17-05 repair knowledge base after the owner supplies the first 20–50 device list and photos/permissions.

## Blocked

- F12-01 deployment target: owner vendor/plan/monthly cost approval and custom PostgreSQL role-capability proof. See [docs/deployment-target.md](../docs/deployment-target.md) and ADR-088.
- F09-08 real staging/handset SMS: EXT-004/EXT-006/EXT-007/EXT-008.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- `audit_events` is not RLS-protected yet because it includes platform events with no shop and a platform context is not implemented. Scope audit reads explicitly when adding platform views.
- Log redaction is key/pattern based. Do not place free-form customer names, complaint text, or other PII in log messages or audit summaries. The counter API must not log search terms or request bodies.
- Request ID middleware is now shared by the web/panel middleware and the `/api/counter/v1` group. Future route groups must add it explicitly.
- The directory tables (`shops`, `shop_memberships`, `membership_branch_grants`, `shop_invitations`, `shop_invitation_branches`) are intentionally outside RLS. Access must use explicit user, shop, active-state, and grant predicates.
- Repairs/events/customers/devices/settings/statuses/branches have forced RLS; all reads/writes need `TenantContext`.
- Owner-panel requests run inside a request-length tenant transaction. Keep an eye on long-running Livewire pages and future uploads.
- `CreateRepair` locks the branch row; `ChangeRepairStatus` locks branch then repair. Keep that order for new write paths to avoid deadlocks.
- `RepairLookup` returns at most 20 rows and requires 2-100 character terms; keep the API aligned.
- Database failures inside command transactions map to the generic `500 SERVER_ERROR`; keep the response bounded and retry with a new operation ID after correction.
- Status replay is resolved before mutable repair checks; preserve that order when adding change-sequence writes.
- `repair_changes` stores projection snapshots; do not recompute old deltas from mutable repairs.
- Bootstrap locks the branch row briefly; keep the snapshot bounded and avoid adding heavy work inside that lock.
- Lookup controllers do not log query terms; the shared redactor also strips `q`/query/search parameters from logged URLs.
- Phase 05 gate evidence is recorded in [reports/api/2026-11-10-055d9d0-counter-http-contract.md](../reports/api/2026-11-10-055d9d0-counter-http-contract.md).
- Tracking tokens are issued for new intakes only; historical local repairs are not backfilled.
- The token ciphertext depends on APP_KEY; key rotation must be planned before production link recovery matters.
- GitHub Actions remains deferred; the 210-test local suite is the current evidence.
- The feed retains 500 changes; clients older than the floor must rebuild via bootstrap.
- `GET /session` scope is resolved per membership and may perform several tenant transactions; cache or batch only with an explicit design.
- The session payload is intentionally scope-only; do not add customer/repair data.
- `counter_operations` is shop-scoped on `(shop_id, op_id)`; a branch change is rejected as `OP_ID_REUSED`, not treated as a new operation.
- Receipt result and digest use canonicalized key order; compare arrays with canonicalization, not raw input order.
- Counter exception responses use the shared error envelope; keep new domain errors mapped to bounded JSON.
- Front-desk customer search is limited to customers with history in the requested branch; existing-customer selection has the same rule.
- Branch grants to deactivated branches remain rows but are ignored by access resolution; do not delete them.
- Public logo files are content-digested and cached immutably. Replacing a logo deletes the old derivative after commit.
- Password reset is not separately rate-limited yet; sign-in throttling is in place.
- Session secure-cookie detection depends on `APP_ENV=production` or an explicit `SESSION_SECURE_COOKIE`.
- External inputs remain open. See [docs/external-inputs.md](../docs/external-inputs.md).
- Windows tooling remains unverified.
- PHP 8.4 leaves active support on 2026-12-31; security support continues to 2028-12-31.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- PostgreSQL does not auto-start after reboot on this host; start the cluster manually.
- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. It was not activated during F00-03.
- The host `/tmp` quota is tight; use the documented home-cache temp paths.
- The local runtime password was rotated after an accidental session-log exposure; see [logs/errors.md](errors.md).
- Tests assume the isolated test database has already been migrated by `scripts/setup-test-database.sh`; they use transactions for data isolation, not `migrate:fresh` on the runtime role.

## Last change

2026-11-11: added the optional counter catalog picker, IndexedDB v3 cache, optional command link, and frozen-v1 compatibility tests.

## Last test

- `composer test`: 350 tests, 3161 assertions passed.
- `composer lint`: passed.
- `npm run typecheck`: passed.
- `npm run test:unit`: 118 tests passed.
- `npm run build`: passed; counter release `sha256-97d22f5...`, JS 121.15 kB / 27.12 kB gzip.
- `npm run test:e2e`: 19 passed, 1 skipped (gated bandwidth harness), including the catalog picker at 360 px.
- Catalog suites: 22 tests (foundation/image/panel/import/API/command) plus JS/startup/storage coverage.
- Preview panel check: catalog/image pages loaded; image preview returned `image/webp` with `no-store, private`.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- **SMS staging inputs.** EXT-004/EXT-006/EXT-007/EXT-008 are pending; F09-08 real delivery and the Phase 09 gate remain open.
- **Physical device checks.** Android Chrome/iOS Safari installation, home-screen launch, OS backgrounding, and the real handset SMS run remain launch checks; Chrome Pixel 7 and WebKit iPhone emulation are the current evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.
- External policy inputs remain open for SMS consent/retention, hosting, sender approval, incident ownership, and pilot participants.

## Recommended next action

1. Get the owner's first 20–50 device list and photo/permission plan.
2. Build F17-05 global repair KB with private board media.
3. Then F17-06 shop-private KB only if approved.
4. Keep F12-04/F12-05 runbooks provider-agnostic; do not provision while F12-01 is blocked.
5. Do not scrape or ingest copyrighted images/schematics.

## Files most relevant to the next action

- `docs/device-catalog.md`, `docs/phased-implementation-plan.md` Phase 17
- `resources/counter/catalog.ts`, `views/intake.ts`, `app.ts`, `storage.ts`, `api.ts`, `types.ts`
- `app/Counter/CounterCommandValidator.php`, `app/Repairs/IntakeValidator.php`, `CreateRepair.php`
- `tests/js/catalog.test.ts`, `startup.test.ts`, `storage.test.ts`
- `tests/Feature/CounterCatalogCommandTest.php`, `tests/e2e/counter-flow.spec.ts`
- `tests/e2e/seed.php`
- `reports/browser/2026-11-11-f17-04-catalog-picker.md`
- `docs/device-catalog.md`, `docs/technical-design.md` sections 7/8, `docs/testing.md`, ADR-090
- `logs/errors.md`, `logs/progress.md`, `logs/handoff.md`

## Checkpoints

- `8370421` F17-04 counter catalog picker
- `bb6165c` F17-03 catalog import and staff API
- `83f8267` F17-02 catalog media and platform curation
- `786c5b6` F17-01 optional device catalog foundation
- `e00ff54` F12-03 deployment automation, current-release guard, and rollback verification
- `c7acbc5` F12-01 deployment target record (blocked)
- `3ef5acc` F11-08 Phase 11 regression gate
- `3c838ce` F11-07 deployment compatibility
- `e2ed746` F11-06 performance benchmark and tuning
- `e1e20e3` F11-04/F11-05 storage recovery and accessibility
- `908f510` F11-03 race and transaction failure tests
- `c90e179` F11-02 privacy and logging review
- `73500ac` F11-01 authorization matrix and invitation identity binding
- `6d94163` F10-09 foreground recovery and mobile offline verification
- `64e7e7c` F10-08 bandwidth harness and report
- `820b26b` F10-07 multi-tab coordination and IndexedDB migrations
- `10cf16c` F10-06 counter update staging/activation
- `6fa750e` F10-05 counter release discovery and update prompt
- `b9dc762` F10-03/F10-04 counter worker cache and offline readiness
- `49f434e` F10-02 counter release descriptor
- `7d4fe60` F10-01 counter manifest and install guidance
- `397f225` F09-08 blocked SMS staging gate
- `90745ca` F09-07 delivery reconciliation
- `0634318` F09-06 Hubtel Business SMS adapter
- `2e496f6` F09-05 SMS retries and ambiguous recovery
- `bedb69c` F09-04 scheduled SMS dispatch and claiming
- `25a5698` F09-03 SMS templates and provider contract
- `27f24d3` F09-02 notification intent insertion
- `c99ee5a` F09-01 tenant-scoped SMS outbox schema
- `ccd1bc2` F08-09 offline state gate
- `9b2034f` F08-08 auth pause and identity recovery
- `6209aa3` F08-07 conflict and rejection resolution
- `f8fc815` F08-06 receipt/delta reconciliation
- `c65ddd4` F08-05 single-writer sync runner
- `749f761` F08-04 durable dependent status queue
- `c8ca713` F08-03 atomic offline intake
- `0fe346b` F08-02 bootstrap/lease persistence
- `7486352` F08-01 versioned IndexedDB storage
- `a63b0db` F07-07 mobile/keyboard verification and Phase 07 gate
- `1c14399` generated E2E fixture passwords
- `0f39434` F07-06 tracking link copy/share
- `be05d80` F07-05 job detail and status changes
- `1a6e139` F07-04 counter intake form
- F07-03 repair queue commit (`e0cc366`)
- F07-02 scoped startup commit (`73cfef1`)
- F07-01 counter entry commit (`c09d3de`)
- F06-07 handoff evidence commit (`2a818e6`)
- F06-06 public privacy commit (`dca14e1`)
- F06-05 rotation/revocation commit (`ebc71b2`)
- F06-04 tracking-link commit (`4fedde6`)
- F06-03 public timeline commit (`cbdbaab`)
- F06-02 branded shop entry commit (`57a2e63`)
- F06-01 tracking token commit (`a586eb1`)
- F05-08 HTTP contract commit (`6e69d07`)
- F05-07 detail/lookup/config commit (`055d9d0`)
- F05-06 bootstrap/delta commit (`f4828db`)
- F05-05 status command commit (`a3160ac`)
- F05-04 intake command commit (`04bc61d`)
- F05-03 operation receipts commit (`9c4e360`)
- F05-02 counter session scope commit (`2eba97c`)
- F05-01 counter API guard rails commit (`20cd9d5`)
- `a411a05` Phase 04 atomicity/history/concurrency verification
- Phase 04 commit chain: `762350d`, `ca1a8b0`, `52a8cba`, `69504a6`, `fa89e44`, `f4bc4e5`
- `bb59b69` Phase 03 onboarding evidence and gate
- `e0494f8` Phase 03 independent onboarding verification
- `4de898e` F03-07 owner workflow labels and SMS preference
- `a22d92c` F03-06 owner branding and sanitized logo derivatives
- `18a2401` F03-05 owner branch lifecycle and panel tenant context
- `a98d80c` F03-04 staff grants checkpoint
- `3f625ea` F03-04 owner staff grants and last-owner protection
- `66f8338` F03-03 invitation checkpoint
- `e58c1b5` F03-03 one-time shop owner invitations
- `afbe226` F03-02 provisioning checkpoint
- `746a51f` F03-02 atomic shop provisioning and lifecycle actions
- `807c061` F03-01 Filament panel checkpoint
- `2d7b8ea` F03-01 isolated Filament platform and shop panels
- `d77cddc` F02-07 and Phase 02 gate checkpoint
- `10b0eee` F02-07 audit events, request IDs, and log redaction
- `70ec367` F02-06 fixture checkpoint
- `84b6a30` F02-06 reusable Alpha and Beta tenant fixtures
- `86c6e49` F02-05 authentication checkpoint
- `d71755f` F02-05 Fortify session authentication and first-admin bootstrap
- `462c8b1` F02-04 access resolution checkpoint
- `64c3aa5` F02-04 shop access resolution and branch policies
- `c3af308` F02-03 branch RLS checkpoint
- `b387838` F02-03 forced branch RLS
- `04f076c` F02-02 tenant context checkpoint
- `6ffdb5e` F02-02 transaction-scoped tenant context
- `85421b2` F02-01 tenant directory checkpoint
- `c3554ed` F02-01 tenant directory schema and isolation constraints
- `eb16387` F01-07 verification and CI deferral
- `0299abd` F01-07 runtime role fix in example environment
- `f67335c` F01-07 clean-checkout setup order fix
- `c5a9109` F01-07 documented local setup
- `834cfaa` F01-06 CI blocker and local evidence
- `28af57a` F01-06 CI workflow implementation
- `92a0357` F01-05 PostgreSQL tests and Pint checks
- `c48e189` F01-04 public landing and Vite build
- `1334fae` F01-03 PostgreSQL migrator and runtime roles
- `8665bab` F01-02 repeatable environment and lockfiles
- `1c3b259` F01-01 Laravel application scaffold
- `363ed45` F00-06 verification and release ownership
- `995c213` F00-05 staging fixtures and external inputs
- `e1fcdf7` F00-04 launch boundaries and pilot defaults
- `d2dfb65` F00-03 local development prerequisites
- `fa6f436` F00-01/F00-02 documentation and toolchain-pin checkpoint
- `7746662` planning HEAD before F00-01/F00-02
- `61c2575` detailed planning checkpoint
- `c86c6dc` original scaffold checkpoint

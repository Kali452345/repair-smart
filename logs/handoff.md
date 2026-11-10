# Repair Smart Handoff

## Current phase

**Phase 00 through Phase 04 are complete. F05-01 through F05-05 are complete.** The counter API is guarded, session scope is deterministic, receipts provide replay resolution, intake is atomic, and status commands use versioned transitions with typed conflicts. **Next task: F05-06 Add consistent bootstrap and scoped deltas.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F05-06 in the [phased plan](../docs/phased-implementation-plan.md#f05-06-add-consistent-bootstrap-and-scoped-deltas).
2. Read [Counter API contract](../docs/technical-design.md#7-counter-api-contract) and [Counter UI and offline persistence](../docs/technical-design.md#8-counter-ui-and-offline-persistence).
3. Read [ADR-038](../docs/decisions.md#adr-038---versioned-counter-status-commands-and-conflict-details) and the cursor/bootstrap/delta rules in the technical design.
4. Inspect `app/Counter/CounterCommandHandler.php`, `app/Models/Branch.php`, `app/Models/Repair.php`, `app/Repairs/`, `routes/counter.php`, and `tests/Feature/CounterStatusCommandTest.php`.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: F05-05 status command commit
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the Phase 04 checkpoint after commit/push.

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

Verification:

| Command | Result |
|---|---|
| `php artisan test --filter='RepairAtomicityTest\|RepairConcurrencyTest'` | 4 tests, 22 assertions passed |
| `php artisan test --filter=CounterStatusCommandTest` | 8 tests, 69 assertions passed |
| `composer test` | 196 tests, 1263 assertions passed |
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

## F05-06 requirements

- Add a per-branch transactional change index and cursor checks.
- Return a consistent bootstrap snapshot with user/shop/branch IDs, branch name, settings revision, branding/status dictionary, allowed transitions, latest cursor, recent working set, server time, and lease expiry.
- Return capped delta pages (50), next cursor, has-more flag, settings revision, and lease renewal.
- Emit removals for archived/collected records.
- Reuse `branches.change_cursor`; branch writers must advance it under the same branch lock as repair writes.
- Prove writes during bootstrap appear once through bootstrap plus deltas, concurrent writes do not create cursor gaps, a 51-item test spans pages, and an old cursor returns `409 RESET_REQUIRED`.
- Keep query logging free of customer search text.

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

## In progress

- F05-06 per-branch change cursor, consistent bootstrap, capped delta pages, removals, settings revision, and lease metadata.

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
- `branches.change_cursor` exists but no change index or delta route exists yet; F05-06 owns it.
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

2026-11-10: wired versioned status commands through the shared transition action with receipt-first replay, typed `VERSION_CONFLICT` details, and atomic event/audit/receipt writes.

## Last test

- `composer test`: 196 tests, 1263 assertions passed.
- `composer lint`: passed.
- `npm run build`: passed.
- F05-05 focused suite: 8 tests, 69 assertions passed.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.
- External policy inputs remain open for SMS consent/retention, hosting, sender approval, incident ownership, and pilot participants.

## Recommended next action

1. Add a per-branch change index with a transactional cursor and capped delta pages.
2. Add a consistent bootstrap snapshot and `409 RESET_REQUIRED` for old/invalid cursors.
3. Emit removals for archived/collected records and include settings revision/lease metadata.
4. Prove bootstrap-plus-delta exactly-once visibility, no cursor gaps, 51-item paging, and cursor reset.
5. Run `composer test`, `composer lint`, and `npm run build`; record results.
6. Continue with F05-07 detail/lookup/config routes.

## Files most relevant to the next action

- `docs/technical-design.md` section 7
- `routes/counter.php`
- `app/Http/Controllers/Counter/`
- `app/Counter/CounterCommandHandler.php`, `CounterCommandValidator.php`, `OperationReceipts.php`
- `app/Models/Branch.php`, `Repair.php`, `RepairStatus.php`, `ShopSettings.php`
- `app/Repairs/CreateRepair.php`, `ChangeRepairStatus.php`, `RepairLookup.php`
- `routes/counter.php`, `database/migrations/`
- `app/Tenancy/ShopAccessResolver.php`, `TenantContext.php`
- `bootstrap/app.php`
- `tests/Feature/CounterApiMiddlewareTest.php`
- `app/Repairs/IntakeValidator.php`, `CreateRepair.php`, `ChangeRepairStatus.php`, `RepairLookup.php`
- `app/Tenancy/TenantContext.php`, `ShopAccessResolver.php`
- `app/Http/Middleware/AssignRequestId.php`
- `tests/Support/TenantFixtures.php`
- `tests/Feature/CounterStatusCommandTest.php`, `CounterIntakeCommandTest.php`, `RepairAtomicityTest.php`, `RepairConcurrencyTest.php`
- `docs/decisions.md` ADR-016, ADR-020, ADR-025, ADR-030 through ADR-038
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

- F05-05 status command commit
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

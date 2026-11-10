# Repair Smart Handoff

## Current phase

**Phase 00 through Phase 04 are complete. F05-01 is complete.** The `/api/counter/v1` group is registered behind session/CSRF auth, explicit JSON, same-origin verification, request IDs, private no-store responses, and an 8 KiB body limit. **Next task: F05-02 Add session and scope discovery.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F05-02 in the [phased plan](../docs/phased-implementation-plan.md#f05-02-add-session-and-scope-discovery).
2. Read [Counter API contract](../docs/technical-design.md#7-counter-api-contract) and [Counter UI and offline persistence](../docs/technical-design.md#8-counter-ui-and-offline-persistence).
3. Read [ADR-034](../docs/decisions.md#adr-034---guarded-versioned-counter-api-route-group) and the Phase 04 gate in [Verification and release ownership](../docs/verification-and-release.md#phase-04-gate).
4. Inspect `routes/counter.php`, `app/Http/Controllers/Counter/`, `app/Tenancy/ShopAccessResolver.php`, `bootstrap/app.php`, and `tests/Feature/CounterApiMiddlewareTest.php`.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `a411a05` (`Verify repair atomicity, history, and branch locking`) plus the F05-01 commit after it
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

Verification:

| Command | Result |
|---|---|
| `php artisan test --filter='RepairAtomicityTest\|RepairConcurrencyTest'` | 4 tests, 22 assertions passed |
| `php artisan test --filter=CounterApiMiddlewareTest` | 7 tests, 38 assertions passed |
| `composer test` | 164 tests, 1048 assertions passed |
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

## F05-02 requirements

- Extend `GET /session` to return the authenticated user identity, current CSRF token, and authorized active shops/branches.
- Use `ShopAccessResolver`; do not duplicate membership or branch-grant checks.
- Main-only front desk must see only Main; the multi-shop desk must see both shops; a platform admin without membership must see no shop access.
- Keep the response private and deterministic for branch selection.
- Add or extend a focused session/scope test.
- Do not add receipts, deltas, or command handling yet.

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
- The `/api/counter/v1` route group with session/CSRF auth, JSON/origin/body guards, request IDs, private no-store headers, bounded errors, and a minimal session route.

## In progress

- F05-02 private session and authorized shop/branch scope discovery.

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
- The counter command route is an explicit `501 NOT_IMPLEMENTED` placeholder until F05-03 through F05-05 add receipts and command handling.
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

2026-11-10: registered the guarded `/api/counter/v1` route group with JSON/same-origin/body-limit/request-ID/private-cache middleware, bounded error envelopes, a minimal session route, and a command placeholder.

## Last test

- `composer test`: 164 tests, 1048 assertions passed.
- `composer lint`: passed.
- `npm run build`: passed.
- F05-01 focused suite: 7 tests, 38 assertions passed.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.
- External policy inputs remain open for SMS consent/retention, hosting, sender approval, incident ownership, and pilot participants.

## Recommended next action

1. Extend the private session payload with authorized active shops and branches using `ShopAccessResolver`.
2. Prove Main-only, multi-shop, and platform-admin-no-membership scope.
3. Keep the response private and deterministic; do not add tenant data beyond the authorized scope.
4. Run `composer test`, `composer lint`, and `npm run build`; record results.
5. Continue with F05-03 immutable operation receipts.

## Files most relevant to the next action

- `docs/technical-design.md` section 7
- `routes/counter.php`
- `app/Http/Controllers/Counter/CounterSessionController.php`
- `app/Tenancy/ShopAccessResolver.php`, `ShopAccess.php`
- `bootstrap/app.php`
- `tests/Feature/CounterApiMiddlewareTest.php`
- `app/Repairs/IntakeValidator.php`, `CreateRepair.php`, `ChangeRepairStatus.php`, `RepairLookup.php`
- `app/Tenancy/TenantContext.php`, `ShopAccessResolver.php`
- `app/Http/Middleware/AssignRequestId.php`
- `tests/Support/TenantFixtures.php`
- `tests/Feature/CounterApiMiddlewareTest.php`, `ShopAccessTest.php`, `TenantFixtureTest.php`
- `docs/decisions.md` ADR-016, ADR-018, ADR-020, ADR-034
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

- F05-01 counter API guard rails commit (after `a411a05`)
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

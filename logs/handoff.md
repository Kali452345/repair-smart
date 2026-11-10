# Repair Smart Handoff

## Current phase

**Phase 00 through Phase 03 are complete.** Phase 03 closed with independent Alpha/Beta onboarding evidence, owner settings, branding, branches, workflow labels, and restricted staff access. **Next task: F04-01 Migrate customers and devices.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F04-01 in the [phased plan](../docs/phased-implementation-plan.md#f04-01-migrate-customers-and-devices).
2. Read [Data model and constraints](../docs/technical-design.md#5-data-model-and-constraints), [Intake fields and data decisions](../docs/technical-design.md#intake-fields-and-data-decisions), and [Tenant context](../docs/technical-design.md#4-tenant-context-and-security-boundaries).
3. Read [ADR-015](../docs/decisions.md#adr-015---uuid-tenant-keys-with-shop-matching-composite-references), [ADR-022](../docs/decisions.md#adr-022---atomic-shop-provisioning-and-retain-on-suspend-lifecycle), and [ADR-025](../docs/decisions.md#adr-025---owner-panel-tenant-transaction-and-branch-lifecycle).
4. Verify the current Ghana-capable phone library and Laravel 13 compatibility against official documentation before adding it.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `e0494f8` (`Verify independent Alpha and Beta onboarding`), plus the Phase 03 evidence/logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the Phase 03 checkpoint after commit/push.

## Phase 03 result

- Filament 5.11.2 platform and owner shop panels, shared Fortify auth, owner-only shop panel, persistent tenant middleware.
- Atomic platform shop provisioning, initial settings, first branch, default statuses, suspend/reactivate, and audit.
- Digest-only one-time owner invitations with email binding, row locking, copy-once URLs, no-store/no-referrer headers, and safe audit.
- Owner staff management with front-desk branch-grant invitations, immediate grant/membership deactivation, cross-shop rejection, and last-owner protection.
- Owner branch lifecycle under a panel-level tenant transaction.
- Owner branding with JPEG/PNG/WebP validation, private temporary originals, 256 px/32 KiB WebP derivatives, content-digest public route, and failure preservation.
- Owner workflow labels/public labels and collection SMS preference with stable keys, revision, audit, and escaped text.
- Independent Alpha/Beta onboarding test and evidence report.

Phase 03 verification:

| Command | Result |
|---|---|
| `php artisan test --filter=IndependentOnboardingTest` | 4 tests, 56 assertions passed |
| `composer test` | 105 tests, 723 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 45.94 kB, JS 0.00 kB |
| Phase 03 report | [reports/onboarding/2026-11-10-e0494f8-independent-onboarding.md](../reports/onboarding/2026-11-10-e0494f8-independent-onboarding.md) |

## F04-01 requirements

- Add tenant-scoped `customers` and `devices` schema:
  - `customers`: UUID, shop, name up to 80, optional normalized phone, timestamps.
  - `devices`: UUID, shop, customer, device type, make up to 40, model up to 40, optional lock state, timestamps.
- Keep phone nullable and non-unique; two customers may share a phone.
- Normalize Ghana numbers to E.164 with a validated library; reject invalid contact formats.
- Enforce device ownership with shop-matching composite foreign keys and a `(shop_id, customer_id)` reference.
- Enable/force shop RLS on both tables using the existing transaction-local policy shape.
- Add models, relationships, factories, and tests.
- Prove:
  - Two customers can share a phone.
  - Cross-shop customer-device linkage is rejected by PostgreSQL.
  - An invalid contact format is rejected.
  - A device cannot point at another shop's customer.
  - No-context reads see zero rows; tenant context sees only its shop.

Do not build intake forms or repair records yet. F04-02 owns repairs and status events.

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

## In progress

- F04-01 customer and device schema, phone normalization, ownership constraints, RLS, models, factories, and tests.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- `audit_events` is not RLS-protected yet because it includes platform events with no shop and a platform context is not implemented. Scope audit reads explicitly when adding platform views.
- Log redaction is key/pattern based. Do not place free-form customer names, complaint text, or other PII in log messages or audit summaries.
- Request ID middleware is on the web group and panel middleware, but not yet on API routes.
- The directory tables (`shops`, `shop_memberships`, `membership_branch_grants`, `shop_invitations`, `shop_invitation_branches`) are intentionally outside RLS. Access must use explicit user, shop, active-state, and grant predicates.
- Filament assets are ignored and must be republished by `composer install`/`filament:upgrade` or `php artisan filament:assets`.
- `/shop/{slug}/admin` is a redirect; `/shop/{slug}` is the canonical Filament tenant URL.
- Front desk is intentionally denied the owner shop panel; the counter is not built yet.
- Owner-panel requests run inside a request-length tenant transaction. Keep an eye on long-running Livewire pages and future uploads.
- `shop_settings`, `repair_statuses`, and `branches` have RLS, so all reads/writes need `TenantContext` (the panel middleware provides it).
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

2026-11-10: completed Phase 03 with branding/logo derivatives, workflow label/SMS settings, owner branch lifecycle, independent two-shop onboarding evidence, and the Phase 03 gate.

## Last test

- `composer test`: 105 tests, 723 assertions passed.
- `composer lint`: passed.
- `npm run build`: passed.
- Independent onboarding: 4 tests, 56 assertions passed.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.
- External policy inputs remain open for SMS consent/retention, hosting, sender approval, incident ownership, and pilot participants.

## Recommended next action

1. Verify the current phone library against official docs and add it to Composer/toolchain notes.
2. Add `customers` and `devices` migrations with shop-matching keys and forced RLS.
3. Add models, relationships, factories, and normalization/validation tests.
4. Prove shared phones, cross-shop rejection, invalid formats, and tenant-context RLS.
5. Run `./scripts/setup-test-database.sh`, `composer test`, `composer lint`, and `npm run build`; record results.
6. Continue with F04-02 repairs and status events.

## Files most relevant to the next action

- `database/migrations/` (follow `000005` grants, `000009` settings, `000011` RLS patterns)
- `app/Models/` (Shop, Branch, ShopMembership, ShopSettings, RepairStatus)
- `app/Tenancy/TenantContext.php`
- `tests/Support/TenantFixtures.php`
- `tests/Feature/TenantDirectoryTest.php`, `BranchRowLevelSecurityTest.php`
- `docs/technical-design.md` sections 4-5
- `docs/decisions.md` ADR-012, ADR-015, ADR-020, ADR-025
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

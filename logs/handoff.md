# Repair Smart Handoff

## Current phase

**Phase 00 through Phase 02 are complete. F03-01 is complete: Filament 5.11.2 platform and owner shop panels are installed and isolated.** **Next task: F03-02 Provision a shop atomically.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F03-02 in the [phased plan](../docs/phased-implementation-plan.md#f03-02-provision-a-shop-atomically).
2. Read [Data model and constraints](../docs/technical-design.md#5-data-model-and-constraints), [Routes and permissions](../docs/technical-design.md#3-routes-and-permissions), and [ADR-020](../docs/decisions.md#adr-020---audit-events-request-ids-and-redaction-baseline) and [ADR-021](../docs/decisions.md#adr-021---isolated-filament-platform-and-shop-panels-with-shared-fortify-auth).
3. Inspect `app/Providers/Filament/PlatformPanelProvider.php`, `app/Filament/Platform`, `app/Models/Shop.php`, `app/Models/User.php`, `app/Tenancy/TenantContext.php`, and `app/Audit/AuditLogger.php`.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: Filament panel installation commit, plus the F03-01 logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the F03-01 checkpoint after commit/push.

## F03-01 result

- Filament 5.11.2 installed; generated `/admin` panel removed.
- Platform panel: `/platform`, platform-admin only.
- Shop panel: `/shop/{tenant:slug}`, owner-only, with `Shop` as the Filament tenant.
- Both panels share Fortify `web` session authentication; no Filament login or registration pages.
- Filament authenticated and tenant middleware are persistent for Livewire requests.
- `EnsureShopPanelAccess` re-checks owner access on tenant-aware requests.
- `User` implements `FilamentUser` and `HasTenants`; `Shop` implements `HasName`.
- `/shop/{shopSlug}/admin` redirects to `/shop/{shopSlug}`.
- Account page links platform admins to platform settings and owners to authorized shops; front desk sees no shop administration link.
- Filament assets stay under ignored `public/css/filament`, `public/js/filament`, and `public/fonts/filament`; Composer `post-autoload-dump` runs `filament:upgrade` to republish them.
- ADR-021 records the panel architecture.

Verification:

| Command | Result |
|---|---|
| `composer test` | 65 tests, 384 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 43.89 kB, JS 0.00 kB |
| `composer validate --strict` | Valid |
| `composer audit` | No security advisories |
| `php artisan config:cache` then `config:clear` | Passed |
| `php artisan route:list` | Platform/shop panel routes present; no Filament login/registration routes |

Behavior proven:

- Platform admin opens `/platform` and `/platform/settings`.
- Alpha owner opens Alpha shop dashboard and settings.
- Alpha owner cannot open Beta; Beta owner cannot open Alpha.
- Owner cannot open the platform panel.
- Platform admin without membership cannot open a shop panel.
- Main-only front desk cannot open either administration panel.
- Guests redirect to the shared `/login`.
- Account-page panel links match role and ownership.
- `/shop/{slug}/admin` redirects to the canonical tenant panel URL.

## F03-02 requirements

- Add a platform-only provisioning action/page in the platform panel.
- Create, in one transaction:
  - The shop directory row with a validated immutable slug.
  - Initial `shop_settings`.
  - The first branch.
  - Default repair status labels.
- Bind branch/status writes to the new shop with `TenantContext`.
- Validate slug format and uniqueness; a duplicate slug or forced failure must leave no partial shop.
- Add platform-only suspend and reactivate actions that retain all shop data.
- Audit provisioning and activation changes with `AuditLogger` inside the same business transaction.
- Prove Alpha and Beta can be provisioned independently.
- Prove a suspended shop rejects new staff actions and becomes accessible after reactivation.

Likely schema additions: `shop_settings` and `repair_statuses` from the technical design. Check the data model before choosing columns. Keep all tenant writes behind `TenantContext` and use shop-matching references.

## Deferred CI gate

GitHub Actions still cannot start any workflow. Runs end in `startup_failure` with zero jobs because of the owner's GitHub billing issue. The workflow, pins, and local equivalents are committed and must be run and inspected before staging or launch. Do not describe CI as green. See [logs/errors.md](errors.md).

## Completed features

- Laravel 13.42.0 scaffold with Composer and npm lockfiles.
- Two-role PostgreSQL local/test databases; runtime DML allowed, schema changes denied.
- Public landing, public Vite bundle, `/up` liveness.
- PHPUnit on isolated PostgreSQL; Pint; Composer test/lint scripts.
- CI workflow ready with synthetic credentials and dependency caches.
- Documented clean-checkout setup verified from a fresh worktree.
- Tenant directory, tenant context, and forced branch RLS.
- Directory resolution with owner/front-desk policies and platform-admin separation.
- Fortify session authentication, password reset, throttling, disabled-user handling, same-origin redirects, and guarded first-admin bootstrap.
- Alpha/Beta fixtures for HTTP, policy, and RLS tests.
- Audit events, request IDs, and sensitive-data redaction.
- Filament 5.11.2 platform and owner shop panels with shared auth and tenant isolation.
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F03-02 atomic shop provisioning, settings, first branch, default statuses, suspend/reactivate, and audit.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- `audit_events` is not RLS-protected yet because it includes platform events with no shop and a platform context is not implemented. Scope audit reads explicitly when adding platform views.
- Log redaction is key/pattern based. Do not place free-form customer names, complaint text, or other PII in log messages or audit summaries.
- Request ID middleware is on the web group and panel middleware, but not yet on API routes.
- The directory tables are intentionally outside RLS. Access must use explicit user, shop, active-state, and grant predicates.
- Filament assets are ignored and must be republished by `composer install`/`filament:upgrade` or `php artisan filament:assets`.
- `/shop/{slug}/admin` is a redirect; `/shop/{slug}` is the canonical Filament tenant URL.
- Front desk is intentionally denied the owner shop panel; the counter is not built yet.
- Password reset is not separately rate-limited yet; sign-in throttling is in place.
- Session secure-cookie detection depends on `APP_ENV=production` or an explicit `SESSION_SECURE_COOKIE`.
- Branch RLS currently covers only `branches`; future tenant tables need their own policies.
- Migrations that backfill branch rows must set tenant context or temporarily use `NO FORCE ROW LEVEL SECURITY`.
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

2026-11-10: installed Filament 5.11.2, replaced the generated admin panel with isolated platform and owner shop panels, added panel access contracts and persistent middleware, linked panels from the account page, and recorded ADR-021.

## Last test

- `composer test`: 65 tests, 384 assertions passed.
- `composer lint`: passed.
- `npm run build`: passed.
- Composer validation and audit: passed.
- Config cache/clear: passed.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Add `shop_settings` and `repair_statuses` schema from the technical design.
2. Implement a platform-only provisioning action in a single transaction, using `TenantContext` for the first branch and statuses.
3. Audit provisioning and activation changes inside that transaction.
4. Add suspend/reactivate actions that retain data and block suspended shops.
5. Prove independent Alpha/Beta provisioning, duplicate-slug failure, rollback cleanliness, and suspension behavior.
6. Run `./scripts/setup-test-database.sh`, `composer test`, `composer lint`, and `npm run build`; record results.
7. Continue with F03-03 owner invitations.

## Files most relevant to the next action

- `app/Providers/Filament/PlatformPanelProvider.php`
- `app/Filament/Platform/`
- `app/Models/Shop.php`, `Branch.php`, `ShopMembership.php`
- `app/Tenancy/TenantContext.php`
- `app/Audit/AuditLogger.php`
- `app/Models/AuditEvent.php`
- `database/migrations/`
- `tests/Support/TenantFixtures.php`
- `tests/Feature/FilamentPanelAccessTest.php`
- `docs/technical-design.md` sections 3-5
- `docs/fixtures.md`
- `docs/decisions.md` ADR-020 and ADR-021
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

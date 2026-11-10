# Repair Smart Handoff

## Current phase

**Phase 00 through Phase 02 are complete.** The Phase 02 gate passed: restricted SQL, scoped HTTP, session, audit, and redaction tests all pass. **Next task: F03-01 Install and isolate Filament panels.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F03-01 in the [phased plan](../docs/phased-implementation-plan.md#f03-01-install-and-isolate-filament-panels).
2. Read [Routes and permissions](../docs/technical-design.md#3-routes-and-permissions) and [ADR-018](../docs/decisions.md#adr-018---directory-resolution-and-branch-scoped-policy-decisions).
3. Verify the current Filament 5 version and Laravel 13 installation instructions against official documentation before installing.
4. Inspect `app/Providers/AppServiceProvider.php`, `app/Tenancy/ShopAccessResolver.php`, `app/Policies/`, and `tests/Support/TenantFixtures.php`.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `10b0eee` (`Add audit events, request IDs, and log redaction`), plus the F02-07 logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the Phase 02 checkpoint after commit/push.

## Phase 02 result

- Tenant directory: shops, branches, memberships, grants, UUIDv7 keys, shop-matching composite foreign keys.
- Transaction-scoped tenant context with connection reuse and leak tests.
- Forced branch RLS with missing-context and cross-tenant read/write tests.
- Directory resolution and owner/front-desk branch policies; platform admin does not inherit tenant access.
- Fortify 1.42.0 session authentication, password reset, sign-in throttling, session regeneration, disabled-user cleanup, same-origin redirects, and guarded first-admin bootstrap.
- Reusable Alpha/Beta fixtures, including disabled membership, disabled grant, inactive branch, and multi-shop user.
- Audit events, request IDs, log/exception redaction, and atomic audit for the first platform administrator.

Verification:

| Command | Result |
|---|---|
| `composer test` | 58 tests, 354 assertions passed |
| `composer lint` | Passed |
| Phase 02 focused gate | 39 tests, 272 assertions passed |
| `./scripts/setup-test-database.sh` | Fresh test database; audit migration applied |
| `php artisan migration --database=pgsql_migration` | Audit migration applied locally |
| `php artisan config:cache` then `config:clear` | Passed |
| Audit schema inspection | Composite shop/branch FK, branch-requires-shop check, actor null-on-delete, runtime DML present |

## F03-01 requirements

- Install the resolved Filament version using the official Laravel 13-compatible instructions.
- Create distinct platform and shop panels with separate route prefixes.
- Share Laravel/Fortify authentication; do not create a second identity system.
- Platform panel access: `is_platform_admin` only.
- Shop panel access: enabled shop membership; owners can manage their shop, front desk gets only authorized branch scope.
- Direct wrong-panel URLs must be denied.
- Keep Filament assets out of the public and counter bundles.
- Prove a platform admin can open platform settings, an owner can open only authorized shop panels, and wrong-panel URLs are denied.

Use the existing `ShopAccessResolver` and policies rather than duplicating membership checks. Do not add shop provisioning yet; F03-02 owns it.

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
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F03-01 Filament platform and shop panel installation/isolation.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- `audit_events` is not RLS-protected yet because it includes platform events with no shop and F03 has not added a platform context. Audit reads must be explicitly scoped when added.
- Log redaction is key/pattern based. Do not place free-form customer names, complaint text, or other PII in log messages or audit summaries.
- Request ID middleware is currently on the web group only; apply it to API routes when the counter API is added.
- The directory tables are intentionally outside RLS. Access must use explicit user, shop, active-state, and grant predicates.
- `/account` is a temporary authenticated landing; F03 replaces it with role-aware panel entry.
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

2026-11-10: added audit events, the atomic platform-admin audit, request-ID middleware, exception-report request IDs, and a shared redaction layer for logs and exception payloads.

## Last test

- `composer test`: 58 tests, 354 assertions passed.
- `composer lint`: passed.
- Phase 02 focused gate: 39 tests, 272 assertions passed.
- Config cache and clear: passed.
- Audit schema inspection: passed.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Verify Filament 5.11.x/current compatibility with Laravel 13 from official docs.
2. Install Filament and create distinct platform/shop panels with shared auth and access checks.
3. Prove panel access and wrong-panel denial with fixture users.
4. Keep Filament assets separate from the public/counter entries.
5. Run `composer test`, `composer lint`, and `npm run build`; record results.
6. Continue with F03-02 atomic shop provisioning.

## Files most relevant to the next action

- `app/Providers/AppServiceProvider.php`
- `app/Tenancy/ShopAccessResolver.php`
- `app/Policies/ShopPolicy.php`
- `app/Policies/BranchPolicy.php`
- `app/Models/User.php`, `Shop.php`, `ShopMembership.php`
- `tests/Support/TenantFixtures.php`
- `routes/web.php`
- `config/fortify.php`
- `docs/technical-design.md` section 3
- `docs/decisions.md` ADR-018 and ADR-019
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

- `10b0eee` F02-07 audit events, request IDs, and log redaction.
- `70ec367` F02-06 fixture checkpoint.
- `84b6a30` F02-06 reusable Alpha and Beta tenant fixtures.
- `86c6e49` F02-05 authentication checkpoint.
- `d71755f` F02-05 Fortify session authentication and first-admin bootstrap.
- `462c8b1` F02-04 access resolution checkpoint.
- `64c3aa5` F02-04 shop access resolution and branch policies.
- `c3af308` F02-03 branch RLS checkpoint.
- `b387838` F02-03 forced branch RLS.
- `04f076c` F02-02 tenant context checkpoint.
- `6ffdb5e` F02-02 transaction-scoped tenant context.
- `85421b2` F02-01 tenant directory checkpoint.
- `c3554ed` F02-01 tenant directory schema and isolation constraints.
- `eb16387` F01-07 verification and CI deferral.
- `0299abd` F01-07 runtime role fix in example environment.
- `f67335c` F01-07 clean-checkout setup order fix.
- `c5a9109` F01-07 documented local setup.
- `834cfaa` F01-06 CI blocker and local evidence.
- `28af57a` F01-06 CI workflow implementation.
- `92a0357` F01-05 PostgreSQL tests and Pint checks.
- `c48e189` F01-04 public landing and Vite build.
- `1334fae` F01-03 PostgreSQL migrator and runtime roles.
- `8665bab` F01-02 repeatable environment and lockfiles.
- `1c3b259` F01-01 Laravel application scaffold.
- `363ed45` F00-06 verification and release ownership.
- `995c213` F00-05 staging fixtures and external inputs.
- `e1fcdf7` F00-04 launch boundaries and pilot defaults.
- `d2dfb65` F00-03 local development prerequisites.
- `fa6f436` F00-01/F00-02 documentation and toolchain-pin checkpoint.
- `7746662` planning HEAD before F00-01/F00-02.
- `61c2575` detailed planning checkpoint.
- `c86c6dc` original scaffold checkpoint.

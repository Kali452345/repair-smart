# Repair Smart Handoff

## Current phase

**Phase 00 and Phase 01 are complete. F02-01 through F02-04 are complete.** The tenant directory, transaction-scoped context, forced branch RLS, and directory/policy access resolution are in place. **Next task: F02-05 Integrate authentication.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F02-05 in the [phased plan](../docs/phased-implementation-plan.md#f02-05-integrate-authentication).
2. Read [Routes and permissions](../docs/technical-design.md#3-routes-and-permissions) and [Tenant context and security boundaries](../docs/technical-design.md#4-tenant-context-and-security-boundaries).
3. Read [ADR-016](../docs/decisions.md#adr-016---single-transaction-scoped-tenant-context-entry-point), [ADR-017](../docs/decisions.md#adr-017---forced-branch-rls-with-pre-context-directory-exemption), and [ADR-018](../docs/decisions.md#adr-018---directory-resolution-and-branch-scoped-policy-decisions).
4. Verify the current Fortify version and Laravel 13 installation steps against official documentation before adding dependencies.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `64c3aa5` (`Add shop access resolution and branch policies`), plus the F02-04 logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the F02-04 checkpoint after commit/push.

## F02-04 result

- `membership_branch_grants.enabled` allows front-desk revocation without deleting history.
- `App\Tenancy\ShopAccess` holds the shop, membership, role, and authorized active branches.
- `App\Tenancy\ShopAccessResolver`:
  - Requires an enabled user, enabled shop, exact slug, and enabled membership.
  - Gives owners all active branches.
  - Gives front desk only active branches with an enabled grant; zero branches means no access.
  - Reads branches inside `TenantContext`, so forced RLS applies.
- `ShopPolicy` exposes `view` and owner-only `manage`.
- `BranchPolicy` exposes `view`, `operate`, and owner-only `manage`.
- Policies are registered explicitly in `AppServiceProvider`.
- Platform admins without a membership have no shop or branch access.

Verification:

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; seven new migrations applied |
| `composer test` | 28 tests, 133 assertions passed |
| `composer lint` | Passed |
| `php artisan migrate --database=pgsql_migration` | Grant-enabled migration applied locally |

Behavior proven:

- Alpha owner sees Alpha Main and Alpha Annex, not Beta.
- Alpha Main-only desk sees only Alpha Main; Annex and Beta are denied.
- Platform admin without membership is denied shop and branch access.
- Disabled membership, user, shop, grant, and inactive branch cases are denied.
- Unknown slugs resolve to null.

## F02-05 requirements

- Use Laravel Fortify session authentication with sign-in, logout, rate limiting, session regeneration, and secure cookies.
- Verify the current Fortify release and Laravel 13 compatibility from official sources before installation.
- Add a guarded CLI bootstrap for the first platform administrator with no seeded production password.
- Disable open staff registration.
- Add password reset using the configured transactional mailer.
- Keep approved return paths same-origin.
- Prove invalid sign-in is throttled, the session ID rotates after login, and logout invalidates protected routes.
- Use `Mail::fake()` locally and prove reset mail is sent.
- Reject a direct unauthorized redirect.

There are no authentication routes yet. The current `User` model is the default Laravel identity with `is_platform_admin` and `enabled` flags. The directory resolver expects an enabled user. Decide where disabled users are rejected during authentication and document it.

## Deferred CI gate

GitHub Actions still cannot start any workflow. Runs end in `startup_failure` with zero jobs because of the owner's GitHub billing issue. The workflow, pins, and local equivalents are committed and must be run and inspected before staging or launch. Do not describe CI as green. See [logs/errors.md](errors.md).

## Completed features

- Laravel 13.42.0 scaffold with Composer and npm lockfiles.
- Two-role PostgreSQL local/test databases; runtime DML allowed, schema changes denied.
- Public landing, public Vite bundle, `/up` liveness.
- PHPUnit on isolated PostgreSQL; Pint; Composer test/lint scripts.
- CI workflow ready with synthetic credentials and dependency caches.
- Documented clean-checkout setup verified from a fresh worktree.
- Tenant directory schema with UUIDs, roles, active flags, uniqueness, and cross-shop database constraints.
- Transaction-scoped tenant context with connection reuse and leak tests.
- Forced branch RLS with missing-context and cross-tenant read/write tests.
- Directory resolution with owner/front-desk branch policies and platform-admin separation.
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F02-05 authentication integration.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- The directory tables are intentionally outside RLS. Access must use explicit user, shop, active-state, and grant predicates.
- Policies call `ShopAccessResolver`, which reads branches inside a tenant transaction. Avoid calling policies inside a long-running tenant transaction without considering nested context behavior.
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

2026-11-10: added the directory resolver, shop and branch policies, the enabled branch-grant flag, policy registration, access tests, ADR-018, and the supporting documentation updates.

## Last test

- `composer test`: 28 tests, 133 assertions passed.
- `composer lint`: passed.
- Directory and policy matrix: owner, main-only desk, platform admin, disabled membership/user/shop/grant/branch, and unknown slug.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Verify current Fortify/Laravel 13 installation guidance from official sources.
2. Add session authentication, logout, throttling, session regeneration, secure cookies, and same-origin redirect handling.
3. Add the guarded first platform-admin command and disable open staff registration.
4. Add password reset with the configured transactional mailer and fake mail in tests.
5. Prove throttling, session rotation, logout invalidation, reset mail, and redirect rejection.
6. Run `composer test` and `composer lint`; record results in `logs/progress.md`.
7. Continue with F02-06 scope and permission fixtures.

## Files most relevant to the next action

- `app/Models/User.php`
- `app/Providers/AppServiceProvider.php`
- `app/Tenancy/ShopAccessResolver.php`
- `app/Policies/ShopPolicy.php`
- `app/Policies/BranchPolicy.php`
- `config/auth.php`, `config/session.php`, `config/fortify.php` after installation
- `routes/`
- `tests/Feature/ShopAccessTest.php`
- `docs/technical-design.md` sections 3-4
- `docs/decisions.md` ADR-015 to ADR-018
- `docs/security.md`
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

# Repair Smart Handoff

## Current phase

**Phase 00 and Phase 01 are complete. F02-01 through F02-05 are complete.** Tenant directory, scoped context, forced branch RLS, access policies, and Fortify session authentication are in place. **Next task: F02-06 Add scope and permission fixtures.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F02-06 in the [phased plan](../docs/phased-implementation-plan.md#f02-06-add-scope-and-permission-fixtures).
2. Read [Staging fixtures](../docs/fixtures.md) for the Alpha/Beta identities and expected access.
3. Read [ADR-015](../docs/decisions.md#adr-015---uuid-tenant-keys-with-shop-matching-composite-references) through [ADR-019](../docs/decisions.md#adr-019---fortify-session-authentication-with-disabled-open-registration).
4. Inspect `tests/Feature/ShopAccessTest.php`, `tests/Feature/AuthenticationTest.php`, and `app/Tenancy/ShopAccessResolver.php` before extracting fixtures.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `d71755f` (`Add Fortify session authentication and first-admin bootstrap`), plus the F02-05 logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the F02-05 checkpoint after commit/push.

## F02-05 result

- Fortify v1.42.0 with the `web` session guard; only password reset is enabled.
- Login: `GET /login`, `POST /login`; logout: `POST /logout`; reset: `/forgot-password`, `/reset-password/{token}`; confirm password: `/user/confirm-password`.
- Open registration, profile updates, password updates, two-factor authentication, passkeys, and email verification are disabled.
- `Fortify::authenticateUsing` lowercases the email, requires `users.enabled`, and checks the password hash.
- Sign-in is limited to five attempts per minute per normalized email and IP.
- Custom `LoginResponse` accepts only relative paths or the current origin for `url.intended`; external values fall back to `/account`.
- `EnsureUserIsEnabled` invalidates a disabled user's existing session in the web middleware group.
- Session cookies default to secure when `APP_ENV=production`; local HTTP remains usable.
- `GET /account` is the temporary authenticated landing until F03 adds platform/shop panels.
- `platform:create-admin` creates the first platform administrator with a prompted or generated password, refuses a second admin, and refuses an existing email.
- `DatabaseSeeder` no longer seeds a known test user.

Verification:

| Command | Result |
|---|---|
| `composer test` | 42 tests, 208 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 25.60 kB, JS 0.00 kB |
| `composer validate --strict` | Valid |
| `composer check-platform-reqs` | Passed |
| `composer audit` | No advisories |
| Route smoke | `/login` 200, `/forgot-password` 200, `/account` 302, `/register` 404, `/user/confirm-password` 302 |

Behavior proven:

- Mixed-case email signs in, session ID rotates, and `/account` is reached.
- Invalid and disabled credentials are rejected.
- Sixth invalid sign-in returns HTTP 429.
- Logout invalidates the protected account route.
- Disabled existing sessions are logged out.
- External intended redirects are replaced; same-origin paths are preserved.
- Password reset mail is sent and a token changes the password.
- Registration is unavailable.
- First-admin command works and its guards hold.

## F02-06 requirements

- Create reusable fixture helpers for both shops, branches, memberships, and grants.
- Cover:
  - Alpha Repairs and Beta Repairs.
  - Alpha Main, Alpha Annex, Beta Main.
  - `platform_admin`, `alpha_owner`, `beta_owner`, `alpha_main_desk`, `multi_shop_desk`, `alpha_disabled_desk`.
  - Disabled membership, disabled branch grant, and disabled branch cases.
- Use explicit `TenantContext` for every branch write and branch read that depends on RLS.
- Apply the same fixtures to HTTP and database isolation tests.
- Prove fixture creation works with explicit context.
- Tests must not depend on execution order or prior tenant state; keep each test in its own transaction.

Suggested structure: a `tests/Support/TenantFixtures` trait or helper class returning stable fixture keys to models, plus small factory states where useful. Do not seed real credentials or commit generated tokens.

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
- Fortify session authentication, password reset, throttling, disabled-user handling, same-origin redirects, and guarded first-admin bootstrap.
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F02-06 reusable scope and permission fixtures.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- The directory tables are intentionally outside RLS. Access must use explicit user, shop, active-state, and grant predicates.
- `/account` is a temporary authenticated landing; F03 replaces it with role-aware panel entry.
- Fortify's unused optional features and migrations were removed. Re-enable them deliberately if needed.
- Password reset is not separately rate-limited yet; sign-in throttling is in place.
- Session secure-cookie detection depends on `APP_ENV=production` or an explicit `SESSION_SECURE_COOKIE`.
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

2026-11-10: added Fortify 1.42.0 session authentication, password reset, sign-in throttling, disabled-user middleware, same-origin login responses, auth/account views, the guarded first-admin command, auth tests, ADR-019, and the supporting documentation.

## Last test

- `composer test`: 42 tests, 208 assertions passed.
- `composer lint`: passed.
- `npm run build`: passed.
- Composer validation, platform requirements, and audit: passed.
- Auth route smoke: login and forgot-password 200; account and confirm-password 302; register 404.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Extract reusable fixtures for Alpha/Beta shops, branches, users, memberships, and grants.
2. Use `TenantContext` for branch setup and reads.
3. Add disabled membership, grant, and branch cases.
4. Apply fixtures to HTTP authorization and direct database isolation tests.
5. Run `composer test` and `composer lint`; record results in `logs/progress.md`.
6. Continue with F02-07 baseline audit and redaction.

## Files most relevant to the next action

- `tests/Feature/ShopAccessTest.php`
- `tests/Feature/AuthenticationTest.php`
- `tests/Feature/TenantDirectoryTest.php`
- `tests/Feature/BranchRowLevelSecurityTest.php`
- `app/Tenancy/TenantContext.php`
- `app/Tenancy/ShopAccessResolver.php`
- `app/Models/Shop.php`, `ShopMembership.php`, `Branch.php`, `MembershipBranchGrant.php`
- `database/factories/`
- `docs/fixtures.md`
- `docs/decisions.md` ADR-015 to ADR-019
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

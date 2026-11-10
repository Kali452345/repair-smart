# Repair Smart Handoff

## Current phase

**Phase 00 and Phase 01 are complete. F02-01 through F02-06 are complete.** Tenant directory, scoped context, forced branch RLS, access policies, Fortify authentication, and reusable Alpha/Beta fixtures are in place. **Next task: F02-07 Add baseline audit and redaction.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F02-07 in the [phased plan](../docs/phased-implementation-plan.md#f02-07-add-baseline-audit-and-redaction).
2. Read [Data model and constraints](../docs/technical-design.md#5-data-model-and-constraints) and the security rules in [Tenant context](../docs/technical-design.md#4-tenant-context-and-security-boundaries).
3. Read [ADR-019](../docs/decisions.md#adr-019---fortify-session-authentication-with-disabled-open-registration) and [docs/security.md](../docs/security.md).
4. Inspect `tests/Support/TenantFixtures.php`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, and `config/logging.php` before adding audit/logging infrastructure.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `84b6a30` (`Add reusable Alpha and Beta tenant fixtures`), plus the F02-06 logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the F02-06 checkpoint after commit/push.

## F02-06 result

- `tests/Support/TenantFixtures` builds the full Alpha/Beta fixture matrix.
- `tests/Support/TenantFixtureSet` exposes named shops, branches, users, memberships, and grants.
- Fixture password is randomly generated per set; no deterministic password is committed.
- Branch writes run through `TenantContext`, so forced RLS applies during setup.
- Fixture users: `platform_admin`, `alpha_owner`, `beta_owner`, `alpha_main_desk`, `multi_shop_desk`, `alpha_disabled_desk`, `alpha_disabled_grant_desk`, `alpha_inactive_branch_desk`.
- Fixture branches: `alpha_main`, `alpha_annex`, `alpha_inactive` (inactive), `beta_main`.
- Refactored `ShopAccessTest` and `BranchRowLevelSecurityTest`; added `TenantFixtureTest` for HTTP sign-in plus policy and RLS checks.

Verification:

| Command | Result |
|---|---|
| `composer test` | 48 tests, 291 assertions passed |
| `composer lint` | Passed |

Behavior proven:

- Fixture creation works with explicit tenant context.
- Alpha RLS context sees all three Alpha branches; Beta sees one.
- Owner sees two active Alpha branches; inactive is excluded.
- Main-only desk is denied Annex and Beta.
- Multi-shop desk resolves both shops without cross-shop branch leakage.
- Disabled membership, disabled grant, and inactive-branch grant deny access.
- Platform admin without membership remains denied.
- HTTP sign-in with fixture users gets the same policy scope.
- Tests create their own data inside transactions and do not depend on execution order.

## F02-07 requirements

- Add an `audit_events` table and model/writer for privileged actions.
- Store shop and branch where applicable, actor, action, target type and ID, safe changed field names or summaries, request ID, and server time.
- Keep audit writes inside the business action when one exists; do not duplicate business transactions.
- Add request-ID middleware that accepts or generates a bounded ID, shares it with logs, and returns it in the response.
- Add log/exception redaction for passwords, tokens, authorization/cookie headers, phone numbers, complaint text, and provider secrets.
- Do not store raw customer names, phones, complaint text, tracking tokens, invitation codes, CSRF tokens, passwords, or provider credentials in audit/log records.
- Prove a synthetic forbidden action and a successful administrative change produce useful diagnostics without sensitive values.
- Run the restricted SQL, scoped HTTP, and session tests and record the phase gate.

Suggested shape:

- `audit_events`: UUID id, optional shop and branch UUIDs, optional actor user ID, action key, target type, target ID, JSON changed field names or summary, request ID, created_at. Index by shop/time and actor/time.
- `AuditLogger::record(...)` with an allowlist of action keys or at least a safe-summary contract.
- `AssignRequestId` middleware using `X-Request-ID`, with a length/charset bound and response header.
- A Monolog processor or logging tap that recursively redacts sensitive context keys and patterns.
- Tests can use a custom Monolog handler or `Log::spy()` plus an audit table assertion. Avoid writing PII into test failure output.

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
- Reusable Alpha/Beta fixtures for HTTP, policy, and RLS tests.
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F02-07 baseline audit storage, request IDs, and sensitive-data redaction.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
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

2026-11-10: added reusable Alpha/Beta tenant fixtures, negative membership/grant/branch cases, HTTP plus policy/RLS fixture tests, and fixture documentation.

## Last test

- `composer test`: 48 tests, 291 assertions passed.
- `composer lint`: passed.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Add the `audit_events` migration, model, and safe audit writer.
2. Add request-ID middleware and log context.
3. Add sensitive-data redaction for logs and exception context.
4. Add tests for a denied action and a successful administrative change without raw PII.
5. Run `./scripts/setup-test-database.sh`, `composer test`, and `composer lint`; record the Phase 02 gate.
6. Continue with Phase 03 shop onboarding.

## Files most relevant to the next action

- `bootstrap/app.php`
- `app/Providers/AppServiceProvider.php`
- `config/logging.php`
- `app/Models/User.php`
- `database/migrations/`
- `tests/Support/TenantFixtures.php`
- `tests/Feature/`
- `docs/technical-design.md` sections 4-5
- `docs/security.md`
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

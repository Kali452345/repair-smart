# Repair Smart Handoff

## Current phase

**Phase 00 and Phase 01 are complete. F02-01 and F02-02 are complete.** The tenant directory exists with UUIDv7 keys and shop-matching composite foreign keys. `App\Tenancy\TenantContext` sets a transaction-local `app.shop_id`, reuses the default connection, and clears state on every exit path. **Next task: F02-03 Apply and test PostgreSQL RLS.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F02-03 in the [phased plan](../docs/phased-implementation-plan.md#f02-03-apply-and-test-postgresql-rls).
2. Read [Tenant context and security boundaries](../docs/technical-design.md#4-tenant-context-and-security-boundaries), especially items 2-4.
3. Read [ADR-015](../docs/decisions.md#adr-015---uuid-tenant-keys-with-shop-matching-composite-references) and [ADR-016](../docs/decisions.md#adr-016---single-transaction-scoped-tenant-context-entry-point).
4. Inspect `app/Tenancy/TenantContext.php`, `database/migrations/2026_11_10_*`, and `tests/Feature/TenantContextTest.php` before adding policies.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `6ffdb5e` (`Add transaction-scoped tenant context`), plus the F02-02 logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the F02-02 checkpoint after commit/push.

## F02-02 result

Added `App\Tenancy\TenantContext`:

- `run(string $shopId, Closure $callback)` validates the UUID, opens one transaction on the default connection, and sets `app.shop_id` with `select set_config('app.shop_id', ?, true)`.
- Same-shop re-entry reuses the active context. A different shop inside the same transaction throws `LogicException`.
- `finally` clears the request shop and, when an outer transaction remains, clears the database setting.
- `shopId()`, `hasShop()`, and `requireShopId()` expose the active context.
- Registered as a scoped binding in `AppServiceProvider`; long-lived workers flush it between jobs.

Verification:

| Command | Result |
|---|---|
| `composer test` | 15 tests, 57 assertions passed |
| `vendor/bin/pint --test app/Tenancy app/Providers tests/Feature/TenantContextTest.php` | Passed |

Tests prove:

- Two shops reuse the same connection object.
- The database setting matches the active shop inside the callback.
- Context and setting are null after each callback.
- An exception rolls back work and clears the context.
- Same-shop re-entry works; switching shops is rejected.
- `requireShopId()` fails without context.

## F02-03 requirements

- Add `ENABLE ROW LEVEL SECURITY` and `FORCE ROW LEVEL SECURITY` to `branches` and any other tenant relation that is safe to protect now.
- Policies use shop equality in both `USING` and `WITH CHECK` and treat a missing or empty setting as null. A shape such as `shop_id = nullif(current_setting('app.shop_id', true), '')::uuid` is expected.
- The runtime role is not a table owner or superuser and has no `BYPASSRLS`.
- Keep the narrow pre-context directory lookup working: shops, shop memberships, and branch grants are resolved before tenant context. Do not force a policy that prevents F02-04 from resolving access. `branches` is the first tenant relation to protect.
- Test direct runtime SQL with no context, a valid context, an alternate shop, and cross-tenant inserts or updates. A missing filter must still see zero rows, not another shop's branch.
- Use `TenantContext` for positive cases and raw SQL for the direct-policy proof.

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
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F02-03 forced PostgreSQL row-level security.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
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

2026-11-10: added the transaction-scoped `TenantContext`, its scoped binding, connection-reuse and cleanup tests, ADR-016, and the technical-design entry-point note.

## Last test

- `composer test`: 15 tests, 57 assertions passed.
- `vendor/bin/pint --test`: passed for the new context and tests.
- Cross-shop directory constraints from F02-01 remain covered.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Add RLS migrations for `branches` first, leaving the narrow directory tables usable before context.
2. Add feature tests for no context, valid context, alternate shop, and cross-tenant writes using the runtime role.
3. Run `./scripts/setup-test-database.sh`, `composer test`, and `composer lint`; record results in `logs/progress.md`.
4. Continue with F02-04 shop, branch, and permission resolution.

## Files most relevant to the next action

- `app/Tenancy/TenantContext.php`
- `app/Models/Branch.php`
- `app/Models/Shop.php`
- `app/Models/ShopMembership.php`
- `app/Models/MembershipBranchGrant.php`
- `database/migrations/2026_11_10_000003_create_branches_table.php`
- `tests/Feature/TenantDirectoryTest.php`
- `tests/Feature/TenantContextTest.php`
- `database/setup/runtime-grants.sql`
- `docs/technical-design.md` section 4
- `docs/decisions.md` ADR-015 and ADR-016
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

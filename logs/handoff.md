# Repair Smart Handoff

## Current phase

**Phase 00 and Phase 01 are complete. F02-01 is complete.** The tenant directory (shops, branches, memberships, branch grants) is migrated with UUIDv7 keys and shop-matching composite foreign keys. **Next task: F02-02 Add transaction-scoped tenant context.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F02-02 in the [phased plan](../docs/phased-implementation-plan.md#f02-02-add-transaction-scoped-tenant-context).
2. Read [Tenant context and security boundaries](../docs/technical-design.md#4-tenant-context-and-security-boundaries) and [Data model and constraints](../docs/technical-design.md#5-data-model-and-constraints).
3. Read [ADR-015](../docs/decisions.md#adr-015---uuid-tenant-keys-with-shop-matching-composite-references) for the directory key design.
4. Inspect `app/Models`, `database/migrations/2026_11_10_*`, and `tests/Feature/TenantDirectoryTest.php` before extending tenant behavior.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `c3554ed` (`Add tenant directory schema and isolation constraints`), plus the F02-01 logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the F02-01 checkpoint after commit/push.

## F02-01 result

Added:

- `users.is_platform_admin` and `users.enabled`; the platform flag is excluded from mass assignment.
- `shops`: UUID primary key, unique lowercase hyphenated slug up to 40 characters, display name up to 80, enabled flag.
- `branches`: UUID primary key, shop reference, name, active flag, partial unique active name per shop, `(shop_id, id)` key.
- `shop_memberships`: UUID primary key, shop and user references, `owner`/`front_desk` enum, enabled flag, unique `(shop_id, user_id)`, `(shop_id, id)` key.
- `membership_branch_grants`: UUID primary key, shop reference, and composite foreign keys to `shop_memberships (shop_id, id)` and `branches (shop_id, id)`.
- `App\Enums\MembershipRole`, directory models and relationships, and factories for shops, branches, and memberships.
- `tests/Feature/TenantDirectoryTest.php` covering UUIDs, relationships, role and flag casts, uniqueness, slug format, and cross-shop rejection.
- ADR-015 and an architecture update describing the key and constraint shape.

Verification:

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh `repair_smart_test`; all five new migrations applied |
| `composer test` | 10 tests, 26 assertions passed |
| `composer lint` | Passed |
| `php artisan migrate --database=pgsql_migration` | Five new migrations applied to local `repair_smart_local` |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |
| `php artisan about` | Laravel 13.42.0, PHP 8.4.27, database driver `pgsql` |
| Schema inspection | Composite FKs, partial unique branch-name index, membership uniqueness, and shop slug check present |

Cross-shop proof: both cross-shop grant inserts return PostgreSQL SQLSTATE `23503` on the expected composite constraint. Duplicate memberships and active branch names return `23505`; an invalid shop slug returns `23514`.

## F02-02 requirements

- Read the tenant-context section of the technical design.
- Implement a single tenant transaction entry point.
- Set the shop ID with a parameterized transaction-local `set_config('app.shop_id', ..., true)`.
- Keep all tenant queries on the same database connection.
- Scope Laravel request state and clear it in a `finally` path.
- Prove that reusing one connection across two shops, an exception, and an unscoped read cannot leak the prior shop.

The current directory tables are available for the tests. Do not add RLS policies yet; F02-03 owns those.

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
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F02-02 transaction-scoped tenant context.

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

2026-11-10: added the F02-01 tenant directory migrations, models, enum, factories, cross-shop constraints, and feature tests; recorded ADR-015 and updated the architecture and project status.

## Last test

- `./scripts/setup-test-database.sh`: passed with all new migrations.
- `composer test`: 10 tests, 26 assertions passed.
- `composer lint`: passed.
- Cross-shop grant tests: PostgreSQL `23503` on both composite constraints.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Implement F02-02's tenant transaction entry point and request-scope cleanup.
2. Add tests for two shops on one connection, exception cleanup, and an unscoped read.
3. Run `composer test`, `composer lint`, and a fresh test-database setup; record results in `logs/progress.md`.
4. Continue with F02-03 PostgreSQL RLS.

## Files most relevant to the next action

- `app/Models/Shop.php`
- `app/Models/ShopMembership.php`
- `app/Models/Branch.php`
- `app/Models/MembershipBranchGrant.php`
- `database/migrations/2026_11_10_000002_create_shops_table.php` through `...000005_create_membership_branch_grants_table.php`
- `tests/Feature/TenantDirectoryTest.php`
- `tests/TestCase.php`
- `docs/technical-design.md` section 4
- `docs/decisions.md` ADR-015
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

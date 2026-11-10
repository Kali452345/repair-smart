# Repair Smart Handoff

## Current phase

**Phase 00 and Phase 01 are complete. F02-01, F02-02, and F02-03 are complete.** The tenant directory, transaction-scoped context, and forced branch RLS are in place. **Next task: F02-04 Resolve shop, branch and permission.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F02-04 in the [phased plan](../docs/phased-implementation-plan.md#f02-04-resolve-shop-branch-and-permission).
2. Read [Routes and permissions](../docs/technical-design.md#3-routes-and-permissions) and [Tenant context and security boundaries](../docs/technical-design.md#4-tenant-context-and-security-boundaries).
3. Read [ADR-015](../docs/decisions.md#adr-015---uuid-tenant-keys-with-shop-matching-composite-references), [ADR-016](../docs/decisions.md#adr-016---single-transaction-scoped-tenant-context-entry-point), and [ADR-017](../docs/decisions.md#adr-017---forced-branch-rls-with-pre-context-directory-exemption).
4. Inspect `app/Tenancy/TenantContext.php`, the directory models, and `tests/Feature/BranchRowLevelSecurityTest.php` before adding access resolution.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `b387838` (`Enable forced row-level security for branches`), plus the F02-03 logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the F02-03 checkpoint after commit/push.

## F02-03 result

- `branches` has `ENABLE ROW LEVEL SECURITY` and `FORCE ROW LEVEL SECURITY`.
- The `branches_tenant_isolation` policy applies to all commands and `PUBLIC` with `shop_id = nullif(current_setting('app.shop_id', true), '')::uuid` in both `USING` and `WITH CHECK`.
- The policy is not tied to a hardcoded role name.
- The runtime role is `repair_smart_runtime`, is not the owner, is not a superuser, and has no `BYPASSRLS`.
- The narrow directory tables (`shops`, `shop_memberships`, `membership_branch_grants`) remain pre-context and are not RLS-protected yet.
- Directory tests now create and read branches inside `TenantContext`.
- ADR-017 records the policy shape and directory exemption.

Verification:

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh `repair_smart_test`; six new migrations applied |
| `composer test` | 22 tests, 83 assertions passed |
| `composer lint` | Passed |
| `php artisan migrate --database=pgsql_migration` | RLS migration applied to local `repair_smart_local` |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |
| Schema inspection | RLS enabled and forced; owner `repair_smart_migrator`; policy applies to `public` |

RLS proof:

- No setting, an empty setting, or an unknown shop UUID sees zero branches.
- An unfiltered query inside Alpha context sees only Alpha and cannot fetch Beta by ID.
- A cross-shop insert returns SQLSTATE `42501`.
- A cross-shop update by ID affects zero rows.
- Moving an Alpha branch to Beta returns SQLSTATE `42501`.

## F02-04 requirements

- Resolve a shop by exact immutable slug from the narrow directory.
- Resolve the authenticated user's enabled membership for that shop.
- Check active shop, membership, and branch grant independently of RLS.
- Enter `TenantContext` before reading branches so RLS applies.
- Owners enumerate all active branches in their shop.
- Front desk sees only branches with an enabled grant.
- Keep platform admin separate; `is_platform_admin` must not grant shop or repair access.
- Add owner and front-desk policies with explicit branch predicates.
- Prove the Alpha owner sees Alpha Main and Alpha Annex, the Alpha Main-only desk is denied Annex and Beta, and a platform admin without membership is denied.

Do not implement session sign-in yet; F02-05 owns authentication. Use the user identity and directory records directly in tests.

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
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F02-04 shop, branch, and permission resolution.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- The directory tables are intentionally outside RLS. F02-04 must use explicit user, shop, active-state, and grant predicates; do not treat them as tenant-scoped queries.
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

2026-11-10: enabled and forced branch RLS, added the PUBLIC shop policy, updated directory tests to use tenant context, added the RLS proof suite, and recorded ADR-017.

## Last test

- `composer test`: 22 tests, 83 assertions passed.
- `composer lint`: passed.
- RLS schema inspection: enabled and forced; runtime role lacks ownership and bypass.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Implement the directory resolver for user, shop slug, membership, and branch grants.
2. Enter `TenantContext` for branch reads and keep platform access separate.
3. Add owner and front-desk authorization policies with explicit branch checks.
4. Add feature tests for Alpha owner, Alpha Main-only desk, Beta, and a platform admin without membership.
5. Run `composer test` and `composer lint`; record results in `logs/progress.md`.
6. Continue with F02-05 authentication integration.

## Files most relevant to the next action

- `app/Tenancy/TenantContext.php`
- `app/Models/Shop.php`
- `app/Models/ShopMembership.php`
- `app/Models/Branch.php`
- `app/Models/MembershipBranchGrant.php`
- `app/Enums/MembershipRole.php`
- `tests/Feature/TenantDirectoryTest.php`
- `tests/Feature/BranchRowLevelSecurityTest.php`
- `docs/fixtures.md`
- `docs/technical-design.md` sections 3-4
- `docs/decisions.md` ADR-015 to ADR-017
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

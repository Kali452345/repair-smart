# Repair Smart Handoff

## Current phase

**Phase 00 and Phase 01 are complete.** Phase 01 closed with a recorded exception: F01-07 clean-checkout verification passed locally, while F01-06 GitHub Actions execution is deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)). **Next task: F02-01 Migrate identities and tenant directory.**

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F02-01 in the [phased plan](../docs/phased-implementation-plan.md#f02-01-migrate-identities-and-tenant-directory).
2. Read [Routes and permissions](../docs/technical-design.md#3-routes-and-permissions), [Tenant context](../docs/technical-design.md#4-tenant-context-and-security-boundaries), and [Data model](../docs/technical-design.md#5-data-model-and-constraints).
3. Read [Staging fixtures](../docs/fixtures.md) for the Alpha/Beta identities and the cross-shop grant rejection.
4. Inspect `database/migrations`, `app/Models`, and the runtime/migrator role scripts before changing schema.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: F01-07 setup fixes; see `git log --oneline -5`
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the F01-07 documentation checkpoint after commit/push.

## Phase 01 result

- F01-07 clean worktree: `/home/ubuntu/.cache/opencode/f01-07-clean-checkout`, detached at `0299abd` (removed after verification).
- Documented steps passed: `composer install`, key generation, `npm ci`, `npm run build`, role setup, `migrate:fresh`, runtime grants, test database setup, `composer test` (4 tests/9 assertions), `composer lint`, `GET /` 200, `GET /up` 200.
- Two setup bugs were found and fixed:
  - `php artisan key:generate` was documented before `composer install`.
  - `.env.example` used the removed `repair_smart_local` role instead of `repair_smart_runtime`.
- Evidence logs: `/home/ubuntu/.cache/opencode/f01-07-clean-checkout.log` and `/home/ubuntu/.cache/opencode/f01-07-serve.log`.

## Deferred CI gate

GitHub Actions still cannot start any workflow. Runs end in `startup_failure` with zero jobs because of the owner's GitHub billing issue. The workflow, pins, and local equivalents are committed and must be run and inspected before staging or launch. Do not describe CI as green. See [logs/errors.md](errors.md).

## Completed features

- Laravel 13.42.0 scaffold with Composer and npm lockfiles.
- Two-role PostgreSQL local/test databases; runtime DML allowed, schema changes denied.
- Public landing, public Vite bundle, `/up` liveness.
- PHPUnit on isolated PostgreSQL; Pint; Composer test/lint scripts.
- CI workflow ready with synthetic credentials and dependency caches.
- Documented clean-checkout setup verified from a fresh worktree.
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F02-01 Migrate identities and tenant directory.

### F02-01 requirements

- Add the shop directory, memberships, branches, and branch grants in dependency order.
- Use application-generated UUIDs for shop and business records.
- Add uniqueness, roles, active flags, and shop-matching composite references.
- Establish the narrow access-directory fields used before tenant context.
- Prove migrations work on a fresh database and that a grant or branch reference belonging to another shop is rejected by PostgreSQL.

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

## Last change

2026-11-10: verified F01-07 from a clean worktree, fixed the key-generation order and `.env.example` runtime role, added ADR-014 for the owner-approved CI deferral, and closed Phase 01.

## Last test

- Clean worktree: `composer test` 4 tests/9 assertions passed; `composer lint` passed.
- Clean worktree smoke: `/` and `/up` returned 200; hashed public assets present.
- GitHub Actions: all runs `startup_failure`, zero jobs, no logs.
- Actionlint: passed.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Implement F02-01 migrations, models, and factories for shops, memberships, branches, and membership branch grants.
2. Add PostgreSQL constraints and tests proving cross-shop branch grants and cross-shop branch references are rejected.
3. Run `php artisan migrate:fresh`, `composer test`, and `composer lint`; record results in `logs/progress.md`.
4. Continue with F02-02 transaction-scoped tenant context.

## Files most relevant to the next action

- `database/migrations/`
- `app/Models/`
- `database/factories/`
- `tests/Feature/`
- `docs/technical-design.md` sections 3-5
- `docs/fixtures.md`
- `docs/decisions.md` (ADR-012, ADR-013, ADR-014)
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

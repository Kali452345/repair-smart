# Repair Smart Handoff

## Current phase

**Phase 00 is complete and the gate is closed. F01-01 through F01-05 are complete.** The next task is **F01-06 Add continuous integration** in Phase 01.

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and task F01-06 in the [phased plan](../docs/phased-implementation-plan.md#f01-06-add-continuous-integration).
2. Read [Launch acceptance checks](../docs/testing.md), [Verification and release ownership](../docs/verification-and-release.md), [Local development](../docs/local-development.md), and [Toolchain baseline](../docs/toolchain.md).
3. F01-06 adds GitHub Actions for locked installs, PostgreSQL provisioning, the same migrator/runtime roles, migrations, application tests, build, and Pint.
4. Preserve the two-role database setup, lockfiles, public bundle, test database, and project docs.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- F01-05 checkpoint: `92a0357` (`Set up F01-05 PostgreSQL tests and Pint checks`)
- F01-04 checkpoint: `c48e189` (`Add F01-04 public landing and Vite build`)
- F01-03 checkpoint: `1334fae` (`Configure F01-03 PostgreSQL migrator and runtime roles`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: clean after the F01-05 checkpoint and this handoff follow-up. No application-specific domain features yet.

## Last verification

F01-05 test-runner verification completed on 2026-11-10:

- `composer test` and `php artisan test` pass: 4 tests, 9 assertions.
- `vendor/bin/pint --test` and `composer lint` pass.
- PHPUnit uses PostgreSQL database `repair_smart_test`, not SQLite.
- `tests/TestCase.php` forces the test connection before boot, preventing a shell-exported local DB name from redirecting tests.
- `tests/Feature/PostgresConnectionTest.php` asserts the `pgsql` driver, `repair_smart_test`, a successful `select 1`, and PostgreSQL 18.6.
- The public landing and `/up` have feature coverage.
- A stopped PostgreSQL cluster causes the test to fail with `SQLSTATE[08006]` connection refused; it does not fall back to SQLite.
- The test database setup script creates/refreshes `repair_smart_test`, applies roles, migrates, and grants runtime access.

## Test runner baseline

- Test database: `repair_smart_test`.
- Migrator: `repair_smart_migrator`; runtime: `repair_smart_runtime`.
- `phpunit.xml`: `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=repair_smart_test`.
- `tests/TestCase.php` forces the same values before application boot.
- Setup and checks:
  ```shell
  set -a
  . /home/ubuntu/.config/repair-smart/local-db.env
  . /home/ubuntu/.config/repair-smart/migrator-db.env
  set +a
  ./scripts/setup-test-database.sh
  composer test
  composer lint
  ```
- TypeScript and browser runners remain deferred to F07-01: `npm run typecheck`, `npm run test:unit`, and `npm run test:e2e`.

## Local database roles

| Role | Purpose | Privileges |
|---|---|---|
| `repair_smart_migrator` | Migrations and schema ownership | Database/schema owner; `CREATE` on `public`; no superuser/createdb/createrole/bypassrls |
| `repair_smart_runtime` | Application and test runtime | Connect, schema usage, table DML, sequence usage; no schema/database `CREATE`; no ownership; no bypassrls |

- Local database: `repair_smart_local`; test database: `repair_smart_test`.
- Runtime credentials: `/home/ubuntu/.config/repair-smart/local-db.env`, mode `600`.
- Migration credentials: `/home/ubuntu/.config/repair-smart/migrator-db.env`, mode `600`.
- Application default: `pgsql`.
- Migration connection: `pgsql_migration`, shell-only `DB_MIGRATION_*`.
- Setup SQL: `database/setup/roles.sql` and `database/setup/runtime-grants.sql`.
- Setup scripts: `scripts/setup-database-roles.sh`, `scripts/grant-runtime-access.sh`, and `scripts/setup-test-database.sh`.
- Runtime DML works; `CREATE TABLE`/`ALTER TABLE`/`CREATE SCHEMA` are denied.
- The local runtime password was rotated after an accidental session-log exposure; see `logs/errors.md`.

## Application scaffold and environment

- Laravel Framework 13.42.0 with the official 13.11.0 skeleton.
- `composer.json` requires `php: ^8.4` and pins `config.platform.php` to `8.4.27`.
- `.nvmrc` pins Node `24.22.2`; `packageManager` pins npm `11.19.1`.
- `composer.lock` and `package-lock.json` are committed.
- `.env.example` uses PostgreSQL, database sessions/cache/queue, log mail, and private local storage.
- Public entry: `GET /` -> `resources/views/public/home.blade.php`; `GET /up` -> health route.
- Public bundle: `resources/css/public.css` and `resources/js/public.js`; counter entry remains reserved for F07-01; Filament assets remain separate.
- `npm run build` emits `public/build/`, which is ignored by Git.

## Local environment

| Component | Installed version | Path / note |
|---|---|---|
| PHP CLI | 8.4.27 NTS | `/usr/bin/php` -> `/usr/bin/php8.4` |
| PHP extensions | Required set present | Includes `pdo_pgsql`, `pgsql`, `intl`, `gd`, `mbstring`, `xml`, `zip` |
| Composer | 2.11.2 | `/usr/local/bin/composer`; platform pinned |
| Node.js | 24.22.2 | `/usr/local/bin/node`; `.nvmrc` pin |
| npm | 11.19.1 | `packageManager` pin; app lockfile committed |
| PostgreSQL client/server | 18.6 | Cluster `18/main`, port `5432` |
| Local database | `repair_smart_local` | Owner `repair_smart_migrator`; runtime login |
| Test database | `repair_smart_test` | Same roles; isolated from local data |
| Local `.env` | Mode `600`, ignored | Runtime credentials only |
| Laravel CLI | 13.42.0 | `php artisan --version` |
| Public build | Vite 8.3.7 | `public/build/` generated, ignored |

PostgreSQL start/stop:

```shell
sudo pg_ctlcluster 18 main start
sudo pg_ctlcluster 18 main stop
pg_isready -h 127.0.0.1 -p 5432
```

The host does not rely on `systemd` for this service, so the database does not start automatically after a reboot. Start `18/main` before local checks. Full setup and reset details are in [docs/local-development.md](../docs/local-development.md).

The host `/tmp` tmpfs quota was exhausted during F00-03. PHP temp directories are redirected to `/home/ubuntu/.cache/php-tmp`; downloads and npm temp work use home-cache paths. See [logs/errors.md](errors.md) and [docs/local-development.md](../docs/local-development.md). Do not delete session-harness files under `/tmp/opencode`.

## Toolchain baseline

| Component | Exact pin | Local status |
|---|---|---|
| PHP | 8.4.27 | Installed, Composer platform pinned |
| Composer | 2.11.2 | Installed and verified |
| Laravel framework | 13.42.0 | Scaffolded, installed, locked |
| Laravel skeleton | 13.11.0 | Applied at F01-01 |
| Filament | 5.11.2 | Not installed yet; F03-01 |
| Node.js | 24.22.2 | Installed and `.nvmrc` pinned |
| npm | 11.19.1 | Installed, `packageManager` pinned, lockfile committed |
| PostgreSQL | 18.6 | Installed and verified |
| Vite | 8.3.7 | Locked; production build verified |
| `laravel-vite-plugin` | 3.2.1 | Locked |
| Tailwind CSS | 4.3.5 | Locked |
| `@tailwindcss/vite` | 4.3.5 | Locked |

- Canonical local verification host: Ubuntu 26.04.1 LTS.
- CI: documented GitHub Actions plan on Ubuntu 24.04; not implemented or verified yet.
- Windows 11: documented installation path only; not verified.

## Working features

- Project memory, launch brief, technical design, phased plan, decisions, launch boundaries, fixture inventory, external-input register, verification ownership, reporting templates, pilot-feedback log, toolchain baseline, architecture, and local development documentation exist.
- Laravel 13.42.0 scaffold is installed; the Laravel CLI works.
- The application boots with PostgreSQL, database queue/cache/session, log mail, and private local storage.
- Separate migrator and runtime PostgreSQL roles are configured; runtime DML works and schema changes are denied.
- Public landing, public Tailwind/Vite bundle, and `/up` liveness route work.
- PHPUnit and Pint pass; the test suite uses an isolated PostgreSQL database and fails on a database outage.
- Composer and npm lockfiles are committed; clean installs from both pass.
- No application-specific domain features exist yet.

## In progress

- F01-06: add GitHub Actions for locked installs, PostgreSQL service/setup with the same two roles, migrations, tests, build, Pint, and dependency caching.

## Broken or risky areas

- CI is not implemented or verified yet.
- Windows tooling remains unverified.
- TypeScript and browser test runners are not configured yet; F07-01 adds them with the counter entry.
- The local runtime password was rotated after an accidental session-log exposure; see `logs/errors.md` and keep secret files unprinted.
- PHP 8.4 leaves active support on 2026-12-31; security support continues to 2028-12-31.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- PostgreSQL does not auto-start after reboot on this host; start the cluster manually.
- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. It was not activated during F00-03.
- The host `/tmp` quota is tight; use the documented home-cache temp paths.
- External inputs remain open; see [docs/external-inputs.md](../docs/external-inputs.md).

## Last change

2026-11-10: completed F01-05 and committed it as `92a0357`. Added the isolated PostgreSQL test database and setup script, forced the test connection in `tests/TestCase.php`, added the PostgreSQL smoke test and public-entry coverage, established PHPUnit/Pint/Composer commands, and verified a database-down failure.

## Last test

F01-05 commands: `./scripts/setup-test-database.sh`, `composer test`, `php artisan test`, `vendor/bin/pint --test`, `composer lint`, a stopped-PostgreSQL failure run, and a restored-cluster pass. Results: 4 tests, 9 assertions; Pint passed; database-down failed with `SQLSTATE[08006]`.

## Known blockers

- None for F01-06.
- External inputs remain pending for staging and launch gates.

## Recommended next task

**F01-06 Add continuous integration.** Add GitHub Actions for locked Composer and npm installs, PostgreSQL 18.6 provisioning, the same migrator/runtime roles, the isolated test database, migrations, `composer test`, `composer lint`, and `npm run build`. Cache by `composer.lock` and `package-lock.json`. Keep CI credentials synthetic and verify a deliberately failing check before treating the workflow as green.

## Files most relevant to F01-06

- `.github/workflows/` (new)
- `scripts/setup-database-roles.sh`, `scripts/setup-test-database.sh`, `scripts/grant-runtime-access.sh`
- `database/setup/roles.sql`, `database/setup/runtime-grants.sql`
- `composer.json`, `composer.lock`
- `package.json`, `package-lock.json`
- `phpunit.xml`
- `docs/verification-and-release.md`
- `docs/testing.md`
- `logs/progress.md` and `logs/handoff.md`

## Checkpoints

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

F01-05 is committed. This handoff update is a documentation-only follow-up; the working tree is clean once it is committed. Start F01-06 from the handoff state above.

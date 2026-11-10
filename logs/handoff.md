# Repair Smart Handoff

## Current phase

**Phase 00 is complete and the gate is closed. F01-01 through F01-03 are complete.** The next task is **F01-04 Add the base web and build entry points** in Phase 01.

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and task F01-04 in the [phased plan](../docs/phased-implementation-plan.md#f01-04-add-the-base-web-and-build-entry-points).
2. Read [Local development](../docs/local-development.md), [Toolchain baseline](../docs/toolchain.md), and the [Routes and permissions](../docs/technical-design.md#3-routes-and-permissions) section.
3. F01-04 adds the minimal public landing, shared public Tailwind styles, the Vite build, and `/up` liveness. Remove the skeleton's Bunny font directive and third-party font assets so public pages remain local-only.
4. Preserve the two-role PostgreSQL setup, lockfiles, Phase 00 evidence, and existing docs.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- F01-03 checkpoint: `1334fae` (`Configure F01-03 PostgreSQL migrator and runtime roles`)
- F01-02 checkpoint: `8665bab` (`Configure F01-02 repeatable environment and lockfiles`)
- F01-01 checkpoint: `1c3b259` (`Scaffold F01-01 Laravel application`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: clean after the F01-03 checkpoint and this handoff follow-up. No application-specific domain features yet.

## Last verification

F01-03 PostgreSQL role verification completed on 2026-11-10:

- `repair_smart_migrator` owns database `repair_smart_local` and schema `public`.
- `repair_smart_runtime` is the application default login.
- Both roles have `rolsuper=false`, `rolcreatedb=false`, `rolcreaterole=false`, and `rolbypassrls=false`.
- Runtime schema `CREATE` is false; runtime database `CREATE` is false; schema `USAGE` is true.
- Runtime has `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on `users`, and `USAGE` on `users_id_seq`.
- Runtime can `SELECT` from `migrations` but cannot `INSERT`, `UPDATE`, or `DELETE`.
- Runtime insert/read/update/delete test passed with a synthetic user, then removed the row.
- Runtime `CREATE TABLE`, `ALTER TABLE users`, and `CREATE SCHEMA` were denied.
- `php artisan migrate:fresh --database=pgsql_migration` ran all three skeleton migrations successfully.
- `php artisan migrate:status --database=pgsql_migration` shows all migrations ran.
- The role setup and runtime grants are idempotent; a second run and runtime probe passed.
- The old temporary `repair_smart_local` role was removed.

## Local database roles

| Role | Purpose | Privileges |
|---|---|---|
| `repair_smart_migrator` | Migrations and schema ownership | Database/schema owner; `CREATE` on `public`; no superuser/createdb/createrole/bypassrls |
| `repair_smart_runtime` | Application default | Connect, schema usage, table DML, sequence usage; no schema/database `CREATE`; no ownership; no bypassrls |

- Database: `repair_smart_local`, host `127.0.0.1`, port `5432`.
- Runtime credentials: `/home/ubuntu/.config/repair-smart/local-db.env`, mode `600`, outside the repo.
- Migration credentials: `/home/ubuntu/.config/repair-smart/migrator-db.env`, mode `600`, outside the repo.
- Runtime `.env` contains only the runtime credentials. Migration credentials are exported only in a migration shell.
- Application default connection: `pgsql`.
- Migration-only connection: `pgsql_migration`, using `DB_MIGRATION_*`.
- Setup SQL: `database/setup/roles.sql` and `database/setup/runtime-grants.sql`.
- Setup scripts: `scripts/setup-database-roles.sh` and `scripts/grant-runtime-access.sh`.
- CI will use the same SQL/scripts with `PSQL_MODE=direct`; F01-06 wires the workflow.

### Migration workflow

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
. /home/ubuntu/.config/repair-smart/migrator-db.env
set +a

./scripts/setup-database-roles.sh
php artisan migrate:fresh --database=pgsql_migration --force
./scripts/grant-runtime-access.sh
```

For incremental migrations use `php artisan migrate --database=pgsql_migration` or `composer migrate` with the migration environment exported. Do not run migrations on the runtime connection.

## Application scaffold and environment

- Laravel Framework 13.42.0 with the official 13.11.0 skeleton.
- `composer.json` requires `php: ^8.4` and pins `config.platform.php` to `8.4.27`.
- `.nvmrc` pins Node `24.22.2`; `packageManager` pins npm `11.19.1`.
- `composer.lock` and `package-lock.json` are committed.
- `.env.example` uses PostgreSQL, database sessions/cache/queue, log mail, and private local storage.
- Skeleton migrations created `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, and `migrations`.
- `phpunit.xml` still uses SQLite; F01-05 replaces that with the PostgreSQL test runner.
- The default Laravel welcome page, Bunny font directive, and third-party font asset remain; F01-04 replaces them.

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
| Local `.env` | Mode `600`, ignored | Runtime credentials only |
| Laravel CLI | 13.42.0 | `php artisan --version` |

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
| Vite | 8.3.7 | Locked; build pending F01-04 |
| `laravel-vite-plugin` | 3.2.1 | Locked |
| Tailwind CSS | 4.3.5 | Locked |
| `@tailwindcss/vite` | 4.3.5 | Locked |

- Canonical local verification host: Ubuntu 26.04.1 LTS.
- CI: documented GitHub Actions plan on Ubuntu 24.04; not implemented or verified yet.
- Windows 11: documented installation path only; not verified.

## Working features

- Project memory, launch brief, technical design, phased plan, decisions, launch boundaries, fixture inventory, external-input register, verification ownership, reporting templates, pilot-feedback log, toolchain baseline, and local development documentation exist.
- Laravel 13.42.0 scaffold is installed; the Laravel CLI and `/` route work.
- The application boots with PostgreSQL, database queue/cache/session, log mail, and private local storage.
- Separate migrator and runtime PostgreSQL roles are configured; runtime DML works and schema changes are denied.
- Composer and npm lockfiles are committed; clean installs from both pass.
- No application-specific domain features exist yet.

## In progress

- F01-04: add a minimal Blade landing page, shared public Tailwind styles, the Vite build, and `/up` liveness; remove the skeleton welcome/Bunny font defaults.

## Broken or risky areas

- `phpunit.xml` still uses SQLite; F01-05 must configure the PostgreSQL test runner.
- The default Laravel welcome page and third-party font directive remain; F01-04 replaces them.
- The local `.env` has a generated key and runtime password; it is ignored and mode `600`, but must never be committed or shared.
- Migration credentials are shell-only and must stay out of the runtime `.env`.
- Windows and CI toolchain paths remain unverified.
- PHP 8.4 leaves active support on 2026-12-31; security support continues to 2028-12-31.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- PostgreSQL does not auto-start after reboot on this host; start the cluster manually.
- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. It was not activated during F00-03.
- The host `/tmp` quota is tight; use the documented home-cache temp paths.
- External inputs remain open; see [docs/external-inputs.md](../docs/external-inputs.md).

## Last change

2026-11-10: completed F01-03 and committed it as `1334fae`. Split PostgreSQL access into migrator and runtime roles, added the migration-only connection and setup scripts, migrated the database as the migrator, applied runtime grants, and verified runtime DML plus denied schema changes.

## Last test

F01-03 commands: role setup and rerun, `pg_roles`/ownership/privilege queries, `migrate:fresh --database=pgsql_migration --force`, `migrate:status --database=pgsql_migration`, runtime user insert/read/update/delete, runtime `CREATE TABLE`/`ALTER TABLE`/`CREATE SCHEMA` denial, and a denied runtime write to `migrations`. All passed.

## Known blockers

- None for F01-04.
- External inputs remain pending for staging and launch gates.

## Recommended next task

**F01-04 Add the base web and build entry points.** Replace the default Laravel welcome page with a minimal public landing, add shared public Tailwind styles, configure the Vite build without the Bunny font/third-party asset directive, and verify `/up` liveness and the compiled landing page on a fresh boot. Keep the public, counter, and admin asset paths separate.

## Files most relevant to F01-04

- `routes/web.php`
- `resources/views/welcome.blade.php`
- `resources/css/app.css`
- `resources/js/app.js`
- `vite.config.js`
- `package.json`, `package-lock.json`
- `docs/local-development.md`
- `docs/phased-implementation-plan.md` (F01-04)
- `logs/progress.md` and `logs/handoff.md`

## Checkpoints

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

F01-03 is committed. This handoff update is a documentation-only follow-up; the working tree is clean once it is committed. Start F01-04 from the handoff state above.

# Repair Smart Handoff

## Current phase

**Phase 00 is complete and the gate is closed. F01-01 through F01-04 are complete.** The next task is **F01-05 Set up test runners and style checks** in Phase 01.

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and task F01-05 in the [phased plan](../docs/phased-implementation-plan.md#f01-05-set-up-test-runners-and-style-checks).
2. Read [Local development](../docs/local-development.md), [Toolchain baseline](../docs/toolchain.md), and [Launch acceptance checks](../docs/testing.md).
3. F01-05 establishes Laravel PHPUnit and Pint checks, a PostgreSQL application smoke test, and scripts for TypeScript strict checking when the counter runner exists.
4. Preserve the two-role PostgreSQL setup, public bundle, lockfiles, and project docs.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- F01-04 checkpoint: `c48e189` (`Add F01-04 public landing and Vite build`)
- F01-03 checkpoint: `1334fae` (`Configure F01-03 PostgreSQL migrator and runtime roles`)
- F01-02 checkpoint: `8665bab` (`Configure F01-02 repeatable environment and lockfiles`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: clean after the F01-04 checkpoint and this handoff follow-up. No application-specific domain features yet.

## Last verification

F01-04 public entry verification completed on 2026-11-10:

- `npm run build` exits 0 and emits `public/build/manifest.json`, public CSS, and public JS.
- Public CSS is 16.68 kB (4.16 kB gzip); public JS is 0.00 kB.
- The manifest maps `resources/css/public.css` and `resources/js/public.js`.
- No `@font-face`, Bunny, Google Fonts, or Instrument Sans references remain.
- `php artisan route:list --path=up` shows the `GET|HEAD up` health route.
- `php artisan serve` returns HTTP 200 for `/` and `/up`.
- The compiled landing includes the `Repair tracking for electronics shops.` heading and the built asset URLs.
- Chrome headless at 360x800 and 1280x800 rendered the landing without overflow.
- `git diff --check` passes.

## Public entry points

- `GET /` -> `resources/views/public/home.blade.php`.
- `GET /up` -> Laravel health route.
- Public CSS -> `resources/css/public.css`.
- Public JS -> `resources/js/public.js`.
- Future counter entry -> `resources/counter`, reserved for F07-01.
- Filament assets remain in Filament's own paths and are not included in the public entry.
- Build output -> `public/build/`, ignored by Git.

The landing only includes the Vite bundle when a build manifest or dev-server hot file exists. This keeps unbundled PHP smoke tests usable while still verifying the production build.

## Local database roles

| Role | Purpose | Privileges |
|---|---|---|
| `repair_smart_migrator` | Migrations and schema ownership | Database/schema owner; `CREATE` on `public`; no superuser/createdb/createrole/bypassrls |
| `repair_smart_runtime` | Application default | Connect, schema usage, table DML, sequence usage; no schema/database `CREATE`; no ownership; no bypassrls |

- Database: `repair_smart_local`, host `127.0.0.1`, port `5432`.
- Runtime credentials: `/home/ubuntu/.config/repair-smart/local-db.env`, mode `600`.
- Migration credentials: `/home/ubuntu/.config/repair-smart/migrator-db.env`, mode `600`.
- Application default: `pgsql`.
- Migration connection: `pgsql_migration`, shell-only `DB_MIGRATION_*`.
- Setup SQL: `database/setup/roles.sql` and `database/setup/runtime-grants.sql`.
- Setup scripts: `scripts/setup-database-roles.sh` and `scripts/grant-runtime-access.sh`.
- Migrations ran successfully; runtime DML works and `CREATE TABLE`/`ALTER TABLE`/`CREATE SCHEMA` are denied.

## Application scaffold and environment

- Laravel Framework 13.42.0 with the official 13.11.0 skeleton.
- `composer.json` requires `php: ^8.4` and pins `config.platform.php` to `8.4.27`.
- `.nvmrc` pins Node `24.22.2`; `packageManager` pins npm `11.19.1`.
- `composer.lock` and `package-lock.json` are committed.
- `.env.example` uses PostgreSQL, database sessions/cache/queue, log mail, and private local storage.
- `phpunit.xml` still uses SQLite; F01-05 replaces that with the PostgreSQL test runner.
- No third-party font assets remain in the public entry.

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
- Composer and npm lockfiles are committed; clean installs from both pass.
- No application-specific domain features exist yet.

## In progress

- F01-05: establish Laravel PHPUnit and Pint checks, a PostgreSQL application smoke test, and scripts for TypeScript strict checking when the counter runner exists.

## Broken or risky areas

- `phpunit.xml` still uses SQLite; F01-05 must configure the PostgreSQL test runner and prove a failed connection is visible.
- Composer setup and migration tests still need the PostgreSQL test connection configured.
- Windows and CI toolchain paths remain unverified.
- PHP 8.4 leaves active support on 2026-12-31; security support continues to 2028-12-31.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- PostgreSQL does not auto-start after reboot on this host; start the cluster manually.
- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. It was not activated during F00-03.
- The host `/tmp` quota is tight; use the documented home-cache temp paths.
- External inputs remain open; see [docs/external-inputs.md](../docs/external-inputs.md).

## Last change

2026-11-10: completed F01-04 and committed it as `c48e189`. Replaced the skeleton welcome with a minimal public landing, moved public CSS/JS/view assets to public paths, removed the Bunny font/third-party asset directive, built the Vite bundle, and verified `/` and `/up` from the compiled build.

## Last test

F01-04 commands: `npm run build`, route inspection for `/` and `/up`, `php artisan serve`, HTTP checks for `/` and `/up`, compiled asset URL inspection, external-font scan, and `git diff --check`. All passed.

## Known blockers

- None for F01-05.
- External inputs remain pending for staging and launch gates.

## Recommended next task

**F01-05 Set up test runners and style checks.** Configure `phpunit.xml` to use PostgreSQL with the runtime/migrator role shape, add the initial application smoke test that proves a real database connection rather than silently falling back to SQLite, establish `php artisan test` and `vendor/bin/pint --test`, and document the expected commands and fixtures. Add the TypeScript strict-check script when the counter runner exists.

## Files most relevant to F01-05

- `phpunit.xml`
- `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`, `tests/TestCase.php`
- `composer.json`
- `.env.example`
- `docs/testing.md`
- `docs/local-development.md`
- `docs/verification-and-release.md`
- `database/setup/roles.sql`, `database/setup/runtime-grants.sql`
- `logs/progress.md` and `logs/handoff.md`

## Checkpoints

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

F01-04 is committed. This handoff update is a documentation-only follow-up; the working tree is clean once it is committed. Start F01-05 from the handoff state above.

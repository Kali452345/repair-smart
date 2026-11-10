# Repair Smart Handoff

## Current phase

**Phase 00 is complete and the gate is closed. F01-01 and F01-02 are complete.** The next task is **F01-03 Set up PostgreSQL migration and runtime connections** in Phase 01.

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and task F01-03 in the [phased plan](../docs/phased-implementation-plan.md#f01-03-set-up-postgresql-migration-and-runtime-connections).
2. Read [Local development](../docs/local-development.md), [Toolchain baseline](../docs/toolchain.md), and the [Tenant context and security boundaries](../docs/technical-design.md#4-tenant-context-and-security-boundaries) section.
3. F01-03 creates separate migration and runtime PostgreSQL roles. Do not reuse the temporary F00-03 owner role as the application default.
4. Keep the Phase 00 evidence, docs, and lockfiles intact.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- F01-02 checkpoint: `8665bab` (`Configure F01-02 repeatable environment and lockfiles`)
- F01-01 checkpoint: `1c3b259` (`Scaffold F01-01 Laravel application`)
- F00-06 checkpoint: `363ed45` (`Freeze F00-06 verification and release ownership`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: clean after the F01-02 checkpoint and this handoff follow-up. No application-specific domain features yet.

## Last verification

F01-02 environment verification completed on 2026-11-10:

- `.env.example` uses PostgreSQL, database sessions/cache/queue, log mail, and private local storage.
- Local `.env` was created from the example, filled from `/home/ubuntu/.config/repair-smart/local-db.env`, made mode `600`, and ignored by Git.
- Application key generated successfully.
- `php artisan config:show` reports `pgsql`, `local`, `database`, and `log`.
- `php artisan db:show --database=pgsql` connects to PostgreSQL 18.6, database `repair_smart_local`, with zero tables.
- Composer install from `composer.lock` succeeds after deleting `vendor/`.
- npm `ci` succeeds from `package-lock.json` after deleting `node_modules/`.
- `composer check-platform-reqs` passes on PHP 8.4.27.
- Locked versions: Laravel 13.42.0, Vite 8.3.7, `laravel-vite-plugin` 3.2.1, Tailwind CSS 4.3.5, `@tailwindcss/vite` 4.3.5.
- No migrations were run; F01-03 owns schema creation and role separation.

## Application scaffold and environment

- Laravel Framework 13.42.0 with the official 13.11.0 skeleton.
- `composer.json` requires `php: ^8.4` and pins `config.platform.php` to `8.4.27`.
- `.nvmrc` pins Node `24.22.2`; `packageManager` pins npm `11.19.1`.
- `composer.lock` and `package-lock.json` are committed.
- `.env.example` uses `DB_CONNECTION=pgsql`, `DB_DATABASE=repair_smart_local`, `DB_USERNAME=repair_smart_local`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, `MAIL_MAILER=log`, and `FILESYSTEM_DISK=local`.
- The private local disk is `storage/app/private`.
- The default Laravel welcome page, Bunny font directive, and SQLite PHPUnit settings remain for later tasks. F01-04 replaces the landing/assets; F01-05 configures the PostgreSQL test runner.

## Local environment

| Component | Installed version | Path / note |
|---|---|---|
| PHP CLI | 8.4.27 NTS | `/usr/bin/php` -> `/usr/bin/php8.4` |
| PHP extensions | Required set present | Includes `pdo_pgsql`, `pgsql`, `intl`, `gd`, `mbstring`, `xml`, `zip` |
| Composer | 2.11.2 | `/usr/local/bin/composer`; platform pinned to PHP 8.4.27 |
| Node.js | 24.22.2 | `/usr/local/bin/node`; `.nvmrc` pin |
| npm | 11.19.1 | `packageManager` pin; `package-lock.json` generated |
| PostgreSQL client/server | 18.6 | Cluster `18/main`, port `5432` |
| Local database | `repair_smart_local` | Temporary owner role `repair_smart_local` |
| Local credentials | Synthetic, mode `600` | `/home/ubuntu/.config/repair-smart/local-db.env`, outside the repo |
| Local `.env` | Mode `600`, ignored | Populated from `.env.example` plus the local secret |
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
| npm | 11.19.1 | Installed, `packageManager` pinned, lockfile generated |
| PostgreSQL | 18.6 | Installed and verified |
| Vite | 8.3.7 | Locked in `package-lock.json`; build pending F01-04 |
| `laravel-vite-plugin` | 3.2.1 | Locked in `package-lock.json` |
| Tailwind CSS | 4.3.5 | Locked in `package-lock.json` |
| `@tailwindcss/vite` | 4.3.5 | Locked in `package-lock.json` |

- Canonical local verification host: Ubuntu 26.04.1 LTS.
- CI: documented GitHub Actions plan on Ubuntu 24.04; not implemented or verified yet.
- Windows 11: documented installation path only; not verified.

## Working features

- Project memory, launch brief, technical design, phased plan, decisions, launch boundaries, fixture inventory, external-input register, verification ownership, reporting templates, pilot-feedback log, toolchain baseline, and local development documentation exist.
- Laravel 13.42.0 scaffold is installed; the Laravel CLI and `/` route work.
- The application boots with PostgreSQL, database queue/cache/session, log mail, and private local storage.
- PHP, Composer, Node/npm, and PostgreSQL 18.6 are installed and verified locally.
- Composer and npm lockfiles are committed; clean installs from both pass.
- No application-specific domain features exist yet.

## In progress

- F01-03: create separate migrator and runtime PostgreSQL roles, make runtime the application default, grant only required schema and sequence access, and prove the runtime cannot create or alter schema.

## Broken or risky areas

- The local database still uses the temporary F00-03 owner role. F01-03 must replace it with separate migration and runtime roles.
- `phpunit.xml` still uses SQLite; F01-05 must configure the PostgreSQL test runner.
- The default welcome page and Bunny font directive remain. F01-04 must provide the minimal public landing and remove third-party font assets.
- The local `.env` has a generated key and local password; it is ignored and mode `600`, but must never be committed or shared.
- Windows and CI toolchain paths remain unverified.
- PHP 8.4 leaves active support on 2026-12-31; security support continues to 2028-12-31.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- PostgreSQL does not auto-start after reboot on this host; start the cluster manually.
- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. It was not activated during F00-03.
- The host `/tmp` quota is tight; use the documented home-cache temp paths.
- External inputs remain open; see [docs/external-inputs.md](../docs/external-inputs.md).

## Last change

2026-11-10: completed F01-02 and committed it as `8665bab`. Configured `.env.example` for PostgreSQL and local services, pinned PHP 8.4.27 and Node 24.22.2/npm 11.19.1, generated Composer/npm lockfiles, generated a local application key, and documented local setup. The local `.env` remains ignored and mode `600`.

## Last test

F01-02 commands: `composer update --lock`, `composer validate --strict`, clean `composer install` after deleting `vendor/`, `composer check-platform-reqs`, `npm install`, clean `npm ci` after deleting `node_modules/`, `php artisan key:generate`, `php artisan config:show` for database/filesystems/queue/mail, `php artisan about`, and `php artisan db:show --database=pgsql`. No migrations or application tests have run.

## Known blockers

- None for F01-03.
- External inputs remain pending for staging and launch gates.

## Recommended next task

**F01-03 Set up PostgreSQL migration and runtime connections.** Create separate database owner/migrator and runtime roles for local development. Make the runtime connection the application default, grant only the required schema and sequence access, and keep the migrator credentials off the runtime path. Prove the runtime can read/write a permitted test table but cannot create or alter schema, and the migrator can run a clean migration. Mirror the role shape in CI when F01-06 adds it.

## Files most relevant to F01-03

- `docs/local-development.md`
- `docs/technical-design.md` (tenant context and database sections)
- `docs/security.md`
- `.env.example`
- `config/database.php`
- `composer.json`, `composer.lock`
- `database/migrations/`
- `logs/progress.md` and `logs/handoff.md`

## Checkpoints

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

F01-02 is committed. This handoff update is a documentation-only follow-up; the working tree is clean once it is committed. Start F01-03 from the handoff state above.

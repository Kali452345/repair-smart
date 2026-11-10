# Repair Smart Handoff

## Current phase

**Phase 00 is complete and the gate is closed. F01-01 is complete.** The next task is **F01-02 Configure repeatable environments** in Phase 01.

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and task F01-02 in the [phased plan](../docs/phased-implementation-plan.md#f01-02-configure-repeatable-environments).
2. Read [Toolchain baseline](../docs/toolchain.md), [Local development](../docs/local-development.md), and [Verification and release ownership](../docs/verification-and-release.md).
3. F01-02 configures the application environment and lockfiles. Do not start the tenant role split until F01-03.
4. Preserve the Phase 00 evidence and the existing project docs.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- F01-01 checkpoint: `1c3b259` (`Scaffold F01-01 Laravel application`)
- F00-06 checkpoint: `363ed45` (`Freeze F00-06 verification and release ownership`)
- F00-05 checkpoint: `995c213` (`Define F00-05 staging fixtures and external inputs`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: clean after the F01-01 checkpoint and this handoff follow-up. No application-specific feature code yet.

## Last verification

F01-01 scaffold verification completed on 2026-11-10:

- Official `laravel/laravel` 13.11.0 skeleton generated in a temporary directory.
- Resolved `laravel/framework` **13.42.0**, a same-minor patch update from the F00-02 pin of 13.40.0.
- Application files merged while preserving `AGENTS.md`, `CLAUDE.md`, `PROJECT_BRIEF.md`, `README.md`, `docs/`, `logs/`, and Git history.
- Skeleton's own `AGENTS.md`, `CLAUDE.md`, `README.md`, `.env`, and `vendor/` were not copied.
- `.gitignore` retained existing rules and added the skeleton's missing Laravel/editor rules.
- `composer install` completed from the scaffold lockfile.
- `php artisan --version` reports `Laravel Framework 13.42.0`.
- `php artisan route:list --except-vendor` shows `GET|HEAD /`.
- `composer check-platform-reqs` passes on PHP 8.4.27.
- `composer validate --strict` reports valid metadata.
- No `.env`, SQLite database, or application key was added to the repository.

## Phase 00 gate

Closed. F00-01 through F00-06 are complete:

- Toolchain pins and local prerequisites verified.
- Launch boundaries and defaults agreed.
- Fixture identities and external-input register prepared.
- Verification and release ownership frozen.
- Version baseline and fixture matrix ready.

## Application scaffold

- Laravel Framework 13.42.0 with the official 13.11.0 skeleton.
- Standard Laravel directories: `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, and `tests/`.
- `artisan`, `composer.json`, `composer.lock`, `package.json`, `phpunit.xml`, `vite.config.js`, `.env.example`, `.editorconfig`, `.gitattributes`, and `.npmrc` are present.
- The default skeleton uses Blade, Tailwind, and Vite; no second frontend stack was added.
- The default Laravel welcome page, SQLite `.env.example`, SQLite PHPUnit settings, and Bunny font directive are still skeleton defaults to replace in later tasks.

## Local environment

| Component | Installed version | Path / note |
|---|---|---|
| PHP CLI | 8.4.27 NTS | `/usr/bin/php` -> `/usr/bin/php8.4` |
| PHP extensions | Required set present | Includes `pdo_pgsql`, `pgsql`, `intl`, `gd`, `mbstring`, `xml`, `zip` |
| Composer | 2.11.2 | `/usr/local/bin/composer`; signing keys present |
| Node.js | 24.22.2 | `/usr/local/bin/node` |
| npm | 11.19.1 | Bundled with Node 24.22.2 |
| PostgreSQL client/server | 18.6 | Cluster `18/main`, port `5432` |
| Local database | `repair_smart_local` | Owner role `repair_smart_local` (temporary) |
| Local credentials | Synthetic, mode `600` | `/home/ubuntu/.config/repair-smart/local-db.env`, outside the repo |
| Laravel CLI | 13.42.0 | `php artisan --version` from the repository |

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
| PHP | 8.4.27 | Installed and verified |
| Composer | 2.11.2 | Installed and verified |
| Laravel framework | 13.42.0 | Scaffolded, installed, and locked |
| Laravel skeleton | 13.11.0 | Applied at F01-01 |
| Filament | 5.11.2 | Not installed yet; F03-01 |
| Node.js | 24.22.2 | Installed and verified |
| npm | 11.19.1 | Installed and verified; app package-lock pending F01-02 |
| PostgreSQL | 18.6 | Installed and verified |
| Vite | 8.3.7 | Package range scaffolded; exact lock pending F01-02 |
| `laravel-vite-plugin` | 3.2.1 | Package range scaffolded; exact lock pending F01-02 |
| Tailwind CSS | 4.3.5 | Package range scaffolded; exact lock pending F01-02 |
| `@tailwindcss/vite` | 4.3.5 | Package range scaffolded; exact lock pending F01-02 |

- Canonical local verification host: Ubuntu 26.04.1 LTS.
- CI: documented GitHub Actions plan on Ubuntu 24.04; not implemented or verified yet.
- Windows 11: documented installation path only; not verified.

## Working features

- Project memory, launch brief, technical design, phased plan, decisions, launch boundaries, fixture inventory, external-input register, verification ownership, reporting templates, pilot-feedback log, toolchain baseline, and local development documentation exist.
- Laravel 13.42.0 scaffold is installed; the Laravel CLI and `/` route work.
- PHP, Composer, Node/npm, and PostgreSQL 18.6 are installed and verified locally.
- A disposable PostgreSQL database is running with synthetic local credentials.
- No application-specific domain features exist yet.

## In progress

- F01-02: configure repeatable PostgreSQL, queue, mail, storage, and application-key environments; pin the PHP platform; generate and inspect the npm lockfile; document local setup.

## Broken or risky areas

- `.env.example` and `phpunit.xml` still use SQLite defaults. F01-02/F01-05 must replace them with PostgreSQL configuration.
- The default welcome page and Bunny font directive remain. F01-04 must provide the minimal public landing and remove third-party font assets.
- Node application dependencies are not installed and `package-lock.json` does not exist yet. F01-02 must generate it.
- The local database uses one temporary owner role. F01-03 must create separate migration and runtime roles.
- Windows and CI toolchain paths remain unverified.
- PHP 8.4 leaves active support on 2026-12-31; security support continues to 2028-12-31.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- PostgreSQL does not auto-start after reboot on this host; start the cluster manually.
- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. It was not activated during F00-03.
- The host `/tmp` quota is tight; use the documented home-cache temp paths.
- External inputs remain open; see [docs/external-inputs.md](../docs/external-inputs.md).

## Last change

2026-11-10: completed F01-01 and committed it as `1c3b259`. Generated the official Laravel 13 skeleton, merged the application scaffold while preserving the project docs and Git history, installed dependencies, and verified the Laravel CLI. The resolved framework is 13.42.0; the patch update is recorded in `docs/toolchain.md` and ADR-007.

## Last test

F01-01 commands: `composer create-project`, `composer show laravel/framework`, `php artisan --version` (temp and repository), `composer install`, `php artisan route:list --except-vendor`, `composer check-platform-reqs`, and `composer validate --strict`. No application test suite has been configured yet.

## Known blockers

- None for F01-02.
- External inputs remain pending for staging and launch gates.

## Recommended next task

**F01-02 Configure repeatable environments.** Add safe example environment values for PostgreSQL, app URL, database queues, local mail, and private file storage. Pin the Composer platform PHP baseline, verify the Composer lockfile, generate and inspect the npm lockfile against the toolchain baseline, document `php artisan key:generate`, and record the local setup. Do not create the migration/runtime database role split until F01-03.

## Files most relevant to F01-02

- `.env.example`
- `composer.json`, `composer.lock`
- `package.json`, `package-lock.json`
- `phpunit.xml`
- `config/database.php`, `config/queue.php`, `config/mail.php`, `config/filesystems.php`
- `docs/toolchain.md`
- `docs/local-development.md`
- `docs/verification-and-release.md`
- `logs/progress.md` and `logs/handoff.md`

## Checkpoints

- `1c3b259` F01-01 Laravel application scaffold.
- `363ed45` F00-06 verification and release ownership.
- `995c213` F00-05 staging fixtures and external inputs.
- `e1fcdf7` F00-04 launch boundaries and pilot defaults.
- `d2dfb65` F00-03 local development prerequisites.
- `fa6f436` F00-01/F00-02 documentation and toolchain-pin checkpoint.
- `7746662` planning HEAD before F00-01/F00-02.
- `61c2575` detailed planning checkpoint.
- `c86c6dc` original scaffold checkpoint.

F01-01 is committed. This handoff update is a documentation-only follow-up; the working tree is clean once it is committed. Start F01-02 from the handoff state above.

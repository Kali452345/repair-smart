# Repair Smart Handoff

## Current phase

Phase 00 Project setup decisions. **F00-01, F00-02, and F00-03 are complete.** The next task is **F00-04 Confirm launch boundaries and defaults**. Planning is complete on `main`; application scaffolding starts at F01-01 after the Phase 00 gate.

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and task F00-04 in the [phased plan](../docs/phased-implementation-plan.md#f00-04-confirm-launch-boundaries-and-defaults).
2. Read the [Toolchain baseline](../docs/toolchain.md), [Local development](../docs/local-development.md), and the [Product scope](../docs/technical-design.md#1-product-scope-and-defaults) and [Repair workflow](../docs/technical-design.md#6-repair-workflow-and-tracking) sections.
3. F00-04 is a documentation and scope-consistency task. Keep build work moving on the documented pilot defaults and flag only real policy choices that need owner input.
4. Do not scaffold Laravel or add application code until F00-04 completes and the Phase 00 gate is closed.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- F00-03 checkpoint: `d2dfb65` (`Prepare F00-03 local development prerequisites`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: clean after the F00-03 checkpoint and this handoff follow-up. No application files exist yet.

## Last verification

F00-03 local prerequisite verification passed on 2026-11-10:

- PHP 8.4.27 with all required extensions and `pdo_pgsql`
- Composer 2.11.2, `composer diagnose` exit 0
- Node.js 24.22.2 and npm 11.19.1
- PostgreSQL 18.6 server and client, cluster `18/main` online
- Local database `repair_smart_local` reachable over TCP with `psql` and PHP PDO
- Composer dry-run resolved Laravel 13.40.0 with Filament 5.11.2
- npm package-lock-only resolution succeeded for Vite 8.3.7, `laravel-vite-plugin` 3.2.1, Tailwind CSS 4.3.5, and `@tailwindcss/vite` 4.3.5

No application build or test suite exists yet. `git diff --check` is clean before the F00-03 commit.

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
| `unzip` | 6.00 | Composer extraction fallback |

PostgreSQL start/stop:

```shell
sudo pg_ctlcluster 18 main start
sudo pg_ctlcluster 18 main stop
pg_isready -h 127.0.0.1 -p 5432
```

The host does not rely on `systemd` for this service, so the database does not start automatically after a reboot. Start `18/main` before local checks. Full setup and reset details are in [docs/local-development.md](../docs/local-development.md).

The host `/tmp` tmpfs quota was exhausted during installation. PHP temp directories are redirected to `/home/ubuntu/.cache/php-tmp`; downloads and npm temp work use home-cache paths. See [logs/errors.md](errors.md) and [docs/local-development.md](../docs/local-development.md). Do not delete session-harness files under `/tmp/opencode`.

## Toolchain baseline

| Component | Exact pin | Local status |
|---|---|---|
| PHP | 8.4.27 | Installed and verified |
| Composer | 2.11.2 | Installed and verified |
| Laravel framework | 13.40.0 | Dry-run resolution OK; app lockfile pending F01-02 |
| Laravel skeleton | 13.11.0 | Scaffold reference for F01-01 |
| Filament | 5.11.2 | Dry-run resolution OK; app lockfile pending F01-02 |
| Node.js | 24.22.2 | Installed and verified |
| npm | 11.19.1 | Installed and verified |
| PostgreSQL | 18.6 | Installed and verified |
| Vite | 8.3.7 | npm resolution OK; build pending |
| `laravel-vite-plugin` | 3.2.1 | npm resolution OK |
| Tailwind CSS | 4.3.5 | npm resolution OK |
| `@tailwindcss/vite` | 4.3.5 | npm resolution OK |

- Canonical local verification host: Ubuntu 26.04.1 LTS.
- CI: documented GitHub Actions plan on Ubuntu 24.04; not implemented or verified yet.
- Windows 11: documented installation path only; not verified.

## Working features

- Project memory, launch brief, technical design, phased plan, decisions, toolchain baseline, and local development documentation exist.
- PHP, Composer, Node/npm, and PostgreSQL 18.6 are installed and verified locally.
- A disposable PostgreSQL database is running with synthetic local credentials.
- No Laravel application, schema, counter UI, tracking page, SMS adapter, or PWA exists yet.

## In progress

- F00-04: confirm the approved day-one features, default status graph, two initial SMS events, 24-hour offline lease, initial data and bandwidth budgets, and one-branch pilot.

## Broken or risky areas

- The local database uses one temporary owner role. F01-03 must create separate migration and runtime roles with least-privilege grants.
- Composer and npm resolution are proven with temporary manifests, not the application lockfiles. F01-02 must generate, inspect, and commit the real lockfiles.
- No Vite production build has run; F01-04/F07-01 own that check.
- Windows and CI toolchain paths remain unverified.
- PHP 8.4 leaves active support on 2026-12-31; security support continues to 2028-12-31.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- PostgreSQL does not auto-start after reboot on this host; start the cluster manually.
- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. It was not activated during F00-03.
- The host `/tmp` quota is tight; use the documented home-cache temp paths.
- The working tree contains uncommitted F00-03 documentation updates; do not discard them.

## Last change

2026-11-10: completed F00-03 and committed it as `d2dfb65`. Installed the pinned local toolchain, created and verified the disposable PostgreSQL database, proved psql and PHP PDO connectivity, and validated Composer/npm constraints. Added `docs/local-development.md`, ADR-008, the `/tmp` quota error record, and updated the toolchain status, README, AGENTS, progress, and handoff.

## Last test

F00-03 commands and results are recorded in [logs/progress.md](progress.md): `php -v`, `php -m`, the extension assertion, `PDO::getAvailableDrivers()`, `composer --version`, `composer diagnose`, `node --version`, `npm --version`, `psql --version`, `pg_isready`, `pg_lsclusters`, a live psql query, a PHP PDO connection, Composer dry-run resolution, and npm package-lock-only resolution. No application build exists yet.

## Known blockers

- None for F00-04; it is a documentation and scope-consistency task.
- External launch inputs still pending for later phases: staging domain, SMS sender and provider credentials, transactional email, pilot users and devices.
- Windows verification and CI verification remain pending.

## Recommended next task

**F00-04 Confirm launch boundaries and defaults.** Reconcile the brief, technical design, and phased plan on the day-one feature set, status graph, two SMS events, 24-hour offline lease, initial data and bandwidth budgets, and one-branch pilot. Record any real policy choices that need owner input without blocking build work. Update `logs/progress.md`, this handoff, and `docs/decisions.md` if a scope decision changes.

## Files most relevant to F00-04

- `PROJECT_BRIEF.md`
- `docs/technical-design.md` (sections 1, 5, 6, 8, 9, and 10)
- `docs/phased-implementation-plan.md` (F00-04 and the Phase 00 gate)
- `docs/decisions.md` (ADR-004, ADR-005, ADR-006, and any new scope decision)
- `docs/testing.md` (launch acceptance checks)
- `logs/progress.md` and `logs/handoff.md`

## Checkpoints

- `d2dfb65` F00-03 local development prerequisites checkpoint.
- `fa6f436` F00-01/F00-02 documentation and toolchain-pin checkpoint.
- `7746662` planning HEAD before F00-01/F00-02.
- `61c2575` detailed planning checkpoint.
- `c86c6dc` original scaffold checkpoint.

The F00-03 checkpoint is committed. This handoff update is a documentation-only follow-up; the working tree is clean once it is committed. Start F00-04 from the handoff state above.

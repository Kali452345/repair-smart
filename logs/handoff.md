# Repair Smart Handoff

## Current phase

Phase 00 Project setup decisions. **F00-01 and F00-02 are complete.** The next task is **F00-03 Prepare local development prerequisites**. Planning is complete on `main`; application scaffolding starts at F01-01 after the Phase 00 gate.

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and task F00-03 in the [phased plan](../docs/phased-implementation-plan.md#f00-03-prepare-local-development-prerequisites).
2. Read the [Toolchain baseline](../docs/toolchain.md) and the [Runtime and code boundaries](../docs/technical-design.md#2-runtime-and-code-boundaries) section.
3. F00-03 installs the pinned tools and a disposable PostgreSQL instance. Do not scaffold Laravel or add application code yet; that starts at F01-01.
4. Run the exact checks in `docs/toolchain.md`, record the actual outputs in `logs/progress.md` and this handoff, and stop if an installation or version check fails.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `774666235fd298fa1c30e314b8dd1c19f85490fb` (`7746662 Record the detailed planning checkpoint`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: uncommitted F00-01 and F00-02 documentation/log updates. No application files exist yet.

## Last verification

F00-02 source verification completed on 2026-11-10. The pins are recorded in [docs/toolchain.md](../docs/toolchain.md), but no runtime is installed, so no Composer resolution, npm install, database connection, or production build has run. `git diff --check` exits 0. There is no application test suite before the scaffold.

## Toolchain baseline

| Component | Exact pin | Status |
|---|---|---|
| PHP | 8.4.27 | Selected; not installed |
| PHP extensions | `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `gd`, `hash`, `intl`, `mbstring`, `openssl`, `pdo_pgsql`, `pgsql`, `session`, `tokenizer`, `xml`, `xmlwriter`, `zip` | Selected; not verified |
| Composer | 2.11.2 | Selected; not installed |
| Laravel framework | 13.40.0 | Target lockfile pin; unresolved |
| Laravel skeleton | 13.11.0 | Scaffold reference |
| Filament | 5.11.2 | Target lockfile pin; unresolved |
| Node.js | 24.22.2 | Selected; not installed |
| npm | 11.19.1 | Bundled with Node 24.22.2 |
| PostgreSQL | 18.6 | Selected; not installed |
| Vite | 8.3.7 | Target package pin; build pending |
| `laravel-vite-plugin` | 3.2.1 | Target package pin |
| Tailwind CSS | 4.3.5 | Target package pin |
| `@tailwindcss/vite` | 4.3.5 | Target package pin; peer supports Vite 8 |

- Canonical local verification host: Ubuntu 26.04.1 LTS, the current agent environment.
- CI: planned Ubuntu 24.04 GitHub Actions with `shivammathur/setup-php` 2.40.0, `actions/setup-node` 7.1.0, `actions/checkout` 7.0.1, and `postgres:18.6`.
- Windows 11: installation path documented in `docs/toolchain.md`, but unverified because no Windows host is available.
- Full sources, compatibility reasoning, install commands, and unresolved checks: [docs/toolchain.md](../docs/toolchain.md).

## Working features

- Project memory structure, launch brief, technical design, phased plan, decisions, and the pinned toolchain baseline are present.
- No Laravel application, database schema, counter UI, tracking page, SMS adapter, or PWA exists yet.

## In progress

- F00-03: install PHP 8.4.27 with the required extensions, Composer 2.11.2, Node 24.22.2/npm 11.19.1, and PostgreSQL 18.6; create a disposable local database and synthetic roles; verify the exact outputs.

## Broken or risky areas

- No PHP, Composer, Node/npm, PostgreSQL, or container runtime is installed, so no application check can run yet.
- Composer resolution of Laravel 13.40.0 with Filament 5.11.2 is unproven until F00-03 installs Composer and F01-02 generates the lockfile.
- Vite 8.3.7 has not been installed or built; its Node compatibility is confirmed only from package metadata.
- Windows-specific installation and version checks remain unverified.
- PHP 8.4 active support ends 2026-12-31; security support continues to 2028-12-31. Revisit before the project needs bug-fix support.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- The pins are current as of 2026-11-10, but Node.js has a security release scheduled for 2026-11-11 (24.x) and PostgreSQL has a minor release scheduled for 2026-11-12. Recheck and adopt the replacement patch/minor before F00-03, then record it.
- The Sury PHP repository is a third-party signed source. If it stops providing PHP 8.4.27 for Ubuntu `resolute`, record the discrepancy before installing a different source.
- The working tree contains uncommitted F00-01/F00-02 documentation changes; do not discard them.

## Last change

2026-11-10: completed F00-02. Added `docs/toolchain.md`, ADR-007 in `docs/decisions.md`, the toolchain link in `docs/technical-design.md`, the README link and next-task pointer, and the current Phase 00 status in `AGENTS.md`. Recorded the exact pins and deferred runtime checks in `logs/progress.md` and this handoff. No tools were installed and no application code changed.

## Last test

F00-02 source checks only: official release pages, GitHub release metadata, Packagist and npm metadata, Node and PostgreSQL release schedules, Sury package metadata, and Windows installer HEAD requests. No runtime or build check is available before F00-03.

## Known blockers

- Missing PHP, Composer, Node/npm, PostgreSQL client/server, and container runtime. F00-03 owns installation.
- No Composer lockfile or npm lockfile yet; dependency resolution is deferred.
- No Windows host to verify the documented Windows path.

## Recommended next task

**F00-03 Prepare local development prerequisites.** Follow the Ubuntu 26.04 commands in [docs/toolchain.md](../docs/toolchain.md). Install PHP 8.4.27 and the required extensions from the signed Sury repository, Composer 2.11.2 with checksum verification, Node 24.22.2 from the official tarball, and PostgreSQL 18.6 from Ubuntu. Start PostgreSQL, create a disposable database with synthetic credentials, and run the extension and version checks. Record the exact outputs and any deviations. Do not scaffold Laravel or add application files in F00-03.

## Files most relevant to F00-03

- `docs/toolchain.md` (pins, sources, install commands, runtime checks)
- `docs/phased-implementation-plan.md` (F00-03 and the Phase 00 gate)
- `docs/technical-design.md` (section 2 runtime boundaries)
- `docs/decisions.md` (ADR-007)
- `logs/progress.md` (F00-01/F00-02 evidence and format)
- `logs/handoff.md` (this file)

## Checkpoints

- `7746662` current planning HEAD before the F00-01/F00-02 documentation changes.
- `61c2575` detailed planning checkpoint.
- `c86c6dc` original scaffold checkpoint.

F00-01 and F00-02 changes are uncommitted. Commit them as one focused documentation checkpoint before starting F00-03 if the owner approves a commit.

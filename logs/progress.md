# Progress Log

## 2026-11-10 - Project memory scaffold

### Worked on

Generated starter AI project memory files for Repair Smart.

### Changed

- Added `AGENTS.md`.
- Added `CLAUDE.md`.
- Added `PROJECT_BRIEF.md`.
- Added starter `docs/` files.
- Added starter `logs/` files.
- Captured planned feature list from the project profile.
- Captured expected project structure from the project profile.

### Verification

- Generator completed file creation.

### Remaining

- Replace placeholders with project-specific implementation details.
- Add real build, test, and run commands after the stack is initialized.

### Next AI

Read `AGENTS.md`, inspect the current codebase, and update project status before making feature changes.

## 2026-11-10 Launch baseline

- Generated the web documentation scaffold with the local Project Starter and initialized Git on main.
- Defined launch scope for multi-shop branding, offline intake and status changes, low-bandwidth PWA updates, guest tracking, and SMS.
- Documented the PostgreSQL recommendation, pilot options, tenant boundaries, and acceptance checks.
- Recorded WhatsApp and printed customer tracking access in Future Optimization.
- Verified the starter syntax check and generated Markdown. Application implementation is the next checkpoint.

## 2026-11-10 Implementation planning

- Added the technical design with tenant boundaries, schema invariants, public tracking, counter API, offline sync, PWA releases, SMS and deployment gates.
- Added a phased plan from local prerequisites through pilot and release handoff, with later steps for printed tracking access and WhatsApp.
- Set F00-01 as the first implementation task. The app and its runtime checks are future implementation work.
- Checked task IDs, phase coverage, local links and Git whitespace for the planning changes.

## 2026-11-10 F00-01 Inspect and record the baseline

### Worked on

Completed F00-01 only. Inspected the repository, Git checkout, starter documentation, OS, and the required local toolchain. No application files were changed and no tools were installed.

### Baseline result

| Check | Result |
|---|---|
| Project path | `/home/ubuntu/repair-smart` |
| Branch | `main`, tracking `origin/main` |
| `git status -sb` | `## main...origin/main` |
| `git status --porcelain=v1` | Empty before this log update |
| `git rev-parse HEAD` | `774666235fd298fa1c30e314b8dd1c19f85490fb` |
| HEAD subject | `7746662 Record the detailed planning checkpoint` |
| Recent commits | `7746662`, `61c2575`, `e977b88`, `c86c6dc` |
| Remote | `origin` = `https://github.com/Kali452345/repair-smart.git` |
| `git diff --check` | Exit 0 before this log update |
| Starter files | `AGENTS.md`, `CLAUDE.md`, `PROJECT_BRIEF.md`, `README.md`, nine files in `docs/`, four files in `logs/` |
| Application code | None yet; Laravel has not been scaffolded |
| OS | Ubuntu 26.04.1 LTS (Resolute Raccoon), x86_64, kernel `7.0.0-1014-aws` |
| Git | `git version 2.53.0` at `/usr/bin/git` |

### Toolchain commands and results

| Command | Result |
|---|---|
| `php -v` | `php: command not found` (exit 127) |
| `composer --version` | `composer: command not found` (exit 127) |
| `node --version` | `node: command not found` (exit 127) |
| `npm --version` | `npm: command not found` (exit 127) |
| `psql --version` | `psql: command not found` (exit 127) |
| `pg_isready` | `pg_isready: command not found` (exit 127) |
| `docker --version` | `docker: command not found` (exit 127) |
| `podman --version` | `podman: command not found` (exit 127) |
| `command -v php composer node npm npx pnpm yarn psql pg_config pg_isready docker podman` | No output |
| `ss -ltn` | No listener on PostgreSQL port 5432 |
| `ps aux` filtered for `postgres`, `mysql`, `mariadb` | No database process found |

### Available package candidates (inspection only, not installed)

`apt-cache policy` on the configured Ubuntu 26.04 repositories reported:

- `php-cli` candidate `2:8.5+99ubuntu1`
- `composer` candidate `2.9.5-1`
- `nodejs` candidate `22.22.1+dfsg+~cs22.19.15-1ubuntu1`
- `npm` candidate `9.2.0~ds3-1`
- `postgresql` candidate `18+290ubuntu1` (`postgresql-18` 18.6)
- `postgresql-client` candidate `18+290ubuntu1` (`postgresql-client-18` 18.6)
- No `php8.4-*` candidates were found in the configured repositories.

These are defaults only. The design baseline requires PHP 8.4 and Node 24 LTS, so F00-02 must select and document supported installation methods rather than assuming these apt candidates are acceptable.

### Environment discrepancy

The F00-01 task text refers to "local Windows tooling". This session runs on Ubuntu 26.04.1 LTS; no Windows host is available to inspect. Windows-specific installation and version checks are therefore unverified. F00-02 must document the Windows path for the owner and the Linux/CI path, or record an owner decision that Linux is the local development target.

### Verification

- All commands above were run from `/home/ubuntu/repair-smart` on 2026-11-10.
- The working tree was clean before the F00-01 log update.
- No build or test command exists yet, so none could be run. Application checks remain impossible until F00-03 prepares the missing runtime; that does not block this inspection task.
- After this update, changes are limited to `logs/progress.md` and `logs/handoff.md`.

### Remaining

- **F00-02 Resolve and pin the toolchain** is next.
- F00-03 must install or otherwise prepare PHP with PDO PostgreSQL, Composer, Node/npm, and a disposable PostgreSQL instance.
- Windows tooling remains unverified in this environment.
- Laravel 13, Filament 5, and actual PHP extension compatibility remain unverified until F00-02/F00-03.

### Next AI

Start F00-02. Read the current official Laravel 13, Filament 5, Node.js release, and PostgreSQL 18 support requirements, then record the exact supported version matrix with sources and date. Resolve the Windows-versus-Linux local tooling discrepancy before documenting installation steps. Do not install or scaffold the application until F00-02 and F00-03 are complete.

## 2026-11-10 F00-02 Resolve and pin the toolchain

### Worked on

Completed F00-02 only. Verified the supported version matrix against official project and package sources and recorded the result in [docs/toolchain.md](../docs/toolchain.md). No runtime tools were installed, no application scaffold was created, and no dependency lockfiles exist yet.

### Changed

- Added `docs/toolchain.md` with the exact pins, compatibility evidence, install methods, sources, and unresolved runtime checks.
- Added ADR-007 to `docs/decisions.md` and linked the new baseline from `docs/technical-design.md` and `README.md`.
- Updated `AGENTS.md` with the current Phase 00 status and the new documentation file, and corrected the README next-task pointer to F00-03.
- Updated `logs/progress.md` and `logs/handoff.md` with the F00-02 result and the F00-03 handoff.

### Pinned baseline

| Component | Exact pin |
|---|---|
| PHP | 8.4.27 |
| PHP extensions | `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `gd`, `hash`, `intl`, `mbstring`, `openssl`, `pdo_pgsql`, `pgsql`, `session`, `tokenizer`, `xml`, `xmlwriter`, `zip` |
| Composer | 2.11.2 |
| Laravel framework | 13.40.0 |
| Laravel skeleton | 13.11.0 |
| Filament | 5.11.2 |
| Node.js | 24.22.2 |
| npm | 11.19.1 (bundled with Node 24.22.2) |
| PostgreSQL | 18.6 |
| Vite | 8.3.7 |
| `laravel-vite-plugin` | 3.2.1 |
| Tailwind CSS | 4.3.5 |
| `@tailwindcss/vite` | 4.3.5 |

The canonical local verification host is this Ubuntu 26.04.1 LTS environment. CI is planned on Ubuntu 24.04 with `shivammathur/setup-php` 2.40.0, `actions/setup-node` 7.1.0, `actions/checkout` 7.0.1, and the `postgres:18.6` service image. Windows 11 installation is documented but remains unverified because no Windows host is available.

### Compatibility evidence

- Laravel 13 supports PHP 8.3–8.5 and was released 2026-03-17. Framework 13.40.0 requires `php ^8.3` and `composer-runtime-api ^2.2`.
- Filament 5.11.2 requires `php ^8.2`, `ext-intl`, Illuminate `^11.28|^12.0|^13.0`, and documents Tailwind CSS 4.1+. Laravel 13.40.0 and Tailwind 4.3.5 satisfy those constraints.
- Vite 8.3.7 declares `node ^20.19.0 || >=22.12.0`; Node 24.22.2 satisfies it. `laravel-vite-plugin` 3.2.1 peer-depends on `vite ^8.0.0`, and `@tailwindcss/vite` 4.3.5 peer-supports Vite 5.2 through 8.
- Laravel supports PostgreSQL 10.0+; PostgreSQL 18.6 is supported until 2030-11-14.
- Node 24.22.2 is the current Node 24 Maintenance LTS patch (maintenance started 2026-10-20; end of life 2028-04-30). Node 26.13.0 is the current Active LTS, but Node 24 is the documented baseline and any change needs an ADR.
- PHP 8.4 active support ends 2026-12-31; security support continues to 2028-12-31. PHP 8.4.27 was released 2026-10-21. PHP 8.5 is supported by Laravel 13 but outside the documented baseline.

### Sources checked

All sources were accessed on 2026-11-10. The full source table is in `docs/toolchain.md`.

- Laravel support table: <https://laravel.com/framework/docs/releases>
- Laravel framework v13.40.0: <https://github.com/laravel/framework/releases/tag/v13.40.0>
- Laravel skeleton v13.11.0 and `composer.json`: <https://github.com/laravel/laravel/releases/tag/v13.11.0> and <https://github.com/laravel/laravel/blob/13.x/composer.json>
- Filament 5 requirements: <https://filamentphp.com/docs/5.x/introduction/installation>
- Filament v5.11.2 and package constraints: <https://github.com/filamentphp/filament/releases/tag/v5.11.2> and <https://repo.packagist.org/p2/filament/support.json>
- PHP 8.4.27 release metadata: <https://www.php.net/releases/index.php?json&version=8.4>
- PHP support windows: <https://www.php.net/supported-versions.php>
- Composer 2.11.2 and checksum: <https://getcomposer.org/download/>
- Node 24.22.2 and release schedule: <https://nodejs.org/en/about/previous-releases> and <https://github.com/nodejs/Release>
- Node 24.x security release scheduled for 2026-11-11: <https://nodejs.org/en/blog/vulnerability/november-2026-security-releases>
- PostgreSQL 18.6: <https://www.postgresql.org/support/versioning/> and <https://www.postgresql.org/about/news/postgresql-186-1711-1615-1519-1424-and-19-beta-3-released-3365/>
- PostgreSQL minor release scheduled for 2026-11-12: <https://www.postgresql.org/developer/roadmap/>
- Vite 8.3.7: <https://vite.dev/releases> and <https://registry.npmjs.org/vite/8.3.7>
- `laravel-vite-plugin` 3.2.1, Tailwind 4.3.5, and `@tailwindcss/vite` 4.3.5: <https://registry.npmjs.org/laravel-vite-plugin/3.2.1>, <https://registry.npmjs.org/tailwindcss/4.3.5>, and <https://registry.npmjs.org/@tailwindcss%2fvite/4.3.5>
- Sury PHP repository and exact `php8.4-cli` package: <https://packages.sury.org/php/> and <https://packages.sury.org/php/README.txt>
- CI action versions: <https://github.com/shivammathur/setup-php> and <https://github.com/actions/setup-node>
- Windows installers: <https://windows.php.net/download/>, <https://nodejs.org/dist/v24.22.2/>, and <https://www.postgresql.org/download/windows/>

### Commands and results

| Check | Result |
|---|---|
| `git status -sb` | `## main...origin/main`; F00-01 log changes still uncommitted |
| `curl -fsSL https://api.github.com/repos/laravel/framework/releases/latest` | `v13.40.0`, published 2026-11-03 |
| `curl -fsSL https://api.github.com/repos/laravel/laravel/releases/latest` | `v13.11.0`, published 2026-10-06 |
| `curl -fsSL https://api.github.com/repos/filamentphp/filament/releases/latest` | `v5.11.2`, published 2026-11-07 |
| `curl -fsSL https://api.github.com/repos/composer/composer/releases/latest` | `2.11.2`, published 2026-11-10 |
| `curl -fsSL https://www.php.net/releases/index.php?json&version=8.4` | `8.4.27`, released 2026-10-21 |
| `curl -fsSL https://nodejs.org/dist/index.json` filtered to `v24.22.2` | `24.22.2`, npm `11.19.1`, LTS `Krypton` |
| Node release schedule query | Node 24 maintenance `2026-10-20`, end `2028-04-30` |
| Node security release page | 24.x security release scheduled for 2026-11-11 |
| PostgreSQL versioning page | Current minor `18.6`, final release `2030-11-14` |
| PostgreSQL roadmap page | Next minor release scheduled for 2026-11-12 |
| Vite npm metadata | `8.3.7`, engines `^20.19.0 || >=22.12.0` |
| `laravel-vite-plugin` npm metadata | `3.2.1`, peer `vite ^8.0.0` |
| Tailwind npm metadata | `4.3.5` |
| `@tailwindcss/vite` npm metadata | `4.3.5`, peer `vite ^5.2 || ^6 || ^7 || ^8` |
| Sury `Packages.gz` query | `php8.4-cli` `8.4.27-1+0~20261021.57+ubuntu26.04~1.gbp7636b9` available for `resolute` |
| Windows PHP 8.4.27 NTS zip HEAD | HTTP 200 at the official archives path |
| Node 24.22.2 Windows MSI HEAD | HTTP 200 |
| PostgreSQL 18.6 EDB Windows installer HEAD | HTTP 200 |
| `git diff --check` | Exit 0 after the documentation update |

### Verification

- The version matrix is consistent on paper and every pin has an official source URL recorded in `docs/toolchain.md`.
- No build or test command exists yet. `php`, `composer`, `node`, `npm`, `psql`, and `pg_isready` were still absent when F00-02 began, so actual runtime checks are deferred to F00-03.
- Composer resolution of Laravel 13.40.0 plus Filament 5.11.2 is not yet proven because Composer is absent. F00-03 installs Composer, and F01-02/F03-01 must generate and inspect the lockfile.
- Vite 8.3.7 has not been installed or built; its Node compatibility is confirmed from package metadata only.
- The Windows path is documented but no Windows commands were executed.

### Remaining

- **F00-03 Prepare local development prerequisites** is next.
- F00-03 must install PHP 8.4.27 with the required extensions, Composer 2.11.2, Node 24.22.2/npm 11.19.1, and PostgreSQL 18.6, then record the exact outputs.
- Recheck the patch pins before F00-03: Node.js has a security release scheduled for 2026-11-11 (24.x), and PostgreSQL has a minor release scheduled for 2026-11-12. Adopt the replacement patch/minor and record it if available.
- F01-02 must create the lockfiles and verify Composer/npm resolution.
- F01-04/F07-01 must prove the Vite build with the pinned Node version.
- Windows verification remains pending until the owner runs the documented checks.
- PHP 8.4 active support ends 2026-12-31; revisit the pin before then if the project needs bug-fix support.

### Next AI

Start F00-03. Install the pinned tools using `docs/toolchain.md`, create a disposable local PostgreSQL instance with synthetic credentials, and record every actual version and check result in `logs/progress.md` and `logs/handoff.md`. Do not scaffold Laravel or add application code in F00-03.

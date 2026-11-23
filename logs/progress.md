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

## 2026-11-10 F00-03 Prepare local development prerequisites

### Worked on

Completed F00-03 only. Committed the F00-01/F00-02 documentation checkpoint first (`fa6f436`), then installed and verified the pinned local toolchain, created a disposable PostgreSQL database, and proved both `psql` and PHP PDO connectivity. The F00-03 checkpoint is commit `d2dfb65`. No Laravel scaffold or application code was added.

### Changed

- Added `docs/local-development.md` with service startup, connection, reset, credential-location, and host temp-directory guidance.
- Added ADR-008 in `docs/decisions.md` for the host PostgreSQL choice.
- Added the `/tmp` quota incident and workaround to `logs/errors.md`.
- Updated `docs/toolchain.md` from planned status to verified local status.
- Updated `README.md`, `AGENTS.md`, `docs/technical-design.md`, `logs/progress.md`, and `logs/handoff.md` for the F00-03 checkpoint and F00-04 next task.

### Installed and verified

| Component | Installed version | Evidence |
|---|---|---|
| PHP CLI | 8.4.27 NTS | `php -v` |
| PHP extensions | All required extensions | `php -m` and the extension assertion |
| PDO PostgreSQL | `pdo_pgsql` available | `PDO::getAvailableDrivers()` returned `pgsql` |
| Composer | 2.11.2 | `composer --version`; `composer diagnose` exit 0 |
| Node.js | 24.22.2 | `node --version` |
| npm | 11.19.1 | `npm --version` |
| PostgreSQL client | 18.6 | `psql --version` |
| PostgreSQL server | 18.6 | `pg_lsclusters`; server version query |
| `unzip` | 6.00 | `unzip -v`; Composer extraction fallback |

Installed package versions:

- `php8.4-*`: `8.4.27-1+0~20261021.57+ubuntu26.04~1.gbp7636b9`
- `postgresql-18` and `postgresql-client-18`: `18.6-0ubuntu0.26.04.1`
- `unzip`: `6.0-29ubuntu1`

### Local PostgreSQL service

- Cluster: `18/main`, port `5432`, status `online`
- Data directory: `/var/lib/postgresql/18/main`
- Log: `/var/log/postgresql/postgresql-18-main.log`
- Database: `repair_smart_local`
- Temporary owner role: `repair_smart_local`
- Credentials: `/home/ubuntu/.config/repair-smart/local-db.env`, mode `600`, outside the repository
- Password: generated locally with `openssl rand -hex 24`; not recorded in the repository or logs
- Start/stop: `sudo pg_ctlcluster 18 main start` / `stop`, with startup, connection, and reset details in [docs/local-development.md](../docs/local-development.md)
- F01-03 will replace the temporary single owner role with separate migration and runtime roles.

### Commands and results

| Command | Result |
|---|---|
| `php -v` | `PHP 8.4.27 (cli) ... (NTS)` |
| `php -m` | Required extensions present, including `pdo_pgsql`, `pgsql`, `intl`, `gd`, `mbstring`, `xml`, and `zip` |
| Extension assertion | `required PHP extensions present` |
| `PDO::getAvailableDrivers()` | `pgsql` |
| `composer --version` | `Composer version 2.11.2 2026-11-10 10:09:37` |
| `composer diagnose` | Exit 0; pubkeys, platform, network, GitHub and disk checks OK |
| `node --version` | `v24.22.2` |
| `npm --version` | `11.19.1` |
| `psql --version` | `psql (PostgreSQL) 18.6 (Ubuntu 18.6-0ubuntu0.26.04.1)` |
| `pg_isready -h 127.0.0.1 -p 5432` | `accepting connections` |
| `pg_lsclusters` | `18 main 5432 online postgres ...` |
| `psql` version query | `repair_smart_local / repair_smart_local / 18.6 (Ubuntu 18.6-0ubuntu0.26.04.1)` |
| PHP PDO connection | Succeeded against the same local database |
| `composer update --dry-run` in a temporary project | Exit 0; locked `laravel/framework` v13.40.0 and `filament/filament` v5.11.2 |
| `npm install --package-lock-only` in a temporary project | Exit 0; locked Vite 8.3.7, `laravel-vite-plugin` 3.2.1, Tailwind CSS 4.3.5, `@tailwindcss/vite` 4.3.5 |
| Repository `.env` scan | No `.env` file in the repository |
| Local credentials file mode | `600`, outside the repository |

The Composer and npm checks used temporary manifests, not application lockfiles. F01-02 still owns the real `composer.lock` and `package-lock.json`.

### Environment issue and fix

The host `/tmp` tmpfs quota was exhausted, which made `curl`, `wget`, and Composer temp writes fail with `Disk quota exceeded` or a missing writable temp directory. The fix is recorded in [logs/errors.md](errors.md) and [docs/local-development.md](../docs/local-development.md):

- Downloads and temporary work use `/home/ubuntu/.cache/opencode`.
- PHP `sys_temp_dir` and `upload_tmp_dir` point to `/home/ubuntu/.cache/php-tmp` via `/etc/php/8.4/cli/conf.d/99-repair-smart-temp.ini`.
- npm uses `TMPDIR=/home/ubuntu/.cache/opencode/tmp` and `npm_config_cache=/home/ubuntu/.cache/npm` on this host.
- `unzip` was installed for Composer.

### Verification

- The local toolchain versions match the F00-02 matrix exactly.
- A non-production PostgreSQL connection succeeds over TCP with a synthetic local role and password.
- PHP `pdo_pgsql` connects to the same database.
- Composer resolves Laravel 13.40.0 and Filament 5.11.2 together on PHP 8.4.27.
- npm resolves Vite 8.3.7 with the Laravel Vite plugin and Tailwind 4.3.5 on Node 24.22.2.
- No production credentials are present in the repository; the generated local credentials are outside version control.
- No application build exists yet, so no Vite production build was run.

### Remaining

- **F00-04 Confirm launch boundaries and defaults** is next.
- F01-02 creates and verifies the application `composer.lock` and `package-lock.json`.
- F01-03 splits the local PostgreSQL owner role into migration and runtime roles with least-privilege grants.
- F01-04/F07-01 run the Vite production build.
- F01-06 implements and verifies the CI toolchain.
- Windows tooling remains unverified until the owner runs the documented checks.
- PostgreSQL is not configured to start automatically after reboot in this non-systemd environment; start `18/main` before local checks.

### Next AI

Start F00-04. Confirm the day-one features, default status graph, two SMS events, 24-hour offline lease, initial data and bandwidth budgets, and one-branch pilot across the brief, technical design, and phased plan. Keep build work on the documented pilot defaults and flag only real policy choices that need owner input. Do not scaffold Laravel in F00-04.

## 2026-11-10 F00-04 Confirm launch boundaries and defaults

### Worked on

Completed F00-04 only. Reconciled the project brief, technical design, phased plan, testing checks, architecture summary, and decisions. Added [docs/launch-boundaries.md](../docs/launch-boundaries.md) as the consolidated day-one scope and pilot-default record, and flagged the policy and external inputs that still need owner approval. The F00-04 checkpoint is commit `e1fcdf7`.

### Changed

- Added `docs/launch-boundaries.md` with the launch/deferred feature lists, fixed status graph, two SMS events, 24-hour offline lease, data and bandwidth budgets, one-branch pilot, owner-input table, and consistency check.
- Added ADR-009 in `docs/decisions.md` for the launch boundary and pilot defaults.
- Clarified the technical design: collection messaging defaults to enabled for the pilot with an owner toggle, and the one-branch pilot is a working default pending owner confirmation of the branch and participants.
- Updated `docs/architecture.md` with the 200 KB initial shell budget and 24-hour offline lease.
- Linked the new boundary from `PROJECT_BRIEF.md`, `docs/phased-implementation-plan.md`, `docs/testing.md`, `docs/technical-design.md`, `README.md`, and `AGENTS.md`.
- Updated `logs/progress.md` and `logs/handoff.md` for the F00-04 checkpoint and F00-05 next task.

### Recorded launch defaults

- Day-one features: multi-shop provisioning and branding; branch-scoped staff access; online/offline intake and status updates; guest tracking with staff link sharing; intake and Ready for Collection SMS; installable PWA with user-approved updates; audit and privacy controls.
- Deferred features: WhatsApp, printed slips/customer sign-in, broader technician workflows, quotes, payments, inventory, booking, warranty, reporting, SaaS billing, self-service shop signup, custom transition editing, shared kiosk profile, and multiple live branches.
- Status graph: `received` -> `diagnosing` / `in_progress` / `unrepairable`; `diagnosing` -> `awaiting_parts` / `in_progress` / `unrepairable`; `awaiting_parts` -> `in_progress` / `unrepairable`; `in_progress` -> `awaiting_parts` / `testing` / `unrepairable`; `testing` -> `in_progress` / `ready` / `unrepairable`; `ready` -> `collected` / `in_progress`; `unrepairable` -> `collected` / `diagnosing`; `collected` terminal.
- SMS events: intake confirmation with tracking link; first Ready for Collection when enabled and opted in. Collection messaging defaults to enabled for the pilot, with a per-shop owner toggle and an audited per-repair opt-out. No second Ready SMS after a return to `ready`.
- Offline lease: 24 hours from the last authenticated successful scope check, with persisted expiry, clock-rollback detection, local lock on expiry, preserved pending writes, and same-user reauthentication.
- Budgets: at most 200 KB initial core shell assets, zero unchanged warm asset bytes, and at most 10 KB encoded request plus response bodies for a typical text operation. Branch bootstrap up to 100 repairs, 50 changes per page, 20 lookup results, 150 unpinned cached summaries, and 8 KiB command bodies.
- Pilot: one live ProFix Tech branch with owner and front-desk users; two shops and two branches mandatory in staging; technician login deferred to F13-05.

### Owner inputs flagged

The launch-boundaries document tracks these before production:

- Production domain and hosting.
- SMS provider, approved sender, credentials, and test recipients.
- Transactional email provider and credentials.
- Pilot branch, users, devices, OS, and browser versions.
- SMS consent wording, opt-out handling, lawful basis, and contact-data retention/deletion.
- Audit, token, outbox, log, and backup retention; RPO and restore retention.
- Acceptance of the 24-hour offline lease, managed-device requirement, screen lock, and lost-device procedure.
- Collection SMS default and owner-facing toggle.
- Incident escalation, rollback, backup/restore, and alert ownership.
- Shop activation/suspension process and production access owners.
- Manual intake continuity procedure.
- Any request to pull a deferred feature into launch.

These do not block F00-05 or F00-06. Each input must be resolved before its dependent production gate.

### Verification

- The brief, technical design, phased plan, testing checks, architecture summary, and decisions now agree on the launch/deferred split and pilot defaults.
- The only material ambiguities were the collection-SMS default and whether the one-branch pilot was final. Both are now explicit: collection SMS defaults to enabled with an owner toggle; one branch is the working pilot default pending owner confirmation of the branch and participants.
- Local Markdown links resolve and `git diff --check` passes.
- No Laravel application exists yet, so no build or automated test applies to F00-04.

### Remaining

- **F00-05 Define staging inputs and fixture identities** is next.
- Owner policy and external inputs remain pending; they are tracked in `docs/launch-boundaries.md`.
- F00-06 then freezes verification and release ownership.
- The Phase 00 gate remains open until F00-05 and F00-06 complete.

### Next AI

Start F00-05. Define the fictional Alpha and Beta shops, Alpha Main and Annex branches, platform admin, owners, a Main-only front-desk user, and one user with memberships in both shops. Choose safe fake customer and device data, and track domain, SMS sender, provider credentials, transactional email, pilot users, and real devices as launch inputs. Keep the launch boundary in `docs/launch-boundaries.md` unchanged unless the owner approves a scope change.

## 2026-11-10 F00-05 Define staging inputs and fixture identities

### Worked on

Completed F00-05 only. Defined the fictional Alpha/Beta fixture matrix, the negative authorization scenarios, and the register of real external launch inputs. The F00-05 checkpoint is commit `995c213`. No Laravel scaffold or application code was added.

### Changed

- Added `docs/fixtures.md` with shop, branch, user, membership, grant, customer, device, repair, and scenario fixtures.
- Added `docs/external-inputs.md` with the real domain, hosting, SMS, email, pilot-user, device, backup, monitoring, and policy inputs.
- Linked the fixture inventory and external-input register from the launch boundary, testing checks, security guidance, local development, plan, README, and AGENTS.
- Updated `logs/progress.md` and `logs/handoff.md` for the F00-05 checkpoint and F00-06 next task.

### Fixture inventory

- Shops: Alpha Repairs (`alpha-repairs`) and Beta Repairs (`beta-repairs`).
- Alpha branches: Alpha Main (`alpha-main`) and Alpha Annex (`alpha-annex`), both active.
- Beta branch: Beta Main (`beta-main`), added because tenant and multi-shop tests need a Beta branch.
- Users:
  - Platform Admin: platform privilege with no shop membership.
  - Alpha Owner: owner of Alpha, implicit access to Main and Annex.
  - Beta Owner: owner of Beta, implicit access to Beta Main.
  - Alpha Main Desk: front desk at Alpha with a Main-only grant.
  - Multi-Shop Desk: front-desk memberships in Alpha and Beta, with Main and Beta Main grants.
  - Disabled Alpha Desk: disabled Alpha membership for negative tests.
- Customers/devices:
  - Alpha customer one in Main with a phone and SMS opt-in.
  - Alpha customer two in Annex sharing the same phone number, with SMS disabled.
  - Alpha walk-in customer with no phone.
  - Beta customer in Beta Main.
- Repairs: one Received repair for each of Alpha Main, Alpha Annex, and Beta Main; references and tracking tokens are generated at seed/runtime, not committed.
- Scenario coverage: owner and branch success, Main-only branch denial, Beta/Alpha tenant denial, multi-shop switching, cross-shop references, disabled membership, public token isolation, logo isolation, invitation boundaries, SMS consent and suppression, collection SMS once-only behavior, and offline scope switching.
- Later fixture extensions are assigned to F02-06, F03, F04, F05, F06, F08, F09, and F10.

### External input register

`docs/external-inputs.md` tracks these pending inputs with IDs, environment, needed-by phase, owner, storage reference, status, and evidence:

- Production and staging domains, DNS, TLS.
- Production and staging hosting.
- Transactional email provider, domain, and credentials.
- SMS provider account, credentials, approved sender ID, and test handset.
- Pilot shop/branch, users, physical devices, OS, and browser versions.
- Production encryption key and backup storage ownership.
- Backup retention/RPO and restore approval.
- Monitoring, incident, and rollback ownership.
- Customer consent, opt-out, lawful basis, and retention/deletion approval.
- Production access/secret-store ownership.
- Manual intake continuity sign-off.

### Safety and secret handling

- All fixture email addresses use the reserved `.test` domain.
- All fixture phone numbers are format-valid synthetic values and are marked never to dial or use for delivery.
- No real customer data, device passcodes, IMEIs, serial numbers, addresses, payment data, or photos are used.
- No fixture password, invitation token, tracking token, or provider credential is committed.
- Local fixture passwords are to be generated locally or supplied by the test process; staging uses invitations or a secret-managed bootstrap.
- Local SMS uses the fake provider. Staging SMS uses only an approved test handset.
- The existing local database password remains outside the repository in `/home/ubuntu/.config/repair-smart/local-db.env` with mode `600`.
- No `.env` file exists in the repository.
- The external-input register records references and status only, never secret values.

### Commands and results

| Check | Result |
|---|---|
| Fixture email scan | All fixture emails use `example.test`; no real inbox domains found |
| Fixture phone scan | Only `+233200000001`, `+233200000002`, and the design example `+233240000000` are present; all are synthetic examples |
| Repository `.env` scan | No `.env` file in the repository |
| Local credentials check | Database credentials remain outside the repo with mode `600` |
| Local Markdown link check | No missing local links |
| Local anchor check | No missing Markdown anchors |
| `git diff --check` | Exit 0 |

### Verification

- The inventory explicitly covers success, branch denial, tenant denial, and shop switching.
- The disabled-membership, cross-shop reference, public-token, logo, invitation, SMS, and offline-scope scenarios are also named for later implementation.
- The external-input register covers the inputs named by F00-05 and separates local fixtures from real staging/production inputs.
- No application build or automated test applies yet because the Laravel scaffold does not exist.

### Remaining

- **F00-06 Freeze verification and release ownership** is next.
- F02-06 implements the reusable fixture factories and the disabled-membership, disabled-branch, and cross-scope tests.
- Real external inputs remain pending and must be resolved before their named gates.
- The Phase 00 gate remains open until F00-06 completes.

### Next AI

Start F00-06. Assign where version pins, test commands, approval, rollback ownership, and pilot feedback will be recorded. Choose the initial reporting artifacts for browser tests, bandwidth measurements, and recovery evidence. Confirm the handoff names the next task and the external inputs that can block staging or launch. Do not scaffold Laravel in F00-06.

## 2026-11-10 F00-06 Freeze verification and release ownership

### Worked on

Completed F00-06 and closed the Phase 00 gate. Froze the ownership, command, approval, rollback, pilot-feedback, and evidence rules in [docs/verification-and-release.md](../docs/verification-and-release.md), added the initial reporting templates, and confirmed the local prerequisites still pass after the server restart. The F00-06 checkpoint is commit `363ed45`. No Laravel scaffold or application code was added.

### Changed

- Added `docs/verification-and-release.md` with sources of truth, ownership roles, version pin locations, command registry, phase-gate evidence format, release approval, rollback ownership, pilot feedback, external blockers, and the Phase 00 gate checklist.
- Added `reports/README.md`, `reports/browser/README.md`, `reports/bandwidth/README.md`, and `reports/recovery/README.md` with artifact naming and report templates.
- Added `logs/pilot-feedback.md` with classification, status, privacy, and triage rules.
- Added ADR-010 in `docs/decisions.md` for the verification and release ownership model.
- Linked the verification record and reports from `docs/testing.md`, `docs/toolchain.md`, `docs/launch-boundaries.md`, `README.md`, and `AGENTS.md`.
- Updated `logs/progress.md` and `logs/handoff.md` for the Phase 00 gate closure and F01-01 next task.

### Frozen ownership

- Version pins: `docs/toolchain.md` plus committed `composer.lock` and `package-lock.json` at F01-02.
- Commands: command registry CMD-01 through CMD-18 in `docs/verification-and-release.md`; exact runner flags are confirmed in the phase that adds each runner.
- Phase evidence: `logs/progress.md`; failures and fixes in `logs/errors.md`.
- Detailed evidence: `reports/browser/`, `reports/bandwidth/`, and `reports/recovery/`.
- Pilot feedback: `logs/pilot-feedback.md`.
- External inputs: `docs/external-inputs.md`.
- Project owner: final production approval, data-loss decisions, pilot acceptance.
- Implementation owner: pins, implementation, tests, evidence, fixes.
- Platform operator: provisioning, deployment, monitoring, restore execution.
- Rollback owner: project owner authorizes; platform operator executes.
- Release approver: project owner.
- Pilot feedback owner: project owner with the front-desk lead.

Named operational contacts still need to be recorded in `docs/external-inputs.md` before production.

### Reporting artifacts

- Browser evidence: device, OS, browser, viewport, install mode, scenario, result, redacted screenshots or Playwright trace.
- Bandwidth evidence: cold, warm, action, update, headers/TLS/initial data separated, with the 200 KB / 0 / 10 KB targets.
- Recovery evidence: lost-response replay, stale write, pending-write upgrade, restore, rollback, and token rotation, including the data-loss window.
- Reports name the commit, environment, date, command or method, owner, result, and open issues.
- Large raw artifacts stay outside the repository; only small reports and approved redacted evidence are committed.

### External inputs that can block staging or launch

Staging blockers are tracked in `docs/external-inputs.md`:

- Staging domain, DNS, TLS, and hosting.
- Transactional email provider and credentials.
- SMS provider account, credentials, approved sender, and approved test handset.
- Synthetic staging users and access ownership.

Launch blockers are tracked in the same register:

- Production domain, hosting, and TLS.
- Production SMS credentials and approved sender.
- Transactional email and password-reset delivery.
- Pilot branch, users, devices, OS, and browser versions.
- Consent, opt-out, retention, and deletion approval.
- Encryption key and backup storage ownership.
- Backup retention/RPO, restore approval, and incident/rollback ownership.
- Production access and secret-store ownership.
- Manual intake continuity sign-off.

Local development is not blocked by these inputs.

### Local prerequisite check after restart

| Check | Result |
|---|---|
| `php -v` | `PHP 8.4.27 (cli) ... (NTS)` |
| `composer --version` | `Composer version 2.11.2 2026-11-10 10:09:37` |
| `node --version` | `v24.22.2` |
| `npm --version` | `11.19.1` |
| `psql --version` | `18.6 (Ubuntu 18.6-0ubuntu0.26.04.1)` |
| `pg_isready` | `127.0.0.1:5432 - accepting connections` |
| `pg_lsclusters` | `18 main 5432 online postgres ...` |
| Local database query | `repair_smart_local / repair_smart_local / 18.6 (Ubuntu 18.6-0ubuntu0.26.04.1)` |

### Phase 00 gate

| Gate item | Status |
|---|---|
| Repository and planning baseline recorded | Complete |
| Toolchain pinned with sources | Complete |
| Local prerequisites installed and verified | Complete |
| Launch boundaries and defaults agreed | Complete |
| Fixture identities and external inputs planned | Complete |
| Verification and release ownership frozen | Complete |
| Version baseline ready | Complete; application lockfiles are F01-02 |
| Fixture matrix ready | Complete |
| Concrete local blockers | None |
| Next task | F01-01 Scaffold Laravel safely |

The Phase 00 gate is closed. Staging and launch external inputs remain pending and are tracked; they do not block F01-01.

### Verification

- Local Markdown links and anchors resolve across the new documents.
- `git diff --check` passes.
- The local toolchain and PostgreSQL database still work after the server restart.
- No application build or automated test applies because the Laravel scaffold does not exist yet.

### Remaining

- **F01-01 Scaffold Laravel safely** is next.
- F01-02 creates the application lockfiles and `.env.example`.
- F01-03 splits the local PostgreSQL owner role into migration and runtime roles.
- F01-06 implements the CI workflow and action pinning.
- External staging and launch inputs remain tracked in `docs/external-inputs.md`.

### Next AI

Start F01-01. Generate the official Laravel 13 skeleton into a temporary directory, review its tree, then merge the application files into the existing repository without overwriting `AGENTS.md`, `CLAUDE.md`, `PROJECT_BRIEF.md`, the docs, logs, Git history, or ignore rules. Keep the Phase 00 gate evidence intact and follow the F01 phase checks.

## 2026-11-10 F01-01 Scaffold Laravel safely

### Worked on

Completed F01-01 only. Generated the official Laravel 13 skeleton into a temporary directory, reviewed its tree, merged the application files, and preserved the existing project docs, logs, Git history, and ignore rules. The Laravel CLI runs and Composer platform requirements pass. The F01-01 checkpoint is commit `1c3b259`.

### Changed

- Added the Laravel 13 application scaffold: `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, `artisan`, `composer.json`, `composer.lock`, `package.json`, `phpunit.xml`, and `vite.config.js`.
- Added `.editorconfig`, `.env.example`, `.gitattributes`, and `.npmrc` from the official skeleton.
- Merged the skeleton's Laravel-specific ignore rules into the existing `.gitignore` without removing the project rules.
- Preserved `AGENTS.md`, `CLAUDE.md`, `PROJECT_BRIEF.md`, `README.md`, `docs/`, `logs/`, and Git history. The skeleton's own `AGENTS.md`, `CLAUDE.md`, and `README.md` were intentionally not copied.
- Updated `docs/toolchain.md` and ADR-007 with the Laravel v13.42.0 patch update.
- Updated `README.md`, `AGENTS.md`, `docs/local-development.md`, `docs/launch-boundaries.md`, `docs/verification-and-release.md`, `logs/progress.md`, and `logs/handoff.md` for the scaffold checkpoint and F01-02 next task.
- Installed Composer dependencies from the scaffold lockfile and verified the Laravel CLI.

### Scaffold resolution

- Official skeleton: `laravel/laravel` v13.11.0.
- Resolved framework: `laravel/framework` **v13.42.0**.
- The F00-02 pin was v13.40.0. The new patch is a same-minor update released 2026-11-10; the scaffold lockfile and Composer install succeeded. The patch update is recorded in `docs/toolchain.md` and ADR-007.
- `composer.lock` was copied from the temporary scaffold and is part of the application baseline.
- No `.env` file or SQLite database was created in the repository. Environment and PostgreSQL configuration remain F01-02 work.

### Commands and results

| Command | Result |
|---|---|
| `composer create-project laravel/laravel:13.11.0 <temp> --prefer-dist --no-scripts` | Exit 0; 110 packages installed in the temporary scaffold |
| `composer show laravel/framework` in the temp scaffold | `v13.42.0`, released 2026-11-10 |
| `php artisan --version` in the temp scaffold | `Laravel Framework 13.42.0` |
| `rsync` merge from the temporary scaffold | Application files copied; skeleton `AGENTS.md`, `CLAUDE.md`, `README.md`, `.env`, and `vendor` excluded |
| `composer install --no-interaction --prefer-dist` in the repository | Exit 0; package discovery completed |
| `php artisan --version` in the repository | `Laravel Framework 13.42.0` |
| `php artisan route:list --except-vendor` | One route: `GET|HEAD /` |
| `composer check-platform-reqs` | All platform requirements successful on PHP 8.4.27 |
| `composer validate --strict` | `./composer.json is valid` |
| `git diff -- README.md AGENTS.md CLAUDE.md PROJECT_BRIEF.md docs logs` | No starter docs, logs, or agent instructions overwritten by the merge |

### Verification

- The Laravel CLI runs from the repository.
- The scaffold includes the official Blade/Tailwind/Vite stack and no second frontend framework.
- `vendor/` is ignored by Git; no `.env` or SQLite database was added.
- Existing project files and Git history remain intact.
- The `.gitignore` retains the existing dependency, build, environment, editor, and Laravel runtime rules and adds the skeleton's missing Laravel/editor rules.
- No application tests were run yet; F01-05 establishes the PostgreSQL test runner.

### Scaffold defaults to replace in later tasks

- F01-02 replaces the skeleton SQLite `.env.example` and `phpunit.xml` database settings with PostgreSQL configuration and generates the environment/lockfile baseline.
- F01-03 creates separate migration and runtime PostgreSQL roles.
- F01-04 replaces the default Laravel welcome page with the minimal public landing and must remove the skeleton's Bunny font plugin and third-party font directive so public assets remain local-only.
- F01-05 establishes PHPUnit and Pint against PostgreSQL.
- F01-06 adds CI.

### Remaining

- **F01-02 Configure repeatable environments** is next.
- F01-02 must add safe PostgreSQL, app URL, queue, mail, and private storage environment values; pin the PHP platform; generate/verify the Composer and npm lockfiles; and document application key generation.
- No app-specific feature code has been added.

### Next AI

Start F01-02. Read the current environment scaffold and `docs/toolchain.md`. Configure `.env.example` for PostgreSQL and local services, set the Composer platform PHP baseline, generate and inspect the npm lockfile, and document the local setup and key generation. Do not start the tenant/database role split until F01-03.

## 2026-11-10 F01-02 Configure repeatable environments

### Worked on

Completed F01-02 only. Configured the application environment for PostgreSQL and local services, pinned the PHP and Node baselines, generated the Composer and npm lockfiles, documented application key generation and local setup, and verified a clean dependency install plus PostgreSQL bootstrapping. The F01-02 checkpoint is commit `8665bab`. No migrations or role split were performed; those are F01-03.

### Changed

- Replaced the skeleton `.env.example` defaults with PostgreSQL, database queue/cache/session, log mail, private local storage, `APP_NAME="Repair Smart"`, and a local `APP_URL`.
- Added `.nvmrc` with Node `24.22.2`.
- Added `packageManager` and `engines` pins to `package.json`; generated `package-lock.json`.
- Pinned `composer.json` to `php: ^8.4` and `config.platform.php: 8.4.27`; refreshed `composer.lock`.
- Changed the Composer setup script to use `npm ci` and removed the skeleton's SQLite create-project migration step.
- Updated `docs/local-development.md` with local `.env`, key generation, lockfile installs, and boot checks.
- Updated `docs/toolchain.md`, ADR-011, `README.md`, `AGENTS.md`, `docs/launch-boundaries.md`, `docs/verification-and-release.md`, `logs/progress.md`, and `logs/handoff.md` for the F01-02 checkpoint and F01-03 next task.

### Environment configuration

- `APP_NAME="Repair Smart"`.
- `APP_URL=http://localhost:8000`.
- `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=repair_smart_local`, `DB_USERNAME=repair_smart_local`.
- `DB_PASSWORD` is intentionally blank in `.env.example`; the local `.env` gets the synthetic password from `/home/ubuntu/.config/repair-smart/local-db.env`.
- `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.
- `MAIL_MAILER=log` and `MAIL_FROM_ADDRESS="noreply@example.test"`.
- `FILESYSTEM_DISK=local`, whose root is `storage/app/private`.
- Local `.env` mode is `600` and ignored by Git.

### Lockfile and runtime pins

- `composer.json`: `php: ^8.4`, `config.platform.php: 8.4.27`.
- `composer.lock`: `laravel/framework` v13.42.0; platform `php ^8.4`; platform override `8.4.27`.
- `.nvmrc`: `24.22.2`.
- `package.json`: `packageManager: npm@11.19.1`, `engines.node` `>=24.22.2 <25`, `engines.npm` `>=11.19.1 <12`.
- `package-lock.json`: lockfile v3; Vite 8.3.7, `laravel-vite-plugin` 3.2.1, Tailwind CSS 4.3.5, `@tailwindcss/vite` 4.3.5.
- No version changes from the F00-02 baseline; Laravel remains the F01-01 patch update 13.42.0.

### Commands and results

| Command | Result |
|---|---|
| `composer update --lock --no-interaction` | Exit 0; lock hash/platform refreshed; framework remains v13.42.0 |
| `composer validate --strict` | `./composer.json is valid` |
| `composer install` after deleting `vendor/` | Exit 0; dependencies installed from `composer.lock` |
| `composer check-platform-reqs` | All platform requirements successful on PHP 8.4.27 |
| `npm install` | Exit 0; generated `package-lock.json`; 96 packages |
| `npm ci` after deleting `node_modules/` | Exit 0; 96 packages installed from the lockfile |
| `php artisan key:generate --force` | Application key generated in ignored `.env` |
| `php artisan config:show database.default` | `pgsql` |
| `php artisan config:show filesystems.default` | `local` |
| `php artisan config:show queue.default` | `database` |
| `php artisan config:show mail.default` | `log` |
| `php artisan about` | PHP 8.4.27, database pgsql, queue database, mail log, cache database |
| `php artisan db:show --database=pgsql` | Connected to PostgreSQL 18.6, database `repair_smart_local`, tables 0 |
| Static `.env` check | Mode `600`; ignored by Git; no key or password committed |
| `php artisan --version` | Laravel Framework 13.42.0 |

### Verification

- A clean Composer install from `composer.lock` succeeds after removing `vendor/`.
- A clean npm install from `package-lock.json` succeeds after removing `node_modules/`.
- The local `.env` generated from `.env.example` plus the local-only credential file boots the application.
- PostgreSQL 18.6 accepts the configured connection.
- Key generation and local-only credential handling do not write secrets into the repository.
- No migrations were run; `db:show` reports zero tables. F01-03 owns the role split and migration path.

### Remaining

- **F01-03 Set up PostgreSQL migration and runtime connections** is next.
- F01-03 must create separate migration and runtime roles, make runtime the application default, grant only required schema/sequence access, and verify runtime cannot create or alter schema.
- F01-04 then adds the base web/build entry points and removes the skeleton welcome/Bunny font defaults.
- F01-05 establishes the PostgreSQL test runner and Pint.
- F01-07 verifies a fresh clone.

### Next AI

Start F01-03. Read `docs/local-development.md`, `docs/technical-design.md`, and the F01-03 task. Create the migrator and runtime roles, keep the migrator credentials out of the runtime path, configure the application default to the runtime role, grant only the required schema and sequence access, and prove the runtime cannot create or alter schema. Do not start the base web entry points until F01-03 is verified.

## 2026-11-10 F01-03 Set up PostgreSQL migration and runtime connections

### Worked on

Completed F01-03 only. Split the disposable local PostgreSQL database into separate migrator and runtime roles, made the runtime connection the application default, added a migration-only connection and reusable role/grant scripts, ran a clean migration as the migrator, and proved the runtime can read/write tables but cannot create or alter schema. The F01-03 checkpoint is commit `1334fae`. No base web/build entry points or application features were added.

### Changed

- Added `database/setup/roles.sql` to create/update the migrator and runtime roles, transfer database/schema ownership, revoke ambient access, and grant only runtime DML/sequence access.
- Added `database/setup/runtime-grants.sql` to reapply runtime grants after migrations and make `migrations` read-only for runtime.
- Added `scripts/setup-database-roles.sh` and `scripts/grant-runtime-access.sh`, with local `sudo` mode and CI `PSQL_MODE=direct` support.
- Added the `pgsql_migration` connection in `config/database.php` using shell-only `DB_MIGRATION_*` credentials.
- Changed the default database and queue fallbacks from SQLite to PostgreSQL.
- Added migration-only environment comments to `.env.example`.
- Updated the Composer `setup` script not to run migrations on the runtime role and added a `composer migrate` script using `pgsql_migration`.
- Updated `docs/local-development.md`, ADR-012, `docs/verification-and-release.md`, `README.md`, `AGENTS.md`, `logs/progress.md`, and `logs/handoff.md`.
- Rotated the local runtime password and created a separate migrator secret file outside the repository; removed the old temporary owner role.

### Roles and privileges

| Role | Purpose | Verified privileges |
|---|---|---|
| `repair_smart_migrator` | Migrations and schema ownership | Owns `repair_smart_local` and `public`; `CREATE` on `public`; no superuser, createdb, createrole, or bypassrls |
| `repair_smart_runtime` | Application default | Connect, `public` usage, table DML, sequence usage; no schema/database `CREATE`; no ownership; no bypassrls |

- Database: `repair_smart_local`.
- Runtime credentials: `/home/ubuntu/.config/repair-smart/local-db.env`, mode `600`.
- Migration credentials: `/home/ubuntu/.config/repair-smart/migrator-db.env`, mode `600`.
- Runtime `.env` contains only runtime credentials; `database.connections.pgsql_migration.username` is `null` in the runtime config.
- Application default: `pgsql`.
- Migration connection: `pgsql_migration`.
- Old `repair_smart_local` role removed.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-database-roles.sh` | Created/updated both roles; transferred database/schema ownership; applied grants |
| Role query | Both roles `rolsuper=false`, `rolcreatedb=false`, `rolcreaterole=false`, `rolbypassrls=false` |
| Database/schema owner query | `repair_smart_local` and `public` owned by `repair_smart_migrator` |
| Runtime schema/database privilege query | `runtime_schema_create=f`, `runtime_database_create=f`, `runtime_schema_usage=t` |
| Runtime table privilege query | `users` select/insert/update/delete `t`; `migrations` select `t`, insert `f` |
| Runtime sequence query | `users_id_seq` usage `t` |
| `php artisan migrate:fresh --database=pgsql_migration --force` | Exit 0; all three skeleton migrations ran |
| `php artisan migrate:status --database=pgsql_migration` | All three migrations `Ran` |
| `./scripts/grant-runtime-access.sh` | Applied table/sequence grants and revoked runtime writes on `migrations` |
| Runtime DML probe | Insert/read/update/delete on `users` succeeded; synthetic row removed |
| Runtime `CREATE TABLE` | Denied |
| Runtime `ALTER TABLE users` | Denied |
| Runtime `CREATE SCHEMA` | Denied |
| Runtime write to `migrations` | `permission denied for table migrations` (exit 1) |
| Role/grants rerun | Idempotent; runtime probe passed again |

### Verification

- The application runtime connection uses `repair_smart_runtime` and connects to PostgreSQL 18.6.
- The migrator runs clean migrations and `migrate:status` through `pgsql_migration`.
- Runtime table DML and sequence access work.
- Runtime cannot create tables, alter existing tables, create schemas, or write migration history.
- The local `.env` and both credential files remain outside version control; the runtime `.env` is mode `600`.
- No the application-specific web/build entry points were changed.

### Remaining

- **F01-04 Add the base web and build entry points** is next.
- F01-04 replaces the default welcome page and Bunny font directive, adds shared public Tailwind styles, runs the Vite build, and verifies `/up`.
- F01-05 configures the PostgreSQL test runner and Pint.
- F01-06 wires the same role setup into CI.
- F01-07 verifies a fresh clone.

### Next AI

Start F01-04. Replace the default Laravel welcome page with a minimal public landing, add shared public Tailwind styles, configure the Vite build without the Bunny font directive, and verify the compiled landing page plus `/up` on a fresh boot. Keep public, counter, and admin asset paths separate. Do not start the test runner until F01-05.

## 2026-11-10 F01-04 Add the base web and build entry points

### Worked on

Completed F01-04 only. Replaced the Laravel welcome page with a minimal public landing, separated the public CSS/JS/view paths, removed the Bunny font directive and third-party font dependency, and verified the production Vite build plus the compiled `/` and `/up` routes. The F01-04 checkpoint is commit `c48e189`.

### Changed

- Moved `resources/views/welcome.blade.php` to `resources/views/public/home.blade.php`.
- Moved `resources/css/app.css` to `resources/css/public.css` and `resources/js/app.js` to `resources/js/public.js`.
- Replaced the default Laravel welcome page with a minimal, mobile-first `Repair Smart` landing and a conditional staff sign-in link that appears only when the login route exists.
- Removed the `Instrument Sans` theme and Bunny font plugin from `vite.config.js`; the public bundle now uses system fonts.
- Updated `vite.config.js` to use only the public entry and document the reserved counter and separate Filament asset paths.
- Added conditional Vite inclusion so a fresh unbundled PHP boot and route tests still return a page without hiding a missing production build.
- Updated `docs/architecture.md`, `docs/local-development.md`, `docs/toolchain.md`, `docs/launch-boundaries.md`, `docs/verification-and-release.md`, `README.md`, `AGENTS.md`, `logs/progress.md`, and `logs/handoff.md`.

### Public paths and liveness

- `GET /` -> `resources/views/public/home.blade.php`.
- `GET /up` -> Laravel health route.
- Public CSS -> `resources/css/public.css`.
- Public JS -> `resources/js/public.js`.
- Future counter entry -> `resources/counter`, reserved for F07-01.
- Filament assets remain in Filament's own paths and are not included in the public entry.
- Build output -> `public/build/`, ignored by Git.

### Build and runtime verification

| Check | Result |
|---|---|
| `npm run build` | Exit 0; manifest, public CSS, and public JS emitted |
| Public CSS output | `public/build/assets/public-Daph76dh.css` — 16.68 kB (4.16 kB gzip) |
| Public JS output | `public/build/assets/public-BvRk9kiK.js` — 0.00 kB |
| Manifest | `public/build/manifest.json` contains `resources/css/public.css` and `resources/js/public.js` |
| External font scan | No `@font-face`, Bunny, Google Fonts, or Instrument Sans references |
| `php artisan route:list --path=up` | `GET|HEAD up` health route registered |
| `php artisan serve` + `GET /` | HTTP 200; page contains `Repair tracking for electronics shops.` and the compiled CSS/JS asset URLs |
| `php artisan serve` + `GET /up` | HTTP 200 |
| Chrome headless at 360x800 and 1280x800 | Landing rendered without overflow; content remained readable and centered |
| `git diff --check` | Exit 0 |

The only external URL in the compiled CSS is Tailwind's license comment (`https://tailwindcss.com`), not a fetched asset.

### Verification

- The compiled public landing loads at desktop and has responsive 360 px classes, no fixed-width content, and a 44 px minimum primary action where the sign-in route exists.
- `/up` is served by Laravel's health route and returns 200.
- The public bundle contains no third-party font requests.
- The Vite build manifest correctly maps both public entries.
- The counter and Filament bundles are documented as separate paths and are not part of the public entry.

### Remaining

- **F01-05 Set up test runners and style checks** is next.
- F01-05 configures PHPUnit and Pint, replaces SQLite test settings with PostgreSQL, and adds the initial application smoke test.
- F01-06 wires CI, including the same two-role PostgreSQL setup.
- F01-07 verifies a clean checkout.

### Next AI

Start F01-05. Establish Laravel PHPUnit and Pint checks, configure the test environment to use PostgreSQL with the runtime/migrator role shape, and add a PostgreSQL application smoke test that fails on a bad connection instead of silently using SQLite. Add the planned TypeScript strict-check script when the counter runner exists. Do not start CI until F01-06.

## 2026-11-10 F01-05 Set up test runners and style checks

### Worked on

Completed F01-05 only. Configured PHPUnit to use an isolated PostgreSQL test database, added a PostgreSQL connection smoke test and public-entry/liveness coverage, established Pint and Composer test/lint scripts, added reusable test-database setup, and proved a database outage fails the suite instead of falling back to SQLite. The F01-05 checkpoint is commit `92a0357`. TypeScript and browser runners remain deferred to F07-01.

### Changed

- Added `repair_smart_test` as the isolated PostgreSQL test database.
- Updated `phpunit.xml` to use PostgreSQL and `repair_smart_test` instead of SQLite.
- Added a `tests/TestCase.php` environment guard so an exported local `DB_DATABASE` cannot redirect tests to the development database.
- Added `tests/Feature/PostgresConnectionTest.php` to assert the PostgreSQL driver, database name, a successful query, and PostgreSQL 18.6.
- Updated `tests/Feature/ExampleTest.php` to cover the public landing and `/up` liveness route.
- Added `scripts/setup-test-database.sh` to create/refresh the test database, apply the same roles, migrate, and grant runtime access.
- Added Composer `lint` and `format` scripts; `composer test` remains the PHPUnit entry point.
- Added ADR-013 and updated `docs/testing.md`, `docs/local-development.md`, `docs/toolchain.md`, `docs/verification-and-release.md`, `docs/launch-boundaries.md`, `README.md`, `AGENTS.md`, `logs/progress.md`, and `logs/handoff.md`.
- Added `DB_TEST_DATABASE=repair_smart_test` to the local-only environment file.
- Rotated the local runtime database password after a command accidentally printed it to the session log; recorded the incident in `logs/errors.md`, updated the local-only secret, and reran tests.

### Test database and commands

- Test database: `repair_smart_test`.
- Migrator role: `repair_smart_migrator`; runtime role: `repair_smart_runtime`.
- `phpunit.xml`: `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=repair_smart_test`.
- `tests/TestCase.php`: forces the same values before boot, so shell-exported local DB settings cannot redirect tests.
- Setup command:
  ```shell
  set -a
  . /home/ubuntu/.config/repair-smart/local-db.env
  . /home/ubuntu/.config/repair-smart/migrator-db.env
  set +a
  ./scripts/setup-test-database.sh
  composer test
  composer lint
  ```
- Planned TypeScript commands remain `npm run typecheck`, `npm run test:unit`, and `npm run test:e2e`, introduced with the counter in F07-01.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Created/refreshed `repair_smart_test`; roles, migrations, and runtime grants applied |
| `composer test` | 4 tests, 9 assertions, passed |
| `php artisan test` | 4 tests, 9 assertions, passed |
| `vendor/bin/pint --test` | Passed |
| `composer lint` | Passed |
| Database-down test (`pg_ctlcluster stop`, then `php artisan test --filter=PostgresConnectionTest`) | Failed with `SQLSTATE[08006]` connection refused against `repair_smart_test`; no SQLite fallback |
| Database restore (`pg_ctlcluster start`) | Passed; `pg_isready` healthy |
| `PostgresConnectionTest` | Asserts `pgsql`, `repair_smart_test`, `select 1`, and PostgreSQL 18.6 |
| Public entry tests | `/` and `/up` return 200 and the landing contains the expected product copy |

### Verification

- PHPUnit runs on PostgreSQL and cannot silently use SQLite.
- A stopped PostgreSQL cluster fails the test with a connection error.
- The test database is isolated from `repair_smart_local`.
- Pint passes and Composer test/lint scripts work.
- The test database setup script is idempotent and reusable by CI.
- TypeScript/browser runners are not configured yet and are explicitly deferred to F07-01.
- No secrets were added to the repository; the runtime password remains in ignored mode-`600` files outside the repo.

### Remaining

- **F01-06 Add continuous integration** is next.
- F01-06 must build the same PostgreSQL roles and test database in CI, run migrations, tests, build, and Pint, and cache by lockfile.
- F01-07 verifies a clean checkout.
- TypeScript and browser runners are added with the counter in F07-01.

### Next AI

Start F01-06. Add GitHub Actions for locked Composer/npm installs, PostgreSQL service or setup with the same migrator/runtime roles, test database creation, migrations, `composer test`, `npm run build`, and `composer lint`. Keep CI credentials synthetic, cache by `composer.lock`/`package-lock.json`, and verify a deliberately failing check. Do not start the application domain work until F01-07 closes the phase gate.

## 2026-11-10 F01-06 Add continuous integration

### Worked on

Implemented the GitHub Actions workflow and ran the complete CI-equivalent sequence locally. GitHub Actions itself is **blocked before job creation** by the repository owner's GitHub billing issue; every run, including bare probe workflows, ends in `startup_failure` with zero jobs. F01-06 remains open pending CI execution.

### Changed

- Added `.github/workflows/ci.yml` with two jobs:
  - PHP tests and formatting: PostgreSQL 18.6 service, exact PHP/Composer setup, Composer cache keyed by `composer.lock`, isolated test database with the migrator/runtime roles, `composer test`, and `composer lint`.
  - Frontend production build: exact Node/npm setup, npm cache, `npm ci`, `npm run build`, and public-build artifact upload.
- Pinned all actions to reviewed commit SHAs.
- Added synthetic CI-only database and application credentials.
- Added the completed workflow details to `docs/toolchain.md`.
- Recorded the GitHub Actions startup/billing blocker and the exposed GitHub CLI token in `logs/errors.md`.
- Updated `README.md`, `AGENTS.md`, `logs/progress.md`, and `logs/handoff.md`.
- Removed the temporary diagnostic workflows from the repository and remote.

### CI implementation

- Workflow: `.github/workflows/ci.yml`.
- Runner: `ubuntu-24.04`.
- PHP: 8.4.27 via `shivammathur/setup-php` 2.40.0 with required extensions and Composer 2.11.2 checksum pin.
- Node: 24.22.2 via `actions/setup-node` v7.1.0 with npm cache; npm 11.19.1.
- PostgreSQL: `postgres:18.6` service with synthetic `ci_admin` credentials.
- Database setup: `scripts/setup-test-database.sh` creates `repair_smart_test`, the same migrator/runtime roles, migrations, and runtime grants.
- Caches: Composer by `composer.lock`; npm by `package-lock.json`.
- Artifacts: `public/build` uploaded for 7 days.
- Action pins: checkout v7.0.1, setup-php 2.40.0, setup-node v7.1.0, cache v6.1.0, upload-artifact v7.0.2.

### CI execution result

GitHub Actions runs were created for the workflow and manual dispatch, but each returned:

```text
conclusion: startup_failure
jobs: total_count 0
```

- No job logs exist because startup failed before jobs were created.
- A minimal `workflow_dispatch` probe on `ubuntu-24.04` failed identically.
- A bare probe with quoted `"on"`, no permissions block, and `ubuntu-latest` failed identically.
- `actionlint` v1.7.12 passes the real workflow.
- Repository Actions are enabled, all actions are allowed, and GitHub's Actions status is operational.
- The repository owner has a GitHub billing issue, which is the current external blocker.

### Local CI-equivalent evidence

The full sequence passed locally:

| Step | Result |
|---|---|
| `composer validate --strict` | Valid |
| `composer install` | Exit 0 |
| `composer check-platform-reqs` | Passed |
| `./scripts/setup-test-database.sh` | Created/refreshed test DB, roles, migrations, grants |
| `composer test` | 4 tests, 9 assertions passed |
| `composer lint` | Passed |
| `npm ci` | 96 packages installed |
| `npm run build` | Passed; public CSS 20.78 kB, JS 0.00 kB, manifest emitted |
| Intentional failing PHPUnit probe | Exit 1; temporary probe removed |

Full local log: `/home/ubuntu/.cache/opencode/f01-06-local-ci-equivalent.log`.

### Verification

- The workflow is syntactically valid and action pins resolve.
- The local equivalent of both CI jobs passes.
- A deliberately failing test is detected with exit 1.
- No CI job evidence exists until the billing/Actions blocker is cleared.
- Temporary probe workflows were removed; only `.github/workflows/ci.yml` remains.

### Remaining

- **Blocked:** owner must resolve the GitHub Actions billing issue or enable Actions.
- After billing is restored, re-run `.github/workflows/ci.yml` from `main`, inspect both jobs and the artifact, and verify a deliberately failing check in a disposable branch.
- Do not start F01-07 or declare the Phase 01 gate complete until CI is green.
- If billing looks correct but startup still fails, open a GitHub Support ticket.

### Next AI

Do not continue to F01-07 yet. Confirm with the owner that the GitHub Actions billing issue is resolved, then re-run the workflow and inspect the PHP and frontend jobs. Keep the local equivalent evidence in the handoff until real CI passes.

## 2026-11-10 F01-07 Verify a clean checkout

### Worked on

Verified the documented setup from a disposable worktree and fixed two real setup bugs found by the clean run. The owner directed implementation to continue without waiting for GitHub Actions because of the account billing issue; the CI deferral is recorded in [ADR-014](../docs/decisions.md).

### Changed

- Added the full documented local setup to `README.md`, including prerequisites, environment preparation, database roles, migration, test database, application run, and checks.
- Fixed the setup order in `README.md` and `docs/local-development.md`: `composer install` must run before `php artisan key:generate` because `artisan` requires `vendor/autoload.php`.
- Fixed `.env.example` to use the runtime role `repair_smart_runtime` instead of the removed `repair_smart_local` role.
- Recorded the Phase 01 gate exception in [ADR-014](../docs/decisions.md).

### Clean-checkout verification

Disposable worktree: `/home/ubuntu/.cache/opencode/f01-07-clean-checkout`, detached at `0299abd` (`Fix runtime role in example environment`). Only documented steps were used.

| Step | Result |
|---|---|
| `cp .env.example .env` and set the local `DB_PASSWORD` from the owner-only secret file | `.env` mode `600` |
| `composer install` | Passed |
| `php artisan key:generate` | Passed |
| `npm ci` | Passed |
| `npm run build` | Passed; public CSS/JS hashed assets and manifest emitted |
| `./scripts/setup-database-roles.sh` | Passed |
| `php artisan migrate:fresh --database=pgsql_migration --force` | Passed; users, cache, and jobs tables created |
| `./scripts/grant-runtime-access.sh` | Passed |
| `./scripts/setup-test-database.sh` | Passed; isolated test database and grants created |
| `composer test` | 4 tests, 9 assertions passed |
| `composer lint` | Passed |
| `php artisan serve` then `GET /` | 200; landing copy and hashed public assets present |
| `GET /up` | 200 |
| Worktree status after setup | Clean apart from ignored `.env`, `vendor`, `node_modules`, and build output |

Logs:

- Setup: `/home/ubuntu/.cache/opencode/f01-07-clean-checkout.log`
- Server smoke: `/home/ubuntu/.cache/opencode/f01-07-serve.log`

The first clean run failed at key generation because the README ordered it before `composer install`. After fixing the order, the second clean run failed with HTTP 500 because `.env.example` still named the removed `repair_smart_local` role. Both fixes were committed and the final clean run passed end to end.

### Verification

- A fresh worktree at `0299abd` installs, migrates, builds, runs the PostgreSQL test suite, passes formatting, and serves `/` and `/up`.
- Setup required only the documented steps plus injecting the local-only database password from the secret file, as documented.
- No generated dependency, build, or secret file was committed.

### Remaining

- F01-06 CI execution remains deferred at owner request. Run `.github/workflows/ci.yml`, inspect both jobs and the artifact, and prove a failing check when GitHub Actions billing is restored. This is a launch gate, not a blocker for local Phase 02 work.
- Commit and push the F01-07 documentation and setup fixes.

### Next AI

Phase 01 is closed with the CI deferral recorded in ADR-014. Start F02-01: migrate the identity and tenant directory (shops, memberships, branches, branch grants), with UUIDs, shop-matching foreign keys, active flags, and a PostgreSQL proof that cross-shop references are rejected.

## 2026-11-10 F02-01 Migrate identities and tenant directory

### Worked on

Added the identity and tenant directory schema needed before tenant context: shops, branches, shop memberships, branch grants, and user access flags. The database now rejects cross-shop membership or branch references through shop-matching composite foreign keys rather than relying on application checks.

### Changed

- Added `users.is_platform_admin` and `users.enabled`. The platform flag is excluded from mass assignment.
- Added `shops` with a UUID primary key, unique lowercase hyphenated slug, display name, enabled flag, and timestamps.
- Added `branches` with a UUID primary key, shop reference, name, active flag, timestamps, and a partial unique index on `(shop_id, lower(name)) WHERE active`.
- Added `shop_memberships` with a UUID primary key, shop and user references, `owner` or `front_desk` role, enabled flag, timestamps, and a unique `(shop_id, user_id)` key.
- Added `membership_branch_grants` with a UUID primary key, shop reference, and composite foreign keys to the membership and branch, both including `shop_id`.
- Added `App\Enums\MembershipRole`, directory models, relationships, and factories for shops, branches, and memberships.
- Added `tests/Feature/TenantDirectoryTest.php` covering UUID generation, relationships, roles, flags, uniqueness, slug format, and cross-shop rejection.
- Recorded the key decision in ADR-015 and updated the architecture summary.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh `repair_smart_test`; all five new migrations applied |
| `composer test` | 10 tests, 26 assertions passed |
| `composer lint` | Passed |
| `php artisan migrate --database=pgsql_migration` | Five new migrations applied to local `repair_smart_local` |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |
| `php artisan about` | Laravel 13.42.0 on PHP 8.4.27; database driver `pgsql` |
| Schema inspection | Composite FKs, active branch-name partial unique index, membership uniqueness, and slug check present |

### Cross-shop proof

The test inserts an Alpha membership with a Beta branch and asserts PostgreSQL SQLSTATE `23503` on `membership_branch_grants_shop_id_branch_id_foreign`. A second test inserts a Beta membership with an Alpha branch and asserts `23503` on `membership_branch_grants_shop_id_membership_id_foreign`. Both fail inside a savepoint, so the outer test transaction remains usable. Duplicate shop memberships and active branch names return `23505`; an invalid shop slug returns `23514`.

### Verification

- Migrations run cleanly on a freshly dropped test database.
- Valid directory records create UUIDs and cast roles and flags correctly.
- Cross-shop grants cannot be written even when application validation is bypassed.
- Runtime grants cover the new tables through `ALTER DEFAULT PRIVILEGES` and the applied grant script.
- Working tree contained only the intended source, test, and documentation changes after verification.

### Remaining

- F02-02 transaction-scoped tenant context is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F02-02. Read the tenant-context section of the technical design and use the directory keys from F02-01. Implement a single transaction entry point that sets `app.shop_id` with a parameterized transaction-local `set_config`, keeps all queries on the same connection, scopes Laravel request state, and clears it in a `finally` path. Prove that reusing one connection across two shops, an exception, and an unscoped read cannot leak the prior shop.

## 2026-11-10 F02-02 Add transaction-scoped tenant context

### Worked on

Added a single tenant transaction entry point that sets a PostgreSQL transaction-local shop ID and clears request state on every exit path. The entry point is container-scoped so long-lived workers do not keep a previous shop.

### Changed

- Added `App\Tenancy\TenantContext` with `run()`, `shopId()`, `hasShop()`, and `requireShopId()`.
- `run()` validates the shop UUID, opens a transaction on the default connection, and sets `app.shop_id` with `select set_config('app.shop_id', ?, true)`.
- Same-shop re-entry reuses the active context; a nested call for another shop throws `LogicException`.
- The shop state is cleared in `finally`. When an outer transaction is still open, the database setting is cleared there as well so a test or job savepoint cannot leave it behind.
- Registered `TenantContext` as a scoped binding in `AppServiceProvider`.
- Added ADR-016 and a technical-design note naming the entry point.

### Commands and results

| Command | Result |
|---|---|
| `composer test` | 15 tests, 57 assertions passed |
| `vendor/bin/pint --test app/Tenancy app/Providers tests/Feature/TenantContextTest.php` | Passed |

### Verification

- Two sequential shops run on the same `DB::connection()` object; the test compares the object IDs.
- The active setting matches the requested shop inside the callback.
- After each callback, `TenantContext` has no shop and `current_setting('app.shop_id', true)` normalizes to null.
- An exception rolls back a shop created inside the callback, clears the context, and the next shop can run normally.
- Same-shop re-entry keeps the context; switching to another shop inside the callback is rejected.
- `requireShopId()` fails when no context is active.
- The tests run inside the test suite's outer transaction, which exercises the savepoint cleanup path rather than only the normal commit path.

### Remaining

- F02-03 PostgreSQL RLS is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F02-03. Add forced row-level security to `branches` and any other tenant relation that is safe to protect now. Keep the narrow pre-context directory lookup (shops, memberships, grants) working; do not force a policy that makes F02-04 unable to resolve access. Use the runtime role and `TenantContext` for positive cases. Prove direct runtime SQL sees zero rows with no context and cannot read or write another shop's branch even without an Eloquent filter.

## 2026-11-10 F02-03 Apply and test PostgreSQL RLS

### Worked on

Applied forced row-level security to `branches` and proved the runtime role cannot see or write another shop's branch without an explicit filter. Kept the narrow pre-context directory tables usable for the upcoming access-resolution task.

### Changed

- Added `2026_11_10_000006_enable_branch_row_level_security.php`.
- Enabled and forced RLS on `branches`.
- Added the `branches_tenant_isolation` policy for all commands using:
  - `USING (shop_id = nullif(current_setting('app.shop_id', true), '')::uuid)`
  - `WITH CHECK (shop_id = nullif(current_setting('app.shop_id', true), '')::uuid)`
- Applied the policy to `PUBLIC` so it covers any runtime role without hardcoding `repair_smart_runtime`.
- Left `shops`, `shop_memberships`, and `membership_branch_grants` without RLS because they are the narrow pre-context access directory. Recorded the rationale and revisit conditions in ADR-017.
- Updated `TenantDirectoryTest` to create and read branches inside `TenantContext`.
- Added `BranchRowLevelSecurityTest`.
- Documented the RLS coverage in `docs/testing.md`.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh `repair_smart_test`; all six new migrations applied |
| `composer test` | 22 tests, 83 assertions passed |
| `composer lint` | Passed |
| `php artisan migrate --database=pgsql_migration` | RLS migration applied to local `repair_smart_local` |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |
| Schema inspection | `relrowsecurity = true`, `relforcerowsecurity = true`, owner `repair_smart_migrator`, runtime `NOBYPASSRLS` |

### Verification

- The runtime role is `repair_smart_runtime`, is not a superuser, and does not bypass RLS.
- Direct `select * from branches` with no `app.shop_id` returns zero rows.
- Setting `app.shop_id` to an empty string also returns zero rows.
- An unknown shop UUID returns zero rows.
- Inside Alpha context, an unfiltered `branches` query returns only Alpha branches; Beta is invisible.
- Inserting a Beta branch inside Alpha context returns SQLSTATE `42501`.
- Updating a Beta branch by ID inside Alpha context affects zero rows.
- Changing an Alpha branch's `shop_id` to Beta returns SQLSTATE `42501`.
- Existing directory tests now set tenant context for branch creation and reads.

### Remaining

- F02-04 shop, branch, and permission resolution is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F02-04. Resolve a shop by exact slug and an authenticated user's enabled membership from the narrow directory, then enter `TenantContext` before reading branches. Owners see all active branches in their shop; front desk sees only granted active branches. Keep platform admin access separate and do not grant repair access from `is_platform_admin`. Add explicit owner/front-desk policies with branch predicates. Prove Alpha owner sees Main and Annex, Alpha Main desk is denied Annex and Beta, and a platform admin without membership is denied.

## 2026-11-10 F02-04 Resolve shop, branch and permission

### Worked on

Added staff directory resolution by authenticated user and exact shop slug, branch reads inside tenant context, and explicit shop and branch policies. Also added the missing enabled flag on branch grants so front-desk access can be revoked without deleting history.

### Changed

- Added `membership_branch_grants.enabled` with a default of true and a model cast.
- Added `App\Tenancy\ShopAccess`, a value object holding the shop, membership, role, and authorized active branches.
- Added `App\Tenancy\ShopAccessResolver`:
  - Requires an enabled user, enabled shop, exact slug, and enabled membership.
  - Owners receive all active branches.
  - Front desk receives only active branches with an enabled grant; zero authorized branches means no access.
  - Branch reads run inside `TenantContext`, so forced branch RLS applies.
- Added `App\Policies\ShopPolicy` with `view` and owner-only `manage`.
- Added `App\Policies\BranchPolicy` with `view`, `operate`, and owner-only `manage`, each using the resolved branch set.
- Registered both policies explicitly in `AppServiceProvider`.
- Updated `UserFactory` to set the platform flag and enabled state explicitly.
- Added `tests/Feature/ShopAccessTest.php`.
- Documented the resolver and policies in ADR-018, the technical design, testing notes, and security guidance.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh `repair_smart_test`; seven new migrations applied |
| `composer test` | 28 tests, 133 assertions passed |
| `composer lint` | Passed |
| `php artisan migrate --database=pgsql_migration` | Grant-enabled migration applied to local `repair_smart_local` |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |

### Verification

- Alpha owner resolves both active Alpha branches and no Beta branch; owner shop management and branch management are allowed.
- Alpha Main-only front desk resolves only Alpha Main; Annex and Beta are denied for shop view and branch operation.
- A platform administrator with no membership cannot resolve Alpha and is denied shop and branch abilities.
- Disabled membership, disabled user, and disabled shop all resolve to no access.
- A disabled grant and a grant to an inactive branch produce no front-desk access.
- An unknown slug resolves to null.
- The inactive branch is excluded from the owner's branch set.
- Policy checks use the same resolver, so shop and branch decisions cannot drift apart.

### Remaining

- F02-05 authentication integration is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F02-05. Verify the current Fortify version and Laravel 13 installation instructions against official documentation before adding dependencies. Use session sign-in, logout, sign-in throttling, session regeneration, secure cookies, and same-origin return paths. Add a guarded CLI command for the first platform administrator without a seeded production password. Disable open staff registration. Use the configured transactional mailer for password reset and Mail::fake in tests. Prove invalid sign-in is throttled, the session ID rotates after login, logout invalidates protected routes, and a direct unauthorized redirect is rejected.

## 2026-11-10 F02-05 Integrate authentication

### Worked on

Integrated Fortify 1.42.0 session authentication with sign-in, logout, password reset, throttling, session regeneration, disabled-user handling, same-origin redirects, and a guarded first-platform-admin command. Open staff registration remains disabled.

### Changed

- Added `laravel/fortify` v1.42.0 and verified it supports Illuminate 13.
- Enabled only Fortify password resets. Registration, profile updates, password updates, two-factor authentication, passkeys, and email verification are disabled.
- Removed the generated two-factor/passkey migrations and unused Fortify actions.
- Added a custom authentication closure that lowercases the email, requires an enabled user, and verifies the password hash.
- Added a five-per-minute sign-in limiter keyed by normalized email and IP.
- Added `App\Http\Responses\LoginResponse` to accept only relative paths or the current origin for `url.intended`, otherwise falling back to `/account`.
- Added `EnsureUserIsEnabled` to the web middleware group so a disabled user's existing session is invalidated.
- Defaulted session cookies to secure when `APP_ENV=production`; local HTTP stays usable.
- Added login, forgot-password, reset-password, confirm-password, and temporary account views with the public CSS bundle.
- Added `GET /account` as the authenticated landing until F03 panels.
- Added `platform:create-admin` with an existing-admin guard, prompted or generated password, normalized email, verified email timestamp, and no seeded credential.
- Removed the default seeded `test@example.com` user from `DatabaseSeeder`.
- Added ADR-019 and updated the toolchain, local development, security, testing, and technical design docs.

### Commands and results

| Command | Result |
|---|---|
| `composer require laravel/fortify:^1.42` | Installed v1.42.0 and dependencies |
| `php artisan fortify:install` | Published config, provider, actions, and unused migrations; unused pieces removed |
| `composer validate --strict` | Valid |
| `composer test` | 42 tests, 208 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 25.60 kB, JS 0.00 kB |
| `composer check-platform-reqs` | Passed |
| `composer audit` | No security advisories |
| Route smoke on local server | `/login` 200, `/forgot-password` 200, `/account` 302, `/register` 404, `/user/confirm-password` 302 |
| `php artisan route:list` | Login, logout, password reset, confirm-password, and account routes present; no registration or passkey routes |

### Verification

- Valid credentials with mixed-case email sign in, regenerate the session ID, and reach `/account`.
- Invalid credentials and disabled users are rejected without authentication.
- The sixth invalid sign-in in a minute returns HTTP 429.
- Logout invalidates `/account`; a disabled user with an existing session is logged out.
- An external `url.intended` is replaced with `/account`; a same-origin path is preserved.
- Password reset mail is sent through the notification fake; a valid token changes the password.
- Open registration returns 404.
- The command creates the first platform admin with a prompted or generated password, refuses a second admin, and refuses an existing email.
- The public landing's staff sign-in link now resolves because `login` exists.

### Remaining

- F02-06 scope and permission fixtures are next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F02-06. Build reusable fixture helpers for Alpha and Beta shops, Alpha Main and Annex, Beta Main, the platform admin, both owners, the Alpha Main-only desk, the multi-shop desk, and the disabled Alpha desk. Add disabled branch-grant and disabled-branch cases. Use explicit `TenantContext` for every branch write because branches are RLS-protected. Apply the helpers to HTTP and database isolation tests. Tests must not depend on execution order or prior tenant state; keep each test inside its own transaction.

## 2026-11-10 F02-06 Add scope and permission fixtures

### Worked on

Extracted a reusable Alpha/Beta tenant fixture set and applied it to HTTP authentication, policy, and direct RLS tests. The set includes owners, front-desk users, a multi-shop user, disabled membership, disabled grant, and inactive branch cases.

### Changed

- Added `tests/Support/TenantFixtures` and `tests/Support/TenantFixtureSet`.
- Added `tests/Feature/TenantFixtureTest.php`.
- Fixture keys follow `docs/fixtures.md`:
  - Shops: `alpha`, `beta`.
  - Branches: `alpha_main`, `alpha_annex`, `alpha_inactive`, `beta_main`.
  - Users: `platform_admin`, `alpha_owner`, `beta_owner`, `alpha_main_desk`, `multi_shop_desk`, `alpha_disabled_desk`, `alpha_disabled_grant_desk`, `alpha_inactive_branch_desk`.
  - Matching memberships and grants.
- All fixture users share a random password generated per fixture set; no deterministic fixture password is committed.
- Branch fixture writes run through `TenantContext`, so forced RLS applies during setup.
- Refactored `ShopAccessTest` and `BranchRowLevelSecurityTest` to use the shared fixtures.
- Added an HTTP sign-in test that uses fixture users and then checks the same shop policy scope.
- Documented the negative fixtures and test helper in `docs/fixtures.md` and `docs/testing.md`.

### Commands and results

| Command | Result |
|---|---|
| `composer test` | 48 tests, 291 assertions passed |
| `composer lint` | Passed |

### Verification

- The fixture set creates two shops, four branches, eight users, eight memberships, and six grants.
- Alpha RLS context sees all three Alpha branches, including the inactive one; Beta sees one.
- The owner resolves two active Alpha branches; the inactive branch is excluded.
- Alpha Main-only desk resolves one branch; Annex and Beta are denied.
- Multi-shop desk resolves Alpha Main in Alpha and Beta Main in Beta without carrying branches across.
- Disabled membership, disabled grant, and inactive-branch grant all resolve to no shop access.
- Platform admin without membership remains denied.
- HTTP sign-in with fixture users reaches `/account`, and the authenticated user gets the same branch-scoped policy decisions.
- Fixture-created branches are invisible without tenant context.
- Every fixture test creates its own data inside the test transaction; no test depends on execution order or prior tenant state.

### Remaining

- F02-07 baseline audit and redaction is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F02-07. Add an `audit_events` table and a safe audit writer for privileged actions and request IDs. Store action, actor, target type and ID, safe changed field names or summaries, request ID, and server time; never store raw phone numbers, tokens, complaint text, passwords, or provider secrets. Add request-ID middleware and log/exception redaction that is testable. Prove a synthetic denied action and a successful administrative change produce useful diagnostics without sensitive values. Run the restricted SQL, scoped HTTP, and session tests before closing the phase gate.

## 2026-11-10 F02-07 Add baseline audit and redaction

### Worked on

Added durable audit events for privileged actions, bounded request IDs for web requests, and a shared redaction layer for logs and exception reports. Wired the first platform-administrator creation through the audit writer inside the same transaction as the user insert.

### Changed

- Added the `audit_events` table with optional shop, branch, and actor references, action, target type/ID, changed field names, safe summary, request ID, and server timestamp.
- Added `App\Models\AuditEvent`.
- Added `App\Audit\AuditLogger` with action/target/field key validation, branch-shop matching, summary and target-ID redaction, and request-ID capture.
- Updated `platform:create-admin` to write the user and audit row atomically.
- Added `AssignRequestId` to the web middleware group. It accepts a bounded client `X-Request-ID` or generates a UUIDv7, shares it through scoped log context, returns it in the response, and keeps it in exception reports.
- Added exception context and response callbacks so request IDs survive the middleware `finally` path.
- Added `SensitiveDataRedactor`, a Monolog processor, and a logging tap.
- Applied the redaction tap to single, daily, monthly, Slack, Papertrail, stderr, syslog, and errorlog channels.
- Redaction covers sensitive context keys, Ghana phone patterns, bearer tokens, `key=value` secrets, long hex values, and exception payloads with args removed from traces.
- Added ADR-020 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; audit migration applied |
| `composer test` | 58 tests, 354 assertions passed |
| `composer lint` | Passed |
| Phase 02 focused gate (`BranchRowLevelSecurityTest`, `ShopAccessTest`, `TenantFixtureTest`, `AuthenticationTest`, `AuditLoggerTest`, `RequestIdAndRedactionTest`) | 39 tests, 272 assertions passed |
| `php artisan migrate --database=pgsql_migration` | Audit migration applied to local `repair_smart_local` |
| `./scripts/grant-runtime-access.sh` | Runtime audit DML confirmed |
| `php artisan config:cache` then `config:clear` | Passed |
| Audit schema inspection | Shop/branch composite FK, branch-requires-shop check, actor null-on-delete, runtime DML present |

### Verification

- A successful administrative change records actor, shop, branch, action, target, changed field names, summary, and request ID.
- A synthetic denied branch action records safe diagnostics with the request ID.
- Audit summaries containing phone/token patterns are redacted.
- A branch from another shop is rejected by the audit writer.
- Audit writes work inside `TenantContext`.
- The platform-admin command writes its audit row in the same transaction.
- Valid client request IDs are preserved; invalid IDs become UUIDv7 values.
- Request IDs are available inside the request context and cleared afterward.
- Exception responses retain the request ID header; exception reports include it.
- Log context and message redaction removes phones, tokens, complaints, customer names, and emails, while preserving safe diagnostics.
- Exception payloads in logs keep class, redacted message, code, file, line, and argument-free traces.
- The Phase 02 restricted SQL, scoped HTTP, and session gate passes.

### Remaining

- Phase 03 starts at F03-01 Filament panel installation and isolation.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F03-01. Verify the current Filament 5 version and Laravel 13 installation steps against official documentation before installing. Create distinct platform and shop panels with separate routes, shared Laravel authentication, and panel access checks: platform admins only for the platform panel, enabled shop memberships for shop panels. Keep the counter bundle separate from Filament assets. Prove a platform admin can open platform settings, an owner can open only authorized shop panels, and direct wrong-panel URLs are denied.

## 2026-11-10 F03-01 Install and isolate Filament panels

### Worked on

Installed Filament 5.11.2 and replaced the generated admin panel with separate platform and shop panels. Both panels use the existing Fortify session authentication, and the shop panel is tenant-aware and owner-only.

### Changed

- Installed `filament/filament` v5.11.2 with its panel, Livewire, and asset dependencies.
- Removed the generated `/admin` panel.
- Added `PlatformPanelProvider` at `/platform` and `ShopPanelProvider` at `/shop/{tenant:slug}`.
- Added `PlatformSettings` and `ShopSettings` placeholder pages.
- Added `EnsureShopPanelAccess` and registered it as persistent tenant middleware.
- Added `AssignRequestId` and `EnsureUserIsEnabled` to both panel middleware stacks.
- Made Filament authenticated and tenant middleware persistent for Livewire requests.
- Implemented `FilamentUser` and `HasTenants` on `User`:
  - Platform panel requires `is_platform_admin`.
  - Shop panel requires at least one enabled owner membership.
  - Tenants are enabled shops with an enabled owner membership.
  - `canAccessTenant()` requires an owner access object.
- Implemented `HasName` on `Shop` for the tenant menu.
- Added `/shop/{shop:slug}/admin` as an authenticated redirect to the canonical Filament tenant URL `/shop/{shopSlug}`.
- Updated the account page with platform and owner-shop panel links.
- Kept Filament CSS, JavaScript, and fonts under their own ignored public paths; the public and counter Vite entries are unchanged.
- Added ADR-021 and updated the architecture, local development, security, technical design, testing, toolchain, and README docs.

### Commands and results

| Command | Result |
|---|---|
| `composer require filament/filament:^5.11` | Installed Filament 5.11.2 |
| `php artisan filament:install --panels` | Published Filament assets and generated the initial panel |
| `composer test` | 65 tests, 384 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 43.89 kB, JS 0.00 kB |
| `composer validate --strict` | Valid |
| `composer audit` | No security advisories |
| `php artisan config:cache` then `config:clear` | Passed |
| `php artisan route:list` | Platform and shop panel routes registered; no Filament login/registration routes |

### Verification

- Platform admin opens `/platform` and `/platform/settings`.
- Alpha owner opens `/shop/alpha-repairs` and the shop settings page.
- Alpha owner cannot open Beta, and Beta owner cannot open Alpha.
- Alpha owner cannot open the platform panel.
- Platform admin without membership cannot open the shop panel.
- Alpha Main-only front desk cannot open either administration panel.
- Guests are redirected to the shared `/login`.
- The account page links platform admins to platform settings and owners to their authorized shop panels; front desk sees no shop administration link.
- `/shop/{slug}/admin` redirects to `/shop/{slug}`.
- Filament assets are separate from the public/counter Vite bundles.

### Remaining

- F03-02 atomic shop provisioning is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F03-02. Add the platform-only provisioning action/page that creates the shop directory row, initial settings, first branch, and default status labels in one transaction. Validate the immutable slug and bind branch writes to the new shop with `TenantContext`. Add platform-only suspend and reactivate actions that retain all data. Audit provisioning and activation changes with `AuditLogger` inside the same transaction. Prove Alpha and Beta provision independently, a duplicate slug cannot create a partial shop, a forced rollback leaves nothing behind, and a suspended shop rejects new staff actions until reactivated.

## 2026-11-10 F03-02 Provision a shop atomically

### Worked on

Added atomic platform shop provisioning, initial shop settings, the first branch, default repair statuses, and retain-on-suspend/reactivate lifecycle actions. Added forced RLS to the new settings and status tables and wired a platform Filament shop directory.

### Changed

- Added `shop_settings` with brand color, logo digest/path, collection SMS flag, and revision.
- Added `repair_statuses` with shop-scoped stable keys, staff/public labels, order, and active flag.
- Enabled and forced the shop RLS policy on both new tables.
- Added `ShopSettings` and `RepairStatus` models and `Shop` relationships.
- Added `DefaultRepairStatuses` with the eight launch statuses from the technical design.
- Added `ShopProvisioner`:
  - Validates a trimmed name, immutable slug, and first-branch name.
  - Creates the shop directory row, settings, first branch, and statuses in one outer transaction.
  - Runs settings/branch/status writes inside `TenantContext`.
  - Writes a `shop.provisioned` audit event in the same transaction.
  - Converts a duplicate-slug race into a validation error.
- Added `ShopLifecycle` suspend/reactivate actions that retain data and audit `shop.suspended` / `shop.reactivated`.
- Added the platform `ShopResource` at `/platform/shops` with create, suspend, and reactivate actions.
- Updated test fixtures to seed Alpha/Beta settings and default statuses.
- Added ADR-022 and updated the architecture, fixtures, local development, security, technical design, testing, and README docs.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; settings, statuses, and RLS migrations applied |
| `composer test` | 72 tests, 446 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.11 kB, JS 0.00 kB |
| `php artisan migrate --database=pgsql_migration` | Settings, statuses, and RLS migrations applied locally |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |

### Verification

- Provisioning creates one shop, one settings row, one branch, eight statuses, and one audit event.
- Settings and statuses are invisible without tenant context and visible inside the new shop context.
- Alpha and Beta/Gamma shops provision independently.
- A duplicate slug is rejected without a partial shop or audit row.
- A forced outer rollback leaves no shop or provisioning audit event.
- Suspending a shop removes resolver, policy, panel, and account access; reactivation restores it.
- Suspend/reactivate audit rows store the actor and changed field name only.
- The platform shop list and create pages load.
- The Filament create action provisions a shop through `ShopProvisioner`.
- Fixtures now include Alpha/Beta branding settings and default statuses.

### Remaining

- F03-03 owner invitations is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F03-03. Add the `shop_invitations` schema with a high-entropy token digest, expiry, target email, role, authorized branch grants, creator, and used/revoked timestamps. Implement GET preview and POST redemption. GET must not consume the token. Redemption must bind the normalized target email, require or create the matching user identity, lock the invitation transactionally, reject expired/revoked/wrong-identity/concurrent second use, and reject suspended shops. Present the token URL copy-once to the authorized platform/owner operator. Never store or log the raw token; audit safe invitation metadata without the token. Prove valid one-time use, expired, wrong identity, revoked, concurrent second redemption, and GET leaving the token usable.

## 2026-11-10 F03-03 Create and redeem owner invitations

### Worked on

Added digest-only, one-time owner invitations with copy-once platform URLs, a public preview, existing-user login binding, new-account creation through the invitation, and row-locked redemption.

### Changed

- Added `shop_invitations` with shop, role, normalized target email, SHA-256 token digest, 48-hour expiry, used/revoked timestamps, creator, and accepted user.
- Added `InvitationTokens` (32 random bytes, base64url, SHA-256 digest), `IssuedInvitation`, and `RedeemedInvitation`.
- Added `InvitationIssuer` with email validation, 48-hour expiry, copy-once URL, revocation, and audit events.
- Added `InvitationRedeemer` with row locking, active/shop checks, existing-user identity binding, new-user account creation, owner membership upsert, invitation consumption, and audit.
- Added `InvitationController` with preview, sign-in handoff, and redemption.
- Added `/invite/{token}` preview, `/invite/{token}` redemption, and `/invite/{token}/login` routes with IP throttles.
- Added no-store and no-referrer headers to invitation responses.
- Added the `Invite owner` platform page at `/platform/invite-owner` with a copy-once URL display.
- Added invitation Blade views and audit events without token/email values.
- Added ADR-023 and updated the architecture, local development, security, technical design, testing, and README docs.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; invitation migration applied |
| `composer test` | 77 tests, 509 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.57 kB, JS 0.00 kB |
| `php artisan migrate --database=pgsql_migration` | Invitation migration applied locally |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |
| `php artisan route:list` | Invite preview/redeem/login and platform invite-owner routes present |

### Verification

- Issued invitation stores only the token digest, normalizes the email, and expires after 48 hours.
- GET preview leaves the invitation unused.
- New-owner redemption creates an enabled, verified user, an enabled owner membership, consumes the invitation once, and redirects to login.
- The new owner can open the shop panel.
- Existing-user redemption requires login as the invited email; the login handoff preserves the invitation URL as the same-origin intended path.
- Wrong authenticated identity, unauthenticated existing-user redemption, expiry, revocation, and suspended-shop cases fail without consuming the invitation.
- A second redemption returns 404.
- Invitation responses set no-store and no-referrer headers.
- The platform Invite owner page shows the copy-once URL, and the database stores only the digest.
- Audit rows record issue/redeem/revoke without raw tokens or email values.

### Remaining

- F03-04 staff and branch-grant management is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F03-04. Extend invitations with shop-scoped branch-grant storage for front-desk staff. Add owner-panel staff management: invite front desk with branch grants, deactivate/reactivate memberships and individual grants, and prevent removing or demoting the last active owner. Validate every grant against the current shop and active branch. Create and revoke grants atomically with audit events. Prove a Main-only grant lets staff open Main, a revocation removes access immediately, and crafted cross-shop grants fail. Establish `TenantContext` before branch reads and keep directory queries explicitly shop-scoped.

## 2026-11-10 F03-04 Manage staff and branch grants

### Worked on

Extended front-desk invitations with shop-scoped branch grants and added owner-panel staff management, grant revocation, membership deactivation, and last-owner protection.

### Changed

- Added `shop_invitation_branches` with shop-matching composite foreign keys to invitations and branches.
- Extended `InvitationIssuer`:
  - Owner invitations reject branch grants.
  - Front-desk invitations require at least one active branch.
  - Branch IDs are validated inside `TenantContext` and stored with the invitation.
- Extended `InvitationRedeemer`:
  - Re-checks active branches at redemption.
  - Creates/enables `membership_branch_grants` in the invitation transaction.
  - Rejects a front-desk invitation with no active grants.
- Added `StaffManager`:
  - Front-desk invitation helper.
  - Grant synchronization where selected branches are enabled and unselected grants are disabled, not deleted.
  - Membership deactivate/reactivate.
  - Individual grant enable/disable.
  - Last-active-owner protection.
- Added owner-panel staff management at `/shop/{tenant}/shop-memberships`.
- Added `/shop/{tenant}/invite-staff` with a branch multi-select and copy-once URL.
- Added safe audit events for membership, grant, and invitation changes.
- Added ADR-024 and updated the architecture, local development, security, technical design, testing, and README docs.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; invitation-branch migration applied |
| `composer test` | 84 tests, 550 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 45.82 kB, JS 0.00 kB |
| `php artisan migrate --database=pgsql_migration` | Invitation-branch migration applied locally |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |
| `php artisan route:list` | Owner staff and invite-staff routes registered |

### Verification

- Owner invites a Main-only front desk; redemption creates the membership and enabled Main grant.
- Staff resolver sees Main only; Annex is denied.
- Disabling a grant removes staff access immediately; re-enabling restores it.
- Disabling/ reactivating a membership changes resolver access.
- Cross-shop grants fail in `StaffManager`, invitation issuance, and direct PostgreSQL inserts.
- An invitation whose branch is deactivated before redemption is rejected and leaves no user/membership.
- The last active owner cannot be deactivated; a second owner allows deactivation of the first.
- Owner staff pages load; front desk is denied the owner panel.
- The owner invite-staff Filament action issues an invitation with branch rows.

### Remaining

- F03-05 branch lifecycle management is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F03-05. Add owner branch management: create, rename, deactivate, and reactivate branches. Keep inactive branch rows and historical grants. Reject deactivating the only active branch unless the shop is platform-suspended. Use `TenantContext` for branch reads/writes and audit safe field names. Prove a disabled branch cannot be selected or written by a stale request, grants to it no longer grant access, and historical relations remain. Continue to keep the owner panel owner-only.

## 2026-11-10 F03-05 Manage branch lifecycle

### Worked on

Added owner branch creation, rename, deactivation, and reactivation, plus a panel-level tenant transaction so RLS-protected branches are available to Filament.

### Changed

- Added `EstablishShopTenantContext` to the persistent shop-panel tenant middleware.
- Added `BranchManager` with create, rename, deactivate, and reactivate.
- Rejected deactivating the only active branch while the shop is enabled; allowed it when the shop is platform-suspended.
- Rejected edits to inactive branches and duplicate active names.
- Added owner `BranchResource` at `/shop/{tenant}/branches` with create, rename, deactivate, and reactivate actions.
- Added ADR-025 and updated architecture, local development, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `composer test` | 90 tests, 581 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 45.82 kB, JS 0.00 kB |
| `php artisan route:list` | Branch owner routes registered |

### Verification

- Owner can create, rename, deactivate, and reactivate a branch.
- Duplicate active branch names fail validation.
- Deactivating a branch removes staff access immediately while the grant row remains.
- The only active branch cannot be deactivated in an enabled shop; a suspended shop allows it.
- Inactive branches cannot be renamed, selected for new grants, or used in new invitations.
- Owner branch pages load under panel tenant context; front desk is denied.
- The Filament branch create action works.
- Adr-025 records the panel transaction and lifecycle rules.

### Remaining

- F03-06 branding and sanitized logos was next at this checkpoint; it is complete in the following entry.

## 2026-11-10 F03-06 Add branding and sanitized logos

### Worked on

Added owner name/color/logo editing and a public content-digested logo derivative route with private temporary originals and bounded WebP re-encoding.

### Changed

- Added `BrandingManager`, `LogoProcessor`, and `ProcessedLogo`.
- Added owner settings form at `/shop/{tenant}/settings`.
- Added public `/s/{shopSlug}/logo/{digest}` route with immutable caching, ETag, `nosniff`, and 404 for wrong/suspended cases.
- Validated JPEG/PNG/WebP, 2 MiB, and 2,048 px source limits; re-encoded to <=256 px WebP and <=32 KiB.
- Stored originals privately and temporarily; deleted them after processing.
- Preserved existing branding on processing/storage failure.
- Added ADR-026 and updated architecture, local development, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `composer test` | 97 tests, 647 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 45.94 kB, JS 0.00 kB |
| `php artisan route:list` | Public logo and owner settings routes registered |

### Verification

- Name/color changes increment the settings revision and audit.
- PNG/JPEG/WebP inputs produce scoped WebP derivatives within 256 px and 32 KiB.
- Public logo route serves the correct shop/digest and 404s for wrong shop, wrong digest, or suspended shop.
- Replacing a logo deletes the previous derivative after commit.
- SVG, disguised, corrupt, oversized, and oversized-dimension files fail.
- Storage failure leaves the existing name, color, logo, and revision unchanged.
- Owner settings page and save action work.

### Remaining

- F03-07 workflow labels and SMS preference was next at this checkpoint; it is complete in the following entry.

## 2026-11-10 F03-07 Add workflow label and SMS preferences

### Worked on

Added owner editing of staff/public status labels and the collection-ready SMS flag while keeping stable keys and the fixed transition dictionary.

### Changed

- Added `WorkflowManager` requiring the full status dictionary and validating labels.
- Added owner `/shop/{tenant}/workflow` page with SMS toggle and non-reorderable, non-addable label fields.
- Incremented settings revision and audited `shop.workflow.updated`.
- Added a saved-label preview that renders escaped text.
- Added ADR-027 and updated architecture, local development, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `composer test` | 101 tests, 667 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 45.94 kB, JS 0.00 kB |
| `php artisan route:list` | Owner workflow route registered |

### Verification

- Alpha label/SMS changes leave Beta labels unchanged.
- Revision increments and audit records field names only.
- Missing or changed status keys fail and leave values/revision unchanged.
- A stored `<script>` label is rendered escaped in the saved-label preview.
- Owner workflow page and save action work.

### Remaining

- F03-08 independent onboarding verification closed Phase 03 in the following entry.

## 2026-11-10 F03-08 Verify independent onboarding

### Worked on

Added an end-to-end two-shop onboarding test covering platform provisioning, owner invitation/redeem, second Alpha branch, branding/logos, workflow labels, restricted staff, panel scoping, public logo isolation, and cross-shop denial.

### Changed

- Added `tests/Feature/IndependentOnboardingTest.php` with four scenarios.
- Added `reports/onboarding/` with the F03-08 evidence report and updated the reports index.
- Added Phase 02 and Phase 03 gate evidence to `docs/verification-and-release.md`.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=IndependentOnboardingTest` | 4 tests, 56 assertions passed |
| `composer test` | 105 tests, 723 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 45.94 kB, JS 0.00 kB |

### Verification

- Alpha and Beta provision independently with one owner each.
- Alpha has two branches; Beta has one.
- Alpha/Beta branding, logo digests, and workflow labels stay isolated.
- Restricted staff sees Alpha Main only; Annex and Beta are denied.
- Alpha/Beta owner panels are scoped; platform admin and front desk are denied owner panels.
- Alpha logo digest works on Alpha and 404s on Beta.
- Phase 03 gate is complete locally; CI remains deferred under ADR-014.

### Remaining

- Phase 04 starts at F04-01 customers and devices.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F04-01. Verify a current Ghana-capable phone normalization library against its official documentation before adding it. Add tenant-scoped `customers` and `devices` tables with UUIDs, bounded names/models, nullable non-unique normalized phone, lock state, shop-matching composite keys, forced shop RLS, models, and factories. Prove two customers can share a phone, cross-shop customer-device linkage is rejected, invalid contact formats are rejected, and devices cannot point at another shop's customer.

## 2026-11-10 F04-01 Migrate customers and devices

### Worked on

Added tenant-scoped customers and devices, Ghana-default E.164 phone normalization, shop-matching device ownership, forced shop RLS, models, factories, and schema tests.

### Changed

- Installed `giggsey/libphonenumber-for-php-lite` v9.0.43 after checking the available package against Packagist and the upstream project.
- Added `App\Customers\PhoneNormalizer`: default region `GH`, parse and validate with `PhoneNumberUtil`, store E.164, map failures to a `phone` validation error.
- Added `customers` with UUID, shop, name up to 80, nullable phone, a database E.164 format check, and a `(shop_id, phone)` index. Phone is not unique.
- Added `devices` with UUID, shop, customer, type/make/model up to 40, optional `DeviceLockState`, and a shop-matching `(shop_id, customer_id)` composite foreign key.
- Enabled and forced the shop RLS policy on both tables.
- Added `Customer`, `Device`, `DeviceLockState`, factories, and Shop relationships.
- Added `tests/Feature/CustomerDeviceTest.php`.
- Recorded ADR-028 and updated architecture, security, technical design, testing, and toolchain docs.

### Commands and results

| Command | Result |
|---|---|
| `composer require giggsey/libphonenumber-for-php-lite:^9.0` | Installed v9.0.43 |
| `./scripts/setup-test-database.sh` | Fresh test database; customer/device migrations applied |
| `php artisan test --filter=CustomerDeviceTest` | 6 tests, 22 assertions passed |
| `composer test` | 111 tests, 745 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 21.14 kB, JS 0.00 kB |

### Verification

- `0240000001`, `+233 20 000 0001`, and `020 000 0001` normalize to `+233240000001`/`+233200000001`; empty values become null.
- Short and non-numeric values raise a `phone` validation error.
- Two customers can share a normalized phone.
- Device/customer relationships and lock-state casting work.
- A Beta device pointing at an Alpha customer is rejected with SQLSTATE `23503`.
- Customers/devices return zero rows without context and only the current shop inside context.
- A non-E.164 phone is rejected with SQLSTATE `23514`.

### Remaining

- F04-02 repairs and status events completed in the next entry.

## 2026-11-10 F04-02 Migrate repairs and status events

### Worked on

Added branch display/change counters, repairs, immutable status events, shop-matching references, forced RLS, and a status backfill for existing shops.

### Changed

- Added `branches.next_display_number` (default 1) and `branches.change_cursor` (default 0).
- Added a `(shop_id, customer_id, id)` unique key to devices so repairs can enforce device ownership.
- Added `repairs` with UUID, shop, branch, customer, device, per-branch display number, status key, version, complaint (500), condition note (250), SMS preference/recipient snapshot, and timestamps.
- Added positive display-number/version checks and an E.164 recipient check.
- Added shop-matching composite foreign keys for branch, customer, device/customer ownership, and status key.
- Added `repair_status_events` with immutable shop, branch, repair, version, from/to status, public-label snapshot, actor, and server time; `(repair_id, repair_version)` is unique.
- Enabled and forced shop RLS on both tables.
- Added a migration that backfills default statuses for existing shops under tenant context with `insertOrIgnore`.
- Added `Repair` and `RepairStatusEvent` models plus relationships and the derived `RS-000001` reference.
- Added `tests/Feature/RepairSchemaTest.php`.
- Recorded ADR-029 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; repairs/events/RLS/backfill applied |
| `php artisan test --filter=RepairSchemaTest` | 6 tests, 24 assertions passed |
| `composer test` | 117 tests, 769 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed |
| `php artisan migrate --database=pgsql_migration` | Local migrations applied |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |

### Verification

- A repair plus first event stores `RS-000001`, version 1, status `received`, and the event public label.
- Duplicate branch display numbers and duplicate repair event versions return `23505`.
- Cross-shop branch, customer, device, and status references return `23503`.
- A device outside the selected customer is rejected by the ownership key.
- Repairs/events return zero rows without context and only the current shop inside context.
- The backfill adds any missing default statuses for existing shops.

### Remaining

- F04-03 validation completed in the next entry.

## 2026-11-10 F04-03 Implement intake validation and customer/device selection

### Worked on

Added a side-effect-free intake validator and DTO covering new/existing customer and device shapes, branch/shop scope, bounded text, phone normalization, and SMS recipient rules.

### Changed

- Added `App\Repairs\ValidatedIntake` and `App\Repairs\IntakeValidator`.
- The validator re-reads the active shop branch inside `TenantContext`.
- Existing customer selection must match the shop; new customer input needs a non-empty name and normalizes the phone.
- Existing device selection must belong to the selected customer in the shop; new device input needs type/make/model and resolves lock state.
- Complaint is required up to 500 characters; condition note is optional up to 250; type/make/model/name are bounded.
- SMS opt-in requires a valid customer phone; the validator returns the recipient phone.
- Added `tests/Feature/IntakeValidationTest.php`.
- Recorded ADR-030 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=IntakeValidationTest` | 6 tests, 26 assertions passed |
| `composer test` | 123 tests, 795 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed |

### Verification

- Valid new customer/device, existing customer/device, and no-phone/SMS-off intakes succeed.
- SMS opt-in without a phone fails; SMS opt-in with a phone returns the normalized recipient.
- A device belonging to another customer fails with `device.id`.
- Cross-shop customer and branch selections fail.
- Mixed existing/new shapes and oversized fields fail with field errors.
- Validation performs no writes.

### Remaining

- F04-04 persistence completed in the next entry.

## 2026-11-10 F04-04 Create repair intake action

### Worked on

Added the atomic intake action that allocates a branch display number, creates/reuses customer and device, inserts repair version 1, writes the Received event, and audits in one tenant transaction.

### Changed

- Added `App\Repairs\CreateRepair` and `App\Repairs\RepairIntakeResult`.
- The action runs one outer database transaction and one `TenantContext` transaction.
- The branch is locked with `lockForUpdate()` and rechecked as active.
- Reuses validated existing records or creates new customer/device records.
- Increments `branches.next_display_number` and stores the allocated number.
- Inserts repair version 1 at `received`, the first event with its public-label snapshot and actor, and a `repair.intake` audit event.
- Accepts an optional client repair UUID for the future offline counter.
- Added `tests/Feature/RepairIntakeTest.php`.
- Recorded ADR-031 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=RepairIntakeTest` | 5 tests, 30 assertions passed |
| `composer test` | 128 tests, 825 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed |

### Verification

- Intake creates exactly one customer, device, repair, event, and audit row and increments the branch counter.
- A second intake gets `RS-000002` on the same branch.
- Existing customer/device records are reused without duplicates.
- A forced duplicate-repair-ID failure rolls back new records, the counter, the event, and the audit row.
- A no-phone intake stores no SMS recipient.

### Remaining

- F04-05 transitions completed in the next entry.

## 2026-11-10 F04-05 Implement status transitions and version checks

### Worked on

Added the canonical launch transition graph and a version-checked status action that locks branch and repair, snapshots the public label, and writes event plus audit atomically.

### Changed

- Added `RepairStatusTransitions` with the eight stable keys and their allowed targets.
- Added `ChangeRepairStatus`, `RepairStatusChangedResult`, and `RepairVersionConflictException`.
- Requires a positive expected version, an enabled shop, and an active branch.
- Locks the branch then the repair; a stale version raises a conflict with current version/status.
- Rejects same-status writes, disallowed pairs, terminal transitions, and inactive targets.
- Increments version once, writes the immutable event with the target label snapshot, and audits.
- Added table-driven `tests/Feature/RepairStatusTransitionTest.php`.
- Recorded ADR-032 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=RepairStatusTransitionTest` | 22 tests, 149 assertions passed |
| `composer test` | 150 tests, 974 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed |

### Verification

- All 18 allowed transitions increment the version once and store the target public label.
- Invalid pairs, same-status, and terminal writes fail without changing state.
- A stale expected version raises the conflict with the current version/status and writes nothing.
- Every rejected write leaves repair version, status, history, and audit unchanged.

### Remaining

- F04-06 lookup completed in the next entry.

## 2026-11-10 F04-06 Add restricted operational lookup

### Worked on

Added branch-authorized customer and repair search with limited projections, capped results, ambiguous-phone handling, and actor-aware existing-customer selection.

### Changed

- Added `App\Repairs\RepairLookup`.
- Requires an actor, shop, active branch, and a 2-100 character term.
- Resolves access with `ShopAccessResolver` and requires the branch.
- Owners search shop customers; front desk searches only customers with repair history in the requested branch.
- Repairs are limited to the requested branch and 20 rows; customer projections return only ID/name/phone.
- Phone terms normalize to E.164; non-phone terms still search names; `ILIKE` terms are escaped.
- `IntakeValidator::validate()` now requires a `User` actor and branch access.
- Front desk can select an existing customer only when that customer has history in the requested branch.
- Added `tests/Feature/RepairLookupTest.php`; existing intake tests pass the actor.
- Recorded ADR-033 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=RepairLookupTest` | 3 tests, 14 assertions passed |
| `composer test` | 153 tests, 988 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed |

### Verification

- Owner searches selected-branch repairs and shop customers.
- Alpha Main desk finds only Main-visible customers and Main repairs; Annex searches are denied.
- Beta owner cannot search Alpha.
- Shared phone numbers return separate matches without merging.
- Short terms and non-phone terms behave as defined; customer results cap at 20.
- Front desk loses Annex existing-customer selection; the owner retains it.

### Remaining

- F04-07 verification closed Phase 04 in the next entry.

## 2026-11-10 F04-07 Verify atomicity and historical labels

### Worked on

Added historical-label, failed-history rollback, end-to-end server cycle, cross-scope denial, and branch-lock serialization tests, then closed the Phase 04 gate.

### Changed

- Added `tests/Feature/RepairAtomicityTest.php`:
  - Public label snapshots stay unchanged after status-label edits.
  - A duplicate event-version failure rolls back the status update and audit.
  - Intake, transition, lookup, and cross-scope denial work end to end.
- Added `tests/Feature/RepairConcurrencyTest.php`:
  - Uses a second runtime PostgreSQL connection, `lock_timeout = 250ms`, and expects SQLSTATE `55P03` while the first connection holds the branch row lock.
  - Verifies the next connection reads the committed counter value.
- Added Phase 04 gate evidence to `docs/verification-and-release.md`.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter='RepairAtomicityTest\|RepairConcurrencyTest'` | 4 tests, 22 assertions passed |
| `composer test` | 157 tests, 1010 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |
| `php artisan migrate --database=pgsql_migration` | Nothing to migrate |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |

### Verification

- Editing status labels does not rewrite event text; the initial and diagnosis events keep their original public labels.
- A conflicting existing event version causes the status write to fail and leaves status/version/audit unchanged.
- The server-side intake -> transition -> lookup cycle returns the updated status/version, and cross-branch/shop lookups are denied.
- A second PostgreSQL connection blocks on the branch row and times out with `55P03`; after the first commit it reads the committed counter and can allocate the next value.
- Phase 04 gate closes with the full local suite passing.

### Remaining

- Phase 05 starts at F05-01 session-backed counter JSON routes.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F05-01. Read the counter API contract in the technical design and the Phase 05 tasks. Add session-backed JSON routes for lookup, intake, and status change with request hashing/replay protection and explicit conflict responses. Reuse `IntakeValidator`, `CreateRepair`, `ChangeRepairStatus`, and `RepairLookup`; do not duplicate business rules in controllers. Map `RepairVersionConflictException` to a 409 body with the current version/status. Prove same-origin session auth, actor branch checks, idempotent replay, version conflicts, and redacted request logging.

## 2026-11-10 F05-01 Register session-backed JSON routes

### Worked on

Registered the versioned counter JSON route group behind session auth, CSRF, same-origin verification, explicit JSON media types, request IDs, private no-store headers, and an 8 KiB command-body limit. Added the documented JSON error envelope and a minimal private session identity route.

### Changed

- Added `routes/counter.php` under `/api/counter/v1` with names `counter.session` and `counter.commands`.
- Added the `counter` middleware group:
  - `AssignRequestId`
  - `CounterResponseHeaders`
  - `ForceCounterJson`
  - `VerifyCounterOrigin`
  - `web` (session and CSRF)
  - `auth`
- Updated `AssignRequestId` to reuse an existing request attribute so the counter and web groups share one ID.
- Added `CounterResponseHeaders` for `private, no-store`, `Pragma: no-cache`, and `nosniff`.
- Added `ForceCounterJson` requiring JSON acceptance, JSON content type on unsafe methods, and a maximum 8 KiB body.
- Added `VerifyCounterOrigin` comparing `Origin`/`Referer` to the trusted `app.url` origin, rejecting cross-site/same-site `Sec-Fetch-Site`, and requiring an origin on unsafe methods.
- Added `CounterApiError` and counter exception rendering for `401 UNAUTHENTICATED`, `419 CSRF_EXPIRED`, `403 FORBIDDEN`, `422 VALIDATION_FAILED`, `404 NOT_FOUND`, `429 RATE_LIMITED`, and generic server failures.
- Added `CounterSessionController` returning only the authenticated user ID and current CSRF token.
- Added `CounterCommandController` as an explicit `501 NOT_IMPLEMENTED` placeholder until F05-03 through F05-05 add receipts and command handling.
- Added `tests/Feature/CounterApiMiddlewareTest.php`.
- Recorded ADR-034 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan route:list` | `GET /api/counter/v1/session` and `POST /api/counter/v1/commands` registered |
| `php artisan test --filter=CounterApiMiddlewareTest` | 7 tests, 38 assertions passed |
| `composer test` | 164 tests, 1048 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |
| `php artisan config:cache` then `config:clear` | Passed |

### Verification

- Missing JSON acceptance returns `406 NOT_ACCEPTABLE` with the documented error envelope and private headers.
- Anonymous and flushed/expired sessions return `401 UNAUTHENTICATED`.
- Cross-site `Origin` and `Sec-Fetch-Site` values return `403 CROSS_ORIGIN_REQUEST`.
- Unsafe requests without an origin/referer are rejected; non-JSON content types return `415`.
- A 9,000-byte command body returns `413 PAYLOAD_TOO_LARGE`.
- Authenticated same-origin `GET /session` returns the user ID and CSRF token; a same-origin command reaches the placeholder controller and returns `501 NOT_IMPLEMENTED`.
- `X-Request-ID` is preserved on success and middleware errors; counter responses carry `private, no-store`, `Pragma: no-cache`, and `nosniff`.

### Remaining

- F05-02 session and scope discovery is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F05-02. Extend `GET /session` to return the authenticated user identity, current CSRF token, and authorized active shops/branches. Use `ShopAccessResolver` so Main-only users see only Main, multi-shop users see both memberships, and platform-admin status adds no shop access. Keep the payload private and deterministic for branch selection. Update `CounterApiMiddlewareTest` or add a focused session/scope test. Do not add receipts or command handling yet.

## 2026-11-10 F05-02 Add session and scope discovery

### Worked on

Extended the private counter session route with the authenticated staff identity, current CSRF token, and authorized active shop/branch scope. Reused `ShopAccessResolver` so owner and front-desk rules cannot drift from policies or lookup.

### Changed

- `CounterSessionController` now loads enabled memberships for enabled shops and resolves each through `ShopAccessResolver::forShop()`.
- Owners receive all active branches; front desk receives only active branches with enabled grants.
- Front desk with no active granted branches is omitted; disabled users receive no shops.
- Platform administrators without a membership receive no shop scope.
- Shops sort by name then ID; branches sort by name then ID for deterministic default selection.
- Response shape: `user` identity, `csrf_token`, and `shops` with `id`, `slug`, `name`, `role`, and `branches`.
- Added `tests/Feature/CounterSessionScopeTest.php`; updated the middleware session assertion to the nested identity shape.
- Recorded ADR-035 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter='CounterSessionScopeTest\|CounterApiMiddlewareTest'` | 13 tests, 81 assertions passed |
| `composer test` | 170 tests, 1091 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |

### Verification

- Alpha Main-only desk sees Alpha with `front_desk` role and only Alpha Main.
- Multi-shop desk sees Alpha and Beta in name order with the matching branch in each.
- Alpha owner sees Alpha with both active branches in name order (Annex then Main); the inactive branch is excluded.
- Platform admin has no shop scope even with the platform flag.
- Disabled membership, disabled grant, and inactive-branch grant users see no shops.
- The CSRF token matches the session token.
- Session responses remain private no-store with `nosniff`.

### Remaining

- F05-03 immutable operation receipts is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F05-03. Add the immutable operation receipt table with a unique scope (`shop_id`, `branch_id`, `op_id`), canonical command digest, actor, command type, repair linkage, deterministic success projection, and timestamps. Implement a canonicalizer that recursively sorts object keys and normalizes property ordering so equivalent payloads produce the same digest. Resolve an exact replay before checking mutable repair state, but still re-verify current authorization. Reject reused operation IDs with a changed digest/actor/branch as `OP_ID_REUSED` and preserve the original receipt. Prove equivalent ordering matches, changed payload/actor/branch mismatch is rejected, and the original receipt stays intact. Do not wire intake/status commands yet; F05-04 and F05-05 own that.

## 2026-11-10 F05-03 Implement immutable operation receipts

### Worked on

Added append-only `counter_operations` receipts with forced shop RLS, a canonical command digest covering route scope and actor, exact-replay resolution, and protected model immutability.

### Changed

- Added `counter_operations` with shop/branch/actor references, operation UUID, command type, SHA-256 digest, optional repair reference, deterministic JSON result, acceptance time, and `(shop_id, op_id)` uniqueness.
- Enabled and forced the shop RLS policy on receipts.
- Added `App\Models\CounterOperation` with update/delete rejection.
- Added `App\Counter\CommandDigest`:
  - Recursively sorts associative keys; preserves list order.
  - Hashes shop, branch, actor, command type, and command.
  - Canonicalizes stored results for deterministic key order.
- Added `App\Counter\OperationReceipts`:
  - Re-reads the active branch and re-checks `ShopAccessResolver` access.
  - Looks up by shop and operation ID before mutable repair state.
  - Returns exact replays, records new receipts, and throws `OperationIdReusedException` for a changed branch or digest.
- Added `OperationIdReusedException`.
- Added `tests/Feature/OperationReceiptTest.php`.
- Recorded ADR-036 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; receipt and RLS migrations applied |
| `php artisan test --filter=OperationReceiptTest` | 9 tests, 22 assertions passed |
| `composer test` | 179 tests, 1113 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |
| `php artisan migrate --database=pgsql_migration` | Receipt and RLS migrations applied locally |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |

### Verification

- Equivalent property ordering produces the same digest; list order changes the digest.
- Shop, branch, actor, or command-type changes change the digest.
- Exact replay returns the original receipt, projection, digest, and actor.
- Changed payload, actor, and branch reuses throw `OperationIdReusedException` while the original receipt stays intact.
- The `(shop_id, op_id)` unique key rejects a second receipt across branches with SQLSTATE `23505`.
- Receipts return zero rows without tenant context and one row inside it.
- Update and delete attempts throw `LogicException`.
- Replaying after shop suspension fails live authorization before a receipt is returned.
- The command route remains a placeholder; F05-04/F05-05 own domain wiring.

### Remaining

- F05-04 intake command wiring is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F05-04. Wire the bounded command envelope to intake: validate the envelope, route `type=intake` through `IntakeValidator`/`CreateRepair`, record the receipt and commit atomically. Return the minimal receipt (`op_id`, `repair_id`, `version`, `reference`, `accepted_at`). Resolve an exact replay before mutable checks; reuse the same receipt. Prove replay with the same operation ID creates only one repair/event/receipt, and a failed transaction followed by a corrected new operation ID works. Add a command validator/DTO to keep controllers thin and do not accept authority fields from the client.

## 2026-11-10 F05-04 Wire intake commands

### Worked on

Wired the contract command route to the shared intake validator/action with a bounded envelope, receipt-first replay resolution, atomic repair and receipt writes, and the minimal success projection.

### Changed

- Added `POST /api/counter/v1/shops/{shopSlug}/branches/{branchId}/commands`.
- Added `CounterCommandValidator`:
  - Rejects authority fields and unknown envelope/data/customer/device fields.
  - Requires `op_id` UUID and validates `intake`/`set_status` shapes.
  - Maps contract `device.type`/`device.brand` to `device_type`/`make`.
  - Requires `repair_id`, expected version, and only `status` for status commands.
- Added `CounterCommand` DTO with a digest payload excluding the operation key.
- Added `CounterCommandHandler`:
  - Opens one outer and tenant transaction.
  - Resolves the active branch inside the shop.
  - Resolves an exact receipt replay before intake validation/writes.
  - Runs `IntakeValidator` then `CreateRepair` with the optional client repair UUID.
  - Builds and records `op_id`, `repair_id`, `version`, `reference`, `accepted_at` atomically.
- Replaced the placeholder command route with the contract path.
- Mapped `OperationIdReusedException` and `AccessDeniedHttpException` to `409 OP_ID_REUSED` / `403 FORBIDDEN`.
- Hardened `OperationReceipts::record` with a savepoint retry that re-reads a concurrent winning receipt.
- Added `tests/Feature/CounterIntakeCommandTest.php`; updated the middleware test to expect an invalid-JSON response from the real controller.
- Recorded ADR-037 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter='CounterIntakeCommandTest\|CounterApiMiddlewareTest'` | 16 tests, 112 assertions passed |
| `composer test` | 189 tests, 1196 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |

### Verification

- A valid intake returns the minimal receipt and creates exactly one customer, device, repair, event, and receipt at `RS-000001`.
- Exact replay returns the identical receipt and creates no duplicates.
- A validation failure leaves no repair, customer, or receipt; a corrected new operation succeeds.
- A forced duplicate repair-ID transaction failure rolls back the second customer, counter increment, repair, event, and receipt; a corrected operation then succeeds with `RS-000002`.
- Reusing an operation ID with changed data returns `409 OP_ID_REUSED` and preserves the original receipt.
- Authority fields, unknown envelope/data fields, and malformed JSON fail with `422`/`400` bounded errors.
- Cross-shop branch IDs return a generic 404; an un-granted branch returns 403.
- Suspended shops return 404; `set_status` returns the documented placeholder `501`.

### Remaining

- F05-05 versioned status commands is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F05-05. Replace the `set_status` placeholder with the shared `ChangeRepairStatus` action: validate `expected_version`, stable status key, and repair/branch scope, resolve an exact receipt replay before mutable checks, map `RepairVersionConflictException` to `409 VERSION_CONFLICT` with current version/status, and record the minimal receipt atomically. Prove concurrent same-version updates produce one accepted change and one conflict, and exact replay returns the original receipt.

## 2026-11-10 F05-05 Wire versioned status commands

### Worked on

Replaced the status-command placeholder with the shared version-checked transition action, receipt-first replay resolution, minimal status receipts, and typed conflict details.

### Changed

- Extended `CounterCommandHandler` to route `set_status` through `ChangeRepairStatus`.
- Status commands require a repair UUID, positive expected version, and only `data.status`.
- Receipt replay is resolved before loading the repair or checking its current version.
- Cross-branch/out-of-shop repairs return a generic 404; revoked branch access returns 403.
- Added `RepairVersionConflictException` mapping to `409 VERSION_CONFLICT`.
- Added optional `error.details.current_version` / `current_status` to the counter error envelope.
- Removed the `set_status` placeholder test and controller branch.
- Added `tests/Feature/CounterStatusCommandTest.php`.
- Recorded ADR-038 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=CounterStatusCommandTest` | 8 tests, 69 assertions passed |
| `composer test` | 196 tests, 1263 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |

### Verification

- A status command increments the repair version, snapshots the event, returns the minimal receipt, and audits once.
- Exact replay returns the identical receipt and creates no duplicate event/receipt.
- Replaying an older accepted command after a later status change returns the original receipt instead of a conflict.
- A stale expected version returns `409 VERSION_CONFLICT` with current version/status and writes nothing.
- Two commands carrying the same expected version produce one accepted change and one conflict.
- Reusing an operation ID with changed status data returns `409 OP_ID_REUSED` and preserves the original receipt.
- Invalid transitions, unknown status keys, and missing expected versions return `422`.
- A status command against another branch returns a generic 404 and writes no receipt.

### Remaining

- F05-06 bootstrap and scoped deltas is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F05-06. Add the per-branch transactional change index, cursor checks, consistent bootstrap snapshot, capped delta pages, removal events, settings revision and lease metadata. Reuse the existing branch `change_cursor` and serialise branch writers under the branch lock. Prove writes during bootstrap appear once through bootstrap plus deltas, concurrent branch writes do not create cursor gaps, a 51-item test spans pages, and an old cursor returns `409 RESET_REQUIRED`.

## 2026-11-10 F05-06 Add consistent bootstrap and scoped deltas

### Worked on

Added the branch change index, transactional cursor advancement, consistent bootstrap snapshots, capped delta pages, collected removals, settings/lease metadata, and cursor reset handling.

### Changed

- Added `repair_changes` with per-branch sequence, upsert/removal kind, repair version, optional projection snapshot, shop-matching keys, unique `(branch_id, seq)`, and forced RLS.
- Added `branches.change_floor` and a 500-change retention window.
- Added `RepairChangeLog`:
  - Appends a change and advances `change_cursor` under the branch row lock.
  - Stores a minimal projection (reference, device summary, status, version, updated time).
  - Deletes changes below the retention floor and advances `change_floor`.
- Integrated change appends into `CreateRepair` (upsert) and `ChangeRepairStatus` (upsert, or removal when collected).
- Added `CounterFeed`:
  - Bootstrap locks the branch, returns identity/shop/branch, settings revision, brand, statuses, transitions, cursor, up to 100 recent non-collected repairs, server time, and 24-hour lease.
  - Changes authorize the branch, reject cursors below/above the feed, return up to 50 items with `next_cursor`, `has_more`, settings revision, and lease renewal.
- Added bootstrap and changes routes.
- Added `CursorResetRequiredException` mapping to `409 RESET_REQUIRED`.
- Added `tests/Feature/CounterBootstrapDeltaTest.php`.
- Recorded ADR-039 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; change-feed migrations applied |
| `php artisan test --filter=CounterBootstrapDeltaTest` | 7 tests, 104 assertions passed |
| `composer test` | 203 tests, 1367 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |
| `php artisan migrate --database=pgsql_migration` | Change-feed migrations applied locally |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |

### Verification

- Bootstrap returns shop/branch identity, revision 1, Alpha brand color, 8 statuses, allowed transitions, cursor `2`, and two recent repairs.
- A write after bootstrap appears once through the delta page; bootstrap plus delta contain both repairs without duplicates.
- Fifty-one changes page as 50 + 1 with correct `has_more` and cursors.
- Cursors below the floor, above the watermark, and malformed values return `409`/`422`.
- Branch sequences are contiguous `[1, 2]` and the cursor matches the latest sequence.
- Collected status appends a removal with no projection, and bootstrap's recent set excludes it.
- Main desk cannot bootstrap/changelog Annex; Beta owner cannot read Alpha; suspended shops return 404.

### Remaining

- F05-07 detail, lookup, and config routes is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F05-07. Add authorized repair detail, lookup, and config routes with bounded projections. Repair detail returns the current version, status, known settings revision, and only the fields needed by the counter. Lookup supports explicit customer/repair modes with capped results and no query-string logging. Config returns status labels and branding when the revision changes. Prove direct URL guessing is denied across branches/shops and response snapshots contain only expected fields.

## 2026-11-10 F05-07 Add job detail, lookup and config routes

### Worked on

Added authorized repair detail, explicit customer/repair lookup, and config revision output with bounded projections and query-term redaction.

### Changed

- Added `GET /shops/{shopSlug}/branches/{branchId}/repairs/{repairId}` with a bounded detail projection.
- Added `GET /shops/{shopSlug}/branches/{branchId}/lookup?mode=customer|repair&q=...`, reusing `RepairLookup`.
- Added `GET /shops/{shopSlug}/branches/{branchId}/config` with settings revision, brand, statuses, transitions, and server time.
- Added `CounterFeed::repair()` and `CounterFeed::config()` plus shared active-branch/status helpers.
- Added `CounterRepairController`, `CounterLookupController`, and `CounterConfigController`.
- Added derived `reference` to repair lookup results.
- Redacted `q`/`query`/`search`/`term` query parameters from logged/reported strings.
- Added `tests/Feature/CounterDetailLookupConfigTest.php`; extended the redaction test for lookup URLs.
- Recorded ADR-040 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=CounterDetailLookupConfigTest` | 5 tests, 64 assertions passed |
| `php artisan test --filter=RequestIdAndRedactionTest` | 4 tests, 30 assertions passed |
| `composer test` | 208 tests, 1431 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |

### Verification

- Detail returns the expected exact keys, status label, device/customer contact, complaint, SMS flag, and allowed transitions.
- Cross-branch detail returns 403, cross-shop returns 403, wrong branch/unknown repair returns 404.
- Customer lookup returns only ID/name/phone; front desk sees Main history only, owner sees Annex.
- Repair lookup returns the expected projection with a derived reference and stays branch-scoped.
- Invalid mode/term and un-granted branch requests are rejected.
- Config returns revision, brand, 8 statuses, transitions, and exact keys.
- Lookup URLs redact `q` while preserving non-sensitive parameters.

### Remaining

- F05-08 HTTP contract exercise is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F05-08 and close the Phase 05 gate. Run actual authenticated requests through middleware for the full counter flow. Simulate server commit followed by a lost response and repeat the original request, confirming the same receipt and no duplicate repair/event/receipt. Add response-size fixture measurements and a documented error-code table check. Cover all routes, replay, conflicts, resets, malformed input, and cross-scope denial. Record the Phase 05 gate in `docs/verification-and-release.md`, a report under `reports/`, progress, and handoff.

## 2026-11-10 F05-08 Exercise the HTTP contract

### Worked on

Exercised the complete counter API through authenticated HTTP requests, proved lost-response replay, added per-route rate limits, measured response sizes, recorded error-code coverage, and closed the Phase 05 gate.

### Changed

- Added per-route throttles:
  - Session and lookup: 60 requests per minute.
  - Bootstrap, changes, detail, config, and commands: 120 requests per minute.
- Mapped prepared `419` HttpExceptions to `CSRF_EXPIRED` and `ThrottleRequestsException` to `429 RATE_LIMITED`, preserving `Retry-After`.
- Added `CounterHttpContractTest`:
  - Logs in through Fortify and runs session -> bootstrap -> intake -> replay -> status -> replay -> changes -> lookup -> detail -> config.
  - Asserts identical replay receipts and exactly one repair/event set.
  - Enforces per-response byte budgets and prints measured sizes.
  - Proves synthetic CSRF mapping and lookup throttling.
- Added `reports/api/` evidence index and `reports/api/2026-11-10-055d9d0-counter-http-contract.md`.
- Added the Phase 05 gate to `docs/verification-and-release.md`.
- Recorded ADR-041 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=CounterHttpContractTest` | 2 tests, 113 assertions passed |
| `composer test` | 210 tests, 1547 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |

### Measured response sizes

| Response | Bytes |
|---|---:|
| Session | 386 |
| Bootstrap | 1,556 |
| Intake/status receipt | 177 |
| Changes (2 items) | 701 |
| Lookup | 462 |
| Detail | 587 |
| Config | 1,295 |

### Verification

- Fortify login establishes the session; all subsequent counter requests pass middleware.
- Intake and status replays return identical receipts; database counts remain one repair, two events, two receipts, and two changes.
- Bootstrap and delta cover the write sequence without duplicates.
- Lookup, detail, and config return the expected bounded projections and versions.
- Response budgets pass (session/receipt < 2 KiB, detail/config < 4 KiB, lookup < 8 KiB, bootstrap/changes < 32 KiB).
- `400`, `401`, `403`, `404`, `406`, `409` (`OP_ID_REUSED`, `VERSION_CONFLICT`, `RESET_REQUIRED`), `413`, `415`, `419`, `422`, `429`, and `500` are each covered by a test.
- Phase 05 gate is complete locally; CI remains deferred under ADR-014.

### Remaining

- Phase 06 starts at F06-01 token storage and issuance.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F06-01. Add a repair tracking token that is generated at intake, stored as a digest plus an encrypted recoverable form, URL-safe, and issued in the same transaction as repair/event/receipt/change. Keep raw token generation only in authorized link-generation responses. Add a model/migration with shop-scoped RLS, a unique digest, and rotation/revocation timestamps. Prove tokens resolve by digest, a failed intake leaves no token, and plaintext appears only in the link response. Do not build the public page yet; F06-02/F06-03 own rendering.

## 2026-11-10 F06-01 Add token storage and issuance

### Worked on

Added URL-safe tracking tokens issued inside the intake transaction, stored as a unique digest plus an encrypted recoverable form under forced shop RLS.

### Changed

- Added `repair_tracking_tokens` with shop/branch/repair references, unique SHA-256 digest, encrypted ciphertext, rotation/revocation timestamps, and a partial unique current token per repair.
- Enabled and forced shop RLS on the table.
- Added `TrackingTokens` (24-byte base64url generation, format validation, SHA-256 digest).
- Added `RepairTrackingToken` with hidden ciphertext and current-state helper.
- Added `TrackingTokenIssuer` with single-current protection, encryption, safe audit, and authorized reveal.
- Added `TrackingTokenResolver` for shop/digest/current-token lookup.
- Issued tokens from `CreateRepair` in the same tenant transaction as repair/event/audit/change.
- Added `tests/Feature/TrackingTokenTest.php`.
- Recorded ADR-042 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; token and RLS migrations applied |
| `php artisan test --filter=TrackingTokenTest` | 5 tests, 29 assertions passed |
| `composer test` | 215 tests, 1576 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |
| `php artisan migrate --database=pgsql_migration` | Token and RLS migrations applied locally |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |

### Verification

- Tokens are 32-character URL-safe values and match the stored digest.
- Ciphertext does not contain plaintext; model serialization hides it; current-token lookup works.
- Wrong tokens, malformed tokens, and other shops resolve to null.
- Failed intake and outer rollback leave no repair, token, or token audit row.
- A repair cannot receive a second current token.
- The intake receipt and audit contain no plaintext or digest.
- Existing local repairs are not backfilled; new intakes receive tokens.

### Remaining

- F06-02 branded shop entry is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F06-02. Add the public branded shop entry at `/s/{shopSlug}` using the shop name, safe brand color, and current logo. Keep it text-only with same-origin CSS, no third-party assets, no tracking guidance beyond the minimum, and a generic 404 for inactive/unknown shops. Prove Alpha and Beta render different brands and suspended/unknown shops return the generic not-found response.

## 2026-11-10 F06-02 Serve the branded shop entry

### Worked on

Added the public branded shop entry with the shop name, validated brand color, current sanitized logo, same-origin public CSS, and generic not-found handling.

### Changed

- Added `GET /s/{shopSlug}` via `PublicShopController`.
- Resolved only enabled shops by exact slug.
- Read `shop_settings` inside `TenantContext` so RLS applies.
- Revalidated the hex color and fell back to `#0F766E`.
- Rendered the content-digested logo derivative with a 256 px display cap.
- Added `resources/views/public/shop.blade.php` with noindex/no-follow, no JavaScript, no third-party assets, and minimal tracking guidance.
- Added `tests/Feature/PublicShopEntryTest.php`.
- Recorded ADR-043 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=PublicShopEntryTest` | 3 tests, 23 assertions passed |
| `composer test` | 218 tests, 1599 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 45.21 kB, JS 0.00 kB |

### Verification

- Alpha renders `Alpha Repairs`/`#0F766E` and does not show Beta; Beta renders `Beta Repairs`/`#B45309` and does not show Alpha.
- The page includes noindex/no-follow and the minimal tracking guidance.
- A branding update changes the color and adds the public logo URL; the logo route returns `image/webp`.
- Unknown and suspended shops return a generic 404 without the shop name or brand color.

### Remaining

- F06-03 public timeline is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F06-03. Add `/s/{shopSlug}/t/{token}` that resolves the current token by digest, requires an enabled shop, and renders only public fields: shop branding, current public label, and chronological public event labels/times. Include UTC machine-readable timestamps and local display time. Apply no-store, no-referrer, no-index, bounded throttles, and generic not-found handling for unknown/suspended/revoked tokens. Prove a status change appears on refresh, JavaScript-disabled rendering works, and no customer/private fields appear.

## 2026-11-10 F06-03 Render the public timeline

### Worked on

Added the token-resolved public tracking page with a public-only projection, immutable event history, UTC/local timestamps, privacy headers, and per-shop throttling.

### Changed

- Added `GET /s/{shopSlug}/t/{token}` via `PublicTrackingController`.
- Resolved current tokens by shop/digest and loaded repair/events inside `TenantContext`.
- Projected only shop name/brand/logo and public event labels/times.
- Added `SHOP_TIMEZONE` (default `Africa/Accra`) for display labels; UTC stays in `datetime` attributes.
- Added `ProtectTrackingResponse` with no-store, no-referrer, no-index, and nosniff headers.
- Added a 30/min per-IP+shop `public-tracking` named rate limiter.
- Added `resources/views/public/tracking.blade.php` with server-side rendering, no JavaScript, refresh link, autofocus, and `aria-live`.
- Added `tests/Feature/PublicTrackingTest.php`.
- Recorded ADR-044 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=PublicTrackingTest` | 6 tests, 71 assertions passed |
| `composer test` | 224 tests, 1670 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 45.91 kB, JS 0.00 kB |

### Verification

- The page shows only the shop brand, current public label, and event labels/times; customer name, phone, complaint, and reference are absent.
- Protective headers are present; no `<script>` tags are emitted.
- A status change appears on refresh while the earlier label remains in the timeline.
- UTC `datetime` and `Africa/Accra` display values match the seeded event time.
- A stored `<script>` public label renders escaped.
- Unknown, wrong-shop, revoked, rotated, and suspended-shop tokens return 404 without shop data.
- The 31st request in a minute returns 429.

### Remaining

- F06-04 authorized link sharing is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F06-04. Add the staff tracking-link endpoint at the counter contract path. Require an authorized active branch and repair scope, reveal the current encrypted token only for that authorized response, build the URL from the trusted configured origin, and return no-store/no-referrer headers. Keep the token out of client persistent storage and audit/logs. Prove an authorized actor gets a correct link, while wrong shop/branch, unsigned/unauthenticated requests, and spoofed hosts fail safely.

## 2026-11-10 F06-04 Enable authorized link sharing

### Worked on

Added the authorized counter tracking-link endpoint, revealing the current token only to a branch-authorized actor and building the URL from the trusted application origin.

### Changed

- Added `GET /api/counter/v1/shops/{shopSlug}/branches/{branchId}/repairs/{repairId}/tracking-link`.
- Added `CounterTrackingLinkController` and `CounterFeed::trackingLink()`.
- Reused active-branch/access checks and repair scope; wrong branch/shop/suspended scope fails generically.
- Added `TrackingLinks` to build the URL from `app.url`, never `Host`/`X-Forwarded-Host`.
- Applied `ProtectTrackingResponse` and a 60/min limiter to the link route.
- Returned only `repair_id` and `url`.
- Added `tests/Feature/CounterTrackingLinkTest.php`.
- Recorded ADR-045 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=CounterTrackingLinkTest` | 4 tests, 25 assertions passed |
| `composer test` | 228 tests, 1695 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 45.91 kB, JS 0.00 kB |

### Verification

- An authorized owner receives `repair_id` and the exact `app.url`-based link for the current token.
- The response is no-store/no-referrer/nosniff.
- The link opens the public timeline.
- A spoofed `Host`/`X-Forwarded-Host` does not change the generated origin.
- Unauthenticated, wrong-shop, wrong-branch, and suspended-shop requests fail with 401/403/404.
- Audit rows contain no token.

### Remaining

- F06-05 rotation and revocation is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F06-05. Add owner-only audited tracking-link rotation and revocation. Rotate atomically so the old token stops resolving and exactly one current token remains; revoke so the public page fails generically. Keep token plaintext out of audit/logs and use owner-panel actions plus service tests. Prove old links fail after rotation, new links work, concurrent rotation cannot leave two current tokens, and revocation is immediate.

## 2026-11-10 F06-05 Rotate and revoke links

### Worked on

Added owner-only audited tracking-link rotation/revocation, serialized by a repair-row lock, plus owner-panel actions that retire old tokens immediately and show the replacement once.

### Changed

- Added `TrackingTokenManager`:
  - Owner authorization through `ShopAccessResolver`.
  - Repair-row lock, then current-token lock.
  - Rotation sets `rotated_at`, inserts one new token, audits safe metadata.
  - Revocation sets `revoked_at` and is idempotent.
- Added the owner panel page `/shop/{tenant}/tracking-links` listing recent repairs and offering rotate/revoke actions.
- Read repair/token data inside `TenantContext` so panel pages and direct Livewire tests respect RLS.
- Kept the partial unique current-token index as the database invariant.
- Added `tests/Feature/TrackingTokenRotationTest.php`.
- Recorded ADR-046 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=TrackingTokenRotationTest` | 6 tests, 37 assertions passed |
| `composer test` | 234 tests, 1732 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 46.34 kB, JS 0.00 kB |

### Verification

- Owner rotation invalidates the old link, resolves the new link, and leaves exactly one current token with two historical rows.
- Revocation fails the public link immediately and is idempotent.
- Front desk cannot rotate/revoke.
- Repeated rotations leave three rows and only the latest current; old/intermediate tokens fail.
- The database rejects a second current token with SQLSTATE `23505`.
- The owner panel rotates and revokes a link; the new URL works until revocation, and the old URL fails immediately.
- Audit rows contain no plaintext token or digest.

### Remaining

- F06-06 public privacy protections is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F06-06. Review the public tracking flow end to end: confirm no-store/no-referrer/no-index on all public tracking/logo responses, bounded throttles on shop entry and tracking, log scrubbing for tokens and query terms, plain-text labels, and no third-party assets/analytics. Add any missing middleware and tests, then record the Phase 06 gate if the remaining tasks (F06-02 through F06-05) are complete. Keep the CI deferral under ADR-014 explicit.

## 2026-11-10 F06-06 Add public privacy protections

### Worked on

Hardened the public tracking flow with response headers, per-shop throttles, token path redaction, same-origin asset checks, and privacy evidence.

### Changed

- Added `ProtectPublicPageResponse` for the branded shop entry.
- Added `Referrer-Policy: no-referrer` and `X-Robots-Tag: noindex, nofollow` to the content-digested logo while retaining immutable caching.
- Added a 60/min per-IP+shop limiter for the shop entry and a 120/min logo limiter.
- Extended `SensitiveDataRedactor` to redact `/s/{slug}/t/{token}` and `/invite/{token}` paths.
- Extended public tests to assert headers, throttles, same-origin assets, no third-party assets, no scripts, and token path redaction.
- Added `reports/tracking/` evidence index and `reports/tracking/2026-11-10-ebc71b2-public-privacy.md`.
- Recorded ADR-047 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter='PublicShopEntryTest\|PublicTrackingTest\|CounterTrackingLinkTest\|RequestIdAndRedactionTest\|BrandingTest'` | All passed |
| `composer test` | 235 tests, 1830 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 46.34 kB, JS 0.00 kB |

### Verification

- Shop entry, tracking page, logo, and counter link response carry the intended privacy headers.
- Shop entry, tracking, and logo routes have bounded throttles; the 61st shop-entry request returns 429.
- Tracking/invite token paths are redacted from logged strings.
- Public HTML uses only application-host assets and contains no scripts, analytics, Google Fonts, or jsDelivr references.
- Public labels remain escaped text.

### Remaining

- F06-07 staff-to-guest browser handoff is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F06-07. Create a repair in a staff session, open the returned tracking link in a clean guest browser at a 360 px viewport, and change status multiple times. Capture screenshots or browser evidence for the shop identity, current status, and timeline; confirm no private fields. Record the Phase 06 gate and handoff report, then move to Phase 07 F07-01.

## 2026-11-10 F06-07 Verify customer and counter handoff

### Worked on

Created a synthetic repair through a real staff session, opened its current tracking link in a clean guest Chrome profile at 360 px, changed status twice, refreshed the guest view, and recorded the Phase 06 gate.

### Scenario

- Seeded a synthetic `handoff-repairs` shop, owner, branch, settings, and statuses.
- Started `php artisan serve` and logged in through Fortify.
- Sent an intake command (`RS-000001`, version 1) and requested the tracking link.
- Opened the link in Chrome 156 headless with no staff cookies, 360x800 viewport.
- Sent status commands to `diagnosing` (version 2) and `in_progress` (version 3).
- Refreshed the guest page and captured a second screenshot/DOM.
- Reset the local database to zero shops after evidence collection.

### Results

| Check | Result |
|---|---|
| Staff login | 302 authenticated session |
| Intake | `RS-000001`, version 1 |
| Guest initial view | `Handoff Repairs`, current `Received`, one timeline item |
| Guest refreshed view | Current `In Progress`, timeline `Received` -> `Under Diagnosis` -> `In Progress` |
| Screenshot dimensions | 360 x 800 PNG |
| Private fields in guest DOM | None (no name, phone, complaint, reference) |
| Scripts/third-party assets | None; same-origin CSS only |

Evidence report: `reports/tracking/2026-11-10-dca14e1-staff-guest-handoff.md`.

Raw evidence (outside repo): `/home/ubuntu/.cache/opencode/f06-07-guest-before-360.png`, `f06-07-guest-after-360.png`, `f06-07-guest-before.html`, `f06-07-guest-after.html`.

### Gate

- Phase 06 gate recorded in `docs/verification-and-release.md`.
- Full local suite: 235 tests, 1830 assertions.
- CI remains deferred under ADR-014.

### Remaining

- Phase 07 starts at F07-01 TypeScript counter entry.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F07-01. Add the dedicated Vite counter entry, strict TypeScript config, native view modules, and shared counter CSS. Install and configure Vitest and Playwright (use the host Chrome channel, no bundled browser download if possible). Add the public `/counter` shell route and a minimal mount. Prove `npm run typecheck`, `npm run test:unit`, `npm run build`, and the counter shell route/Playwright check. Keep Filament out of the counter bundle.

## 2026-11-10 F07-01 Set up the TypeScript counter entry

### Worked on

Added the dedicated counter Vite/TypeScript entry, native shell modules, shared Tailwind bundle, public shell route, and Vitest/Playwright scripts.

### Changed

- Added `resources/counter/main.ts`, `app.ts`, `views/shell.ts`, and `counter.css`.
- Added `resources/views/counter/shell.blade.php` with a data-free `#counter-root`, loading state, noindex, and no-JS fallback.
- Added public `GET /counter` (`counter.shell`).
- Added `tsconfig.json` with strict TypeScript.
- Added `vitest.config.ts` and `tests/js/shell.test.ts`.
- Added `playwright.config.ts` and `tests/e2e/counter-shell.spec.ts`; Playwright uses the host Chrome channel at 360x800.
- Added `npm run typecheck`, `test:unit`, `test:e2e`, and `check`.
- Added `tests/Feature/CounterShellTest.php`.
- Updated Vite inputs and `.gitignore` for test artifacts.
- Recorded ADR-048 and updated architecture, local development, technical design, testing, and toolchain docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 1 test passed |
| `npm run test:e2e` | 1 Playwright test passed in Chrome at 360x800 |
| `npm run build` | Passed; counter CSS 20.55 kB, counter JS 0.93 kB |
| `php artisan test --filter=CounterShellTest` | 1 test, 7 assertions passed |
| `composer test` | 236 tests, 1837 assertions passed |
| `composer lint` | Passed |
| Bundle inspection | No Filament references in counter JS/CSS |

### Verification

- The counter shell is public, data-free, noindex, and has a no-JS fallback.
- The TypeScript entry mounts and sets `data-state="ready"` in Chrome at 360x800.
- Unit and browser scripts are repeatable.
- Filament remains outside the counter and public Vite entries.

### Remaining

- F07-02 scoped startup and selection is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F07-02. Build the counter's scoped startup: unauthenticated, loading, no membership, shop/branch selection, bootstrap failure, and authorized startup states. Use `GET /session` and the bootstrap route, keep the active scope in a persistent header, and ensure switching shops/branches never carries the previous scope's local data. Prove multi-shop switching and sign-out return to the login flow. Keep the shell data-free until authorized startup.

## 2026-11-10 F07-02 Build scoped startup and selection

### Worked on

Built the counter startup/selection state machine on top of the shell: session discovery, authorized bootstrap, persistent scope header, shop/branch switching, retry, no-membership, unauthenticated, and sign-out states.

### Changed

- Added `types.ts`, `state.ts`, `api.ts`, `views/app.ts`, and `CounterController` in `app.ts`.
- Replaced the static mount with session/bootstrap startup.
- Added per-user `sessionStorage` scope selection (`{shopSlug, branchId}` only).
- Added persistent header scope, selectors, retry, sign-out, and escaped server labels.
- Added stale-response scope versioning and bootstrap clearing on switches.
- Added Vitest + jsdom startup tests; added the anonymous Playwright startup test.
- Added `reports/counter/` index and `reports/counter/2026-11-10-c09d3de-scoped-startup.md`.
- Recorded ADR-049 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 11 tests passed |
| `npm run test:e2e` | 1 Playwright test passed at 360x800 |
| `npm run build` | Passed; counter JS 10.31 kB, counter CSS 22.79 kB |
| `composer test` | 236 tests, 1837 assertions passed |
| `composer lint` | Passed |

### Chrome evidence

- Initial Alpha Main: `/home/ubuntu/.cache/opencode/f07-02-alpha-main-360.png`
- Switched Beta Main: `/home/ubuntu/.cache/opencode/f07-02-beta-main-360.png`
- Switched Alpha Annex: `/home/ubuntu/.cache/opencode/f07-02-alpha-annex-360.png`
- Signed out: `/home/ubuntu/.cache/opencode/f07-02-signed-out-360.png`

The beta screenshot had no Alpha Main text in the counter body; sign-out showed the sign-in state. Local DB was reset after evidence.

### Verification

- Loading, unauthenticated, no-membership, ready, and error states are covered.
- Stored invalid scope falls back to the first authorized scope.
- Switching shops clears the previous bootstrap before the new request and ignores stale responses.
- Branch selection saves the per-user scope and reloads bootstrap.
- Sign-out calls `/logout`, clears scope, and returns to sign-in.
- Escaped shop labels cannot inject a script.
- Chrome at 360x800 verified multi-shop/branch switching and sign-out.

### Remaining

- F07-03 repair queue is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F07-03. Add the repair queue view using the bootstrap working set: compact rows/cards, status filter, local search affordance, distinct empty-branch and empty-filter copy, a New intake action placeholder, and links to a detail view (F07-05). Keep all data scoped to the active shop/branch. Prove at 360px with touch and keyboard, and cover the two empty states with unit/e2e or Chrome evidence.

## 2026-11-10 F07-03 Build the repair queue

### Worked on

Added the scoped repair queue with bootstrap rows, staff status labels, local search/status filtering, visible count, distinct empty states, and placeholder New intake/detail actions.

### Changed

- Added `views/queue.ts` with `renderQueue()`, `matchesQueue()`, status labels, compact rows, filters, empty states, and escaped values.
- Moved shop/branch selectors into the queue container.
- Extended `CounterState` with queue search/status/notice and reset them on scope changes.
- Added controller filter/search/clear/notice/placeholder-link handling.
- Added queue/empty-state tests to `tests/js/startup.test.ts`.
- Added `reports/counter/2026-11-10-73cfef1-repair-queue.md`.
- Recorded ADR-050 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 14 tests passed |
| `npm run test:e2e` | 1 Playwright test passed |
| `npm run build` | Passed; counter CSS 23.20 kB, counter JS 16.96 kB |
| `composer test` | 236 tests, 1837 assertions passed |
| `composer lint` | Passed |

### Chrome evidence

- Queue: `/home/ubuntu/.cache/opencode/f07-03-queue-360.png`
- Filtered empty: `/home/ubuntu/.cache/opencode/f07-03-filtered-empty-360.png`
- Empty branch: `/home/ubuntu/.cache/opencode/f07-03-empty-branch-360.png`

Three jobs rendered; search and status filters reduced to one; a missing term showed the filtered-empty copy; Queue Annex showed the empty-branch copy; clearing filters restored three rows. Local DB was reset after evidence.

### Verification

- Queue rows show reference, device, staff status, version, and update time.
- Local search/status filtering does not call the server.
- Empty branch and filtered-empty states have distinct copy.
- New intake and job links show placeholders without pretending the flows exist.
- Scope switches reset queue search/filter/notice.
- 360 px layout uses full-width cards and 44 px controls.

### Remaining

- F07-04 intake form is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F07-04. Add the intake form view with labeled Customer, Device, Fault, and SMS sections; support new customer/device and authorized existing selection; inline field errors; focus the first invalid field; disable duplicate submits; post through the counter command envelope and handle receipts/errors. Prove one authorized online intake, phone-less save with SMS disabled, and oversized/missing inputs.

## 2026-11-10 F07-04 Build the intake form

### Worked on

Added the counter intake form with Customer/Device/Fault/SMS sections, new/existing selection, inline validation/focus, duplicate-submit protection, command submission, and receipt-driven queue refresh.

### Changed

- Added `views/intake.ts` and `IntakeCommandPayload`/`CommandReceipt` types.
- Added `CounterApi.command()` and server field-error parsing.
- Extended `CounterState` with intake screen/submitting state and queue notice.
- Added controller mode toggles, client validation, first-invalid focus, submit guard, server 422 mapping, auth/scope error handling, and bootstrap reload after success.
- Made New intake open the form; Back to queue cancels.
- Added 6 intake unit tests (success, missing fields, SMS phone, duplicate submit, server 422, existing selection/oversized).
- Added `reports/counter/2026-11-10-e0cc366-intake-form.md`.
- Recorded ADR-051 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 20 tests passed |
| `npm run build` | Passed; counter JS increased with queue/intake modules |
| `composer test` | 236 tests, 1837 assertions passed |
| `composer lint` | Passed |

### Chrome evidence

- Form: `/home/ubuntu/.cache/opencode/f07-04-intake-form-360.png`
- Saved queue: `/home/ubuntu/.cache/opencode/f07-04-intake-saved-360.png`
- Validation errors: `/home/ubuntu/.cache/opencode/f07-04-intake-errors-360.png`

A new customer with no phone and SMS off saved as `RS-000001`; the queue refreshed with one row. Empty submit focused the customer name field and showed inline errors. Local DB was reset after evidence.

### Verification

- Success command payload used `{name, phone: null}`, new device fields, complaint, and SMS off.
- Submit is disabled during a pending command; a second submit does not call the API.
- Missing fields/SMS-without-phone/oversized inputs show inline errors and focus the first field.
- Server 422 field errors map to form fields and focus correctly.
- Existing customer/device payload uses IDs.
- 401/419 returns to sign-in; 403/404 shows a scope message; other failures show a bounded retry message.

### Remaining

- F07-05 job detail and status changes is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F07-05. Add a job detail screen using the counter detail route, showing reference, current status/version, latest event, allowed transitions, and public timeline link. Post set_status through the command envelope with expected_version, prevent duplicate submits, render VERSION_CONFLICT with current server values and permit a new corrected operation, and explain forbidden/invalid transitions. Prove a permitted transition appears on the public timeline and a conflict/forbidden change is clearly explained.

## 2026-11-10 F07-05 Build job detail and status changes

### Worked on

Added the job detail screen, latest public-event projection, server-approved status actions, expected-version commands, conflict/forbidden explanations, and public timeline verification.

### Changed

- Added `latest_event` (public label, version, UTC timestamp) to the counter repair detail projection.
- Added `views/detail.ts` with loading/error/detail states, staff projection, latest event, allowed transitions, conflict panel, and staff-only guidance.
- Added `RepairDetail`, `CounterRepairDetail`, `StatusCommandPayload`, and `RepairConflict` types.
- Added `CounterApi.repair()` and conflict-detail parsing.
- Extended `CounterController` with detail load/retry/reload, versioned `set_status`, duplicate-submit guards, conflict intent/attempted version, 422/403/404/401 handling, and silent detail/bootstrap refresh after success.
- Replaced the job-link placeholder with real detail loading.
- Added detail/status/conflict/forbidden/duplicate detail tests; added a server test proving latest_event tracks the current repair version.
- Added `reports/counter/2026-11-10-1a6e139-job-detail.md`.
- Recorded ADR-052 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=CounterDetailLookupConfigTest` | 6 tests, 77 assertions passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 25 tests passed |
| `npm run test:e2e` | 1 Playwright test passed |
| `npm run build` | Passed; counter CSS 23.77 kB, counter JS 43.78 kB |

### Chrome evidence

- Detail: `/home/ubuntu/.cache/opencode/f07-05-detail-360.png`
- Accepted status: `/home/ubuntu/.cache/opencode/f07-05-status-updated-360.png`
- Conflict: `/home/ubuntu/.cache/opencode/f07-05-conflict-360.png`
- Guest timeline: `/home/ubuntu/.cache/opencode/f07-05-public-timeline-360.png`

A permitted `Under Diagnosis` change appeared on the guest timeline. A stale `In Progress` action produced a conflict naming the intent, its version, and the server's `Awaiting Parts` version 3; Reload latest showed version 3 and the remaining transitions. Local DB was reset after evidence.

### Verification

- Detail shows reference, current status, version, device/customer/complaint, latest public event, and allowed transitions.
- Status commands use the fetched detail version and a new operation ID; duplicate submits are blocked.
- Success shows a receipt notice and refreshes detail/bootstrap without a full loading flash.
- `VERSION_CONFLICT` shows both the operator's attempted status/version and the server's current status/version.
- `422`, `403`, and `404` explain the rejection/access change without discarding the detail screen; `401`/`419` return to sign-in.
- The public guest timeline showed the new public label and no customer identifiers.

### Remaining

- F07-06 copy/share and operational feedback is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F07-06. Add copy/share after the server confirms a repair, using native clipboard/share with a plain-text fallback. Keep the token transient and out of storage. Prove copying works in Chrome, declined clipboard permission still exposes a usable URL, and a fresh guest session can open the link. Then continue with F07-07 mobile/keyboard flow verification and the Phase 07 gate.

## 2026-11-10 F07-06 Build copy/share and operational feedback

### Worked on

Added the transient tracking-link share panel, clipboard copy with manual fallback, native share when available, and post-intake detail feedback.

### Changed

- Added `TrackingLinkResponse` and `CounterApi.trackingLink()`.
- Added `shareUrl`, `shareLoading`, `shareFeedback`, and `canShare` to counter state.
- Added `CounterController.getTrackingLink()`, `copyTrackingLink()`, and `shareTrackingLink()`.
- Cleared the transient link on detail open, back, scope switch, and sign-out.
- Added the `Customer tracking link` panel to job detail with `Get tracking link`, readonly URL, `Copy link`, optional `Share…`, and live feedback.
- Accepted intake now opens the new repair detail with a saved/share notice, then refreshes the queue bootstrap silently.
- Added Vitest coverage for copy, denied clipboard/manual fallback, native share, scope clearing, and token non-persistence; updated intake expectations to the detail screen.
- Added `reports/counter/2026-11-10-be05d80-copy-share.md`.
- Recorded ADR-053 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 29 tests passed |
| `npm run test:e2e` | 1 Playwright test passed |
| `npm run build` | Passed; counter CSS 23.86 kB, counter JS 48.92 kB |

### Chrome evidence

- Post-intake detail: `/home/ubuntu/.cache/opencode/f07-06-intake-detail-360.png`
- Copied link: `/home/ubuntu/.cache/opencode/f07-06-link-copied-360.png`
- Clipboard fallback: `/home/ubuntu/.cache/opencode/f07-06-clipboard-fallback-360.png`
- Guest link: `/home/ubuntu/.cache/opencode/f07-06-guest-link-360.png`

Clipboard copy returned the exact share URL; `sessionStorage` contained no token; the guest page showed `Share Repairs` and `Received` without the customer name. Denying clipboard write kept the readonly URL and retry button visible. Local DB was reset after evidence.

### Verification

- Accepted intake opens the repair detail with the receipt/share notice.
- `Get tracking link` uses the authorized branch/repair route and displays/copies the exact URL.
- Clipboard success, denied permission, and missing native share are handled.
- Native share is invoked only from its button and only when supported; AbortError is ignored.
- The token is never written to browser storage and is cleared on back/scope switch/sign-out.
- The copied link opens the correct public timeline in a clean guest context.

### Remaining

- F07-07 mobile/keyboard end-to-end verification and the Phase 07 gate is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F07-07. Add browser scenarios for sign in, select scope, intake, status update, tracking, branch denial, and logout; verify focus order, live feedback, long labels, and 360 px layout from the compiled build with synthetic fixtures. Add the Phase 07 gate to `docs/verification-and-release.md` and a report under `reports/`. Keep the CI deferral under ADR-014 explicit.

## 2026-11-10 F07-07 Verify mobile and keyboard flows

### Worked on

Added the deterministic compiled-build Playwright suite, keyboard/long-label checks, branch-denial coverage, and the Phase 07 gate.

### Changed

- Added `tests/e2e/seed.php` with a `_test`-database guard, generated E2E passwords, a long diagnosing staff label, one seeded Alpha Main repair, and ignored fixture metadata.
- Added `scripts/run-e2e.sh`: resets the isolated test database, seeds fixtures, builds, runs Playwright on port 8010 with a matching `APP_URL`, and resets the database/removes metadata on exit.
- Reworked `playwright.config.ts` for the test database, port 8010, Chrome, 360x800, clipboard permissions, serial execution, and no server reuse.
- Replaced the anonymous-only spec with `tests/e2e/counter-flow.spec.ts`:
  - Owner: sign-in, scope, keyboard order, intake, status update, long labels/no overflow, clipboard copy, guest tracking, queue return, logout.
  - Front desk: granted branch only, Annex bootstrap 403, keyboard filter/clear.
  - Anonymous shell.
- Added `role="status"`/`aria-live` to queue/detail notices and wrapping safeguards for long labels.
- Added the Phase 07 gate to `docs/verification-and-release.md`.
- Added `reports/counter/2026-11-10-97a858c-mobile-keyboard.md`.
- Recorded ADR-054 and updated architecture, local-development, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run test:e2e` | 3 Playwright tests passed in Chrome at 360x800 |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 29 tests passed |
| `npm run build` | Passed; counter CSS 24.04 kB, counter JS 49.14 kB |

### Verification

- E2E resets and seeds only `repair_smart_test`; the seed script refuses other database names.
- Owner keyboard order (sign out -> New intake; Back to queue -> first status action) works.
- Keyboard intake and status submission succeed; notices are live regions.
- The long staff label wraps in detail and queue with no horizontal overflow at 360 px.
- Clipboard link opens a guest timeline with the right shop/status and no customer data.
- Front desk sees only Alpha Main; direct Annex bootstrap returns 403; keyboard filtering/clearing works.
- Logout returns to the unauthenticated sign-in state.
- The cleanup trap leaves the test database empty for PHPUnit.

### Gate

- Phase 07 gate is complete locally: 237 PHP tests, 29 Vitest tests, 3 Playwright tests, typecheck/build/lint passing.
- CI remains deferred under ADR-014; this is not CI evidence.
- Phase 08 starts at F08-01 versioned IndexedDB storage.

### Next AI

Start F08-01. Add typed, versioned IndexedDB storage for metadata, scoped summaries, drafts, commands, receipts, and cursors. Open one user/shop/branch namespace at a time and implement a first migration plus quota/error reporting. Prove separate profiles/identities/branches cannot see each other's data and a storage error keeps the entered form available for recovery.

## 2026-11-10 F08-01 Establish versioned IndexedDB storage

### Worked on

Added the first versioned IndexedDB schema for the counter, wired one active user/shop/branch namespace into startup, and added draft autosave with bounded storage-failure recovery.

### Changed

- Added `resources/counter/storage.ts`:
  - Database `repair-smart-counter`, version 1.
  - Stores: metadata, scopes, summaries, drafts, commands, receipts, cursors.
  - Scope keys `userId|shopId|branchId`, record keys plus record ID, `scopeKey` indexes.
  - `CounterStore` scope open/close/clear, summaries/drafts/commands/receipts/cursors, metadata, estimate, persistence.
  - `CounterStorageError` with `UNAVAILABLE`, `BLOCKED`, `QUOTA_EXCEEDED`, `SCOPE_REQUIRED`, `SCOPE_MISMATCH`, `FAILED`.
- Extended counter state with storage/draft status.
- Controller now opens the matching storage namespace after session scope resolution and closes it on sign-out.
- Intake form autosaves a typed draft after a 300 ms debounce; storage failure keeps the form entries and shows a banner. Successful intake deletes the draft and cancels pending timers.
- Added storage status to the queue and draft/error feedback to intake.
- Fixed background bootstrap refresh re-rendering detail/intake and stealing keyboard focus; it now only re-renders the queue.
- Added `tests/js/storage.test.ts` (5 tests) and controller storage tests.
- Added E2E assertion that the real IndexedDB active scope key matches Alpha Main and not Alpha Annex.
- Installed `fake-indexeddb` for unit tests.
- Added `reports/counter/2026-11-10-a63b0db-indexeddb-storage.md`.
- Recorded ADR-055 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 39 tests passed |
| `npm run test:e2e` | 3 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 59.85 kB, counter CSS 24.04 kB |

### Verification

- Store records persist across close/reopen and schema version 1 is recorded.
- Alpha Main, Alpha Annex, and Beta namespaces cannot read each other's records.
- Scoped operations fail with `SCOPE_REQUIRED` without an open scope.
- Clearing Alpha Main keeps Alpha Annex data.
- Quota errors map to `QUOTA_EXCEEDED`; missing IndexedDB maps to `UNAVAILABLE`.
- Online startup continues when storage is unavailable, with a visible banner.
- Draft autosave saves typed values; draft failure keeps the form entries; successful intake deletes the draft and stale timers cannot re-save it.
- Real Chrome IndexedDB contains the selected Alpha Main scope key.
- Background bootstrap refresh no longer replaces a focused detail/intake screen.

### Remaining

- F08-02 persist bootstrap/working set with the offline lease is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F08-02. Save the bootstrap working set and watermark atomically with lease and readiness metadata. Apply the 24-hour lease, observed clock floor, summary limits, and separate pre-cache readiness. Prove a valid lease opens authorized local data, while missing bootstrap or an expired lease blocks new offline writes and retains queued work.

## 2026-11-11 F08-02 Persist bootstrap and offline lease

### Worked on

Persisted the authorized bootstrap snapshot and capped summaries atomically with the branch cursor, lease, clock floor, and readiness metadata; added a read-only offline fallback and write gating.

### Changed

- Extended `StoredCursor` with the full bootstrap snapshot, capture time, clock floor, `bootstrapReady`, `precacheReady`, and summary count.
- Added `CounterStore::saveBootstrap()`:
  - Replaces scoped summaries and writes the cursor/readiness metadata in one transaction.
  - Caps local summaries at 100.
  - Stores the clock floor as the max of the prior floor, server time, and capture time.
  - Keeps `precacheReady=false`.
- Added `leaseState()` with a 24-hour expiry and five-minute clock-rollback tolerance.
- Extended the counter state with `offline`, `lease`, and `lastSyncedAt`.
- Successful online bootstrap saves the snapshot; a network/bootstrap failure opens a valid local snapshot with an offline banner.
- Offline mode disables New intake and status changes; expired/clock-rollback leases show reconnect messages and retain stored commands.
- Added a queue offline banner and disabled New intake state.
- Added storage tests for summary caps, replacement, lease expiry, clock rollback, and command retention.
- Added controller tests for snapshot save, offline fallback, expired/rollback leases, read-only gating, and storage-failure startup.
- E2E harness: switched to IPv4 loopback, added 120s test/15s expect timeouts, and reordered the anonymous warm-up first to reduce host-contention flakiness.
- Added `reports/counter/2026-11-11-7486352-bootstrap-lease.md`.
- Recorded ADR-056 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 45 tests passed |
| `npm run test:e2e` | 3 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 63.18 kB, counter CSS 24.04 kB |

### Verification

- 105 summaries save as 100; a later bootstrap replaces the previous set.
- Valid lease returns `valid`; expired and clock-rollback states fail closed.
- Expiring a lease retains queued commands.
- Online bootstrap saves the snapshot; a forced network failure opens the local queue read-only.
- New intake/status actions are blocked offline; the form/queue remains visible.
- Online storage failure keeps the online queue usable with a storage banner.
- Playwright passes all 3 scenarios after the IPv4/timeout/warm-up changes.

### Remaining

- F08-03 save drafts and offline intake is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F08-03. Generate repair and operation UUIDs locally, store the draft or immutable intake command and optimistic view in one IndexedDB transaction, display pending state and a local reference, and prove a reload restores the offline job/command with no confirmed tracking link. Keep the online command path and receipts intact.

## 2026-11-11 F08-03 Save drafts and offline intake

### Worked on

Added atomic offline intake commands with optimistic pending summaries, local references, retryable-failure fallback, and reload recovery.

### Changed

- Added local repair/operation UUID generation with a crypto v4 fallback.
- Added `CounterStore::saveOfflineIntake()`:
  - Deletes the scoped intake draft.
  - Writes the immutable pending `intake` command and optimistic summary in one transaction.
  - Stores `pending=true` and a `LOCAL-<6 hex>` reference.
- Extended `RepairSummary` and stored summaries with pending/local-reference fields.
- `saveBootstrap()` now preserves pending local summaries that are not present in the server working set.
- The controller merges pending summaries ahead of server rows.
- Offline submit bypasses the API when the lease/storage are ready; retryable network/5xx failures fall back to the same local write.
- Validation/authorization/scope/conflict errors do not create local commands.
- The queue shows pending rows with a sync label; clicking one explains that detail/link appear after sync.
- Added storage tests for offline command+summary atomic persistence, reload recovery, draft deletion, and pending preservation across bootstrap.
- Added controller tests for offline submit, retryable fallback, and non-retryable validation.
- Added a Playwright offline-intake/reload scenario.
- Added `reports/counter/2026-11-11-0fe346b-offline-intake.md`.
- Recorded ADR-057 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 49 tests passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 66.99 kB, counter CSS 24.14 kB |

### Verification

- Offline submit creates one pending command and one pending summary; the draft is deleted.
- Pending rows show `LOCAL-...` and `Pending sync`, with no detail or tracking link.
- Closing/reopening the storage layer restores the command and summary.
- A later server bootstrap keeps the pending summary alongside server rows.
- A retryable online failure falls back to the local command; a 422 stays on the form with no local command.
- Playwright goes offline, queues an intake, reconnects/reloads, and still sees the pending local job.
- The normal online intake path still opens detail and uses the server receipt.

### Remaining

- F08-04 durable status-update queues is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F08-04. Use the durable command path for status updates, predict expected versions from the accepted base and predecessor commands, chain a new repair's status to its intake, and prove the runner cannot send a status ahead of intake while an unrelated repair can still progress. Keep the sync runner for F08-05.

## 2026-11-11 F08-04 Queue status updates with dependencies

### Worked on

Moved status changes onto the durable command path, predicted expected versions, linked commands to predecessors, and blocked dependent work while unrelated repairs continue.

### Changed

- Extended `StoredCommand` with `repairId`, `baseVersion`, `dependsOn`, and `expectedVersion`.
- Added `resources/counter/commands.ts` with readiness/dependency/version helpers.
- Added storage methods for `getCommand`, `updateCommandState`, and `putSummary`; preserved pending summaries over later server bootstraps.
- Status commands now persist before sending, then mark `syncing`/`accepted` and store receipts.
- Online intake persists an accepted command and receipt so statuses can use it as a base.
- Offline/blocked statuses stay pending with optimistic pending summaries and a queued notice.
- Retryable network failures leave the command pending and mark the counter offline.
- Conflicts mark the command `conflict`; validation/access failures mark it `rejected`; unresolved commands block new ones for that repair.
- Dependent statuses queue behind pending intake/status commands; unrelated repairs stay ready.
- The detail screen now allows offline status queueing when storage/lease are valid.
- Added command-ordering tests, controller queue tests, and acceptance/conflict/rejection state assertions.
- Added `reports/counter/2026-11-11-c8ca713-status-queue.md`.
- Recorded ADR-058 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 57 tests passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 72.97 kB, counter CSS 24.14 kB |

### Verification

- A status is stored before send, becomes accepted, and stores a receipt.
- An accepted intake command persists with its receipt for later dependency use.
- A failed server call leaves the status pending and the optimistic summary at the next version.
- A status after a pending intake is not ready; a second status waits for the first.
- A blocked predecessor does not block an unrelated repair.
- A dependent controller submission queues without calling the API and uses the predicted version.
- Conflict and rejection states are persisted and block further commands for that repair.
- Pending summaries override stale server rows after a later bootstrap.

### Remaining

- F08-05 single-writer sync runner is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F08-05. Add an exclusive browser lock with an expiring IndexedDB lease fallback, persist send state and claim fencing, use deterministic retry/backoff, and trigger sync on startup, online/focus, and manual retry. Prove two tabs and a stale lease cannot corrupt the queue; network flapping/lost responses replay the same operation ID; independent jobs continue.

## 2026-11-11 F08-05 Implement a single-writer sync runner

### Worked on

Added the single-writer sync runner, IndexedDB lease/fencing, deterministic retry/backoff, and automatic/manual sync triggers.

### Changed

- Added `resources/counter/sync.ts`:
  - Web Locks wrapper when available, with an IndexedDB lease fallback.
  - `sync_lock:<scope>` metadata with owner/expiry and monotonic `sync_fence`.
  - Claim-fenced `updateCommandState`, stale syncing-command recovery, and FIFO ready-command draining.
  - Receipts, accepted summaries, conflict/rejection handling, auth stop, and retry backoff.
- Extended command records with `attempts`, `nextAttemptAt`, and `claimFence`.
- Added `retryDelayMs()` and due-time filtering to `readyCommands()`.
- Controller now triggers sync after bootstrap, on online/focus, and from a manual `Sync now` action; accepted runs refresh queue/detail with a result notice.
- Added a queue `Sync now` button when offline or pending rows exist.
- Added sync-runner tests, IndexedDB lock/fencing tests, controller trigger tests, and updated the offline E2E to assert reconnect sync.
- Added `reports/counter/2026-11-11-749f761-sync-runner.md`; annotated the F08-03 report as superseded on reconnect behavior.
- Recorded ADR-059 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 64 tests passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 80.46 kB, counter CSS 24.14 kB |

### Verification

- Only one owner can claim an unexpired lease; a second owner receives `locked`.
- A stale fence is rejected with `SYNC_LEASE_LOST` and cannot write accepted state.
- The next claim resets leftover syncing commands and replays them safely.
- Intake is accepted before its dependent status; a second status waits.
- A retryable failure stores attempt 1 and a 4-second next attempt; retry uses the same operation ID.
- A conflict marks one repair and the runner continues to an independent repair.
- Startup/manual sync triggers work; online reload accepts a pending offline intake.
- The E2E command store shows the intake command `accepted` after reconnect.

### Remaining

- F08-06 receipt/delta reconciliation is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F08-06. Save acknowledgements, server references, versions, and the branch cursor transactionally; pull delta pages until caught up; handle RESET_REQUIRED by refreshing authorized summaries while retaining drafts/queued operations. Prove a crash before cursor save reprocesses safely, an older response cannot overwrite a newer accepted version, and reset keeps pending records.

## 2026-11-11 F08-06 Reconcile receipts and deltas

### Worked on

Added atomic command completion with receipts/summaries, transactional delta application with cursor advancement, version protection, and RESET_REQUIRED recovery that retains pending work.

### Changed

- Added `CounterApi.changes()` and delta page types.
- Added `CounterStore::completeCommand()`:
  - Verifies the sync claim/fence.
  - Writes receipt, accepted command state, and non-pending summary in one transaction.
- Added `CounterStore::applyChanges()`:
  - Applies upserts/removals and advances the cursor in one transaction.
  - Skips older projections and pending summaries that are equal/newer.
  - Prevents cursor regression.
  - Records `last_delta_at`.
- SyncRunner now completes commands through the atomic path and pulls delta pages until caught up (100-page safety cap).
- RESET_REQUIRED fetches a fresh bootstrap, replaces authorized summaries, and preserves drafts/commands/pending summaries.
- Controller shows reset/retrying feedback without clearing local work.
- Added storage tests for idempotent delta replay, older-version protection, cursor monotonicity, removals, and reset retention.
- Added SyncRunner tests for multi-page deltas and RESET_REQUIRED with queued work.
- Added `reports/counter/2026-11-11-c65ddd4-reconciliation.md`.
- Recorded ADR-060 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 68 tests passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 83.07 kB, counter CSS 24.14 kB |

### Verification

- Receipt/command/summary completion is atomic and fenced.
- Delta pages apply summaries and cursor together; replay is idempotent.
- Older projections and older cursors cannot overwrite/rewind newer state.
- Removals delete summaries at the page version.
- RESET_REQUIRED refreshes bootstrap data, sets the new cursor, and keeps drafts, pending commands, and pending summaries.
- SyncRunner pulls multiple pages until `has_more` is false.
- Full browser suite still passes, including reconnect sync.

### Remaining

- F08-07 conflict/rejection resolution is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F08-07. Present the server value beside the local intent, offer use-server-state or a permitted replacement with a new operation ID, preserve original attempts, and recompute dependents after explicit resolution. Prove two devices produce one conflict with no silent overwrite and a clear finish path; prove a rejected intake can be corrected without mutating its old operation.

## 2026-11-11 F08-07 Resolve validation and version conflicts

### Worked on

Added persisted conflict/rejection details, a queue `Needs attention` section, use-server and replacement actions, dependent closing, and rejected-intake correction without mutating the original operation.

### Changed

- Added `StoredCommandError` and `error` on commands; added `resolved` command state.
- SyncRunner stores typed conflict/rejection code/message/fields/details.
- Added `resolveCommand()`:
  - Marks the chosen issue resolved while preserving payload/attempts.
  - Marks dependent pending/syncing/conflict/rejected commands for the repair rejected with `PRECEDING_COMMAND_*`.
- Added `deleteSummary()` for corrected local-only intakes.
- Added controller issue discovery and actions:
  - `resolveIssueUseServer` refreshes bootstrap/detail and reports dependent closure.
  - `resolveIssueReplace` opens current detail for statuses or prefills the intake for rejected intakes.
  - `resolveDetailConflictUseServer` is wired to the detail conflict panel.
- Queue renders issues with local intent, error code, server version/status, attempt count, and action buttons.
- Added storage/controller/runner tests for resolution, dependent closure, attempt preservation, and rejected-intake correction with a new operation.
- Added `reports/counter/2026-11-11-f8fc815-conflict-resolution.md`.
- Recorded ADR-061 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 71 tests passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 91.16 kB, counter CSS 24.14 kB |

### Verification

- Conflict/rejected commands hold error details; the queue shows local intent and server values.
- Use server state resolves the issue, refreshes data, and closes dependents with `PRECEDING_COMMAND_USE_SERVER`.
- Replacement closes dependents with `PRECEDING_COMMAND_REPLACED`; statuses reopen detail and intakes prefill the form.
- A rejected intake correction submits a new operation/repair ID; the old payload and attempt count remain unchanged.
- SyncRunner conflict state stores `VERSION_CONFLICT` details.
- The full browser suite still passes.

### Remaining

- F08-08 expiry/logout/revocation recovery is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F08-08. Pause queued work after 401/419 or scope denial; require reauthentication as the same staff user and re-check current membership. Clear synchronized data and lock pending records when switching identity, require explicit discard confirmation, and prove another user cannot inspect/replay the prior user's work, revoked branch writes fail after reconnect, and reauth resumes legitimate queued work.

## 2026-11-11 F08-08 Handle expiry, logout and revocation

### Worked on

Added auth pause, identity-switch cleanup of synchronized data, scoped retention of pending work, explicit discard confirmation, and revoked-write rejection.

### Changed

- Added `prepareIdentity()`:
  - Sets `last_user_id` on first use.
  - On a different identity, deletes non-pending summaries, cursors, receipts, and accepted/resolved commands; resets syncing commands to pending.
  - Keeps drafts, pending/conflict/rejected commands, and pending summaries in their original scoped namespace.
  - Records `identity_switched_at` and shows a cleanup/lock notice.
- Added `discardPendingWork()` and a queue `Discard local work` action with `window.confirm`.
- Added `authPaused` state:
  - Sync `auth_expired` pauses instead of clearing the queue.
  - Queue shows a same-user sign-in link and disables new intake/status writes.
- Sync `403`/`404` writes are marked rejected with typed error details.
- Added storage tests for identity cleanup/locking and discard.
- Added SyncRunner tests for auth pause and revoked writes.
- Added controller tests for auth pause, disabled actions, and discard confirmation.
- Added `reports/counter/2026-11-11-6209aa3-auth-recovery.md`.
- Recorded ADR-062 and updated architecture, security, technical design, and testing docs.
- Fixed `prepareIdentity()` being called before an active scope; it no longer requires `scopeKey`.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 76 tests passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 94.41 kB, counter CSS 24.46 kB |

### Verification

- Sync 401 pauses and leaves the command pending.
- Auth-paused queue shows the sign-in path and blocks new intake/status writes.
- Identity switch clears synchronized data; the second user sees no prior scope records/drafts.
- Same-user return retains pending commands/drafts/pending summaries.
- Discard cancellation preserves work; confirmation clears pending local work.
- Revoked/forbidden writes become rejected issues rather than retrying.
- Compiled browser suite passes after fixing the pre-scope identity preparation bug.

### Remaining

- F08-09 offline state-transition verification and Phase 08 gate is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F08-09. Simulate API unavailable, interrupted responses, repeated replay, storage quota, refresh with retained data, and Background Sync unavailable. Verify pending, sending, synced, auth-paused, invalid, and conflict states; measure queue response; record the Phase 08 gate in `docs/verification-and-release.md` and a report. Keep full offline navigation/installability for Phase 10.

## 2026-11-11 F08-09 Verify offline state transitions

### Worked on

Verified the offline state matrix and foreground sync behavior, measured the bounded queue payload/timing, and closed the Phase 08 gate.

### Changed

- Added a sending-state SyncRunner test (deferred API response).
- Added a foreground online/focus trigger test; the online trigger can retry while the UI still marks the scope offline.
- Successful sync clears the offline flag and refreshes the queue.
- Updated the offline E2E to verify automatic online-trigger sync before reload, then retained accepted state after reload.
- Added the Phase 08 gate to `docs/verification-and-release.md`.
- Added `reports/counter/2026-11-11-9b2034f-offline-state-gate.md`.
- Recorded ADR-063 and updated architecture, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 78 tests passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 94.54 kB, counter CSS 24.46 kB |

### Verification

- State coverage: pending, sending, synced, auth-paused, invalid, conflict.
- API unavailable, lost response, repeated replay, quota, retained refresh data, identity switch, reset, and revoked writes are covered.
- Bootstrap queue payload is 1,555 bytes in the API fixture; local queue renders the bounded set.
- Foreground startup/online/focus/manual triggers work; no Background Sync dependency.
- Offline intake syncs on the online event, then survives reload as accepted.
- Phase 08 gate is complete locally; full offline navigation/installability remains Phase 10.

### Remaining

- Phase 09 starts at F09-01 SMS outbox schema.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F09-01. Read the SMS design, add scoped delivery records with a minimal due-work index, unique repair/event key, state fields, lease timestamps, and protected recipient/payload storage. Restrict work discovery to an internal dispatch path and prove another shop's delivery details are unreadable, duplicate repair/event keys fail, and due work rolls back with the repair event/outbox transaction.

## 2026-11-11 F09-01 Add outbox and due work schema

### Worked on

Added the tenant-scoped SMS outbox schema, encrypted delivery content, unique repair/event key, due-work indexes, and transactional rollback proof.

### Changed

- Added `sms_outbox` with shop/branch/repair scope, optional status-event reference, event key/type, delivery state, attempts, due/lease fields, provider/error/result fields, and delivery/suppression timestamps.
- Added encrypted `recipient`/`payload` casts and hidden serialization.
- Added forced shop RLS and shop-matching FKs.
- Added unique `(shop_id, repair_id, event_key)`, shop/state/due and shop/repair indexes, a partial due-dispatch index, and a partial expired-lease index.
- Added `(shop_id, id)` unique key to `repair_status_events` for the shop-matching event FK.
- Added `SmsDeliveryState` and `SmsOutboxMessage` with internal-only `dueForDispatch()`.
- Added `tests/Feature/SmsOutboxSchemaTest.php`.
- Added `reports/sms/` index and `reports/sms/2026-11-11-ccd1bc2-outbox-schema.md`.
- Recorded ADR-064 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test DB; outbox migrations applied |
| `php artisan test --filter=SmsOutboxSchemaTest` | 5 tests, 19 assertions passed |
| `composer test` | 242 tests, 1869 assertions passed |
| `composer lint` | Passed |
| `php artisan migrate --database=pgsql_migration` | Outbox/unique/RLS migrations applied locally |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |
| `npm run build` | Passed |

### Verification

- Raw recipient/payload columns contain no phone/shop/tracking URL; model decrypts and hides them.
- No context = zero outbox rows; Alpha context = one; Beta = zero.
- Beta outbox pointing at Alpha branch/repair fails `23503`.
- Duplicate shop/repair/event key fails `23505`.
- Due query returns only pending/retry rows at/before now; future/accepted excluded.
- No HTTP route contains `sms` or `outbox`; both due indexes exist.
- Forced repair/outbox rollback leaves counts unchanged.

### Remaining

- F09-02 insert notification intents from repair actions is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F09-02. Insert intake and first Ready for Collection intents in the repair transaction when consent and shop settings permit. Use deterministic event keys, record suppression reasons, and add an audited owner opt-out for future SMS on an existing repair. Prove offline replay and a second transition to Ready yield one event per type, rollback produces zero sends, and turning off SMS suppresses unsent messages.

## 2026-11-11 F09-02 Insert notification intent from repair actions

### Worked on

Wired transactional intake and first Ready for Collection intents, deterministic event keys, suppression reasons, and the audited owner opt-out.

### Changed

- Added `SmsIntentRecorder`:
  - Intake creates a `pending` row only when consent and a recipient exist.
  - First Ready creates one row, or a `suppressed` row with `collection_sms_disabled`/`no_tracking_link`.
  - Deterministic event keys `intake`/`ready_for_collection` and `firstOrCreate` behavior.
  - Pending payload limited to template key, shop name, and trusted tracking URL; no customer/device/complaint text.
- Added `RepairSmsPreferences::optOut()`:
  - Owner-only, locks the repair, clears `sms_opt_in`, suppresses all pending/retry rows with `owner_opt_out`, audits once.
  - Keeps the recipient phone for operational history.
- `CreateRepair` now issues the tracking token first, builds the trusted URL, and records the intake intent in the same transaction.
- `ChangeRepairStatus` records the first Ready intent and uses the current tracking URL without rotating.
- `TrackingTokenIssuer::currentUrl()` resolves the current link for Ready.
- `WorkflowManager` suppresses queued collection messages when `collection_sms_enabled` is turned off and adds `sms_outbox` to the audit.
- Added `Turn off SMS` to the owner Tracking links page with confirmation and queued-SMS status.
- Added `tests/Feature/SmsIntentTest.php`; updated the schema test helper to avoid automatic intents.
- Added `reports/sms/2026-11-11-c99ee5a-intent-insertion.md`.
- Recorded ADR-065 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=SmsIntentTest` | 10 tests, 58 assertions passed |
| `php artisan test --filter=SmsOutboxSchemaTest` | 5 tests, 19 assertions passed |
| `composer test` | 252 tests, 1927 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.49 kB, counter JS 94.54 kB |

### Verification

- Intake intent is pending, references the intake event, and includes only the safe template payload.
- No consent/recipient means no intent row.
- Counter command replay leaves one intent.
- The second Ready transition leaves one ready intent tied to the first ready event.
- Collection SMS disabled suppresses the ready row with `collection_sms_disabled`; intake remains independent.
- Owner opt-out suppresses all unsent rows, audits once, and denies front desk.
- Disabling collection messaging suppresses queued ready rows and adds `sms_outbox` to the workflow audit.
- Forced repair rollback removes the repair, token, and intent together.
- The owner panel action works and the browser suite still passes.

### Remaining

- F09-03 templates and provider contract is next.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F09-03. Add deterministic plain-text templates and the typed provider adapter with acceptance, provider message ID, and error classification. Add a test-only fake and keep phone normalization separate from provider formatting. Prove the template includes the shop name and trusted link with no private repair content, and tests distinguish accepted, known failure, and ambiguous outcomes.

## 2026-11-11 F09-03 Define templates and provider contract

### Worked on

Added deterministic SMS templates, the typed provider boundary, normalized send/status results, and a test-only fake.

### Changed

- Added `SmsTemplates`:
  - `intake` and `ready_for_collection` keys.
  - Shop name plus trusted tracking URL only; whitespace collapsed; no private repair content.
  - Rejects unknown keys, blank names, and non-absolute URLs.
- Added `SmsMessage` with E.164 validation and a non-empty body; provider formatting stays at the adapter edge.
- Added provider contract types:
  - `SmsProvider` (`send`, optional `lookupStatus`).
  - `SmsSendOutcome`, `SmsSendResult`, `SmsProviderStatus`, `SmsStatusResult`.
  - Accepted requires a bounded provider message ID; failed/ambiguous keep bounded classifications and optional retry delay.
- Added `tests/Support/FakeSmsProvider.php` with queued results, sent capture, and status stubs.
- Added `tests/Unit/SmsTemplateProviderTest.php`.
- Added `reports/sms/2026-11-11-94d8c63-templates-provider.md`.
- Recorded ADR-066 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=SmsTemplateProviderTest` | 8 tests, 54 assertions passed |
| `composer test` | 260 tests, 1981 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.49 kB, counter JS 94.54 kB |

### Verification

- Intake/Ready templates include the shop and tracking URL only; no customer/device/complaint text or newlines.
- Template keys match the outbox intent keys.
- Invalid template inputs and malformed E.164 recipients are rejected.
- Accepted/failed/ambiguous results are distinct; IDs/errors are bounded; negative retry delays fail.
- The fake queues outcomes, preserves normalized recipients, and stubs provider status.
- An outbox-shaped payload renders and sends safely through the fake.

### Remaining

- F09-04 scheduled discovery and worker claiming is next.
- F09-06 owns the real Hubtel adapter and credentials/sender.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F09-04. Schedule a due-work sweep and optional after-commit dispatch, claim eligible rows in a short tenant transaction with a lease, establish tenant context inside the job, and run provider I/O outside locks. Prove duplicate jobs, concurrent workers, and a restart leave one active claim, and that a lost after-commit dispatch is recovered by the sweep.

## 2026-11-11 F09-04 Add scheduled discovery and worker claiming

### Worked on

Added the due-work sweep, idempotent dispatch jobs, short claim/lease transactions, provider I/O outside locks, fenced result recording, and fail-closed provider behavior.

### Changed

- Added `sms:dispatch-due` and scheduled it every minute with `withoutOverlapping()`.
- Added `SmsSweep`:
  - Iterates enabled shops and queries due rows under explicit tenant context.
  - Dispatches `ProcessSmsOutboxMessage` per due row, 100 per shop.
- Added `ProcessSmsOutboxMessage`:
  - `tries = 1`, claim, render/send outside the claim transaction, record result.
  - Invalid payloads/templates become known failures; provider exceptions become ambiguous `send_exception`.
- Added `SmsDeliveryService`:
  - Claim pending/retry due rows or expired `sending` leases.
  - Reject live leases, increment attempts, set a 60-second owner/expiry lease.
  - Fenced result recording for accepted/failed/ambiguous; stale owners cannot write.
- Added `UnconfiguredSmsProvider` and bound `SmsProvider` to it until F09-06.
- `SmsIntentRecorder` now dispatches the job after commit for new pending intents; the sweep is the recovery path.
- Added `tests/Feature/SmsDispatchTest.php`; added `Queue::fake()` to the intent/tracking token tests so sync jobs do not run inside test transactions.
- Added `reports/sms/2026-11-11-2f551c1-dispatch-claiming.md`.
- Recorded ADR-067 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=SmsDispatchTest` | 7 tests, 49 assertions passed |
| `php artisan test --filter='SmsIntentTest\|TrackingTokenTest\|SmsOutboxSchemaTest'` | 20 tests, 106 assertions passed |
| `composer test` | 267 tests, 2030 assertions passed |
| `composer lint` | Passed |
| `php artisan schedule:list` | `sms:dispatch-due` every minute |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.56 kB, counter JS 94.54 kB |

### Verification

- Duplicate jobs cannot both hold a live lease; one claim wins.
- An expired lease can be reclaimed, and the stale owner cannot record.
- Accepted/failed/ambiguous outcomes store the right state, error, timestamps, and clear the lease.
- The sweep dispatches only due rows and recovers a row whose after-commit dispatch was lost.
- The command reports the dispatched count; the schedule is registered.
- The unconfigured provider fails closed with `provider_not_configured`.
- Provider I/O receives the normalized recipient and a safe rendered body.

### Remaining

- F09-05 retry/backoff/ambiguous recovery is next.
- F09-06 real provider adapter remains external-input dependent.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F09-05. Map send outcomes to retry_wait/failed/ambiguous transitions with 1/5/30-minute backoff and a four-attempt cap. Recheck consent, shop state, and suppression immediately before provider I/O. Treat possible acceptance or an abandoned send as ambiguous, never blind-resend, and expose sanitized operator status with a controlled reconciliation decision. Prove temporary failures retry, permanent failures stop, lost responses do not resend, and SMS failure never invalidates the repair.

## 2026-11-11 F09-05 Implement retries and ambiguous recovery

### Worked on

Added retry/backoff, pre-I/O eligibility rechecks, ambiguous abandoned-send handling, and owner-controlled reconciliation for ambiguous SMS.

### Changed

- Added `retryable` to failed provider results.
- Added `SmsRetryPolicy`:
  - Four total attempts with 60s/5m/30m backoff.
  - Provider Retry-After can lengthen but not shorten.
  - Ambiguous and non-retryable failures never retry.
- `SmsDeliveryService`:
  - Retryable failure → `retry_wait` with next attempt; permanent/capped failure → `failed`.
  - Expired `sending` lease → `ambiguous`/`lease_expired`, never reclaimed for resend.
  - Suspended shop suppresses pending/retry work.
  - Added fenced `suppress()`.
- Added `SmsEligibility` pre-I/O checks for shop, branch, consent, recipient presence/match, collection setting, and Ready status; failures suppress with bounded reasons.
- `ProcessSmsOutboxMessage` runs eligibility after claim and before rendering/provider I/O.
- `SmsSweep` now includes expired sending rows for ambiguous recovery.
- Added `SmsReconciliation`:
  - Owner retry resets attempts/errors, requeues, audits `sms.delivery.retry_approved`.
  - Owner close sets failed/operator_closed and audits `sms.delivery.failed_confirmed`.
- Tracking links page shows ambiguous/failed SMS state, sanitized error code/message, and Retry/Mark failed only for ambiguous rows.
- Added `tests/Feature/SmsRetryTest.php`; updated the dispatch ambiguity/eligibility tests and provider retryable assertion.
- Added `reports/sms/2026-11-11-bedb69c-retries-ambiguous.md`.
- Recorded ADR-068 and updated architecture, security, technical design, and testing docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=SmsRetryTest` | 15 tests, 79 assertions passed |
| Combined SMS filters | 45 tests, 255 assertions passed |
| `composer test` | 282 tests, 2105 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.65 kB, counter JS 94.54 kB |

### Verification

- Temporary failure retries with 60s; a longer provider Retry-After wins; a later attempt accepts.
- Permanent failure stops; fourth retryable failure hits the cap and stops.
- Lost provider response becomes ambiguous and is not sent again.
- Expired sending lease becomes ambiguous `lease_expired`; the sweep recovers it.
- Consent/branch/shop/status changes suppress without a provider call.
- Repair status/version/events remain unchanged through SMS failure.
- Owner retry resets the cycle, audits, and accepts on the next job; owner close records operator_closed.
- Front desk is denied; the owner panel shows sanitized ambiguous state and retries.

### Remaining

- F09-06 real Hubtel adapter is next; external credentials/sender remain pending.
- F09-07 provider status reconciliation follows.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F09-06. Read the current official Hubtel Business SMS documentation before coding, then implement a config-bound adapter with HTTP timeouts, sanitized error classification, and fixtures from verified response shapes. Keep credentials/sender outside the repository. Mock the transport for success, throttling, auth failure, invalid number, and uncertain response; prove no credentials or personal data appear in logs. Record external-input blockers if the account/sender is still unavailable.

## 2026-11-11 F09-06 Implement and verify the provider adapter

### Worked on

Verified the current Hubtel Business SMS docs and implemented a config-bound adapter with timeouts, sanitized classification, status lookup, and mocked transport tests.

### Changed

- Checked official Hubtel send/status/auth docs on 2026-11-11.
- Added `HubtelSmsProvider`:
  - `POST https://sms.hubtel.com/v1/messages/send` with Basic auth.
  - PascalCase `From`/`To`/`Content`; E.164 leading `+` stripped only inside the adapter.
  - HTTPS enforcement, 1-11 alphanumeric sender validation, 10s/5s default timeouts.
  - Documented SMS status/HTTP mapping with sanitized messages.
  - 429/5xx retryable with numeric Retry-After; invalid/auth/credit/forbidden permanent; missing ID/malformed/unknown/408/connection errors ambiguous.
  - `GET /v1/messages/{messageId}` status lookup mapping.
- Added `services.hubtel.sms` config and `.env.example` placeholders.
- Bound `HubtelSmsProvider` only with complete credentials/sender; otherwise `UnconfiguredSmsProvider`.
- Added `tests/Feature/HubtelSmsProviderTest.php`.
- Added `reports/sms/2026-11-11-4dd51b5-hubtel-adapter.md`.
- Recorded ADR-069 and updated architecture, security, technical design, testing, external inputs, and local-development docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=HubtelSmsProviderTest` | 11 tests, 94 assertions passed |
| `composer test` | 293 tests, 2199 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.65 kB, counter JS 94.54 kB |

### Verification

- Request uses POST/Basic auth, `To` without `+`, and the configured sender.
- 200/201 status 0 with messageId is accepted; no ID is ambiguous.
- Documented statuses 1/2/3/4/5/6/7/8/12/100 map to permanent sanitized codes.
- 401/402/403 permanent; 429/5xx retryable; Retry-After captured.
- Malformed/unknown bodies and connection exceptions are ambiguous.
- Provider response body/recipient/secret do not appear in returned errors; no adapter warning/error logs.
- Missing/invalid config fails closed with no HTTP request.
- Status lookup maps Delivered/Sent/Pending/Failed/404/500.
- Container binding selects Hubtel only with complete config.

### Remaining

- F09-07 delivery reconciliation/status polling is next.
- EXT-006/EXT-007/EXT-008 remain pending; no real send yet.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F09-07. Use the adapter's status lookup to poll accepted messages with known provider IDs, apply monotonic transitions to delivered/failed, sanitize operator summaries, and avoid regressing delivered rows on duplicate/delayed statuses. If callbacks are enabled, verify their authenticity; otherwise document polling-only and keep any callback route unregistered. Prove duplicate/delayed statuses are safe and repair state remains untouched.

## 2026-11-11 F09-07 Reconcile delivery and expose safe status

### Worked on

Added polling-only delivery reconciliation, monotonic delivered/failed transitions, safe owner status, and duplicate/delayed status protection.

### Changed

- Added `last_status_checked_at` and a partial `(last_status_checked_at, id)` index to `sms_outbox`.
- Added `SmsDeliveryReconciler`:
  - Iterates enabled shops under tenant context.
  - Polls accepted rows with a provider ID at most once per minute, 50/shop.
  - Marks check time in a short transaction, calls provider lookup outside locks, then applies in a new transaction.
  - Only accepted rows update; delivered/failed are terminal; unknown/null/accepted leave state unchanged.
- Added `sms:reconcile-delivery` and scheduled it every minute with `withoutOverlapping()`.
- Polling-only: no SMS callback route is registered.
- Owner Tracking links page now shows the latest SMS state and delivered time, with issue states/actions preserved.
- Added `tests/Feature/SmsDeliveryReconciliationTest.php`.
- Added `reports/sms/2026-11-11-cf798f5-delivery-reconciliation.md`; annotated the F09-01 schema report with the new status-check column/index.
- Recorded ADR-070 and updated architecture, security, technical design, and testing docs.
- Applied the new migration and runtime grants locally.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=SmsDeliveryReconciliationTest` | 9 tests, 40 assertions passed |
| Combined SMS filters | 42 tests, 257 assertions passed |
| `composer test` | 302 tests, 2239 assertions passed |
| `composer lint` | Passed |
| `php artisan migrate --database=pgsql_migration` | Status-check column/index applied |
| `php artisan schedule:list` | Dispatch and reconciliation commands every minute |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.65 kB, counter JS 94.54 kB |

### Verification

- Accepted → delivered sets delivered_at and leaves repair state untouched.
- Accepted → failed stores a sanitized error and failed_at.
- A delivered row is not selected again; direct delayed failure/apply returns false and keeps delivered_at.
- Unknown/null statuses leave accepted unchanged but update the check time.
- Recently checked rows are skipped until the one-minute window.
- Alpha and Beta accepted rows reconcile under their own tenant contexts.
- The command reports the checked count and both schedules are registered.
- No route URI contains `sms`/`outbox`; owner panel shows Delivered without recipient data.

### Remaining

- F09-08 real staging/handset verification is next; EXT-006/EXT-007/EXT-008 are still pending.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F09-08. Check EXT-006/EXT-007/EXT-008; if an authorized staging environment, approved sender, credentials, and opt-in test handset exist, run the counter intake → guest link → Ready flow and record both messages, sender, delivery timing, and segmentation. If inputs are unavailable, record the exact blockers, keep the Phase 09 gate open for the real delivery, and document the automated outbox evidence. Do not claim a real send without approval.

## 2026-11-11 F09-08 Run a real staging delivery check

### Worked on

Attempted the authorized staging/handset SMS check and recorded the exact external-input blocker.

### Changed

- Checked the resolved Hubtel configuration without printing secrets: local environment, client ID/secret, and sender are not configured.
- Confirmed EXT-004 (staging host), EXT-006 (credentials), EXT-007 (sender), and EXT-008 (approved handset) remain pending.
- Did not make a real provider request and did not use any fixture/real phone number for delivery.
- Added `reports/sms/2026-11-11-067f144-staging-handset-blocked.md`.
- Added the Phase 09 gate to `docs/verification-and-release.md` with automated items complete and real staging/handset delivery open/blocked.
- Recorded the F09-08 attempt in `docs/external-inputs.md` and the real-send caveat in `docs/testing.md`.

### Verification

- Automated evidence remains 302 PHP tests / 2239 assertions, 4 Playwright tests, and a passing build from F09-07.
- No real send, sender, delivery status, or handset timeline can be claimed.
- The Phase 09 gate is open; automated tests do not replace the real provider check.
- The fail-closed provider is active locally.

### Remaining

- Resolve EXT-004/EXT-006/EXT-007/EXT-008 and run the runbook in the F09-08 report before launch/F12-08.
- Phase 10 can start at F10-01 while the real SMS gate remains open.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F10-01. Add the counter web manifest and install metadata (start URL, scope, standalone, colors, normal/maskable icons) plus install guidance for browsers without a prompt. Verify the manifest is linked from the counter shell, icons are correctly sized, and add-to-home-screen/installation entry opens the counter scope with the expected branding on Android and iOS or record the exact device limitation.

## 2026-11-11 F10-01 Define manifest and install metadata

### Worked on

Added the counter web manifest, normal/maskable icons, shell install metadata, and no-prompt install guidance.

### Changed

- Added `public/pwa/manifest.webmanifest` with `/counter` id/start/scope, standalone display, brand colors, 192/512 normal and maskable icons, and a 180 Apple touch icon.
- Served the manifest at `/counter/manifest.webmanifest` with `application/manifest+json`.
- Added generated branded PNG icons under `public/pwa/icons/`.
- Added shell manifest/apple-touch/mobile-app metadata and a hidden install control.
- Added `resources/counter/install.ts`:
  - Defers `beforeinstallprompt` until an explicit click.
  - Opens Android/iOS instructions when no prompt is available.
  - Hides on accepted prompt/appinstalled/standalone.
  - Supports Escape/Close/focus return.
- Added `tests/js/install.test.ts`, manifest/icon/shell assertions in `CounterShellTest`, and manifest/install checks in the anonymous Playwright flow.
- Added `reports/browser/2026-11-11-635393f-counter-manifest.md`.
- Recorded ADR-071 and updated architecture, security, technical design, testing, local-development, and error logs.
- Fixed `/counter` being shadowed by a `public/counter/` directory by moving PWA assets to `public/pwa/`.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=CounterShellTest` | 2 tests, 57 assertions passed |
| `npm run test:unit` | 84 tests passed (6 install tests) |
| `composer test` | 303 tests, 2289 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 25.27 kB, counter JS 95.72 kB |

### Verification

- Manifest start/scope/standalone/colors/icons are correct.
- Icon dimensions: 192/512 normal, 192/512 maskable, 180 Apple.
- Shell links the manifest and Apple icon and exposes the install control.
- Headless no-prompt fallback opens the guidance panel at 360 px with zero overflow.
- Deferred prompt is used only after click; standalone/appinstalled hide the control.
- No customer/token data in the shell or manifest.

### Remaining

- F10-02 release descriptor is next.
- Manual Android/iOS install/add-to-home-screen remains a device check.
- The Phase 09 real SMS gate remains open under F09-08.
- F01-06 GitHub Actions execution remains a deferred launch gate under ADR-014.

### Next AI

Start F10-02. Generate a small release descriptor at build time from the compiled Vite manifest: release ID, shell URL, core asset URLs, encoded sizes, content digests, and API compatibility. Reject missing files, non-same-origin/disallowed URLs, and accidental Filament/admin assets. Prove two production builds list changed hashes and the descriptor covers every core dependency needed by the offline counter shell.

## 2026-11-11 F10-02 Generate a release descriptor at build time

### Worked on

Added a deterministic counter release descriptor generated from the compiled Vite manifest with an explicit counter-only asset allowlist.

### Changed

- Added `scripts/generate-counter-release.mjs`:
  - Reads `public/build/manifest.json` after Vite.
  - Starts from `resources/counter/main.ts` and `resources/counter/counter.css`.
  - Recursively includes static imports, dynamic imports, entry CSS, and emitted images/fonts.
  - Validates `/build/assets/...` paths/extensions, counter/shared manifest keys, and rejects Filament/admin assets.
  - Writes release ID, shell URL, API version, asset URLs, encoded bytes, SHA-256 digests, and total bytes.
  - Fails the build on missing/invalid entries or unsupported API/shell values.
- Updated `npm run build` to run Vite then the release generator.
- Added `tests/js/release-descriptor.test.ts`.
- Added `reports/browser/2026-11-11-1f9569d-release-descriptor.md`.
- Recorded ADR-072 and updated architecture, security, technical design, testing, and local-development docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run test:unit` | 94 tests passed (10 release tests) |
| `composer test` | 303 tests, 2289 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; 2 counter assets, 121253 bytes; release `sha256-e989...c1b6` |
| `npm run test:e2e` | 4 Playwright tests passed; rebuild produced the same release ID |

### Verification

- Counter JS/CSS are included with byte sizes and SHA-256.
- Static/dynamic imports and emitted image/font assets are included.
- Public/Filament manifest entries are excluded; Filament/admin filenames are rejected.
- Missing files, disallowed imports, invalid API/shell values, and malformed manifests fail.
- Identical builds produce the same release ID; changed hashes/content produce a different release.
- Descriptor contains no timestamp or private data.

### Remaining

- F10-03 worker scope/static caching is next.
- F10-05 will serve/check `/counter/release.json`.
- The Phase 09 real SMS gate remains open under F09-08.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F10-03. Register a same-origin counter service worker at `/counter/sw.js` via an app route (do not create `public/counter/`), with an explicit shell/immutable asset allowlist from the release descriptor. Pass through API, guest tracking, auth, login, Filament/admin and cross-origin requests. Add retry behavior for incomplete cache setup. Prove Cache Storage contains only allowed public counter assets and that staff JSON/token/admin responses never enter it.

## 2026-11-11 F10-03 Implement worker scope and static caching

### Worked on

Added the counter-scoped service worker, descriptor-based asset caching, private/admin pass-through, and Cache Storage verification.

### Changed

- Added `resources/counter/sw.js` served at `/counter/sw.js` via a route with JS content type, `no-cache`, and `Service-Worker-Allowed: /counter`.
- Added `resources/counter/pwa.ts` registration, production-only, scope `/counter`; Vite dev skips it.
- Worker caches:
  - `repair-smart-counter-shell-v1` for `/counter`.
  - `repair-smart-counter-assets-v1` for descriptor assets.
  - `repair-smart-counter-meta-v1` for the release descriptor.
- Install fetches the descriptor network-first with cache fallback, validates same-origin `/build/assets/...` URLs, verifies bytes/SHA-256, and rejects on failure for browser retry.
- Fetch routing is cache-first for the shell/allowed assets; API, guest tracking, auth/login, Filament/admin, manifest/icons, cross-origin, and non-GET pass through.
- Added a `RETRY_CACHE` message with ready/failed replies for F10-04.
- Added `CounterServiceWorkerTest` and a Playwright Cache Storage allowlist test.
- Added `reports/browser/2026-11-11-49f434e-worker-cache.md`.
- Recorded ADR-073 and updated architecture, security, technical design, testing, local-development, and the F10-01 report.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=CounterServiceWorkerTest` | 2 tests, 14 assertions passed |
| `npm run test:unit` | 94 tests passed |
| `composer test` | 305 tests, 2303 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 5 Playwright tests passed |
| `npm run build` | Passed; 2 counter assets, 121407 bytes; release `sha256-46058...ec9a90` |

### Verification

- Worker route has JS content type, no-cache, and counter scope; no `public/counter/` directory exists.
- Cache Storage: shell, descriptor, and descriptor assets only; all entries are allowed paths.
- API session, login, guest token path, shop panel, and manifest are not cached.
- Cache entries match the release descriptor asset URLs and pass digest verification.
- Production page is controlled by the worker; browser suite passes.
- Incomplete install rejects for retry; `RETRY_CACHE` provides ready/failed feedback.

### Remaining

- F10-04 offline-ready/readiness UI is next.
- F10-05/F10-06 release discovery/updates and multi-tab coordination follow.
- The Phase 09 real SMS gate remains open under F09-08.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F10-04. Stage and verify the initial counter release, keep offline readiness separate from authentication and branch bootstrap, and show progress/retry/storage-limit feedback. Prove a dropped first setup remains retryable; after a full setup, close the app, disconnect, and reopen into the correct branch with a valid lease. Do not implement release update/activation yet; F10-05/F10-06 own that.

## 2026-11-11 F10-04 Gate the first offline-ready state

### Worked on

Added shell-level offline readiness/retry/storage feedback, saved-session cold reopen, and dropped-cache recovery.

### Changed

- Added `resources/counter/offline.ts`:
  - Shell status strip states: preparing, caching, ready, storage warning, failure + Retry.
  - Verifies shell/descriptor/assets caches against the release descriptor.
  - Retries via `RETRY_CACHE` over a MessageChannel; also on online/controllerchange.
  - Warns under 5 MB free or over 90% storage usage.
  - Production-only with test options.
- Updated `pwa.ts` to return the registration and support forced test registration.
- Added shell status markup (`data-counter-offline`, status, retry).
- Worker `RETRY_CACHE` replies over `event.ports[0]` for the readiness check.
- Added IndexedDB `last_session` and per-user `last_scope` metadata:
  - Saved on successful online session/scope selection.
  - Cleared on sign-out; session cleared on 401/419.
  - Offline network/5xx startup reopens the saved session/scope; the existing lease gates data.
- Added controller/storage/offline tests and Playwright flows for dropped-cache recovery and cold offline reopen.
- Added `reports/browser/2026-11-11-377ab93-offline-ready.md`.
- Recorded ADR-074 and updated architecture, security, technical design, testing, local-development, and the F10-03 report.

### Commands and results

| Command | Result |
|---|---|
| `npm run test:unit` | 100 tests passed |
| `composer test` | 305 tests, 2307 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 6 Playwright tests passed |
| `npm run build` | Passed; counter CSS 25.57 kB, counter JS 100.98 kB; release `sha256-459963...e0f73d` |

### Verification

- Anonymous shell shows Offline ready after worker/cache setup.
- Deleting the asset cache and reloading restores it and returns to Offline ready.
- Storage warning logic is unit-tested.
- Last session/CSRF/scope persist across storage reopen; sign-out clears them; 401 clears the session.
- Close online page → go offline → new `/counter` opens Alpha Main with offline banner and queue.
- No saved session offline shows the bounded error, not another user's data.
- 360 px status strip/install/counter layout has no overflow.

### Remaining

- F10-05 release discovery/cooldown/prompt is next.
- F10-06 update staging/activation follows.
- The Phase 09 real SMS gate remains open under F09-08.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F10-05. Serve/check the counter release descriptor conditionally at startup and foreground with a cooldown of at least 30 minutes, compare release IDs, prompt once for a newer release, and keep the active release pointer stable when the worker script changes. Prove warm start sends no unchanged asset body bytes and a new release triggers the prompt without replacing the active app. Do not stage/activate yet; F10-06 owns that.

## 2026-11-11 F10-05 Add lightweight release discovery

### Worked on

Added conditional release metadata serving, cooldown-based discovery, a one-time update prompt, and stable active-cache proof.

### Changed

- Added `CounterReleaseController` and `/counter/release.json`:
  - JSON descriptor with strong ETag/Last-Modified.
  - 304 for matching conditional requests; 404 if missing.
  - Configurable test path via `counter.release_path`.
- Added `resources/counter/release.ts`:
  - Checks on startup/focus/visibility/online with a 30-minute cooldown.
  - Sends conditional validators; stores checkedAt/ETag/Last-Modified/prompt/dismiss state in localStorage.
  - Reads the active release from the cached build descriptor.
  - Shows a single dismissible shell banner for a newer release; never switches caches or calls skipWaiting.
- Added the update banner markup and shell/test assertions.
- Added `CounterReleaseTest` and Playwright warm-start/new-release/dismiss tests.
- Added `reports/browser/2026-11-11-a5b3c7d-release-discovery.md`.
- Recorded ADR-075 and updated architecture, security, technical design, testing, and local-development docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=CounterReleaseTest` | 2 tests, 13 assertions passed |
| `npm run test:unit` | 100 tests passed |
| `composer test` | 307 tests, 2323 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 8 Playwright tests passed |
| `npm run build` | Passed; counter CSS 25.76 kB, counter JS 103.06 kB; release `sha256-9ac35...6cca` |

### Verification

- Release route returns 200 with ETag/Last-Modified and 304 for validators; missing file 404.
- Warm start sends a conditional request and receives 304; asset responses stay service-worker/cache-backed.
- A simulated new release shows the banner while asset cache URLs remain unchanged.
- Dismiss hides the banner; reloading with the same release does not re-prompt.
- 360 px layout remains usable.

### Remaining

- F10-06 update staging/activation is next.
- F10-07 multi-tab coordination/migrations follow.
- The Phase 09 real SMS gate remains open under F09-08.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F10-06. On an accepted update, persist drafts and pause new sync claims, fetch only missing assets from the new descriptor, verify every file, switch the active release pointer atomically, and reload through the worker. On any failure retain the old build, resume safe work, and report a retryable error. Prove one unsynced job plus an open draft syncs once after the update, and a failed download leaves the old app usable.

## 2026-11-11 F10-06 Stage and activate an accepted update

### Worked on

Implemented explicit update acceptance, draft/claim pause, verified staging, atomic release-pointer activation, and failed-update retention.

### Changed

- Added an **Update** action to the release banner; updates never start automatically.
- Added `CounterController::prepareForUpdate()`/`resumeAfterUpdateFailure()` and `syncPaused`:
  - Saves an open intake draft first; draft-save failure aborts before pausing.
  - Blocks new sync claims and waits up to 10 seconds for in-flight sync.
  - Failed updates resume sync.
- Reworked `resources/counter/sw.js`:
  - `/counter/active-release.json` is the single active pointer in the meta cache.
  - Per-release shell caches (`repair-smart-counter-shell-<release>`).
  - Global verified asset cache; only missing/changed assets fetch.
  - `STAGE_UPDATE` stores the descriptor and replies without switching.
  - `ACTIVATE_UPDATE` re-verifies shell/assets, then atomically writes the pointer.
  - `RETRY_CACHE` repairs the active release from the pointer.
- Updated offline readiness and release discovery to read the active pointer instead of a fixed shell cache/cached build descriptor.
- Added Playwright flows for successful update with pending job + draft and failed-download old-build retention.
- Added Vitest coverage for draft-save/claim-pause and failed-resume behavior.
- Added `reports/browser/2026-11-11-67f8fa7-update-activation.md`.
- Recorded ADR-076 and updated architecture, security, technical design, testing, and local-development docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=CounterServiceWorkerTest` | 2 tests, 18 assertions passed |
| `composer test` | 307 tests, 2328 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 102 tests passed |
| `npm run test:e2e` | 10 Playwright tests passed |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 105.47 kB; release `sha256-594e0b...ce27f` |

### Verification

- Update runs only after an explicit click.
- Open draft is saved and survives reload.
- New claims pause during staging; failed update resumes sync.
- Draft-save failure aborts before pausing and leaves the form usable.
- Only missing/changed assets fetch; every staged file is byte/SHA-256 verified.
- Pointer switches only after full verification; old/new shells are isolated.
- Pending intake survives the update and reload, then syncs once with one receipt.
- A missing asset keeps the old pointer and the old app remains usable/offline-ready.

### Remaining

- F10-07 multi-tab acknowledgement, activation broadcasts, and IndexedDB migrations are next.
- Old release shell/asset garbage collection is not implemented.
- The Phase 09 real SMS gate remains open under F09-08.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F10-07. Coordinate update acknowledgement across open counter tabs, prevent activation while another tab has unsaved/unsynced work, broadcast the new release/activation, and add explicit IndexedDB schema migration handling with rollback safety. Prove multiple tabs converge on one active release and a schema change preserves pending commands before/after the update. Record cleanup/retention of old release caches as a follow-up.

## 2026-11-11 F10-07 Handle multi-tab updates and local migrations

### Worked on

Added cross-tab update acknowledgement, release retention, and forward-only IndexedDB migrations.

### Changed

- Added `resources/counter/tabs.ts`:
  - `BroadcastChannel` transport with a `storage`-event fallback.
  - `tab-hello`/`tab-bye` presence; closed tabs removed via `pagehide`.
  - Quiescence requests requiring positive idle acknowledgement from every known tab within 1.5 seconds.
  - `update-staged`/`update-activated` broadcasts; other tabs reload on activation.
- Integrated the coordinator into update acceptance:
  - Check before staging and again before the pointer switch.
  - Busy/unresponsive tabs defer with a specific retry message.
  - Non-initiating tabs reload on `update-activated`.
- Added `CounterController::isBusyForUpdate()`:
  - Busy for update-in-progress, sync in flight, draft saving, or scoped storage unavailable.
  - Anonymous tabs with no scope are idle.
- IndexedDB bumped to version 2 with additive migration:
  - Backfills `scopeKey` indexes, adds a `commands.state` index.
  - Writes `schema_version`/`schema_migrated_from` metadata.
  - Never drops or rewrites existing stores/records.
  - `versionchange` closes connections; `VersionError`/`InvalidStateError` map to `SCHEMA_OUTDATED` with reload guidance.
- Worker pointer now records `previous_release`/`previous_shell_cache`; previous shells/assets remain cached.
- Added `tests/js/tabs.test.ts`, migration/error tests in `storage.test.ts`, and Playwright flows for two-tab convergence, cache retention, and unresponsive-tab deferral.
- Added `reports/browser/2026-11-11-10cf16c-multitab-migrations.md`.
- Recorded ADR-077 and updated architecture, security, technical design, testing, and local-development docs.

### Commands and results

| Command | Result |
|---|---|
| `npx vitest run tests/js/tabs.test.ts` | 6 tests passed |
| `npm run test:unit` | 110 tests passed |
| `composer test` | 307 tests, 2328 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:e2e` | 12 Playwright tests passed |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 111.18 kB; release `sha256-2ed27c...e32c` |

### Verification

- Two idle tabs acknowledge and both converge on the new pointer.
- The previous shell cache and all previous asset URLs remain cached after activation.
- Pointer records the previous release/shell cache.
- An unresponsive tab (main thread blocked 4 s) defers the first attempt; a retry after it responds succeeds.
- A closed tab (`tab-bye`) does not defer.
- Version-1 data with a pending command migrates to version 2 with the command intact; a new command can still be added.
- Stale-version/connection errors map to `SCHEMA_OUTDATED` with reload guidance.

### Remaining

- F10-08 bandwidth budget measurement is next.
- F10-09 device connectivity recovery follows.
- Old release cache garbage collection/retention policy is deferred.
- Rollback is forward-only; release notes must state the compatible-previous limitation.
- The Phase 09 real SMS gate remains open under F09-08.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F10-08. Measure encoded application bodies separately from headers/TLS/initial data for cold first setup, warm start, one intake, one status update, guest refresh, conditional release check, and accepted upgrade. Report initial core assets against 200 KB, unchanged warm assets against zero, and normal text actions against 10 KB; fix or document a specific exception before launch. Record the measurement method and raw sizes in `reports/bandwidth/`.

## 2026-11-11 F10-08 Measure the bandwidth budget

### Worked on

Measured the published bandwidth budgets with a repeatable browser harness and recorded the staging/deployment requirements.

### Changed

- Added `tests/e2e/bandwidth.spec.ts`, gated by `COUNTER_BANDWIDTH=1`:
  - Cold first setup, warm start, signed-in bootstrap, intake, status, guest first load/refresh, conditional release check, and accepted update.
  - Context-level request capture so worker-originated fetches are included.
  - Playwright negative cache-hit sizes normalized to zero network bytes.
  - Writes `test-results/bandwidth.json` and prints `BANDWIDTH_REPORT=`.
- Added `reports/bandwidth/2026-11-11-2ed27c-bandwidth.md`.
- Recorded ADR-078 and updated technical design, testing, local-development, verification-and-release, and the bandwidth README.
- Documented production requirements: gzip/brotli and immutable caching for `/build/assets/*`.

### Commands and results

| Command | Result |
|---|---|
| `COUNTER_BANDWIDTH=1 npm run test:e2e -- --grep "bandwidth budget"` | 1 test passed |
| `composer test` | 307 tests, 2328 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 110 tests passed |
| `npm run test:e2e` | 12 passed, 1 skipped (bandwidth harness) |
| `npm run build` | Passed; release `sha256-2ed27c...e32c` |

### Measurements

- Cold core shell assets: 32,128 B gzip / 143,065 B raw (target <= 200 KB).
- Warm static assets: 0 B network; only the 133 B session response.
- Intake command: 425 B gzip total (target <= 10 KB).
- Status command: 309 B gzip total (target <= 10 KB).
- Guest tracking HTML: 1,168 B gzip; refresh 1,168 B.
- Conditional release check: 304, 0 B.
- Accepted update: new asset 9,154 B + new shell 1,540 B gzip; 0 existing counter assets re-fetched.

### Verification

- The bandwidth harness passes and writes the JSON artifact.
- The default E2E suite skips the gated harness and still passes 12 flows.
- All PHP/unit/typecheck/lint/build checks pass.
- The report records the two deployment requirements: compression and immutable build-asset caching.

### Remaining

- F10-09 device connectivity recovery is next.
- Staging must verify compression, immutable asset caching, TLS, and a real HAR.
- Old-release cache cleanup is deferred.
- The Phase 09 real SMS gate remains open under F09-08.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F10-09. Test supported mobile browsers and install modes for foreground recovery, cache eviction, and installed offline navigation. If Background Sync is used, keep it an enhancement with the same auth/queue rules. Prove a device without Background Sync still sends pending jobs when reopened online, and cache eviction returns to connected setup without a false offline-ready state. Complete the Phase 10 gate.

## 2026-11-11 F10-09 Validate connectivity recovery on devices

### Worked on

Verified foreground-only recovery without Background Sync, cache-eviction readiness, and installed-like offline navigation in Chrome mobile emulation and WebKit iPhone emulation.

### Changed

- Added a cache-eviction Playwright flow:
  - Deletes shell/asset/meta caches while online, goes offline, and triggers a readiness check.
  - Proves the UI shows `Offline setup is incomplete. Retry when online.` rather than `Offline ready`.
  - Reconnecting repairs the cache automatically and returns to `Offline ready`.
- Extended the offline intake flow to assert `registration.sync.getTags()` is empty (no Background Sync dependency) while the pending job syncs after reconnection.
- Added a Pixel 7 Chrome flow for signed-in offline reopen from the cached shell.
- Installed Playwright WebKit + system dependencies and added `playwright.webkit.config.ts` plus `tests/e2e/mobile-webkit.spec.ts`:
  - iPhone 13 emulation, manifest start/scope/standalone, service-worker control, no Background Sync tags.
  - Close online, go offline, reopen into Alpha Main with queue/banner and no horizontal overflow.
- Updated Playwright config to ignore the WebKit-only spec in the default Chrome suite and added the WebKit config to TypeScript checking.
- Added `reports/browser/2026-11-11-d24abea-connectivity-recovery.md`.
- Recorded ADR-079 and updated technical design, security, testing, local-development, and verification/release docs.
- Closed the Phase 10 gate locally with physical device/handset checks recorded as launch gates.

### Commands and results

| Command | Result |
|---|---|
| `npm run test:e2e` | 14 Playwright flows passed; 1 skipped (gated bandwidth harness) |
| `COUNTER_BANDWIDTH=1 npm run test:e2e -- --grep "bandwidth budget"` | 1 passed |
| `npm run test:e2e -- --config=playwright.webkit.config.ts` | 1 WebKit iPhone flow passed |
| `composer test` | 307 tests, 2328 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 110 tests passed |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 111.18 kB; release `sha256-2ed27c...e32c` |

### Verification

- No Background Sync tags are registered; pending intake syncs through foreground triggers after reconnect.
- Cache eviction never leaves `Offline ready`; reconnect repairs the cache and hides Retry.
- Pixel 7 and WebKit iPhone reopen into the saved Alpha Main scope offline with queue/banner.
- WebKit manifest scope/start/standalone and no-overflow checks pass.
- Phase 10 gate is complete locally; physical install/OS backgrounding and real SMS remain launch checks.

### Remaining

- Phase 11 starts at F11-01 complete authorization matrix.
- Physical Android/iOS install/home-screen launch remains a launch check.
- Old-release cache cleanup is deferred.
- The Phase 09 real SMS gate remains open under F09-08.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F11-01. Build a complete authorization matrix across anonymous, platform-only, owner, front desk, disabled membership, wrong branch, wrong shop, multi-shop users, and direct IDs for every resource, command, admin action, and token path. Prove every denied attempt produces no data or side effect, and run SQL tests as the actual restricted runtime role.

## 2026-11-11 F11-01 Run a complete authorization matrix

### Worked on

Added a consolidated authorization matrix across counter API, Filament panels, tracking/invitation tokens, and restricted-role SQL, and fixed an invitation identity-binding gap.

### Changed

- Added `tests/Feature/AuthorizationMatrixTest.php`:
  - Counter API matrix for anonymous, platform-only, owner, front desk, disabled membership, disabled grant, inactive branch, multi-shop, wrong branch, wrong shop, and direct IDs.
  - Per-actor panel matrix for all platform and shop pages.
  - Tracking token matrix (wrong shop/unknown/rotated/revoked/suspended) and invitation wrong-identity/expired cases.
  - Business-table snapshot after denied requests to prove no side effects.
  - Runtime-role SQL matrix across all tenant tables: no context sees zero; Alpha/Beta contexts hide each other; cross-shop insert rejected by RLS.
- Fixed invitation identity binding:
  - `InvitationRedeemer` rejects an authenticated wrong/disabled user before any account or membership write, even when the invited email has no account.
  - `InvitationController@show` allows redemption only for the matching email or anonymous/no-account.
  - The invitation view shows sign-out guidance for a wrong authenticated user regardless of account existence.
  - Added `InvitationTest::test_authenticated_wrong_user_cannot_create_an_invited_account`.
- Added `reports/security/2026-11-11-813996f-authorization-matrix.md`.
- Recorded ADR-080 and updated security, technical design, testing, and verification/release docs.
- Fixed a timing flake in the update E2E by waiting for device storage readiness before syncing.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=AuthorizationMatrixTest` | 8 tests, 611 assertions passed |
| `php artisan test --filter='InvitationTest\|AuthorizationMatrixTest'` | 14 tests, 680 assertions passed |
| `composer test` | 316 tests, 2945 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 110 tests passed |
| `npm run test:e2e` | 14 passed, 1 skipped (gated bandwidth harness) |

### Verification

- Every denied counter/panel path returns the expected status and leaves the business-table snapshot unchanged.
- The invitation wrong-identity path returns 403, creates no user/membership, and leaves the invitation unused.
- RLS tables are invisible without context and hide the other shop in both Alpha/Beta contexts.
- A cross-shop branch insert is rejected and leaves no row.
- Existing focused suites continue to pass.

### Remaining

- F11-02 privacy/logging review is next.
- Physical device/install checks, old-release cache cleanup, real handset SMS, and CI remain launch gates.
- The Phase 09 real SMS gate remains open under F09-08.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F11-02. Exercise production-like access logs, exception handling, queued jobs, analytics, provider callbacks, and request tracing with seeded synthetic identifiers. Verify search terms, token paths, customer/device text, phone numbers, SMS payloads, and credentials are redacted or absent. Report where each sensitive field is stored and confirm it does not leak into caches, logs, or external requests.

## 2026-11-11 F11-02 Review privacy and logging

### Worked on

Traced synthetic identifiers through logs, exceptions, audit events, queued jobs, caches, public/staff responses, and outbound provider calls; strengthened redaction and recorded the external access-log requirement.

### Changed

- Enhanced `SensitiveDataRedactor`:
  - Free-form email addresses.
  - Generic international E.164-style phone numbers.
  - `session`/`csrf`/`otp` key fragments and `session_id`/`csrf_token` free-form keys.
- Extended `RequestIdAndRedactionTest` with emails, international phones, session/CSRF values, and a production-like access-log simulation covering tracking/invitation tokens and search terms.
- Added `PrivacyLoggingTest`:
  - SMS recipient/payload are encrypted at rest; the decrypted payload has only template/shop/tracking fields.
  - The queued job contains shop/message UUIDs only.
  - Counter, tracking, and invitation responses are private/no-store with no-referrer/nosniff where applicable.
  - Audit summaries redact emails and international phones.
- Added `reports/security/2026-11-11-62edd0a-privacy-logging.md` with the sensitive-field storage table and channel checks.
- Recorded ADR-081 and updated security, technical design, testing, and verification/release docs.
- Documented the production reverse-proxy access-log requirement (mask token paths, omit query strings) and the no-analytics decision.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=PrivacyLoggingTest` | 3 tests, 43 assertions passed |
| `php artisan test --filter=RequestIdAndRedactionTest` | 5 tests, 53 assertions passed |
| `composer test` | 320 tests, 3007 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 110 tests passed |
| `npm run test:e2e` | 14 passed, 1 skipped (gated bandwidth harness) |

### Verification

- Free-form emails, international phones, session/CSRF values, tracking/invitation tokens, and search terms are redacted in log messages/context.
- SMS outbox raw columns are encrypted; the queued job payload has no PII.
- Counter/tracking/invitation responses carry private/no-store headers; tracking also no-referrer/noindex/nosniff.
- Audit summaries redact email and international phone values.
- No analytics/error-reporting SDK is configured; no SMS callback route exists.
- The report records where each sensitive field is stored and the external-sink requirements.

### Remaining

- F11-03 races and transaction failures is next.
- Reverse-proxy access-log redaction must be verified on staging.
- Provider/mail retention, backups, and incident ownership remain external inputs.
- Physical device/install checks and real handset SMS remain launch gates.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F11-03. Stress duplicate operation IDs, concurrent intake display numbers, updates on the same repair, cross-tenant connection reuse, worker claims, tracking-token rotation, and forced rollbacks. Prove one winner or bounded conflict/retry behavior, no duplicate side effects, and rollback leaves no partial state. Run the SQL/concurrency checks as the restricted runtime role and record evidence under `reports/recovery/`.

## 2026-11-11 F11-03 Test races and transaction failures

### Worked on

Added deterministic two-connection contention/rollback tests for the critical write paths and recorded recovery evidence.

### Changed

- Added `tests/Feature/RaceAndFailureTest.php` with committed fixtures (migrator + tenant setting) and two runtime connections:
  - Duplicate `(shop_id, op_id)` receipt -> `23505`, one row.
  - Branch lock -> `55P03`, retry allocates the next display number.
  - Repair lock -> `55P03`, stale expected version -> `RepairVersionConflictException`, no extra event.
  - Outbox lock -> `55P03`, active lease makes the second claim return null.
  - Rotation lock -> `55P03`, post-commit rotation leaves one current token.
  - Forced repair rollback leaves no partial repair/event/change/token/outbox/audit/customer/device rows.
- Added `reports/recovery/2026-11-11-dfc07d7-race-failure.md`.
- Recorded ADR-082 and updated testing, verification/release, and technical design docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=RaceAndFailureTest` | 6 tests, 22 assertions passed |
| `composer test` | 326 tests, 3029 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 110 tests passed |
| `npm run test:e2e` | 14 passed, 1 skipped (gated bandwidth harness) |

### Verification

- The second writer/claimer/rotator deterministically hits `55P03` while the first holds the row lock.
- After commit, retries/conflicts behave as designed; no duplicate receipt, display number, claim, or token.
- Forced rollback leaves no partial state.
- Full suite and cleanup pass; committed test fixtures are removed by `tearDown`.

### Remaining

- F11-04 device/data failure paths is next.
- F11-06 will add the 30-session throughput/latency workload.
- Physical device/install checks and real handset SMS remain launch gates.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F11-04. Simulate tab close, full storage, cache eviction, expired lease, revoked access, invalid local schema, and a queue blocked by conflict. Verify the user sees an actionable state, unsynced data is preserved while storage exists, and the UI explains irrecoverable browser data loss rather than silently discarding it. Add browser/unit evidence and record the report.

## 2026-11-11 F11-05 Verify accessibility and small screens

### Worked on

Added accessibility/zoom browser coverage, fixed a real AA contrast miss, and stabilized the growing E2E suite's rate limits.

### Changed

- Added an accessibility smoke E2E:
  - Role/name checks for heading, Shop/Branch comboboxes, searchbox, New intake, and live status.
  - Text status in addition to color.
  - 44x44 CSS px New intake target.
  - Keyboard order sign-out -> New intake -> intake form.
  - Empty submit focuses `customer_name` and shows required text.
  - Sampled contrast >= 4.5:1 using a canvas-resolved computed color (Tailwind v4 `oklch()`).
- Added a 200% CSS zoom test at 360 px; no horizontal overflow and the intake remains usable.
- Changed counter muted text from `text-stone-500` to `text-stone-600` because the storage status measured 4.39:1.
- Made counter API rate limits config-bound in `config/counter.php` and registered named limiters; E2E raises login/counter limits only for its process.
- Fixed the tracking-link limiter name (hyphen) after the named-limiter change.
- Added `reports/browser/2026-11-11-5f4a77d-accessibility.md`.
- Recorded ADR-084 and updated testing, verification/release, technical design, and local-development docs.

### Commands and results

| Command | Result |
|---|---|
| `npm run test:e2e` | 18 passed, 1 skipped (gated bandwidth harness) |
| `npm run test:unit` | 112 tests passed |
| `composer test` | 326 tests, 3029 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 112.51 kB; release `sha256-53c1bbd...` |

### Verification

- Keyboard queue/detail flows and validation focus work.
- Roles/names and live status regions are present; statuses are not color-only.
- The primary action meets 44 px; contrast samples meet 4.5:1.
- 360 px and 200% zoom have no horizontal overflow; long labels remain usable.
- The E2E suite no longer collides with login/counter throttles; production defaults remain.

### Remaining

- F11-06 data/queue performance (30 concurrent staff sessions) is next.
- Real screen-reader/physical-device checks remain launch checks.
- Physical install/SMS/CI gates remain open.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F11-06. Generate a synthetic active branch and exercise 30 concurrent staff sessions with representative reads/writes. Measure list, command, and delta latency, branch lock contention, and worker throughput; record hardware, connection settings, workload, and results. Tune indexes/asset budgets from the measurements and identify any pilot-blocking bottleneck.

## 2026-11-11 F11-06 Verify data and queue performance

### Worked on

Built a 30-session benchmark, found the exclusive bootstrap branch lock as the main read bottleneck, tuned it, and measured the result.

### Changed

- Added `scripts/benchmark-counter.php`:
  - Refuses non-`_test`/`_bench` databases.
  - Seeds one branch, 30 staff, 100 active repairs, statuses, and change rows.
  - Forks 30 sessions with bootstrap/changes/lookup iterations plus one intake/status each.
  - Measures p50/p95/max, wall time, SMS worker throughput, and EXPLAIN plans.
  - Cleans up every synthetic row.
- Changed `CounterFeed::bootstrap()` to a shared branch lock; concurrent reads no longer serialize, while writes keep the exclusive branch lock.
- Added `repairs_shop_branch_display_index` on `(shop_id, branch_id, display_number)`; the lookup plan uses it.
- Recorded before/after results: bootstrap p50 848→501 ms, p95 1,200→742 ms; intake/status p95 ~1.7-2.0 s under 30 writers; worker ~77 messages/s.
- Added `reports/performance/2026-11-11-6366bbe-data-queue.md` and `reports/performance/README.md`.
- Recorded ADR-085 and updated reports README, testing, technical design, local-development, and verification/release docs.
- Stabilized the accessibility Tab check and update sync retry after late renders/startup sync.

### Commands and results

| Command | Result |
|---|---|
| `php scripts/benchmark-counter.php 30 5 100` | Completed with 0 errors |
| `composer test` | 326 tests, 3029 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 112 tests passed |
| `npm run test:e2e` | 18 passed, 1 skipped (gated bandwidth harness) |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 112.51 kB; release `sha256-53c1bbd...` |

### Verification

- 30-session run completed; no session errors.
- Shared bootstrap lock improved p50/p95; writes remain serialized by design.
- Lookup uses the new index; changes uses the existing seq index; bootstrap uses the shop/status index.
- Worker processed 30 pending intents at ~77/s with a no-op provider.
- All PHP/unit/typecheck/lint/E2E/build checks pass.

### Remaining

- F11-07 deployment compatibility is next.
- Staging HTTP load test and larger host sizing remain staging checks.
- Real provider latency is still excluded; F09-08 is blocked.
- Physical install/SMS/CI gates remain open.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F11-07. Run an old compiled counter client against the candidate backend, queue an old-version operation before deploy and replay it after deploy, exercise an update failure, worker rollback, and index migration, and prove old pending commands reach a valid outcome without silent discard. Verify current and previous release assets load as designed.

## 2026-11-11 F11-07 Test deployment compatibility

### Worked on

Added frozen v1 command replay and additive index-migration checks, and consolidated update/worker/release-asset compatibility evidence.

### Changed

- Added `tests/Feature/DeploymentCompatibilityTest.php`:
  - Sends a frozen v1 intake envelope twice; both accepted, one repair/receipt/event.
  - Asserts the additive lookup index is deployed.
- Exercised the index migration with the migrator role:
  - Seeded a committed `RS-000001` repair.
  - Rolled back one migration (drop index), confirmed the repair/reference remained.
  - Applied the migration (re-add index), confirmed the same repair/reference.
  - Reset the disposable test DB.
- Consolidated compatibility evidence in `reports/recovery/2026-11-11-bdce71b-deployment-compatibility.md`:
  - F10-06 update/draft/pending-work replay and failed-update retention.
  - F10-07 previous/current shell and asset retention, pointer previous release, IndexedDB v1→v2 migration.
  - F11-03/F09-04/F09-05 forced rollback, one claim, ambiguous abandoned send.
  - Forward-only rollback limitation documented.
- Recorded ADR-086 and updated testing, verification/release, and technical design docs.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=DeploymentCompatibilityTest` | 2 tests, 11 assertions passed |
| Index rollback/up with seeded `RS-000001` | Repairs/reference unchanged before/after |
| `composer test` | 328 tests, 3040 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 112 tests passed |
| `npm run test:e2e` | 18 passed, 1 skipped (gated bandwidth harness) |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 112.51 kB; release `sha256-53c1bbd...` |

### Verification

- Frozen v1 replay leaves exactly one repair/receipt/event.
- The additive lookup index migration preserves repair data across rollback/up.
- Update failure, old pending work, previous-release assets, worker rollback, and IndexedDB migration evidence all remain green.
- Full local suite passes.

### Remaining

- F11-08 regression gate is next.
- A true old-bundle staging deploy and physical device/install checks remain launch checks.
- Real SMS delivery remains blocked by EXT-004/006/007/008.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F11-08. Run the full PHP, TypeScript, unit, browser, build, formatting, and isolation checks; capture physical-device results and unresolved risks; prove every launch acceptance item has test or manual evidence; keep unrun checks visible as open gates. Record the regression report and the Phase 11 gate.

## 2026-11-11 F11-08 Close the regression gate

### Worked on

Ran the full regression suite, inventoried launch acceptance evidence, and closed the Phase 11 gate locally with explicit open launch gates.

### Changed

- Ran PHP, formatting, TypeScript, unit, browser, bandwidth, WebKit, and production-build checks.
- Added `reports/release/2026-11-11-a9b06f2-regression-gate.md` and `reports/release/README.md`.
- Updated the reports layout, current bandwidth snapshot, Phase 11 gate, and testing flow count.
- Recorded ADR-087: Phase 11 complete locally; launch not approved; open gates listed.
- Preserved open gates: real SMS (EXT-004/006/007/008), GitHub Actions (ADR-014), physical devices, staging HTTP/load/proxy/cache checks, old-release cleanup, provider/mail retention, backups/restore, incident ownership.

### Commands and results

| Command | Result |
|---|---|
| `composer test` | 328 tests, 3040 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 112 tests passed |
| `npm run test:e2e` | 18 passed, 1 skipped (gated bandwidth harness) |
| `COUNTER_BANDWIDTH=1 npm run test:e2e -- --grep "bandwidth budget"` | 1 passed; core 32,437 B gzip, warm 0 B |
| `npm run test:e2e -- --config=playwright.webkit.config.ts` | 1 WebKit iPhone flow passed |
| `npm run build` | Passed; release `sha256-53c1bbd...` |

### Verification

- All automated suites pass locally.
- Phase 11 gate is complete locally; no known launch-blocking automated defect.
- Launch is not approved: real SMS, CI, physical devices, staging/proxy/load, and external policy/backup gates remain open.
- The regression report names the physical-device limitations and unresolved risks.

### Remaining

- Phase 12 starts at F12-01 deployment target selection.
- Owner must supply/approve hosting, staging, costs, and provisioning; EXT-003/EXT-004 remain pending.
- Real SMS, CI, physical device checks, and production launch gates remain open.
- F01-06 GitHub Actions execution remains deferred under ADR-014.

### Next AI

Start F12-01. Document the hosting requirements and candidate options (PHP, PostgreSQL roles, TLS, workers, scheduler, object storage, backups, restore, retention, cost, owners). Do not provision paid resources without owner approval. Record unavailable capabilities and the recommendation; if the owner has not selected a target, mark F12-01 blocked with the exact inputs needed.

## 2026-11-11 F12-01 Select and record the deployment target (blocked)

### Worked on

Recorded the owner's managed Laravel/PaaS preference, the hard PostgreSQL role/RLS capability gate, candidate categories, cost/retention/restore expectations, and the exact owner inputs still needed.

### Changed

- Added `docs/deployment-target.md`:
  - Owner decision: managed Laravel/PaaS, paid provisioning not approved.
  - Hard requirements: PHP 8.4, PostgreSQL 17/18, custom migrator/runtime roles with forced RLS, workers, scheduler, TLS, private object storage, backups/PITR, secrets, Hubtel egress, deploy hooks, log control, compression/immutable assets.
  - Capability gate for fixed read-only/read-write managed database users, including the current Laravel Cloud limitation.
  - Candidate categories, cost planning range (not a quote), retention/RPO/restore defaults, owners, and a verification checklist.
  - F12-01 marked blocked rather than claiming a selected host.
- Recorded ADR-088: managed-PaaS preference, no paid provisioning, custom-role gate, fallback to a role-capable VPS if no PaaS qualifies.
- Updated EXT-001/EXT-003/EXT-004/EXT-012/EXT-013 in `docs/external-inputs.md` with the owner preference and exact blockers.
- Added the Phase 12 gate to `docs/verification-and-release.md` and linked the target record from the technical design.
- No paid resource, domain, or provider account was created.

### Verification

- The document distinguishes confirmed provider behavior (Laravel Cloud fixed read-only/read-write database users) from inference about RLS/owner bypass.
- The hard gate requires proof on a candidate database; the design is not weakened to fit a provider.
- All pending inputs are named; F12-01 remains blocked with an honest status.

### Remaining

- Owner must approve vendor/plan/monthly cost and confirm custom PostgreSQL role support.
- EXT-001/EXT-002 domains and EXT-003/EXT-004 hosting remain pending/blocked.
- Provider-agnostic F12-03 deployment automation can continue without provisioning.

### Next AI

Continue F12-03. Implement provider-agnostic deployment automation: build from lockfiles, run verified migrations separately, upload immutable assets before publishing the release descriptor, restart queue workers, and document rollback/migration compatibility. Verify by redeploying the same commit from a clean build and proving old pending work remains safe. Do not provision a host.

## 2026-11-11 F12-03 Automate repeatable deployment (provider-agnostic)

### Worked on

Built and verified a provider-agnostic deployment pipeline: immutable artifact build, separate migrations, asset-first/descriptor-last publish, atomic release switch, worker restart, smoke tests, and code-only rollback.

### Changed

- Added deployment scripts:
  - `scripts/build-release.sh` — `git archive` build from lockfiles, production Composer install, `npm ci`, Vite build, cleanup, manifest, verification.
  - `scripts/release-manifest.php` — commit, lockfiles, migrations, builder versions, counter assets, file inventory.
  - `scripts/verify-release-assets.php` — descriptor/asset/manifest checks; allows a deployed `.env` symlink but rejects a real `.env`.
  - `scripts/migrate-release.sh` — separate migrator connection, shared-role guard, pending/pretend/apply/post-check.
  - `scripts/publish-release.sh` — code/assets first, descriptor last, complete verification, config/view cache, atomic `current` switch, worker restart, smoke test, auto-rollback, retention.
  - `scripts/rollback-release.sh` — symlink rollback, migration-set guard, smoke test; never reverses migrations.
  - `scripts/deploy-release.sh` — check/apply orchestrator.
  - `scripts/verify-release.sh` — artifact and live verification.
  - `scripts/release-lib.sh` — shared shell helpers.
- Added `docs/deployment-runbook.md` with the release model, commands, worker/scheduler supervision, rollback limits, retention, and provider mapping.
- Added `reports/release/2026-11-11-6b45a02-deployment-automation.md`.
- Recorded ADR-089.
- Updated `.gitignore`, local-development, verification/release, technical design, deployment-target, and the Phase 12 gate.
- Fixed a time-sensitive Jest fixture: `tests/js/startup.test.ts` hard-coded a lease expiry of `2026-11-11T12:00:00Z`, which expired during the session. It now uses `Date.now() + 24h`.

### Verification

- Built two artifacts from commit `6b45a02` with identical counter release/assets (`sha256-53c1bbd...`, 2 assets, 138,300 bytes); manifest recorded 37 migrations and 16,978 files / 73,713,581 bytes.
- `migrate-release --check` and apply used `repair_smart_migrator` while runtime used `repair_smart_runtime`; no pending migrations after apply.
- `publish-release` verified assets before copying the descriptor, verified the complete release, compiled config/view caches, switched `current`, restarted workers, and smoke-tested `/up`, `/counter`, `/counter/release.json`.
- Deployed a second build and rolled back to the first; live descriptor and old assets verified, database untouched.
- `queue:work --stop-when-empty` booted and exited cleanly; `schedule:list` listed both per-minute commands.
- `composer test`: 328 tests / 3040 assertions passed.
- `composer lint`, `npm run typecheck`, `npm run test:unit` (112), and `npm run build` passed.
- Final artifact `20261111T151915Z-7e3b976d6bb2` built from F12-03 commit `7e3b976`; verified descriptor/assets and manifest.
- `234bda1` guards against redeploying an already-current release ID.

### Remaining

- No host has run the scripts; F12-02/F12-08 staging evidence remains open.
- F12-01 stays blocked on owner vendor/cost approval and PostgreSQL role proof.
- F12-04 worker/scheduler/monitoring is next; it needs a host for live evidence.
- Backups/restore, DNS/TLS, provider access-log/compression/cache config, real SMS, physical devices, and CI remain open.

### Next AI

Continue F12-04/F12-05 provider-agnostic runbooks where possible. Do not provision a host. When the owner supplies a vendor/plan and role-capability proof, run the F12-01 checklist, provision staging only with approval, then execute F12-02/F12-04/F12-05 against the real host. Keep F12-03's order: build → migrate → assets → descriptor → switch → workers → smoke.

## 2026-11-11 F17-01 Add the device catalog foundation

### Worked on

Reviewed the owner's request for phone/laptop products, specs, images, boards, and laptop parts; researched compliant data sources; and added the optional catalog foundation without ingesting third-party content.

### Research findings

- The app currently has no catalog, specs, images, boards, parts, or knowledge base; intake is free-text `device_type`/`make`/`model`/`lock_state`.
- Manufacturer press/newsroom images are generally personal/non-commercial or media-use-only; they require written commercial permission.
- GSMArena/PhoneArena terms/robots prohibit bulk extraction; iFixit requires a commercial plan and limits caching/derivative storage; distributor images need written permission.
- Public boardview/schematic files have no public license; treat them as unavailable and use own board photos/technician notes.
- Wikimedia Commons is usable per-file with attribution/license; own shop photos are the preferred and safest source.
- "All phones/laptops" is not a sensible pilot; start with the 20–50 models the shop actually sees.

### Changed

- Added `docs/device-catalog.md` with scope, source/licensing rules, data model, image handling, curation, and Phase 17 plan.
- Recorded ADR-090 (optional curated catalog + private repair KB).
- Added Phase 17 to `docs/phased-implementation-plan.md`; noted the scope change in launch boundaries.
- Added migration `2026_11_11_000035_create_device_catalog_tables.php`:
  - global `device_catalog_entries` with draft/published/retired status,
  - `catalog_images` with license/attribution/takedown metadata,
  - nullable `devices.catalog_device_id` FK; device text snapshot remains authoritative.
- Added `DeviceCatalogEntry` and `CatalogImage` models and the `Device::catalogDevice()` relation.
- Added `DeviceCatalogFoundationTest` proving global reads, text-snapshot preservation, and null-on-delete without deleting the device.
- No images, specs, board files, or parts data were ingested; no UI/API was added.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter=DeviceCatalogFoundationTest` | 2 tests, 10 assertions passed |
| `composer test` | 330 tests, 3050 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 112 tests passed |
| `npm run build` | Passed; counter release `sha256-53c1bbd...` |

### Remaining

- F17-02 media processor + platform curation; F17-03 import/API; F17-04 counter picker; F17-05 KB.
- Owner must supply the first 20–50 device list and photos or written image permissions.
- Shop-private KB, parts inventory, pricing, and commerce remain deferred.
- Launch gates (staging, real SMS, CI, physical devices) are unchanged.

### Next AI

Continue Phase 17 only after confirming the owner can supply photos/permissions. Start with F17-02's media processor and platform curation, then the import/API. Do not scrape or ingest copyrighted images/schematics.

## 2026-11-11 F17-02 Add catalog media and platform curation

### Worked on

Implemented the image pipeline and platform-admin curation for the device catalog, with license/attribution metadata and private board media.

### Changed

- Added `app/Catalog/CatalogImageProcessor.php` and `ProcessedCatalogImage`:
  - JPEG/PNG/WebP only, 5 MiB/3,000 px source limit.
  - Re-encodes to sanitized WebP derivatives (640/128), stripping metadata.
  - Stores a private original, public product derivatives, and private board derivatives.
  - Rejects duplicate images per catalog entry and non-HTTP(S) source URLs.
  - Takedown deletes all files and records `taken_down_at`; model deletion also removes files.
- Added platform Filament resources:
  - `/platform/device-catalog` — draft/published/retired entries, aliases, key specs, source/verification, publish/retire/delete.
  - `/platform/catalog-images` — upload, kind, alt text, attribution, license, source URL, preview, takedown, delete.
- Added `DeviceCatalogEntryPolicy` and `CatalogImagePolicy` (platform-admin only).
- Added `/catalog-images/{image}/preview` with platform-admin authorization and `private, no-store`.
- Added `2026_11_11_000036_add_derivatives_to_catalog_images_table.php` for original/derivative metadata.
- Added `CatalogImageProcessorTest` (5 tests) and `CatalogPanelAccessTest` (4 tests), including a Livewire create flow.
- Updated `docs/device-catalog.md` and ADR-090.
- Created a synthetic demo entry/image in the preview DB only (not a production seed).

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter='CatalogImageProcessorTest\|CatalogPanelAccessTest'` | 9 tests, 50 assertions passed |
| `composer test` | 339 tests, 3100 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 112 tests passed |
| `npm run build` | Passed; counter release `sha256-53c1bbd...` |
| Preview panel check | `/platform/device-catalog` and `/platform/catalog-images` loaded; preview returned `image/webp` with `no-store, private` |

### Remaining

- F17-03 import command and read-only catalog API.
- F17-04 counter picker + IndexedDB v3 cache.
- F17-05 global repair knowledge base.
- Owner must supply the first 20–50 device list and photos/permissions.
- No public catalog API, counter picker, or real catalog data yet.
- Launch gates are unchanged.

### Next AI

Start F17-03. Add a versioned local JSON/CSV import (draft-only, idempotent, no remote fetch), validation, and a bounded read-only catalog endpoint for authenticated counter users. Keep free-text intake authoritative and do not add catalog data to bootstrap/public tracking.

## 2026-11-11 F17-03 Add catalog import and read-only API

### Worked on

Added a draft-only local bundle importer and a bounded catalog endpoint for authorized counter staff.

### Changed

- Added `catalog:import <path>` (`ImportDeviceCatalog` + `CatalogBundleImporter`):
  - Accepts a directory with `catalog.json`, a JSON file, or a CSV file.
  - Version 1 JSON with entries, aliases, key specs, source/verified date, and relative local image files.
  - Rejects remote image URLs/paths containing `..`, invalid types, missing sources, oversized/invalid images, duplicate slugs, and duplicate image digests.
  - Always creates/updates drafts; `--dry-run` validates only; `--update-drafts` updates existing drafts; published/retired entries are skipped.
  - CSV supports one optional image per row.
- Added `GET /api/counter/v1/catalog?q=&type=&limit=`:
  - Authenticated staff with at least one enabled shop/branch scope only.
  - Published entries only; bounded to 50; search across make/model/variant/aliases; type filter.
  - Returns key specs and the first active product image; board images are excluded.
- Added public product-image route `/catalog-images/{image}` (immutable cache); board images remain platform-admin previews.
- Added the `counter-catalog` rate limiter and config key.
- Added `CatalogImportCommandTest` and `CounterCatalogApiTest`.
- Updated device-catalog docs, technical design, testing docs, and ADR-090.

### Commands and results

| Command | Result |
|---|---|
| `php artisan test --filter='DeviceCatalogFoundationTest\|CatalogImageProcessorTest\|CatalogPanelAccessTest\|CatalogImportCommandTest\|CounterCatalogApiTest'` | 19 tests, 103 assertions passed |
| `composer test` | 347 tests, 3143 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 112 tests passed |
| `npm run build` | Passed; counter release `sha256-53c1bbd...` |

### Remaining

- F17-04 counter picker + additive IndexedDB v3 cache.
- F17-05 global repair knowledge base.
- Owner must supply the first 20–50 device list and photos/permissions.
- No production catalog seed data yet; demo data remains preview-only.
- Launch gates are unchanged.

### Next AI

Start F17-04. Add an optional searchable device picker above the existing intake fields, fetch the bounded catalog endpoint, cache text/specs in an additive IndexedDB v3 store, and keep free-text/offline fallback. Never include catalog data in bootstrap/public tracking or send `catalog_device_id => null` for old commands.

## 2026-11-11 F17-04 Add the counter catalog picker

### Worked on

Added the optional catalog picker to counter intake, an additive IndexedDB v3 cache, and the optional catalog link on new-device commands.

### Changed

- Counter API/client:
  - `CounterApi.catalog()` loads `GET /api/counter/v1/catalog?limit=50`.
  - Catalog types/image metadata added to `types.ts` and `api.ts`.
- Picker UI:
  - New optional search section above the device fields.
  - Local filtering over make/model/variant/spec text; product image preview; selected-device card; clear action.
  - Selecting prefills type/brand/model and the hidden catalog ID.
  - Manual edits to those fields clear the link; existing-device mode also clears it.
  - Free-text fallback remains for empty/error/offline catalogs.
- IndexedDB v3:
  - Additive `catalog` store; v2 stores/drafts/queued commands preserved.
  - 24-hour text/spec cache; no image blobs cached.
- Command compatibility:
  - Optional `catalog_device_id` accepted only for a new device and included only when selected.
  - `IntakeValidator` requires a published catalog entry; draft/retired IDs are rejected.
  - `CreateRepair` stores the optional device link; text snapshot remains authoritative.
  - Frozen v1 normalization/digest test (`a6d4ab47...`) proves old commands are unchanged.
- E2E seed now creates a synthetic published catalog entry/image; Chrome flow selects it at 360 px.
- Added `tests/js/catalog.test.ts`, `tests/Feature/CounterCatalogCommandTest.php`, picker tests in `startup.test.ts`, storage v3 cache test, and the E2E flow.
- Added `reports/browser/2026-11-11-f17-04-catalog-picker.md`; updated device-catalog, technical-design, testing, and ADR-090.

### Commands and results

| Command | Result |
|---|---|
| `composer test` | 350 tests, 3161 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 118 tests passed |
| `npm run test:e2e` | 19 passed, 1 skipped (gated bandwidth harness) |
| `npm run build` | Passed; counter JS 121.15 kB / 27.12 kB gzip; release `sha256-97d22f5...` |

### Remaining

- F17-05 global repair knowledge base (articles, faults, part numbers, private board media).
- F17-06 optional shop-private KB.
- F17-08 regression/bandwidth/accessibility gate for Phase 17.
- Real catalog data/photos still require owner input; E2E/preview data is synthetic.
- Launch gates are unchanged.

### Next AI

Start F17-05. Add global KB articles linked to catalog entries, common faults, part numbers, and private board media, with platform-admin curation and authorized staff reads. Keep board media private, keep KB out of public tracking/PWA cache, and defer shop-private KB to F17-06.

## 2026-11-14 - Simplify counter workflows and audit unfinished features

- Owner request: improve the site/system, simplify repeated workflows, inspect half-finished features, and read the original spec.
- Read PROJECT_BRIEF.md, phase/technical design, handoff, decisions, deferred scope, current source, and known errors. Original November 8 spec is referenced but absent from the checkout; no claim of direct original-spec review. Baseline clean `main` at `98e304f`.
- Completed returning-customer intake: explicit authorized name/full-phone search, customer selection for a new device, or previous-repair selection to reuse customer/device. Reused existing API/security boundaries; retained known-ID/offline draft compatibility. Results are transient, text-safe, and fenced against stale form/scope/input changes.
- Added the account's primary counter entry; simplified queue copy; fixed offline/auth labels and duplicate offline warning; improved desktop/mobile queue layout, focus, reduced-motion support, and the nested main landmark.
- Browser regression discovered install help covering Sync now and Discard controls. Moved installation guidance into normal document flow; both failure cases passed on full rerun.
- Added ADR-091, product-improvement audit, known-issues updates, browser report, test-database sequencing notes, and error evidence.
- Verified final state: PHP **350 tests / 3161 assertions**, Vitest **126 tests**, Chrome **20 passed / 1 gated bandwidth skip**, TypeScript, production build, full Pint (writable-temp override), and `git diff --check` passed. New returning-customer flow submits against the backend at 360 and 1280 px. Build CSS 6.02 kB gzip / JS 28.12 kB gzip; no network bandwidth benchmark claimed.
- Failed verification attempts: sandbox DB restriction; concurrent PHP/E2E shared-database interference; sandbox Pint temp/scan race. Discarded those results, ran browser then PHP sequentially, and verified full Pint afterward. See logs/errors.md.
- Remaining: original spec direct comparison; dedicated customer-device browser beyond previous repairs; F17 KB/approved production catalog content; real SMS, staging/monitoring/restore, physical install, and CI gates. No deployment, new dependencies, schema changes, or provider provisioning. Changes remain uncommitted for review.
- Next AI: read latest handoff and docs/product-improvement-audit.md, preserve this verified local work, and continue the owner's highest-priority remaining workflow or launch gate. Never run PHP/E2E against the shared test database concurrently.

## 2026-11-14 - Production readiness, recovery and security hardening

- Owner asked for substantial improvement judged against official production use. Assessed the actual core implementation and launch gates; decision remains **not approved for production**.
- Added private `ops:preflight` (safe config/migration/runtime-role/RLS checks), `ops:health` (scheduler/worker/queue/SMS/storage/backup counts/timing with failure exits and forced test-alert mode), and bounded unique `ops:heartbeat` worker probes. No public operational endpoint, new dependencies or schema migration.
- Added SMS delivery recovery pause at sweep/job-before-claim/reconciler/Hubtel boundaries. Intents and attempts survive pause; documented stop/cache/restart and provider reconciliation requirements.
- Reproduced controlled request-derived password-reset origin issue; fixed reset/tracking origin validation and exact production trusted hosts. Added HTTP boundary and reset-link tests. Tests do not claim deployed exploitation.
- Found old destructive reset wrappers accepted unsafe targets before seeder checks/cleanup; added shared early exact-local-target/URL guards and side-effect-free shell tests. Publish config cache now strips inherited migration credentials/connection overrides; process-boundary shell test included in composer test.
- Preflight found existing development migration 000036 pending. Inspected/applied it using migrator, refreshed runtime grants; final dev preflight passes migrations/runtime/RLS. Kept development settings visibly non-production.
- Added operations/backup runbooks, readiness decision/gates, ADR-092/093/094, report, testing/deployment docs and current handoff/AGENTS updates. No external notifications, paid provisioning or production deployment.
- Local restore: operator custom archive into random isolated DB plus copied objects; restricted runtime verified two-tenant isolation, latest repair/event consistency, token ciphertext/digests, encrypted pending SMS, logo/catalog objects and matching aggregate inventory. Wrong key/missing objects rejected; connection target checked. Final run **3 seconds** on tiny synthetic data; original local key retained. Temporary resources removed and test DB reset. Does not replace live host/PITR/key-escrow/UI proof.
- Actual queued heartbeat: absent worker signal before consumption, healthy after one real database worker job; delivery remained disabled. Host-supervisor alert routing remains unverified externally.
- Verification: **364 PHP / 3237 assertions**, **126 Vitest**, **20 Chrome / 1 gated bandwidth skip**, TypeScript/build/full Pint, Composer validate, guard/cache-env shell tests and shell syntax, diff whitespace. Composer/npm audits returned zero reported advisories/vulnerabilities. PHP/browser suites and restore ran sequentially.
- Remaining: approved hosting/role proof, live monitoring/operator alert, real SMS/mail, production backup/restore/key escrow, physical devices, policy/training/CI and owner sign-off. F17 KB/real catalog content remains optional unfinished scope. Original spec remains absent; brief/design used.
- Next AI: preserve uncommitted work, read latest handoff and docs/production-readiness.md, then execute approved staging/launch gates. Do not equate automated checks with official readiness.

## 2026-11-14 - Precision workshop visual redesign

- Owner requested a major visual redesign. Implemented a coherent forest/ivory/lime identity across the public entry, sign-in/account/invitation layouts, counter queue/intake/detail, guest tracking/shop entry, and shop/platform management.
- Added shared CSS tokens, local SVG wordmark/icons and CSS device artwork; responsive desktop rail; semantic device/status rows; actual bounded working-set counts; large headings and numbered intake. Ready count excludes unconfirmed local Ready intent; pending badges retain amber styling. No fake production data or business metrics, remote fonts, new dependencies, API/schema/IndexedDB changes.
- Added separate Filament theme, local avatars, and useful dashboard cards linking existing authorized workflows. Panel theme remains outside the two-asset counter release. Updated PWA browser theme color to match.
- Visual review found a stale branch-sync feedback race and external avatar requests. Fixed scope/version feedback fencing with delayed retry/auth tests and replaced avatar service with escaped local SVG; see logs/errors.md. Custom screen styles were moved after Tailwind utilities after screenshot inspection exposed layer conflicts; see experiments.
- Captured/reviewed 17 views at 360 and 1440 px, with overflow checks and same-origin request verification. Synthetic records exist only in guarded test fixtures; screenshots in /tmp/repair-smart-design. Source capture helpers are tests/e2e/capture-design.mjs and visual-fixtures.php. Preview server stopped; E2E cleanup reset test DB.
- Verification: PHP **365 tests / 3244 assertions**, frontend **129**, Chrome **20 passed / 1 gated bandwidth skip**, typecheck/build, full Pint and diff whitespace passed. Chrome covers keyboard/contrast/200% zoom, intake/status/guest sharing, catalog, branch denial, offline/reload/discard/recovery and user-approved multi-tab updates. Final ready-metric/pending-style adjustment was separately typechecked/unit-tested/built after the browser run; all pictured non-pending states are unchanged.
- Final counter build: CSS 37.91 kB / 8.91 kB gzip, JS 125.02 kB / 29.46 kB gzip, release sha256-940b14e2edd957231201c5993ed7e199063ef46f6c4bb41766d959e532d169df. Management CSS 73.08 kB gzip is separate. Build sizes only, not a new bandwidth benchmark.
- Decisions/evidence: ADR-095, reports/browser/2026-11-14-visual-redesign.md. Existing hardening work and all redesign changes remain local/uncommitted. Live production gates unchanged.
- Next AI: preserve the working tree, review screenshots/report for any owner feedback, and continue approved staging/launch work from docs/production-readiness.md. Do not seed visual data in the development/production database.

## 2026-11-16 - External link for owner testing

- Owner requested an accessible test link. Built-in cloud preview tools were unavailable; used the cloud environment/runtime guidance and the documented Cloudflare Quick Tunnel mechanism.
- Downloaded official cloudflared 2026.11.0 and verified its release SHA-256. Started temporary HTTPS tunnel to a loopback-only PHP origin. No paid hosting/account provisioned.
- Created separate repair_smart_preview by cloning freshly seeded synthetic test fixtures, plus visual-review repairs. Preview account passwords are private in /tmp/repair-smart-preview-access.json; no passwords committed. Repository .env unchanged. SMS off, mail array, staging/debug false, secure dedicated cookie/cache prefix. Kept server/tunnel running for the user.
- Verified actual external homepage, sign-in, branch counter, CSRF-protected saved intake, guest tracking with canonical external URL, and owner dashboard in Chrome. No mocked application behavior.
- URL, runtime sessions and limitations recorded in docs/preview-testing.md and current handoff. Regular test resets will not wipe preview DB.
- Next AI: preserve preview DB/user trial data while owner tests. Check that the two preview processes still run before reusing the URL; Quick Tunnel address/lifetime is temporary. Real launch gates unchanged.

## 2026-11-16 - Usable phone and laptop catalog; sourcing assessment

- Owner requested a device catalog, selected phones/laptops and suggested scraping spec sites. Added a versioned 20-family OEM-sourced bundle (12 phones / 8 laptops) with aliases, source URLs and review dates. No photos, reviews, downloads of manuals/boards, fictitious configurations or automatic production seed. Model facts are reference data, distinct from preview synthetic customer repairs.
- Fixed unnecessary image-gated publication and source-review bypass through direct create/edit status fields. Published model saves now require source/date; table confirmation records review time. Imports remain drafts and preserve published/retired entries. Existing image licensing, private media and takedown remain tested.
- Added staff API aliases and word-by-word local matching, full model-label wrapping, capped scrolling, device icons and Refresh list. Refresh bypasses the 24h cache while retaining customer/form text and pending work; failures keep saved data. No migration, IndexedDB version change, dependency or queued-v1 digest change.
- Loaded/reviewed the 20 records only in repair_smart_preview; retired only the exact synthetic catalog fixture. No customer/repair trial data reset. Recovered the temporary HTTPS preview after tunnel termination; current runtime/URL are in docs/preview-testing.md.
- Checked bulk-source primary references; Open Icecat JSON/XML/CSV is a candidate subject to account/coverage/attribution/entitlement verification, not a connected integration. No permissive GSMArena bulk API established; DeviceSpecifications/Notebookcheck copying restrictions recorded. Updated ADR-096, catalog docs, phased progress and browser report.
- Verification: focused catalog **26 PHP / 156 assertions**; full **369 PHP / 3279 assertions**; **130 frontend tests**, strict TypeScript/build/Pint/whitespace; Chrome **20 passed / 1 opt-in bandwidth skip**. PHP and E2E used the isolated test DB sequentially; a temporary port-8011 config preserved preview 8010. External real-backend check verified 20 records, phone/laptop prefills, aliases/offline search, refresh preserving draft and 360/1440px layout. Final wrapping change was separately rebuilt/unit checked and visually reviewed after full Chrome.
- Failed setup/verification attempts and recovery are retained in logs/experiments.md. Production/SMS/mail/hosting/physical-device gates remain unchanged. The bulk feed, exact pilot model coverage, optional photos and repair KB remain open.
- Next AI: preserve this large uncommitted working tree and preview trial records; use the current preview metadata instead of expired addresses. Review actual pilot coverage, then add a permissioned bulk feed with server-side bounded search/pagination before exceeding 50 published records.

## 2026-11-16 - Owner phone-brand focus and full-catalog search

- Owner prioritized Samsung, Infinix, TECNO, itel and iPhone, with all obtainable models if possible. Built a reproducible local converter and a reviewed 1,103-entry bundle: 449 Samsung / 173 Infinix / 248 TECNO / 167 itel / 55 iPhone; preserves eight laptops and three Google phones. Identifier facts come from the public Google Play CSV and Apple identification page; provenance hashes/exclusions are versioned. Full specs/photos and complete historical/regional coverage are not claimed.
- Preview received 1,085 new drafts, explicit reviewed publication and source-linked identifier enrichment for nine existing phones. A category audit retired one TV and one tablet and removed mixed tablet identifiers. No customer/repair snapshots/trial records were reset, no third-party images/prose or paid account used, no automatic production seed/feed.
- Completed bounded online word/model-code search, exact total/has_more, stable pages, broad default make distribution and explicit brand/Laptops/Enter/previous/next UI. The latest page alone is cached. Selected device, hidden link and form persist while browsing; selection forces New device and autosaves. Browser connectivity provides a hint with manual retry; actual search failure retains saved data. Queued v1/IndexedDB/API version compatibility stays intact.
- Verification: full PHP 371 / 6606 on current logic; final corrected-data catalog 28 / 3492; Python converter 3; frontend 132, strict TypeScript/build/Pint/whitespace; full Chrome 21 passed / 1 bandwidth skip, plus final catalog rerun and actual external real-backend checks at 360/1440px including offline failure recovery. See reports/browser/2026-11-16-phone-focus-catalog.md for exact sequencing and limits.
- Current preview metadata remains /tmp/repair-smart-preview-processes.json. Detached app/tunnel stayed alive across E2E cleanup. Same private preview credentials; SMS disabled/mail array. Dataset and all preceding redesign/hardening remain uncommitted; preserve the dirty tree.
- Decisions/docs: ADR-097, database/catalog/phone-focus/README.md, docs/catalog-sources.md, device-catalog.md, technical design/testing/phased progress and current handoff. Launch gates remain unchanged.
- Next: owner tests brand coverage, selection and code search. Curate missing/misclassified identifiers and only add licensed/verified specifications/photos; keep the reference optional and production readiness separate.

## 2026-11-16 - Guided intake, distinct return visits and private device access

- Reviewed the original brief/current implementation and owner feedback; tracking scope is explicitly repair status/history only. Reconciled the owner's optional PIN/pattern/password request with the old passcode exclusion through ADR-098 and the brief/security/launch boundary docs. No IMEI/serial/location capture.
- Replaced all-at-once intake with five Previous/Next panels, per-step validation/focus, device catalog subview and retained values. Fixed the existing saved-but-never-restored draft behavior; normal fields/step restore with scope/dirty guards. Check existing repair is separate from returning-customer intake and opens existing status/history without creating a job. Staff detail includes the latest 50 status events; public projections remain minimal.
- Added migration 000037 and encrypted/hidden repair-specific unlock storage with forced RLS, explicit authorized save/reveal/clear, customer agreement, PIN leading zeros/password whitespace, expiry/purge and collection deletion. Capture supports dragging, individual pointer selections and keyboard dots. Values stay out of queued v1 commands/drafts/public tracking/SMS/audit/diagnostics; capture is online-only and optional request failure preserves accepted repairs. Transient values defer app activation and prompt before unload. Migration/grants applied to dev/preview/test without resetting preview trials.
- Measured/fixed home/login/counter shell overflow and inherited form alignment. Final external 18 samples at 360×800 and 1366×768 fit page and normal panel bounds, including selected patterns; no JS errors, Offline ready. Smaller screens/long content/zoom retain scroll access. Strengthened 200% zoom interaction and fixed clipping; skipped idle empty issue redraws that stole keyboard focus.
- WebKit connected reload testing exposed anonymous session cookies from the public manifest. Safe synthetic diagnostics traced it; public shell/manifest/worker/release GET/HEAD now use a stateless request-ID route file (ADR-099). API auth/CSRF/Origin/scope remain. Rejected worker credentials/cache rewrites are retained in experiments; no worker protocol change shipped.
- Final verification: **376 PHP / 6676 assertions**, **137 frontend**, strict TypeScript/build/full Pint, **25 Chrome / 1 opt-in bandwidth skip**, **5 WebKit** (including three connected draft reloads before save/reveal). Final focus guard followed the WebKit run and has deterministic unit/full Chrome coverage. PHP/E2E stayed sequential on guarded repair_smart_test; port 8011 preserved owner preview 8010. Build sha256-7194a5ea016dbb192989934990796c1a9e4e36900e3fbc3ea416318f983d7080, CSS 10.27 / JS 35.31 kB gzip, 186476 raw bytes; build sizes only.
- Current test link/credentials/processes remain in docs/preview-testing.md and private /tmp metadata. Preview trial records/catalog/passwords preserved; no outbound SMS/mail or paid resources. All changes, including prior catalog/redesign/hardening, remain uncommitted.
- Remaining: physical Android/iOS touch/keyboard/install and real SMS/hosting/mail/monitoring/backup/CI/operator gates, plus optional richer catalog specs/photos/KB. Next AI: preserve preview/pending work, review owner workflow feedback, follow ADR-098/099 and production-readiness.md. Evidence: reports/browser/2026-11-16-guided-intake-and-return-visits.md.
- Final external HTTPS probe confirmed the shell/manifest/worker/release all 200 and no Set-Cookie; remote release matches the final build. Whitespace check passes. Preview remains available for owner testing.
## 2026-11-17 - Technician handoff, no-printer fallback and manufacturer codes

- Owner requested an attached device label, technician reference lookup/details, direct device search, actual manufacturer codes and mobile usability, selecting small/thermal printing and asking about no printer. Implemented ADR-100 as a narrow amendment; customer claim codes/accounts/slips and technician assignment/notes remain deferred.
- Added Technician membership/invitation with enabled branch grants, focused reference entry, repair/status/history and explicit existing agreed-unlock reveal. Server denies intake/customer-directory/contact access, tracking sharing, unlock edits/deletes and panels. Revocation/other-branch access fails closed. Staff invitations cannot demote an existing owner. Persisted sessions recognize all three roles; technician cold offline reopen keeps its saved queue and restrictions.
- Saved repair detail now offers reference copy and authenticated native-print labels in 58/80 mm thermal, 50×30 mm and A4 formats. Labels exclude customer contacts/fault/condition/unlock/tracking URLs. Manual-copy fallback and handwritten reference+branch support shops without printers. Small-paper overflow refuses printing with guidance; A4 grows for long data. No new bearer-token/QR/driver system or printing-success claim.
- Direct Device-step search shows model codes and records an optional 64-character code in ordinary drafts/new-device commands/device snapshots/detail/labels. Exact code/single-code selection can prefill; multi-code families require a choice. Empty/absent codes preserve frozen v1 digests, existing snapshots and IndexedDB v3. Added reviewed Camon 17 CG6/CG6j facts/provenance only; CJ6 is unverified. Preview remains 1,103 published entries.
- Browser/live review caught ordinary selected-device/picker overflow and a slow-network early-search drop. Scoped spacing/flex results preserve navigation/touch targets; request-version fencing keeps the latest explicit search/results/cache. New deferred/unit and held-real-response browser regressions cover the race. A WebKit page.route/service-worker interception limitation was isolated to the network/print test per official docs, with normal offline/PWA tests and actual review keeping workers enabled. Failed attempts are retained in errors/experiments.
- Verified full **380 PHP / 6789 assertions**, **143 frontend**, **4 Python converter**, strict TypeScript/build/full Pint/whitespace; full **27 Chrome passed / 1 opt-in bandwidth skip**, final focused **2 Chrome**, final **7 WebKit** including handoff, guided intake/reload and offline reopen. PHP and E2E were sequential on repair_smart_test; 8011 kept preview 8010 running. Four PDFs are one page within 0.4 mm of nominal and exclude private/control text. External Chrome/WebKit captured 20 actual-backend layouts at 360×800 and 1366×768 with no horizontal overflow/JS errors/external assets; owner invitation role selector also verified without submitting.
- Release **sha256-25c56e9399a66c6889b7a3d00759f8161241c38b836391c36053959c41c5fe9c**, two assets / **197183 raw bytes**, CSS **10.62 kB gzip**, JS **37.37 kB gzip**. Print/public enhancement assets stay outside counter precache. Sizes are build output, not a new bandwidth benchmark.
- Applied migrations 000038/000039 and refreshed runtime grants in development/preview/test. Preview repair/password/status records were not reset; only a restricted technician account/directory grant and reviewed catalog codes were added. Read-only external review submitted no repair/status/password/invitation mutation. Existing user-approved PWA updates/pending writes remain intact. All current/prior work remains uncommitted on main baseline 98e304f.
- Next: owner tests the updated preview, including alpha.technician@example.test with existing preview password (private file only), device tags and actual printer/label stock. Preserve preview/trial data and dirty work. Physical handsets/printing and original staging/SMS/mail/monitoring/backup/key custody/CI/operator gates remain open. See docs/technician-handoff.md, preview-testing.md, browser report and latest handoff.
## 2026-11-18 - Compact sign-in, installed navigation and mobile adaptation

- Owner reported excessive logo/form spacing, browser-style chrome when signing in from the installed app and general mobile usability; confirmed Android Chrome. Reviewed brief/current architecture, inspected actual views/manifest/worker and official platform docs, and recorded ADR-101 before changing navigation scope.
- Measured old phone heading gaps of 152–210px below the logo; replaced independent auto-centering with a top-aligned group. All ten final non-desktop Chrome/WebKit samples measure a 28px gap. Shared auth inputs are 16px with useful email/Enter hints, comfortable targets and no automatic initial keyboard; errors/short windows retain natural scroll.
- Manifest navigation now covers same-origin `/`, with existing id/start `/counter` and manifest URL unchanged. Shared head metadata covers home/auth/account/counter and the stateless manifest revalidates. Worker scope/cache allowlist remain `/counter`; no private page caching or API/IndexedDB/command change. Exact `/counter` return hint sends counter sign-in directly back; arbitrary URLs/arrays cannot change redirects. Normal account/admin/invitation behavior remains tested.
- Added a native mobile navigation disclosure for account/authorized management, Escape/focus behavior, immediate secret-free draft flush and detached-event guard. Improved queue grouping/density, input/select readability, touch targets, safe-area padding, landscape/reduced-height and magnification. Full testing caught an oversized zoom header intercepting intake; wrapping and container-bounded menu geometry fix it without disabling zoom/force-clicking. Failures and experiments are retained.
- Verification: focused auth/manifest/worker 18 PHP / 181; full **382 PHP / 6812 assertions**, **144 frontend**, strict TypeScript/build/full Pint; full **29 Chrome passed / 1 existing opt-in bandwidth skip**, **9 WebKit passed**. Final focused **3 Chrome / 2 WebKit** cover last menu containment/detached-event refinements. PHP/E2E ran sequentially on guarded repair_smart_test with servers at 8011, preserving preview 8010. No npm lint script exists.
- Actual external preview: **44 final layouts** across Pixel 7/Chrome and iPhone 13/WebKit emulation, 360px phone, tablet, desktop, landscape, reduced-height and 200% menu; zero horizontal overflow/JS errors/third-party asset origins. Verified actual catalog/model-code/intake/account/owner surfaces without repair/status/password/invitation mutations. Installed headed desktop Chrome 156.0.8078.47 fixture stayed standalone through counter → sign-in → counter → account, then was uninstalled/closed. Physical Android behavior is not inferred from that fixture.
- Final release **sha256-ede30af5744791b3b662fc372e042f8f9b3a4fed989d7796dcd5ba99707ae597**, two assets / **200844 raw bytes**, CSS **11.13 kB gzip**, JS **37.61 kB gzip**. Build sizes, not a fresh bandwidth benchmark. No dependency/database migration, preview reset, credential rotation, paid resource or production deployment. Existing SMS-off preview URL and accounts preserved; all changes remain uncommitted on main baseline 98e304f.
- Next: owner accepts the counter asset update and checks Android Chrome's installed-app definition if the old browser bar persists (instructions in docs/preview-testing.md). Sync pending work first and do not clear site data. Confirm physical keyboard/notch/install behavior; preserve original staging/SMS/operations/CI/policy/operator gates. See the 2026-11-18 report/current handoff for exact stopping point.

## 2026-11-21 - Quote, payment, collection and AI-message planning

- Reviewed the launch brief, project memory, current repair/status/role/SMS implementation and deferred scope. The owner confirmed collection means pickup plus unpaid balances, and manual cash/Mobile Money recording first. No application implementation was requested for this planning task.
- Added docs/quotes-payments-and-collection-plan.md with counter/customer flows, exact-revision approval, final billing, append-only payments/refunds/reversals, trustworthy reporting definitions, explicit handover, offline compatibility, privacy/roles, message outbox and optional AI paraphrasing. Includes worked examples, alternatives/pros/cons, prioritized extras and proposed F18-01–07 acceptance gates.
- Important findings: a collection wizard must not leave the existing generic/technician/old-client `collected` action as a bypass; collected debts cannot be derived from the capped active repair feed. A proposed price increase does not replace accepted scope, unconfirmed MoMo is not received cash, and deposits/cash receipts are not profit. AI gets selected customer-facing text, not credentials/contacts/full repair records, and has no authority to change facts or send.
- Linked the proposal from future optimization/phased planning, recorded ADR-102 and updated the latest handoff. Current launch scope, prior runtime verification and all external/physical/provider/policy gates remain unchanged. No code, migration, preview data/process, credentials, outbound messages, paid account or dependency changes.
- Verification: 8 local plan links/anchors, consistent F18-01–07 IDs and unique ADR-102 passed; checked 7 balance cases plus quote-change/deposit/date arithmetic; repository `git diff --check` passed. These validate documentation, not finance implementation. No application tests/build/browser runs this documentation-only session. Last runtime checks remain in the 2026-11-18 entry.
- Next: owner feedback on the plan; if implementation is requested, begin F18-01 policy/invariant/compatibility design before enabling branch finance. All proposed F18 tasks remain not started. Preserve the dirty main worktree and existing preview.

## 2026-11-21 - Top install action, redesigned guide and live customer test

- Confirmed the existing HTTPS preview is reachable. Customer status/history links work without customer login; quotes, payments, AI and customer accounts remain planned, with preview SMS off. Retrieved an existing link through authorized staff detail and opened it in a separate guest session (HTTP 200 / public timeline); no new repair or outbound message.
- Moved installation from the bottom strip into home/auth/counter headers, including intake/return/technician screens. Added shared branded native modal and device-specific Android/iPhone/computer instructions, deferred one-use native prompt, busy fencing, fallback/focus handling, standalone/installed hiding and delegated controls that survive header replacement. Public guest tracking does not promote the staff app. Kept sign-in compact and bounded mobile header controls.
- Added ADR-103, browser evidence, baseline/technical/phase/preview notes and handoff. No new dependencies, DB/IndexedDB migrations, API/manifest identity/worker rules or pending-write changes. Fixed initial zoom/wizard layout regressions without weakening existing assertions; corrected two browser-harness assumptions separately.
- Verification: 149 Vitest (11 install), 15 PHP auth/shell / 147 assertions, final strict TypeScript, build, changed-PHP Pint and diff checks. Full Chrome 30 passed / existing opt-in bandwidth skip; WebKit nine existing cases passed and the corrected install scenario passed separately; final targeted 1 Chrome / 1 WebKit. No npm lint script exists. Full PHP was not rerun; its previous checkpoint remains in the 2026-11-18 entry.
- Actual preview QA: 48 captures / 32 state measurements, both engines at 360×640, 390×844, 844×390 and 1440×900; no horizontal overflow or JS errors. Install action y=20–49px versus ~795px before. Unsaved intake text survived guide use; separate simulated standalone fixtures hid the action. Physical Android/iOS install/keyboard/printer and real SMS/production gates remain open.
- Final build: sha256-184f060ffec85caab96253915e510f48568d946957fae8a39c821c4e077b3fb5, 3 assets / 207695 raw bytes. Build sizes are not a bandwidth benchmark. E2E used the existing migrated test schema with guarded data-only reset after the standard wrapper refused missing migration credentials; see experiments/report. Preview repairs, passwords, catalog and original processes were preserved; no paid resource or production deployment.
- Next: owner tests the new headers/guide and customer tracking link. Existing installed users accept the offered counter update. Preserve all pending work and the dirty main tree. Continue real handset/provider/operations acceptance independently; start F18 only on an implementation request.

## 2026-11-21 - Customer quotes, payments and tracking-link scroll repair

- Implemented the requested finance preview. Repair detail publishes numbered quotes, records phone/in-person decisions, accepts confirmed cash and Mobile Money, and lets owners reverse mistakes. Queue cards total payments received and approved outstanding balances over the selected branch. Pending increases preserve the previously approved balance.
- Rebuilt the customer page around the device, current status, quote, payment position and timeline. Dedicated quote links permit customer approval or decline. Legacy status links now show make/model and retain limited access. Repair detail shortcuts lead to Quotes and payments and Customer link. Link actions keep the existing scroll container and restore control focus.
- Quote SMS preview, copy, open customer page and test-send are wired to actual records. Suppressed test attempts leave delivery disabled. Re-enabling the provider permits an explicit send with opted-in recipient and recorded confirmation. No real SMS was sent.
- Applied additive migration 000040 to local, test and preview PostgreSQL using the existing migrator role. Added a synthetic Finance Demo branch and a documented Samsung Galaxy A15 repair using the preview UI. Existing preview shops, repairs and accounts were preserved.
- Verified 19 focused PHP tests with 206 assertions, including provider-enabled queuing with a fake bus, exact revision, retry, reversal and capability revocation. Full PHP run passed 376/383. Seven role-dependent tests could not complete under the available migration configuration. TypeScript, 149 Vitest tests, Pint and build passed. Focused browser regression passed four Chrome and two WebKit scenarios. The live 360px browser walkthrough recorded an approved GHS 500 quote, GHS 200 payment and a pending GHS 650 revision. Link generation retained scroll at 1995px on the first live walkthrough and 1439px on the final build. Customer pages fit at 360px and 1366px. Final quote scenario reruns passed in Chrome and WebKit after adding the detail shortcuts.
- Next work remains final invoices, refunds, separate handover policy, AI and live provider verification. Quote and payment actions require connection. See ADR-104, technical design and the latest handoff.

## 2026-11-21 - Compact job detail, quote feedback and account switch

- Replaced the long job page with Overview, Quote, Payments, Device & notes and History. The status and tracking actions are on Overview, and switching or refreshing a section keeps the current repair anchored. On the live 360×800 Finance Demo overview the scroll container had zero excess height. The same demo previously needed about 1439px of scroll to generate a link.
- Customer decisions support an optional note. The selected branch queue shows recent quote responses. An open repair refreshes on focus, reconnect and a 15-second visible-tab interval. Foreground writes supersede a pending read so a refresh cannot consume a Publish click. Edited entries survive passive updates. Collected repairs show closed quote actions and stale SMS is suppressed.
- Job detail now offers Retry when its first load fails. Finance read/write failures distinguish stale figures, unauthorized access, reconnect and throttling. SMS feedback distinguishes sending, retry, decline/closed suppression and contact changes. A failed sign-out shows a retry message. A 419 refreshes CSRF once before retrying the logout.
- Reproduced the live cross-role sign-in 403 from a saved /platform destination and fixed it with a panel and tenant check after sign-in. Preview staff sign-in returns to an allowed account page. Direct unauthorized platform access still returns 403 with recovery links.
- Added migration 000041 to local, test and preview databases, preserving prior records. The preview stayed on its existing address. Verified the preview mobile and desktop layouts, failed repair-load retry, and platform-to-shop-owner account switch and failed sign-out retry. Verified 34 focused PHP / 306 assertions, typecheck, Pint and build. Final verification passed 149 frontend tests, the focused quote plus two technician Chrome scenarios, and four focused WebKit scenarios. Both browser engines verified the customer decline/note without manual refresh. The full Chrome run was interrupted after 26 passed and one opt-in skip. See current handoff.

## 2026-11-21 - Collected repairs kept as a record; list-first phone queue (ADR-106)

- Worked on: owner report that a device moved to Collected disappeared with no record, plus general counter UX.
- Root cause: CounterFeed filtered collected repairs from bootstrap and ChangeRepairStatus emitted a `removal`, deleting the local summary.
- Changed: ChangeRepairStatus now emits `upsert`; bootstrap adds up to 30 recent collected repairs; queue gets Active/Collected/All tabs with counts, muted collected rows, context-specific empty states and a hint to Check existing repair; detail shows a handed-over note and hides the empty action text; collecting switches the queue to the Collected tab; on phones the list precedes summaries/payment totals, search placeholder shortened, helper line hidden.
- Verified: 385 PHP / 6,881 assertions (including updated `CounterBootstrapDeltaTest`), 163 Vitest / 14 files, 32 Chrome Playwright E2E (including `tests/e2e/collected-history.spec.ts`, 1 opt-in bandwidth skip), strict TypeScript, Pint, `git diff --check`, and production build (`sha256-1c1f8b1cbd354fa7b3556572946e01730fffc7033efb5db9041b64093b9ccd6c`, 3 assets, 258,059 bytes).
- Not done: no undo/reopen of a mistaken Collected (terminal by design); older-than-30 collected only via Check existing repair; no preview data reset.
- Next: owner decision on reopen/undo and a full history report.

## 2026-11-22 - BMS Africa (mNotify API v2.0) SMS integration (ADR-107)

- Worked on: owner subscribed to BMS Africa (`https://bms.africa/pricing`) and requested integrating BMS Africa into the SMS delivery path.
- Verified official API: downloaded and inspected `https://developer.bms.africa/openapi15.yaml` (BMS API v2.0). Quick SMS uses `POST https://api.mnotify.com/api/sms/quick?key=YOUR_API_KEY` with JSON `{recipient: ["233..."], sender: "...", message: "...", is_schedule: false, schedule_date: ""}` (omitting `sms_type: "otp"` to avoid extra wallet charges and OTP-sender restrictions) and returns `status: "success"`, `code: "2000"`, and campaign ID `summary._id`. Delivery reports use `GET https://api.mnotify.com/api/campaign/{id}?key=YOUR_API_KEY`.
- Changed: added `App\Sms\BmsSmsProvider` and shop-name sender derivation (`SmsMessage::formatSenderId()`, passed by `ProcessSmsOutboxMessage` from `$payload['shop_name']`, plus `/api/senderid/register` registration); configured `services.sms_provider` (`bms` default) and `services.bms.sms` in `config/services.php` and `.env.example`; updated `AppServiceProvider` to bind `BmsSmsProvider` when `BMS_SMS_API_KEY` is set (no global `BMS_SMS_SENDER_ID` required); updated `SensitiveDataRedactor` to scrub `?key=` / `&key=` query parameters; updated `ProductionPreflight` (`ops:preflight`) to accept valid BMS Africa configuration; fixed `TenantContext::run` to reset `$this->shopId = null` inside the transaction callback's inner `finally` block before `COMMIT` so `afterCommit()` jobs (`ProcessSmsOutboxMessage` from `QuoteMessages::request()`) open a fresh tenant transaction with `app.shop_id` set. Registered `ProFix Tech`, `AlphaRepair`, and `BetaRepairs` sender IDs on the owner's BMS Africa account and wired the live preview environment via `/home/ubuntu/.config/repair-smart/bms-sms.env` (`0600`).
- Verified: 95 SMS/Operations tests / 590 assertions (including 11 tests in `tests/Feature/BmsSmsProviderTest.php` covering shop-name sender IDs, sender registration, intake, quote, ready-for-collection, and delivery reconciliation), Pint, and `git diff --check` all passed.
- Next: owner adds `BMS_SMS_API_KEY` (from `https://app.bms.africa/settings/developer`) and approved `BMS_SMS_SENDER_ID` to `.env` (or provides them) to send a live handset test message (F09-08).

## 2026-11-23 - Private GitHub checkpoint

- Collected the working changes, including the recent collected-repair and BMS SMS updates, in implementation commit `45722a1`. GitHub reported the existing repository as private.
- Reviewed the staged files for secrets and local artifacts without printing credential values. Ran the production build, 163 frontend tests, 84 focused PHP tests with 823 assertions, full Pint, Composer validation and the deployment guard shell checks.
- Updated the handoff with the source commit and verification. Existing preview records and production gates still apply.

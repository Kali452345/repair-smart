# Repair Smart Handoff

## Current phase

**Phase 00 is complete and the gate is closed.** F00-01 through F00-06 are complete. The next task is **F01-01 Scaffold Laravel safely** in Phase 01.

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and task F01-01 in the [phased plan](../docs/phased-implementation-plan.md#f01-01-scaffold-laravel-safely).
2. Read [Verification and release ownership](../docs/verification-and-release.md), [Toolchain baseline](../docs/toolchain.md), and [Local development](../docs/local-development.md).
3. F01-01 generates the official Laravel 13 skeleton into a temporary directory first. Review its tree, then merge application files into this repository without overwriting the starter docs, logs, Git history, or ignore rules.
4. Keep the Phase 00 evidence intact. Do not rewrite history or discard the planning documents.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- F00-06 checkpoint: `363ed45` (`Freeze F00-06 verification and release ownership`)
- F00-05 checkpoint: `995c213` (`Define F00-05 staging fixtures and external inputs`)
- F00-04 checkpoint: `e1fcdf7` (`Confirm F00-04 launch boundaries and pilot defaults`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: clean after the F00-06 checkpoint and this handoff follow-up. No application files exist yet.

## Last verification

F00-06 verification and release ownership completed on 2026-11-10:

- Added the ownership record, command registry, phase-gate evidence format, release approval, rollback responsibilities, and external-blocker summary.
- Added browser, bandwidth, and recovery report templates under `reports/`.
- Added `logs/pilot-feedback.md` for pilot triage.
- Confirmed local prerequisites still pass after the server restart: PHP 8.4.27, Composer 2.11.2, Node 24.22.2/npm 11.19.1, and PostgreSQL 18.6 online.
- Local database `repair_smart_local` still accepts a `psql` connection.
- Local Markdown links and anchors resolve; `git diff --check` passes.

## Phase 00 gate

| Gate item | Status |
|---|---|
| Repository and planning baseline | Complete |
| Toolchain pin and sources | Complete |
| Local prerequisites installed and verified | Complete |
| Launch boundaries and defaults | Complete |
| Fixture identities and external inputs | Complete |
| Verification and release ownership | Complete |
| Version baseline | Ready; application lockfiles are F01-02 |
| Fixture matrix | Ready |
| Concrete local blockers | None |

The Phase 00 gate is closed. Staging and launch external inputs remain pending and tracked; they do not block F01-01.

## Verification and release ownership

- Version pins: `docs/toolchain.md`, with exact PHP and npm dependency sets enforced by `composer.lock` and `package-lock.json` at F01-02.
- Commands: CMD-01 through CMD-18 in [docs/verification-and-release.md](../docs/verification-and-release.md).
- Phase evidence: `logs/progress.md`; failures and fixes in `logs/errors.md`.
- Detailed evidence: `reports/browser/`, `reports/bandwidth/`, and `reports/recovery/`.
- Pilot feedback: `logs/pilot-feedback.md`.
- Project owner: production approval, data-loss decisions, pilot acceptance.
- Implementation owner: implementation, tests, evidence, fixes.
- Platform operator: provisioning, deployment, monitoring, restore execution.
- Rollback owner: project owner authorizes; platform operator executes.
- Named operational contacts must be recorded in `docs/external-inputs.md` before production.

## External inputs that can block staging or launch

The status and evidence live in [docs/external-inputs.md](../docs/external-inputs.md).

Staging blockers:

- Staging domain, DNS, TLS, and hosting.
- Transactional email provider and credentials.
- SMS provider account, credentials, approved sender, and approved test handset.
- Synthetic staging users and access ownership.

Launch blockers:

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

## Fixture inventory

- Shops: Alpha Repairs (`alpha-repairs`) and Beta Repairs (`beta-repairs`).
- Alpha branches: Alpha Main (`alpha-main`) and Alpha Annex (`alpha-annex`), both active.
- Beta branch: Beta Main (`beta-main`).
- Users: Platform Admin, Alpha Owner, Beta Owner, Alpha Main Desk, Multi-Shop Desk, and Disabled Alpha Desk.
- Customers and repairs: synthetic Alpha Main, Alpha Annex, and Beta Main records.
- Coverage: success, branch denial, tenant denial, multi-shop switching, disabled membership, cross-shop references, public-token isolation, logo isolation, invitations, SMS suppression, and offline scope.

Full matrix: [docs/fixtures.md](../docs/fixtures.md).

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

The host `/tmp` tmpfs quota was exhausted during F00-03. PHP temp directories are redirected to `/home/ubuntu/.cache/php-tmp`; downloads and npm temp work use home-cache paths. See [logs/errors.md](errors.md) and [docs/local-development.md](../docs/local-development.md). Do not delete session-harness files under `/tmp/opencode`.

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

- Project memory, launch brief, technical design, phased plan, decisions, launch boundaries, fixture inventory, external-input register, verification ownership, reporting templates, pilot-feedback log, toolchain baseline, and local development documentation exist.
- PHP, Composer, Node/npm, and PostgreSQL 18.6 are installed and verified locally.
- A disposable PostgreSQL database is running with synthetic local credentials.
- No Laravel application, schema, counter UI, tracking page, SMS adapter, or PWA exists yet.

## In progress

- F01-01: scaffold the official Laravel 13 application into a temporary directory, review it, then merge application files without overwriting the starter docs or Git history.

## Broken or risky areas

- External inputs remain open. See [docs/external-inputs.md](../docs/external-inputs.md).
- The local database uses one temporary owner role. F01-03 must create separate migration and runtime roles with least-privilege grants.
- Composer and npm resolution are proven with temporary manifests, not the application lockfiles. F01-02 must generate, inspect, and commit the real lockfiles.
- No Vite production build has run; F01-04/F07-01 own that check.
- Windows and CI toolchain paths remain unverified.
- PHP 8.4 leaves active support on 2026-12-31; security support continues to 2028-12-31.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- PostgreSQL does not auto-start after reboot on this host; start the cluster manually.
- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. It was not activated during F00-03.
- The host `/tmp` quota is tight; use the documented home-cache temp paths.
- F00-06 documentation is committed; the working tree is clean after the handoff follow-up.

## Last change

2026-11-10: completed F00-06 and closed the Phase 00 gate, committed as `363ed45`. Added `docs/verification-and-release.md`, ADR-010, `reports/` templates, and `logs/pilot-feedback.md`; linked them from testing, toolchain, launch boundaries, README, and AGENTS. Updated progress and this handoff for F01-01.

## Last test

F00-06 documentation checks: local Markdown links and anchors, `git diff --check`, local toolchain version commands, `pg_isready`, and a local PostgreSQL query after the server restart. No application build or automated test applies before the Laravel scaffold.

## Known blockers

- None for F01-01.
- External inputs remain pending for staging and launch gates.

## Recommended next task

**F01-01 Scaffold Laravel safely.** Generate the official Laravel 13 skeleton into a temporary directory first. Review its tree and dependencies, then merge application files into the existing repository while preserving:

- `AGENTS.md`, `CLAUDE.md`, and `PROJECT_BRIEF.md`
- `docs/` and `logs/`
- `.gitignore` and Git history
- the Phase 00 evidence and decisions

Confirm the Laravel CLI runs and the Git diff shows the application scaffold alongside the original project docs. Do not start F01-02 configuration until F01-01 is verified.

## Files most relevant to F01-01

- `docs/phased-implementation-plan.md` (F01-01 and Phase 01)
- `docs/technical-design.md` (runtime and code boundaries)
- `docs/toolchain.md` (Laravel 13.40.0, skeleton 13.11.0, PHP 8.4.27)
- `docs/local-development.md` (local services and temp paths)
- `docs/verification-and-release.md` (commands and evidence)
- `logs/progress.md` and `logs/handoff.md`

## Checkpoints

- `363ed45` F00-06 verification and release ownership.
- `995c213` F00-05 staging fixtures and external inputs.
- `e1fcdf7` F00-04 launch boundaries and pilot defaults.
- `d2dfb65` F00-03 local development prerequisites.
- `fa6f436` F00-01/F00-02 documentation and toolchain-pin checkpoint.
- `7746662` planning HEAD before F00-01/F00-02.
- `61c2575` detailed planning checkpoint.
- `c86c6dc` original scaffold checkpoint.

F00-06 is committed. This handoff update is a documentation-only follow-up; the working tree is clean once it is committed. Start F01-01 from the handoff state above.

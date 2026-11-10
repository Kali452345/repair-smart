# Repair Smart Handoff

## Current phase

Phase 00 Project setup decisions. **F00-01 through F00-05 are complete.** The next task is **F00-06 Freeze verification and release ownership**. The Phase 00 gate closes after F00-06; application scaffolding starts at F01-01.

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and task F00-06 in the [phased plan](../docs/phased-implementation-plan.md#f00-06-freeze-verification-and-release-ownership).
2. Read [Staging fixtures](../docs/fixtures.md), [External inputs](../docs/external-inputs.md), [Launch boundaries](../docs/launch-boundaries.md), and [Launch acceptance checks](../docs/testing.md).
3. F00-06 is an ownership and verification-planning task. Freeze where commands, pins, approvals, rollback ownership, pilot feedback, and evidence artifacts are recorded.
4. Do not scaffold Laravel or add application code in F00-06. F01-01 starts the scaffold after the Phase 00 gate.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- F00-05 checkpoint: `995c213` (`Define F00-05 staging fixtures and external inputs`)
- F00-04 checkpoint: `e1fcdf7` (`Confirm F00-04 launch boundaries and pilot defaults`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: clean after the F00-05 checkpoint and this handoff follow-up. No application files exist yet.

## Last verification

F00-05 fixture and input planning completed on 2026-11-10:

- Fixture inventory covers success, branch denial, tenant denial, and shop switching.
- Additional negative scenarios cover disabled membership, cross-shop references, public-token isolation, logo isolation, invitation boundaries, SMS consent/suppression, and offline scope.
- All fixture emails use `.test`; all fixture phone numbers are synthetic and not delivery targets.
- No `.env` file or production credentials exist in the repository.
- Local database credentials remain outside the repository with mode `600`.
- Local Markdown links and anchors resolve, and `git diff --check` passes.

F00-03 local toolchain verification remains valid:

- PHP 8.4.27 with all required extensions and `pdo_pgsql`
- Composer 2.11.2, `composer diagnose` exit 0
- Node.js 24.22.2 and npm 11.19.1
- PostgreSQL 18.6 server and client, cluster `18/main` online
- Local database `repair_smart_local` reachable over TCP with `psql` and PHP PDO
- Composer dry-run resolved Laravel 13.40.0 with Filament 5.11.2
- npm resolution succeeded for Vite 8.3.7, `laravel-vite-plugin` 3.2.1, Tailwind CSS 4.3.5, and `@tailwindcss/vite` 4.3.5

## Fixture inventory

- Shops: Alpha Repairs (`alpha-repairs`) and Beta Repairs (`beta-repairs`).
- Alpha branches: Alpha Main (`alpha-main`) and Alpha Annex (`alpha-annex`), both active.
- Beta branch: Beta Main (`beta-main`), required for tenant and multi-shop checks.
- Platform Admin: platform privilege with no shop membership.
- Alpha Owner: owner of Alpha, implicit Main and Annex access.
- Beta Owner: owner of Beta, implicit Beta Main access.
- Alpha Main Desk: front desk with a Main-only grant; denied Annex and Beta.
- Multi-Shop Desk: front-desk memberships in Alpha and Beta; explicit shop switching; denied Alpha Annex.
- Disabled Alpha Desk: disabled Alpha membership for negative tests.
- Customers: Alpha Main customer with phone, Alpha Annex customer with the same phone and no SMS, Alpha walk-in customer without a phone, and a Beta customer.
- Repairs: one Received repair each in Alpha Main, Alpha Annex, and Beta Main. References and tokens are generated at seed/runtime.

Full matrix and scenario coverage: [docs/fixtures.md](../docs/fixtures.md).

## External inputs still open

These do not block F00-06 but must be resolved before their named gates:

- Production and staging domains, DNS, TLS.
- Production and staging hosting.
- Transactional email provider and credentials.
- SMS provider account, credentials, approved sender ID, and test handset.
- Pilot shop/branch, users, physical devices, OS, and browser versions.
- Production encryption key and backup storage ownership.
- Backup retention/RPO and restore approval.
- Monitoring, incident, rollback, and alert ownership.
- Customer consent, opt-out, lawful basis, and retention/deletion approval.
- Production access and secret-store ownership.
- Manual intake continuity sign-off.

Full register with IDs, environments, status, and evidence: [docs/external-inputs.md](../docs/external-inputs.md).

## Launch boundary summary

- Day one: multi-shop provisioning and branding; branch-scoped staff; online/offline intake and status updates; guest tracking and staff link sharing; intake and Ready for Collection SMS; installable PWA with user-approved updates; audit and privacy controls.
- Deferred: WhatsApp, printed slips/customer sign-in, broader technician workflows, quotes, payments, inventory, booking, warranty, reporting, SaaS billing, self-service shop signup, custom transition editing, shared kiosk profile, and multiple live branches.
- Status graph: fixed stable keys with owner-editable labels. `received`, `diagnosing`, `awaiting_parts`, `in_progress`, `testing`, `ready`, `unrepairable`, and terminal `collected`.
- SMS: intake confirmation with tracking link; first Ready for Collection when consent and shop settings permit. Collection messaging defaults to enabled for the pilot, with an owner toggle and audited per-repair opt-out. No second Ready SMS after a return to `ready`.
- Offline lease: 24 hours from the last authenticated successful scope check, with clock-rollback detection, local lock on expiry, preserved pending writes, and same-user reauthentication.
- Budgets: at most 200 KB initial core shell assets, zero unchanged warm asset bytes, at most 10 KB encoded request plus response bodies for a typical text operation; branch bootstrap up to 100 repairs, 50 changes per page, 20 lookup results, 150 unpinned summaries, and 8 KiB command bodies.
- Pilot: one live ProFix Tech branch with owner and front-desk users; two shops and two branches mandatory in staging; technician login deferred to F13-05.

Full record and owner-input summary: [docs/launch-boundaries.md](../docs/launch-boundaries.md).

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

- Project memory, launch brief, technical design, phased plan, decisions, launch boundaries, fixture inventory, external-input register, toolchain baseline, and local development documentation exist.
- PHP, Composer, Node/npm, and PostgreSQL 18.6 are installed and verified locally.
- A disposable PostgreSQL database is running with synthetic local credentials.
- No Laravel application, schema, counter UI, tracking page, SMS adapter, or PWA exists yet.

## In progress

- F00-06: freeze where version pins, test commands, approval, rollback ownership, pilot feedback, and the initial browser/bandwidth/recovery reporting artifacts are recorded.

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
- F00-05 documentation is committed; the working tree is clean after the handoff follow-up.

## Last change

2026-11-10: completed F00-05 and committed it as `995c213`. Added `docs/fixtures.md` and `docs/external-inputs.md`, linked them from the launch boundary, testing, security, local development, plan, README, and AGENTS, and updated progress and this handoff for F00-06.

## Last test

F00-05 documentation checks: fixture email and phone scans, repository `.env` scan, local credential permission check, local Markdown link and anchor checks, and `git diff --check`. No application build or test applies before the Laravel scaffold.

## Known blockers

- None for F00-06; it is a verification-ownership and reporting-planning task.
- External inputs remain pending for staging and launch gates.

## Recommended next task

**F00-06 Freeze verification and release ownership.** Decide and document:

- The canonical location for version pins and lockfiles.
- The canonical commands for PHP, TypeScript, unit, browser, build, formatting, isolation, and smoke checks.
- The phase-gate evidence format and where browser, bandwidth, replay, recovery, and restore reports are stored.
- Who approves a release, who owns rollback, and who owns pilot feedback triage.
- Which external inputs can block staging or launch, and where their status lives.

Confirm the handoff names F00-01 through F00-06 completion and the exact next task, and that the Phase 00 gate can close.

## Files most relevant to F00-06

- `docs/testing.md`
- `docs/toolchain.md`
- `docs/local-development.md`
- `docs/launch-boundaries.md`
- `docs/external-inputs.md`
- `docs/fixtures.md`
- `docs/phased-implementation-plan.md` (F00-06 and the Phase 00 gate)
- `docs/decisions.md`
- `logs/progress.md` and `logs/handoff.md`

## Checkpoints

- `995c213` F00-05 staging fixtures and external inputs.
- `e1fcdf7` F00-04 launch boundaries and pilot defaults.
- `d2dfb65` F00-03 local development prerequisites.
- `fa6f436` F00-01/F00-02 documentation and toolchain-pin checkpoint.
- `7746662` planning HEAD before F00-01/F00-02.
- `61c2575` detailed planning checkpoint.
- `c86c6dc` original scaffold checkpoint.

F00-05 is committed. This handoff update is a documentation-only follow-up; the working tree is clean once it is committed. Start F00-06 from the handoff state above.

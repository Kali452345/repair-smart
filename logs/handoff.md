# Repair Smart Handoff

## Current phase

Phase 00 Project setup decisions. **F00-01 through F00-04 are complete.** The next task is **F00-05 Define staging inputs and fixture identities**. Planning and local prerequisites are complete; application scaffolding starts at F01-01 after the Phase 00 gate closes with F00-06.

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and task F00-05 in the [phased plan](../docs/phased-implementation-plan.md#f00-05-define-staging-inputs-and-fixture-identities).
2. Read [Launch boundaries](../docs/launch-boundaries.md), the [Data model](../docs/technical-design.md#5-data-model-and-constraints) section, and [ADR-005](../docs/decisions.md#adr-005-pilot).
3. F00-05 is a fixture and external-input planning task. Use only fictional shops, users, customers, devices, and secrets.
4. Do not scaffold Laravel or add application code yet. F00-06 closes the Phase 00 gate before F01-01.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- F00-04 checkpoint: `e1fcdf7` (`Confirm F00-04 launch boundaries and pilot defaults`)
- F00-03 checkpoint: `d2dfb65` (`Prepare F00-03 local development prerequisites`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: clean after the F00-04 checkpoint and this handoff follow-up. No application files exist yet.

## Last verification

F00-04 scope reconciliation completed on 2026-11-10. The brief, technical design, phased plan, testing checks, architecture summary, and decisions now agree on the launch/deferred split and pilot defaults. Local Markdown links resolve and `git diff --check` passes. No application build or automated test exists before the scaffold.

F00-03 local prerequisite verification remains valid:

- PHP 8.4.27 with all required extensions and `pdo_pgsql`
- Composer 2.11.2, `composer diagnose` exit 0
- Node.js 24.22.2 and npm 11.19.1
- PostgreSQL 18.6 server and client, cluster `18/main` online
- Local database `repair_smart_local` reachable over TCP with `psql` and PHP PDO
- Composer dry-run resolved Laravel 13.40.0 with Filament 5.11.2
- npm resolution succeeded for Vite 8.3.7, `laravel-vite-plugin` 3.2.1, Tailwind CSS 4.3.5, and `@tailwindcss/vite` 4.3.5

## Launch boundary summary

- Day one: multi-shop provisioning and branding; branch-scoped staff; online/offline intake and status updates; guest tracking and staff link sharing; intake and Ready for Collection SMS; installable PWA with user-approved updates; audit and privacy controls.
- Deferred: WhatsApp, printed slips/customer sign-in, broader technician workflows, quotes, payments, inventory, booking, warranty, reporting, SaaS billing, self-service shop signup, custom transition editing, shared kiosk profile, and multiple live branches.
- Status graph: fixed stable keys with owner-editable labels. `received`, `diagnosing`, `awaiting_parts`, `in_progress`, `testing`, `ready`, `unrepairable`, and terminal `collected`.
- SMS: intake confirmation with tracking link; first Ready for Collection when consent and shop settings permit. Collection messaging defaults to enabled for the pilot, with an owner toggle and audited per-repair opt-out. No second Ready SMS after a return to `ready`.
- Offline lease: 24 hours from the last authenticated successful scope check, with clock-rollback detection, local lock on expiry, preserved pending writes, and same-user reauthentication.
- Budgets: at most 200 KB initial core shell assets, zero unchanged warm asset bytes, at most 10 KB encoded request plus response bodies for a typical text operation; branch bootstrap up to 100 repairs, 50 changes per page, 20 lookup results, 150 unpinned summaries, and 8 KiB command bodies.
- Pilot: one live ProFix Tech branch with owner and front-desk users; two shops and two branches mandatory in staging; technician login deferred to F13-05.

The full record and owner-input table are in [docs/launch-boundaries.md](../docs/launch-boundaries.md).

## Owner inputs still open

These do not block F00-05/F00-06 but must be resolved before their dependent production gates:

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

- Project memory, launch brief, technical design, phased plan, decisions, launch boundaries, toolchain baseline, and local development documentation exist.
- PHP, Composer, Node/npm, and PostgreSQL 18.6 are installed and verified locally.
- A disposable PostgreSQL database is running with synthetic local credentials.
- No Laravel application, schema, counter UI, tracking page, SMS adapter, or PWA exists yet.

## In progress

- F00-05: define fictional Alpha and Beta shops, Alpha Main and Annex branches, platform admin, owners, a Main-only front-desk user, a user with memberships in both shops, and safe fake customer/device data. Track external staging and launch inputs.

## Broken or risky areas

- Owner policy and external inputs remain open. See the owner-input table in [docs/launch-boundaries.md](../docs/launch-boundaries.md).
- The local database uses one temporary owner role. F01-03 must create separate migration and runtime roles with least-privilege grants.
- Composer and npm resolution are proven with temporary manifests, not the application lockfiles. F01-02 must generate, inspect, and commit the real lockfiles.
- No Vite production build has run; F01-04/F07-01 own that check.
- Windows and CI toolchain paths remain unverified.
- PHP 8.4 leaves active support on 2026-12-31; security support continues to 2028-12-31.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- PostgreSQL does not auto-start after reboot on this host; start the cluster manually.
- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. It was not activated during F00-03.
- The host `/tmp` quota is tight; use the documented home-cache temp paths.
- F00-04 documentation is committed; the working tree is clean after the handoff follow-up.

## Last change

2026-11-10: completed F00-04 and committed it as `e1fcdf7`. Added `docs/launch-boundaries.md`, ADR-009, the collection-SMS and pilot clarifications, the 200 KB/24-hour architecture alignment, and links from the brief, plan, testing, technical design, README, and AGENTS. Updated progress and this handoff for F00-05.

## Last test

F00-04 documentation checks: local Markdown link check and `git diff --check`. No application build or automated test applies before the Laravel scaffold.

## Known blockers

- None for F00-05; it is a fixture and external-input planning task.
- Owner policy and external inputs remain pending for later production gates.
- Windows verification and CI verification remain pending.

## Recommended next task

**F00-05 Define staging inputs and fixture identities.** Plan fictional Alpha and Beta shops; Alpha Main and Annex branches; a platform administrator; Alpha and Beta owners; a Main-only front-desk user; and one user with memberships in both shops. Choose safe fake customer and device data. Track production domain, SMS sender and provider credentials, transactional email, pilot users, and real devices as launch inputs. Cover success, branch denial, tenant denial, multi-shop switching, disabled membership, and disabled branch in the fixture inventory. Use only fixture secrets locally.

## Files most relevant to F00-05

- `docs/launch-boundaries.md`
- `docs/phased-implementation-plan.md` (F00-05 and the Phase 00 gate)
- `docs/technical-design.md` (section 5 data model; sections 3-4 access)
- `docs/decisions.md` (ADR-005 and ADR-009)
- `docs/security.md` (tenant and branch boundaries)
- `docs/testing.md` (tenant and branch checks)
- `logs/progress.md` and `logs/handoff.md`

## Checkpoints

- `e1fcdf7` F00-04 launch boundaries and pilot defaults.
- `d2dfb65` F00-03 local development prerequisites.
- `fa6f436` F00-01/F00-02 documentation and toolchain-pin checkpoint.
- `7746662` planning HEAD before F00-01/F00-02.
- `61c2575` detailed planning checkpoint.
- `c86c6dc` original scaffold checkpoint.

F00-04 is committed. This handoff update is a documentation-only follow-up; the working tree is clean once it is committed. Start F00-05 from the handoff state above.

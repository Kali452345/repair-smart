# Repair Smart Handoff

## Current phase

**Phase 00 is complete and the gate is closed. F01-01 through F01-05 are complete.** **F01-06 CI is implemented but blocked by a GitHub Actions billing issue before any job starts.** F01-07 has not started. The Phase 01 gate remains open until CI is green and a clean checkout is verified.

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), task F01-06 in the [phased plan](../docs/phased-implementation-plan.md#f01-06-add-continuous-integration), and [logs/errors.md](errors.md).
2. Read [Verification and release ownership](../docs/verification-and-release.md), [Toolchain baseline](../docs/toolchain.md), and [.github/workflows/ci.yml](../.github/workflows/ci.yml).
3. The owner has confirmed a GitHub billing issue. Do not start F01-07 or declare Phase 01 complete until the workflow runs and both jobs are inspected.
4. Keep the local CI-equivalent evidence and the committed workflow intact while the billing issue is resolved.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- Remote main: `53a558a` (`Remove temporary CI probe workflows`)
- CI workflow commit: `28af57a` (`Add F01-06 continuous integration workflow`)
- Last completed task checkpoint: `92a0357` (F01-05)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: F01-06 documentation updates. The CI workflow is committed and pushed; only docs/logs are uncommitted.

## GitHub Actions blocker

Every workflow run, including temporary bare `workflow_dispatch` probes, ends in `startup_failure` with zero jobs and no logs. The workflow is active and syntactically valid. Repository Actions are enabled, GitHub's Actions service is operational, and `actionlint` v1.7.12 passes the real workflow. The owner reports a GitHub billing issue.

Observed runs:

- `42882582843` — startup failure, zero jobs
- `42882734847` — manual dispatch, startup failure, zero jobs
- `42882954081` — minimal probe, startup failure, zero jobs
- `42883109976` — bare `ubuntu-latest` probe, startup failure, zero jobs
- `42883285397` — cleanup push, startup failure, zero jobs

No job or step evidence exists until billing/Actions availability is restored. Temporary probe workflows were removed; only `.github/workflows/ci.yml` remains.

## CI workflow

`.github/workflows/ci.yml` runs on `ubuntu-24.04` with reviewed action commit pins:

- `actions/checkout` v7.0.1
- `shivammathur/setup-php` 2.40.0
- `actions/setup-node` v7.1.0
- `actions/cache` v6.1.0
- `actions/upload-artifact` v7.0.2

`php` job:

- PostgreSQL 18.6 service with synthetic `ci_admin` credentials.
- PHP 8.4.27, required extensions, Composer 2.11.2 checksum pin.
- Composer cache keyed by `composer.lock`.
- `composer validate --strict`, `composer install`, `composer check-platform-reqs`.
- Same migrator/runtime roles and isolated `repair_smart_test` database via `scripts/setup-test-database.sh`.
- `composer test` and `composer lint`.

`frontend` job:

- Node 24.22.2 and npm cache keyed by `package-lock.json`.
- `npm ci` and `npm run build`.
- Uploads `public/build` as a 7-day artifact.

## Local CI-equivalent evidence

The full workflow sequence passed locally on 2026-11-10:

| Step | Result |
|---|---|
| `composer validate --strict` | Valid |
| `composer install` | Exit 0 |
| `composer check-platform-reqs` | Passed |
| `./scripts/setup-test-database.sh` | Test DB, roles, migrations, grants applied |
| `composer test` | 4 tests, 9 assertions passed |
| `composer lint` | Passed |
| `npm ci` | 96 packages installed |
| `npm run build` | Passed; public CSS 20.78 kB, JS 0.00 kB, manifest emitted |
| Intentional failing PHPUnit probe | Exit 1; probe removed |

Log: `/home/ubuntu/.cache/opencode/f01-06-local-ci-equivalent.log`.

The local equivalent proves the commands and failure detection work. It does **not** replace the required CI job inspection.

## Completed features

- Laravel 13.42.0 scaffold with Composer and npm lockfiles.
- Two-role PostgreSQL local/test databases; runtime DML allowed, schema changes denied.
- Public landing, public Vite bundle, `/up` liveness.
- PHPUnit on isolated PostgreSQL; Pint; Composer test/lint scripts.
- CI workflow ready with synthetic credentials and dependency caches.
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F01-06 remains **blocked** on the GitHub Actions billing issue. After billing is restored: re-run `.github/workflows/ci.yml`, inspect both jobs and the artifact, and verify a deliberately failing check in a disposable branch.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- External inputs remain open. See [docs/external-inputs.md](../docs/external-inputs.md).
- Windows tooling remains unverified.
- PHP 8.4 leaves active support on 2026-12-31; security support continues to 2028-12-31.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- PostgreSQL does not auto-start after reboot on this host; start the cluster manually.
- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. It was not activated during F00-03.
- The host `/tmp` quota is tight; use the documented home-cache temp paths.
- The local runtime password was rotated after an accidental session-log exposure; see [logs/errors.md](errors.md).

## Last change

2026-11-10: implemented `.github/workflows/ci.yml` with PHP/PostgreSQL and frontend jobs, pinned actions, synthetic credentials, database role setup, caches, tests, formatting, build, and artifact upload. Added local CI-equivalent verification and recorded the GitHub Actions billing startup failure.

## Last test

- Local CI-equivalent sequence: passed.
- Intentional failing PHPUnit probe: exit 1, then removed.
- GitHub Actions: all runs `startup_failure`, zero jobs, no logs.
- Actionlint: passed.
- Repository Actions permissions: enabled; GitHub Actions status: operational.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required.
- If billing looks correct but startup still fails, open a GitHub Support ticket with the run IDs and the zero-job `startup_failure` evidence.

## Recommended next action

1. Resolve the GitHub Actions billing issue.
2. Re-run `.github/workflows/ci.yml` from `main`.
3. Inspect the `PHP tests and formatting` job, `Frontend production build` job, and `public-build` artifact.
4. Verify a deliberately failing check in a disposable branch or local equivalent and confirm CI reports it.
5. Mark F01-06 complete, then start F01-07 clean-checkout verification.
6. Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Files most relevant to the next action

- `.github/workflows/ci.yml`
- `.github/workflows/` (probes removed)
- `logs/errors.md` (GitHub Actions blocker)
- `docs/toolchain.md` (CI implementation and pins)
- `docs/verification-and-release.md`
- `docs/testing.md`
- `logs/progress.md` and `logs/handoff.md`

## Checkpoints

- `28af57a` F01-06 CI workflow implementation.
- `53a558a` temporary CI probe cleanup.
- `92a0357` F01-05 PostgreSQL tests and Pint checks.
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

The F01-06 documentation changes are currently uncommitted. Commit them as a documentation checkpoint, then stop until the GitHub Actions billing blocker is resolved.

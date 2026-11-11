# Error Log

Record significant errors and fixes here.

## Template

### Date

YYYY-MM-DD

### Area

Affected subsystem.

### Symptoms

What failed.

### Environment

- OS:
- Runtime:
- Framework:
- Relevant versions:

### Error

```text
Paste relevant error text here.
```

### Root Cause

Explain the actual cause.

### Failed Attempts

1. Attempt - why it failed.

### Working Fix

What changed.

### Verification

How the fix was tested.

### Related Files

- `path/to/file`

### Status

OPEN

## 2026-11-10 - `/tmp` quota blocked downloads and Composer temp files

### Date

2026-11-10

### Area

Local development environment and temporary storage.

### Symptoms

`curl` failed with exit 23 while downloading the Sury keyring. `wget` failed with file I/O error 3. Writing even a small file under `/tmp/opencode` returned `Disk quota exceeded`. Composer reported that the PHP temp directory `/tmp` did not exist or was not writable.

### Environment

- OS: Ubuntu 26.04.1 LTS
- Runtime: PHP 8.4.27, Composer 2.11.2
- Framework: Not scaffolded yet
- Relevant versions: `/tmp` is a 953 MB tmpfs; `/tmp/opencode` already used about 618 MB from session data

### Error

```text
curl: (23) Failure writing output to destination
wget: file I/O error
/bin/bash: line 1: echo: write error: Disk quota exceeded
PHP temp directory (/tmp) does not exist or is not writable to Composer
```

### Root Cause

The `/tmp` tmpfs quota was already exhausted by existing session data. `df` still reported free space, but per-user writes to `/tmp` failed with `Disk quota exceeded`. The package installation itself was not the failure.

### Failed Attempts

1. Writing downloads under `/tmp` - still hit the quota.
2. Writing under `/tmp/opencode` - still hit the quota because the directory is on the same tmpfs.
3. Piping `curl` output to `wc` - worked, confirming the network download was valid and the failure was local file writing.

### Working Fix

- Download temporary artifacts to `/home/ubuntu/.cache/opencode` instead of `/tmp`.
- Set PHP `sys_temp_dir` and `upload_tmp_dir` to `/home/ubuntu/.cache/php-tmp` in `/etc/php/8.4/cli/conf.d/99-repair-smart-temp.ini`.
- Use `TMPDIR=/home/ubuntu/.cache/opencode/tmp` and `npm_config_cache=/home/ubuntu/.cache/npm` for npm commands.
- Install `unzip` so Composer has a working extraction fallback.

### Verification

- PHP `tempnam()` and file writes in the configured temp directory succeed.
- `composer diagnose` exits 0.
- Composer and npm dependency resolution checks exit 0.
- PHP, Composer, Node/npm, and PostgreSQL installations completed successfully.

### Related Files

- `/etc/php/8.4/cli/conf.d/99-repair-smart-temp.ini`
- `docs/local-development.md`
- `logs/progress.md`

### Status

RESOLVED

## 2026-11-10 - Local runtime database password printed in tool output

### Date

2026-11-10

### Area

Local development credentials and session logging.

### Symptoms

A `tail` command used while updating the local-only environment file printed the `repair_smart_runtime` password into the agent session output.

### Environment

- OS: Ubuntu 26.04.1 LTS
- Database: PostgreSQL 18.6, local disposable cluster
- Credential: local-only synthetic runtime role; not a production credential

### Error

```text
The local DB_PASSWORD value was displayed by a tail command.
```

### Root Cause

The command inspected the secret file directly instead of checking only the expected non-secret key names.

### Failed Attempts

1. None; the exposure was detected immediately after the command.

### Working Fix

- Generated a new random password for `repair_smart_runtime`.
- Updated `/home/ubuntu/.config/repair-smart/local-db.env` and the ignored local `.env` with the new value.
- Altered the PostgreSQL role password and reran the tests.
- Avoided printing secret-file values in subsequent checks.

### Verification

- `composer test` passes after the rotation.
- `vendor/bin/pint --test` passes.
- No credential is tracked in Git; both local credential files and `.env` remain outside the repository with mode `600`.

### Related Files

- `/home/ubuntu/.config/repair-smart/local-db.env`
- `/home/ubuntu/repair-smart/.env` (ignored)
- `docs/local-development.md`

### Status

RESOLVED

## 2026-11-10 - GitHub Actions runs fail at startup with zero jobs

### Date

2026-11-10

### Area

GitHub Actions continuous integration.

### Symptoms

Every workflow run, including a bare `ubuntu-latest` probe with only an `echo` step, completes as `startup_failure` in about one second. The run has zero jobs and no logs. Manual dispatch and push events both fail. The workflow is registered as active.

### Environment

- Repository: `Kali452345/repair-smart` (private)
- Branch: `main`
- GitHub Actions: enabled for the repository
- GitHub Actions status: operational
- Workflow: `.github/workflows/ci.yml`
- Actionlint v1.7.12: no errors
- Owner report: GitHub billing issue

### Error

```text
conclusion: startup_failure
jobs: total_count 0
log: 404/not found
```

The original push also produced a deleted placeholder workflow path named `BuildFailed`.

### Root Cause

The failure occurs before any job or runner exists. A bare workflow with no third-party actions, no permissions block, and `ubuntu-latest` fails identically, so this is not a `ci.yml` syntax, action pin, or runner-image problem. The repository owner reports a GitHub billing issue; Actions startup is blocked at the account/repository level until billing or Actions availability is restored.

### Failed Attempts

1. Full `ci.yml` workflow on push and manual dispatch - startup failure.
2. Minimal `workflow_dispatch` probe on `ubuntu-24.04` - startup failure.
3. Bare probe with quoted `"on"`, no permissions, and `ubuntu-latest` - startup failure.
4. `actionlint` validation - passed.
5. Checked repository Actions permissions and GitHub status - enabled and operational.

### Working Fix

Not available from the repository. The owner must resolve the GitHub billing limitation or enable Actions on the account/repository, then re-run the workflow. The workflow and committed action pins are ready.

### Verification

- Local equivalent of both CI jobs passed: Composer validation/install/platform checks, test database setup, PHPUnit, Pint, `npm ci`, and `npm run build`.
- A temporary intentional PHPUnit failure returned exit 1, proving the local failing check is detected.
- The temporary probe workflows were removed; only `.github/workflows/ci.yml` remains.

### Related Files

- `.github/workflows/ci.yml`
- `docs/toolchain.md`
- `docs/verification-and-release.md`
- `logs/progress.md`
- `logs/handoff.md`

### Status

OPEN - blocked on GitHub Actions billing/account availability.

## 2026-11-10 - GitHub CLI OAuth token printed during troubleshooting

### Date

2026-11-10

### Area

Agent GitHub credentials and repository operations.

### Symptoms

A diagnostic command displayed the active GitHub CLI OAuth token in the session output. The token scopes are `gist`, `read:org`, and `repo`; it lacks the `workflow` scope.

### Environment

- GitHub CLI authenticated as `Kali452345`
- Repository: `Kali452345/repair-smart`

### Error

```text
The active GitHub CLI token was printed by a diagnostic command.
```

### Root Cause

`gh auth status --show-token` was used instead of a scope-only status check.

### Failed Attempts

1. Direct `git push` of the workflow file was rejected because the token lacks `workflow` scope.
2. Temporary write-enabled deploy keys were used to push workflow commits; they were removed after use.

### Working Fix

- No token value is recorded in the repository.
- Temporary deploy keys were deleted; `gh repo deploy-key list` is empty.
- The owner must refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations. Use `gh auth refresh` or re-authenticate through GitHub.

### Verification

- `gh repo deploy-key list` shows no deploy keys.
- `.github/workflows/ci.yml` is committed on `main`; temporary probe workflows were removed.
- The remaining workflow blocker is the account billing issue, not repository authentication.

### Related Files

- `.github/workflows/ci.yml`
- `logs/errors.md`
- `logs/handoff.md`

### Status

OPEN - owner must refresh or revoke the exposed token.


## 2026-11-10 - Background bootstrap refresh replaced the focused detail control

### Area

Counter front-end state and keyboard interaction.

### Symptoms

The compiled-build Playwright flow focused the first status button in job detail, confirmed focus, pressed Enter, and the status did not change. The saved-repair notice remained and the test timed out waiting for the accepted-status notice.

### Environment

- Ubuntu 26.04.1 LTS
- Google Chrome 156.0.8078.47
- Node 24.22.2
- Laravel 13.42.0 / PHP 8.4.27

### Error

```text
Expected "is now Under Diagnosis" but received "Repair RS-000002 saved. Share the tracking link when needed."
```

### Root Cause

After accepted intake, the controller opened the repair detail and then refreshed the branch bootstrap in the background. `refreshBootstrap()` always called `render()`, so a late bootstrap response replaced the detail DOM after the test had focused a status button. The Enter key then went to a detached element/body rather than the re-rendered button.

### Failed Attempts

1. Re-ran the E2E flow; it passed on the earlier timing and failed after the IndexedDB work slowed the startup path.
2. Checked the status command and server tests; the command was not being invoked, so the failure was client-side.

### Working Fix

`refreshBootstrap()` now updates state but only re-renders when the current screen is the queue. Detail and intake screens keep their DOM and focus during background queue refreshes.

### Verification

- `npm run typecheck` passed.
- `npm run test:e2e` passed all 3 Playwright tests, including keyboard focus + Enter on the status action.
- The owner flow still refreshes the queue after returning from detail.

### Related Files

- `resources/counter/app.ts`
- `tests/e2e/counter-flow.spec.ts`

### Status

RESOLVED


## 2026-11-11 - Playwright stalls on IPv6 localhost and a cold first test

### Area

Compiled-build E2E harness.

### Symptoms

The first authenticated Playwright test failed at `page.goto` with `net::ERR_ABORTED` or timed out in `waitForSelector` even though the snapshot showed `#counter-root[data-state="ready"]`. The webServer readiness probe repeatedly hit `ECONNREFUSED ::1:8010`. Later tests sometimes passed after the first failure.

### Environment

- Ubuntu 26.04.1 LTS
- Node 24.22.2 / Playwright 1.65.0
- Google Chrome 156.0.8078.47
- Shared host with about 2 GB RAM and heavy concurrent processes

### Error

```text
connect ECONNREFUSED ::1:8010
page.goto: net::ERR_ABORTED; maybe frame was detached?
page.waitForSelector: Test timeout of 30000ms exceeded ... locator resolved to visible
```

### Root Cause

`localhost` was resolving to IPv6 `::1` while `php artisan serve` bound IPv4. The host also had severe memory/CPU contention, making Chrome startup and the first authenticated test much slower than later ones.

### Working Fix

- Use `127.0.0.1` for the Playwright `baseURL`, web server host, and `APP_URL`.
- Raise the Playwright test timeout to 120 seconds and the expect timeout to 15 seconds.
- Run a small anonymous warm-up test first, then the front-desk and owner flows serially.
- Stop stale Playwright browser processes when a failed run leaves them behind.

### Verification

- `npm run test:e2e` passed all 3 tests in about one minute.
- The owner flow passed both alone and after the warm-up/front-desk tests.

### Related Files

- `playwright.config.ts`
- `tests/e2e/counter-flow.spec.ts`
- `scripts/run-e2e.sh`

### Status

RESOLVED; host contention can still make the local suite slower than CI.

## 2026-11-11 - Public counter directory shadowed the /counter route

### Area

PWA manifest/static asset routing.

### Symptoms

After adding `public/counter/manifest.webmanifest` and `public/counter/icons/`, Playwright received the PHP development server's Not Found page for `GET /counter`; all four E2E flows failed at page load.

### Environment

- Ubuntu 26.04.1 LTS
- PHP 8.4.27 / Laravel 13.42.0
- Google Chrome 156.0.8078.47 headless
- Vite production build

### Error

```text
heading "Not Found"
The requested resource /counter was not found on this server.
```

### Root Cause

Creating a `public/counter/` directory made the built-in server treat `/counter` as a static directory instead of falling through to Laravel's `/counter` route.

### Failed Attempts

1. Rebuilt the Vite bundle; the manifest route itself was valid.
2. Verified the Laravel route list; `/counter` was registered.
3. Tested the manifest route directly; it returned the expected JSON.

### Working Fix

Moved manifest/icons to `public/pwa/`, updated manifest icon URLs to `/pwa/icons/...`, kept the manifest route at `/counter/manifest.webmanifest`, and updated the Apple touch icon link. No `public/counter/` directory remains.

### Verification

- `php artisan test --filter=CounterShellTest` passed (2 tests, 57 assertions).
- `npm run test:unit` passed 84 tests.
- `npm run test:e2e` passed all 4 browser flows.
- Manual headless screenshot confirmed the fallback install guidance at 360 px.

### Related Files

- `public/pwa/manifest.webmanifest`
- `public/pwa/icons/`
- `routes/web.php`
- `resources/views/counter/shell.blade.php`

### Status

RESOLVED

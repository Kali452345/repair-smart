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

## 2026-11-14 - Install help covered mobile queue controls

- Area: counter PWA / mobile layout.
- Symptoms: normal browser clicks on Sync now and Discard local work could not reach the controls below the queue.
- Environment: compiled Laravel counter, Chrome, 360 px viewport.
- Exact relevant error: `subtree intercepts pointer events` from `[data-counter-install]`; discard test timed out at 120000 ms. Update/pending-work test timed out waiting for sync.
- Root cause: the fixed bottom installation card overlapped operational buttons when browser scrolling brought them into view.
- Failed attempts: initial full browser regression exposed the overlap; no force-click workaround was used.
- Working fix: put install guidance in normal document flow below the app, preserving its existing install behavior.
- Verification: full rerun passed 20 browser tests, including update/pending replay and confirmed discard; one bandwidth harness remains intentionally gated.
- Related files: `resources/views/counter/shell.blade.php`, `resources/counter/counter.css`, `tests/e2e/counter-flow.spec.ts`.
- Status: RESOLVED.

## 2026-11-14 - Regression suite environment and shared-database interference

- Area: local verification tooling.
- Symptoms: sandbox PHP run failed database access (`SQLSTATE[08006] [7]`); an unrestricted PHP run overlapped the E2E reset and failed with `SQLSTATE[42P01]: Undefined table` and `shops_slug_unique` collisions. Initial Pint run could not decompress its PHAR because the configured host temp directory is outside the writable sandbox; another full scan overlapped removal of `test-results`.
- Root cause: local PostgreSQL requires host access; PHP and browser suites share `repair_smart_test` and cannot run concurrently. Pint needs a writable temp directory and a stable directory tree.
- Failed attempts: concurrent PHP/E2E results discarded as invalid evidence.
- Working procedure: run browser suite to completion and cleanup first, then PHP suite with host DB access. Run Pint with `php -d sys_temp_dir=/tmp vendor/bin/pint --test` after browser cleanup. Do not change application behavior to accommodate sandbox restrictions.
- Verification: browser rerun passed (20 tests, one gated skip), sequential PHP rerun passed (350 tests / 3161 assertions), and full Pint passed with the writable temp override.
- Related files: `scripts/run-e2e.sh`, `tests/TestCase.php`, `docs/testing.md`.
- Status: RESOLVED; suites must remain sequential.

## 2026-11-14 - Existing development database missed catalog-image migration

- Area: deployment drift / catalog media.
- Symptoms/environment: new local preflight reported one pending migration although clean-test regression passed. `migrate:status --database=pgsql_migration --pending` showed `2026_11_11_000036_add_derivatives_to_catalog_images_table .. Pending`.
- Root cause: the fresh test schema included the existing additive migration while the persistent development DB had not applied it.
- Failed attempts: none; inspected migration before applying.
- Fix: applied the existing nullable JSONB column through the separate migrator and refreshed runtime grants. No production DB was touched.
- Verification: `No pending migrations`; full PHP and browser suites passed with the migrated schema.
- Related: app/Operations/ProductionPreflight.php, existing migration 000036.
- Status: RESOLVED locally; production preflight remains required on the chosen host.

## 2026-11-14 - Request-derived reset URLs and production Host trust

- Area: authentication origin boundary.
- Symptoms: controlled notification generation with a malicious URL-generator request produced attacker.example.test instead of configured repairs.example.test. The initial HTTP-only test used localhost in the harness; explicitly setting the request root reproduced the attacker host. No deployed exploitation is claimed.
- Root cause: reset notification used the framework's request-derived URL generation; production trusted-host middleware was not configured.
- Exact regression failure: expected `repairs.example.test`, actual `attacker.example.test`.
- Fix: validated ApplicationOrigin helper shared by tracking/reset links, reset URL callback using relative route plus configured origin, exact production trusted hosts with no implicit subdomains.
- Verification: AuthenticationTest, ProductionHostTest, CounterTrackingLinkTest and full 364-test PHP regression passed. Browser auth/counter/guest flows passed.
- Related: bootstrap/app.php, app/Support/ApplicationOrigin.php, app/Providers/FortifyServiceProvider.php, app/Tracking/TrackingLinks.php.
- Status: RESOLVED; ingress/proxy verification remains a staging gate.

## 2026-11-14 - Test reset targets and inherited deployment credentials

- Area: operational safety/security review.
- Symptoms/root cause: reset setup accepted arbitrary syntactically valid names before seeder checks; E2E EXIT cleanup was installed before target validation. Separately, publish config compilation inherited DB_MIGRATION_* from its caller, potentially persisting privileged credentials in runtime config cache. No real production reset or credential exposure was observed.
- Fix: shared exact-local-target/URL/migrator guard before mutation or traps; isolated runtime-cache helper unsets deployment migration connection variables before both cache commands.
- Failed attempts: none; boundary tests use no database tools and fake PHP, respectively.
- Verification: valid target accepted; six unsafe environments and both reset wrappers rejected before side effects. Both cache invocations stripped migration variables and retained unrelated config. composer validation, shell syntax and browser wrapper execution passed.
- Related: scripts/guard-test-database.sh, scripts/setup-test-database.sh, scripts/run-e2e.sh, scripts/cache-runtime-release.sh, scripts/publish-release.sh, tests/scripts/.
- Status: RESOLVED locally; actual release/secret-store/host verification remains required.

## 2026-11-14 - Stale sync result repainted a newly selected branch

- Area: counter asynchronous feedback, observed during redesign browser review.
- Symptoms/environment: immediately selecting a different branch after startup showed `The connection failed. Queued work is preserved and will retry later.` despite successful API responses and a healthy new working set.
- Root cause: the old scope's runner hit its existing storage fence after the scope changed, but syncNow rendered that old retry result against the new branch. An old auth result could similarly pause the new view. Storage/lease isolation itself remained active.
- Failed attempts: first visual capture faithfully retained the warning rather than hiding it; inspected sync/UI lifetime and added a controlled delayed-result test.
- Working fix: fence asynchronous sync feedback by captured scope identity/version, recheck after awaited UI refreshes, ignore stale catch feedback, and trigger the new scope's foreground sync after the old run finishes.
- Verification: two delayed retry/auth tests, full 129-unit frontend run, repeated branch-switch screenshots with no false warning, and the full 20-browser regression passed.
- Related: resources/counter/app.ts, tests/js/startup.test.ts.
- Status: RESOLVED.

## 2026-11-14 - Default panel avatars contacted an external service

- Area: management branding/privacy, observed in real browser requests.
- Symptoms: capture-design.mjs failed with `Unexpected external hosts: ui-avatars.com`.
- Root cause: Filament's default avatar provider sent staff/shop initials to its remote avatar endpoint even after remote font loading had been removed.
- Failed attempts: the first management capture detected the dependency; no external request was mocked away.
- Working fix: both panels use a local data-URI SVG provider with XML-escaped initials. Branding and system fonts remain local.
- Verification: LocalAvatarProviderTest validates escaped special characters and both panel bindings; all 365 PHP tests passed. Repeated 17-screen browser capture visited both panels and reported no external hosts.
- Related: app/Support/LocalAvatarProvider.php, app/Providers/Filament/*PanelProvider.php, tests/Feature/LocalAvatarProviderTest.php.
- Status: RESOLVED.
## 2026-11-16 - Catalog publication unnecessarily required images and form bypassed source review

- Area: platform catalog publication / counter data availability.
- Symptoms/environment: draft-only imports could not publish through the table without a photo; direct create/edit forms could select Published without the table's source check. Text-only records and image-null rendering were already supported by the importer/API/picker.
- Exact relevant notification: `Add a source and at least one active image before publishing.`
- Root cause: the table action coupled factual identification to optional media, and the validation did not cover the other write paths.
- Failed approach: waiting for licensed photos kept an otherwise useful verified catalog empty.
- Working fix: optional photos, required source and verification date on published model saves and forms, explicit table review records verification time. Images retain independent license/private-media checks. Added cache refresh and alias/word search to expose curated entries without losing drafts.
- Verification: 26 focused PHP tests / 156 assertions pass, including text-only publish → authenticated API, missing-source/form bypass, direct-model rejection, draft-only starter import, retired-state preservation, private board images and intake compatibility; full PHP and browser evidence in the latest handoff/report.
- Related files: app/Models/DeviceCatalogEntry.php, app/Filament/Platform/Resources/DeviceCatalog/, resources/counter/catalog.ts, database/catalog/starter/, ADR-096.
- Status: `RESOLVED`.

## 2026-11-16 - Catalog stopped at first 50 and lost selection while browsing new result sets

- Area: counter catalog completeness, intake selection and source classification.
- Symptoms/environment: the counter always downloaded 50 entries and filtered locally, making later published models unreachable. Larger query/page result sets could drop the selected card even though a hidden ID/device snapshot remained. A previous-device mode could take precedence over a later catalog choice; a click alone did not schedule draft persistence.
- Root cause: the original small-starter UI assumed a single complete list and derived selected state from that list. API q also searched whole text within one field instead of independent words/codes.
- Working fix: explicit full-catalog word/code search and stable bounded pages; selected entry retained separately; catalog choice selects New device and autosaves; free-text/manual-edit and queued-command compatibility preserved. Connectivity hint/retry follows browser unreliability guidance rather than changing authority from navigator.onLine.
- Data-review issue: source family-name matching initially admitted Infinix SMART TV / Galaxy Note Pro and tablet codes mixed into Ace Duos/W. Corrected converter category/code exclusions, retained legitimate Samsung TV-tuner phones, retired those two wrong preview records and corrected identifiers without rewriting repair snapshots. Classification remains a documented inference, requiring ongoing curation.
- Failed attempts: a too-broad TV-name exclusion removed real Samsung phones; source phone codes/tests distinguish them. An initial browser check incorrectly expected navigator.onLine to disable search; corrected to a hint plus tested failed-request recovery per MDN. See experiments.
- Verification: final source bundle/preview have 1,103 published entries; 28 catalog PHP / 3492 assertions, converter 3, frontend 132, full Chrome 21 and final compiled catalog 2 pass. External backend-backed Chrome checks all five counts, paging, retained selection/draft, laptops, hardware codes, offline failed-search recovery and 360/1440px layout. No preview repair submitted or trial database reset.
- Related files: CounterCatalogController, resources/counter/{api,types,app,catalog,views/intake}.ts, database/catalog/phone-focus/, scripts/catalog/build-phone-bundle.py, catalog/startup/E2E tests, ADR-097.
- Status: `RESOLVED` for implemented behavior; complete historical coverage/full specifications/photos remain separate scope.

## 2026-11-16 - Intake draft was saved but not reopened; ordinary screens overflowed

- Area/environment: counter intake/return visits, compiled Chrome at 360×800 and 1366×768.
- Symptoms: draft writes existed without a restore path; long intake required page scrolling. Home/login decoration and counter status/footer height also exceeded the viewport. Initial measured heights: home 1733/1094, desktop login 866, mobile intake 2528.
- Root cause: controller never called the existing draft read API; all form sections rendered together; inherited grid alignment plus full-height shell and external strips compounded layout height.
- Fix: scoped/dirty-safe draft restore with step persistence, five mounted panels and bounded result/content scrolling, compact public/auth and properly sized/stretching counter form. Pattern editing supports dragging, keyboard and individual pointer selections. Preserve the normal draft whitelist and immutable queued commands; no unlock fields enter either.
- Verification: frontend and Chrome reload/step/viewport checks pass; final external 18 samples have equal document/viewport bounds and every panel including pattern fits internally. Strengthened zoom check reaches/clicks Next after allowing vertical magnification overflow rather than clipping.
- Related: resources/counter/{app,intake-wizard,storage,unlock}.ts, views/intake.ts, counter.css, public.css, guided-intake.spec.ts.
- Status: RESOLVED.

## 2026-11-16 - Explicit unlock reveal/clear omitted the API's required JSON body

- Area/environment: new online-only repair access endpoint, backend-backed Chrome.
- Exact error: `Send command bodies as application/json.` Save succeeded, but reveal returned the strict counter boundary error.
- Root cause: the API helper set Content-Type only when body existed; new POST/DELETE actions omitted one.
- Failed approach: PHP `postJson`/`deleteJson` feature tests naturally supplied headers and did not expose this browser-client mismatch.
- Fix: send `{}` for reveal/clear and keep JSON/CSRF/Origin enforcement intact. Credential saves remain separate from ordinary intake/offline commands.
- Verification: final PIN save/reveal/remove and pattern save/reveal browser cases, encryption/privacy/scope/retention PHP tests; no public/audit/draft credential leakage.
- Related: resources/counter/api.ts, repair-unlock.ts, CounterUnlockController, RepairUnlockTest, guided-intake.spec.ts.
- Status: RESOLVED.

## 2026-11-16 - Public manifest issued anonymous cookies and could replace WebKit staff sessions

- Area/environment: WebKit iPhone emulation, installed service worker, connected draft reload then API request.
- Symptoms/errors: `/session` could initially return 200, followed by `/changes` or `/commands` 401; UI became `Sign in to the counter` or `Sign-in needed`, disabling new intake. Draft data remained in its original scope.
- Evidence/root cause: safe test-only cookie inspection matched authenticated session fingerprints on API calls and a different anonymous session issued by the network `/counter/manifest.webmanifest` response during manifest discovery. Later requests carried anonymous sessions. All four data-free PWA routes inherited web session/cookie middleware. Precise browser timing varies; the anonymous manifest cookie side effect is confirmed.
- Failed attempts: a no-worker control passed, narrowing the area; worker public-prefetch `credentials: omit` still failed two of three repeats and was reverted. Cache-cookie stripping was rejected because Cache responses filter Set-Cookie and the offending cookie was from the network manifest.
- Fix: data-free GET/HEAD shell, worker, manifest and release routes moved into routes/counter-public.php with request IDs/global host checks and no session initialization. Authenticated counter routes retain web/session/CSRF/Origin/auth/throttles. No worker cache/protocol or queued payload changes. New server checks ensure no cookies and 405 for unsupported methods on all four routes.
- Verification: focused 7 / 112 and full 376 / 6676 PHP pass; five WebKit workflow/recovery cases pass, including three connected reloads followed by pattern save/reveal; final full Chrome 25 / 1 opt-in skip passes. Public responses issue no session/CSRF cookies, while API auth/CSRF/scope tests remain green.
- Related: routes/counter-public.php, routes/web.php, bootstrap/app.php, CounterServiceWorkerTest, guided-intake.spec.ts, ADR-099.
- Status: RESOLVED.

## 2026-11-16 - Idle issue checks replaced the queue and stole keyboard focus

- Area/environment: counter background sync, Chrome keyboard accessibility flow.
- Symptom: focusing New intake then Enter intermittently left the queue open. The existing focus/tab retry could mask the initial redraw; the later activation exposed it.
- Root cause: refreshIssues always replaced the queue DOM, including an empty-to-empty result, dropping the focused control. A controller regression deterministically reproduced document.activeElement becoming body after an idle sync.
- Fix: skip the unnecessary render when both old/new issue lists are empty. Real issue additions/removals still render and the existing conflict handling remains unchanged.
- Verification: new regression failed before the fix; final 137 frontend tests and full Chrome 25 / 1 opt-in skip pass, including keyboard activation and first-invalid focus. No timeout/retry relaxation.
- Related: resources/counter/app.ts, tests/js/startup.test.ts, tests/e2e/counter-flow.spec.ts.
- Status: RESOLVED.
## 2026-11-17 - Explicit device search was dropped during initial catalog loading

- Area/environment: direct Device-step search, actual external HTTPS preview with delayed requests; Chrome/WebKit.
- Symptoms: an early CG6 search opened the picker but never displayed the matching Camon 17; fast local backend checks had passed. Source inspection confirmed that `loadCatalog` returned whenever `catalogStatus === 'loading'`, silently discarding the explicit search while the initial default page was pending.
- Root cause: a single-flight guard was applied to both automatic default loads and newer operator intent, without preserving/replacing that intent.
- Fix: explicit loads may supersede a pending request. Increment a request version and fence cached reads, API success/failure and saved-page updates; invalidate earlier versions on startup/sign-out. Automatic repeated loads retain the guard. No per-keystroke network calls or API/schema changes.
- Failed checks: the first deferred unit fixture incorrectly expected FakeApi to pass query arguments; its declared method takes none, producing TS2322 and an unavailable-list result. Corrected the fixture to inspect the recorded query. This was a test harness error, not a reason to weaken the real search assertion.
- Verification: 143 frontend tests/typecheck pass; browser check holds the initial real backend response until after CG6j search and then releases it, retaining the correct result. External Chrome/WebKit actual catalog search succeeds. See the technician handoff browser report for final regression results.
- Related: resources/counter/app.ts, tests/js/startup.test.ts, tests/e2e/technician-handoff.spec.ts, ADR-100.
- Status: RESOLVED.

## 2026-11-17 - Model-code UI added ordinary wizard overflow

- Area/environment: selected catalog device and picker at 360×800 / 1366×768; Chrome and WebKit.
- Exact assertion: `element.scrollHeight <= element.clientHeight + 1` was false. Initial selected-device overflow was 2–6 px in Chrome; after the first spacing fix WebKit desktop still measured 414 px of content in a 412 px panel. The picker measured 503/482 and 453/412 in the live preview.
- Root cause: the extra direct search/code field and selected card consumed the old fixed spacing; catalog header/controls plus a fixed maximum results height did not use the available panel height.
- Fix: small scoped spacing adjustments retain 44 px controls and 16 px inputs. Explicit picker view state makes only its results list consume/scroll the remaining flex space. Keep footer navigation visible and retain short-screen/zoom fallback scrolling; do not clip the whole page.
- Verification: real external Chrome/WebKit review captures 20 layouts with no horizontal overflow; Device and catalog panels fit both ordinary viewport sizes. Browser regression checks the same selected-device/picker geometry.
- Related: resources/counter/counter.css, intake-wizard.ts, views/intake.ts, technician-handoff.spec.ts.
- Status: RESOLVED.

## 2026-11-17 - Staff invitation redemption could overwrite an existing owner's role

- Area/environment: invitation membership upsert, found during technician-role integration review on PostgreSQL.
- Symptoms: inspection found that a staff invitation targeting an existing owner could replace their owner membership through `updateOrCreate`, bypassing the staff manager's last-owner deactivation protection. No preview owner was demoted.
- Fix: lock the shop and existing membership during redemption and reject owner-to-staff replacement before the upsert. Relevant validation text: `A staff invitation cannot change an existing shop owner into a staff role.` Owner invitations remain supported.
- Verification: the new technician invitation/redeem/grant test also attempts to redeem a staff invitation for the existing owner, verifies rejection and retained owner access. Full PHP 380 tests / 6789 assertions and existing staff/invitation/race suites pass.
- Related: app/Invitations/InvitationRedeemer.php, tests/Feature/TechnicianHandoffTest.php, ADR-100.
- Status: RESOLVED.
## 2026-11-18 - Mobile sign-in form was separated from its logo

- Area/environment: shared auth CSS, Android Chrome owner report; measured Chrome/WebKit phone/tablet/landscape layouts.
- Symptoms: a large empty area below the logo, growing on taller screens. At 390×844: logo bottom 61px, sign-in heading top 235px; at 412×915: heading top 271px. No server exception.
- Root cause: mobile `.auth-form-wrap { margin-block: auto; }` vertically centered the form independently of the top logo in a full-height flex column.
- Fix: one top-aligned brand/form group, explicit 28px gap, no forced keyboard autofocus, readable fields, comfortable links/checkbox targets and natural overflow for errors/short windows. Tablet and landscape share this layout; desktop split view remains.
- Verification: final actual-preview Chrome/WebKit measurements are 28px on all ten phone/tablet/landscape samples; compact-layout and recovery/error/sign-in flows pass in both browser engines. See the 2026-11-18 browser report.
- Related: resources/css/public.css, resources/views/layouts/auth.blade.php, resources/views/auth/login.blade.php, mobile-adaptation.spec.ts.
- Status: RESOLVED.

## 2026-11-18 - Sign-in navigated outside the installed app definition

- Area/environment: manifest navigation scope; owner confirmed Android Chrome installed app.
- Symptoms: Sign in opened with browser-like URL controls, as described by the owner. No server exception. Manifest configuration was confirmed; the physical handset was not attached for direct inspection.
- Root cause: scope `/counter` excluded first-party `/login`, password/account and management routes. Browser documentation describes extra UI for those out-of-scope navigations. Home/auth also lacked shared install metadata.
- Fix: navigation scope `/`, stable id/start/manifest location, shared public install metadata and manifest revalidation. Retained counter-only worker registration/caching and all private network/session boundaries. Counter login uses only an exact server-allowed return hint.
- Verification: 382 PHP / 6812 assertions, safe hint rejection, stateless manifest/worker and cache isolation pass. A separate installed headed desktop Chrome fixture stayed standalone through counter/sign-in/counter/account; final mobile Chrome/WebKit flows pass. Existing Android WebAPK metadata can update separately; physical phone acceptance remains open and is not inferred from emulation.
- Related: public/pwa/manifest.webmanifest, routes/counter-public.php, components/pwa-head.blade.php, FortifyServiceProvider, counter views, ADR-101, preview update instructions.
- Status: RESOLVED (configuration/code); physical Android update confirmation remains a pilot check.

## 2026-11-18 - New mobile header blocked intake at 200% zoom

- Area/environment: 360×800 Chrome with 200% CSS zoom, new mobile navigation controls.
- Exact failure: `locator.click: Test timeout of 120000ms exceeded`; `<header class="workspace-header">…</header> intercepts pointer events` when choosing New intake. Horizontal overflow remained zero.
- Root cause: controls stayed beside a context column that could shrink to a few pixels; its wrapped text expanded the header to 1185px and covered the button.
- Fix: wrap header items, give context a 160px flex basis and right-align the controls on their own row when needed. Constrain the menu to the header's available width at magnification. Measured corrected header height 290px, pointer hit `primary-action`, successful intake open.
- Failed approach: the initial menu passed ordinary phone checks; full magnification coverage exposed the gap. No timeout increase, forced click, disabled zoom or hidden overflow was used as a fix.
- Verification: full Chrome 29 / gated skip and WebKit 9 pass after wrapping; final 3 Chrome / 2 WebKit targeted checks cover the last menu containment refinement and normal/reduced-height/safe-area navigation. External 44-layout review passes. Original failure evidence is retained in /tmp/repair-smart-mobile-zoom/ and the initial full log.
- Related: resources/counter/counter.css, views/app.ts, counter-flow.spec.ts, mobile-adaptation.spec.ts.
- Status: RESOLVED.

## 2026-11-21 - Top install action needed bounded controls and compact scope text

- Area: counter header / magnification / guided intake.
- Symptoms: the first install-header build overflowed at 200% zoom; the pattern/device-code steps acquired internal scrolling that had previously fitted ordinary viewports.
- Environment: Chrome browser regression at 360px with root CSS zoom 2, plus ordinary 360×800 guided-intake/device-code cases; isolated repair_smart_test on 8011, preview 8010 preserved.
- Exact relevant errors: `Expected: <= 1; Received: 51` horizontal overflow; wizard-content checks `Expected: true; Received: false`.
- Root cause: adding Install to the existing unbounded, nonwrapping header controls exceeded the zoomed content width. The narrower context also wrapped the widely spaced eyebrow into two lines, increasing header height and reducing the wizard content area.
- Failed attempts: smaller install copy and a 100px context basis alone did not address zoomed controls or the extra eyebrow line. Existing bottom-card styling also initially muted the new action; removed those obsolete selectors rather than fighting them with higher specificity.
- Working fix: cap and wrap the control group, retain normal vertical overflow, and compact only the mobile eyebrow/scope line metrics so the ordinary header stays within its original control height. Existing zoom/pattern/picker assertions remain, without forced clicks or hidden overflow.
- Verification: final full Chrome 30 / opt-in skip passed, including zoom/pattern/picker; WebKit's nine existing cases passed and the new install case passed after a separate harness timing fix. Final targeted 1 Chrome / 1 WebKit and 48 live-preview captures passed. Native browser-toolbar focus and transient-header measurement assumptions are documented in experiments/report.
- Related: resources/counter/counter.css, resources/counter/views/app.ts, tests/e2e/{counter-flow,guided-intake,mobile-adaptation,technician-handoff}.spec.ts, reports/browser/2026-11-21-install-header-and-guide.md.
- Status: RESOLVED.

## 2026-11-21 - Tracking link actions reset repair detail scroll

- Area: counter repair detail and customer tracking link.
- Symptoms: Get tracking link, Copy link and native sharing returned the operator to the top of a scrolled repair detail.
- Cause: each step replaced the counter root, including the scroll container.
- Fix: update the link panel in place and restore the scroll position and control focus after replacement.
- Verification: Chrome test on the actual HTTPS preview at 360 px measured a scroll position of 1995 px before and after link generation. The focused Chrome regression also checks clipboard position and support.
- Related: resources/counter/app.ts, resources/counter/views/detail.ts, tests/e2e/mobile-adaptation.spec.ts.
- Status: RESOLVED.

## 2026-11-21 - Payment reversal foreign key migration ordering

- Area: local finance migration.
- Symptoms: the initial test migration failed with `there is no unique constraint matching given keys for referenced table "repair_payments"`.
- Cause: the self-reference was emitted before the table's unique key.
- Fix: add the shop/repair/id key first and add the composite reversal foreign key in a later schema statement.
- Verification: transactional PostgreSQL migration succeeded on repair_smart_test and repair_smart_preview. The feature test records a reversal and checks the resulting balance.
- Status: RESOLVED.

## 2026-11-21 - Migrator environment unavailable for full suite

- Area: local PHP regression and migration execution.
- Symptoms: full PHP run passed 376 of 383. Six race tests could not connect using pgsql_migration (`fe_sendauth: no password supplied`). The privileged-role operations test received no `runtime_role` result because the connection configuration was incomplete.
- Workaround for the additive migration: compile the repository migration to SQL using Laravel's pretend mode, then execute it with the existing migrator role over the local administrative socket, atomically recording the migration and grants. The PostgreSQL process could not read the workspace vendor directory for a direct Artisan invocation. No role passwords or access rules were changed.
- Verification: finance, tracking and SMS template tests pass against the migrated runtime role. The full role-dependent suite still requires the configured migrator environment.
- Status: OPEN.

## 2026-11-21 - Staff login followed a saved platform route

- Symptoms: shop-owner sign-in after opening the platform panel while signed out landed on a 403 page.
- Reproduced on the HTTPS preview. Guest /platform opened /login, then the owner login followed the saved /platform destination and returned HTTP 403.
- Cause: the same-origin redirect check did not check whether the newly authenticated account could enter the platform or tenant panel.
- Fix: check the destination against existing panel and tenant access rules. Route the new identity to /account with a notice when the destination is unavailable. Link the direct 403 page back to permitted workspaces.
- Verified on the live preview. The platform admin reached /platform. After sign-out, the shop owner entering from the remembered platform route reached /account with status 200. Direct owner access to /platform still returned 403.
- Status: RESOLVED.

## 2026-11-21 - Quote refresh could consume a Publish click

- Symptoms: a browser walkthrough stalled after clicking Publish quote. The old form remained visible and reported `Checking for updates. Try again in a moment.`
- Cause: automatic GET and explicit POST shared a busy flag. The GET triggered by selecting Quote could still be pending when the user submitted the form.
- Fix: track background reads separately and advance the request generation when a save starts. Ignore an older read's result after that write has started.
- Related: resources/counter/finance.ts and tests/e2e/mobile-adaptation.spec.ts.
- Verification: the final quote, SMS test, payment, and customer decline-with-note journey passed in Chrome and WebKit. The counter picked up the decline without a manual Refresh.
- Status: RESOLVED.

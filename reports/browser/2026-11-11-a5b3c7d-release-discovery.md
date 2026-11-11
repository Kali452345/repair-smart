# F10-05 Release Discovery Verification

- Date: 2026-11-11
- Implementation commit: `a5b3c7d` (F10-03/F10-04 checkpoint); F10-05 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, compiled production build
- Owner: Repair Smart engineering
- Scenario: serve conditional release metadata, check it on startup/foreground with a cooldown, prompt once for a newer release, and keep the active cache unchanged.

## Release metadata route

`GET /counter/release.json` serves the build descriptor with:

- `Content-Type: application/json`
- `Cache-Control: no-cache, private`
- Strong `ETag` derived from the descriptor contents
- `Last-Modified` from the descriptor mtime
- `304 Not Modified` for matching `If-None-Match` or `If-Modified-Since`

The route path is configurable for tests (`counter.release_path`) and falls back to `public/build/counter-release.json`. Missing metadata returns 404.

## Client discovery

- Runs at startup, on window focus, on visibility returning to visible, and on `online`.
- Enforces a 30-minute cooldown using public release-check metadata in localStorage.
- Sends conditional headers from the previous ETag/Last-Modified.
- Active release comes from the cached `/build/counter-release.json` descriptor.
- If the response release differs, a single shell-level banner shows:
  - `A new counter version is available. It will install after you finish current work.`
  - `Later` dismisses it.
- `promptedRelease` prevents repeat prompts for the same release; `dismissedRelease` persists the dismissal.
- No cache switch, worker `skipWaiting`, or active-app replacement occurs; F10-06 owns staging/activation.

## Results

| Check | Result |
|---|---|
| Conditional metadata | 200 with ETag/Last-Modified; 304 for matching validators |
| Missing metadata | 404 |
| Startup check | Runs after shell load |
| Cooldown | 30 minutes persisted in localStorage |
| Active release source | Cached build descriptor |
| New release prompt | Banner appears without changing caches |
| Prompt once/dismiss | Later hides and suppresses the same release after reload |
| Warm start | Release check returns 304; asset responses are service-worker/cache-backed, no network asset bodies |
| Active cache stability | Asset cache URLs unchanged after the new-release prompt |
| 360 px layout | Banner, offline strip, install control, and counter fit without overflow |

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=CounterReleaseTest` | 2 tests, 13 assertions passed |
| `npm run test:unit` | 100 tests passed |
| `composer test` | 307 tests, 2323 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 8 Playwright tests passed |
| `npm run build` | Passed; counter CSS 25.76 kB, counter JS 103.06 kB; release `sha256-9ac35...6cca` |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f10-05-tests.log`, `f10-05-lint.log`, `f10-05-build.log`, `f10-05-e2e.log`
- Controller/route: `app/Http/Controllers/CounterReleaseController.php`, `routes/web.php`
- Client: `resources/counter/release.ts`, `resources/counter/main.ts`
- UI: `resources/views/counter/shell.blade.php`
- Tests: `tests/Feature/CounterReleaseTest.php`, `tests/e2e/counter-flow.spec.ts`

## Open issues

- F10-06 owns accepting an update, staging missing assets, pausing claims, switching the active pointer, and reloading.
- F10-07 owns multi-tab acknowledgement and IndexedDB migrations.
- The prompt is informational only; there is no Update action yet.
- Cooldown/prompt-once values may need pilot tuning.
- Physical Android/iOS behavior remains to be checked.
- The Phase 09 real SMS gate remains open under F09-08.
- GitHub Actions remains deferred under ADR-014.

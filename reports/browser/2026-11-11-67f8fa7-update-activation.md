# F10-06 Update Staging and Activation Verification

- Date: 2026-11-11
- Implementation commit: `67f8fa7` (F10-05 checkpoint); F10-06 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, PostgreSQL 18.6, compiled production build
- Owner: Repair Smart engineering
- Scenario: accept an update, preserve drafts/pending work, stage only missing assets, switch the active release pointer atomically, reload, and retain the old build on failure.

## Update flow

1. Release discovery (F10-05) shows one banner with **Update** and **Later**.
2. On **Update**, the controller:
   - Saves an open intake draft to IndexedDB; if the draft cannot be saved, the update aborts before pausing sync.
   - Sets `syncPaused` so no new sync claim starts.
   - Waits up to 10 seconds for an in-flight sync to finish; otherwise aborts with a retryable message.
3. The page sends `STAGE_UPDATE` with the verified descriptor over a `MessageChannel`.
4. The worker:
   - Validates the descriptor (release shape, same-origin `/build/assets/...`, digest/byte metadata).
   - Caches the shell in a release-specific cache (`repair-smart-counter-shell-<release>`).
   - Reuses a globally cached asset only after byte/SHA-256 verification; fetches only missing/changed assets with `no-store`, verifies, then caches.
   - Stores the staged descriptor at `/counter/staged-release/<release>.json`.
   - Replies `UPDATE_STAGED`; it does **not** switch the pointer.
5. The page sends `ACTIVATE_UPDATE` with the release.
6. The worker re-verifies the staged shell and every asset, then writes `/counter/active-release.json` atomically in the meta cache and replies `UPDATE_ACTIVATED`.
7. The page reloads; the worker serves the shell/assets from the pointer’s release-specific shell cache and the global verified asset cache.

Any failure inside staging/activation leaves the previous `/counter/active-release.json` in place. The page shows `The update could not be prepared. Your current version is unchanged.` and resumes sync.

## Cache model

| Cache | Content |
|---|---|
| `repair-smart-counter-meta-v1` | `/counter/active-release.json` pointer and `/counter/staged-release/<release>.json` descriptors |
| `repair-smart-counter-assets-v1` | Global immutable `/build/assets/...` cache shared across releases |
| `repair-smart-counter-shell-<release>` | Per-release generic `/counter` shell |

The global asset cache is safe because every URL is content-hashed and verified against the descriptor before reuse. Per-release shell caches prevent an old tab from being served a new shell.

## Results

| Check | Result |
|---|---|
| Explicit acceptance | Update runs only after clicking **Update** |
| Draft preservation | Open intake draft saved before staging; reload retains it |
| Sync pause | New claims blocked during staging; failed update resumes sync |
| Draft-save failure | Update aborts, sync stays enabled, form remains editable |
| In-flight sync | Waits up to 10 seconds, then asks the user to retry |
| Missing-asset-only fetch | Existing verified assets are reused; only new/changed assets fetch |
| Digest verification | Every staged asset must match `bytes` and SHA-256 |
| Atomic pointer | `active-release.json` switches only after full verification |
| Shell separation | Old/new shells live in different release caches |
| Pending work | Pending intake survives the update and reload |
| Single acceptance | Pending command syncs once after reload; one receipt |
| Failed download | Old pointer retained; old app stays usable and offline-ready |
| Offline readiness | Reflects the active pointer’s shell/assets |
| Update prompt state | Prompt/dismiss state remains in localStorage; active release from pointer |

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=CounterServiceWorkerTest` | 2 tests, 18 assertions passed |
| `composer test` | 307 tests, 2328 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 102 tests passed |
| `npm run test:e2e` | 10 Playwright tests passed |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 105.47 kB; release `sha256-594e0b...ce27f` |

The successful-update flow is a committed Playwright test (`counter stages and activates an update while preserving a pending job and draft`), and the failure flow is `counter keeps the old build when an update asset cannot be downloaded`.

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f10-06-tests-2.log`, `f10-06-lint.log`, `f10-06-typecheck.log`, `f10-06-unit.log`, `f10-06-build.log`, `f10-06-e2e-final.log`
- Worker: `resources/counter/sw.js`
- Client flow: `resources/counter/release.ts`, `resources/counter/app.ts`, `resources/counter/offline.ts`
- State/UI: `resources/counter/types.ts`, `resources/views/counter/shell.blade.php`
- Tests: `tests/e2e/counter-flow.spec.ts`, `tests/js/startup.test.ts`, `tests/Feature/CounterServiceWorkerTest.php`

## Open issues

- Multi-tab acknowledgement, activation messaging, and IndexedDB schema migrations are F10-07.
- The test's “new release” reuses build assets and adds an extra CSS file; it does not deploy a second Vite build. Real deployment must publish the descriptor and all referenced assets together.
- Staging fetches `/counter` at staging time. If the server has not yet deployed the new shell/assets, the descriptor and shell can transiently disagree; the pointer only switches after verification, and activation retries later.
- Old release shell caches and unused global assets are not garbage-collected yet; retention/cleanup belongs to F10-07 or a later maintenance task.
- Claim pause is in-process (`syncPaused`); a second open tab is not yet coordinated (F10-07).
- A 10-second in-flight-sync wait is arbitrary and may need pilot tuning.
- The Phase 09 real SMS gate remains open under F09-08.
- Manual Android/iOS update/offline checks remain.
- GitHub Actions remains deferred under ADR-014.

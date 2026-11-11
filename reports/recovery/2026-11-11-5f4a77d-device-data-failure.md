# F11-04 Device and Data Failure Path Verification

- Date: 2026-11-11
- Implementation commit: `5f4a77d` (F11-03 checkpoint); F11-04 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, PHP 8.4.27 / Laravel 13.42.0, PostgreSQL 18.6
- Owner: Repair Smart engineering
- Scenario: exercise tab close, full storage, cache eviction, expired lease, revoked access, invalid local schema, conflict-blocked queue, and explicit discard; verify safe recovery and clear user-facing states.

## Results

| Failure path | Behavior | Evidence |
|---|---|---|
| Tab close | Pending offline intake survives closing the page; reopening online restores the saved branch and syncs the command once | New E2E `pending offline intake survives a tab close and syncs on reopen` |
| Full storage | Storage quota is a bounded `QUOTA_EXCEEDED` error; the form keeps its entries; the queue stays usable online; the message says local work is preserved and to free space/retry | `storage.test.ts` quota mapping, `startup.test.ts` working-set/draft quota tests, new retry/storage message |
| Cache eviction | Offline readiness never claims `Offline ready` after caches are deleted; reconnect repairs and returns to ready | F10-09 E2E `cache eviction does not report offline ready and recovers when reconnected` |
| Expired lease | Local data is not opened; the UI shows offline access expired; queued work remains retained | `startup.test.ts` lease expiry/clock rollback test |
| Revoked access | Sync stops with a revoked/forbidden issue; pending work stays visible and is not silently deleted; auth pause path covers expired sessions | `sync.test.ts` revoked write/auth expiry; `startup.test.ts` auth pause/revocation |
| Invalid local schema | `SCHEMA_OUTDATED` maps to a reload instruction; the queue stays usable online and exposes Retry storage | New unit `shows a reload action when the local schema is outdated` |
| Queue blocked by conflict | Conflicts/rejections remain in Needs attention with explicit Use server / Retry / Correct actions; no silent discard | Existing `startup.test.ts`/`sync.test.ts` conflict tests, E2E update/draft flow |
| Explicit discard | `Discard local work` requires confirmation and removes the scoped pending command/draft; the notice says it was discarded | New E2E `discard local work requires confirmation and removes pending offline data`; existing unit confirm test |
| Irrecoverable browser loss | Storage-unavailable/failed messages now warn that existing unsynced work may be lost and not to clear browser data; Retry storage is available | New unit `explains possible local data loss and retries device storage` |

## UX changes

- `CounterController::openStorageScope()` maps errors to specific messages:
  - `SCHEMA_OUTDATED` -> reload instruction.
  - `BLOCKED` -> close other tabs and retry; local work remains.
  - `QUOTA_EXCEEDED` -> local work preserved; free space and retry.
  - `UNAVAILABLE`/`FAILED` -> existing unsynced work may be lost; do not clear browser data; online counter remains usable.
- The queue storage-error block now has a `Retry storage` button (`data-storage-retry`), which re-opens the scope and refreshes issues on success.
- The error message is rendered inside the queue (`data-storage-status`) and remains keyboard/touch reachable.

## Test infrastructure note

The full E2E suite now signs in more often, so it hit Fortify's 5/minute login throttle. The limit is configurable via `LOGIN_RATE_LIMIT` (default 5). The E2E Playwright servers set it to 1000 only for their own process; production remains at the default.

## Tests

| Suite | Result |
|---|---|
| `npm run test:unit` | 112 tests passed |
| `npm run test:e2e` | 16 passed, 1 skipped (gated bandwidth harness) |
| `composer test` | 326 tests, 3029 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 112.51 kB; release `sha256-439b0d...` |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f11-04-e2e-final-2.log`, `f11-04-tests-final.log`, `f11-04-lint-final.log`, `f11-04-typecheck-final.log`, `f11-04-unit-final.log`, `f11-04-build-final.log`
- Tests: `tests/e2e/counter-flow.spec.ts`, `tests/js/startup.test.ts`, `tests/js/storage.test.ts`, `tests/js/sync.test.ts`
- UX: `resources/counter/app.ts`, `resources/counter/views/queue.ts`
- Prior evidence: `reports/browser/2026-11-11-377ab93-offline-ready.md` (quota/lease/cold reopen), `reports/browser/2026-11-11-d24abea-connectivity-recovery.md` (cache eviction)

## Residual risks

- Full-storage and invalid-schema paths are unit-tested; a real browser quota/eviction run is still a device check.
- IndexedDB loss cannot be recovered by the app; the warning asks staff not to clear browser data and to use the online counter. There is no local export.
- Conflict-blocked queues are covered by unit/E2E; a real multi-tab conflict campaign is part of the 30-session workload.
- Physical Android/iOS checks and real SMS delivery remain launch gates.
- GitHub Actions remains deferred under ADR-014.

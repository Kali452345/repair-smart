# F10-07 Multi-tab Updates and Local Migrations Verification

- Date: 2026-11-11
- Implementation commit: `10cf16c` (F10-06 checkpoint); F10-07 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, PostgreSQL 18.6, compiled production build
- Owner: Repair Smart engineering
- Scenario: coordinate an update across counter tabs, require positive acknowledgement before the pointer switch, retain old assets, and migrate IndexedDB forward without losing queued work.

## Multi-tab coordination

`resources/counter/tabs.ts` adds a tab coordinator:

- Transport: `BroadcastChannel('repair-smart-counter-tabs')` with a `storage`-event fallback; no coordination when neither exists.
- Presence: each tab announces `tab-hello` on start, replies to hello/state requests, and sends `tab-bye` on `pagehide`. A closed tab is removed and does not defer an update.
- State: a tab reports busy when:
  - an update is already in progress (`syncPaused`),
  - a sync is in flight,
  - a draft is still saving,
  - scoped device storage is not ready.
  - An anonymous tab with no scope is idle; it has no draft or queue to protect.
- Acknowledgement: before staging **and** again before the pointer switch, the initiating tab requests state from every known tab and waits up to 1.5 seconds. Every known tab must positively reply as idle.
- Deferral: a busy tab or a known tab that does not reply aborts the update with `Another counter tab is busy...` or `...did not respond...`; the active pointer is unchanged.
- Activation: after the pointer switch the worker/page broadcasts `update-activated`; other tabs reload and converge on the same active release.
- `announceStaged` informs other tabs that a release is staged but not active.

## IndexedDB migration

- Database version is now **2**.
- The upgrade path is additive and never drops data:
  - Backfills the `scopeKey` index if a store is missing it.
  - Adds a `state` index to `commands` for queue inspection.
  - Writes `schema_version = 2` and `schema_migrated_from = <oldVersion>` to metadata.
- Existing scopes, summaries, drafts, commands, receipts, and cursors are untouched.
- A version-1 database with a pending command upgrades to version 2 with the command intact; a new command can still be added after migration.
- A stale tab connection is closed by `onversionchange`. A later open with the old version fails with `VersionError`; `InvalidStateError`/`VersionError` map to `SCHEMA_OUTDATED` with a reload instruction, so an old tab cannot write a downgraded schema or delete newer data.

## Retention and rollback

- The active pointer now records `previous_release` and `previous_shell_cache`.
- Activation never deletes the previous release shell cache or its global verified assets. The F10-07 browser test asserts both remain after switching.
- No automatic garbage collection runs yet; old shells/assets are retained until a later maintenance policy.
- **Rollback limitation:** IndexedDB is forward-only. The previous bundle cannot open a version-2 database with old version-1 code; it fails closed with `SCHEMA_OUTDATED` rather than corrupting data. A real rollback therefore needs a forward-compatible bundle (or explicit data discard, which loses pending work). The previous shell/descriptor remain cached for a v2-compatible rollback, not for the old v1 binary.

## Results

| Check | Result |
|---|---|
| Idle tabs acknowledge | Two tabs report safe; update proceeds |
| Busy tab | Update defers; active pointer unchanged |
| Unresponsive tab | 1.5 s timeout; update defers; retry succeeds after the tab responds |
| Closed tab | Removed via `tab-bye`; does not defer |
| Pre-stage acknowledgement | Every known tab must reply before staging |
| Pre-switch acknowledgement | Every known tab must reply again before activation |
| Tab convergence | Both tabs end on the new pointer after activation |
| Old assets retained | Previous shell cache and all previous asset URLs remain cached |
| Previous release recorded | Pointer contains `previous_release`/`previous_shell_cache` |
| v1 → v2 migration | Pending command and new command both present |
| Stale schema | `VersionError`/`InvalidStateError` → `SCHEMA_OUTDATED` with reload guidance |
| 360 px layout | No overflow introduced |

## Tests

| Suite | Result |
|---|---|
| `npx vitest run tests/js/tabs.test.ts` | 6 tests passed |
| `npm run test:unit` | 110 tests passed |
| `composer test` | 307 tests, 2328 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:e2e` | 12 Playwright tests passed |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 111.18 kB; release `sha256-2ed27c...e32c` |

The unresponsive-tab Playwright test blocks the second tab's main thread for four seconds, then proves the first attempt defers and a later attempt activates.

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f10-07-tests.log`, `f10-07-lint.log`, `f10-07-typecheck.log`, `f10-07-unit.log`, `f10-07-build.log`, `f10-07-e2e-final.log`
- Coordinator: `resources/counter/tabs.ts`
- Update flow: `resources/counter/release.ts`, `resources/counter/main.ts`, `resources/counter/app.ts`
- Storage migration: `resources/counter/storage.ts`
- Worker pointer retention: `resources/counter/sw.js`
- Tests: `tests/js/tabs.test.ts`, `tests/js/storage.test.ts`, `tests/e2e/counter-flow.spec.ts`

## Open issues

- Old release shell caches and unused global assets have no garbage-collection policy yet. They are retained for safety and should be cleaned with an explicit retention window.
- The 1.5-second acknowledgement timeout is a first value; tune it from pilot devices.
- BroadcastChannel coverage is modern-browser only; the localStorage fallback is best-effort. Both are enhancements to the foreground recovery path, not a replacement.
- A tab that is killed without `pagehide` may remain in `known` until a later request times out; the update retry succeeds after it is gone or reloads.
- Rollback is forward-only as documented above; no automated rollback UI exists.
- Physical Android/iOS multi-tab/update checks remain.
- The Phase 09 real SMS gate remains open under F09-08.
- GitHub Actions remains deferred under ADR-014.

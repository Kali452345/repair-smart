# F08-09 Offline State Transitions and Phase 08 Gate

- Date: 2026-11-11
- Implementation commit: `9b2034f` (F08-08 auth recovery); F08-09 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, `fake-indexeddb`
- Owner: Repair Smart engineering
- Scenario: verify pending, sending, synced, auth-paused, invalid, and conflict states plus unavailable API, interrupted responses, replay, quota recovery, retained refresh data, queue size/timing, and foreground-only sync.

## State matrix

| State | Evidence |
|---|---|
| Pending | Offline intake and dependent status tests; queue pending badge/local reference |
| Sending | SyncRunner marks `syncing` while the request is deferred, then accepted |
| Synced | Receipt/command/summary accepted tests; E2E command reaches `accepted` |
| Auth-paused | Controller pauses, keeps queue, disables writes, exposes same-user sign-in |
| Invalid/rejected | `422` stays on intake form; sync `422`/`403` marks rejected issue |
| Conflict | Sync/detail conflict preserves local intent + server version/status and offers resolution |
| Reset required | Bootstrap refresh retains drafts/commands/pending summaries |
| Identity switch | Synchronized records cleared; pending records remain scoped to the original user |
| Quota/storage failure | Quota mapping and draft/offline-intake failure keep form entries |

## Scenario coverage

| Scenario | Result |
|---|---|
| API unavailable | Offline fallback queue; local intake; status queue |
| Interrupted/lost response | Retry reuses the same operation ID; receipt accepted once |
| Repeated replay | Delta replay is idempotent; exact command replay returns the original receipt |
| Storage quota | `QuotaExceededError` maps to a bounded recovery message; form/draft retained |
| Refresh with retained data | Offline intake survives reload and syncs on reconnect |
| Background Sync unavailable | No service-worker/Background Sync dependency; startup, online, focus, and manual triggers cover foreground sync |
| Queue response | Bootstrap working-set response is 1,555 bytes in the API contract fixture; the local queue renders that bounded set |
| Browser timing | Owner end-to-end flow ~3.7s; offline reconnect sync ~2.7s on the local host (contention-dependent) |

## Tests

| Suite | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 78 tests passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 94.54 kB, counter CSS 24.46 kB |

## Gate

The Phase 08 gate is complete locally:

- Offline storage, lease, drafts, optimistic intake, durable dependent commands, single-writer sync, reconciliation, explicit conflict handling, identity/auth recovery, and foreground retry are implemented and tested.
- Pending, sending, synced, auth-paused, invalid, and conflict states have direct tests.
- Full offline navigation/installability and service-worker caching remain Phase 10, as planned.
- CI remains deferred under ADR-014.

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f08-09-tests.log`, `f08-09-lint.log`, `f08-09-npm-check.log`
- State tests: `tests/js/sync.test.ts`, `storage.test.ts`, `startup.test.ts`, `commands.test.ts`
- Browser flows: `tests/e2e/counter-flow.spec.ts`
- Phase 08 gate: `docs/verification-and-release.md`

## Open issues

- Background Sync is intentionally not relied on; foreground triggers require an open/foregrounded counter.
- The host is memory-constrained; Playwright uses IPv4, generous timeouts, and an anonymous warm-up.
- Full offline navigation/installability is Phase 10.
- GitHub Actions remains deferred under ADR-014.

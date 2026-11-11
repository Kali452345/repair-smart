# F08-04 Durable Status Queue and Dependency Verification

- Date: 2026-11-11
- Implementation commit: `c8ca713` (F08-03 offline intake); F08-04 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, `fake-indexeddb`
- Owner: Repair Smart engineering
- Scenario: persist status commands with predicted versions and predecessor links, chain statuses behind a pending intake, and prove dependent gating stays per-repair.

## Results

| Check | Result |
|---|---|
| Durable online status | Command is stored before send, marked `syncing`, then `accepted` with a receipt |
| Durable online intake | Accepted intake command and receipt persist so later statuses can use it as an accepted base |
| Offline status queue | A failed/absent connection leaves the command `pending` and updates the optimistic summary |
| Predicted version | Uses the accepted detail version plus pending status commands for the repair |
| Predecessor link | A new status depends on the latest pending command for that repair |
| Intake chaining | A status after a pending intake is not ready until the intake is accepted |
| Two-step chain | A second status waits for the first status to be accepted |
| Unrelated repair | A ready command for another repair is not blocked by a stalled predecessor |
| Controller gating | A dependent status queues locally without calling the API; its `expectedVersion` is the next version |
| Version conflict | Command state becomes `conflict`; UI keeps intent and current server values |
| Validation/access rejection | Command state becomes `rejected`; UI shows the correction/access message |

## Tests

| Suite | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 57 tests passed (6 command-ordering tests) |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 72.97 kB, counter CSS 24.14 kB |

## Evidence

- Unit logs: `/home/ubuntu/.cache/opencode/f08-04-npm-check.log`
- Command ordering: `tests/js/commands.test.ts`
- Controller queue tests: `tests/js/startup.test.ts`
- Browser flows: `tests/e2e/counter-flow.spec.ts`

## Open issues

- The single-writer sync runner, retry/backoff, and crash recovery are F08-05.
- Receipt/delta reconciliation and stale-response ordering are F08-06.
- Conflict resolution and rejected-intake correction are F08-07.
- Expiry/logout recovery is F08-08.
- Pending local repairs still cannot open a detail view until they sync.
- GitHub Actions remains deferred under ADR-014.

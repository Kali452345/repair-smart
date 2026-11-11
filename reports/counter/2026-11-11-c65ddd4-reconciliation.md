# F08-06 Receipt and Delta Reconciliation Verification

- Date: 2026-11-11
- Implementation commit: `c65ddd4` (F08-05 sync runner); F08-06 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, `fake-indexeddb`
- Owner: Repair Smart engineering
- Scenario: accept a queued command with its receipt/summary/cursor in bounded transactions, pull delta pages, protect newer versions, and recover from `RESET_REQUIRED` without losing pending work.

## Results

| Check | Result |
|---|---|
| Atomic command completion | Receipt, accepted state/fence, and summary commit in one IndexedDB transaction |
| Delta transaction | Summaries and cursor advance in one transaction; the metadata timestamp records the pull |
| Idempotent replay | Reapplying the same delta page leaves the summary and cursor unchanged |
| Older version protection | An older server projection is skipped; the newer summary and cursor are retained |
| Cursor monotonicity | An older page cursor cannot move the cursor backwards |
| Removal projection | A newer removal deletes the scoped summary |
| Page loop | The runner pulls pages until `has_more` is false (safety cap 100 pages) |
| RESET_REQUIRED | Fetches a fresh bootstrap, preserves drafts/commands/pending summaries, and reports reset retention |
| Pending retention | Drafts, pending commands, and pending summaries survive delta application and bootstrap reset |
| Pending status protection | A server change older than or equal to a pending local version does not overwrite the local intent |
| Sync receipt path | The runner uses the atomic completion path and keeps claim fencing |

## Tests

| Suite | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 68 tests passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 83.07 kB, counter CSS 24.14 kB |

## Evidence

- Unit logs: `/home/ubuntu/.cache/opencode/f08-06-npm-check.log` (final check)
- Delta storage tests: `tests/js/storage.test.ts`
- Runner reset/page tests: `tests/js/sync.test.ts`
- Browser flows: `tests/e2e/counter-flow.spec.ts`

## Open issues

- Conflict/rejected-command resolution and winner selection remain F08-07.
- Reauthentication/logout recovery is F08-08.
- The local store does not yet surface a settings-revision-changed prompt; F08-07/F08-08 can add it.
- A true crash-injection test (killing the tab mid-transaction) is represented by the atomic transaction and replay tests, not a process kill.
- GitHub Actions remains deferred under ADR-014.

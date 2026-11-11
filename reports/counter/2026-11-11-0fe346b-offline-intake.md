# F08-03 Offline Intake and Pending Local Job Verification

- Date: 2026-11-11
- Implementation commit: `0fe346b` (F08-02 bootstrap/lease); F08-03 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, `fake-indexeddb`
- Owner: Repair Smart engineering
- Scenario: create an intake with the API unavailable, persist an immutable command and optimistic summary atomically, reload the stored data, and confirm there is no confirmed tracking link.

## Results

| Check | Result |
|---|---|
| Local IDs | Browser generates repair and operation UUIDs |
| Atomic local intake | Draft deletion, pending command, and optimistic summary commit in one IndexedDB transaction |
| Local reference | `LOCAL-<6 hex>` displayed in the queue |
| Pending state | Queue shows `Pending sync · local reference` |
| No false link | Pending row exposes no detail/status/share panel or tracking URL |
| Offline reload | Closing/reopening the storage layer restores the pending command and summary |
| Online bootstrap preservation | A later server bootstrap keeps a pending local summary alongside server rows |
| Offline submit | With the API unavailable, the form saves locally and returns to the queue |
| Retryable online failure | A network/5xx intake failure falls back to the local command |
| Non-retryable failure | `422 VALIDATION_FAILED` stays on the form and creates no local command |
| Reload UI | F08-05 later superseded this: reconnect/reload now syncs the pending job automatically |
| Online path | Normal online intake still uses the server receipt and opens job detail |

## Tests

| Suite | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 49 tests passed (8 storage tests) |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 66.99 kB, counter CSS 24.14 kB |

## Evidence

- Unit logs: `/home/ubuntu/.cache/opencode/f08-03-npm-check.log`
- Storage tests: `tests/js/storage.test.ts`
- Controller tests: `tests/js/startup.test.ts`
- Browser flow: `tests/e2e/counter-flow.spec.ts` (offline intake reload scenario)
- E2E runner: `scripts/run-e2e.sh`

## Superseding change

F08-05 adds the sync runner and startup/online/focus triggers. On reconnect/reload, the pending intake is now accepted automatically; the current E2E asserts the command reaches `accepted` and the pending marker disappears.

## Open issues

- Pending local jobs cannot open a detail view or public link until they sync; the row explains this.
- Status changes remain read-only offline until F08-04 adds durable dependent commands.
- No sync runner, receipt/delta reconciliation, or conflict resolution exists yet.
- Draft autosave exists, but restoring a partially completed draft is not part of this task.
- GitHub Actions remains deferred under ADR-014.

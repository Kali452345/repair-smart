# F08-07 Conflict and Rejection Resolution Verification

- Date: 2026-11-11
- Implementation commit: `f8fc815` (F08-06 reconciliation); F08-07 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, `fake-indexeddb`
- Owner: Repair Smart engineering
- Scenario: surface unsynced conflicts/rejections, show server state beside local intent, resolve with server state or a replacement operation, and correct a rejected intake without mutating it.

## Results

| Check | Result |
|---|---|
| Error records | Conflict/rejection commands store code, message, fields, and details |
| Issues UI | Queue shows `Needs attention`, local intent, error code, server version/status, and attempt number |
| Use server state | Marks the issue resolved, closes dependent commands for re-entry, refreshes bootstrap/detail |
| Replacement | Status issues reopen the current detail; intake issues reopen the intake form |
| Rejected intake correction | Form prefilled from the old payload; submission uses new operation/repair IDs and leaves the old command/payload untouched |
| Attempts | Original attempt counts are preserved on the resolved/rejected commands |
| Dependent handling | Dependent commands are rejected with `PRECEDING_COMMAND_*` and surfaced as issues rather than silently sent |
| Detail conflict | Existing conflict panel now offers both Reload latest and Use server state |
| Sync conflicts | SyncRunner stores typed conflict details on the command |
| No silent overwrite | Conflict state is visible and blocks dependent commands until explicit resolution |
| Two-device behavior | Server concurrency is covered by F04 tests; the client resolves one conflict deterministically without overwriting the newer version |

## Tests

| Suite | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 71 tests passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 91.16 kB, counter CSS 24.14 kB |

## Evidence

- Unit logs: `/home/ubuntu/.cache/opencode/f08-07-npm-check.log`
- Storage resolution test: `tests/js/storage.test.ts`
- Controller issue tests: `tests/js/startup.test.ts`
- Runner conflict test: `tests/js/sync.test.ts`
- Browser flows: `tests/e2e/counter-flow.spec.ts`

## Open issues

- A real two-browser simultaneous conflict E2E remains a later browser-stress test; deterministic client fixtures plus the F04 server concurrency tests cover the current contract.
- Resolution currently closes dependent commands for re-entry rather than automatically replaying them; this is explicit and safe.
- Reauthentication and logout/revocation recovery are F08-08.
- GitHub Actions remains deferred under ADR-014.

# F08-01 Versioned IndexedDB Storage Verification

- Date: 2026-11-10
- Implementation commit: `a63b0db` (F07-07 gate); F08-01 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, `fake-indexeddb` for unit tests
- Owner: Repair Smart engineering
- Scenario: versioned browser storage, one active shop/branch namespace, draft persistence, and storage-failure recovery.

## Schema

Database `repair-smart-counter`, version 1:

| Store | Purpose |
|---|---|
| `metadata` | Schema version and active scope key |
| `scopes` | Authorized user/shop/branch scope records |
| `summaries` | Scoped repair summaries, indexed by `scopeKey` |
| `drafts` | Scoped intake drafts, indexed by `scopeKey` |
| `commands` | Scoped immutable/pending operations, indexed by `scopeKey` |
| `receipts` | Scoped accepted-operation receipts, indexed by `scopeKey` |
| `cursors` | Per-scope branch cursor, settings revision, and lease metadata |

Scoped keys are `userId|shopId|branchId`, and record keys add the record ID. One scope is active at a time; `openScope()` persists the active key and `closeScope()` clears only the active pointer.

## Results

| Check | Result |
|---|---|
| Schema creation/migration | Version 1 stores are created on first open |
| Reopen persistence | Drafts and `schema_version=1` survive a close/reopen |
| Branch isolation | Alpha Main records are invisible from Alpha Annex |
| Shop isolation | Beta records are invisible from Alpha |
| Scope requirement | Scoped reads/writes fail with `SCOPE_REQUIRED` before `openScope` |
| Clear scope | Clearing Alpha Main keeps Alpha Annex data |
| Quota mapping | `QuotaExceededError` maps to `QUOTA_EXCEEDED` with a recovery message |
| Unavailable storage | Missing IndexedDB maps to `UNAVAILABLE`; online startup continues |
| Draft autosave | Typed intake fields save after a short debounce |
| Draft cleanup | Successful intake deletes the draft; a pending timer cannot re-save it |
| Storage failure | Form values remain, draft status shows failure, and the error banner appears |
| Scope switch | Controller opens the new user/shop/branch namespace |
| Sign-out | Controller closes the active storage scope |
| Real browser namespace | Playwright confirms the IndexedDB active key contains Alpha Main, not Alpha Annex |

## Tests

| Suite | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 39 tests passed (5 storage tests) |
| `npm run test:e2e` | 3 Playwright tests passed in Chrome |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 59.85 kB, counter CSS 24.04 kB |

## Evidence

- Unit logs: `/home/ubuntu/.cache/opencode/f08-01-npm-check.log`
- E2E seed and browser checks: `tests/e2e/seed.php`, `tests/e2e/counter-flow.spec.ts`
- Storage tests: `tests/js/storage.test.ts`
- Controller storage tests: `tests/js/startup.test.ts`

## Open issues

- Repair summaries, bootstrap working sets, and leases are stored in the schema but are not yet rendered or synchronized; F08-02/F08-03 add that behavior.
- Quota exhaustion is covered by error mapping and a simulated draft failure, not by filling a real browser quota.
- The sync runner, dependent command ordering, and conflict resolution are F08-04 through F08-07.
- GitHub Actions remains deferred under ADR-014.

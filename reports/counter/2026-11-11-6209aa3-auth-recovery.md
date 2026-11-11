# F08-08 Expiry, Logout, and Revocation Recovery Verification

- Date: 2026-11-11
- Implementation commit: `6209aa3` (F08-07 conflict resolution); F08-08 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, `fake-indexeddb`
- Owner: Repair Smart engineering
- Scenario: pause after auth loss, retain pending work for the same user, clear synchronized data on identity switch, require confirmation to discard, and reject revoked branch writes after reconnect.

## Results

| Check | Result |
|---|---|
| Auth pause | Sync `401`/`419` sets `authPaused`, keeps the queue visible, and offers a same-user sign-in link |
| Pending retention | Auth-paused commands stay pending; reauthentication as the same user resumes sync |
| Identity switch | First identity sets `last_user_id`; a different user clears non-pending summaries, cursors, receipts, and accepted/resolved commands |
| Pending lock | Pending/conflicting commands, drafts, and pending summaries remain keyed to the original user scope |
| Cross-user isolation | The second user's active scope lists no prior summaries, commands, or drafts |
| Same-user return | Pending command/draft/summary remain available after switching back |
| Explicit discard | Queue action requires `window.confirm`; cancellation leaves work intact; confirmation clears drafts/commands/receipts/pending summaries |
| Revoked writes | Sync `403` marks the command rejected with `FORBIDDEN`; it is not retried silently |
| Auth stop | Sync `401` stops the run and leaves the command pending |
| Bootstrap revocation | Existing 403/404 scope handling still denies local fallback summaries |
| Browser regression | All four compiled-build Playwright flows pass |

## Tests

| Suite | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 76 tests passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; counter JS 94.41 kB, counter CSS 24.46 kB |

## Evidence

- Unit logs: `/home/ubuntu/.cache/opencode/f08-08-npm-check.log`
- Identity/discard tests: `tests/js/storage.test.ts`
- Auth/revocation runner tests: `tests/js/sync.test.ts`
- Controller auth/discard tests: `tests/js/startup.test.ts`
- Browser flows: `tests/e2e/counter-flow.spec.ts`

## Bug caught and fixed

The first implementation called `prepareIdentity()` before `openScope()`, but that method used the active-scope getter and failed with “Open a shop and branch before using device storage.” The compiled E2E caught it; identity preparation now works before a scope is active. Re-verified with all four browser tests.

## Open issues

- Pending records are isolated by user scope and retained on disk; the pilot still requires a managed browser profile and OS screen lock.
- The counter does not encrypt IndexedDB records at rest beyond the browser profile; do not use shared kiosk profiles.
- Reauthentication returns through the normal login flow and the counter is reopened; a deep-link return to `/counter` remains a UX improvement.
- Full offline navigation/installability is Phase 10.
- GitHub Actions remains deferred under ADR-014.

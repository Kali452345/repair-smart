# F10-04 Offline Readiness and Cold Reopen Verification

- Date: 2026-11-11
- Implementation commit: `49f434e` (F10-02 descriptor); F10-03/F10-04 landed in `b9dc762`
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, compiled production build
- Owner: Repair Smart engineering
- Scenario: show shell-level offline progress/retry/storage feedback, recover a dropped cache, and close/reopen the counter offline into the remembered branch with a valid lease.

## Offline readiness

The shell now has a status strip above the counter root, independent of authentication and branch bootstrap:

| State | Text |
|---|---|
| Checking | `Preparing offline…` |
| Incomplete cache | `Caching counter files…` |
| Ready | `Offline ready` |
| Near capacity | `Offline ready · storage nearly full` |
| Failure | `Offline setup is incomplete. Retry when online.` + Retry |

Readiness checks the shell/meta/assets caches against the release descriptor, sends `RETRY_CACHE` over a `MessageChannel` when incomplete, and treats less than 5 MB free or over 90% usage as a storage warning. Retry is also triggered by `online` and `controllerchange` events. A successful ready state hides the Retry action.

## Cold reopen

On a successful online session, the counter persists:

- The last session payload (staff identity, shops/branches, CSRF token) in IndexedDB metadata.
- The last selected shop/branch per user in IndexedDB metadata.

On a network/5xx session failure, it reopens the saved session and scope; the existing bootstrap cursor/lease then decides whether local data is allowed. Sign-out clears both; a `401`/`419` session clears the saved session.

## Results

| Check | Result |
|---|---|
| Readiness independent of auth | Strip shows `Offline ready` on anonymous `/counter` |
| Cache check | Shell, descriptor, and every descriptor asset required |
| Dropped cache retry | Deleting the asset cache then reloading restores it and returns to `Offline ready` |
| Retry hook | `RETRY_CACHE` replies over the message port |
| Storage warning | Unit test covers low-free and high-usage thresholds |
| Session persistence | Last session/CSRF and scope survive a storage reopen |
| Cold offline reopen | Close online page, go offline, open new `/counter`: Alpha Main opens with offline banner and queue |
| Sign-out | Saved session/scope cleared |
| Expired session | 401 clears saved session and shows sign-in |
| No saved session | Offline start shows the bounded error, not another user's data |
| 360 px layout | Status strip, install control, and counter content fit with zero overflow |

## Tests

| Suite | Result |
|---|---|
| `npm run test:unit` | 100 tests passed |
| `composer test` | 305 tests, 2307 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 6 Playwright tests passed |
| `npm run build` | Passed; counter CSS 25.57 kB, counter JS 100.98 kB; release `sha256-459963...e0f73d` |

## Evidence

- Screenshot: `/home/ubuntu/.cache/opencode/f10-04-offline-ready-360.png`
- Logs: `/home/ubuntu/.cache/opencode/f10-04-tests.log`, `f10-04-lint.log`, `f10-04-build.log`, `f10-04-e2e.log`
- Readiness/retry: `resources/counter/offline.ts`, `resources/counter/pwa.ts`
- Session persistence: `resources/counter/storage.ts`, `resources/counter/app.ts`
- Worker reply: `resources/counter/sw.js`
- Tests: `tests/js/startup.test.ts`, `storage.test.ts`, `offline.test.ts`, `tests/e2e/counter-flow.spec.ts`

## Open issues

- The saved session includes the CSRF token in IndexedDB metadata. It is cleared on sign-out/401 and is not a standalone credential, but the pilot requires a managed browser profile and OS lock.
- An offline reopen uses the last saved identity; another person with the unlocked device could see local data until the lease expires or the previous user signs out. Sign-out before handoff is required.
- Storage-quota feedback is unit-tested with estimates; a real full-disk/browser-quota scenario is not simulated.
- F10-05/F10-06 own release discovery/update activation; the current caches are fixed `-v1`.
- Physical Android/iOS offline checks remain.
- The Phase 09 real SMS gate remains open under F09-08.
- GitHub Actions remains deferred under ADR-014.

# F10-09 Connectivity Recovery and Device Verification

- Date: 2026-11-11
- Implementation commit: `d24abea` (F10-08 checkpoint); F10-09 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27 / Laravel 13.42.0, PostgreSQL 18.6, Chrome 156.0.8078.47, Playwright WebKit 27.2
- Viewports: 360x800 (Chrome flows), Pixel 7 (Chrome mobile emulation), iPhone 13 (WebKit)
- Owner: Repair Smart engineering
- Scenario: foreground-only recovery without Background Sync, cache eviction readiness, and installed-like offline navigation on mobile engines.

## Results

| Check | Result |
|---|---|
| Background Sync dependency | None. The counter registers no Background Sync tags; sync uses startup/online/focus/manual triggers. |
| Foreground recovery | Offline intake stays pending, then syncs after reconnection; command becomes accepted. |
| Cache eviction | Deleting shell/asset/meta caches while offline shows `Offline setup is incomplete. Retry when online.` and exposes Retry. It never shows `Offline ready`. |
| Eviction recovery | Reconnecting fires the online handler, repairs the cache, returns to `Offline ready`, and hides Retry. |
| Installed-like offline navigation (Chrome Pixel 7) | Signed-in counter closes, reopens offline from the cached shell, opens Alpha Main, shows the offline banner and queue. |
| Installed-like offline navigation (WebKit iPhone 13) | Sign-in, SW control, manifest scope/start/standalone, close, offline reopen, Alpha Main queue, offline banner, no horizontal overflow. |
| Update consent | Covered by F10-05/F10-06 browser flows; no automatic switch. |
| No data loss during upgrade | Covered by F10-06/F10-07 flows: pending job + draft survive activation and sync once. |
| Bandwidth | F10-08 budgets pass; see [bandwidth evidence](../bandwidth/2026-11-11-2ed27c-bandwidth.md). |

## Notes

- Background Sync is treated as an unavailable enhancement, not the cross-browser guarantee. `registration.sync.getTags()` is empty in both Chrome and WebKit before and after the pending flow.
- Cache eviction leaves the open page usable; the readiness UI fails closed until the cache is repaired. A full offline reload after eviction cannot render the shell (there is no cache), which is expected.
- Chrome mobile emulation and WebKit use the manifest start URL `/counter`, the same path an installed app opens.
- WebKit was installed with `npx playwright install webkit` and `sudo npx playwright install-deps webkit` on this host. The focused config is `playwright.webkit.config.ts` and runs on port 8011.
- Physical Android/iOS installation, real home-screen launch, storage pressure, and OS-level backgrounding remain device checks before launch.

## Tests

| Suite | Result |
|---|---|
| `npm run test:e2e` | 14 Playwright flows passed; 1 skipped (gated bandwidth harness) |
| `COUNTER_BANDWIDTH=1 npm run test:e2e -- --grep "bandwidth budget"` | 1 passed |
| `npm run test:e2e -- --config=playwright.webkit.config.ts` | 1 WebKit iPhone flow passed |
| `composer test` | 307 tests, 2328 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 110 tests passed |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 111.18 kB; release `sha256-2ed27c...e32c` |

## Phase 10 gate

| Gate item | Status | Evidence |
|---|---|---|
| Manifest/icons/install guidance | Complete | F10-01, ADR-071 |
| Release descriptor | Complete | F10-02, ADR-072 |
| Worker/static cache | Complete | F10-03, ADR-073 |
| Offline readiness/cold reopen | Complete | F10-04, ADR-074 |
| Release discovery | Complete | F10-05, ADR-075 |
| Update staging/activation | Complete | F10-06, ADR-076 |
| Multi-tab coordination/migrations | Complete | F10-07, ADR-077 |
| Bandwidth budgets | Complete | F10-08, ADR-078 |
| Foreground-only recovery and eviction | Complete | F10-09; this report; ADR-079 |
| Installed-like offline navigation | Complete locally | Chrome Pixel 7 and WebKit iPhone 13 emulation |
| Physical Android/iOS install and handset run | Open launch check | No physical devices available on this host |
| Real staging/handset SMS | Open - blocked | F09-08; EXT-004/006/007/008 pending |
| Deferred CI | Open launch gate | ADR-014 |

The Phase 10 gate is **complete locally**. Physical-device installation, OS backgrounding, and the real SMS handset check remain launch gates and must not be described as verified.

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f10-09-e2e-final-2.log`, `f10-09-webkit-final.log`, `f10-09-tests.log`, `f10-09-lint.log`, `f10-09-unit.log`, `f10-09-build.log`
- Tests: `tests/e2e/counter-flow.spec.ts` (cache eviction, mobile emulation, foreground recovery), `tests/e2e/mobile-webkit.spec.ts`
- Config: `playwright.config.ts`, `playwright.webkit.config.ts`
- Readiness: `resources/counter/offline.ts`, `resources/counter/sw.js`
- Bandwidth: `reports/bandwidth/2026-11-11-2ed27c-bandwidth.md`

## Open issues

- Physical Android Chrome/iOS Safari installation and home-screen launch are not verified.
- WebKit emulation is not a real iPhone; iOS storage eviction and backgrounding behavior still need a device check.
- Background Sync is not implemented; foreground recovery is the guarantee.
- Old release caches still have no garbage-collection policy.
- The Phase 09 real SMS gate remains open under F09-08.
- GitHub Actions remains deferred under ADR-014.

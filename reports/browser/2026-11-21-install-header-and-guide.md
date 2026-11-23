# Install header and device guide — 2026-11-21

Branch: `main`, baseline `98e304f`. Existing and current changes remain uncommitted. Owner-requested install presentation work under ADR-103; finance/customer accounts remain proposed under ADR-102.

## Result

Install app is now in the homepage, staff-authentication and counter headers. The counter uses compact Install copy on narrow phones, retaining the accessible name Install app. No fixed banner covers operational controls, and installation is available through intake, return visits and the technician workspace. The homepage keeps its logo symbol and both actions within a 360px header; authentication retains its compact brand/form grouping.

One shared data-free module and CSS provide a forest/ivory/lime native dialog, separate Android Chrome / iPhone-iPad Safari / computer instructions, device selection, keyboard/focus return and a direct browser install prompt when supplied. The prompt is consumed only after a click, concurrent clicks are fenced and failures retain manual guidance. Standalone/accepted installs hide the controls. Delegated controls continue working after the counter replaces its header; a removed opener falls back to the current control on close.

Manifest URL/id/start/navigation scope, counter-only worker/cache rules, API v1, IndexedDB v3, pending commands and consent-based updates are unchanged. Shared install JS is discovered through the release descriptor's existing recursive imports. No new dependency, migration, account feature, financial feature or outbound-message integration was added. Staff installation is not promoted on public guest tracking.

## Evidence

| Check | Result |
| --- | --- |
| Frontend strict TypeScript | Passed, including final browser-test stabilization |
| Vitest | 149 passed, including 11 install lifecycle cases |
| PHP auth/counter shell | 15 tests / 147 assertions passed |
| Pint | Changed PHP test passed; no npm lint script exists |
| Final application build | Passed; release `sha256-184f060ffec85caab96253915e510f48568d946957fae8a39c821c4e077b3fb5` |
| Full Chrome regression after CSS fix | 30 passed / 1 existing opt-in bandwidth skip |
| WebKit | 9 existing regression scenarios passed; the new install scenario passed in a final targeted run after a test timing fix |
| Final targeted install scenario | 1 Chrome / 1 WebKit passed |
| Actual external HTTPS preview | 32 layout/state measurements and 48 screenshots across both engines; zero horizontal overflows or JavaScript errors |
| Standalone visibility | Separate Chrome and WebKit browser fixtures with simulated standalone state hid the dynamically rendered header action |
| Customer tracking | Existing preview link opened in a separate guest context: HTTP 200, public status and one timeline event; no repair mutation or SMS |

The preview sweep used 360×640, 390×844, 844×390 and 1440×900. It covered home, sign-in, anonymous counter, the guide's three device choices, authenticated queue and intake. Opening/closing the guide retained a local unsaved intake value. Final install-button top positions were **20–49px**, compared with approximately **795px** in the original 390×844 counter. The normal entry screens fit; short/landscape/zoom layouts retain scrolling rather than clipping controls. Full regressions also cover PIN/pattern, catalog/model codes, labels, guest handoff, offline reopen, updates and pending writes.

Artifacts: `/tmp/repair-smart-install-redesign/` contains before/after images, `layout-results.json`, and the read-only preview sweep. Tracking capability URLs and login credentials are intentionally absent from this report. No preview repair/status/password/invitation changes, database reset or credential rotation occurred.

## Failures found and corrected

The first header build had five Chrome failures: the controls overflowed **51px** at 200% zoom, added eyebrow wrapping reduced wizard space for pattern/device-code steps, and a new focus assertion mistook browser-toolbar focus for background-page focus. Bound/wrap the controls and compact mobile scope/eyebrow metrics; preserve the existing zoom/wizard assertions. Native Tab can leave the document for browser chrome (`document.hasFocus() === false`, body active), so the test allows that while continuing to reject focus on background page controls.

The first WebKit run measured a header between the loading and unauthenticated renders, receiving a null bounding box. Wait for the expected anonymous counter state before measuring; the corrected scenario passed in Chrome and WebKit. No timeout increase, forced click, disabled zoom or hidden-overflow workaround was used.

The standard E2E wrapper refused to start because the current shell lacked `DB_MIGRATION_USERNAME`. No database mutation occurred in that attempt. With no schema changes in this task, browser checks used the already migrated **42-migration** `repair_smart_test` schema, guarded test-data-only truncation through local PostgreSQL administration, normal runtime fixture seeding, and cleanup in a trap. No role password or privilege was changed. Chrome used a temporary ignored config on **8011**, then WebKit used its normal 8011 config sequentially. Preview **8010** and its independent database were preserved. This is not fresh-migration verification; the standard wrapper still requires the documented migration environment.

## Release and limits

The final descriptor contains **3 counter assets / 207695 raw bytes**: counter CSS 12.11kB gzip, main JS 37.53kB gzip, shared install JS 1.13kB gzip. These are build sizes, not a new bandwidth benchmark. The existing opt-in bandwidth test was not enabled.

The temporary preview remains available at the address in [preview testing](../../docs/preview-testing.md), with the existing accounts. Existing installed users accept the offered app update; do not clear local storage or pending work. Simulated prompt outcomes and standalone fixtures do not establish physical Android/iOS installation, OS manifest refresh, keyboard or printer behavior. Those and existing real SMS/staging/runtime-role/operations/CI/policy/operator launch gates remain open. Preview SMS stays disabled; customer account logins and quote/payment features remain planned.

Primary API references: [BeforeInstallPromptEvent](https://developer.mozilla.org/en-US/docs/Web/API/BeforeInstallPromptEvent), [native modal dialog](https://developer.mozilla.org/en-US/docs/Web/API/HTMLDialogElement/showModal), [installation prompt guidance](https://web.dev/learn/pwa/installation-prompt/).

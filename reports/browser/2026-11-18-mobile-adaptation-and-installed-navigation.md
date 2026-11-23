# Mobile adaptation and installed navigation

Branch `main`, baseline `98e304f`; this and earlier owner work remain uncommitted. Implements ADR-101 after the owner reported sign-in spacing, installed-app browser chrome and general mobile usability. The owner confirmed **Android with Chrome**.

## Causes and resulting behavior

The old phone sign-in form used `margin-block: auto` inside a full-height column while the logo stayed at the top. At 390×844 the logo ended at 61px and heading started at 235px; at 412×915 the heading started at 271px. The form and logo now form one top-aligned group with a measured **28px gap** on phone/tablet/landscape views in Chrome and WebKit. Form fields use 16px text, appropriate email/Enter hints and normal autocomplete. Sign-in no longer focuses the keyboard before the user chooses a field. Long/error/short-window content still scrolls naturally.

The manifest previously limited installed navigation to `/counter`, while `/login`, password recovery, `/account` and `/shop/...` were outside it. This matches the browser UI described in the [manifest scope documentation](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Manifest/Reference/scope). Navigation scope is now same-origin `/`, with the **same manifest URL, id and start URL**. Shared install metadata covers home, auth/account and counter so they describe one application. The data-free manifest revalidates and remains outside session middleware.

The worker still registers under `/counter` and caches only its existing data-free shell and verified assets. No auth/account/admin/guest/API response is added to offline storage. Pending commands, IndexedDB v3, roles/branch access, API v1 and the accepted-update protocol are unchanged. A server allowlist recognizes only `/login?return_to=/counter`; sign-in from the counter returns directly there. Ordinary account/invitation/admin intended redirects remain supported, and arbitrary/array return hints are ignored.

A native mobile disclosure menu exposes existing account and authorized management links. It supports Escape/focus return, starts the ordinary draft write immediately on opening and ignores detached-view events; unlock details stay outside drafts. Mobile fields/selects use 16px text, controls have comfortable 44px targets, queue actions/filters/metrics are compact enough to show repair rows earlier, and scope labels remain visible. Shared safe-area variables inset the shell. Reduced-height intake keeps its navigation reachable and scrolls its content as needed.

The new header initially regressed 200% magnification: a narrow context beside unwrapped controls grew to **1185px** and intercepted the intake button. Wrapping controls with a sensible context basis reduced it to **290px**, and the button became clickable. Menu width is constrained by the actual header, including at zoom. The original zoom test was retained, not weakened or force-clicked.

## Checks

| Check | Result |
|---|---|
| Focused auth/manifest/worker PHP | 18 tests / 181 assertions passed |
| Full PostgreSQL/PHP | **382 tests / 6812 assertions passed** |
| Frontend | **144 tests passed**, including immediate draft-write start and detached-event rejection |
| Strict TypeScript / full Pint / build | Passed |
| Full Chrome regression | **29 passed / 1 existing opt-in bandwidth skip** |
| Full WebKit regression | **9 passed** |
| Final focused Chrome | **3 passed**: full 200% intake check and both new mobile flows |
| Final focused WebKit | **2 passed**: both new mobile flows, including zoomed-menu containment |
| Actual HTTPS mobile visual review | **44 layouts**, 22 each with Pixel 7/Chrome and iPhone 13/WebKit emulation; no horizontal overflow, JavaScript errors or third-party asset origins |
| Installed desktop Chrome navigation | Four stages retained standalone mode: counter → sign-in → counter → account |

The final focused runs and 144 unit checks cover the last menu-width/detached-event refinements after the full browser runs. No server/auth/offline business behavior changed after the full PHP verification. PHP and E2E ran **sequentially** on guarded `repair_smart_test`; browser servers used 8011, preserving the preview on 8010. No npm lint script is configured; strict TypeScript and PHP Pint were used.

New browser coverage includes compact sign-in at 360×640, 390×844, 412×915, 768×1024 and 844×390; forgot-password round trip; invalid and successful credentials; direct counter return; account/menu access; cache/worker separation; queue text/targets; 200% zoom; 360×430 reduced height and simulated safe areas. Existing full suites retain offline replay/close/reopen, updates/multiple tabs, catalog, unlock privacy, tenant/grant denial and technician handoff.

The live review additionally checked 1366×768, real Camon 17 code lookup, every intake step, account and owner management. It left intake as a local unsaved draft, sent no repair/status command or invitation, changed no password and used the actual backend. Preview data/credentials/catalog were preserved.

## Installed-app evidence and limits

An isolated **headed desktop Chrome 156.0.8078.47** profile under Xvfb installed the actual preview through CDP, selected that fixture's standalone window preference and launched it. `display-mode: standalone` stayed true on `/counter`, `/login`, `/counter` after sign-in and `/account`; these transitions used the same app page. The fixture was uninstalled and its browser closed. An earlier headless/default-preference probe returned false and was not counted as successful installed-window evidence; the difference was not attributed to Android behavior.

This confirms desktop installed navigation and the corrected manifest contract, not a physical Android WebAPK update, keyboard or notch. Existing Android installs may retain their saved definition separately from the counter asset update. Keep the manifest identity/location stable and follow the update instructions in `docs/preview-testing.md` if needed. Do not clear site data or pending work. Real handset acceptance and the original production/SMS/staging gates remain open.

## Evidence and release

- `/tmp/repair-smart-mobile-before/`: original phone/tablet/desktop sign-in screenshots and measurements.
- `/tmp/repair-smart-mobile-review-chrome/` and `...-webkit/`: 22 final screenshots and `metrics.json` each; five non-desktop sign-in measurements per engine all have a 28px gap.
- `/tmp/repair-smart-mobile-zoom/`: before/after screenshots, pointer-hit measurements in tool results and the retained original failure context.
- `/tmp/repair-smart-mobile-installed/result.json` and stage screenshots: installed-window result. The ignored helper creates a separate temporary profile and removes its fixture installation; it does not change the user's browser.
- `/tmp/repair-smart-mobile-{php-full,unit,typecheck,pint-check}.log`: final non-secret check outputs.
- `/tmp/repair-smart-mobile-chrome-final.log` / `...-webkit-final.log`: full browser results; `...-chrome-target-final.log` / `...-webkit-target-final.log`: final focused checks.
- Ignored `storage/framework/testing/review-mobile-adaptation.mjs` and `review-installed-mobile.mjs` hold repeatable read-only review helpers. Private preview credentials are read only in memory and never printed or committed.

Final counter release: `sha256-ede30af5744791b3b662fc372e042f8f9b3a4fed989d7796dcd5ba99707ae597`, **2 assets / 200844 raw bytes**; CSS **11.13 kB gzip**, JS **37.61 kB gzip**. These are build sizes, not a new network bandwidth benchmark. The preview remains https://indie-fioricet-owned-margaret.trycloudflare.com with existing credentials, SMS disabled and no paid/prod deployment.

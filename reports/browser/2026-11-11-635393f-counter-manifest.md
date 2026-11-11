# F10-01 Counter Manifest and Install Metadata Verification

- Date: 2026-11-11
- Implementation commit: `635393f` (F09-08 checkpoint); F10-01 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47 headless, compiled Vite build
- Owner: Repair Smart engineering
- Scenario: add a scoped counter manifest, correctly sized normal/maskable icons, and install guidance that works when the browser supplies no prompt.

## Manifest

`GET /counter/manifest.webmanifest` returns:

| Field | Value |
|---|---|
| `id` | `/counter` |
| `start_url` | `/counter` |
| `scope` | `/counter` |
| `display` | `standalone` |
| `name` / `short_name` | `Repair Smart Counter` / `RS Counter` |
| `theme_color` | `#0F766E` |
| `background_color` | `#f5f5f4` |
| Icons | 192/512 normal, 192/512 maskable, plus 180 Apple touch |

Icons are generated PNGs under `public/pwa/icons/`, served at `/pwa/icons/...`. The manifest is served by the app route so tests and development servers get the correct `application/manifest+json` content type.

Important: the assets are **not** under `public/counter/`. A public `counter/` directory shadows the `/counter` application route on the PHP development server (and can interfere with production web-server fallbacks), so static PWA files live under `/pwa/`.

## Shell

The counter shell now includes:

- `<link rel="manifest" href="/counter/manifest.webmanifest">`
- `<link rel="apple-touch-icon" sizes="180x180" ...>`
- `mobile-web-app-capable`, `apple-mobile-web-app-capable`, title, and status-bar metadata
- A hidden `Install app` control with Android Chrome and iPhone/iPad Safari instructions
- No customer, repair, token, or tenant data in the shell/manifest

## Install behavior

| State | Behavior |
|---|---|
| Browser has `beforeinstallprompt` | Event is deferred; the prompt is invoked only after the user clicks `Install app` |
| Browser has no prompt (iOS/unsupported/headless) | Click opens the platform guidance panel |
| Prompt accepted / `appinstalled` | Install control hides |
| Prompt rejected | Control remains; no automatic retry |
| Standalone display / iOS standalone | Install control stays hidden |
| Escape or Close | Guidance closes and focus returns to the install button |

## Results

| Check | Result |
|---|---|
| Manifest fields | Start/scope/standalone/colors correct |
| Normal icons | 192x192 and 512x512 PNG present and valid |
| Maskable icons | 192x192 and 512x512 PNG present and valid |
| Apple icon | 180x180 PNG present |
| Shell links | Manifest, Apple icon, and install markup present |
| No-prompt fallback | Guidance opens on click in headless Chrome |
| Prompt path | Deferred event used only after explicit click |
| Standalone/appinstalled | Install control hides |
| 360 px layout | Guidance fits with zero horizontal overflow |
| Shell data | No customer/token text |

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=CounterShellTest` | 2 tests, 57 assertions passed |
| `npm run test:unit` | 84 tests passed (6 install-guidance tests) |
| `composer test` | 303 tests, 2289 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 25.27 kB, counter JS 95.72 kB |

## Evidence

- Screenshot: `/home/ubuntu/.cache/opencode/f10-01-install-guidance-360.png`
- Logs: `/home/ubuntu/.cache/opencode/f10-01-tests.log`, `f10-01-lint.log`, `f10-01-build.log`, `f10-01-e2e-2.log`
- Manifest: `public/pwa/manifest.webmanifest`
- Icons: `public/pwa/icons/`
- Shell: `resources/views/counter/shell.blade.php`
- Install module: `resources/counter/install.ts`
- Tests: `tests/js/install.test.ts`, `tests/Feature/CounterShellTest.php`

## Superseding changes

F10-03 adds the production `/counter`-scoped service worker and static cache. The manifest/install metadata in this report are unchanged. See `reports/browser/2026-11-11-49f434e-worker-cache.md`.

## Open issues

- Actual Android/iOS installation or add-to-home-screen was not performed on a physical device. Headless Chrome verifies manifest validity and the no-prompt fallback only. A manual Android Chrome and iOS Safari check remains before closing the installability gate.
- No service worker or offline shell yet; F10-02/F10-03 own the release descriptor and worker cache.
- Headless Chrome may suppress `beforeinstallprompt`; the test explicitly blocks it to exercise the fallback.
- GitHub Actions remains deferred under ADR-014.

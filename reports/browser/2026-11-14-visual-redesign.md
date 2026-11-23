# Precision workshop redesign — 2026-11-14

Source: main at 98e304f plus uncommitted improvement/hardening work. Visual redesign is implemented in the existing Laravel/Blade/native TypeScript/Filament stack. No new runtime or font dependencies.

## Screens reviewed

Local real backend with isolated synthetic test records (two shops; six extra visual-review repairs added only by tests/e2e/visual-fixtures.php). Captured at **360 × 900** and **1440 × 1050**:

- Public home and staff sign-in.
- Counter queue (actual scoped working set, ready and pending counts).
- Intake and repair detail.
- Public customer tracking (status/timeline only).
- Shop and platform dashboards, linking actual existing management workflows.

Capture script checked horizontal overflow before each of **17** screenshots and checked visited-page network requests for external hosts. All passed. Both panels now render local XML-escaped avatar initials; public/counter fonts are local system fonts. Decorative artwork is CSS/SVG. Tenant logo/color and public data projection remain server-derived.

Representative local artifacts:

- `/tmp/repair-smart-design/queue-desktop-preview.png`
- `/tmp/repair-smart-design/queue-desktop.png`
- `/tmp/repair-smart-design/queue-mobile.png`
- `/tmp/repair-smart-design/home-desktop.png`
- `/tmp/repair-smart-design/signin-desktop.png`
- `/tmp/repair-smart-design/intake-desktop.png`
- `/tmp/repair-smart-design/tracking-mobile.png`
- `/tmp/repair-smart-design/management-desktop.png`
- `/tmp/repair-smart-design/platform-desktop.png`

Artifacts are temporary and use synthetic identities; no production data was seeded. Reproduce by resetting the guarded dedicated test database, running tests/e2e/seed.php and tests/e2e/visual-fixtures.php with DB_DATABASE=repair_smart_test and SMS_DELIVERY_ENABLED=false, serving port 8010 with matching APP_URL, and running `node tests/e2e/capture-design.mjs`. Stop the server and reset only the test database afterward. Never run this beside the PHP/E2E suite sharing that database.

## Design and operational behavior

Forest sidebar, warm surfaces, lime primary actions, shared tokens, hand-drawn SVG device icons, semantic status badges, large headings and native form controls. Management theme is a separate Vite entry; counter release remains two assets with no admin dependency. Long staff labels wrap; touch/keyboard behavior remains in scope. Reduced motion is respected; no animations are required to understand state.

Visual review found and corrected component-layer overrides, default external avatar requests, and a pre-existing stale-sync UI race on branch switching. Scope/version fences prevent old retry/auth results from updating the new branch. Data/lease fencing itself remains unchanged.

Build evidence: counter CSS **37.91 kB / 8.91 kB gzip**, JS **125.02 kB / 29.46 kB gzip**, management CSS **709.53 kB / 73.08 kB gzip**. No new network benchmark claimed. Verification: **365 PHP tests / 3244 assertions**, **129 frontend tests**, **20 Chrome passes / 1 gated bandwidth skip**, typecheck/build/Pint passed. The final confirmed-ready count and pending-badge specificity polish received unit/type/build verification after the full browser run; depicted non-pending states are unchanged.

Production approval remains governed by docs/production-readiness.md. Physical-device install, provider delivery and live staging/restore gates are unchanged.

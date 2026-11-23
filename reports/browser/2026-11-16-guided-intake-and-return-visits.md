# Guided intake, return visits and optional device access

2026-11-16 · branch `main`, baseline `98e304f`; local/uncommitted changes, including earlier redesign/hardening/catalog work. Preserve the working tree. No official production launch approval.

## Delivered behavior

- Five mounted intake steps: Customer → Device → Fault → Unlock → Review. Next validates the current step; Previous retains values and errors return to the appropriate step. Device catalog browsing is a separate subview. Normal draft fields and the step survive reopening/reload; credentials never enter that draft.
- Returning customers with another repair explicitly choose an existing customer/device. Check existing repair is a separate lookup/detail/history flow and creates no intake command. Staff detail returns the latest 50 ordered status events. Public tracking remains a secure current-token link showing only public status labels/times; the owner clarified no extra IMEI/serial/location tracking.
- Optional PIN/password or 3×3 pattern with pointer dragging, keyboard-operable dots, skipped-midpoint handling, masked text controls and customer agreement. Save occurs online after the original intake receipt, or from the repair detail. New repairs never inherit access details from reused devices.
- Separate encrypted/hidden `repair_unlocks` with forced shop RLS, composite repair ownership, live branch authorization, CSRF/Origin/JSON/throttling, safe audit and private/no-store reveal. PIN zeros/password whitespace are preserved. Explicit removal, transactionally delete on collection, 30-day expiry and daily purge. No credentials in public tracking, SMS, ordinary detail, draft/command/cache or audit/error payloads. Unexpected save failure preserves the accepted repair and gives an add/check-online notice. Transient credentials block PWA activation and prompt before page unload.

This is an owner-authorized exception to the original passcode exclusion, recorded in ADR-098 and reconciled in PROJECT_BRIEF/security/technical design/launch boundaries. Backup retention and restored-record reconciliation are explicit in the backup runbook.

## Scrolling investigation and evidence

The previous all-at-once intake, oversized decorative home/auth content and full-height counter root plus external status/footer strips caused the reported scrolling. Initial Chrome measurements: home **1733px at 360×800** / **1094px at 1366×768**, login **866px at 1366×768**, intake **2528px at 360×800**.

Final external HTTPS Chrome capture has **18 measurements**, all document dimensions equal the viewport, no page errors, and every ordinary wizard panel including the selected pattern fits its content region at **360×800** and **1366×768**. Main, sign-in and return visit fit too. An earlier extra check at 1440×900 also fit. Progress/footer stretch fully after clearing inherited grid alignment. Pattern cells remain 52px; text inputs are 16px and controls at least 44px. Long result lists, long complaints, smaller screens/keyboards and enlarged content may scroll internally. Vertical document overflow remains available as a zoom fallback; do not globally clip content or disable zoom.

Local screenshots/measurements: `/tmp/repair-smart-intake-review/` (`home-*`, `signin-*`, `step-0-*` through `step-4-*`, `pattern-*`, `return-visit-*`, `measurements.json`). They use unsaved synthetic form text. No new repair was submitted by the external visual review; preview owner trials/passwords/catalog were preserved. Service worker reached Offline ready. The separate backend browser suites submit synthetic records only to `repair_smart_test`.

## Verification

- Full PHP: **376 tests / 6676 assertions**, including encrypted/hidden storage, consent/value validation, scope/Origin/RLS denial, expiry purge, collection clearing, password spaces, privacy/redaction and additive projections. Full Pint passed.
- Strict TypeScript and **137 frontend tests** pass. New coverage includes step retention/validation, pattern midpoint/keyboard behavior, nonserialization, status-only return visits, and transient-credential draft/update guards.
- Final full Chrome regression: **25 passed / 1 opt-in bandwidth skip**, including keyboard activation/focus, 200% zoom interaction, scope, catalog, queue conflicts, offline retention/sync, multi-tab updates and new guided/unlock/returning flows. The pattern case exercises drag, individual pointer selections, keyboard dots and three connected reloads before saving/revealing.
- WebKit iPhone emulation: **5 passed**, covering the four new workflow cases plus installed-like offline reopening. This passed after the manifest/session correction; the final subsequent idle-focus guard has deterministic unit and full Chrome coverage. Physical touch/keyboard/install remains a launch check.
- Browser investigation also found a public manifest creating anonymous session cookies, intermittently replacing staff sign-in in WebKit. Public shell/manifest/worker/release GET/HEAD routes are now stateless, with request IDs/global host checks and no cookies; authenticated APIs retain the existing protection boundary (ADR-099). Final server cookie/method and WebKit reload/save checks pass. No worker-cache protocol change shipped.
- An idle issue check unnecessarily replaced the queue DOM and stole keyboard focus between focus and Enter. A new controller test reproduced it; empty-to-empty issue checks now skip that redraw. Final accessibility/keyboard browser checks pass. Earlier failed attempts and exact evidence remain in logs/errors.md and logs/experiments.md.
- Final build: `sha256-7194a5ea016dbb192989934990796c1a9e4e36900e3fbc3ea416318f983d7080`, counter CSS **10.27kB gzip**, JS **35.31kB gzip**, 186476 raw bytes across two assets. These are build sizes, not a new network bandwidth benchmark. Bootstrap/queued v1 command and IndexedDB v3 compatibility remain intact.
- PHP and browser wrappers ran sequentially on the guarded test DB; browser servers used port 8011 to preserve the detached owner preview on 8010. Migration 000037 was applied to development, preview and test with runtime grants refreshed; preview was never reset.

## Remaining launch checks

The temporary preview is https://indie-fioricet-owned-margaret.trycloudflare.com with unchanged private preview credentials. Existing installed tabs need the offered app update. This is a test link, not production hosting. Real SMS/email, approved hosting/role proof, monitoring/backup restore, physical Android/iOS keyboards/touch/install and CI/operator release gates remain open. Optional access details require a connection; no offline credential encryption/sync was introduced. Public history updates on refresh, without live polling/geolocation. See production-readiness.md for launch ownership.

Final live-origin check: `/counter`, manifest, worker and release descriptor all returned HTTP 200 with **zero Set-Cookie headers**; the remote release matches the final local descriptor. Preview origin/tunnel stayed running through test cleanup.

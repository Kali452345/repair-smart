# Technician handoff, printable device labels and model-code intake

Branch `main`, baseline `98e304f`; implementation and earlier owner work remain local/uncommitted. This report covers ADR-100 and preserves ADR-098/099. Local success does not close staging, physical-device, SMS or production gates.

## Delivered behavior

- Owner invitation supports a Technician role and explicit active branch grants. Technicians start at a focused reference-entry desk, open the tagged repair, read device/fault/condition/history and update normal statuses. Their responses omit customer contacts/SMS preference; customer search, intake, guest-link sharing, unlock edits and owner/platform panels are denied. Existing agreed unlock details remain explicit audited reveal only.
- Saved repair detail exposes Device handoff: reference copy, authenticated print page and instructions to write the same reference plus branch on a tag/tape without a printer. An identifier never grants access. Labels contain shop/branch, reference, device/model code and received date, with no customer/fault/condition/unlock/guest-link content.
- Native browser printing supports 58×40 mm and 80×45 mm thermal, 50×30 mm small labels and A4 cut-and-tape. Small-label overflow disables print with guidance; A4 grows vertically. Copy-denied fallback selects the reference. Printing is user-triggered and does not claim physical delivery.
- Device search is directly visible on the Device step. Results show verified manufacturer codes. The optional 64-character code persists in ordinary drafts/new-device commands and repair/device detail/labels. An exact verified code or single-code family can prefill it; multi-code families require explicit selection. Absent codes leave legacy v1 envelopes/digests unchanged.
- Published preview catalog remains 1,103 entries. Camon 17 now has reviewed **CG6 / CG6j** from the Google identifier source and [official Carlcare list](https://service.carlcare.com/carlcare_h5/ke-repair-2025/build/). CJ6 is unverified, not an invented alias. A small date-gated supplemental curation/provenance file makes the correction reproducible; no photos/prose/service-table bulk import was added.
- Explicit searches supersede a slow initial catalog request. Version fencing prevents late cached/API/error responses from replacing current results or the saved page. The flex-sized picker scrolls only results at ordinary viewports; Next/Previous remain visible, with existing short-screen/zoom fallback.

## Verification

| Check | Result |
|---|---|
| Full PostgreSQL/PHP suite | 380 tests / 6789 assertions passed |
| Frontend unit suite | 143 tests passed |
| Catalog converter/curation | 4 Python tests passed |
| Strict TypeScript, build, full Pint, diff whitespace | Passed |
| Full Chrome regression | 27 passed; one existing opt-in bandwidth harness skipped |
| Final focused Chrome handoff flow | 2 passed after network-interception isolation |
| Final WebKit guided intake/recovery/handoff | 7 passed |
| External HTTPS actual-backend layout review | 20 samples across Chrome/WebKit at 360×800 and 1366×768; no horizontal overflow or JavaScript errors, same-origin assets only |
| Owner Technician invitation selector | Phone/desktop rendered and selected; no invitation submitted |
| Four PDF outputs | Each one page, nominal geometry within 0.4 mm; privacy/content checks passed |

The 27-case Chrome run includes intake/status/guest tracking, branch denial, keyboard/contrast/zoom, catalog/pagination, durable offline writes/reload/discard, update/recovery and the new handoff flows. PHP includes existing frozen command replay, RLS, invitation/staff and race checks. PHP and E2E ran sequentially on guarded `repair_smart_test`. Browser servers used 8011 to preserve the owner preview on 8010.

The new network test delays only the initial **real backend** response until the code search completes, releases it, and checks the result remains correct. Only that test blocks service workers, following [Playwright's documented interception limitation](https://playwright.dev/docs/network#missing-network-events-and-service-workers). Other technician/PWA/reload tests and the actual external review retain the worker. WebKit skips only Chromium's PDF-export API; it exercises label HTML/print media and manual copy/print controls.

Measured PDF dimensions in mm: small **50.12×29.97**, thermal58 **57.83×39.88**, thermal80 **80.09×45.13**, A4 **209.89×297.01**. Extracted text includes branch/reference/device/code and excludes customer name, complaint, unlock/test PIN, URLs and screen controls. Small labels omit the date. Inspection used temporary pypdf under `/tmp`, without a repository dependency.

## Actual preview evidence

URL: https://indie-fioricet-owned-margaret.trycloudflare.com . Owner credentials were preserved. A separate `alpha.technician@example.test` account uses the existing private preview password with Alpha Main only. The access JSON remains mode 0600 and untracked. SMS remains disabled; mail uses the array transport.

The live review searched CG6 against the actual published catalog, selected Camon 17, checked the code prefill and wizard/picker bounds, signed in as the technician, opened RS-000001, verified restricted controls and opened the private label. Intake remained an unsaved local draft. No repair/status/password was changed and no invitation was submitted. Migrations 000038/000039, runtime grants and the technician directory records were added without resetting preview repairs. The existing Camon 17 row alone received the reviewed code metadata; old device snapshots were preserved.

Temporary evidence:

- `/tmp/repair-smart-technician-review-chrome/` and `...-webkit/`: catalog/device/technician desk/detail/label screenshots plus `metrics.json`; Chrome directory also has owner invitation screenshots.
- `/tmp/repair-smart-technician-labels/`: 50/58/80/a4 PDFs and `inspection.json`.
- `/tmp/repair-smart-technician-{php-full,unit,typecheck,build,pint,catalog-tests}.log`: non-secret check results.
- `/tmp/repair-smart-technician-chrome-full-final.log` and `...-chrome-network-final.log`: full/final-focused Chrome.
- `/tmp/repair-smart-technician-webkit-network-final.log`: final WebKit result.
- Ignored `storage/framework/testing/review-technician-preview.mjs`: repeatable read-only live review using private credentials in memory.

Release: `sha256-25c56e9399a66c6889b7a3d00759f8161241c38b836391c36053959c41c5fe9c`; two counter assets, **197183 raw bytes**, CSS **10.62 kB gzip**, JS **37.37 kB gzip**. Label CSS (~1.00 kB gzip) and public enhancement JS (~0.50 kB gzip) stay outside the counter precache. These are build sizes, not a fresh bandwidth benchmark.

## Remaining limits

Physical thermal printing/label stock/scaling, native touch keyboards, handset installation and actual shop staff training remain pilot checks. Customer claim slips/QR sign-in, technician assignments/private notes, full hardware specifications/photos and complete historical model coverage remain separate scope. The preview is temporary and synthetic, not production hosting. Approved staging/roles, real SMS/mail, monitoring/restore/key custody, CI/policy/operator sign-off remain governed by `docs/production-readiness.md`.

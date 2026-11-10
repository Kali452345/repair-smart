# F06-07 Staff-to-Guest Tracking Handoff

- Date: 2026-11-10
- Implementation commit: `dca14e1` (F06-06 privacy hardening); F06-07 evidence commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27, Laravel 13.42.0, Google Chrome 156.0.8078.47 headless
- Owner: Repair Smart engineering
- Scenario: create a repair in a staff HTTP session, open its tracking link in a clean guest browser at 360 px, change status twice, and refresh the guest view.

## Method

1. Seeded a synthetic `handoff-repairs` shop with `Handoff Main`, one owner, default statuses, and settings via `ShopProvisioner`.
2. Started `php artisan serve` on `127.0.0.1:8000`.
3. Logged in through Fortify at `/login` with the synthetic owner, keeping the session cookie.
4. Called `/api/counter/v1/session` with JSON acceptance, then `POST .../commands` with an intake command.
5. Requested `GET .../repairs/{id}/tracking-link` and opened the returned URL in a clean Chrome guest profile (no staff cookies).
6. Captured a 360x800 screenshot and DOM (initial `Received` status).
7. Sent `set_status` commands for `diagnosing` (version 2) and `in_progress` (version 3).
8. Captured a second 360x800 screenshot and DOM after both changes.
9. Reset the local database to empty after collecting evidence.

## Results

| Check | Result |
|---|---|
| Staff login | HTTP 302 to the authenticated session |
| Intake | `RS-000001`, version 1 |
| First status change | `Under Diagnosis`, version 2 |
| Second status change | `In Progress`, version 3 |
| Guest initial page | Shop `Handoff Repairs`, current `Received`, one timeline item |
| Guest refreshed page | Current `In Progress`, timeline `Received` -> `Under Diagnosis` -> `In Progress` |
| Viewport screenshot | 360 x 800 PNG for both captures |
| Customer name/phone/complaint in guest DOM | Absent |
| Repair reference in guest DOM | Absent |
| Script tags in guest DOM | None |
| Third-party assets | None; CSS is same-origin |

## Evidence files

Raw evidence is outside the repository:

- Before screenshot: `/home/ubuntu/.cache/opencode/f06-07-guest-before-360.png`
- After screenshot: `/home/ubuntu/.cache/opencode/f06-07-guest-after-360.png`
- Before DOM: `/home/ubuntu/.cache/opencode/f06-07-guest-before.html`
- After DOM: `/home/ubuntu/.cache/opencode/f06-07-guest-after.html`
- Staff HTTP session/receipts: `/home/ubuntu/.cache/opencode/f06-07-session.json`, `f06-07-intake-receipt.json`, `f06-07-status-receipt.json`, `f06-07-status2-receipt.json`
- Tracking-link response: `/home/ubuntu/.cache/opencode/f06-07-link.json` (synthetic local token; not committed)
- Browser/server logs: `/home/ubuntu/.cache/opencode/f06-07-chrome-*.log`, `f06-07-serve.log`

The screenshots show the shop brand strip, shop name, current public status, local timestamp, timeline, refresh control, and public-only guidance.

## Verification

- The guest view is server-rendered and works without a customer account or staff cookies.
- Two status changes appear after refresh with the prior labels retained.
- No customer name, phone number, complaint, repair reference, status key, actor, or internal data appears in the guest DOM.
- The public page uses only same-origin CSS and no scripts or third-party assets.
- The local database was reset to zero shops after evidence collection.

## Open issues

- GitHub Actions remains deferred under ADR-014; this is local browser evidence, not CI evidence.
- Headless Chrome on the host is the only browser used; the owner may still want a manual phone check before staging.
- The screenshot/DOM profile is synthetic; no real customer data was used.
- F06-07 closes the Phase 06 gate locally. Production proxy/access-log redaction remains a staging input.

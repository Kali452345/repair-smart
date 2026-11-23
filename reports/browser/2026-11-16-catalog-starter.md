# Phone/laptop starter and catalog publication

Date: 2026-11-16. Branch `main`, baseline `98e304f`, local uncommitted work. This supplements the previous redesign/hardening evidence; production launch gates remain open.

## Change and source of truth

- `database/catalog/starter/catalog.json`: 20 real reference families, 12 phones and 8 laptops, with normalized OEM facts/source URLs/verification dates. No reviews, product photographs, downloaded manuals, board images or invented compatibility claims. Laptop configurations and regional phone variants remain explicit.
- Normal importer remains draft-only/idempotent. The preview alone was imported and reviewed/published. The exact synthetic catalog fixture was retired; no repair/customer trial records or snapshots were reset. No production automatic seeder/feed was enabled.
- Publication no longer requires images; missing provenance is rejected in the table/form/model paths. Existing media license/private-board/takedown constraints pass regression.
- The counter accepts independent query words and aliases, bounds the visible list, wraps full model labels, and allows refresh without clearing the draft. Older cached entries without aliases still work.
- Bulk-source findings/limits are in `docs/catalog-sources.md`. Open Icecat is a candidate, not an authenticated/verified live integration. The 50-entry local picker remains a limit before integrating a large feed.

## Verification

- Focused catalog PHP: **26 tests / 156 assertions** passed.
- Full PHP: **369 tests / 3279 assertions** passed with both documented local runtime/migrator test environments loaded. PHPUnit/E2E ran sequentially on `repair_smart_test`.
- Frontend: strict TypeScript, **130 Vitest tests**, production build, dirty Pint and whitespace checks passed. No npm lint command is defined.
- Full Chrome: **20 passed / 1 opt-in bandwidth skip**, including catalog selection, intake/status/tracking, returning customer, branch access, keyboard/contrast/zoom, offline/reload/recovery/discard and user-controlled updates. A temporary config used port 8011 with explicit project cwd to preserve the separate live preview on 8010. The final label-wrapping adjustment was subsequently rebuilt/unit checked and externally reviewed at both widths.
- External HTTPS Chrome used the actual isolated preview backend and a fresh owner session: catalog response had exactly 12 phones / 8 laptops, every image null; Samsung A15 LTE and HP EliteBook 840 G5 prefills and optional IDs matched backend data; Refresh list retained customer text; `iPhone13` matched offline; no horizontal overflow at 360/1440 px. No new repair was submitted by this check.
- Screenshots: `/tmp/repair-smart-catalog/phone-mobile.png`, `catalog-360.png`, `catalog-1440.png` (ephemeral local evidence). The final external run enables the service worker and checks offline readiness; the initial blocked-worker captures were replaced.

## Preview continuity

The former Quick Tunnel had terminated and its hostname failed DNS resolution. A new temporary address was created and the loopback runtime APP_URL updated without editing repository `.env` or security middleware. Current URL/process sessions and unchanged private credential location are in `docs/preview-testing.md`. This remains a synthetic repair preview with real catalog reference models, SMS off and mail array.

## Remaining work

Confirm the pilot's actual top models; add permitted images independently; evaluate a permissioned bulk account and its exact coverage/attribution/asset entitlements; design bounded online search/pagination before a much larger catalog; implement the separately deferred repair KB. No new physical-device, bandwidth, Hubtel handset or production-host evidence is claimed.

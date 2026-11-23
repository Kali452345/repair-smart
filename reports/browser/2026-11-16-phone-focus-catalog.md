# Phone-focused catalog expansion

2026-11-16 · branch `main`, baseline `98e304f`; work is local/uncommitted. Supersedes the 20-record starter's current-coverage statement; its earlier verification remains historical evidence. No production launch approval is implied.

## Delivered data

The reviewed preview and versioned `database/catalog/phone-focus/catalog.json` agree on **1,103 published entries**: **449 Samsung, 173 Infinix, 248 TECNO, 167 itel, 55 iPhone**, plus eight laptops and three Google phones. The five requested phone brands total **1,092 entries**. These are model entries, not stock counts or a promise of every historical/regional SKU.

The public Google Play registry supplies Android marketing names and hardware codes. Apple's identification page supplies iPhone families/generations/codes. Retrieval hashes, date and exclusions are in bundle provenance; source links/limitations are in the adjacent README. The standard-library converter is local/network-free and does not write the database. Imported rows remain drafts. The preview received 1,085 new draft rows and explicit review/publication, source-linked identifier enrichment of nine prior phones, and then retirement of two non-phones discovered during category review. Original display/processor facts and customer/repair snapshots were retained. No automatic production seed, paid account, image copying, review/specification prose or schematics were added.

Classification from recognizable phone families is an inference. Review identified an Infinix SMART TV and Galaxy Note Pro tablet; the converter excludes those and tablet codes mixed into Galaxy Ace Duos/W groups. Legitimate Samsung TV-tuner phones remain included. Future pilot feedback must correct any further classification or naming errors through curation. Hardware configuration/compatibility is not inferred from identifier data.

## Working interaction

- Word/code search spans all published entries, with 50-entry pages, exact totals and stable unique ordering. Default unfiltered pages distribute makes without inventing popularity. SQL values are escaped/bound; offsets and limits are validated.
- Brand/iPhone/Laptops shortcuts, Search all models and Enter issue explicit requests. Typing filters the saved page. Enter does not submit a repair. Previous/next reach beyond the first 50.
- Searching/paging retains the selected entry, hidden ID, customer text and device snapshot. Selecting a catalog record chooses New device and schedules a draft save; manual edits clear its optional link. Only the latest bounded page is cached; queued command digests/schema versions are unchanged.
- Browser network status updates a hint rather than changing authority/lease state. Explicit retry remains available when only `navigator.onLine` says offline; actual failures show an error and retain the saved list. This follows MDN's documented unreliability warning. No polling/per-keystroke online requests were introduced.

## Verification and limits

- Full PHP current logic: **371 tests / 6,606 assertions** passed. The source fixture at that broad run briefly had a stricter TV exclusion; final corrected 1,103-record data subsequently passed **28 focused catalog tests / 3,492 assertions**, including dry-run/schema validation of every row, source/date requirements, draft/retired preservation, bounded pagination, make breadth, compound/model-code search, percent escaping, private media and intake/replay compatibility.
- Converter policy tests: **3 passed**, including changed headers, tablet/TV exclusions, valid Samsung TV-tuner phones, radio/generation separation and starter fact preservation.
- Frontend: strict TypeScript, **132 Vitest**, production build, dirty Pint and whitespace checks passed. No npm lint command exists. Final release `sha256-22a14033451d4092bea3c7be94f89a4fe90af5b752dc6fd93735514394758206`; counter CSS **8.93 kB gzip**, JS **30.69 kB gzip**. These are build sizes, not a new bandwidth benchmark.
- Full Chrome regression: **21 passed / 1 opt-in bandwidth skip**, including the committed >50-model search/paging/selected-draft test and prior authorization, intake/status/tracking, offline/reload/update/accessibility flows. After the final hint/data refinements, the catalog cases were rebuilt and rerun separately. PHP and E2E were sequential against `repair_smart_test`; temporary port 8011 kept the separate preview on 8010 available.
- External Chrome actual-backend check: correct total and all five brand counts; Infinix second page; selected entry/ID/customer draft retained while browsing TECNO; eight laptops; `SM-A155F` finds Galaxy A15 LTE; saved-page offline search and failed online retry preserve the selection; no JavaScript errors; no overflow at 360/1440 px. No repair was submitted. The real worker reached Offline ready.
- Reviewed screenshots are ephemeral: `/tmp/repair-smart-phone-focus/catalog-360.png` and `catalog-1440.png`.
- Preview remains at the current address in `docs/preview-testing.md`; detached PHP/tunnel processes stayed live across test cleanup. Credentials and synthetic trial repairs were preserved. This remains a temporary preview with SMS off/mail array.

## Remaining scope

Exact pilot model coverage, ambiguous/regional/feature-phone entries absent from these sources, full hardware specs/photos, physical-device evidence, and repair KB remain open. A richer licensed feed can add reviewed specifications/photos later. Production hosting/SMS/mail/monitoring/restore/CI/operator gates remain independent.

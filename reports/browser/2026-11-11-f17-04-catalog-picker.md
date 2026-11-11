# F17-04 Counter Catalog Picker Verification

- Date: 2026-11-11
- Implementation commit: `bb6165c` (F17-03 checkpoint); F17-04 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27 / Laravel 13.42.0, PostgreSQL 18.6, Node 24.22.2, Chrome 156
- Owner: Repair Smart engineering
- Scenario: search a bounded catalog from the counter, prefill the existing device fields, preserve free-text/offline behavior, and send the optional catalog link only when selected.

## Results

| Check | Result |
|---|---|
| Catalog fetch | `GET /api/counter/v1/catalog?limit=50` loads published entries for authorized staff |
| Search | Local case-insensitive search over make/model/variant/spec text |
| Selection | Prefills `device_type`, `device_brand`, `device_model`, and hidden `catalog_device_id` |
| Product image | Seeded catalog image renders at 360 px |
| Manual edit | Changing a prefilled device field clears the catalog link |
| Existing device mode | Clears the catalog link; the old device-id path is unchanged |
| Free-text fallback | Works with no catalog, an empty catalog, or a failed catalog request |
| Offline cache | Cached text/spec entries load from IndexedDB v3 without a catalog API call |
| IndexedDB v3 | Additive `catalog` store; v2 stores, drafts, and queued commands preserved |
| Command compatibility | No selection -> no `catalog_device_id`; frozen v1 normalized shape/digest unchanged (`a6d4ab47...`) |
| Selected command | Published catalog ID stored on the new device; draft/retired IDs rejected |
| 360 px/keyboard | Catalog picker, results, and selected card have no horizontal overflow; native buttons/inputs |

## Tests

| Suite | Result |
|---|---|
| `composer test` | 350 tests, 3161 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 118 tests passed |
| `npm run test:e2e` | 19 passed, 1 skipped (gated bandwidth harness) |
| Catalog picker E2E | 1 passed at 360 px |
| `npm run build` | Passed; counter JS 121.15 kB / 27.12 kB gzip; release `sha256-97d22f5...` |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f17-04-tests.log`, `f17-04-lint.log`, `f17-04-typecheck.log`, `f17-04-unit.log`, `f17-04-e2e-final.log`, `f17-04-build.log`
- Picker: `resources/counter/catalog.ts`, `resources/counter/views/intake.ts`, `resources/counter/app.ts`
- Cache/API: `resources/counter/storage.ts`, `resources/counter/api.ts`, `resources/counter/types.ts`
- Backend: `app/Counter/CounterCommandValidator.php`, `app/Repairs/IntakeValidator.php`, `app/Repairs/CreateRepair.php`
- Tests: `tests/js/catalog.test.ts`, `tests/js/startup.test.ts`, `tests/js/storage.test.ts`, `tests/Feature/CounterCatalogCommandTest.php`, `tests/e2e/counter-flow.spec.ts`

## Limits

- The picker loads at most 50 published entries; pagination or a server-side search is needed if the catalog grows.
- No production catalog data or real photos exist yet; the E2E entry is synthetic.
- The repair knowledge base, board photos, and parts data are still F17-05/F17-06 work.
- Bandwidth and accessibility/offline gates for the full catalog phase remain F17-08.
- Launch gates (staging, real SMS, CI, physical devices) are unchanged.

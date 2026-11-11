# F11-07 Deployment Compatibility Verification

- Date: 2026-11-11
- Implementation commit: `bdce71b` (F11-06 checkpoint); F11-07 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27 / Laravel 13.42.0, PostgreSQL 18.6, Chrome 156
- Owner: Repair Smart engineering
- Scenario: replay a frozen v1 command against the candidate backend, exercise the additive lookup-index migration rollback/up, and confirm update failure, worker rollback, and current/previous release assets.

## Results

| Check | Result |
|---|---|
| Frozen v1 command envelope | Sent twice with the same op_id/repair_id; both accepted; one repair, one receipt, one status event |
| Candidate backend with/without lookup index | Seeded repair `RS-000001` remained visible before rollback, after rollback, and after re-applying the index |
| Index migration rollback/up | `migrate:rollback --step=1` dropped the lookup index; `migrate` re-added it; no data changed |
| Old pending command replay | F10-06 update E2E preserves a pending intake + draft through activation and syncs once with one receipt |
| Update failure | F10-06 failed-download E2E keeps the old pointer/build usable and offline-ready |
| Worker rollback | F11-03 forced repair rollback + F09-05/F09-04 claim/lease tests leave no partial or duplicate state |
| Current release assets | F10-06 successful update caches the new asset/shell and reloads the new release |
| Previous release assets | F10-07 two-tab test asserts the previous shell cache and asset URLs remain; the pointer records `previous_release`/`previous_shell_cache` |
| Forward-only local schema | F10-07 v1→v2 migration preserves commands; stale tabs fail closed with `SCHEMA_OUTDATED` |
| Rollback limitation | IndexedDB cannot be downgraded; the previous v1 bundle cannot open v2. A rollback needs a v2-compatible bundle or explicit data discard. Old shell/assets are retained for a v2-compatible rollback. |

## Frozen v1 command replay

`DeploymentCompatibilityTest` uses a fixed v1 intake envelope (op_id, repair_id, type, expected_version, data) and sends it twice through `/api/counter/v1/.../commands`:

- First request: 200, creates one repair/receipt/event.
- Replay: 200, same receipt data; still one repair/receipt/event.
- This is the same contract an old compiled client uses; the backend remains `v1`.

## Index migration

The additive lookup index `repairs_shop_branch_display_index` on `(shop_id, branch_id, display_number)` was exercised with a committed `RS-000001` fixture:

| Step | Repairs | Reference |
|---|---:|---|
| Before rollback | 1 | `RS-000001` |
| After `migrate:rollback --step=1` (index dropped) | 1 | `RS-000001` |
| After `migrate` (index re-added) | 1 | `RS-000001` |

The migration is additive; rolling it back removes only the index, not repair data. The test DB was reset after the check.

## Update, worker, and release assets

- Update failure: the F10-06 Playwright flow aborts when an update asset is missing, leaves `active-release.json` on the old release, and the old app remains usable/offline-ready.
- Worker rollback: the F11-03 forced repair transaction rollback leaves no repair/event/change/token/outbox/audit rows; F09-04/F09-05 prove one claim, expired-lease ambiguity, no blind resend, and stale-owner fencing.
- Current/previous assets: the F10-07 two-tab flow asserts both tabs converge on the new pointer, the previous shell cache remains, and every previous asset URL is still cached. The pointer records the previous release/shell cache.
- Rollback limitation: IndexedDB is forward-only. Restoring the previous v1 bundle would fail closed with `SCHEMA_OUTDATED`; a real rollback needs a v2-compatible bundle or explicit data discard. No automatic rollback UI exists.

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=DeploymentCompatibilityTest` | 2 tests, 11 assertions passed |
| `composer test` | 328 tests, 3040 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 112 tests passed |
| `npm run test:e2e` | 18 passed, 1 skipped (gated bandwidth harness) |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 112.51 kB; release `sha256-53c1bbd...` |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f11-07-seed.log`, `f11-07-before.json`, `f11-07-rollback.log`, `f11-07-after-rollback.json`, `f11-07-migrate.log`, `f11-07-after-migrate.json`, `f11-07-tests.log`, `f11-07-lint.log`, `f11-07-typecheck.log`, `f11-07-unit.log`, `f11-07-e2e.log`, `f11-07-build.log`
- Test: `tests/Feature/DeploymentCompatibilityTest.php`
- Migration: `database/migrations/2026_11_11_000034_add_lookup_index_to_repairs_table.php`
- Prior update/asset evidence: `reports/browser/2026-11-11-67f8fa7-update-activation.md`, `reports/browser/2026-11-11-10cf16c-multitab-migrations.md`
- Rollback tests: `reports/recovery/2026-11-11-dfc07d7-race-failure.md`

## Residual risks

- The "old compiled client" check is contract-level (frozen v1 envelope), not a stored old JS bundle running in a browser. The release/update E2E covers old pending work and asset retention; a true old-bundle staging deploy remains a launch check.
- The index rollback/up was run on the isolated test database, not a full staging deploy.
- Worker rollback evidence uses automated tests, not a killed OS worker mid-provider call.
- Physical device/install, real SMS, and CI gates remain open.
- GitHub Actions remains deferred under ADR-014.

# F09-07 SMS Delivery Reconciliation Verification

- Date: 2026-11-11
- Implementation commit: `cf798f5` (F09-06 checkpoint); F09-07 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27, Laravel 13.42.0, PostgreSQL 18.6
- Owner: Repair Smart engineering
- Scenario: poll accepted messages with known provider IDs, apply monotonic delivered/failed transitions, show safe status, and prove duplicate/delayed statuses cannot regress delivered.

## Polling path

- `sms:reconcile-delivery` runs every minute with `withoutOverlapping()`.
- `SmsDeliveryReconciler` iterates enabled shops under explicit tenant context.
- It selects accepted rows with a provider message ID whose `last_status_checked_at` is null or at least one minute old, up to 50 per shop.
- It marks the check time in a short transaction, calls `SmsProvider::lookupStatus()` outside the lock, then applies the result in a new short transaction.
- `last_status_checked_at` and a partial `(last_status_checked_at, id)` index were added to `sms_outbox`.

## Monotonic transitions

| Current | Provider result | Effect |
|---|---|---|
| `accepted` | `delivered` | `delivered`, `delivered_at`, clears errors |
| `accepted` | `failed` | `failed`, `failed_at`, sanitized error |
| `accepted` | `accepted`/`unknown`/null | No state change; check time updates |
| `delivered` | any | No change |
| `failed` | any | No change |
| `ambiguous`/other | any | Not polled |

Only rows still `accepted` are updated. Duplicate or delayed `failed`/`accepted` responses cannot regress a delivered row. Repair status, version, and events are untouched.

## Callback decision

- Polling only for the pilot.
- No public/counter SMS callback route is registered.
- The adapter's status lookup uses the same Basic auth host/credentials as send.
- Callback support remains a future option only after provider authenticity is verified.

## Operator status

The owner Tracking links table now shows the latest SMS state (`Queued`, `Sending`, `Accepted`, `Delivered`, `Suppressed`, or an issue state). Ambiguous rows keep Retry/Mark failed actions. Delivered rows show the delivery time. Recipient numbers and provider payloads are not shown.

## Results

| Check | Result |
|---|---|
| Delivered transition | Accepted → delivered with timestamp; repair unchanged |
| Failed transition | Accepted → failed with sanitized code/message |
| Duplicate/delayed failure | Delivered row is not selected and direct apply returns false |
| Unknown/missing status | Accepted stays accepted; check time updates |
| Poll window | Recently checked row skipped; 61 seconds later it polls |
| Cross-shop polling | Alpha and Beta accepted rows both reconcile under their own context |
| Command | `sms:reconcile-delivery` reports the checked count |
| Schedule | Both dispatch and reconciliation commands are listed every minute |
| Callback routes | No route URI contains `sms`/`outbox` |
| Owner panel | Delivered status shown; recipient absent |

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=SmsDeliveryReconciliationTest` | 9 tests, 40 assertions passed |
| Combined SMS filters | 42 tests, 257 assertions passed |
| `composer test` | 302 tests, 2239 assertions passed |
| `composer lint` | Passed |
| `php artisan migrate --database=pgsql_migration` | Status-check column/index applied locally |
| `php artisan schedule:list` | Dispatch and reconciliation commands every minute |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.65 kB, counter JS 94.54 kB |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f09-07-tests.log`, `f09-07-lint.log`, `f09-07-local-migrate.log`, `f09-07-build.log`, `f09-07-e2e.log`
- Reconciler: `app/Sms/SmsDeliveryReconciler.php`
- Command/schedule: `app/Console/Commands/ReconcileSmsDelivery.php`, `routes/console.php`
- Migration: `database/migrations/2026_11_11_000033_add_last_status_checked_at_to_sms_outbox_table.php`
- Tests: `tests/Feature/SmsDeliveryReconciliationTest.php`
- UI: `app/Filament/Shop/Pages/TrackingLinks.php`

## Open issues

- No real Hubtel lookup was made; EXT-006/EXT-007/EXT-008 remain pending.
- Hubtel `Sent`/`Pending` map to accepted; polling continues until delivered/failed.
- Callback support is intentionally not implemented; no public callback route exists.
- F09-08 must verify real sender, handset delivery, and segmentation with approved inputs.
- The polling limit/window may need tuning from staging volume.
- GitHub Actions remains deferred under ADR-014.

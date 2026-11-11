# F09-02 Notification Intent Insertion Verification

- Date: 2026-11-11
- Implementation commit: `c99ee5a` (F09-01 outbox schema); F09-02 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27, Laravel 13.42.0, PostgreSQL 18.6
- Owner: Repair Smart engineering
- Scenario: insert intake and first Ready for Collection intents inside the repair transaction, suppress ineligible collection messages, keep replay/second-Ready idempotent, and add the audited owner opt-out.

## Results

| Check | Result |
|---|---|
| Intake intent | One pending `intake` row created in the intake transaction |
| Intake eligibility | No row when consent is off or no recipient is present |
| Deterministic key | `(shop_id, repair_id, event_key)` with `intake` / `ready_for_collection` |
| Safe payload | Template key, shop name, and 32-character tracking URL only; no customer, device, or complaint text |
| Counter replay | Two identical intake commands leave one repair, one intent, and one receipt |
| First Ready | One pending `ready_for_collection` row tied to the first ready event |
| Second Ready | A later Ready transition reuses the existing row; still one event |
| Collection SMS off | Ready row is `suppressed` with `collection_sms_disabled` and no recipient/due time |
| Owner opt-out | Clears repair consent, suppresses all pending/retry rows with `owner_opt_out`, audits once |
| Front desk | Cannot opt out; no audit row and no state change |
| Shop toggle off | Suppresses queued collection-ready rows and records `sms_outbox` in the workflow audit |
| Repair rollback | Forced failure removes the repair, tracking token, and intent together |
| Owner panel | `Turn off SMS` action works through the Livewire page and writes the audit event |
| SMS off after intake | Intake row remains pending when collection messaging is disabled (intake is independent) |

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=SmsIntentTest` | 10 tests, 58 assertions passed |
| `php artisan test --filter=SmsOutboxSchemaTest` | 5 tests, 19 assertions passed |
| `composer test` | 252 tests, 1927 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.49 kB, counter JS 94.54 kB |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f09-02-tests.log`, `f09-02-lint.log`, `f09-02-build.log`, `f09-02-e2e.log`
- Intent tests: `tests/Feature/SmsIntentTest.php`
- Services: `app/Sms/SmsIntentRecorder.php`, `app/Sms/RepairSmsPreferences.php`
- Repair writes: `app/Repairs/CreateRepair.php`, `app/Repairs/ChangeRepairStatus.php`
- Shop settings: `app/Shops/WorkflowManager.php`
- Owner panel: `app/Filament/Shop/Pages/TrackingLinks.php`

## Open issues

- F09-03 adds templates, the provider adapter, and acceptance/failure classification; this task stores the minimal template payload only.
- F09-04 must recheck consent/shop state when claiming and must not send a `suppressed` row.
- An already `sending`/`accepted` message cannot be unsent; the worker must recheck immediately before provider I/O.
- The owner opt-out clears consent but retains the repair's recipient phone for operational history; retention policy is an external input.
- Suppressed rows consume the deterministic event key; a later re-enable does not retroactively send the first Ready message.
- GitHub Actions remains deferred under ADR-014.

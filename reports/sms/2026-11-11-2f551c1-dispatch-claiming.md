# F09-04 Scheduled Discovery and Worker Claiming Verification

- Date: 2026-11-11
- Implementation commit: `2f551c1` (F09-03 checkpoint); F09-04 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27, Laravel 13.42.0, PostgreSQL 18.6
- Owner: Repair Smart engineering
- Scenario: discover due outbox rows per shop, dispatch idempotent jobs, claim with a short lease, send outside the lock, record the result under a fenced transaction, and recover a missed dispatch with the scheduled sweep.

## Dispatch path

1. `sms:dispatch-due` runs every minute with `withoutOverlapping()`.
2. `SmsSweep` iterates enabled shops and queries `dueForDispatch()` inside explicit `TenantContext`.
3. Each due row ID is dispatched as `ProcessSmsOutboxMessage($shopId, $messageId)`.
4. The job claims the row in a short transaction:
   - Shop must be enabled.
   - Pending/retry rows must be due.
   - An expired `sending` lease may be reclaimed.
   - A live lease is left alone.
   - Claim writes `sending`, a 60-second lease owner/expiry, and increments attempts.
5. Provider I/O runs after the claim transaction; the job builds the template and sends through `SmsProvider`.
6. A second short transaction records accepted/failed/ambiguous and clears the lease, but only when the owner still matches the claim.

`SmsIntentRecorder` also dispatches an after-commit job for new pending intents; the sweep is the recovery path if that dispatch is lost.

## Results

| Check | Result |
|---|---|
| Scheduled command | `schedule:list` shows `sms:dispatch-due` every minute |
| Manual command | Runs and reports the dispatched count |
| Per-shop discovery | Due rows are queried under tenant context; no HTTP route exists |
| Duplicate jobs | First claim wins; a second claim on a live lease returns null |
| Attempt count | Increments on claim |
| Expired lease reclaim | A past lease can be reclaimed with a new owner and attempt count |
| Stale worker fence | The old owner cannot record after reclaim |
| Accepted result | Stores provider ID, accepted time, clears lease |
| Known failure | Stores failed state, error code, failed time, clears lease |
| Ambiguous exception | Stores ambiguous state and `send_exception`, clears lease, no failed time |
| After-commit dispatch | Intent rows dispatch a job after commit; tests fake the queue |
| Lost dispatch | Sweep dispatches a due row whose after-commit job never ran |
| Future row | Sweep does not dispatch a row with a future `next_attempt_at` |
| Unconfigured provider | Fails closed with `provider_not_configured`, no send |
| Provider I/O | The fake receives the normalized E.164 recipient and rendered body |

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=SmsDispatchTest` | 7 tests, 49 assertions passed |
| `php artisan test --filter='SmsIntentTest\|TrackingTokenTest\|SmsOutboxSchemaTest'` | 20 tests, 106 assertions passed |
| `composer test` | 267 tests, 2030 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.56 kB, counter JS 94.54 kB |
| `php artisan schedule:list` | `sms:dispatch-due` next due in 15 seconds at verification |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f09-04-tests.log`, `f09-04-lint.log`, `f09-04-build.log`, `f09-04-e2e.log`
- Tests: `tests/Feature/SmsDispatchTest.php`
- Claim/record: `app/Sms/SmsDeliveryService.php`
- Job: `app/Jobs/ProcessSmsOutboxMessage.php`
- Sweep/command: `app/Sms/SmsSweep.php`, `app/Console/Commands/DispatchDueSmsMessages.php`
- Schedule: `routes/console.php`
- Provider binding: `app/Providers/AppServiceProvider.php`

## Open issues

- F09-05 owns retry/backoff, attempt caps, consent/shop rechecks before I/O, and ambiguous reconciliation. This task records failed/ambiguous as terminal states.
- The tests exercise duplicate claims and expired-lease recovery sequentially. The PostgreSQL row lock plus owner/lease check is the concurrency control; a multi-process stress harness is not run on this host.
- The local environment does not run a queue worker or scheduler continuously. Production needs both; the database queue and scheduler entries are configured.
- F09-06 replaces `UnconfiguredSmsProvider` with the real Hubtel adapter.
- The after-commit job uses the database queue and is faked in tests to avoid sync execution inside the test transaction.
- GitHub Actions remains deferred under ADR-014.

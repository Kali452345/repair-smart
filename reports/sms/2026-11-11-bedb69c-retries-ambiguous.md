# F09-05 Retry and Ambiguous Recovery Verification

- Date: 2026-11-11
- Implementation commit: `bedb69c` (F09-04 dispatch/claiming); F09-05 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27, Laravel 13.42.0, PostgreSQL 18.6
- Owner: Repair Smart engineering
- Scenario: retry clearly unaccepted transient failures, stop permanent failures, treat lost/abandoned sends as ambiguous, recheck eligibility before I/O, and give owners a controlled reconciliation path.

## Retry policy

| Attempt after claim | Delay |
|---|---|
| 1 | 60 seconds |
| 2 | 5 minutes |
| 3 | 30 minutes |
| 4 | no retry; `failed` |

- A provider `retryAfterSeconds` may lengthen a delay but never shorten it.
- Only `failed` results marked `retryable` retry.
- `ambiguous` and non-retryable failures stop automatically.

## Eligibility recheck

Immediately before provider I/O, the worker rechecks:

- Shop is enabled.
- Branch is active.
- Repair still has SMS consent and a recipient.
- The recipient matches the normalized number captured in the outbox.
- Ready messages still have collection messaging enabled and the repair is still `ready`.

Any failed condition marks the row `suppressed` with a reason such as `shop_suspended`, `branch_inactive`, `consent_revoked`, `recipient_missing`, `recipient_changed`, `collection_sms_disabled`, or `status_changed`. The provider is not called.

## Abandoned sends

- An expired `sending` lease becomes `ambiguous` with `lease_expired`; it is never reclaimed for automatic resend.
- The scheduled sweep includes expired sending rows so recovery is automatic.
- A late worker cannot record over the ambiguous state because the lease owner no longer matches.
- A provider exception after a possible write becomes `ambiguous` with `send_exception`; repeated jobs cannot send again.

## Reconciliation

`SmsReconciliation` provides owner-only decisions for ambiguous rows:

| Action | Effect |
|---|---|
| Retry SMS | Sets `pending`, resets attempts to 0, clears provider/error fields, audits `sms.delivery.retry_approved`, dispatches a fresh job |
| Mark failed | Sets `failed`, records `operator_closed`, audits `sms.delivery.failed_confirmed` |

The owner Tracking links table shows the ambiguous/failed state, sanitized error code/message, and the Retry/Mark failed actions only for ambiguous rows. Front desk is denied.

## Results

| Check | Result |
|---|---|
| Temporary failure | `retry_wait`, attempt 1, 60-second next attempt, no `failed_at` |
| Retry-after longer | Provider delay overrides the shorter base delay |
| Second attempt | Accepts after travel past the backoff |
| Permanent failure | `failed`, no next attempt; no further send |
| Attempt cap | Fourth attempt fails without a retry |
| Lost response | `ambiguous`/`send_exception`; second job does not send |
| Abandoned send | Sweep dispatches it; claim marks `ambiguous`/`lease_expired`; no send |
| Consent revoked | `suppressed`/`consent_revoked`; no provider call |
| Branch inactive | `suppressed`/`branch_inactive`; no provider call |
| Shop suspended | `suppressed`/`shop_suspended`; no provider call |
| Ready status changed | `suppressed`/`status_changed`; no provider call |
| Repair validity | Failed/ambiguous SMS leaves repair status, version, and events unchanged |
| Owner retry | Pending, attempts reset, audit, fresh accepted send |
| Owner close | Failed/operator_closed, audit |
| Front desk | Denied; no state or audit change |
| Owner panel | Shows Ambiguous/send_exception, hides recipient, retries successfully |

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=SmsRetryTest` | 15 tests, 79 assertions passed |
| Combined SMS filters | 45 tests, 255 assertions passed |
| `composer test` | 282 tests, 2105 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.65 kB, counter JS 94.54 kB |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f09-05-tests.log`, `f09-05-lint.log`, `f09-05-build.log`, `f09-05-e2e.log`
- Tests: `tests/Feature/SmsRetryTest.php`, `tests/Feature/SmsDispatchTest.php`
- Retry/eligibility: `app/Sms/SmsRetryPolicy.php`, `SmsEligibility.php`, `SmsDeliveryService.php`
- Reconciliation: `app/Sms/SmsReconciliation.php`
- UI: `app/Filament/Shop/Pages/TrackingLinks.php`

## Open issues

- F09-06 must classify provider errors as retryable/permanent and sanitize messages before they reach the outbox.
- F09-07 owns provider status lookup/callback reconciliation and monotonic delivered transitions.
- F09-08 must verify real sender, handset delivery, and segmentation.
- The tests model backoff with time travel; no real four-attempt staging run is possible without provider credentials.
- A true multi-process worker stress test is not run on this host; row locks/lease fencing are the concurrency control.
- GitHub Actions remains deferred under ADR-014.

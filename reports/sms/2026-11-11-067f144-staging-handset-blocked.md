# F09-08 Real Staging Delivery Check - Blocked

- Date: 2026-11-11
- Implementation commit: `067f144` (F09-07 checkpoint)
- Environment attempted: local Ubuntu host, `APP_ENV=local`
- Owner: Repair Smart engineering
- Scenario: run the authorized counter → guest link → Ready for Collection flow with a real Hubtel sender and an opted-in test handset.
- Result: **BLOCKED by pending external inputs. No real SMS was sent.**

## Input check

| Input | Status |
|---|---|
| EXT-004 staging host with queue worker, scheduler, HTTPS, and provider network access | Pending |
| EXT-006 Hubtel Business SMS account and credentials | Pending; `client_id`/`client_secret` are not configured |
| EXT-007 approved Hubtel sender ID | Pending; no sender configured |
| EXT-008 approved opted-in test handset | Pending |
| Hubtel IP allowlisting | Not established |

The application resolved the fail-closed `UnconfiguredSmsProvider` because client ID, secret, and sender are empty. No Hubtel HTTP request was made, and no fixture or real phone number was used for delivery.

## Automated evidence available

| Area | Evidence |
|---|---|
| Outbox schema/RLS/encryption | F09-01; `SmsOutboxSchemaTest` |
| Intents/opt-out/suppression | F09-02; `SmsIntentTest` |
| Templates/provider contract | F09-03; `SmsTemplateProviderTest` |
| Dispatch/claim/lease | F09-04; `SmsDispatchTest` |
| Retries/ambiguous/eligibility | F09-05; `SmsRetryTest` |
| Hubtel adapter (mocked) | F09-06; `HubtelSmsProviderTest` |
| Delivery polling/monotonic status | F09-07; `SmsDeliveryReconciliationTest` |
| Full suite | 302 PHP tests / 2239 assertions; 4 Playwright tests; build passed |

## Phase 09 gate state

| Gate item | Status |
|---|---|
| Automated outbox/intent/provider/reconciliation checks | Complete locally |
| Real staging provider send | **Open - blocked** |
| Approved handset intake message + link | **Open - blocked** |
| Approved handset Ready message + branded timeline | **Open - blocked** |
| CI execution | Deferred under ADR-014 |

The Phase 09 gate is **not closed**. Automated evidence does not substitute for a real send. Do not describe SMS delivery as verified until the authorized handset check passes.

## Exact inputs needed

1. A staging environment with the queue worker and scheduler running, HTTPS, and outbound access to `sms.hubtel.com`.
2. Hubtel Business SMS Client ID/Secret and IP allowlisting for the staging egress address (EXT-006).
3. An approved sender ID of 1-11 alphanumeric characters (EXT-007).
4. An approved opted-in test handset number stored outside the repository (EXT-008).
5. A staging shop/branch/owner and collection SMS enabled.

## Runbook when inputs are supplied

1. Put the Hubtel values in the staging secret store/environment; confirm the app binds `HubtelSmsProvider` (booleans only, never print secrets).
2. Run `php artisan schedule:list`, confirm `sms:dispatch-due` and `sms:reconcile-delivery`, and confirm a queue worker is consuming jobs.
3. Create a synthetic staging repair from the counter for the approved handset; capture the intake sender, content, tracking link, timestamp, and segment count.
4. Open the tracking link on a clean guest browser and verify the branded timeline without private fields.
5. Drive the repair to Ready for Collection; capture the second sender/content/timestamp/segment count.
6. Let dispatch and reconciliation run; confirm accepted/delivered status from the provider lookup.
7. Record evidence in a new `reports/sms/` report without phone numbers, credentials, tokens, or provider payloads.
8. Update the Phase 09 gate; the real send must pass before launch/F12-08.

## Open issues

- The Phase 09 gate remains open because EXT-004/EXT-006/EXT-007/EXT-008 are pending.
- Phase 10 can proceed while the real SMS check remains a launch gate.
- No staging host or handset evidence exists yet.
- GitHub Actions remains deferred under ADR-014.

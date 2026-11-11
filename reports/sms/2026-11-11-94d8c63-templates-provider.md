# F09-03 Templates and Provider Contract Verification

- Date: 2026-11-11
- Implementation commit: `94d8c63` (F09-02 checkpoint); F09-03 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27, Laravel 13.42.0
- Owner: Repair Smart engineering
- Scenario: render deterministic intake/Ready templates from the outbox payload, pass normalized messages through the typed provider boundary, and distinguish accepted, known failure, and ambiguous outcomes.

## Templates

| Key | Body |
|---|---|
| `intake` | `<shop>: We received your repair. Track progress: <tracking-url>` |
| `ready_for_collection` | `<shop>: Your repair is ready for collection. Track progress: <tracking-url>` |

- Whitespace in the shop name is collapsed to one line.
- Bodies contain only the shop name and the trusted tracking URL.
- Keys match the outbox intent keys from F09-02.
- Unknown keys, blank shop names, and non-absolute tracking URLs are rejected.
- Rendered fixture bodies are at most 320 characters.

## Provider contract

| Type | Purpose |
|---|---|
| `SmsProvider` | `send(SmsMessage): SmsSendResult` plus optional `lookupStatus(string): ?SmsStatusResult` |
| `SmsMessage` | Normalized E.164 recipient and non-empty plain-text body |
| `SmsSendOutcome` | `accepted`, `failed`, `ambiguous` |
| `SmsSendResult` | Outcome, bounded provider message ID, bounded error code/message, optional retry delay |
| `SmsProviderStatus` | `accepted`, `delivered`, `failed`, `unknown` for receipt lookup |
| `SmsStatusResult` | Bounded provider status/error details |
| `FakeSmsProvider` | Deterministic test double with queued results, sent-message capture, and status stubs |

`accepted` means the provider took responsibility and supplied a message ID, not confirmed handset delivery. `failed` is a known rejection. `ambiguous` covers a timeout or uncertain response and must not trigger blind resend.

## Results

| Check | Result |
|---|---|
| Intake template | Correct shop and tracking URL; no customer/device/complaint text |
| Ready template | Correct shop and tracking URL; no private repair content |
| Outbox compatibility | `SmsTemplates::keys()` matches `SmsIntentRecorder` intent keys |
| Whitespace | Multi-line shop names render as one line |
| Invalid template input | Unknown key, blank name, non-URL rejected |
| Accepted result | Requires a non-empty provider ID up to 120 characters |
| Failed result | Keeps code/message and optional non-negative retry delay |
| Ambiguous result | Keeps code/message and no provider ID |
| Error bounds | Long provider messages truncate at 500 characters |
| E.164 boundary | Local `024...` and malformed `+0...` are rejected; normalized E.164 is preserved |
| Fake provider | Queues failed/ambiguous/accepted results and records recipients unchanged |
| Status lookup | Fake returns stubbed delivered status and `null` for unknown IDs |
| Outbox-to-provider slice | A real outbox payload renders a safe body and is accepted by the fake |

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=SmsTemplateProviderTest` | 8 tests, 54 assertions passed |
| `composer test` | 260 tests, 1981 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.49 kB, counter JS 94.54 kB |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f09-03-tests.log`, `f09-03-lint.log`, `f09-03-build.log`, `f09-03-e2e.log`
- Tests: `tests/Unit/SmsTemplateProviderTest.php`
- Templates/provider: `app/Sms/SmsTemplates.php`, `SmsMessage.php`, `SmsProvider.php`, `SmsSendResult.php`, `SmsStatusResult.php`, `SmsSendOutcome.php`, `SmsProviderStatus.php`
- Fake: `tests/Support/FakeSmsProvider.php`

## Open issues

- F09-04 owns scheduled discovery, claiming, tenant context, and provider I/O.
- F09-06 owns the real Hubtel adapter, sender/credential configuration, HTTP timeouts, and mocked transport fixtures.
- Real handset segmentation and sender verification are F09-08 and depend on EXT-006/EXT-007/EXT-008.
- Per-shop sender IDs and credentials remain external inputs; the contract currently takes a normalized message only and may gain sender/shop context with the real adapter.
- GitHub Actions remains deferred under ADR-014.

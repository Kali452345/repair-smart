# F09-06 Hubtel Business SMS Adapter Verification

- Date: 2026-11-11
- Implementation commit: `4dd51b5` (F09-05 checkpoint); F09-06 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27, Laravel 13.42.0
- Owner: Repair Smart engineering
- Scenario: verify the current Hubtel Business SMS API, implement a config-bound adapter with HTTP timeouts, and prove accepted/permanent/retryable/ambiguous classification with mocked transport.

## Verified provider documentation

Checked on 2026-11-11:

- Send: <https://code.hubtel.com/docs/api/v1/sms/send-sms>
- Guide: <https://code.hubtel.com/docs/guides/sms>
- Delivery/errors: <https://code.hubtel.com/docs/guides/sms-delivery>
- Authentication: <https://code.hubtel.com/docs/get-started/keys>

Confirmed shape:

- Business host: `https://sms.hubtel.com`
- Send: `POST /v1/messages/send`
- Auth: HTTP Basic with the Business SMS Client ID/Secret
- Request: PascalCase `From`, `To`, `Content`
- `To` uses international digits without `+` (for example `233249111411`)
- Sender ID: approved per business, at most 11 alphanumeric characters
- Response: `rate`, `messageId`, numeric `status`, `networkId`, `clientReference`, `statusDescription`
- `status` 0 means accepted for onward delivery, not handset delivery
- Status lookup: `GET /v1/messages/{messageId}` with the same credentials
- Delivery states include `Delivered`, `Sent`, `Pending`, `Blacklisted`, `Undeliverable`, `Failed`, `Unrouteable`, `Error`, `Rejected`, `NACK`
- HTTP 401/402/403/404/500/502 and SMS status 1/2/3/4/5/6/7/8/12/100 are documented
- IP allowlisting may be required; docs warn that unlisted servers can receive 403 or time out

## Configuration

`.env.example` now defines:

```text
HUBTEL_SMS_BASE_URL=https://sms.hubtel.com
HUBTEL_SMS_CLIENT_ID=
HUBTEL_SMS_CLIENT_SECRET=
HUBTEL_SMS_SENDER_ID=
HUBTEL_SMS_TIMEOUT=10
HUBTEL_SMS_CONNECT_TIMEOUT=5
```

`AppServiceProvider` binds `HubtelSmsProvider` only when client ID, secret, and sender are all present. Otherwise it binds `UnconfiguredSmsProvider`, which fails closed with `provider_not_configured`. The adapter requires HTTPS, validates a 1-11 alphanumeric sender, strips the E.164 plus for Hubtel, and keeps credentials in headers (never query strings).

## Classification

| Provider result | Adapter outcome |
|---|---|
| 200/201, status 0, `messageId` | `accepted` with the provider ID |
| 200/201, status 0, no ID | `ambiguous`/`missing_message_id` |
| Status 1 | `failed`/`invalid_destination` |
| Status 2 | `failed`/`invalid_source` |
| Status 3 | `failed`/`content_too_long` |
| Status 4 | `failed`/`unroutable` |
| Status 5 | `failed`/`invalid_delivery_time` |
| Status 6 | `failed`/`rejected_content` |
| Status 7 | `failed`/`parameter_not_allowed` |
| Status 8 | `failed`/`invalid_parameter` |
| Status 12 | `failed`/`insufficient_credit` |
| Status 100 | `failed`/`invalid_request` |
| HTTP 401 | `failed`/`authentication_failed` |
| HTTP 402 | `failed`/`insufficient_credit` |
| HTTP 403 | `failed`/`forbidden` |
| HTTP 408 | `ambiguous`/`provider_timeout` |
| HTTP 429 | `failed`/`rate_limited`, retryable, `Retry-After` captured |
| HTTP 5xx | `failed`/`provider_unavailable`, retryable |
| Malformed/unknown body | `ambiguous`/`invalid_response` or `unknown_status` |
| Connection/transport exception | `ambiguous`/`connection_error` or `transport_error` |

Status lookup maps `Delivered` → delivered, `Sent`/`Pending` → accepted, documented failure states → failed, 404 → null, other responses → unknown.

## Results

| Check | Result |
|---|---|
| Request shape | POST, Basic auth, PascalCase fields, `To` without `+` |
| Success | Accepted with provider message ID |
| HTTP 201 success | Accepted |
| Known status codes | Mapped to stable, sanitized codes; permanent |
| Missing message ID | Ambiguous; no blind retry |
| Malformed body | Ambiguous |
| Auth/credit/forbidden | Permanent, operator-action codes |
| Throttle/server errors | Retryable; `Retry-After` captured |
| Unknown status | Ambiguous; provider detail/recipient/secret not returned |
| Connection exception | Ambiguous; exception text not leaked |
| Missing/invalid config | Fail closed with no HTTP request |
| HTTPS enforcement | Non-HTTPS base URL rejected |
| Sender validation | Invalid/long sender rejected |
| Status lookup | Delivered/Sent/Pending/Failed/404/500 mapped |
| Container binding | Hubtel only with complete config; otherwise unconfigured |
| Logging | Adapter emits no error/warning logs for provider detail |

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=HubtelSmsProviderTest` | 11 tests, 94 assertions passed |
| `composer test` | 293 tests, 2199 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed |
| `npm run build` | Passed; counter CSS 24.65 kB, counter JS 94.54 kB |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f09-06-tests.log`, `f09-06-lint.log`, `f09-06-build.log`, `f09-06-e2e.log`
- Adapter: `app/Sms/HubtelSmsProvider.php`
- Config/binding: `config/services.php`, `app/Providers/AppServiceProvider.php`, `.env.example`
- Tests: `tests/Feature/HubtelSmsProviderTest.php`

## Open issues

- EXT-006 (account/credentials), EXT-007 (approved sender), and EXT-008 (approved test handset) remain pending. No real Hubtel request was made.
- The exact sandbox host/credentials and IP allowlisting behavior were not verified against an account; the business host/shape are from current public docs.
- `Retry-After` is parsed as numeric seconds only; HTTP-date form is not implemented.
- F09-07 owns delivery polling/callback reconciliation and monotonic status transitions.
- F09-08 must verify real sender, handset delivery, and segmentation with approved inputs.
- GitHub Actions remains deferred under ADR-014.

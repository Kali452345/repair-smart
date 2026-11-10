# F05-08 Counter HTTP Contract Verification

- Date: 2026-11-10
- Implementation commit: `055d9d0` (F05-07 detail/lookup/config); F05-08 test commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27, PostgreSQL 18.6, Node 24.22.2, Laravel 13.42.0
- Owner: Repair Smart engineering
- Scenario: authenticated counter flow, lost-response replay, response sizes, and documented error codes.

## Method

Automated Laravel HTTP tests:

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
. /home/ubuntu/.config/repair-smart/migrator-db.env
set +a
php artisan test --filter='CounterHttpContractTest|CounterApiMiddlewareTest|CounterIntakeCommandTest|CounterStatusCommandTest|CounterBootstrapDeltaTest|CounterDetailLookupConfigTest'
```

The full-flow test logs in through Fortify, then runs session -> bootstrap -> intake -> replay -> status -> replay -> changes -> lookup -> detail -> config. It confirms database counts after replay and measures response bytes.

## Full flow result

| Step | Result |
|---|---|
| Fortify login | Redirected to `/account`; session authenticated |
| Session discovery | Alpha owner sees Alpha Main and Alpha Annex |
| Bootstrap | Cursor `0`, no recent repairs, 8 statuses, brand `#0F766E` |
| Intake command | `200`, `RS-000001`, version 1, one receipt |
| Intake replay (lost response) | Same receipt; still one repair, one event, one receipt |
| Status command | `200`, version 2, status `diagnosing` |
| Status replay | Same receipt; still two events/receipts total |
| Changes after `0` | Two ordered changes, sequences `1`,`2` |
| Repair lookup | One result at `diagnosing` version 2 |
| Detail | Version 2, `diagnosing`, bounded projection |
| Config | Settings revision 1, brand/statuses/transitions |

Database after replay: 1 repair, 2 status events, 2 counter operations, 2 branch changes, 1 customer, 1 device.

## Response sizes

Measured from the full-flow test with alpha fixtures:

| Response | Bytes |
|---|---:|
| Session | 386 |
| Bootstrap | 1,556 |
| Intake receipt | 177 |
| Status receipt | 177 |
| Changes (2 items) | 701 |
| Lookup (1 result) | 462 |
| Repair detail | 587 |
| Config | 1,295 |

The test asserts session/receipt < 2 KiB, detail/config < 4 KiB, lookup < 8 KiB, bootstrap/changes < 32 KiB. The 51-item delta test in `CounterBootstrapDeltaTest` covers the full 50-item page separately.

## Error-code coverage

| Outcome | Code/status | Evidence |
|---|---|---|
| Invalid JSON | `400 INVALID_JSON` | `CounterIntakeCommandTest` |
| Anonymous/expired session | `401 UNAUTHENTICATED` | `CounterApiMiddlewareTest` |
| Cross-site origin | `403 CROSS_ORIGIN_REQUEST` | `CounterApiMiddlewareTest` |
| Revoked branch access | `403 FORBIDDEN` | `CounterStatusCommandTest`, `CounterDetailLookupConfigTest` |
| Out-of-scope/missing resource | `404 NOT_FOUND` | detail, status, suspended-shop tests |
| Missing JSON acceptance | `406 NOT_ACCEPTABLE` | `CounterApiMiddlewareTest` |
| Changed operation payload | `409 OP_ID_REUSED` | intake/status tests |
| Stale repair version | `409 VERSION_CONFLICT` with current version/status | `CounterStatusCommandTest` |
| Stale/future cursor | `409 RESET_REQUIRED` | `CounterBootstrapDeltaTest` |
| Oversized body | `413 PAYLOAD_TOO_LARGE` | `CounterApiMiddlewareTest` |
| Wrong content type | `415 UNSUPPORTED_MEDIA_TYPE` | `CounterApiMiddlewareTest` |
| CSRF mismatch | `419 CSRF_EXPIRED` | `CounterHttpContractTest` synthetic mismatch route |
| Invalid command/transition/cursor | `422 VALIDATION_FAILED` | command, lookup, cursor tests |
| Lookup throttle | `429 RATE_LIMITED` with `Retry-After` | `CounterHttpContractTest` |
| Unhandled database failure | `500 SERVER_ERROR` | `CounterIntakeCommandTest` rollback test |

All error responses use `{ "error": { "code", "message", "fields" }, "request_id" }`; version conflicts add `error.details`. Counter responses are `private, no-store` with `X-Content-Type-Options: nosniff`.

## Raw logs

- `/home/ubuntu/.cache/opencode/f05-08-tests.log`
- `/home/ubuntu/.cache/opencode/f05-08-lint.log`
- `/home/ubuntu/.cache/opencode/f05-08-build.log`

## Open issues

- GitHub Actions remains deferred under ADR-014 because of the account billing issue; this is local evidence, not CI evidence.
- No browser or offline counter UI exists yet; F05-08 verifies the HTTP contract only.
- CSRF mismatch is proven through a synthetic counter route because Laravel bypasses the CSRF middleware in the test environment. The production `web` group still enforces it.
- Response sizes are synthetic fixture measurements, not production traffic distributions.

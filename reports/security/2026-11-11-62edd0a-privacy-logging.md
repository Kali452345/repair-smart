# F11-02 Privacy and Logging Review

- Date: 2026-11-11
- Implementation commit: `62edd0a` (F11-01 checkpoint); F11-02 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27 / Laravel 13.42.0, PostgreSQL 18.6
- Owner: Repair Smart engineering
- Scenario: trace sensitive fields through application logs, exceptions, audit events, queued jobs, caches, public/staff responses, and outbound provider calls using synthetic identifiers.

## Findings and fixes

### Fixed: free-form emails, international phones, and session/CSRF values were not fully covered

`SensitiveDataRedactor` already redacted keyed `phone`, `email`, `token`, `secret`, `complaint`, `customer_name`, and token/search URL patterns. It did not catch:

- free-form email addresses in a message (only the `email` key),
- non-Ghana international phone numbers (only `+233` and `0XX` patterns),
- `session_id=`/`csrf_token=` keys in free-form text.

Fix:

- Added a free-form email pattern.
- Added a generic international E.164-style pattern (`+\d…`).
- Added `session`, `csrf`, and `otp` key fragments plus `session_id`/`csrf_token` free-form key patterns.
- Extended tests to prove synthetic emails, `+14155550123`, session IDs, CSRF tokens, tracking tokens, invitation tokens, and search terms are redacted.

### Confirmed: no analytics or client-side tracking

No analytics, error-reporting SDK, session-replay, or advertising code is present in `composer.json`, `package.json`, `app/`, `resources/`, or `config/`. Adding one requires a privacy review and a no-token/no-PII contract.

### Confirmed: no SMS callback route

The SMS provider status is polled outbound; no public callback route is registered. There is no provider callback body to log or authenticate.

### Residual requirement: reverse-proxy access logs

The application cannot rewrite the upstream web-server access log. A production access log can leak:

- `/s/{shop}/t/{token}` tracking tokens,
- `/invite/{token}` invitation tokens,
- search terms in query strings,
- IP addresses and user agents (retention policy applies).

Required deployment behavior:

- Log the path without the query string.
- Mask `/s/{shop}/t/*` and `/invite/*`.
- Apply a retention/access policy to access logs and backups.

Example nginx configuration (adapt to the chosen host):

```nginx
map $uri $safe_uri {
    ~^/s/(?<shop>[^/]+)/t/[^/]+$ /s/$shop/t/[REDACTED];
    ~^/invite/[^/]+$               /invite/[REDACTED];
    default                        $uri;
}

log_format safe '$remote_addr - $remote_user [$time_local] '
                '"$request_method $safe_uri $server_protocol" $status $body_bytes_sent '
                '"$http_referer" "$http_user_agent"';

access_log /var/log/nginx/access.log safe;
```

The app sets `Referrer-Policy: no-referrer` on tracking, public shop, and invitation responses, so tokens should not leak through outbound referrers.

## Sensitive field storage

| Field | Storage | Exposure / controls |
|---|---|---|
| Customer name | `customers.name` | Tenant RLS; staff views only; not in public timeline; not logged by policy |
| Customer phone | `customers.phone` (normalized E.164) | Tenant RLS; staff views/lookup; not public; log redaction |
| Device details | `devices` | Tenant RLS; staff views only |
| Complaint / condition note | `repairs.complaint`, `condition_note` | Tenant RLS; staff views only; not public timeline |
| SMS recipient | `sms_outbox.recipient` encrypted | Hidden model attribute; decrypted only for provider send; not logged |
| SMS payload | `sms_outbox.payload` encrypted array | Template key, shop name, tracking URL only; no customer/device/complaint text |
| Tracking token | `repair_tracking_tokens.token_digest` + encrypted `token_ciphertext` | Unique digest; plaintext in URL only; redacted from logs/audit |
| Invitation token | `shop_invitations.token_digest` | Plaintext shown once; redacted from logs; identity-bound redemption |
| CSRF/session | Laravel session store | `HttpOnly`/secure cookies in production; not logged; session/CSRF keys redacted |
| Audit summary | `audit_events.summary` | Redacted before write; no tokens/phones/emails in current actions |
| Queue job | `jobs.payload` | `ProcessSmsOutboxMessage` stores shop/message UUIDs only |
| Staff working set/drafts/commands | IndexedDB | Branch-scoped, lease-bound; local device data; cleared on sign-out/401 where applicable |
| Counter shell/assets | Service worker Cache Storage | Public, descriptor-verified assets only; E2E verifies no API/token/admin paths |
| Password-reset email | Mail provider | External input; provider retention/security applies |
| SMS body/recipient | Hubtel provider | Intentional external disclosure over HTTPS; provider retention applies |

## Channel checks

| Channel | Result |
|---|---|
| Application logs | Keyed and free-form PII/tokens/secrets redacted; exceptions strip trace args |
| Exception reports | Bounded API error envelope; request ID preserved; message/context redacted |
| Audit events | Summary redacted; no token/phone/email in synthetic test |
| Queued jobs | Serialized job contains UUIDs only; outbox content encrypted |
| SMS provider | Sanitized result classification; no raw body/recipient/credentials logged |
| Counter API responses | `Cache-Control: private, no-store`, `Pragma: no-cache`, `nosniff` |
| Tracking/public shop responses | `private, no-store`, `Pragma: no-cache`, `no-referrer`, `noindex`, `nosniff` |
| Invitation responses | `no-store, private`, `no-referrer` |
| Service worker cache | Public shell/release assets only; no staff JSON/token/admin paths |
| IndexedDB | Scoped staff working set; local-only, lease-bound, cleared on sign-out/401 where applicable |
| Analytics | None configured |
| SMS callbacks | No public callback route |
| Outbound HTTP | Hubtel SMS only; HTTPS, credentials in headers, sanitized errors |

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=PrivacyLoggingTest` | 3 tests, 43 assertions passed |
| `php artisan test --filter=RequestIdAndRedactionTest` | 5 tests, 53 assertions passed |
| `composer test` | 320 tests, 3007 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 110 tests passed |
| `npm run test:e2e` | 14 passed, 1 skipped (gated bandwidth harness) |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f11-02-tests.log`, `f11-02-lint.log`, `f11-02-typecheck.log`, `f11-02-unit.log`, `f11-02-e2e.log`
- Redactor: `app/Logging/SensitiveDataRedactor.php`, `RedactSensitiveDataProcessor.php`
- Tests: `tests/Feature/RequestIdAndRedactionTest.php`, `tests/Feature/PrivacyLoggingTest.php`
- Cache-header evidence: `tests/Feature/CounterHttpContractTest.php`, `PublicTrackingTest.php`
- Worker-cache evidence: `tests/e2e/counter-flow.spec.ts`
- Permission matrix: `reports/security/2026-11-11-813996f-authorization-matrix.md`

## Residual risks

- Free-form customer/device/complaint text is not automatically detectable by the redactor. The rule is: do not log it. New log statements need review.
- The reverse-proxy access log must be configured as above; the app cannot enforce it.
- IP addresses/user agents in access logs are outside the app redactor; retention/access policy is an owner input.
- Hubtel and the mail provider receive necessary recipient/content data; provider retention and DPA review remain external inputs.
- IndexedDB is local staff data on a managed device; device lock/sign-out discipline is required.
- `APP_DEBUG` must be false in staging/production to avoid detailed error pages.
- Log/backup retention and incident ownership remain external inputs.
- GitHub Actions remains deferred under ADR-014.

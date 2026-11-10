# F06-06 Public Privacy Verification

- Date: 2026-11-10
- Implementation commit: `ebc71b2` (F06-05 rotation/revocation); F06-06 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27, Laravel 13.42.0, Node 24.22.2
- Owner: Repair Smart engineering
- Scenario: public shop entry, tracking timeline, logo derivative, and staff link response privacy.

## Method

Automated Laravel feature tests:

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
. /home/ubuntu/.config/repair-smart/migrator-db.env
set +a
php artisan test --filter='PublicShopEntryTest|PublicTrackingTest|CounterTrackingLinkTest|RequestIdAndRedactionTest|BrandingTest'
```

The tests inspect response bodies, headers, asset origins, and redacted strings. No real customer data or tokens are stored in this report.

## Headers

| Surface | Headers verified |
|---|---|
| `/s/{shopSlug}` | `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex, nofollow`, `X-Content-Type-Options: nosniff`, noindex meta |
| `/s/{shopSlug}/t/{token}` | Same private/no-referrer/noindex/nosniff set, noindex meta |
| `/s/{shopSlug}/logo/{digest}` | Content-digested immutable cache, `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex, nofollow`, `nosniff` |
| Counter tracking-link response | `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer`, `nosniff`, noindex |

The logo keeps its one-year immutable cache because the path is content-digested; it still refuses referrers and indexing.

## Throttles

| Route | Limit |
|---|---|
| Public shop entry | 60/min per IP + shop slug |
| Public tracking timeline | 30/min per IP + shop slug |
| Public logo derivative | 120/min per IP |
| Counter tracking-link response | 60/min per authenticated session/IP |

## Redaction

- Query terms `q`, `query`, `search`, and `term` are redacted from logged/reported URLs.
- `/s/{slug}/t/{token}` paths redact the 32-character token.
- `/invite/{token}` paths redact the invitation token.
- Bearer tokens, phone numbers, secret-like key/value strings, and long hex values remain covered by the existing patterns.
- Tracking-token audit rows contain action/actor/field names only.

## Same-origin and no-JS checks

- Public page assets were parsed from `src`/`href` attributes; every absolute URL used the application host.
- No Google Fonts, Tag Manager, or jsDelivr references were present.
- The tracking page contains no `<script>` tags and renders the timeline server-side.
- Public labels are Blade-escaped; a stored `<script>` label appears as text.

## Automated results

| Suite | Result |
|---|---|
| `PublicShopEntryTest` | 4 tests, including headers, brands, logo, throttle, generic 404 |
| `PublicTrackingTest` | 6 tests, including public fields, refresh, timestamps, escape, 404s, throttle |
| `CounterTrackingLinkTest` | 4 tests, including trusted origin, sensitive headers, scope denial |
| `RequestIdAndRedactionTest` | 4 tests, including query/token/invite path redaction |
| `BrandingTest` | 7 tests, including logo privacy headers |

Full local suite at this checkpoint: 235 tests, 1830 assertions.

## Raw logs

- `/home/ubuntu/.cache/opencode/f06-06-tests.log`
- `/home/ubuntu/.cache/opencode/f06-06-lint.log`
- `/home/ubuntu/.cache/opencode/f06-06-build.log`

## Open issues

- F06-07 staff-to-guest browser handoff is still pending; no Phase 06 gate has been declared.
- GitHub Actions remains deferred under ADR-014.
- The public shop entry is throttled in-app; production proxy/access-log redaction still needs staging configuration.

# Bandwidth Evidence - 2026-11-11

- Commit: `f5c7e59` (F10-07 checkpoint); F10-08 commit follows
- Build command and artifact: `npm run build`; `public/build/counter-release.json`, release `sha256-2ed27c386d4d7d6df4f7f496564ee394e66f68013b2f9f623c4e5b228b80e32c`
- Environment / URL: local Ubuntu 26.04.1 LTS, PHP 8.4.27 / Laravel 13.42.0, `http://127.0.0.1:8010` (no TLS)
- Device and browser: Google Chrome 156.0.8078.47 headless, 360x800 viewport
- Network profile: loopback, no throttling
- Cache state: fresh context for cold setup; service worker cache intact for warm start
- Owner: Repair Smart engineering
- Measurement method: Playwright `request.sizes()` + `response.body()`; gzip via Node `zlib.gzipSync(level 9)`; negative sizes reported by Playwright for service-worker/cache hits are normalized to zero. Static/application bodies are reported separately from headers, TLS, and initial branch data.

## Targets

| Measure | Target | Observed | Result |
|---|---|---|---|
| Initial core shell assets | At most 200 KB encoded bodies | 32,128 B gzip (31.4 KiB) for shell + counter JS/CSS | Pass |
| Warm open with cache intact | Zero unchanged static asset bytes | 0 B network for `/counter`, counter JS, counter CSS; all from the service worker | Pass |
| One intake command | At most 10 KB encoded request + response | 269 B request + 156 B response = 425 B gzip | Pass |
| One status update command | At most 10 KB encoded request + response | 152 B request + 157 B response = 309 B gzip | Pass |
| Guest tracking refresh (application body) | At most 10 KB encoded | 1,168 B gzip HTML | Pass |
| Conditional release check | Unchanged body bytes not re-sent | HTTP 304, 0 B body | Pass |
| Accepted update | Missing assets only | New asset 9,154 B gzip + new shell 1,540 B gzip; existing counter JS/CSS not re-fetched | Pass |

## Cell-by-cell detail

### Cold first setup

| Resource | Raw bytes | Gzip bytes |
|---|---:|---:|
| `/counter` shell HTML | 6,087 | 1,540 |
| Counter CSS | 25,789 | 5,689 |
| Counter JS | 111,189 | 24,899 |
| **Core total** | **143,065** | **32,128** |
| Service worker + release descriptor + manifest | 11,381 | 2,768 |
| Anonymous session response | 133 | 142 |
| Request headers (excluded) | 10,592 | - |
| Response headers (excluded) | 5,891 | - |

The local PHP server sent no `Content-Encoding`; the gzip figures are computed from the exact response bodies. The raw core total is 143,065 B, also under 200 KB.

### Signed-in initial branch data

| Resource | Raw bytes | Gzip bytes |
|---|---:|---:|
| Bootstrap responses (2 requests: default branch + Alpha Main selection) | 3,415 | 1,254 |

This is initial branch data and is excluded from the app-body budget.

### Warm start

| Resource | From service worker | Network body |
|---|---|---:|
| `/counter` shell | Yes | 0 |
| Counter CSS | Yes | 0 |
| Counter JS | Yes | 0 |
| Session API (not a static asset) | No | 133 |

Warm static asset transfer is zero. The only network body is the small session response.

### Intake

| Part | Raw bytes | Gzip bytes |
|---|---:|---:|
| Command request | 365 | 269 |
| Receipt response | 177 | 156 |
| **Command total** | **542** | **425** |
| Follow-up GETs (queue/detail refresh) | 2,772 | 1,250 |

### Status update

| Part | Raw bytes | Gzip bytes |
|---|---:|---:|
| Command request | 171 | 152 |
| Receipt response | 177 | 157 |
| **Command total** | **348** | **309** |

### Guest tracking

| Resource | Raw bytes | Gzip bytes |
|---|---:|---:|
| Tracking HTML (first load) | 3,727 | 1,168 |
| Tracking HTML (refresh) | 3,727 | 1,168 |
| Public CSS (first load) | 50,606 | 9,154 |
| Public CSS (local refresh) | 50,606 | 9,154 |
| Logo | 0 | 0 |

The guest tracking application body is 1,168 B gzip. The public CSS is a static asset, reported separately; the local PHP server does not send immutable cache headers, so it is re-fetched on refresh. See the exception below.

### Conditional release check

- HTTP 304, zero body bytes.
- Strong ETag: `"49560fc4b05f1018fb5f98ca722eef3f83d4b49290663c37c1c9b62703763c09"`.

### Accepted update

Synthetic descriptor added the existing public CSS as a new release asset; all current counter assets were already cached.

| Part | Raw bytes | Gzip bytes |
|---|---:|---:|
| New asset (`public-B2CtRgnu.css`) | 50,606 | 9,154 |
| New per-release shell | 6,085 | 1,540 |
| Existing counter JS/CSS re-fetched | 0 | 0 |
| **Update download total** | **56,691** | **10,694** |

The existing counter JS/CSS were reused after byte/digest verification; the update fetched only the new asset and the shell for the new per-release cache.

## Separately reported costs

- HTTP headers: 10,592 B request + 5,891 B response on the cold path; excluded from the body budget.
- TLS/setup: not measured on local HTTP; production TLS is excluded from the application-body budget.
- Initial branch data: 3,415 raw / 1,254 gzip.
- Logo downloads: 0 B (fixture shops have no logo in this flow).
- Install icons/manifest: the manifest is included in the 2,768 B gzip service-worker/metadata total; icons were not fetched in these flows.
- Service worker and release metadata: 11,381 raw / 2,768 gzip.
- Update download: 56,691 raw / 10,694 gzip.
- Follow-up API refresh after intake: 2,772 raw / 1,250 gzip, reported separately from the action receipt.

## Exceptions and reasons

1. **Local server has no content encoding.** The PHP development server serves raw bodies. Gzip sizes are computed from the exact bodies; production must enable gzip or brotli. The raw cold core total (143 KB) also meets the 200 KB target.
2. **Public CSS is re-fetched on the local guest refresh.** The PHP development server does not set cache headers for `/build/assets/*`, so the 9,154 B gzip public CSS is downloaded again. Production must serve content-hashed build assets with `Cache-Control: public, max-age=31536000, immutable`; then the guest refresh transfers only the 1,168 B gzip HTML. If production omits immutable caching, the combined guest refresh is 10,322 B gzip — 322 B over the 10 KB text budget — and must be treated as a deployment exception. This is a staging/production check.
3. **The accepted-update fixture adds one existing public CSS asset.** Real releases vary; the meaningful result is that no unchanged counter asset was re-fetched and only the new asset plus the new shell were downloaded.
4. **Warm start still performs a session API request.** The static budget is zero; the 133 B session body is application data, not a static asset.

## Raw evidence

- Measurement harness: `tests/e2e/bandwidth.spec.ts` (gated; set `COUNTER_BANDWIDTH=1`).
- Command: `COUNTER_BANDWIDTH=1 npm run test:e2e -- --grep "bandwidth budget"`.
- JSON artifact: `test-results/bandwidth.json` (generated, not committed).
- Log: `/home/ubuntu/.cache/opencode/f10-08-bandwidth-5.log`.
- Screenshot/trace: not captured; Playwright request-size evidence is the source.

## Reproduce

1. Seed the isolated E2E database: `./scripts/setup-test-database.sh` and `DB_DATABASE=repair_smart_test php tests/e2e/seed.php`.
2. Run `COUNTER_BANDWIDTH=1 npm run test:e2e -- --grep "bandwidth budget"`.
3. Read `test-results/bandwidth.json` and the `BANDWIDTH_REPORT=` log line.
4. On staging, verify gzip/brotli and immutable `/build/assets/*` caching before accepting the guest-refresh exception.

## Open issues

- Staging/production must verify TLS setup, compression, and immutable build-asset caching.
- Background/worker-related request sizes are captured at the browser-context level; a HAR from a production-like reverse proxy is still recommended before launch.
- The synthetic update is not a full second Vite build; it proves missing-asset behavior, not a real release payload.
- Physical device/network profiles are F10-09.
- The Phase 09 real SMS gate remains open under F09-08.
- GitHub Actions remains deferred under ADR-014.

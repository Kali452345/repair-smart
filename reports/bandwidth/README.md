# Bandwidth Evidence

Use this template for the F10-08 bandwidth report and any later remeasurement. The budgets are recorded in [Launch boundaries](../../docs/launch-boundaries.md).

## Report template

```markdown
# Bandwidth evidence - YYYY-MM-DD

- Commit:
- Build command and artifact:
- Environment / URL:
- Device and browser:
- Network profile:
- Cache state:
- Owner:
- Measurement method:

## Targets

| Measure | Target | Observed | Result |
|---|---|---|---|
| Initial core shell assets | At most 200 KB encoded bodies |  |  |
| Warm open with cache intact | Zero unchanged static asset bytes |  |  |
| Typical text action or tracking refresh | At most 10 KB encoded request plus response bodies |  |  |
| Conditional release check | Unchanged body bytes not re-sent |  |  |
| Accepted update | Missing assets only |  |  |

## Separately reported costs

- HTTP headers:
- TLS/setup:
- Initial branch data:
- Logo downloads:
- Install icons/manifest:
- Service worker and release metadata:
- Update download:
- Exceptions and reasons:

## Raw evidence

- HAR or trace:
- CI log:
- Screenshot or recording:
```

## Harness

- Run `COUNTER_BANDWIDTH=1 npm run test:e2e -- --grep "bandwidth budget"`.
- The Playwright harness writes `test-results/bandwidth.json` and prints `BANDWIDTH_REPORT=`.
- The default E2E run skips this gated test.
- The harness uses the seeded E2E database and the production Vite build; it does not measure headers/TLS as application bodies.

## Rules

- Measure a production build, not the development server.
- Record cold first setup, warm open, one intake, one status update, guest refresh, conditional version check, and accepted update separately.
- Do not count headers, TLS, initial data, media, or updates inside the application-body budget.
- Record a budget exception with a reason and an acceptance test rather than silently exceeding the target.

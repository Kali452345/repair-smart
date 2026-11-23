# Workflow simplification verification — 2026-11-14

Baseline: main at 98e304f, local uncommitted improvement pass. No production deployment.

## Browser evidence

`npm run test:e2e`: **20 passed, 1 skipped** (explicitly gated bandwidth harness), compiled build, Chrome.

- New returning-customer test: staff account → Open repair counter → authorized branch → new intake → search real synthetic test records through the backend lookup → reuse a previous repair's customer/device → submit → server receipt/detail. Repeated at **360 × 900** and **1280 × 900**, with no horizontal overflow.
- Existing flows passed: new-customer intake, status change, tracking-link sharing/guest handoff, catalog selection, staff branch denial, keyboard/focus/contrast and 200% zoom.
- Offline recovery passed: pending intake/reload/reconnect, tab-close persistence, confirmed discard, installed-like cold reopen, cache eviction, update failure rollback, update retaining pending work/draft, and multi-tab update coordination.
- Initial regression found fixed install help intercepting queue clicks. Moving it into normal flow resolved both failed checks on the full rerun. See logs/errors.md.

## Frontend/build evidence

- PHP regression: **350 tests / 3161 assertions passed**, run sequentially after browser cleanup. Full Pint passed with writable temp override.
- TypeScript passed.
- Vitest: **126 tests passed**, including HTML-safe labels, lookup selection, offline/short-term prechecks, navigation/input stale-response fences, error retention, new-device selection clearing an old ID, and empty-offline/auth queue feedback.
- Production build passed. Counter assets: CSS 26.63 kB / 6.02 kB gzip; JS 124.66 kB / 28.12 kB gzip. No dependencies added. This is build output, not a new network bandwidth benchmark.
- `git diff --check` passed.

## Limits

Synthetic records are confined to existing test fixtures. No production data, paid resources, SMS delivery, physical handset installation, or live restore was attempted. The original November 8 specification is absent from this checkout; review used the governing PROJECT_BRIEF.md and technical design. Remaining feature/launch gaps are in docs/product-improvement-audit.md.

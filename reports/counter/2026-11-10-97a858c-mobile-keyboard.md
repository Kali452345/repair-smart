# F07-07 Mobile and Keyboard Flow Verification

- Date: 2026-11-10
- Implementation commit: `97a858c` (F07-06 checkpoint); F07-07 commit follows
- Environment: Ubuntu 26.04.1 LTS, Google Chrome 156.0.8078.47, Node 24.22.2, compiled Vite build
- Owner: Repair Smart engineering
- Scenario: compiled-build browser flows at 360x800 for staff sign-in, scope selection, intake, status update, tracking, branch denial, keyboard operation, long labels, and logout.

## Method

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
. /home/ubuntu/.config/repair-smart/migrator-db.env
set +a
npm run test:e2e
```

`npm run test:e2e` now:

1. Resets the isolated `repair_smart_test` database.
2. Seeds the Alpha/Beta fixtures, generated E2E passwords, a long diagnosing staff label, and one Alpha Main repair.
3. Builds the production Vite bundle.
4. Starts the app on `http://localhost:8010` against the test database with a matching `APP_URL`.
5. Runs Playwright in Chrome at 360x800 with clipboard permissions.
6. Resets the test database and removes fixture metadata when finished.

## Results

| Scenario | Result |
|---|---|
| Owner sign-in | Fortify login redirects to `/account` |
| Scope selection | Owner selects Alpha Main; header shows the active shop/branch |
| Keyboard order | Sign out -> New intake; Back to queue -> first status action |
| Intake | Keyboard submission creates one repair; notice has `role="status"` |
| Status update | Keyboard activation of `Under Diagnosis` shows version 2 |
| Long label | Long diagnosing staff label wraps in detail and queue; no horizontal overflow |
| Tracking link | `Get tracking link` copies the exact URL from the clipboard |
| Guest tracking | Fresh guest context shows `Alpha Repairs` + `Under Diagnosis`, no customer name |
| Queue return | New repair row is present with the long staff label |
| Logout | Counter returns to `unauthenticated` with the `/login` link |
| Front-desk scope | Only Alpha Main appears in shop/branch selectors |
| Branch denial | Direct Annex bootstrap request returns 403 |
| Keyboard filtering | Search -> filtered-empty -> Clear filters restores rows |
| Anonymous shell | Sign-in prompt at 360x800 with no customer data |

## Tests

| Suite | Result |
|---|---|
| `composer test` | 237 tests, 1850 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 29 tests passed |
| `npm run test:e2e` | 3 Playwright tests passed in Chrome |
| `npm run build` | Passed; counter CSS 24.04 kB, counter JS 49.14 kB |

## Evidence files

- Playwright assertions and traces are produced under `test-results/` when a test fails.
- Test logs: `/home/ubuntu/.cache/opencode/f07-07-tests.log`, `f07-07-lint.log`, `f07-07-npm-check.log`.
- Earlier screenshot evidence remains at `/home/ubuntu/.cache/opencode/f07-0*-360.png`.

## Open issues

- Headless Chrome is the only browser used; native share remains covered by a mocked Vitest API and needs a manual phone check before staging.
- GitHub Actions remains deferred under ADR-014; this is local compiled-build evidence, not CI evidence.
- Offline persistence, service-worker caching, and sync are Phase 08.
- The E2E suite resets the isolated test database and refuses to seed a database whose name does not end in `_test`.

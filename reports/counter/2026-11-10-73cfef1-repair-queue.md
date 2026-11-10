# F07-03 Repair Queue Verification

- Date: 2026-11-10
- Implementation commit: `73cfef1` (F07-02 startup); F07-03 commit follows
- Environment: Ubuntu 26.04.1 LTS, Google Chrome 156.0.8078.47 headless, Node 24.22.2
- Owner: Repair Smart engineering
- Scenario: scoped repair queue at 360 px with three jobs, status filter, local search, filtered-empty, and empty-branch states.

## Method

1. Seeded `queue-repairs` with `Queue Main` and `Queue Annex`.
2. Created three synthetic repairs on Queue Main with models Demo A/B/C.
3. Changed one job to `diagnosing` and another to `diagnosing` then `in_progress`.
4. Logged in as the owner, opened `/counter`, selected Queue Main.
5. Captured the queue, searched `Demo B`, filtered to Under Diagnosis, searched a missing term, cleared filters, and switched to Queue Annex.
6. Reset the local database to zero shops after evidence collection.

## Results

| Check | Result |
|---|---|
| Active scope | `Queue Repairs / Queue Main` |
| Queue rows | 3 of 3 jobs |
| Search `Demo B` | 1 visible row |
| Status filter `diagnosing` | 1 visible row (`RS-000002`) |
| Missing search term | `0 of 3 jobs`; filtered-empty copy shown |
| Clear filters | 3 rows visible again |
| Empty branch | Queue Annex shows `No repairs in this branch yet.`; no filtered-empty block |
| Placeholder actions | New intake notice; job link notice |
| 360 px layout | Cards, controls, and buttons fit without horizontal overflow |

## Tests

| Suite | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 14 tests passed |
| `npm run build` | Passed; counter JS increased with queue/startup modules |
| PHP suite | 236 tests, 1837 assertions passed at the F07-02 checkpoint; rerun after F07-03 |

## Evidence files

Outside the repository:

- Queue: `/home/ubuntu/.cache/opencode/f07-03-queue-360.png`
- Filtered empty: `/home/ubuntu/.cache/opencode/f07-03-filtered-empty-360.png`
- Empty branch: `/home/ubuntu/.cache/opencode/f07-03-empty-branch-360.png`
- DOM: `/home/ubuntu/.cache/opencode/f07-03-queue.html`
- Server log: `/home/ubuntu/.cache/opencode/f07-03-browser-serve.log`

## Open issues

- Detail/intake links are placeholders until F07-04/F07-05.
- Queue data is in memory only; IndexedDB/offline persistence begins later.
- Headless Chrome is the only browser used.
- GitHub Actions remains deferred under ADR-014.

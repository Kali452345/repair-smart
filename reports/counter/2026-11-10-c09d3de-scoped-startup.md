# F07-02 Scoped Counter Startup Verification

- Date: 2026-11-10
- Implementation commit: `c09d3de` (F07-01 counter entry); F07-02 commit follows
- Environment: Ubuntu 26.04.1 LTS, Google Chrome 156.0.8078.47 headless, Node 24.22.2
- Owner: Repair Smart engineering
- Scenario: multi-shop/front-desk startup, shop and branch switching, persistent scope header, and sign-out.

## Method

1. Seeded synthetic `Counter Alpha` (Alpha Main, Alpha Annex) and `Counter Beta` (Beta Main) shops.
2. Added a front-desk user with enabled grants to Alpha Main, Alpha Annex, and Beta Main.
3. Logged in through `/login` in a clean Chrome context at 360x800.
4. Opened `/counter` and selected Alpha Main, then switched to Beta Main, back to Alpha, then Alpha Annex.
5. Signed out and confirmed the sign-in state.
6. Reset the local database to zero shops after evidence collection.

## Results

| Check | Result |
|---|---|
| Loading/unauthenticated | Playwright test shows `Sign in to the counter` and the `/login` link |
| Initial authorized scope | `Counter Alpha / Alpha Main`, settings revision 1, 0 recent jobs |
| Shop switch | Header becomes `Counter Beta / Beta Main`; no `Alpha Main` remains in the counter body |
| Branch switch | Header becomes `Counter Alpha / Alpha Annex` |
| Scope persistence | Selected shop/branch stored per user in `sessionStorage`; no customer/repair data stored |
| Sign out | Root state `unauthenticated`, sign-in screen visible, stored scope cleared |
| No-membership/bootstrap failure | Covered by Vitest state tests |
| XSS | Shop labels escaped; an injected `<script>` renders as text |

## Tests

| Suite | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 11 tests passed |
| `npm run test:e2e` | Anonymous shell/startup passed |
| `npm run build` | Passed; counter JS 10.31 kB, counter CSS 22.79 kB |
| PHP suite | 236 tests, 1837 assertions passed at the F07-01 checkpoint; rerun after F07-02 |

## Evidence files

Outside the repository:

- Alpha Main screenshot: `/home/ubuntu/.cache/opencode/f07-02-alpha-main-360.png`
- Beta Main screenshot: `/home/ubuntu/.cache/opencode/f07-02-beta-main-360.png`
- Alpha Annex screenshot: `/home/ubuntu/.cache/opencode/f07-02-alpha-annex-360.png`
- Signed-out screenshot: `/home/ubuntu/.cache/opencode/f07-02-signed-out-360.png`
- Alpha DOM: `/home/ubuntu/.cache/opencode/f07-02-alpha-main.html`
- Server/browser logs: `/home/ubuntu/.cache/opencode/f07-02-browser-serve.log`

## Open issues

- Headless Chrome is the only browser used.
- GitHub Actions remains deferred under ADR-014.
- Offline scope/lease/IndexedDB data starts after F07-02; only the selected scope is persisted for now.

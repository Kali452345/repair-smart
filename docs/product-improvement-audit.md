# Product improvement audit — 2026-11-14

Baseline: PROJECT_BRIEF.md, technical design, phased plan, future optimization, source implementation, and handoff at 98e304f. Owner requested simplification and an audit of unfinished features. The November 8 original specification is not present in tracked repository files; do not claim it was reviewed.

| Area | Observed state | Action / remaining work |
|---|---|---|
| Returning customer intake | Raw UUID entry and a stale promise of later lookup despite an implemented server endpoint | Connected explicit name/full-phone search; select a customer for a new device or reuse a previous repair's customer/device. Known-ID fallback retained. |
| Production security/tooling | Reset links used request URL generation; test reset safety depended on a later seeder check | Configured-origin reset links, exact production trusted hosts, and early shared database-reset guards added and tested. |
| Account navigation | No primary counter link | Added Open repair counter ahead of administration. Counter still resolves live access. |
| Queue connection | Hard-coded Connected, duplicate empty-branch offline warning | Correct connection/auth label and one offline warning. |
| Queue clarity | Developer-oriented cursor/version copy and empty-state explanation | Removed cursor and implementation copy; show saved-to-shop versus local save. |
| Install app card | Fixed bottom card intercepted mobile Sync now / Discard local work clicks in browser regression | Moved install help into normal document flow; no operational controls covered. |
| Counter accessibility | Nested main landmarks | One main landmark; shared visible input focus and reduced-motion behavior. |
| Layout | Narrow single-column queue at desktop widths | Two columns at desktop; single-column mobile. Shared lightweight styling; no fonts or dependencies added. |
| Existing device selection | No dedicated customer-device endpoint | Reuse device from an authorized previous repair. Known-ID fallback remains for devices without a visible repair. A dedicated device browser remains a future improvement. |
| Catalog | Optional catalog plumbing and synthetic test data; no approved production dataset | Content still requires owner device list, images, permissions, and verification. Never replace this with demo data in production. |
| Repair knowledge base | F17-05 not implemented | Remains planned; needs curated content and private media authorization. |
| SMS | Adapter/outbox tested locally; actual handset delivery blocked | EXT-004/006/007/008 and F09-08 remain required. |
| Hosting and backups | Live target/restore not yet proven | Added executable ops preflight/health/heartbeats, recovery SMS pause, monitoring/restore runbooks and a verified synthetic isolated restore. F12-01 vendor/cost/role proof and live F12-04/05 gates remain open. |
| Device install | Browser/emulation evidence exists | Physical Android/iOS installation/recovery remains a launch check. |
| CI | Workflow exists, account billing blocks execution | ADR-014 remains open. |
| Customer self-service, printing, payments, inventory, WhatsApp | Explicitly deferred by baseline | Keep deferred; broad improvement request does not establish provider credentials or change launch requirements. |

Verification results and exact stopping point are recorded in logs/progress.md and logs/handoff.md. Local improvements do not constitute production sign-off.

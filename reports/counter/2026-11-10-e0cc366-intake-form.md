# F07-04 Counter Intake Form Verification

- Date: 2026-11-10
- Implementation commit: `e0cc366` (F07-03 queue); F07-04 commit follows
- Environment: Ubuntu 26.04.1 LTS, Google Chrome 156.0.8078.47 headless, Node 24.22.2
- Owner: Repair Smart engineering
- Scenario: online intake at 360 px, phone-less save with SMS off, inline validation/focus, and duplicate-submit protection.

## Method

1. Seeded `intake-repairs` with `Intake Main` and an owner.
2. Logged in and opened `/counter`.
3. Opened New intake, filled a new customer (no phone), new device, and fault; left SMS off.
4. Submitted once and confirmed the receipt notice/queue row.
5. Opened New intake again, submitted empty, and confirmed inline errors and first-invalid focus.
6. Reset the local database after evidence collection.

## Results

| Check | Result |
|---|---|
| Form scope | `Intake Repairs / Intake Main` |
| New customer/device fields | Present and labeled |
| Phone-less save | Accepted with SMS off |
| Receipt | `Repair RS-000001 saved.` |
| Queue refresh | One row, reference `RS-000001`, status Received, version 1 |
| Empty submit | Inline name error; focus on `customer_name` |
| Duplicate submit | Controller/API test prevents a second command while pending |
| Oversized complaint | Client validation blocks over 500 characters |
| Existing selection | Command payload test passes existing customer/device IDs |
| 360 px layout | Single-column form, 44 px controls, no horizontal overflow |

## Tests

| Suite | Result |
|---|---|
| `npm run typecheck` | Passed |
| `npm run test:unit` | 20 tests passed |
| `npm run build` | Passed; counter JS increased with queue/intake modules |
| PHP suite | 236 tests, 1837 assertions passed at F07-03; rerun after F07-04 |

## Evidence files

Outside the repository:

- Intake form: `/home/ubuntu/.cache/opencode/f07-04-intake-form-360.png`
- Saved queue: `/home/ubuntu/.cache/opencode/f07-04-intake-saved-360.png`
- Validation errors: `/home/ubuntu/.cache/opencode/f07-04-intake-errors-360.png`
- Form DOM: `/home/ubuntu/.cache/opencode/f07-04-intake-form.html`
- Saved DOM: `/home/ubuntu/.cache/opencode/f07-04-intake-saved.html`

## Open issues

- Existing customer/device selection currently uses IDs; online lookup arrives in a later counter task.
- Drafts/commands are in memory only; offline persistence starts later.
- Headless Chrome is the only browser used.
- GitHub Actions remains deferred under ADR-014.

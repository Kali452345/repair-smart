# Browser Evidence

Use this template for browser and device acceptance evidence. Use the fixture identities in [Staging fixtures](../../docs/fixtures.md).

## Report template

```markdown
# Browser evidence - YYYY-MM-DD

- Commit:
- Environment / URL:
- Device:
- OS:
- Browser and version:
- Viewport:
- Install mode (browser / installed PWA):
- Owner:

## Scenarios

| Scenario | Expected | Observed | Result | Evidence |
|---|---|---|---|---|
| Sign in and branch selection | Correct branch scope |  |  |  |
| Intake at 360 px | One repair, usable form |  |  |  |
| Status update | Public timeline updates on refresh |  |  |  |
| Keyboard-only flow | Focus order, labels, visible focus |  |  |  |
| Public tracking in private browser | Correct shop and status, no private data |  |  |  |
| Offline save and restart | Pending write survives |  |  |  |
| Reconnect and sync | Operation reaches server once |  |  |  |
| Update prompt and reload | User-controlled update, no data loss |  |  |  |
| Branch denial | Main-only user denied Annex |  |  |  |

## Evidence links

- Screenshots or recording:
- Playwright report/trace:
- Network or console notes:

## Open issues

- None.
```

## Manual device coverage

Record physical Android Chrome and iOS Safari/installed web-app checks when available. If a device is unavailable, keep the check open and name the blocker. Do not substitute a desktop viewport for the required physical-device launch check.

## Privacy

Redact tokens, customer details, phone numbers, and provider payloads from screenshots and traces. Use fixture data only.

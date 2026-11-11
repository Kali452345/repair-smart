# F11-05 Accessibility and Small-Screen Verification

- Date: 2026-11-11
- Implementation commit: `5f4a77d` (F11-04 checkpoint); F11-05 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Google Chrome 156.0.8078.47, 360x800 and 200% CSS zoom
- Owner: Repair Smart engineering
- Scenario: keyboard-only workflow, screen-reader role/name smoke check, focus recovery, 360 px, 200% zoom, long statuses/display names, contrast, touch targets, and loading/offline feedback.

## Results

| Check | Result |
|---|---|
| Keyboard-only queue -> intake | Sign out -> Tab -> New intake -> Enter opens the form |
| Keyboard-only detail | Back -> Tab -> first status action -> Enter updates the status |
| Validation focus | Empty submit focuses `customer_name`, marks `aria-invalid`, and shows required text |
| Screen-reader smoke | Heading "Repair queue"; labelled Shop/Branch comboboxes; labelled searchbox; New intake button; live status regions |
| Status without color | Queue rows and status strips include text labels; issues/conflicts use explicit text and actions |
| Touch targets | New intake is at least 44x44 CSS px |
| Contrast | h1, primary button, and storage status are at least 4.5:1 after darkening muted text |
| 360 px | Queue, intake, detail, update/offline strips, and install guidance fit without horizontal overflow |
| 200% zoom | CSS zoom 2 at 360 px has no horizontal overflow; New intake and intake fields remain visible/usable |
| Long labels | Existing owner flow renders the long diagnosis label and keeps the layout at 360 px |
| Loading/offline feedback | Shell/loading/offline/ready/error/install strips use text and live regions |

## Fix applied

Tailwind v4 reports computed colors as `oklch()`, which the first contrast probe could not parse. The probe now resolves colors through a 1x1 canvas pixel.

The muted counter text used `text-stone-500`; the storage status measured 4.39:1 on the stone background, just below WCAG AA for normal text. All counter view muted text was changed to `text-stone-600`, which passes the 4.5:1 probe.

## Tests

| Suite | Result |
|---|---|
| Accessibility smoke + 200% zoom | 2 Playwright tests passed |
| `npm run test:e2e` | 18 passed, 1 skipped (gated bandwidth harness) |
| `npm run test:unit` | 112 tests passed |
| `composer test` | 326 tests, 3029 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run build` | Passed; counter CSS 25.78 kB, counter JS 112.51 kB; release `sha256-53c1bbd...` |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f11-05-e2e-final-3.log`, `f11-05-tests-final.log`, `f11-05-lint-final.log`, `f11-05-typecheck-final.log`, `f11-05-unit-final.log`, `f11-05-build-final.log`
- Tests: `tests/e2e/counter-flow.spec.ts` (accessibility smoke, 200% zoom, owner key flow, front desk layout)
- Views: `resources/counter/views/app.ts`, `queue.ts`, `detail.ts`, `intake.ts`
- Shell: `resources/views/counter/shell.blade.php`

## Residual risks

- No real screen reader (NVDA/VoiceOver) was available; the smoke check uses roles, names, live regions, and keyboard behavior only.
- No axe-core/Lighthouse audit was added; contrast is sampled on three representative elements.
- 200% zoom is emulated with CSS `zoom: 2`, not the browser's UI zoom; both should be checked on physical devices.
- Physical Android/iOS touch/keyboard/switch-access behavior remains a launch check.
- The login/counter E2E throttles are raised only for the isolated Playwright server; production defaults remain 5 login/min and the configured counter limits.
- GitHub Actions remains deferred under ADR-014.
- Real SMS delivery and physical install checks remain launch gates.

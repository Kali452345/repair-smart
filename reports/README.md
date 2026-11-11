# Verification Reports

This directory holds the small, reviewable evidence reports for browser, bandwidth, and recovery checks. Ownership, command names, and gate rules are in [Verification and Release Ownership](../docs/verification-and-release.md).

## Layout

```text
reports/
  README.md
  browser/     Manual and automated browser evidence
  bandwidth/   Cold, warm, action, and update measurements
  recovery/    Replay, conflict, upgrade, restore, and rollback evidence
  security/    Authorization, privacy, logging, and sensitive-data evidence
  performance/ Data, queue, lock, worker, and asset-budget measurements
  release/     Regression gate, launch acceptance inventory, and release evidence
  onboarding/  Independent shop provisioning, ownership, branding, and access evidence
  api/         Counter HTTP contract, replay, response-size, and error-code evidence
  tracking/    Public tracking privacy, guest rendering, and staff handoff evidence
  counter/     Counter shell, startup, scope, queue, intake, detail, and offline evidence
  sms/         SMS outbox, templates, provider adapter, retry, and handset evidence
```

## Rules

- Every report names the date, commit, environment, scenario, command or manual method, result, owner, and open issues.
- Link the phase or task in `logs/progress.md`.
- Do not include customer names, phone numbers, tracking tokens, credentials, provider payloads, or unredacted screenshots.
- Use the fixture identities from `docs/fixtures.md`.
- Keep large raw artifacts outside the repository and link to them. Commit only small reports and approved redacted evidence.
- Do not mark a check passed if it was not run. Record the concrete blocker instead.
- Retain evidence through the pilot and final release review. Archive rather than silently delete it.

## Naming

- Browser: `reports/browser/YYYY-MM-DD-<short-commit>-<device>.md`
- Bandwidth: `reports/bandwidth/YYYY-MM-DD-<short-commit>.md`
- Recovery: `reports/recovery/YYYY-MM-DD-<scenario>.md`
- Onboarding: `reports/onboarding/YYYY-MM-DD-<short-commit>-<scenario>.md`
- API: `reports/api/YYYY-MM-DD-<short-commit>-<scenario>.md`
- Tracking: `reports/tracking/YYYY-MM-DD-<short-commit>-<scenario>.md`
- Counter: `reports/counter/YYYY-MM-DD-<short-commit>-<scenario>.md`
- SMS: `reports/sms/YYYY-MM-DD-<short-commit>-<scenario>.md`
- Security: `reports/security/YYYY-MM-DD-<short-commit>-<scenario>.md`
- Performance: `reports/performance/YYYY-MM-DD-<short-commit>-<scenario>.md`
- Release: `reports/release/YYYY-MM-DD-<short-commit>-<scenario>.md`

Use the templates in each subdirectory.

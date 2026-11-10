# Pilot Feedback

Status **template ready**; no pilot has started.

This log records pilot feedback and its triage. It is maintained during Phase 13 and the pilot. Do not record customer names, phone numbers, complaints, tracking tokens, credentials, or provider payloads here. Use a repair reference, fixture identity, or a generic description instead.

## Classification

| Class | Meaning |
|---|---|
| `launch-defect` | Blocks safe pilot use or a launch acceptance gate |
| `deferred` | Valid request outside the launch boundary; link Future Optimization |
| `training` | Operator confusion, copy issue, or missing guidance |
| `operational` | Device, network, provider, backup, or process issue |

## Status

| Status | Meaning |
|---|---|
| Open | Reported, not triaged |
| Triaged | Owner and classification assigned |
| In progress | Being fixed or investigated |
| Verified | Fix or guidance confirmed with the reporter |
| Deferred | Recorded for after launch |

## Triage rules

- The project owner reviews feedback with the front-desk lead during the pilot.
- A launch defect gets an owner and a target fix before launch is declared complete.
- A deferred item is linked from [Future Optimization](../docs/future-optimization.md) and does not silently expand launch scope.
- Training feedback updates staff guidance or the manual continuity procedure.
- Operational feedback may update `docs/external-inputs.md`, `docs/local-development.md`, or the runbook.
- Never paste customer payloads into this log.

## Feedback table

| ID | Date | Source | Area | Observation | Class | Owner | Status | Evidence / follow-up |
|---|---|---|---|---|---|---|---|---|
| PF-000 |  |  |  | No pilot feedback recorded yet |  |  |  |  |

## Entry template

```markdown
## PF-XXX - Short title

- Date:
- Source: owner / front desk / technician / customer-safe summary
- Area: intake / status / tracking / SMS / offline / update / settings
- Observation:
- Class: launch-defect / deferred / training / operational
- Impact:
- Owner:
- Status: Open / Triaged / In progress / Verified / Deferred
- Follow-up or linked commit:
```

# Recovery Evidence

Use this template for replay, stale-write, pending-write upgrade, restore, rollback, and token-rotation evidence.

## Report template

```markdown
# Recovery evidence - YYYY-MM-DD

- Commit:
- Environment:
- Scenario:
- Owner:
- Expected invariant:
- Observed result:
- Data-loss window:
- Evidence links:

## Steps performed

1.

## Checks

| Check | Expected | Observed | Result |
|---|---|---|---|
|  |  |  |  |

## Follow-up

- None.
```

## Required scenarios

- Committed operation with a lost response, then the exact retry.
- Two devices updating the same repair; one change conflicts and is resolved explicitly.
- PWA or application upgrade with an unsynced pending write.
- Backup restore into an isolated environment with outbound SMS disabled.
- Release rollback or release-pointer rollback.
- Tracking-link rotation/revocation and old-URL failure.
- Worker, scheduler, and queue recovery after restart.

## Rules

- Record the commit, environment, date, decision owner, and executor.
- Preserve the original failed attempt and the final accepted state.
- Record a data-loss window and obtain owner approval before a destructive restore.
- Do not include customer payloads, raw phone numbers, tokens, or provider credentials.
- Link the runbook or command used and any sanitized logs.

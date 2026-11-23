# Production hardening — 2026-11-14

Working tree: main based on 98e304f, uncommitted implementation including the preceding counter simplification. This report is local evidence; launch remains unapproved.

## Verified implementation

- Private read-only `ops:preflight --json` reports production settings, asset/config readiness, pending migrations, runtime-role/ownership/forced-RLS checks without credentials or raw connection errors.
- `ops:health --json` reports counts/ages only. Unit/feature checks cover absent/stale/future heartbeats, stale delayed probe completion, bounded unique dispatch, due-only queue lag, privacy-safe multi-tenant SMS aggregates, backup receipt failures, volume threshold and forced test alert exit status.
- Real local database queue probe: scheduler recorded; worker heartbeat failed before consumption; `queue:work database --once --tries=1 --timeout=20` consumed the probe; worker/scheduler then passed. Outbound SMS remained disabled. No actual operator notification was sent.
- Recovery pause verified at sweep/job/reconciler/provider boundaries. A pending intent retains state/attempts through pause and sends once through the fake when resumed; direct Hubtel send/status calls perform no HTTP while paused.
- Controlled request-root reproduction generated a reset notification to attacker.example.test before the fix. Configured-origin callback and shared origin validation now keep reset/tracking links canonical; exact-host production tests reject attacker and unapproved subdomain requests.
- Reset guards reject six unsafe DB configurations and both wrappers before execution/cleanup, without invoking DB tools. They now run in composer test.
- Publish cache generation removes deployment-only migrator variables from its environment. A fake PHP boundary verifies both cache commands receive no migration variables while unrelated configuration is retained; this also runs in composer test. No full live deployment of these uncommitted changes is claimed.
- Applied existing additive migration 000036 to development DB and verified no pending migrations; test DB and development DB are separate.

## Regression

| Check | Result |
|---|---|
| composer test / PHP | 364 passed / 3237 assertions; includes test-target guard (cache-environment shell check also passed separately and is now in composer test) |
| npm run check | TypeScript passed; 126 Vitest passed; production build passed |
| npm run test:e2e | 20 passed, 1 intentionally gated bandwidth skip |
| Full Pint | Passed |
| composer validate | Passed |
| Shell syntax / DB guard / runtime-cache environment | Passed |
| Composer audit | Zero advisories / zero abandoned packages reported |
| npm audit | Zero vulnerabilities reported |
| git diff --check | Passed |

Browser regression includes mobile/desktop returning-customer intake against the actual scoped API, new intake/status/guest tracking, branch denial, catalog, keyboard/contrast/zoom, offline replay/discard/reopen, and multi-tab/user-approved updates. Dependency audits describe the point-in-time package databases, not a complete infrastructure security audit.

## Isolated restore rehearsal

`rehearse-local-restore.sh`: **3 seconds** on the final tiny synthetic fixture (earlier pass 2 seconds). Separate random database and copied object root; operator dump/restore and restricted runtime verification. No development DB reset and no SMS sent. Source and restored aggregates matched:

```json
{"shops":2,"repairs":2,"events":2,"tracking_tokens":2,"sms":1,"pending_sms":1,"logos":1,"catalog_files":4}
```

Verifier checked no-context fail-closed reads across tenant tables, scoped counts, repair/latest-event consistency, tracking ciphertext/digests, encrypted SMS fields, pending state and referenced objects. The drill also rejected an incorrect APP_KEY and an empty object root. Temporary archive/object/target resources were cleaned up. Final test-database setup reset the dedicated test DB after the last rehearsal. Connection identity is also checked against the requested isolated target, and URL/alternate connection overrides are rejected.

Limitations: original local encryption key was retained, not recovered from a production vault; no production-scale dataset, provider backup/PITR, physical handset, restored public-browser walkthrough or live operator escalation. None of those launch gates is closed by this report.

## Decision

Not ready for official production use. See docs/production-readiness.md for precise host, SMS/mail, monitoring, backup/restore, device and release-owner gates. No new dependencies or schema migration was added; old offline command formats remain compatible.

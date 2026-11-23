# Production readiness — 2026-11-14

**Decision: not approved for official production use.** The core repair tracker is verified locally; customer-facing launch needs the live checks below. No production deployment or paid resource was created.

## What improved

- The counter now supports returning-customer lookup and previous-device reuse, has a direct account entry, clearer queue feedback and usable mobile installation help (prior improvement pass).
- Executable private production preflight checks configuration, compiled assets, pending migrations, runtime privileges and forced tenant RLS; local execution found and prompted application of the existing catalog-image migration 000036.
- Private health checks cover scheduler/worker freshness, due queue/SMS age, failed jobs, uncertain sends, volume capacity and reported off-host backup age. An old delayed heartbeat cannot hide queue latency.
- Explicit SMS recovery pause stops sweep, worker claim, reconciliation and Hubtel I/O while retaining intents/attempts. Recovery instructions include config-cache and worker restart requirements.
- Password-reset links use the configured origin. Production trusted hosts accept only its exact hostname. Controlled host-spoof and notification tests verify this boundary.
- Test resets are constrained before execution/cleanup to the exact local test DB; connection URLs and alternate migration targets are rejected.
- A local synthetic restore rebuilds a separate database and object root and verifies tenant isolation, repair timelines, tracking ciphertext/digests, encrypted pending SMS, logos and catalog files. Wrong encryption keys and missing objects are negative checks.

## Release blockers and ownership

| Gate | Evidence still needed | Owner / dependency |
|---|---|---|
| Approved hosting and role model | Approved plan/cost, TLS/domain, non-owner runtime with forced RLS, trusted proxy configuration, staging capacity/load | F12-01/02; EXT-001–004; owner + implementer |
| Real SMS | Approved sender/credentials/test handset; intake and Ready messages arrive once, link opens, delivery reconciles | F09-08; EXT-006–008; owner + implementer |
| Transactional mail | Password-reset email reaches an approved mailbox with canonical HTTPS link | External mail input + operator |
| Real backup/restore | Off-host backup/retention and key escrow, isolated host restore under four hours, object/timeline/link checks, provider reconciliation, recorded RPO | F12-05; EXT-012/013 |
| Live monitoring | Independent monitor and operator receive a test alert; worker/scheduler stop/restart alerts and recovery; redacted auth/5xx monitoring | F12-04; EXT-014 |
| Real staff devices | Android/iOS installation, offline intake/restart/reconnect, pending update and lost-device procedure on pilot hardware | F10/13; approved participants/devices |
| Release/policy approval | CI execution or explicitly approved alternate evidence, consent/retention ownership, trained staff, incident/manual-intake procedure and owner acceptance | ADR-014, F12-07/F13 |

The original November 8 spec is absent from this checkout. This assessment follows PROJECT_BRIEF.md and technical-design.md. Payments, inventory, printing, WhatsApp and the not-yet-built repair knowledge base are optional/deferred scope, not invented prerequisites for the core tracker. Catalog production content still needs approved data/photos; free-text intake remains fully available.

## Operator workflow

1. Prepare the real host using deployment-runbook.md. Run `php artisan ops:preflight --json` with runtime credentials; fix every failed automated check without granting elevated runtime privileges.
2. Configure the independent monitor to execute `ops:health --json` and alert on nonzero exit/timeout. Exercise `--test-alert`, then actual staging worker/scheduler failure and recovery.
3. Complete backup-restore-runbook.md on the approved host with outbound delivery disabled. Reconcile sends across the restore window before enabling workers.
4. Record real mail/SMS/device evidence and obtain release-owner sign-off. A green preflight/health result is evidence, not an automatic production approval.

The local environment intentionally still fails production settings (debug/local HTTP, log mail, absent real SMS, uncached runtime configuration, no verified off-host receipt). Do not relabel it as production to hide those failures.

See operations-runbook.md, backup-restore-runbook.md and reports/release/2026-11-14-production-hardening.md for implementation and verification details.

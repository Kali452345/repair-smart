# Verification and Release Ownership

Status **frozen for Phase 00** (F00-06)

Last verified **2026-11-10**

Companion [Launch acceptance checks](testing.md), [Toolchain baseline](toolchain.md), [Local development](local-development.md), [External inputs](external-inputs.md), [Staging fixtures](fixtures.md), and [Decisions](decisions.md)

This document freezes where version pins, test commands, release approvals, rollback ownership, and pilot feedback are recorded. It also defines the initial reporting artifacts for browser, bandwidth, and recovery evidence.

The project owner remains the final authority for launch and production. Roles below may be held by the same person during the pilot, but each responsibility must remain explicit and evidence must be recorded in the listed location.

## Sources of truth

| Item | Canonical location | Notes |
|---|---|---|
| Toolchain pins and support sources | [docs/toolchain.md](toolchain.md) | PHP, Composer, Laravel, Filament, Node/npm, PostgreSQL, Vite, Tailwind, CI actions |
| Exact PHP dependency set | `composer.lock` | Created at F01-02; `composer.json` keeps ecosystem ranges |
| Exact JavaScript dependency set | `package-lock.json` | Created at F01-02; `package.json` keeps ecosystem ranges |
| Node version selection | `.nvmrc` and/or `package.json` `engines` | Added at F01-02; CI uses the exact version |
| Application test commands | This document and [docs/testing.md](testing.md) | Exact runner commands are confirmed when each runner is introduced |
| Phase-gate evidence | [logs/progress.md](../logs/progress.md) | Task ID, commit, commands, results, artifacts, unresolved items |
| Failures and fixes | [logs/errors.md](../logs/errors.md) | Status `OPEN` or `RESOLVED`; do not mark resolved until tested |
| Launch acceptance results | [docs/testing.md](testing.md) and [reports/](../reports/README.md) | Link detailed evidence from the acceptance check |
| External input status | [docs/external-inputs.md](external-inputs.md) | Domains, hosting, SMS, email, pilot users, devices, recovery ownership |
| Pilot feedback | [logs/pilot-feedback.md](../logs/pilot-feedback.md) | No customer identifiers or payloads |
| Rollback and restore evidence | [reports/recovery/](../reports/recovery/README.md) and [logs/errors.md](../logs/errors.md) | Include commit, environment, decision, result, data-loss window |

## Ownership

| Role | Responsibility | Current assignment | Recorded in |
|---|---|---|---|
| Project owner | Launch scope, production activation, final release approval, data-loss decisions, pilot acceptance | Project owner; named contact still to be confirmed for production | This document and [external inputs](external-inputs.md) EXT-016 |
| Implementation owner | Pins, implementation, automated tests, evidence preparation, defect fixes | Implementation agent / project maintainer | This document and `logs/progress.md` |
| Platform operator | Staging and production provisioning, deployment, worker/scheduler checks, monitoring, restore execution | Project owner until a named operator is delegated | [External inputs](external-inputs.md) EXT-014 and EXT-016 |
| Release approver | Confirms the candidate, evidence, external inputs, and rollback plan | Project owner | This document and [reports/README.md](../reports/README.md) |
| Rollback owner | Authorizes rollback or restore; confirms data-loss acceptance | Project owner | This document and `reports/recovery/` |
| Rollback executor | Executes code, release-pointer, worker, or database recovery steps | Platform operator | `reports/recovery/` |
| Pilot feedback owner | Collects, classifies, and routes pilot feedback | Project owner with the front-desk lead | [logs/pilot-feedback.md](../logs/pilot-feedback.md) |
| Security/privacy reviewer | Reviews redaction, access, retention, and incident handling | Project owner with implementation support | F11-02 evidence and `logs/errors.md` |

Before production, the project owner must replace any unresolved "project owner" operational role with a named person or explicitly accept the combined role. Record that decision in `docs/external-inputs.md` EXT-014/EXT-016.

## Version pin change control

- Patch-level security updates within the same minor may be adopted after F00-03 with an updated lockfile, the relevant checks rerun, and a progress note.
- A minor or major change to PHP, Laravel, Filament, Node, or PostgreSQL needs an ADR update before implementation.
- CI actions are pinned to reviewed commit digests when the workflow is added in F01-06.
- Do not silently replace PHP 8.4 with PHP 8.5 or Node 24 with Node 26 because a default repository offers the newer version.
- The dependency lockfiles, not floating ranges, determine what CI and release builds install.

## Command registry

Commands are introduced by the named phase. Until a runner exists, the command name is frozen but the exact flags are confirmed in the phase that adds it. Every command result belongs in the phase-gate entry in `logs/progress.md`.

| ID | Command or check | Scope | Introduced | Evidence |
|---|---|---|---|---|
| CMD-01 | `composer validate --strict` | Composer metadata | F01-02 | Command output in gate entry |
| CMD-02 | `composer install --no-interaction --prefer-dist` | Clean dependency install | F01-02 | Gate entry and CI log |
| CMD-03 | `composer check-platform-reqs` | PHP/extensions platform match | F01-02 | Gate entry |
| CMD-04 | `npm ci` | Clean JavaScript install | F01-02 | Gate entry and CI log |
| CMD-05 | `npm run build` | Production asset build | F01-04 | Gate entry; build output summary |
| CMD-06 | `php artisan test` | Laravel feature/unit suite on PostgreSQL | F01-05 | Gate entry and test summary |
| CMD-07 | `vendor/bin/pint --test` | PHP formatting | F01-05 | Gate entry |
| CMD-08 | `php artisan about` and `GET /up` | Application boot and liveness | F01-04/F01-05 | Gate entry with response status |
| CMD-09 | `git diff --check` | Whitespace and patch hygiene | Every change | Gate entry |
| CMD-10 | PostgreSQL isolation suite | Cross-tenant RLS and role checks | F02-03 | Gate entry; exact runner command recorded then |
| CMD-11 | `npm run typecheck` | Strict TypeScript | F07-01 | Gate entry and CI log |
| CMD-12 | `npm run test:unit` | Vitest counter logic | F07-01 | Gate entry and CI log |
| CMD-13 | `npm run test:e2e` | Playwright browser flows | F07-01 | Gate entry and browser report |
| CMD-14 | Browser acceptance checklist | 360 px, keyboard, mobile, public tracking | F07-07/F11-05 | `reports/browser/` |
| CMD-15 | Bandwidth measurement | Cold, warm, action, update budgets | F10-08 | `reports/bandwidth/` |
| CMD-16 | Replay, conflict, and upgrade scenarios | Lost response, stale write, pending-write upgrade | F05/F08/F10/F11 | `reports/recovery/` |
| CMD-17 | Backup restore and rollback rehearsal | Restore, tenant boundaries, outbox state | F12-05/F12-06 | `reports/recovery/` |
| CMD-18 | Full regression and launch checklist | PHP, TypeScript, unit, browser, build, formatting, isolation | F11-08/F12-08/F13-03 | Gate entry, reports, owner sign-off |
| CMD-19 | `./scripts/setup-database-roles.sh` | Local/CI migrator and runtime roles | F01-03/F01-06 | Gate entry |
| CMD-20 | `php artisan migrate:fresh --database=pgsql_migration --force` and `./scripts/grant-runtime-access.sh` | Disposable local/CI schema and grants | F01-03/F01-06 | Gate entry |
| CMD-21 | `./scripts/setup-test-database.sh` | Isolated PostgreSQL test database and roles | F01-05/F01-06 | Gate entry |

If a command cannot run because a provider, device, or environment is unavailable, record the concrete blocker and keep the check visibly open. Do not mark a phase gate passed from an unrun check.

## Phase-gate evidence format

Every task entry in `logs/progress.md` must include:

- Task ID and date.
- Commit or working-tree reference.
- Commands run and exact result.
- Files or surfaces changed.
- Evidence artifact links.
- Unresolved checks, blockers, or deviations.
- Next task.

Every phase gate must additionally link the applicable `reports/` artifact, any `logs/errors.md` entry, and the owner approval or pending approval. An unrun check stays visible as an open gate.

## Reporting artifacts

The initial artifact layout is:

```text
reports/
  README.md
  browser/
    README.md
  bandwidth/
    README.md
  recovery/
    README.md
```

Rules:

- A report names the commit, environment, date, command or manual scenario, result, and owner.
- Do not commit real customer data, phone numbers, tokens, credentials, provider payloads, or unredacted screenshots.
- Keep large raw artifacts out of the repository. Link CI logs, Playwright traces, or screenshot storage; commit only the small report and approved redacted evidence.
- Browser evidence uses the fixture identities in [Staging fixtures](fixtures.md) and records the device, OS, browser, viewport, and install mode.
- Bandwidth evidence separates encoded application bodies from headers, TLS, initial data, logos, and updates.
- Recovery evidence records the scenario, expected invariant, observed result, data-loss window, and follow-up owner.
- Retain phase and launch evidence through the pilot and final release review. Archive rather than silently delete it.

## Release approval and rollback

### Approval sequence

1. Implementation owner runs the applicable command registry, records phase evidence, and updates `logs/progress.md`.
2. Implementation owner confirms the external-input status for the target environment and records any pending blocker.
3. Release approver reviews scope, evidence, open risks, and rollback plan.
4. Project owner approves production activation or records a deferral.
5. Release is tagged or recorded with commit hash, environment, evidence links, and owner sign-off.

A release is not approved while any launch-blocking external input is unverified or any named acceptance check is unrun.

### Rollback and recovery

| Failure | Decision owner | Executor | Required action | Evidence |
|---|---|---|---|---|
| Application regression after deploy | Project owner | Platform operator | Roll back application code or release pointer; keep database compatible; verify liveness, smoke, queue, and scheduler | `reports/recovery/` and `logs/errors.md` |
| PWA release issue | Project owner | Platform operator / implementation owner | Keep the active release pointer stable; restore the previous verified release; retain caches and IndexedDB | `reports/recovery/` |
| Failed or unsafe migration | Project owner | Platform operator | Prefer forward-fix; restore only with explicit data-loss approval; reconcile queued work | `reports/recovery/` and `logs/errors.md` |
| SMS provider or ambiguous delivery | Platform operator | Platform operator | Pause affected sends, reconcile known message IDs, suppress or escalate; repair status remains valid | `logs/errors.md` and sanitized operational evidence |
| Lost or leaked tracking link | Project owner | Authorized shop owner / operator | Rotate or revoke the link; confirm the old URL fails | Owner audit record and `reports/recovery/` |
| Security incident or credential exposure | Project owner | Platform operator | Revoke sessions/tokens, rotate credentials, preserve evidence, assess notification duties | Incident record and `logs/errors.md` |

Rollback decisions and execution must be recorded. Do not perform a destructive restore or discard pending operations without explicit owner approval and a data-loss window note.

## Pilot feedback

Pilot feedback is recorded in [logs/pilot-feedback.md](../logs/pilot-feedback.md), not only in chat or issue comments. The log excludes customer names, phone numbers, complaints, tokens, and provider payloads.

Classification:

- `launch-defect`: blocks safe pilot use or a launch gate.
- `deferred`: valid request outside the launch boundary.
- `training`: operator confusion or documentation gap.
- `operational`: device, network, provider, or process issue.

Triage cadence: the project owner reviews the log with the front-desk lead during the pilot; launch defects get an owner and target fix before launch is declared complete. Deferred items go to [Future Optimization](future-optimization.md).

## External inputs that can block staging or launch

The status and evidence live in [External inputs](external-inputs.md).

Staging blockers:

- Staging domain, DNS, and TLS.
- Staging hosting with PostgreSQL, worker, scheduler, object storage, and backups.
- Transactional email provider and credentials.
- SMS provider account, credentials, approved sender, and approved test handset.
- Synthetic staging users and access ownership.

Launch blockers:

- Production domain and hosting.
- Production SMS provider credentials and approved sender.
- Transactional email and password-reset delivery.
- Pilot branch, users, devices, OS, and browser versions.
- Consent, opt-out, retention, and deletion approval.
- Encryption key and backup storage ownership.
- Backup retention/RPO, restore approval, and incident/rollback ownership.
- Production access and secret-store ownership.
- Manual intake continuity sign-off.

Local development is not blocked by these inputs. Local uses synthetic fixtures, a local database, fake SMS, and log/fake mail.

## Phase 00 gate

| Gate item | Status | Evidence |
|---|---|---|
| Repository and planning baseline recorded | Complete | F00-01, commit `7746662` and later planning commits |
| Toolchain pinned with sources | Complete | [Toolchain baseline](toolchain.md), F00-02 |
| Local prerequisites installed and verified | Complete | [Local development](local-development.md), F00-03, commit `d2dfb65` |
| Launch boundaries and defaults agreed | Complete | [Launch boundaries](launch-boundaries.md), ADR-009, F00-04 |
| Fixture identities and external inputs planned | Complete | [Staging fixtures](fixtures.md), [External inputs](external-inputs.md), F00-05 |
| Verification and release ownership frozen | Complete | This document, F00-06 |
| Version baseline ready | Complete | `docs/toolchain.md`; application lockfiles are F01-02 |
| Fixture matrix ready | Complete | `docs/fixtures.md` |
| Concrete local blockers | None | Windows and CI verification remain pending but do not block local F01 work |
| Next task at gate closure | F01-01 Scaffold Laravel safely (completed 2026-11-10) | Phase 01 |

The Phase 00 gate is closed. Phase 01 is complete: F01-07 passed from a clean worktree, and F01-06 CI is deferred at owner request because of the GitHub Actions billing issue. [ADR-014](decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate) requires the workflow to run and both jobs to be inspected before staging or launch. Staging and launch external inputs remain pending and are tracked.

## Phase 02 gate

| Gate item | Status | Evidence |
|---|---|---|
| Tenant directory, context, and branch RLS | Complete | F02-01 through F02-03; `tests/Feature/TenantDirectoryTest.php`, `TenantContextTest.php`, `BranchRowLevelSecurityTest.php` |
| Directory resolution and policies | Complete | F02-04; `ShopAccessTest.php`, ADR-018 |
| Authentication and session scope | Complete | F02-05; `AuthenticationTest.php`, ADR-019 |
| Reusable Alpha/Beta fixtures | Complete | F02-06; `TenantFixtureTest.php` |
| Audit, request IDs, and redaction | Complete | F02-07; `AuditLoggerTest.php`, `RequestIdAndRedactionTest.php`, ADR-020 |
| Restricted SQL, scoped HTTP, and session tests | Complete | Focused gate 39 tests / 272 assertions at `10b0eee` |
| Deferred CI | Open launch gate | [ADR-014](decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate) |

## Phase 03 gate

| Gate item | Status | Evidence |
|---|---|---|
| Independent shop provisioning | Complete | F03-02; `ShopProvisioningTest.php` |
| Owner invitations and redemption | Complete | F03-03; `InvitationTest.php`, ADR-023 |
| Staff and branch grants | Complete | F03-04; `StaffManagementTest.php`, ADR-024 |
| Branch lifecycle | Complete | F03-05; `BranchLifecycleTest.php`, ADR-025 |
| Branding and sanitized logos | Complete | F03-06; `BrandingTest.php`, ADR-026 |
| Workflow labels and SMS preference | Complete | F03-07; `WorkflowSettingsTest.php`, ADR-027 |
| Two-shop onboarding and cross-shop denial | Complete | F03-08; `IndependentOnboardingTest.php`; [evidence](../reports/onboarding/2026-11-10-e0494f8-independent-onboarding.md) |
| Full local suite | Complete | 105 tests, 723 assertions at `e0494f8` |
| Deferred CI | Open launch gate | [ADR-014](decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate) |

## Phase 04 gate

| Gate item | Status | Evidence |
|---|---|---|
| Customers and devices with phone normalization | Complete | F04-01; `CustomerDeviceTest.php`, ADR-028 |
| Repairs, branch display numbers, immutable events | Complete | F04-02; `RepairSchemaTest.php`, ADR-029 |
| Intake validation and explicit selection | Complete | F04-03; `IntakeValidationTest.php`, ADR-030 |
| Atomic intake with branch lock | Complete | F04-04; `RepairIntakeTest.php`, ADR-031 |
| Canonical transitions and version checks | Complete | F04-05; `RepairStatusTransitionTest.php`, ADR-032 |
| Restricted operational lookup | Complete | F04-06; `RepairLookupTest.php`, ADR-033 |
| Atomicity, historical labels, and branch-lock concurrency | Complete | F04-07; `RepairAtomicityTest.php`, `RepairConcurrencyTest.php` |
| Full local suite | Complete | 157 tests, 1010 assertions at `f4bc4e5` plus F04-07 |
| Deferred CI | Open launch gate | [ADR-014](decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate) |

## Phase 05 gate

| Gate item | Status | Evidence |
|---|---|---|
| Session-backed JSON routes | Complete | F05-01; `CounterApiMiddlewareTest.php`, ADR-034 |
| Session and scope discovery | Complete | F05-02; `CounterSessionScopeTest.php`, ADR-035 |
| Immutable operation receipts | Complete | F05-03; `OperationReceiptTest.php`, ADR-036 |
| Atomic intake commands | Complete | F05-04; `CounterIntakeCommandTest.php`, ADR-037 |
| Versioned status commands | Complete | F05-05; `CounterStatusCommandTest.php`, ADR-038 |
| Bootstrap and scoped deltas | Complete | F05-06; `CounterBootstrapDeltaTest.php`, ADR-039 |
| Detail, lookup, and config | Complete | F05-07; `CounterDetailLookupConfigTest.php`, ADR-040 |
| Full HTTP contract and lost-response replay | Complete | F05-08; `CounterHttpContractTest.php`; [evidence](../reports/api/2026-11-10-055d9d0-counter-http-contract.md) |
| Full local suite | Complete | 210 tests, 1547 assertions |
| Deferred CI | Open launch gate | [ADR-014](decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate) |

## Phase 06 gate

| Gate item | Status | Evidence |
|---|---|---|
| Tracking token storage and issuance | Complete | F06-01; `TrackingTokenTest.php`, ADR-042 |
| Branded shop entry | Complete | F06-02; `PublicShopEntryTest.php`, ADR-043 |
| Public timeline | Complete | F06-03; `PublicTrackingTest.php`, ADR-044 |
| Authorized link sharing | Complete | F06-04; `CounterTrackingLinkTest.php`, ADR-045 |
| Rotation and revocation | Complete | F06-05; `TrackingTokenRotationTest.php`, ADR-046 |
| Public privacy protections | Complete | F06-06; `PublicShopEntryTest.php`, `PublicTrackingTest.php`, `RequestIdAndRedactionTest.php`, ADR-047; [evidence](../reports/tracking/2026-11-10-ebc71b2-public-privacy.md) |
| Staff-to-guest handoff | Complete | F06-07; `CounterHttpContractTest.php` plus Chrome 360 px evidence; [report](../reports/tracking/2026-11-10-dca14e1-staff-guest-handoff.md) |
| Full local suite | Complete | 235 tests, 1830 assertions |
| Deferred CI | Open launch gate | [ADR-014](decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate) |

## Phase 07 gate

| Gate item | Status | Evidence |
|---|---|---|
| TypeScript counter entry and shell | Complete | F07-01; `CounterShellTest.php`, `tests/js/shell.test.ts`, ADR-048 |
| Scoped startup and selection | Complete | F07-02; `tests/js/startup.test.ts`, ADR-049 |
| Repair queue and local filtering | Complete | F07-03; `tests/js/startup.test.ts`, ADR-050 |
| Intake form and command submission | Complete | F07-04; `tests/js/startup.test.ts`, `CounterIntakeCommandTest.php`, ADR-051 |
| Job detail and versioned status changes | Complete | F07-05; `tests/js/startup.test.ts`, `CounterDetailLookupConfigTest.php`, ADR-052 |
| Copy/share and transient token handling | Complete | F07-06; `tests/js/startup.test.ts`, `CounterTrackingLinkTest.php`, ADR-053 |
| Mobile/keyboard compiled-build flows | Complete | F07-07; `tests/e2e/counter-flow.spec.ts`; [evidence](../reports/counter/2026-11-10-97a858c-mobile-keyboard.md); ADR-054 |
| Full local suite | Complete | 237 PHP tests / 1850 assertions; 29 Vitest tests; 3 Playwright tests |
| Deferred CI | Open launch gate | [ADR-014](decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate) |

## Phase 08 gate

| Gate item | Status | Evidence |
|---|---|---|
| Versioned IndexedDB storage | Complete | F08-01; `storage.test.ts`, ADR-055 |
| Bootstrap persistence and lease | Complete | F08-02; `storage.test.ts`, `startup.test.ts`, ADR-056 |
| Atomic offline intake | Complete | F08-03; `storage.test.ts`, `startup.test.ts`, E2E offline intake, ADR-057 |
| Durable status command dependencies | Complete | F08-04; `commands.test.ts`, `startup.test.ts`, ADR-058 |
| Single-writer sync runner | Complete | F08-05; `sync.test.ts`, ADR-059 |
| Receipt and delta reconciliation | Complete | F08-06; `storage.test.ts`, `sync.test.ts`, ADR-060 |
| Conflict and rejection resolution | Complete | F08-07; `storage.test.ts`, `startup.test.ts`, ADR-061 |
| Auth/identity/revocation recovery | Complete | F08-08; `storage.test.ts`, `sync.test.ts`, `startup.test.ts`, ADR-062 |
| Offline state-transition verification | Complete | F08-09; [evidence](../reports/counter/2026-11-11-9b2034f-offline-state-gate.md); ADR-063 |
| Full local suite | Complete | 237 PHP tests / 1850 assertions; 78 Vitest tests; 4 Playwright tests |
| Deferred CI | Open launch gate | [ADR-014](decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate) |

The Phase 00 gate is closed. Phase 01 is complete: F01-07 passed from a clean worktree, and F01-06 CI is deferred at owner request because of the GitHub Actions billing issue. [ADR-014](decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate) requires the workflow to run and both jobs to be inspected before staging or launch. Phase 02 through Phase 08 local gates are complete; CI and the staging/browser walkthrough remain launch gates. Staging and launch external inputs remain pending and are tracked.

Phase 07 closed the online counter interface before local persistence. Phase 08 closed the offline data and sync boundary. Phase 10 closed the PWA shell, worker cache, offline readiness, release discovery, update activation, multi-tab/migration behavior, bandwidth budgets, and foreground/mobile recovery locally; physical device and CI checks remain launch gates.

## Phase 09 gate

| Gate item | Status | Evidence |
|---|---|---|
| SMS outbox schema, encryption, RLS | Complete | F09-01; `SmsOutboxSchemaTest`, ADR-064 |
| Transactional intents, suppression, opt-out | Complete | F09-02; `SmsIntentTest`, ADR-065 |
| Templates and typed provider contract | Complete | F09-03; `SmsTemplateProviderTest`, ADR-066 |
| Scheduled dispatch and claim leases | Complete | F09-04; `SmsDispatchTest`, ADR-067 |
| Retries, eligibility, ambiguous recovery | Complete | F09-05; `SmsRetryTest`, ADR-068 |
| Hubtel adapter (mocked transport) | Complete | F09-06; `HubtelSmsProviderTest`, ADR-069 |
| Delivery polling and monotonic status | Complete | F09-07; `SmsDeliveryReconciliationTest`, ADR-070 |
| Automated local suite | Complete | 302 PHP tests / 2239 assertions; 4 Playwright tests; build passed |
| Real staging/handset delivery | **Open - blocked** | F09-08; [blocked evidence](../reports/sms/2026-11-11-067f144-staging-handset-blocked.md); EXT-004/006/007/008 pending |
| Deferred CI | Open launch gate | [ADR-014](decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate) |

Phase 09 automated implementation is complete locally, but the Phase 09 gate is **not green**: no real Hubtel send or approved handset delivery has been performed. Phase 10 may start, but the real SMS check must pass before launch/F12-08. Do not describe SMS delivery as verified from mocked or local tests alone.

## Phase 10 gate (in progress)

| Gate item | Status | Evidence |
|---|---|---|
| Counter manifest and install guidance | Complete | F10-01; `CounterShellTest`, `install.test.ts`, ADR-071 |
| Build-time release descriptor | Complete | F10-02; `release-descriptor.test.ts`, ADR-072 |
| Counter-scoped worker/static cache | Complete | F10-03; `CounterServiceWorkerTest`, Playwright Cache Storage flow, ADR-073 |
| Offline readiness/cold reopen | Complete | F10-04; `offline.test.ts`, `startup.test.ts`, Playwright flows, ADR-074 |
| Conditional release discovery | Complete | F10-05; `CounterReleaseTest`, Playwright flows, ADR-075 |
| Update staging/activation | Complete | F10-06; Playwright update/failure flows, ADR-076 |
| Multi-tab coordination/migrations | Complete | F10-07; `tabs.test.ts`, `storage.test.ts`, Playwright flows, ADR-077 |
| Bandwidth budget | Complete | F10-08; [bandwidth evidence](../reports/bandwidth/2026-11-11-2ed27c-bandwidth.md), ADR-078 |
| Foreground recovery and cache eviction | Complete | F10-09; [connectivity evidence](../reports/browser/2026-11-11-d24abea-connectivity-recovery.md), ADR-079 |
| Installed-like offline navigation | Complete locally | Chrome Pixel 7 and WebKit iPhone 13 emulation |
| Physical Android/iOS install and handset run | Open launch check | No physical devices on this host |
| Real staging/handset SMS delivery | Open - blocked | F09-08; EXT-004/006/007/008 pending |
| Deferred CI | Open launch gate | ADR-014 |

The Phase 10 gate is complete locally. Physical Android/iOS installation, OS backgrounding, the real handset SMS check, and CI execution remain launch gates. Staging must also verify HTTP compression and immutable `/build/assets/*` caching.

## Phase 11 gate

| Gate item | Status | Evidence |
|---|---|---|
| Complete authorization matrix | Complete | F11-01; [matrix evidence](../reports/security/2026-11-11-813996f-authorization-matrix.md), ADR-080 |
| Privacy/logging review | Complete | F11-02; [privacy evidence](../reports/security/2026-11-11-62edd0a-privacy-logging.md), ADR-081 |
| Race/transaction failure tests | Complete | F11-03; [race/rollback evidence](../reports/recovery/2026-11-11-dfc07d7-race-failure.md), ADR-082 |
| Device/data failure paths | Complete | F11-04; [failure-path evidence](../reports/recovery/2026-11-11-5f4a77d-device-data-failure.md), ADR-083 |
| Accessibility/small screens | Complete | F11-05; [accessibility evidence](../reports/browser/2026-11-11-5f4a77d-accessibility.md), ADR-084 |
| Data/queue performance | Complete | F11-06; [performance evidence](../reports/performance/2026-11-11-6366bbe-data-queue.md), ADR-085 |
| Deployment compatibility | Complete | F11-07; [compatibility evidence](../reports/recovery/2026-11-11-bdce71b-deployment-compatibility.md), ADR-086 |
| Regression gate | Complete locally | F11-08; [regression evidence](../reports/release/2026-11-11-a9b06f2-regression-gate.md), ADR-087 |
| Physical device/real SMS/CI | Open launch gates | F10-09/F09-08/ADR-014 |

The Phase 11 gate is **complete locally**. No launch-blocking defect is known in the automated coverage. The launch gates remain open and must not be described as green:

- Real staging/handset SMS delivery (EXT-004/006/007/008).
- GitHub Actions execution/inspection (ADR-014).
- Physical Android/iOS install, home-screen launch, OS backgrounding, and storage pressure.
- Staging HTTP load/host sizing, reverse-proxy access-log masking, compression, and immutable asset caching.
- Old-release cache cleanup, provider/mail retention/DPA, backups/restore, and incident ownership.

Phase 12 may begin with deployment-target selection, but no staging/production deployment may proceed until the required external inputs and gates are resolved.

## Phase 12 gate (in progress)

| Gate item | Status | Evidence |
|---|---|---|
| Deployment target selected and recorded | Blocked - owner input | F12-01; managed Laravel/PaaS chosen, paid provisioning not approved; [deployment target](deployment-target.md), ADR-088 |
| Staging configured with synthetic tenants/roles/logging | Open | F12-02; EXT-002/EXT-004 and vendor selection pending |
| Repeatable deployment automation | Complete locally (provider-agnostic) | F12-03; [deployment automation](../reports/release/2026-11-11-6b45a02-deployment-automation.md), [runbook](deployment-runbook.md), ADR-089 |
| Worker/scheduler/monitoring verified | Open | F12-04 |
| Backup and restore rehearsed | Open | F12-05; EXT-012/EXT-013 pending |
| Recovery/incident rehearsal | Open | F12-06 |
| Operational inputs approved | Open | F12-07; EXT-001, EXT-005-EXT-017 pending |
| Staging sign-off | Open | F12-08; F09-08 real SMS remains blocked |

Phase 12 has started with the deployment-target record. F12-01 cannot close until the owner approves a vendor/plan/cost and confirms custom PostgreSQL role support; no staging or production deployment is authorized yet.


## Review cadence

- Review this ownership record at every phase gate.
- Reconfirm external-input status before staging and before production activation.
- Review pilot feedback daily during the pilot.
- Update command names or owners when a runner, hosting target, or team responsibility changes.
- Record a decision in [docs/decisions.md](decisions.md) if an ownership or release rule changes.

## 2026-11-14 local production-hardening evidence

New controls and the prior counter simplification pass local regression: PHP 364 / 3237 assertions, frontend 126, Chrome 20 with one gated bandwidth skip, typecheck/build/Pint. Private ops commands, recovery pause, exact-host reset-link protection, guarded test resets, migration-secret cache isolation and a synthetic isolated restore are recorded in [production-hardening report](../reports/release/2026-11-14-production-hardening.md). This is **not** F12 staging approval. Live operator alert, approved-host restore/key recovery, real SMS/mail, physical devices and release-owner sign-off remain required; see [Production readiness](production-readiness.md).

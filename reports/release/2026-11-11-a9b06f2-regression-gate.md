# F11-08 Regression Gate and Launch-Gate Inventory

- Date: 2026-11-11
- Implementation commit: `a9b06f2` (F11-07 checkpoint); F11-08 commit follows
- Environment: Ubuntu 26.04.1 LTS, 2 vCPU, 1.9 GiB RAM, PHP 8.4.27 / Laravel 13.42.0, PostgreSQL 18.6, Node 24.22.2, Chrome 156, Playwright WebKit 27.2
- Owner: Repair Smart engineering
- Scenario: run the full PHP/TypeScript/unit/browser/build/formatting/isolation regression, inventory launch acceptance evidence, and record open gates.

## Regression results

| Check | Command | Result |
|---|---|---|
| PHP tests | `composer test` | 328 tests, 3040 assertions passed |
| Formatting | `composer lint` | Passed |
| TypeScript | `npm run typecheck` | Passed |
| Unit / jsdom | `npm run test:unit` | 112 tests passed |
| Browser (Chrome) | `npm run test:e2e` | 18 passed, 1 skipped (gated bandwidth harness) |
| Bandwidth | `COUNTER_BANDWIDTH=1 npm run test:e2e -- --grep "bandwidth budget"` | 1 passed |
| Browser (WebKit iPhone 13) | `npm run test:e2e -- --config=playwright.webkit.config.ts` | 1 passed |
| Production build | `npm run build` | Passed; release `sha256-53c1bbd...`, counter CSS 25.78 kB, JS 112.51 kB |
| Database isolation | TestCase forces `repair_smart_test`; E2E resets/seeds the isolated DB; runtime role has restricted DML/RLS | Passed in the suite |

### Current bandwidth snapshot (build `sha256-53c1bbd`)

| Measure | Observed | Target |
|---|---|---|
| Cold core shell assets | 32,437 B gzip (raw 144,387 B) | <= 200 KB |
| Warm static assets | 0 B network | 0 |
| Intake command | 426 B gzip | <= 10 KB |
| Status command | 307 B gzip | <= 10 KB |
| Guest tracking HTML | 1,173 B gzip | <= 10 KB |
| Conditional release check | 304, 0 B | 0 unchanged bytes |
| Accepted update | New asset 9,154 B + shell 1,541 B gzip; 0 existing assets re-fetched | Missing assets only |

## Phase 11 gate

| Gate item | Status | Evidence |
|---|---|---|
| Complete authorization matrix | Complete | F11-01; `reports/security/2026-11-11-813996f-authorization-matrix.md`; ADR-080 |
| Privacy/logging review | Complete | F11-02; `reports/security/2026-11-11-62edd0a-privacy-logging.md`; ADR-081 |
| Race/transaction failures | Complete | F11-03; `reports/recovery/2026-11-11-dfc07d7-race-failure.md`; ADR-082 |
| Device/data failure paths | Complete | F11-04; `reports/recovery/2026-11-11-5f4a77d-device-data-failure.md`; ADR-083 |
| Accessibility/small screens | Complete | F11-05; `reports/browser/2026-11-11-5f4a77d-accessibility.md`; ADR-084 |
| Data/queue performance | Complete | F11-06; `reports/performance/2026-11-11-6366bbe-data-queue.md`; ADR-085 |
| Deployment compatibility | Complete | F11-07; `reports/recovery/2026-11-11-bdce71b-deployment-compatibility.md`; ADR-086 |
| Full regression | Complete locally | This report |

The Phase 11 gate is **complete locally**. No launch-blocking defect is known in the automated coverage. The launch gates below remain open and must not be described as green.

## Launch acceptance inventory

| Area | Evidence | Open item |
|---|---|---|
| Phase 00 toolchain/setup | Phase 00 reports; `docs/local-development.md` | Windows unverified |
| Phase 01 clean checkout/CI | Clean-worktree evidence | F01-06 CI execution deferred (ADR-014) |
| Phase 02 auth/security | Auth/Fortify/audit/RLS suites | Production mail/TLS secrets external |
| Phase 03 onboarding/panels | Onboarding/staff/branch/branding/workflow reports | Production hosting/provider inputs |
| Phase 04 repairs | Repair schema/atomicity/concurrency/lookup suites | — |
| Phase 05 counter API | HTTP contract/replay/response-size report | — |
| Phase 06 tracking | Privacy/guest handoff/rotation reports | Physical-device link sharing |
| Phase 07 counter UI | Chrome 360 px flows | Physical keyboard/touch checks |
| Phase 08 offline queue | Offline state gate report | — |
| Phase 09 SMS | Automated outbox/adapter/retry/reconciliation reports | Real staging/handset delivery blocked (EXT-004/006/007/008) |
| Phase 10 PWA | Manifest/cache/update/offline/bandwidth/mobile reports | Physical Android/iOS install and OS backgrounding; old-release cleanup |
| Phase 11 hardening | Security, recovery, accessibility, performance, compatibility reports | Staging HTTP load/host sizing; reverse-proxy access-log/compression/cache config |

## Physical-device results

- Chrome 156 Pixel 7 emulation: offline reopen, accessibility smoke, 200% zoom, 360 px, update/discard paths passed.
- WebKit 27.2 iPhone 13 emulation: manifest/start/scope, service-worker control, offline reopen, no overflow passed.
- No physical Android or iOS device was available. Home-screen installation, OS backgrounding, real storage pressure, switch access, and real handset SMS remain **not run**.

## Unresolved risks and open gates

1. **Real SMS delivery is blocked** by EXT-004 staging host, EXT-006 Hubtel credentials, EXT-007 approved sender, EXT-008 approved handset. The Phase 09 gate remains open; no real message was sent.
2. **GitHub Actions execution is deferred** because the account cannot start workflows (billing). CI evidence is unavailable; local equivalents pass. ADR-014 requires a run/inspection before staging/launch.
3. **Exposed GitHub CLI token** lacks the `workflow` scope and was printed during troubleshooting; refresh/revoke it before privileged use.
4. **Physical device checks** (Android Chrome, iOS Safari, installed mode, OS backgrounding, storage pressure) are not run.
5. **Staging HTTP load and host sizing**: the 30-session benchmark ran on 2 vCPU/1.9 GiB and is not a production SLA. Measure the real host with HTTP/TLS and a realistic staff count.
6. **Reverse-proxy access logs** must mask `/s/{shop}/t/*` and `/invite/*` and omit query strings; verify the actual host configuration.
7. **Compression and immutable asset caching** must be verified on staging/production; the local PHP server does neither.
8. **Old-release cache cleanup** has no retention window yet.
9. **Provider/mail retention/DPA, backups/restore, incident ownership, and pilot participants** remain external inputs (Phase 12/13).
10. **Support windows**: PHP 8.4 active support ends 2026-12-31; Node 24 is Maintenance LTS. Revisit before those become constraints.
11. **Windows tooling** remains unverified.
12. **Host `/tmp` quota** is tight; use the documented home-cache temp paths.

## Reproduce

```bash
composer test
composer lint
npm run typecheck
npm run test:unit
npm run test:e2e
COUNTER_BANDWIDTH=1 npm run test:e2e -- --grep "bandwidth budget"
npm run test:e2e -- --config=playwright.webkit.config.ts
npm run build
```

The default E2E run resets/seeds the isolated test database; the WebKit config uses port 8011. The bandwidth harness writes `test-results/bandwidth.json`.

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f11-08-tests.log`, `f11-08-lint.log`, `f11-08-typecheck.log`, `f11-08-unit.log`, `f11-08-e2e.log`, `f11-08-bandwidth.log`, `f11-08-webkit.log`, `f11-08-build.log`
- Phase 11 reports under `reports/security/`, `reports/recovery/`, `reports/browser/`, and `reports/performance/`
- Verification ownership: `docs/verification-and-release.md`
- External inputs: `docs/external-inputs.md`

## Gate decision

**Phase 11 is complete locally. Launch is not approved.** The remaining gates are external/device/staging checks, not known automated regressions. Phase 12 may begin with deployment-target selection, but no production/staging deployment may proceed until the owner supplies the hosting/staging inputs and the CI/SMS gates are resolved.

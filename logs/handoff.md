# Repair Smart Handoff

## Latest session — 2026-11-23 GitHub checkpoint

- Branch main. Implementation checkpoint `45722a1c19c5831da6449363bca7137befae263c` includes all previously uncommitted project changes through the November 22 collected-repair, counter and BMS SMS work, including the associated migrations, catalog and tests.
- GitHub API confirmed `Kali452345/repair-smart` is private and uses main as its default branch. The staged scan excluded local environment files, actual credentials, generated builds, dependencies, preview runtime data and archives.
- Verification for this checkpoint passed 163 frontend tests, strict TypeScript, production build, 84 focused PHP tests with 823 assertions, full Pint, Composer validation, the database-guard and runtime-cache shell checks, and staged whitespace review. The earlier November 22 full run is recorded below.
- Final counter build verified at `sha256-5a9333b4422c7269a830299e29d793fc1f8a3d2c5ab19b82b48271561fc817d1`. Commit records sources and migrations. Preview data, credentials and deployment configuration were left in place.
- Next task remains provider/handset and deployment acceptance. Preserve pending preview records. See the November 22 handoff for the current SMS and collected-repair behavior.

## Latest session — 2026-11-22 BMS Africa SMS provider integration (ADR-107) and collected repair records (ADR-106)

- Main baseline 98e304f. Preserve the dirty working tree and `repair_smart_preview` data/processes.
- **BMS Africa SMS integration (ADR-107)**:
  - Verified the official BMS Africa OpenAPI 3.1.0 specification (`https://developer.bms.africa/openapi15.yaml`).
  - Implemented `App\Sms\BmsSmsProvider` using `POST {base_url}/api/sms/quick?key=...` (JSON payload `recipient: [$to]`, `sender`, `message`, `is_schedule: false`, `schedule_date: ""`, omitting `sms_type: "otp"`) and `GET {base_url}/api/campaign/{id}?key=...` for delivery-report reconciliation (`DELIVERED` -> `Delivered`, `SUBMITTED`/`PENDING`/empty report -> `Accepted`, `UNDELIVERED`/`REJECTED`/`FAILED` -> `Failed`).
  - **Shop-name Sender ID & pending-approval handling**: `SmsMessage::formatSenderId($shopName)` derives a 1–11 character sender ID directly from each shop's name (e.g. `"ProFix Tech"` -> `"ProFix Tech"`, `"Beta Repairs"` -> `"BetaRepairs"`, `"Alpha Repairs"` -> `"AlphaRepair"`), passed by `ProcessSmsOutboxMessage` from `$payload['shop_name']`. `BmsSmsProvider` inspects HTTP 401 error payloads before generic status shortcuts so BMS's `{"error":"sender id is not registered or approved..."}` maps to `invalid_source` (`"The shop Sender ID is registered on BMS Africa and awaiting BMS approval."`), auto-calls `registerSenderId()` (`POST /api/senderid/register`), and falls back to `BMS_SMS_SENDER_ID` if an approved fallback sender is configured. `QuoteMessages` and `resources/counter/finance.ts` now surface the sanitized failure message and keep **Send quote SMS** available to retry after a failed attempt.
  - **Live BMS Africa verification & status-update SMS**: Owner confirmed Sender IDs were approved on BMS Africa; live `beta-repairs` quote SMS (`provider_id=31680A68-0706-4948-A5CF-76BAB8399BEB`) and intake SMS (`provider_id=E7CF8334-462A-41A6-8930-E734C852623F`) succeeded via BMS Africa. Wired `ChangeRepairStatus`, `SmsIntentRecorder::recordStatusUpdate()`, `SmsTemplates::KEY_STATUS_UPDATE`, and `ProcessSmsOutboxMessage` so every status transition on an opted-in repair (`sms_opt_in = true`) sends a status update SMS (`"{Shop}: Your repair status is now {Status}. Track progress: {url}"`, or the dedicated ready-for-collection message on `ready`), and enabled `collection_sms_enabled = true` on `beta-repairs` in `repair_smart_preview`.
  - Bound `BmsSmsProvider` as the default `SmsProvider` in `AppServiceProvider` when `BMS_SMS_API_KEY` is configured (`SMS_PROVIDER=bms`, `BMS_SMS_BASE_URL=https://api.mnotify.com`), while keeping `HubtelSmsProvider` and `UnconfiguredSmsProvider` as fallbacks.
  - Updated `SensitiveDataRedactor` to redact `?key=` / `&key=` query parameters, and updated `ProductionPreflight` (`ops:preflight`) to accept valid BMS Africa or Hubtel configuration without exposing `services.bms.sms.api_key`.
  - Fixed `TenantContext::run` to reset `$this->shopId = null` inside the transaction callback's inner `finally` block before `COMMIT` so `afterCommit()` jobs (such as `ProcessSmsOutboxMessage` dispatched by `QuoteMessages::request()`) open a fresh tenant transaction with `app.shop_id` set.
- **Collected repairs & counter UX (ADR-106)**:
  - `ChangeRepairStatus` emits `upsert` instead of `removal` on `collected`, and `CounterFeed::bootstrap` includes up to 30 recent `collected` repairs alongside up to 100 active repairs.
  - Added **Active** (default), **Collected** and **All** queue tabs, auto-switched to **Collected** on handover, added a handed-over detail banner, placed the mobile repair list before branch payment totals, and tightened intake review/step spacing to fit `360×800` and `1366×768` viewports.
- **Final validation**: **395 PHP tests / 6,994 assertions** (including 10 new tests in `tests/Feature/BmsSmsProviderTest.php` and all 85 SMS tests), **163 Vitest tests across 14 files**, **32 Chrome Playwright E2E tests** (plus 1 opt-in bandwidth skip), strict TypeScript, Pint, and `git diff --check` all passed.
- Files: `app/Sms/BmsSmsProvider.php`, `app/Providers/AppServiceProvider.php`, `app/Tenancy/TenantContext.php`, `app/Logging/SensitiveDataRedactor.php`, `app/Operations/ProductionPreflight.php`, `config/services.php`, `.env.example`, `tests/Feature/BmsSmsProviderTest.php`, `tests/Feature/OperationsReadinessTest.php`, `docs/decisions.md`, `docs/external-inputs.md`.

## Latest session — 2026-11-22 collected repair records and counter UX improvements

- Main baseline 98e304f. Preserve the dirty working tree and `repair_smart_preview` data/processes. ADR-106 keeps collected devices visible as a read-only record in the counter instead of removing them from the working set, and improves mobile queue and wizard layout.
- Collected repairs: `ChangeRepairStatus` now appends an `upsert` change instead of a `removal`, and `CounterFeed::bootstrap` includes up to 30 recent `collected` repairs alongside up to 100 active repairs for the branch. Previously collected repairs in `repair_smart_preview` (`profixtech` `RS-000001`, `RS-000002`, `RS-000003` and `alpha-repairs` `RS-000002`, `RS-000006`) appear immediately under the **Collected** tab on bootstrap.
- Queue & detail UX: added **Active** (default), **Collected** and **All** tabs with live counts, muted collected rows, context-aware empty states and a direct hint to **Check existing repair** for older handovers. Marking a repair **Collected** from job detail switches the queue to the **Collected** tab and renders a handed-over summary banner on the detail page while keeping history and payments accessible.
- Mobile & intake layout: reordered mobile queue (`<= 640px`) so the repair list appears before secondary branch payment totals, shortened search placeholder copy, formatted desktop intake review as two-column label/value rows, and tightened intake step/pattern-unlock spacing so all 5 steps (including catalog selection and pattern unlock) fit within `360×800` and `1366×768` viewports without inner scrolling.
- Final validation: **385 PHP tests / 6,881 assertions**, **163 Vitest tests across 14 files**, **32 Chrome Playwright E2E tests** (including `tests/e2e/collected-history.spec.ts`, plus 1 opt-in bandwidth skip), strict TypeScript, Pint, `git diff --check`, and release build (`sha256-1c1f8b1cbd354fa7b3556572946e01730fffc7033efb5db9041b64093b9ccd6c`, 3 assets, 258,059 raw bytes) all passed.
- Files: `app/Counter/CounterFeed.php`, `app/Repairs/ChangeRepairStatus.php`, `resources/counter/types.ts`, `resources/counter/app.ts`, `resources/counter/views/queue.ts`, `resources/counter/views/detail.ts`, `resources/counter/counter.css`, `tests/Feature/CounterBootstrapDeltaTest.php`, `tests/js/startup.test.ts`, `tests/e2e/collected-history.spec.ts`, `tests/e2e/guided-intake.spec.ts`, `tests/e2e/mobile-adaptation.spec.ts`, `tests/e2e/technician-handoff.spec.ts`, `playwright.config.ts`.

## Latest session — 2026-11-21 compact job detail and quote feedback

- Main baseline 98e304f. Preserve the dirty working tree. ADR-105 introduces focused job sections, automatic quote feedback, and a safe destination after account switching.
- Preview runs on the existing HTTPS address with final release sha256-67676c0ce72909a030a6cf94ed2f2b300815e56855303170e19370a1b39c8f4b, 3 assets and 230709 raw bytes. Finance Demo remains available. Migration 000041 added a nullable quote response note and index in local, test and preview, using the existing migrator role. Keep preview data, processes and current test accounts.
- Overview shows status/actions, latest quote response and tracking without scrolling for the measured 360×800 demo. Quote, Payments, Device & notes and History preserve access to existing tools. Finance checks on focus, reconnect or about 15 seconds while visible. Recent selected-branch decision list links to the repair. Customer notes are optional and scoped to their revision.
- The live admin→owner account switch recovered from the former 403. Direct authorization remains enforced. Verified simulated detail fetch failure and retry, and sign-out failure and retry. The earlier full Chrome attempt was interrupted and left its isolated test listener, which was stopped after verifying its test database. Focused reruns cover the changed journeys. No preview resets or outbound SMS.
- Final validation: focused PHP 34 / 306 and frontend 149 passed, plus strict TypeScript, build, Pint and diff checks. Final focused Chrome 3 and WebKit 4 passed. Both browsers exercised acceptance, a payment, decline with a note and automatic counter feedback. An earlier full Chrome run was interrupted after 26 passing cases and the existing opt-in bandwidth skip.
- Files: CounterController and detail/finance views, LoginResponse and errors/403, RepairFinance, PublicTrackingController, migration 000041, AuthenticationTest, RepairFinanceTest and focused browser suites. Continue device/pilot/provider gates separately.

## Latest session — 2026-11-21 customer quotes, payments and link navigation

- Main baseline 98e304f. Preserve the uncommitted tree and the live isolation of repair_smart_preview at the established HTTPS address. ADR-104 implements the requested preview slice of Phase 18.
- Working: device-first public tracking, protected customer quote approval and payment summary, staff quote revisions and phone/in-person decisions, cash/MoMo ledger, owner reversals, branch totals, and real SMS preview/outbox records. Customer link actions update in place. Device make/model is now allowed on guest tracking. Finance capability revokes with the parent tracking token.
- Preview includes synthetic branch **Finance Demo** for the existing Alpha owner. Its Galaxy A15 has GHS 500 approved, GHS 200 received and a GHS 650 revision waiting. Use the customer link on the repair or the user's chat link. Do not store tracking capabilities in docs. SMS delivery disabled.
- Migration 000040 applied on repair_smart_local, repair_smart_test and repair_smart_preview. No reset, credentials change, external SMS, production deployment or dependency change. Online finance uses the existing counter boundary. Offline intake and status remain available under the prior rules.
- Verified 19 PHP / 206 assertions, 149 frontend, strict TypeScript, Pint and release build. Full PHP 376/383 with 7 operations/race errors from incomplete migration connection configuration. Focused browser regression 4 Chrome / 2 WebKit, final quote scenario 1 Chrome / 1 WebKit after adding detail shortcuts, and actual HTTPS walkthrough at 360px and 1366px. Final asset release starts bfa9131753247812 and contains 3 files / 222448 raw bytes.
- Separate finalized charges, true refunds and handover authorization are future work. Current outstanding totals use approved quote minus net confirmed receipts. AI and real SMS provider remain pending. Preserve physical/pilot/production gates.
- Files: app/Finance, app/Http/Controllers/Counter/CounterFinanceController.php, app/Http/Controllers/PublicTrackingController.php, migration 000040, resources/counter/finance.ts, resources/views/public/tracking.blade.php, tests/Feature/RepairFinanceTest.php, mobile-adaptation.spec.ts, docs/preview-testing.md.

## Latest session — 2026-11-21 top installation and live customer testing

- Branch **main**, baseline **98e304f**; all prior/current work remains **uncommitted**. Preserve the dirty tree and existing preview. No production deployment, paid resource, dependency or database migration.
- Owner requested the live test link, installation at the top and an install redesign. ADR-103 puts Install app in home/auth/counter headers; shared native device guide, click-only browser prompt/fallback, busy fencing, standalone hiding and delegated header controls are complete locally and served in the actual preview. No staff-app installation prompt on guest tracking. Compact auth spacing and mobile/zoom/wizard access remain verified.
- Current features versus planning: customer public **status/history tracking works without login**; an existing preview link opened HTTP 200 in a separate guest session. Customer accounts, quote/payment/AI functions remain **planned/not implemented** under ADR-102/F18. Preview SMS stays disabled and live delivery is unverified.
- Latest checks: **149 frontend / 11 install**, **15 PHP auth/shell / 147 assertions**, typecheck/build/changed-PHP Pint/diff. Full Chrome **30 passed / gated bandwidth skip**; WebKit **9 existing scenarios plus the corrected install scenario** passed in separate runs. Final focused **1 Chrome / 1 WebKit**. Full PHP baseline remains the November 18 checkpoint below; do not describe it as rerun now.
- Actual external QA: **48 screenshots / 32 state measurements**, Chrome/Pixel and WebKit/iPhone plus desktop/landscape, 360×640 through 1440×900. No horizontal overflow or JS errors; install top y=20–49px, unsaved intake retained. Standalone UI hiding also checked with simulated browser fixtures; this is not a physical handset installation claim.
- Final release **sha256-184f060ffec85caab96253915e510f48568d946957fae8a39c821c4e077b3fb5**, **3 counter assets / 207695 raw bytes**, CSS12.11 / mainJS37.53 / installJS1.13kB gzip. Sizes, not a new bandwidth benchmark. Worker scope/allowlist, manifest identity/navigation scope, API v1, IndexedDB v3 and accepted-update/pending-data protocol unchanged; descriptor includes the shared install chunk.
- Test runner: current shell lacks the migrator credential required by scripts/run-e2e.sh, which refused before mutation. With no schema change, a temporary ignored guarded runner cleared only test data in the existing **42-migration repair_smart_test** schema, seeded normally and cleaned up on exit. Browser servers were **8011** sequentially; no password/role/HBA change. Fresh migration was not reverified. See experiments/browser report for exact limits.
- Preview: https://indie-fioricet-owned-margaret.trycloudflare.com . Preserve PHP **638119** / loopback8010 and tunnel **637993**, metadata `/tmp/repair-smart-preview-processes.json`, private existing accounts `/tmp/repair-smart-preview-access.json` (0600). No preview repair/status/password/invitation changes or catalog reset. Tracking capability URLs remain transient and are not stored in docs.
- Next: owner tests the new install guide and existing customer status link. Existing installed users should accept the offered **Update**, preserving pending data. Physical Android/iOS/printing, real SMS, approved staging/runtime roles, operations/restore, CI and policy/operator launch gates remain open. F18 planning is not launch approval.
- Relevant: reports/browser/2026-11-21-install-header-and-guide.md; ADR-103; resources/views/components/install-{button,guide}.blade.php; resources/counter/install.ts; resources/css/install-app.css; public/auth/counter layouts and header styles; tests/js/install.test.ts; tests/e2e/mobile-adaptation.spec.ts; docs/preview-testing.md.

## Latest session — 2026-11-21 finance and customer-message plan

- Branch **main**, baseline **98e304f**; preserve all existing uncommitted work. This session changes documentation only. No preview/runtime/database/provider/credential changes, outbound messages or paid resources.
- Owner requested a deep plan for updated quotes, money received/pending, device collection and AI message paraphrasing. Confirmed **pickup plus unpaid balances** and **manual cash/Mobile Money recording first**. No implementation authorization is inferred from the planning request.
- Deliverable: [Quotes, payments, collection and customer messages](../docs/quotes-payments-and-collection-plan.md), ADR-102, future-work link and proposed F18-01–07. All finance/AI tasks remain **proposed/not started**, outside the current launch baseline.
- Plan separates approved/pending quote revisions, final bills, append-only money and physical handover. Includes deposits/refunds/reversals, cash versus billed sales/profit, MoMo confirmation, protected financial links, offline limits, roles, customer-message outbox and optional AI with fixed facts/manual send.
- Critical implementation findings: every generic/legacy `collected` path needs the financial policy for enrolled repairs, not just a new UI; technicians must not gain financial release. Collected debts need dedicated server queries because collected jobs leave the capped active feed. Preserve exact accepted v1 replays and pending writes across the rollout.
- Last check: **8 local plan links/anchors**, consistent F18-01–07 IDs/unique ADR-102, **7 balance cases plus quote/deposit/date arithmetic**, and repository `git diff --check` passed. These are documentation checks only. No application tests/build/browser runs this session. Last runtime verification remains the **2026-11-18** entry below: 382 PHP / 6812 assertions, 144 frontend, full 29 Chrome / gated skip and 9 WebKit with final focused 3/2 refinements.
- Production blockers and preview preservation instructions are unchanged; see the full previous session below. Physical Android/printing/SMS/staging/runtime-role/operations/CI/policy acceptance still apply. Do not describe planning as production readiness.
- Next: review owner feedback on the saved plan. Start F18-01 only when implementation is requested, confirming currency/timezone, disclosed fees, receipt/contact/retention policy and staff limits. Do not activate providers or reset preview data as part of reviewing this plan.
- Relevant files: docs/quotes-payments-and-collection-plan.md, docs/decisions.md (ADR-102), docs/phased-implementation-plan.md (proposed Phase 18), docs/future-optimization.md, app/Repairs/ChangeRepairStatus.php, app/Sms/SmsTemplates.php, logs/progress.md.

## Latest session — 2026-11-18 mobile adaptation and installed navigation

- Branch **main**, baseline **98e304f**. All current/prior owner work remains **uncommitted**; preserve the complete dirty tree. No paid resource or production deployment.
- Phase: ADR-101 mobile amendment complete locally/preview. Owner confirmed **Android Chrome**. Existing physical-device, real SMS, approved staging/roles, operations/restore/key custody, CI and policy/operator launch gates remain open.
- Working: compact top-aligned sign-in with measured **28px** logo/heading gap at phone/tablet/landscape sizes; 16px inputs, comfortable controls, no initial keyboard autofocus, natural error/short-window overflow. Counter sign-in returns directly to `/counter` through an exact server allowlist; arbitrary URL/path/array return hints are ignored. Ordinary account/admin/invitation redirects remain.
- Installed navigation: manifest **scope `/`**, same id/start **`/counter`** and **same manifest URL**. Shared public head metadata on home/auth/account/counter and stateless manifest revalidation. **Worker registration/cache remain `/counter`** with the original allowlist; no private HTML/JSON cache, IndexedDB v3/API/command change or discarded pending data. Do not move PWA resources back into web/session middleware.
- Mobile: native Menu exposes account and authorized owner/platform links; Escape returns focus, opening flushes only ordinary draft data, detached-view events are ignored. Queue actions/metrics/filters fit better and show rows earlier; readable selects/inputs, 44px controls, safe-area shell padding, landscape/reduced-height access and zoom are checked. Initial 200% header overlap is fixed by flex wrapping/context basis, and menu width is bounded by its header. Existing unlock unload/update guards remain.
- Last verification: **382 PHP / 6812 assertions**, **144 Vitest**, strict TypeScript/build/full Pint; full **29 Chrome / 1 opt-in bandwidth skip**, **9 WebKit**. Final targeted **3 Chrome / 2 WebKit** cover final menu-width/detached-event refinements after full runs. PHP/E2E were sequential on guarded repair_smart_test; servers **8011** preserved preview **8010**. No npm lint script is configured.
- Visual/installed evidence: **44 actual HTTPS preview layouts**, 22 each with Pixel 7/Chrome and iPhone 13/WebKit emulation; no horizontal overflow/JS errors/third-party origins. Includes 360×640 through tablet/desktop, 844×390 landscape, 360×430 reduced height, intake/code search/account/owner views and zoomed menu. No live repair/status/password/invitation mutation; intake stayed a local unsaved draft. A temporary headed desktop Chrome **156.0.8078.47** installation remained standalone across counter → sign-in → counter → account, then was uninstalled/closed. A headless/default-preference probe did not count as installed-mode success.
- Build: **sha256-ede30af5744791b3b662fc372e042f8f9b3a4fed989d7796dcd5ba99707ae597**, two counter assets / **200844 raw bytes**; CSS **11.13 kB gzip**, JS **37.61 kB gzip**. Build sizes, not a new bandwidth benchmark. No new dependency, DB migration or preview/catalog reset this session.
- Preview: https://indie-fioricet-owned-margaret.trycloudflare.com . Preserve PHP **638119** / loopback8010 and tunnel **637993**, metadata `/tmp/repair-smart-preview-processes.json`, private accounts/password `/tmp/repair-smart-preview-access.json` (0600). Existing owner/platform/Alpha Main technician credentials unchanged. SMS disabled, mail array, staging/debug false, repo .env unchanged. Never reset repair_smart_preview or rotate existing passwords during testing.
- Remaining handset step: accept the counter update, then Android may need its separate saved WebAPK definition refreshed. `docs/preview-testing.md` links Chrome's official update procedure; sync pending work first, preserve origin/storage, and do not clear site data. An ordinary shortcut may need installing via Chrome's app-install option. Physical Android WebAPK update, native keyboard/notch and printing remain unverified; no mobile perfection/production claim is made from emulation.
- Next: owner retests sign-in spacing and app-contained navigation on Android, then reports remaining handset issues. Continue original launch gates independently. Preserve tenant/privacy/offline boundaries and existing catalog/unlock/technician work.
- Relevant: ADR-101; reports/browser/2026-11-18-mobile-adaptation-and-installed-navigation.md; manifest and counter-public routes; components/pwa-head.blade.php; auth layout/login and public CSS/design tokens; FortifyServiceProvider; counter app/views/{app,queue}/counter.css; AuthenticationTest/CounterShellTest; mobile-adaptation.spec.ts and WebKit config; startup.test.ts. Temporary logs/screens/metrics: `/tmp/repair-smart-mobile-*`; ignored read-only review helpers in storage/framework/testing.

## Latest session — 2026-11-17 technician handoff, labels and model codes

- Branch **main**, baseline HEAD **98e304f**. This and earlier catalog/redesign/hardening work remain **uncommitted**; preserve the entire dirty tree. No production deployment or paid resource.
- Phase: owner-requested ADR-100 implementation complete locally. Optional branch-granted Technician accounts advance F13-05 implementation only; real pilot/production gates remain open. Customer claim slips/accounts/QR access and technician assignments/notes remain deferred.
- Working: owner Invite staff role selector; Technician starts at reference-entry desk, has assigned branches only, sees repair work/status/history and updates status. Customer contacts/directory, intake, guest tracking sharing, unlock editing/deletion and admin panels are denied on the server. Existing agreed unlock reveal is explicit/audited only. Staff invitations cannot demote an existing owner. Offline session validation supports technician and cold offline reopen retains its saved queue/restrictions.
- Handoff: saved repairs expose copy/reference + authenticated private print page with 58×40, 80×45, 50×30 mm and A4 layouts. No printer: write **reference and branch** on a tag/tape; technician types it after signing in. Labels omit customer contacts, fault/condition, unlock and guest URL. Small-paper overflow disables printing; A4 grows vertically. Native dialog/copy failure paths work; physical delivery is unverified.
- Catalog: direct Device-step name/code search, prominent codes and optional 64-character code snapshot in ordinary drafts/new commands/detail/labels. Exact known code or single-code family can prefill; multi-code families require a choice. Camon 17 corrected to reviewed **CG6 / CG6j** from Google/Carlcare; **CJ6 unverified**. Supplemental curation/provenance is versioned. Preserve existing snapshots, 1,103 published preview entries, legacy empty/absent-code command digests and IndexedDB v3.
- Last fixes: request versions allow explicit search during initial catalog loading and fence late results/cache; scoped spacing and flex-sized results remove ordinary picker/selected-device overflow in Chrome/WebKit without clipping zoom/short-screen fallback. Network-interception test alone blocks workers per Playwright docs; all normal PWA/offline and actual preview review use workers. No production worker change.
- Last verified: **380 PHP / 6789 assertions**, **143 Vitest**, **4 Python converter**, strict TypeScript/build/full Pint/whitespace; full Chrome **27 passed / 1 opt-in bandwidth skip**, final focused Chrome **2 passed**, final WebKit **7 passed**. PHP/E2E ran sequentially on repair_smart_test; browser servers used **8011**. Four single-page PDFs match nominal geometry within 0.4 mm and exclude private/control text. External actual-backend Chrome/WebKit review verified **20 layouts** at 360×800 and 1366×768, same-origin assets/no JS errors, plus phone/desktop owner role selector. Live review created only local unsaved draft state, with no repair/status/password change or invitation submission.
- Build: **sha256-25c56e9399a66c6889b7a3d00759f8161241c38b836391c36053959c41c5fe9c**, two counter assets / **197183 raw bytes**; CSS **10.62 kB gzip**, JS **37.37 kB gzip**. Label CSS/public enhancement remain separate, outside precache. Build sizes, not a fresh bandwidth benchmark.
- Data: migrations **000038/000039** applied to development, preview and test; runtime grants refreshed. Rollback refuses to remove technician enum while records remain. **Never reset repair_smart_preview or rotate its existing passwords**. Only restricted technician directory records and the existing Camon 17 metadata were added; no repair snapshots rewritten.
- Test link: https://indie-fioricet-owned-margaret.trycloudflare.com ; metadata `/tmp/repair-smart-preview-processes.json`, private access `/tmp/repair-smart-preview-access.json` mode 0600. Owner alpha.owner@example.test, platform platform.admin@example.test, technician **alpha.technician@example.test** (Alpha Main only, existing preview password). PHP PID **638119**, loopback8010; tunnel PID **637993**. Preserve processes/trials. SMS off, mail array, staging/debug false; repository .env unchanged. Existing counter tabs must accept the offered app update.
- Broken/risky/blockers: no known failing checks in this amendment. Physical printer/stock/scaling, actual handset/keyboard/install and staff training remain unproven. Original approved host/roles, real SMS/mail, monitoring/restore/key custody, CI/policy/operator gates remain in docs/production-readiness.md. Preview is temporary/synthetic. Full specs/photos, exact pilot coverage and repair KB remain unfinished.
- Next: owner tests printer or handwritten handoff, technician access and exact model codes; curate reported missing models using verified sources. Preserve pending writes, privacy and branch restrictions. Continue original staging/launch work only through its existing gates.
- Relevant: ADR-100; docs/technician-handoff.md; reports/browser/2026-11-17-technician-handoff-and-model-codes.md; migrations 000038/000039; MembershipRole/ShopAccess/InvitationRedeemer; CounterFeed/OperationReceipts/RepairLookup/RepairUnlocks; RepairLabelController/repairs.label/device-label.css; counter app/catalog/intake-wizard/storage/views/{technician,handoff,intake,detail}; TechnicianHandoffTest, technician-handoff.spec.ts, startup/storage tests; model-code-curation.json/converter. Temporary screenshots/metrics/PDFs/logs live under `/tmp/repair-smart-technician-*`.

## Latest session — 2026-11-16 guided intake, return visits and device access

- Branch `main`, baseline HEAD `98e304f`; this and prior catalog/redesign/hardening work remain **uncommitted**. Preserve the complete dirty tree.
- Current phase: post-baseline owner workflow amendment is complete locally (ADR-098/099); original F12/real delivery/physical-device/CI launch gates remain open. F17 KB/spec/photo/pilot-content work remains optional and unfinished.
- Working: five mounted Customer/Device/Fault/Unlock/Review panels with Previous/Next, inline validation/focus, catalog subview, scoped ordinary draft/step restoration; separate Check existing repair lookup/status/history without intake creation; returning-customer intake explicitly creates a new repair. Tracking is **status/history only**, no new IMEI/serial/location collection.
- Working device access: optional agreed online PIN/password/3×3 pattern (drag/tap/keyboard), separate encrypted/hidden repair-specific RLS table, authorized explicit reveal/remove, 30-day expiry/daily purge and transactionally clear on collection. No unlock fields in offline drafts/commands/cache/public tracking/SMS/audit/log payloads. Unexpected credential-save failure preserves accepted repair and explains add/check online. Transient values defer PWA updates and prompt before unload. Backups have separate retention/recovery reconciliation rules.
- Last changes: fixed measured ordinary page overflow, compacted pattern step, retained zoom/short-screen scrolling, restored missing draft reads, skipped empty background issue redraws that stole focus. WebKit reload exposed anonymous manifest cookies: public shell/worker/manifest/release GET/HEAD now live in routes/counter-public.php outside session middleware, with request IDs/global host checks. Authenticated APIs retain web/session/CSRF/Origin/auth/throttle protection. Failed worker-credentials trial was fully reverted; no worker cache protocol change.
- Last verified: **376 PHP / 6676 assertions**, **137 Vitest**, strict TypeScript/build/full Pint; final **25 Chrome passed / 1 opt-in bandwidth skip**. **5 WebKit cases passed**, including three connected draft reloads followed by pattern save/reveal and installed-like offline reopen. WebKit preceded only the final empty-issue focus guard, which has deterministic unit/full Chrome verification. Full PHP/E2E runs were sequential on repair_smart_test; temp configs used 8011 to preserve preview.
- Build: `sha256-7194a5ea016dbb192989934990796c1a9e4e36900e3fbc3ea416318f983d7080`; counter CSS **10.27 kB gzip**, JS **35.31 kB gzip**, **186476 raw bytes** / two assets. Build sizes, not a fresh bandwidth benchmark. External Chrome measured 18 normal layouts at 360×800 and 1366×768 with all page/panel dimensions fitting, no JS errors and Offline ready; screenshots/metrics /tmp/repair-smart-intake-review/. No new repair submitted by that external review.
- Data: migration 000037 applied to development, isolated preview and test and runtime grants refreshed. **Do not reset repair_smart_preview**; owner trial repairs/passwords and 1,103 published catalog entries preserved. Ordinary queued v1 payloads/digests and IndexedDB v3 remain compatible. `repairs:purge-unlocks` must run through the production scheduler; expiry/reveal denial does not wait for physical purge. Never store real unlock values in seed/catalog/docs or copy them to logs.
- Test link: https://indie-fioricet-owned-margaret.trycloudflare.com ; unchanged private credentials in /tmp/repair-smart-preview-access.json (0600). Detached PHP PID 638119 / loopback 8010; cloudflared PID 637993. Metadata /tmp/repair-smart-preview-processes.json. Preserve processes/trials. SMS off, mail array, staging/debug false, trusted external origin, repository .env unchanged. Existing counter tabs need the offered app update; choose Alpha Main for seed repairs.
- Broken/risky/blockers: no known failing checks in this change; live production gates remain (approved host/roles, real SMS/mail, alert/restore/key custody, physical touch/keyboard/install, CI/policy/operator sign-off). The link is temporary, and offline unlock capture is intentionally unavailable. Review owner feedback before adding broader credential persistence or tracking identifiers.
- Next: owner tests Next/Previous, returning status check vs new repair, catalog selection and optional agreed access details. Preserve local pending writes and preview data. Use docs/production-readiness.md independently of green local tests.
- Relevant: ADR-098/099; PROJECT_BRIEF.md/security/technical-design/launch boundaries; reports/browser/2026-11-16-guided-intake-and-return-visits.md; routes/counter-public.php, routes/counter.php, bootstrap/app.php; RepairUnlocks/RepairUnlock/CounterUnlockController/PurgeRepairUnlocks/migration000037; CounterFeed/RepairLookup/ChangeRepairStatus; resources/counter/{app,api,intake-wizard,unlock,repair-unlock,customer-lookup,views}; counter/public CSS; new PHP/JS/guided E2E tests. Significant errors and failed experiments are recorded in their logs.


## Latest session — 2026-11-16 phone-brand expansion complete in preview

- Branch `main`, baseline HEAD `98e304f`. All catalog, redesign and hardening work is still **uncommitted**. Preserve the large working tree; do not reset development or owner trial data.
- Current owner request: prioritize Samsung, Infinix, TECNO, itel and iPhone; get all obtainable models if possible. Delivered **1,103 published reference entries** in `repair_smart_preview`: **449 Samsung / 173 Infinix / 248 TECNO / 167 itel / 55 iPhone**, plus eight laptops and three Google phones. Requested brands total **1,092 phone entries**. Source-derived identifiers are not a complete historical/region/feature-phone or full hardware-spec/photo database.
- Working: explicit server word/model-code search across the full catalog; bounded pages of 50/exact totals/stable ordering; default make breadth; brand/iPhone/Laptops shortcuts; Enter search without repair submission; previous/next; latest-page offline cache. Selection/hidden catalog ID/customer text stay intact while browsing; choosing a catalog device forces New device and schedules draft save. Connectivity events show a hint, actual search failure retains saved data; browser network status is not write authority.
- Data workflow: network/database-free local Python converter, source SHA-256/provenance and versioned phone-focus bundle. Normal importer remains draft-only and skips published/retired rows. Preview received 1,085 additions, explicit publication and identifier enrichment of nine existing phones. Category review then retired one TV and one tablet and corrected mixed tablet codes; no customer/repair snapshots or trial records were rewritten. Original starter specs retained. No photos/prose/manuals/boards copied, paid accounts created or automatic production feed/seed enabled.
- Live test link: https://indie-fioricet-owned-margaret.trycloudflare.com . Same existing private preview credentials in /tmp/repair-smart-preview-access.json. Detached PHP PID 638119 on 127.0.0.1:8010; cloudflared PID 637993. Current metadata is /tmp/repair-smart-preview-processes.json. Both stayed live through repeated E2E cleanup; preserve them while owner tests. Earlier amy-regime/logic-interference addresses and foreground tool-session IDs are obsolete. Quick Tunnel remains temporary. Repository .env unchanged; staging/debug false, SMS off, mail array, matching configured origin.
- Owner test path: accept the counter app update if offered, open New repair → Find a device, choose a brand or Search all models/Enter. Current cached older lists need no deletion; explicit search reaches new records. Laptops remain available. Only the latest result page is saved offline.
- Last verified: full PHP **371 / 6606** on current logic; final corrected-data catalog **28 / 3492**; converter **3**; frontend **132**, strict TypeScript/build/Pint/whitespace; full Chrome **21 passed / 1 opt-in bandwidth skip** and final compiled catalog cases **2 passed**. PHP/E2E were sequential on `repair_smart_test`; E2E used a temporary port-8011 config to keep preview 8010 running. Actual external Chrome verified all real counts, Infinix second page, selected-ID/draft retention across brands, eight laptops, `SM-A155F`, offline saved-data/search-failure recovery, Offline ready, no JS errors/overflow at 360/1440px; no repair submitted.
- Release: `sha256-22a14033451d4092bea3c7be94f89a4fe90af5b752dc6fd93735514394758206`; CSS 8.93 kB gzip + JS 30.69 kB gzip. Build sizes, not a new bandwidth benchmark. Screenshots: /tmp/repair-smart-phone-focus/catalog-360.png and catalog-1440.png.
- Phase/limits: F17-01–04 plus substantial F17-07 identifier content work complete locally; exact pilot coverage, richer specs/photos and repair KB remain open. New family/form-factor classification is an inference with explicit exclusions and curation corrections; all-phone completeness is not asserted. Production hosting/SMS/mail/monitoring/backup/physical-device/CI/operator gates remain as in docs/production-readiness.md.
- Next: owner tests actual intake-model coverage and reports missing/misclassified families. Curate those, preserve existing snapshots and use licensed/verified sources for full specs/photos. Do not reintroduce image-gated text publication or load all catalog data on every intake. Keep production readiness separate.
- Relevant files: database/catalog/phone-focus/, scripts/catalog/build-phone-bundle.py, tests/scripts/test_phone_bundle.py, ADR-097, docs/catalog-sources.md, docs/device-catalog.md, docs/preview-testing.md, reports/browser/2026-11-16-phone-focus-catalog.md, CounterCatalogController, counter api/types/app/catalog/intake modules, PHP catalog tests, startup tests and E2E catalog paging fixtures.

## Latest session — 2026-11-16 phone/laptop catalog and source assessment

- Branch `main`, baseline HEAD `98e304f`; this and earlier redesign/hardening work remain **uncommitted**. Preserve the entire working tree.
- Current phase: F17-01–04 plus a representative F17-07 text starter are implemented locally; actual pilot coverage, optional photo licensing, repair KB and a bulk feed remain pending. Production launch gates are unchanged.
- Working features: source/date-verified text-only publication without photos; consistent form/model validation; draft-only import; versioned 12-phone/8-laptop OEM starter; staff alias/word search, bounded scrolling/full labels and cache refresh preserving intake; existing offline/command/media boundaries retained.
- Current temporary test link: https://indie-fioricet-owned-margaret.trycloudflare.com . Earlier amy-regime and logic-interference addresses expired after their foreground processes terminated. This is a synthetic repair preview with 20 real reference device families; owner credentials are unchanged in the private /tmp/repair-smart-preview-access.json file. Do not commit credentials or reset trial data.
- Live detached processes: PHP PID 638119 on 127.0.0.1:8010; cloudflared PID 637993. `/tmp/repair-smart-preview-processes.json` holds current non-secret runtime metadata. Previous tool sessions 52123/48166 and 95172/57467 are obsolete. Keep the owned detached processes running while the owner tests. Check external availability before giving the link; no uptime guarantee.
- Preview data: `repair_smart_preview` received 20 draft imports followed by explicit reviewed publication; only the exact synthetic seeded catalog entry was retired. Customer/repair records, text snapshots, credentials and queued work were preserved. No production auto-seed or bulk scraper enabled. SMS remains disabled, mail array, staging/debug false, configured origin matches the current tunnel; repository .env unchanged.
- Last verification: **369 PHP / 3279 assertions**, **130 Vitest**, strict TypeScript/build, Pint, whitespace; full Chrome **20 passed / 1 opt-in bandwidth skip** on port 8011, sequentially after PHP against the guarded test DB. Final label-wrap-only change was subsequently rebuilt/unit checked and externally reviewed at 360/1440 px. Focused catalog **26 / 156 assertions**. See reports/browser/2026-11-16-catalog-starter.md for actual external backend checks and verification limits.
- Final counter release: `sha256-2277dc00c969dd9c9656125b07ed1147b52b29fb68625999fe216eada10c2ff8`; CSS 8.93 kB gzip + JS 29.68 kB gzip. Sizes are build output, not a new bandwidth benchmark.
- Last change: full catalog labels wrap on small screens; starter variants distinguish LTE/5G and laptop family/configuration. Initial harness/env/JSON comparison and preview lifetime failures plus fixes are recorded in logs/experiments.md, rather than hidden or worked around by weakening tests.
- Known limits: local picker fetches at most 50 entries; a large feed needs online query/pagination and an explicit offline subset. Open Icecat is a documented candidate, not connected; account coverage/terms/attribution/asset entitlements remain unverified. No authorized GSMArena bulk API established. Real hosting, SMS/mail, monitoring/restore, physical devices, CI/policy/operator sign-off remain required for production.
- Next AI: preserve preview records/processes and dirty work; review owner catalog feedback and actual pilot models. Use docs/catalog-sources.md before bulk acquisition; no remote downloads in the existing draft importer. Apply the existing production-readiness gates independently.
- Relevant files: database/catalog/starter/, docs/catalog-sources.md, docs/device-catalog.md, docs/preview-testing.md, ADR-096, app/Models/DeviceCatalogEntry.php, app/Filament/Platform/Resources/DeviceCatalog/, app/Http/Controllers/Counter/CounterCatalogController.php, resources/counter/catalog.ts, resources/counter/app.ts, tests/Feature/*Catalog*, tests/js/catalog.test.ts, tests/js/startup.test.ts.

## Latest session — 2026-11-16 owner testing link

- Live temporary preview: https://amy-regime-threatened-licenses.trycloudflare.com . See docs/preview-testing.md.
- Running processes: PHP loopback origin port 8010/session 52123; Cloudflare Quick Tunnel/session 48166. Keep these running while the owner tests. URL expires with the processes/environment.
- Isolated synthetic database repair_smart_preview; **preserve owner trial records**. Regular repair_smart_test can be reset independently. App staging/debug false, secure unique preview session/cache prefix, SMS disabled and mail array. Repository .env/security middleware unchanged.
- Demo credentials are only in /tmp/repair-smart-preview-access.json (0600), not tracked. Primary account alpha.owner@example.test; choose Alpha Main in the counter. The password was supplied directly in chat.
- Verified through external HTTPS in Chrome: sign-in, counter/branch selection, backend intake with CSRF/session, canonical guest tracking and owner management. No real outbound messages or paid resources.
- Local code remains uncommitted from prior work. Official production gates remain open. Next: owner testing/feedback; check preview process health before reusing link. Do not reset preview DB or rotate its credentials without the owner's request.


## Latest session — 2026-11-14 visual redesign

- Branch `main`, baseline `98e304f`; prior hardening and this full redesign are **local/uncommitted**. Preserve the working tree. No production deployment.
- Last change: precision workshop identity (forest/ivory/lime) across public/auth/account/guest/counter and both management panels; desktop rail, real working-set summaries, structured repair rows, numbered intake, native SVG/CSS art, isolated Filament theme/dashboard cards/local avatars. PWA theme color matches. No new dependencies or API/database/IndexedDB changes.
- Current phase/gates: production readiness decision remains unchanged; see docs/production-readiness.md. This is the requested visual redesign, not launch approval.
- Verified: **365 PHP / 3244 assertions**, **129 frontend**, **20 Chrome / 1 gated bandwidth skip**, typecheck/build/full Pint/diff checks. Browser regression includes keyboard/contrast/200% zoom, offline/update/queue/guest flows. Final pending-badge and confirmed-ready count polish has unit/type/build verification; the full browser run preceded that two-line polish.
- Visual evidence: 17 captures at **360 × 900** and **1440 × 1050**, no horizontal overflow or external requests across visited paths. /tmp/repair-smart-design/queue-desktop-preview.png, queue-mobile.png, home-desktop.png, signin-desktop.png, management-desktop.png and platform-desktop.png. All records are explicit synthetic test fixtures. The capture server is stopped; test DB was reset by E2E cleanup.
- Also fixed: stale old-scope sync retry/auth feedback on branch switching, and Filament default external avatar calls. Tests and captures verify both.
- Final build: counter CSS 8.91 kB gzip + JS 29.46 kB gzip; release sha256-940b14e2edd957231201c5993ed7e199063ef46f6c4bb41766d959e532d169df, exactly 2 assets. Separate panel theme 73.08 kB gzip.
- Relevant: resources/css/design-system.css, resources/counter/counter.css, resources/counter/icons.ts, resources/counter/views/, resources/css/public.css, resources/css/filament/workspace.css, resources/views/components/, app/Filament/*/Pages/Dashboard.php, app/Support/LocalAvatarProvider.php, tests/e2e/capture-design.mjs, reports/browser/2026-11-14-visual-redesign.md, ADR-095.
- Next: owner visual feedback, then approved staging/launch gates. Keep new synthetic visual seeding restricted to repair_smart_test and never overlap test/preview reset operations.


## Latest session — 2026-11-14 production hardening

- **Decision: not ready for official production use.** Core workflows and new operational controls pass locally; live launch gates remain open. See [Production readiness](../docs/production-readiness.md).
- Branch `main`, baseline HEAD `98e304f`; this session and the prior counter improvements remain **uncommitted**. No production deployment or paid resources created. Preserve all changes.
- Last changes: private ops preflight/health/scheduler+worker probes; SMS recovery pause preserving attempts/intents; exact production Host trust and configured-origin reset/tracking links; test reset guards before mutations/cleanup; runtime config-cache helper stripping inherited migrator variables; monitoring/restore runbooks; reproducible synthetic isolated restore.
- Current phase: local F12-04/F12-05 controls/procedure now implemented and verified. Live operator-alert delivery, provider-host restore, role capability and provisioning remain pending. F17-05 KB/content remains optional unfinished work.
- Last verification: PHP **364 tests / 3237 assertions**, Vitest **126**, Chrome **20 passed / 1 gated bandwidth skip**, TypeScript, production build, full Pint, Composer validation, shell syntax, guard and cache-environment tests, diff whitespace check. Dependency audits reported no advisories/vulnerabilities.
- Restore evidence: final local rehearsal **3 seconds**, two shops/two repairs/two events/two tracking tokens/one pending encrypted SMS/one logo/four catalog-file references; wrong key and missing objects rejected. Actual DB queue probe failed before consumption and passed afterward, with delivery disabled. Dedicated test DB reset afterward; temporary target/archive cleaned up. Real key escrow, production-scale/PITR and restored browser validation remain open.
- Persistent development DB: existing migration 000036 was pending; applied using migrator and refreshed runtime grants. Final dev preflight passes migrations/runtime/RLS while intentionally failing production-only settings. No new migration added.
- Known risks/blockers: approved host/cost/role proof, real SMS/mail and recipients, independent operator alert, live off-host backup/restore/escrow, physical pilot devices, policy/training/CI/release sign-off. No secret values or customer payloads included in diagnostics.
- Recommended next task: choose/approve the hosting plan with PostgreSQL role proof, configure staging, then execute F12-04/05 live alert/restore and F09-08 handset checks. Use production-readiness.md rather than claiming green tests authorize launch.
- Key files: `app/Operations/`, `app/Console/Commands/Operations*`, `app/Support/ApplicationOrigin.php`, `config/operations.php`, `scripts/cache-runtime-release.sh`, `scripts/guard-test-database.sh`, `scripts/rehearse-local-restore.sh`, `tests/Feature/OperationsReadinessTest.php`, `tests/Feature/ProductionHostTest.php`, `docs/operations-runbook.md`, `docs/backup-restore-runbook.md`, `reports/release/2026-11-14-production-hardening.md`.


## Latest session — 2026-11-14 product simplification

- Branch: `main`, baseline HEAD `98e304f`; improvements are local and uncommitted.
- Last change: returning-customer/previous-device lookup wired into intake, primary account counter link, truthful queue feedback, responsive queue/shared styling, single main landmark, and install help moved into normal flow so it cannot cover mobile controls. No database or command-contract changes.
- Last verification: PHP 350 tests / 3161 assertions; Vitest 126 tests; Chrome 20 passed / 1 intentionally gated bandwidth skip; TypeScript, production build, full Pint (`php -d sys_temp_dir=/tmp vendor/bin/pint --test`), and diff whitespace checks passed. New intake flow submitted successfully at 360 and 1280 px.
- Audit: [product-improvement-audit](../docs/product-improvement-audit.md); evidence: [browser report](../reports/browser/2026-11-14-workflow-simplification.md); decision: ADR-091.
- Original spec: November 8 document is referenced but absent from this checkout. PROJECT_BRIEF.md and technical design were reviewed as the governing baseline.
- Current phase / launch gates: unchanged; F12 hosting/monitoring/restore, real SMS, physical install and CI execution remain open. Catalog production data and F17-05 KB remain unfinished.
- Next: review the audit priorities with the owner; acquire original spec for a direct comparison; complete a dedicated customer-device browser if required by pilot use, then proceed with F12/F17 work under existing input gates. Do not claim whole-system or production sign-off.
- Relevant files: `resources/counter/customer-lookup.ts`, `resources/counter/views/intake.ts`, `resources/counter/views/queue.ts`, `resources/views/counter/shell.blade.php`, `tests/js/customer-lookup.test.ts`, `tests/e2e/counter-flow.spec.ts`.
- Tooling: PHP and E2E share `repair_smart_test`; run sequentially. Host execution is needed for sandbox-blocked local PostgreSQL/browser access. The initial concurrent run was discarded and all suites rerun.


## Current phase

**Phase 00 through Phase 11 are complete locally. F09-01 through F09-07 are complete; F09-08 real staging delivery is blocked, so the Phase 09 gate remains open. Phase 11 is complete locally; launch is not approved. F12-01 is blocked on owner vendor/cost approval and PostgreSQL role-capability proof. F12-03 provider-agnostic deployment automation is complete locally. The owner also approved a post-launch Phase 17 device catalog/repair KB; F17-01 foundation, F17-02 media/curation, F17-03 import/API, and F17-04 counter picker are complete.** **Next task: staging hosting/role proof and live F12-04/F12-05/F09-08 evidence. Monitoring and restore controls/runbooks now pass locally. F17-05 remains optional unfinished work with content inputs pending.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F17-05 in the [phased plan](../docs/phased-implementation-plan.md#f17-05-add-the-repair-knowledge-base).
2. Read [Device catalog and repair knowledge base](../docs/device-catalog.md), [ADR-090](../docs/decisions.md#adr-090---optional-curated-device-catalog-and-private-repair-knowledge-base), and the deployment runbook.
3. Read [Deployment runbook](../docs/deployment-runbook.md), [Deployment target](../docs/deployment-target.md), [ADR-088](../docs/decisions.md#adr-088---managed-paas-preference-with-a-custom-postgresql-role-gate), [ADR-089](../docs/decisions.md#adr-089---immutable-release-artifacts-with-asset-first-descriptor-last-deployment), [External inputs](../docs/external-inputs.md), and the Phase 12 gate in [Verification and release](../docs/verification-and-release.md#phase-12-gate-in-progress).
4. Inspect `resources/counter/catalog.ts`, `resources/counter/views/intake.ts`, `resources/counter/app.ts`, `resources/counter/storage.ts`, `app/Repairs/IntakeValidator.php`, `app/Counter/CounterCommandValidator.php`, `tests/js/catalog.test.ts`, `tests/Feature/CounterCatalogCommandTest.php`, `tests/e2e/counter-flow.spec.ts`, and `reports/browser/2026-11-11-f17-04-catalog-picker.md`.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `98e304f` (`Record F17-04 checkpoint`)
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: uncommitted product improvements from 2026-11-14; see latest session above.

## Phase 04 result

Added:

- `customers` and `devices` with UUIDs, shop keys, bounded fields, nullable non-unique E.164 phone, lock state, shop-matching ownership, and forced RLS.
- `App\Customers\PhoneNormalizer` using `giggsey/libphonenumber-for-php-lite` 9.0.43 with default region `GH`.
- `branches.next_display_number` and `branches.change_cursor`.
- `repairs` with per-branch display numbers, positive versions, status keys, complaint/condition bounds, SMS preference/recipient snapshot, and shop-matching branch/customer/device/status references.
- `repair_status_events` with immutable versioned history, public-label snapshots, actor, and server time.
- Forced repair/event RLS plus a status backfill for existing shops.
- `IntakeValidator`/`ValidatedIntake` with actor branch access, explicit existing-or-new customer/device selection, ownership checks, bounded text, E.164 phones, and SMS recipient rules.
- `CreateRepair` with one tenant transaction, branch lock, display allocation, customer/device create-or-reuse, repair version 1, Received event, and audit.
- `RepairStatusTransitions` and `ChangeRepairStatus` with branch/repair locks, expected-version conflict, single increment, label snapshot, event, and audit.
- `RepairLookup` with owner/owner-branch customer search, capped repair projections, normalized phone search, and cross-scope denial.
- `RepairAtomicityTest` and `RepairConcurrencyTest` for history snapshots, failed writes, end-to-end scope, and branch-lock serialization.
- `/api/counter/v1` session and command routes with the `counter` middleware group, private headers, JSON-only errors, and a temporary `501` command placeholder.
- Private session scope with owner/front-desk branch resolution, deterministic ordering, CSRF token, and platform separation.
- Append-only `counter_operations` receipts with canonical shop/branch/actor/type/command digests, exact replay, changed-scope rejection, forced RLS, and immutable model writes.
- The bounded intake command route with authority-field rejection, contract-shape normalization, atomic repair/receipt writes, and minimal receipt responses.
- Versioned status commands with receipt-first replay, shared transition/audit logic, and typed `VERSION_CONFLICT` details.
- A gap-free branch change feed with consistent bootstrap snapshots, 50-item deltas, collected removals, settings/lease metadata, and cursor resets.
- Authorized repair detail, explicit customer/repair lookup, and config snapshots with query-term redaction.
- Per-route rate limits, synthetic 419 coverage, 429 + `Retry-After`, full authenticated flow, lost-response replay, and response-size budgets.
- Transactional tracking-token issuance with digest lookup, encrypted recovery, one-current-token enforcement, and safe audit/receipt omission.
- Public branded shop entry with validated color, sanitized logo, same-origin CSS, noindex, and generic not-found handling.
- Token-resolved public timeline with immutable public labels/times, UTC/local timestamps, privacy headers, no-JS rendering, and per-IP+shop throttling.
- Authorized tracking-link sharing with trusted-origin URL generation, sensitive headers, and token-free audit.
- Owner-only rotation/revocation under a repair lock, with single-current-token enforcement, safe audit, and owner-panel actions.
- Public privacy headers, per-shop throttles, token path redaction, same-origin assets, and privacy evidence.
- Staff-to-guest Chrome handoff at 360 px: staff login -> intake -> tracking link -> two status refreshes, with no private fields in the guest DOM.
- A public data-free `/counter` shell with strict TypeScript, a separate CSS bundle, Vitest/Playwright checks, and no Filament references.
- Scoped startup with session/bootstrap, persistent shop/branch header, selection, retry, no-membership, and sign-out; Chrome evidence at 360x800.
- A scoped repair queue with staff labels, local search/status filtering, distinct empty states, and placeholder intake/detail actions; Chrome evidence at 360x800.

Verification:

| Command | Result |
|---|---|
| `php artisan test --filter='RepairAtomicityTest\|RepairConcurrencyTest'` | 4 tests, 22 assertions passed |
| Public privacy focused suite | All passed |
| `composer test` | 235 tests, 1830 assertions passed |
| Guest Chrome handoff | 360x800 screenshots and DOM before/after two status changes |
| Counter front-end checks | typecheck, 14 Vitest, 1 Playwright, build passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.68 kB, JS 0.00 kB |
| `php artisan migrate --database=pgsql_migration` | Nothing to migrate |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |

Behavior proven:

- All 18 allowed transitions increment once and snapshot the target public label.
- Invalid/same/terminal/stale writes leave status, version, history, and audit unchanged.
- Later label edits do not rewrite historical event text.
- Failed history writes roll back status/version/audit.
- Intake, transition, and lookup work end to end; cross-branch/shop access is denied.
- One branch-locked connection blocks a second (`55P03`) and the second reads the committed counter afterward.
- Phase 04 gate is complete locally; CI remains deferred under ADR-014.

## F12-01 status (blocked)

- Owner selected a managed Laravel/PaaS target on 2026-11-11.
- Paid provisioning is **not approved**; no provider account, domain, or paid resource was created.
- The target must support a separate migrator role and a non-owner runtime role with forced RLS. A managed database with only fixed read-only/read-write users is not approved without proof.
- Pending: vendor/plan/monthly cost approval, role-capability confirmation, EXT-001/EXT-002 domains, EXT-003/EXT-004 hosting, EXT-012/EXT-013 backups/restore ownership, EXT-014 incident owner.
- Full requirements/candidates/checklist: [docs/deployment-target.md](../docs/deployment-target.md).
- ADR-088 records the preference and the gate.

## F12-03 result

Provider-agnostic deployment automation is implemented and verified locally:

- `scripts/build-release.sh` builds from `git archive` and lockfiles.
- `scripts/migrate-release.sh` runs migrations through the migrator connection with a role-separation guard.
- `scripts/publish-release.sh` verifies assets before copying the counter descriptor, switches `current` atomically, restarts workers, and smoke tests.
- `scripts/rollback-release.sh` switches back without reversing migrations.
- `docs/deployment-runbook.md` documents the release model, supervision, rollback, retention, and provider mapping.
- Evidence: `reports/release/2026-11-11-6b45a02-deployment-automation.md`.
- No host was provisioned; staging evidence remains F12-02/F12-08.

## F12-04/F12-05 requirements

- F12-04: observe scheduler heartbeat, queue lag, oldest pending/ambiguous SMS, auth failures, server errors, storage and backup age; define a test alert and operator ownership.
- F12-05: define PostgreSQL/object/key backup and isolated restore steps, outbound SMS disabled, reconciliation, and under-four-hour recovery evidence.
- Keep both provider-agnostic until F12-01 is approved; document what requires a live host.
- Do not provision or claim staging evidence.

## F17-01 result

- Added global `device_catalog_entries` and `catalog_images` tables plus nullable `devices.catalog_device_id`.
- Models: `DeviceCatalogEntry`, `CatalogImage`; `Device::catalogDevice()`.
- Free-text device snapshots remain authoritative; catalog edits/retirement/deletion do not rewrite or delete devices.
- Added `DeviceCatalogFoundationTest` (2 tests, 10 assertions).
- Added `docs/device-catalog.md`, ADR-090, and Phase 17 to the plan.
- No images, specs, board files, or parts data were ingested.

## F17-02 result

- `CatalogImageProcessor` validates JPEG/PNG/WebP up to 5 MiB/3,000 px, strips metadata by re-encoding, stores a private original plus 640/128 WebP derivatives, and keeps board media private.
- Platform resources: `/platform/device-catalog` and `/platform/catalog-images`; publish requires a source and active image; retire keeps the entry; delete removes files and nulls device links.
- Platform-admin policies and `/catalog-images/{image}/preview` with `private, no-store`.
- Takedown deletes all files and keeps the metadata row for audit.
- Tests: `CatalogImageProcessorTest` (5), `CatalogPanelAccessTest` (4), including a Livewire create flow.
- A synthetic demo entry/image exists in the preview DB only; no production data.

## F17-03 result

- `catalog:import` accepts a directory with `catalog.json`, a JSON file, or CSV; imports drafts only; `--dry-run` and `--update-drafts` are supported.
- Rejects remote images, path traversal, invalid types, missing sources, oversized/invalid images, duplicate slugs, and duplicate digests.
- `GET /api/counter/v1/catalog` is available to authorized staff with at least one enabled shop/branch scope; published-only, bounded limit, search/type filters, product image URL, no board media.
- `/catalog-images/{id}` serves public product images with immutable caching; board images remain platform-admin previews.
- Tests: `CatalogImportCommandTest` (4), `CounterCatalogApiTest` (4), plus the earlier catalog suites; 19 catalog tests / 103 assertions.
- No production catalog data or counter picker yet.

## F17-04 result

- Optional catalog search/picker on intake; local filtering, product image preview, selected-device card, manual clear.
- IndexedDB v3 additive `catalog` store with a 24-hour text/spec cache; no image blobs.
- Offline cached catalog works without the API; empty/error catalogs fall back to free text.
- Selecting a published entry prefills type/brand/model and sends `catalog_device_id`; manual edits clear it.
- Frozen v1 command shape/digest remains `a6d4ab47...` when no catalog is selected.
- Draft/retired catalog IDs are rejected; the selected device stores the optional FK.
- Tests: `catalog.test.ts` (3), picker/startup tests, storage v3 cache, `CounterCatalogCommandTest` (3), seeded-catalog E2E at 360 px.
- Evidence: `reports/browser/2026-11-11-f17-04-catalog-picker.md`.

## F17-05 requirements

- Add global KB articles linked to catalog entries, common faults, part numbers, and private board media.
- Platform-admin curation; authorized staff read; board media private/no-store.
- Keep KB content out of bootstrap, public tracking, and PWA cache.
- Defer shop-private KB to F17-06 with separate RLS tables.
- Test publish/read authorization, private media, and public-surface omission.

## Deferred CI gate

GitHub Actions still cannot start any workflow. Runs end in `startup_failure` with zero jobs because of the owner's GitHub billing issue. The workflow, pins, and local equivalents are committed and must be run and inspected before staging or launch. Do not describe CI as green. See [logs/errors.md](errors.md).

## Completed features

- Laravel 13.42.0 scaffold with Composer and npm lockfiles.
- Two-role PostgreSQL local/test databases; runtime DML allowed, schema changes denied.
- Public landing, public Vite bundle, `/up` liveness.
- PHPUnit on isolated PostgreSQL; Pint; Composer test/lint scripts.
- CI workflow ready with synthetic credentials and dependency caches.
- Documented clean-checkout setup verified from a fresh worktree.
- Tenant directory, context, and forced branch/settings/status RLS.
- Directory resolution, owner/front-desk policies, and platform-admin separation.
- Fortify authentication, password reset, throttling, disabled-user handling, same-origin redirects, and guarded first-admin bootstrap.
- Alpha/Beta fixtures and phase-gate evidence.
- Audit events, request IDs, and sensitive-data redaction.
- Filament platform/shop panels, provisioning/lifecycle, owner invitations, staff grants, branch lifecycle, branding/logos, and workflow/SMS settings.
- Independent two-shop onboarding verification.
- Customers/devices, Ghana E.164 normalization, repairs, immutable events, validated atomic intake, versioned transitions, branch-scoped lookup, and Phase 04 verification.
- The `/api/counter/v1` route group with session/CSRF auth, JSON/origin/body guards, request IDs, private no-store headers, bounded errors, and deterministic session scope.
- Append-only counter operation receipts with canonical command digests, exact replay, changed-scope rejection, forced RLS, and immutable writes.
- Provider-agnostic immutable build, separate migrations, asset-first/descriptor-last publish, atomic release switch, worker restart, smoke test, and code-only rollback.
- Optional global device catalog foundation with license/attribution image metadata, nullable device link, and text-snapshot compatibility test.
- Catalog image pipeline and platform-admin curation with sanitized WebP derivatives, private originals/board media, takedown, public-safe preview, and platform policies.
- Draft-only JSON/CSV catalog importer and authenticated, published-only catalog endpoint with public product images.
- Optional counter catalog picker with local search/image preview, additive IndexedDB v3 cache, optional catalog link, and frozen-v1 digest compatibility.

## In progress

- F12-04/F12-05 monitoring and backup/restore runbooks (provider-agnostic; live staging evidence blocked on F12-01).
- Phase 17 F17-05 repair knowledge base after the owner supplies the first 20–50 device list and photos/permissions.

## Blocked

- F12-01 deployment target: owner vendor/plan/monthly cost approval and custom PostgreSQL role-capability proof. See [docs/deployment-target.md](../docs/deployment-target.md) and ADR-088.
- F09-08 real staging/handset SMS: EXT-004/EXT-006/EXT-007/EXT-008.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- `audit_events` is not RLS-protected yet because it includes platform events with no shop and a platform context is not implemented. Scope audit reads explicitly when adding platform views.
- Log redaction is key/pattern based. Do not place free-form customer names, complaint text, or other PII in log messages or audit summaries. The counter API must not log search terms or request bodies.
- Request ID middleware is now shared by the web/panel middleware and the `/api/counter/v1` group. Future route groups must add it explicitly.
- The directory tables (`shops`, `shop_memberships`, `membership_branch_grants`, `shop_invitations`, `shop_invitation_branches`) are intentionally outside RLS. Access must use explicit user, shop, active-state, and grant predicates.
- Repairs/events/customers/devices/settings/statuses/branches have forced RLS; all reads/writes need `TenantContext`.
- Owner-panel requests run inside a request-length tenant transaction. Keep an eye on long-running Livewire pages and future uploads.
- `CreateRepair` locks the branch row; `ChangeRepairStatus` locks branch then repair. Keep that order for new write paths to avoid deadlocks.
- `RepairLookup` returns at most 20 rows and requires 2-100 character terms; keep the API aligned.
- Database failures inside command transactions map to the generic `500 SERVER_ERROR`; keep the response bounded and retry with a new operation ID after correction.
- Status replay is resolved before mutable repair checks; preserve that order when adding change-sequence writes.
- `repair_changes` stores projection snapshots; do not recompute old deltas from mutable repairs.
- Bootstrap locks the branch row briefly; keep the snapshot bounded and avoid adding heavy work inside that lock.
- Lookup controllers do not log query terms; the shared redactor also strips `q`/query/search parameters from logged URLs.
- Phase 05 gate evidence is recorded in [reports/api/2026-11-10-055d9d0-counter-http-contract.md](../reports/api/2026-11-10-055d9d0-counter-http-contract.md).
- Tracking tokens are issued for new intakes only; historical local repairs are not backfilled.
- The token ciphertext depends on APP_KEY; key rotation must be planned before production link recovery matters.
- GitHub Actions remains deferred; the 210-test local suite is the current evidence.
- The feed retains 500 changes; clients older than the floor must rebuild via bootstrap.
- `GET /session` scope is resolved per membership and may perform several tenant transactions; cache or batch only with an explicit design.
- The session payload is intentionally scope-only; do not add customer/repair data.
- `counter_operations` is shop-scoped on `(shop_id, op_id)`; a branch change is rejected as `OP_ID_REUSED`, not treated as a new operation.
- Receipt result and digest use canonicalized key order; compare arrays with canonicalization, not raw input order.
- Counter exception responses use the shared error envelope; keep new domain errors mapped to bounded JSON.
- Front-desk customer search is limited to customers with history in the requested branch; existing-customer selection has the same rule.
- Branch grants to deactivated branches remain rows but are ignored by access resolution; do not delete them.
- Public logo files are content-digested and cached immutably. Replacing a logo deletes the old derivative after commit.
- Password reset is not separately rate-limited yet; sign-in throttling is in place.
- Session secure-cookie detection depends on `APP_ENV=production` or an explicit `SESSION_SECURE_COOKIE`.
- External inputs remain open. See [docs/external-inputs.md](../docs/external-inputs.md).
- Windows tooling remains unverified.
- PHP 8.4 leaves active support on 2026-12-31; security support continues to 2028-12-31.
- Node 24 is Maintenance LTS (since 2026-10-20) with end of life on 2028-04-30. Switching to Node 26 needs a recorded decision.
- PostgreSQL does not auto-start after reboot on this host; start the cluster manually.
- The host reports a pending kernel upgrade from `7.0.0-1014-aws` to `7.0.0-1016-aws`. It was not activated during F00-03.
- The host `/tmp` quota is tight; use the documented home-cache temp paths.
- The local runtime password was rotated after an accidental session-log exposure; see [logs/errors.md](errors.md).
- Tests assume the isolated test database has already been migrated by `scripts/setup-test-database.sh`; they use transactions for data isolation, not `migrate:fresh` on the runtime role.

## Last change

2026-11-11: added the optional counter catalog picker, IndexedDB v3 cache, optional command link, and frozen-v1 compatibility tests.

## Last test

- `composer test`: 350 tests, 3161 assertions passed.
- `composer lint`: passed.
- `npm run typecheck`: passed.
- `npm run test:unit`: 118 tests passed.
- `npm run build`: passed; counter release `sha256-97d22f5...`, JS 121.15 kB / 27.12 kB gzip.
- `npm run test:e2e`: 19 passed, 1 skipped (gated bandwidth harness), including the catalog picker at 360 px.
- Catalog suites: 22 tests (foundation/image/panel/import/API/command) plus JS/startup/storage coverage.
- Preview panel check: catalog/image pages loaded; image preview returned `image/webp` with `no-store, private`.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- **SMS staging inputs.** EXT-004/EXT-006/EXT-007/EXT-008 are pending; F09-08 real delivery and the Phase 09 gate remain open.
- **Physical device checks.** Android Chrome/iOS Safari installation, home-screen launch, OS backgrounding, and the real handset SMS run remain launch checks; Chrome Pixel 7 and WebKit iPhone emulation are the current evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.
- External policy inputs remain open for SMS consent/retention, hosting, sender approval, incident ownership, and pilot participants.

## Recommended next action

1. Get the owner's first 20–50 device list and photo/permission plan.
2. Build F17-05 global repair KB with private board media.
3. Then F17-06 shop-private KB only if approved.
4. Keep F12-04/F12-05 runbooks provider-agnostic; do not provision while F12-01 is blocked.
5. Do not scrape or ingest copyrighted images/schematics.

## Files most relevant to the next action

- `docs/device-catalog.md`, `docs/phased-implementation-plan.md` Phase 17
- `resources/counter/catalog.ts`, `views/intake.ts`, `app.ts`, `storage.ts`, `api.ts`, `types.ts`
- `app/Counter/CounterCommandValidator.php`, `app/Repairs/IntakeValidator.php`, `CreateRepair.php`
- `tests/js/catalog.test.ts`, `startup.test.ts`, `storage.test.ts`
- `tests/Feature/CounterCatalogCommandTest.php`, `tests/e2e/counter-flow.spec.ts`
- `tests/e2e/seed.php`
- `reports/browser/2026-11-11-f17-04-catalog-picker.md`
- `docs/device-catalog.md`, `docs/technical-design.md` sections 7/8, `docs/testing.md`, ADR-090
- `logs/errors.md`, `logs/progress.md`, `logs/handoff.md`

## Checkpoints

- `8370421` F17-04 counter catalog picker
- `bb6165c` F17-03 catalog import and staff API
- `83f8267` F17-02 catalog media and platform curation
- `786c5b6` F17-01 optional device catalog foundation
- `e00ff54` F12-03 deployment automation, current-release guard, and rollback verification
- `c7acbc5` F12-01 deployment target record (blocked)
- `3ef5acc` F11-08 Phase 11 regression gate
- `3c838ce` F11-07 deployment compatibility
- `e2ed746` F11-06 performance benchmark and tuning
- `e1e20e3` F11-04/F11-05 storage recovery and accessibility
- `908f510` F11-03 race and transaction failure tests
- `c90e179` F11-02 privacy and logging review
- `73500ac` F11-01 authorization matrix and invitation identity binding
- `6d94163` F10-09 foreground recovery and mobile offline verification
- `64e7e7c` F10-08 bandwidth harness and report
- `820b26b` F10-07 multi-tab coordination and IndexedDB migrations
- `10cf16c` F10-06 counter update staging/activation
- `6fa750e` F10-05 counter release discovery and update prompt
- `b9dc762` F10-03/F10-04 counter worker cache and offline readiness
- `49f434e` F10-02 counter release descriptor
- `7d4fe60` F10-01 counter manifest and install guidance
- `397f225` F09-08 blocked SMS staging gate
- `90745ca` F09-07 delivery reconciliation
- `0634318` F09-06 Hubtel Business SMS adapter
- `2e496f6` F09-05 SMS retries and ambiguous recovery
- `bedb69c` F09-04 scheduled SMS dispatch and claiming
- `25a5698` F09-03 SMS templates and provider contract
- `27f24d3` F09-02 notification intent insertion
- `c99ee5a` F09-01 tenant-scoped SMS outbox schema
- `ccd1bc2` F08-09 offline state gate
- `9b2034f` F08-08 auth pause and identity recovery
- `6209aa3` F08-07 conflict and rejection resolution
- `f8fc815` F08-06 receipt/delta reconciliation
- `c65ddd4` F08-05 single-writer sync runner
- `749f761` F08-04 durable dependent status queue
- `c8ca713` F08-03 atomic offline intake
- `0fe346b` F08-02 bootstrap/lease persistence
- `7486352` F08-01 versioned IndexedDB storage
- `a63b0db` F07-07 mobile/keyboard verification and Phase 07 gate
- `1c14399` generated E2E fixture passwords
- `0f39434` F07-06 tracking link copy/share
- `be05d80` F07-05 job detail and status changes
- `1a6e139` F07-04 counter intake form
- F07-03 repair queue commit (`e0cc366`)
- F07-02 scoped startup commit (`73cfef1`)
- F07-01 counter entry commit (`c09d3de`)
- F06-07 handoff evidence commit (`2a818e6`)
- F06-06 public privacy commit (`dca14e1`)
- F06-05 rotation/revocation commit (`ebc71b2`)
- F06-04 tracking-link commit (`4fedde6`)
- F06-03 public timeline commit (`cbdbaab`)
- F06-02 branded shop entry commit (`57a2e63`)
- F06-01 tracking token commit (`a586eb1`)
- F05-08 HTTP contract commit (`6e69d07`)
- F05-07 detail/lookup/config commit (`055d9d0`)
- F05-06 bootstrap/delta commit (`f4828db`)
- F05-05 status command commit (`a3160ac`)
- F05-04 intake command commit (`04bc61d`)
- F05-03 operation receipts commit (`9c4e360`)
- F05-02 counter session scope commit (`2eba97c`)
- F05-01 counter API guard rails commit (`20cd9d5`)
- `a411a05` Phase 04 atomicity/history/concurrency verification
- Phase 04 commit chain: `762350d`, `ca1a8b0`, `52a8cba`, `69504a6`, `fa89e44`, `f4bc4e5`
- `bb59b69` Phase 03 onboarding evidence and gate
- `e0494f8` Phase 03 independent onboarding verification
- `4de898e` F03-07 owner workflow labels and SMS preference
- `a22d92c` F03-06 owner branding and sanitized logo derivatives
- `18a2401` F03-05 owner branch lifecycle and panel tenant context
- `a98d80c` F03-04 staff grants checkpoint
- `3f625ea` F03-04 owner staff grants and last-owner protection
- `66f8338` F03-03 invitation checkpoint
- `e58c1b5` F03-03 one-time shop owner invitations
- `afbe226` F03-02 provisioning checkpoint
- `746a51f` F03-02 atomic shop provisioning and lifecycle actions
- `807c061` F03-01 Filament panel checkpoint
- `2d7b8ea` F03-01 isolated Filament platform and shop panels
- `d77cddc` F02-07 and Phase 02 gate checkpoint
- `10b0eee` F02-07 audit events, request IDs, and log redaction
- `70ec367` F02-06 fixture checkpoint
- `84b6a30` F02-06 reusable Alpha and Beta tenant fixtures
- `86c6e49` F02-05 authentication checkpoint
- `d71755f` F02-05 Fortify session authentication and first-admin bootstrap
- `462c8b1` F02-04 access resolution checkpoint
- `64c3aa5` F02-04 shop access resolution and branch policies
- `c3af308` F02-03 branch RLS checkpoint
- `b387838` F02-03 forced branch RLS
- `04f076c` F02-02 tenant context checkpoint
- `6ffdb5e` F02-02 transaction-scoped tenant context
- `85421b2` F02-01 tenant directory checkpoint
- `c3554ed` F02-01 tenant directory schema and isolation constraints
- `eb16387` F01-07 verification and CI deferral
- `0299abd` F01-07 runtime role fix in example environment
- `f67335c` F01-07 clean-checkout setup order fix
- `c5a9109` F01-07 documented local setup
- `834cfaa` F01-06 CI blocker and local evidence
- `28af57a` F01-06 CI workflow implementation
- `92a0357` F01-05 PostgreSQL tests and Pint checks
- `c48e189` F01-04 public landing and Vite build
- `1334fae` F01-03 PostgreSQL migrator and runtime roles
- `8665bab` F01-02 repeatable environment and lockfiles
- `1c3b259` F01-01 Laravel application scaffold
- `363ed45` F00-06 verification and release ownership
- `995c213` F00-05 staging fixtures and external inputs
- `e1fcdf7` F00-04 launch boundaries and pilot defaults
- `d2dfb65` F00-03 local development prerequisites
- `fa6f436` F00-01/F00-02 documentation and toolchain-pin checkpoint
- `7746662` planning HEAD before F00-01/F00-02
- `61c2575` detailed planning checkpoint
- `c86c6dc` original scaffold checkpoint

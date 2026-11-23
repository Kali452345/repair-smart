# Repair Smart Phased Implementation Plan

Companion [Technical design](technical-design.md)

Current checkpoint **planning complete**

First implementation task **F00-01**

This plan is ordered for an implementation agent working in small sessions. Complete one task ID at a time. Later work can reference the result of a completed task without redoing it. The initial release is the complete set of gates through Phase 14. Earlier demo milestones are internal.

## Execution rules for each task

1. Read `AGENTS.md`, `PROJECT_BRIEF.md`, the latest `logs/handoff.md`, this phase and the linked design section. Run `git status -sb` and inspect the relevant code. Start with the lowest unfinished task in the current phase unless the handoff says otherwise.
2. State the task ID, expected files or surfaces, and acceptance check. Use existing project commands and patterns. If a route, table or module already exists, extend it. Keep unrelated cleanup and future features outside this change.
3. Implement the smallest complete slice. Use fixtures and fakes only in tests and clearly marked staging. Keep schema, client types, validation and tests consistent when changing a contract. Avoid committing secrets, customer data, provider payloads or generated runtime artifacts.
4. Run the narrow check named by the task, then the current phase's gates. Capture exact commands and outcomes. If a prerequisite is unavailable, record the concrete blocker and which checks can still run. Treat an unrun check as unverified.
5. Mark the ID in `logs/progress.md` with evidence and update `logs/handoff.md` with the next ID. Record any changed design choice in `docs/decisions.md`. Keep a focused commit and record its hash at phase checkpoints. Preserve existing work and review diffs before moving on.
6. A task is done only when the relevant behavior works through its real route or UI and its named failure check passes. Stop at a failed engineering gate. If a provider credential, device, or other external dependency blocks a manual check, mark that check pending and continue only tasks that do not depend on it. Production activation still requires the outstanding evidence. If a field, status, or limit conflicts with existing behavior, document the discrepancy and resolve it before building on it.

### Paste into a new implementation session

```text
Implement only Repair Smart task F00-01 from docs/phased-implementation-plan.md.
Read AGENTS.md, PROJECT_BRIEF.md, docs/technical-design.md, and logs/handoff.md.
Inspect Git and the existing files first. Follow the task's dependencies and checks.
Run the specified verification, report exact results, and update progress and handoff
with the next task ID. Keep changes scoped to this task.
```

Replace `F00-01` with the next unfinished ID. When batching related tasks, name each ID and verify each result independently.

### Verification conventions

- Establish `composer install`, `npm ci`, `npm run build`, `php artisan test` and `vendor/bin/pint --test` during foundation work. Establish `npm run typecheck`, `npm run test:unit` and `npm run test:e2e` when the corresponding runners exist. Use documented equivalents only if toolchain resolution requires a change.
- For backend behavior, prove the result with a route or domain feature test on PostgreSQL. RLS tests use the same restricted role shape as production. Include denied access as well as allowed access.
- For frontend behavior, verify the compiled site in a browser. Use deterministic test clock and network faults for sync logic. Use physical Android Chrome and iOS Safari or installed iOS web app for release readiness.
- For changes touching private data, inspect the actual response and logs with synthetic identifiers. Use test customer records and approved test recipients. Run external delivery only with configured staging credentials and authorization.
- Keep `git diff --check` clean. Feature and browser tests introduced in a phase remain part of the applicable regression suite.

## Phase map

| Phase | Demonstrable outcome | Exit gate |
|---|---|---|
| 00 | Development baseline is resolved | Verified toolchain, contracts, fixtures, and ownership of external inputs |
| 01 | Laravel app boots from a clean checkout | Clean install, build, PostgreSQL smoke and CI |
| 02 | Database denies cross-shop access | Restricted-role PostgreSQL isolation suite |
| 03 | Shops, branches and staff can be configured | Two-shop onboarding and permission smoke |
| 04 | Repair records and status rules are enforced | Domain transaction and audit coverage |
| 05 | Counter API can accept and replay a repair | Real HTTP contract, lost response, cursor and conflict tests |
| 06 | Customers can track an online repair | Branded public timeline, token and privacy coverage |
| 07 | Counter completes online workflow on a phone | Intake and status browser flow at 360 px |
| 08 | Counter saves locally and syncs on reconnect | Restart, auth, conflict and idempotent replay coverage |
| 09 | SMS runs from committed repair events | Provider staging send and ambiguous-delivery recovery |
| 10 | PWA installs and safely updates on consent | Offline shell, bandwidth report and pending-write upgrade |
| 11 | Security, resilience and accessibility pass | Full regression and physical device evidence |
| 12 | Staging mirrors launch operations | Deployment, monitoring and restore evidence |
| 13 | One live branch completes its pilot | Launch checklist and observed end-to-end job |
| 14 | Launch checkpoint is reproducible | Tagged release, handoff and prioritized pilot feedback |

## Phase 00 Project setup decisions

**Needs** The current documentation checkpoint.

**Read** [Design sections 1–2](technical-design.md#1-product-scope-and-defaults).

### F00-01 Inspect and record the baseline

**Build** Confirm the repo, current commit, clean working tree, starter docs, and local Windows tooling with `git status -sb`, `php -v`, `composer --version`, `node --version`, `npm --version`, and a PostgreSQL client or container check. Record commands and missing tools in the handoff.

**Prove** The next agent can tell which binaries are installed and where the project lives. Existing project files stay intact.

### F00-02 Resolve and pin the toolchain

**Build** Verify Laravel 13, PHP 8.4 and required extensions, Filament 5, Node 24 LTS, PostgreSQL 18 and the project bundler's compatibility. Use official support requirements and package metadata to choose the baseline. Select supported patch versions for local and CI and record sources and date. Confirm actual Composer resolution after F00-03 if the local tools are missing. Use a supported alternative only with a recorded dependency reason.

**Prove** The version matrix is compatible on paper and names each unresolved runtime check. Record the installation method for Windows and CI Linux.

### F00-03 Prepare local development prerequisites

**Build** Establish PHP with PDO PostgreSQL, Composer, Node/npm, and a reachable disposable PostgreSQL instance. Use the developer's available runtime or documented local service. Document startup, stop and environment setup.

**Prove** A local non-production PostgreSQL connection succeeds, toolchain version output matches the matrix, and production credentials are absent. Check Composer and npm constraints with the installed tools before accepting the final lockfiles in F01-02.

### F00-04 Confirm launch boundaries and defaults

**Build** Record the approved day-one features and default status graph, two initial SMS events, 24-hour offline lease, initial data and bandwidth budgets, and one-branch pilot. Flag real policy choices that need owner input before production. Keep build work moving with the documented pilot defaults.

**Prove** Brief, technical design and plan agree on launch versus later work. The reconciled record is in [Launch boundaries](launch-boundaries.md).

### F00-05 Define staging inputs and fixture identities

**Build** Plan fictional Alpha and Beta shops, Alpha branches Main and Annex, platform admin, owners, a Main-only front-desk user and one user with memberships in both shops. Choose safe fake customer/device data. Track domain, SMS sender, provider credentials, transactional email, pilot users and real devices as launch inputs.

**Prove** Fixture inventory covers success, branch denial, tenant denial and shop switching. Only fixture secrets are used locally. The inventory is in [Staging fixtures](fixtures.md); real launch inputs are in [External inputs](external-inputs.md).

### F00-06 Freeze verification and release ownership

**Build** Assign where version pins, test commands, approval, rollback ownership and pilot feedback will be recorded. Choose initial reporting artifacts for browser tests, bandwidth and recovery.

**Prove** The handoff lists the next task and names which external inputs can block staging or launch.

**Gate** Local prerequisites or concrete blockers are recorded. Version baseline and fixture matrix are ready.

## Phase 01 Application skeleton and CI

**Needs** Phase 00.

**Read** [Runtime and code boundaries](technical-design.md#2-runtime-and-code-boundaries).

### F01-01 Scaffold Laravel safely

**Build** Generate the official Laravel skeleton into a temporary directory first. Review its tree, then merge app files into the existing repository. Preserve starter docs, Git and ignore rules. Use a minimal Laravel app without a second frontend stack.

**Prove** Clean Git diff shows the application scaffold alongside the original project docs. The Laravel CLI runs.

### F01-02 Configure repeatable environments

**Build** Add safe example environment variables for PostgreSQL, app URL, database queues, local mail and private file storage. Pin PHP and Node baseline and check both lockfiles. Document application key generation and local setup.

**Prove** A clean checkout can install from lockfiles and bootstrap using example values and local-only credentials.

### F01-03 Set up PostgreSQL migration and runtime connections

**Build** Create separate local setup steps for database owner/migrator and runtime login. Make runtime connection the application's default. Grant only required schema and sequence access. Make CI build the same two roles.

**Prove** Runtime can read/write a permitted test table and cannot create or alter schema. Migrator can run a clean migration.

### F01-04 Add the base web and build entry points

**Build** Set up minimal Blade landing, shared public Tailwind styles, Vite build, and `/up` liveness. Establish separate paths for future public, counter and Filament bundles.

**Prove** `npm run build` passes and the compiled landing and liveness routes load on a fresh boot.

### F01-05 Set up test runners and style checks

**Build** Establish Laravel PHPUnit and Pint checks. Add a PostgreSQL application smoke test and scripts for TypeScript strict checking when the counter starts. Document commands and expected fixtures.

**Prove** Running the tests hits PostgreSQL and detects a failed connection rather than silently switching to SQLite.

### F01-06 Add continuous integration

**Build** Add GitHub Actions for locked installs, PostgreSQL provisioning, migration, application tests, build and formatting. Cache dependencies using lockfile keys. Keep CI credentials synthetic.

**Prove** Run CI from the project branch and inspect each job. Verify a deliberately failing check in a disposable branch or local equivalent.

### F01-07 Verify a clean checkout

**Build** Follow setup on a new clone or temporary worktree. Correct any missing installation step and update the README.

**Prove** Install, migrate, build and smoke checks pass using only documented steps.

**Gate** Laravel boots, Vite builds, PostgreSQL tests run, and CI is green.

## Phase 02 Tenant and authorization foundation

**Needs** Phase 01.

**Read** [Routes and permissions](technical-design.md#3-routes-and-permissions), [Tenant context](technical-design.md#4-tenant-context-and-security-boundaries).

### F02-01 Migrate identities and tenant directory

**Build** Add the shop directory, memberships, branches and branch grants in dependency order. Add UUIDs, uniqueness, roles, active flags and shop-matching references. Establish the access directory fields used before tenant context.

**Prove** Migrations work on a fresh database. A grant or branch reference belonging to another shop is rejected by PostgreSQL.

### F02-02 Add transaction-scoped tenant context

**Build** Implement a single tenant transaction entry point. Parameterize transaction-local setting of shop ID and keep all queries on the same connection. Scope Laravel request state and clear it in a finally block.

**Prove** Reuse one database connection across two shops, an exception and an unscoped read. Verify neither prior shop survives.

### F02-03 Apply and test PostgreSQL RLS

**Build** Add forced RLS policies to branch and other available tenant relations. Check missing context, alternate shop and cross-tenant inserts or updates. Use a runtime role without ownership or bypass privileges.

**Prove** Direct SQL from the runtime role sees zero rows with no context and cannot read or write another shop even without an Eloquent filter.

### F02-04 Resolve shop, branch and permission

**Build** Implement directory lookup by authenticated user plus requested slug. Check branch inside the shop context. Add owner and front-desk policies with explicit branch predicates. Keep platform access separate.

**Prove** Owner accesses both Alpha branches. Main-only staff is denied Annex and Beta. Platform admin alone is denied repair access.

### F02-05 Integrate authentication

**Build** Use Laravel/Fortify session sign-in, logout, rate limiting, session regeneration and secure cookies. Add a guarded CLI bootstrap for the first platform administrator with no seeded production password. Disable open staff registration. Add password reset using configured transactional mail. Keep approved return paths same-origin.

**Prove** Invalid sign-in is throttled, session rotates after login, and logout invalidates protected routes. Mail uses a fake locally. An unauthorized direct redirect is rejected.

### F02-06 Add scope and permission fixtures

**Build** Create reusable fixture helpers for both shops, branches, disabled membership, disabled branch and a multi-shop user. Apply the same fixtures to HTTP and database isolation tests.

**Prove** Fixture creation works with explicit context. Tests never depend on execution order or prior tenant state.

### F02-07 Add baseline audit and redaction

**Build** Add safe audit storage for privileged actions and request IDs. Configure exception/log formatting to avoid raw secrets and personal data. Keep audit writes within the business action when available.

**Prove** A synthetic forbidden action and successful administrative change produce useful diagnostics without raw phone numbers, tokens or complaint text.

**Gate** Restricted SQL, scoped HTTP and session tests pass.

## Phase 03 Shop onboarding and owner settings

**Needs** Phase 02.

**Read** [Routes and permissions](technical-design.md#3-routes-and-permissions), [Data model](technical-design.md#5-data-model-and-constraints).

### F03-01 Install and isolate Filament panels

**Build** Add the resolved Filament version using documented installation. Create platform and shop panels with distinct routes and access checks. Share Laravel auth. Keep the counter bundle separate.

**Prove** A platform admin can open platform settings. A shop owner can open only authorized shop panels. Direct wrong-panel URLs are denied.

### F03-02 Provision a shop atomically

**Build** Implement a platform action creating the directory row, initial settings, first branch and default status labels. Validate the slug and bind every tenant write to the new shop context. Add platform-only suspend and reactivate actions that retain all shop data. Audit provisioning and activation changes.

**Prove** Alpha and Beta can be provisioned independently. Duplicate slug and forced rollback leave no partial shop. A suspended shop rejects new staff actions and becomes accessible after reactivation.

### F03-03 Create and redeem owner invitations

**Build** Generate a high-entropy token, store its digest and expiry, and present a copy-once invitation URL to the authorized operator. Implement GET preview and POST redemption. Bind redemption to the target email and existing user identity where applicable.

**Prove** Valid token works once. Expired, wrong identity, revoked and concurrent second redemption fail safely. GET alone leaves the token usable.

### F03-04 Manage staff and branch grants

**Build** Let the owner invite front-desk staff, grant authorized branches, and deactivate memberships or individual grants. Prevent removing the last active owner in normal actions.

**Prove** Staff can open Main after granting it and lose access immediately after revocation. Crafted cross-shop grants fail.

### F03-05 Manage branch lifecycle

**Build** Let owners create, rename and deactivate branches. Keep inactive branch records for history and stop new operational writes. Reject deactivation of the only active branch unless the shop is suspended by platform flow.

**Prove** Disabled branch cannot be selected or written by a stale request. Historical relations remain present.

### F03-06 Add branding and sanitized logos

**Build** Edit name, safe color and logo. Validate, decode, re-encode and size-cap logos. Store private original temporarily and publish only the derivative after successful storage. Increment configuration revision.

**Prove** Valid PNG/JPEG/WebP yields a scoped derivative. SVG, oversized, disguised and corrupt images fail. Storage failure leaves existing branding unchanged.

### F03-07 Add workflow label and SMS preferences

**Build** Expose shop-specific staff/public labels and collection SMS toggle. Keep stable status keys and transitions. Audit settings edits and bump the settings revision.

**Prove** Alpha label changes do not affect Beta. Escape user input and verify a stored script string renders as text.

### F03-08 Verify independent onboarding

**Build** Walk platform provisioning and owner setup for Alpha and Beta. Configure two Alpha branches, different branding and a restricted staff account.

**Prove** Save screenshots or test evidence for both shops. Try direct URLs to the other shop and confirm denial.

**Gate** Two shops can be provisioned and branded separately, with correct ownership and branch access.

## Phase 04 Repair domain

**Needs** Phase 03.

**Read** [Data model](technical-design.md#5-data-model-and-constraints), [Repair workflow](technical-design.md#6-repair-workflow-and-tracking).

### F04-01 Migrate customers and devices

**Build** Add tenant-scoped tables, keys and indexes. Normalize contact numbers with the selected validated phone library. Keep phone nullable and non-unique. Enforce device ownership.

**Prove** Two customers can share a phone. Cross-shop customer-device linkage and invalid contact format are rejected.

### F04-02 Migrate repairs and status events

**Build** Add repairs, branch display numbers, version, status event history and safe indexes. Seed the stable status dictionary for existing fixture shops.

**Prove** Duplicate branch reference and duplicate repair event version are rejected. A repair cannot point to another shop's status, branch or device.

### F04-03 Implement intake validation and customer/device selection

**Build** Support explicit new customer or permitted existing selection. Validate bounded fields, device ownership, lock state and SMS preference. Set phone requirements from the actual intake recipient.

**Prove** A valid intake, no-phone intake, invalid opt-in, wrong customer/device combination and oversized input produce defined outcomes.

### F04-04 Create repair intake action

**Build** Within a tenant transaction and branch lock, allocate display reference, create or reuse authorized records, insert repair version 1 and Received event, and write audit. Add extension points as concrete writes when tracking, receipts and outbox arrive in later phases.

**Prove** Concurrent jobs get distinct references. A failed write rolls back repair, event and newly created customer/device records.

### F04-05 Implement status transitions and version checks

**Build** Define the canonical transition graph by stable key. Check current version under lock, increment once, snapshot the public label, and write audit and event together.

**Prove** Table-driven tests cover every allowed transition, invalid pair, terminal state, same status and stale version.

### F04-06 Add restricted operational lookup

**Build** Implement authorized repair/customer search with branch constraints, limited columns and capped results. Permit existing customer or device selection only when the current actor has access.

**Prove** Owner can find own-tenant data, restricted staff cannot search another branch, and lookup with an ambiguous phone leaves selection explicit.

### F04-07 Verify atomicity and historical labels

**Build** Add rollback and concurrency feature tests. Change a status label after an event and verify old public event text remains the same.

**Prove** Repair version, current status, audit and history stay consistent under concurrent and failed updates.

**Gate** A test-driven server-side intake and transition cycle works, and all cross-scope repair paths are denied.

## Phase 05 Counter HTTP API and replay

**Needs** Phase 04.

**Read** [Counter API contract](technical-design.md#7-counter-api-contract).

### F05-01 Register session-backed JSON routes

**Build** Add the versioned counter route group behind web auth and CSRF. Enforce JSON media types, same-origin requests, body limits, request IDs and private no-store responses.

**Prove** Anonymous, expired, cross-site and malformed requests fail with documented JSON. Valid same-origin requests reach authorized controllers.

### F05-02 Add session and scope discovery

**Build** Return own identity, current session CSRF token, and authorized active shops/branches. Keep the response private and preserve deterministic branch selection in the client contract.

**Prove** Main-only user sees Main. Multi-shop user sees both memberships. Platform privilege alone adds no shop access.

### F05-03 Implement immutable operation receipts

**Build** Add the receipt table, unique scope, canonical command digest and deterministic success projection. Within the transaction, resolve exact replay before checking today's mutable repair version.

**Prove** Equivalent property ordering produces the same digest. A changed payload, actor or branch with a reused ID is rejected and the original receipt stays intact.

### F05-04 Wire intake commands

**Build** Validate the intake envelope, route to the shared intake action, record the receipt and commit atomically. Return the specified small response.

**Prove** Replay a successful intake with the same operation ID. Only one repair, status event, and receipt exist. Test a failed transaction followed by a corrected operation.

### F05-05 Wire versioned status commands

**Build** Validate expected version and stable status key. Return the agreed conflict envelope and check live scope before returning any details.

**Prove** Concurrent updates with the same expected version produce one accepted change and one conflict. Exact replay of the successful command returns its original receipt.

### F05-06 Add consistent bootstrap and scoped deltas

**Build** Add per-branch cursor, transactional change index and a consistent bootstrap snapshot. Implement capped pages, removal events, configuration revision, scope checks and expired cursor reset.

**Prove** Writes during bootstrap appear once through bootstrap plus deltas. Concurrent branch writes do not produce cursor gaps. A 51-item test spans pages, and an old cursor yields RESET_REQUIRED.

### F05-07 Add job detail, lookup and config routes

**Build** Return small authorized projections and bounded search. Keep job version and known settings revision synchronized. Make query logging omit customer search text.

**Prove** Direct URL guessing is denied across branches and shops. Response snapshots contain only expected fields.

### F05-08 Exercise the HTTP contract

**Build** Run actual authenticated requests through middleware. Simulate server commit followed by a lost response and repeat the original request. Add response-size fixture measurements and error codes.

**Prove** Retry returns the same receipt with no duplicate write. No private data appears in scope-safe errors.

**Gate** Contract tests cover success, auth, validation, conflict, repeated requests, pagination and scope denial.

## Phase 06 Branded public repair tracking

**Needs** Phase 05.

**Read** [Repair workflow and tracking](technical-design.md#6-repair-workflow-and-tracking).

### F06-01 Add token storage and issuance

**Build** Generate the cryptographic token at intake. Store only its digest and encrypted recoverable form. Make token issuance part of the same transaction as repair, event, receipt and change. Backfill only internal staging fixtures if needed.

**Prove** Token is URL-safe and resolves by digest. Failed intake leaves no token. Plaintext appears only in allowed link-generation responses.

### F06-02 Serve the branded shop entry

**Build** Render the shop name, safe brand color, logo, and minimal tracking guidance. Use same-origin styles and a logo size cap.

**Prove** Alpha and Beta present different brands. An inactive or unknown shop uses a generic not-found response.

### F06-03 Render the public timeline

**Build** Resolve shop and token, project only public fields, and render current status and chronological history with UTC machine-readable timestamps and local display time. Add refresh and lightweight focus behavior.

**Prove** A status change appears on refresh. An opened link works without a customer account and with JavaScript disabled.

### F06-04 Enable authorized link sharing

**Build** Add the staff tracking-link endpoint. Generate URLs from trusted configured origin and store no bearer link in the browser's local queue.

**Prove** An authorized actor gets a correct link. The wrong shop/branch, unsigned request and spoofed host fail safely.

### F06-05 Rotate and revoke links

**Build** Add owner-only audited rotation and revocation. Ensure each repair has only one current link and keep public errors generic.

**Prove** After rotation the old link fails and the new link works. A concurrent rotation cannot leave two active tokens.

### F06-06 Add public privacy protections

**Build** Apply no-store, no-referrer, no-index, bounded throttles and log scrubbing. Use plain text labels and no third-party tracking or assets.

**Prove** Compare unknown, revoked and wrong-shop tokens. Inspect response bodies, headers, asset requests and staging-style logs for leakage.

### F06-07 Verify customer and counter handoff

**Build** Create a repair in a staff session and open its link in a clean guest browser. Test phone viewport and multiple status changes.

**Prove** The guest sees the right shop and status, with no private data.

**Gate** Public tracking works across two tenants and satisfies the token, rate-limit and privacy tests.

## Phase 07 Online counter interface

**Needs** Phase 06.

**Read** [Counter screens and states](technical-design.md#8-counter-ui-and-offline-persistence).

### F07-01 Set up the TypeScript counter entry

**Build** Add a dedicated Vite entry, strict TypeScript, native view modules and a shared counter CSS bundle. Establish unit and Playwright test scripts. Keep Filament and its dependencies out of the bundle.

**Prove** Type check, unit runner and production build run from a clean checkout. The counter route serves the generic shell.

### F07-02 Build scoped startup and selection

**Build** Handle unauthenticated, loading, no membership, shop/branch selection, bootstrap failure and authorized startup. Show the active scope in a persistent header.

**Prove** Multi-shop switching works without carrying data from the previous scope. Signing out returns to login flow.

### F07-03 Build the repair queue

**Build** Show compact cards or rows, status filter, local-ready search affordance, empty states, and New intake action. Link each job to a detail view.

**Prove** At 360 px, read and filter a mixed job list using touch and keyboard. Empty filtered and empty branch views have different copy.

### F07-04 Build the intake form

**Build** Add labeled customer, device, fault and SMS sections. Support authorized existing customer/device or new entry. Show inline errors, focus the first invalid field, and prevent double submission.

**Prove** An authorized online intake produces one repair. A phone-less customer can save with SMS disabled. Test oversized and missing inputs.

### F07-05 Build job detail and status changes

**Build** Show reference, current status, latest event and allowed transitions. Use the current version from the server. Render conflict and unauthorized states without hiding the operator's intent.

**Prove** A permitted transition appears on the public timeline. A conflicting or forbidden transition is clearly explained.

### F07-06 Build copy/share and operational feedback

**Build** Show the link action after the server confirms a repair. Use native copy/share where available with a plain-text fallback. Keep the token in transient state.

**Prove** Copy the URL in a real browser and verify the link from a new guest session. Declined clipboard permission still allows a usable URL.

### F07-07 Verify basic mobile and keyboard flows

**Build** Add browser scenarios for sign in, select scope, intake, status update, tracking, branch denial and logout. Verify focus order, live feedback and long labels at 360 px.

**Prove** All routes and interactions work from the compiled build with synthetic fixtures.

**Gate** Online counter and tracking operate end to end before local persistence is introduced.

## Phase 08 Offline data and sync

**Needs** Phase 07.

**Read** [API contract](technical-design.md#7-counter-api-contract), [Offline persistence](technical-design.md#8-counter-ui-and-offline-persistence).

### F08-01 Establish versioned IndexedDB storage

**Build** Add typed metadata, scoped summaries, drafts, commands, receipts and cursors. Open one user/shop/branch namespace at a time. Implement a first migration and quota/error reporting.

**Prove** Separate profiles, identities and branches do not show each other's data in the UI. A storage error keeps the entered form available for recovery.

### F08-02 Persist bootstrap and offline lease

**Build** Save working set and watermark atomically with lease and readiness metadata. Apply the 24-hour expiry and observed clock floor. Limit local summaries. Keep pre-cache readiness separate until Phase 10.

**Prove** Valid lease opens authorized local data. Missing bootstrap or expired lease prevents new offline writes and retains queued work.

### F08-03 Save drafts and intake locally

**Build** Generate repair and operation UUIDs. Store draft or immutable intake command and optimistic view in one transaction. Display pending state and local reference.

**Prove** With API unavailable, create a repair and reload the storage layer. The saved job and command survive and show no confirmed tracking link.

### F08-04 Queue status updates with dependencies

**Build** Use the same durable path for online and offline commands once local storage is ready. Predict expected version from accepted base and predecessor commands. Chain a new repair's status to its intake.

**Prove** Queue intake plus two valid status changes. The runner cannot send a status ahead of intake. A blocked predecessor blocks only dependent commands.

### F08-05 Implement a single-writer sync runner

**Build** Use an exclusive browser lock with an expiring IndexedDB lease fallback. Persist send state, claim fencing, deterministic retry times and backoff. Trigger on startup, online/focus and manual retry.

**Prove** Two tabs and a stale lease cannot corrupt a queue. Network flapping and lost response replay the same operation ID. Independent jobs continue.

### F08-06 Reconcile receipts and deltas

**Build** Save acknowledgements, server references, versions and branch cursor transactionally. Pull pages until caught up. Handle RESET_REQUIRED by refreshing authorized summaries while retaining drafts and queued operations.

**Prove** A crash before cursor save reprocesses safely. An older response cannot overwrite a newer accepted version. Scope reset keeps pending records.

### F08-07 Resolve validation and version conflicts

**Build** Present server value and local intent. Offer use server state or a permitted replacement with a new operation ID. Preserve the original attempts and recompute dependents after explicit resolution.

**Prove** Two devices changing a job create one conflict, no silent overwrite, and a clear path to finish. Fix a rejected intake without mutating its old operation.

### F08-08 Handle expiry, logout and revocation

**Build** Pause after 401, 419 or scope denial. Renew by reauth as the same staff user and verify current membership. Clear synced data and lock pending records when switching identity. Add explicit recovery and discard confirmation.

**Prove** Another user cannot inspect or replay the prior user's pending work through the app. Revoked branch writes are denied after reconnection. Reauth resumes legitimate queued work.

### F08-09 Verify offline state transitions

**Build** Simulate API unavailable, interrupted responses, repeated replay, storage quota, and refresh with retained data. Measure queue response and verify app behavior if Background Sync is unavailable.

**Prove** Tests cover pending, sending, synced, auth-paused, invalid, and conflict states.

**Gate** Offline data and safe automatic foreground sync pass. Full offline navigation and installability are verified in Phase 10.

## Phase 09 SMS delivery

**Needs** Phase 08. Provider account setup can begin in Phase 00.

**Read** [SMS design](technical-design.md#10-sms-outbox-and-delivery).

### F09-01 Add outbox and due work schema

**Build** Add scoped delivery records, minimal work index, unique event key, state fields and lease timestamps. Restrict work discovery to internal dispatch. Protect recipient and payload storage.

**Prove** Restricted runtime role cannot read other shops' delivery details. Duplicate repair/event keys fail and due work rolls back with the outbox.

### F09-02 Insert notification intent from repair actions

**Build** Write intake and first Ready for Collection intents in the repair transaction when consent and shop settings permit. Use a deterministic event key and record suppression reason where useful. Add an audited way for an owner to turn off future SMS for a repair.

**Prove** Offline replay and a second transition to Ready yield one event per type. Rollback produces zero sends. Turning off SMS suppresses unsent messages.

### F09-03 Define templates and provider contract

**Build** Add deterministic templates and the typed SMS adapter, including acceptance, provider message ID and error classification. Add a test-only fake. Keep phone normalization and provider-specific formatting separate.

**Prove** Template includes the correct shop and link, with no private repair content. Tests distinguish accepted, known failure and ambiguous outcomes.

### F09-04 Add scheduled discovery and worker claiming

**Build** Schedule sweep of due work and after-commit dispatch if useful. Claim eligible work with a short transaction and lease. Establish explicit tenant context inside the job. Run provider I/O outside locks.

**Prove** Duplicate queue jobs, concurrent workers and a restart result in one active claim. Lost after-commit dispatch is recovered by the sweep.

### F09-05 Implement retries and ambiguous recovery

**Build** Map state transitions, backoff, attempt cap and consent recheck. Treat possible acceptance or abandoned send as ambiguous. Provide sanitized operator visibility and controlled reconciliation.

**Prove** A clear temporary reject retries, a permanent reject stops, and a lost response never triggers blind resend. The repair remains valid through SMS failure.

### F09-06 Implement and verify the provider adapter

**Build** Use Hubtel Business SMS as the first candidate. Read the current account docs and verify approved sender, actual endpoint, credentials, status response and limits. Implement HTTP timeouts and fixtures from verified shapes. Use a different provider only after recording the reason and proving equivalent staging behavior.

**Prove** Mocked transport tests cover success, throttling, auth failure, invalid number and uncertain response. No credentials or personal data appear in logs.

### F09-07 Reconcile delivery and expose safe status

**Build** Poll the provider for known IDs or accept verified callbacks if supported. Apply monotonic delivery transitions and sanitize admin error summaries.

**Prove** Duplicate and delayed provider statuses do not regress a delivered message. Unauthenticated callbacks are rejected if enabled.

### F09-08 Run a real staging delivery check

**Build** Use an authorized non-production environment and verify credentials, approved sender and opted-in test handset. If final staging is needed, record this as pending and run it before F12-08. Create a repair from the counter, receive and open the intake link, then drive the job to Ready for Collection. Record observed sender, delivery state and template segmentation.

**Prove** Both expected messages and the branded timeline are confirmed on the authorized handset. Record external blockers precisely if this cannot run.

**Gate** Automated outbox checks and one real end-to-end provider test pass before launch.

## Phase 10 Installable PWA and low-bandwidth updates

**Needs** Phase 08 and current compiled counter build.

**Read** [Cache and release protocol](technical-design.md#9-pwa-cache-and-release-protocol).

### F10-01 Define manifest and install metadata

**Build** Set start URL, scope, standalone mode, colors and correctly sized normal/maskable icons. Add install guidance that works when the browser supplies no install prompt.

**Prove** Android and iOS installation or add-to-home-screen entry opens the counter scope and shows expected branding.

### F10-02 Generate a release descriptor at build time

**Build** Generate release ID, shell URL, core asset URLs, sizes, digests and API compatibility from compiled files. Reject missing files, disallowed URLs and accidental admin assets.

**Prove** Two production builds list changed hashes correctly. The artifact includes every core dependency required for offline navigation.

### F10-03 Implement worker scope and static caching

**Build** Register the same-origin worker under the counter path. Use an explicit shell and immutable asset allowlist. Pass through API, guest tracking, auth and admin traffic. Add retry behavior for an incomplete cache.

**Prove** DevTools or an automated cache inspection finds only allowed public assets. Staff JSON and token pages never enter Cache Storage.

### F10-04 Gate the first offline-ready state

**Build** Stage and verify the initial core release and keep readiness separate from authentication and branch bootstrap. Show progress, retry and storage-limit feedback.

**Prove** A dropped first setup remains recoverable. After a full setup, close the app, disconnect and reopen into the correct branch with a valid lease.

### F10-05 Add lightweight release discovery

**Build** Check conditional release metadata on startup and foreground with the defined cooldown. Prompt once for the newer release, support dismiss, and keep the current pointer stable when a worker script changes.

**Prove** Warm start uses no unchanged asset body bytes. A new release triggers a prompt without replacing the active application before acceptance.

### F10-06 Stage and activate an accepted update

**Build** Persist drafts, pause new claims, fetch only missing assets, verify all files, and switch the active release pointer. Reload through the worker. On failure retain the old build and resume safe work.

**Prove** Accept an update with one unsynced job and an open draft. Reload into the new app and sync the job once. A failed download keeps the old app usable.

### F10-07 Handle multi-tab updates and local migrations

**Build** Coordinate tabs, require acknowledgement before switch, retain old assets until safe, and migrate IndexedDB forward without dropping queued operations. Record the compatible previous release or the exact rollback limitation.

**Prove** Busy or unresponsive tab defers update. A reopened old tab cannot corrupt the queue or delete assets still in use.

### F10-08 Measure the bandwidth budget

**Build** Record cold first setup, warm start, one intake, one status update, guest refresh, conditional version check and accepted upgrade. Measure encoded application bodies separately from headers, TLS and initial branch data.

**Prove** Report initial core assets against 200 KB, unchanged warm assets against zero, and normal text action bodies against 10 KB. Fix or document a specific budget exception before launch.

### F10-09 Validate connectivity recovery on devices

**Build** Test supported mobile browsers and install modes. If using Background Sync, treat it as an enhancement with the same auth and queue rules. Test all browsers using foreground recovery.

**Prove** Device without Background Sync still sends pending jobs when opened on working internet. Cache eviction returns to connected setup without showing a false offline-ready state.

**Gate** Installed offline navigation, update consent, no data loss during upgrade, and measured bandwidth all pass.

## Phase 11 Product hardening

**Needs** Phases 09 and 10.

**Read** [Security boundaries](technical-design.md#4-tenant-context-and-security-boundaries), [Launch checks](testing.md).

### F11-01 Run a complete authorization matrix

**Build** Test anonymous, platform-only, owner, front desk, disabled membership, wrong branch and wrong shop for every resource, command, admin action and token path. Include multi-shop users and direct IDs.

**Prove** All denied attempts produce no data or side effect. SQL tests run as the actual restricted role.

### F11-02 Review privacy and logging

**Build** Exercise production-like access logs, exception handling, queued jobs, analytics, provider callbacks, and request tracing with seeded synthetic identifiers. Verify redaction of search and token paths.

**Prove** The report names where each sensitive field is stored and confirms it does not leak into caches, logs or external requests.

### F11-03 Test races and transaction failures

**Build** Stress duplicate operation IDs, concurrent intake numbers, updates on the same repair, cross-tenant connection reuse, worker claim, rotation and a forced rollback.

**Prove** Each invariant holds and the database state remains consistent when processes retry or fail.

### F11-04 Test device and data failure paths

**Build** Simulate tab close, full storage, cache eviction, expired lease, revoked access, invalid local schema and queue blocked by conflict. Verify safe storage recovery and explicit discard UX.

**Prove** User sees an actionable state. Unsynced data is preserved when storage still exists and the app explains irrecoverable browser data loss.

### F11-05 Verify accessibility and small screens

**Build** Test keyboard-only workflow, a screen reader smoke check, focus recovery, 360 px viewport, 200% zoom, long statuses and display names, contrast, and loading/offline feedback.

**Prove** Main workflows remain usable. Status or error meaning survives without color and touch targets remain practical.

### F11-06 Verify data and queue performance

**Build** Generate a synthetic active branch and exercise 30 concurrent staff sessions with representative reads and writes. Measure list, command and delta latency, branch lock contention, and worker throughput. Tune indexes and asset budget from measurements.

**Prove** Record workload, hardware, connection settings and observed results. Identify bottlenecks and fix any that block the pilot.

### F11-07 Test deployment compatibility

**Build** Run an old compiled client against the candidate backend. Queue an old-version operation before deploy and replay it after deploy. Exercise app update failure, worker rollback and index migration.

**Prove** Old pending commands reach a valid outcome without silent discard. Current and previous release assets load as designed.

### F11-08 Close the regression gate

**Build** Run PHP, TypeScript, unit, browser, build, formatting and isolation checks. Capture physical device results and unresolved risks.

**Prove** Each launch acceptance item has test or manual evidence. An unrun check stays visible as an open gate.

**Gate** Launch-blocking defects are resolved and test evidence is reproducible.

## Phase 12 Staging and production preparation

**Needs** Phase 11.

**Read** [Production and recovery gates](technical-design.md#11-production-and-recovery-gates).

### F12-01 Select and record the deployment target

**Build** Choose hosting with supported PHP, PostgreSQL roles, TLS, workers, scheduler, object storage and backups. Document expected operating cost, retention, restore method and owners. Require owner approval for paid provisioning.

**Prove** The chosen setup supports required database permissions, persistent workers and restoration. Record unavailable capabilities before deploying.

### F12-02 Configure staging

**Build** Deploy synthetic tenants, least-privileged roles, separate secrets, production-style proxy and route-template logging. Configure staging mail, approved SMS test recipient and logo storage.

**Prove** Liveness and internal readiness pass. Staging cannot access real production recipients or database.

### F12-03 Automate repeatable deployment

**Build** Build from lockfiles, run verified migrations separately, upload immutable assets first, publish the release descriptor last, and restart workers. Document rollback and migration compatibility.

**Prove** Redeploy the same commit from a clean build. Smoke tests pass and clients still using the previous release continue safely.

### F12-04 Verify worker, scheduler and monitoring

**Build** Observe scheduler heartbeat, queue lag, oldest pending and ambiguous SMS, auth failures, server errors, storage and backup age. Configure a test alert to reach the responsible operator.

**Prove** Stop and restart a staging worker, confirm alert and recovery, and prove due work resumes.

### F12-05 Create and restore backups

**Build** Back up PostgreSQL, logo objects and the protected encryption key through separate access controls. Restore in isolation with outbound SMS disabled and reconcile uncertain messages. Document recovery steps, data-loss window and time taken.

**Prove** Restore under the four-hour target on the chosen setup and confirm repair count, tenant boundaries, public links, queued state and logo references.

### F12-06 Rehearse recovery and incident handling

**Build** Rehearse lost browser device, leaked tracking link, provider outage, release rollback and compromised staff account. Document who acts and which state is preserved.

**Prove** Disable the affected account or rotate its link and verify the staged recovery path. Capture exact recovery commands without secrets.

### F12-07 Approve operational inputs

**Build** Confirm live domain, sender ID, SMS and mail readiness, allowed recipients, staff accounts, shop device rules, contact retention, consent copy and production access ownership.

**Prove** Record which inputs are approved and which would block a real deployment.

### F12-08 Sign off staging

**Build** Complete F09-08 if it is pending. Walk a connected and disconnected repair with production-like deployment and real test handset. Run the full launch checklist and record an owner review.

**Prove** Both tenant and branch boundaries hold while repairs, alerts and recovery are functional.

**Gate** Staging deployment, alert, restore and external service checks have evidence.

## Phase 13 Live pilot

**Needs** Phase 12, confirmed owner authorization for production activation, and actual pilot devices.

**Read** [Project brief](../PROJECT_BRIEF.md#pilot-recommendation).

### F13-01 Prepare production and handoff checklist

**Build** Confirm app URL, TLS, secrets, mail, SMS, backups, monitoring and rollback owner. Configure one active branch and a small set of staff.

**Prove** Signed-in owner and front desk see the intended branch and branding. Platform operator sees only authorized administration.

### F13-02 Prepare staff devices and training

**Build** Install and initialize the counter PWA on approved devices. Train on intake, pending state, conflict review, customer tracking link, update prompt and manual continuity procedure.

**Prove** A staff member can explain whether a job is local or synced and can recover from a simple connectivity loss.

### F13-03 Conduct a live acceptance walkthrough

**Build** With authorized test data and recipients, perform sign-in, intake, SMS, guest tracking, status progression, an offline save, reconnection and collection-ready message.

**Prove** One repair, expected SMS messages and correct public history are observed. Review the queue and audit for duplicates.

### F13-04 Check first-shift behavior

**Build** Observe the first operating shift. Track intake duration, pending queue age, errors, SMS delivery and staff questions without recording customer payloads.

**Prove** Each reported issue has a reproducible description and an owner. A failed launch gate triggers the documented fallback.

### F13-05 Decide whether to add a technician login

Owner decision (2026-11-17, ADR-100): implement an optional limited branch-granted technician role, reference lookup/status and device labels now. This advances the implementation decision; real pilot staffing/hardware evidence and the Phase 13 gate remain open.

**Build** Review whether front-desk handoffs delay status updates. Record whether the next pilot should include one limited technician role or keep the original staffing.

**Prove** Decision cites observed jobs or feedback and defines what success would look like.

### F13-06 Review pilot readiness and scope

**Build** Get the shop owner's review of intake, tracking, offline behavior and SMS. Collect follow-up requests and classify them as launch defects or deferred work.

**Prove** Owner has a working repair workflow and a clear escalation route.

**Gate** One live branch completes the pilot workflow and critical issues are resolved.

## Phase 14 Release checkpoint

**Needs** Phase 13.

**Read** [Future Optimization](future-optimization.md).

### F14-01 Confirm final regression evidence

**Build** Run or collect the full applicable suites and review the recorded device, bandwidth, provider, restore and pilot results.

**Prove** Each Phase 00–13 gate links to evidence. The launch commit matches the tested release.

### F14-02 Publish the reproducible release record

**Build** Record commit, release ID, schema version, API version, environment and rollback instructions. Tag the verified release using the repository release process after authorization.

**Prove** Another developer can identify exactly what code and asset set are live and reproduce the deployment without secrets.

### F14-03 Finalize handoff and operation notes

**Build** Update setup, tests, deployment, support, incident recovery and ownership references. Record remaining work and the next decision.

**Prove** A fresh implementation session can locate the latest verified release and next task without chat history.

### F14-04 Prioritize improvements from the pilot

**Build** Triage issue evidence. Rank repair-blocking defects before added features. Choose whether printed access or WhatsApp gives the pilot shop greater immediate value.

**Prove** The backlog has a priority, owner and acceptance outcome for each selected item.

**Gate** Release, verification and next work are traceable.

## Post-launch Phase 15 Printed job slip and customer access

**Needs** A stable pilot and owner approval for the printed access design. Keep it in [Future Optimization](future-optimization.md) until selected.

- **F15-01 Confirm print journey.** Observe the no-phone customer handoff. Choose A4 or 80 mm first based on actual shop hardware. Verify the slip can be read and the URL typed manually.
- **F15-02 Design a scoped claim code.** Keep the guest URL distinct from a high-entropy, hashed, expiring, revocable one-time sign-in or repair claim code. Require a typed proof and rate-limit guesses. Test rotation, repeated redemption, wrong shop and expiry.
- **F15-03 Add a staff print action.** Print shop name, repair reference, readable address, QR and claim instructions. Use an authorized repair route. Keep permanent passwords and sensitive device notes off the slip. Verify layout on the real printer.
- **F15-04 Build customer claim.** Exchange a valid code for a scoped authenticated session or the approved customer account flow. Preserve a public guest timeline. Test shared-browser logout, session expiry and a customer with no working phone.
- **F15-05 Rehearse recovery.** Reissue a lost slip, revoke the prior code and test a borrowed device from entry to status. Launch only after scope and privacy review.

## Post-launch Phase 16 WhatsApp integration

**Needs** Stable SMS outbox, approved WhatsApp Business configuration and owner selection. Keep it in [Future Optimization](future-optimization.md) until selected.

- **F16-01 Verify provider account and consent.** Confirm the approved sender, templates, webhook support, cost and shop-level routing against current official documentation. Record user preference per channel.
- **F16-02 Extend outbox channel selection.** Decide one preferred channel and explicit fallback for clearly failed sends. Preserve event identity and prevent SMS and WhatsApp from both sending unintentionally.
- **F16-03 Add the WhatsApp adapter.** Implement approved templates and secure delivery receipts. Use the same retry and ambiguity model where the provider supports it.
- **F16-04 Verify staging and limited rollout.** Exercise one test handset, templates, opt-out and duplicate callbacks. Roll out to one shop and measure delivery before expansion.
- **F16-05 Revisit two-way messaging.** Plan ticket threading, staff access and transcript retention only after outbound delivery is stable.

Booking, quotation approvals, payments, inventory, warranty, reporting, self-service onboarding and billing each need a separate scoped design after pilot evidence. Preserve current tenant, repair, contact and notification boundaries when adding them.

## Post-launch Phase 17 Device catalog and repair knowledge base

**Needs** Phase 13 stable pilot, owner-supplied device list/photos, and written permission for any third-party images. This is an owner-approved scope change; it does not block Phase 12/13 launch gates.

**Read** [Device catalog and repair knowledge base](device-catalog.md), [ADR-090](decisions.md#adr-090---optional-curated-device-catalog-and-private-repair-knowledge-base), and [Launch boundaries](launch-boundaries.md).

### F17-01 Add the catalog foundation

**Build** Add global catalog entry/image tables, a nullable `devices.catalog_device_id`, models, and a frozen-v1 compatibility test. Keep free-text device snapshots authoritative.

**Prove** Existing intake and queued v1 commands are unchanged; a device keeps its text snapshot when the catalog entry is edited, retired, or deleted.

### F17-02 Build media and platform curation

**Build** Add a validated image processor, private originals/public derivatives, attribution/license/takedown metadata, and platform-admin catalog/image resources.

**Prove** Only approved images publish; board photos stay private; takedown removes files and writes an audit event.

### F17-03 Import and expose the catalog

**Build** Add a versioned local JSON/CSV import (draft-only, no remote fetch), validation, and a read-only counter catalog endpoint.

**Prove** Import is idempotent and rejects invalid/unsafe rows; published-only search is bounded and private.

### F17-04 Add the counter picker

**Build** Add optional search/select above the existing intake fields, with image preview, free-text fallback, and an additive IndexedDB v3 catalog cache.

**Prove** 360 px/keyboard/offline behavior works; v2 queued commands survive; the catalog key is omitted unless selected.

### F17-05 Add the repair knowledge base

**Build** Add global KB articles, common faults, part numbers, and private board media. Publish only reviewed content; keep customer data out.

**Prove** Authorized staff can read the KB; board media is private/no-store; public tracking and the PWA cache contain no KB data.

### F17-06 Add shop-private KB (conditional)

**Build** If approved, add separate shop-scoped KB tables with forced RLS and owner-only editing. Do not use one nullable-`shop_id` table.

**Prove** Cross-shop reads/writes are denied as the runtime role; global KB content remains read-only.

### F17-07 Seed the pilot dataset

**Build** Curate the 20–50 models the pilot shop actually sees. Use own photos, verified facts, and written permissions; record provenance and licenses.

**Prove** Every published entry has a source/verification record and every third-party image has a license/attribution.

2026-11-16 progress (ADR-096): a versioned representative 12-phone/8-laptop text starter is available and reviewed in the isolated owner preview. Photos are optional and remain independently licensed. The pilot's actual top-model list and any photo ingestion/sign-off remain open; do not call this the complete pilot dataset. See [source assessment](catalog-sources.md).

### F17-08 Close the catalog gate

**Build** Run regression, bandwidth, accessibility, offline, and image/takedown checks. Record accepted limits and remaining data gaps.

**Prove** The catalog is optional, does not regress launch behavior, and has no unlicensed content.

2026-11-16 F17-07 owner brand-focus follow-up: 1,103 source-linked entries are reviewed in the isolated preview, including 1,092 Samsung/Infinix/TECNO/itel/iPhone identifier entries. Online search/pagination reaches the full catalog; a latest-page cache supports offline filtering. Source limitations/classification checks and remaining full-spec/photo/pilot coverage are recorded in database/catalog/phone-focus/README.md and ADR-097.

## Owner-requested workflow amendment — 2026-11-16

ADR-098 extends completed F07-04/F07-05 and F08 draft behavior: five-step intake with retained values/step, separate existing-job check versus new repair for a returning customer, bounded staff status history, normal-view scrolling fixes, and optional agreed online PIN/pattern/password with encrypted repair-specific storage, explicit reveal/removal, collection/expiry cleanup and no offline/public credentials. The owner explicitly clarified status/history tracking only. Source baseline/launch boundaries were amended rather than silently ignoring the original passcode exclusion. See reports/browser/2026-11-16-guided-intake-and-return-visits.md for verification and physical-device/production limits; no original phase/launch gate is closed solely by this amendment.

## Owner-requested technician handoff amendment — 2026-11-17

ADR-100 advances limited technician implementation from F13-05 and adds staff device labels, a handwritten branch/reference fallback, direct Device-step catalog search and an optional model-code snapshot. Thermal 58/80 mm, small 50 × 30 mm and A4 layouts use authenticated native browser printing. Technician grants enforce repair lookup/status and explicit existing-unlock reveal, without intake/customer contacts/tracking sharing/unlock edits/admin access. This does not implement Phase 15 customer claim codes, accounts or customer printed bearer links. See [Technician handoff](technician-handoff.md) for operation and release details; physical printer/handset and existing production gates remain.
## Owner-requested mobile adaptation amendment — 2026-11-18

ADR-101 corrects F10-01's narrow installed navigation scope while retaining counter-only worker/cache control. It compacts sign-in, preserves install identity, adds a safe direct counter return, shared install metadata and mobile access to existing account/owner tools. It also improves 360px/tablet/landscape controls, safe areas, queue density and zoom wrapping without changing pending-command storage. Chrome/WebKit and isolated desktop-installed navigation checks supplement the existing gates; they do not close physical Android install/update/keyboard or production acceptance. See the latest browser report and handoff.

## Owner-requested install presentation amendment — 2026-11-21

ADR-103 extends F10-01 presentation: the owner requested a top install action and redesign. Home, staff sign-in and counter headers share device-specific installation guidance, with explicit-click native prompting and standalone hiding. The manifest identity/worker boundaries and production/physical-device gates remain unchanged; see [browser evidence](../reports/browser/2026-11-21-install-header-and-guide.md). This does not implement the Phase 18 proposal below.

## Proposed post-launch Phase 18 Quotes, payments, collection and message assistance

**Status** Planning only, requested 2026-11-21. The owner confirmed pickup plus unpaid balances, and manual cash/Mobile Money recording first. ADR-104 adds a preview slice of F18-02, F18-03 and F18-05. This slice uses accepted quote balances and manually recorded payments. Final billing, full collection policy, refunds, AI and live provider verification remain open. See [the full plan](quotes-payments-and-collection-plan.md) and [ADR-102](decisions.md#adr-102---plan-quotes-payments-collection-and-message-assistance).

**Needs** Owner-reviewed financial/contact policies, explicit implementation scope, existing tenant/offline/privacy guarantees and independent production acceptance. Use a branch pilot flag; review opening balances for existing jobs rather than inventing historical money.

| Task | Proposed build | Prove |
| --- | --- | --- |
| F18-01 | Financial policy, authority/invariants, additive data/API/upgrade design | Money examples, role/RLS matrix, current-v1 replay and pending-command migration strategy |
| F18-02 | Versioned quotes, protected customer review/response, manual approval fallback and fixed quote messages | Exact-revision acceptance; rejected increase not billed; no approval by GET; contact/link scope isolation |
| F18-03 | Manual cash/MoMo ledger, deposits, final bills/credits, receipts and owner-controlled corrections/refunds | Idempotency/races; unconfirmed MoMo excluded; overpayment/refund math; lost-response recovery |
| F18-04 | Pickup/debt views, explicit handover and owner credit-release exception | All generic/legacy collection paths guarded; debts survive collection; unlock cleanup remains atomic |
| F18-05 | Server-backed finance reports, aging and daily cash/MoMo reconciliation | Full authorized ledger totals, date basis, late sync, corrections and collected debts |
| F18-06 | Optional AI message polish with fixed facts, review, budgets and fallback | No financial decisions/auto-send; meaning/privacy/placeholder/error/encoding evaluation |
| F18-07 | Branch rollout, regression, recovery, mobile/accessibility and real operations gate | Pending data survives upgrades; 360px and keyboard flows; physical receipt/no-printer/SMS and operator evidence |

F18-02 through F18-05 form the financial core; jointly verify them before full branch rollout. AI may stay disabled. Online checkout, full offline financial handover and accounting remain later decisions. Detailed states, tradeoffs, formulas and acceptance cases are in the linked plan; do not substitute the old active-queue summary for a financial source of truth.

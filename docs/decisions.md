# Decisions

Record important architecture, dependency, data-flow, platform, and security decisions here.

## ADR-001 - Project memory files

### Decision

Use `AGENTS.md`, `CLAUDE.md`, `PROJECT_BRIEF.md`, `docs/`, and `logs/` as persistent project memory.

### Context

AI assistants and chat sessions may change over time. The repository needs enough context for a new session to continue safely.

### Alternatives considered

- Keep context only in chat.
- Keep a single short README.

### Why this was selected

Repository-local memory is inspectable, versionable, and available to every assistant and developer.

### Revisit when

Revisit if the project adopts a different documented knowledge-management workflow.

## ADR-002 PostgreSQL for multiple shops

MySQL remains workable and was the original specification's choice for familiar hosting. PostgreSQL is the recommended launch baseline now that separate shops must share one deployment. Its row-level security gives the database a way to reject cross-shop queries when an application filter is missed. This requires explicit policies, safe tenant context, and tests with the restricted runtime role. Laravel still controls branch and role permissions. Revisit only if a real hosting or operational constraint outweighs that isolation layer.

## ADR-003 Laravel with separate counter and admin surfaces

Laravel is the PHP framework. Its routing, sessions, validation, authorization, migrations, and queues fit a repair workflow with shared rules. Blade is Laravel's HTML template engine. Use it with Tailwind CSS for lightweight public pages. Filament is a Laravel admin toolkit with tables and forms. It accelerates settings screens and relies on server round trips for interactive actions. Keep the offline counter on a small TypeScript PWA shell with IndexedDB and JSON endpoints. A larger client framework can be reconsidered if the counter UI becomes complex enough to justify it.

## ADR-004 Day-one SMS and tracking

Use a public tracking token for a restricted timeline and SMS on confirmed intake. Send a second SMS on Ready for Collection by default, subject to shop configuration and customer preference. Use a provider adapter and a durable outbox so SMS failure has its own recovery path. The provider and sender setup are pending. See [Future Optimization](future-optimization.md) for WhatsApp and printed tracking access.

## ADR-005 Pilot

| Approach | Advantage | Tradeoff |
|---|---|---|
| One live branch with front desk and owner | Small training and support load. Easy to observe intake and sync during real shifts. | Front desk relays technician updates. Cross-branch coordination needs a separate staged test. |
| One live branch with a limited technician login | Technicians update jobs closer to the bench and front desk does less re-entry. | Adds another role, device, and offline conflict path to validate. |
| Multiple live branches at launch | Tests cross-branch reporting and varying network conditions sooner. | More staff training and support while the basic workflow is still being proven. |

Recommend one live branch with front desk and owner. Validate two branches and two shops in staging. Introduce one limited technician login if delayed handoffs affect tracking. Provision new shops through a platform administrator for the pilot and let the owner configure branding. Decide on self-service shop signup after pilot feedback.

## ADR-006 Detailed implementation baseline

Use the [technical design](technical-design.md) for launch contracts and the [phased implementation plan](phased-implementation-plan.md) for task order and checks. The design specifies pilot defaults for the 24-hour offline lease, bounded branch working set, 200 KB core asset and 10 KB typical action budgets, and user-approved release activation. These values require measured verification. Hubtel is the first SMS candidate and remains conditional on an approved sender and a real test send. Hosting selection and production credentials are launch inputs.

## ADR-007 Pinned toolchain baseline

### Decision

Pin the Phase 00 toolchain to PHP 8.4.27, Composer 2.11.2, Laravel framework 13.40.0 with the 13.11.0 skeleton, Filament 5.11.2, Node.js 24.22.2 with npm 11.19.1, PostgreSQL 18.6, Vite 8.3.7, `laravel-vite-plugin` 3.2.1, Tailwind CSS 4.3.5, and `@tailwindcss/vite` 4.3.5. Exact framework and npm patches will be enforced through the committed lockfiles at F01-02.

Patch update 2026-11-10: F01-01 generated the official skeleton and resolved Laravel framework v13.42.0 instead of v13.40.0. This is a same-minor patch update; the scaffold lockfile and Composer install completed successfully. See the patch update log in [Toolchain baseline](toolchain.md#patch-update-log).

Use Ubuntu 26.04 as the canonical local verification host and Ubuntu 24.04 GitHub Actions for CI, with the setup actions installing the exact pins. Document the Windows 11 installation path for the owner, but do not treat it as verified until the owner runs the same checks on a Windows host.

The exact matrix, sources, installation commands, and unresolved runtime checks are recorded in [Toolchain baseline](toolchain.md).

### Context

F00-02 required a supported version matrix before any application scaffold or tool installation. The technical design names PHP 8.4, Laravel 13, Filament 5, Node 24 LTS, and PostgreSQL 18. F00-01 found that the actual agent host is Ubuntu 26.04.1 LTS with none of those runtimes installed. Its default repositories offer PHP 8.5 and Node 22, and no Windows host is available. The plan also requires an installation method for Windows and CI Linux.

### Alternatives considered

- Use the Ubuntu defaults: PHP 8.5 and Node 22. This is the least installation work, but Node 22 is not the documented Node 24 baseline and PHP 8.5 would change the design without evidence.
- Move to PHP 8.5 and Node 26, the newer supported releases. Both are viable and have longer support windows, but they change the documented launch baseline and require design and compatibility re-verification.
- Use Laravel Herd for Windows. Herd provides PHP, Composer, Node/nvm, and PostgreSQL 18 through Herd Pro, but it has no Linux version and its bundled patch versions may lag the exact pins. It cannot provide the local verification evidence for this host.
- Install PHP 8.4 from source. This avoids a third-party package repository but adds compile tooling, build time, and upgrade burden. The signed Sury repository provides the exact 8.4.27 package for Ubuntu `resolute`.
- Use Docker or Laravel Sail for the whole toolchain. This isolates versions but adds a container dependency that is not installed and still requires a host Composer/npm workflow for the scaffold. CI still uses an explicit PostgreSQL service.

### Why this was selected

Every selected pin is within the documented support range: Laravel 13 supports PHP 8.3–8.5, Filament 5 supports PHP 8.2+ with Laravel 13 and Tailwind 4.1+, Vite 8 supports Node 20.19+/22.12+, and Laravel supports PostgreSQL 10+. The exact pins give reproducible local and CI behavior while preserving the launch baseline. Sury provides the missing PHP 8.4 package for this host, and the official Node tarball with checksum verification avoids a floating distribution package.

### Revisit when

- F00-03 cannot install the exact pins or the platform check fails.
- PHP 8.4 leaves active support on 2026-12-31, Node 24 reaches end of life on 2028-04-30, Laravel 13 security support ends on 2028-03-17, or PostgreSQL 18 reaches end of life on 2030-11-14.
- A security release requires a newer patch or minor and the lockfile cannot be updated safely.
- The owner confirms that Windows is the only local development target, or Herd begins providing the exact pinned patches.
- GitHub Actions, Sury, or the selected PostgreSQL image stops supporting the pinned operating systems or versions.

## ADR-008 Local PostgreSQL on the host

### Decision

Use the Ubuntu 26.04 `postgresql-18` packages as the disposable local development database. Cluster `18/main` listens on `127.0.0.1:5432`. F00-03 creates the synthetic database `repair_smart_local` with the temporary owner role `repair_smart_local`; F01-03 replaces that with separate migration and runtime roles and least-privilege grants.

Local credentials live in `/home/ubuntu/.config/repair-smart/local-db.env` with mode `600`, outside the repository. No production credentials are stored in the repository or used locally.

### Context

The design requires PostgreSQL in local development, CI, and staging so row-level security and concurrency behavior are exercised consistently. Docker and Podman are not installed on the current host. F00-03 needs a reachable, disposable database with a PHP PDO connection and a documented start/stop procedure.

### Alternatives considered

- Run PostgreSQL in Docker or Laravel Sail. This isolates versions and is close to a container-based CI setup, but Docker is not installed, adds another runtime layer, and still needs host-side application tooling.
- Use a shared remote PostgreSQL instance. This avoids local service management but is not disposable, introduces network and credential exposure, and risks mixing development data.
- Use SQLite for local development. This is lighter but cannot exercise PostgreSQL row-level security, role separation, or production concurrency behavior. It conflicts with the design.

### Why this was selected

Ubuntu 26.04 provides PostgreSQL 18.6, the exact major and current minor selected in F00-02. The host service is the least invasive option, has no container dependency, and can be stopped and recreated without touching production. The temporary single owner role is enough for F00-03 connection proof; F01-03 owns the production-shaped role split.

### Revisit when

- Docker is approved and available and the team wants one container definition shared across local development and CI.
- Local testing needs multiple PostgreSQL versions, extensions, or a disposable database per worktree.
- The host service becomes unavailable or the environment moves to a platform without local package installation.
- F01-03 needs a different role or connection shape than the local cluster can provide.

## ADR-009 Launch boundary and pilot defaults

### Decision

Use [Launch boundaries](launch-boundaries.md) as the consolidated record of day-one scope, the fixed status graph, the two launch SMS events, the 24-hour offline lease, the initial data and bandwidth budgets, and the one-branch pilot.

Build on these pilot defaults:

- Collection messaging is enabled by default, with a per-shop owner toggle and an audited opt-out for an existing repair.
- The live pilot uses one ProFix Tech branch with an owner and front-desk access. The branch identity, participants, and devices still need owner confirmation.
- Two shops and two branches are mandatory in staging.
- Owners can change status labels but not the transition graph at launch.
- The 200 KB initial shell, zero unchanged warm asset bytes, and 10 KB typical-text-action budgets are engineering defaults.

Policy, commercial, and operational inputs that cannot be derived from the repository are tracked in the owner-input table. Build work continues on the documented defaults; each input must be resolved before its dependent production gate.

### Context

F00-04 required the brief, technical design, and phased plan to agree on launch versus later work. They largely agreed, but the technical design did not state the default collection-SMS setting, and the brief calls the one-branch pilot a recommendation while the design stated it as the pilot. The project also needs a single place to distinguish engineering defaults from owner policy choices so implementation does not stall on every open input.

### Alternatives considered

- Block all build work until every owner, provider, retention, and hosting input is resolved. This would turn known pilot defaults into unnecessary dependencies and delay the Phase 00 gate.
- Treat the brief's recommendations and the design's pilot statements as final owner approvals. This would overstate approval for the pilot branch, participants, consent wording, retention, and SMS default.
- Expand launch scope to cover technician workflows, printed slips, WhatsApp, or customer accounts. This increases the pilot surface without evidence that the core counter workflow needs it.

### Why this was selected

The reconciled boundary preserves the brief's launch scope, turns the technical design's pilot values into explicit defaults, and keeps unresolved policy choices visible without blocking implementation. Engineering defaults remain testable and changeable with evidence; owner decisions remain clearly owned.

### Revisit when

- The owner changes the pilot branch, participants, devices, or one-branch decision.
- The collection-SMS default, provider, approved sender, or consent wording changes.
- Retention, deletion, backup, incident ownership, or device-management policy is approved.
- A budget or limit changes and needs an acceptance test.
- A deferred feature is proposed for launch; update the boundary and this decision before implementation.

## ADR-010 Verification and release ownership

### Decision

Use [Verification and release ownership](verification-and-release.md) as the frozen record for version-pin locations, the test-command registry, release approval, rollback ownership, and evidence rules.

Use this evidence chain:

- Version pins: `docs/toolchain.md` plus committed `composer.lock` and `package-lock.json`.
- Phase evidence: `logs/progress.md`, with failures in `logs/errors.md`.
- Browser, bandwidth, and recovery reports: `reports/browser/`, `reports/bandwidth/`, and `reports/recovery/`.
- Pilot feedback: `logs/pilot-feedback.md`.
- External inputs: `docs/external-inputs.md`.

The project owner approves production activation and any destructive recovery. The implementation owner prepares evidence and fixes. The platform operator executes deployment and recovery. Roles may overlap during the pilot but remain explicit.

### Context

F00-06 needs to freeze how evidence is produced and reviewed before implementation starts. Without a canonical command and evidence path, later agents may rely on chat history, unrun checks, or ad hoc logs. The launch also needs clear approval and rollback ownership before production data or real SMS recipients are involved.

### Alternatives considered

- Keep commands and evidence only in chat or CI logs. This is fast but not reproducible after a session ends and makes unrun checks easy to miss.
- Put everything in `docs/testing.md`. This keeps one file but mixes stable acceptance criteria with changing commands, ownership, and report indexes.
- Commit every raw trace and screenshot. This gives complete evidence but bloats the repository and risks including tokens or customer data.
- Delay ownership until staging. This avoids decisions now but leaves rollback and approval gaps during the first implementation phases.

### Why this was selected

The selected structure separates stable acceptance criteria from changing commands and evidence, keeps detailed artifacts small and reviewable, and makes unrun checks visible. It also assigns production approval and rollback responsibility before there is any production data to lose.

### Revisit when

- The team adds a named release manager, platform operator, or on-call rotation.
- Hosting, CI, browser-test, or evidence-storage tooling changes.
- The repository needs a different report retention or access model.
- A phase gate cannot produce evidence in the frozen format and needs a documented exception.

## ADR-011 Repeatable local environment baseline

### Decision

Use PostgreSQL for the application's default local connection, with database-backed sessions, cache, and queue. Use the log mail driver and the private local filesystem disk for local development. Keep `.env` out of Git and populate its password from the local secret file.

Pin the application baseline with:

- `composer.json`: `php: ^8.4` and `config.platform.php: 8.4.27`.
- `.nvmrc`: Node `24.22.2`.
- `package.json`: `packageManager: npm@11.19.1` and major-version `engines` guards.
- `composer.lock` and `package-lock.json` for the exact dependency set.

### Context

F01-02 must make a clean checkout boot reproducibly with local-only credentials. The Laravel skeleton defaulted to SQLite, but the design requires PostgreSQL behavior, row-level security, and database queues at pilot scale. The local host has PostgreSQL 18.6 and no Redis or external mail service. The existing local database role is a temporary F00-03 owner; F01-03 will split migration and runtime roles.

### Alternatives considered

- Keep SQLite for local development and tests. This is the smallest setup, but it would not exercise PostgreSQL roles, row-level security, or production-like concurrency.
- Use file cache and sync queue locally, with PostgreSQL only for data. This avoids cache/jobs tables but hides database queue behavior and worker recovery until staging.
- Add Redis for cache and queues. This matches a larger deployment option but adds a service the current pilot does not need.
- Commit a populated `.env` for convenience. This would leak local credentials and make environment changes harder to review.
- Pin Node with an exact `engines` value instead of `.nvmrc` plus a range. Exact engines make patch upgrades noisy; `.nvmrc` gives the reproducible local choice while the range permits compatible security patches.

### Why this was selected

The selected baseline gives local behavior close to staging and production without adding services. It keeps secrets outside the repository, makes the PHP and Node versions explicit, and lets lockfiles control the exact package set. Database-backed queue, cache, and session tables are created by the application migrations in F01-03.

### Revisit when

- Local development moves to containers or a shared service definition.
- Redis or another queue/cache backend becomes necessary for performance or operational parity.
- The pilot needs a real local mail catcher instead of the log driver.
- The owner or team adopts a different secret-management or environment-source workflow.
- PHP or Node baseline changes require a coordinated composer/npm update.

## ADR-012 Separate PostgreSQL migrator and runtime roles

### Decision

Use two PostgreSQL roles for local development and the same shape in CI:

- `repair_smart_migrator` owns the database and `public` schema, runs migrations, and can create or alter schema. It has no `SUPERUSER`, `CREATEDB`, `CREATEROLE`, or `BYPASSRLS`.
- `repair_smart_runtime` is the application default. It can connect, use `public`, read/write tables, and use sequences, but has no schema `CREATE` privilege and does not own the database, schema, or tables.

The application default connection is `pgsql` with runtime credentials. Migrations use the separate `pgsql_migration` connection and shell-only `DB_MIGRATION_*` credentials. `database/setup/roles.sql` and `database/setup/runtime-grants.sql` are applied through the setup scripts in local development and later CI.

The runtime role may read the `migrations` table but cannot insert, update, or delete its rows.

### Context

The technical design requires separate migration and runtime credentials. F00-03 had used one temporary owner login to prove connectivity. F01-03 needs the production-shaped privilege boundary before migrations, tenant context, and row-level security are introduced. The application must not run with a role that can create schema, and CI must create the same two roles so isolated tests exercise the real restriction.

### Alternatives considered

- Use one application role that owns the database. This is simpler but lets the runtime create or alter schema and undermines the row-security boundary.
- Run the application as the database owner and use a separate role only for tests. This would not prove the production shape during normal local work.
- Use a superuser for migrations. This is unnecessary and weakens the local/CI parity.
- Use an external migration service or manual SQL only. This adds a dependency without improving the role boundary.

### Why this was selected

The split enforces least privilege with one disposable database, keeps migration credentials out of the runtime `.env`, and gives CI the same role shape that staging and production will use. Default privileges let future migrator-created tables inherit runtime DML/sequence access without repeated manual grants, while the migrator remains the only role that can change schema.

### Revisit when

- Row-level security or tenant roles require a different ownership or grant shape.
- CI or hosting does not permit a separate migration role.
- Runtime needs temporary tables, extensions, or functions that require additional privileges.
- A managed database service changes database/schema ownership semantics.
- The runtime role must be further restricted to specific tables rather than all pilot tables.

## ADR-013 Isolated PostgreSQL test database

### Decision

Run automated Laravel tests against a dedicated PostgreSQL database, `repair_smart_test`, using the same migrator/runtime role split as local development.

- `repair_smart_migrator` owns the test schema and runs migrations.
- `repair_smart_runtime` is the test application role.
- `tests/TestCase.php` forces `DB_CONNECTION=pgsql`, the test host/port, and `DB_DATABASE=repair_smart_test` before the application boots.
- `phpunit.xml` also defaults to the PostgreSQL test database, but the PHP bootstrap guard prevents an exported local `DB_DATABASE` from redirecting tests.
- `tests/Feature/PostgresConnectionTest.php` asserts the driver, database name, a query, and PostgreSQL 18.6.
- `scripts/setup-test-database.sh` creates/refreshes the test database, applies the roles, migrates, and grants runtime access.

### Context

F01-05 must prove tests hit PostgreSQL and fail when the connection is unavailable. The Laravel skeleton defaulted to SQLite in memory, which would hide PostgreSQL role, transaction, and future row-security behavior. Reusing the local development database would risk destructive test runs against developer data.

### Alternatives considered

- Keep SQLite in-memory for speed. This is fast but cannot prove PostgreSQL behavior or the runtime/migrator boundary.
- Reuse `repair_smart_local` for tests. This avoids another database but risks deleting local records and makes failures less isolated.
- Run tests as the migrator. This would hide runtime privilege errors and weaken the future RLS tests.
- Create a fresh database per test worker. This is useful later for parallel tests but adds setup cost now.

### Why this was selected

The dedicated database gives real PostgreSQL behavior, keeps test data separate from local development, and exercises the same roles that staging and CI will use. The PHP bootstrap guard prevents a common shell-environment mistake, and the explicit smoke test makes a silent SQLite fallback fail immediately.

### Revisit when

- Test parallelism needs one database per worker or schema.
- CI uses a disposable PostgreSQL service and changes the connection setup.
- Row-level security tests need a different role/context shape.
- The test suite needs a migration strategy other than the setup script.
- A hosted test database replaces the local cluster.

## ADR-014 - Defer GitHub Actions execution for the Phase 01 gate

### Decision

Close the Phase 01 gate with local clean-checkout evidence while GitHub Actions job execution is deferred at the owner's request. The workflow, pins, and local CI-equivalent checks remain in the repository and must be run and inspected before staging or launch.

Specifically:

- F01-07 is complete based on a clean worktree at `0299abd` that installs, migrates, builds, tests, formats, and serves the application using only documented steps.
- F01-06 remains implemented but not executed. It is tracked as a launch gate, not a Phase 02 blocker.
- The CI workflow is not represented as green, and no CI evidence is claimed.
- When billing/Actions is restored, run `.github/workflows/ci.yml` from `main`, inspect the PHP and frontend jobs and the `public-build` artifact, and verify a deliberately failing check.

### Context

The Phase 01 gate in the phased plan requires CI to be green. Every GitHub Actions run, including bare probe workflows, ends in `startup_failure` with zero jobs because of a GitHub account billing issue. The owner directed the implementation to continue and to skip CI for now. Blocking all application work on an external billing resolution would stop Phase 02 without improving local correctness, and the same commands have passing local equivalents.

### Alternatives considered

- Stop all work until billing is resolved. This preserves the literal gate but blocks unrelated implementation on an external account issue.
- Remove the CI workflow and the gate. This loses the ready implementation and hides the remaining release risk.
- Replace GitHub Actions with a self-hosted runner now. This adds infrastructure and credential scope before the pilot hosting decision.
- Mark CI as passed based on local runs. This would misrepresent the evidence.
- Defer only the failing-check probe. This leaves the clean-checkout and job inspection gaps equally unproven.

### Why this was selected

The owner explicitly accepted the deferral. Local evidence independently proves the dependency, database, build, test, formatting, and boot paths required for Phase 02. Keeping the workflow committed and the gate open for staging preserves the release check without pretending CI ran. Recording the exception keeps the decision visible to future agents instead of silently lowering the gate.

### Revisit when

- GitHub Actions billing or account availability is restored.
- Staging or production hosting is selected, which may replace GitHub Actions.
- A self-hosted or alternative CI runner is adopted.
- Any Phase 02 work depends on behavior that only CI can verify.
- The owner changes the release gate or the acceptable evidence.

## ADR-015 - UUID tenant keys with shop-matching composite references

### Decision

Use application-generated UUIDv7 values for shops, branches, shop memberships, and membership branch grants. Laravel's `HasUuids` generates them. Framework user IDs keep the Laravel bigint key.

Every tenant-owned reference carries `shop_id`, and child references use composite foreign keys that include it:

- `shop_memberships` is unique on `(shop_id, user_id)` and exposes `(shop_id, id)`.
- `branches` exposes `(shop_id, id)`.
- `membership_branch_grants` references `shop_memberships (shop_id, id)` and `branches (shop_id, id)` through two foreign keys that both use its own `shop_id`.

Active branch names are unique per shop using a partial unique index on `(shop_id, lower(name)) WHERE active`. Inactive branch names remain available for history and do not block a later active branch with the same name.

Users receive `is_platform_admin` and `enabled` flags. The platform flag is deliberately excluded from mass assignment; privileged bootstrap code must set it explicitly.

### Context

F02-01 establishes the directory used before tenant context exists. Later phases add repairs, status events, tracking access, audit records, and branch-scoped grants. The database must reject a cross-shop branch or membership link even if application validation is bypassed, and public or offline clients must not receive guessable sequence identifiers.

### Alternatives considered

- Use bigint primary keys for all business records. This is simpler and compact but exposes sequential identifiers and makes cross-device UUIDs harder to reconcile.
- Use UUIDs but enforce shop matching only in application code. This is easier to compose but lets a bug or direct SQL create cross-shop grants.
- Add a separate `shop_id` only on grants and check it with a trigger. This duplicates the same rule in procedural code and is easier to miss.
- Make branch names unique across all branches including inactive ones. This preserves a simple unique constraint but prevents reusing a name after a branch is retired.
- Use case-sensitive branch name uniqueness. This would allow two active branches that differ only by case, which is confusing to staff.

### Why this was selected

UUIDv7 keeps identifiers non-sequential while remaining index-friendly. The composite foreign keys make shop matching a database invariant, not a convention. The partial branch-name index matches the staff-visible rule while retaining inactive history. Keeping the platform flag out of fillable attributes reduces the chance of privilege escalation through request mass assignment.

### Revisit when

- Row-level security or table partitioning requires a different key or reference shape.
- Branch names need an immutable slug separate from the display name.
- Offline synchronization needs a different client identifier format.
- The platform administrator flag becomes a richer role model rather than a single flag.
- A database migration requires dropping and recreating the composite keys at scale.

## ADR-016 - Single transaction-scoped tenant context entry point

### Decision

Use `App\Tenancy\TenantContext::run(string $shopId, Closure $callback)` as the only entry point for tenant-owned database work.

- The class is registered as a scoped container binding, so long-lived workers and request runtimes receive a fresh instance and flush it between jobs or requests.
- `run()` opens a Laravel database transaction on the default connection and sets `app.shop_id` with a parameterized transaction-local `set_config('app.shop_id', ?, true)` call before invoking the callback.
- The callback receives the active `TenantContext`; tenant code must keep using the default connection.
- Same-shop re-entry reuses the active context. A nested call for a different shop throws `LogicException`.
- The request-level shop ID is cleared in a `finally` path. If an outer transaction is still open after the inner transaction or savepoint finishes, the database setting is cleared there too.
- `shopId()`, `hasShop()`, and `requireShopId()` expose the active context. No connection-wide `SET` is used.

### Context

F02-02 needs a reusable boundary before RLS policies are added. Users can belong to more than one shop, queue jobs reuse worker processes, and tests wrap each case in an outer transaction. A request or job must never inherit a previous shop from connection state, and a nested operation must not silently move work to another shop.

### Alternatives considered

- Set the shop in middleware only. This misses queue jobs, console commands, and nested service calls.
- Use a session-wide `SET app.shop_id`. This leaks across requests and jobs on pooled or long-lived connections.
- Put the shop ID in every query manually. This relies on every caller and cannot become a row-security boundary.
- Store the tenant only in a singleton without a database setting. This prepares no path for RLS and leaves raw SQL unscoped.
- Set the context with a PostgreSQL session variable outside a transaction. This cannot be made transaction-local and is unsafe on reused connections.
- Allow nested calls to switch shops. This makes it possible to commit writes for two tenants in one transaction and defeats the cleanup guarantee.

### Why this was selected

The entry point centralizes the PostgreSQL setting, keeps all queries on one connection, and has a single cleanup path. It works for HTTP requests, queued jobs, console work, and tests that already hold a transaction. Rejecting nested shop switching makes the tenant boundary explicit before RLS is introduced. The scoped container binding adds a second layer of isolation for long-lived workers.

### Revisit when

- RLS policies need additional per-tenant settings such as a staff identity or branch.
- Queue jobs need a different transaction or retry boundary.
- Tenant work must span multiple database connections or an external transaction manager.
- Laravel Octane or a queue runtime changes scoped-instance flushing behavior.
- Nested same-shop calls need independent savepoints rather than context reuse.

## ADR-017 - Forced branch RLS with pre-context directory exemption

### Decision

Enable and force row-level security on `branches` with one policy for all commands:

```sql
shop_id = nullif(current_setting('app.shop_id', true), '')::uuid
```

The policy uses the same expression in `USING` and `WITH CHECK`. It applies to `PUBLIC`, so it covers the runtime role and the non-superuser table owner. The policy does not hardcode the local or CI runtime role name.

The narrow pre-context directory tables (`shops`, `shop_memberships`, `membership_branch_grants`) remain without RLS for now. Access to them must use explicit predicates against the authenticated user, requested shop slug, active flags, and branch grants. `branches` is the first tenant-owned relation protected because it is the only one at this phase that holds shop operational data.

### Context

F02-03 must prove the runtime role cannot read or write another shop's branch even without an Eloquent filter. Branch resolution happens before tenant context during access lookup, so forcing RLS on every directory table now would make F02-04 unable to resolve a membership without a second privileged query. The runtime role is not the table owner and has no `BYPASSRLS`, and the migration role owns the tables.

### Alternatives considered

- Apply RLS to `shops`, memberships, and grants as well. This is stricter, but the pre-context access directory would return zero rows unless the application used a privileged connection or a security-definer function.
- Create the policy only for `repair_smart_runtime`. This works locally and in CI but silently leaves a differently named production runtime role unprotected.
- Skip `FORCE` and rely on the runtime role not owning the table. This protects the current runtime but does not prove the policy remains effective if ownership changes.
- Enforce isolation only in Eloquent scopes. A missed filter or raw SQL query would cross the tenant boundary.
- Use a session-wide `SET app.shop_id`. This leaks across pooled connections and long-lived workers.

### Why this was selected

The `PUBLIC` policy avoids a role-name assumption, while `FORCE` makes the policy independent of table ownership. The `nullif` expression makes both a missing setting and an empty setting fail closed. Keeping the narrow directory tables pre-context preserves the F02-04 access-resolution path, and their explicit predicates are already part of the design. Protecting branches now establishes the RLS pattern for later repair, customer, and outbox tables.

### Revisit when

- F02-04 defines the final directory lookup and a security-definer or privileged-read boundary makes RLS safe on the directory tables.
- F02-05 adds authentication state that should be included in the policy context.
- A production runtime role differs from the local role and the policy needs an explicit role target.
- A migration must backfill branch rows; it will need tenant context or a temporary `NO FORCE` step.
- F04 or later adds repairs, customers, devices, or status events that need the same policy shape.

## ADR-018 - Directory resolution and branch-scoped policy decisions

### Decision

Use `App\Tenancy\ShopAccessResolver` for staff shop access:

- `resolve(User $user, string $shopSlug)` returns `null` unless the user is enabled, the shop is enabled, and the exact slug matches.
- `forShop(User $user, Shop $shop)` requires an enabled membership for that user and shop.
- Branches are read inside `TenantContext`, so the forced branch RLS policy applies.
- Owners receive every active branch in the shop.
- Front desk receives only active branches with an enabled branch grant. A front-desk membership with no enabled active branch grant resolves to no access.
- `membership_branch_grants.enabled` was added so a grant can be revoked without deleting its history.

Use `ShopPolicy` and `BranchPolicy` for authorization:

- `ShopPolicy::view` requires an enabled membership; `ShopPolicy::manage` requires an owner membership.
- `BranchPolicy::view` and `operate` require an active branch in the resolved access set; `manage` additionally requires the owner role.
- The platform administrator flag is never consulted for shop or branch access. Platform access remains a separate surface.

Policies are explicitly registered in `AppServiceProvider`.

### Context

F02-04 needs an access path that works before tenant context exists but does not bypass branch RLS. Staff can belong to more than one shop, owners inherit all active branches, and front-desk access must be revocable per branch. Platform administrators must not receive customer or repair access from the platform flag alone.

### Alternatives considered

- Put the directory query directly in each policy. This duplicates the user, shop, membership, grant, and active-state rules and makes branch RLS easy to bypass inconsistently.
- Resolve the shop from a request-supplied shop ID. This trusts browser state and skips the immutable slug and enabled checks.
- Give owners explicit branch grants. This adds rows that can drift from the owner role and complicates provisioning.
- Let platform admins bypass shop membership. This would expose tenant data through a support role that the design keeps separate.
- Query branches before entering tenant context. Forced RLS would return zero rows, and disabling RLS for the lookup would weaken the boundary.
- Delete grants to revoke access. This loses the audit of who had which branch and when.

### Why this was selected

The resolver centralizes the directory rules and enters tenant context only for branch reads, so the RLS policy remains effective. The two policies express role and branch predicates at the point of use. An enabled grant preserves revocation history. Keeping the platform flag out of tenant authorization prevents a support privilege from becoming an implicit data-access privilege.

### Revisit when

- F02-05 adds session authentication and needs to bind the resolved access to a request.
- F03 adds shop panels or staff administration that needs additional abilities.
- F02-06 adds reusable fixtures or a disabled-branch grant helper.
- A user needs per-branch roles beyond owner and front desk.
- The directory lookup needs a security-definer function or RLS on the directory tables.
- Route model binding needs a slug-to-shop resolution different from the service.

## ADR-019 - Fortify session authentication with disabled open registration

### Decision

Use Laravel Fortify 1.42.0 for session authentication and password reset:

- Keep the `web` session guard and the `users` Eloquent provider.
- Enable only Fortify's password-reset feature. Registration, profile updates, password updates, two-factor authentication, passkeys, and email verification remain disabled.
- Authenticate through a custom `Fortify::authenticateUsing` closure that lowercases the email, requires `users.enabled`, and verifies the password hash.
- Throttle sign-in attempts to five per minute per normalized email and IP address.
- Use Fortify's session regeneration and logout behavior; append an `EnsureUserIsEnabled` middleware to the `web` group so a disabled user's existing session is invalidated.
- Bind a custom `LoginResponse` that accepts only a relative path or the current scheme/host origin for `url.intended`, and otherwise falls back to `fortify.home`.
- Set `fortify.home` to `/account`, a temporary authenticated landing with a sign-out action. F03 replaces it with role-aware panel entry.
- Default session cookies to secure when `APP_ENV=production`, while keeping local HTTP development usable.
- Create the first platform administrator with `php artisan platform:create-admin`; refuse when a platform administrator already exists and never seed a password.

### Context

F02-05 needs a secure session authentication baseline before shop and platform panels exist. The application has no starter kit, no registration flow, and staff accounts are provisioned by invitation or operators. The platform administrator must not receive tenant data access from the platform flag. The launch scope also needs password reset through the configured transactional mailer and protection against open redirects.

### Alternatives considered

- Build authentication controllers manually. This adds repeated session, throttling, reset, and response code without a maintained package.
- Use a Laravel starter kit. This adds a full frontend and registration/profile surface that conflicts with the disabled-registration design.
- Enable Fortify registration. This would let anyone create a staff identity without a shop membership and violates the invitation model.
- Use Fortify's default login response only. `redirect()->intended()` is normally same-origin, but the custom response explicitly rejects external session values and makes the rule testable.
- Seed a platform administrator with a fixed password. This leaks a known credential and makes production setup unsafe.
- Create the first administrator through a database seeder. This runs in environments where it should not and has no interactive guard.
- Require secure cookies in every environment. Local HTTP development and tests would break; production defaults to secure and can be overridden explicitly.

### Why this was selected

Fortify provides maintained session authentication, throttling, password reset, and response contracts with a small application surface. Disabling registration and optional features matches the staff-provisioning model. The custom authentication closure enforces the `enabled` flag at the credential boundary, while the middleware handles revocation after sign-in. The guarded command keeps the first administrator bootstrap explicit and passwordless in source control.

### Revisit when

- F03 adds role-aware login destinations or platform/shop panels.
- F02-06 adds fixture sign-in helpers or tests that need a shared authentication setup.
- Staff invitations replace the CLI as the normal owner onboarding path.
- Password policy, email verification, two-factor authentication, or passkeys become launch requirements.
- A production reverse proxy changes cookie or origin detection.
- The owner chooses a different authentication package or external identity provider.

## ADR-020 - Audit events, request IDs, and redaction baseline

### Decision

Add a durable `audit_events` table and `App\Audit\AuditLogger` for privileged actions:

- Each row stores an optional shop, branch, and actor, an action key, target type and ID, changed field names, a bounded safe summary, a request ID, and the server timestamp.
- Changed fields are field names only. Action, target, and field keys are validated against a lowercase key pattern.
- The writer rejects a branch that does not belong to the supplied shop.
- The writer redacts phone/token patterns from the target ID and summary.
- Audit writes happen inside the business action transaction when one exists. The first use is the `platform:create-admin` command, which writes the user and its audit row atomically.

Add `App\Http\Middleware\AssignRequestId` to the web group:

- Accept a client `X-Request-ID` only when it matches `[A-Za-z0-9._:-]{8,64}`; otherwise generate a UUIDv7.
- Store the ID on the request and in Laravel's scoped log `Context`.
- Return the ID in the response header, including error responses.
- Add the ID to exception-report context from the request attribute, so it remains available after request Context cleanup.

Add `App\Logging\SensitiveDataRedactor` and a Monolog processor/tap:

- Redact sensitive context keys, including passwords, tokens, secrets, authorization/cookie headers, phone numbers, recipient fields, complaints, condition notes, customer/contact names, email, and address.
- Redact Ghana phone patterns, bearer tokens, `key=value` secrets, and long hexadecimal values from log messages.
- Convert exception objects in log context to a safe array with class, redacted message, code, file, line, and a trace containing only file/line/class/function/type.
- Apply the tap to the single, daily, monthly, Slack, Papertrail, stderr, syslog, and errorlog channels.

### Context

F02-07 closes the Phase 02 security baseline. Privileged actions need durable evidence, but audit and error records must not become a second copy of customer data. Request IDs make a denied action or exception traceable across the response and logs without storing the request body. The application has no platform context yet, so audit reads cannot be tenant-policy driven in this task.

### Alternatives considered

- Audit only to application logs. This is easy but not queryable, easy to lose on rotation, and mixes audit with operational noise.
- Store full before/after values. This gives rich history but copies phone numbers, complaint text, and other personal data into a long-lived table.
- Use PostgreSQL triggers for audit. This captures writes that bypass the application but makes actor, request ID, and safe summaries hard to populate and can record raw row values.
- Store audit events in a separate database or external SIEM. This is a larger operational dependency than the pilot needs.
- Use a session-wide request ID or trust any client value. This allows log injection, unbounded values, and correlation mistakes.
- Redact only by key or only by regex. Key-only misses secrets embedded in messages; regex-only misses structured complaint/name fields.
- Drop exception objects entirely from logs. This protects privacy but removes the stack needed to diagnose failures.

### Why this was selected

The audit schema records who did what and which fields changed without copying field values. The request ID is bounded, shared with logs, returned to the client, and retained for exception reports. Redaction covers both structured keys and common value patterns, while the exception summary preserves useful diagnostic shape. Applying the tap to every production-oriented channel avoids a safe default channel and an unsafe fallback.

### Revisit when

- F03 adds platform audit views and a platform context; audit reads then need explicit platform or shop scoping, and possibly RLS.
- F04 adds repair and SMS audit actions that need canonical action keys or a schema.
- Audit volume or retention needs a partition, archive, or external sink.
- Log redaction needs structured customer-name or free-text detection beyond key allowlisting.
- The client request ID needs a stricter format or an ingress-generated only policy.
- A queue worker or scheduler needs to propagate request or job correlation IDs.

## ADR-021 - Isolated Filament platform and shop panels with shared Fortify auth

### Decision

Install Filament 5.11.2 and run two panels:

- `platform` at `/platform`: platform administrators only.
- `shop` at `/shop/{tenant:slug}`: shop owners only, using the `Shop` model as the Filament tenant with `slug` as the route key.

Both panels use the existing Laravel/Fortify `web` session guard. They do not register Filament login pages; unauthenticated panel requests redirect to the shared `/login`. Filament's authenticated and tenant middleware are persistent so Livewire requests re-check access. `EnsureShopPanelAccess` repeats the owner check on tenant-aware requests and denies unauthorized tenant URLs with a 404.

`App\Models\User` implements `FilamentUser` and `HasTenants`:

- `canAccessPanel('platform')` requires `is_platform_admin`.
- `canAccessPanel('shop')` requires at least one enabled owner membership.
- `getTenants()` returns only enabled shops where the user has an enabled owner membership.
- `canAccessTenant()` uses `ShopAccessResolver` and requires an owner access object.
- Disabled users are denied.

`Shop` implements Filament's `HasName` contract for the tenant menu.

The technical-design entry `/shop/{shopSlug}/admin` redirects to the canonical Filament tenant URL `/shop/{shopSlug}` after authentication. Public tracking remains under `/s/{shopSlug}` and is unaffected.

Filament assets are published to their own ignored paths by `filament:upgrade`, which the Filament installer added to Composer's `post-autoload-dump` script. They are not imported into the public or future counter Vite entries.

### Context

F03-01 needs separate platform and shop administration surfaces before provisioning and staff management exist. The platform role must not inherit tenant data access, front-desk staff use the counter rather than shop administration, and one owner may own more than one shop. Filament's built-in panel and tenancy support gives route isolation and persistent access checks without a second identity system.

### Alternatives considered

- Keep a single `/admin` panel and hide resources by role. This makes URL isolation depend on every page and resource check and mixes platform and tenant navigation.
- Use Filament's login and password-reset pages. This creates a second authentication UI and bypasses the Fortify throttling, disabled-user middleware, and same-origin redirect behavior built in F02-05.
- Give front-desk staff the shop panel. The technical design assigns intake and status work to the counter, not owner administration.
- Use a custom hand-built admin area. This delays Phase 03 and duplicates Filament's panel, tenancy, and authorization lifecycle.
- Put the shop slug in browser-selected state instead of the URL. Filament tenancy keeps the selected shop explicit in the route and revalidates it on every request.

### Why this was selected

The two panels give the platform and tenant surfaces distinct route prefixes and explicit access contracts. Shared Fortify auth keeps one credential path and one session policy. Owner-only tenancy matches the current role model and leaves front-desk work for the counter. Filament's persistent middleware revalidates revocation on Livewire requests, while the extra shop middleware fails closed if tenancy is bypassed.

### Revisit when

- F03-02 adds platform provisioning and needs platform pages or resources.
- F03-04 adds owner staff management and branch-grant administration.
- Front-desk staff need an online administration surface instead of the counter.
- Owners need a tenant profile, tenant switching UI, or invitation management inside Filament.
- The `/shop/{slug}/admin` redirect should become the canonical URL.
- Filament assets need a different publishing or deployment step.
- Filament changes its tenancy, persistent middleware, or authentication contracts.

## ADR-022 - Atomic shop provisioning and retain-on-suspend lifecycle

### Decision

Use `App\Shops\ShopProvisioner` for platform shop creation:

- Validate a trimmed name, immutable lowercase slug, and first-branch name.
- Create the `shops` directory row, `shop_settings`, first `branches` row, and eight default `repair_statuses` in one outer database transaction.
- Run settings, branch, and status writes inside `TenantContext` for the new shop. This exercises the same forced RLS policies as later tenant work.
- Write a `shop.provisioned` audit event inside the same transaction.
- Use `App\Shops\DefaultRepairStatuses` for the fixed launch status keys, labels, and order.
- Use the platform Filament `ShopResource` at `/platform/shops` for provision, suspend, and reactivate actions. There is no platform edit or delete action.

Use `App\Shops\ShopLifecycle` for platform suspension:

- `suspend()` sets `shops.enabled = false`, retains every other row, and writes `shop.suspended`.
- `reactivate()` sets it back to true and writes `shop.reactivated`.
- Both actions are idempotent when the requested state already holds.
- Access resolution and `User::getTenants()` exclude disabled shops, so panel, account-link, and directory access fail closed until reactivation.

Enable and force RLS on `shop_settings` and `repair_statuses` with the same shop policy used for branches:

```sql
shop_id = nullif(current_setting('app.shop_id', true), '')::uuid
```

Provisioning does not create an owner membership. F03-03 creates and redeems the owner invitation, and F03-04 manages staff grants.

### Context

A shop needs a directory row, branding settings, at least one branch, and a status dictionary before an owner can use it. Creating these in separate requests can leave a partial shop if branding, status seeding, or auditing fails. Suspension must preserve historical repairs and settings, but remove live access immediately. Platform operators must not gain shop data access just because they can provision a shop.

### Alternatives considered

- Create the shop from the generic Filament resource flow, then seed settings, branch, and statuses later. This can leave partial shops and exposes a period with no usable branch or statuses.
- Seed default statuses globally instead of per shop. Owners need independent labels and activation, and the data model requires shop-scoped keys.
- Create the owner membership during provisioning. The owner identity and invitation acceptance are not known yet; F03-03 owns that binding.
- Delete or archive the shop on suspension. Deletion destroys history; suspension should be reversible while retaining all records.
- Leave `shop_settings` and `repair_statuses` outside RLS until later. They contain tenant branding and operational configuration and should fail closed like branches.
- Let platform admins read tenant settings through the platform panel. Provisioning needs only the directory; tenant configuration remains owner-scoped.

### Why this was selected

The outer transaction gives provisioning all-or-nothing semantics, while the tenant transaction proves the new shop's rows are created under the same RLS boundary used later. The audit row is part of the business commit, not a separate best-effort write. Suspension is a single reversible flag, so historical foreign keys remain intact and access checks can deny the shop consistently. Keeping owner creation separate preserves the invitation boundary.

### Revisit when

- F03-03 adds owner invitations and needs to link a redeemed owner to the provisioned shop.
- F03-05 changes branch lifecycle or the first branch can be deferred.
- F03-06 adds branding, logo processing, or status-label editing and increments settings revisions.
- Owners need custom status transitions beyond the fixed launch graph.
- Platform operators need a soft-delete, transfer, or ownership-recovery flow.
- Provisioning becomes asynchronous or needs an external sender/domain step.
- RLS policies need a platform context for audit or directory reads.

## ADR-023 - One-time shop invitations with hashed tokens and email binding

### Decision

Use `App\Invitations\InvitationIssuer` and `InvitationRedeemer` for one-time shop invitations:

- `shop_invitations` stores shop, role, normalized target email, SHA-256 token digest, 48-hour expiry, used/revoked timestamps, creator, and accepted user.
- The raw token is 32 random bytes encoded as unpadded base64url. Only the digest is stored. The copy-once URL is returned to the platform operator from the Filament `Invite owner` page.
- `GET /invite/{token}` previews the shop, role, target email, and expiry. It never marks the token used.
- `POST /invite/{token}` redeems inside a transaction with `lockForUpdate()` on the invitation row.
- Invalid, expired, used, revoked, and suspended-shop invitations return the same generic 404.
- If the target email already belongs to a user, that user must be authenticated and enabled. A `POST /invite/{token}/login` helper stores the invitation as the same-origin login destination.
- If no user exists, the invitation is the account-creation path. The redeemer supplies a name and a minimum-12-character password; the user is created enabled and email-verified, then the owner membership is created.
- The invitation is marked used and accepted in the same transaction as the membership. A second redemption fails.
- Audit events record invitation issue, redeem, and revoke with safe metadata. The raw token and email value are never written to audit summaries.
- Invitation routes set `Cache-Control: no-store, private` and `Referrer-Policy: no-referrer`, and apply IP throttles.
- `shop_invitations` is not RLS-protected because token lookup is a pre-context directory operation. Access uses the digest and explicit validity predicates.

F03-04 extends invitations with branch-grant storage for front-desk staff. This task creates owner invitations only.

### Context

F03-02 provisions a shop but deliberately does not create an owner. Open registration is disabled, so the invitation is the only owner account path. The token is a bearer credential in a URL; storing or logging the raw value would make database or log access equivalent to account takeover. A stolen or reused invitation must fail after the first acceptance.

### Alternatives considered

- Store the raw token in the database. A database read would expose every invitation.
- Use a short numeric or signed-only code. This weakens bearer entropy and reuse protection.
- Allow public registration and assign ownership later. This bypasses the invitation boundary and creates unowned accounts.
- Require every invitee to already have an account. There is no other account-creation path for first owners.
- Redeem on GET. Link scanners and prefetchers would consume invitations.
- Trust a submitted email instead of the invitation email. The invitation would no longer be bound to its target identity.
- Mark the invitation used before creating the membership. A failed membership write would burn the invitation.
- Put invitations under RLS. Token preview happens before tenant context and would return zero rows.

### Why this was selected

The digest-only design keeps the bearer token out of durable server state. The row lock and same-transaction membership/used update make redemption atomic and single-use. Email binding prevents a copied link from being redeemed by a different identity. The existing-user login helper reuses Fortify and the same-origin intended redirect. New-user creation is constrained to the invitation path, so registration stays closed. Generic 404 responses and no-store/no-referrer headers reduce probing and URL leakage.

### Revisit when

- F03-04 adds front-desk invitations and branch-grant storage.
- Owners need invitation lists, resend, or revoke controls in the shop panel.
- Invitation delivery moves from copy-once operator sharing to transactional email or SMS.
- The pilot needs a shorter expiry or one-active-invitation-per-email rule.
- Audit access needs a platform context or RLS.
- New-user invitation acceptance should sign the user in automatically instead of redirecting to login.

## ADR-024 - Owner-managed front-desk grants with last-owner protection

### Decision

Extend invitations with `shop_invitation_branches`:

- Each row carries shop, invitation, and branch IDs.
- Composite foreign keys `(shop_id, invitation_id)` and `(shop_id, branch_id)` reject cross-shop links in PostgreSQL.
- Front-desk invitations require at least one active branch; owner invitations reject branch grants.
- Issuance validates every branch inside `TenantContext` and stores the grant list with the invitation.
- Redemption re-checks that every invited branch is still active, then creates or enables `membership_branch_grants` in the same transaction that consumes the invitation.

Add `App\Shops\StaffManager`:

- `inviteFrontDesk()` issues a front-desk invitation with selected active branches.
- `syncGrants()` treats the submitted branch list as the enabled set: selected branches are enabled or created, unselected existing grants are disabled rather than deleted.
- `setMembershipEnabled()` deactivates/reactivates a membership and refuses to disable the last active owner.
- `setGrantEnabled()` toggles one grant and refuses to enable a grant whose branch is inactive.
- All writes audit safe field names (`branch_grants`, `enabled`) and never include member or customer values.

Add owner-panel staff management:

- `/shop/{tenant}/shop-memberships` lists only the current shop's memberships, with name, email, role, enabled state, and active grant count.
- `/shop/{tenant}/invite-staff` issues front-desk invitations with a branch multi-select and shows the copy-once URL.
- Owners can manage branch grants, deactivate/reactivate memberships, and see last-owner protection errors.
- The resource query is explicitly scoped to the current Filament tenant; the panel already denies front desk.
- The platform panel still issues owner invitations; the shop panel issues front-desk invitations.

### Context

Front-desk staff need branch-scoped access, owners need to manage it without platform help, and the shop must never lose its last owner. Invitation links already handle account creation; this task adds the branch-grant payload and the owner controls. Grant revocation must take effect on the next authorization check, not only after a new login.

### Alternatives considered

- Store branch IDs as free-form JSON. This cannot enforce shop-matching references and makes malformed values easier.
- Create grants only when the membership is first created. Re-inviting or changing staff would not update access.
- Delete revoked grants. This loses the history of which branch was authorized and when.
- Disable staff by deleting the membership. This removes history and complicates audit.
- Enforce last-owner only by hiding the UI action. A crafted Livewire request could still disable the owner.
- Give front desk the owner panel with narrower pages. The counter is the front-desk surface; panel isolation is simpler and safer.
- Let the platform panel manage every shop's staff. Owners should manage their own shop; platform operators should not gain routine tenant data access.

### Why this was selected

Composite keys make cross-shop grants a database invariant. The same transaction creates the grants and consumes the invitation, so a failed redemption cannot leave partial access. `StaffManager` centralizes the last-owner and active-branch rules for both the UI and future actions. Enabled/disabled grants preserve history and make revocation immediate because `ShopAccessResolver` reads only enabled grants. The owner panel stays tenant-scoped and separate from platform provisioning.

### Revisit when

- F03-05 deactivates a branch and must disable or reject its grants.
- F03-06 changes branding or status labels in the owner panel.
- F04 adds counter session/bootstrap endpoints that need the same grant checks.
- Owners need role changes, multiple owners, ownership transfer, or last-owner recovery.
- Invitations need resend, revoke, or a pending-invitation list.
- Staff need per-grant schedules or audit views.
- Grant history needs an explicit effective-date or revocation-reason column.

## ADR-025 - Owner-panel tenant transaction and branch lifecycle

### Decision

Run every authenticated shop-panel tenant request inside `TenantContext`:

- `EstablishShopTenantContext` runs after `IdentifyTenant` and `EnsureShopPanelAccess` and wraps the request in one tenant transaction.
- The middleware is persistent so Livewire requests repeat the context and owner check.
- Branches, settings, and statuses can then be queried through Filament without disabling RLS or manually opening a context for every page.
- Same-shop re-entry from services is allowed by `TenantContext`.

Add `App\Shops\BranchManager`:

- `create()` and `reactivate()` require an enabled shop.
- `rename()` requires an active branch and an enabled shop.
- `deactivate()` allows an inactive no-op and otherwise counts active branches inside tenant context. It rejects deactivating the only active branch while the shop is enabled, but allows it when the shop is platform-suspended.
- Create/rename/reactivate convert active-name uniqueness failures into validation errors.
- Deactivation retains the branch row; existing grants remain but `ShopAccessResolver` excludes inactive branches.
- All actions audit `branch.created`, `branch.renamed`, `branch.deactivated`, or `branch.reactivated` with safe field names.

Add owner branch management at `/shop/{tenant}/branches`:

- List branch name, active state, and creation time.
- Create, rename, deactivate, and reactivate actions.
- Inactive rows remain visible for history.
- The resource query is explicitly scoped to the current tenant as well as RLS-scoped by the panel transaction.

### Context

F03-05 needs branch CRUD in the owner panel. Branches have forced RLS, so a normal Filament resource query without `app.shop_id` returns zero rows. Opening a separate transaction for each query would be cumbersome and inconsistent with the tenant transaction design. Branch deactivation must not strand a live shop with no usable branch, but must retain history and immediately stop access through grants to that branch.

### Alternatives considered

- Open `TenantContext` separately in each Filament page/query. This is easy to forget and breaks Livewire requests.
- Set `app.shop_id` session-wide while the panel is open. This violates the transaction-local tenant rule and leaks across requests.
- Disable RLS for owner-panel reads. This weakens the tenant boundary and defeats F02-03.
- Delete deactivated branches. This destroys historical repair/grant relationships.
- Automatically disable grants when a branch is deactivated. This loses the record that the grant existed and complicates reactivation; access resolution already excludes inactive branches.
- Allow deactivating the last active branch in an enabled shop. Owners could accidentally make the shop unusable.
- Put branch management in the platform panel. Owners own their branch lifecycle; platform access should stay provisioning-focused.

### Why this was selected

A single panel-level tenant transaction makes RLS-protected data available to Filament consistently and reuses the established tenant boundary. `BranchManager` centralizes the active-branch and last-branch rules so UI actions and future endpoints share the same behavior. Retaining rows and grants preserves history, while resolver filtering gives immediate access loss. Auditing field names keeps diagnostics useful without storing branch or customer content.

### Revisit when

- F03-06 adds branding/logo writes to the owner panel.
- F04 adds `next_display_number` or `change_cursor` to branches and needs branch-row locking.
- F07 adds counter APIs that need their own tenant context per command.
- A Livewire page becomes long-running enough that a request-length transaction is a concern.
- Branch reactivation needs an explicit grant-reactivation flow.
- The pilot needs branch deletion, transfer, or archival retention rules.

## ADR-026 - Owner branding with sanitized logo derivatives

### Decision

Use `App\Shops\BrandingManager` for owner branding:

- Update shop name, approved brand color, and an optional logo in one tenant transaction.
- Increment `shop_settings.revision` and audit `shop.branding.updated` with field names only.
- Keep the existing logo when no replacement is uploaded.
- Delete the previous derivative after a successful commit.

Use `App\Shops\LogoProcessor` for logo ingestion:

- Accept JPEG, PNG, and WebP up to 2 MiB and 2,048 px per dimension.
- Decode the image and re-encode it, stripping metadata and any original file structure.
- Scale proportionally to at most 256 px, then reduce WebP quality and dimensions until the derivative is at most 32 KiB.
- Store the source temporarily on the private local disk and always delete it after processing.
- Write the derivative to the public disk under a content digest path and return the digest.
- Reject SVG, disguised non-images, corrupt bytes, oversized files, and oversized dimensions.
- If processing or derivative storage fails, leave the existing shop name, color, logo, revision, and public route unchanged.

Add the owner settings page at `/shop/{tenant}/settings` for name, color, and logo upload.

Serve the derivative at `/s/{shopSlug}/logo/{digest}`:

- Require an enabled shop, a matching stored digest, and an existing derivative.
- Return `image/webp`, an immutable one-year cache header, an ETag, and `X-Content-Type-Options: nosniff`.
- Return 404 for suspended shops, mismatched digests, or missing files.
- No original upload is served publicly.

### Context

F03-06 needs owner branding without allowing unsafe image formats, unbounded files, stored metadata, or public originals. Logos render in public shop and tracking pages, so the public path must be content-versioned and safe to cache. Existing branding must survive a failed upload or storage error.

### Alternatives considered

- Serve the uploaded original. This exposes metadata, unsafe formats, large files, and possibly active content.
- Accept SVG and sanitize it. SVG is an active document format; decoding and re-encoding raster input is simpler and safer.
- Use a full image-processing package. GD is already required and sufficient for the pilot's PNG/JPEG/WebP resizing.
- Store the derivative in PostgreSQL. The filesystem is a better fit for binary content and cache headers.
- Cache by shop slug only. A digest path makes updates content-versioned and safe to cache immutably.
- Publish the original to `storage/app/public`. The design keeps originals private and publishes only the derivative.
- Update the database before storing the derivative. A failed store would leave a broken public logo.
- Keep old derivatives forever. Deleting the replaced derivative after commit avoids orphan accumulation; failed commits leave the old path intact.

### Why this was selected

GD is already part of the runtime baseline, and re-encoding gives a small, metadata-free raster with a predictable format. The digest path provides safe immutable caching and avoids exposing storage paths. Private temporary storage keeps originals off public paths. The transaction order and cleanup make failures preserve the last known-good branding.

### Revisit when

- F03-07 adds status labels and SMS preferences to the settings revision.
- A branding change needs multiple derivatives or light/dark variants.
- Logos need animated WebP, AVIF, or transparent fallbacks beyond current browser support.
- A CDN or object store replaces the local public disk.
- Image processing moves to a queue or external service.
- Owners need logo removal, not only replacement.

## ADR-027 - Shop workflow labels and collection SMS preference

### Decision

Use `App\Shops\WorkflowManager` for owner workflow settings:

- Update the shop's `collection_sms_enabled` flag and the staff/public labels of the existing `repair_statuses` rows.
- Require the full stable status dictionary; keys cannot be added, removed, reordered, or renamed through this flow.
- Validate labels as plain strings up to 80 characters.
- Increment `shop_settings.revision` and audit `shop.workflow.updated` with `collection_sms_enabled`, `status_labels`, and `revision` field names.
- Keep all writes inside `TenantContext`, so shops remain isolated by RLS.

Expose `/shop/{tenant}/workflow` in the owner panel:

- Toggle collection-ready SMS behavior.
- Edit staff and public labels for every status.
- Keep the stable key fields disabled and non-addable/non-deletable/non-reorderable.
- Render a saved-label preview through Blade escaping.

Labels are stored as plain text, including any characters the owner types. Blade and Filament escape them at render time. The test stores a `<script>` label and verifies the saved preview renders escaped text rather than executable markup.

### Context

F03-07 needs shop-specific wording without changing the application's fixed status keys or transition graph. Alpha and Beta must be able to use different labels and SMS preferences without leaking across tenants. Future public tracking snapshots public labels at event time, so labels are data, not markup.

### Alternatives considered

- Store labels as HTML. This would turn owner input into an XSS surface.
- Store the whole status dictionary as JSON in `shop_settings`. The normalized `repair_statuses` rows already provide stable keys, ordering, and future label references.
- Allow owners to add or rename keys. This would break the fixed transition graph and historical status references.
- Let owners edit each status on a separate page. A single full-dictionary save is simpler to validate and audit.
- Skip the settings revision. The counter and public views need a monotonic signal for configuration changes.
- Render labels with `{!! !!}` to preserve formatting. Labels are plain text and do not need HTML.

### Why this was selected

The normalized status rows keep keys and order under application control while allowing shop-specific display text. Requiring the full dictionary prevents partial saves from silently dropping statuses. Tenant-context writes and RLS keep Alpha/Beta changes separate. Revision and audit make label and SMS changes traceable for the counter and support work.

### Revisit when

- F04 introduces status transitions and public label snapshots.
- F05 sends collection-ready SMS and needs richer per-shop sender/template settings.
- Owners need status ordering, activation, or custom transitions.
- Labels need localization or rich text.
- The settings page grows enough to split branding, workflow, and staff into separate navigation groups.

## ADR-028 - Customers, devices, and Ghana phone normalization

### Decision

Use `giggsey/libphonenumber-for-php-lite` v9.0.43 through `App\Customers\PhoneNormalizer`:

- Default region `GH`, uppercase before parsing.
- Empty values become `null`.
- Parse and validate with `PhoneNumberUtil`, then store `PhoneNumberFormat::E164`.
- Reject parse failures and invalid numbers with a `phone` validation error.
- Keep phone nullable and non-unique so customers can share a contact number.

Add tenant-scoped `customers` and `devices`:

- `customers`: UUID, shop, name up to 80, optional E.164 phone, timestamps.
- `devices`: UUID, shop, customer, device type, make/model up to 40, optional `DeviceLockState` (`unknown`, `locked`, `unlocked`), timestamps.
- `customers` has a database E.164 format check and a `(shop_id, phone)` index, not a unique constraint.
- `devices` uses a shop-matching composite foreign key `(shop_id, customer_id)` to `customers (shop_id, id)`.
- Both tables have forced shop RLS using the transaction-local `app.shop_id` policy.
- Models expose shop/customer/device relationships; factories provide customer creation and a `forCustomer()` device state.

### Context

F04-01 starts the repair domain. Customers and devices are tenant-owned and contain personal contact data. Ghana numbers arrive in local (`024...`), spaced, or international forms. A malformed or ambiguous phone must not enter the database, but a phone is not an identity key and may be shared. Devices must never attach to another shop's customer.

### Alternatives considered

- Store raw phone strings and normalize only in the UI. This leaves invalid formats and inconsistent search data in the database.
- Make phone unique. Families and shared phones would be blocked, and the design explicitly allows shared numbers.
- Use a regex-only validator. It cannot validate Ghana mobile/landline ranges or normalize local/international forms reliably.
- Add the full libphonenumber package with geocoding/carrier data. The lite core package covers parsing, validation, and formatting with less install weight.
- Use a Laravel wrapper package. The lite core API is small and avoids another framework integration layer.
- Enforce device ownership only in application code. A composite key makes cross-shop attachment a database invariant.
- Leave customers/devices outside RLS. Both are tenant data and should fail closed without context.

### Why this was selected

The library is the maintained PHP port of Google's phone metadata and validates the actual Ghana numbering plan. E.164 storage makes later SMS and search behavior predictable while allowing duplicate contact numbers. The composite device key and forced RLS align customers/devices with the existing tenant boundary.

### Revisit when

- The pilot accepts customers from countries outside Ghana as a normal case.
- Phone metadata updates need a scheduled dependency policy.
- Customers need multiple phones, labels, or consent state.
- Devices need serial/IMEI fields or a separate customer-device history.
- F04-03 adds intake validation and needs a request-level phone rule.
- RLS policies need a customer-level grant beyond shop scope.

## ADR-029 - Repairs, branch display numbers, and immutable status events

### Decision

Add tenant-owned `repairs` and `repair_status_events`:

- Branches gain `next_display_number` (default 1) and `change_cursor` (default 0) for later allocation and delta work.
- `repairs` stores shop, branch, customer, device, per-branch display number, status key, version, complaint/condition bounds, SMS preference, and recipient snapshot.
- Display numbers are positive and unique per branch; the public/staff reference is derived as `RS-000001`.
- A repair's branch, customer, device, and status use shop-matching composite foreign keys.
- The device reference is `(shop_id, customer_id, device_id)`, so a device must belong to the selected customer.
- Versions are positive integers and start at 1.
- `repair_status_events` stores shop, branch, repair, repair version, from/to status, public label snapshot, actor, and server time. `(repair_id, repair_version)` is unique.
- Both tables have forced shop RLS using the transaction-local `app.shop_id` policy.
- A migration backfills missing default statuses for existing shops by setting the tenant context per shop and using `insertOrIgnore`.

### Context

F04-02 establishes the repair history shape before intake and transition actions exist. Status keys must resolve inside the same shop, devices must remain attached to the selected customer, and public labels must not be rewritten when an owner later edits a label. RLS must fail closed for repair data just like branches and settings.

### Alternatives considered

- Store a display reference string only. A per-branch integer is easier to allocate atomically and format consistently.
- Reference statuses by a global sequence ID. Shop-scoped stable keys are the design contract and remain readable in events.
- Trust application checks for device ownership. The composite `(shop, customer, device)` key makes mismatches a database error.
- Put public labels only on the status dictionary. Historical events must retain the label that was public at acceptance.
- Use mutable status-event rows. Events are history and should not be rewritten.
- Skip RLS until the counter API exists. Repair data is the most sensitive tenant data and should fail closed now.
- Seed statuses from application code on every boot. A one-time migration plus provisioning handles existing/new shops predictably.

### Why this was selected

The schema makes tenant and ownership boundaries structural, not conventional. Per-branch display numbers and branch counters prepare F04-04 without a second migration. Immutable events with label snapshots preserve the public timeline. RLS and composite keys extend the Phase 02 boundary to the repair domain.

### Revisit when

- F04-03 adds intake validation and forms.
- F04-04 allocates display numbers under branch locks and needs concurrency tests.
- F04-05 implements the transition graph and event writes.
- F04-06 adds restricted lookup and branch-scoped search.
- Owners need custom status transition editing or event correction.
- Branch display references need a different format or prefix.
- Repair retention/deletion rules are defined.

## ADR-030 - Validated intake input with explicit customer/device selection

### Decision

Use `App\Repairs\IntakeValidator` to validate intake input before F04-04 persists anything:

- The caller supplies the shop, requested branch, and an input array.
- The branch is re-read inside `TenantContext`, must belong to the shop, and must be active.
- Customer input is exactly one of:
  - An existing customer UUID in the shop.
  - A new customer with a name and optional phone.
- Device input is exactly one of:
  - An existing device UUID that belongs to the selected existing customer in the shop.
  - A new device with type, make, model, and optional lock state.
- Complaint is required and capped at 500 characters.
- Condition note is optional and capped at 250 characters.
- Customer name and device fields use bounded lengths.
- New customer phones normalize to E.164; existing customer phones come from the validated customer record.
- SMS opt-in requires a non-blank valid customer phone.
- A `ValidatedIntake` DTO carries resolved models and new-record fields to the later persistence action.

### Context

F04-03 defines the boundary between untrusted intake input and F04-04's atomic write. The form must support new and returning customers/devices, but must never let a client attach another customer's device, cross a shop boundary, or enable SMS without a recipient. Persistence and display-number allocation remain in F04-04.

### Alternatives considered

- Put all rules in a Laravel FormRequest. The validation also needs tenant-context model lookups and returns a DTO for the domain action; a validator service keeps that logic reusable.
- Accept both existing and new customer shapes and prefer one. Ambiguous input makes accidental updates and ownership mistakes more likely.
- Trust a submitted customer/device pair. The database has ownership keys, but validation should fail early with a useful field error.
- Allow SMS opt-in without a phone and resolve it later. That creates an intake that cannot satisfy its own consent/preference.
- Use model mutators to normalize phones. Normalization belongs at the input boundary and must report a field error.
- Create customers/devices during validation. Validation must be side-effect free; F04-04 owns the atomic write.

### Why this was selected

The validator resolves the exact input shape before any write, uses the tenant boundary for lookups, and keeps field-level errors close to the form. The DTO makes F04-04's transaction straightforward and testable: it receives either existing models or the validated values needed to create them. SMS and phone rules are checked together, so an opt-in cannot outlive its recipient.

### Revisit when

- F04-04 adds persistence and display-number allocation.
- F04-05 adds status transitions and version checks.
- The counter needs a FormRequest or JSON resource around the same validator.
- Customers need multiple phones or separate SMS consent persistence.
- Device types or lock states become a fixed enum.
- Intake needs attachment/photo fields.

## ADR-031 - Atomic repair intake with branch-locked display numbers

### Decision

Use `App\Repairs\CreateRepair` for intake persistence:

- Accept a `ValidatedIntake`, optional actor, and optional client repair UUID.
- Open one database transaction and one `TenantContext` transaction for the shop.
- Lock the active branch row with `lockForUpdate()` before allocating the display number.
- Increment `branches.next_display_number` and store the allocated number on the repair.
- Reuse the validated existing customer/device or create the validated new records.
- Insert the repair at version 1 with status `received`.
- Insert the first `repair_status_events` row with `from_status = null`, the current public label snapshot, and the actor.
- Write a `repair.intake` audit event inside the same transaction.
- Return a `RepairIntakeResult` with the repair, event, customer, device, and branch.

F04-05 adds status transitions. F05/F06 add counter receipts, branch changes, tracking access, and SMS outbox writes as concrete later steps; no empty placeholder rows are created today.

### Context

F04-04 needs an intake that is atomic across new customer/device records, branch display allocation, repair, history, and audit. Concurrent front-desk jobs on one branch must not receive the same reference. A failed write must not leave a customer, device, counter increment, repair, event, or audit row behind.

### Alternatives considered

- Allocate display numbers in the controller without a branch lock. Concurrent requests can read the same next number.
- Use a global sequence. References would not be per-branch, and gaps/lock behavior would be less predictable.
- Create customer/device in separate transactions. A later repair failure would leave orphans.
- Write audit after commit. A crash or failed audit write would leave an unaudited repair.
- Generate the repair UUID only in the database. The offline counter will supply client UUIDs; the action already accepts an explicit UUID.
- Add empty tracking/outbox placeholders now. Later tasks should add concrete writes with their own invariants rather than fake rows.

### Why this was selected

The branch row lock serializes number allocation within a shop branch, while the tenant transaction applies the same RLS and connection boundary used elsewhere. One transaction gives all-or-nothing intake, including new directory records and audit. The explicit result DTO gives later tracking/receipt/outbox work a clean extension point.

### Revisit when

- F04-05 adds versioned status transitions and event writes.
- F05 adds operation receipts, branch changes, and counter API replay.
- F06 adds tracking tokens and SMS intent to intake.
- Intake needs bulk/offline conflict handling.
- Branch display numbers need a different concurrency mechanism or gap policy.
- Customer/device creation moves to a separate service with its own audit requirements.

## ADR-032 - Version-checked repair status transitions

### Decision

Use `App\Repairs\RepairStatusTransitions` for the canonical launch graph:

- `received` -> `diagnosing`, `in_progress`, `unrepairable`
- `diagnosing` -> `awaiting_parts`, `in_progress`, `unrepairable`
- `awaiting_parts` -> `in_progress`, `unrepairable`
- `in_progress` -> `awaiting_parts`, `testing`, `unrepairable`
- `testing` -> `in_progress`, `ready`, `unrepairable`
- `ready` -> `collected`, `in_progress`
- `unrepairable` -> `collected`, `diagnosing`
- `collected` -> terminal

Use `App\Repairs\ChangeRepairStatus` to change a repair:

- Require a positive expected version.
- Reject disabled shops and inactive branches.
- Lock the branch row first, then lock the repair row.
- Raise `RepairVersionConflictException` with the current version and status when the expected version is stale.
- Reject same-status writes, disallowed pairs, terminal transitions, and inactive target statuses.
- Increment the repair version once, update the status key, write an immutable event with the target public-label snapshot, and audit in one tenant transaction.
- Return the updated repair and event.

### Context

F04-05 needs a server-side transition contract before the counter API exists. Two devices can edit the same repair; a stale expected version must not silently overwrite the newer state. Public labels can change later, so each accepted event must retain the label shown at that time.

### Alternatives considered

- Let the client decide the next status. A stale or malicious client could skip workflow rules.
- Check only the current status, not the version. Two concurrent writes could both pass and the last one would overwrite the other.
- Increment the version without a row lock. Concurrent writes can race.
- Write the event or audit after commit. A failure would leave the repair and history inconsistent.
- Allow same-status writes. They create noise and can trigger duplicate notifications later.
- Update historical event labels when the dictionary changes. This rewrites public history.
- Encode transitions only in the UI. Server-side replay and direct SQL would bypass them.

### Why this was selected

The graph keeps the launch workflow fixed while owners can edit labels. Branch-then-repair locking matches the future counter transaction rules. The version conflict carries enough context for F05 to return `409 VERSION_CONFLICT`. The event snapshot and audit share the repair transaction, so the timeline cannot disagree with the current status.

### Revisit when

- F04-06 adds restricted lookup; it must not expose out-of-branch repairs.
- F04-07 tests historical labels and atomicity across failures.
- F05 maps conflict exceptions to the counter API and adds operation receipts.
- F06 adds collection SMS intent to the accepted transition.
- Owners need custom transitions or status activation.
- Repairs need undo/correction flows.

## ADR-033 - Branch-scoped operational lookup

### Decision

Use `App\Repairs\RepairLookup` for staff search:

- Require an authenticated actor, shop, active branch, and lookup term of 2-100 characters.
- Resolve shop access through `ShopAccessResolver` and require access to the requested branch.
- Owners can search customers across the shop and repairs in the selected branch.
- Front desk can search customers only when they have a repair in the requested branch, and repairs only in that branch.
- Customers return only ID, name, and normalized phone.
- Repairs return a limited projection with the customer relation and at most 20 rows.
- Phone terms normalize to E.164; non-phone terms still search names.
- Ambiguous phone results return every match; the UI must require an explicit selection and never auto-merge.
- Terms use escaped `ILIKE` matching and bounded input.

Change `IntakeValidator` to require an actor:

- The actor must have access to the requested branch.
- Front desk can select an existing customer only when that customer has a repair in the requested branch.
- Owners can select any customer in the shop.
- Existing device selection remains constrained to the selected customer and shop.

### Context

F04-06 protects operational lookup before the counter API exists. Front-desk staff must not search another branch's repairs or discover customers outside their assigned work, while owners need shop-wide customer visibility. Ambiguous phone numbers are intentionally non-unique, so lookup must present choices rather than merge identities.

### Alternatives considered

- Let all shop staff search all customers. This leaks customer contacts across branch scopes and contradicts the branch-access design.
- Restrict customers to those with repairs in the branch for owners too. Owners need shop-wide customer visibility.
- Search only by exact phone/name. Operational lookup needs partial names and local phone formats.
- Return full customer/repair rows. The counter needs the minimum fields to select a record.
- Auto-select the first phone match. Shared phones are allowed and merging is forbidden.
- Put lookup authorization only in controllers. The service is also used by future APIs and tests.
- Keep existing-customer selection shop-wide for front desk. A restricted staff member could attach a customer known only in another branch.

### Why this was selected

The service centralizes branch authorization and bounded projections, so HTTP and future counter routes share the same rule. Front-desk customer search follows the branch where the customer has history; owners retain shop-wide search. Returning multiple phone matches preserves explicit selection and avoids identity merges.

### Revisit when

- F04-07 adds atomicity and historical-label verification.
- F05 exposes lookup through the counter JSON API.
- Front desk needs to find first-time customers from another branch without creating duplicates.
- Customers need a branch-independent directory or explicit ownership.
- Search needs ranking, pagination, or full-text indexes.
- Throttling and query redaction are added at the API boundary.

## ADR-034 - Guarded versioned counter API route group

### Decision

Register the counter API only under `/api/counter/v1` through the `counter` middleware group:

```php
AssignRequestId,
CounterResponseHeaders,
ForceCounterJson,
VerifyCounterOrigin,
'web',
'auth'
```

- `AssignRequestId` reuses an existing request attribute so the counter group and the web group share one ID; it returns the ID in the response and shares it through the scoped log context.
- `CounterResponseHeaders` sets `Cache-Control: private, no-store`, `Pragma: no-cache`, and `X-Content-Type-Options: nosniff` on every controller response. Exception responses for counter paths receive the same private headers from the exception responder.
- `ForceCounterJson` requires an `application/json` or `application/*+json` `Accept` header, requires a JSON `Content-Type` on unsafe methods, and rejects command bodies over 8 KiB with `413 PAYLOAD_TOO_LARGE`.
- `VerifyCounterOrigin` compares `Origin`, then `Referer`, against the trusted `app.url` origin. It rejects `Sec-Fetch-Site: cross-site` and `same-site`, and requires an origin or referer on unsafe methods.
- `web` supplies the session and CSRF middleware. `auth` requires an authenticated staff session.
- Counter exception responses use the documented envelope `{ "error": { "code", "message", "fields" }, "request_id" }` for authentication, CSRF, authorization, validation, not-found, throttling, and generic failures.

F05-01 registers only the private session identity route and a command placeholder that returns `501 NOT_IMPLEMENTED`. F05-02 adds shop/branch scope discovery, and F05-03 through F05-05 add receipts and command handling. The session route returns only the authenticated user ID and current CSRF token; no tenant data is exposed yet.

### Context

The offline counter will replay queued commands and must never receive browser HTML, cached authenticated data, or an ambiguous cross-site success. F05-01 establishes those transport rules before operational payloads exist. The contract requires CSRF-protected session auth, explicit JSON acceptance, same-origin requests, private no-store responses, request IDs, bounded bodies, and a stable error envelope. The command endpoint has no receipt logic yet, so it must fail explicitly rather than accept data it cannot process safely.

### Alternatives considered

- Put counter routes in `routes/web.php` with the normal web group. This mixes HTML and JSON behavior and makes cache/auth mistakes easier.
- Use token authentication instead of the session. The offline counter explicitly uses the staff session and CSRF contract.
- Skip the same-origin check and rely on CSRF only. CSRF protects unsafe requests but does not enforce the counter's trusted-origin policy or support readable cross-site failures.
- Accept any `Accept` header and rely on Laravel negotiation. The counter needs deterministic JSON failures even for malformed clients.
- Apply `no-store` only in controllers. Middleware and exception paths can bypass it.
- Allow large command bodies and validate later. An unbounded body wastes memory before validation and violates the 8 KiB contract.
- Implement receipts and commands now. F05-03 through F05-05 own the receipt table, canonical digest, replay semantics, and domain wiring.
- Return tenant scope from `/session` immediately. F05-02 owns the scope authorization and deterministic branch selection.

### Why this was selected

The middleware group makes transport safety a single boundary that later endpoints inherit. Request IDs are unified across the counter and web groups, error responses are bounded JSON with no stack traces, and the placeholder command route prevents accidental acceptance before idempotent receipts exist. The minimal session route proves the full middleware chain with real authorization without pre-empting F05-02's scope contract.

### Revisit when

- F05-02 adds authorized shop/branch discovery and may extend the session payload.
- F05-03 adds operation receipts and command digests.
- F05-04/F05-05 replace the command placeholder and add conflict envelopes.
- F05-06 adds cursors, a change feed, and bootstrap snapshots.
- F05-07 adds detail/lookup/config routes and query-string redaction.
- F05-08 exercises the full HTTP contract including lost responses.
- The counter runs on a different trusted origin or reverse proxy and needs an explicit allowed-origin list.
- Command bodies need a different limit or streaming upload.

## ADR-035 - Private counter session scope discovery

### Decision

Extend `GET /api/counter/v1/session` to return:

```json
{
  "user": { "id": 1, "name": "Alpha Owner", "is_platform_admin": false },
  "csrf_token": "...",
  "shops": [
    {
      "id": "<uuid>",
      "slug": "alpha-repairs",
      "name": "Alpha Repairs",
      "role": "owner",
      "branches": [
        { "id": "<uuid>", "name": "Alpha Annex" },
        { "id": "<uuid>", "name": "Alpha Main" }
      ]
    }
  ]
}
```

Rules:

- Require an enabled user; disabled users receive an empty shop list.
- Load enabled memberships whose shop is enabled through the directory tables.
- Resolve each shop with `ShopAccessResolver::forShop()`, so owner/front-desk branch rules and active grants are not duplicated.
- Owners receive all active branches; front desk receives only active branches with enabled grants.
- A front-desk membership with no active granted branches is omitted.
- A platform administrator without a shop membership receives `shops: []`.
- Sort shops by name then ID and branches by name then ID. The first branch of the first shop is the deterministic default for a fresh client; the client may remember an explicit selection.
- Return only staff identity and scope labels; do not include customer data, repair data, emails, or platform-only settings.
- Keep the response under the counter middleware's private no-store and request-ID headers.

### Context

The counter needs one authenticated call that tells it which shop and branch scopes the server currently authorizes. The existing `getTenants()` method is owner-only because it drives Filament tenancy; the counter also serves front-desk staff. The response must not become an alternate authorization path or expose shops the user cannot operate.

### Alternatives considered

- Reuse `User::getTenants()`. It intentionally returns only owner shops and cannot represent Main-only front desk.
- Return every shop membership with grants unresolved. The client would have to infer branch access and could display unauthorized branches.
- Put shop/branch IDs in client storage and trust them later. The server must re-resolve authorization for every request.
- Return customer counts or pending work. The session payload should stay small and scope-only.
- Sort by creation time. Name/ID ordering is stable across devices and easier for the client's default selection.
- Include the user's email. The counter UI needs a display name; email is unnecessary.

### Why this was selected

The endpoint reuses the same resolver as policies and the counter's later lookups, so owner/front-desk rules cannot drift. Deterministic ordering gives the client a stable default without hiding the full authorized set. Omitting platform-only access preserves the separation established in Phase 02 and keeps the payload free of tenant data.

### Revisit when

- F05-06 adds bootstrap/lease data that may extend the session or scope payload.
- The counter needs multiple branches selected by default or remembers a device-local choice.
- Front desk needs branch-independent directory access.
- Shop branding or configuration revision belongs in the session response.
- The pilot needs an explicit shop-switching endpoint.

## ADR-036 - Immutable counter operation receipts

### Decision

Add `counter_operations` with forced shop RLS:

- UUID primary key, shop and branch references, operation UUID, actor, command type, canonical SHA-256 digest, optional repair reference, deterministic JSON result, and acceptance timestamp.
- The unique scope is `(shop_id, op_id)`, matching the technical-design data model. An operation ID reused under a different branch is a scope mismatch, not a new operation.
- Branch and repair references use shop-matching foreign keys.
- The model rejects updates and deletes with `LogicException`; receipts are append-only.

Use `App\Counter\CommandDigest`:

- JSON-encode a payload containing shop ID, branch ID, actor ID, command type, and the command.
- Recursively sort associative keys; preserve list order.
- Use `JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR` and SHA-256.
- Canonicalize the stored success result the same way for deterministic key order.

Use `App\Counter\OperationReceipts`:

- `resolve()` re-reads the active branch, re-checks `ShopAccessResolver` access for the actor, then looks up the receipt by shop and operation ID.
- A missing receipt returns null.
- A receipt with a different branch or digest throws `OperationIdReusedException` with the original receipt.
- `record()` performs the same authorization and digest checks, returns an exact existing receipt, or inserts the projection.
- A changed actor is part of the digest and is rejected.
- F05-04/F05-05 wire this inside the command transaction, before mutable repair-version checks; F05-03 does not accept commands yet.

### Context

The offline counter may commit a command and lose the response. Replaying the same operation must return the original receipt without creating a second repair or status event. A client that reuses an operation ID for a different payload, actor, or branch must be stopped and shown an invariant error. Receipts are historical evidence and must not be edited. The shop-level unique key prevents the same operation ID from being accepted under two branches.

### Alternatives considered

- Unique `(shop_id, branch_id, op_id)`. This would allow the same operation ID in two branches and would not reject a changed-branch replay.
- Hash only the command payload. Actor or branch changes would not invalidate the receipt.
- Use `serialize()` or `json_encode()` without sorting. Equivalent property ordering would produce different digests.
- Store only the receipt ID. Later replay needs the deterministic result and version without recomputing mutable state.
- Allow receipt updates for corrections. That destroys the evidence used for replay.
- Enforce immutability only in the service. Direct model writes could still alter history.
- Skip RLS until the receipt API is complete. Receipts reveal repair and actor linkage and are tenant data.

### Why this was selected

The canonical digest makes replay independent of JSON object key order while preserving meaningful list order. The shop-scoped operation ID and branch comparison make a changed scope an explicit conflict. Append-only model events protect receipts from accidental updates, and forced RLS keeps them inside the existing tenant boundary.

### Revisit when

- F05-04 wires intake commands and needs `ON CONFLICT DO NOTHING RETURNING` or savepoint retry behavior.
- F05-05 wires status commands and maps `OperationIdReusedException` to `409 OP_ID_REUSED`.
- Receipt retention, archival, or repair deletion rules are defined.
- Commands need a schema version or canonicalization-version column.
- The counter needs cross-branch operation IDs or a different scope.
- Result projections need to be queried or indexed beyond JSON storage.

## ADR-037 - Bounded intake commands with atomic receipt responses

### Decision

Add the contract command route:

`POST /api/counter/v1/shops/{shopSlug}/branches/{branchId}/commands`

Use `App\Counter\CounterCommandValidator`:

- Accept only `op_id`, `type`, `repair_id`, `expected_version`, and `data` at the top level.
- Reject client authority fields (`shop_id`, `branch_id`, `actor_id`, `actor_user_id`, `user_id`) and any unknown top-level field.
- Require a UUID operation ID and `type` in `intake`/`set_status`.
- For intake:
  - Allow only `customer`, `device`, `complaint`, `condition_note`, and `sms_opt_in` in `data`.
  - Reject unknown customer/device fields and mixed existing/new shapes.
  - Map the contract's `device.type` and `device.brand` to the domain's `device_type` and `make`.
  - Reject `expected_version` for intake.
- For `set_status`, require `repair_id`, a positive expected version, and only `data.status`. The command is validated but returns `501 NOT_IMPLEMENTED` until F05-05.

Use `App\Counter\CounterCommandHandler`:

- Open one outer database transaction and one tenant transaction.
- Resolve the active branch inside the shop; a missing/inactive/cross-shop branch is a generic 404.
- Re-check receipt replay before intake validation or repair writes.
- Run `IntakeValidator` then `CreateRepair` with the optional client repair UUID.
- Build the minimal receipt `op_id`, `repair_id`, `version`, `reference`, `accepted_at`.
- Record the canonical receipt in the same transaction and return the stored projection.

Controller behavior:

- Invalid JSON or a non-object body returns `400 INVALID_JSON`.
- Validation failures return the shared `422 VALIDATION_FAILED` envelope.
- A changed payload/actor/branch with the same operation ID returns `409 OP_ID_REUSED`.
- `set_status` returns `501 NOT_IMPLEMENTED` until F05-05.
- Successful intake and exact replay return HTTP 200 with the same minimal receipt.

### Context

F05-04 is the first command that mutates operational data through the counter API. The handler must combine the Phase 04 validation/atomic intake with the F05-03 receipt boundary, without trusting client authority fields or writing a receipt outside the repair transaction. The API envelope also differs slightly from internal domain field names, so the boundary must normalize shapes before calling `IntakeValidator`.

### Alternatives considered

- Put validation and the transaction in the controller. That duplicates business rules and makes replay/atomicity harder to test.
- Trust client `shop_id`/`branch_id`. The route and session must determine authority.
- Accept internal device field names only. The documented command contract uses `type`/`brand`; mapping at the boundary keeps the API stable.
- Record the receipt before the domain action. A failed intake would leave a false success receipt.
- Record the receipt after commit. A crash would lose the replay evidence.
- Use the request body hash directly. F05-03's canonical digest already covers scope, actor, and normalized payload; use it.
- Implement status commands in the same step. F05-05 owns version conflicts and terminal transitions.
- Return the full repair object. The counter contract requires a minimal receipt and separate detail/delta pulls.

### Why this was selected

The validator normalizes the external contract before domain code sees it and rejects ambiguous or authority-bearing input. The handler reuses the same intake/action services as policies and tests, so validation, ownership, locking, and audit cannot drift. Resolving the receipt first and recording it last preserves exact replay without creating duplicates, while one transaction keeps a failed attempt from leaving a customer, device, counter, repair, event, receipt, or audit fragment behind.

### Revisit when

- F05-05 wires status commands and conflict envelopes.
- F05-06 adds change-feed/cursor writes to the same transaction.
- The client needs a repair lookup/detail route before pulling deltas.
- Command payloads need attachments or additional intake fields.
- Rate limiting or per-branch command quotas are introduced.
- The contract changes device field names or adds a schema version.

## ADR-038 - Versioned counter status commands and conflict details

### Decision

Route `type=set_status` through the shared `ChangeRepairStatus` action:

- `CounterCommandValidator` requires a repair UUID, a positive `expected_version`, and `data.status` only.
- `CounterCommandHandler` opens one outer/tenant transaction, resolves the active branch, and checks the receipt replay before loading the repair or checking its current version.
- On a miss, the handler loads the repair inside the route branch/shop, runs `ChangeRepairStatus`, and records the minimal receipt in the same transaction.
- The receipt contains `op_id`, `repair_id`, `version`, `reference`, and `accepted_at`.
- An exact replay returns the original receipt even if the repair has since moved to a later version or terminal state.
- A stale expected version maps `RepairVersionConflictException` to `409 VERSION_CONFLICT` with `error.details.current_version` and `error.details.current_status`.
- A changed payload/actor/branch with the same operation ID remains `409 OP_ID_REUSED`.
- Cross-branch or out-of-shop repairs return a generic 404; a revoked branch is 403.

Add an optional `details` object to the shared counter error envelope. It is omitted unless a conflict has narrowly typed values.

### Context

F05-05 completes the offline counter's core write pair: intake and status. The same repair can be edited from multiple devices, so the server must enforce the expected version under lock and return enough conflict data for the UI without exposing a full repair or a stack trace. Exact replay must keep returning the original receipt after later changes, otherwise a lost response would appear as a new conflict.

### Alternatives considered

- Reuse the intake-only handler branch. It cannot apply the transition graph or version lock.
- Check the repair version before the receipt. A lost-response replay after a later edit would incorrectly conflict instead of acknowledging the original command.
- Compare only status, not version. Two concurrent writers could both pass and overwrite each other.
- Return a generic 409 without current values. The UI could not show the two states or offer a corrected operation.
- Return the full repair on conflict. This expands the payload and may leak fields beyond the counter contract.
- Store conflict details on the receipt. The receipt is a success projection; conflicts are not accepted operations.
- Treat a cross-branch repair as 403 with details. A generic 404 avoids revealing out-of-scope job existence.
- Implement true parallel HTTP tests. The deterministic sequential-same-version test proves one accepted and one conflict without flaky process orchestration; database lock behavior is covered in F04-07.

### Why this was selected

The shared action already owns branch/repair locking, the transition graph, immutable event snapshots, version increments, and audit. Routing through it keeps the command API consistent with direct service calls. Receipt-first replay preserves idempotency across later edits, while the optional conflict details give the UI a bounded, typed recovery path. The shop-wide operation key and generic 404 keep cross-scope probes from learning about other jobs.

### Revisit when

- F05-06 adds change sequences and bootstrap/delta payloads alongside status writes.
- F05-08 exercises the full HTTP contract and lost-response simulation.
- The UI needs more conflict details (allowed next statuses, server event label).
- Commands need undo/correction or terminal-state reopening.
- The command route adds rate limits or per-repair concurrency controls.
- A true multi-process concurrency test becomes practical in CI.

## ADR-039 - Branch change feed, consistent bootstrap, and cursor resets

### Decision

Add `repair_changes` as the branch change index:

- UUID row, shop and branch references, per-branch `seq`, `kind` (`upsert`/`removal`), repair ID, repair version, optional JSON projection, and server timestamp.
- Unique `(branch_id, seq)` and shop-matching branch/repair foreign keys. Forced shop RLS.
- `branches.change_cursor` advances by one for every appended change under the branch row lock. Writers already take that lock in intake/status, so sequences are contiguous and commit-visible in order.
- `branches.change_floor` records the retained feed floor. Keep the newest 500 changes; older rows are deleted and the floor advances when the window overflows.
- Intake appends an `upsert`. Non-collected status changes append an `upsert`; `collected` appends a `removal` with no projection.
- The projection stores `repair_id`, reference, device summary, status, version, and update time so deltas do not need mutable joins.

Add `App\Counter\CounterFeed`:

- `bootstrap()` runs in `TenantContext`, locks the active branch row for consistency, and returns user/shop/branch IDs, shop/branch names, settings revision, brand projection, status dictionary, allowed transitions, latest cursor, up to 100 recent non-collected repairs, server time, and a 24-hour lease expiry.
- `changes()` authorizes the branch, rejects a cursor below `change_floor` or above `change_cursor` with `CursorResetRequiredException`, and returns up to 50 changes with `next_cursor`, `has_more`, settings revision, and lease renewal.
- Removal rows include the sequence, repair ID, and repair version; upserts include the projection.
- Bootstrap locking the branch row means a concurrent writer either commits before the snapshot (visible in bootstrap and its sequence at/below the cursor) or waits until after bootstrap (visible in a later page). It cannot commit between the watermark and working-set reads.
- The client may not advance past a page it failed to persist.

Add routes:

- `GET /api/counter/v1/shops/{shopSlug}/branches/{branchId}/bootstrap`
- `GET /api/counter/v1/shops/{shopSlug}/branches/{branchId}/changes?after={cursor}`

`after` accepts only 0-19 digits; malformed values are `422`. A stale or future cursor is `409 RESET_REQUIRED`. Out-of-scope/revoked branches are 403; missing/inactive/suspended scope is 404.

### Context

F05-06 gives the offline counter a consistent starting point and an ordered, gap-free delta stream. Bootstrap must not miss or duplicate a write that commits during the snapshot. Status writes must append a change in the same transaction as the repair so the feed cannot disagree with current state. Collected repairs should leave the local working set while remaining available to online detail/lookup.

### Alternatives considered

- Read the watermark and working set without a branch lock. Under read committed, a commit between the two reads can duplicate or reorder data relative to the feed.
- Use a global change sequence. Branch cursors are smaller, match the branch scope, and avoid cross-branch leakage through ordering.
- Compute delta projections from current repairs. A later repair version would rewrite an older change and break cursor history.
- Emit only upserts for collected repairs. The working set would keep terminal jobs unless it re-read every repair.
- Keep every change forever. The pilot bounds retention at 500 and requires reset when a client falls behind.
- Store deltas in memory or cache. PostgreSQL already provides transactional ordering with the repair writes.
- Return the full repair in deltas. The contract calls for small summaries; detail/lookup arrive in F05-07.
- Use a 100-item delta page. The contract caps pages at 50; the extra row detects `has_more`.
- Use a long-lived offline lease. The 24-hour lease limits stale authorization exposure and is renewed on successful sync.

### Why this was selected

A branch-scoped sequence plus the existing branch lock gives gap-free ordering without a new coordination service. Storing a projection at change time makes the feed deterministic. Locking the branch during bootstrap is a short, local cost that removes the watermark/working-set race. Retention and `RESET_REQUIRED` give clients a safe, explicit recovery path instead of silent pagination gaps.

### Revisit when

- F05-07 adds detail/lookup/config routes and may reuse the projection or settings revision.
- F05-08 exercises lost responses and page persistence end-to-end.
- Change volume makes the 500-row retention too small or too large.
- A background archiver or partition strategy replaces deletion.
- Branch count/scale makes bootstrap locking too costly.
- The counter needs a server-side working-set filter beyond non-collected/recent.
- Lease duration or renewal moves to an explicit heartbeat policy.

## ADR-040 - Bounded counter detail, lookup, and config routes

### Decision

Add three authorized counter routes:

- `GET /shops/{shopSlug}/branches/{branchId}/repairs/{repairId}` returns `settings_revision` and a bounded repair projection.
- `GET /shops/{shopSlug}/branches/{branchId}/lookup?mode=customer|repair&q=...` reuses `RepairLookup` and returns `mode` plus capped results.
- `GET /shops/{shopSlug}/branches/{branchId}/config` returns settings revision, brand, status labels, allowed transitions, and server time.

Repair detail:

- Requires an active route branch and live branch access.
- Returns `id`, reference, branch ID, version, status key/staff label, device summary and type/make/model/lock state, customer name/phone, complaint, condition note, SMS opt-in, allowed transitions, and update time.
- Does not return shop IDs, customer IDs, device IDs, tracking tokens, internal notes, or audit/SMS-provider data.
- Missing, inactive, cross-branch, or out-of-shop repairs return a generic 404; no access to a valid branch returns 403.

Lookup:

- `mode` must be exactly `customer` or `repair`; `q` is required.
- Customer mode returns only `id`, `name`, and phone.
- Repair mode returns the existing capped branch projection plus a derived reference.
- Front-desk customer/repair results remain constrained to history in the requested branch; owners retain shop-wide customer search.
- Shared phone numbers remain separate results.
- No application code logs the search term. The shared redactor also strips `q`/`query`/`search`/`term` query parameters from any logged or reported URL.

Config:

- Requires active branch access.
- Returns current settings revision, brand name/color/logo URL, the full status dictionary, allowed transitions, and server time.
- It is a snapshot, not a delta; clients call it when the revision changes.

### Context

F05-07 completes the read surface the offline counter needs beyond bootstrap/deltas: inspect an uncached or conflicting repair, search authorized records, and refresh configuration. The projections must be useful but bounded, and lookup terms must not leak into technical logs. The routes share the same branch/tenant/RLS boundary as the feed and commands.

### Alternatives considered

- Return the full repair Eloquent model. This exposes foreign IDs, internal fields, and future columns without review.
- Make lookup search everything by one implicit mode. Explicit modes prevent accidental customer disclosure from a repair search and keep the client contract clear.
- Return customer contact in list summaries. Bootstrap/delta summaries stay minimal; detail is the authorized contact path.
- Log the lookup term for diagnostics. Search terms can contain customer names or phone numbers.
- Redact only at the web-server layer. Application logs and exception reports also need a safe default.
- Include tracking links in detail. The contract requires an explicit, sensitive tracking-link action; it is not part of F05-07.
- Return only deltas for config. A client that missed a revision needs a complete current snapshot.

### Why this was selected

The detail projection gives staff enough to act without becoming a data export. Reusing `RepairLookup` keeps branch rules and result caps consistent with Phase 04. Config is a small, complete snapshot tied to the settings revision. The query redaction closes an easy PII leak path in logs and error reporting while leaving non-sensitive parameters visible for diagnostics.

### Revisit when

- F05-08 exercises the full HTTP contract and response sizes.
- F06 adds tracking-link and SMS delivery summary routes.
- The counter needs repair photos, attachments, or money fields.
- Lookup needs pagination/ranking or full-text search.
- Staff need cross-branch customer discovery with an explicit privilege.
- Config needs branch-level overrides or per-user feature flags.
- Proxy/access-log redaction is configured at the production edge.

## ADR-041 - Counter rate limits and HTTP contract evidence

### Decision

Apply per-session/user rate limits to the counter API:

- Session discovery: 60 requests per minute.
- Lookup: 60 requests per minute.
- Bootstrap, changes, detail, config, and commands: 120 requests per minute.

The default Laravel throttle key uses the authenticated user ID (or IP for guests). Throttle failures map to `429 RATE_LIMITED` with the exception's `Retry-After` header preserved.

Close the Phase 05 gate with `CounterHttpContractTest`:

- Log in through Fortify over HTTP.
- Exercise session, bootstrap, intake, lost-response replay, status, replay, changes, lookup, detail, and config.
- Assert the same receipt on replay and exactly one repair/event/receipt set.
- Measure response bytes and enforce budgets:
  - Session and receipts < 2 KiB.
  - Detail and config < 4 KiB.
  - Lookup < 8 KiB.
  - Bootstrap and delta pages < 32 KiB.
- Prove `419 CSRF_EXPIRED` through a synthetic counter middleware route because Laravel bypasses CSRF in the test environment.
- Prove `429 RATE_LIMITED` and `Retry-After` with sixty-one lookup requests.
- Record the flow, sizes, and error-code coverage in [the API report](../reports/api/2026-11-10-055d9d0-counter-http-contract.md).

The deployed web server/proxy must still redact query strings in access logs. Application logging already redacts `q`/query/search/term parameters through the shared redactor.

### Context

F05-08 closes Phase 05. The counter routes need a bounded abuse policy before the UI exists, and the documented error table must be exercised through the real middleware. A lost response after a successful intake is the core offline failure mode; the test must prove the replay returns the original receipt rather than creating a second repair. Response sizes matter on unreliable mobile connections, and the test fixtures give a repeatable budget rather than a guess.

### Alternatives considered

- No rate limits until the counter UI exists. Public and authenticated routes would be unbounded during integration testing and staging.
- One global limit for all routes. Lookup is more expensive and more privacy-sensitive than a normal detail read; a lower limit is appropriate.
- Return a generic `HttpException` for throttling. The documented code and `Retry-After` are more useful to the sync runner.
- Trust unit tests for the lost-response case. The HTTP contract test proves middleware, receipt resolution, and database counts end to end.
- Measure only the largest response. Per-route budgets catch accidental projection growth.
- Treat test response sizes as production guarantees. They are fixture budgets and are documented as such.
- Bypass CSRF in the test suite and claim coverage. The synthetic route proves the error mapping while the test-environment bypass is documented.
- Add browser/offline evidence now. F05-08 is the HTTP contract; the counter UI and browser checks belong to later phases.

### Why this was selected

The limits are generous enough for polling/sync during the pilot while bounding lookup abuse. The contract test covers the highest-risk replay path and every public response shape with size assertions. Keeping the evidence report small and synthetic makes it reviewable without exposing customer data.

### Revisit when

- The counter UI reveals realistic sync/poll rates and needs different limits.
- Staging or production uses a reverse proxy with its own rate limits.
- Delta/bootstrap sizes grow with more statuses, branches, or repair summaries.
- A CDN or edge cache changes header/rate behavior.
- The offline runner needs a server-provided backoff schedule.
- Browser/offline verification starts in Phase 07 or later.

## ADR-042 - Tracking tokens stored as digest plus encrypted recoverable form

### Decision

Add `repair_tracking_tokens`:

- UUID, shop/branch/repair references, unique SHA-256 token digest, encrypted token ciphertext, `rotated_at`, `revoked_at`, and timestamps.
- Shop-matching branch/repair foreign keys and forced shop RLS.
- A partial unique index enforces at most one current token per `(shop_id, repair_id)` where `rotated_at` and `revoked_at` are null.

Use `App\Tracking\TrackingTokens`:

- Generate 24 random bytes and encode as unpadded base64url (32 characters).
- Validate the exact URL-safe 32-character shape.
- Hash with SHA-256 for lookup; never store plaintext.

Use `App\Tracking\TrackingTokenIssuer`:

- Refuse to issue a second current token for a repair.
- Encrypt the plaintext with Laravel's `Crypt::encryptString` for the recoverable form.
- Store the digest and ciphertext, audit `tracking.token.issued` with safe field names, and return the plaintext only to the caller.
- `reveal()` decrypts only when an authorized link-generation action needs the plaintext.

Use `App\Tracking\TrackingTokenResolver`:

- Require the shop and a format-valid token.
- Resolve by shop plus digest, restricted to current tokens.
- Return null for wrong-shop, revoked, rotated, malformed, or unknown tokens.

Issue the token inside `CreateRepair`, after the repair/event/audit/change writes and inside the same tenant transaction. The counter receipt does not include the plaintext or digest.

### Context

F06-01 prepares public tracking without exposing bearer tokens at rest. The public URL cannot be reconstructed from a one-way digest alone when staff explicitly request a link, so a protected recoverable form is needed alongside the digest. The token must be created exactly when a repair is accepted; a rolled-back intake must not leave a usable link.

### Alternatives considered

- Store plaintext only. A database read would expose every tracking link.
- Store only a digest. Link sharing and rotation could not produce the current URL from stored state.
- Store the token unencrypted in a separate "recoverable" column. Laravel's encrypted cast/key boundary is simpler and safer.
- Generate a token on first public access. Intake must be the atomic issuance point; lazy issuance complicates replay and failure behavior.
- Allow multiple current tokens per repair. Rotation could leave two active links; the partial unique index prevents that.
- Return the token in the intake receipt. The contract deliberately separates the receipt from the sensitive link action (F06-04).
- Put tokens outside RLS. Token rows reveal repair identity and are tenant data.
- Backfill every historical local repair. Tests/staging fixtures can create new repairs; F06-05 can add an audited rotation/recovery path if historical staging links are needed.

### Why this was selected

The digest provides fast, constant-shape lookup without exposing the bearer value. The encrypted form supports authorized link generation while keeping plaintext out of normal queries and serialization. The partial unique index makes single-current-token an invariant, and forced RLS extends the existing tenant boundary. Issuing inside the intake transaction guarantees a failed intake leaves no link.

### Revisit when

- F06-04 adds the staff tracking-link endpoint and needs a URL helper/response shape.
- F06-05 adds rotation/revocation and transitions old rows.
- Existing staging repairs need an audited backfill.
- Key rotation or a KMS/secret-manager policy changes encryption handling.
- Tokens need expiry or scoped one-time access.
- Public tracking requires token hashing with a server-side pepper.

## ADR-043 - Branded public shop entry

### Decision

Add `GET /s/{shopSlug}` rendered by `PublicShopController`:

- Resolve only an enabled shop by exact slug from the directory.
- Read `shop_settings` inside `TenantContext`, so forced RLS still applies.
- Render the shop name, brand color, and current logo derivative.
- Validate the stored color against `^#[0-9A-Fa-f]{6}$` again and fall back to `#0F766E` if it is invalid.
- Use the public content-digested logo URL at `256px` maximum display size; the derivative itself is already capped.
- Use the public Vite CSS bundle only, no JavaScript, third-party fonts, analytics, or external assets.
- Mark the page `noindex, nofollow` and keep the guidance to the tracking link + contact-the-shop message.
- Return a generic 404 for unknown or suspended shops without rendering shop data.

The public logo route remains after the shop-entry route in the route list; the one-segment shop route cannot match the two-segment logo path.

### Context

F06-02 gives customers a branded entry point before the token-specific timeline exists. The page must feel like the shop but must not expose customer/repair data or require a token. Branding is tenant-owned and RLS-protected, so the controller needs a tenant transaction even for a public read. Inactive shops must not reveal their name or branding.

### Alternatives considered

- Render the shop entry from the platform directory alone. Branding lives in RLS-protected settings and would need an unsafe bypass.
- Use a client app or JavaScript. The entry is static text and an optional logo; a Blade page is smaller and works with JavaScript disabled.
- Cache the page indefinitely by slug. Branding changes after a logo/color update; no cache policy is added until measured.
- Inline the logo as base64. This inflates HTML and bypasses the immutable derivative cache.
- Use external fonts or a CDN. It adds third-party requests and privacy/availability risk.
- Show a token input form. Tracking links are direct bearer URLs; a form belongs to a later UX decision.
- Return 403 for suspended shops. A generic 404 avoids confirming shop existence.
- Include owner/staff links. The public entry is customer-facing.

### Why this was selected

The controller keeps tenant data under RLS while exposing only public branding. The already-sanitized logo derivative avoids a second image path, and the Vite public bundle keeps the page small and same-origin. Generic not-found handling preserves the suspension boundary.

### Revisit when

- F06-03 adds the token-specific timeline and links from the entry.
- The shop entry needs an address, map, hours, or contact form.
- Branding updates need cache invalidation or a CDN policy.
- Multiple logos/light-dark variants are introduced.
- The entry needs search indexing or a public shop directory.
- A token-entry form is designed.

## ADR-044 - Public tracking timeline with public-only projection

### Decision

Add `GET /s/{shopSlug}/t/{token}` rendered by `PublicTrackingController`:

- Accept only the 32-character URL-safe token shape.
- Require an enabled shop and resolve the current token by shop plus digest.
- Load the repair and its status events inside `TenantContext`, ordered by repair version.
- Return 404 for unknown shops, suspended shops, unknown/malformed/revoked/rotated tokens, wrong-shop tokens, and repairs without events.
- Project only shop name, brand color, logo derivative, the latest event's public label and timestamp, and the chronological public event labels/timestamps.
- Exclude customer name/phone, complaint, device details, reference, status key, actor, internal notes, and audit/SMS data.
- Emit machine-readable UTC `datetime` attributes and display times in `SHOP_TIMEZONE` (default `Africa/Accra`).
- Render server-side with the public CSS bundle only, no JavaScript.
- Add a refresh link with `autofocus`, `aria-live` current status, noindex/nofollow, and local-time labeling.
- Apply `ProtectTrackingResponse`: `private, no-store`, `Pragma: no-cache`, `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex, nofollow`, and `nosniff`.
- Throttle at 30 requests per minute per IP + shop slug through a named `public-tracking` limiter.

### Context

F06-03 is the customer-facing tracking page. It must work without an account, without JavaScript, and without exposing private repair data. The token is a bearer credential, so the page must not leak it through caches, referrers, indexes, or logs. A later label edit must not rewrite history; the event snapshots written in F04/F05 are the public source of truth.

### Alternatives considered

- Read the current status dictionary for the current label. A later owner edit would rewrite what the customer saw.
- Return JSON and render client-side. The page must work with JavaScript disabled and stay small.
- Include the repair reference or status key. The public contract does not need them and they aid enumeration/linkage.
- Cache the page publicly. Tokens are bearer secrets and status changes must appear on refresh.
- Long token lifetimes with no rotation. Rotation/revocation arrive in F06-05.
- Use the default 404 page without a generic message. That is acceptable; the page returns 404 before rendering shop data.
- Run a broad global rate limit. Per-IP+shop keeps one shop's traffic from exhausting another's budget.
- Use UTC-only display. Customers need a local label; UTC remains in the machine-readable attribute.

### Why this was selected

The already-snapshotted public event labels give a stable, private-data-free timeline. Resolving the current token by digest keeps plaintext out of storage. One tenant transaction gives a consistent repair/event read while forced RLS applies. Server rendering and same-origin CSS keep the page light and JavaScript-independent. The privacy headers and throttling close the obvious bearer-URL leakage paths.

### Revisit when

- F06-04 adds the staff tracking-link endpoint and F06-05 rotation/revocation.
- F06-06 expands public privacy/log-scrubbing coverage.
- Shops need a configurable timezone beyond `SHOP_TIMEZONE`.
- The timeline needs pagination for very old repairs.
- Public pages need a refresh interval or service-worker integration.
- Tracking links need expiry or one-time access.
- The page needs structured data, maps, or contact actions.

## ADR-045 - Authorized tracking-link sharing with trusted-origin URLs

### Decision

Add `GET /api/counter/v1/shops/{shopSlug}/branches/{branchId}/repairs/{repairId}/tracking-link`:

- Require the counter session/auth/origin middleware chain.
- Resolve an enabled shop, active route branch, and live branch access through `CounterFeed`/`ShopAccessResolver`.
- Load the repair in that branch; missing/cross-branch/cross-shop repairs return a generic 404.
- Load the current token for that repair and reveal its plaintext only inside the authorized response.
- Build the URL with `TrackingLinks` from the trusted `app.url`, never from the request `Host`/`X-Forwarded-Host`.
- Return only `repair_id` and `url`.
- Apply `ProtectTrackingResponse` (`private, no-store`, no-referrer, noindex, nosniff) and a 60/min limiter.
- Do not audit or log the token; no client persistent-storage contract is changed by this endpoint.

### Context

F06-04 lets staff copy/share the customer link without exposing tokens in the counter's normal detail/receipt payloads. The link is a bearer credential, so URL construction must not be host-injection-prone and the response must not be cached. The counter already has branch/shop authorization and RLS; reuse them rather than adding another access path.

### Alternatives considered

- Build the URL with `route()` from the current request. A spoofed `Host`/proxy header could change the origin.
- Return the token alone and let the client build the URL. The client would need the trusted origin and could persist the bearer value.
- Include the link in repair detail. Sensitive link sharing must be an explicit staff action.
- Serve the link from the public shop entry without auth. That would expose every token to anyone who knows a shop slug.
- Audit the link with the token or full URL. Audit must not become a token store.
- Add signed URLs. The counter already uses session/CSRF auth; signing would add a second credential layer without a current need.
- Cache the response at the edge. Bearer links must not be stored in shared caches.

### Why this was selected

The endpoint is a thin authorized projection over the existing token store. `app.url` is the single trusted origin for generated links, and the sensitive-response headers remove cache/referrer leakage. Keeping the link out of detail/receipts preserves the explicit sharing boundary and the existing minimal payloads.

### Revisit when

- F06-05 adds rotation/revocation and the link endpoint must handle old tokens.
- The counter needs a copy/share UI or QR code.
- Production sits behind a proxy where `app.url` must be generated differently.
- Links need expiry, one-time access, or signed delivery.
- Staff sharing needs an audit event with safe metadata.
- The counter must keep links out of memory/state beyond an explicit action.

## ADR-046 - Owner-only tracking-link rotation and revocation

### Decision

Add `App\Tracking\TrackingTokenManager`:

- `rotate(Repair $repair, User $actor)` and `revoke(Repair $repair, User $actor)` open one database/tenant transaction.
- Lock the repair row first, then resolve owner access through `ShopAccessResolver`; a non-owner gets `AuthorizationException`.
- Lock the current token row (`rotated_at` and `revoked_at` null) before changing it.
- Rotation sets the old token's `rotated_at`, inserts one new token, and audits `tracking.token.rotated` (or `tracking.token.issued` if the repair had no current token).
- Revocation sets `revoked_at`, audits `tracking.token.revoked`, and is idempotent when no current token exists.
- Audit rows contain only safe field names and summaries; no plaintext, digest, or full URL.
- The existing partial unique index `(shop_id, repair_id) WHERE current` backs the single-current-token invariant.

Add the owner shop-panel page `/shop/{tenant}/tracking-links`:

- Lists the 50 most recently updated repairs with reference, device summary, staff status, version, and active-link state.
- Owner-only panel; rotate/revoke actions call the manager and confirm before changing a link.
- A rotated URL is displayed once on the page for copy/share.
- The page reads repair/token data inside `TenantContext`, so direct Livewire tests and normal panel requests both respect RLS.

Public resolution already filters current tokens, so an old or revoked link fails generically without changing the public error contract.

### Context

F06-05 needs an owner recovery path when a link is leaked, lost, or must be stopped. Rotation must never leave two working links, and revocation must take effect immediately. Two owners/tabs could rotate at once, so the repair row lock serializes rotations before the current-token row is touched. The owner panel already has tenant middleware and is the right place for this privileged action.

### Alternatives considered

- Rotate by inserting a new token without locking the repair or old token. Two tabs could insert two current rows or rotate the wrong row.
- Delete the old token. Historical evidence and audit linkage would be lost; `rotated_at`/`revoked_at` preserve it.
- Rely only on the partial unique index. It prevents two current rows but would surface a database error instead of a clean rotation.
- Allow front desk to rotate/revoke. The public link is an owner-level operational credential.
- Revoke by clearing the ciphertext only. The digest would still resolve unless the status columns are updated; use explicit timestamps.
- Put the action only in an Artisan command. Owners need a panel path; commands can be added later for support.
- Show the new link permanently on the page. A bearer link should be shown once after rotation.
- Audit the full URL/token. Audit would become a token store.

### Why this was selected

The repair lock gives a serialization point for all rotations of one repair, while the partial unique index remains a final database guard. Explicit rotated/revoked timestamps make old links fail without deleting history and keep audit/recovery possible. The owner-panel actions use the same service and tenant boundary as the API, and the one-time URL display avoids persisting a bearer credential in the page.

### Revisit when

- F06-06 expands public privacy/log scrubbing.
- Owners need a link history, restore, or expiry policy.
- The panel needs repair search/pagination beyond the 50 most recent.
- Support staff need a platform-only rotation path with separate authorization.
- True multi-process concurrency tests become practical in CI.
- The counter should display link state or trigger rotation from a repair detail.

## ADR-047 - Public tracking privacy baseline

### Decision

Apply explicit public privacy protections:

- `ProtectPublicPageResponse` on the shop entry: `private, no-store`, `Pragma: no-cache`, `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex, nofollow`, `nosniff`.
- Keep `ProtectTrackingResponse` on the token timeline and counter link response.
- Add `Referrer-Policy: no-referrer` and `X-Robots-Tag: noindex, nofollow` to the content-digested logo derivative while retaining its immutable cache.
- Rate-limit:
  - Shop entry: 60/min per IP + shop.
  - Tracking timeline: 30/min per IP + shop.
  - Logo derivative: 120/min per IP.
  - Counter tracking-link response: 60/min.
- Extend log/exception redaction for `/s/{slug}/t/{token}` and `/invite/{token}` paths, in addition to query terms and existing secret patterns.
- Keep public labels as escaped text, render server-side without JavaScript, and use only same-origin Vite assets.
- Verify asset origins, no third-party analytics/fonts/CDNs, headers, throttles, and token-free audit in tests.

### Context

F06-06 is the privacy close-out for public tracking. The tracking URL is a bearer credential; public pages must not be cached, indexed, or leak through referrers. The logo is intentionally cacheable because its path is content-addressed, but it still should not send referrers or invite indexing. Public labels and assets must stay plain text and first-party.

### Alternatives considered

- Apply `no-store` to the logo derivative. This would defeat the immutable content-digest cache and increase bandwidth.
- Rely only on HTML meta tags. HTTP headers and server responses matter for caches, proxies, and non-HTML clients.
- Rely only on the default 404 page for token failures. The tracking controller already returns 404 before rendering; tests keep it generic.
- Global rate limits. Per-IP+shop limits prevent one shop's traffic from exhausting another's.
- Redact only query terms. Tokens also appear in path segments in logs/errors.
- Use a third-party font or analytics package. It adds privacy, availability, and performance risk without a pilot need.
- Add client-side rendering for refresh. A server refresh link works with JavaScript disabled and keeps the payload small.

### Why this was selected

The header set covers the bearer-link surfaces while preserving the logo's intentional cache. The limiter scopes abuse to the visitor and shop. Path redaction closes the token-in-URL leak that query redaction alone misses. Server-rendered, same-origin, text-only pages keep the privacy surface small and testable.

### Revisit when

- F06-07 verifies the staff-to-guest handoff in a browser and closes Phase 06.
- F07 adds the counter UI and service-worker caching; ensure authenticated data stays out of Cache Storage.
- Production ingress/access-log redaction is configured.
- A CDN or object store serves logos with different cache/referrer behavior.
- Public pages need analytics, localization, or third-party assets.
- Token paths need a different redaction pattern or token format.

## ADR-048 - Dedicated TypeScript counter entry and browser test scripts

### Decision

Add a dedicated counter front-end entry:

- Vite inputs: `resources/counter/counter.css` and `resources/counter/main.ts` alongside the existing public entry.
- Strict TypeScript via `tsconfig.json` (`strict`, `noEmit`, bundler resolution, DOM libs, Node/Vite types).
- Native view modules under `resources/counter/views`; `main.ts` only checks the root and mounts, `app.ts` owns mounting, and `shell.ts` returns the view HTML.
- A separate Tailwind counter CSS bundle under `resources/counter/counter.css`.
- Public `GET /counter` renders a data-free shell with `#counter-root`, a loading state, and a no-JS fallback. It does not require auth or load shop/repair data.

Add test scripts:

- `npm run typecheck` runs `tsc --noEmit`.
- `npm run test:unit` runs Vitest over `tests/js`.
- `npm run test:e2e` runs Playwright over `tests/e2e`, using the host Chrome channel, a 360x800 viewport, and a PHP dev-server webServer.
- `npm run check` runs typecheck, unit tests, and the production build.

Keep Filament and its assets out of both Vite entries. Filament continues to publish its own ignored assets.

### Context

F07-01 starts the online counter surface. The counter must be installable/offline-capable later, so its bundle and data boundary should stay separate from the owner/shop panels. A generic shell can be cached without exposing authenticated data. Strict TypeScript and unit/browser scripts give later counter tasks a repeatable front-end quality gate.

### Alternatives considered

- Use Blade with inline JavaScript. This does not scale to offline state, IndexedDB, and sync.
- Add a full front-end framework. The counter is a small PWA surface; native modules keep the bundle and dependency surface smaller.
- Reuse the public Vite entry. The public landing and counter have different caching, CSS, and future service-worker needs.
- Bundle Filament CSS/JS into the counter. It is large, panel-specific, and must stay isolated.
- Use Playwright's downloaded Chromium. The host already has Chrome; using the channel avoids an extra browser download and matches the local verification environment.
- Add no browser test yet. The shell route is the first stable counter surface; a small Playwright check catches mount/asset regressions.
- Put initial data in the shell. The shell must stay data-free and cacheable; F07-02 adds authorized startup.

### Why this was selected

The separate entry isolates the counter's future offline code and CSS from both public pages and Filament. Native view modules keep the first bundle under 1 KB of JS. A public data-free shell is safe to cache while the startup flow is built. Vitest covers pure view logic cheaply, and Playwright verifies the real route in Chrome at the target mobile width.

### Revisit when

- F07-02 adds scoped startup and needs a state/store module boundary.
- F07-05 adds the detail view and needs shared components.
- F07-06 adds IndexedDB and service-worker/virtual modules.
- The counter UI adopts a framework or component library.
- Playwright needs a downloaded browser in CI or a different channel.
- The shell moves under `/counter/` with a trailing slash or a locale prefix.
- Counter CSS or JS grows enough to need code splitting.

## ADR-049 - Scoped counter startup and selection

### Decision

Replace the static counter mount with `CounterController` and a small native state model:

- Startup calls `GET /api/counter/v1/session`, then `GET .../bootstrap` for the selected active branch.
- States: `loading`, `unauthenticated`, `no_membership`, `ready`, and `error`.
- Pick the stored shop/branch if it is still authorized; otherwise fall back to the first shop/branch.
- Store only `{shopSlug, branchId}` per user in `sessionStorage`. Never store bootstrap/repair/customer data there.
- A persistent header shows the signed-in identity implicitly through the current shop/branch scope and a sign-out button.
- Switching shop or branch clears the previous bootstrap before the next request, renders a loading state, and ignores stale responses with a scope version counter.
- Sign-out POSTs `/logout` with the session CSRF token, clears the per-user selected scope, and renders the sign-in state even if the server session already expired.
- `no_membership` covers empty shop scope; `error` covers bootstrap failure and offers retry.
- All server-provided labels are HTML-escaped before insertion.

Use a `CounterApi` port and `ScopeStorage` interface so Vitest can exercise startup, switching, retry, and sign-out without a live backend. Playwright verifies the real anonymous shell at 360x800; a one-off Chrome run verifies the authenticated multi-shop flow.

### Context

F07-02 turns the public shell into a real authenticated counter entry. Staff can belong to multiple shops and have different branches; a failed or revoked bootstrap must not leave the previous branch's data on screen. Sign-out must clear local scope and return to the login flow. The counter is not offline-capable until later tasks, so only the selected scope may persist now.

### Alternatives considered

- Store the whole session/bootstrap in localStorage. This would leave tenant/repair data on shared devices before the offline design exists.
- Trust a stored shop/branch forever. Authorization can change; always resolve against the fresh session.
- Keep the previous bootstrap visible during a switch. This can show the wrong branch's data.
- Use cookies for the selected scope. The server must not trust a browser-selected scope as authorization; `sessionStorage` is only a convenience.
- Build a framework/store dependency. The state is small and native modules are sufficient.
- Hide sign-out in the Filament panel. The counter needs its own session handoff.
- Show a generic error for every bootstrap failure. A 401/419 should return to sign-in; 403/404 should prompt scope review.
- Insert server labels with `innerHTML` unescaped. Shop/user names are data and must be escaped.

### Why this was selected

The controller centralizes scope transitions and clears data at the right boundary. A per-user sessionStorage key keeps selection convenient without persisting operational data. The API port and storage interface make the state machine testable without network flakiness. The persistent header keeps the active branch visible, and the stale-response guard prevents rapid switching from showing an older branch.

### Revisit when

- F07-03 adds the repair queue and shared state.
- F07-06 adds IndexedDB, leases, and per-scope offline data.
- The counter needs remembered branch selection across browser sessions/device profiles.
- Staff need an explicit shop-switching screen rather than inline selects.
- Sign-out must also clear service-worker caches or IndexedDB.
- The counter adopts a router or global store.

## ADR-050 - Counter repair queue with local filtering

### Decision

Render the queue from the authorized bootstrap `recent` projection:

- Show reference, device summary, staff status label, version, and local updated time.
- Use the bootstrap status dictionary for labels and filter options.
- Add a search field and status filter that hide rows locally; no server search request is made.
- Update the visible count as filters change.
- Show distinct states:
  - Empty branch: `No repairs in this branch yet.` with the New intake action.
  - Non-empty branch with no filter matches: `No repairs match this search or status filter.` with Clear filters.
- Keep a New intake action and per-job links as explicit F07-04/F07-05 placeholders that show a notice.
- Reset queue search/filter/notice on a shop or branch switch.
- Use native anchors/buttons/inputs with 44 px minimum targets, keyboard focus styles, and a single-column 360 px layout.
- Do not persist queue data; only the selected scope remains in `sessionStorage`.

Pure `matchesQueue()` logic is unit-tested, and controller tests cover search, filter, clear, empty-branch, and placeholder behavior.

### Context

F07-03 gives staff the first operational counter screen. The bootstrap already returns a capped, branch-scoped working set, so the queue should render that projection without another API call. Staff need a fast local search/filter while offline later, and the UI must distinguish "no repairs in this branch" from "nothing matches the current filter." Detail and intake actions are placeholders until their dedicated tasks.

### Alternatives considered

- Query the server on every search/filter keystroke. This adds latency and server load for data already in the working set.
- Hide the distinction between empty-branch and empty-filter. Staff would not know whether to create a job or clear filters.
- Persist the queue in localStorage/sessionStorage. Operational data must not persist before the offline design/lease rules.
- Use a table. Cards/rows with large touch targets are clearer at 360 px.
- Build intake/detail inline. F07-04/F07-05 own those flows.
- Store status labels only as keys. Staff should see the shop's configured labels.
- Keep the old scope's search/filter on switch. A scope switch should reset the working view.

### Why this was selected

The queue is a direct, bounded projection of authorized bootstrap data, so it stays consistent with the branch cursor and requires no new endpoint. Local filtering is instant and will continue to work offline. Distinct empty states and placeholders make current behavior explicit without pretending unfinished flows work. Native controls keep the mobile/keyboard surface small and accessible.

### Revisit when

- F07-04 adds the intake form and makes New intake functional.
- F07-05 adds detail/status changes and makes job links functional.
- F07-06 adds IndexedDB/offline queue persistence and sync state per row.
- The working set needs virtualized lists, pagination, or server-side search.
- Staff need saved filters or sorting preferences.
- The queue needs bulk actions or status-change shortcuts.

## ADR-051 - Counter intake form and command submission

### Decision

Add a native intake form view and controller flow:

- Sections: Customer, Device, Fault, SMS.
- New/existing customer and new/existing device modes. Existing selection uses IDs until the lookup screen arrives.
- Client-side required/length/SMS-recipient checks for fast feedback; the server remains authoritative.
- Inline field errors, `aria-invalid`, focus on the first invalid field, and a general error slot.
- Generate `op_id` and `repair_id` in the browser, post the bounded intake envelope through `CounterApi.command()`, and use the server-issued CSRF token.
- Disable the submit button and ignore repeat submits while a command is pending.
- On success, show a receipt notice, return to the queue, and reload the current branch bootstrap.
- On 422, map server fields to form fields; on 401/419 return to sign-in; on 403/404 show an access/scope message; other failures show a bounded retry message.
- Keep drafts and commands in memory only; no localStorage/sessionStorage/IndexedDB repair data.

### Context

F07-04 is the first counter write surface. It must produce the same command envelope and reuse the same server validation/atomic intake as the API tests. Staff need fast inline feedback without a page reload, but client checks cannot replace the server's tenant, ownership, phone, or SMS rules. A pending command must not be submitted twice.

### Alternatives considered

- Submit standard HTML form posts to a Blade route. This bypasses the JSON command/receipt contract and duplicates backend handling.
- Build a client-side state framework. The form is small; native DOM/controller code is sufficient.
- Trust client validation only. Server validation still enforces ownership, E.164, branch access, and command envelopes.
- Keep the form after success. The queue gives immediate confirmation and the new row.
- Reuse the same operation ID for a corrected form. The old failed command is not a success; a new submission needs a new ID. Retrying an identical unknown-outcome command is a later sync concern.
- Persist drafts now. Offline storage/lease rules arrive in F07-06.
- Use browser `required` validation only. It cannot express cross-field SMS/phone or authorized existing selection rules.
- Hide the error state behind a generic toast. Field-level and first-invalid focus are required for efficient correction.

### Why this was selected

The form posts the same bounded envelope as the API contract and relies on the server for tenant/ownership/phone rules. Client checks improve speed without weakening security. The controller keeps the pending state explicit and prevents duplicate writes. A receipt notice plus queue reload makes success visible and uses the existing bootstrap feed instead of maintaining a second local data model.

### Revisit when

- F07-05 adds detail/status changes and needs shared repair state.
- F07-06 adds drafts, IndexedDB, and queued operations.
- F07-07 adds online customer/device lookup and replaces ID entry.
- The form needs photos, attachments, or money fields.
- The counter adopts a router/framework or richer validation library.
- SMS consent requires explicit separate capture beyond the current preference checkbox.


## ADR-052 - Counter job detail and versioned status changes

### Decision

Extend the repair detail projection with `latest_event`:

- Public event label, repair version, and UTC timestamp from the immutable event snapshot.
- Keep the existing reference, status key/staff label, version, device, customer, complaint, SMS flag, allowed transitions, and update time.

Add the counter detail screen:

- Load through `GET /shops/{shopSlug}/branches/{branchId}/repairs/{repairId}`.
- Show the staff projection, latest public event, and one action per server-approved next status.
- Use the detail response version as `expected_version` for each `set_status` command.
- Generate a new operation ID per attempt; disable every transition action while a command is pending.
- On success, show the receipt notice, silently refresh detail and bootstrap so the queue and allowed actions stay current.
- On `409 VERSION_CONFLICT`, read `error.details.current_version`/`current_status`, show the attempted status/version beside the server values, keep the action set visible, and offer Reload latest.
- On `422`, explain that the server rejected the transition and ask the operator to reload.
- On `403`/`404`, explain the access/scope change without discarding the screen; `401`/`419` returns to sign-in.
- Do not add the tracking-link copy/share action yet; F07-06 owns transient token handling.

### Context

F07-05 is the counter's status-change surface. Staff need the current server version, not a stale queue row, because two devices can change the same repair. The server remains authoritative for transitions and version checks. A conflict must preserve what the operator tried while showing the current server state, and a forbidden/out-of-scope change must be explained without exposing another branch's data.

### Alternatives considered

- Optimistically update the status before the server accepts. This hides conflicts and can show a false state on a shared counter device.
- Retry automatically with the newly reported version. That could apply a change the operator no longer intends.
- Hide the conflict screen and return to the queue. The operator would lose context and might repeat the action blindly.
- Use a queue row version. Queue rows can be stale; always fetch detail before a versioned change.
- Show every status and let the server reject invalid ones. Server-approved transitions reduce failed commands and make the mobile surface smaller.
- Put the public tracking link/copy in this task. F07-06 owns the sensitive link action and transient token rules.
- Persist detail data. Offline persistence and lease rules arrive later.
- Use a modal for status changes. Inline actions keep the current version and intent visible.

### Why this was selected

The detail route already returns an authorized, bounded staff projection. Adding the latest immutable event gives the operator the customer-facing context without a second request. Reusing server-approved transitions and the shared command handler keeps the transition graph, audit, and version checks in one place. The conflict panel preserves intent while the silent refresh keeps the next action aligned with the server. Keeping the link/copy action out avoids exposing a bearer token before the dedicated F07-06 design.

### Revisit when

- F07-06 adds copy/share, transient token state, and post-intake link feedback.
- F07-07 adds keyboard/mobile end-to-end scenarios.
- The counter needs a full event timeline in the staff detail.
- Status changes need a confirmation step, reason note, or bulk actions.
- Conflicts should offer a one-click "apply with latest version" action.
- Detail data moves into IndexedDB/offline sync.


## ADR-053 - Transient tracking link copy/share and post-intake feedback

### Decision

Add a `Customer tracking link` panel to the counter job detail:

- Fetch the link only on an explicit `Get tracking link` action through the existing authorized counter tracking-link route.
- Keep the URL in `CounterController` memory only. Clear it when opening another detail, returning to the queue, switching shop/branch, or signing out.
- Never write the URL/token to `localStorage`, `sessionStorage`, or IndexedDB. The only persisted counter value remains the selected shop slug/branch ID.

Share behavior:

- Try `navigator.clipboard.writeText` after fetching. On success, show `Tracking link copied. It is shown only on this screen.`
- If the Clipboard API is missing or permission is denied, keep the readonly URL visible and show a manual-copy instruction with a `Copy link` retry.
- If `navigator.share` exists, show a `Share…` button. Invoke it only on that click with the stored URL; ignore `AbortError`, and fall back to the visible URL for other failures.
- Use `role="status"`/`aria-live="polite"` for feedback and select the URL on focus.

Post-intake behavior:

- After an accepted intake, open the new repair detail with a saved/share notice instead of returning to the queue.
- Refresh the queue bootstrap silently so the new row is present when the operator goes back.
- Keep the receipt reference in the notice; do not include the token.

The server builds the URL from trusted `app.url`; the client never constructs or rewrites the origin.

### Context

F07-06 is the operational handoff from the counter to the customer. The link is a bearer credential, so the counter must not persist it or place it in the cached shell. Staff need a quick copy path, but clipboard permission can be denied, native share is not available on every browser, and the URL must remain usable for manual sharing. Opening the new repair detail after intake makes the share action available immediately while preserving the receipt confirmation.

### Alternatives considered

- Fetch and show the link automatically on every detail load. This exposes the bearer token without an explicit sharing intent.
- Put the link in the queue/receipt payload. Receipts stay minimal and replay-safe; link sharing is a separate sensitive action.
- Persist the link for offline use. Offline storage/lease rules do not exist yet, and a bearer token in IndexedDB is a larger exposure.
- Return the token and let the client build the URL. The server owns the trusted origin.
- Use only `navigator.share`. Desktop/older browsers may not support it, and the user can decline.
- Use only `navigator.clipboard`. Permission can be denied or the API can be absent.
- Show a modal. The inline panel keeps the repair context, version, and status visible.
- Stay on the queue after intake and hide the link until the operator opens detail. The new detail immediately confirms the saved repair and exposes the share action.
- Add an extra "share" audit event with the URL. Audit must not store bearer values; the existing token issuance/rotation audit remains token-free.

### Why this was selected

The link is fetched only when needed and held in memory, which keeps the cached shell and persisted scope free of the bearer value. The clipboard-first flow is fast, while the readonly field is a reliable fallback for denied permissions and unsupported browsers. Native share is additive, not required. Opening the accepted repair detail gives immediate, contextual feedback and uses the same authorized detail/link routes already covered by tests.

### Revisit when

- F07-07 adds keyboard/mobile end-to-end checks, including clipboard permission and share behavior.
- F07-08 adds the service worker/offline shell; ensure the link panel is never cached with a token.
- The counter needs a QR code, SMS handoff, or printed receipt link.
- Native share becomes the primary path on the pilot phones.
- Link expiry or one-time access changes the copy/share contract.
- The queue needs a quick-share action without opening detail.
- A production proxy changes how `app.url` is configured.


## ADR-054 - Deterministic browser fixtures and the Phase 07 gate

### Decision

Run the committed browser suite through `npm run test:e2e` -> `scripts/run-e2e.sh`:

- Require the same PostgreSQL test credentials as `setup-test-database.sh`.
- Reset the isolated `repair_smart_test` database, seed fixtures, build, run Playwright, then reset the database again on exit.
- Run `tests/e2e/seed.php`, which refuses any database name not ending in `_test`, creates the Alpha/Beta fixtures with a generated E2E password, sets a long diagnosing staff label, seeds one Alpha Main repair, and writes the generated test password plus branch metadata to the ignored `storage/framework/testing/e2e-fixtures.json`.
- Start `php artisan serve` on port 8010 with `DB_DATABASE=repair_smart_test` and `APP_URL=http://localhost:8010`, so browser origin checks and generated tracking URLs match.
- Use Chrome at 360x800 with clipboard permissions, one worker, and serial execution because the suite shares one database.

Add three Playwright flows:

1. Owner: sign in, select Alpha Main, keyboard-order check, keyboard intake, status update, long-label/no-overflow check, clipboard copy, fresh guest tracking, queue return, logout.
2. Front desk: only Alpha Main appears; direct Annex bootstrap is 403; keyboard search/filter/clear works.
3. Anonymous: shell shows sign-in at 360 px with no tenant data.

The Phase 07 gate is recorded in `docs/verification-and-release.md` with the full local suite, 29 Vitest tests, and 3 Playwright tests. CI remains deferred under ADR-014.

### Context

F07-07 needs repeatable evidence from the compiled build, not one-off scripts. The browser suite creates and changes repairs, so it cannot rely on a developer's local database. The existing test database already exists for PHPUnit; resetting it before and after E2E keeps both suites isolated. Matching `APP_URL` to the E2E port is required because the counter API enforces same-origin requests and tracking links are generated from `app.url`.

### Alternatives considered

- Seed the local development database. It is destructive and can expose a developer's data.
- Use PHPUnit transactions inside Playwright. Browser requests run in separate processes and cannot share the test transaction.
- Seed on every test. Ordering and duplicate shops make this brittle; one deterministic seed plus serial tests is simpler.
- Use a random fixture password without a metadata file. Tests could not log in reliably.
- Reuse port 8000. A developer server can already be running with the wrong database; port 8010 avoids accidental reuse.
- Run tests in parallel. They share a queue and status versions; serial execution is deterministic.
- Skip the database reset on failure. The next PHP run could collide with seeded slugs; the cleanup trap always resets.
- Put E2E in the deferred CI job now. The owner's GitHub billing issue still prevents any workflow from starting; the script and evidence are ready for CI when it returns.

### Why this was selected

The browser suite is repeatable, refuses to touch non-test databases, and exercises the real compiled bundle, session/CSRF chain, tenant authorization, command receipts, clipboard, and public tracking. Serial execution with one seed removes flakiness. The cleanup trap leaves the test database ready for PHPUnit, so `composer test` and `npm run test:e2e` can run back to back.

### Revisit when

- CI can run workflows again; add an E2E job with PostgreSQL, Chrome, and the test-database setup.
- The suite grows enough to need per-worker databases or parallel projects.
- A different trusted port/origin is used for staging or CI.
- Native share needs a real-device test.
- Offline/service-worker flows arrive in Phase 08 and need storage-state controls.
- Fixture metadata should move to a structured JSON schema or Playwright project fixture.
- Test data retention or cleanup policy changes.


## ADR-055 - Versioned IndexedDB storage with one active scope

### Decision

Add `resources/counter/storage.ts` with database `repair-smart-counter`, schema version 1:

- `metadata` (schema version, active scope key), `scopes`, `summaries`, `drafts`, `commands`, `receipts`, and `cursors`.
- Scoped key format `userId|shopId|branchId`, with record keys adding the record ID.
- A `scopeKey` index on summaries, drafts, commands, and receipts.
- `openScope()` writes the scope record, schema version, and active scope key in one transaction, then makes that scope the only active namespace in memory.
- `closeScope()` clears the active pointer but retains records for recovery. `clearScope()` deletes only the active scope.
- Typed methods for summaries, drafts, commands, receipts, cursors, metadata, estimate, and persistence requests.
- `CounterStorageError` with bounded codes (`UNAVAILABLE`, `BLOCKED`, `QUOTA_EXCEEDED`, `SCOPE_REQUIRED`, `SCOPE_MISMATCH`, `FAILED`) and recovery-oriented messages.

Integrate the store with the counter controller:

- After a session scope is resolved, open the matching user/shop/branch namespace. A storage failure keeps the counter online, shows a storage banner, and disables draft persistence.
- Autosave a typed intake draft after a short debounce. A failed draft write keeps the form values in place and shows the error; it does not re-render or clear the form.
- Delete the draft after an accepted intake. Cancel pending draft timers when submitting, leaving the form, switching scope, or signing out.
- Close the active storage scope on sign-out. Do not clear stored data yet; F08-08 owns logout/revocation cleanup.

Keep summaries, commands, receipts, and cursors in the schema for F08-02 through F08-07; F08-01 does not render cached summaries or run sync.

### Context

Phase 08 needs a durable, typed browser store before leases, offline drafts, queued commands, or sync can exist. Data must never bleed between staff identities, shops, or branches, including on shared counter devices. The schema also needs a migration path and explicit quota/unavailable handling because browser storage can fail or be cleared. The intake form is the first write surface, so a storage failure must not discard what the operator typed.

### Alternatives considered

- Use `localStorage` or `sessionStorage`. They are synchronous, string-only, size-limited, and already hold the small scope selection; IndexedDB is the right store for structured queues and summaries.
- Create one database per shop/branch. Connections and migrations multiply, and cleanup/versioning becomes harder.
- Use one global object store without scope keys and filter in memory. Easy to query the wrong scope; explicit scope keys and indexes make isolation visible.
- Store the active scope only in memory. A reload would lose the namespace pointer; persist it in metadata and still resolve authorization against a fresh session.
- Delete stored data on sign-out. Pending writes may need recovery; F08-08 owns explicit discard/recovery rules.
- Load and render cached summaries now. F08-02 owns bootstrap persistence and lease readiness; F08-01 only establishes the schema and draft path.
- Ignore storage errors. The operator would think a draft or offline queue was saved when it was not.
- Autosave on every keystroke without debounce. This creates excessive transactions and can interleave with navigation.
- Keep a pending draft timer after submit. A completed intake could re-create a stale draft; timers are cancelled at every boundary.

### Why this was selected

The scope-prefixed keys plus a single active scope make cross-branch reads explicit and testable. Version 1 creates a forward-compatible base for later stores/migrations without binding the UI to unfinished sync. Normalized storage errors let the controller keep online work available while telling the operator when drafts cannot be saved. Debounced autosave plus timer cancellation keeps the first write path useful without creating stale data after success or navigation.

### Revisit when

- F08-02 adds bootstrap/lease readiness and chooses which summaries to prune.
- F08-03 adds draft restore/optimistic views and may change the draft payload.
- F08-05 adds single-writer claims and may add a store/index.
- F08-07 adds conflict resolution records.
- F08-08 adds synchronized-data clearing, pending-queue locking, and recovery confirmation.
- Schema version 2 adds migrations; test old-version records through the upgrade path.
- Storage quotas or browser APIs require a different estimate/persistence policy.


## ADR-056 - Bootstrap persistence, 24-hour lease, and read-only offline fallback

### Decision

Persist the full authorized bootstrap snapshot in the active IndexedDB scope:

- `saveBootstrap()` writes the capped summaries, cursor, lease, readiness, and metadata in one transaction over `summaries`, `cursors`, and `metadata`.
- Keep at most 100 repair summaries per scope.
- Store the full bootstrap (shop/branch, settings revision, status dictionary, transitions, brand, recent summaries, server time, lease expiry) so the queue can render offline.
- Store `bootstrapReady=true` and `precacheReady=false` separately; Phase 10 owns pre-cache readiness.

Lease and clock rules:

- `clockFloor` is the maximum of the previous floor, the server time, and the capture time.
- A record is `valid` when `leaseExpiresAt` is in the future and the current time is not more than five minutes behind `clockFloor`.
- Return `expired` at/after expiry, `clock_rollback` for an obvious rollback, and `missing` when no bootstrap is stored.

Controller behavior:

- After an online bootstrap succeeds, save the snapshot and show `offline=false`.
- If the bootstrap request fails for a network/server reason and a valid local snapshot exists, open it with `offline=true`, a last-synced banner, and read-only queue/intake/status actions.
- If the lease expired or the clock rolled back, show a reconnect message instead of local data. Do not delete stored commands.
- Online storage failure keeps the online queue available with a storage banner.
- Missing bootstrap never opens a local working set.

### Context

Phase 08 needs a truthful offline starting point. The queue already renders from the bootstrap working set, so the whole snapshot must be available locally, not just summary rows. The lease is a device UI control, not a replacement for server authorization; it bounds stale access when a device is offline. Expiry must not destroy queued work that may still be recoverable. The pre-cache flag stays separate because the service worker/install flow is Phase 10 and must not be confused with a saved working set.

### Alternatives considered

- Store only summaries/cursor. The queue would lack status labels, transitions, branding, and settings revision offline.
- Derive the lease locally from capture time. The server-provided expiry is the contract; the local floor only detects obvious clock manipulation.
- Use `Date.now()` alone for rollback detection. A clock set far back would extend local access; the observed server/capture floor catches it.
- Allow offline intake/status writes now. The queue/sync runner and dependent ordering do not exist yet; read-only offline is safer.
- Delete commands on lease expiry. Queued work may be recoverable after reauthentication; F08-08 owns locking/discard rules.
- Fail online startup when storage fails. The online counter should remain usable with a clear warning.
- Keep unlimited summaries. The working set is bounded by the server, and 100 matches the bootstrap contract.
- Treat pre-cache readiness as bootstrap readiness. Pre-cache is a separate install/update concern.

### Why this was selected

Saving the complete authorized snapshot gives the offline queue the same labels and transitions as the online screen. The lease/floor pair provides a bounded, testable stale-access window without pretending it revokes server permissions. Read-only fallback prevents unqueued writes while still letting staff view the current branch. Keeping commands separate from lease state preserves recoverable work for the later sync/recovery tasks.

### Revisit when

- F08-03 enables offline intake drafts and needs to mark local-only jobs.
- F08-04 queues status commands with dependencies.
- F08-05 adds the single-writer sync runner.
- F08-06 reconciles receipts/deltas and may change the snapshot shape.
- F08-08 adds reauth, expiry recovery, and logout clearing.
- Phase 10 adds pre-cache readiness and service-worker version coordination.
- The 100-summary cap or 5-minute clock tolerance needs adjustment from pilot evidence.


## ADR-057 - Offline intake with an atomic pending command and optimistic summary

### Decision

Generate operation and repair UUIDs in the browser and support offline intake:

- `saveOfflineIntake()` writes, in one IndexedDB transaction:
  - Delete the scoped intake draft.
  - Put the immutable `intake` command with state `pending`.
  - Put an optimistic summary with `pending=true`, `localReference=LOCAL-<6 hex>`, status `received`, version 1, and the current time.
- The queue shows the local reference and a `Pending sync · local reference` label. Clicking a pending row explains that detail and the tracking link appear after sync; it does not open a server detail.
- If the counter is already offline and storage/lease are ready, submit bypasses the API and saves locally.
- If an online intake fails with a retryable network/5xx error, fall back to the same local write using the same operation ID. Do not fall back for validation, authorization, scope, conflict, or invariant errors.
- `saveBootstrap()` preserves pending summaries that are not present in the server working set; `mergePendingSummaries()` surfaces them ahead of server rows. A server row with the same repair ID wins.
- Keep status changes read-only offline until F08-04 adds dependent command queues.
- Keep the online path unchanged: a server receipt opens detail and deletes the draft.

Local IDs use `crypto.randomUUID()` when available, with a `crypto.getRandomValues` v4 fallback and a last-resort random fallback for constrained test environments.

### Context

The pilot's core promise is that a counter can keep working when the connection drops. Intake is the first write that must survive. The client already generates operation/repair UUIDs for the command envelope, so saving the exact command makes replay deterministic when sync arrives. An optimistic row is needed so staff can see the job immediately, but it must be clearly pending and must not expose a tracking link or detail that only the server can confirm.

### Alternatives considered

- Require a connection for intake. This defeats the offline pilot goal.
- Save a draft only. A draft cannot be replayed as an immutable command and does not prove idempotency.
- Save the command without a summary. Staff would have no visible confirmation and could resubmit.
- Generate the display reference locally as the final repair reference. The server owns the per-branch sequence; use a clearly local `LOCAL-...` reference.
- Show a tracking link for a pending job. The server has not accepted the repair or issued a token.
- Overwrite pending summaries on the next bootstrap. The local job would disappear before sync.
- Fall back to local storage for 422/409 errors. Those need correction or conflict resolution, not replay.
- Try to reuse the same operation ID for a corrected form. A new submission uses a new ID; idempotent retry applies to the same immutable command.
- Open the detail route for pending rows. The server has no record yet.

### Why this was selected

The immutable command is the source of truth for sync and matches the server's existing receipt/idempotency contract. The optimistic summary gives immediate feedback with an honest local reference and pending state. The transaction guarantees a visible job never exists without its command. Preserving pending summaries across bootstrap prevents a connection recovery from hiding unsynced work. Restricting fallback to retryable failures avoids masking user-correctable errors.

### Revisit when

- F08-04 queues status commands and needs predecessor ordering.
- F08-05 adds the single-writer sync runner.
- F08-06 reconciles accepted receipts and removes/replaces pending summaries.
- F08-07 resolves rejected intakes/conflicts.
- F08-08 adds logout/reauth recovery for pending work.
- The counter needs draft restore or explicit discard.
- Local references need a different format or per-device sequence.


## ADR-058 - Durable status commands with predecessor and version planning

### Decision

Store status commands durably before sending when device storage and the lease are ready:

- `StoredCommand` now carries `repairId`, `baseVersion`, `dependsOn`, and `expectedVersion` alongside the payload and state.
- Accepted online intake also persists an `accepted` intake command and receipt, so later statuses can use it as the accepted base.
- Status enqueue:
  - Reject a new command while an earlier command for that repair is `conflict` or `rejected`.
  - Link to the latest `pending`/`syncing` command for the repair as `dependsOn`.
  - Predict `expectedVersion` as the current detail version plus pending status commands for that repair.
- Online:
  - Persist the command, mark it `syncing`, send it, store the receipt, mark it `accepted`, and refresh detail/bootstrap.
- Offline or blocked predecessor:
  - Leave the command `pending`, update the optimistic summary to the target status/next version with `pending=true`, and show a queued notice.
- Retryable network/5xx failure:
  - Return the command to `pending`, mark the counter offline, and retain the optimistic summary.
- Conflict:
  - Mark the command `conflict`; keep the existing intent/server-value panel.
- Validation/access rejection:
  - Mark the command `rejected`; keep the correction/access message.
- `saveBootstrap()` preserves pending summaries even when the server has the same repair; `mergePendingSummaries()` lets the pending row override the stale server row until reconciliation.
- Add pure helpers in `resources/counter/commands.ts`:
  - `commandCanSend()`, `readyCommands()`, `blockingCommand()`, `predictedExpectedVersion()`, `unresolvedCommand()`.

### Context

F08-04 prepares the durable queue that F08-05 will drain. Even before a single-writer runner exists, online status changes should use the same persisted command path so a lost response or reload does not lose intent. Dependent commands must never overtake an intake or an earlier status, and unrelated repairs must continue independently. The server remains responsible for the final version check and transition graph.

### Alternatives considered

- Keep online status changes on the direct API path. A lost response would leave no local intent, and online/offline behavior would diverge.
- Send statuses immediately even when an earlier command is pending. The server would see an incorrect version or a missing repair.
- Block every repair when one predecessor is stuck. Independent jobs should continue.
- Compute `expectedVersion` only at send time from the server detail. Offline status changes have no fresh detail; store the accepted base and pending count.
- Treat conflicts as `pending`. The command would retry forever without operator resolution.
- Treat validation/access failures as retryable. They need correction or scope review, not blind replay.
- Drop pending summaries when a server bootstrap contains the same repair. The optimistic status would disappear before synchronization.
- Let pending summaries always replace server rows. This could hide a newer server version; F08-06/F08-07 must reconcile, but the current UI deliberately shows the unsynced local intent with a pending badge.
- Implement the full sync runner now. F08-05 owns single-writer claims, retry/backoff, and crash recovery.

### Why this was selected

Persisting every command before sending gives the online and offline paths one contract. Storing the base version and predecessor makes version prediction deterministic without a fresh server read. Pure ordering helpers are easy to test and will be reused by the sync runner. Marking conflicts/rejections stops dependent work from silently advancing, while per-repair dependencies keep unrelated jobs moving.

### Revisit when

- F08-05 adds the single writer and retry/backoff; it should use `readyCommands()`.
- F08-06 reconciles accepted receipts and removes optimistic pending summaries.
- F08-07 adds conflict/rejection resolution and may change the unresolved rule.
- F08-08 adds reauthentication and pending work locking.
- The queue needs reasons/notes on status commands or bulk status actions.
- Version prediction must account for accepted commands not yet reflected in the local detail version.


## ADR-059 - Single-writer sync runner with lease fencing and retry backoff

### Decision

Add `resources/counter/sync.ts`:

- Use the Web Locks API (`repair-smart-sync:<scopeKey>`) when available, wrapping the run.
- Always claim an IndexedDB metadata lease:
  - Key `sync_lock:<scopeKey>` with owner, expiry (30 seconds default), and a monotonically increasing fence persisted under `sync_fence:<scopeKey>`.
  - A second owner cannot claim an unexpired lease. Releasing clears the lock but keeps the fence counter.
- Add command fields `attempts`, `nextAttemptAt`, and `claimFence`.
- `updateCommandState()` verifies the current lock when a claim is supplied and throws `SYNC_LEASE_LOST` for a stale fence.
- On claim, reset any leftover `syncing` commands to `pending`; server receipts make replay safe.
- Drain `readyCommands()` FIFO:
  - Mark `syncing` with the claim.
  - Send with the same operation ID.
  - Store the receipt, mark `accepted`, and write a non-pending summary.
  - On `401`/`419`, return pending and stop with `auth_expired`.
  - On conflict, mark `conflict` and continue with other repairs.
  - On `422`/`403`/`404`, mark `rejected` and continue.
  - On network/5xx, increment attempts, set a deterministic `nextAttemptAt` (`2s * 2^attempts`, capped at 60s), and stop with `retrying`.
- Wire the controller:
  - Run after authorized bootstrap.
  - Listen for `online` and window `focus`.
  - Add a `Sync now` action when offline or pending rows exist.
  - Refresh the queue/detail and show accepted/conflict/retry notices.

### Context

F08-04 made commands durable but left them unsent. F08-05 needs one writer per scope so two tabs cannot send or acknowledge the same queue concurrently. Browser locks are not available everywhere, so the IndexedDB lease is the fallback and the fencing layer for stale writers. Lost responses must replay the same operation ID, and one blocked repair must not stop unrelated work.

### Alternatives considered

- Rely only on Web Locks. Safari/older browsers may not provide it, and the offline pilot needs a fallback.
- Use `localStorage` as the lock. It is synchronous but lacks the transactional fencing and expiry semantics available in IndexedDB.
- Let every tab drain the queue. Duplicate sends are idempotent but acknowledgements/retries can race and confuse the local state.
- Delete syncing commands on crash. The command is the durable intent; reset to pending and replay.
- Retry immediately without backoff. Network flapping would hammer the API and burn battery.
- Stop the whole queue on one conflict. Independent repairs should continue.
- Mark a stale-leader acceptance anyway. A stale runner must not overwrite the current owner's state.
- Sync only on a manual button. The counter should recover automatically after reconnection.
- Advance the cursor during sync now. Receipt/delta reconciliation is F08-06 and needs its own transaction.

### Why this was selected

The lock plus lease/ fencing gives a single writer with a browser-independent fallback. The command state and retry metadata make crashes and lost responses recoverable without losing intent. Continuing past conflicts keeps independent jobs moving, while `lease_lost` and `auth_expired` stop unsafe work. Startup/online/focus triggers make reconnect recovery automatic, and the manual button gives staff a visible retry path.

### Revisit when

- F08-06 adds receipt/delta reconciliation and cursor transactions.
- F08-07 adds conflict/rejection resolution and dependent recomputation.
- F08-08 adds reauthentication and logout/revocation recovery.
- The lease TTL or 20-command loop limit needs tuning from pilot evidence.
- A true multi-tab browser stress test is added.
- The runner needs periodic lease renewal for very large queues.
- The server adds rate limits that require a different backoff schedule.


## ADR-060 - Transactional receipt completion and delta reconciliation

### Decision

Apply accepted commands atomically:

- `completeCommand()` verifies the current sync claim, then writes the receipt, accepted command state/fence, and non-pending summary in one transaction over commands, receipts, summaries, and metadata.
- A stale claim cannot complete the command.

Apply branch deltas transactionally:

- `applyChanges(page)` opens one transaction over summaries, cursors, and metadata.
- Upserts/removals are applied in page order.
- Skip a change when the existing summary version is newer, or when a pending summary has an equal/newer version (preserve local intent for F08-07 resolution).
- Removals delete only when they are not older than the known summary.
- Advance the cursor to `next_cursor` only when it is not behind the current cursor.
- Store `last_delta_at` in metadata; the summary and cursor commit together, so a crash before commit replays from the previous cursor.

Runner reconciliation:

- After draining ready commands, pull `/changes?after=<cursor>` pages until `has_more` is false, capped at 100 pages per run for safety.
- On `RESET_REQUIRED`, fetch a new bootstrap and `saveBootstrap()` it. That replaces authorized summaries/cursor but preserves drafts, commands, and pending summaries.
- On authentication failure, stop and retain the queue.
- On other network/5xx failures, return `retrying`; the next trigger pulls again from the unchanged cursor.
- Controller shows the reset/retrying result without clearing local work.

### Context

F08-05 can send and acknowledge commands, but local state must remain consistent if a response is lost, a delta arrives out of order, or the retained change window expires. The cursor and summaries must never disagree. Pending local intent must survive a server refresh/reset, because F08-07/F08-08 have not yet resolved rejected/conflicting work.

### Alternatives considered

- Write receipt, command state, and summary separately. A crash between writes leaves a visible inconsistency.
- Apply each delta change in its own transaction. The cursor would advance independently of summaries and could skip changes.
- Trust the next cursor even when lower. A stale response could rewind the feed and replay older projections.
- Overwrite pending summaries with any server row. The operator's unsynced intent would disappear before resolution.
- Delete drafts/commands on reset. The server reset concerns authorized summaries, not unsynced work.
- Return no result when no commands are pending. Reconciliation still needs to run on startup/focus.
- Pull one page only. A large backlog would remain stale until another trigger.
- Kill-and-restart the browser in tests. Atomic transaction + idempotent replay tests cover the state boundary deterministically.

### Why this was selected

The atomic completion and delta transactions make local state a consistent projection of receipts and cursor position. Version checks protect against out-of-order responses while preserving pending intent. RESET_REQUIRED can safely replace authorized summaries without touching queued work, which keeps the recovery path aligned with the offline pilot.

### Revisit when

- F08-07 adds conflict resolution and may change how pending summaries are reconciled.
- F08-08 adds reauth/logout cleanup.
- Settings changes need a local revision prompt.
- Delta volume requires a longer/streamed page loop or background work.
- The server changes cursor format away from decimal strings.
- Pending summary precedence needs a more detailed three-way merge.
- A true crash-injection harness is added.


## ADR-061 - Explicit conflict and rejection resolution

### Decision

Persist command failures:

- `StoredCommand` adds `error: { code, message, fields, details } | null`.
- SyncRunner stores typed conflict/rejection details; the direct detail path also records them when storage is available.
- Add command state `resolved`.

Surface issues in the queue:

- `refreshIssues()` loads `conflict`/`rejected` commands for the active scope.
- The queue shows `Needs attention`, the local intent, error code, server version/status from `details`, and attempt count.
- Conflict actions: Use server state, Retry latest.
- Rejected intake action: Correct intake.
- Rejected status action: Retry latest.

Resolution semantics:

- `resolveCommand(opId, resolution)` marks the issue `resolved`, keeps the original payload/attempts, and marks other pending/syncing/conflict/rejected commands for the same repair as `rejected` with `PRECEDING_COMMAND_USE_SERVER` or `PRECEDING_COMMAND_REPLACED`. They remain visible for explicit re-entry.
- Use server state refreshes bootstrap/detail and leaves the newer server version in place.
- Replacement:
  - Status: open the current repair detail; the next status action creates a new operation with a new operation ID and current server version.
  - Intake: delete the old pending summary, prefill the form from the immutable old payload, and submit with new operation and repair IDs. The old command remains resolved with its original payload/attempts.
- Add Use server state to the detail conflict panel (alongside Reload latest).

### Context

F08-06 can detect a server version change or rejection, but the operator has no recovery surface. Retrying blindly can overwrite intent or loop; deleting the queue hides what happened. The user must see both values and choose an explicit path. Rejected intake corrections must not mutate the original operation, because the queue and receipt history need to retain exactly what the server rejected.

### Alternatives considered

- Automatically retry with the server version. This can apply a status the operator no longer intends.
- Silently drop conflicts. The operator would lose intent and audit context.
- Mutate the rejected command in place. It would destroy evidence and reuse an operation ID with a different payload.
- Replay dependent commands automatically after use-server. Their transitions may no longer be valid; close them for explicit re-entry.
- Keep dependents pending forever. They would block the repair without a visible path.
- Delete all commands for a repair. Attempts/evidence would be lost.
- Build a separate conflict screen. The queue already owns the local working set; an issue section keeps repair context.
- Resolve conflicts only online. Issue discovery works from local state; resolution actions can refresh when the connection returns.

### Why this was selected

Explicit resolution preserves both local intent and server truth without silent overwrite. Keeping resolved/rejected attempts and closing dependents for re-entry makes the state auditable and prevents invalid automatic transitions. Prefilling the intake form creates a new operation with the same user input while leaving the rejected operation intact.

### Revisit when

- F08-08 adds reauthentication and pending-work locking.
- Dependents can be safely recomputed from a valid server transition path.
- Conflict resolution needs an automatic "use latest and reapply" option.
- The issue UI needs grouping/search for many conflicts.
- The server adds richer conflict details (allowed transitions, event label).
- Intake correction should retain the same repair UUID for a retry.


## ADR-062 - Auth pause, identity switching, and explicit pending-work discard

### Decision

Auth pause:

- Sync `401`/`419` returns `auth_expired` without deleting commands.
- The controller sets `authPaused`, keeps the queue rendered, disables new intake/status writes, and shows a same-user sign-in link.
- Reopening the counter after sign-in uses the same user ID/scope, so pending work resumes automatically.

Identity switching:

- `prepareIdentity(userId)` runs before opening a storage scope.
- The first identity sets metadata `last_user_id`.
- A different user clears synchronized local data across scopes:
  - Non-pending summaries, cursors, receipts, and accepted/resolved commands.
  - Reset leftover `syncing` commands to `pending`.
- Keep drafts, pending/conflict/rejected commands, and pending summaries keyed to their original user/shop/branch scope.
- Record `identity_switched_at`; the queue shows a notice that synchronized data was cleared and pending work remains locked to its original user.
- The new user's active scope cannot list the previous user's records; returning as the original user (same ID) restores access.

Discard:

- Add a `Discard local work` action when offline, auth-paused, or issues exist.
- Require a browser confirmation. Cancellation preserves everything.
- Confirmation clears scoped drafts, commands, receipts, and pending summaries; keep synchronized summaries/cursor.

Revoked writes:

- Sync `403`/`404` marks the command `rejected` with `FORBIDDEN`/`NOT_FOUND` and surfaces it as an issue.
- Bootstrap scope denial still returns the existing 403/404 error without opening a local fallback.

### Context

F08-07 resolves individual conflicts, but Phase 08 also must handle session expiry and shared-device identity changes. The same user must be able to reconnect and finish queued work; a different user must not see or replay prior pending records. Local data is scoped by user/shop/branch, but synchronized data should not linger unnecessarily after an identity switch. Pending work is valuable and must survive until explicit recovery or discard.

### Alternatives considered

- Delete all IndexedDB data on sign-out. This would destroy unsynced work before the original user can recover it.
- Leave all prior data visible. A second staff user could inspect the previous user's queue.
- Delete only the active scope. Other scopes could retain synchronized records unnecessarily.
- Keep accepted commands/receipts across identities. They are synchronized and not needed for recovery.
- Auto-retry after 401/419. The session is invalid; retries would loop.
- Redirect immediately to login and hide the queue. Staff would not know pending work is preserved.
- Discard without confirmation. Destructive and easy to trigger.
- Treat 403 as a retryable network error. Revoked access would loop and hide the cause.
- Encrypt per-record payloads now. The pilot requires a managed browser profile; full at-rest encryption needs key management and is deferred.

### Why this was selected

Same-user reauthentication resumes legitimate work without special case logic, while a different user gets a clean synchronized state and no path to prior pending records. Keeping pending/draft records scoped to the original identity preserves recovery. The explicit discard confirmation gives support/owner a controlled reset without silently deleting evidence. Revoked writes become visible issues instead of retry loops.

### Revisit when

- F08-09 verifies all state transitions and closes the Phase 08 gate.
- Phase 10 adds full offline navigation/installability.
- Deep-link return after login is implemented.
- At-rest encryption or a device key is required.
- The pilot needs admin-assisted recovery of another user's locked pending work.
- Identity cleanup needs a retention/expiry policy.
- The server adds a session-refresh endpoint or step-up auth.


## ADR-063 - Foreground sync triggers and the Phase 08 offline gate

### Decision

Do not depend on the Background Sync API for the pilot:

- Sync runs on authorized bootstrap, browser `online`, window `focus`, and an explicit `Sync now` action.
- The online trigger may retry even when the UI still marks the scope offline; successful acceptance clears the offline flag and refreshes the queue.
- An open/foregrounded counter is required for automatic sync. Full offline navigation/installability and service-worker release coordination remain Phase 10.

Close the Phase 08 gate with state and failure coverage:

- Pending: offline intake/status and optimistic rows.
- Sending: SyncRunner writes `syncing` before the request and verifies the lease.
- Synced: atomic receipt/command/summary completion.
- Auth-paused: queue retained, writes disabled, same-user sign-in path.
- Invalid/rejected: form stays available or a typed issue is shown.
- Conflict: local intent + server version/status with explicit resolution.
- API unavailable, lost/interrupted responses, repeated replay, quota, retained-refresh data, identity switch, reset, and revoked writes.

Record the bootstrap queue payload (1,555 bytes in the contract fixture) and local browser timings in the F08-09 report. Keep full offline navigation/installability in Phase 10.

### Context

Phase 08 is complete when the offline queue is safe and recoverable, not when the app can launch without a network. The pilot uses a foreground counter in a managed browser profile. Background Sync support varies, requires a service worker, and is part of the Phase 10 PWA/cache work. Foreground triggers are sufficient to drain queued work when the counter is open, and the manual action covers environments where events do not fire.

### Alternatives considered

- Require Background Sync. Browser support and service-worker coordination are not ready; the pilot needs a foreground path.
- Sync only on a timer. Timers are throttled in background tabs and can waste battery.
- Sync only on manual action. Reconnect recovery should be automatic when the counter is open.
- Sync on every keystroke/focus event without guards. The controller guards `syncInFlight`, storage/lease readiness, and offline focus attempts.
- Treat the bootstrap payload as the queue response and ignore its size. It is the bounded working set the queue renders; measure and retain the F05 budget.
- Wait for Phase 10 to verify states. The offline data path must pass before SMS and PWA work begin.

### Why this was selected

Foreground triggers cover the real pilot workflow with less platform dependency and no premature service-worker complexity. The state matrix proves the durable queue can pause, resume, reject, conflict, and reset safely. Measuring the bootstrap payload/time keeps the offline UI bounded on mobile connections.

### Revisit when

- Phase 10 adds the service worker, cache coordination, and installability; Background Sync can be evaluated then.
- The pilot requires closed-tab sync.
- Queue latency or payload size grows.
- Auth/session refresh provides a smoother reauthentication path.
- A true multi-tab stress test or crash-injection harness is added.
- CI can run the E2E suite and enforce the timing budgets.


## ADR-064 - Tenant-scoped SMS outbox with encrypted delivery content

### Decision

Add `sms_outbox` with forced shop RLS:

- Shop/branch/repair scope and an optional repair-status-event reference.
- Unique `(shop_id, repair_id, event_key)` and an event type.
- Delivery states `pending`, `sending`, `accepted`, `delivered`, `retry_wait`, `failed`, `ambiguous`, `suppressed`.
- Attempts, next-attempt time, send-lease expiry/owner, provider message ID, sanitized error code/message, delivery/suppression timestamps.
- Encrypted `recipient` and `payload` via Laravel encrypted casts; both are hidden from serialization.
- Due index `(next_attempt_at, id)` for pending/retry states and an expired-lease index for sending rows.
- Add a `(shop_id, id)` unique key on `repair_status_events` so the outbox can enforce a shop-matching event reference.

Discovery:

- `SmsOutboxMessage::dueForDispatch()` is an internal worker query only.
- No SMS/outbox HTTP route is registered; the counter/public APIs cannot read delivery details.
- RLS still applies inside any internal worker, which must establish tenant context.

### Context

Phase 09 needs durable delivery intent that is atomic with repair writes. Recipient numbers and link-bearing payloads are sensitive, so plaintext storage would widen the blast radius of a database read. The unique repair/event key prevents duplicate intake or ready messages when commands replay or workers overlap. The due index keeps the sweep small and avoids scanning sent/failed rows. This task establishes the schema only; F09-02 wires intents and F09-04 adds claiming.

### Alternatives considered

- Store recipient/payload as plaintext. It would expose phone numbers and tracking links to any database reader.
- Put recipient in `repairs.sms_recipient_phone` only. The outbox needs a historical snapshot even if the repair/customer changes; encrypt at rest.
- Use a generic Laravel queue job as the durable record. Queue payloads are operational, not a queryable delivery ledger with uniqueness/lease state.
- Make `event_key` globally unique. Scoping to shop+repair matches tenant ownership and still prevents duplicates.
- Put due work in a separate table. One table keeps state and discovery consistent.
- Expose outbox diagnostics via a public/counter route. Delivery content must remain internal.
- Add provider calls now. F09-03/F09-04 own templates, adapter, and claiming.

### Why this was selected

The encrypted recipient/payload plus hidden serialization protects the highest-risk fields while keeping the outbox queryable by state. The unique key and shop-matching FKs make replay/idempotency enforceable at the database. The partial due/lease indexes are minimal and match the worker patterns described in the technical design.

### Revisit when

- F09-02 inserts intents and needs suppression-reason semantics.
- F09-03 defines templates/provider contracts.
- F09-04 adds claim/lease queries and may need additional indexes.
- F09-05/F09-07 add ambiguous/provider-status reconciliation.
- APP_KEY rotation/backup is designed.
- Retention/archival for delivered/failed outbox rows is defined.
- Multi-recipient or email channels are added.


## ADR-065 - Transactional SMS intents and audited repair opt-out

### Decision

Record delivery intent inside the repair write transaction through `SmsIntentRecorder`:

- Intake:
  - If the repair opted in and has a recipient phone, create one `pending` `intake` row with `next_attempt_at = now()`.
  - If consent or a recipient is missing, create no row. No intake message is expected later.
- First Ready for Collection:
  - If consent/recipient are present, create one `ready_for_collection` row tied to the event that first entered `ready`.
  - If collection messaging is disabled, record a `suppressed` row with `collection_sms_disabled`.
  - If no current tracking link exists, record a `suppressed` row with `no_tracking_link`.
  - Later Ready transitions find the existing deterministic row and do not create another.
- Keys and payload:
  - Unique `(shop_id, repair_id, event_key)` with event keys `intake` and `ready_for_collection`.
  - Pending payload is limited to `template_key`, shop name, and the trusted 32-character tracking URL.
  - Suppressed payload contains only `template_key`; recipient is null.
  - No customer names, device details, complaint text, or internal notes are stored in the payload.
- Tracking URL:
  - Intake issues the tracking token first, then builds the URL from trusted `app.url`.
  - Ready uses the current unrotated/unrevoked token; no new token is issued.
- Owner opt-out:
  - `RepairSmsPreferences::optOut()` requires an owner, locks the repair, sets `sms_opt_in=false`, suppresses all `pending`/`retry_wait` rows with `owner_opt_out`, and audits `repair.sms_opted_out`.
  - It retains the recipient phone on the repair for operational history.
  - The owner panel's Tracking links page exposes `Turn off SMS` with confirmation.
- Shop setting:
  - Disabling `collection_sms_enabled` suppresses queued `ready_for_collection` rows with `collection_sms_disabled` and includes `sms_outbox` in the workflow audit.
- In-flight work:
  - `sending`/`accepted` rows are not rewritten; F09-04 must recheck consent/shop state immediately before provider I/O.
- Idempotency:
  - `firstOrCreate` behavior plus the repair/branch locks and the unique key make command replay and repeated Ready transitions one event per type.

### Context

F09-01 added the durable outbox but nothing wrote to it. The intake and first Ready transitions are the two pilot notification moments, and they must be atomic with the repair state: a repair must not exist without its expected intent, and a rolled-back repair must not leave a sendable row. Replay and repeated status changes must not duplicate messages. Owners also need a safe, audited way to stop SMS for one repair without deleting the repair or its history.

### Alternatives considered

- Write intents after commit. A crash between repair commit and outbox insert would silently lose the notification.
- Insert a suppressed row for every ineligible intake. This would persist a record for a message the customer never consented to; no row is cleaner.
- Use random event keys. Replay would duplicate rows; deterministic per-repair/type keys make the event identity explicit.
- Store customer/device/complaint text in the payload. It widens the encrypted payload and violates the template privacy rule.
- Issue a second tracking token for Ready. Rotation already has an owner workflow; Ready should use the current link.
- Suppress by deleting pending rows. Deleting loses the audit trail; mark them `suppressed` with a reason.
- Set `sms_opt_in=false` without touching queued rows. The worker could still send an unsent message.
- Suppress `sending`/`accepted` rows. They may already be at the provider; only the claim-time recheck and provider reconciliation can resolve those.
- Allow any staff member to opt out. This is an owner-level preference change; front desk is denied.
- Clear the recipient phone on opt-out. Keeping it preserves operational history; retention is an external policy input.

### Why this was selected

Recording intent in the same transaction as the repair gives the outbox the same durability as the repair event. Deterministic keys plus `firstOrCreate` make replay/duplicate Ready safe. Eligibility checked at write time prevents unsolicited intake messages, while suppressed Ready rows explain why an expected collection message was not sent. Explicit suppression plus the audited owner action keeps unsent work recoverable and visible without deleting evidence.

### Revisit when

- F09-03 adds templates/provider contracts and may change payload fields.
- F09-04 adds claiming; it must recheck consent, shop state, and suppression before I/O.
- F09-05/F09-07 add ambiguous/failed recovery and may add operator resolution.
- Consent/retention policy decides whether the recipient phone should be cleared on opt-out.
- The pilot needs a re-enable flow or a new Ready event after a suppressed first attempt.
- Shop settings gain an explicit intake-messaging toggle.
- The owner panel gets a dedicated repair detail instead of the Tracking links list.


## ADR-066 - Deterministic SMS templates and typed provider boundary

### Decision

Templates:

- `SmsTemplates` supports exactly `intake` and `ready_for_collection`.
- Bodies are plain text containing only the shop name and the trusted tracking URL:
  - `<shop>: We received your repair. Track progress: <url>`
  - `<shop>: Your repair is ready for collection. Track progress: <url>`
- Collapse whitespace in the shop name, require an absolute tracking URL, reject unknown keys/blank names, and keep fixture bodies within 320 characters.
- Template keys match the outbox intent keys.

Provider boundary:

- `SmsMessage` accepts a normalized E.164 recipient and a non-empty body. Phone normalization remains in `PhoneNormalizer`; provider-specific formatting belongs in the adapter.
- `SmsProvider` exposes `send(SmsMessage): SmsSendResult` and optional `lookupStatus(string): ?SmsStatusResult`.
- `SmsSendOutcome` is `accepted`, `failed`, or `ambiguous`.
- `SmsSendResult`:
  - Accepted requires a non-empty provider message ID up to 120 characters and means provider acceptance, not handset delivery.
  - Failed requires a bounded error code, keeps a bounded error message, and may carry a non-negative retry delay.
  - Ambiguous keeps a bounded classification and never implies a safe resend.
- `SmsProviderStatus`/`SmsStatusResult` provide an optional receipt-lookup shape.
- `tests/Support/FakeSmsProvider.php` deterministically queues outcomes, records sent messages, and stubs status lookups.

Do not implement the real provider or worker yet. F09-04 adds claiming/provider I/O; F09-06 adds the Hubtel adapter and verified transport behavior.

### Context

F09-02 stores a minimal payload (`template_key`, shop name, tracking URL), but nothing renders it or defines provider outcomes. The worker needs a deterministic body and a clear boundary between "provider accepted" and "we do not know", because a timeout must never become a blind resend. Phone normalization already exists and should not leak into provider formatting. The pilot also needs testable behavior without an SMS account.

### Alternatives considered

- Put template strings directly in the worker. That mixes presentation with delivery state and makes privacy tests harder.
- Include customer/device/complaint text. It violates the template privacy rule and widens the encrypted payload.
- Put provider calls directly in the outbox model. The worker needs a mockable boundary and explicit outcomes.
- Treat any exception as retryable. A timeout after possible acceptance would cause duplicate customer messages.
- Treat any exception as failed. A transient failure would not retry, while an ambiguous outcome would be misclassified.
- Use the existing `SmsDeliveryState` as the provider result. Internal queue states include pending/sending/suppressed, which providers do not return.
- Normalize or reformat phone numbers inside the provider contract. E.164 should be stable; provider formatting belongs at the edge.
- Depend on the real provider in unit tests. Credentials/sender approval are pending and tests must be deterministic.
- Add per-shop sender fields to `SmsMessage` now. Sender/credential configuration is F09-06 and may change the adapter signature.

### Why this was selected

The templates are deterministic, privacy-bounded, and directly renderable from the stored payload. The provider contract separates known acceptance, known failure, and uncertain outcomes, which is the core safety property for retries. The fake makes F09-04 worker tests deterministic without external accounts. Keeping E.164 at the boundary protects the normalization rules already tested in Phase 04.

### Revisit when

- F09-04 adds claiming/provider I/O and may add sender/shop context to the message.
- F09-05 maps outcomes to retry/ambiguous states and uses `retryAfterSeconds`.
- F09-06 implements Hubtel and verifies real response shapes/sender rules.
- F09-07 uses status lookup/callback reconciliation.
- F09-08 measures real segmentation and sender behavior on an approved handset.
- The pilot needs a different provider or multi-segment template.
- Provider credential/sender approval changes the configuration model.


## ADR-067 - Scheduled SMS discovery and short claim leases

### Decision

Add an internal dispatch path:

- `sms:dispatch-due` is scheduled every minute with `withoutOverlapping()`.
- `SmsSweep` iterates enabled shops, opens `TenantContext` per shop, and selects due rows with `dueForDispatch()` (limit 100 per shop).
- It dispatches `ProcessSmsOutboxMessage($shopId, $messageId)` per due row. Discovery stays internal; no HTTP route is added.
- New pending intents also dispatch the same job with `afterCommit()`; the sweep is the recovery path for a lost/failed dispatch.

Claim and lease:

- `SmsDeliveryService::claim()` runs in one short transaction and locks the row.
- It claims pending/retry rows only when due, and expired `sending` rows for restart recovery.
- A live lease returns null. A claim writes `sending`, a UUID lease owner, a 60-second expiry, and increments attempts.
- The job builds the template and calls `SmsProvider` after the claim transaction commits.

Result recording:

- `record()` runs in a fresh tenant transaction and locks the row.
- It writes only when the row is still `sending` and the lease owner matches, so a stale worker cannot overwrite a reclaimed lease.
- Accepted stores the provider ID/time; failed stores code/message/time; ambiguous stores code/message without `failed_at`. All clear the lease.
- `UnconfiguredSmsProvider` fails closed with `provider_not_configured` until F09-06 binds the real adapter.

### Context

F09-03 defined the provider contract but nothing claimed due work. The outbox is under forced shop RLS, so a global sweep cannot query it without context. The worker must not hold a transaction open during provider I/O, and duplicate jobs/restarts must not produce two active senders. A missed after-commit dispatch must not lose the message.

### Alternatives considered

- Query the outbox globally with elevated privileges. That bypasses the tenant boundary and weakens RLS.
- Claim inside the provider call. A slow provider would hold row locks and block other workers.
- Rely only on after-commit dispatch. A lost dispatch would leave the row pending until manual intervention.
- Rely only on the sweep. It works but adds up to a minute of latency; both paths are safe together.
- Treat a live lease as claimable. Two workers could send the same message.
- Delete stale `sending` rows. The intent and provider ambiguity would be lost.
- Record results without checking the owner. A stale worker could overwrite a newer claim.
- Bind the test fake in production. It would silently pretend to send.
- Add retry/backoff now. F09-05 owns classification, attempt caps, consent rechecks, and ambiguous reconciliation.

### Why this was selected

Per-shop context preserves RLS while still allowing a global internal sweep. The short lease plus owner fencing gives a single active sender without a long-lived lock. Recording results in a separate transaction keeps provider I/O outside locks. Scheduling the sweep and retaining after-commit dispatch covers both latency and lost-dispatch recovery. The fail-closed provider prevents accidental sends before the real adapter is configured.

### Revisit when

- F09-05 adds retry/backoff, consent/shop rechecks, attempt caps, and ambiguous recovery.
- F09-06 binds the real provider and may add per-shop sender/credential context.
- F09-07 adds status reconciliation and callbacks.
- A multi-process stress harness or queue-worker test is added.
- The sweep limit/lease duration needs tuning from pilot evidence.
- The scheduler/worker deployment behavior is verified in staging.


## ADR-068 - Retry policy, pre-send eligibility, and ambiguous reconciliation

### Decision

Retry policy:

- `SmsRetryPolicy` allows four total attempts with 1, 5, and 30 minute delays after attempts 1, 2, and 3.
- Only `SmsSendResult::failed(..., retryable: true)` retries.
- A provider `retryAfterSeconds` lengthens but never shortens the delay.
- A retryable failure at attempt 4 becomes `failed`.
- Ambiguous outcomes never retry automatically.

Eligibility:

- Immediately before provider I/O, `SmsEligibility` rechecks shop enabled, branch active, repair consent, recipient presence/match, and for Ready messages the collection setting and current `ready` status.
- Failure marks the row `suppressed` with a bounded reason and does not call the provider.
- Claim also suppresses pending/retry rows for a suspended shop; an expired `sending` lease is handled first as ambiguous.

Ambiguous recovery:

- An expired `sending` lease becomes `ambiguous`/`lease_expired`; it is not reclaimed for resend.
- `SmsSweep` includes expired sending rows so recovery is automatic.
- A provider exception becomes `ambiguous`/`send_exception`; repeated jobs cannot send it again.
- A late worker cannot record after the lease was replaced because the owner fence no longer matches.

Reconciliation:

- `SmsReconciliation::retry()` is owner-only, requires `ambiguous`, resets attempts to 0, clears provider/error fields, sets pending/due, audits `sms.delivery.retry_approved`, and dispatches a new job.
- `markFailed()` is owner-only, requires `ambiguous`, sets failed with `operator_closed`, and audits `sms.delivery.failed_confirmed`.
- The owner Tracking links table shows ambiguous/failed state plus sanitized error code/message and offers Retry/Mark failed only for ambiguous rows. It never shows the recipient/payload.

### Context

F09-04 could claim and send, but a transient failure became terminal, a lost/abandoned send left a `sending` row, and there was no safe operator path. Blind resend after a timeout could duplicate a customer message. Leaving staff without visibility would make provider failures invisible. Consent or shop state can change after the outbox row is written.

### Alternatives considered

- Retry every failure. Permanent invalid-number/credential failures would loop and waste attempts.
- Retry ambiguous outcomes. A timeout may have been accepted; retrying would duplicate.
- Reclaim an expired `sending` lease and resend. The provider may already have accepted the message.
- Delete abandoned rows. The uncertainty would be hidden and the repair trail lost.
- Leave ambiguous rows terminal without operator action. Support could not recover or close them.
- Let any staff member reconcile. This is an owner-level decision affecting customer messaging.
- Show raw provider payloads/recipients in the panel. That leaks personal data and credentials.
- Reset attempts after every retryable failure. The four-attempt cap would never be reached.
- Use only fixed delays and ignore `Retry-After`. A provider throttle window could be violated.

### Why this was selected

The policy retries only clearly unaccepted transient failures, respects provider backoff, and stops at a bounded total. Expired sends and timeouts become ambiguous instead of blind resends. Pre-I/O eligibility prevents sends after consent/shop/status changes. Owner-only reconciliation gives a controlled way to recover or close uncertain messages while keeping the repair audit and payload scope intact.

### Revisit when

- F09-06 classifies real Hubtel error codes and sets `retryable`/`Retry-After`.
- F09-07 adds provider status lookup and monotonic delivered/failed transitions.
- F09-08 verifies real handset delays and operator experience.
- The pilot needs automatic ambiguous resolution from trusted provider receipts.
- Attempt/backoff values need tuning from provider evidence.
- A multi-process worker stress test is added.
- Consent/retention policy changes recipient handling on opt-out.


## ADR-069 - Hubtel Business SMS adapter and classification

### Decision

Implement `HubtelSmsProvider` behind `SmsProvider`:

- Verified current public docs on 2026-11-11:
  - `POST https://sms.hubtel.com/v1/messages/send`
  - HTTP Basic Business SMS Client ID/Secret
  - JSON `From`, `To`, `Content`
  - Sender approved, max 11 alphanumeric
  - Recipient international digits without `+`
  - `messageId` plus numeric `status`; `status = 0` means accepted, not delivered
  - `GET /v1/messages/{messageId}` for status
- Configuration in `services.hubtel.sms` from `HUBTEL_SMS_*` env values; blank credentials bind `UnconfiguredSmsProvider` and fail closed.
- Require HTTPS, validate the sender, strip the E.164 `+` for Hubtel, use timeouts/connect timeout, and send credentials only via Basic auth.
- Map documented SMS statuses and HTTP responses to stable, sanitized `SmsSendResult` codes:
  - Invalid destination/source/content/time/parameter/credit are permanent failures.
  - Auth/credit/forbidden are permanent operator-action failures.
  - 429 and 5xx are retryable; numeric `Retry-After` is captured.
  - Missing IDs, malformed/unknown bodies, 408, connection errors, and transport exceptions are ambiguous.
- Status lookup maps `Delivered`, `Sent`/`Pending`, documented failure states, 404, and unknown/error responses to `SmsStatusResult`.
- Never use the GET quick-send endpoints; credentials stay out of query strings/logged URLs.
- Never include provider response bodies, recipient numbers, or credentials in returned messages or logs.

### Context

The outbox/worker/provider contract is ready, but without a real adapter every send fails closed. Hubtel is the first candidate per the technical design and external-input register. Provider semantics differ from our internal states: a 2xx with status 0 is only acceptance, some 2xx codes are malformed requests, and a timeout may mean the provider accepted the message. The adapter must translate those safely.

### Alternatives considered

- Use the Hubtel personal SMS host. It is rate-limited and has different casing/credentials; the pilot is a business.
- Use the GET quick-send endpoint. It puts credentials in query strings.
- Build a custom raw Guzzle client. Laravel HTTP gives consistent fakes/timeouts/tests.
- Hard-code credentials/sender. External inputs are still pending and secrets must stay out of source.
- Treat every 2xx as accepted. 201 can carry status 100/1/2, and 401/402/403 are distinct.
- Treat every failure as retryable. Invalid number/content/credentials would loop.
- Treat unknown statuses as failed. A new provider code might still mean uncertain acceptance; ambiguous is safer.
- Log provider bodies for debugging. They can contain recipient numbers/content/credentials.
- Return provider `statusDescription` directly. It is untrusted text and can leak detail; use mapped messages.
- Implement callbacks now. F09-07 owns receipt reconciliation and callback authentication.

### Why this was selected

The adapter follows the verified public shape and maps provider semantics into the existing four-outcome contract without weakening the no-blind-resend rule. Config binding prevents accidental sends with incomplete credentials, and the fake/mocked transport keeps tests deterministic. Sanitized mapped messages keep operator output and logs free of provider payloads.

### Revisit when

- EXT-006/EXT-007/EXT-008 are supplied and a real sandbox/staging send is possible.
- F09-07 implements status polling/callbacks and may need richer status results.
- F09-08 verifies real handset delivery and segmentation.
- Hubtel adds/changes status codes or `Retry-After` date format.
- The provider account requires a different host, IP allowlist, or sender configuration.
- A second provider is considered; record the reason and prove equivalent staging behavior.


## ADR-070 - Polling-only delivery reconciliation with monotonic state

### Decision

Add delivery polling:

- `sms:reconcile-delivery` runs every minute with `withoutOverlapping()`.
- `SmsDeliveryReconciler` iterates enabled shops, queries accepted rows with a provider ID and an old/null `last_status_checked_at` under explicit tenant context, and checks up to 50 per shop.
- Mark `last_status_checked_at` in one short transaction, call `SmsProvider::lookupStatus()` outside locks, then apply the result in another short transaction.
- Add `last_status_checked_at` and a partial `(last_status_checked_at, id)` index to `sms_outbox`.

Monotonic transitions:

- Only rows still `accepted` are eligible for updates.
- Provider `delivered` → `delivered` + timestamp, clear errors.
- Provider `failed` → `failed` + timestamp + sanitized error.
- Provider `accepted`/`unknown`/null → no state change, but the check time updates.
- `delivered`/`failed` are terminal for automatic polling; delayed/duplicate statuses cannot regress them.
- Repair status/version/events are never touched.

Callbacks:

- Polling only for the pilot; no public/counter SMS callback route is registered.
- Callback support is deferred until provider authenticity can be verified and tested.

Operator visibility:

- The owner Tracking links table shows the latest SMS state and delivered time; ambiguous rows retain Retry/Mark failed actions.
- Recipient numbers and provider payloads are never shown.

### Context

Accepted means Hubtel took responsibility, not that the handset received the message. The outbox needs a safe way to learn the final state without a public callback endpoint. Hubtel supports status lookup by message ID, and the adapter already maps its delivery states. A poller fits the existing scheduled worker model and avoids unauthenticated callback risk.

### Alternatives considered

- Rely on callbacks. Authenticity/signature/allowlist behavior was not verified, and a public route would add attack surface.
- Poll every accepted row every minute without a timestamp. It would keep hitting the provider for rows already checked and complicate rate limiting.
- Apply provider statuses without a current-state guard. A delayed failure could regress delivered.
- Treat failed as non-terminal. A late delivered receipt could flip a failure, but the pilot prefers a stable terminal state and operator review.
- Poll within the claim/send transaction. Provider I/O would hold locks.
- Show raw provider status/payload in the owner panel. It risks leaking recipient/content detail.
- Mark ambiguous rows from polling. Ambiguous rows usually lack a trusted provider ID and require owner reconciliation.

### Why this was selected

Polling keeps the delivery boundary internal and testable. The check timestamp plus partial index bounds provider calls. The accepted-only guard and terminal states make duplicate/delayed responses harmless. The UI exposes useful status without widening personal-data exposure.

### Revisit when

- Hubtel callbacks are verified and a signed/allowlisted endpoint is designed.
- F09-08 measures real delivery timing and polling needs.
- Provider lookup rate limits require a longer window or batch API.
- Ambiguous rows gain trusted provider IDs and can be reconciled automatically.
- Delivery retention/archival policy is defined.
- A second provider needs a different status model.


## ADR-071 - Counter manifest, static icon scope, and no-prompt install guidance

### Decision

Add a counter web manifest served at `/counter/manifest.webmanifest`:

- `id`, `start_url`, and `scope` are `/counter`.
- `display` is `standalone`.
- Theme `#0F766E`, background `#f5f5f4`.
- 192/512 normal and maskable PNG icons, plus a 180 Apple touch icon.
- The manifest route returns `application/manifest+json` with a one-hour cache header.

Store manifest/icons under `public/pwa/`, not `public/counter/`:

- A public `counter/` directory shadows the `/counter` route on the PHP development server and can interfere with production fallback serving.
- The manifest references `/pwa/icons/...`; the shell links `/counter/manifest.webmanifest` and `/pwa/icons/apple-touch-icon-180.png`.

Install guidance:

- `install.ts` shows an `Install app` control only when not already standalone.
- `beforeinstallprompt` is deferred and invoked only after an explicit click.
- Without a prompt (iOS, unsupported browsers, headless), the control opens Android Chrome and iOS Safari instructions.
- Accepted prompt/`appinstalled` hides the control; Escape/Close returns focus.
- No service worker is registered in this task.

### Context

F10-01 starts the installable PWA work. The counter needs install metadata and branding without exposing tenant data or breaking the `/counter` route. The pilot uses Android Chrome and iOS Safari, and browsers differ on install prompts. A visible fallback is required when no prompt is supplied.

### Alternatives considered

- Put manifest/icons under `public/counter/`. It shadows the app route on common dev/production fallback configurations.
- Reference only SVG icons. Some install surfaces require 192/512 PNG and maskable variants.
- Hard-code the manifest in the shell. A real manifest resource is needed for install metadata and later release checks.
- Show the install button only when `beforeinstallprompt` fires. iOS and unsupported browsers would get no guidance.
- Call `prompt()` automatically. Browser install prompts must follow a user gesture.
- Add the service worker now. F10-02/F10-03 own release descriptors and caching; registering early could create an uncontrolled cache.
- Show tenant/shop branding in the static manifest. The shell/manifest must remain data-free.

### Why this was selected

The manifest is scoped to the counter and data-free, icons are correctly sized, and the `/pwa` path avoids route shadowing. The click-only deferred prompt follows browser rules, while the guidance panel covers iOS and browsers without a prompt. Keeping the service worker out of this task preserves the Phase 10 release/update design.

### Revisit when

- F10-02 generates the release descriptor and F10-03 adds the worker/cache.
- Manual Android/iOS install checks are performed.
- The pilot needs a custom install illustration or localized guidance.
- The app gains additional entry points/scopes.
- A production web server requires a different static path or cache header.


## ADR-072 - Build-time counter release descriptor and asset allowlist

### Decision

Generate `public/build/counter-release.json` after `vite build` with a plain Node ESM script:

- `npm run build` = `vite build && node scripts/generate-counter-release.mjs`.
- Descriptor fields:
  - `release`: `sha256-<hex>` over canonical shell/API/asset metadata.
  - `shell_url`: `/counter`.
  - `api_version`: `v1`.
  - `assets`: same-origin `/build/assets/...` URLs with `bytes`, `sha256`, and `type` (`script`, `style`, `image`, `font`).
  - `total_bytes`.
- No timestamp or private data, so identical builds are deterministic.

Collection/validation:

- Roots are `resources/counter/main.ts` and `resources/counter/counter.css`.
- Recursively include static imports, dynamic imports, entry CSS, and emitted assets.
- Allow only manifest keys under `resources/counter/` or shared `_...` chunks.
- Allow only `assets/<name>.(js|css|png|svg|webp|woff2)` paths.
- Reject missing entries/files, invalid JSON, non-counter imports, absolute/traversal URLs, and Filament/admin filenames.
- Fail the build rather than emit a partial descriptor.

The descriptor is generated into the gitignored build directory. F10-03 consumes it; F10-05 will serve/check it.

### Context

The counter shell and worker need a small, trustworthy list of the exact assets for a build, including sizes and digests, so an update/cache can verify what it fetches. Deriving this by hand or from the full Vite manifest risks including public/admin assets or missing a transitive chunk. The frontend CI job has no PHP, so the generator must run on Node.

### Alternatives considered

- A PHP Artisan command. The frontend CI job only installs Node; adding PHP there is unnecessary coupling.
- A Vite plugin. More build-tool coupling and harder to test independently.
- Commit the descriptor. It would go stale or conflict with content hashes.
- Include every Vite manifest entry. Public CSS/JS and future admin assets would enter the counter allowlist.
- Include only the two entry files. Transitive/dynamic chunks and emitted images/fonts could be missed.
- Add a timestamp/release counter. Identical builds would produce different IDs, complicating cache/rollback reasoning.
- Trust external URLs. The worker must only cache same-origin immutable assets.

### Why this was selected

The generator produces a minimal, deterministic, verifiable allowlist from the compiled build. It fails closed on missing/disallowed output, keeps admin assets out, and can be tested without PHP or a real browser. The release ID gives F10-03/F10-05 a stable identity for cache and update checks.

### Revisit when

- F10-03 defines worker cache keys and may need a descriptor format version.
- F10-05 adds release discovery/cooldown and serving at `/counter/release.json`.
- The counter adds CSS `url()` assets, fonts, or dynamic chunks that need explicit handling.
- Multiple entry points or locales require more roots.
- Deployment tooling changes the build directory/layout.
- A different bundler replaces Vite.


## ADR-073 - Counter-scoped service worker with descriptor allowlist

### Decision

Serve the worker from `GET /counter/sw.js` using `resources/counter/sw.js` via an app route:

- Headers: JavaScript content type, `Cache-Control: no-cache, private`, `Service-Worker-Allowed: /counter`.
- Do not create `public/counter/`.
- Register only in production Vite builds with scope `/counter`; skip dev/HMR.

Caches:

- `repair-smart-counter-shell-v1` for `/counter`.
- `repair-smart-counter-assets-v1` for release-descriptor assets.
- `repair-smart-counter-meta-v1` for `/build/counter-release.json`.

Install:

- Fetch the descriptor network-first, fall back to cache offline.
- Validate release/assets, same-origin `/build/assets/...` paths, SHA-256 shape, and byte counts.
- Cache the shell only from an HTML 200.
- Reuse assets only after byte/digest verification; otherwise fetch with `no-store`, verify, and cache.
- Reject install on any failure so the browser retries; partial caches are safe and re-verified.
- Support a `RETRY_CACHE` message with `CACHE_READY`/`CACHE_FAILED` replies for F10-04.

Fetch:

- Cache-first for the shell and descriptor-allowed assets; network fallback.
- Pass through API, guest tracking, auth, Filament/admin, manifest/icons, cross-origin, and non-GET.
- Do not `skipWaiting`; F10-06 owns update activation.

### Context

F10-03 needs a worker limited to the counter origin/path that can make the shell and immutable assets available offline without caching private JSON, tracking tokens, or admin pages. The F10-02 descriptor provides the exact asset allowlist and digests. The worker must tolerate incomplete initial setup and be safe under repeated installs.

### Alternatives considered

- Put the worker under `public/counter/`. It shadows the `/counter` route.
- Serve a root-scoped worker. It would intercept the whole origin and risk admin/private traffic.
- Cache every same-origin response. It would put API/session/token/admin data in Cache Storage.
- Cache only the shell. Offline navigation would lack JS/CSS.
- Trust cached assets without digest checks. Partial/corrupt caches could break offline startup.
- Call `skipWaiting` on install. It could replace assets under open tabs before drafts are persisted.
- Use release-specific cache names now. F10-06 owns staging/activation and multi-tab coordination.
- Register in dev. HMR assets and dev URLs should not enter the offline cache.

### Why this was selected

The route/scope keeps interception inside `/counter`, the descriptor allowlist keeps private/admin traffic out, and digest verification makes retries safe. Deferring update activation preserves Phase 10's staged release design. The retry message gives F10-04 a controlled readiness hook without introducing update UI now.

### Revisit when

- F10-04 adds readiness/progress/retry UI.
- F10-05/F10-06 add release discovery, staging, activation, and multi-tab coordination.
- Cache names need a release pointer or schema version.
- The worker must handle background sync (not planned for the pilot).
- Physical Android/iOS offline checks reveal browser-specific behavior.


## ADR-074 - Shell-level offline readiness and saved-session cold reopen

### Decision

Offline readiness:

- Add a shell status strip (`data-counter-offline`) above the counter root, outside auth/bootstrap.
- States: preparing, caching, ready, storage warning, and error with Retry.
- `offline.ts` registers the worker, waits for active/controller, checks shell/meta/assets caches against the release descriptor, and sends `RETRY_CACHE` over a `MessageChannel` when incomplete.
- Retry triggers on the button, `online`, and `controllerchange`.
- Warn when free storage is under 5 MB or usage exceeds 90%; the warning is a UI signal, not a write block.
- Production-only; `enabled`/`forceRegistration` options exist for tests.

Cold reopen:

- Store the last `CounterSession` (staff identity, shops/branches, CSRF token) in IndexedDB metadata after a successful online session.
- Store the selected shop/branch per user in IndexedDB metadata.
- On a network/5xx session failure, reopen the saved session/scope; the existing bootstrap cursor/lease still gates local data.
- Clear saved session/scope on sign-out; clear the saved session on `401`/`419`.
- Do not use saved data when a different live session is available; the new session overwrites the cache.

### Context

F10-03 cached the shell/assets, but staff could not tell whether offline setup succeeded, a dropped cache had no visible recovery, and a cold offline launch failed at the session request before reaching the Phase 08 lease fallback. F10-04 needs readiness feedback that works before sign-in and a device-level way to reopen the last authorized branch offline until the lease expires.

### Alternatives considered

- Put readiness inside the authenticated counter view. It would not show on the shell/sign-in and would couple cache health to auth/bootstrap.
- Assume the worker install succeeded. A dropped/partial cache would look ready.
- Reclaim/reload automatically on cache failure. It could loop; explicit retry is safer.
- Store only the session cookie. It is HttpOnly and unavailable to JS; the app needs user/shop metadata and a CSRF token for offline writes.
- Do not persist the session. Cold offline launch cannot reach the lease fallback.
- Persist in sessionStorage. It dies when the page closes.
- Clear all storage on sign-out. Pending work must remain recoverable by the original user.
- Block offline writes when the CSRF token is stale. The token is refreshed on the next online session; the worker/sync paths surface auth loss.
- Use localStorage for the session. IndexedDB already holds the scoped lease/bootstrap and supports structured data.

### Why this was selected

The shell strip gives immediate, auth-independent readiness and a visible retry path. Cache verification against the descriptor avoids false-ready states. Persisting the last session/scope in IndexedDB lets the existing lease protect a cold offline reopen without inventing a new credential. Clearing on sign-out/401 keeps the device handoff predictable.

### Revisit when

- F10-05/F10-06 add release discovery, update activation, and multi-tab coordination.
- The pilot needs a PIN/device lock for offline reopen.
- CSRF persistence policy changes or a session-refresh endpoint arrives.
- Storage quota needs a hard write block rather than a warning.
- Physical Android/iOS offline behavior is verified.
- Sign-out should also remove the last scope or all local data under a retention policy.


## ADR-075 - Conditional release discovery and one-time update prompt

### Decision

Serve `GET /counter/release.json` through `CounterReleaseController`:

- Read `config('counter.release_path')` or `public/build/counter-release.json`.
- Return JSON with `Cache-Control: no-cache, private`, a strong ETag from the contents, and Last-Modified from file mtime.
- Return 304 for matching If-None-Match/If-Modified-Since; 404 when missing.

Client discovery (`release.ts`):

- Check on startup, focus, visibility-visible, and online.
- Enforce a 30-minute cooldown in localStorage (`repair-smart.counter.release-check`).
- Send conditional validators; update ETag/Last-Modified/checkedAt on 200/304.
- Read the active release from the cached `/build/counter-release.json`.
- If the server release differs, show one shell banner with a `Later` dismiss.
- Persist `promptedRelease` and `dismissedRelease`; do not repeat the same prompt.
- Do not switch caches, call `skipWaiting`, or replace the active app.

### Context

F10-03/F10-04 make the counter offline-capable; users need a lightweight way to learn that a newer release exists without losing unsaved work. Frequent checks would waste bandwidth and annoy staff. The server build descriptor already contains the release ID, so a conditional request can confirm freshness with an empty 304 response. Update staging/activation is deliberately separate (F10-06).

### Alternatives considered

- Poll the full descriptor on every focus/startup. It wastes bandwidth and battery.
- Use only a timer. Background timers are throttled and miss foreground opportunities.
- Compare build times instead of release IDs. Hashes are content-derived and safer.
- Replace caches when a newer release is seen. It could break open forms/queued work.
- Show a modal on every check. Repeated prompts interrupt the counter.
- Put release state only in memory. A reload would re-prompt/dismiss unpredictably.
- Use IndexedDB for check metadata. localStorage is sufficient for public, tiny UI state; the active release remains in Cache Storage.
- Auto-reload. It would discard in-progress work and conflicts with the user-controlled update design.

### Why this was selected

Conditional GET gives zero body bytes on an unchanged release and a clear release ID when changed. The cooldown and one-time prompt keep the counter quiet, while the banner leaves the active cache untouched. Keeping activation out of this task preserves the staged/multi-tab design.

### Revisit when

- F10-06 adds the accept/stage/activate path.
- F10-07 adds multi-tab acknowledgement and migrations.
- The pilot wants a persistent update indicator instead of one prompt.
- Cooldown/prompt policy needs tuning.
- The descriptor grows or release metadata moves to a different endpoint.
- Physical device testing shows different foreground/visibility behavior.


## ADR-076 - Pointer-based update staging and atomic activation

### Decision

Update acceptance and activation:

- The F10-05 banner gains an explicit **Update** action; updates never start automatically.
- `CounterController::prepareForUpdate()`:
  - Saves an open intake draft first; a draft-save failure aborts before sync pause.
  - Sets `syncPaused` to block new sync claims.
  - Waits up to 10 seconds for an in-flight sync, then aborts with a retryable message.
- `resumeAfterUpdateFailure()` clears `syncPaused` and triggers a safe sync.

Worker protocol (`MessageChannel` replies):

- `STAGE_UPDATE` with the verified descriptor:
  - Caches `/counter` in `repair-smart-counter-shell-<release>`.
  - Reuses `repair-smart-counter-assets-v1` assets only after byte/SHA-256 verification; fetches only missing/changed files with `no-store`, verifies, then caches.
  - Stores `/counter/staged-release/<release>.json` in `repair-smart-counter-meta-v1`.
  - Replies `UPDATE_STAGED`; does **not** switch the pointer.
- `ACTIVATE_UPDATE` with the release:
  - Requires the staged descriptor, staged shell, and every verified asset.
  - Writes `/counter/active-release.json` (release, shell cache name, asset URLs) atomically in the meta cache.
  - Replies `UPDATE_ACTIVATED`.
- The page reloads; the worker serves the shell from the pointer’s per-release shell cache and assets from the global verified cache.

Cache model:

- `/counter/active-release.json` is the single active pointer.
- Per-release shell caches isolate old/new shells.
- The global asset cache is safe because URLs are content-hashed and each reuse is verified.
- No garbage collection of old shells/assets yet; F10-07/later maintenance owns cleanup.

Failure behavior:

- Any staging/activation failure leaves the old pointer untouched.
- The banner shows a retryable “current version is unchanged” message and sync resumes.
- A staged-but-not-activated release remains harmless until a later activation or cleanup.

### Context

F10-05 only told staff that a new release existed. Accepting an update must not lose an open intake draft or unsynced queued work, and a half-downloaded release must never become active. The generic shell and content-hashed assets allow a pointer-based model: stage and verify everything under the new release, then switch one pointer and reload. A single pointer plus per-release shell caches also gives F10-07 a clear multi-tab/migration target.

### Alternatives considered

- Activate immediately after staging without an explicit click. It would surprise staff and risk interrupting work.
- Copy the whole cache per release (assets included). It wastes storage and duplicates immutable content.
- Overwrite one shell cache in place. An old tab could receive a new shell mid-session.
- Switch the pointer before verifying all assets. A failed download would leave the app broken.
- Keep the old app without a reload. The active page would still run old JS until reload; explicit reload is clearer.
- Delete the old release before activation. It removes the rollback path on failure.
- Use `skipWaiting`/`clients.claim` to force activation. It bypasses the user-controlled flow and multi-tab safety.
- Pause sync by stopping the worker/scheduler. That affects every tab/shop; an in-process flag is scoped to the updating page for now.
- Store the pointer in the shell cache. The meta cache keeps it independent of any release.

### Why this was selected

Saving the draft and pausing claims before staging protects the two things the counter cannot lose. Staging into release-specific shells plus a verified global asset cache fetches the minimum bytes while keeping old/new builds isolated. The atomic pointer switch makes activation all-or-nothing, and retaining the old pointer on failure keeps the counter usable. The explicit protocol is testable and leaves multi-tab coordination to F10-07.

### Revisit when

- F10-07 adds multi-tab acknowledgement, activation broadcasts, and IndexedDB migrations.
- Old release caches need a retention/cleanup policy.
- Staging should wait for deployment consistency or a shell-version check.
- The 10-second in-flight sync wait needs tuning or a cancel path.
- The pilot wants a persistent “update ready” state after staging.
- A new IndexedDB schema requires a migration before activation.
- Physical device testing shows different update/reload behavior.


## ADR-077 - Multi-tab update acknowledgement and forward-only IndexedDB migrations

### Decision

Multi-tab coordination (`resources/counter/tabs.ts`):

- Use a `BroadcastChannel` transport with a `storage`-event fallback.
- Each tab announces presence and sends `tab-bye` on `pagehide`; closed tabs do not defer updates.
- Before staging and again before activating, every known tab must positively acknowledge as idle within 1.5 seconds. A busy or unresponsive tab returns a deferral and keeps the active pointer unchanged.
- Busy means update already in progress, sync in flight, draft still saving, or scoped storage not ready. An anonymous tab without a scope is idle.
- After activation the page broadcasts the new release; other tabs reload and converge on the same pointer.
- A staged announcement is informational and does not switch anything.

IndexedDB migration:

- Bump the database to version 2.
- The upgrade is additive only: backfill `scopeKey` indexes, add a `state` index to `commands`, and write `schema_version`/`schema_migrated_from` metadata. Never drop or rewrite existing stores/records.
- Set `onversionchange` to close the connection. Old-version opens fail with `VersionError`; `VersionError`/`InvalidStateError` map to `SCHEMA_OUTDATED` with reload guidance, so stale tabs fail closed instead of corrupting data.
- Future schema changes follow the same pattern and must preserve queued commands.

Retention/rollback:

- The active pointer records `previous_release` and `previous_shell_cache`.
- Activation retains the previous shell cache and all global verified assets; no automatic deletion occurs.
- IndexedDB is forward-only. The previous v1 bundle cannot open a version-2 database; it shows `SCHEMA_OUTDATED`. A real rollback needs a v2-compatible bundle or explicit data discard (which loses pending work). Record this limitation in release notes.

### Context

F10-06 made updates all-or-nothing per tab, but a second tab could still have an unsaved draft or sync in flight when the pointer switched, and a stale tab running old code could open a newer IndexedDB without a migration plan. The pilot needs tabs to agree before an update and needs local data to survive the first schema evolution. Rollback safety must be explicit because IndexedDB cannot be downgraded in place.

### Alternatives considered

- Ignore other tabs. A background tab could lose an unsaved draft or write through a stale schema.
- Reload every tab without acknowledgement. Busy tabs would be interrupted mid-work.
- Use `localStorage` as the only bus. Storage events are less reliable and do not fire in the sending tab; BroadcastChannel is the primary, with storage fallback.
- Treat unreachable tabs as closed. A frozen/unresponsive tab could then be interrupted; only an explicit `tab-bye` removes a tab.
- Require a modal approval in every tab. Too slow for a counter with several tabs; positive idle acknowledgement is enough.
- Drop and recreate the database on upgrade. It would destroy queued operations.
- Store migration state only in memory. Reopening would not know the previous schema.
- Implement automatic rollback. The old bundle cannot read the new schema; a real rollback needs a compatible build or data loss, so it must be a release decision.
- Garbage-collect old caches immediately. Old tabs/assets may still be referenced; retention is safer until a policy exists.

### Why this was selected

Positive acknowledgement from every known tab is simple, bounded, and prevents the common data-loss cases without a blocking modal. Additive migrations preserve queued work and make the schema version explicit. Fail-closed stale connections prevent the old tab from corrupting or downgrading data. Retaining the previous pointer/caches keeps a v2-compatible rollback possible while avoiding an unsafe automatic one.

### Revisit when

- Pilot devices show a need for a longer acknowledgement timeout or explicit per-tab prompts.
- The service worker needs to clean old release caches with a documented retention window.
- IndexedDB needs a destructive migration; require an export/discard decision first.
- A rollback-capable release process or dual-schema bundle is designed.
- Background Sync or multi-device coordination is considered.
- Physical Android/iOS multi-tab behavior is verified.


## ADR-078 - Measured counter bandwidth budgets and caching requirements

### Decision

Measure the F10-08 budgets with a gated Playwright harness (`tests/e2e/bandwidth.spec.ts`, `COUNTER_BANDWIDTH=1`):

- Use browser-context `request.sizes()` plus `response.body()`; compute gzip with Node `zlib.gzipSync(level 9)`.
- Treat Playwright's negative sizes for service-worker/cache hits as zero network bytes.
- Report static/application bodies separately from headers, TLS, and initial branch data.
- Write `test-results/bandwidth.json` and print `BANDWIDTH_REPORT=` for the evidence report.

Measured budgets on build `sha256-2ed27c...e32c`:

| Measure | Observed | Target |
|---|---|---|
| Cold core shell assets | 32,128 B gzip (raw 143,065 B) | <= 200 KB |
| Warm static assets | 0 B network (service worker) | 0 |
| Intake command | 425 B gzip | <= 10 KB |
| Status command | 309 B gzip | <= 10 KB |
| Guest tracking HTML | 1,168 B gzip | <= 10 KB |
| Conditional release check | 304, 0 B | 0 unchanged bytes |
| Accepted update | New asset 9,154 B + shell 1,540 B gzip; 0 existing assets re-fetched | Missing assets only |

Deployment requirements recorded as launch checks:

- Enable gzip or brotli for dynamic/HTML responses. The local PHP server sends no content encoding; the raw cold core (143 KB) still meets 200 KB, but production compression must be verified.
- Serve content-hashed `/build/assets/*` with `Cache-Control: public, max-age=31536000, immutable`. Without it, the local guest refresh re-downloads the 9,154 B gzip public CSS; the combined refresh is 10,322 B gzip, a documented 322 B exception over the 10 KB text budget. With immutable caching, the refresh transfers only the 1,168 B gzip HTML.

The measurement harness is excluded from the default E2E run (skipped unless `COUNTER_BANDWIDTH=1`). The budget report is `reports/bandwidth/2026-11-11-2ed27c-bandwidth.md`.

### Context

F10-08 needs encoded application-body numbers, not a Lighthouse score or a full HAR guess. The local development server does not compress or set immutable cache headers, so a naive browser measurement would conflate server configuration with application size. The counter already has a production build descriptor and service worker, so the harness can isolate cold/warm/action/update phases and report each separately.

### Alternatives considered

- Lighthouse only. It reports a single page-load score, not per-action command bytes or conditional/update behavior.
- Server access logs. They miss service-worker cache hits, request bodies, and gzip computed sizes; headers are mixed in.
- A full HAR only. Useful later, but harder to assert per phase and less stable for a repeated gate.
- Count raw bytes only. The budget is encoded bodies; raw understates the production difference.
- Count headers/TLS in the budget. The launch boundaries explicitly exclude them.
- Enable compression in the local PHP server. It would test a development configuration, not the production reverse proxy; record it as a deployment check instead.
- Add a Laravel static-asset route for cache headers. It bypasses the real web server behavior and creates an app route for static files.
- Include the public CSS in the guest text-action budget. It is a static asset; report it separately and require immutable caching.

### Why this was selected

The harness is repeatable, phase-specific, and directly asserts the published budgets. It captures worker-originated fetches at the context level and normalizes cache-hit sizes, so warm/update results reflect real network behavior. Separating static assets, initial data, and headers keeps the budget interpretation honest. The two deployment requirements are explicit and testable on staging.

### Revisit when

- Staging/production reverse-proxy behavior is measured with a HAR and real compression/caching.
- F10-09 adds device/network profiles; rerun the harness there.
- A release exceeds the action/update budget; record a specific exception and acceptance test.
- The public CSS or core bundle grows materially.
- The guest page gains a logo or other static assets.
- Background Sync or provider callbacks add new request types.


## ADR-079 - Foreground-only recovery and mobile cache-eviction verification

### Decision

Recovery and device verification:

- Do not use Background Sync as a dependency. The counter uses startup, `online`, `focus`, and manual sync triggers; `registration.sync.getTags()` is empty in Chrome and WebKit before/after pending work.
- Cache eviction is fail-closed in the readiness UI:
  - After caches are deleted, the shell must not continue to say `Offline ready`.
  - A readiness check shows `Offline setup is incomplete. Retry when online.` and exposes Retry.
  - Reconnecting triggers the automatic online repair and returns to `Offline ready`.
- Add Chrome Pixel 7 mobile emulation and a focused WebKit iPhone 13 flow:
  - Sign in, install-like manifest metadata, service-worker control, close, offline reopen, saved scope/queue, offline banner, no horizontal overflow.
- Use `playwright.webkit.config.ts` on port 8011 for the focused WebKit flow; keep the default Chrome suite ignoring that spec.
- Close the Phase 10 gate locally with physical Android/iOS installation, OS backgrounding, and the real handset SMS check recorded as launch gates.

### Context

The pilot uses Android Chrome and iOS Safari, and Background Sync is not consistently available. The counter already recovers in the foreground, but F10-09 needs proof that a browser without Background Sync still syncs pending work and that evicted caches do not leave a false offline-ready state. Physical devices are unavailable on this host, so WebKit and mobile emulation are the strongest available evidence. The Phase 10 gate must close without overstating physical-device verification.

### Alternatives considered

- Rely on Background Sync. It is not supported consistently, especially on iOS; the foreground path must remain the guarantee.
- Add Background Sync as a fallback. It would add registration/auth/queue complexity without proving the cross-browser path.
- Keep showing `Offline ready` after eviction. Staff would trust a shell that cannot actually open offline.
- Reload automatically after eviction. Offline reload cannot render the shell; the open page should fail closed instead.
- Test only desktop Chrome. It misses WebKit/Safari service-worker and layout behavior.
- Skip WebKit because no iPhone is available. Installing Playwright WebKit gives useful engine coverage, provided the limitation is recorded.
- Claim physical installation from emulation. It would misrepresent the evidence.

### Why this was selected

Foreground recovery matches the product guarantee and the documented pilot constraints. The readiness UI fails closed on eviction and recovers through the same online trigger staff already use. Pixel 7 Chrome and WebKit iPhone coverage exercise the supported engines and installed-like start URL without pretending emulation is a physical device. The gate is closed locally with explicit launch checks remaining.

### Revisit when

- Physical Android/iOS devices are available.
- Background Sync becomes a required enhancement with explicit auth/queue rules.
- Cache eviction behavior differs on a real iOS device.
- Old release cache cleanup is designed.
- The Phase 09 SMS gate and GitHub Actions gate are resolved.


## ADR-080 - Consolidated authorization matrix and invitation identity binding

### Decision

Maintain a consolidated authorization matrix (`tests/Feature/AuthorizationMatrixTest.php`) covering:

- Counter API actors: anonymous, platform-only, owner, front desk, disabled membership, disabled grant, inactive branch, multi-shop, wrong branch, wrong shop, and direct IDs.
- Filament panels: platform pages and every owner shop page, split by actor.
- Token paths: public tracking (wrong shop/unknown/rotated/revoked/suspended) and invitations (wrong identity/expired/revoked/suspended).
- Restricted-role SQL: all tenant tables are invisible without context and cross-shop rows are hidden; a cross-shop insert is rejected by RLS.
- Every denied request is checked against a business-table snapshot so a denial cannot silently create a repair, receipt, change, token, SMS intent, or membership.

Invitation identity binding:

- `InvitationRedeemer` rejects any authenticated user whose email does not match the invitation (case-insensitive) or who is disabled, before creating an account or membership.
- `InvitationController@show` allows redemption only for a matching authenticated email or an anonymous visitor when no account exists for the invited email.
- The view shows sign-out guidance for a wrong authenticated user even when the invited account does not exist.
- Regression test: `InvitationTest::test_authenticated_wrong_user_cannot_create_an_invited_account`.

Panel matrix tests are split per actor because Filament's panel/tenant/auth-guard state is request-scoped in production but cached within a single test method; separate tests avoid a test-only state leak while still covering the same matrix.

### Context

F11-01 requires a complete authorization matrix, not just scattered denial assertions. The existing suites covered most paths, but there was no consolidated no-side-effect proof and no check for an authenticated wrong user redeeming an invitation whose email had no account. The invitation gap could create an account for another email and bypass the sign-in-as-invited rule. The SQL matrix also needed to prove every tenant table, not only branches.

### Alternatives considered

- Rely on the existing scattered tests. They missed the invitation gap and did not prove no side effects across every path.
- Allow an authenticated wrong user to create the invited account. The invited membership goes to the new account, but it bypasses the identity-binding rule and creates an account without signing out.
- Only show the wrong-identity warning when the invited account exists. That was the source of the gap; the rule applies regardless of account existence.
- Run the full panel matrix in one test. Filament's cached panel/tenant/auth state made actor switches unreliable in the test harness; per-actor tests are equivalent and stable.
- Use the migration role for SQL isolation. The task requires the actual restricted runtime role; using the owner role would hide RLS failures.
- Snapshot only repair counts. The matrix now covers all business tables, including audit and membership directories.

### Why this was selected

The consolidated matrix gives one auditable place for actor/path expectations and no-side-effect proof, while existing focused suites remain the detailed behavior tests. Invitation identity binding is enforced at the service boundary, so both HTTP and future callers get the same rule. Per-actor panel tests avoid a test-only guard-cache leak without weakening coverage. The runtime-role SQL matrix proves the tenant boundary across every RLS table.

### Revisit when

- New routes, panels, commands, token types, or RLS tables are added.
- A platform support role or cross-shop owner workflow is introduced.
- Invitation reissue/transfer semantics change.
- Livewire actions move off authorized pages and need explicit policies.
- A real device/CI matrix is available.


## ADR-081 - Privacy/logging redaction scope and external sink requirements

### Decision

Application logging:

- Extend `SensitiveDataRedactor` to cover free-form email addresses, generic international E.164-style phone numbers, and `session_id`/`csrf_token`/OTP keys.
- Keep keyed redaction for phone/recipient/email/customer/contact/complaint/condition/token/secret/authorization/cookie/API key/address/session/CSRF/OTP fields.
- Keep exception trace args stripped and API errors bounded; the exception context adds only `request_id`.
- Audit summaries pass through the same redactor before write.
- No analytics, error-reporting SDK, session replay, or advertising code without a privacy review and a no-token/no-PII contract.

Data handling:

- SMS recipient and payload stay encrypted in `sms_outbox`; queued jobs carry only shop/message UUIDs.
- Tracking/invitation tokens stay hashed/encrypted at rest and are redacted from logs.
- Counter/tracking/invitation responses remain private/no-store; the service worker caches public assets only.
- IndexedDB remains a local, branch-scoped, lease-bound staff working set; it is cleared on sign-out/401 where applicable and requires a managed device.

External sinks:

- Production reverse-proxy access logs must omit query strings and mask `/s/{shop}/t/*` and `/invite/*`. The application cannot rewrite upstream logs; document the required nginx/Apache/managed-host configuration.
- Hubtel receives the recipient and SMS body (shop name + tracking URL) over HTTPS; provider retention/DPA is an external input.
- Password-reset emails go to the configured mail provider; provider retention is an external input.
- Log/backup retention, access, and incident ownership remain external inputs.

### Context

F11-02 needs evidence that synthetic identifiers do not leak through logs, exceptions, audit events, queued jobs, caches, or provider calls. Existing redaction covered keyed fields and token/search URL patterns but missed free-form emails, non-Ghana phone numbers, and session/CSRF keys. The web server access log is outside Laravel; it can capture token paths and query strings unless the reverse proxy masks them. No analytics are configured, which is safer for the pilot but must remain an explicit decision.

### Alternatives considered

- Redact every free-form string. It would hide useful diagnostics and still not catch arbitrary names; the policy is to not log PII.
- Add a regex for every possible phone/name format. False positives and maintenance grow; cover known formats and keyed fields.
- Log provider request/response bodies for debugging. They contain recipient/content; sanitized classifications are sufficient.
- Rely on the application redactor for access logs. The upstream server writes them before Laravel sees the response; proxy configuration is required.
- Add analytics for pilot metrics. No analytics is the safer default; add only with a privacy contract.
- Store SMS plaintext for support. Encrypted payload/recipient plus owner-visible status is sufficient.
- Keep full exception traces with args. Trace args can contain request data; strip them.

### Why this was selected

The redactor now covers the realistic free-form identifiers while keeping logs useful. Encrypted outbox/job separation keeps queued work PII-free. Private response headers and the worker cache keep staff/token data out of shared caches. The access-log requirement is explicit because it cannot be fixed in-app. No analytics keeps the pilot surface small.

### Revisit when

- A new logger, analytics, error reporter, or provider is added.
- Reverse-proxy/host access-log configuration is verified in staging.
- A new phone/name format or free-form field enters logs.
- IndexedDB retention/encryption policy changes.
- Provider DPA/retention or mail provider changes.
- Log/backup retention policy is approved.


## ADR-082 - Deterministic two-connection race and rollback tests

### Decision

Use committed fixtures plus two real runtime database connections for race/failure verification (`RaceAndFailureTest`):

- Create one shop/branch/owner/repair through the migration connection, applying the tenant setting because forced RLS also applies to that role.
- Open two runtime connections; use `SELECT ... FOR UPDATE` with a 250 ms `lock_timeout` to assert contention (`55P03`).
- After the first connection commits, exercise the retry/conflict path.
- Cover duplicate `(shop_id, op_id)` receipts, branch display-number allocation, same-repair version conflicts, SMS worker claims, token rotation, and forced repair rollback.
- Clean up all business/directory rows in `tearDown`; roll back any open transactions and purge the second connection.

The tests complement, not replace, the existing service/HTTP suites:

- `RepairConcurrencyTest` for the branch lock.
- `RepairAtomicityTest` for duplicate history/rollback.
- `CounterIntakeCommandTest`/`CounterStatusCommandTest` for replay/conflict.
- `SmsDispatchTest` for claims/leases.
- `TrackingTokenRotationTest` for one-current-token.
- `TenantContextTest`/`BranchRowLevelSecurityTest` for connection reuse and RLS.

### Context

F11-03 needs evidence that database invariants hold when two writers contend, not just when calls are sequential. PHPUnit's `DatabaseTransactions` cannot share uncommitted fixtures with a second connection, so a committed minimal fixture is required. Multi-process forking is heavier, can destabilize PostgreSQL/CI, and does not add much over deterministic row locks for the invariants here. F11-06 will add throughput/latency load with many sessions.

### Alternatives considered

- Only sequential tests. They miss the row-lock/unique-constraint behavior under contention.
- `pcntl_fork` or parallel HTTP processes. More realistic timing but nondeterministic, harder to clean up, and not necessary to prove the invariants.
- `DatabaseTransactions` plus a second connection. The second connection cannot see uncommitted fixtures.
- Truncate the whole test database between tests. Destructive and masks cleanup defects.
- Use the migrator role for the race writes. The task requires the restricted runtime role; the migrator is only setup/cleanup.
- Increase the lock timeout to wait. A deterministic `55P03` is faster and proves the lock is held.

### Why this was selected

Committed minimal fixtures make the second connection see the same rows. A short lock timeout deterministically proves the first writer holds the lock, and the post-commit retry/conflict proves the invariant. The tests are fast, isolated, and clean up explicitly. Existing focused suites remain the detailed behavior proof, while this test is the contention/failure proof.

### Revisit when

- F11-06 runs the 30-session performance workload; add contention/latency measurements there.
- A true multi-process stress harness is needed for queue/worker or infrastructure failure behavior.
- Lock timeouts/retry policy change.
- New locking/unique invariants are added.
- CI can run the concurrency suite reliably.


## ADR-083 - Actionable storage failure and explicit local-work recovery

### Decision

Device/data failure handling:

- Map storage-open failures to specific messages:
  - `SCHEMA_OUTDATED`: reload the counter.
  - `BLOCKED`: close other tabs and retry; local work remains.
  - `QUOTA_EXCEEDED`: local work is preserved; free space and retry.
  - `UNAVAILABLE`/`FAILED`: existing unsynced work may be lost; do not clear browser data; online counter remains usable.
- Add a `Retry storage` button in the queue error state. It re-opens the device-storage scope and refreshes issues on success.
- Keep the queue usable online while storage is unavailable.
- Keep pending work until an explicit `Discard local work` confirmation; never auto-delete on a storage error or revoked/conflict state.
- The discard notice says the scoped pending work was discarded; the storage/draft rows are removed.
- Add tab-close and discard browser flows; keep unit coverage for quota, lease expiry, conflict, auth pause, and invalid schema.
- Make the login rate limit configurable (`LOGIN_RATE_LIMIT`, default 5) and raise it only in the isolated E2E Playwright process to avoid throttle collisions across flows.

### Context

F11-04 needs users to see an actionable state for every local-data failure, not a generic "storage unavailable" or a silent discard. The counter already retained pending work on lease expiry, conflicts, and auth pause, and cache eviction failed closed. Remaining gaps were: no retry action for a failed storage open, no explicit warning that an unavailable/corrupt browser store may mean irreversible loss, and no browser proof that a tab close or explicit discard preserves/removes the right work.

### Alternatives considered

- Keep one generic error. It does not tell staff whether to close tabs, free space, reload, or stop clearing data.
- Auto-discard on storage failure. It would destroy the only copy of unsynced work.
- Auto-reload on schema mismatch. It can loop and does not explain why.
- Hide the queue when storage fails. Online work should remain usable.
- Add a local export now. Useful but outside the pilot scope; the warning is the safe minimum.
- Disable login throttling globally for E2E. The config only raises it in the E2E server process; production stays at 5.

### Why this was selected

Specific messages and a retry action turn an opaque failure into a safe, actionable state. Keeping the queue online and retaining pending work avoids data loss. Explicit discard remains the only destructive path. Browser flows prove tab close and discard behavior; unit tests cover the storage/lease/schema edges that are hard to force in a browser.

### Revisit when

- A local export/backup flow is added.
- Real device quota/eviction behavior is measured (F11-06/F10-09 follow-up).
- Conflict recovery needs bulk actions.
- IndexedDB schema migrations become destructive.
- The login rate limit needs a different production value.


## ADR-084 - Accessibility smoke checks, AA contrast, and 200% zoom

### Decision

Accessibility verification:

- Add a Playwright accessibility smoke test covering:
  - Heading/labelled comboboxes/searchbox/button/live-status roles.
  - Status text in addition to color.
  - At least 44x44 CSS px for the primary New intake action.
  - Keyboard order sign-out -> New intake -> form.
  - Empty-submit focus and visible required text.
  - Contrast of h1, primary action, and storage status at 4.5:1 or better.
- Resolve computed Tailwind v4 `oklch()` colors through a 1x1 canvas pixel before calculating contrast.
- Change counter muted text from `text-stone-500` to `text-stone-600` because the storage status measured 4.39:1, below WCAG AA for normal text.
- Add a 200% CSS zoom test at 360 px: no horizontal overflow; New intake and intake fields remain usable.
- Make counter API rate limits configurable (`config/counter.php`) and raise login/counter limits only in the isolated E2E server process so the growing suite does not fail on 429s.

### Context

F11-05 needs practical accessibility evidence across the counter workflows, not only a desktop screenshot. The existing flows already covered 360 px, long labels, keyboard order, and loading/offline text. Remaining gaps were a consolidated role/name smoke check, a contrast measurement, explicit touch-target proof, and 200% zoom behavior. The first contrast probe failed because Tailwind v4 returns `oklch()` values; the storage status then genuinely failed AA at 4.39:1.

### Alternatives considered

- Add axe-core/Lighthouse as a dependency. Useful later, but a sampled contrast probe plus role/keyboard checks covers the pilot and avoids a new dependency now.
- Rely on a manual screen-reader audit only. No physical screen reader is available; automate the role/name/focus baseline and record the manual limitation.
- Ignore the 4.39:1 result. It is below AA; darkening muted text is a small, safe fix.
- Use browser UI zoom. Playwright cannot directly set the browser zoom UI; CSS `zoom: 2` is a deterministic reflow proxy and is recorded as such.
- Keep hard-coded E2E throttles. The growing suite hit login and counter 429s; config-bound limits raised only in the E2E process keep production defaults intact.

### Why this was selected

The smoke test is fast, deterministic, and checks the most important accessibility properties without a new runtime dependency. The contrast fix is a one-class change with real user benefit. The 200% zoom test proves the layout reflows. Config-bound E2E limits remove flakiness without weakening production throttling.

### Revisit when

- A physical screen reader/device is available.
- Axe-core or a formal WCAG audit is added.
- Contrast is sampled across more components or dark mode is introduced.
- Browser UI zoom/OS text scaling is tested on real devices.
- Touch target sizes or long-label layouts change.
- Rate-limit values need production tuning.


## ADR-085 - Shared bootstrap lock, lookup index, and 30-session benchmark

### Decision

Performance harness:

- Add `scripts/benchmark-counter.php`:
  - Refuses non-`_test`/`_bench` databases.
  - Seeds one synthetic branch, 30 staff, 100 active repairs, statuses, and change rows.
  - Forks 30 staff sessions; each performs bootstrap/changes/lookup iterations plus one intake and one status update.
  - Aggregates p50/p95/max latency and wall time.
  - Measures SMS worker throughput with a no-op accepting provider.
  - Runs EXPLAIN (ANALYZE, BUFFERS) plans and cleans up every synthetic row.

Tuning:

- Change `CounterFeed::bootstrap()` from `lockForUpdate()` to `sharedLock()` on the branch. Reads keep the cursor stable and can run concurrently; writers still take an exclusive branch lock.
- Add `repairs_shop_branch_display_index` on `(shop_id, branch_id, display_number)` for explicit repair lookup (migration `2026_11_11_000034`).
- Keep the branch write lock for intake/status; display-number and version correctness depend on it.
- No asset-budget change: the current build is ~32.7 KB gzip core, under the 200 KB target.

Results (2 vCPU, 1.9 GiB, 100 repairs, 30 sessions):

- Bootstrap p50 848 ms -> 501 ms; p95 1,200 ms -> 742 ms.
- Intake/status p95 ~1.7-2.0 s under 30 simultaneous writers; branch lock serialization is expected.
- Lookup now uses the new composite index.
- Worker throughput ~77 messages/s with a no-op provider.
- The remaining read latency is CPU/process contention on the 2-vCPU host, not a missing DB index.

### Context

F11-06 needs a repeatable workload to find pilot-blocking bottlenecks. The benchmark showed exclusive bootstrap locks serializing all reads, while the actual repair/status queries were sub-millisecond. The pilot host is much smaller than a production host, so the result is a tuning signal, not a production SLA.

### Alternatives considered

- Remove the bootstrap branch lock entirely. A writer could change the cursor between the repair snapshot and cursor read, causing a missed repair in the delta.
- Use `REPEATABLE READ` for bootstrap. A larger isolation change; the shared lock is simpler and keeps the existing transaction model.
- Change writes to `SKIP LOCKED` or optimistic allocation. Display numbers/versions need serialization; skipping could duplicate or gap numbers.
- Add more indexes. The measured queries already use existing/new indexes; adding unused indexes increases write cost.
- Change the asset budget. The current core is far below 200 KB; no need.
- Only run sequential timing. It would miss the branch lock contention and CPU saturation that 30 sessions expose.
- Run HTTP load through `artisan serve`. The built-in server is single-threaded; direct service calls isolate the database/lock behavior. A staging HTTP test remains a follow-up.

### Why this was selected

The shared lock fixes the measured read serialization without weakening the branch-consistency guarantee. The lookup index matches the exact filter set and is confirmed by EXPLAIN. The harness is repeatable, cleans up, and records the host/workload so the result is interpretable. Keeping the write lock preserves correctness; the report documents that production sizing must be based on a larger host and a real HTTP load test.

### Revisit when

- Staging/production host sizing is selected; rerun with an HTTP load test and realistic staff count.
- The real SMS provider is configured; include network latency in worker throughput.
- The branch has materially more historical repairs/changes; rerun EXPLAIN.
- The bootstrap snapshot can use a different consistency mechanism.
- More than 30 concurrent staff or multi-branch load is expected.
- CI can run the benchmark reliably.


## ADR-086 - Frozen v1 command compatibility and additive migration checks

### Decision

Deployment compatibility:

- Add `DeploymentCompatibilityTest`:
  - Sends a frozen v1 intake envelope twice; both requests succeed with the same receipt, one repair, one receipt, one status event.
  - Asserts the additive lookup index is deployed.
- Exercise the additive index migration with the migrator role:
  - Seed a committed `RS-000001` repair.
  - Run `migrate:rollback --step=1` (drop the index).
  - Confirm the repair is still present and the lookup works.
  - Run `migrate` (re-add the index) and confirm the same repair/reference.
  - Reset the disposable test DB afterward.
- Keep update/worker compatibility evidence:
  - F10-06 update failure retains the old pointer/build; successful update preserves a pending command + draft and syncs once.
  - F10-07 retains the previous shell cache/assets and records `previous_release`/`previous_shell_cache`.
  - F11-03/F09-04/F09-05 cover forced rollback and one-claim/ambiguous worker behavior.
- Document the forward-only IndexedDB rollback limitation: the previous v1 bundle cannot open a v2 database; a rollback needs a v2-compatible bundle or explicit data discard. Old shell/assets are retained for a v2-compatible rollback.

### Context

F11-07 needs evidence that an old client's queued work still reaches a valid outcome after a backend/release change, and that additive schema changes do not lose data. A true stored old JS bundle is not available without maintaining an old build artifact; the API is versioned `v1`, so a frozen envelope plus the existing release/update E2E provides concrete evidence. The index migration must be exercised with the migrator role because the runtime role is intentionally denied DDL.

### Alternatives considered

- Keep a full old build artifact and serve it. More realistic, but requires a second asset pipeline/contract test and is not needed while the API remains v1; the old pending-command E2E covers the data path.
- Drop/re-add the index as the runtime role in a PHPUnit test. The runtime role correctly cannot DDL.
- Assume the additive migration is safe. The rollback/up check with a seeded repair proves it.
- Add an automated rollback UI. IndexedDB is forward-only; a v2-compatible bundle or data discard decision is required.
- Delete old release caches to save space. Retention is deliberate; cleanup is a later policy.

### Why this was selected

The frozen envelope proves the oldest contract shape remains accepted and idempotent. The seeded rollback/up check proves the additive index migration does not touch repair data. The existing update/worker E2E covers the data-preserving behavior and old-asset retention. The rollback limitation is explicit, so a release decision cannot assume a safe downgrade.

### Revisit when

- The counter API version changes or the command envelope changes.
- A real old-bundle staging deploy is available.
- IndexedDB becomes backward-compatible or a rollback bundle is built.
- Old release cache cleanup is scheduled.
- A staging deployment/rollback rehearsal is performed (F12).


## ADR-087 - Phase 11 regression gate complete locally with open launch gates

### Decision

Mark the Phase 11 gate complete locally after the full regression:

- 328 PHP tests / 3040 assertions passed.
- Formatting, strict TypeScript, 112 unit tests, 18 Chrome Playwright flows, the gated bandwidth harness, the WebKit iPhone flow, and the production build passed.
- The 30-session benchmark and deployment-compatibility checks are recorded.
- Phase 11 reports cover authorization, privacy/logging, race/rollback, device/data failures, accessibility, performance, and deployment compatibility.

Do not approve launch. The following remain open launch gates:

- Real staging/handset SMS delivery (EXT-004/006/007/008).
- GitHub Actions execution/inspection (ADR-014; billing).
- Physical Android/iOS installation, home-screen launch, OS backgrounding, and storage pressure.
- Staging HTTP load/host sizing, reverse-proxy access-log masking, compression, and immutable asset caching.
- Old-release cache cleanup, provider/mail retention/DPA, backups/restore, and incident ownership.

Phase 12 may begin with deployment-target selection and documentation, but no staging or production deployment may proceed until the owner supplies the external inputs and the required gates are resolved.

### Context

F11-08 closes the Phase 11 hardening work. The automated suite is comprehensive and green locally, but several required checks are external: real SMS credentials/sender/handset, CI billing, physical devices, production-like hosting, and legal/retention inputs. Marking launch ready from local tests would overstate the evidence. Keeping Phase 11 open would block the non-destructive Phase 12 planning/selections that the owner needs.

### Alternatives considered

- Mark launch ready. Rejected; real SMS, CI, physical devices, and staging checks are unrun.
- Keep Phase 11 open until every external input arrives. Rejected; deployment-target selection and staging planning can proceed without launching.
- Hide the open gates in a general risk list. Rejected; they are explicit launch gates with owners/inputs.
- Run a production deploy to generate evidence. Rejected; no hosting/approval and real SMS is blocked.

### Why this was selected

The local gate is honest and reproducible, while the remaining work is clearly external or staging-specific. Phase 12 can select/document a target and prepare staging without pretending the pilot is launch-ready. The open gates remain visible in the verification record and handoff.

### Revisit when

- EXT-004/006/007/008 are supplied and F09-08 passes.
- GitHub Actions billing is resolved and both jobs are inspected.
- Physical devices and staging HTTP/proxy/load checks are available.
- F12 staging/production rehearsal produces evidence.
- The owner approves launch.


## ADR-088 - Managed PaaS preference with a custom PostgreSQL role gate

### Decision

The owner selected a **managed Laravel/PaaS** deployment target on 2026-11-11 and did **not** approve paid provisioning yet.

Planning rules:

- Prefer a managed PHP runtime with managed PostgreSQL, persistent queue workers, a once-per-minute scheduler, private object storage, TLS/custom domains, and backups/PITR.
- No paid resource, domain purchase, or staging/production account may be created without owner approval of a specific vendor, plan, and monthly cost.
- Record requirements, candidates, cost range, retention/RPO/restore expectations, and owners in `docs/deployment-target.md`.
- Keep deployment automation provider-agnostic until a host is selected.

Hard capability gate:

- The target must support a separate migrator role (DDL/ownership) and runtime role (DML only), `GRANT`/`REVOKE`, `ENABLE/FORCE ROW LEVEL SECURITY`, and policy creation.
- A managed database that only exposes fixed read-only/read-write users is **not approved** unless it can prove that forced RLS constrains the runtime user and that the migrator/runtime split is reproducible. Do not weaken the RLS model to fit a provider.
- Confirmed provider documentation (retrieved 2026-11-11) shows Laravel Cloud managed RDS users are read-only or read-write with database scope; that is treated as an unproven capability gap, not an accepted design.
- If no managed PaaS can satisfy the role model, the fallback is a managed VPS/Forge-style host where PostgreSQL roles are controlled by the project, recorded as a scope change.

F12-01 remains **blocked** until the owner supplies the vendor/plan, cost ceiling, role-capability confirmation, domain/DNS/TLS ownership, and backup/incident owners. Provider-agnostic F12-03 work may continue.

### Context

F12-01 must choose hosting with supported PHP, PostgreSQL roles, TLS, workers, scheduler, object storage, and backups, and document cost, retention, restore, and owners. The application's tenant boundary depends on forced PostgreSQL RLS with a non-owner runtime role; many managed database products only offer fixed read-only/read-write users. Selecting a convenient PaaS without checking that capability would silently turn RLS into a no-op. The owner wants a managed target but has not approved spending, so provisioning and vendor commitment must wait.

### Alternatives considered

- Pick a vendor and provision a small plan immediately. Violates the owner's no-paid-provisioning decision and commits budget before capability checks.
- Default to a self-managed VPS. More PostgreSQL control, but higher operational burden and not the owner's preference.
- Weaken RLS or run as the table owner. Rejected; it removes the database-level tenant boundary.
- Use a fixed read-write managed user and rely on application scoping. Rejected; the design intentionally keeps a database backstop.
- Wait for every external input before any Phase 12 work. Stalls useful provider-agnostic automation.
- Quote exact prices without a current provider check. Misleading; prices/plans change.

### Why this was selected

The managed-PaaS category matches the owner's preference and the pilot's operational capacity, while the explicit role gate prevents a convenient but insecure choice. Recording a cost range (not a quote) and the exact blocking inputs lets the owner decide without a hidden commitment. Continuing provider-agnostic deployment automation keeps progress without provisioning.

### Revisit when

- The owner approves a vendor, plan, cost ceiling, and provisioning.
- A candidate proves custom roles/forced RLS on a trial or staging database.
- The role model cannot be met and a VPS/Forge-style host is approved instead.
- Provider pricing, regions, or backup/PITR capabilities change.
- F12-02 staging is ready to provision.


## ADR-089 - Immutable release artifacts with asset-first, descriptor-last deployment

### Decision

Build and deploy from immutable artifacts, not from the live working tree:

- `scripts/build-release.sh` exports a git commit with `git archive`, installs from `composer.lock`/`package-lock.json`, builds Vite, writes `release-manifest.json`, and verifies every descriptor asset.
- The artifact excludes `.env`, `node_modules`, project docs, tests, reports, logs, and repository metadata.
- `scripts/migrate-release.sh` runs migrations separately through `pgsql_migration` with `DB_MIGRATION_USERNAME`/`DB_MIGRATION_PASSWORD`; it refuses a shared migrator/runtime role unless explicitly allowed for a disposable test DB, prints pending status and pretend SQL, applies, and fails if anything remains pending.
- `scripts/publish-release.sh` uses a symlink layout:
  - `releases/<id>/` contains code + immutable assets + descriptor;
  - `shared/.env` and `shared/storage` are symlinked into each release;
  - `current` switches atomically with `ln -sfn` + `mv -Tf`.
- Publish order is enforced:
  1. verify source artifact;
  2. copy code/assets, excluding descriptor;
  3. fail if a descriptor is already present;
  4. verify every descriptor asset in the new release;
  5. copy `public/build/counter-release.json` last;
  6. verify the complete release;
  7. compile config/view caches;
  8. switch `current`;
  9. restart workers and smoke test.
- `config:cache` and `view:cache` are run; `route:cache` is not, because the app registers closure routes.
- `scripts/rollback-release.sh` switches the symlink back, restarts workers, and smoke tests. It does not reverse migrations; a differing migration set requires `--force` after review.
- Old release directories and assets are retained (default keep 5, current/previous protected), so old clients keep their content-hashed assets.
- The scripts are provider-agnostic. No host is provisioned; F12-01 remains blocked on owner vendor/cost approval and PostgreSQL role proof.

### Context

F12-03 requires a clean build from lockfiles, separate verified migrations, immutable assets before the descriptor, worker restart, rollback documentation, and proof that a redeploy of the same commit is safe. The counter release descriptor points at content-hashed assets; publishing it before the assets would make an installed client request missing files. Switching a single symlink gives an atomic code/descriptor boundary while keeping the previous release available. The runtime/migrator role split must be preserved because forced RLS is the tenant boundary.

### Alternatives considered

- Build in the live checkout/deploy in place. Simpler, but leaves mixed old/new files and no clean artifact evidence.
- Copy the whole release including the descriptor in one rsync. It makes the descriptor visible before the asset/verify boundary and weakens ordering proof.
- Shared assets directory for all releases. Lower disk use, but requires web-server symlink/CDN assumptions and complicates old-release isolation; per-release assets are simpler for the pilot.
- Run migrations from the web release with runtime credentials. Rejected; runtime must not have DDL and the roles must stay separate.
- Run `route:cache`. Laravel cannot serialize the closure routes in this app.
- Auto-reverse migrations on rollback. Rejected; migrations are additive and a down-migration can destroy data. Rollback is code-only with a compatibility guard.
- Delete old releases immediately. It removes the rollback path and breaks clients with an old shell.
- Use a provider-specific deploy tool only. It would not be testable locally or portable if the F12-01 host changes.

### Why this was selected

The artifact is reproducible from a commit and lockfiles, and its manifest makes the exact commit, migrations, and assets auditable. The enforced ordering removes the most dangerous counter-update failure (descriptor before assets). The symlink switch is atomic and keeps the previous release for rollback. Separate migrations preserve the RLS role model. The scripts were exercised end to end locally, including two builds of the same commit, a deploy, a live smoke test, and a rollback.

### Revisit when

- A real staging host is selected; rerun the scripts and record provider-specific build/deploy hooks.
- The provider cannot keep a symlinked release layout; translate the order into its release mechanism.
- `shared/.env` changes need cache recompilation or a provider env-injection strategy.
- Shared assets/CDN becomes preferable to per-release assets.
- Migrations become backward-incompatible or a v2-compatible rollback bundle is built.
- Old-release retention needs a time/size policy.
- Worker/scheduler supervision moves to a provider-managed process.


## ADR-090 - Optional curated device catalog and private repair knowledge base

### Decision

Add a post-launch, optional device catalog and repair knowledge base. The launch repair tracker remains unchanged.

- Free-text `devices.device_type`/`make`/`model` remains authoritative and is never backfilled or rewritten from the catalog.
- A global `device_catalog_entries` table stores curated reference data; `catalog_images` stores image metadata with `attribution`, `license`, and `source_url`.
- `devices.catalog_device_id` is a nullable reference. Retiring a catalog entry leaves the device snapshot intact; deleting an entry nulls the link without deleting the device.
- F17-01 adds the schema/models and compatibility test. F17-02 adds platform-admin curation, validated WebP derivatives, private originals/board media, license/attribution metadata, takedown, and a platform-admin-only preview route. F17-03 adds a draft-only local bundle importer and a bounded authenticated catalog endpoint. F17-04 adds the optional counter picker and additive IndexedDB v3 catalog cache; the catalog key is sent only when a device is selected, so frozen v1 command digests remain unchanged. No production seed data or repair KB yet.
- Images: own shop photos are preferred; Wikimedia Commons is acceptable per-file with attribution; manufacturer press assets require written commercial permission; GSMArena/PhoneArena/iFixit/distributor content is not bulk-ingested; boardview/schematic files are not ingested.
- Product images may be public after license review. Board photos are private by default and served only to authorized staff.
- The repair KB is global/read-only at first; shop-private KB tables are deferred and, if added, must use separate RLS-scoped tables rather than a nullable `shop_id`.
- Import from a versioned local bundle only; no remote image fetching. Imported entries start as drafts; publishing is explicit; retire rather than delete.
- Catalog/KB content must not enter the counter bootstrap, public tracking, or service-worker precache.

Scope is recorded in `docs/device-catalog.md` and Phase 17 of the phased plan. It does not change Phase 12/13 launch gates.

### Context

The owner asked for phone/laptop products, specs, images, boards, and laptop parts. The application currently stores only free-text device description and complaint. The launch brief explicitly defers inventory, quotes, payments, and detailed technician workflows. A full global catalog is a separate data product with copyright, licensing, accuracy, and maintenance costs. Manufacturer press assets and public schematics are usually not licensed for commercial redistribution.

### Alternatives considered

- Bulk-scrape GSMArena/PhoneArena/manufacturer press images. Rejected; publisher terms and real commercial risk.
- Ingest public boardview/schematic files. Rejected; no public license, likely leaked/NDA material.
- Make catalog selection mandatory. Rejected; breaks free-text intake, offline behavior, and unknown devices.
- Put catalog specs/images in the bootstrap or PWA cache. Rejected; bandwidth, privacy, and staleness.
- Use one nullable `shop_id` KB table for global and shop-private content. Rejected; RLS cannot safely distinguish global writes from shop writes.
- Build parts inventory now. Rejected; separate product, out of launch scope.
- Wait for perfect data before any schema. Rejected; the optional FK and compatibility test are safe first steps.

### Why this was selected

The catalog is optional, so it cannot break existing intake or queued v1 commands. The schema separates global reference data from tenant-scoped devices and records image licensing for takedown/attribution. The phased plan starts with safe foundations and defers the expensive, legally sensitive data and UI work. Own photos and technician notes are the only scalable, defensible differentiators.

### Revisit when

- The owner supplies the first 20–50 device list and photos.
- Manufacturer/supplier written permissions are available.
- An iFixit commercial plan or another licensed dataset is purchased.
- Shop-private KB or parts inventory is approved.
- Image storage/takedown ownership is assigned.
- The catalog API/offline picker is ready for bandwidth/accessibility testing.

## ADR-091 - Simplify existing counter workflows before adding features

### Decision
Use the existing branch-authorized customer/repair lookup for returning-customer intake. Search is explicit, requires a connection, and keeps result records only in the active form. A previous repair selects both its customer and device; selecting a customer alone starts a new device. Retain known-ID entry for compatibility and offline drafts. Improve navigation and connection feedback without replacing the sync/storage or tenant boundaries.

### Context
The owner requested a whole-system improvement and unfinished-feature audit on 2026-11-14. Intake exposed raw IDs and promised a future lookup despite the server endpoint already existing. The account landing omitted the primary counter entry. Queue feedback incorrectly claimed connectivity offline and duplicated an offline warning. The November 8 original specification is referenced by PROJECT_BRIEF.md but is absent from this checkout; the brief remains the governing baseline.

### Alternatives considered
- Search after every keystroke: more requests and stale-result handling on unreliable connections.
- Persist customer lookup results offline: expands local personal-data storage and lease complexity.
- Replace the frontend/framework: invasive and risks proven offline and compatibility behavior.

### Why this was selected
Explicit bounded search completes the existing workflow with the existing authorization and no schema/dependency changes. Request generations and form/scope checks ignore stale responses. Dynamic labels use DOM textContent (MDN: https://developer.mozilla.org/en-US/docs/Web/API/Node/textContent).

### Revisit when
Pilot evidence shows a need for a dedicated device list, broader repair search, or consented offline customer search.

## ADR-092 - Private executable readiness and recovery controls

### Decision
Add private CLI `ops:preflight`, `ops:heartbeat`, and `ops:health` with bounded JSON and failure exit codes. Keep `/up` as liveness. Use the existing shared database cache/queue for scheduler timestamps and unique, expiring queued worker probes. Read SMS aggregate counts under one explicit tenant transaction per shop; emit only counts, ages and fixed action messages. Check runtime-role safety/forced RLS, pending migrations, production settings and provider configuration without sending messages or exposing secrets.

Add `SMS_DELIVERY_ENABLED=false` as a recovery pause. Sweep, SMS job (before claim), reconciler and Hubtel boundary honor the pause; intents/attempts remain intact. Configuration changes require supervised worker stop/cache rebuild/restart. This is not an instantaneous cancellation of an already-started provider request.

Add a strictly local synthetic restore rehearsal and provider-independent monitoring/backup runbooks. Use the database operator for a complete RLS-protected backup/restore, and verify restored data with the restricted runtime role and original encryption key. Prefer managed automated backups/PITR for production; the local logical dump is rehearsal evidence, not the production backup policy.

### Context
The owner explicitly requested production-grade readiness on 2026-11-14. Existing local regression did not demonstrate worker/scheduler continuity, recoverability, or configuration correctness. Preflight exposed a real unapplied catalog-image migration in the development database. Live staging/provider/device/backup ownership inputs are still pending.

### Alternatives considered
- Public detailed health endpoint: leaks operational state and adds an expensive public path; private CLI fits the current deploy hooks.
- Install a monitoring/backup SaaS package: adds provider cost, data export and dependencies before a host/operator is approved.
- A scheduler timestamp alone: cannot prove a worker consumed a job. Fresh completion of an old queued probe also cannot prove acceptable queue latency.
- Disable SMS by deleting credentials or suppressing every row: loses intent or changes attempts and risks accidental retries. Explicit pause preserves state and blocks provider I/O.
- Dump using the application runtime role with row security enabled: may silently produce incomplete tenant data; require operator backup privileges and verify isolation after restore.

### Why this was selected
Uses the pinned stack with no new dependencies, schema changes, public payload changes or automated external notifications. Laravel documents `/up` as application boot liveness and unique jobs as cache-lock backed; PostgreSQL documents that RLS-protected dumps need bypass privileges for complete data and recommends production backup approaches beyond simple logical dumps. Sources: https://laravel.com/framework/docs/13.x/deployment#the-health-route, https://laravel.com/framework/docs/13.x/queues#unique-jobs, https://www.postgresql.org/docs/18/app-pgdump.html, https://www.postgresql.org/docs/18/backup.html.

### Revisit when
A host/operator is approved, queue/cache drivers change, aggregate monitoring becomes expensive, production retention/RPO is signed off, or real alert/restore evidence exists. A green automated check never replaces launch sign-off.

## ADR-093 - Configured origin for security links and exact production hosts

### Decision
Generate password-reset and tracking links from one validated APP_URL origin. Reject embedded credentials, query, fragment or path in that origin. Configure Laravel's production trusted-host middleware for the exact hostname with no implicit subdomains. Proxy allowlists remain a chosen-host configuration task; do not trust arbitrary forwarded headers.

### Context
A controlled URL-generator request reproduced a reset notification using attacker.example.test despite a separately configured trusted origin. Default request-derived URL generation is unsafe when the ingress accepts arbitrary Host values. This was not covered by the original tracking-only host-spoof tests.

### Alternatives considered
- Ingress restrictions alone: necessary but not sufficient when a host configuration is omitted.
- Globally force all URL generation to APP_URL: broader effects on existing panel/counter routes and reverse-proxy behavior.
- Permit all subdomains: unnecessary additional trust for the current single-origin release.

### Why this was selected
The framework provides reset-link customization and trusted hosts. Apply each at the relevant boundary while preserving valid local HTTP development. References: https://laravel.com/framework/docs/13.x/passwords, https://laravel.com/framework/docs/13.x/requests#configuring-trusted-hosts.

### Revisit when
Approved custom shop domains or multiple application origins are introduced. Add explicit validated hosts and tests before widening trust.

## ADR-094 - Guard test resets before execution and cleanup

### Decision
Both reset entry points source a shared guard before credentials, database commands or EXIT traps. Require loopback PostgreSQL, exact repair_smart_test (matching Tests/TestCase.php), no database URLs and no alternate migrator target. Test the guard without invoking database tools; include it in composer test.

### Context
The old setup accepted any syntactically valid DB_TEST_DATABASE. E2E seeding rejected non-test names only after setup had already run migrate:fresh; its EXIT cleanup could repeat the destructive target even when setup failed.

### Alternatives considered
- Rely on the seeder suffix check: too late.
- Accept any name ending in _test: inconsistent with PHP's exact database pin and does not constrain URL/migrator overrides.

### Why this was selected
Constrain the existing local/CI test machinery rather than add a bypass flag that could erase real data. It leaves normal runtime/deployment database configuration unchanged.

### Revisit when
Parallel isolated test databases or remote CI PostgreSQL are explicitly designed; change TestCase and guards together with side-effect tests.

Deployment follow-up (2026-11-14, ADR-092): `publish-release.sh` now invokes `cache-runtime-release.sh`, which unsets inherited DB_MIGRATION_* credentials/connection overrides before compiling config/views. Merely keeping credentials out of shared .env was insufficient when the deploy shell exported them. A process-boundary shell test verifies stripping for both commands without exposing values. The preflight also rejects migration secrets explicitly present in runtime configuration.

## ADR-095 - Precision workshop visual system

### Decision
Redesign the existing product surfaces with a shared local CSS token system: forest green navigation, warm ivory surfaces, lime actions, restrained typography, custom inline SVG icons and CSS device artwork. Add a responsive desktop rail, real cached-working-set summaries, structured repair rows, numbered intake sections, redesigned public/auth/tracking screens, and an isolated Filament theme for owner/platform screens. Preserve native inputs, stable workflow hooks, access control, offline persistence and tenant branding. Metrics describe the bounded working set, never fabricated business totals.

### Context
The owner requested a major visual redesign on 2026-11-14 after functional/production hardening. The prior UI was practical but visually generic; the product needs a coherent identity across staff/customer/management while retaining its 360px and low-bandwidth constraints.

### Alternatives considered
- A separate UI framework/component library: unnecessary runtime/bundle cost and risks replacing tested interactions.
- Raster hero photography or remote fonts: adds asset/network costs to a text-oriented repair workflow.
- Decorative charts or sample business metrics: no supporting product data; would mislead real users.

### Why this was selected
Native rendering/CSS/SVG keeps the product lightweight and directly connected to real server/scoped state. Desktop navigation collapses away at small widths, input semantics and keyboard order remain usable, and Filament remains outside counter caches. Filament theme/font/logo configuration verified against https://filamentphp.com/docs/5.x/styling/overview and the pinned installed sources.

### Revisit when
Pilot usability evidence identifies density/contrast needs, a licensed local typeface is approved, or new workflows require more navigation.

Visual-review follow-ups (ADR-095): both panel dashboards now provide actual navigation to existing authorized workflows rather than an empty welcome screen. Avatars render XML-escaped initials in an inline data URI instead of sending staff/shop initials to ui-avatars.com; the browser capture checks all visited paths for external network requests. A branch-switch race observed during visual review is fenced by the active scope/version so old sync errors/auth results cannot repaint the new branch; stale runners remain subject to the existing storage/lease fences. The real working-set overview and delayed-result cases have targeted tests.

## ADR-096 - Sourced text catalogs independently of optional photos

### Decision
Allow a catalog entry to publish with a factual source and verification date, without requiring a photo. Enforce that provenance rule in model saves and expose it in platform forms; the explicit table publish confirmation records the review date. Keep the existing per-image license, sanitization, public-product/private-board and takedown rules. Imports remain draft-only. Add a versioned, representative OEM-verified starter of 12 phones and 8 laptops; load reviewed records only into the isolated preview during owner testing. Production import/publication stays an explicit curation step.

Return aliases in the staff catalog response, match query words independently in the existing local picker, and offer an explicit cache refresh without clearing intake or IndexedDB. Retain the existing 50-entry cap; do not describe this as an all-device catalog.

### Context
On 2026-11-16 the owner asked for a usable catalog, chose phones and laptops, and suggested spec-site scraping. The table publish action incorrectly coupled useful text facts to a photo, while direct form status changes bypassed even its source check. Previously cached empty lists could hide newly curated records for 24 hours. Broad feeds are a separate acquisition/coverage problem, not a reason to keep a small sourced catalog empty.

### Alternatives considered
- Continue waiting for photos: needlessly blocks factual identification; photos have an independent review lifecycle.
- Bulk-copy publisher pages/photos immediately: no suitable permissioned source established for DeviceSpecifications/Notebookcheck; an official GSMArena bulk API/license was not verified. Do not generalize this into a claim that every extraction of a fact is prohibited.
- Connect Open Icecat immediately: documented bulk JSON/XML/CSV is a good candidate, but account eligibility, free product coverage, required attribution and asset entitlements need confirmation. No credentials/account exist here. See docs/catalog-sources.md for checked primary references.
- Download everything during staff intake: breaks latency, bandwidth and offline constraints. Keep acquisition outside the counter and use the existing draft import boundary.
- Automatically seed/update every environment: risks confusing real reference data with trial fixtures and overwriting curated state. Preserve published/retired entries and historical repair snapshots.

### Why this was selected
The existing schema/API/importer already support text-only records; no migration, dependency, live scraper or command-digest change is needed. Every starter entry has a specific OEM source and review date. Family-level specs avoid pretending laptop configuration or radio/storage variants are fixed. Generic inline icons remain application artwork rather than unlicensed product photos. This supersedes ADR-090's image dependency while retaining its optional-reference, privacy and media boundaries.

### Revisit when
An eligible Icecat account or another permissioned feed is available, a pilot device list identifies coverage gaps, product photos are cleared, or more than 50 published entries require remote query/pagination and a deliberate offline subset.

## ADR-097 - Broad phone identification and bounded online catalog search

### Decision
Expand the reviewed local bundle using the official public Google Play device CSV for recognizable Samsung/Infinix/TECNO/itel phone families and Apple's iPhone identification page. Preserve the existing starter specifications; enrich known model codes/aliases with their additional source recorded. Store factual model names/codes and source/retrieval hashes; do not infer display/RAM/battery/parts compatibility or ingest photos/descriptions. A local, deterministic Python standard-library converter has no network/database access; normal imports remain drafts and skip published/retired entries. Explicit review/publication and reviewed identifier enrichment of the nine existing phone records are separate.

Add server-side word search (including model-code facts), bounded pages of 50, exact totals and stable ordering. Default unfiltered pages distribute models across makes using a PostgreSQL row number; no popularity is invented. The staff UI uses explicit Search all models, brand shortcuts, previous/next pages, and retains the currently selected entry/form while browsing. Cache only the last bounded page for offline search, retaining free-text intake; no bulk dataset or images enters bootstrap, queued commands or the PWA precache.

Browser online/offline events update a catalog hint only; they do not authorize writes or prove server reachability. Keep an explicit retry available when the browser merely appears offline and retain saved models after a failed request. MDN warns against disabling features solely on `navigator.onLine`: https://developer.mozilla.org/en-US/docs/Web/API/Navigator/onLine. PostgreSQL stable ordering/window behavior was checked against https://www.postgresql.org/docs/18/tutorial-window.html and https://www.postgresql.org/docs/18/queries-limit.html.

### Context
The owner specifically prioritized Samsung, Infinix, TECNO, itel and iPhone on 2026-11-16 and requested all models if possible. The public Google registry contains many more names/codes than current manufacturer retail pages, but also tablets/TVs/blank/internal names. Recognized phone-family allowlists and known non-phone exclusions are a classification inference, not a claim of complete historical coverage. Google's own help says missing devices may be new or unsupported. Apple's checked identification list provides iPhone family/generation/model codes. Sources: https://support.google.com/googleplay/answer/1727131?hl=en, https://storage.googleapis.com/play_public/supported_devices.html, https://support.apple.com/en-us/108044.

### Alternatives considered
- Promise every historical phone/variant from a limited source: unverifiable and misleading. Publish exact observed coverage/counts and exclusions instead.
- Scrape publisher specs/photos: not required for identification and no suitable reuse agreement established.
- Cache all 1,000+ entries on every intake: avoidable network/storage cost; online search plus a bounded saved page fits the low-bandwidth brief.
- Search on every keystroke: unnecessary requests on unreliable connections; explicit actions retain predictable local filtering and keyboard behavior.
- Cursor pagination or new search service: a static catalog of this size fits stable bounded offset pagination in existing PostgreSQL. Revisit at much larger scale or with frequently changing feeds.
- Merge LTE/5G, Pro/Plus, year or SE-generation variants: unsafe. Normalize casing/spacing and Plus/+ spellings only; keep variant-bearing names separate and preserve actual model-code lists. Skip ambiguous/non-phone/overlong names rather than invent an intake identity.

### Why this was selected
Uses publicly offered factual identifier lists and the existing review boundary without source accounts or live scraping dependencies. Raw input stays temporary; the versioned local bundle/provenance and deterministic converter make changes reviewable. Search can reach entries beyond the initial 50 while offline behavior and existing snapshots remain intact. Publication verifies identifier facts against the source, not specifications absent from that source.

### Revisit when
Pilot devices reveal missing/misclassified families, regional/feature-phone coverage is needed, source schemas/terms change, full specifications/photos are licensed, or catalog volume/update frequency makes offset pagination expensive.

## ADR-098 - Guided intake, separate repair visits and optional staff unlock details

### Decision
Replace the long intake page with five steps (Customer, Device, Fault, Unlock, Review) in one viewport workspace. Keep all normal draft fields/legacy queued commands intact; use bounded internal result/content scrolling only when small screens, keyboards, zoom or long results need it. Keep Previous/Next visible. Move catalog selection into its own device subview. Separate a returning customer bringing a device for a new repair from a customer checking an existing job; the latter opens authorized repair status/history and never creates a repair.

The owner explicitly requested PIN/pattern capture on 2026-11-16, superseding the brief's original exclusion of passcodes for this narrow optional repair workflow. Capture PIN/password or a 3×3 pattern with pointer and keyboard support and explicit customer agreement. Store only after an accepted repair, through a dedicated online endpoint in a separate encrypted/hidden tenant table. Never include unlock values in intake commands, offline drafts/queues/cache, public timelines, SMS, audit payloads or error logs. Reveal only on explicit branch-authorized staff action with safe audit, private/no-store and CSRF protection. Clear on collection or staff deletion; expire at 30 days and purge daily. New repairs never inherit old unlock credentials. Unexpected connectivity loss preserves the repair and clearly reports that optional unlock details need to be added online.

The owner clarified that tracking means repair status/history only; no IMEI/serial/geolocation collection is added. Preserve secure guest tracking, source-derived status snapshots and post-commit SMS behavior. Real SMS delivery remains an independent launch gate.

### Context
The owner reported excess scrolling on intake/sign-in/main pages and ambiguity when a returning customer only checks a device. Inspection found all intake sections rendered together, returning lookup emphasizing device reuse rather than an existing job, decorative auth minimum content, and a full-height counter root plus external status/footer blocks. The current code records only lock state, not unlock credentials. This is a deliberate owner-authorized scope change, not an assumed relaxation of the old brief.

### Alternatives considered
- Hide overflow globally: clips errors, keyboard access and zoom content. Fit the ordinary workflow and allow bounded internal fallback scrolling instead.
- Make every visit another intake: creates duplicate repairs and loses the current job context.
- Store unlock details on the long-lived device or in offline drafts/commands: risks reuse across repairs, local credential exposure and frozen-command compatibility.
- Implement offline public-key encryption/key rotation just for unlock details: larger key-lifecycle/protocol burden before production key custody is proven. Keep the optional credential online and separate; offline repair intake still works.
- Hash unlock credentials: cannot support authorized repair work that needs the actual customer-supplied value. Use framework authenticated encryption and limited retention/reveal instead.

### Why this was selected
Uses existing authorized lookup/detail/tracking/sync boundaries, native controls, DOM-preserved steps and framework encryption without new dependencies. The separate table/endpoint keeps sensitive values out of the proven offline command/storage contract. Encryption guidance checked against https://laravel.com/framework/docs/13.x/encryption, pointer behavior against https://developer.mozilla.org/en-US/docs/Web/API/Pointer_events, viewport units against https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Values/length. Scoped pointer capture/touch handling applies only to the pattern pad. Small-screen/keyboard/zoom access takes precedence over a literal ban on every possible scroll.

### Revisit when
Pilot evidence requires offline unlock capture, a separate technician role, a different retention period, source audit/backup deletion policies, or physical-device keyboard behavior requires additional viewport handling.

ADR-098 verification refinement: normal intake, including the pattern editor, fits without internal/page scrolling at 360×800 and 1366×768; pattern targets are 52px cells. The form explicitly resets the old grid's cross-axis alignment so progress/footer stretch fully. Allow vertical document overflow as a magnification fallback instead of clipping enlarged content. A stronger 200% CSS-zoom interaction check exposed the clipped-footer risk; percentage-height and fixed-body experiments still crowded navigation. The selected overflow fallback retains normal viewport fitting and lets enlarged content be reached. MDN confirms CSS zoom affects layout; do not disable browser zoom: https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Properties/zoom. Physical keyboards/handsets still require pilot verification.

## ADR-099 - Keep public counter/PWA resources outside session middleware

### Decision
Register only the data-free GET/HEAD counter shell, manifest, release descriptor and worker script in `routes/counter-public.php` with request IDs and normal global host/security middleware. Do not run cookies, session initialization, CSRF or user-session checks on these static public responses. All authenticated `/api/counter/v1` routes retain the existing web/session/CSRF/Origin/auth/throttle boundary. Public counter resources must emit no Set-Cookie, and unsupported mutations remain 405.

### Context
The new WebKit draft-reload check reproduced sign-in loss with the installed service worker; a no-worker control passed. Safe diagnostic inspection confirmed the public manifest response created an anonymous session cookie while authenticated API requests used the staff session. Later requests carried a replacement anonymous session and returned 401. The browser's exact request/response timing is variable, but the public manifest's cookie side effect is confirmed. It came from registering static PWA files in the web/session route group, even though they are explicitly data-free. The old WebKit recovery check was offline/read-only and did not exercise a connected post-reload mutation.

### Alternatives considered
- Disable offline caching or require sign-in after reload: breaks the intended workflow and leaves the cause.
- Change only worker prefetches to `credentials: omit`: tested, two of three repeated WebKit checks still failed. Manifest discovery is a browser load, not just worker fetch. Reverted this experiment.
- Force credentials on the manifest link: unnecessary access to the staff cookie for a public asset, and other data-free endpoints would retain session side effects.
- Strip cached response cookie headers: MDN documents that Cache responses already filter Set-Cookie; the observed anonymous cookie was a network manifest response. Do not add a speculative cache rewrite.
- Selectively remove a long list of web middleware per route: fragile when framework/session middleware changes. A small explicit GET-only public route file gives the boundary a clear purpose.

### Why this was selected
Eliminates the confirmed session creation/cookie mutation at its source, keeps public shell metadata independent of the database/session and leaves authenticated mutation protections intact. Existing route names/URLs, PWA release/cache protocol and pending commands do not change. A server regression checks cookies and methods on all four routes; the connected WebKit pattern-reload/save flow guards the end-to-end behavior.

Primary references checked: [MDN manifest cross-origin/credentials behavior](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/link#crossorigin), [MDN Cache and Set-Cookie filtering](https://developer.mozilla.org/en-US/docs/Web/API/Cache), [Fetch credentials](https://developer.mozilla.org/en-US/docs/Web/API/Fetch_API/Using_Fetch). Local Laravel 13 middleware and route resolution were inspected rather than assuming previous-version CSRF/session names.

### Revisit when
A proposed shell/manifest customization needs authenticated data (keep such data in an authorized API instead), supported browser cookie behavior changes, or public resource routes gain dynamic mutations.

## ADR-100 - Technician handoff labels, focused branch access and model-code intake

### Decision
Use the existing server-issued branch repair reference (for example RS-000123), shop and branch as the physical handoff identifier. Add an authenticated minimal label page with 58mm/80mm thermal, 50×30mm label and A4 cut-and-tape layouts, native user-triggered browser printing and copy/manual code fallback. Without a printer, write the same reference and branch on a tag/tape; technicians enter it in a focused repair lookup. A reference identifies a job and never grants access. Do not put customer contacts, complaints, unlock credentials or guest bearer links on device labels. Do not claim that opening/closing a print dialog proves physical printing.

Add an owner-invited Technician membership with enabled branch grants and a focused lookup/status workbench. Default capability is repair lookup/status updates and explicit reveal of already agreed device access; no new intake, customer-directory/contact access, unlock editing, tracking-link sharing, owner/platform management or cross-branch access. Owners/front desk retain their current workflows. Derive all capabilities on the server and preserve the existing offline status/receipt fences. Owner may steer the technician capability choice through the pending optional question; least privilege is the default.

Put explicit catalog search directly on the Device step, matching marketing names and manufacturer model codes, and display codes prominently. Add a nullable manufacturer model-code snapshot on devices, kept in ordinary drafts/commands only when supplied. Never insert a null/empty optional key into old normalized command envelopes: frozen v1 digests/replays must remain unchanged. Keep free-text intake valid and avoid guessing regional variants. Auto-fill a code only when a single verified code exists or the user searched an exact known code; otherwise offer the catalog codes for explicit selection. Catalog reference updates do not rewrite repair/device snapshots.

### Context
The owner requested a printed device label that a repairer can use to open details, visible device search, actual manufacturer codes and mobile usability. They use small label/thermal printers and asked for a no-printer path. The current app has branch references and authorized lookup but no label/technician role. The catalog already contains model-code facts, hidden among general specs; Camon 17 currently has CG6j. Carlcare's official service list also identifies CG6/CG6j; CJ6 was not verified and must not be added as an invented alias. Preserve the 1,103-entry dataset, existing snapshots and preview trial data.

### Alternatives considered
- A new global short token/QR/claim-code protocol: unnecessary for authenticated typed staff lookup. Existing reference plus branch fits the workflow without creating another bearer credential or dependency. Customer printed claims and technician assignment/notes remain separate future scope.
- Full front-desk privileges for every technician: broader customer/intake access than needed. Add a constrained membership and normal owner invitations instead.
- Direct printer drivers, WebUSB or paid print services: hardware permissions, browser gaps and maintenance exceed this need. Native printing plus handwritten codes works without them; physical printer checks remain necessary.
- Copy catalog model codes into the model name: mixes marketing identity and hardware identifiers and strains the existing 40-character field. Keep an additive optional snapshot instead.
- Per-keystroke online search or a bulk offline catalog: unnecessary bandwidth. Explicit Search/Enter plus the existing bounded saved-page filtering remains.

### Why this was selected
Extends the existing session, branch authorization, repair graph and lookup rather than introducing a parallel repair system. Print CSS/HTML and small local browser handlers keep device credentials out of print spools and customer tracking. Nullable additive fields preserve old clients/commands; clear model-code UI helps technicians identify variants. Verify at 360px, desktop and print media; do not infer physical printer or handset success from emulation.

Primary references: https://developer.mozilla.org/en-US/docs/Web/API/Window/print, https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/At-rules/@page/size, https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Media_queries/Printing, https://service.carlcare.com/carlcare_h5/ke-repair-2025/build/ and the existing Google Play source registry. Local Laravel migration/validation/routing implementation is inspected before extension.

Verification refinement: live preview latency exposed the existing `catalogStatus === loading` early return dropping an explicit search while the initial default page was in flight. Explicit requests may now supersede that request; a monotonically increasing request version fences every cache/API/error completion so only the latest intent updates results or the saved page. Startup/sign-out invalidate earlier versions. This avoids waiting behind a slow default request and needs no API/AbortController contract change. It can transfer two bounded pages when a user searches during loading; serialization would add latency, and cancellation would add lifecycle behavior to the API/mock contract. Requests remain explicit and rate-limited. A controlled late real backend response and a deferred unit test verify result/cache ordering.

The picker uses a flex-sized, internally scrolling results list so its controls and the wizard navigation fit ordinary 360×800 / 1366×768 viewports in Chrome and WebKit. Do not hide whole-page overflow to mask keyboard/zoom errors. Small paper retains the full branch/model code and refuses overflow; A4 grows vertically instead of truncating that content. PDFs verify page geometry/content, not physical printer delivery.

### Revisit when
The owner needs multi-branch universal identifiers, scanning, technician assignments/private notes, a customer printed claim journey or a specific printer requires a different supported label size.
## ADR-101 - Keep installed navigation together and make mobile screens fit the task

### Decision
Expand the installed app's manifest navigation scope to the same-origin root `/`, retaining its existing manifest URL, id `/counter`, start URL `/counter` and standalone display. Keep the service worker registered and caching only under `/counter`, with the existing shell/asset allowlist and network-only auth/admin/API/guest pages. Serve the data-free manifest with revalidation and share install/theme/viewport metadata on counter, sign-in/account and home surfaces. Scope is navigation, not a data-access or offline-cache permission.

Counter sign-in links explicitly return to `/counter` after authentication through a server allowlist for that exact constant. Ordinary direct sign-in and existing invitation/admin intended redirects retain their behavior; never trust arbitrary redirect input. Avoid an account-page detour for a staff user resuming the counter.

Replace mobile authentication auto margins with a compact, top-aligned brand/form group; support tablet and short landscape sizes, 16px form inputs, comfortable targets and safe-area padding. Keep natural scrolling for errors, long content, magnification and keyboard-sized windows. Fit ordinary intake with its existing Next/Previous workflow and allow short-window scroll access instead of clipping it. No new framework, viewport polling or global link interception.

### Context
The owner reports a large gap below the sign-in logo and a browser/in-app-browser bar when choosing Sign in from the installed Android Chrome app. Measured 390×844 sign-in places the logo bottom at 61px and heading at 235px; automatic block margins vertically center the form independently of the logo. The manifest currently scopes only `/counter`, but sign-in/account/password/admin URLs are outside that path. Official browser documentation describes the reported extra browser UI for out-of-scope navigation. The counter's narrow worker scope is intentional and must remain separate from the installed navigation boundary.

### Alternatives considered
- Duplicate all auth/account/admin routes below `/counter`: larger routing/security/redirect surface and breaks established invitation/reset URLs. Use the existing same-origin routes inside a root navigation scope.
- Broaden service worker scope/cache to the root: unnecessary for standalone navigation and increases private/offline exposure. Retain the narrow worker and explicit cache policy.
- Capture every link or hide browser chrome with JavaScript/fullscreen APIs: fragile, interferes with normal navigation and cannot override installed browser scope. Fix manifest metadata.
- Change manifest URL/id to force another installation: can create a separate app and delays existing-app updates. Preserve identity and let Chrome update its definition.
- Fix overflow by hiding the page, shrinking controls or disabling zoom: harms keyboards, validation and accessibility. Use deliberate spacing, safe areas and content scrolling.
- A global visual-viewport/keyboard polyfill: adds event/lifecycle complexity without physical-device evidence requiring it. Prefer native viewport behavior and test reduced-height access first.

### Why this was selected
Matches the existing server-backed Laravel product and Android Chrome's documented standalone behavior, with minimal state/security changes. It preserves tenant/branch authorization, offline drafts/queued writes, API v1, IndexedDB and the user's accepted-update protocol. Existing Android installations may retain the previous WebAPK manifest until Chrome refreshes it; changing cache headers alone cannot force an immediate OS-level update. Do not clear site data or discard pending writes as an update workaround.

Primary references: https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Manifest/Reference/scope , https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Manifest/Reference/id , https://web.dev/learn/pwa/windows , https://web.dev/articles/manifest-updates and https://webkit.org/blog/7929/designing-websites-for-iphone-x/ . The owner confirmed Android Chrome. Browser-emulated layout/auth/cache checks are distinct from physical Android WebAPK update/keyboard verification.

### Revisit when
The app moves to another origin, shares its origin with an unrelated application, physical keyboard/safe-area evidence requires targeted viewport handling, or an approved native shell replaces the PWA.

## ADR-102 - Plan quotes, payments, collection and message assistance

### Decision

Record the owner's 2026-11-21 planning request and two confirmed preferences: collection includes physical pickup and unpaid balances, and the first payment approach records cash/Mobile Money manually. Save [a detailed proposed plan](quotes-payments-and-collection-plan.md) with proposed F18-01 through F18-07. This ADR approves neither implementation nor a new launch prerequisite; all runtime finance/AI behavior remains unchanged.

The recommendation for later implementation is separate repair, quote approval, billing/payment and physical handover records; immutable published quote revisions; an append-only money ledger; server-enforced collection; protected financial access separate from public status tracking; and optional staff-reviewed AI wording with server-rendered facts. Start with fixed templates and manually confirmed payments. Scope final financial handover to online validation initially, while preserving the existing offline counter and durable provisional money records.

### Context

The current app supports versioned `collected` status and removes unlock data, but has no quote approval, payment ledger, bill, handover record or financial reporting. Generic technician/old-client status changes would bypass a screen-only payment gate. Collected jobs leave the active working set, so unpaid totals need a separate full-ledger query. The current SMS outbox is durable, but only intake/first-Ready templates exist and real delivery gates remain open. The owner asks for planning and pros/cons, not code or provider activation.

### Alternatives considered

- One editable price/paid/collected field: simple initially but loses approval history, partial payments, corrections and custody distinctions. Reject for financial records.
- Online payment integration first: stronger provider confirmation, but introduces account/fee/webhook/refund dependencies beyond the selected manual-payment scope. Defer.
- Add amounts and approval to the existing public status link: convenient, but expands a status-only privacy boundary. Recommend a separate protected financial journey with a no-phone staff fallback.
- Fully offline financial release: better continuity, but needs explicit provisional custody/conflict/reconciliation design. Defer automated final release; document the first-version online limit and manual process.
- AI-generated quotes or automatic sending: adds unapproved factual changes and privacy/cost risk. Recommend optional paraphrasing of selected customer-facing explanations only, with fixed facts, preview, explicit send and template fallback.

### Why this was selected

Fits the confirmed shop workflow and keeps money facts auditable without a new paid dependency. It also identifies compatibility and operational costs before implementation: v1 replay preservation, guarded legacy collection, branch/RLS scope, provisional offline records, price-revision consent and independent production gates. Integer minor units and current server state define balances; generated text has no financial authority. GHS/timezone/fee/receipt/retention policies are provisional until implementation review.

Current primary references for the planning tradeoffs are linked in the full plan: OpenAI structured outputs/data controls, SMS encoding, Hubtel checkout and Paystack verification/webhooks. Provider/model pricing and eligibility have not been selected or assumed. No external customer message, account provisioning, payment or application change occurred.

### Revisit when

The owner requests implementation, pilot evidence changes the offline handover requirement, merchant verification supports online payments, or actual costs/retention/legal policies require a different record or messaging boundary. Revalidate current provider documentation at that time.

## ADR-103 - Put staff app installation in the header and share an accessible guide

### Decision

The owner's 2026-11-21 request moves Install app to the top of the homepage, staff sign-in and counter, and redesigns the install guidance. Use compact header controls, one shared installer module/CSS and a native modal dialog with device-specific instructions. The browser's deferred install prompt remains explicit-click-only; otherwise show Android Chrome, iPhone/iPad Safari or desktop Chrome/Edge guidance. Hide installation actions in standalone mode and after accepted installation. Do not add staff-app installation to guest tracking.

Keep the manifest identity/navigation scope, counter-only worker/cache allowlist, accepted-update protocol and all pending storage unchanged. Shared build dependencies must be included by the existing recursive release descriptor. This is an install-discovery/presentation change, not customer-account, finance or real-SMS implementation.

### Context

The reachable isolated HTTPS preview puts the install control at approximately y=795 on a 390×844 counter and offers none on home/sign-in. A previous fixed bottom card intercepted operational controls (2026-11-14 error log). The owner asks to test the current product and make installation visible at the top. Current customer tracking exists, but accounts/quote/payments remain planned and preview SMS is disabled.

### Alternatives considered

- Another fixed banner: risks the previous overlap and reduces usable mobile space. Use the existing headers.
- A separate top utility bar: duplicates branding and consumes height. Integrate the action into each header instead.
- Duplicate platform scripts or a new UI dependency: unnecessary. Share the small module and browser dialog.
- Automatically prompt or force a new install identity: intrusive and risks existing installations/pending data. Preserve identity and require a click.

### Why this was selected

Header placement meets the request without covering the counter. Native dialog provides focus isolation, Escape and top-layer behavior; delegated controls survive counter header rerenders without observing the whole DOM. Platform detection only chooses instructional copy, not authority or feature availability. The browser decides whether a real installation prompt exists. No private data or new backend dependency is needed.

Primary references checked: [BeforeInstallPromptEvent](https://developer.mozilla.org/en-US/docs/Web/API/BeforeInstallPromptEvent), [native modal dialog](https://developer.mozilla.org/en-US/docs/Web/API/HTMLDialogElement/showModal), and [installation prompts](https://web.dev/learn/pwa/installation-prompt/). Verify actual handset installation separately from simulated prompt and browser-layout tests.

### Revisit when

Physical browser evidence requires different install instructions, a new supported platform changes installation behavior, or the application gains a distinct customer app. Preserve the existing staff install identity unless a deliberate migration is designed.

## ADR-104 - Customer quote and payment preview

### Decision

The owner requested implementation of the customer quote and payment flow after testing the earlier tracking page. The customer page now shows the device make and model as well as status and history. Publishing a quote creates a separate customer link with the quote, approval controls and payment summary. The counter's Get tracking link action returns that link when an active quote link exists. Earlier status links retain limited access to device and progress.

The quote view shows the latest proposal. Outstanding payments use the latest accepted quote and confirmed receipts. Use GHS minor units and selected-branch totals across all recorded jobs. A new proposal requires its own approval. Cash and Mobile Money are recorded manually. The owner can reverse mistaken entries with a compensating record.

The explicit SMS action uses the durable outbox. Disabled delivery records a suppressed test action. Once configured, an opted-in recipient and staff confirmation of quote consent are required for a live send. Old suppressed records are eligible for an explicit requeue if current eligibility allows it. Background delivery rechecks the current revision, consent, recipient and link.

### Context

The earlier preview exposed status only and rebuilt the full detail DOM on link actions, resetting the scroll container. Feedback established a priority on a working customer page, publishing and sending a quote, recording payment and viewing totals on the counter.

### Alternatives considered

- Put finance on every previously issued bearer link. Separate customer quote links give staff control over sharing financial information.
- Require a real SMS gateway for testing. The provider-disabled outbox allows the UI and business flow to be tested now.
- Rebuild the full counter after link actions. Replace the link panel in place and preserve the viewport and focus.

### Why this was selected

An additive migration and online endpoints let the existing offline protocol retain its scope. Quote links share the tracking token's revocation lifecycle. Device make/model, public statuses, approved amounts and explicit customer-facing quote text form the customer projection. Contact details, unlock values, internal notes and merchant references stay private.

### Revisit when

Introduce separate finalized billing, refunds and collection authorization, or add a dedicated expiry and renewal policy for finance links. Before real SMS, verify the provider, DLR, quote consent, log redaction and pilot procedures. The current quote and payment features form a preview slice of ADR-102.

## ADR-105 - Compact job detail, quote response feedback and account routing

### Decision

Show the current job's device, status actions, quote state and tracking controls together. Put quotes, payments, device notes and history in separate sections. Remember the selected section while the current repair refreshes.

Allow short optional customer notes on accept or decline. The selected branch queue shows recent decisions and links to their repair. The open detail displays the decision, its source, time and note. Finance refreshes every 15 seconds while the counter is visible and again on focus or reconnect. Preserve an edited finance entry during a background refresh and show when a newer snapshot is available.

Check platform and tenant ownership when redirecting immediately after sign-in. If a different account signs in after an intended admin URL was saved, send it to its own account page. Direct access to a restricted admin page still returns 403 with workspace navigation.

### Context

The vertically stacked job page put common actions below a long series of sections. The counter displayed a stale quote unless reopened or manually refreshed. A stale platform redirect made a valid shop-owner login appear to fail.

### Alternatives considered

- One long page with anchor links. Sections avoid keeping unrelated tools in the scrolling path.
- Push infrastructure for quote decisions. Foreground refresh and the existing authorized finance endpoint meet the current preview need without another service.
- Silently discard the admin destination on every login. Authorized panel destinations remain useful for staff who can access them.

### Why this was selected

The layout fits normal mobile use and keeps notes and unlock controls available on demand. Branch access and existing roles govern financial data. The quote response and note are recorded together with the exact revision. Sign-in routing can recover from an invalid destination without granting new access.

### Revisit when

Consider an unread response inbox or push notification if branch feedback volume grows beyond recent responses, or quote decisions need to arrive when the counter is closed.

## ADR-106 - Keep collected repairs visible as a read-only record

### Decision
Marking a repair Collected no longer emits a branch-feed `removal` and no longer hides it from the counter. The change is an ordinary `upsert`; bootstrap returns all non-collected repairs (cap 100) plus the 30 most recently collected for the branch. The queue has Active (default) / Collected / All tabs, collecting from detail switches the queue to Collected, and a collected job shows a handed-over note. Phones show the repair list before payment totals.

### Context
Staff reported that a device set to Collected "is gone and there is no record". The server filtered `status_key = collected` from the snapshot and the feed deleted the row from IndexedDB, so the queue had no trace; only "Check existing repair" could find it, which was not discoverable. Collected remains terminal (no transitions, unlock details removed, quote changes closed).

### Alternatives considered
- Status filter option only (rejected: still hidden by default, not discoverable).
- Keep all collected rows forever in the working set (rejected: unbounded offline cache and bootstrap size).
- Reopen/undo collected (not done; needs an owner decision, see handoff).

### Why this was selected
Smallest change that gives an obvious, bounded record without changing the status graph or the offline command model. Cached summaries carry no customer contact data.

### Revisit when
Shops need a full searchable handover history (add a dedicated paginated history/report), or an undo for mistaken collection is approved.

## ADR-107 - Integrate BMS Africa (mNotify API v2.0) as the default SMS provider

### Decision
Implement `App\Sms\BmsSmsProvider` against the official BMS Africa OpenAPI v2.0 specification (`https://developer.bms.africa/openapi15.yaml`) and make BMS Africa (`services.sms_provider = bms`, `services.bms.sms`) the default container binding for `App\Sms\SmsProvider` when `BMS_SMS_API_KEY` and `BMS_SMS_SENDER_ID` are configured, while retaining `HubtelSmsProvider` and `UnconfiguredSmsProvider` as fallbacks. Also clear `TenantContext::$shopId` inside the transaction callback's inner `finally` block before `COMMIT` so `afterCommit()` jobs (such as `ProcessSmsOutboxMessage` dispatched by `QuoteMessages::request()`) open a fresh tenant transaction with `app.shop_id` set.

### Context
The project owner subscribed to BMS Africa (`https://bms.africa/pricing`) for SMS delivery. BMS Africa's v2.0 REST API dispatches transactional messages via `POST https://api.mnotify.com/api/sms/quick?key=YOUR_API_KEY` (returning `status: "success"`, `code: "2000"`, and campaign identifier `summary._id`) and retrieves delivery reports via `GET https://api.mnotify.com/api/campaign/{id}?key=YOUR_API_KEY`.

### Alternatives considered
- Replace `HubtelSmsProvider` outright (rejected: keeping `HubtelSmsProvider` behind `SMS_PROVIDER=hubtel` preserves existing provider tests and fallback compatibility).
- Pass `sms_type: "otp"` on quick SMS (rejected: the official BMS OpenAPI specification warns that `sms_type: "otp"` incurs a separate 0.035 per-campaign main-wallet charge and requires an OTP-registered sender ID URL).

### Why this was selected
Matches the official BMS Africa v2.0 OpenAPI contract, preserves the existing `SmsProvider` / outbox / lease / reconciliation architecture, scrubs `?key=` query parameters in `SensitiveDataRedactor`, and fixes `afterCommit()` dispatch inside direct `TenantContext::run` calls.

### Revisit when
Live BMS Africa webhooks or international template endpoints (`/api/international/sms`) are needed for non-local recipients.

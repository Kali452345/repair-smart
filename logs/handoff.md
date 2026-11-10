# Repair Smart Handoff

## Current phase

**Phase 00 through Phase 02 are complete. F03-01 and F03-02 are complete.** Filament platform/shop panels, atomic shop provisioning, settings/status RLS, and suspend/reactivate lifecycle are in place. **Next task: F03-03 Create and redeem owner invitations.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F03-03 in the [phased plan](../docs/phased-implementation-plan.md#f03-03-create-and-redeem-owner-invitations).
2. Read [Data model and constraints](../docs/technical-design.md#5-data-model-and-constraints), [Routes and permissions](../docs/technical-design.md#3-routes-and-permissions), and [ADR-022](../docs/decisions.md#adr-022---atomic-shop-provisioning-and-retain-on-suspend-lifecycle).
3. Inspect `app/Shops/ShopProvisioner.php`, `app/Models/Shop.php`, `app/Models/ShopMembership.php`, `app/Tenancy/ShopAccessResolver.php`, `app/Audit/AuditLogger.php`, and `tests/Support/TenantFixtures.php`.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `746a51f` (`Add atomic shop provisioning and lifecycle actions`), plus the F03-02 logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the F03-02 checkpoint after commit/push.

## F03-02 result

- `shop_settings`: one row per shop, brand color, logo digest/path, collection SMS flag, revision.
- `repair_statuses`: shop-scoped stable keys, staff/public labels, order, active flag.
- Both tables have forced shop RLS using the same transaction-local `app.shop_id` policy as branches.
- `ShopProvisioner` creates the shop, settings, first branch, eight default statuses, and audit row atomically. Branch/settings/status writes run in `TenantContext`.
- `ShopLifecycle` suspends/reactivates the shop flag without deleting data and audits both actions.
- `/platform/shops` lists shops, creates shops, and exposes suspend/reactivate actions.
- `TenantFixtures` now seeds Alpha/Beta settings and default statuses.
- ADR-022 records the provisioning and lifecycle design.

Verification:

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; settings/statuses/RLS applied |
| `composer test` | 72 tests, 446 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.11 kB, JS 0.00 kB |
| `php artisan migrate --database=pgsql_migration` | Local migrations applied |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |

Behavior proven:

- Provisioning creates exactly one shop, settings row, first branch, eight statuses, and one audit event.
- Settings/statuses are invisible without tenant context and visible inside the new shop context.
- Two shops provision independently.
- Duplicate slug leaves no partial shop or audit row.
- Forced rollback leaves no shop, branch, status, settings, or audit row.
- Suspension removes resolver, policy, panel, and account access; reactivation restores it.
- Suspend/reactivate audit rows store the actor and changed field name only.
- The platform shop list, create page, and Filament create action work.

## F03-03 requirements

- Add `shop_invitations` for one-time owner invitations:
  - Shop, role, target normalized email, authorized branch grants where applicable, creator, token digest, expiry, used/revoked timestamps.
  - Default expiry 48 hours.
  - Store only a SHA-256 token digest; never the raw token.
- Generate a high-entropy URL-safe token. Present the invitation URL copy-once to the authorized platform/owner operator.
- Implement `GET /invite/{token}` preview and `POST /invite/{token}` redemption.
- GET must not consume or mutate the invitation.
- Redemption must:
  - Lock the invitation transactionally so concurrent second use cannot both succeed.
  - Reject expired, revoked, already-used, wrong-email, and suspended-shop cases.
  - Bind the normalized target email to an existing user identity where applicable.
  - Handle a new user without reopening public registration; the invitation is the account-creation path.
  - Create the owner membership and any authorized grants atomically.
  - Audit invitation creation/redeem/revoke with safe metadata only.
- Prove valid one-time use, expired, wrong identity, revoked, concurrent second redemption, and GET leaving the token usable.

Do not store or log raw invitation tokens. The existing redaction layer covers token keys, but audit/log fields must still omit the token by design.

## Deferred CI gate

GitHub Actions still cannot start any workflow. Runs end in `startup_failure` with zero jobs because of the owner's GitHub billing issue. The workflow, pins, and local equivalents are committed and must be run and inspected before staging or launch. Do not describe CI as green. See [logs/errors.md](errors.md).

## Completed features

- Laravel 13.42.0 scaffold with Composer and npm lockfiles.
- Two-role PostgreSQL local/test databases; runtime DML allowed, schema changes denied.
- Public landing, public Vite bundle, `/up` liveness.
- PHPUnit on isolated PostgreSQL; Pint; Composer test/lint scripts.
- CI workflow ready with synthetic credentials and dependency caches.
- Documented clean-checkout setup verified from a fresh worktree.
- Tenant directory, tenant context, and forced branch RLS.
- Directory resolution with owner/front-desk policies and platform-admin separation.
- Fortify session authentication, password reset, throttling, disabled-user handling, same-origin redirects, and guarded first-admin bootstrap.
- Alpha/Beta fixtures for HTTP, policy, and RLS tests.
- Audit events, request IDs, and sensitive-data redaction.
- Filament 5.11.2 platform and owner shop panels with shared auth and tenant isolation.
- Atomic platform shop provisioning, initial settings, first branch, default statuses, suspend/reactivate, and audit.
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F03-03 one-time owner invitations and redemption.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- `audit_events` is not RLS-protected yet because it includes platform events with no shop and a platform context is not implemented. Scope audit reads explicitly when adding platform views.
- Log redaction is key/pattern based. Do not place free-form customer names, complaint text, or other PII in log messages or audit summaries.
- Request ID middleware is on the web group and panel middleware, but not yet on API routes.
- The directory tables are intentionally outside RLS. Access must use explicit user, shop, active-state, and grant predicates.
- Filament assets are ignored and must be republished by `composer install`/`filament:upgrade` or `php artisan filament:assets`.
- `/shop/{slug}/admin` is a redirect; `/shop/{slug}` is the canonical Filament tenant URL.
- Front desk is intentionally denied the owner shop panel; the counter is not built yet.
- Provisioning does not create an owner membership; F03-03 must bind the first owner.
- Suspension does not forcibly roll back a tenant transaction already in progress; new actions are denied by access checks.
- `shop_settings` and `repair_statuses` now have RLS, so owner-panel code must establish `TenantContext` before reading or writing them.
- Password reset is not separately rate-limited yet; sign-in throttling is in place.
- Session secure-cookie detection depends on `APP_ENV=production` or an explicit `SESSION_SECURE_COOKIE`.
- Branch/settings/status RLS currently covers `branches`, `shop_settings`, and `repair_statuses`; future tenant tables need their own policies.
- Migrations that backfill branch rows must set tenant context or temporarily use `NO FORCE ROW LEVEL SECURITY`.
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

2026-11-10: added atomic shop provisioning, initial settings, first branch, default statuses, forced settings/status RLS, platform shop management, suspend/reactivate lifecycle, fixture settings/statuses, and ADR-022.

## Last test

- `composer test`: 72 tests, 446 assertions passed.
- `composer lint`: passed.
- `npm run build`: passed.
- Local migrations and runtime grants: passed.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Add the `shop_invitations` schema and model with token digest, expiry, role, email, grants, creator, used/revoked fields.
2. Add copy-once invitation creation in the platform panel for the first owner.
3. Add GET preview and POST redemption controllers/views.
4. Implement transactional redemption with row locking, email binding, owner membership creation, grants, and audit.
5. Prove one-time use, expiry, wrong identity, revocation, concurrent second use, GET preview safety, and suspended-shop rejection.
6. Run `./scripts/setup-test-database.sh`, `composer test`, `composer lint`, and `npm run build`; record results.
7. Continue with F03-04 staff and branch-grant management.

## Files most relevant to the next action

- `app/Shops/ShopProvisioner.php`, `ShopLifecycle.php`
- `app/Models/Shop.php`, `ShopMembership.php`, `MembershipBranchGrant.php`, `User.php`
- `app/Tenancy/ShopAccessResolver.php`, `TenantContext.php`
- `app/Audit/AuditLogger.php`
- `app/Filament/Platform/Resources/Shops/`
- `database/migrations/`
- `resources/views/`
- `routes/web.php`
- `tests/Support/TenantFixtures.php`
- `docs/technical-design.md` sections 3-5
- `docs/decisions.md` ADR-019, ADR-021, ADR-022
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

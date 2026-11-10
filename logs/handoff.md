# Repair Smart Handoff

## Current phase

**Phase 00 through Phase 02 are complete. F03-01 through F03-04 are complete.** Filament panels, provisioning/lifecycle, owner invitations, and owner-managed staff/branch grants are in place. **Next task: F03-05 Manage branch lifecycle.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F03-05 in the [phased plan](../docs/phased-implementation-plan.md#f03-05-manage-branch-lifecycle).
2. Read [Data model and constraints](../docs/technical-design.md#5-data-model-and-constraints), [Routes and permissions](../docs/technical-design.md#3-routes-and-permissions), and [ADR-024](../docs/decisions.md#adr-024---owner-managed-front-desk-grants-with-last-owner-protection).
3. Inspect `app/Shops/StaffManager.php`, `app/Models/Branch.php`, `app/Models/MembershipBranchGrant.php`, `app/Tenancy/ShopAccessResolver.php`, `app/Tenancy/TenantContext.php`, and the owner panel resources.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `3f625ea` (`Add owner staff grants and last-owner protection`), plus the F03-04 logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the F03-04 checkpoint after commit/push.

## F03-04 result

- `shop_invitation_branches` stores shop-scoped branch grants for front-desk invitations with composite foreign keys.
- Front-desk invitations require at least one active branch; owner invitations reject branch grants.
- Redemption re-checks active branches and creates/enables branch grants atomically.
- `StaffManager` handles front-desk invitations, grant sync, membership deactivate/reactivate, individual grant enable/disable, and last-owner protection.
- Owner panel `/shop/{tenant}/shop-memberships` lists staff and supports branch-grant management and membership deactivation.
- Owner panel `/shop/{tenant}/invite-staff` issues front-desk invitations with a branch multi-select and copy-once URL.
- Last active owner cannot be deactivated.
- Cross-shop grants fail in services and PostgreSQL.
- ADR-024 records the design.

Verification:

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; invitation-branch migration applied |
| `composer test` | 84 tests, 550 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 45.82 kB, JS 0.00 kB |
| Local migration and grants | Passed |
| Route list | Owner staff and invite-staff routes registered |

Behavior proven:

- Main-only front-desk invitation creates the membership and enabled Main grant.
- Staff sees Main only; Annex is denied.
- Grant revocation removes access immediately; re-enable restores it.
- Membership deactivation/reactivation changes access.
- Cross-shop grants fail in services and direct database writes.
- Deactivated-branch invitation redemption fails safely.
- Last active owner is protected; a second owner permits deactivation of the first.
- Owner staff pages load; front desk is denied.
- The invite-staff Filament action stores branch rows.

## F03-05 requirements

- Add owner branch management in the shop panel:
  - Create a branch.
  - Rename a branch.
  - Deactivate and reactivate a branch.
- Keep inactive branch rows and all historical grants/relations.
- Reject deactivation of the only active branch unless the shop is suspended by the platform flow.
- Use `TenantContext` for every branch read/write because `branches` has forced RLS.
- Audit branch create/rename/deactivate/reactivate with safe field names.
- Prove:
  - A disabled branch cannot be selected for new grants.
  - A stale request cannot write to or select a disabled branch.
  - Existing grants to a disabled branch no longer grant access.
  - Historical relations remain after deactivation.
- Continue to keep the owner panel owner-only and the platform panel separate.

Likely additions: `BranchManager` service, owner Filament branch resource/page, and branch action tests. Check whether `branches.next_display_number` and `branches.change_cursor` should be added now for the later counter, or defer to F04; do not add unused fields without deciding.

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
- Digest-only one-time owner invitations with copy-once URLs and email-bound redemption.
- Owner-managed front-desk invitations, branch grants, membership/grant deactivation, cross-shop rejection, and last-owner protection.
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F03-05 branch lifecycle management.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- `audit_events` is not RLS-protected yet because it includes platform events with no shop and a platform context is not implemented. Scope audit reads explicitly when adding platform views.
- Log redaction is key/pattern based. Do not place free-form customer names, complaint text, or other PII in log messages or audit summaries.
- Request ID middleware is on the web group and panel middleware, but not yet on API routes.
- The directory tables (`shops`, `shop_memberships`, `membership_branch_grants`, `shop_invitations`, `shop_invitation_branches`) are intentionally outside RLS. Access must use explicit user, shop, active-state, and grant predicates.
- Filament assets are ignored and must be republished by `composer install`/`filament:upgrade` or `php artisan filament:assets`.
- `/shop/{slug}/admin` is a redirect; `/shop/{slug}` is the canonical Filament tenant URL.
- Front desk is intentionally denied the owner shop panel; the counter is not built yet.
- Invitation revocation has a service but no operator list/action yet.
- Suspension does not forcibly roll back a tenant transaction already in progress; new actions are denied by access checks.
- `shop_settings`, `repair_statuses`, and `branches` have RLS, so owner-panel code must establish `TenantContext` before reading or writing them.
- Branch grants to deactivated branches remain rows but are ignored by access resolution; do not delete them.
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

2026-11-10: added front-desk invitation branch grants, owner staff management, immediate grant/membership deactivation, last-owner protection, cross-shop rejection, audit events, and ADR-024.

## Last test

- `composer test`: 84 tests, 550 assertions passed.
- `composer lint`: passed.
- `npm run build`: passed.
- Local migration and grants: passed.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Add a `BranchManager` service for create, rename, deactivate, and reactivate.
2. Reject deactivating the only active branch unless the shop is platform-suspended.
3. Add owner-panel branch management using `TenantContext` and safe audit events.
4. Prove disabled branches cannot be selected or written by stale requests and grants to them no longer grant access.
5. Keep historical branch and grant rows.
6. Run `./scripts/setup-test-database.sh`, `composer test`, `composer lint`, and `npm run build`; record results.
7. Continue with F03-06 branding and sanitized logos.

## Files most relevant to the next action

- `app/Models/Branch.php`, `MembershipBranchGrant.php`, `Shop.php`
- `app/Shops/StaffManager.php`, `ShopProvisioner.php`, `ShopLifecycle.php`
- `app/Tenancy/ShopAccessResolver.php`, `TenantContext.php`
- `app/Policies/BranchPolicy.php`
- `app/Filament/Shop/`
- `app/Audit/AuditLogger.php`
- `database/migrations/`
- `tests/Support/TenantFixtures.php`
- `docs/technical-design.md` sections 3-6
- `docs/decisions.md` ADR-018, ADR-024
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

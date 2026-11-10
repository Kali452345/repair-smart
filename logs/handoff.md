# Repair Smart Handoff

## Current phase

**Phase 00 through Phase 02 are complete. F03-01 through F03-03 are complete.** Filament panels, atomic provisioning/lifecycle, and digest-only owner invitations are in place. **Next task: F03-04 Manage staff and branch grants.**

F01-06 GitHub Actions execution remains deferred at owner request because of the account billing issue ([ADR-014](../docs/decisions.md#adr-014---defer-github-actions-execution-for-the-phase-01-gate)).

## Start here

1. Read [AGENTS.md](../AGENTS.md), the [project brief](../PROJECT_BRIEF.md), and F03-04 in the [phased plan](../docs/phased-implementation-plan.md#f03-04-manage-staff-and-branch-grants).
2. Read [Data model and constraints](../docs/technical-design.md#5-data-model-and-constraints), [Routes and permissions](../docs/technical-design.md#3-routes-and-permissions), [ADR-018](../docs/decisions.md#adr-018---directory-resolution-and-branch-scoped-policy-decisions), and [ADR-023](../docs/decisions.md#adr-023---one-time-shop-invitations-with-hashed-tokens-and-email-binding).
3. Inspect `app/Invitations/`, `app/Models/ShopInvitation.php`, `app/Models/ShopMembership.php`, `app/Models/MembershipBranchGrant.php`, `app/Tenancy/ShopAccessResolver.php`, and `app/Filament/Platform/Pages/InviteOwner.php`.

## Current checkout

- Project path: `/home/ubuntu/repair-smart`
- Branch: `main`, tracking `origin/main`
- HEAD: `e58c1b5` (`Add one-time shop owner invitations`), plus the F03-03 logging commit after it
- Remote: `origin` = `https://github.com/Kali452345/repair-smart.git`
- Working tree: expected clean at the F03-03 checkpoint after commit/push.

## F03-03 result

- `shop_invitations` stores shop, role, normalized email, SHA-256 token digest, 48-hour expiry, used/revoked timestamps, creator, and accepted user.
- `InvitationIssuer` creates a 32-byte base64url token, stores only its digest, and returns a copy-once URL.
- `/platform/invite-owner` creates owner invitations and displays the URL once.
- `GET /invite/{token}` previews the invitation without consuming it.
- `POST /invite/{token}` redeems with `lockForUpdate()`, binds an existing authenticated user by email or creates a new account, creates the owner membership, consumes the invitation, and audits.
- `POST /invite/{token}/login` stores the invitation as the same-origin login destination.
- Invalid, expired, used, revoked, wrong-identity, and suspended-shop cases fail with 404/403 without consuming the token.
- Responses set `Cache-Control: no-store, private` and `Referrer-Policy: no-referrer`.
- ADR-023 records the invitation design.

Verification:

| Command | Result |
|---|---|
| `./scripts/setup-test-database.sh` | Fresh test database; invitation migration applied |
| `composer test` | 77 tests, 509 assertions passed |
| `composer lint` | Passed |
| `npm run build` | Passed; public CSS 44.57 kB, JS 0.00 kB |
| Local migration and grants | Passed |
| Route list | Invite preview/redeem/login and platform invite-owner routes present |

Behavior proven:

- Only the token digest is stored; the raw token is shown once.
- GET preview leaves the invitation usable.
- New owner account and membership are created atomically; second use returns 404.
- Existing users must authenticate with the invited email; wrong identity fails.
- Expiry, revocation, and suspended shops fail safely.
- The platform invite page produces a working copy-once URL.

## F03-04 requirements

- Add shop-scoped branch-grant storage for front-desk invitations. A join table with shop-matching composite foreign keys is preferred over a free-form JSON list.
- Extend invitation issue/redeem:
  - Owner invites front-desk staff from the shop panel.
  - Select one or more active branches in the current shop.
  - Validate every branch belongs to the shop and is active.
  - Create `membership_branch_grants` atomically with the membership and invitation consumption.
  - Re-check grants at redemption so a deactivated branch cannot be granted.
- Add owner-panel staff management:
  - List shop memberships and their branch grants.
  - Invite front desk with selected branches.
  - Deactivate/reactivate a membership.
  - Deactivate/reactivate individual branch grants.
  - Prevent removing, disabling, or demoting the last active owner through normal actions.
- Audit membership, grant, invitation, and role changes with safe field names only.
- Prove:
  - Staff can open Main after it is granted.
  - Staff lose Main immediately after grant revocation.
  - Crafted cross-shop grants fail in the database and in application validation.
  - The last active owner cannot be removed.
- Use `TenantContext` for branch reads and keep directory queries explicitly shop-scoped.
- Keep the owner panel owner-only; front desk still uses the counter.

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
- Project documentation, launch boundaries, fixtures, external-input register, verification ownership, and reporting templates.

## In progress

- F03-04 front-desk invitations, branch grants, membership/grant deactivation, and last-owner protection.

## Broken or risky areas

- GitHub Actions cannot start any workflow due to the billing issue; CI evidence is unavailable.
- The GitHub CLI OAuth token was printed during troubleshooting and lacks the `workflow` scope. Refresh or revoke it before further privileged use. Temporary deploy keys were used for workflow-file pushes and removed.
- `audit_events` is not RLS-protected yet because it includes platform events with no shop and a platform context is not implemented. Scope audit reads explicitly when adding platform views.
- Log redaction is key/pattern based. Do not place free-form customer names, complaint text, or other PII in log messages or audit summaries.
- Request ID middleware is on the web group and panel middleware, but not yet on API routes.
- The directory tables (`shops`, `shop_memberships`, `membership_branch_grants`, `shop_invitations`) are intentionally outside RLS. Access must use explicit user, shop, active-state, and grant predicates.
- Filament assets are ignored and must be republished by `composer install`/`filament:upgrade` or `php artisan filament:assets`.
- `/shop/{slug}/admin` is a redirect; `/shop/{slug}` is the canonical Filament tenant URL.
- Front desk is intentionally denied the owner shop panel; the counter is not built yet.
- Provisioning does not create an owner membership; F03-03 binds the first owner.
- Invitation revocation has a service but no operator list/action yet; F03-04 can add staff invitation management.
- Invitation branch grants are not stored yet; F03-04 owns that schema extension.
- Suspension does not forcibly roll back a tenant transaction already in progress; new actions are denied by access checks.
- `shop_settings` and `repair_statuses` have RLS, so owner-panel code must establish `TenantContext` before reading or writing them.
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

2026-11-10: added digest-only one-time owner invitations, copy-once platform URL, preview/redeem/login routes, email-bound new/existing user redemption, no-store/no-referrer headers, audit events, and ADR-023.

## Last test

- `composer test`: 77 tests, 509 assertions passed.
- `composer lint`: passed.
- `npm run build`: passed.
- Local migration and grants: passed.
- GitHub Actions: deferred, all runs `startup_failure` with zero jobs.

## Known blockers

- **GitHub Actions billing/account availability.** Owner action required before staging/launch evidence.
- Refresh or revoke the exposed GitHub CLI token before further privileged GitHub operations.

## Recommended next action

1. Add `shop_invitation_branches` with shop-matching composite foreign keys.
2. Extend invitation issue/redeem for front-desk branch selections and create grants atomically.
3. Add owner-panel staff management with membership and grant deactivate/reactivate actions.
4. Enforce last-active-owner protection in a service, not only in UI visibility.
5. Audit membership, grant, role, and invitation changes safely.
6. Prove Main grant access, immediate revocation, cross-shop grant rejection, and last-owner protection.
7. Run `./scripts/setup-test-database.sh`, `composer test`, `composer lint`, and `npm run build`; record results.
8. Continue with F03-05 branch lifecycle.

## Files most relevant to the next action

- `app/Invitations/InvitationIssuer.php`, `InvitationRedeemer.php`
- `app/Models/ShopInvitation.php`, `ShopMembership.php`, `MembershipBranchGrant.php`, `Branch.php`
- `app/Tenancy/ShopAccessResolver.php`, `TenantContext.php`
- `app/Audit/AuditLogger.php`
- `app/Filament/Shop/` and `app/Providers/Filament/ShopPanelProvider.php`
- `app/Filament/Platform/Pages/InviteOwner.php`
- `database/migrations/`
- `resources/views/`
- `routes/web.php`
- `tests/Support/TenantFixtures.php`
- `docs/technical-design.md` sections 3-5
- `docs/decisions.md` ADR-018, ADR-023
- `logs/progress.md` and `logs/errors.md`

## Checkpoints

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

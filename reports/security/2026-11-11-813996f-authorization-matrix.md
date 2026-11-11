# F11-01 Authorization Matrix Verification

- Date: 2026-11-11
- Implementation commit: `813996f` (F10-09 checkpoint); F11-01 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27 / Laravel 13.42.0, PostgreSQL 18.6
- Owner: Repair Smart engineering
- Scenario: exercise anonymous, platform-only, owner, front desk, disabled membership, disabled grant, inactive branch, wrong branch, wrong shop, multi-shop, and direct-ID paths across the counter API, Filament panels, and tracking/invitation tokens, using the restricted runtime role for SQL isolation.

## Findings

### Fixed: authenticated wrong user could create an invited account

Before this task, an authenticated user whose email did not match an invitation could redeem it when the invited email had **no existing account**. The redeemer validated name/password and created the invited account plus membership, then redirected to login. The wrong user did not gain that membership, but the flow:

- created an account for another email without requiring the user to sign out,
- bypassed the "sign in as the invited email" rule shown for existing accounts,
- left the invitation used.

Fix:

- `InvitationRedeemer` rejects any authenticated user whose email does not match the invitation (case-insensitive), or who is disabled, before account/membership changes.
- `InvitationController@show` sets `canRedeem` only when the authenticated email matches or the visitor is anonymous with no existing account.
- The invitation view shows the sign-out guidance for a wrong authenticated user even when the invited account does not exist.
- Regression test: `InvitationTest::test_authenticated_wrong_user_cannot_create_an_invited_account` proves 403, no user, no membership, and the invitation remains unused.

### No other authorization gaps found

Every denied path below returned `403`/`404` (or `401` for anonymous API) and left the business-table snapshot unchanged. The SQL matrix confirms the runtime role cannot see or insert another shop's tenant rows.

## Counter API matrix

| Actor | Alpha Main | Alpha Annex | Beta Main |
|---|---|---|---|
| Anonymous | 401 | 401 | 401 |
| Platform admin (no membership) | 403/404; session has zero shops | 403/404 | 403/404 |
| Alpha owner | Allowed reads | Allowed reads; cross-branch repair detail/link 404 | 403 |
| Beta owner | 403 | 403 | Allowed reads |
| Alpha main-only front desk | Allowed reads | 403 | 403 |
| Multi-shop front desk | Allowed reads | 403 (no Alpha Annex grant) | Allowed reads |
| Disabled membership | 403/404; session has zero shops | 403/404 | 403/404 |
| Disabled branch grant | 403/404; session has zero shops | 403/404 | 403/404 |
| Inactive-branch grant | 403/404; session has zero shops | 403/404 | 403/404 |

Covered routes: `session`, `bootstrap`, `changes`, `config`, `lookup`, `repairs/{id}`, `repairs/{id}/tracking-link`, and denied `commands` attempts. Allowed command success is covered by the existing intake/status command suites.

Direct-ID cross-shop checks:

- Alpha shop slug + Beta branch ID → denied.
- Beta shop slug + Alpha branch ID → denied.
- Unknown repair ID → 404.
- Cross-branch repair detail/link → 404/403.
- No denied command created a repair, receipt, change, token, or SMS intent.

## Panel matrix

| Actor | Platform pages | Alpha shop pages | Beta shop pages |
|---|---|---|---|
| Anonymous | Redirect `/login` | Redirect `/login` | Redirect `/login` |
| Platform admin | Allowed | 403 | 403 |
| Alpha owner | 403 | Allowed | 404 |
| Beta owner | 403 | 404 | Allowed |
| Alpha front desk | 403 | 403 | 403 |
| Multi-shop front desk | 403 | 403 | 403 |
| Disabled membership/grant/inactive branch | 403 | 403/404 | 403/404 |

Covered pages: platform dashboard/settings/shops/shops-create/invite-owner; shop dashboard/branches/branches-create/invite-staff/settings/shop-memberships/tracking-links/workflow. Existing Livewire action tests cover owner branch creation, branding save, workflow save, staff invitation, tracking rotation/revocation, and SMS actions; front-desk/disabled actors cannot reach those pages.

## Token paths

| Path | Result |
|---|---|
| Alpha token + Alpha slug | 200 |
| Alpha token + Beta slug | 404 |
| Unknown token | 404 |
| Rotated old token | 404 |
| Revoked token | 404 |
| Token after shop suspension | 404 |
| Invitation anonymous preview | 200 |
| Invitation wrong authenticated identity | 403; no account/membership; unused |
| Expired invitation preview/redeem | 404 |
| Revoked/suspended invitation | 404 (existing `InvitationTest`) |

## Restricted-role SQL matrix

As the runtime role, without tenant context, these tables returned zero rows:

`branches`, `shop_settings`, `repair_statuses`, `customers`, `devices`, `repairs`, `repair_status_events`, `repair_changes`, `counter_operations`, `repair_tracking_tokens`, `sms_outbox`.

With the Alpha context, every table had Alpha rows and zero Beta rows; with the Beta context, the inverse. A direct cross-shop branch insert inside the Alpha context was rejected by RLS and left no branch in Beta.

The directory tables (`shops`, `users`, `shop_memberships`, `membership_branch_grants`, `shop_invitations`, `shop_invitation_branches`) and `audit_events` remain intentionally outside RLS; authorization must use explicit predicates. The HTTP matrix covers the application paths that read them.

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=AuthorizationMatrixTest` | 8 tests, 611 assertions passed |
| `php artisan test --filter='InvitationTest\|AuthorizationMatrixTest'` | 14 tests, 680 assertions passed |
| `composer test` | 316 tests, 2945 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 110 tests passed |
| `npm run test:e2e` | 14 passed, 1 skipped (gated bandwidth harness) |

Supporting suites: `ShopAccessTest`, `CounterSessionScopeTest`, `CounterBootstrapDeltaTest`, `CounterDetailLookupConfigTest`, `CounterIntakeCommandTest`, `CounterStatusCommandTest`, `CounterTrackingLinkTest`, `CounterApiMiddlewareTest`, `FilamentPanelAccessTest`, `StaffManagementTest`, `BranchLifecycleTest`, `BrandingTest`, `WorkflowSettingsTest`, `TrackingTokenRotationTest`, `PublicTrackingTest`, `InvitationTest`, `BranchRowLevelSecurityTest`, and `TenantContextTest`.

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f11-01-tests.log`, `f11-01-lint.log`, `f11-01-typecheck.log`, `f11-01-unit.log`, `f11-01-e2e-final.log`, `f11-01-update-e2e.log`
- Matrix test: `tests/Feature/AuthorizationMatrixTest.php`
- Invitation fix: `app/Invitations/InvitationRedeemer.php`, `app/Http/Controllers/InvitationController.php`, `resources/views/invitations/show.blade.php`, `tests/Feature/InvitationTest.php`
- RLS evidence: `tests/Feature/BranchRowLevelSecurityTest.php`, `tests/Feature/TenantContextTest.php`

## Residual risks

- Platform admin can access platform pages by design; it still gains no tenant data without membership.
- Directory/audit tables are intentionally not RLS; future queries must keep explicit shop/user predicates.
- Panel authorization is page/tenant-middleware based; new Livewire actions must remain on authorized pages or add explicit policy checks.
- Physical device checks, real SMS delivery, and CI execution remain launch gates.
- GitHub Actions remains deferred under ADR-014.

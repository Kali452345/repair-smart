# F03-08 Independent Onboarding Verification

- Date: 2026-11-10
- Commit: `e0494f8` (verification test); Phase 03 implementation through `4de898e`
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27, PostgreSQL 18.6, Node 24.22.2, Filament 5.11.2
- Owner: Repair Smart engineering
- Scenario: provision and brand two independent shops, redeem owners, create a second Alpha branch, restrict a front-desk user to Alpha Main, and probe cross-shop URLs.

## Method

Automated HTTP and service evidence in `tests/Feature/IndependentOnboardingTest.php`:

```shell
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
. /home/ubuntu/.config/repair-smart/migrator-db.env
set +a
php artisan test --filter=IndependentOnboardingTest
```

The test provisions `onboard-alpha` and `onboard-beta` through `ShopProvisioner`, issues and redeems owner invitations over HTTP, creates a second Alpha branch, updates both brands with generated logos, changes Alpha workflow labels, invites and redeems an Alpha Main-only front-desk user, then checks panel and public-route scoping.

## Results

| Check | Result |
|---|---|
| Alpha/Beta provisioned independently | Passed; two shops, Alpha has two branches and Beta has one |
| Owner invitations and redemption | Passed; one enabled owner membership per shop |
| Brand isolation | Passed; Alpha `#0F766E` with Alpha logo; Beta `#B45309` with Beta logo |
| Workflow label isolation | Passed; Alpha `received` shows `Checked In`; Beta remains `Received` |
| Restricted staff access | Passed; staff sees Alpha Main only and is denied Alpha Annex/Beta |
| Alpha owner panel scope | Passed; Alpha panel 200, Beta tenant 404, platform 403 |
| Beta owner panel scope | Passed; Beta panel 200, Alpha tenant 404 |
| Front-desk/platform owner-panel denial | Passed; both return 403 and front desk has no shop-admin link |
| Public logo isolation | Passed; Alpha digest works on Alpha slug and 404s on Beta slug |
| Full suite | 105 tests, 723 assertions passed |
| Formatting | `composer lint` passed |
| Production build | `npm run build` passed; public CSS 45.94 kB, JS 0.00 kB |

Raw command logs:

- `/home/ubuntu/.cache/opencode/f03-08-tests.log`
- `/home/ubuntu/.cache/opencode/f03-08-lint.log`
- `/home/ubuntu/.cache/opencode/f03-08-build.log`

## Notes and open issues

- This is automated HTTP/test evidence, not browser screenshots. A manual browser walkthrough remains useful at F12 staging.
- GitHub Actions is still deferred under ADR-014 because of the account billing issue; the local suite is the current evidence.
- Generated logos in the test use synthetic files and the fake public disk; no owner or customer data is stored in the repository.

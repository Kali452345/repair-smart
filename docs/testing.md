# Repair Smart Launch Acceptance Checks

The [phased implementation plan](phased-implementation-plan.md) adds task-level checks, phase gates and handoff requirements. Use these acceptance checks to review the combined release. The day-one scope, pilot defaults, and owner inputs are in [Launch boundaries](launch-boundaries.md). Use the synthetic identities in [Staging fixtures](fixtures.md) for tenant and branch checks.

The canonical command registry and evidence ownership are frozen in [Verification and release ownership](verification-and-release.md). After Laravel setup, record verified command results in `logs/progress.md` and link detailed browser, bandwidth, and recovery evidence from `reports/`. The initial planned commands are `composer install`, `npm ci`, `npm run build`, `php artisan test`, and `vendor/bin/pint --test`. Run tenant isolation checks on PostgreSQL with the runtime database role.

| Area | Test and expected result |
|---|---|
| Core workflow | At 360 px, create an intake, update its status, and open its link in a private browser session. The branded page shows the current public timeline. |
| Tenant and branch boundaries | Set up two shops with different logos and two branches in one shop. Try cross-shop reads and writes through direct URLs, API requests, the sync queue, public tokens, and file references. Try branch-restricted actions with an unauthorized staff account. Each request is denied and data stays isolated. |
| Offline intake | Sign in, complete initial setup, disconnect, create a job and update it, then close and reopen the app. Both changes remain pending. Restore a usable connection and verify the operations reach the server in order. |
| Replay and conflict | Interrupt the response after a successful commit and retry. The retry yields the same repair and one SMS event. Update an existing job on two devices and confirm that a stale status change requires explicit resolution. |
| Session and device boundary | Expire the staff session and resume after the same authorized user signs in. Confirm that another user cannot see or replay that queue. Remove branch membership and verify the server rejects pending writes for that branch. |
| SMS | Verify intake link delivery and the collection-ready message using the selected provider and test recipients. Simulate a timeout and a provider failure. Retrying a sync command produces one outbox record and delivery status is visible. |
| Bandwidth | Measure a first visit and a warm reopen separately. Initial core shell assets stay within 200 KB encoded bodies. With the cache intact, warm open transfers zero unchanged static asset bytes. Measure encoded request and response bodies against the proposed 10 KB budget for each ordinary text-only job action or tracking refresh. Record initial sync, headers, updates, and media separately. |
| Update | With an unsynced intake, detect a new release and dismiss the prompt. The old build keeps working. Accept the prompt, check that unchanged assets are reused, reload into the new build, and sync the original intake once. Exercise interrupted downloads and two open tabs. |
| Browser coverage | Check the supported Android and iOS browsers on real devices. Disable or simulate lack of Background Sync and verify the app resumes syncing when open again. Confirm cache loss prompts a connected setup. |

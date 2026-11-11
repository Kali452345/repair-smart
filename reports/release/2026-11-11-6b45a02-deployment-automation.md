# F12-03 Deployment Automation Verification

- Date: 2026-11-11
- Implementation commit: `6b45a02` (F12-01 checkpoint); F12-03 scripts commit follows
- Environment: Ubuntu 26.04.1 LTS, 2 vCPU, PHP 8.4.27 / Laravel 13.42.0, Node 24.22.2, PostgreSQL 18.6, Chrome 156
- Owner: Repair Smart engineering
- Scenario: build an immutable artifact from a clean commit, run migrations separately with the migrator role, publish immutable assets before the counter descriptor, switch releases atomically, restart workers, smoke test, and roll back without touching the database.
- Hosting: **none provisioned**. This is provider-agnostic local verification; F12-01 remains blocked on owner vendor/cost approval.

## Artifacts and scripts

- `scripts/build-release.sh` — `git archive` build from `composer.lock`/`package-lock.json`.
- `scripts/release-manifest.php` — commit, lockfile hashes, migrations, builder versions, asset digests.
- `scripts/verify-release-assets.php` — descriptor/asset/manifest verification, including deployed `.env` symlinks.
- `scripts/migrate-release.sh` — separate migrator connection, role-separation guard, pending status, pretend SQL, apply, post-check.
- `scripts/publish-release.sh` — asset-first publish, descriptor last, atomic symlink switch, config/view cache, worker restart, smoke test, auto-rollback.
- `scripts/rollback-release.sh` — symlink rollback with migration-set guard; never reverses migrations.
- `scripts/deploy-release.sh` — check/apply orchestrator.
- `scripts/verify-release.sh` — artifact and live smoke verification.
- `docs/deployment-runbook.md` — release model, commands, supervision, rollback, retention, provider mapping.

## Results

| Check | Result |
|---|---|
| Clean build from commit | Two artifacts built from `6b45a02` with compose/npm lockfiles; no `.env`, `node_modules`, project docs, tests, or logs |
| Release manifest | Commit, lockfile SHA-256, 37 migrations, 2 counter assets, descriptor digest, 16,978 files / 73,713,581 bytes |
| Counter descriptor | `sha256-53c1bbd75a0835a8bf08a9aabc5e091c8ee84313b35ba4f31a8626a03626935f`, 2 assets, 138,300 bytes |
| Migration check | `migrate:status --database=pgsql_migration --pending`: no pending |
| Migration apply | `Nothing to migrate`; runtime role (`repair_smart_runtime`) differs from migrator (`repair_smart_migrator`) |
| Asset-before-descriptor | Script verifies every descriptor asset in the new release before copying the descriptor; complete release is verified before the switch |
| Atomic switch | `current` symlink changed with `ln -sfn` + `mv -Tf` |
| Caches | `config:cache` and `view:cache` succeed; `route:cache` is intentionally not run (closure routes) |
| Worker restart | `queue:restart` succeeds; `queue:work --stop-when-empty` boots and exits cleanly |
| Scheduler | `schedule:list` shows `sms:dispatch-due` and `sms:reconcile-delivery` every minute |
| Live smoke (first) | `/up` 200; `/counter` 200; `/counter/release.json` release matches |
| Redeploy same commit | Second artifact (`20261111T150816Z-...`) deployed and smoke-tested |
| Final clean build | Artifact `20261111T151915Z-7e3b976d6bb2` from F12-03 commit `7e3b976`; same descriptor/assets, 16,979 files / 73,712,723 bytes |
| Rollback | Second -> first release; `current` symlink and live descriptor verified; database untouched |
| Previous assets | Old release directory retains its descriptor and both assets with matching SHA-256 |
| Old pending work | Covered by F10-06/F10-07/F11-07: pending command + draft survive update/rollback-compatible release; IndexedDB remains forward-only |
| Duplicate current release | Rejected: build a new artifact to redeploy the same commit |
| Retention | Current + previous protected; default keep 5; old release dirs remain until policy cleanup |

## Commands

```bash
# Build (twice, same commit)
scripts/build-release.sh --ref HEAD --out ~/.cache/opencode/f12-releases

# Verify the artifact
scripts/verify-release.sh --release ~/.cache/opencode/f12-releases/latest

# Migrate separately (test database)
scripts/migrate-release.sh \
  --release ~/.cache/opencode/f12-releases/latest \
  --env-file <deploy-root>/shared/.env --check

# Publish / switch
scripts/publish-release.sh \
  --release ~/.cache/opencode/f12-releases/latest \
  --target <deploy-root> --base-url http://127.0.0.1:8020

# Or the full orchestrator
scripts/deploy-release.sh \
  --release ~/.cache/opencode/f12-releases/latest \
  --target <deploy-root> --env-file <deploy-root>/shared/.env \
  --base-url http://127.0.0.1:8020

# Roll back
scripts/rollback-release.sh \
  --target <deploy-root> --base-url http://127.0.0.1:8020
```

The local deployment root used a `php -S 127.0.0.1:8020 -t <deploy-root>/current/public` server and the isolated `repair_smart_test` database. No production/staging data or paid resources were used.

## Ordering evidence

`publish-release.sh` now enforces the order rather than only documenting it:

1. verify the source artifact;
2. copy code + immutable assets, excluding the descriptor;
3. fail if the new release already contains a descriptor;
4. verify every descriptor asset exists in the new release with the correct byte/digest;
5. copy `public/build/counter-release.json` last;
6. verify the complete new release;
7. compile config/view caches;
8. switch `current`;
9. restart workers and smoke test.

The deploy log shows `Verifying immutable assets` before `Publishing the counter release descriptor last`, and `Verifying the complete new release` before `Switching the current symlink`.

`publish-release.sh` also rejects a release ID that is already current, so redeploying the same commit requires a new build artifact; this avoids removing a live release directory in place.

## Migration compatibility and rollback

- Migrations are additive and are not reversed by a code rollback.
- `rollback-release.sh` refuses to switch when the current/target release migration lists differ unless `--force`, after a manual review.
- IndexedDB remains forward-only; an older bundle fails closed with `SCHEMA_OUTDATED`. A real rollback needs a v2-compatible bundle or explicit local-data discard.
- Old release directories/assets are retained, so an old client that still requests its content-hashed assets keeps working until its shell is replaced.
- The previous release's `config.php` and `storage` symlink remain valid.

## Tests

| Suite | Result |
|---|---|
| `scripts/build-release.sh` | 2 clean builds from `6b45a02` |
| `scripts/verify-release.sh` | Artifact and live deployment passed |
| `scripts/migrate-release.sh --check` | No pending migrations |
| `scripts/deploy-release.sh --check` | Plan only; no changes |
| Deploy + smoke | `/up`, `/counter`, `/counter/release.json` passed |
| Rollback + smoke | Passed; live descriptor restored |
| Queue worker boot | `Worker STOPPED Queue empty` |
| `schedule:list` | Two per-minute commands listed |
| `composer test` | 328 tests, 3040 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 112 tests passed |
| `npm run build` | Passed; counter release `sha256-53c1bbd...` |

The deployment scripts do not add PHPUnit coverage; they were exercised end to end against the isolated test database. The full PHP suite, lint, typecheck, unit tests, and build also passed after the scripts were added.

A final artifact was built from the F12-03 commit and verified. The first local smoke attempt failed because the test server was started before `current` existed; after starting the server against the published release, the artifact and live smoke passed. This is a local harness ordering issue, not a deployment-script failure.

### Test fixture fix

`tests/js/startup.test.ts` hard-coded a lease expiry of `2026-11-11T12:00:00+00:00`, which expired during this session and caused three unrelated startup tests to fail. The fixture now uses `Date.now() + 24h`, so the tests remain valid regardless of the calendar date. This is a test-only change; the application lease behavior is unchanged.

## Open issues

- No real host has run these scripts; staging/production evidence remains F12-02/F12-08.
- The host must keep `current/` and `shared/` on persistent storage and allow the `current` symlink.
- Worker/scheduler supervision is host-managed; F12-04 owns monitoring/alert evidence.
- `config:cache` is per release; changing `shared/.env` requires recompiling or a redeploy. Document any provider env-injection differences.
- Retention cleanup is a release-window policy, not a backup.
- Backups/restore (F12-05), DNS/TLS, provider access-log/config, and real SMS remain open.
- GitHub Actions remains deferred under ADR-014.

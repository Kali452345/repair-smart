# Deployment Runbook

Status: **provider-agnostic automation implemented and tested locally; no host provisioned**

Last updated: **2026-11-14**

Companion [Deployment target](deployment-target.md), [Technical design section 11](technical-design.md#11-production-and-recovery-gates), [Local development](local-development.md), [External inputs](external-inputs.md), [Security](security.md), and [Verification and release](verification-and-release.md)

## Purpose

This runbook turns a git commit into a verified, immutable release and switches a deployment root to it without losing queued counter work. It is intentionally provider-agnostic: the same commands work on a VPS, a managed Laravel runtime with shell/deploy hooks, or a PaaS that exposes a build/deploy command and persistent storage.

Phase 12 has **not** provisioned a host. F12-01 remains blocked on the owner's vendor/plan/cost approval and on proof that the chosen PostgreSQL supports the migrator/runtime role split required by forced RLS. See [deployment-target.md](deployment-target.md).

## Release model

```text
<deploy-root>/
  current -> releases/<release-id>        # atomic symlink
  releases/
    <release-id>/                         # full app + assets + descriptor
      .env -> ../../shared/.env
      storage -> ../../shared/storage
      public/build/assets/...             # immutable, content-hashed
      public/build/counter-release.json   # written before the symlink switch
      release-manifest.json
      deploy.json
  shared/
    .env                                  # runtime secrets, never committed
    storage/                              # persistent logs/cache/sessions/uploads
```

- Each release contains its own assets, so an old release keeps its exact shell/assets for rollback.
- `shared/storage` is persistent across releases.
- `shared/.env` is the single runtime environment; it is symlinked into each release.
- `current` is switched with a rename of a prepared symlink (`ln -sfn` + `mv -Tf`), so a new release becomes live in one filesystem operation.
- The counter release descriptor (`public/build/counter-release.json`) is copied **after** code and assets and **before** the switch. It never points at assets that are not already present.

## 1. Build an immutable artifact

```bash
scripts/build-release.sh --ref HEAD
```

Output (default `~/.cache/repair-smart/releases/<release-id>`):

- `vendor/` from `composer.lock` (`--no-dev --classmap-authoritative`)
- `public/build/` from `npm ci` + `npm run build`
- `public/build/counter-release.json`
- `release-manifest.json` with commit, lockfile hashes, migration list, builder versions, and every asset digest
- no `.env`, `node_modules`, `.git`, tests, reports, docs, logs, or transient build output

The build uses `git archive`, so the working tree is not the source of truth. The commit must contain both lockfiles. The build key is ephemeral and never written to the artifact.

Verify without deploying:

```bash
scripts/verify-release.sh --release ~/.cache/repair-smart/releases/latest
```

## 2. Prepare the deployment root (one time)

On the host, create:

```bash
mkdir -p /srv/repair-smart/{releases,shared/storage/{app/private,app/public,framework/{cache/data,sessions,views},logs}}
install -m 0600 /path/to/runtime.env /srv/repair-smart/shared/.env
```

The runtime `.env` must contain at minimum:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
APP_URL=https://your-host
DB_CONNECTION=pgsql
DB_HOST=...
DB_PORT=5432
DB_DATABASE=...
DB_USERNAME=repair_smart_runtime
DB_PASSWORD=...
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database
```

Keep `DB_MIGRATION_USERNAME`/`DB_MIGRATION_PASSWORD` **out of the runtime `.env`** and in the deployment job's secret environment. The migration connection is `pgsql_migration`; see `config/database.php` and `database/setup/runtime-grants.sql`.

Do not store the runtime `.env` in the release directory or the repository. Back up `APP_KEY` separately from the database; encrypted SMS/tracking data is unreadable without it.

## 3. Migrate separately

```bash
DB_MIGRATION_USERNAME=... \
DB_MIGRATION_PASSWORD=... \
DB_DATABASE=... \
scripts/migrate-release.sh \
  --release ~/.cache/repair-smart/releases/latest \
  --env-file /srv/repair-smart/shared/.env
```

The script:

1. refuses to use the same role for migrations and runtime (unless explicitly allowed for a disposable test database),
2. prints `migrate:status --pending`,
3. prints the pending SQL with `migrate --pretend`,
4. applies with `migrate --database=pgsql_migration --force`,
5. fails if any migration remains pending.

Migrations are additive for this project. Do not reverse them automatically during a code rollback; see [Rollback](#6-rollback).

## 4. Publish and switch

```bash
scripts/publish-release.sh \
  --release ~/.cache/repair-smart/releases/latest \
  --target /srv/repair-smart \
  --base-url https://your-host
```

Ordering inside the script:

1. verify the artifact and every asset digest,
2. require `shared/.env` with `APP_KEY`,
3. copy code + immutable assets into `releases/<id>` (descriptor excluded),
4. copy `public/build/counter-release.json` **last**,
5. link `.env`/`storage` and run `config:cache` + `view:cache` through `cache-runtime-release.sh` (inherited DB_MIGRATION_* variables removed),
6. atomically switch `current`,
7. run `queue:restart`,
8. smoke test `/up`, `/counter/release.json` (release must match), and `/counter`,
9. retain the newest releases (default 5; current and previous are protected).

If the smoke test fails and a previous release exists, the script switches back automatically and restarts workers.

`route:cache` is deliberately not run: the application registers closure routes (for example `/account`, the manifest, and `sw.js`), which Laravel cannot serialize. `config:cache` and `view:cache` are safe.

## 5. Worker and scheduler supervision

See [Operations and monitoring](operations-runbook.md) for private readiness/health commands and [Backup and isolated restoration](backup-restore-runbook.md) for recovery.

The host must supervise these processes; a release restart alone does not keep them alive.

```bash
# Queue worker
php /srv/repair-smart/current/artisan queue:work \
  --sleep=1 --tries=1 --timeout=60 --max-time=3600
```

- `ProcessSmsOutboxMessage` has `$tries = 1` and `$timeout = 30`; the worker timeout must stay above the job timeout and below the database queue `retry_after` (90 seconds).
- Run at least one worker; two workers are safe because claims use a database lease.
- Restart workers on every deploy (`publish-release.sh` runs `queue:restart`).

```bash
# Scheduler (one invocation per minute)
* * * * * php /srv/repair-smart/current/artisan schedule:run >> /srv/repair-smart/shared/storage/logs/scheduler.log 2>&1
```

or supervise `php artisan schedule:work` with the same one-minute semantics. The scheduled commands are `sms:dispatch-due`, `sms:reconcile-delivery`, and `ops:heartbeat`, each `withoutOverlapping()`.

After deploy, verify:

```bash
php /srv/repair-smart/current/artisan schedule:list
php /srv/repair-smart/current/artisan queue:monitor database:default --max=100
php /srv/repair-smart/current/artisan ops:preflight --json
php /srv/repair-smart/current/artisan ops:health --json
```

## 6. Rollback

```bash
scripts/rollback-release.sh \
  --target /srv/repair-smart \
  --base-url https://your-host
```

- Defaults to the previous release recorded in `deploy.json`.
- Switches the symlink, restarts workers, and smoke tests.
- Does **not** reverse migrations. If the current and target releases have different migration lists, `--force` is required after a manual compatibility review.
- Keeps the newer release and all assets, so a forward re-deploy is possible.

Limits:

- **IndexedDB is forward-only.** An older client bundle cannot open a newer local schema; it fails closed with `SCHEMA_OUTDATED`. A real rollback needs a v2-compatible bundle or explicit local-data discard. See ADR-077 and ADR-086.
- Old shell/assets remain in their release directories until retention cleanup. Do not delete a release that clients may still be running.
- A rollback does not undo emails/SMS already sent or provider-side delivery.

## 7. Repeatable deploy sequence

```bash
scripts/deploy-release.sh \
  --release ~/.cache/repair-smart/releases/latest \
  --target /srv/repair-smart \
  --env-file /srv/repair-smart/shared/.env \
  --base-url https://your-host
```

Or check without changing anything:

```bash
scripts/deploy-release.sh ... --check
```

To redeploy the same commit from a clean build, run `build-release.sh` again; the release ID includes a UTC timestamp, so the artifact is new but its commit/lockfiles/assets are identical. The smoke test and asset digests prove the result.

## 8. Web server / CDN requirements

- Document root: `/srv/repair-smart/current/public` (follow the symlink).
- Serve `/build/assets/*` with `Cache-Control: public, max-age=31536000, immutable`.
- Compress HTML/JSON (gzip or brotli).
- Do not serve `.env`, `storage`, `vendor`, or `releases` directly.
- Forward `HTTPS`, host, and client IP correctly; set trusted proxies.
- Mask `/s/{shop}/t/*`, `/s/{shop}/q/*` and `/invite/*` in access logs and omit query strings.
- Allow outbound HTTPS to the Hubtel API.
- Keep `APP_DEBUG=false`. Production trusted hosts match the exact APP_URL hostname; proxy/health requests must use the canonical Host. Verify trusted proxy IPs/headers on the selected host.
- Run `ops:preflight --json` as runtime only after migration/asset/config preparation; never equate exit 0 with complete launch approval.

## 9. Cleanup and retention

- Releases: `--keep` defaults to 5; current and previous are never deleted.
- Shared storage is never deleted by the scripts.
- Old releases are a rollback aid; delete them only after the rollback window and confirm no client still runs the old release.
- Database backups are separate (F12-05). The release directory is not a backup.
- `storage/logs` and backup retention remain owner inputs (EXT-013).

## 10. Verification evidence

Local verification (2026-11-11, no host provisioned):

- Built a release from `git archive` with `composer.lock`/`package-lock.json`.
- Verified descriptor/assets and manifest.
- Ran migrations separately on the isolated test database with migrator/runtime roles.
- Published to a temporary deployment root, switched the symlink, restarted a worker, and checked `/up`, `/counter/release.json`, and `/counter`.
- Rolled back to the previous release and confirmed the symlink/descriptor.

See the F12-03 report under `reports/release/` for exact commands, counts, and limitations. Staging/production evidence is still required on the chosen host.

## 11. Provider mapping

| Provider capability | Use |
|---|---|
| Build command | `scripts/build-release.sh` (or its steps) |
| Deploy/release command | `scripts/deploy-release.sh` with the artifact |
| Persistent disk/volume | `shared/storage` and release directories |
| Web document root | `current/public` |
| Worker process | supervised `queue:work` |
| Cron/scheduler | `schedule:run` every minute |
| Secret store | `shared/.env` or provider env injection |
| Managed PostgreSQL | must support custom roles/forced RLS; see [deployment-target.md](deployment-target.md) |
| Object storage | optional for logos; local private disk is the default |
| Health check | `/up` |
| Release hook | restart workers + smoke test |

If a provider cannot run shell scripts or keep a persistent release directory, translate the same order into its build/deploy hooks: build from lockfiles → migrate → publish assets → publish descriptor → switch/release → restart workers → smoke test.

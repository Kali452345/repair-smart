# Backup and isolated restoration

Status: provider-independent procedure and local synthetic drill; live F12-05 gate stays open until approved-host restoration is timed and signed off.

## Backup policy to approve

Prefer managed PostgreSQL automated backups with point-in-time recovery, protected off-host retention and provider-documented restore procedures. Logical dumps supplement those backups and support rehearsals; PostgreSQL warns that simple `pg_dump` is usually insufficient as a regular production backup strategy. Pilot minimum: daily verified backup (provisional RPO up to 24 hours), proposed retention 14 daily / 4 weekly, RTO under four hours. EXT-012/013 owners must approve actual retention, encryption, region, cost and RPO. Do not claim these defaults are active.

Back up all three independently:

- Database, including schema, policies, ownership, grants and all tenant data. A backup operator needs sufficient RLS bypass privileges; never grant those to the web runtime. Do **not** use `--enable-row-security` to force a runtime-role dump through: it may contain only visible rows. Preserve role/bootstrap definitions separately without printing passwords.
- Storage objects: public sanitized logos/product images and private original/board media; verify references/checksums against the database snapshot. Coordinate snapshots while uploads/curation are paused or use versioned storage so an object deleted during backup remains recoverable. Include storage versions and the release/migration manifest in the backup inventory. Do not treat local release folders as off-host backup.
- APP_KEY and any previous keys still needed for ciphertext, through a separate restricted secret escrow and separate access approval. Do not embed keys/provider credentials in archive metadata or command arguments. Test key recovery; ciphertext without the key cannot restore tracking/SMS.

Publish the monitoring receipt only after backup storage and contents have been verified, using a same-directory temporary file and atomic rename. Example private payload: `{"completed_at":"2026-11-14T12:00:00Z"}`. The receipt is not a substitute for the isolated restore below.

## Isolated restore sequence

1. Declare an incident/drill and record time, selected restore point and expected data-loss window. Provision an isolated target under approved access; verify it cannot reach customers or production services. Never restore over the source database.
2. Stop its workers/scheduling. Set `SMS_DELIVERY_ENABLED=false`, `MAIL_MAILER=array`, remove production provider credentials and block outbound delivery at the network level. Rebuild config cache before starting any app process. Use a distinct cache prefix, storage bucket/root, database and host. Production cookies must not be usable on the restore host.
3. Restore required database roles with protected tooling, then the chosen backup/snapshot. For a trusted custom archive on an empty database, use `pg_restore --exit-on-error --single-transaction --dbname=<isolated-target> < trusted.dump` through the backup operator. Keep owners/policies/grants. Do not use `--no-owner` and accidentally make the runtime table owner. Restore only trusted archives; SQL archives execute code.
4. Recover object versions into the isolated storage root and recover APP_KEY from escrow. Start the matching application release with its separate restricted runtime role. Do not immediately run a newer migration or roll back schema; first verify the selected recovery point.
5. Compare source inventory/backup inventory with restored shop, repair, status-event, tracking-token and outbox counts. Check current status/version against the latest event, decrypt tracking token and encrypted SMS fields, verify token digests, and verify referenced logos/media. Validate two-tenant isolation with no tenant context and with Alpha/Beta or approved isolated test accounts.
6. Treat `sending`, expired sending leases and ambiguous sends as uncertain. **Also reconcile pending/retry records after a database rewind:** the provider may have accepted a send after the restore point, so even a restored pending row can already have reached a handset. Compare provider records and the incident delivery window. Never bulk retry the restored queue or reset attempts to zero. Document explicit owner decisions for uncertain sends.
7. Log out/invalidate restored sessions before allowing use; cookies and reset/invitation tokens restored from an older snapshot need review. Run `php artisan repairs:purge-unlocks` with the restored runtime connection before reopening, and reconcile repairs collected/deleted after the restore point so their older optional unlock details are not reintroduced. Backups retain encrypted historical rows until backup retention expires; live deletion does not erase existing archives. Keep access restricted until domain, tenant, object and privacy checks pass.
8. Time the recovery and record RPO, RTO, exact release/backup IDs and verification without tokens, keys, phones or customer payloads. Obtain release-owner sign-off before switching traffic. Enable delivery only after reconciliation, cache rebuild and controlled worker/scheduler restart. Confirm intake, pending sync, public timeline and real approved handset messages once.

A database restore can rewind operation receipts that an offline client previously considered accepted. Preserve staff pending work and reconcile affected repair/operation IDs from the incident window before resuming; do not promise zero data loss from a daily backup.

## Repeatable local synthetic drill

This tests mechanical restoration without touching the development DB. It uses the existing local PostgreSQL operator and runtime roles, only `repair_smart_test`, and a randomly named `repair_smart_restore_<hex>` database. It removes only its own temporary archive/objects/target on exit. Do not run alongside any PHP/E2E suite sharing that test database.

```sh
set -a
. /home/ubuntu/.config/repair-smart/local-db.env
. /home/ubuntu/.config/repair-smart/migrator-db.env
set +a
./scripts/setup-test-database.sh
DB_DATABASE=repair_smart_test SMS_DELIVERY_ENABLED=false php tests/e2e/seed.php
DB_DATABASE=repair_smart_test SMS_DELIVERY_ENABLED=false php tests/recovery/seed-restore-fixtures.php
./scripts/rehearse-local-restore.sh
# Reset the dedicated test DB when finished (never the development DB):
./scripts/setup-test-database.sh
```

The verifier checks complete tenant-table fail-closed reads, runtime ownership/RLS flags, two-shop scoped data, repair/event totals, tracking ciphertext/digests, encrypted SMS including a pending intent, a logo, and catalog objects copied into a separate root. It compares source/restored aggregate inventory and prohibits outbound HTTP. It retains the original local APP_KEY; this does **not** prove a production key-vault recovery or managed-provider PITR. It also does not open public tracking in a restored browser. Live host restore, production-scale timing, operator access, retention, provider reconciliation and full UI acceptance remain required.

References: [PostgreSQL backup strategies](https://www.postgresql.org/docs/18/backup.html), [pg_dump/RLS requirements](https://www.postgresql.org/docs/18/app-pgdump.html), [pg_restore](https://www.postgresql.org/docs/18/app-pgrestore.html).

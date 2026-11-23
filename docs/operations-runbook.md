# Operations and monitoring

Status: implemented locally; live staging alert delivery and operator sign-off remain open (F12-04 / EXT-014).

## Deployment preflight

Run on the official release with **runtime credentials only**, after migrations/assets/config cache and before enabling customer access:

```sh
php artisan ops:preflight --json
```

Exit 0 means the automated checks passed; exit 1 blocks release. Checks cover HTTPS origin, production/debug settings, encryption key shape, secure sessions, documented shared DB services, retry timing, real SMS/mail configuration, absence of migration credentials in runtime, compiled assets, cached config, pending migrations, restricted runtime privileges, forced RLS and clear tenant context. The command never sends mail/SMS or changes data. It does not verify credentials against providers, DNS, proxy/TLS headers, consent or live delivery. A green result is not release approval. Do not change local development to pretend it is production just to make it green.

## Worker/scheduler health

The scheduler runs `ops:heartbeat` every minute, alongside the SMS sweeps. A unique queued probe records worker consumption with dispatch and completion times. Probes use the same default queue and shared cache as the app. Missing, stale or future timestamps fail. An old job completing now does not prove timely queue service. Uniqueness expires after five minutes so worker outages cannot add one probe every minute indefinitely; some probes accumulate over prolonged outages and drain after recovery.

Configure the host supervisor and cron as in deployment-runbook.md. From an **independent** host monitor, execute every minute:

```sh
php /srv/repair-smart/current/artisan ops:health --json
```

Do not schedule the monitor solely through Laravel: it must detect when that scheduler stops. Alert the approved operator on nonzero exit, command timeout, or malformed JSON. Set a 30-second external timeout initially and measure aggregate scan latency on staging. `/up` remains a separate HTTP liveness probe. No operational HTTP endpoint is public.

| Check | Default failure threshold | First response |
|---|---|---|
| Scheduler/worker heartbeat | Missing or over 180 s | Inspect supervisor/cron, default queue and shared cache; restart the failed process |
| Due queue age | Over 300 s | Inspect queue lag and resource pressure; never export payloads |
| Failed jobs | Any unresolved failure | Inspect privately; determine duplicate/ambiguous SMS risk before retry |
| Due SMS age | Over 600 s | Check worker/provider configuration and credits; preserve intents |
| Ambiguous/expired send | Any | Reconcile with provider; explicit owner retry only |
| Storage | Under 512 MiB or unwritable app storage | Restore permissions/capacity; preserve pending browser work |
| Verified off-host backup receipt | Missing, future or over 26 h | Inspect backup job/object verification; do not simply refresh the timestamp |
| SMS recovery pause | Disabled | Expected during recovery; resume only after reconciliation |

`OPS_*` environment variables in config/operations.php tune these thresholds; record pilot changes and alert ownership. Backup receipts are private JSON containing UTC `completed_at`, written atomically only by a backup operator after verification. Receipt age is evidence of a reported backup job, not proof of recoverability. Object-store failures and remote capacity need provider-side alerts in addition to the local volume check.

## Test the alert and recovery route

1. Configure the independent monitor and operator escalation (EXT-014) outside the app. No alert destination is inferred.
2. Run `php artisan ops:health --json --test-alert` through that monitor. Verify nonzero exit produces the approved operator alert and record receipt/time, with no customer payloads.
3. Remove the flag. Stop **staging** worker supervision. Wait beyond 180 seconds; verify worker-health failure while the scheduler remains fresh.
4. Restart worker supervision and allow a new probe to complete. Confirm recovery clears the alert and authorized due test work resumes once.
5. Separately stop staging scheduling; confirm that the independent monitor detects missing scheduler progress.

Local tests exercise these transitions with the clock, unique queue dispatch, stale delayed probes and safe output. Actual operator notification and host-supervisor failures remain staging gates. Do not send an ad hoc SMS/email to simulate this without the owner's approved recipients.

## Other required host signals

Route-template ingress logs and redacted application logs must feed host monitoring for 5xx rate, auth failure spikes and counter rejects/conflicts. Use request IDs/counts; exclude emails, phones, search terms, token paths, invitation paths, payloads and query strings. Verify a synthetic 500 and failed sign-in are observable without secrets. This collection/retention is host-specific and is not claimed complete by CLI health. Monitor database availability/space, provider credits, certificate expiry and off-host backup age independently.

## Recovery pause

Stop worker supervision and scheduling, apply `SMS_DELIVERY_ENABLED=false` in the isolated recovery runtime, rebuild config cache, then start only the processes needed for verification. Remove production SMS/mail secrets and block outbound networking in that environment too. The flag prevents discovery, claim attempts, reconciliation and Hubtel HTTP; it preserves repair/SMS intents. It cannot cancel requests already in flight or change already-running processes' cached configuration. See backup-restore-runbook.md before resuming.

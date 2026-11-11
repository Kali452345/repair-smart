# Performance Evidence

Use this directory for F11-06 and later data/queue/lock measurements.

## Harness

```bash
DB_DATABASE=repair_smart_test DB_MIGRATION_DATABASE=repair_smart_test \
  php scripts/benchmark-counter.php 30 5 100
```

The harness seeds one synthetic branch, forks the requested staff sessions, writes latency/EXPLAIN JSON to `storage/app/benchmark-counter.json`, and removes all synthetic rows.

## Report must include

- Date, commit, host CPU/RAM, PHP/PostgreSQL versions and relevant DB settings.
- Workload: sessions, iterations, repair count, reads/writes, worker messages.
- Latency table (count, avg, p50, p95, max) and wall time.
- Worker throughput and whether provider network latency is included.
- Query plans/indexes and any tuning applied.
- Bottleneck analysis and accepted limits.
- Residual risks and the next staging/HTTP load test.

Do not present a 2-vCPU local run as a production SLA.

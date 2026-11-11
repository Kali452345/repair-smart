# F11-03 Race and Transaction Failure Verification

- Date: 2026-11-11
- Implementation commit: `dfc07d7` (F11-02 checkpoint); F11-03 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27 / Laravel 13.42.0, PostgreSQL 18.6
- Owner: Repair Smart engineering
- Scenario: stress duplicate operation IDs, concurrent display-number allocation, same-repair updates, worker claims, tracking-token rotation, and forced rollback with committed fixtures and two real database connections.

## Method

`RaceAndFailureTest` creates one committed shop/branch/owner/repair fixture through the migration connection with the tenant setting applied (forced RLS also applies to the migrator). It then opens two runtime connections and uses `SELECT ... FOR UPDATE` with a 250 ms `lock_timeout` to prove contention deterministically:

- `55P03` means the second connection waited and the lock timeout fired.
- After the first connection commits, the wait/retry or the expected-version conflict is exercised.

The test cleans up every business row in `tearDown`, including the shop, owner, branch, repair, tokens, outbox, receipts, changes, audit, and directory rows.

## Results

| Invariant | Evidence | Result |
|---|---|---|
| Duplicate operation ID | Second insert of the same `(shop_id, op_id)` fails with `23505`; one receipt remains | Pass |
| Concurrent display numbers | Branch row lock blocks the second allocator with `55P03`; retry reads the incremented counter and allocates the next value | Pass |
| Same-repair update | Repair row lock blocks the second writer with `55P03`; after commit the stale expected version raises `RepairVersionConflictException` | Pass |
| Worker claim | Outbox row lock blocks the second claimer with `55P03`; after commit the active lease makes `SmsDeliveryService::claim()` return null | Pass |
| Token rotation | Repair row lock blocks the second rotation with `55P03`; after commit the manager rotates again and exactly one current token remains (3 total) | Pass |
| Forced rollback | A repair created with opt-in SMS inside a transaction, then forced to fail, leaves no repair/event/change/token/outbox/audit/customer/device rows | Pass |

## Existing supporting evidence

- `RepairConcurrencyTest` — two-connection branch lock serialization and `55P03`.
- `RepairAtomicityTest` — duplicate history version rollback, status/version/audit unchanged.
- `CounterIntakeCommandTest` — exact replay, changed-payload rejection, cross-shop/branch denial, transaction rollback.
- `CounterStatusCommandTest` — same-version conflict one winner, stale version details, replay.
- `OperationReceiptTest` — receipt immutability and canonical digest.
- `SmsDispatchTest` — duplicate claim, expired lease, stale-owner fence, ambiguous abandoned send.
- `TrackingTokenRotationTest` — repeated rotations one current token, DB unique invariant, non-owner denial.
- `TenantContextTest` — one connection reuse, nested shop switch rejection, exception rollback/clear.
- `BranchRowLevelSecurityTest` — cross-shop insert/update rejection as the runtime role.

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=RaceAndFailureTest` | 6 tests, 22 assertions passed |
| `composer test` | 326 tests, 3029 assertions passed |
| `composer lint` | Passed |
| `npm run typecheck` | Passed |
| `npm run test:unit` | 110 tests passed |
| `npm run test:e2e` | 14 passed, 1 skipped (gated bandwidth harness) |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f11-03-tests.log`, `f11-03-lint.log`, `f11-03-typecheck.log`, `f11-03-unit.log`, `f11-03-e2e.log`
- Test: `tests/Feature/RaceAndFailureTest.php`
- Existing tests: `RepairConcurrencyTest.php`, `RepairAtomicityTest.php`, `CounterIntakeCommandTest.php`, `CounterStatusCommandTest.php`, `OperationReceiptTest.php`, `SmsDispatchTest.php`, `TrackingTokenRotationTest.php`, `TenantContextTest.php`, `BranchRowLevelSecurityTest.php`

## Limits and residual risks

- The tests use two connections in one process, not two OS processes. They deterministically prove the database locks/unique constraints and the service conflict path; F11-06 will exercise 30 concurrent staff sessions for throughput/latency.
- The 250 ms lock timeout is a test value; production lock waits/timeouts and retry policy need staging evidence.
- The worker claim test proves one active lease; provider I/O is still mocked/fail-closed until the real SMS inputs exist.
- Rollback proves the app-level transaction scope; an infrastructure failure between database and queue dispatch is covered by the sweep/reconciliation design, not by killing a process.
- CI execution remains deferred under ADR-014.
- Physical device/real SMS checks remain launch gates.

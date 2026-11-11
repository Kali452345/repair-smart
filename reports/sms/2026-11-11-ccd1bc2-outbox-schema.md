# F09-01 SMS Outbox and Due-Work Schema Verification

- Date: 2026-11-11
- Implementation commit: `ccd1bc2` (F08-09 offline gate); F09-01 commit follows
- Environment: Ubuntu 26.04.1 LTS, PHP 8.4.27, Laravel 13.42.0, PostgreSQL 18.6
- Owner: Repair Smart engineering
- Scenario: add the tenant-scoped SMS outbox, encrypted recipient/payload storage, unique repair/event key, due-work indexes, and transactional rollback proof.

## Schema

`sms_outbox`:

| Column group | Fields |
|---|---|
| Scope | `shop_id`, `branch_id`, `repair_id`, optional `repair_status_event_id` |
| Event identity | `event_key`, `event_type`; unique `(shop_id, repair_id, event_key)` |
| State | `state`, `attempts`, `next_attempt_at` |
| Lease | `send_lease_expires_at`, `send_lease_owner` |
| Protected content | encrypted `recipient`, encrypted `payload` |
| Provider/result | `provider_message_id`, sanitized error code/message |
| Timestamps | accepted, delivered, failed, suppressed, suppression reason, created/updated |

Indexes:

- `sms_outbox_due_dispatch_idx` on `(next_attempt_at, id)` where state is `pending`/`retry_wait`.
- `sms_outbox_expired_lease_idx` on `(send_lease_expires_at)` where state is `sending`.
- Shop/state/due and shop/repair indexes.

The model exposes `dueForDispatch()` only for internal workers; no SMS/outbox HTTP route exists. Forced shop RLS applies to every operation.

## Results

| Check | Result |
|---|---|
| Encrypted recipient | Raw column does not contain the E.164 phone; model decrypts it |
| Encrypted payload | Raw column does not contain shop name/tracking URL; model returns the array |
| Hidden fields | `recipient`/`payload` absent from model serialization |
| Tenant RLS | No context = 0 rows; Alpha context = 1; Beta context = 0 |
| Cross-shop references | Beta outbox pointing at Alpha branch/repair is rejected with `23503` |
| Duplicate event key | Same shop/repair/event key is rejected with `23505` |
| Due discovery | Pending due + retry-wait due = 2; future/accepted excluded |
| Internal-only discovery | No route URI contains `sms` or `outbox` |
| Due indexes | Both expected PostgreSQL indexes present |
| Rollback | Forced repair/outbox rollback leaves repair and outbox counts unchanged |

## Tests

| Suite | Result |
|---|---|
| `php artisan test --filter=SmsOutboxSchemaTest` | 5 tests, 19 assertions passed |
| `composer test` | 242 tests, 1869 assertions passed |
| `composer lint` | Passed |
| `php artisan migrate --database=pgsql_migration` | New migrations applied locally |
| `./scripts/grant-runtime-access.sh` | Runtime grants refreshed |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f09-01-tests.log`, `f09-01-lint.log`, `f09-01-local-migrate.log`
- Tests: `tests/Feature/SmsOutboxSchemaTest.php`
- Schema: `database/migrations/2026_11_11_000030_add_shop_id_unique_to_repair_status_events_table.php`, `000031_create_sms_outbox_table.php`, `000032_enable_sms_outbox_rls.php`

## Superseding changes

F09-07 adds `last_status_checked_at` and a partial `(last_status_checked_at, id)` index for accepted-message polling. The original outbox schema and RLS proof remain valid.

## Open issues

- Intents are not yet inserted by intake/ready transitions; F09-02 owns that wiring.
- No worker/claim/provider adapter exists yet; F09-03/F09-04 own those.
- Recipient encryption depends on `APP_KEY`; production key backup/rotation remains a launch input.
- GitHub Actions remains deferred under ADR-014.

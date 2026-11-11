# Deployment Target Decision Record

Status: **managed Laravel/PaaS selected; paid provisioning not approved; F12-01 blocked on owner inputs**

Last updated: **2026-11-11**

Companion [Technical design](technical-design.md), [Launch boundaries](launch-boundaries.md), [External inputs](external-inputs.md), [Security](security.md), [Verification and release](verification-and-release.md), and [Decisions](decisions.md)

## Owner decision

On 2026-11-11 the owner selected a **managed Laravel/PaaS** deployment target (managed PHP runtime, PostgreSQL, queue workers, scheduler, TLS, and backups) and **did not approve paid provisioning**. Planning and provider-agnostic deployment automation may continue; no paid resource, domain purchase, or staging/production account may be created until the owner approves a specific vendor, plan, and monthly cost.

This document records requirements, candidate categories, the capability gate, cost planning, retention/restore expectations, and owners. It is not a vendor quote.

## Hard requirements

A candidate that fails any hard requirement is not deployable for this application, regardless of price.

| ID | Requirement | Why it is hard | How to verify |
|---|---|---|---|
| R-01 | PHP 8.4 runtime with required extensions (`pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `intl`, `fileinfo`, `zip`, `pcntl` if needed) | Locked stack and PostgreSQL driver; no SQLite fallback | `php -v`, `php -m`, run `/up`, migrate, test queue |
| R-02 | PostgreSQL 17 or 18, or a managed service verified against our migrations | Forced RLS, composite FKs, UUIDv7/text, partial indexes, transactional DDL | Run full migrations on a staging database |
| R-03 | **Custom PostgreSQL roles**: a migrator role that owns/DDL and a runtime role with DML only, `CREATE ROLE`, `GRANT`/`REVOKE`, `ALTER TABLE ... ENABLE/FORCE ROW LEVEL SECURITY`, policy creation | The tenant boundary relies on forced RLS and a non-owner runtime role. A single superuser or fixed "read-write" user defeats or bypasses the boundary | Create both roles; run `database/setup/runtime-grants.sql`; prove runtime cannot DDL or read without context |
| R-04 | Persistent queue worker process(es) using the database queue | SMS intents and background work must survive deploys and run outside web requests | Start worker, stop/restart it, confirm due jobs resume |
| R-05 | Scheduler every minute | `sms:dispatch-due` and `sms:reconcile-delivery` run per-minute | Observe scheduler heartbeat and a due job |
| R-06 | TLS and a custom domain | Secure cookies, trusted `APP_URL`, no mixed content | Certificate, redirect, secure cookie flags |
| R-07 | Private object storage for shop logos | Uploaded logos are private and digest-served through the app | Upload/read/delete a staging logo; bucket is not public |
| R-08 | PostgreSQL backups with a documented restore method (PITR preferred) | Launch recovery target under four hours; encrypted SMS/tracking data must survive | Restore into an isolated database and verify counts/boundaries/outbox |
| R-09 | Secret/environment management separate from the repository | `APP_KEY`, DB roles, mail/SMS credentials, no secrets in git or build assets | Environment review; `APP_DEBUG=false` |
| R-10 | Outbound HTTPS to the Hubtel API | SMS delivery and status reconciliation | Staging allow-list/egress test |
| R-11 | Deploy hooks or a CLI/API for repeatable build, migrate, asset publish, worker restart | F12-03 automation and rollback | Run the documented deploy twice from the same commit |
| R-12 | Log access and external access-log control | Redaction and token-path masking; the app cannot rewrite upstream logs | Configure/mask `/s/{shop}/t/*` and `/invite/*`; verify |
| R-13 | `public/build/assets/*` served with long-lived immutable caching and HTML compressed (gzip/brotli) | F10-08 bandwidth budget; guest refresh exception | Check response headers on staging |

## Capability gate: managed database roles

This is the most likely blocker for a fully managed PaaS.

- **Confirmed (provider documentation, retrieved 2026-11-11):** Laravel Cloud RDS/managed databases create a default database user injected as `DB_USERNAME`/`DB_PASSWORD`, and additional users can be **read-only** or **read-write** with database scope. The default user cannot be edited or deleted. That model does not expose arbitrary `CREATE ROLE`, ownership, or `GRANT` control through the provider UI.
- **Inference:** a fixed read-write user is likely the table owner or a privileged user, so `FORCE ROW LEVEL SECURITY` may not constrain it, and the separate migrator/runtime split required by `database/setup/runtime-grants.sql` cannot be reproduced. Treat this as a hard capability gap until proven otherwise on a trial/staging database.
- **Consequence:** a managed app runtime may still be viable if paired with a **managed PostgreSQL service that supports custom roles** (for example a standard managed Postgres cluster where an admin can create roles and grant privileges), or if the provider explicitly supports custom database roles and non-owner runtime users. A PaaS that only offers fixed read-only/read-write users is **not approved** for this application.
- **Do not** weaken the RLS design to fit a provider. If no candidate supports the role model, the fallback is a managed VPS/Forge-style host where PostgreSQL roles are controlled by us, recorded as a scope change in `docs/decisions.md`.

### Role verification script (run on a candidate)

Run as the provider's admin/migrator capability, adapted to the provider:

```sql
create role repair_smart_migrator login password '<secret>';
create role repair_smart_runtime login password '<secret>';
grant repair_smart_migrator to <provider_admin>; -- or use the provider admin directly
-- run migrations as the migrator role
grant usage on schema public to repair_smart_runtime;
grant select, insert, update, delete on all tables in schema public to repair_smart_runtime;
grant usage, select on all sequences in schema public to repair_smart_runtime;
alter default privileges in schema public grant select, insert, update, delete on tables to repair_smart_runtime;
```

Then prove, as the runtime role:

- `select count(*) from branches;` returns zero without `app.shop_id`.
- With the tenant setting, only that shop's rows are visible.
- `create table ...` is denied.
- A cross-shop insert is rejected by RLS.
- The app `/up` and a counter bootstrap work with the runtime role.
- The migrator connection is used only by the migration job/command.

The exact grants live in `database/setup/runtime-grants.sql`; do not hand-copy values into production without reviewing the current file.

## Soft requirements and preferences

| Area | Preference | Notes |
|---|---|---|
| Region | Closest to Ghana/West Africa with acceptable latency | Hubtel is Ghana-based; staff latency matters more than guest latency |
| Scaling | At least 2 app instances or a plan that can scale without changing the database role model | 30 concurrent staff exceeded the 2-vCPU local host benchmark; see `reports/performance/2026-11-11-6366bbe-data-queue.md` |
| Zero-downtime deploys | Supported or documented maintenance window | Queue workers must restart cleanly |
| Observability | Logs, metrics, alert hooks, uptime/health checks | Alert recipient is EXT-014 |
| Support | Provider support and incident history | Owner input |
| Lock-in | Standard Laravel/PostgreSQL/S3-compatible pieces | Keep the app provider-agnostic |
| Price | Small pilot budget | Not approved; planning range below |

## Candidate categories

This is an evaluation set, not a ranking or a commitment.

| Category | Examples (verify current capabilities) | Strengths | Main risk for this project |
|---|---|---|---|
| First-party managed Laravel PaaS | Laravel Cloud | Laravel-native build/deploy, managed Postgres, workers, scheduler, object storage | Managed DB user model may not support custom roles/RLS; confirm before selection |
| Laravel server manager + managed DB | Laravel Forge with a VPS and managed PostgreSQL | Full PostgreSQL role control; workers/scheduler; predictable | More server operations than a PaaS; patching/backups ownership |
| General PaaS + managed Postgres | Render, Railway, Fly.io, Heroku-style, with a Postgres service that allows custom roles | Git deploys, workers, TLS | Database role limits vary; egress/region/cost; verify RLS role model |
| Managed Laravel VPS | Cloudways/Kinsta-style Laravel hosting | Familiar PHP stack, support | PostgreSQL role/RLS control and worker/scheduler details vary; verify |
| Owner-provided host | Existing server/account | No new vendor | Unknown capabilities; audit first |

**Vapor/serverless** is not the default candidate: queue/scheduler behavior, database connectivity, and long-running worker semantics need explicit validation, and the pilot does not need serverless scale.

## Cost planning (not a quote)

Paid provisioning is **not approved**. For owner budgeting only, plan a small pilot in the range of **USD 20–150/month**, depending on:

- app runtime size/instances,
- managed PostgreSQL size, storage, backups/PITR,
- persistent worker(s),
- object storage and egress,
- domain/TLS (often included),
- transactional email and SMS usage (separate providers).

A high-availability or multi-instance plan can exceed that range. Obtain a current provider quote at selection time; prices and plan names change. Record the approved monthly ceiling and cost owner before provisioning.

## Retention, RPO, and restore

Proposed pilot defaults, pending owner approval (EXT-012/EXT-013):

| Item | Proposed default | Owner decision needed |
|---|---|---|
| Database backup | Daily automated backup plus provider PITR if available | Retention window (e.g. 7 or 30 days), PITR window |
| RPO | 24 hours without PITR; 1 hour or better with PITR | Approve the acceptable data-loss window |
| RTO | Under 4 hours, matching the technical design target | Confirm on the chosen host |
| Object storage | Versioning or provider backup for logos | Retention and restore method |
| `APP_KEY` | Backed up separately under restricted access, never with the database backup | Owner/custodian |
| Restore test | Quarterly or before launch, into an isolated environment with outbound SMS disabled | Who runs and signs off |
| Access-log retention | Shortest operationally useful window; masked token paths | Policy owner |

Restore procedure (to be rehearsed in F12-05):

1. Provision an isolated database/instance; do not point at production.
2. Restore the database backup/snapshot.
3. Restore the correct `APP_KEY` from the separate secret store.
4. Disable outbound SMS (`SMS_*` unset or provider fail-closed) and mail.
5. Verify shop/branch counts, RLS boundaries, repair timelines, tracking links, outbox states, and logo references.
6. Record the time taken and any data-loss window.
7. Destroy the isolated environment after evidence is captured.

## Owners

| Responsibility | Owner | Status |
|---|---|---|
| Vendor/plan selection and paid approval | Project owner | Pending |
| Domain/DNS/TLS | Project owner | Pending (EXT-001/EXT-002) |
| Provider account and billing | Project owner | Pending |
| Provisioning and deploy automation | Engineering/platform operator | In progress (provider-agnostic scripts) |
| PostgreSQL role/RLS verification | Engineering | Procedure defined; not run on a host |
| Backup/restore sign-off | Owner + operations | Pending (EXT-012/EXT-013) |
| Monitoring alert recipient/incident owner | Owner | Pending (EXT-014) |
| Retention/consent policy | Owner/legal | Pending (EXT-015) |

## F12-01 status

**Blocked**, not complete. The owner chose the managed-PaaS category, but the following inputs are still required before a target can be recorded as selected:

1. Approved vendor and plan (or an approved shortlist to trial).
2. Monthly cost ceiling and paid-provisioning approval.
3. Confirmation that the vendor's PostgreSQL supports the custom migrator/runtime roles and forced RLS, or approval to pair the app runtime with a role-capable managed PostgreSQL service.
4. Domain/DNS/TLS ownership (EXT-001/EXT-002) for staging/production.
5. Backup retention, RPO, restore owner, and incident owner (EXT-012/EXT-013/EXT-014).

Until then:

- Do not create paid resources or purchase domains.
- Do not claim staging/production capability evidence.
- Provider-agnostic F12-03 deployment automation is implemented and verified locally; see [deployment-runbook.md](deployment-runbook.md). F12-04+ runbooks that do not require a live host may continue.
- Re-run the capability checks above on the chosen host before F12-02.

## Verification checklist for the chosen target

- [ ] PHP version/extensions match the lockfile and app requirements.
- [ ] PostgreSQL version/migrations run cleanly.
- [ ] Migrator and runtime roles exist; runtime cannot DDL; forced RLS hides rows without context.
- [ ] Queue worker starts, survives restart, and drains due work.
- [ ] Scheduler runs every minute.
- [ ] TLS/custom domain and secure cookies work; `APP_URL`/trusted hosts/proxies are correct.
- [ ] Private logo storage works.
- [ ] Backups exist; a restore into isolation succeeds under four hours with the correct key.
- [ ] Outbound HTTPS to Hubtel works; no real recipient is used before approval.
- [ ] Access logs mask token paths and omit query strings.
- [ ] `/build/assets/*` is immutable-cached and HTML is compressed.
- [ ] `/up` and internal readiness pass.
- [ ] Cost, retention, and owners are recorded and approved.

## Related records

- [External inputs](external-inputs.md) — EXT-001 to EXT-004, EXT-012 to EXT-014.
- [Technical design section 11](technical-design.md#11-production-and-recovery-gates).
- [Phase 12 plan](phased-implementation-plan.md#phase-12-staging-and-production-preparation).
- [ADR-088](decisions.md#adr-088---managed-paas-preference-with-a-custom-postgresql-role-gate).

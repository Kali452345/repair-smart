# External Inputs and Launch Credentials

Status **inventory created** (F00-05)

Last verified **2026-11-11**

Companion [Launch boundaries](launch-boundaries.md), [Staging fixtures](fixtures.md), [Local development](local-development.md), [Launch acceptance checks](testing.md), and [Security](security.md)

This register tracks the real-world inputs that cannot be created from the repository: domains, hosting, provider accounts, credentials, approved senders, pilot users, real devices, and operational approvals. Record status, ownership, storage reference, and evidence here. Never record a secret value in this file.

## Status legend

| Status | Meaning |
|---|---|
| Pending | Not supplied or not started |
| In progress | Being arranged or configured |
| Approved | Owner or provider has approved the input |
| Verified | Tested in the target environment with evidence |
| Blocked | Cannot proceed until a dependency is resolved |
| Local only | Synthetic fixture input; not a production dependency |

## Register

| ID | Input | Environment | Needed by | Owner | Storage or reference | Status | Evidence / notes |
|---|---|---|---|---|---|---|---|
| EXT-001 | Production domain, DNS control, TLS certificate | Production | F12-01, F13-01 | Owner | DNS and hosting accounts; secret store reference | Pending | No domain selected. Owner chose a managed Laravel/PaaS target on 2026-11-11; domain still needed |
| EXT-002 | Staging domain, DNS control, TLS certificate | Staging | F12-02, F12-08 | Owner / platform operator | DNS and hosting accounts | Pending | Can use a temporary test host until staging is approved |
| EXT-003 | Production hosting with PHP, PostgreSQL, queue worker, scheduler, object storage, backups, and TLS termination | Production | F12-01 | Owner | Provider account; runbook | Blocked | Owner chose managed Laravel/PaaS; paid provisioning not approved. Vendor/plan/cost and custom migrator/runtime PostgreSQL role support still required. See [deployment target](deployment-target.md) |
| EXT-004 | Staging hosting with the same capabilities at pilot scale | Staging | F12-02 | Owner / platform operator | Provider account; runbook | Blocked | Blocked by the same managed-PaaS vendor/cost/role decision as EXT-003; must not share production data or credentials |
| EXT-005 | Transactional email provider, sending domain, credentials, and password-reset delivery | Staging / production | F02-05, F12-07 | Owner | Secret store; provider account | Pending | Local mail uses a log/fake driver |
| EXT-006 | SMS provider account and API credentials | Staging / production | F09-06, F12-07 | Owner | Secret store; provider account | In progress | Owner subscribed to BMS Africa (`bms.africa`); `BmsSmsProvider` is implemented and default-bound (`BMS_SMS_API_KEY`, `BMS_SMS_SENDER_ID`). Hubtel remains supported as a fallback |
| EXT-007 | Approved SMS sender ID | Staging / production | F09-06, F12-07 | Owner / provider | Provider account; approval record | In progress | `BmsSmsProvider` validates 1-11 char sender ID (`BMS_SMS_SENDER_ID`); set the approved sender ID from the BMS Africa dashboard |
| EXT-008 | Approved test handset number(s) for staging SMS | Staging | F09-08, F12-08 | Owner | Secret store or restricted operations record | Pending | Mocked transport verified; approved handset still pending. Never use fixture numbers for delivery |
| EXT-009 | Pilot shop and branch identity at ProFix Tech | Production | F13-01 | Owner | Operations record | Pending | One-branch pilot is the working default; branch not confirmed |
| EXT-010 | Pilot owner and front-desk user identities | Production | F13-01 | Owner | Invitation flow; secret store | Pending | No real names or emails recorded here |
| EXT-011 | Pilot physical devices, OS versions, and browser versions | Production | F13-02 | Owner | Device inventory | Pending | Android Chrome and iOS Safari/installed web app checks are required |
| EXT-012 | Production application encryption key and backup storage ownership | Production | F12-05 | Owner / operations | Secret store; backup account | Pending | Recovery requires the correct key; back it up separately from the database |
| EXT-013 | Backup retention, RPO, and restore approval | Production | F12-05, F12-07 | Owner | Runbook; backup policy | Pending | Target recovery is under four hours. Proposed RPO 24h without PITR / <=1h with PITR; retention not approved |
| EXT-014 | Monitoring alert recipient, incident owner, release rollback owner | Staging / production | F12-04, F12-06, F12-07 | Owner | Runbook; alerting account | Pending | Ownership not assigned |
| EXT-015 | Customer SMS consent wording, opt-out handling, lawful basis, and contact-data retention/deletion approval | Production | F11-02, F12-07 | Owner / legal | Policy record | Pending | Copy and retention not approved |
| EXT-016 | Production access owners, secret-store ownership, and who may provision platform operators | Production | F12-07 | Owner | Access register; secret store | Pending | Separate from application runtime roles |
| EXT-017 | Manual intake continuity procedure and staff sign-off | Production | F12-07, F13-02 | Owner | Operations runbook | Pending | Procedure not signed off |

## Required-by summary

- **Local development:** not blocked by this register. Local uses synthetic fixtures, a local PostgreSQL database, a fake SMS provider, and a log/fake mail driver.
- **Staging:** staging domain/host, transactional email, SMS test credentials/sender, approved test handset, and synthetic staging users are needed before F12-02/F12-08. F09-08 cannot pass without the SMS inputs. The owner selected a managed Laravel/PaaS category on 2026-11-11 but has not approved paid provisioning; EXT-003/EXT-004 are blocked on vendor/plan/cost and custom PostgreSQL role support.
- **Production:** all production rows must be approved or verified before F13-01. Consent/retention, backup/restore, incident ownership, and manual continuity are launch blockers.

## Secret handling

- Never write a real password, API key, sender credential, invitation token, tracking token, CSRF token, encryption key, or customer phone number into this repository.
- Local secrets stay outside the repository, primarily under `/home/ubuntu/.config/repair-smart/` with mode `600`.
- Staging and production secrets belong in an approved secret store with separate values per environment.
- Record only the provider/account reference, owner, status, and verification date here.
- Use least-privilege provider credentials and rotate any credential that may have been exposed.
- SMS and email tests use only approved test recipients. Fixture phone numbers are never delivery targets.
- Do not put provider payloads, customer messages, or raw recipient numbers in logs or screenshots.

## F09-08 staging attempt

- 2026-11-11: local environment had no Hubtel credentials/sender, approved test handset, or staging host; no real request was made. The Phase 09 real-delivery gate remains open. See [blocked evidence](../reports/sms/2026-11-11-067f144-staging-handset-blocked.md).

## Review points

- F00-06 freezes verification, release ownership, and reporting artifacts.
- F12-02 configures staging with these inputs.
- F12-07 records which inputs are approved and which would block deployment.
- F13-01 checks the production list before activation.
- Update this register whenever an input is supplied, approved, verified, rotated, or revoked.

## Verification

- The register covers the inputs named by F00-05: domain, SMS sender, provider credentials, transactional email, pilot users, and real devices.
- It also covers hosting, test recipients, backup/restore, monitoring, consent/retention, and production access ownership.
- No secret values are stored in the file.
- Local fixture identities remain separate and synthetic in [Staging fixtures](fixtures.md).

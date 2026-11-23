# Launch Boundaries and Pilot Defaults

Status **reconciled for Phase 00** (F00-04)

Last verified **2026-11-10**

Companion [Project brief](../PROJECT_BRIEF.md), [Technical design](technical-design.md), [Phased implementation plan](phased-implementation-plan.md), [Launch acceptance checks](testing.md), and [Decisions](decisions.md)

This document consolidates the day-one scope, default workflow, SMS events, offline lease, data and bandwidth budgets, and pilot shape. It separates engineering defaults from policy or external inputs that the owner must approve before production.

## Authority and scope

- [PROJECT_BRIEF.md](../PROJECT_BRIEF.md) is the latest owner direction and takes precedence if it changes launch scope.
- The [technical design](technical-design.md) defines implementation contracts and numerical pilot defaults.
- The [phased implementation plan](phased-implementation-plan.md) orders the work and verification.
- This document records the reconciled boundary. If it conflicts with the brief, the brief wins and this document must be updated.
- A change to launch versus later scope needs an update here and in [docs/decisions.md](decisions.md) before implementation.

## Day-one launch features

These are the launch requirements from the owner brief. Build work proceeds on them; a later owner scope change must be recorded in [Decisions](decisions.md) and this document.

| Area | Launch behavior |
|---|---|
| Multi-shop provisioning | A platform administrator provisions independent shops and invites each owner. Owners configure their own branding, branches, staff access, and status labels. No open self-service shop signup. |
| Branch-scoped staff access | Owners can use all active branches in their shop. Front-desk users can use only granted branches. Server authorization and PostgreSQL tenant boundaries enforce scope on every route, action, queue job, and public lookup. |
| Counter intake and status updates | Authorized staff create a customer/device intake and move a repair through the fixed status graph. Online writes reach the server immediately; offline writes persist on the device and show pending until acknowledged. |
| Offline-capable counter | Installable PWA shell, local IndexedDB queue, restart-safe pending writes, conflict review, and foreground sync. Counter workflows are usable at 360 px. |
| Guest tracking | A high-entropy bearer link opens a branded public timeline with only public status labels and event times. Staff can share the link after server acceptance. Public responses exclude customer identifiers and internal content. |
| SMS | One intake confirmation containing the tracking link and, by default, the first Ready for Collection message when the shop enables collection messaging and the customer opts in. Delivery uses a durable outbox with retry and ambiguous-result handling. |
| Branding and labels | Shop name, approved color, sanitized logo derivative, and staff/public status labels. Public event labels are snapshotted. Owners cannot edit the transition graph at launch. |
| Audit and operations | Audited privileged actions, request IDs, rate limits, private no-store responses, tenant isolation, backup/restore, and monitoring defined in later phases. |
| Launch data | Customer contact details needed for intake and SMS, device description, complaint, job status, branch, timestamps, and audit trail. Device lock status is optional. Owner-authorized amendment (2026-11-16, ADR-098): optional agreed PIN/pattern/password, repair-specific, encrypted server-only storage, explicit authorized reveal, collection/30-day removal; never offline or public. Tracking covers status/history only. |

## Deferred beyond launch

The following are recorded in [Future Optimization](future-optimization.md) or later phased-plan work and are not launch dependencies:

- WhatsApp notifications and channel selection.
- Printed tracking slips and customer sign-in or accounts.
- Broader technician workflows and technician assignment queues.
- Quotes, payments, inventory, public booking, warranty, and reporting.
- A curated device catalog and repair knowledge base (Phase 17 owner-approved post-launch scope change; does not block launch).
- SaaS billing and self-service shop signup.
- Custom status-transition editing. Owners may change labels only at launch.
- A shared kiosk browser profile. Offline use requires a managed staff profile and OS screen lock.
- Background Sync as a cross-browser guarantee. It may be an enhancement; foreground recovery is required.
- Multiple live branches at launch. The live pilot uses one branch; a second shop and branch are staging requirements.
- ADR-100 supersedes the original deferral of limited technician login: the owner requested assigned-branch repair lookup/status and staff device labels. Technician assignments/notes and printed customer claims remain deferred. Physical printer verification remains a pilot check.

## Default status graph

The stable keys and transitions are controlled by the application. Owners may change staff and public labels, not the graph.

| Status key | Default staff/public label | Allowed next keys |
|---|---|---|
| `received` | Received | `diagnosing`, `in_progress`, `unrepairable` |
| `diagnosing` | Under Diagnosis | `awaiting_parts`, `in_progress`, `unrepairable` |
| `awaiting_parts` | Awaiting Parts | `in_progress`, `unrepairable` |
| `in_progress` | In Progress | `awaiting_parts`, `testing`, `unrepairable` |
| `testing` | Testing | `in_progress`, `ready`, `unrepairable` |
| `ready` | Ready for Collection | `collected`, `in_progress` |
| `unrepairable` | Unrepairable | `collected`, `diagnosing` |
| `collected` | Collected | Terminal |

Rules:

- Intake creates the repair at version 1 with a `received` event.
- A same-status write is rejected.
- `collected` is terminal.
- A return from `ready` to `in_progress` is allowed. A later return to `ready` does not create a second collection SMS for the same repair.
- The public label on each event is snapshotted when accepted, so later label edits do not rewrite history.
- Audit, public event, branch change, and any SMS intent commit in the same server transaction.

## Initial SMS events

Only two SMS event types are in scope at launch.

| Event | Trigger | Recipient and content | Suppression |
|---|---|---|---|
| Intake confirmation | A repair intake commits on the server with SMS consent and a valid recipient phone | Short text with the shop name and the public tracking URL. No customer name, device detail, complaint, internal note, or operation ID. | No consent, no valid phone, inactive shop, or disabled messaging creates no send intent. |
| Ready for Collection | The first accepted transition into `ready`, when shop collection messaging is enabled and the customer is opted in | Short text with the shop name and that repair's tracking URL. | Already sent for this repair, no consent, no valid phone, inactive shop, or owner opt-out suppresses the event. |

Pilot default: collection messaging is **enabled by default** for the pilot, with a per-shop owner toggle and an audited owner opt-out for an existing repair. The owner should confirm this default before production.

Delivery rules:

- Insert the outbox event, unique event key, and due-work index in the repair transaction. Send only after commit.
- Retry clearly unaccepted transient failures up to four total attempts at 1, 5, and 30 minutes, respecting a longer provider delay.
- A timeout after possible provider acceptance, an expired send lease, or a crash becomes `ambiguous`. Never blind-resend; reconcile with a trusted provider status or receipt.
- Provider acceptance is not handset delivery.
- Keep provider credentials server-side and log only sanitized classifications and correlation IDs.
- Hubtel Business SMS is the first candidate, conditional on an approved sender, actual account endpoints, and a real staging send. Provider selection and sender approval remain owner inputs.

## Offline lease and sync defaults

- Use a **24-hour offline lease** measured from the last authenticated successful scope check.
- Persist the expiry and a last observed clock floor. Detect obvious clock rollback.
- When the lease expires, lock the local view and pause new writes. Preserve pending operations and require online re-authentication as the same authorized user.
- A device that is offline may retain authorized data until the lease expires. Access granted before an outage cannot be revoked remotely until connectivity returns or the lease expires. The owner must accept this device-management tradeoff before production.
- Scope local data by authenticated user, shop, and branch. Clear synchronized local records at logout or identity switch. Lock pending records to the original user and require explicit discard or authorized recovery.
- Preserve pending writes across reloads and PWA upgrades. Never evict pending jobs or drafts to satisfy a cache limit.
- Sync on startup, reconnection, foreground, and explicit Retry. Retry transient failures with jittered delays starting at 1 second and capped at 60 seconds while open.
- Background Sync is an enhancement, not the cross-browser guarantee. Foreground recovery is required.

## Initial data and bandwidth budgets

These are pilot engineering defaults. Change a limit only with a documented reason and acceptance evidence.

| Budget or limit | Pilot default |
|---|---|
| Initial core shell assets | At most 200 KB encoded bodies |
| Warm open with cache intact | Zero unchanged static asset bytes |
| Typical text-only operation or tracking refresh | At most 10 KB encoded request plus response bodies |
| Branch bootstrap working set | Up to 100 active repairs, newest first |
| Delta page size | Up to 50 changes per page |
| Operational lookup results | Up to 20 per request |
| Unpinned cached summaries | Up to 150 per scope; never evict pending jobs or drafts |
| Command body limit | 8 KiB, text only |
| Branch change retention | 30 days for the pilot |
| Public tracking throttle | 30 requests per minute per IP per shop, plus a bounded global limit |
| Tracking token | 24 random bytes, unpadded base64url; store digest and encrypted recoverable form |
| Customer name | Up to 80 characters |
| Brand and model | Up to 40 characters each |
| Complaint | Up to 500 characters |
| Condition note | Up to 250 characters, optional |
| Phone | Nullable, normalized to E.164; required only when SMS is enabled |

Measurement separates encoded application bodies from HTTP headers, TLS, initial branch data, logo downloads, and release updates. Record first visit, warm open, one intake, one status update, guest refresh, conditional version check, and accepted upgrade separately. See [Launch acceptance checks](testing.md).

## One-branch pilot

- Live pilot: **one ProFix Tech branch**, with one owner account and front-desk staff updating jobs. This is the working pilot default; the final branch identity, participants, and devices need owner confirmation.
- Staging: **two shops and two branches** are mandatory before launch. The Alpha and Beta shops with Alpha Main and Annex will be defined in F00-05.
- Platform administration provisions the shop and invites the owner. The owner configures branding and branches and grants staff access. Self-service shop signup is deferred.
- An optional limited technician login and printed/handwritten device references are included under the owner's ADR-100 amendment. Invite the technician and grant actual pilot branches; verify the chosen printer or handwritten handoff on site.
- Keep a documented manual intake procedure available as shop continuity while the pilot proves the counter.
- Launch is not complete until the applicable checks in [Launch acceptance checks](testing.md) and the Phase 11-13 gates pass.

## Owner inputs before production

These are the real policy, commercial, and operational inputs that cannot be derived from the repository. Build work continues on the documented defaults; each input must be resolved before its dependent gate. The operational register with IDs, environments, storage references, and evidence is [External inputs](external-inputs.md).

| Input | Type | Current default | Needed by |
|---|---|---|---|
| Production domain and hosting provider, including TLS, workers, scheduler, object storage, and backups | Commercial / external | Not selected | F12-01, F13-01 |
| SMS provider account, approved sender ID, credentials, sender-name rules, and opted-in test recipients | Commercial / external | Hubtel candidate; approval and staging send pending | F09-06, F09-08, F12-07 |
| Transactional email provider, sending domain, credentials, and password-reset delivery | Commercial / external | Not selected | F02-05, F12-07 |
| Pilot branch identity, owner and front-desk users, physical devices, OS and browser versions | Owner / operational | One ProFix Tech branch recommended; participants not named | F13-01, F13-02 |
| Customer SMS consent wording, opt-out handling, lawful basis, and contact-data retention/deletion rules | Policy / legal | Capture repair-level SMS preference; copy and retention not approved | F11-02, F12-07 |
| Retention for audit events, tracking tokens, outbox payloads, application logs, and backups; RPO and restore retention | Policy / legal / operational | Branch changes 30 days; receipts for repair lifetime; other retention undefined | F12-05, F12-07 |
| Acceptance of the 24-hour offline lease, managed-device requirement, OS screen lock, and lost-device procedure | Policy / security | 24-hour lease; no shared kiosk | F11-02, F12-07 |
| Collection SMS default for the pilot shop and the owner-facing per-shop toggle | Policy / commercial | Enabled by default; owner may disable | F03-07, F09-02, F12-07 |
| Incident escalation, release rollback owner, backup/restore owner, and alert recipient | Operational | Target recovery under four hours; ownership not assigned | F12-04, F12-06, F12-07 |
| Shop activation and suspension process, production access owners, and who may provision platform operators | Operational / security | Platform-admin provisioning; no open signup | F03-02, F12-07 |
| Manual intake continuity procedure and staff fallback when the PWA or network is unavailable | Operational | Manual intake available during the pilot; procedure not signed off | F12-07, F13-02 |
| Any request to pull a deferred feature into launch | Scope | Deferred list above | Before F12-08 |

The owner does not need to approve the internal engineering budgets and protocol limits unless changing one materially changes cost, risk, or pilot operations. Those changes still need a recorded reason and acceptance test.

## Consistency check

| Topic | Brief | Technical design | Phased plan | Result |
|---|---|---|---|---|
| Day-one feature set | Launch workflow and release boundaries | Section 1 launch decisions | Phases 01-14 | Agree |
| Deferred features | Release boundaries and future-optimization link | Section 1 "Later" | Later phases and Future Optimization | Agree |
| Status graph | Supported status changes | Section 6 fixed table | F04-05 canonical graph and table-driven tests | Agree |
| Intake confirmation SMS | First SMS includes link | Sections 1 and 10 intake event | F09-02 intake intent | Agree |
| Ready for Collection SMS | Recommended launch default | Section 10 collection event when shop-enabled | F09-02 first Ready intent | Clarified: default enabled for pilot, owner toggle and opt-out |
| 24-hour offline lease | Offline saves persist | Section 8 24-hour lease | F08-02 24-hour expiry and clock floor | Agree |
| Data and bandwidth budgets | Kilobyte-scale warm actions | 200 KB / 0 / 10 KB plus data caps | F05-06, F10-08 | Agree; exact numbers are engineering defaults |
| One-branch pilot | Pilot recommendation | One live ProFix Tech branch | F00-04 and Phase 13 | Reconciled: working default pending owner confirmation of branch and participants |
| Technician login | Optional during pilot if needed | Later / pilot-dependent | F13-05 decision | Agree deferred |
| Public tracking privacy | Secure link from any browser | Public fields only; token and privacy rules | F06-01 to F06-06 | Agree |
| SMS provider | Open decision | Hubtel candidate; conditional | F09-06 | Pending owner/provider input |
| Production hosting | Open decision | External input | F12-01 | Pending owner input |

### Clarifications made in this task

- The technical design previously said the Ready for Collection message was sent "when enabled" without stating the default. It now states that collection messaging defaults to enabled for the pilot, with an owner toggle. This matches the brief and ADR-004.
- The brief calls the one-branch pilot a recommendation, while the design stated it as the pilot. This record treats it as the working default and keeps final branch, participants, and devices as owner inputs.
- The architecture summary now states the 200 KB initial shell budget and the 24-hour offline lease so the high-level overview matches the design and plan.

## Next boundary work

- F00-05 is complete: [Staging fixtures](fixtures.md) defines the Alpha/Beta identities and negative scenarios, and [External inputs](external-inputs.md) tracks the real launch inputs.
- F00-06 is complete: [Verification and release ownership](verification-and-release.md) freezes the command registry, approval, rollback ownership, and reporting artifacts. The Phase 00 gate is closed.
- Phase 01 is complete with a recorded exception: F01-07 passed from a clean worktree, while F01-06 GitHub Actions execution is deferred at owner request because of the account billing issue. ADR-014 makes CI execution a launch gate before staging; Phase 02 may proceed locally.
- Any owner change to the above scope updates this document and [docs/decisions.md](decisions.md) before implementation.

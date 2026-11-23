# Quotes, payments, collection and customer messages

**2026-11-21 · Planning proposal · No finance or AI feature is implemented by this document.**

## Recommendation and agreed scope

Build a repair finance workflow around four separate facts: the work the customer approved, the money actually received, the amount still owed, and whether the device physically left the shop. Add optional AI assistance to the message composer after those facts and the notification workflow are reliable.

The owner confirmed that collection includes **both device pickup and unpaid balances**, and that the first payment version should **record cash and Mobile Money payments**. It will record money handled by the shop; it will not initiate a transfer, collect a customer's MoMo PIN, or provide online checkout.

The recommended first complete release includes quote revisions and approval, deposits and partial payments, receipts and controlled corrections, separate pickup and debt queues, a guarded handover, and clear cash/balance reporting. Fixed customer-message templates come before optional AI paraphrasing. Keep guided intake short: pricing belongs in the repair detail after check-in, with an optional quick quote, rather than another mandatory intake questionnaire.

GHS and Africa/Accra are provisional defaults consistent with the project's Ghana contact baseline. Currency, business timezone, fee disclosure, receipt requirements, staff limits and retention policy need confirmation before implementation. No tax rate, statutory invoice compliance or profit calculation is assumed.

Quotes, payments and reporting remain outside the current launch baseline in [Launch boundaries](launch-boundaries.md). This is authorization to plan the extension, not to deploy it or close existing production gates. See [ADR-102](decisions.md#adr-102---plan-quotes-payments-collection-and-message-assistance).

## Current implementation and the gaps

Repository inspection confirms the following starting point:

| Area | What exists | What the extension must add |
| --- | --- | --- |
| Repair lifecycle | Versioned status changes; `ready`/`unrepairable` can become terminal `collected` | Financial checks and an explicit handover record |
| Customer tracking | Private bearer link to a public status/history projection | A separate protected financial journey; no money added to the existing status page |
| Payments and quotes | No domain ledger, quote revisions, customer approval or financial reporting | Server-owned financial records and projections |
| Messaging | Durable, encrypted SMS outbox; fixed intake/first-Ready templates; retries and ambiguous-send handling | Quote/receipt message types, preview, recipient checks and optional writing assistance |
| Counter | Offline drafts and durable idempotent commands, branch-scoped working set | Carefully scoped provisional finance records and compatible upgrades |
| Technician | Branch-granted repair lookup/status and private device labels | Work-approval indicator; no default access to customer finances |

Relevant implementation: [status action](../app/Repairs/ChangeRepairStatus.php), [transition graph](../app/Repairs/RepairStatusTransitions.php), [SMS templates](../app/Sms/SmsTemplates.php), [SMS intents](../app/Sms/SmsIntentRecorder.php), [roles](../app/Enums/MembershipRole.php), and [technical design](technical-design.md).

The existing generic `collected` action currently checks repair authorization/version/transition and removes stored unlock details. It does not check money or record who received the device. A new collection screen alone would leave a bypass through that action, including old clients and technician status changes. All collection entry points must share the new policy for finance-enabled repairs.

Collected repairs also leave the counter's active working set. Outstanding debts therefore need their own server query; they cannot be calculated from the cached queue or its 100-repair limit. Live SMS remains subject to the existing real-provider, staging and handset gates.

## How it should feel at the counter

1. **Check in normally.** The current five-step intake remains. The repair detail shows Pricing: not set, with Create quote. An unknown price is never displayed as free or paid.
2. **Quote the work.** Add a short work description, parts/labor lines, total, optional deposit request and reason for any later change. Preview the customer version, then publish/send. A technician can see the approved work scope and whether more approval is needed without seeing prices or customer contact details.
3. **Record approval.** The customer can review the protected quote link and explicitly accept or decline. Staff can instead record phone/in-person approval against the same revision, with method, actor and time. This supports a customer whose phone is being repaired.
4. **Record money.** Choose Cash or Mobile Money, enter the amount and, for MoMo confirmation, the merchant transaction reference. Show the resulting balance before submission and a durable receipt after server acceptance. Support another payment without overwriting the first.
5. **Finish and hand over.** Finalize the approved bill, check the device/accessories and recipient, settle the balance or obtain an owner-authorized credit release, then confirm physical collection. Payment by itself never marks the device collected.
6. **Follow up separately.** Collections has Ready for pickup and Unpaid balances views. A paid device can still need pickup; a device collected on approved credit can still have an unpaid balance.

On a 360px phone, use focused sheets or Previous/Next steps for quote review and handover, large money inputs and a persistent total. Preserve natural scrolling for keyboard, errors and magnification. Do not squeeze the ledger, composer and collection checklist into the intake form. Provide loading, empty, failed, stale and offline states; never show a failed report as zero earnings.

## Keep the states independent

| Record | Proposed states or derived labels | Meaning |
| --- | --- | --- |
| Repair | Existing canonical status graph | Physical repair progress |
| Quote revision | Draft, awaiting response, accepted, declined, expired, withdrawn/superseded | Customer decision about a specific price and scope |
| Bill | Not finalized, finalized, adjusted by explicit credit/debit records | The charges actually being collected |
| Money | No funds, deposit held; then unpaid, part paid, paid, or customer credit | Derived from confirmed records, not an editable Paid switch |
| Handover | In shop, collected | Physical custody, with recipient/staff/time evidence |
| Payment observation | Reported/unconfirmed, staff confirmed; provider verified later | How the payment was verified, independently of amount owed |

Do not add statuses such as `paid_ready_collected`. Keep the repair graph stable and show separate badges and filters. An approval hold belongs to work authorization. A proposed change must identify the extra scope that requires approval; it must not erase authorization for previously accepted work. No additional chargeable work should be committed without approval or an explicit, audited owner exception under the shop's disclosed policy.

## Quote revisions and customer approval

A draft is editable. Publishing freezes the item descriptions, quantities, amounts, currency, total, terms, expiry and work scope into a numbered revision. Editing a published price creates a new revision, with a required reason and an old/new/difference comparison. The server calculates totals using integer minor units, validates limits and discounts, and rejects currency mismatches. Use fixed service amounts and whole quantities initially; avoid floating-point money and speculative tax logic.

Maintain an **approved revision** separately from the **pending revision**. A newly proposed revision does not replace the existing agreement. Only the latest eligible pending revision can be newly accepted; the submission must name that exact revision/version. A stale or expired form shows the current offer instead of accepting an old amount. Offer expiry does not undo an acceptance already recorded. Duplicate confirmation returns the existing decision rather than recording another approval. Preserve every previous decision and its evidence.

Example using illustrative GHS amounts:

| Event | Approved total | Proposed new total | Confirmed funds held | Expected remainder before final billing |
| --- | ---: | ---: | ---: | ---: |
| Customer accepts revision 1 | 500 | — | 0 | 500 |
| Customer pays a deposit | 500 | — | 200 | 300 |
| Shop proposes revision 2 | 500 | 650 | 200 | 300 on the approved scope |
| Customer accepts revision 2 | 650 | — | 200 | 450 |
| Bill finalized at 650 | 650 | — | 200 | Final unpaid balance: 450 |
| Customer pays 450 | 650 | — | 650 | Final unpaid balance: 0 |

If revision 2 is declined, the additional 150 is not owed merely because it was sent. Offer the previously agreed work where feasible, another quote, or cancellation under the diagnosis/cancellation terms disclosed before the work. Do not invent a fee after refusal.

Finalize the bill from approved scope. A later increase requires fresh authorization; a decrease becomes a recorded credit/discount rather than a rewrite of the old total. Free warranty work needs an explicit zero bill and reason. A quote acceptance is an approval record, not a claim of verified legal identity or a completed payment.

## Payments, receipts and corrections

Record receipts as append-only events linked to one repair, shop and branch. Capture amount/currency, method, staff actor, operation ID, business occurrence time and server posting time. MoMo confirmation also needs a protected reference and the receiving merchant account. A payment for one repair cannot silently pay another repair or another branch in this version.

For cash, staff attest that they received the money. For MoMo, require checking the shop's receiving wallet/merchant statement. A customer screenshot, a promise to pay or an SMS on the customer's phone is not confirmation. Keep Reported payment separate from Confirmed payment, with an explicit confirmation action. Manual confirmation is still a staff attestation, not an API-verified bank result. Never collect wallet PINs, OTPs or card details.

Use unique command IDs for retries and a unique normalized MoMo reference within the relevant shop/provider/receiving account. Warn about similar cash entries but do not reject two equal cash amounts as duplicates: both could be real payments. A lost response must return the original receipt on exact replay. Concurrent desks must serialize financial mutations and recompute the balance on the server.

Do not discard a real payment because the quote changed while it was being recorded. Accept a valid authorized receipt, recalculate, and show any excess as customer credit. The receipt records money movement; it is not proof of agreement to an unapproved price.

Corrections have distinct meanings:

- **Reversal:** corrects a mistaken receipt where that money was not actually received. Link the original record and retain both, with reason and owner authorization.
- **Refund:** records money actually returned. A requested or approved refund does not reduce cash until it is recorded as paid out. Track the outstanding refund obligation separately.
- **Credit/discount:** reduces a bill. It does not claim that money was returned.
- **Release on credit:** allows physical handover with debt still owed. It does not mark the repair paid or waive the bill.

Limit reversals/refunds to the remaining eligible amount and prevent double correction. Refunds remain possible after collection without reopening or rewriting the repair history. Generate a server receipt/reference only after commit. Offer a printable customer receipt and a copy/manual delivery fallback; keep transaction references masked on shared copies. The technician's device label remains a separate document.

## What “money made” and “pending” should mean

Use explicit cards and drill-downs instead of one ambiguous earnings number:

| Card | Definition | Avoid this mistake |
| --- | --- | --- |
| Net receipts posted today | Confirmed receipt postings minus completed refunds and posted receipt corrections; show each component and Cash/MoMo breakdown | Presenting an old receipt correction as a new physical cash movement, or counting a quote as money |
| Final billed sales | Finalized charges less authorized bill credits, by bill date | Treating every deposit as completed sales |
| Unpaid billed balance | Amount still due on finalized bills, including devices released on credit | Dropping debt because the repair was collected |
| Expected from approved work | Approved but not yet finalized work, less allocated deposits | Presenting expected work as current debt or cash |
| Deposits held | Confirmed funds attached to work before final billing | Treating an unfinalized bill as zero and declaring every deposit refundable |
| Awaiting payment confirmation | Reported MoMo/manual observations not yet confirmed | Including them in money received |
| Customer credit / refunds due | Excess confirmed funds after final billing, with refund decisions/fulfilment visible | Using the word paid to hide money owed back |
| Ready awaiting pickup | Devices ready/unrepairable as applicable, still physically in shop | Assuming paid means collected |

For one repair, let `C` be finalized charges minus authorized bill credits, `P` confirmed receipts after receipt reversals, and `F` completed refunds. Then `net_funds = P - F`, `amount_due = max(C - net_funds, 0)`, and `customer_credit = max(net_funds - C, 0)`. Use these bill comparisons only once a bill exists. Before that, display Deposit held and Expected remainder against approved work; do not manufacture a final balance.

An explicit refund authorization can reserve some customer credit as Refund due; it remains visible until the refund is completed or lawfully adjusted under the agreed policy. For an unrepairable job with a disclosed final diagnosis bill of 150 and a 200 deposit, the excess is 50; returning 50 leaves net funds of 150. No charge or refund is inferred solely from the repair status.

If the 200 deposit was received yesterday and 450 today, today's cash is 450 while total job receipts are 650. Store both occurrence and server posting times. Show late-synced/backdated receipts and adjustments explicitly; closing a day must not silently rewrite its reconciled totals. Default reports should explain their date basis, currency and timezone. Branch dashboards aggregate the full authorized server ledger, with pagination for drill-downs; they must not sum the local active queue. Offline reports show their last-updated time and limited coverage.

Do not label cash or billed sales as profit. Add optional parts and direct labor cost entry later to show **estimated job margin**. Actual profit needs a wider expense/accounting policy; the device catalog does not supply verified repair prices or costs.

## Collection and unpaid-balance control

The handover checklist should establish the correct repair and recipient, final bill, current approval, confirmed payment or approved credit terms, device/accessories returned, and staff/time. Accept or withdraw any unresolved quote revision before handover; a final bill cannot charge unapproved scope. Record customer or authorized collector name minimally; a branch/reference printed on a phone is a lookup key, not proof of ownership. Do not print a device unlock credential or finance token on the technician label. Customer acknowledgement may be recorded without requiring signature hardware or a printer.

Default to full settlement before release. An owner can explicitly approve Release on credit, with reason, outstanding amount and due date. Front-desk staff cannot simulate approval by discounting the balance to zero. Unrepairable and free/warranty devices still need a handover record and an explicit final bill, even where the bill is zero.

The collection action must atomically check authorization, current repair/financial versions, eligible repair status, bill/approval requirements and the selected payment exception; then record handover, terminal status, audit/change feed and the existing unlock removal. Keep the established branch-before-repair lock order and consistently lock the financial account after them. Any customer notification is dispatched only after commit.

Apply the same guard to generic status commands and panel actions, not just the new UI. Technician status permissions must not authorize financial release. Preserve exact replay of a collection already accepted before the change; a not-yet-accepted old command is subject to current business rules and must retain an actionable failure rather than disappear from offline storage.

Maintain two queues with separate reminders. Pickup reminders stop after physical collection. Debt reminders can continue after authorized credit release, but stop when paid, disputed, suppressed or no longer permitted by the customer's contact preference. Start with staff-triggered reminders; add automatic schedules only after caps, quiet hours, dispute handling and stop conditions are proven.

## Offline behavior and compatibility

The original offline counter remains usable. Financial guarantees need narrower boundaries:

| Action | Recommended first-version behavior |
| --- | --- |
| Intake and ordinary repair status | Preserve current durable offline behavior, subject to guarded collection |
| Quote drafting | Save a scoped draft; publish/send and customer approval require online validation |
| Cash received while offline | Persist a provisional local record with stable operation ID; clearly show Not posted until the server accepts it |
| MoMo while offline | Persist an unconfirmed observation; capture/check the full reference and confirm online before it contributes to the authoritative balance |
| Refund, bill correction, final handover | Require current online authorization/state in version 1 |
| AI polish or SMS send | Online only; manual text/templates still available |

No provisional local note is a server receipt, a confirmed shared balance or permission to release a device. Minimize stored financial details and keep them scoped by staff/shop/branch. Do not persist finance portal tokens, full merchant references, unlock data or AI prompts in IndexedDB. Additive migrations must retain all existing drafts, queued commands and receipts; unavailable storage must leave a clear recovery path.

If money was physically received but a queued record is rejected after access revocation, preserve the pending evidence for authorized review rather than losing the fact. If connectivity is unavailable at pickup, document a paper/manual handover process and later owner reconciliation; the app must not promise fully verified offline finance. A later release can model Handed over offline / reconciliation pending explicitly. If a device physically left, a sync conflict must not pretend it is still in the shop.

Use an additive API contract for finance, rather than inserting new authority fields into frozen v1 intake/status payloads. Enable the feature in a pilot branch and enroll new repairs server-side; legacy queued intakes can still create an unpriced repair without fabricating consent or a zero bill. Existing open repairs require reviewed opening quotes/balances before enrollment. Never invent historical payments or mark all old jobs paid. Old clients must receive compatible, actionable collection errors and upgrade guidance; already accepted receipts retain their replay behavior.

## Customer messages and protected quote access

Keep the current public status link limited to status/history. Add a distinct purpose-scoped, repair-specific finance link for reviewing the current quote, responding to it and viewing permitted receipts/balances. Use high-entropy expiring/revocable capabilities stored as digests; treat URLs as credentials and exclude them from access logs, referrers, analytics and offline caches. Validate scope and revision server-side, use private/no-store responses, rate limits and an explicit CSRF/nonce-protected confirmation POST. A link preview or GET request must never accept a quote.

Bearer links can be forwarded or opened on shared phones. Make that tradeoff clear, allow revocation, and provide phone/in-person approval when the customer cannot use a device. Consider additional verification for high-value jobs after pilot evidence; mandatory OTP would exclude some customers whose only phone is at the shop. Do not claim a link click proves the account holder's legal identity.

Proposed customer message types are Quote ready, Quote revised, Payment receipt, Ready for pickup, Balance reminder and Collection confirmation. A safe default SMS is: "Your updated repair quote is ready. Review it here: [protected link]." Display the amount and old/new comparison in the protected page. Putting amounts directly in SMS can be an owner-approved option after the privacy tradeoff is accepted. Contact-shop instructions must work without pretending that the current SMS sender supports a two-way reply inbox.

Extend the durable outbox, rather than sending in controllers or from the AI response. Use business event keys such as repair + quote revision + message type, or payment receipt + message type. Freeze the staff-approved body, recipient and relevant facts/version. Recheck eligibility before send; suppress and request fresh review if a price, approval or recipient has changed. Do not silently substitute new facts into wording the staff already approved. Keep provider acceptance distinct from handset delivery, and retain the existing no-blind-resend rule for ambiguous outcomes.

The current status-SMS preference must not silently become permission for every new message category. Capture operational quote/payment contact preferences and check the existing repair's agreement before enabling new reminders. Do not turn this into marketing. Provide manual copy/print/in-person alternatives without claiming a copied message was sent or delivered.

## AI paraphrasing: optional assistance with fixed facts

Add an optional **Polish message** action with concise, friendly or formal tone. Staff see the original and suggestion, can edit, and must explicitly send. Templates and ordinary writing remain available if AI is disabled, slow, unavailable or refused. AI never chooses a price, confirms a payment, accepts a quote, releases a device or schedules its own messages.

Separate the message into a short editable customer-safe explanation and a deterministic facts block. The server renders amounts, currency, balance, quote revision, approved dates, repair reference and protected link from authoritative records. Do not ask the model to calculate or rewrite those fields. Where placeholders are necessary, validate their exact allowed set and multiplicity before server substitution; never send real bearer URLs to the model.

Send only the selected customer-facing explanation and requested tone/language. Do not send the full repair record, names/numbers, raw complaint/internal notes, unlock details, merchant references or customer history. Staff should not paste sensitive details into the AI input; screening reduces accidental disclosure but cannot guarantee its absence. Treat submitted text as untrusted data, with no tools or privileged actions available to the model.

Require a bounded structured response and reject unexpected fields, changed placeholders, excess length and incomplete/refused responses. Structured output does not establish factual accuracy; invented promises such as "your repair is finished" remain a reason for human review. OpenAI's own guidance notes that structured responses can contain mistakes. This supports the recommendation to keep facts outside generation and require staff approval. [OpenAI structured output guidance](https://developers.openai.com/api/docs/guides/structured-outputs)

Use a server-held key, authorized branch-scoped endpoint, short timeout, output limits, per-shop request/spend limits and a kill switch. Choose a configurable provider/model after evaluating representative messages; do not install an agent framework, vector database or automatic customer-data retrieval for this task. Record prompt/model version and safe usage metadata; protect the approved outbound message, and keep raw prompts out of general logs. If OpenAI is selected, configure storage deliberately and verify the account's applicable data controls: `store: false` is not a blanket zero-retention guarantee. [OpenAI data controls](https://developers.openai.com/api/docs/guides/your-data)

Show final rendered SMS encoding and estimated segment count before send. AI punctuation or another language can change encoding: typical single SMS limits differ between GSM-7 and UCS-2, so a character count alone is insufficient. Hubtel's actual segmentation/billing must be confirmed before showing an authoritative cost. [SMS encoding explanation](https://www.twilio.com/docs/glossary/what-sms-character-limit)

Start with English and templates; evaluate other languages with human reviewers before enabling them. Acceptance examples must cover hallucinated amounts/dates, changed meaning, unsafe promises, prompt injection, broken placeholders, timeout, refusal and Unicode cost changes. The fallback must always preserve the original text and repair workflow.

## Access, records and server design

| Actor | Proposed finance access |
| --- | --- |
| Owner | Shop-wide branch reports, policies, approvals, refunds/reversals, discounts, credit releases and audits |
| Front desk | Granted branch quote/payment/collection actions within owner-set limits; no independent refund/credit-release authority by default |
| Technician | Approved work scope and approval-hold indicator; no prices, ledger, customer contacts, sending or financial release by default |
| Platform administrator | No implicit tenant financial access |
| Customer finance link | Only its repair's allowed financial projection/actions; no branch search or staff/internal records |

Proposed record groups are a repair financial account with currency/version/enrollment; quote revisions and immutable decisions; finalized bill/adjustment records; append-only receipt/refund/reversal events and allocations; handover records; and protected message intents/approval metadata. These are domain boundaries, not a finalized migration list. Keep draft and confirmation workflows out of unrelated rendering components.

Apply shop-matching composite keys, branch authorization and forced RLS to every new tenant record, with server-derived authority. Audit policy changes, decisions, corrections and handovers without leaking secrets. Validate amounts and quantities, constrain currency, and use trusted server totals. Check time/version/actor constraints in shared actions rather than duplicating financial rules across counter, panels and customer endpoints.

Use consistent transaction locks and operation receipts for commands; keep provider/AI I/O outside transactions. The finance views require bounded server queries and appropriate shop/branch/date/outstanding indexes. Specify data retention, backup/key recovery and export rights before live use. Financial records need their own retention policy; do not copy the short unlock-secret deletion policy onto receipts.

## Choices and tradeoffs

| Choice | Advantage | Cost or limitation | Recommendation |
| --- | --- | --- | --- |
| Manual cash/MoMo recording | Fits the owner's request; no gateway integration; supports deposits and existing wallets | Relies on staff confirmation and reconciliation; cannot automatically prove settlement | First version |
| Online checkout | Provider confirmation and remote payment convenience | Merchant onboarding, fees, callback security, refunds, outages and settlement reconciliation | Later, after the ledger is proven |
| Immutable quote revisions | Clear disputes, old/new comparison and exact approval | More states than an editable Price field | Required |
| Separate protected finance link | Keeps status tracking private and simple; customer self-service | Another credential lifecycle; forwarding/shared-phone risk | Use with manual approval fallback |
| Mandatory customer account/OTP | Stronger identity checks in some cases | More friction and a broken-phone exclusion risk | Defer; consider risk-based verification |
| Online final handover | Current balance/authority, clearer concurrent-desk behavior | Needs connectivity or a manual exception process | First version, with the limitation explicit |
| Fully offline financial handover | Best continuity at the counter | Provisional custody/payment conflicts and complex reconciliation | Later only after a dedicated design |
| Fixed message templates | Predictable, cheap, fast and easy to review | Less flexible explanation | Default |
| Optional AI polish | More natural, consistent customer explanations | Cost, latency, privacy and invented-meaning risk | After safe messaging; never auto-send |

For a later gateway, use Hubtel when a shop's eligible payment account/support makes it a good operational fit; use Paystack when merchant eligibility and payment tooling fit better. Existing Hubtel SMS code does not establish a payment account or approval. Keep provider-specific verification outside the core ledger. Recheck fees, settlement, refund support and Ghana merchant eligibility at selection time; no provider or paid account is selected here.

Any future gateway must authenticate provider events according to its current documentation, verify transaction status and expected amount/currency/reference server-side, deduplicate callbacks and reconcile ambiguous results. A successful browser return is insufficient evidence. Hubtel documents this distinction explicitly; Paystack documents verification and webhook handling. [Hubtel checkout confirmation](https://code.hubtel.com/docs/guides/online-checkout), [Paystack verification](https://paystack.com/docs/payments/verify-payments/), [Paystack webhooks](https://paystack.com/docs/payments/webhooks/)

## Delivery sequence and acceptance gates

Treat the following as proposed Phase 18, with no tasks started by this planning session. Release complete vertical slices behind a branch feature flag; do not expose an unfinished Paid switch while the ledger is missing.

| Task | Deliverable | Minimum evidence before enabling |
| --- | --- | --- |
| F18-01 | Confirm policies; specify money/approval invariants, RLS, migrations and v1 compatibility | Owner-reviewed examples, threat/permission matrix, migration/rollback and old-command strategy |
| F18-02 | Quote drafting, immutable revisions, protected review/response, phone/in-person fallback, deterministic quote notifications | Old-price accept rejected; declined increase not billed; preview GET cannot accept; tenant/link/consent isolation |
| F18-03 | Cash/MoMo receipts, deposits, final bill/credits, controlled reversals/refunds, customer receipt | Duplicate/replay and concurrent-desk checks; unconfirmed MoMo excluded; refund/cancellation/overpayment math; lost-response recovery |
| F18-04 | Separate pickup/debt queues and atomic handover/credit-release policy | Every legacy/new collection route guarded; paid-but-uncollected and collected-but-unpaid represented; unlock removal preserved |
| F18-05 | Branch/shop finance reports, daily cash/MoMo reconciliation and aging | Whole-ledger totals including collected jobs; refunds, late sync, date basis and closed-day adjustments explainable |
| F18-06 | Optional AI composer, deterministic facts, budgets and manual fallback | Meaning-preservation evaluation, privacy checks, malformed/refused/slow response handling, no send without staff confirmation |
| F18-07 | Migration/upgrade, accessibility, recovery, deployment and real-shop pilot gate | Full relevant regression; 360px/keyboard/zoom checks; pending writes survive update; real receipt/printer/no-printer and SMS evidence; operator reconciliation sign-off |

F18-02 notifications must use only the message-specific access/preferences enabled for that pilot. F18-02 through F18-05 form the financial core and should be jointly complete before the full branch rollout; AI can remain disabled without blocking it. Do not estimate delivery dates from this planning-only review.

Important cross-cutting cases are two desks changing price/payment/collection at once; approval against a superseded revision; money received during a quote change; revoked grants with queued cash; an old offline `collected` command; a collected repair with debt; a paid repair still on the shelf; failed/ambiguous SMS; and a database rollback that must leave neither a receipt nor notification. Verify the rendered UI against the real ledger, not fixtures substituted into production.

Existing physical-device, live SMS, hosting/runtime roles, backup/restore, CI and policy/operator production gates remain independent requirements. A finance pilot adds evidence; it does not retrospectively certify the rest of Repair Smart.

## Useful additions after the core

Prioritize daily reconciliation and unexplained-variance review, aging filters for unpaid/unused pickup jobs, due dates, controlled discounts, downloadable statements/CSV, and light parts/direct-labor cost entry. Add warranty/re-repair links and a shop-maintained service price list when real usage supports them; catalog model specifications are not a price list.

Later candidates are verified online payments, carefully capped automated reminders, additional reviewed languages, customer account history and an explicit offline handover reconciliation flow. Keep inventory, payroll, general accounting, automatic credit decisions, AI-generated prices and autonomous debt collection outside this extension. Their cost and risk would distract from the requested quote-to-payment-to-pickup workflow.

## Review status and next step

This plan incorporates both owner answers and inspection of the current repository. The examples and formulas have a documentation check, not implementation verification. No application code, database, preview data, credentials, provider account or runtime has been changed. The next implementation task would be F18-01 after the owner chooses to proceed; all tasks above remain proposed.

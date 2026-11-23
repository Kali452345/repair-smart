# Future Optimization

These items are not part of the launch boundary. See [Launch boundaries](launch-boundaries.md) for the day-one scope and owner inputs.

## WhatsApp notifications

Add a WhatsApp Business integration after the SMS flow has been proven. Reuse the notification outbox and delivery history. Support shop-level sender setup, customer preferences, approved templates where needed, delivery receipts, and channel selection. Test fallback behavior so customers receive the intended message once. Consider a two-way inbox after outbound notifications work.

## Printed tracking slip and customer login

The owner's ADR-100 amendment implements staff device labels and a handwritten-reference fallback now. These labels open an authenticated technician workflow; they do not implement the customer claim journey below.

At intake, print a small job slip that a customer can take home when their phone is broken. Include the shop identity, repair reference, readable website address, and a QR code or short link. Include a repair-scoped, time-limited sign-in or claim code that can be typed on a borrowed phone or computer without access to the broken phone.

For simple status, the printed tracking link can open the guest timeline. If the customer chooses to sign in, exchange a one-time claim code for a scoped session or customer account. Keep a permanent password off the slip. Rate-limit attempts, make codes revocable and reissuable, and avoid putting device passcodes or unnecessary personal information on the slip. Test the no-phone journey on a shared computer, including logout and code expiry. Evaluate A4 and 80 mm receipt layouts when implementing printing.

## Operations after launch

Limited branch-scoped technician lookup/status access is implemented under ADR-100. Revisit technician assignment and specialist queues, public booking, signed job cards, quotations, payments, stock, and warranty as the counter workflow stabilizes. Customer account history, reporting, self-serve shop signup, plans, and billing can follow proven shop demand.

## Quotes, payments, collection and message assistance

The owner requested a detailed plan on 2026-11-21 and confirmed that collection covers both device pickup and unpaid balances, with manual cash and Mobile Money recording first. See [Quotes, payments, collection and customer messages](quotes-payments-and-collection-plan.md) and ADR-102 for the recommended scope, tradeoffs, offline limits, protected quote approval and optional AI paraphrasing.

This is a planning proposal, not an implemented feature or an amendment that makes finance a launch prerequisite. Proposed Phase 18 starts with policies, immutable quote approvals and an append-only money ledger, then guarded collection/reporting and optional AI. Existing launch and live-provider gates remain open.

# Device labels and technician access

Implemented under the owner's ADR-100 amendment. This is staff device handoff; customer claim slips/accounts, technician assignment and private technician notes remain deferred.

## Set up staff

An owner opens shop staff management, chooses **Invite staff**, selects **Technician** and grants the branches where that person works. Technicians need their own enabled account and branch grants. Owners can revoke access or change grants through the existing staff controls.

Technicians can look up repair references, see device/fault/condition/status/history, update status and explicitly reveal existing agreed device-access details. They cannot create intakes, search customers/read contacts, share guest tracking links, edit/remove unlock details or administer the shop. These rules are enforced on the server, not only by hidden buttons.

## Attach a device reference

1. Save/sync an intake, then open its repair detail.
2. In **Device handoff**, copy the server-issued `RS-…` reference or choose **Print device label**.
3. Choose 58 mm thermal (58 × 40 mm), 80 mm thermal (80 × 45 mm), 50 × 30 mm small label or A4 cut-and-tape. Match the printer paper, use 100% scale and disable browser headers/footers. Print through the native browser dialog.
4. Attach the label to the device. With no printer, write the reference **and branch** on tape or a tag. The typed reference works identically.

Labels include shop, branch, reference, device name, optional model code and received date (date omitted on the smallest label). They exclude customer contacts, complaint/condition, unlock credentials and guest tracking links. Content that will not fit a small label disables the print button with larger-paper guidance; A4 grows vertically for longer branches/codes. Copy has a manual selection fallback. Opening or dismissing the print dialog is not evidence of physical printing.

The reference is unique within a branch. It is not a public access token: staff still sign in and select an authorized shop/branch. A provisional `LOCAL-…` repair cannot receive a server label until sync succeeds. Reprinting uses the existing reference and does not create a new repair.

## At the repair bench

Sign in and open the counter. A technician starts at **Technician desk**, with assigned shops/branches only. Enter the tag's full reference or numeric portion and choose **Open repair**. A unique match opens the existing repair. Update status through the normal allowed transitions; collection also clears saved unlock details. Back returns to the technician desk; **Repair queue** opens the saved working set.

Online access is needed to retrieve fresh repair details and labels. A prepared counter can reopen offline into the same technician scope and show saved status summaries. Existing pending status writes keep the normal durable sync/version/authorization checks; reconnect before expecting current server details. The label/reference does not cache sensitive device access.

## Identify the actual device

On the intake Device step, search a marketing name or hardware code in **Find a phone or laptop**. Explicit Search/Enter queries the published catalog; results show model codes. The optional **Model code** field records the inspected variant separately from the marketing model name. Exact code queries or a single verified code prefill it; multiple-code families require an explicit choice. A family name alone does not establish a regional variant or parts compatibility.

Camon 17 is source-linked as **CG6 / CG6j**, including the official [Carlcare service list](https://service.carlcare.com/carlcare_h5/ke-repair-2025/build/). CJ6 is unverified and is not an invented alias. See the catalog source/curation notes for review dates and limitations. Free-text intake remains available; existing device snapshots are preserved.

## Verification and release

Migrations 000038/000039 add the technician role and nullable 64-character device code. Rollback refuses to remove the role while technician records remain. Old commands without a code retain their original normalized v1 envelope/digest; no IndexedDB version bump is required. Apply additive migrations before publishing the new bundle and use the existing user-approved counter update flow.

Automated checks cover role/branch denial, redacted projections, minimal private labels, optional code persistence/replay, owner-demotion prevention, slow-response search ordering, responsive layouts, print sizes, copy fallback and technician offline reopen. Browser/PDF evidence cannot prove the physical printer, label stock, touch keyboard, install behavior or shop training. Verify those with the selected pilot hardware. See the current browser report and production-readiness gates.

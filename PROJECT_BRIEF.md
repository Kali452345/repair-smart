# Repair Smart Project Brief

Repair Smart is a mobile-first repair tracker for electronics shops. Front-desk staff check in a device and update its status. Customers open a secure tracking link from any connected browser. Shop owners set their own name, logo, colors, branches, staff access, and customer-facing status labels.

This brief reflects the latest owner direction and takes precedence where it changes the November 8, 2026 Repair Smart specification. In particular, multiple shops, offline intake, low-bandwidth PWA behavior, and SMS are launch requirements.

## Launch workflow

1. The platform administrator provisions a shop and invites its owner. Each owner configures the shop's branding and branches and grants staff access.
2. An authorized front-desk user finds or adds a customer, records the device and fault, and saves a repair. Staff can also record supported status changes on jobs available on their device.
3. Online saves reach the server immediately. Offline saves persist on the staff device and show as pending until the server confirms them. A public tracking link and SMS are available after the server accepts the intake.
4. Customers see the current public status and timeline on a branded tracking page. The first SMS includes the link. A second message on Ready for Collection is the recommended launch default. Staff can share the tracking link through the counter screen.
5. Shop owners can view their own branches. Branch staff can see the branches they are authorized to use. Other shops have separate records, branding, settings, and staff access.
6. A technician signs in, selects an assigned branch and types the repair reference from a printed device label or handwritten tag. They see repair work and update status, without customer contacts, intake or shop administration. The label contains shop/branch, reference, device/model code and received date; it carries no unlock details or customer tracking link.

## Pilot recommendation

Pilot at one real branch of ProFix Tech, with front-desk staff updating jobs and the owner managing settings. Validate a second shop and branch in staging before launch. The owner's subsequent request authorizes an optional limited technician login and device handoff labels; validate the actual staff and printer setup during the pilot. See [ADR-100](docs/decisions.md#adr-100---technician-handoff-labels-focused-branch-access-and-model-code-intake).

## Release boundaries

- Launch data includes customer contact details needed for intake and SMS, device description, complaint, job status, branch, timestamps, and the audit trail. The owner's 2026-11-16 request adds optional repair-specific PIN/pattern/password capture with customer agreement, encrypted server storage and limited retention; credentials stay out of offline drafts/commands and public tracking. This narrowly supersedes the original passcode exclusion; see [ADR-098](docs/decisions.md#adr-098---guided-intake-separate-repair-visits-and-optional-staff-unlock-details). ADR-104 adds device make/model to customer tracking and uses a separate protected quote link for prices and payments.
- Use an installable PWA for the counter. Target 360 px layouts, cached assets, kilobyte-scale warm actions, and user-approved updates.
- The installed app includes same-origin sign-in, account and management navigation (ADR-101); offline caching remains limited to the counter. Counter sign-in returns directly to the workspace. Mobile controls, safe areas, landscape and magnification remain part of acceptance.
- Staff can find Install app in the home, sign-in and counter headers, with shared native/device-specific guidance (ADR-103). Installed standalone views hide the action. Customer status tracking remains a separate browser-link journey.
- Device intake searches names and manufacturer model codes. Save a specific code only when verified or explicitly entered; retain free-text intake and existing device snapshots. Device labels support 58/80 mm thermal paper, 50 × 30 mm labels and A4 cut-and-tape. A handwritten reference plus branch works without a printer and still requires staff sign-in.
- WhatsApp and printed customer tracking access are recorded in [Future Optimization](docs/future-optimization.md). The owner-requested finance preview supports customer quote approval, manual cash/Mobile Money and branch totals under ADR-104. Final billing, collection controls, inventory, public booking, detailed technician workflows and SaaS billing follow the core release.
- SMS provider, initial production hosting, and pilot participants are open decisions. The [test plan](docs/testing.md) defines launch checks. The reconciled day-one boundary and owner-input list are in [Launch boundaries](docs/launch-boundaries.md).

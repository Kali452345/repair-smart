# Repair Smart Project Brief

Repair Smart is a mobile-first repair tracker for electronics shops. Front-desk staff check in a device and update its status. Customers open a secure tracking link from any connected browser. Shop owners set their own name, logo, colors, branches, staff access, and customer-facing status labels.

This brief reflects the latest owner direction and takes precedence where it changes the November 8, 2026 Repair Smart specification. In particular, multiple shops, offline intake, low-bandwidth PWA behavior, and SMS are launch requirements.

## Launch workflow

1. The platform administrator provisions a shop and invites its owner. Each owner configures the shop's branding and branches and grants staff access.
2. An authorized front-desk user finds or adds a customer, records the device and fault, and saves a repair. Staff can also record supported status changes on jobs available on their device.
3. Online saves reach the server immediately. Offline saves persist on the staff device and show as pending until the server confirms them. A public tracking link and SMS are available after the server accepts the intake.
4. Customers see the current public status and timeline on a branded tracking page. The first SMS includes the link. A second message on Ready for Collection is the recommended launch default. Staff can share the tracking link through the counter screen.
5. Shop owners can view their own branches. Branch staff can see the branches they are authorized to use. Other shops have separate records, branding, settings, and staff access.

## Pilot recommendation

Pilot at one real branch of ProFix Tech, with front-desk staff updating jobs and the owner managing settings. Validate a second shop and branch in staging before launch. Give a technician a limited login during the pilot if the counter becomes a status-update bottleneck. See [pilot tradeoffs](docs/decisions.md#adr-005-pilot).

## Release boundaries

- Launch data includes customer contact details needed for intake and SMS, device description, complaint, job status, branch, timestamps, and the audit trail. Store lock status if useful and exclude device passcodes from intake.
- Use an installable PWA for the counter. Target 360 px layouts, cached assets, kilobyte-scale warm actions, and user-approved updates.
- WhatsApp and printed customer tracking access are recorded in [Future Optimization](docs/future-optimization.md). Quotes, payments, inventory, public booking, detailed technician workflows, and SaaS billing follow the core release.
- SMS provider, initial production hosting, and pilot participants are open decisions. The [test plan](docs/testing.md) defines launch checks. The reconciled day-one boundary and owner-input list are in [Launch boundaries](docs/launch-boundaries.md).

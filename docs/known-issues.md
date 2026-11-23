# Known Issues

Track unresolved bugs, limitations, and risky areas here.

## Open

- Production readiness and unfinished-feature gaps are listed in [Product improvement audit](product-improvement-audit.md). See also [Production readiness](production-readiness.md): real SMS/mail, staging/restore, independent alert delivery, physical install, and CI evidence remain open; local regression does not close these gates.

## Resolved

- 2026-11-14: installation card intercepted mobile Sync now / Discard clicks. Moved into normal flow; full browser regression passed. See logs/errors.md.

- 2026-11-16: ordinary home/login/intake overflow and non-restoring intake drafts were corrected with the five-step flow, scoped draft restore and zoom fallback. See the guided workflow report and logs/errors.md.
- 2026-11-16: WebKit could replace staff sign-in with an anonymous cookie from manifest discovery. The public PWA routes are now stateless; server cookie/method checks and five WebKit workflow/recovery cases pass, including three connected reloads before pattern save. See ADR-099.

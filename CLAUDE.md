# CLAUDE.md - Repair Smart

You are working on Repair Smart.

## Start Here

Before changing code:

1. Read `AGENTS.md`.
2. Read `PROJECT_BRIEF.md`.
3. Read `logs/handoff.md`.
4. Read the latest entries in `logs/progress.md`.
5. Inspect the current implementation and Git status.

Do not rely on chat history for project state. The repository is the source of truth.

## Project Profile

- Type: Web application
- Stack: PHP / Laravel, PostgreSQL, Blade / Tailwind CSS, TypeScript / Vite PWA, Filament

## Planned Features

- Multi-shop onboarding and branding
- Branch-scoped staff access
- Offline intake and status changes
- Guest live tracking
- Day-one SMS
- User-controlled PWA updates


## Core Behavior

- Keep changes small and grounded in the existing code.
- Verify current documentation for version-sensitive APIs, packages, platforms, or providers.
- Do not default to the most common solution. Check the project constraints in `AGENTS.md` and pick the best fit; when real alternatives exist, state briefly when each applies and recommend one.
- Do not introduce mock data into real user-facing flows unless it is explicitly isolated as a demo or test fixture.
- Do not delete docs, logs, decisions, failed attempts, or handoff notes.
- Update project memory files after meaningful work.
- Treat PROJECT_BRIEF.md as the launch baseline
- Derive tenant and branch access on the server
- Keep counter screens usable offline
- Preserve pending writes across reloads and upgrades
- Record scope changes in docs/decisions.md

## Verification

- Run `npm run build` after TypeScript, routing, server, API, or bundling changes.
- Run `npm test` or the nearest available test command after logic changes.
- Run `npm run lint` when available after UI, API, or shared-library changes.
- Verify changed user flows in a browser at desktop and mobile widths.
- For data changes, verify the rendered UI uses the intended backend/source of truth.

## Known Commands

- `Planned after framework setup: composer install`
- `npm ci`
- `npm run dev`
- `npm run build`
- `php artisan test`

## Required Closeout

After meaningful work, update:

- `logs/progress.md`
- `logs/handoff.md`
- `logs/errors.md` if a significant problem was encountered
- `docs/decisions.md` if architecture, dependency, security, or data-flow decisions changed

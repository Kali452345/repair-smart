# Decisions

Record important architecture, dependency, data-flow, platform, and security decisions here.

## ADR-001 - Project memory files

### Decision

Use `AGENTS.md`, `CLAUDE.md`, `PROJECT_BRIEF.md`, `docs/`, and `logs/` as persistent project memory.

### Context

AI assistants and chat sessions may change over time. The repository needs enough context for a new session to continue safely.

### Alternatives considered

- Keep context only in chat.
- Keep a single short README.

### Why this was selected

Repository-local memory is inspectable, versionable, and available to every assistant and developer.

### Revisit when

Revisit if the project adopts a different documented knowledge-management workflow.

## ADR-002 PostgreSQL for multiple shops

MySQL remains workable and was the original specification's choice for familiar hosting. PostgreSQL is the recommended launch baseline now that separate shops must share one deployment. Its row-level security gives the database a way to reject cross-shop queries when an application filter is missed. This requires explicit policies, safe tenant context, and tests with the restricted runtime role. Laravel still controls branch and role permissions. Revisit only if a real hosting or operational constraint outweighs that isolation layer.

## ADR-003 Laravel with separate counter and admin surfaces

Laravel is the PHP framework. Its routing, sessions, validation, authorization, migrations, and queues fit a repair workflow with shared rules. Blade is Laravel's HTML template engine. Use it with Tailwind CSS for lightweight public pages. Filament is a Laravel admin toolkit with tables and forms. It accelerates settings screens and relies on server round trips for interactive actions. Keep the offline counter on a small TypeScript PWA shell with IndexedDB and JSON endpoints. A larger client framework can be reconsidered if the counter UI becomes complex enough to justify it.

## ADR-004 Day-one SMS and tracking

Use a public tracking token for a restricted timeline and SMS on confirmed intake. Send a second SMS on Ready for Collection by default, subject to shop configuration and customer preference. Use a provider adapter and a durable outbox so SMS failure has its own recovery path. The provider and sender setup are pending. See [Future Optimization](future-optimization.md) for WhatsApp and printed tracking access.

## ADR-005 Pilot

| Approach | Advantage | Tradeoff |
|---|---|---|
| One live branch with front desk and owner | Small training and support load. Easy to observe intake and sync during real shifts. | Front desk relays technician updates. Cross-branch coordination needs a separate staged test. |
| One live branch with a limited technician login | Technicians update jobs closer to the bench and front desk does less re-entry. | Adds another role, device, and offline conflict path to validate. |
| Multiple live branches at launch | Tests cross-branch reporting and varying network conditions sooner. | More staff training and support while the basic workflow is still being proven. |

Recommend one live branch with front desk and owner. Validate two branches and two shops in staging. Introduce one limited technician login if delayed handoffs affect tracking. Provision new shops through a platform administrator for the pilot and let the owner configure branding. Decide on self-service shop signup after pilot feedback.

## ADR-006 Detailed implementation baseline

Use the [technical design](technical-design.md) for launch contracts and the [phased implementation plan](phased-implementation-plan.md) for task order and checks. The design specifies pilot defaults for the 24-hour offline lease, bounded branch working set, 200 KB core asset and 10 KB typical action budgets, and user-approved release activation. These values require measured verification. Hubtel is the first SMS candidate and remains conditional on an approved sender and a real test send. Hosting selection and production credentials are launch inputs.

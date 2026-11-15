# 05 — System Architecture

## Architectural style
Use a conventional Laravel monolith with server-rendered Blade views. Avoid microservices and unnecessary abstraction for the initial product.

## Request flow
Browser (Blade + jQuery) → Route → Middleware/Auth → Form Request validation → Controller → Application Service/Action → Eloquent/DB transaction → Response/View/JSON.

## Suggested responsibilities
- Routes: URL and middleware declarations only.
- Controllers: HTTP orchestration; keep thin.
- Form Requests: input validation and authorization where appropriate.
- Policies/Gates: resource authorization.
- Models: relationships, casts, narrowly scoped domain behavior.
- Services/Actions: multi-step business operations and transaction boundaries.
- Queries: reusable complex read queries when controller queries become unwieldy.
- Blade components: reusable UI presentation.
- JavaScript modules: page-specific interaction and shared widgets.

## Suggested folder layout
app/
  Actions/
  Enums/
  Http/Controllers/
  Http/Requests/
  Models/
  Policies/
  Queries/
  Services/
resources/
  views/
    components/
    layouts/
    reservations/
    services/
    meals/
    billing/
    operations/
  js/
    components/
    pages/
  css/
docs/
database/
  migrations/
  seeders/
  factories/

Adapt to the existing repository rather than moving files solely to match this proposal.

## Transaction boundaries
Use `DB::transaction()` for:
- reservation allocation and room availability validation;
- check-in/check-out state changes with related records;
- service issue/sale and stock decrement;
- meal usage and related billable charge creation;
- invoice generation from multiple source transactions;
- payment recording and invoice balance/status update (or derive status safely).

Use row locks where concurrency could create overselling or double booking. Handle deadlocks with bounded retries where appropriate.

## Read/write separation
Use eager loading to avoid N+1 queries. Use pagination and server-side filtering for operational lists. Calculate financial totals from persisted records, not browser state.

## Integrations
No external integrations are assumed in v1. Add only after a requirement, credentials, failure strategy, and security review are documented.

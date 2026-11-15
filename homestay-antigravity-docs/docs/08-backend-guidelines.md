# 08 — Backend Guidelines (Laravel)

## General
- Follow the Laravel version and conventions already installed in the repository.
- Inspect `composer.json`, routes, providers, middleware, and existing patterns before editing.
- Use RESTful routes and resource controllers where suitable.
- Use Form Requests for non-trivial validation.
- Use Policies/Gates for authorization.
- Keep controllers thin and business logic in Actions/Services.
- Use Eloquent relationships and eager loading.
- Avoid raw SQL unless it is justified and parameterized.

## Validation and errors
- Validate all input server-side.
- Use explicit allowlists for sortable/filterable columns.
- Return consistent validation and error responses for HTML and AJAX.
- Do not expose stack traces or sensitive internals in production.

## Money and calculations
- Store IDR amounts as integers (rupiah).
- Never use floating-point arithmetic for money.
- Recalculate totals on the server.
- Use immutable line-item snapshots for historical records.
- Centralize rounding/discount/tax rules if such features are approved.

## Transactions and concurrency
- Wrap related writes in database transactions.
- Use locks and unique constraints to defend against concurrent booking, stock depletion, duplicate invoice items, and duplicate payments.
- Make retry-sensitive operations idempotent where practical.
- Do not trust a prior availability result from the browser; revalidate at commit time.

## Statuses
Use backed enums or constants consistent with the Laravel/PHP version. Document allowed state transitions and reject invalid transitions.

## Files
Validate file type, size, and storage location. Store paths, not binary file contents, in normal transaction tables. Do not expose private attachments through public URLs without authorization.

## Roles and permissions
- Use `spatie/laravel-permission` as the authorization package.
- Follow the installed package version's official configuration, model trait, middleware, cache-reset, and seeding conventions.
- Use granular permission names consistently; document the permission matrix.
- Use Laravel Policies/Gates and package permission checks appropriately.
- Do not scatter role-name comparisons through controllers or services.

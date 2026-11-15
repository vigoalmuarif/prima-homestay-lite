---
trigger: glob
globs: "app/**/*.php, routes/**/*.php, database/**/*.php"
description: Laravel backend, database, validation, authorization, and transaction conventions.
---
- Follow installed Laravel/PHP versions and existing repository conventions.
- Keep controllers thin; use Form Requests, Policies, and focused Actions/Services.
- Validate all inputs server-side; authorize every sensitive operation.
- Use database transactions for multi-record business operations.
- Revalidate room availability and stock inside the write transaction.
- Use integer rupiah amounts; never float for money.
- Preserve immutable transaction snapshots.
- Add indexes, foreign keys, and uniqueness constraints where appropriate.
- Do not hard-delete posted financial or stock transactions; use void/reversal flows.
- Add feature tests for validation, authorization, concurrency-sensitive logic, and rollback behavior.

- Use `spatie/laravel-permission` for RBAC; do not create a competing role/permission implementation.

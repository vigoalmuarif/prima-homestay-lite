---
trigger: glob
globs: "database/**/*.php, app/Models/**/*.php"
description: Database schema, Eloquent model, migration, and data-integrity conventions.
---
- Migrations are the source-controlled schema history.
- Inspect existing schema before creating or altering tables.
- Use explicit foreign keys and indexes for relationships and common filters.
- Use unique constraints for business identifiers such as room numbers and document numbers.
- Do not use floating-point columns for currency.
- Define delete behavior intentionally; preserve financial and stock history.
- Avoid duplicate sources of truth for balances and totals. Derive or maintain them transaction-safely.
- Do not finalize meal entitlement uniqueness until entitlement granularity is decided.
- Room types must store maximum occupants; reservation room allocations snapshot the capacity and store actual guest count.

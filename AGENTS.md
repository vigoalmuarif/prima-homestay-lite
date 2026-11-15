# Homestay Management — Agent Instructions

## Project identity
Build a single-property homestay management application using Laravel, Blade, TailAdmin, jQuery, and a relational database. The application manages rooms, reservations, guests, services, meal allowances, operational cash transactions, billing, payments, and reports.

## Source of truth
Before implementing anything, read:
1. `docs/00-project-overview.md`
2. The relevant requirements in `docs/`
3. `docs/03-business-rules.md`
4. The relevant `.agents/rules/*.md`

If documentation conflicts with existing code, inspect the code and report the conflict. Do not silently rewrite established behavior. If documentation conflicts with itself, stop and ask for a decision or record an ADR proposal.

## Mandatory working behavior
- Start non-trivial work in planning mode. Inspect the repository and dependencies before proposing edits.
- State assumptions, affected files, data changes, risks, and acceptance criteria before implementation.
- Implement only the approved scope. Do not add unrelated features or dependencies.
- Prefer small, reviewable changes. Preserve existing naming and conventions unless there is an approved reason to change them.
- Never fabricate TailAdmin component APIs. Inspect the installed TailAdmin version, its documentation, and existing project components first.
- Do not replace project dependencies, configuration, or build tooling without approval.
- Do not run destructive commands, reset databases, delete user data, or modify production resources without explicit approval.
- Never put credentials, tokens, private customer data, or production secrets in source control or documentation.
- After implementation, run relevant tests, format/lint checks, and report exact results. Do not claim tests passed unless they were run successfully.
- Update documentation and tests when behavior or schema changes.
- If requirements are ambiguous or materially affect schema/accounting behavior, ask one focused clarification instead of guessing.

## Architecture constraints
- Use Laravel conventions and server-rendered Blade pages.
- Use jQuery for frontend interaction. Do not introduce Vue, React, Alpine, or another interaction framework unless explicitly approved.
- Prefer TailAdmin's installed UI components and design tokens. Build reusable project components only when a required component is unavailable.
- MANDATORY SELECT COMPONENT: Always use the official Select component (`<x-ui.select>` and its subcomponents) for select fields. Never build or design custom ad-hoc `<select>` styling. (Select2 remains used strictly for guest selection per guidelines). This rule is mandatory across all modules now and in the future.
- Use Select2 for guest selection, regardless of the number of guests.
- Follow `docs/07-frontend-guidelines.md` for all other select/combobox decisions.
- Keep business logic out of controllers and Blade templates. Use Form Requests for validation and focused service/action classes for multi-step business operations.
- Use database transactions for operations that write multiple related records.
- Enforce authorization on the server, not only by hiding UI controls.
- Store money in integer smallest currency units (IDR rupiah as integer; do not use floating point for money).
- Preserve transaction snapshots (description, quantity, unit price, discounts, totals) so historical transactions do not change when master data changes.

## Database and integrity
- Use migrations for schema changes; never edit a live database manually as a substitute for migrations.
- Add appropriate foreign keys, indexes, unique constraints, and check constraints where supported.
- Prevent overlapping room bookings with server-side transactional availability checks. A UI check alone is insufficient.
- Use explicit statuses and documented state transitions.
- Prefer reversal/void records over hard deletion for posted financial and stock transactions.
- Avoid polymorphic relationships for core financial references unless there is a documented reason.

## Definition of done
A feature is complete only when:
1. Requirements and acceptance criteria are met.
2. Validation, authorization, and failure paths are implemented.
3. Database writes are transaction-safe where needed.
4. Relevant automated tests pass.
5. UI states include loading, empty, validation-error, success, and failure feedback as appropriate.
6. Documentation is updated.
7. The final response lists changed files, migration commands, tests executed, results, and unresolved issues.

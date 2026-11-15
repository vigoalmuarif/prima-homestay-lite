# 11 — Development Roadmap

Build vertical slices. Do not scaffold every screen before agreeing on data and workflows.

## Phase 0 — Discovery and foundation
- Inspect Laravel, PHP, database, TailAdmin version and license/package source.
- Confirm deployment target and authentication/roles.
- Confirm business decisions listed in `12-open-decisions.md`.
- Establish Git, environment example, formatting, test baseline, and TailAdmin layout.

Exit: repository setup is reproducible; project conventions documented.

## Phase 1 — Master data
- Room types, rooms, guests, service categories/services, operational categories, payment methods.
- Search, pagination, validation, authorization.

Exit: master data can be managed and referenced safely.

## Phase 2 — Reservations
- Reservation creation and room allocation.
- Availability validation and concurrency protection.
- Confirmation, check-in, check-out, cancellation.
- Rate and allowance snapshots.

Exit: complete reservation lifecycle works and has tests.

## Phase 3 — Services and stock
- Service transactions and line items.
- Optional stock tracking and stock movements.
- Link chargeable usage to reservation.

Exit: stock and transaction records remain consistent.

## Phase 4 — Meals
- Entitlement generation/query by date.
- Meal usage recording.
- Daily allowance and over-limit rules.
- Guest/date filters.

Exit: meal rules are approved and tested.

## Phase 5 — Billing and payments
- Invoice generation, invoice items, deposits, partial/full payments.
- Duplicate source prevention, void/reversal.
- Print invoice/receipt.

Exit: end-to-end settlement is auditable.

## Phase 6 — General operations
- Income/expense CRUD, categories, attachments, audit trail.

Exit: operational cash movements are reportable and separate from guest payments.

## Phase 7 — Dashboard and reports
- Operational KPIs and date filters.
- Occupancy, reservations, services, meals, invoices, payments, operations.
- Export.

Exit: totals reconcile to source transactions.

## Phase 8 — Hardening and deployment
- Authorization review, security checks, performance, backups, restore test, UAT, deployment checklist.

Exit: release sign-off.

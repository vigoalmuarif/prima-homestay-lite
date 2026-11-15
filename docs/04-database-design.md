# 04 — Database Design (Initial Proposal)

This is a logical starting point, not a final migration specification. Confirm TBD business rules before locking schema.

## Master
- `room_types`: name, description, base_price, meal_allowance, max_occupants, is_active.
- `rooms`: room_type_id, room_number, floor, operational_status, notes.
- `guests`: name, phone, email, identity_type, identity_number, address, notes.
- `service_categories`: name, description, is_active.
- `services`: category_id, name, item_type (product/service), price, cost_price nullable, manage_stock, is_active.
- `operational_categories`: name, transaction_type (income/expense/both), is_active.
- `payment_methods`: name, is_active.

## Reservations
- `reservations`: reservation_number, primary_guest_id, check_in_date (DATETIME waktu check-in paling awal), check_out_date (DATETIME waktu check-out paling akhir), status, notes, created_by, checked_in_at, checked_out_at, cancelled_at, cancellation_reason.
- `reservation_rooms`: reservation_id, room_id, check_in_date (DATETIME), check_out_date (DATETIME), room_type_id snapshot, room_price snapshot, meal_allowance_per_person snapshot, guest_count, max_occupants_snapshot, early_checkin_surcharge, notes. (ADR 0003: dates per room).
- Optional `reservation_guests`: reservation_room_id/reservation_id, guest_id, is_primary, if multiple named occupants are required.

## Optional vehicle rental
- `reservation_vehicle_rentals`: reservation_id, provider_name nullable, vehicle_description, rental_start_at, rental_end_at, agreed_price, notes, status, created_by.
- This table represents an optional rental arrangement attached to a reservation. Do not build a vehicle fleet/availability subsystem unless separately approved.
- Link its charge to an invoice as an invoice item (`source_type = 'vehicle_rental'`) with a unique source constraint to prevent duplicate billing (ADR 0004).

## Service transactions and inventory
- `service_transactions`: reservation_id nullable only for non-guest/internal sales if approved, transaction_number, service_date, status, created_by.
- `service_transaction_items`: service_transaction_id, service_id, description_snapshot, quantity, unit_price, line_total.
- `stock_movements`: service_id, movement_type, quantity, reference_type/reference_id or explicit source FK, movement_date, reason, created_by. Prefer explicit source references for core transaction types where practical.

## Meals
- `meal_allowances`: reservation_room_id or reservation_id, guest_id nullable pending entitlement-per-person decision, allowance_date, allowance_amount, policy snapshot/status.
- `meal_transactions`: reservation_id, guest_id, meal_date, status, created_by.
- `meal_transaction_items`: meal_transaction_id, description, quantity, unit_price, line_total.
- Add a uniqueness rule for entitlement identity/date after deciding whether allowance is per room, reservation, or guest.

## General operations
- `operational_transactions`: transaction_number, category_id, transaction_type, transaction_date, amount, description, attachment_path nullable, status, created_by, voided_at, void_reason.

## Billing
- `invoices`: invoice_number, reservation_id, invoice_date, due_date nullable, status, subtotal, discount_total, grand_total, notes, created_by.
- `invoice_items`: invoice_id, source_type, source_id, description_snapshot, quantity, unit_price, discount_amount, line_total.
- `payments`: payment_number, invoice_id, payment_method_id, paid_at, amount, reference_number nullable, notes, status, received_by.
- Consider a unique source constraint or source-link table to prevent duplicate billing of a source item. Do not rely only on polymorphic columns without integrity strategy.

## Authorization
- Install/configure `spatie/laravel-permission` and use its standard roles, permissions, and model pivot tables unless the installed package version requires a documented adaptation.
- Seed initial roles and granular permissions using idempotent seeders.
- Do not create parallel custom role/permission tables that duplicate the package.

## General database rules
- Use `id` primary keys consistently; use decimal-free integer rupiah amounts (`BIGINT` where appropriate).
- Use `DECIMAL` only for quantities that genuinely require fractional units; define precision.
- Use foreign keys and indexes for common filters and joins.
- Add unique indexes for room number and document numbers.
- Use `created_at`/`updated_at`; use `deleted_at` only for master records where soft deletion is safe.
- Avoid soft-deleting posted financial records as a substitute for void/reversal.
- Store timestamps consistently and configure application timezone explicitly (Asia/Jakarta if confirmed).
- Define retention, attachment storage, and backup policy before production.

## Required ERD follow-up
Create an ERD after decisions are confirmed for: multiple rooms per reservation, guest occupancy, meal entitlement granularity, invoice generation timing, deposit handling, vehicle rental charge linkage, early check-in rate basis, and service transactions outside a reservation.

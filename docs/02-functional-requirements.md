# 02 — Functional Requirements

Priority: P0 = release-critical; P1 = important; P2 = later enhancement.

## Dashboard
- FR-DASH-01 (P0): Show today's arrivals and departures.
- FR-DASH-02 (P0): Show room counts by availability/occupancy/maintenance.
- FR-DASH-03 (P1): Show revenue, operational expenses, and unpaid/partial invoices for a selected period.
- FR-DASH-04 (P1): Show recent reservations and transactions.

## Master data
- FR-MST-01 (P0): CRUD room types with name, description, base rate, meal allowance, maximum occupants per room, active status.
- FR-MST-02 (P0): CRUD rooms linked to a room type; room number must be unique.
- FR-MST-03 (P0): CRUD guests with searchable identity/contact fields.
- FR-MST-04 (P0): CRUD service categories and services.
- FR-MST-05 (P1): CRUD operational categories and payment methods.
- FR-MST-06 (P1): Manage users, roles, and permissions using `spatie/laravel-permission`.

## Reservations
- FR-RES-01 (P0): Create reservation for a guest and one or more rooms.
- FR-RES-02 (P0): Select check-in and check-out dates and validate date order.
- FR-RES-02A (P0): Capture number of guests/occupants for each allocated room and reject a booking that exceeds the room type's configured maximum occupancy, unless an authorized override policy is explicitly approved.
- FR-RES-02B (P1): Support an optional vehicle rental section on the reservation form; when used, capture rental details and charge/booking information.
- FR-RES-03 (P0): Reject overlapping active allocations for the same room.
- FR-RES-04 (P0): Snapshot room rate and meal allowance at booking/confirmation according to approved policy.
- FR-RES-05 (P0): Support reservation statuses and controlled state transitions.
- FR-RES-06 (P0): Check-in and check-out actions record timestamps and responsible user.
- FR-RES-06A (P0): If actual check-in occurs before 08:00 local property time, add an early check-in charge equal to 50% of the applicable room rate, with the charge recorded as a separate invoice item. At or after 08:00, this rule does not apply.
- FR-RES-07 (P1): Record deposit and show its relationship to invoice/payment.
- FR-RES-08 (P1): Cancel reservation with reason and audit trail.

## Services and stock
- FR-SVC-01 (P0): Create product/service with `manage_stock` setting.
- FR-SVC-02 (P0): Record service transaction items with quantity and unit-price snapshot.
- FR-SVC-03 (P0): For stock-managed items, validate available stock and write stock movement atomically.
- FR-SVC-04 (P1): Support stock adjustment with reason and user audit.
- FR-SVC-05 (P0): Link guest service usage to reservation and billing source.

## Meals
- FR-MEA-01 (P0): List meal-eligible guests for a selected date.
- FR-MEA-02 (P0): Filter by date, guest, room, and room type.
- FR-MEA-03 (P0): Display daily allowance and usage/remaining values.
- FR-MEA-04 (P0): Record consumption against the correct guest/reservation/date.
- FR-MEA-05 (P0): Apply approved over-limit behavior.
- FR-MEA-06 (P1): Show meal history per reservation/guest.

## General operations
- FR-OPS-01 (P0): Record income or expense with date, category, amount, description, and creator.
- FR-OPS-02 (P1): Attach proof/receipt.
- FR-OPS-03 (P0): Filter and report by period, category, and transaction type.
- FR-OPS-04 (P0): Preserve audit history; posted records are voided/reversed rather than silently deleted.

## Billing and payments
- FR-BIL-01 (P0): Generate invoice from eligible reservation charges.
- FR-BIL-02 (P0): Invoice items preserve description, quantity, unit price, discount, and line total snapshots.
- FR-BIL-03 (P0): Record one or multiple payments against an invoice.
- FR-BIL-04 (P0): Calculate paid amount and outstanding balance from valid payments.
- FR-BIL-05 (P0): Support unpaid, partial, paid, and void status.
- FR-BIL-06 (P1): Print/download invoice and payment receipt.
- FR-BIL-07 (P0): Prevent duplicate charge generation for the same source transaction.

## Reports
- FR-RPT-01 (P0): Reservation and occupancy report by date range.
- FR-RPT-02 (P0): Invoice/payment/outstanding report.
- FR-RPT-03 (P0): Revenue and operational income/expense report with clearly defined totals.
- FR-RPT-04 (P1): Meal and service usage report.
- FR-RPT-05 (P1): Export filtered results to Excel/PDF.

## Acceptance criteria
Every feature must have: valid/invalid input cases, authorization cases, empty/loading/error states, persistence verification, and regression tests for affected workflows.

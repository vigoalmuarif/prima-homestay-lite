# 01 — Product Requirements Document (PRD)

## 1. Problem statement
Homestay operations are often recorded across separate notes or spreadsheets. This makes it difficult to know room availability, guest entitlements, extra service charges, outstanding bills, and daily cash movements in one place.

## 2. Product vision
Provide one dependable operational workspace for front desk, service staff, and management, with traceable transactions from reservation through final settlement.

## 3. Objectives and success measures
- Staff can create and manage reservations without room-date conflicts.
- Every guest charge can be traced to its source.
- Meal entitlement and consumption can be reviewed by date and guest.
- Stock-managed services produce traceable stock movements.
- Outstanding invoice balances reconcile with recorded payments.
- Management can filter reports by date range and export them.

Quantitative targets (e.g. response time, adoption, error rate) are TBD.

## 4. Personas
### Owner/Manager
Needs occupancy, revenue, expenses, outstanding balances, and operational summaries.

### Front Desk
Needs guest records, room availability, reservations, check-in/out, and invoice visibility.

### Service/Mess Staff
Needs a dated list of eligible guests, meal entitlement, consumption entry, and service order entry.

### Cashier/Finance
Needs invoices, partial/full payments, operational income/expenses, and cash reports.

## 5. Scope by module
### Dashboard
Today's arrivals/departures, occupancy, available/occupied/maintenance rooms, revenue, expenses, outstanding invoices, and recent activity.

### Reservations
Create/edit reservation, assign guest and room(s), dates, guest count, enforce room capacity, rate snapshot, deposit, optional vehicle rental details, confirmation, check-in, early check-in surcharge, check-out, and cancellation.

### Services
Maintain product/service catalog. Each item is product or service and may or may not manage stock. Record guest usage/sales and link chargeable transactions to reservation/invoice. Reservation form may include an optional vehicle rental section.

### Meals
List eligible guests by date; show room type, daily allowance, consumption, and remaining allowance. Record meal usage and apply the approved over-limit policy.

### General Operations
CRUD operational income/expense with category, date, amount, notes, creator, and optional attachment. Posted records must be auditable.

### Billing
Generate invoice charges from room stay, services, and approved extras. Record multiple payments, partial payments, and balance. Print invoice/receipt.

### Master Data
Room types (including maximum occupancy), rooms, guests, services, service categories, operational categories, users, roles, permissions, and payment methods.

### Reports
Reservations, arrivals/departures, occupancy, service usage, meal usage, invoices, payments, revenue, operational income/expenses, and stock movement where applicable.

## 6. Out of scope
Features listed as non-goals in `00-project-overview.md` are excluded unless a change request is approved.

## 7. UX principles
- Desktop-first responsive admin interface using the installed TailAdmin design system.
- Consistent forms, tables, filters, confirmations, notifications, and empty states.
- Avoid duplicate data entry; derive invoice charges from source transactions where practical.
- Show clear date ranges, statuses, totals, and outstanding balances.
- Use server-side pagination/search for large datasets.

## 8. Risks
- Ambiguous meal allowance policy can cause billing disputes.
- Incorrect date interval logic can cause double booking.
- Editing master prices must not rewrite historical invoices.
- Stock and billing can become inconsistent if transactions are not atomic.
- Unclear distinction between operational income and guest payments can double-count revenue.

## 9. Release approach
Deliver in vertical slices: foundations/master data, reservations, services/stock, meals, billing/payments, operations, dashboard/reports, hardening.

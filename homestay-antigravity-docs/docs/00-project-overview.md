# 00 — Project Overview

## Product
A web-based, single-property homestay operations system. It centralizes room reservations, guest services, meal entitlements, operational cash movements, billing, payments, and management reports.

## Goals
1. Keep room availability and reservation status accurate.
2. Record all guest charges and payments in an auditable way.
3. Apply meal allowance rules per reservation and day.
4. Track stock only for services configured as stock-managed.
5. Separate guest revenue from general operational income/expenses.
6. Provide reliable operational and financial reporting.

## Users and roles (initial proposal)
- Owner/Admin: full access, configuration, reports, user management.
- Front Desk: guests, reservations, check-in/out, guest billing.
- Service/Mess Staff: service orders and meal consumption.
- Finance/Cashier: invoices, payments, operational cash transactions, reports.

Implement role and permission management using `spatie/laravel-permission`. Use granular permissions by module and action; roles are permission groupings, and users may receive direct permissions only when there is a documented need.

## Navigation
- Dashboard
- Reservations
- Services
- Meals
- Optional vehicle rental attached to a reservation
- General Operations
- Billing
- Master Data: Room Types, Rooms, Guests, Services, Service Categories, Operational Categories, Users/Roles
- Reports

## Core concepts
- Reservation: the booking agreement and stay dates.
- Reservation room: a room allocated to a reservation, with historical price and meal allowance snapshots.
- Service transaction: products/services consumed or purchased by a guest.
- Meal allowance: entitlement for a guest/reservation on a particular date.
- Invoice: charge document containing immutable line-item snapshots.
- Payment: one settlement event; an invoice may have multiple payments.
- Operational transaction: non-guest general income or expense.
- Stock movement: auditable stock increase/decrease.

## Non-goals for initial release
Unless approved later: OTA/channel-manager integrations, online booking portal, multi-property tenancy, payroll, full accounting ledger, procurement workflows, restaurant POS, and mobile application.

## Key assumptions to validate
- One homestay/property initially.
- IDR is the initial currency.
- One reservation may contain one or more rooms.
- A guest may have multiple reservations over time.
- Room status and reservation status are separate concepts.
- A checked-out reservation is not editable as if it were an active stay; corrections use controlled adjustment/reversal flows.

## Additional specifications
- `docs/13-permission-matrix.md`: proposed Spatie role/permission matrix.
- `docs/14-reservation-enhancements.md`: room capacity, optional vehicle rental, and early check-in rules.

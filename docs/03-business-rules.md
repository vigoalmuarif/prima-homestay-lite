# 03 — Business Rules

This document is the business source of truth. Items marked TBD require owner confirmation.

## Reservations and room availability
- BR-RES-01: Waktu check-out (DATETIME) harus lebih besar daripada waktu check-in.
- BR-RES-02: Stay interval dihitung presisi waktu `[check_in, check_out)`. Tamu yang check-out pada waktu tertentu (misal 12:00) tidak memblokir tamu baru yang check-in setelah waktu tersebut, dengan turnover operasional kamar.
- BR-RES-03: A room cannot have overlapping active reservations. Validate on the server inside a database transaction; lock relevant rows where supported.
- BR-RES-04: A room's operational status (e.g. maintenance) is distinct from reservation status.
- BR-RES-05: Reservation state transitions must be explicit. Proposed states: pending, confirmed, checked_in, checked_out, cancelled. Confirm exact allowed transitions before implementation.
- BR-RES-06: A reservation can contain multiple rooms. In accordance with ADR 0003, each allocated room can have its own check-in and check-out dates; availability checks are validated per room on `[check_in_date, check_out_date)`.
- BR-RES-07: Historical room rates are snapshots and do not change when room-type base prices change.
- BR-RES-08: Each room type has a configurable `max_occupants` value. Reservation captures occupant count per allocated room; the count must not exceed the configured capacity unless an explicitly authorized override is approved and audited.
- BR-RES-09: Early check-in sebelum pukul 08:00 WIB dikenakan surcharge 50% dari tarif dasar kamar, dan HANYA berlaku jika proses check-in dilakukan pada hari pertama jadwal menginap (atau sebelumnya). Jika tamu memesan masa menginap multi-hari (misal reservasi 14 – 16) dan baru melakukan check-in pada hari ke-2 dst (misal tanggal 15 sebelum pukul 08:00), early check-in surcharge TIDAK berlaku karena malam sebelumnya sudah termasuk masa sewa reservasi berjalan. Pada pukul 08:00 atau setelahnya pada hari pertama, tidak ada surcharge.
- BR-RES-10: Early check-in surcharge must be a separate, traceable invoice item and must not silently overwrite the base room rate. Define whether the rate basis is one room-night rate and whether the surcharge applies per room before finalizing implementation.
- BR-RES-11: Reservation may include an optional vehicle rental booking. If omitted, no vehicle rental record or charge is created.
- BR-RES-12: Reservasi berstatus pending atau confirmed yang tidak di-check-in hingga waktu saat ini melewati jadwal check-out (check_out_date) otomatis dinyatakan hangus (status: `expired` / No-Show). Kamar yang dialokasikan dibebaskan kembali ke kalender ketersediaan.
- BR-RES-13: Pada proses check-out, staf tetap dapat memproses check-out secara normal meskipun waktu proses melebihi jadwal check-out (overstay/late check-out); waktu aktual penyelesaian menginap (checked_out_at) dicatat transparan pada jejak audit.

## Meal allowance
- BR-MEA-01: Meal allowance is configured on room type, but the applicable amount must be snapshotted on the reservation/room allocation.
- BR-MEA-02: Generate/represent entitlement per eligible guest per calendar day according to the approved stay-day rule. Total room daily allowance = `meal_allowance_per_person * guest_count` (ADR 0002).
- BR-MEA-03: The example Regular allowance is IDR 10,000 per guest per day; this is configurable sample data, not a hard-coded rule.
- BR-MEA-04: Do not assume check-in/check-out days are both entitled until confirmed.
- BR-MEA-05: Unused meal allowance in a calendar day expires at the end of that day; it does NOT carry forward to the next day (ADR 0002).
- BR-MEA-06: Pagu uang makan (meal allowance) berdiri sendiri sebagai fasilitas/jatah harian operasional homestay dan TIDAK dipotong oleh pemesanan makanan tambahan tamu. Seluruh pemesanan makanan & minuman (F&B) yang dipesan tamu dan dibebankan ke kamar (charge to room) ditagihkan penuh sebagai item pesanan layanan (service order) pada bill tagihan.
- BR-MEA-07: Allowance model is a daily nominal rupiah cap per guest scaled by room occupants (ADR 0002).
- BR-MEA-08: Allowance applies per registered occupant in the room per day (ADR 0002).

## Vehicle rental
- BR-VEH-01: Vehicle rental is optional on the reservation form.
- BR-VEH-02: When supplied, capture vehicle/service description, rental start/end, agreed price, provider/owner if applicable, and notes.
- BR-VEH-03: Vehicle rental charges must be represented as a traceable invoice item on the homestay guest invoice (ADR 0004) and must not be duplicated if the reservation is edited or invoice is regenerated.
- BR-VEH-04: Fleet inventory, vehicle availability scheduling, driver management, and rental contract workflows are out of scope unless separately approved.

## Services and stock
- BR-SVC-01: A service item is classified as product or service.
- BR-SVC-02: `manage_stock=false` means stock is not tracked; it does not mean unlimited stock is physically guaranteed.
- BR-SVC-03: Stock-managed items cannot be sold/issued beyond available stock unless an authorized override policy is approved.
- BR-SVC-04: Stock movement must be recorded in the same transaction as the related issue/sale.
- BR-SVC-05: Transaction unit price and description are snapshots.
- BR-SVC-06: Corrections to posted stock transactions use reversal/adjustment records.
- BR-SVC-07: Direct Cash Payment for Services. A service order can be marked as `paid_direct` (paid directly in cash/POS at the counter). In this case, it is excluded from the guest's room check-out invoice to prevent double billing.

## Billing and payments
- BR-BIL-01: Invoice totals are derived from invoice items; do not trust client-submitted totals.
- BR-BIL-02: Payment records are separate from invoices; an invoice can have multiple payments.
- BR-BIL-03: Outstanding = invoice total minus valid allocated payments and approved credits.
- BR-BIL-04: A payment cannot exceed outstanding balance unless overpayment handling is explicitly designed.
- BR-BIL-05: Deposits must not be counted twice. Decide whether a deposit is a payment against a pro-forma/final invoice or a separate reservation deposit later allocated to an invoice.
- BR-BIL-06: Posted invoice/payment records are not hard-deleted.
- BR-BIL-07: Every billable source transaction must be billed at most once.
- BR-BIL-08: Check-out Settlement Gate. A reservation cannot be checked out unless its invoice is fully settled (`outstanding_balance === 0`). If an invoice has not been generated, the system generates it first and blocks check-out until the outstanding balance is zero.

## General operations and reporting
- BR-OPS-01: General operational income/expense is separate from guest invoice payments.
- BR-OPS-02: A guest payment is not recorded again as general operational income; cashflow reports may include it through payment records.
- BR-OPS-03: Voided/reversed transactions are excluded from normal totals but remain visible in audit views.
- BR-RPT-01: Reports must state their date basis (transaction date, payment date, stay date, or service date).
- BR-RPT-02: Revenue, cash received, and operational income are distinct metrics and must not be presented as interchangeable.

## Authorization
- BR-AUTH-01: Use `spatie/laravel-permission` for role and permission management.
- BR-AUTH-02: Define granular permissions by module and action (for example `reservations.view`, `reservations.create`, `reservations.check-in`, `billing.payment.create`).
- BR-AUTH-03: Enforce permissions server-side using Laravel authorization integration; UI visibility is not an authorization boundary.
- BR-AUTH-04: Avoid hard-coded role-name checks in business logic when a permission check is appropriate.

## Audit and access
- BR-AUD-01: Record creator and timestamps for important transactions.
- BR-AUD-02: Sensitive actions (cancel reservation, void invoice, reverse payment, stock adjustment) require authorization and reason.
- BR-AUD-03: Enforce permissions in backend routes/controllers/policies, not only in UI.

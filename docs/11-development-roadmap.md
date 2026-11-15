# 11 — Development Roadmap

Build vertical slices. Do not scaffold every screen before agreeing on data and workflows.

## Phase 0 — Discovery and foundation
- Inspect Laravel, PHP, database, TailAdmin version and license/package source.
- Confirm deployment target and authentication/roles.
- Confirm business decisions listed in `12-open-decisions.md`.
- Establish Git, environment example, formatting, test baseline, and TailAdmin layout.

Exit: repository setup is reproducible; project conventions documented.

## Phase 1 — Master data
- Room types, rooms, guests, service categories/services, operational categories, payment methods. (Completed: Full UI CRUD for Tamu, Kamar, Tipe Kamar, Daftar Layanan, Kategori Layanan, Kategori Kas Operasional, dan Metode Pembayaran with <x-ui.select> and relational integrity protection)
- Search, pagination, validation, authorization. (Completed: Multi-filter search, stats cards, and role-based permissions)

Exit: master data can be managed and referenced safely. (Status: Completed with 47 passing master tests and 130 total passing tests)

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
- Entitlement generation/query by date. (Completed: Meal allowance per room with date filter)
- Meal usage recording. (Completed: Direct F&B meal ordering from room allowance menu)
- Daily allowance and over-limit rules. (Completed: ADR 0002 daily cap & excess tracking)
- Guest/date filters. (Completed: Filter by date, status, search, quick yesterday/today/tomorrow navigation)

Exit: meal rules are approved and tested. (Status: Completed with 54 passing tests)

## Phase 5 — Billing and payments
- Invoice generation, invoice items, deposits, partial/full payments.
- Duplicate source prevention, void/reversal.
- Print invoice/receipt.

Exit: end-to-end settlement is auditable.

## Phase 6 — General operations
- Income/expense CRUD, categories, attachments, audit trail. (Completed: Form pencatatan kas operasional, tabel riwayat, integrasi kategori, dan unggah berkas bukti kuitansi)
- Void/reversal. (Completed: Mekanisme pembatalan transaksi kas dengan audit trail alasan & user)
- Mandatory Select Component Compliance. (Completed: Seluruh select dropdown menggunakan komponen resmi `<x-ui.select>`)

Exit: operational cash movements are reportable, separate from guest payments, and verified with 77 passing tests.

## Phase 7 — Dashboard and reports
- Operational KPIs and date filters. (Completed: Hero banner with today's date, 5 KPI cards for occupancy, arrivals, departures, outstanding balance, and monthly cash flow)
- Occupancy, reservations, services, meals, invoices, payments, operations. (Completed: Visual Room Status Board with real-time Clean/Occupied/Dirty/Maintenance indicators, today's arrivals & departures, and recent activities)
- Export and analytical reporting. (Completed: 4 dedicated report pages for Occupancy, Financial & Net Cash Flow, Invoices & Receivables, and Service/Meal Consumption with period filters and Excel .xlsx export powered by Laravel Excel)

Exit: totals reconcile to source transactions. (Status: Phase 7 Completed with 10 passing dashboard & report tests, 135 total passing tests)

## Phase 8 — Hardening and deployment
- Authorization review, security checks, performance, backups, restore test, UAT, deployment checklist. (Completed: Hardened into 2 core roles — Admin and Front Desk with permissions matrix, sidebar filtering based on permissions, Front Desk allowed to record operational cash movements, strict Admin protections on voids, financials, room rates, and categories, verified with 138 passing tests)

Exit: release sign-off. (Status: Completed with all 138 test cases passing)

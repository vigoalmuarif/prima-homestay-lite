# 12 — Open Business and Technical Decisions

Do not silently assume answers to these questions. Record the decision and update the relevant requirements, business rules, and schema.

| ID | Question | Proposed default / note | Status |
|---|---|---|---|
| D-01 | Meal allowance: maximum daily cap, fixed entitlement, or balance? | Pagu nominal rupiah per orang/hari (ADR 0002) | RESOLVED |
| D-02 | What happens when meal use exceeds allowance? | Ditagihkan otomatis ke invoice tamu saat check-out (ADR 0002) | RESOLVED |
| D-03 | Is allowance per guest, room, or reservation? | Pagu per orang dikali jumlah tamu di kamar (ADR 0002) | RESOLVED |
| D-04 | Are check-in and check-out dates entitled meal days? | Define by meal service schedule / stay nights | OPEN |
| D-05 | Does unused meal allowance carry forward? | Hangus per hari / no carry-forward (ADR 0002) | RESOLVED |
| D-06 | Can one reservation contain multiple rooms? | Ya, satu nomor reservasi dapat multi-kamar (ADR 0003) | RESOLVED |
| D-07 | Can one reservation have different room stay dates? | Ya, tanggal check-in/out dapat berbeda per kamar (ADR 0003) | RESOLVED |
| D-08 | Are named occupants required for every room? | Primary guest + guest_count per kamar cukup untuk allowance | PROPOSED |
| D-09 | When is the invoice generated? | At check-out, with optional interim invoice | OPEN |
| D-10 | How are deposits handled? | Payment allocated to final invoice proposed | PROPOSED |
| D-11 | Can a service transaction exist without a reservation? | Confirm walk-in/internal use | OPEN |
| D-12 | Can operational income be recorded manually? | Yes, but must not duplicate guest payments | PROPOSED |
| D-13 | Which roles and permissions are required? | Owner, Front Desk, Service, Cashier proposed | PROPOSED |
| D-14 | What database and deployment environment? | MySQL database `prima-homestay` (ADR 0001) | RESOLVED |
| D-15 | For 5–15 options, which selector? | TailAdmin Select provisional | PROVISIONAL |
| D-16 | Exact TailAdmin version and component API? | TailAdmin Laravel Starter v1.3.0 (Tailwind v4, Alpine shell, jQuery forms) | RESOLVED |
| D-17 | Early check-in 50% surcharge basis? | Proposed: 50% of one applicable room-night rate, per room; confirm | OPEN |
| D-18 | How should capacity override work? | Default reject above `max_occupants`; authorized override with reason is optional | PROPOSED |
| D-19 | Vehicle rental: third-party arrangement or homestay-owned fleet? | Initial scope assumes optional rental arrangement only; no fleet management | PROPOSED |
| D-20 | Is vehicle rental charge paid to homestay or provider directly? | Ditagihkan ke invoice tamu homestay (ADR 0004) | RESOLVED |
| D-21 | Can a reservation contain multiple optional vehicle rentals? | One optional rental record proposed initially | PROPOSED |

## Decision log process
For each resolved decision:
1. Add an ADR in `docs/decisions/`.
2. Update this table.
3. Update affected PRD, business rules, and database design.
4. Add or update tests.

# 12 — Open Business and Technical Decisions

Do not silently assume answers to these questions. Record the decision and update the relevant requirements, business rules, and schema.

| ID | Question | Proposed default / note | Status |
|---|---|---|---|
| D-01 | Meal allowance: maximum daily cap, fixed entitlement, or balance? | Not decided | OPEN |
| D-02 | What happens when meal use exceeds allowance? | Charge excess to guest is one option | OPEN |
| D-03 | Is allowance per guest, room, or reservation? | Per eligible guest/day proposed | OPEN |
| D-04 | Are check-in and check-out dates entitled meal days? | Define by meal service schedule | OPEN |
| D-05 | Does unused meal allowance carry forward? | No carry-forward is simpler, but confirm | OPEN |
| D-06 | Can one reservation contain multiple rooms? | Yes, proposed | PROPOSED |
| D-07 | Can one reservation have different room stay dates? | Confirm | OPEN |
| D-08 | Are named occupants required for every room? | Needed if allowance is per person | OPEN |
| D-09 | When is the invoice generated? | At check-out, with optional interim invoice | OPEN |
| D-10 | How are deposits handled? | Payment allocated to final invoice proposed | OPEN |
| D-11 | Can a service transaction exist without a reservation? | Confirm walk-in/internal use | OPEN |
| D-12 | Can operational income be recorded manually? | Yes, but must not duplicate guest payments | PROPOSED |
| D-13 | Which roles and permissions are required? | Owner, Front Desk, Service, Cashier proposed | OPEN |
| D-14 | What database and deployment environment? | Inspect project/environment | OPEN |
| D-15 | For 5–15 options, which selector? | TailAdmin Select provisional | PROVISIONAL |
| D-16 | Exact TailAdmin version and component API? | Inspect purchased/downloaded template | OPEN |
| D-17 | Early check-in 50% surcharge basis? | Proposed: 50% of one applicable room-night rate, per room; confirm | OPEN |
| D-18 | How should capacity override work? | Default reject above `max_occupants`; authorized override with reason is optional | PROPOSED |
| D-19 | Vehicle rental: third-party arrangement or homestay-owned fleet? | Initial scope assumes optional rental arrangement only; no fleet management | PROPOSED |
| D-20 | Is vehicle rental charge paid to homestay or provider directly? | Determine whether it belongs on guest invoice or is informational/external | OPEN |
| D-21 | Can a reservation contain multiple optional vehicle rentals? | One optional rental record proposed initially | PROPOSED |

## Decision log process
For each resolved decision:
1. Add an ADR in `docs/decisions/`.
2. Update this table.
3. Update affected PRD, business rules, and database design.
4. Add or update tests.

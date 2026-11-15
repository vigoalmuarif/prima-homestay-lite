# 14 — Reservation Enhancements

## Room capacity
- Add `max_occupants` to room types.
- Reservation UI captures actual guest/occupant count for each allocated room.
- Validate `guest_count <= max_occupants_snapshot` on the server.
- Snapshot capacity at reservation time so historical booking context remains clear.
- If a reservation has multiple rooms, capture occupants per room, not only a single aggregate count.
- Above-capacity override is not allowed by default. If approved, require a specific permission, reason, and audit log.

## Optional vehicle rental
Display a collapsible/optional "Sewa Kendaraan" section on the reservation form.
Suggested fields:
- Enable vehicle rental (yes/no)
- Vehicle description/type
- Rental start and end date/time
- Provider/owner (optional)
- Agreed rental price
- Notes
- Charge handling: billed through homestay or paid directly to provider (decision required)

When disabled, no vehicle rental row or charge should be created. When enabled, validate rental dates and price. Avoid duplicate invoice items if the reservation is edited or invoiced again.

Initial scope is recording an optional rental arrangement, not managing a fleet, vehicle availability, drivers, fuel, or maintenance.

## Early check-in
- If actual check-in time is earlier than 08:00 in the property's local timezone, apply an additional charge equal to 50% of the applicable room rate.
- At exactly 08:00 or later, do not apply this surcharge.
- Record it as a separate invoice item, e.g. "Early check-in surcharge (50%)".
- Do not silently modify the normal room price.
- Confirm the rate basis (one room-night rate, per room) and whether the surcharge can be waived by an authorized user.
- Record actual check-in timestamp and the user performing the action.

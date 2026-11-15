# 10 — Testing Guidelines

## Test layers
- Unit tests: pure calculations and isolated domain rules.
- Feature tests: HTTP endpoints, validation, authorization, persistence, and workflows.
- Browser/manual tests: Blade rendering, jQuery widgets, Select2 modal behavior, responsive UI.

Use the testing framework already configured in the repository. Do not replace it without approval.

## Critical scenarios
### Reservations
- Valid booking succeeds.
- Invalid date range fails.
- Same-room overlapping booking is rejected.
- Adjacent check-out/check-in dates follow the agreed interval rule.
- Concurrent booking attempts cannot allocate the same room.
- Unauthorized user cannot check in, cancel, or edit protected records.

### Services and stock
- Non-stock service does not mutate inventory.
- Stock-managed service decrements stock correctly.
- Insufficient stock is rejected.
- Failed billing/transaction rolls back stock movement.
- Reversal restores stock through an auditable movement.

### Meals
- Eligible guest list is correct for selected date.
- Check-in/check-out day policy is respected.
- Daily allowance and consumption calculations are correct.
- Over-limit policy is enforced.
- Duplicate meal usage is prevented where policy requires.

### Billing and payments
- Invoice lines preserve historical descriptions and prices.
- Source charge cannot be billed twice.
- Partial payments produce correct balance.
- Full payment marks invoice paid.
- Invalid/duplicate payment is rejected.
- Voids/reversals update balances and reports correctly.

### Operations and reports
- Income and expense are classified correctly.
- Guest payments are not double-counted as operational income.
- Date filters use the correct date basis.
- Voided transactions are excluded from normal totals.

## Definition of done
Run targeted tests, then relevant regression suite. Record commands and actual outcomes. Add regression tests for every fixed defect.

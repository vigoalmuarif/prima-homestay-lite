# 13 — Permission Matrix (Initial Proposal)

Use `spatie/laravel-permission`. Permission names below are proposed granular abilities; confirm exact roles and access with the owner.

## Naming convention
`module.action`, lowercase, dot-separated. Examples:
- `reservations.view`
- `reservations.create`
- `reservations.update`
- `reservations.cancel`
- `reservations.check-in`
- `reservations.check-out`
- `billing.view`
- `billing.invoice.create`
- `billing.payment.create`

## Initial role proposal

| Module / action | Owner/Admin | Front Desk | Service/Mess | Cashier |
|---|---:|---:|---:|---:|
| Dashboard view | Yes | Yes | Limited | Yes |
| Master data manage | Yes | Limited | No | No |
| Guests view/manage | Yes | Yes | Limited | Limited |
| Reservations view/create/update | Yes | Yes | No | View |
| Check-in/check-out | Yes | Yes | No | No |
| Services manage catalog | Yes | Limited | No | No |
| Service usage create | Yes | Yes | Yes | No |
| Meals view/usage | Yes | Yes | Yes | No |
| Operational transactions | Yes | No | No | Yes |
| Invoice view/create | Yes | Yes | No | Yes |
| Payments create/void | Yes | Limited | No | Yes |
| Reports | Yes | Limited | Limited | Yes |
| Users/roles/permissions | Yes | No | No | No |

"Limited" must be translated into exact permissions before seeding. Do not implement vague access levels.

## Implementation notes
- Use the package's `HasRoles` trait on the authenticatable user model.
- Use package migrations and configured guard consistently.
- Seed permissions and roles idempotently.
- Assign permissions to roles; avoid role-name conditionals in application logic.
- Add authorization tests for each protected route/action.
- Use policies for record-level rules, e.g. whether a staff member may modify a reservation after check-in.

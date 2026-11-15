# Homestay Management

Laravel + Blade + TailAdmin application for managing a homestay's daily operations.

## Main modules
- Dashboard
- Reservations, check-in, and check-out
- Services (products and services, optionally stock-managed)
- Meal allowance and consumption
- General operational income and expenses
- Guest billing and payments
- Master data
- Reports

## Documentation
Read `AGENTS.md` first, then `docs/00-project-overview.md`. Product behavior is specified in `docs/01-product-requirements.md`, `docs/02-functional-requirements.md`, and `docs/03-business-rules.md`.

## Development setup
The exact commands depend on the Laravel and TailAdmin versions selected for this repository. Inspect `composer.json`, `package.json`, and `.env.example` before running setup commands. Never copy production `.env` files into source control.

## Project status
Documentation-first planning. Decisions marked **TBD** must be confirmed before the affected feature or schema is finalized.

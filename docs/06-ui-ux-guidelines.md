# 06 — UI/UX Guidelines (TailAdmin)

## Design source
TailAdmin is the primary design system. Inspect the exact TailAdmin version and existing Blade integration before using components. Do not invent component names, classes, props, or JavaScript initialization APIs.

## Rules
1. Prefer available TailAdmin components for buttons, inputs, selects, badges, cards, modals, dropdowns, tabs, alerts, tables, and navigation.
2. If a required component is unavailable, build a reusable Blade component consistent with TailAdmin tokens and accessibility behavior.
3. Do not copy an entire component library from another TailAdmin version.
4. Keep spacing, typography, border radius, colors, focus, disabled, and error states consistent.
5. Use labels and helper text; do not rely on placeholder text as the only label.
6. Destructive actions require confirmation and clear consequences.
7. Forms must show validation errors next to fields and preserve safe old input.
8. Tables must include loading, empty, error, and pagination states.
9. Use responsive layouts; prioritize desktop workflows but support tablet/mobile where practical.
10. Use semantic HTML, keyboard-accessible controls, and visible focus states.

## Reusable Blade components
Create reusable components only after confirming repeated patterns, e.g. `x-form.input`, `x-form.select`, `x-form.error`, `x-ui.badge`, `x-ui.modal`, `x-data-table`, and `x-page-header`. Naming is provisional; align with repository conventions.

## UI acceptance checklist
- Visual consistency with installed TailAdmin version.
- Correct responsive behavior.
- Accessible labels and keyboard interaction.
- Validation, disabled, loading, empty, success, and failure states.
- No duplicate/conflicting JS initialization.

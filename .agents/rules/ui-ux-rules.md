---
trigger: model_decision
description: Apply when creating or modifying Blade screens, forms, tables, dialogs, navigation, or UI components.
---
- Match the installed TailAdmin theme and component conventions.
- Prefer built-in TailAdmin UI; do not invent component APIs.
- MANDATORY SELECT COMPONENT: Always use the official Select component (`<x-ui.select>`, `<x-ui.select.trigger>`, `<x-ui.select.value>`, `<x-ui.select.content>`, `<x-ui.select.item>`) for select dropdowns. Never create custom-designed raw `<select>` elements or ad-hoc custom styled select markups. (Exception: Select2 is used strictly for guest selection / unbounded search according to frontend guidelines). This applies universally across all pages now and in the future.
- When using modal dialogs containing `<x-ui.select>`, do NOT put `@click.away` on the inner dialog card (as `<x-ui.select.content>` teleports to `<body>` and will trigger premature dismissal upon interaction). Instead, use `@click.self` on the backdrop overlay container and set modal z-index to `z-50`.
- Maintain consistent labels, spacing, typography, colors, focus, disabled, and error states.
- Forms require labels, server validation feedback, and preserved safe input.
- Tables require loading, empty, error, pagination, and responsive states.
- Destructive actions require confirmation.
- Keep keyboard accessibility and visible focus indicators.

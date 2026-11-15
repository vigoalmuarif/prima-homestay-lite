# 07 — Frontend Guidelines (jQuery + TailAdmin)

## Technology rules
- Use jQuery for DOM interaction and AJAX.
- Use Blade for server-rendered markup.
- Use TailAdmin components first.
- Do not introduce Alpine.js, Vue, React, or another reactive framework unless explicitly approved.
- Avoid mixing multiple libraries to control the same element.

## Select decision matrix
| Situation | Component |
|---|---|
| Guest selection | Select2, always |
| Other fields with fewer than 5 options | TailAdmin UI Select |
| Other fields with 5–15 options | Provisional: TailAdmin UI Select; confirm project owner preference |
| Other fields with 16–100 options | Combobox |
| Other fields that can exceed 100 options or are unbounded/dynamic | Select2, preferably AJAX/server-side |

The guest-selection exception overrides the generic option-count matrix. Do not load thousands of guest records into HTML. Use Select2 AJAX with server-side search, pagination, minimum input length where appropriate, and authorization.

## Component behavior
- Initialize widgets once per form/page lifecycle.
- Destroy/reinitialize plugins safely when modal or partial content is replaced.
- Prevent duplicate event handlers; use namespaced events and delegated handlers for dynamic content.
- Keep selected values and validation errors after server validation failures.
- Provide accessible labels and keyboard support.
- Configure Select2 dropdown parent correctly when used inside a modal.
- Return only authorized, minimal fields from AJAX endpoints.
- Debounce search requests and support pagination for large datasets.
- Handle loading, no-results, network-error, and clear-selection states.

## File organization
resources/js/
  components/
    select2.js
    combobox.js
    data-table.js
  pages/
    reservations/
    guests/
    services/
    meals/
    billing/
    operations/

Use the existing build system and import conventions; do not assume Vite entry points before inspecting `package.json` and current setup.

## jQuery conventions
- Use `$(function () { ... })` or the project's established page initializer.
- Use delegated handlers for elements inserted dynamically.
- Namespace handlers, e.g. `.on('change.reservationForm', selector, handler)`.
- Avoid inline JavaScript in Blade except when required by established project conventions.
- Do not concatenate untrusted values into HTML. Use safe text APIs or escaped Blade output.
- Validate on the server even if client-side validation exists.

## Data tables
For large lists, use server-side pagination, filtering, and sorting. Never fetch an unbounded table dataset merely to render a dropdown or table.

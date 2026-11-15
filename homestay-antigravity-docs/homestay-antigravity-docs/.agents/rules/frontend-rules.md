---
trigger: glob
globs: "resources/views/**/*.blade.php, resources/js/**/*.js, resources/css/**/*.css"
description: Blade, TailAdmin, jQuery, Select2, and selector component conventions.
---
- Use Blade and jQuery; do not introduce Alpine, Vue, or React without approval.
- Inspect the installed TailAdmin version and reuse its actual components/classes first.
- Build reusable Blade/UI components only when no suitable TailAdmin component exists.
- Guest selection always uses Select2.
- Other selectors: <5 options use TailAdmin Select; 5–15 provisionally use TailAdmin Select; 16–100 use Combobox; >100 or unbounded data use Select2 with AJAX/server-side search.
- Do not preload large datasets into HTML.
- Initialize plugins once, namespace event handlers, and use delegated handlers for dynamic content.
- Ensure Select2 works inside modals by configuring the dropdown parent.
- Escape untrusted output; never concatenate untrusted values into HTML.
- Include loading, empty, error, validation, and success states.

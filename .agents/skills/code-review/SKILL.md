---
name: code-review
description: Review homestay project changes for correctness, security, maintainability, data integrity, and adherence to project rules.
---
# Code Review Skill

Review in this order:
1. Business-rule correctness and scope.
2. Authorization and validation.
3. Data integrity, transactions, race conditions, duplicate processing, and rollback.
4. Financial accuracy and snapshot immutability.
5. Stock and meal entitlement correctness.
6. Query performance, pagination, and N+1 behavior.
7. Blade escaping, CSRF, upload safety, and AJAX endpoint exposure.
8. TailAdmin consistency, jQuery lifecycle, duplicate handlers, Select2 modal behavior.
9. Test coverage and documentation.

Report findings by severity with file/line references and concrete remediation. Do not silently modify code during a review unless asked.

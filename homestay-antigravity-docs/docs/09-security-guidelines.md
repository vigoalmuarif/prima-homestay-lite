# 09 — Security Guidelines

- Use Laravel authentication and authorization mechanisms.
- Apply authorization to every sensitive route and record-level operation.
- Protect state-changing web requests with CSRF.
- Validate and normalize all user input server-side.
- Escape output in Blade; avoid rendering untrusted HTML.
- Use parameterized queries and safe query-builder patterns.
- Restrict upload MIME types, size, names, and storage paths; never trust client filenames.
- Keep `.env`, credentials, API keys, backups, and customer identity data out of Git.
- Use least-privilege database credentials.
- Use HTTPS in production, secure cookies, and appropriate session settings.
- Rate-limit login, password reset, and sensitive AJAX endpoints.
- Log security-relevant events without logging passwords, tokens, or unnecessary personal data.
- Use soft delete only where safe; preserve financial/stock audit trails.
- Review dependencies and security advisories before release.
- Define backup, restore, retention, and incident response procedures before production.

## Role-based access control
- Use `spatie/laravel-permission`; do not implement a parallel RBAC system.
- Protect routes/actions with permissions and resource policies.
- Seed roles/permissions idempotently and clear permission cache when required by the package.
- Test both allowed and denied access for each sensitive workflow.

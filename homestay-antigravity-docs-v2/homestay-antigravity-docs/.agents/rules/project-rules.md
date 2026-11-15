---
trigger: always_on
description: Core product scope, collaboration, and safety rules for the homestay project.
---
- Read root `AGENTS.md` and relevant docs before coding.
- Treat `docs/03-business-rules.md` as the business-rule source of truth.
- Treat unresolved items in `docs/12-open-decisions.md` as unresolved; never invent an answer.
- Plan non-trivial work before editing. List scope, files, risks, schema impact, and acceptance criteria.
- Do not add features, packages, or architectural complexity outside approved scope.
- Inspect existing code and installed dependency versions before proposing changes.
- Keep changes small and reviewable; update tests and docs with behavior changes.
- Never run destructive database, Git, filesystem, or deployment operations without explicit approval.

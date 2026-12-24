# Stage 02: Build (L2 · Stage Contract)

**One job:** implement only the approved plan in the app code.

## Inputs

| Source | File / Location | Section / Scope | Why |
|---|---|---|---|
| L4 working | docs/stages/01_plan/output/plan.md | whole file | Approved scope and file list |
| L3 reference | docs/_config/conventions.md | §2 Coding conventions, §3 Security baseline | How code must be written |
| L3 reference | docs/_config/architecture.md | §1 Layout, §2 Request lifecycle, §3 Routes | Module boundaries and wiring |
| L3 reference | docs/_config/design-system.md | sections named in the plan (UI work only) | Canonical visual rules |
| L3 reference | docs/_config/requirements.md | only FR rows cited by the plan | Edge-case rules |
| L3 reference | docs/_config/environment.md | §2 Commands | Migrate / lint commands |

## Process

1. Read the plan and only the references it names.
2. Implement the smallest readable change in small, single-purpose files
   (`strict_types=1`, prepared statements, escaped output, CSRF, owner checks).
3. Keep scope tight; record deviations and why in build notes.
4. For schema changes, update `database/schema.sql` (idempotent) and run
   `php bin/migrate.php` (dev and `test`).
5. Run `php -l` on every changed PHP file.
6. Hand off to `03_test`; do not skip tests.

## Outputs

| Artifact | Location | Format |
|---|---|---|
| App code | `public/`, `src/`, `templates/`, `database/`, `bin/` | PHP / SQL / CSS |
| Build notes | docs/stages/02_build/output/build-notes.md | Markdown: files changed, deviations, open issues |

## Done when

- [ ] Only planned scope changed; conventions and security rules followed.
- [ ] `php -l` clean on changed files.
- [ ] Build notes written; deviations/decisions listed for the human.

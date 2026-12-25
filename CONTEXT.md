# CONTEXT.md — Basic PHP Application (L1 · Router)

Read `AGENTS.md` first. Route the request with the tables below; open only the
stage contract and reference files the route names. ICM workspace paths are
relative to the project root and live under `docs/`. New features and
improvements always enter at `01_plan`; a fresh session or handoff resumes
from `docs/shared/progress.md`.

## Task routing

| To do this | Go to | Primary inputs |
|---|---|---|
| Plan a new feature, improvement, fix, or phase | `docs/stages/01_plan/CONTEXT.md` | `docs/_config/requirements.md`, `docs/shared/progress.md`, user request |
| Implement the approved plan | `docs/stages/02_build/CONTEXT.md` | `docs/stages/01_plan/output/plan.md`, `docs/_config/conventions.md`, `docs/_config/architecture.md`, `docs/_config/design-system.md` (UI only) |
| Write and run automated tests | `docs/stages/03_test/CONTEXT.md` | `docs/stages/01_plan/output/plan.md`, `docs/_config/testing.md`, `tests/` |
| Manually verify acceptance criteria | `docs/stages/04_verify/CONTEXT.md` | `docs/stages/01_plan/output/plan.md`, `docs/_config/requirements.md`, `docs/_config/environment.md`, `docs/_config/design-system.md` (UI only) |
| Update state, decisions, and handoff | `docs/stages/05_document/CONTEXT.md` | all stage outputs, `docs/shared/progress.md`, `docs/_config/decisions.md` |
| Resume or hand off an unfinished task | `docs/shared/progress.md` → Current Status / Next Steps | then route to the current stage |
| Re-run or change the factory setup | `docs/setup/questionnaire.md` | `docs/_config/decisions.md`, `docs/_config/requirements.md` |

## Stages (execution order)

| Stage | Job | Output |
|---|---|---|
| `01_plan` | Scope the change, map FRs, define checks | `docs/stages/01_plan/output/plan.md` |
| `02_build` | Implement only the approved plan | app code + `docs/stages/02_build/output/build-notes.md` |
| `03_test` | Prove behavior with automated tests | `tests/*Test.php` + `docs/stages/03_test/output/test-report.md` |
| `04_verify` | Manual smoke + acceptance verification | `docs/stages/04_verify/output/verification.md` |
| `05_document` | Update canonical state and decisions | `docs/shared/progress.md`, `docs/_config/decisions.md` |

## Reference map (L3 — stable factory)

| File | Canonical for |
|---|---|
| `docs/_config/requirements.md` | Locked spec: FRs, NFRs, acceptance criteria, schema |
| `docs/_config/design-system.md` | UI design system: tokens, shells, partials, page checklist |
| `docs/_config/architecture.md` | Directory layout, modules, routes |
| `docs/_config/conventions.md` | Coding conventions, working agreement, handoff protocol |
| `docs/_config/testing.md` | Test runner, per-phase testing, Definition of Done |
| `docs/_config/environment.md` | Environment audit/setup and commands |
| `docs/_config/decisions.md` | Design Q&A record and Decision Log |
| `docs/shared/progress.md` | Current status, phase tracker, test log, next steps |
| `docs/shared/glossary.md` | Project and ICM terms |
| `docs/skills/` | Cross-stage domain knowledge (`docs/skills/README.md`) |
| `.opencode/skills/` | Project-local agent skill (`optimized-animation`: CSS-first performant motion) |
| `.opencode/agent/` | Project-local subagents (`code-reviewer`: read-only bug and performance review) |
| `~/.config/opencode/skills/` | Global agent tool skills (e.g. `scaffold-icm` scaffolds a fresh ICM workspace) |
| `docs/_templates/` | Blank stage contract and artifact templates |

## App code map

`public/` web root · `src/` PHP classes · `templates/` views · `database/`
schema · `bin/` CLI · `tests/` suite · `storage/` private uploads · `vendor/`
Composer dependencies (gitignored; `composer install` — PHPMailer only) ·
`.env` local secrets (never read into docs or commit).

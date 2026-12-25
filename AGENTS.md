# AGENTS.md — Basic PHP Application (L0 · Identity)

Where am I: the **Basic PHP Application** workspace — a multi-user Notes app
with authentication (username/email + password, email OTP verification + welcome
email, remember-me, password reset via email OTP, Google SSO; plain PHP 8.5,
PostgreSQL via PDO, Composer only for PHPMailer). An AI coding agent works here
with a human reviewing every stage. Start every task from this file.

This workspace uses **Interpretable Context Methodology (ICM)**: folders are
the agent architecture. Read down the layers and stop when you have what you
need — no agent reads everything.

## Workspace map (ICM five layers)

| Layer | Path | Answers | Load |
|---|---|---|---|
| L0 | `AGENTS.md` | Where am I? | always |
| L1 | `CONTEXT.md` | Where do I go? | on entry |
| L2 | `docs/stages/<NN_stage>/CONTEXT.md` | What do I do? | per task |
| L3 | `docs/_config/`, `docs/shared/`, `docs/skills/`, stage `references/` | What rules apply? | selectively |
| L4 | stage `output/`, current run inputs | What am I working with? | selectively |

The ICM workspace lives under `docs/`: `AGENTS.md` and `CONTEXT.md` stay at
the project root; L2–L4 live under `docs/`. App code stays in normal
application folders — `public/` (web root), `src/` (classes), `templates/`
(views), `database/` (schema), `bin/` (CLI), `tests/` (suite), `storage/`
(private uploads), `vendor/` (Composer dependencies, gitignored). Stages
reference the code; they do not contain it.

## Operating rules

- **Route first:** read `CONTEXT.md`, then open the stage it names.
- **Stage order (human-reviewed):** `01_plan` → `02_build` → `03_test` →
  `04_verify` → `05_document`. Do not skip a stage; never start the next stage
  while tests are red.
- **One stage, one job.** Do only what the current stage contract's Inputs,
  Process, and Outputs allow.
- **Agents draft; a person decides.** Get human approval after `01_plan`
  (scope) and `04_verify` (acceptance) before continuing.
- **Canonical sources:** every fact has one home. `docs/_config/` holds stable
  rules (spec, design system, architecture, conventions, testing,
  environment, decisions); `docs/shared/` holds progress and glossary; stage
  `output/` holds per-run working files. Point to canonical files; do not copy.
- **UI work:** `docs/_config/design-system.md` is canonical. Reuse its tokens,
  classes, layouts, and shared partials — never invent a new visual style.
- **Engineering rules:** follow `docs/_config/conventions.md` (`strict_types=1`,
  prepared statements only, escape output with `\App\View::e()`, CSRF on
  state changes, owner checks on every note/attachment query). Never document
  or commit `.env` secrets.
- **Tests are the gate:** `php tests/run.php` exits 0, `php -l` is clean, and
  manual smoke checks are recorded in `docs/shared/progress.md`.
- **Docs over outputs:** do not learn patterns from old stage outputs. Follow
  `docs/_config/` references and existing shared partials.
- **Project tooling:** for animation requests use the `optimized-animation`
  skill (`.opencode/skills/optimized-animation/SKILL.md`); for code reviews
  delegate to the read-only `code-reviewer` subagent
  (`.opencode/agent/code-reviewer.md`).

## Session protocol

**Start:** read `AGENTS.md` → `CONTEXT.md` → the routed stage `CONTEXT.md` →
load only its listed L3/L4 inputs → run `php tests/run.php` to confirm the
baseline is green. Each session starts from these files alone — no prior chat
history is required or assumed.

**New work (feature, improvement, fix):** start at `01_plan` and follow the
full stage order. This applies to a fresh session, a handoff, or a
continuation; never jump straight to `02_build`.

**End:** finish `05_document` — update `docs/shared/progress.md`, append any
decision to `docs/_config/decisions.md`, and update the `docs/_config/`
reference whose fact changed. Leave stage `output/` folders clean
(`.gitkeep` only) once the run is recorded.

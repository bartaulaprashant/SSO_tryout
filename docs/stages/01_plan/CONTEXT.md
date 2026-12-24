# Stage 01: Plan (L2 · Stage Contract)

**One job:** turn a user request into a scoped, human-approved plan before
any code is written.

## Inputs

| Source | File / Location | Section / Scope | Why |
|---|---|---|---|
| L4 working | user request (this run) | whole request | What to build or fix |
| L3 reference | docs/_config/requirements.md | §5 FRs, §7 NFRs, §8 Acceptance Criteria | Map request to spec |
| L3 state | docs/shared/progress.md | Current Status, Next Steps | Resume point and constraints |
| L3 reference | docs/_config/architecture.md | Directory layout, Routes | Know where the change lives |
| L3 reference | docs/_config/design-system.md | §1, §11 (UI work only) | Required for template/CSS changes |
| L3 reference | docs/_config/decisions.md | Decision Log (related rows) | Do not reopen locked decisions |
| L3 reference | docs/_config/conventions.md | §1 Working agreement, §3 Security baseline | Hard rules the plan must satisfy |

## Process

1. Restate the request in one paragraph; list affected FR IDs (or mark as a
   new requirement).
2. Decide scope: in-scope, out-of-scope, and assumptions.
3. Name the exact app files to create or change (see `docs/_config/architecture.md`).
4. List automated tests to add in `tests/*Test.php` and manual checks to run.
5. For UI work, cite the design-system sections and partials to use.
6. Flag any new decision needed; wait for the human to approve the plan.

## Outputs

| Artifact | Location | Format |
|---|---|---|
| Plan | docs/stages/01_plan/output/plan.md | Markdown: Scope, FR map, Files, Tests, Manual checks, Risks |

## Done when

- [ ] Request is mapped to FRs / acceptance criteria.
- [ ] Scope, files, automated tests, and manual checks are listed.
- [ ] Human approved the plan (gate to `02_build`).

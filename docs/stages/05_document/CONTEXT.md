# Stage 05: Document (L2 · Stage Contract)

**One job:** update canonical state and decisions so the next agent can
resume cleanly, then close the run.

## Inputs

| Source | File / Location | Section / Scope | Why |
|---|---|---|---|
| L4 working | docs/stages/01_plan/output/plan.md | scope + outcome | What was done |
| L4 working | docs/stages/02_build/output/build-notes.md | changed files, deviations | Facts to record |
| L4 working | docs/stages/03_test/output/test-report.md | command, counts | Test log row |
| L4 working | docs/stages/04_verify/output/verification.md | pass/fail summary | Manual evidence row |
| L3 state | docs/shared/progress.md | Current Status, Phase Tracker, Test Log, Next Steps | State to update |
| L3 reference | docs/_config/decisions.md | Decision Log | Append new decisions |
| L3 reference | docs/_config/architecture.md | layout/routes (if changed) | Update canonical facts |
| L3 reference | docs/_config/requirements.md, docs/_config/design-system.md, docs/_config/testing.md | only sections affected by the plan | Update canonical facts |

## Process

1. Update `docs/shared/progress.md`: Current Status, tracker, task list, Test Log
   row, Next Steps.
2. Append any new decision to `docs/_config/decisions.md` (date, decision, reason).
3. Update whichever `docs/_config/` reference changed factually; do not copy facts
   between files — point to the canonical home.
4. Clear this stage's `output/` files from this run (leave `.gitkeep` only).
5. Confirm no secrets were written into workspace docs.

## Outputs

| Artifact | Location | Format |
|---|---|---|
| Updated state | docs/shared/progress.md | Markdown |
| Decision rows | docs/_config/decisions.md | Markdown table rows |
| Reference updates | docs/_config/*.md (only if changed) | Markdown |

## Done when

- [ ] `docs/shared/progress.md` and affected `docs/_config/` references are current.
- [ ] Decisions recorded; no secrets documented.
- [ ] Stage `output/` folders clean; run closed.

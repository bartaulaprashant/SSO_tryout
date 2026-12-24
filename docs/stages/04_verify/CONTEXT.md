# Stage 04: Verify (L2 · Stage Contract)

**One job:** manually verify the change against acceptance criteria and the
design system, then ask the human for the acceptance decision.

## Inputs

| Source | File / Location | Section / Scope | Why |
|---|---|---|---|
| L4 working | docs/stages/01_plan/output/plan.md | Manual checks section | Checks promised in the plan |
| L4 working | docs/stages/03_test/output/test-report.md | result summary | Evidence automated tests pass |
| L3 reference | docs/_config/requirements.md | §8 Acceptance Criteria + cited FRs | Pass conditions |
| L3 reference | docs/_config/environment.md | §2 Commands | Serve / curl commands |
| L3 reference | docs/_config/design-system.md | §11 checklist (UI work only) | Visual/accessibility checks |
| L3 reference | docs/_config/testing.md | §4 Definition of Done | Completion checklist |
| App code | public/, templates/ | changed routes/pages | What to exercise |

## Process

1. Start the server if needed: `php -S localhost:8000 -t public`.
2. Run each manual check from the plan with curl/browser (cookies, redirects,
   CSRF, ownership, error states).
3. For UI work, walk the design-system §11 checklist.
4. Clean up manual test users, notes, and uploads; leave no leftovers.
5. Record commands and results, then present the acceptance decision.

## Outputs

| Artifact | Location | Format |
|---|---|---|
| Verification report | docs/stages/04_verify/output/verification.md | Markdown: check, command, expected, actual, pass/fail |

## Done when

- [ ] Every plan check executed and recorded with evidence.
- [ ] No leftover test data or files.
- [ ] Human approved acceptance (gate to `05_document`).

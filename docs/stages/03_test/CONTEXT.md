# Stage 03: Test (L2 · Stage Contract)

**One job:** prove the new behavior with automated tests in the project's
custom zero-dependency runner.

## Inputs

| Source | File / Location | Section / Scope | Why |
|---|---|---|---|
| L4 working | docs/stages/01_plan/output/plan.md | Tests section | Tests promised in the plan |
| L4 working | docs/stages/02_build/output/build-notes.md | deviations / open issues | What actually changed |
| L3 reference | docs/_config/testing.md | §1 Principles, §2 Runner design, §4 Definition of Done | Test conventions and isolation |
| L3 reference | docs/_config/requirements.md | FR rows cited by the plan | Expected behavior |
| App code | tests/ | existing `*Test.php` | Match existing test style/helpers |

## Process

1. Add focused tests to the matching `tests/*Test.php`; names describe the
   expected outcome.
2. Use the test database (`basic_php_app_test`) and `storage/test-uploads/`
   only; never touch dev data.
3. Run `php tests/run.php`; fix failures before proceeding.
4. Confirm existing tests still pass (no regressions).
5. Write the test report.

## Outputs

| Artifact | Location | Format |
|---|---|---|
| Tests | tests/*Test.php | PHP test cases |
| Test report | docs/stages/03_test/output/test-report.md | Markdown: command, pass/fail counts, failures, notes |

## Done when

- [ ] New behavior covered by tests; suite exits 0.
- [ ] No regressions; report written.
- [ ] Gate to `04_verify`.

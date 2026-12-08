# Milestone 4 submission checklist

## Feedback from Milestone 3

| Feedback item | What we changed | Where |
|---|---|---|
| Feedback not yet released | No instructor feedback was available during preparation. Address any feedback released later in the next milestone. | UCedusphere Milestone 3 activity |

## Implementation prepared in this repository

- [x] Customer menu search (name and description)
- [x] Nine PHPUnit unit tests authored in `tests/unit/`
- [x] PHPUnit configuration and `composer test` command documented
- [x] Three additional idempotent sample food records in `database/03_seed_m4.sql` (10 food records total after the main SQL)
- [x] Two JSON read endpoints in `api/`
- [x] Staff must explicitly confirm payment before an order can be completed
- [x] Actual Result and Status columns added to `docs/test-cases.xlsx`
- [x] Defect Issue template added to `docs/DEFECT_ISSUE_TEMPLATE.md`

## Still required before submission

- [ ] Import the main database SQL and `database/03_seed_m4.sql` on the target lab PC
- [ ] Run `composer install` and `composer test`; save a genuine screenshot of the passing PHPUnit run in `evidence/`
- [ ] Manually execute every functional test case; fill Actual Result and Status
- [ ] Save labeled screenshots for every failed test and at least five passed tests
- [ ] Update every RTM requirement status using the executed test evidence
- [ ] Create at least three GitHub Issues for defects actually reproduced; apply `defect` label and attach screenshots
- [ ] Create `FP-M4-G<group number>.pdf` with the evidence and results summary
- [ ] Commit and push all work, then create and push tag `m4`

Do not mark the unchecked items complete until the corresponding work has actually been performed.

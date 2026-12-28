# Payroll Run Creation Audit

Audit date: 28 December 2026, at commit `8b9af4c`. No application source was changed. Line numbers refer to that commit.

## Status

| Finding | Status |
|---|---|
| 1 and 3 | Fixed after this audit. Submission of a regular run now requires every active employee to be included or excluded with a reason, and Compute skips exclusions. |
| 2 | Fixed after this audit. A new period rebuilds assignment-based lines from the assignments effective now and flags hand-entered ones. Runs created before the fix keep their copied amounts. |
| 11 | Fixed after this audit. Percentage lines are added once payable days give a basic pay and follow later changes to it, unless the amount was typed or cleared by hand. Lines already missing from a saved draft are not added back. |
| 4 and 5 | Fixed after this audit. Only runs that were never submitted can be deleted; others are cancelled with a reason and keep their history. Deleting or cancelling a replacement restores the original. Originals stranded before the fix are not repaired. |
| 8 | Fixed after this audit. A new period leaves payable days and the input reference blank, and marks copied lines and the LBP amount to be checked. Replacements keep the reviewed values. |
| 9 | Fixed after this audit. The dropdown uses the run number. |
| 7 | Fixed after this audit. The source is the run for the latest earlier period, then the latest finalized. |
| 10 | Fixed after this audit. The source run and replacement reason are stored, logged and shown on the run page. Reasons for replacements made before the fix are only in the audit log. |
| All others | Open |

The findings below describe the code as audited. Two limits remain from the fix: the check runs at submission only, and employees already omitted from a finalized run still cannot be paid through the app.

## Verdict

The approval controls are solid, but creating a new month's run can produce wrong payroll without any warning. A new hire can be left out, and new or changed allowances and loans can be ignored. Fix findings 1 and 2 before using this with real payroll.

## Scope and method

Covered: the new run form, `PayrollRunController`, `PayrollRunRequest`, carry-forward from a previous run, computation, duplicate checks, deletion and replacement of runs, and the related models and migrations.

Findings 1–9 and the query counts were reproduced with temporary PHPUnit tests on a disposable MySQL 8.4 database. Finding 10 comes from reading the code. The temporary tests are not part of the repository.

**Not tested:** clicking through the UI in a browser, timing a large payroll, and checking the tax and contribution rates. `StatutoryConfigSeeder` marks those rates as placeholders, so check them before production.

## How a run is created

1. `PayrollRunController::store` locks payroll processing, checks that the period is open and assigns the next run number.
2. For a regular run, it copies employees and amounts from an earlier finalized run. A replacement copies from the run it replaces.
3. **Compute**, a separate action, adds the other active employees and recalculates.
4. The officer confirms each employee's inputs, then submits.

### What already works well

- Run numbers are locked against collisions.
- A replacement requires a prior independent return or rejection.
- Preparers and submitters cannot approve their own runs.
- Copied rows must be confirmed before submission.
- Creation is logged with a full snapshot of the run.

## Findings

| # | Severity | Finding |
|---|---|---|
| 1 | Critical | New hires can be left out of a submitted run |
| 2 | Critical | New and changed assignments are ignored |
| 3 | High | Removed employees come back on recompute |
| 4 | High | Deleting a rejected run erases its history |
| 5 | High | Deleting a replacement strands the original |
| 6 | Medium | A second regular run can be created for a finalized period |
| 7 | Medium | The copy source is the most recently finalized run |
| 8 | Medium | Last month's inputs can be confirmed with one click |
| 9 | Medium | The replacement dropdown shows the wrong run number |
| 10 | Medium | The reviewer cannot see where a run came from |
| 11 | Critical | A new employee's percentage-based assignment is never applied (added after the audit) |

### 1. New hires can be left out of a submitted run (Critical)

**Where:** `app/Http/Controllers/PayrollRunController.php:106`

**What happens:** only the previous run's employees are copied. Other active employees are added only if the officer also runs Compute, and submission does not check that anyone is missing.

**Reproduce:** finalize January with one employee. Add a second active employee. Create February, confirm each copied employee and submit. The run is accepted for approval with 1 of 2 employees.

**Why fix it:** an employee goes unpaid, and the reviewer is not told anyone is missing.

**It is hard to repair afterwards.** Once the month is finalized with recurring allowances, a second regular run fails at Compute as a duplicate allowance, and the include list does not offer active employees. From the code, supplemental runs forbid basic pay and adjustments require an original payslip line. No path in the app was found that pays the omitted salary.

**Recommendation:** at submission, require every eligible employee to be either included or excluded with a documented reason.

### 2. New and changed assignments are ignored (Critical)

**Where:** `app/Http/Controllers/PayrollRunController.php:116`, `app/Services/PayrollComputationService.php:164`

**What happens:** copied employees are marked `manual_adjustments = true`, so Compute never reads their earning and deduction assignments again. Copied amounts stay at last month's values.

**Reproduce:** finalize January with a ₱2,000 allowance. End that assignment, add a ₱3,500 one from February, and add a new ₱1,500 loan deduction. Create and compute February. The allowance is still ₱2,000 and the loan is not deducted.

**Why fix it:** it causes underpayments and missed loan remittances, and it repeats every month because each run copies the last.

**Recommendation:** for a new period, rebuild assignment-based amounts from current assignments. Carry over only true manual entries, and flag them for review.

### 3. Removed employees come back on recompute (High)

**Where:** `app/Services/PayrollComputationService.php:54`

**What happens:** removal deletes the payroll line but records no exclusion on the run. Compute adds every active employee again.

**Reproduce:** compute a run with two employees, remove one with a reason, then recompute. Both are back.

**Why fix it:** an officer's documented decision is silently reversed, and someone may be paid who should not be.

**Recommendation:** store exclusions on the run, with the reason and the user, and have Compute skip them. This is the same record finding 1 needs.

### 4. Deleting a rejected run erases its history (High)

**Where:** `app/Http/Controllers/PayrollRunController.php:223`, `app/Services/PayrollApprovalService.php:89`, `database/migrations/2026_01_01_000029_create_payroll_approvals_table.php`

**What happens:** returned and rejected runs can be deleted, and approval records are deleted with them. The `PAYROLL_REJECTED` audit entry does not include the reviewer's remarks. (`PAYROLL_RETURNED` does.)

**Reproduce:** submit a run, reject it with a reason, then delete it. Approval records go from 2 to 0, and the rejection reason is nowhere in the audit log.

**Why fix it:** auditors need to see who rejected a payroll and why.

**Recommendation:** allow deletion only for drafts that were never submitted, cancel the others, and log the rejection remarks.

### 5. Deleting a replacement strands the original (High)

**Where:** `app/Http/Controllers/PayrollRunController.php:223`

**What happens:** creating a replacement cancels the original. Deleting the replacement does not restore it.

**Reproduce:** return a run, create its replacement, then delete the replacement. The original stays `CANCELLED` and cannot be edited or replaced again.

**Why fix it:** the reviewed inputs become unusable.

**Recommendation:** restore the original's previous status when its replacement is deleted, and log the change.

### 6. A second regular run can be created for a finalized period (Medium)

**Where:** `app/Http/Controllers/PayrollRunController.php:68`

**What happens:** creation does not check for duplicates. The run fails later, at Compute or when inputs are entered. The warning on the form is advisory only.

**Reproduce:** finalize January, then create another regular run for January. It is created, and entering its inputs is rejected as duplicate basic salary.

**Why fix it:** it wastes work and leaves dead drafts.

**Recommendation:** block it at creation, but only after there is a way to pay an omitted employee (finding 1).

### 7. The copy source is the most recently finalized run (Medium)

**Where:** `app/Http/Controllers/PayrollRunController.php:101`

**What happens:** the source is ordered by `finalized_at`, not by period.

**Reproduce:** finalize January and February, with January's finalization time the later one. Create March. It copies January.

**Why fix it:** a late finalization makes the next month copy outdated amounts.

**Recommendation:** order by the source period's end date, then by finalization time.

### 8. Last month's inputs can be confirmed with one click (Medium)

**Where:** `app/Http/Controllers/PayrollRunController.php:112`

**What happens:** payable days, the input reference and the LBP deduction are copied. **Confirm & Save** accepts them as they are.

**Reproduce:** finalize January, create February and confirm the copied employee. The line is computed with January's days, DTR reference and LBP amount.

**Why fix it:** old attendance can be certified as current.

**Recommendation:** leave payable days and the reference blank, and mark the LBP amount as needing review. `PayrollRunCarryForwardTest` currently expects the reference to be copied, so this is a deliberate behaviour change and that test needs updating.

### 9. The replacement dropdown shows the wrong run number (Medium)

**Where:** `resources/views/payroll-runs/create.blade.php:50`

**What happens:** the label puts the database ID after "Run #". Other screens use `run_number`.

**Reproduce:** return run #1 of a period whose database ID is 15. The dropdown shows "Run #15".

**Why fix it:** an officer may replace the wrong run.

**Recommendation:** use `run_number`.

### 10. The reviewer cannot see where a run came from (Medium)

**Where:** `app/Http/Controllers/PayrollRunController.php:95`, `resources/views/payroll-runs/show.blade.php`

**What happens:** the copy source is not stored or logged. The run page does not show which run was replaced or why.

**Why fix it:** reviewers cannot check what they are approving.

**Recommendation:** store the source run and show it, with any replacement link and reason, on the run page.

### 11. A new employee's percentage-based assignment is never applied (Critical, found while fixing finding 2)

**Where:** `app/Services/PayrollComputationService.php` (assignment seeding), `app/Http/Controllers/PayrollDetailController.php` (`update`)

**What happens:** Compute runs before payable days are entered, so basic pay is zero and a percentage line comes to zero and is skipped. Saving the days marks the detail as manually adjusted, so the line is never added.

**Reproduce:** give a new employee a 10% allowance, compute the run, enter 22 payable days and save. There is no allowance line, Recompute does not add it, and the run can be submitted.

**Why fix it:** the employee is underpaid, or under-deducted, with no warning. It must be fixed before or with finding 8, which would blank payable days and cause the same thing for copied employees.

## Lower priority

- **Closed periods** appear in the form's dropdown and are only rejected on submit. List open periods only.
- **Compute speed:** 609 queries for 10 employees and 2,349 for 40, about 58 per employee. At 500 employees that is roughly 29,000 queries in one web request (extrapolated, not timed). Load rates and tax brackets once, or queue the job.
- **Separation of duties** (from reading the code): approval checks only the creator and submitter. A custom role with both prepare and approve permissions would let someone who only entered inputs approve them.
- **Blocked creation attempts** are logged without the period or run type.
- **Structure:** move the creation logic out of the controller into a service while fixing the above.

## Suggested order

1. Findings 1 and 3 together, since both need a record of who is in or out.
2. Finding 2, then 8, as they change the same copying code.
3. Findings 4 and 5.
4. The rest.

Start each fix with a failing test that follows the reproduction steps above.

## Open question

How should the office pay an employee who was left out of a finalized run: through a second regular run, or through an adjustment? The answer decides how findings 1 and 6 are fixed.

# Payroll Register, Payslips & Reports (Stage 8)

**Stage:** 8 of the development plan
**Status:** Implemented for the mock-defense build
**Related:** `payroll-computation-engine.md`, `payroll-approval-workflow.md`, `payroll-computation-design.md` §9

---

## 1. Scope

| Feature | Route | Model |
|---|---|---|
| Payroll register (view) | `GET /payroll-runs/{run}/register` | `PayrollDetail` |
| Register PDF download | `GET /payroll-runs/{run}/register/download` | `GeneratedReport` |
| Payslips list | `GET /payroll-runs/{run}/payslips` | `Payslip` |
| Generate payslips | `POST /payroll-runs/{run}/payslips/generate` | `Payslip` |
| Payslip view (printable) | `GET /payslips/{payslip}` | `Payslip` |
| Reports hub | `GET /reports` | `GeneratedReport` |
| Payroll summary | `GET /payroll-runs/{run}/summary` | `PayrollDetail` |

---

## 2. Payroll register

The register reproduces the client's column layout, built dynamically from the run's
details:

`Office · Employee Number · Name · Position · Gross Salary · <each active earning type> ·
Total Compensation · Withholding Tax · GSIS Contrib. · PhilHealth Contrib. ·
Pag ibig Contrib. · <each active non-statutory deduction type> · TOTAL DEDUCTIONS ·
NTHP Before LBP · LBP Loan Deduction · Net Take Home Pay`

- Earning amounts are grouped by snapshot name; deduction amounts by **deduction type id**
  (so same-named types such as the two `MPL` entries stay distinct, labelled with their
  category).
- A totals row sums every monetary column.
- **Save as PDF** downloads the table only, under a municipality heading, on long bond paper
  (8.5 × 13 in) in landscape, sizing the text so every column fits, and records a `generated_reports` row.

---

## 3. Payslips

- **Generated only for `FINALIZED` runs.** Generation creates one `Payslip` per detail that
  lacks one (or regenerates a withdrawn one), numbered `PS-<YYYYMM>-<employee_number>`,
  and publishes it immediately (`publication_status = PUBLISHED`, `published_at`).
- Payslips print two to an A4 portrait sheet (one per half) from **Print all**. The location and
  signing officer come from System settings; net pay is also shown split into two quincenas.
- The **payslip view** is a printable document (separate `layouts/print`) showing earnings,
  deductions, NTHP, LBP, net pay, and employer contributions.
- Returning or rejecting payroll sets `publication_status = WITHDRAWN`.

---

## 4. Reports

- **Reports hub** lists download history and payroll runs with quick links to their
  register and summary.
- **Payroll summary** aggregates gross / deductions / net by department, with a grand-total
  footer and a link to the register.

---

## 5. Authorization

| Action | Permission |
|---|---|
| View register, payslips, reports, summary | `payroll.view` |
| Download register PDF | `reports.export` |
| Generate payslips (published on generation) | `reports.generate` |

The default Viewer receives `payroll.view` and `reports.export`, allowing existing
report/payslip reads and the register PDF.
Payslip generation requires `reports.generate`, which the default Viewer
does not receive.

---

## 6. UI

- The run page has **Register**, **Payslips**, and **Summary** links once details exist.
- The **Reports** link appears in the Payroll sidebar section.
- The payslip page is print-optimized (`window.print()` button; sidebar-free layout).

---

## 7. Tests

`tests/Feature/PayrollOutputTest.php`:

- Register renders employee rows.
- Payslips cannot be generated for a draft run.
- Payslips generate for a finalized run, are published immediately, and render.
- A user without `payroll.view` cannot open the register.

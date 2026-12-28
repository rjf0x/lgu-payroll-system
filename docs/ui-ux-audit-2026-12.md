# UI/UX Audit: LGU Blockchain Payroll System

Audit date: 28 December 2026. No application source was changed.

## How this audit was done

- Read the layouts, shared components, page views, stylesheet and front-end scripts.
- Ran the app on a separate throwaway database with the demo workflow data (8 employees; Draft, Pending, Returned and Finalized runs) and used it as Administrator, Payroll Officer, Approver and Viewer.
- Rendered pages in Firefox (headless) at 390, 768, 1024, 1366 and 1920 px, with extra width checks on the payroll run table. Generated the register PDF and browser print output.
- Used the UI UX Pro Max priority categories as the checklist.

**Not tested:** Chrome or Edge, a screen reader, a full keyboard-only task run, real users, large payrolls (hundreds of rows), and a live versioned blockchain registration (that screen was reviewed from source only).

This builds on `docs/ui-ux-improvement-plan.md`. Its delivered work is largely present. Some things it treats as settled still have gaps, listed below.

---

## 1. Overall UX assessment

The foundation is sound. The problems are concentrated in four places: **wide payroll data, printed documents, errors reported late, and inconsistent protection for destructive actions.**

| Dimension | Assessment | Summary |
|---|---|---|
| Visual design | Good | Consistent navy palette and typography. Cards, labels and page headers drift between pages. |
| Usability | Needs work | Key payroll columns and actions are off-screen at common laptop widths. |
| Information architecture | Good | Menu grouping is logical. Some naming and wayfinding gaps. |
| Data presentation | Needs work | Register PDF lacks identifying information; raw system values appear in the UI. |
| Accessibility | Good, partly verified | Sampled contrast, form labels and focus visibility passed. Small targets and text remain. |
| Enterprise UX | Mixed | Strong payroll confirmations and honest verification wording; weak delete confirmations. |
| Responsive | Adequate | No page-level horizontal overflow. Tables rely on sideways scrolling; phone header is tall. |

### Keep these

- Shared form fields with linked errors and a focused error summary.
- Payroll confirmation dialog showing period, run, employee count and net pay, with focus on Cancel.
- Stage progress with separation-of-duties guidance.
- Skip link, visible focus, reduced-motion support, mobile drawer focus handling.
- Honest wording about simulated versus real blockchain evidence.
- Tabular figures and a well-composed two-per-sheet payslip.

---

## 2. Existing design system analysis

**Stack:** Tailwind v4 tokens in `resources/css/app.css`, Blade components, Alpine for alerts, DomPDF for the register.

| Element | Current state |
|---|---|
| Color | `navy #0F2742`, `brand #1D4E89`, `gold #D4A843`, `canvas #F8FAFC`, `ink #1E293B`, `muted #64748B`, `line #E2E8F0`, plus success, warning, danger, info, verified, returned and unverified with soft/border/ink variants |
| Type | Lexend (headings), Source Sans 3 (body). Fira Code is declared for monospace but not bundled, so a fallback renders |
| Controls | `ui-button` variants at 40px (36px compact), `ui-field` at 44px minimum |
| Containers and data | `ui-card`, `ui-table` (scroll box capped at 36rem, optional sticky first column, compact), `ui-status-badge`, `ui-eyebrow` |
| Components | Page header, breadcrumbs, table, status, action menu, confirmation dialog, form fields, error summary, toasts, dashboard stat/action, payroll progress |

**Inconsistencies found**

- Many pages hand-build cards with utility classes instead of using `x-card`.
- Three different styles for definition-list labels.
- Some pages use `x-page-header`; others build their own header block.
- The peso sign appears on some money views and not others; monospace is applied to some money columns only.
- Several date formats.
- Status badges are bypassed on payslips and the anchor detail.
- Table cell utilities are repeated per page although the table classes already cover them.

---

## 3. Page-by-page UX audit

Complexity: **Low** = one template or CSS rule. **Medium** = several templates or a shared component. **High** = query changes or structural rework. **†** = needs a small controller change to supply data; it does not change payroll rules, but it falls outside your "no backend" constraint, so it is your call.

### 3.1 Shared shell and components

**UX-01 · Header, login, register, reports** · High · Low
- **Problem:** The header, login page and register hard-code "Basey, Samar". The sidebar, reports and payslips use the organization name setting, seeded as "Local Government Unit". One printed report shows both.
- **Why it matters:** Official documents that name the organization two ways look unreliable.
- **Recommendation:** Drive every instance from the organization setting, and set it correctly.
- **Benefit:** One identity across screen and print.

**UX-02 · App header, tablet and phone** · Medium · Low
- **Problem:** The sticky header is 131–163px at 768/1024px and 172–188px on a 390×844 phone, about 22% of the screen.
- **Why it matters:** It permanently takes space from payroll data.
- **Recommendation:** On small screens use one row (menu, short title, overflow menu) and let the title scroll away.
- **Benefit:** More rows visible.

**UX-03 · Breadcrumbs** · Medium · Low
- **Problem:** Run pages show only "Payroll Run". Edit Payroll Detail has no crumb back to its run; the way back is Cancel at the bottom.
- **Why it matters:** Users lose their place when correcting several employees.
- **Recommendation:** Add period and run number as a linked crumb on edit, register, payslip and report pages.
- **Benefit:** One-click return and clear context.

**UX-04 · Labels across tables, filters and detail pages** · Medium · Medium
- **Problem:** Stored values appear as-is: `MONTHLY`, `REGULAR`, `FEMALE`, `PENDING APPROVAL`, `ANCHORED`, `payroll_runs #4`, category and audit action codes.
- **Why it matters:** It reads as a database view and makes scanning harder.
- **Recommendation:** One shared display-label map; keep stored values unchanged.
- **Benefit:** Consistent, plain language.

**UX-05 · Delete and archive actions** · High · Medium
- **Problem:** Deleting a schedule with all its steps, a user, department, position, employment record, compensation profile or grade step, archiving an employee, and removing an employee from a run use the browser's plain confirm box. Most messages do not name the record.
- **Why it matters:** It is easy to confirm the wrong record.
- **Recommendation:** Use the existing confirmation dialog, naming the record and the consequence.
- **Benefit:** Fewer irreversible mistakes.

**UX-06 · Confirmation dialog** · Medium · Low
- **Problem:** Delete and Reject use the same blue "Confirm" button with a check icon as Approve.
- **Why it matters:** The final click gives no warning that the action is destructive.
- **Recommendation:** Pass a verb and variant: "Delete run" (red), "Reject payroll" (red), "Approve payroll".
- **Benefit:** The last step says what will happen.

**UX-07 · Row action menus** · Medium · Low
- **Problem:** A single View or Open action is often hidden behind a ⋮ menu, and the record name is not a link (runs, departments, positions, users, reports).
- **Why it matters:** Extra click and poor discoverability.
- **Recommendation:** Link the record name; keep the menu only for two or more secondary actions.
- **Benefit:** Faster navigation.

**UX-08 · Table row headers (most visible in the deductions report)** · Medium · Low
- **Problem:** The `.ui-table th` rule also styles row headers, so employee and deduction names appear as small, grey, spaced capitals, like column headings.
- **Why it matters:** The key identifier is the faintest text in the row.
- **Recommendation:** Style only `thead th` this way; give `tbody th` and `tfoot th` body styling.
- **Benefit:** Readable names on screen and in print.

**UX-09 · Result count message** · Low · Low
- **Problem:** "No matching records. Try changing or resetting the filters" appears on sections that have no filters (payroll registrations, download history).
- **Why it matters:** It tells the user to do something impossible.
- **Recommendation:** Let each section supply its own empty message.
- **Benefit:** Accurate guidance.

**UX-10 · Employees table hint** · Low · Low
- **Problem:** "Scroll within the table to see all columns" shows even when all columns fit.
- **Why it matters:** Irrelevant instructions train users to ignore text.
- **Recommendation:** Show it only when the table overflows.
- **Benefit:** Less noise.

**UX-11 · Small text and targets (accessibility)** · Low · Low
- **Problem:** Header eyebrow is 10.9px and sidebar organization name 11.2px. Employee name links on phones (20px high), audit event links (25×20) and "Change notes" (21px) are small.
- **Why it matters:** Harder to read and tap; several are under 24px in one dimension.
- **Recommendation:** 12px minimum text; pad small links to at least 24px, ideally 44px on touch.
- **Benefit:** Easier reading and fewer mis-taps.

**UX-12 · Header bell icon** · Low · Low
- **Problem:** A bell opens "Activity shortcuts", not notifications.
- **Why it matters:** The icon promises alerts that do not exist.
- **Recommendation:** Use a shortcuts or list icon.
- **Benefit:** Predictable control.

**UX-13 · Wide list tables at 1366px** · Medium · Low
- **Problem:** Actions are cut off on Employment Records and partly on Payroll Periods; the last column is clipped on Tax Brackets and Audit Trail.
- **Why it matters:** Users may not know an action exists.
- **Recommendation:** Keep the actions column sticky on the right, or merge secondary columns.
- **Benefit:** Actions always visible.

### 3.2 Payroll runs list and creation

**UX-14 · New Payroll Run** · High · Medium †
- **Problem:** I created a second Regular run for a period that already had a Finalized run, then computed it for all 8 employees. Neither step warned about the duplicate. The code shows a duplicate check that blocks at submission and approval.
- **Why it matters:** The officer can prepare and confirm a whole payroll before learning it cannot proceed.
- **Recommendation:** Show existing runs for the selected period on the form and warn before creating. Leave the current guard as it is.
- **Benefit:** No wasted preparation.

**UX-15 · Run list filter** · Medium · Low (period filter †)
- **Problem:** The status list submits as soon as the selection changes, and there is no period search.
- **Why it matters:** Keyboard users can trigger a reload while moving through options (WCAG 3.2.2).
- **Recommendation:** Add an Apply button, as Reports does, and a period filter.
- **Benefit:** Predictable filtering.

**UX-16 · Pending Approvals** · Medium · Medium †
- **Problem:** The menu says "Pending Approvals" but the page is titled "Monthly Payroll Runs". Rows show no net pay or submission date.
- **Why it matters:** The approver cannot confirm where they are or prioritize.
- **Recommendation:** Title the filtered view "Pending Approvals" and add net pay, submitter and date.
- **Benefit:** Faster review triage.

### 3.3 Payroll run detail

**UX-17 · Employee breakdown table** · **Critical** · Medium
- **Problem:** Hidden columns by window width: 1280px hides Net pay before LBP, LBP deduction, **Net Pay** and **Actions**; 1366–1440px hides LBP deduction, Net Pay and Actions; 1536px hides Net Pay and Actions. All show only at 1920px. The horizontal scrollbar sits at the bottom of an inner scroll box.
- **Why it matters:** An approver can review a payroll without seeing net pay; an officer may not find Edit or Confirm.
- **Recommendation:** Keep Net Pay and Actions sticky on the right, narrow the inputs column, and merge LBP columns into an expandable row or an optional "all columns" view.
- **Benefit:** The decisive figure and action are always visible.

**UX-18 · Run page layout** · Medium · Medium
- **Problem:** Payroll actions sit below the full employee table. Run identity and status repeat several times, and non-editable rows each show a "Read Only" badge.
- **Why it matters:** The next step is far from the totals, and repetition hides it.
- **Recommendation:** Put the primary action beside totals and status; drop the Actions column when nothing is actionable.
- **Benefit:** Clear next step, less clutter.

**UX-19 · Browser print of the run page** · Medium · Low
- **Problem:** Printing this page stacks money headings and amounts one character per line, across five pages.
- **Why it matters:** Staff pressing Ctrl+P get an unusable and easily misread document.
- **Recommendation:** Hide the breakdown in print and point to the Register, or give it a landscape print layout.
- **Benefit:** No garbled printouts.

**UX-20 · Breakdown on tablet and phone** · Medium · Medium
- **Problem:** At 390px only name and inputs are visible; at 768px the view stops at Gross.
- **Why it matters:** Net pay needs sideways scrolling per review.
- **Recommendation:** Below tablet width, show a summary row per employee (name, status, net pay) that expands.
- **Benefit:** Usable review on small screens.

### 3.4 Edit payroll detail

**UX-21 · Confirmation checkbox and save bar** · High · Low
- **Problem:** At 1366×768 the required "I confirm…" checkbox is below the fold while the sticky Save & Recompute button is always visible.
- **Why it matters:** Users press Save before seeing what they must attest.
- **Recommendation:** Place the checkbox in the sticky bar, next to the button.
- **Benefit:** Attestation is seen, with fewer blocked submissions.

**UX-22 · "Remove employee from run" and employee "Archive"** · Medium · Low
- **Problem:** Both destructive forms are permanently open on ordinary editing and detail screens.
- **Why it matters:** They compete with routine work.
- **Recommendation:** Collapse into a clearly labelled section at the bottom.
- **Benefit:** Less accidental activation.

**UX-23 · Editing forms** · Medium · Low
- **Problem:** No unsaved-changes warning; navigation links discard edits silently.
- **Why it matters:** Payroll adjustments can be lost or assumed saved.
- **Recommendation:** Warn when leaving a changed form.
- **Benefit:** No silent loss.

### 3.5 Payroll register and printed documents

**UX-24 · Register PDF** · **Critical** · Low
- **Problem:** The PDF has only "Municipality of Basey, Samar" and the table: no payroll period, run number, pay date, status, generation date, page number or signature blocks. It can also be downloaded while a run is still pending.
- **Why it matters:** A printed register cannot be tied to a payroll, and a draft looks the same as a final one.
- **Recommendation:** Add a header with period, run, pay date and status; mark non-final copies "NOT FINAL"; add page numbers. Confirm required certification blocks with the Accounting Office.
- **Benefit:** Traceable, trustworthy official copies.
- **Note:** If this layout mirrors an official office template, check that before changing it.

**UX-25 · Register on screen** · High · Medium
- **Problem:** 18 columns, about 3,980px in a 988px area; the employee name does not stay in view on desktop. A developer-style note ("identifiers distinguish components…") sits against the table.
- **Why it matters:** Figures cannot be matched to people while scrolling.
- **Recommendation:** Freeze the name column at all widths, group headings (Earnings, Deductions, Employer share) and rewrite the note.
- **Benefit:** Reliable cross-checking.

**UX-26 · Summary and deductions printing** · Low · Low
- **Problem:** In Firefox, the deductions report leaves a section heading at a page bottom and only a header and total on the last page; the summary adds a blank second page.
- **Why it matters:** Split sections are easy to misread.
- **Recommendation:** Keep headings with tables and totals with rows; remove the trailing space. Verify in Chrome too.
- **Benefit:** Clean filing copies.

### 3.6 Payslips

**UX-27 · Generate and publish** · Medium · Low
- **Problem:** One click publishes immediately with no confirmation. Afterwards the same primary button remains.
- **Why it matters:** Users cannot tell whether pressing again is safe or needed.
- **Recommendation:** Confirm with the employee count; after generation show "Published on …" and demote the button.
- **Benefit:** Clear state, no accidental publishing.

**UX-28 · Payslip list** · Low · Low
- **Problem:** No total, no currency marker, a custom status pill, an empty Actions column before generation, and no specific reason when generation is disabled.
- **Why it matters:** Harder to reconcile with the register.
- **Recommendation:** Add total and PHP label, use `x-status`, hide the empty column, state the reason.
- **Benefit:** Consistent and reconcilable.

### 3.7 Reports

**UX-29 · Name ordering and identifiers** · Low · Low †
- **Problem:** Deductions breakdowns sort by first name; the employee list sorts by last name but shows first name first. Internal IDs such as "[Deduction #2]" appear in headings.
- **Why it matters:** Cross-checking lists is slow and the order looks random.
- **Recommendation:** Sort by last name everywhere, show "Last, First", and show IDs only to separate same-named items.
- **Benefit:** Faster reconciliation.

### 3.8 Verification and audit trail

**UX-30 · Audit event detail** · High · Medium
- **Problem:** Changes appear as two columns of raw JSON; one payroll event renders about 12,500px tall.
- **Why it matters:** An auditor cannot quickly see what changed, which undermines the audit feature.
- **Recommendation:** Show a changed-fields table (field, before, after), grouped by employee, with raw JSON collapsed.
- **Benefit:** Auditable in seconds.

**UX-31 · Anchor detail and report history** · Low · Low
- **Problem:** A literal "?" appears where a separator was intended ("? Last checked", `blockchain/show.blade.php:16`; also `reports/index.blade.php:57`).
- **Why it matters:** It looks like missing or corrupted data on an integrity screen.
- **Recommendation:** Restore the separator.
- **Benefit:** Restores confidence; very quick fix.

**UX-32 · Payroll Verification** · Low · Low
- **Problem:** "Legacy anchors" and `simulated:LGU-Simulated-Network` are technical terms; the hash column is clipped.
- **Why it matters:** Non-technical users cannot judge what the record proves.
- **Recommendation:** "Earlier proofs", "Simulated (local only)", truncated hash with copy button. Keep the scope warnings.
- **Benefit:** Clearer evidence.

### 3.9 Employees, records and setup

**UX-33 · Employee and employment selectors** · Medium · Medium
- **Problem:** Compensation, assignment, employment record and user forms list everyone in a plain dropdown with no search.
- **Why it matters:** Slow and error-prone as staff numbers grow.
- **Recommendation:** Searchable selector built with existing Alpine, or preselect from the employee page.
- **Benefit:** Right person, faster.

**UX-34 · Setup and record lists** · Medium · High †
- **Problem:** Departments, positions, employment records, compensation, assignments, types, brackets, rates and users have no search or filter.
- **Why it matters:** Records are found only by paging.
- **Recommendation:** Add one shared search/filter pattern, starting with records and users.
- **Benefit:** Faster lookup.

**UX-35 · Tax bracket and contribution forms** · Medium · Low
- **Problem:** Rates are entered as decimals ("0–1") but lists show percentages.
- **Why it matters:** Users must convert; 5 is rejected and 0.5 means 50%.
- **Recommendation:** Show a live percentage preview beside the field. A percent input would need request changes.
- **Benefit:** Fewer statutory rate errors.

**UX-36 · Earning, deduction and rate forms** · Medium · Medium
- **Problem:** Category, tax type, pay frequency and contribution type are free text with code-like placeholders.
- **Why it matters:** Spelling variants split categories.
- **Recommendation:** Suggest existing values (datalist) or a select where the set is fixed.
- **Benefit:** Consistent data.

**UX-37 · Employment record form** · Medium · Low
- **Problem:** Help text says to choose a position "within the selected department", but the position list is not filtered.
- **Why it matters:** Users can pick a mismatched position while trusting the form.
- **Recommendation:** Filter the list, or show each option's department and fix the text.
- **Benefit:** Accurate appointments.

**UX-38 · Compensation profile form; grade step list** · Low · Low
- **Problem:** Grade Step and Basic Rate are not marked required. The "+ Add Grade Step" button shows a plus icon and a plus sign.
- **Why it matters:** Requirements appear only after submitting.
- **Recommendation:** Toggle the required marker with the basis; remove the extra "+".
- **Benefit:** Fewer failed submissions.

**UX-39 · Employee form** · Low · Low
- **Problem:** Identity, personal, contact and address fields form one ungrouped grid.
- **Why it matters:** Harder to scan against source documents.
- **Recommendation:** Add two or three labelled field groups.
- **Benefit:** Faster, more accurate entry.

### 3.10 Dashboard

**UX-40 · Role dashboards** · Low · Low
- **Problem:** A large welcome block, repeated role labels, shortcuts that duplicate the menu, and jargon ("Manage the control plane"). The admin page is about 2,200px tall.
- **Why it matters:** Current payroll work sits far down the page.
- **Recommendation:** Remove the jargon, shrink the welcome block, move pending work and recent runs up.
- **Benefit:** Work visible on arrival.

---

## 4. Prioritized UX issues

40 issues: 2 Critical, 6 High, 20 Medium, 12 Low.

| Priority | ID | Issue | Complexity |
|---|---|---|---|
| Critical | UX-17 | Net Pay and actions hidden on laptops | Medium |
| Critical | UX-24 | Register PDF lacks identifying information | Low |
| High | UX-21 | Attestation checkbox hidden | Low |
| High | UX-01 | Inconsistent organization identity | Low |
| High | UX-05 | Weak delete/archive confirmations | Medium |
| High | UX-14 | Duplicate run warned too late | Medium † |
| High | UX-25 | On-screen register unreadable | Medium |
| High | UX-30 | Audit detail is raw JSON | Medium |
| Medium, low effort | UX-02, 03, 06, 07, 08, 13, 15, 19, 22, 23, 27, 35, 37 | Navigation, clarity, safety | Low |
| Medium, larger | UX-04, 16, 18, 20, 33, 34, 36 | Labels, approver flow, small screens, selection | Medium–High |
| Low | UX-09, 10, 11, 12, 26, 28, 29, 31, 32, 38, 39, 40 | Polish and consistency | Low |

### Preferences, not usability defects

These are optional and are not counted above:

- Breadcrumbs at 22px compete with page titles. You enlarged them deliberately; the measurable effect is wrapping on phones.
- The large empty navy panel on the login page.
- The prominence of the Besu node status in every header. It reports connectivity only, not payroll verification.

### Outside UI scope

Each login and logout is written to the audit log **twice**: the subscriber is registered both by auto-discovery and by `Event::subscribe` in `AppServiceProvider.php`. It clutters the audit trail. This is a backend fix and was not made.

---

## 5. Recommended design improvements

1. **Money first.** Net pay and the next action stay visible at every width.
2. **Self-identifying documents.** Every printout states organization, period, run, status, date and page.
3. **Warn early.** Surface blocking conditions when work starts.
4. **One way to destroy.** A single dialog with the record name and a matching verb.
5. **Plain language.** No stored codes, internal IDs or raw JSON as the default view.
6. **Progressive detail.** Summary first, full breakdown on demand. Keep every existing column reachable.

---

## 6. Proposed design system improvements

No new dependencies.

| Proposal | What it standardizes | Addresses |
|---|---|---|
| `x-money` | Peso/PHP labelling, two decimals, alignment, one font | UX-28 and money inconsistencies |
| Status and label map | Display text for every stored value, used with `x-status` | UX-04, 28, 32 |
| Table options | Sticky right actions, frozen name column, correct row headers, column priority | UX-08, 13, 17, 25 |
| Confirmation variants | Verb label, danger style, record context | UX-05, 06 |
| Print header | Organization, period, run, status, date, page | UX-01, 24, 26 |
| Definition list, card and page header | One label style, `x-card`, `x-page-header` everywhere | Visual drift |
| Date format rule | One date and one date-time format | Mixed formats |
| Minimum sizes | 12px text, 24px targets (44px touch) | UX-11 |

Also either bundle Fira Code or remove it from the font list.

---

## 7. Recommended implementation roadmap

Each phase ends with the relevant feature tests and a visual check at 1366px and 390px.

**Phase 1 status (28 December 2026):** implemented. The findings above describe the application before these changes.

- UX-17: Net Pay and Actions are pinned from 1024px up. Phones and narrow tablets are still covered by UX-20.
- UX-24: the register PDF and browser print now carry organization, period, run, coverage, pay date, status, generation time and a NOT FINAL notice; the PDF has page numbers. Certification blocks were not added and still need confirmation with the Accounting Office.
- UX-21, UX-06, UX-31: done.
- UX-01: all screens and documents now read the organization setting. The stored value must still be set in System Settings; a new installation starts as "Local Government Unit".

**Phase 2 status (28 December 2026):** implemented.

- UX-05: every delete and archive action uses the confirmation dialog, naming the record and the consequence, with a red verb button.
- UX-14: New Payroll Run lists the runs already covering the chosen dates and warns about a second regular run. This needed one read-only query in `PayrollRunController::create`; the duplicate guard is unchanged.
- UX-22: "Archive this employee" and "Remove employee from this run" are closed sections at the foot of the page.
- UX-23: 18 editing forms ask before discarding unsaved input. The small inline forms on the payroll run page are not included.
- UX-27: publishing payslips is confirmed with the count; once all are published the page says when and the button is secondary.
- UX-37: the position list follows the selected department and each option names its department.

**Phase 3 status (28 December 2026):** implemented and tried with a 150-employee payroll in Firefox.

- UX-25: the register keeps the employee name in view, groups its columns (screen only) and has a plain-language note. Component identifiers now show only where two columns share a name, as on paper.
- UX-30: the audit event page lists changed fields, grouped by employee, with the full JSON closed below. A large recomputation is still a long list, one closed row per employee.
- UX-08: row headers read like cells.
- UX-13: actions are pinned from 768px up. Employment Records, Payroll Periods and Tax Brackets fold secondary columns and fit at 1280px and 1366px; the Audit Trail folds module and IP address.
- UX-18: payroll actions sit above the employee table; the Actions column is absent when nothing can be done.
- UX-19: the run page prints its totals and history and points to the Register for employee figures.
- UX-26: the summary prints on one page; short deduction sections stay whole and long ones repeat their name. Chrome is still to be checked.

**Phase 4 status (28 December 2026):** implemented and checked in Firefox at 1366px and 390px.

- UX-04: one label map (`App\Services\DisplayLabel`) turns stored codes into words. Stored values, filter values and the CSV export are unchanged.
- UX-03: run, register, payslip, report and payroll detail pages name the period and run in the breadcrumb.
- UX-07: record names are links, and a single action is a button instead of a menu. Employees keeps its View/Edit menu.
- UX-09, 10, 12: the filter advice appears only when filters are applied; the scroll hint only when a table overflows; the header shortcuts no longer use a bell.
- UX-15, 16†: the run list has period and status filters with an Apply button. Pending Approvals has its own title and shows net pay, submitter and submission time.
- UX-28: the payslip list has a net pay total and currency, the shared status badge, and no Actions column before publication.
- UX-29†: **partly done.** Current-record lists show "Last, First" and the deductions report sorts by surname. Payroll documents keep the saved names, and the run page, payslip list and register keep their existing row order.
- UX-32: "Earlier proofs", plain network names and a copy button for hashes. The proof classification warnings are unchanged.
- UX-38: both alternative compensation fields are marked required, and only the visible one is enforced by the browser.
- Design system: `x-money`, shared label and card styles, page headers on list pages, and no unbundled font in the font list. Minimum text and target sizes remain with Phase 5 (UX-11).

**Phase 5 status (28 December 2026): built.**

- UX-34: the eleven record and setup lists have a search box, and a status filter where records have a status. Employee search now accepts "Last, First".
- UX-20: below 1024px the payroll breakdown shows name, status and net pay per employee; **Show figures** opens the rest.
- UX-02: below 1024px the header is one row (64–67px). Below 1280px the node status is a short mark and the username moves out of the header; on phones it and Logout are in the shortcuts menu.
- UX-11: header and sidebar text is at least 12px; small table, breadcrumb and disclosure links are at least 24px, and 44px on touch devices.
- UX-33: long employee and employment dropdowns have a type-to-filter box. UX-35: rate fields show the percentage. UX-36: category and type fields suggest values already in use. UX-39: the employee form has three groups. UX-40: plainer, shorter dashboard with payroll work first; **Quick actions** was kept.
- Still open: other wide tables (register, lists, dashboard runs) scroll sideways on phones; the 44px touch sizes and screen-reader behaviour are untested.

| Phase | Goal | Issues | Notes |
|---|---|---|---|
| 1. Payroll safety | Correct review and official output | UX-17, 24, 21, 01, 06, 31 | Mostly Blade and CSS |
| 2. Error prevention | Fewer irreversible or late mistakes | UX-05, 14, 22, 23, 27, 37 | UX-14 needs a small controller change |
| 3. Reading data | Register, audit and tables | UX-25, 30, 08, 13, 18, 19, 26 | Test with a large payroll |
| 4. Consistency and wayfinding | Labels, navigation, shared components | UX-04, 03, 07, 09, 10, 12, 15, 16, 28, 29, 32, 38 | Includes design system work |
| 5. Scale and small screens | Search, selectors, responsive | UX-02, 11, 20, 33, 34, 35, 36, 39, 40 | UX-34 is the largest item |
| Validation | Confirm with people | Task timing, staff walkthrough, screen reader, keyboard-only, Chrome/Edge | Still open from the earlier plan |

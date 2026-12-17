# Payroll module — Parmis Star parity and implementation plan

## Product boundary

Payroll is an independent first-class Kargozar module. It is not a child of Accounting, HR, Sales, or Manufacturing. It owns employee/payroll records and workflows while exposing controlled integration contracts to Accounting, Treasury, Production, and other independently installable modules.

The implementation target is functional parity with the Parmis Star Payroll & Benefits module. The official product catalogue is the baseline for scope; exact screen-level parity must be verified against an available Parmis Star demo/manual before claiming a pixel- or field-identical reproduction.

## User interface and visual system

- Reproduce the Parmis Star payroll information architecture: corresponding menus, submenus, pages, forms, field groups, dialogs, list actions, reports, and workflow sequence.
- Preserve Kargozar's shared application theme: dark eggplant background (#4B0082), white text and borders, and red (#E30613) only for emphasis, destructive actions, alerts, and primary actions.
- Exception: the generated and printed employee payslip and personnel appointment/order must use a formal Iranian public-sector administrative document treatment (white paper, restrained official typography, structured tables, official-style headings, date/number fields, and signature/approval areas), not the eggplant application theme.
- Add a dedicated first-level page named «خدمات کارمندان». Its page and navigation entry are included now; its actual service catalogue and workflows remain intentionally unspecified until the product owner provides them.

## Functional areas

1. **Personnel and employment records**
   - Employee master file, automatic employee code, identity/contact data, employment status, hire/termination dates, bank account and IBAN, organizational unit, workplace/workshop, project and cost centre.
   - Employment types: permanent, fixed-term, project-based, hourly, piece-rate/commission, and individually negotiated specialist arrangements.
   - Personnel documents and attachments with access control and audit history.
   - Personnel appointment/orders, individual and bulk issuance, effective dates, revisions, and archived attachments.

2. **Payroll items and calculation rules**
   - Unlimited configurable earning, deduction, employer-cost, and informational items, grouped by category.
   - Item applicability by employment type, employee, workplace, and effective date.
   - Versioned formulas and explicit calculation order; support conditional formulas without evaluating arbitrary PHP or JavaScript.
   - Configurable fixed salary, allowances, benefits, deductions, overtime, bonuses, piece-rate wages, insurance and tax bases.
   - Legal parameters must be versioned by effective date and must never be silently assumed when missing.

3. **Attendance and work performance**
   - Manual monthly work records and controlled imports from attendance devices or validated spreadsheet templates.
   - Work schedule, required minutes, attendance, lateness, absence, paid/unpaid leave, overtime and approved corrections.
   - Monthly payroll calculation must use the approved work record for the same payroll period. Duplicate counting of leave/absence and inconsistent overtime must be prevented.
   - Overtime formula inputs (required monthly minutes, approved overtime minutes, base amount and multiplier) must be explicit; payroll finalization is blocked when required parameters are incomplete.

4. **Payroll periods, calculations and payslips**
   - Monthly and exceptional payroll runs (e.g. bonus, severance/settlement) with a unique period/type identity.
   - Draft → calculated → reviewed → approved → paid/closed workflow, with immutable finalized snapshots and controlled reversal/correction.
   - Prevent duplicate payroll runs and duplicate payment for the same employee, period and payroll type.
   - Automatic payslip numbering; individual and batch payslip generation.
   - Formal public-sector-style payslip print/PDF template, independent of the app theme.

5. **Loans and installments**
   - Employee loans/advances, principal, installment plan, balance and payment history.
   - Installment deductions are opt-in only. No deduction begins until an authorized user explicitly enables it and selects the first deduction period.
   - Existing/legacy loan balances must be preserved during import or migration.

6. **Insurance, tax and statutory outputs**
   - Effective-dated rules and configurable reporting templates for insurance and tax.
   - Employee-level and workshop-level statutory lists, with export formats to be validated against current official requirements before release.
   - Do not hard-code annual thresholds or rates without a dated, attributable parameter set.

7. **Payment and accounting integration**
   - Payment batches with bank account/IBAN validation and downloadable bank transfer files, using bank-specific formats only after format verification.
   - Payroll journal export/posting to Accounting with configurable account mapping and dimensions (employee, project, cost centre, workshop).
   - Payroll remains the source of payroll calculations; Accounting remains the ledger source of truth. Posting must be idempotent and reversible through explicit correction workflows.
   - Treasury payment integration must distinguish approved payroll liabilities from completed cash/bank settlement.

8. **Management reports**
   - Payroll register, payslip register, employee cost, earnings/deductions, overtime, leave/absence, loans, insurance/tax summaries, and comparisons by period, workplace, project and cost centre.
   - CSV/XLSX/PDF outputs must respect the same employee/workplace visibility restrictions as the on-screen report.

9. **Employee services**
   - Dedicated «خدمات کارمندان» page and navigation entry.
   - Placeholder only in this phase. Do not invent employee-facing services or forms until requirements are supplied.

## Organization-specific rules to support

- General production workers: statutory wage structure and applicable difficult/arduous-work allowance where legally applicable and supported by verified rules.
- Specialists: individually negotiated compensation with effective-dated terms.
- Piece-rate and commission workers: configurable quantity/rate-based earning items with source references and approval.
- Labour-cost data may be shared with Production by explicit integration, without making Payroll a subordinate Production feature.
- No loan installment deduction without explicit opt-in and a selected first deduction month.

## Initial domain model proposal

The final schema must be reconciled with existing migrations and naming conventions before implementation. Expected aggregates:

- `payroll_employees`: business-scoped employee master records and automatic employee codes.
- `payroll_employment_terms`: effective-dated employment type, workplace, salary basis and contract terms.
- `payroll_personnel_orders`: appointment/order number, effective date, structured changes and approval state.
- `payroll_items`: configurable earning/deduction/employer-cost definitions.
- `payroll_item_formula_versions`: effective-dated, validated formula definitions.
- `payroll_work_records` and `payroll_attendance_imports`: monthly approved attendance/work data and import audit.
- `payroll_periods`, `payroll_runs`, `payroll_run_lines`: period control, immutable calculation snapshots and employee-level results.
- `payroll_loans` and `payroll_loan_installments`: balances and explicit deduction authorization.
- `payroll_payment_batches` and `payroll_payments`: payment instructions and settlement state.
- `payroll_account_mappings` and `payroll_accounting_exports`: idempotent accounting integration.
- `payroll_audit_logs`: actor, action, subject, request identifier and non-sensitive change metadata.

All business-owned records must be scoped by the active business. Sensitive identity, salary, bank and payroll data must be permission-gated, audited, and excluded from broad logs.

## Roles and controls

Proposed permissions are separate from accounting roles: payroll administrator, personnel operator, payroll preparer, payroll approver, payment operator, auditor/read-only, and employee self-service (future). Separation of duties must prevent one operator from silently preparing, approving and paying the same payroll when the business configures dual control.

## Delivery sequence

- Phase 0 — inspect existing code/schema, freeze module boundary, and approve this parity baseline.
- Phase 1 — employee master, employment terms, personnel orders, configurable payroll items/formula engine foundation, and module shell/navigation.
- Phase 2 — attendance/work records, imports, leave/absence and overtime.
- Phase 3 — payroll periods, calculation engine, review/approval and formal payslip/appointment print templates.
- Phase 4 — loans, statutory insurance/tax outputs and validated exports.
- Phase 5 — bank payment batches, Treasury/Accounting integration and management reports.
- Phase 6 — employee services after requirements are supplied; browser acceptance, security review and release checks.

## Acceptance and release gates

- Every migration must pass SQLite and MySQL/MariaDB migration tests.
- Feature tests must cover business isolation, role restrictions, automatic numbering, effective-dated rules, duplicate-run/payment prevention, formula validation, immutable finalized snapshots, and idempotent integration.
- Browser acceptance must cover the principal Parmis-style workflows, responsive navigation, official print layouts, pagination and PDF/print page breaks.
- No payroll feature is described as complete until its backend, UI, permissions, tests and relevant exports are implemented.
- No merge or production deployment is performed without the owner's explicit approval.

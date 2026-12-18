# Payroll module — current implementation baseline

## Implemented foundation
- Business-scoped employee register with server-generated employee codes.
- Personnel orders with server-generated order numbers, draft creation and one-way approval.
- Payroll item catalog with earning, deduction and employer-contribution types.
- Item metadata for calculation method, unit, fixed/variable status, taxable status and insurance status.
- Versioned formula definitions with effective dates and declared variable names.
- Payroll item and formula APIs are isolated by the active business.
- The payroll UI includes the item catalog and formula-version screens in the shared eggplant/white/red theme.

## Formula safety boundary
Formula expressions are stored as versioned domain-specific-language definitions only. They are not evaluated in this phase and must never be passed to PHP eval or another general-purpose code execution facility. A dedicated parser and evaluator with a strict arithmetic/function allowlist, typed inputs, precision rules and test vectors is required before payroll calculations can use these expressions.

## Explicitly not implemented yet
- Activation/approval workflow for formula versions and overlap validation.
- Employee-specific payroll item assignments with manual amount, unit-rate or formula-reference modes, monthly/per-occurrence/annual/one-time frequency, effective dates and approval.
- Assignment approval prevents overlapping approved date ranges for the same employee and payroll item; foreign-business item/term references are rejected.
- Attendance import, work schedules, overtime and leave calculations.
- Formula DSL evaluation and payroll calculation are not enabled; formula references are metadata only until a safe evaluator and formula approval lifecycle are completed.
- Payroll periods, calculation snapshots, recalculation controls and payslips.
- Current-year Iranian insurance/tax parameter tables and statutory exports.
- Loan deduction opt-in and installment schedules.
- Payroll disbursement, bank files and accounting journal integration.
- Official administrative print layouts for payslips and personnel orders.
- Dedicated payroll permissions, audit trail and browser acceptance testing.

No legal insurance/tax rates are hard-coded. No merge or production deployment is part of this branch.

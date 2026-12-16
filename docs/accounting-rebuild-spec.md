# KarGozar Accounting — Clean Rebuild Specification

## Product direction
Build a new web accounting application from a clean implementation. Do not reuse the existing accounting dashboard, Blade application view, invoice UI, client-side accounting logic, or existing accounting workflows as implementation foundations.

The new application must follow the approved visual direction from the supplied mockups:
- RTL Persian interface.
- Eggplant purple: #4B0082.
- Red: #E30613.
- White surfaces, restrained borders, clear tables, compact professional spacing.
- Desktop-first workspace with a persistent right navigation rail, top identity bar, and windowed/section-based work area.
- Dashboard with financial KPI cards, recent documents, sales/purchase chart, balances and quick actions.

## Reference behavior
The target is a faithful functional recreation of the observable workflows and feature set of the Parmis web accounting product, not copying proprietary source code. Verify each workflow against available public product material and user-provided references. Do not claim exact parity until each module has been implemented and tested.

## Scope of accounting application
- Home dashboard.
- People / customers / suppliers.
- Products and services, units, categories, price lists and stock attributes.
- Sales invoices and sales returns.
- Purchase invoices and purchase returns.
- Receipt vouchers and payment vouchers.
- Cash, bank accounts, transfers and settlement allocation.
- Warehouses, stock receipts/issues/transfers and inventory reports.
- Chart of accounts, journal vouchers, ledger, trial balance and financial statements.
- Reports, filtering, print/export and document numbering.
- Settings, fiscal year, permissions and audit history.

Non-accounting KarGozar modules (contracts, HR/payroll, design studio and other business services) remain independent modules alongside Accounting. They are not submodules of Accounting.

## Non-negotiable form rules
- Sales invoice has an issue date; due date is not a mandatory or default invoice field. Payment terms/settlement scheduling, when needed, are separate optional concepts.
- Selecting an existing product must automatically populate its code, name, unit and configured sales price. Price changes on a document must be explicit and auditable.
- Invoice entry uses a proper item grid with product search/selection, quantity, unit, unit price, discount, tax, line total, add/edit/delete and keyboard-friendly entry.
- Totals update consistently and distinguish subtotal, discounts, tax, additions and payable total.
- Receipt entry supports payer/account, date, automatic document number, amount, payment method, cash/bank destination, optional invoice allocation, description and save/print actions.
- All document numbers are generated sequentially by the system and protected against duplicates.
- Persisted documents must update the relevant ledgers, balances and inventory atomically; UI-only mock behavior is not acceptable.

## Architecture and delivery rules
- Build on a dedicated clean branch and keep the existing public website and non-accounting KarGozar modules intact.
- Existing accounting implementation is not a source of UI or business logic. Only shared platform services that are necessary (such as the site's authentication/session boundary) may be integrated after inspection and must not carry over accounting behavior.
- Do not remove the currently deployed accounting entry point until the replacement has passed integration and acceptance tests. Then retire the old accounting implementation and route it to the new application.
- Never describe mockup images as implemented software.
- Each delivery stage must include working code, tests, and a deployment/read-back verification.

## Initial delivery sequence
1. Clean application shell and dashboard matching the approved visual direction.
2. Master data: people, products, units, warehouses, accounts.
3. Sales/purchase documents and correct product price autofill.
4. Receipts, payments, bank/cash and invoice settlement.
5. Inventory movements and stock reports.
6. Accounting journals, ledgers, trial balance and financial reports.
7. Printing, exports, permissions, audit trail, integration and production acceptance.

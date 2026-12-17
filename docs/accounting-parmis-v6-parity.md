# Accounting parity checklist — Parmis Star Web v6

Baseline: the official Parmis Star web accounting subsystem feature catalogue (version 6). This checklist covers the accounting subsystem only. CRM, HR/payroll, manufacturing, customer portal and other independent modules remain separate modules beside accounting; they are not children of the accounting module.

## Implemented in the Kargozar accounting branch

- [x] Hierarchical chart of accounts with parent accounts and posting restrictions.
- [x] Multi-level party subledger with group/leaf validation and aggregated party ledger.
- [x] Sales and purchase invoices, automatic accounting entries and inventory postings.
- [x] Full invoice reversal with retained audit trail; reversal is blocked while posted receipts/payments remain allocated.
- [x] Inventory receipts, issues, transfers, moving-average cost, and stock card with opening/running balances.
- [x] Cash/bank accounts, treasury receipts/payments and cheque register.
- [x] Manual journal entries with cost center/project dimensions.
- [x] Secondary journal document numbers (2 and 3).
- [x] Reusable manual journal templates.
- [x] Journal-entry attachments (PDF, image, spreadsheet and document files; 10 MB limit).
- [x] General ledger, party ledger, trial balance (8-column layout), cost-center and project reports.
- [x] Reconciliation checks between receivable/payable subledgers and control accounts.
- [x] Accounting-period close validation: block closure when a posted journal is incomplete or out of balance.
- [x] Complete lookups for parties, items and warehouses; paginated document/ledger lists.
- [x] UTF-8 CSV exports for core lists, invoices, ledgers and reports.
- [x] Native XLSX exports for trial balance, journal register, sales/purchase invoice registers, treasury and inventory document registers, general ledger, party ledger, party balances, receivable/payable reconciliation, cost-center and project reports; selected report screens download these workbooks directly.
- [x] Native XLSX exports for cheque register, cash/bank accounts and stock balances; each download returns a real XLSX workbook and is covered by feature tests.
- [x] Native XLSX exports for master-data lists: parties, items and warehouses; downloads include the complete business-scoped register, not only the current page.

## Partial or not yet implemented

- [x] Multi-currency foundation: business currency registry, date-effective exchange rates, foreign amounts and base-currency equivalents on manual journals and invoices, separate foreign-currency values on journal lines and trial-balance currency detail.
- [x] Foreign-currency receipts/payments: invoice allocations are kept in invoice currency, base carrying values are posted to the ledger, and realized exchange gains/losses are posted to dedicated accounts.
- [x] Read-only period-end FX revaluation preview for explicitly selected monetary asset/liability accounts, using the latest rate on or before period end and separating unrealized gains/losses.
- [x] Post one balanced period-end revaluation journal per open period, with idempotency protection, stale-preview detection, calculation snapshot, owner/admin authorization, history UI and a controlled reversing journal; only explicitly selected monetary asset/liability accounts are processed. Feature tests cover balanced posting, duplicate replay/key reuse, stale preview and duplicate reversal.
- [x] FX preview guard tests cover closed periods, missing period-end rates, restricted-account access and the read-only/no-journal-mutation guarantee.
- [x] Explicit monetary/non-monetary/unclassified field on posting accounts in the chart of accounts; FX preview and posting accept only accounts explicitly marked monetary. Existing accounts default to unclassified and must be reviewed by the business before use.
- [ ] Validate the remaining 14-currency behaviours against the deployed Parmis edition.
- [ ] 10-column and 12-column trial-balance layouts; the current base-currency report retains its 8-column layout and shows foreign-currency balances separately. Exact Parmis column definitions are not present in the public feature catalogue and must be checked against a report sample before matching the layouts.
- [x] Per-user visibility restrictions for selected accounts and journal documents, with an owner/admin configuration screen; journal, ledger, trial-balance, dimension reports, attachments, cash/bank lists, cheque operations, invoice lists/details/exports and inventory document lists/details/exports enforce the configured account/document scope. Invoice posting/reversal and inventory posting validate the generated journal against the member's scope; inventory card and balances require access to the inventory asset account. Journal templates containing out-of-scope accounts are hidden and cannot be created or deleted by restricted members.
- [ ] Bulk status changes for manual journal entries.
- [x] Print layouts for individual journal vouchers, the complete filtered journal register (all pages in one continuous print job), and the general ledger and party subsidiary ledger; printouts include business branding assets when configured, totals, and page numbering. Browser acceptance testing remains required.
- [ ] Native XLSX exports for any additional report/document lists identified during final parity review.
- [x] Business-scoped reusable journal description dictionary: named reusable phrases can be saved from the manual journal form, selected to fill the journal header description, listed per business, and deleted without crossing business boundaries; duplicate names are rejected.
- [x] Grouped journal summary API and finance UI by source type, document status or month, with date/account/party filters, document counts and debit/credit totals; member document/account visibility is enforced. Group rows now drill down to the matching journal register; the register supports status filtering.
- [x] Journal register filters in API and finance UI by date range, document number, source type, status, header text, account, party and line description; account filters enforce each member's configured account visibility. UI includes pagination, filtered XLSX export and grouped-report drill-down.
- [x] Monthly account activity matrix by account and period, with debit/credit trend bars; the API scopes results to the current business and the user's selected account/document visibility.
- [ ] Remaining version-specific accounting settings and controls, to be verified against the exact deployed Parmis edition.

## Verification and release

- The feature branch and PR remain separate from main.
- A green test suite does not mean full feature parity or production deployment.
- Before release: complete the remaining checklist, run the full backend and MySQL migration suites on the final head commit, perform browser acceptance testing, then deploy to a staging site before production.

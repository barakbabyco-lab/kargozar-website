<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\Account;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportsController extends Controller
{
    public function trialBalance(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        [$from, $to] = $this->dateRange($request);
        $periodRows = $this->accountTotals($businessId, $from, $to)->keyBy('id');
        $closingRows = $this->accountTotals($businessId, null, $to);

        $rows = $closingRows->map(function (object $row) use ($periodRows): array {
            $period = $periodRows->get($row->id);
            $debitBalance = max($row->total_debit - $row->total_credit, 0);
            $creditBalance = max($row->total_credit - $row->total_debit, 0);

            return [
                'id' => $row->id,
                'code' => $row->code,
                'name' => $row->name,
                'category' => $row->category,
                'total_debit' => round((float) ($period?->total_debit ?? 0), 2),
                'total_credit' => round((float) ($period?->total_credit ?? 0), 2),
                'debit_balance' => round($debitBalance, 2),
                'credit_balance' => round($creditBalance, 2),
            ];
        })->values();

        return response()->json([
            'data' => $rows,
            'totals' => [
                'debit' => round($periodRows->sum('total_debit'), 2),
                'credit' => round($periodRows->sum('total_credit'), 2),
                'debit_balance' => round($rows->sum('debit_balance'), 2),
                'credit_balance' => round($rows->sum('credit_balance'), 2),
            ],
            'filters' => ['from' => $from, 'to' => $to],
        ]);
    }

    public function incomeStatement(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        [$from, $to] = $this->dateRange($request);
        $rows = $this->accountTotals($businessId, $from, $to);
        $revenue = round($rows->where('category', 'revenue')->sum(fn (object $row) => $row->total_credit - $row->total_debit), 2);
        $expenses = round($rows->where('category', 'expense')->sum(fn (object $row) => $row->total_debit - $row->total_credit), 2);

        $summary = [
            'revenue' => $revenue,
            'expenses' => $expenses,
            'net_profit' => round($revenue - $expenses, 2),
            'revenue_accounts' => $rows->where('category', 'revenue')->values(),
            'expense_accounts' => $rows->where('category', 'expense')->values(),
        ];

        return response()->json([
            'data' => $summary,
            'totals' => ['revenue' => $revenue, 'expenses' => $expenses, 'net_income' => round($revenue - $expenses, 2)],
            'filters' => ['from' => $from, 'to' => $to],
        ]);
    }

    public function balanceSheet(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        [, $to] = $this->dateRange($request);
        $rows = $this->accountTotals($businessId, null, $to);

        $assets = round($rows->where('category', 'asset')->sum(fn (object $row) => $row->total_debit - $row->total_credit), 2);
        $liabilities = round($rows->where('category', 'liability')->sum(fn (object $row) => $row->total_credit - $row->total_debit), 2);
        $equity = round($rows->where('category', 'equity')->sum(fn (object $row) => $row->total_credit - $row->total_debit), 2);
        $revenue = $rows->where('category', 'revenue')->sum(fn (object $row) => $row->total_credit - $row->total_debit);
        $expenses = $rows->where('category', 'expense')->sum(fn (object $row) => $row->total_debit - $row->total_credit);
        $profit = round($revenue - $expenses, 2);

        $summary = [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'current_period_profit' => $profit,
            'current_earnings' => $profit,
            'liabilities_and_equity' => round($liabilities + $equity + $profit, 2),
            'is_balanced' => abs($assets - ($liabilities + $equity + $profit)) <= 0.01,
        ];

        return response()->json([
            'data' => $summary,
            'totals' => $summary,
            'as_of' => $to,
        ]);
    }

    public function partyBalances(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        [, $to] = $this->dateRange($request);

        $rows = DB::table('accounting_v2_parties as p')
            ->leftJoin('accounting_v2_journal_lines as jl', function (JoinClause $join): void {
                $join->on('jl.party_id', '=', 'p.id')->on('jl.business_id', '=', 'p.business_id');
            })
            ->leftJoin('accounting_v2_accounts as a', function (JoinClause $join): void {
                $join->on('a.id', '=', 'jl.account_id')->on('a.business_id', '=', 'jl.business_id');
            })
            ->leftJoin('accounting_v2_journal_entries as je', function (JoinClause $join) use ($to): void {
                $join->on('je.id', '=', 'jl.journal_entry_id')
                    ->on('je.business_id', '=', 'jl.business_id')
                    ->whereIn('je.status', ['posted', 'reversed'])
                    ->when($to, fn ($q) => $q->whereDate('je.entry_date', '<=', $to));
            })
            ->where('p.business_id', $businessId)
            ->groupBy('p.id', 'p.code', 'p.name', 'p.kind')
            ->orderBy('p.code')
            ->get([
                'p.id', 'p.code', 'p.name', 'p.kind',
                DB::raw("COALESCE(SUM(CASE WHEN je.id IS NOT NULL AND a.code = '1200' THEN jl.debit - jl.credit ELSE 0 END), 0) as receivable_balance"),
                DB::raw("COALESCE(SUM(CASE WHEN je.id IS NOT NULL AND a.code = '2100' THEN jl.credit - jl.debit ELSE 0 END), 0) as payable_balance"),
            ])
            ->map(function (object $row): object {
                $row->receivable_balance = round((float) $row->receivable_balance, 2);
                $row->payable_balance = round((float) $row->payable_balance, 2);
                return $row;
            });

        return response()->json(['data' => $rows, 'as_of' => $to]);
    }

    public function partyLedger(Request $request, int $party): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        [$from, $to] = $this->dateRange($request);
        $record = \App\Models\AccountingV2\Party::query()->where('business_id', $businessId)->findOrFail($party);

        $base = DB::table('accounting_v2_journal_lines as jl')
            ->join('accounting_v2_journal_entries as je', function (JoinClause $join): void {
                $join->on('je.id', '=', 'jl.journal_entry_id')->on('je.business_id', '=', 'jl.business_id');
            })
            ->join('accounting_v2_accounts as a', function (JoinClause $join): void {
                $join->on('a.id', '=', 'jl.account_id')->on('a.business_id', '=', 'jl.business_id');
            })
            ->where('jl.business_id', $businessId)
            ->where('jl.party_id', $record->id)
            ->whereIn('a.code', ['1200', '2100'])
            ->whereIn('je.status', ['posted', 'reversed']);

        $opening = $from
            ? (clone $base)->whereDate('je.entry_date', '<', $from)
                ->selectRaw("COALESCE(SUM(CASE WHEN a.code = '1200' THEN jl.debit - jl.credit ELSE 0 END),0) as receivable")
                ->selectRaw("COALESCE(SUM(CASE WHEN a.code = '2100' THEN jl.credit - jl.debit ELSE 0 END),0) as payable")
                ->first()
            : (object) ['receivable' => 0, 'payable' => 0];

        $query = (clone $base)
            ->when($from, fn ($q) => $q->whereDate('je.entry_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('je.entry_date', '<=', $to));

        $rows = $query->select([
            'je.number as journal_number', 'je.entry_date', 'je.description as journal_description',
            'a.code as account_code', 'a.name as account_name', 'jl.debit', 'jl.credit',
            'jl.description as line_description',
        ])->orderBy('je.entry_date')->orderBy('je.number')->orderBy('jl.position')->paginate(50);

        return response()->json([
            'party' => $record,
            'opening' => [
                'receivable' => round((float) ($opening->receivable ?? 0), 2),
                'payable' => round((float) ($opening->payable ?? 0), 2),
            ],
            'data' => $rows,
            'filters' => ['from' => $from, 'to' => $to],
        ]);
    }

    public function accountLedger(Request $request, int $account): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        [$from, $to] = $this->dateRange($request);
        $record = Account::query()->where('business_id', $businessId)->findOrFail($account);

        $query = DB::table('accounting_v2_journal_lines as jl')
            ->join('accounting_v2_journal_entries as je', function (JoinClause $join): void {
                $join->on('je.id', '=', 'jl.journal_entry_id')
                    ->on('je.business_id', '=', 'jl.business_id');
            })
            ->leftJoin('accounting_v2_parties as p', function (JoinClause $join): void {
                $join->on('p.id', '=', 'jl.party_id')->on('p.business_id', '=', 'jl.business_id');
            })
            ->where('jl.business_id', $businessId)
            ->where('jl.account_id', $record->id)
            ->whereIn('je.status', ['posted', 'reversed'])
            ->when($from, fn ($q) => $q->whereDate('je.entry_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('je.entry_date', '<=', $to));

        $openingQuery = DB::table('accounting_v2_journal_lines as jl')
            ->join('accounting_v2_journal_entries as je', function (JoinClause $join): void {
                $join->on('je.id', '=', 'jl.journal_entry_id')
                    ->on('je.business_id', '=', 'jl.business_id');
            })
            ->where('jl.business_id', $businessId)
            ->where('jl.account_id', $record->id)
            ->whereIn('je.status', ['posted', 'reversed'])
            ->when($from, fn ($q) => $q->whereDate('je.entry_date', '<', $from));

        $openingDebit = $from ? (float) $openingQuery->sum('jl.debit') : 0.0;
        $openingCredit = $from ? (float) $openingQuery->sum('jl.credit') : 0.0;
        $opening = $record->normal_balance === 'debit'
            ? $openingDebit - $openingCredit
            : $openingCredit - $openingDebit;

        $rows = $query->select([
            'je.id as journal_entry_id',
            'je.number as journal_number',
            'je.entry_date',
            'je.description as journal_description',
            'jl.id as line_id',
            'jl.debit',
            'jl.credit',
            'jl.description as line_description',
            'jl.party_id',
            'p.name as party_name',
        ])->orderBy('je.entry_date')->orderBy('je.number')->orderBy('jl.position')
            ->paginate(50);

        $runningBalance = $opening;
        $rows->getCollection()->transform(function (object $line) use (&$runningBalance, $record): object {
            $movement = $record->normal_balance === 'debit'
                ? (float) $line->debit - (float) $line->credit
                : (float) $line->credit - (float) $line->debit;
            $runningBalance = round($runningBalance + $movement, 2);
            $line->balance = $runningBalance;
            return $line;
        });

        return response()->json([
            'account' => $record,
            'opening_balance' => round($opening, 2),
            'data' => $rows,
            'filters' => ['from' => $from, 'to' => $to],
        ]);
    }

    private function dateRange(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;

        if ($from && $to && $from > $to) {
            throw ValidationException::withMessages(['from' => 'تاریخ شروع نمی‌تواند بعد از تاریخ پایان باشد.']);
        }

        return [$from, $to];
    }

    public function taxSummary(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        [$from, $to] = $this->dateRange($request);

        $sales = DB::table('accounting_v2_sales_invoice_lines as lines')
            ->join('accounting_v2_sales_invoices as invoices', function (JoinClause $join): void {
                $join->on('invoices.id', '=', 'lines.invoice_id')
                    ->on('invoices.business_id', '=', 'lines.business_id');
            })
            ->where('lines.business_id', $businessId)
            ->where('invoices.status', 'issued')
            ->when($from, fn ($query) => $query->whereDate('invoices.invoice_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('invoices.invoice_date', '<=', $to))
            ->selectRaw('lines.tax_rate, SUM(lines.line_total - lines.tax_amount) as taxable_amount, SUM(lines.tax_amount) as tax_amount')
            ->groupBy('lines.tax_rate')->orderBy('lines.tax_rate')->get();

        $purchases = DB::table('accounting_v2_purchase_invoice_lines as lines')
            ->join('accounting_v2_purchase_invoices as invoices', function (JoinClause $join): void {
                $join->on('invoices.id', '=', 'lines.invoice_id')
                    ->on('invoices.business_id', '=', 'lines.business_id');
            })
            ->where('lines.business_id', $businessId)
            ->where('invoices.status', 'issued')
            ->when($from, fn ($query) => $query->whereDate('invoices.invoice_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('invoices.invoice_date', '<=', $to))
            ->selectRaw('lines.tax_rate, SUM(lines.line_total - lines.tax_amount) as taxable_amount, SUM(lines.tax_amount) as tax_amount')
            ->groupBy('lines.tax_rate')->orderBy('lines.tax_rate')->get();

        $salesTaxable = round((float) $sales->sum('taxable_amount'), 2);
        $salesTax = round((float) $sales->sum('tax_amount'), 2);
        $purchaseTaxable = round((float) $purchases->sum('taxable_amount'), 2);
        $purchaseTax = round((float) $purchases->sum('tax_amount'), 2);

        return response()->json([
            'data' => [
                'from' => $from,
                'to' => $to,
                'sales_taxable' => $salesTaxable,
                'sales_tax' => $salesTax,
                'purchase_taxable' => $purchaseTaxable,
                'purchase_tax' => $purchaseTax,
                'net_tax' => round($salesTax - $purchaseTax, 2),
                'sales_by_rate' => $sales,
                'purchases_by_rate' => $purchases,
            ],
        ]);
    }

    private function accountTotals(int $businessId, ?string $from, ?string $to)
    {
        return DB::table('accounting_v2_accounts as a')
            ->leftJoin('accounting_v2_journal_lines as jl', function (JoinClause $join): void {
                $join->on('jl.account_id', '=', 'a.id')
                    ->on('jl.business_id', '=', 'a.business_id');
            })
            ->leftJoin('accounting_v2_journal_entries as je', function (JoinClause $join) use ($from, $to): void {
                $join->on('je.id', '=', 'jl.journal_entry_id')
                    ->on('je.business_id', '=', 'jl.business_id')
                    ->whereIn('je.status', ['posted', 'reversed'])
                    ->when($from, fn ($q) => $q->whereDate('je.entry_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('je.entry_date', '<=', $to));
            })
            ->where('a.business_id', $businessId)
            ->groupBy('a.id', 'a.code', 'a.name', 'a.category', 'a.normal_balance')
            ->orderBy('a.code')
            ->get([
                'a.id', 'a.code', 'a.name', 'a.category', 'a.normal_balance',
                DB::raw('COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN jl.debit ELSE 0 END), 0) as total_debit'),
                DB::raw('COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN jl.credit ELSE 0 END), 0) as total_credit'),
            ])
            ->map(function (object $row): object {
                $row->total_debit = (float) $row->total_debit;
                $row->total_credit = (float) $row->total_credit;
                return $row;
            });
    }
}

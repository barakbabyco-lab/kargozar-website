<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\Account;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function trialBalance(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'to' => ['nullable', 'date'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;

        $rows = Account::query()->where('business_id', $businessId)
            ->where('is_active', true)
            ->withSum(['journalLines as debit_total' => fn ($q) => $q->whereHas('entry', function ($entry) use ($filters): void {
                $entry->where('status', 'posted')->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('entry_date', '<=', $date));
            })], 'debit')
            ->withSum(['journalLines as credit_total' => fn ($q) => $q->whereHas('entry', function ($entry) use ($filters): void {
                $entry->where('status', 'posted')->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('entry_date', '>=', $date))->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('entry_date', '<=', $date));
            })], 'credit')
            ->orderBy('code')->get()
            ->map(function (Account $account): array {
                $debit = round((float) ($account->debit_total ?? 0), 2);
                $credit = round((float) ($account->credit_total ?? 0), 2);

                return [
                    'id' => $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'category' => $account->category,
                    'debit' => $debit,
                    'credit' => $credit,
                    'debit_balance' => max(0, round($debit - $credit, 2)),
                    'credit_balance' => max(0, round($credit - $debit, 2)),
                ];
            });

        return response()->json(['data' => $rows]);
    }

    public function generalLedger(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'account_id' => ['required', 'integer', 'min:1'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $account = Account::query()->where('business_id', $businessId)->findOrFail($filters['account_id']);

        $query = DB::table('accounting_v2_journal_lines as lines')
            ->join('accounting_v2_journal_entries as entries', function ($join) use ($businessId): void {
                $join->on('entries.id', '=', 'lines.journal_entry_id')
                    ->where('entries.business_id', '=', $businessId);
            })
            ->where('lines.business_id', $businessId)
            ->where('lines.account_id', $account->id)
            ->where('entries.status', 'posted')
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('entries.entry_date', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('entries.entry_date', '<=', $date));

        $openingBalance = 0.0;
        if (! empty($filters['from'])) {
            $openingBalance = (float) DB::table('accounting_v2_journal_lines as lines')
                ->join('accounting_v2_journal_entries as entries', function ($join) use ($businessId): void {
                    $join->on('entries.id', '=', 'lines.journal_entry_id')
                        ->where('entries.business_id', '=', $businessId);
                })
                ->where('lines.business_id', $businessId)
                ->where('lines.account_id', $account->id)
                ->where('entries.status', 'posted')
                ->whereDate('entries.entry_date', '<', $filters['from'])
                ->selectRaw('COALESCE(SUM(lines.debit - lines.credit), 0) as opening_balance')
                ->value('opening_balance');
        }

        $rows = $query->orderBy('entries.entry_date')->orderBy('entries.number')->orderBy('lines.position')
            ->select([
                'entries.number as journal_number',
                'entries.entry_date',
                'entries.description as journal_description',
                'lines.description',
                'lines.debit',
                'lines.credit',
            ])->get();

        $running = round($openingBalance, 2);
        $rows = $rows->map(function ($line) use (&$running): array {
            $running = round($running + (float) $line->debit - (float) $line->credit, 2);

            return [
                'journal_number' => $line->journal_number,
                'entry_date' => $line->entry_date,
                'description' => $line->description ?: $line->journal_description,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
                'balance' => $running,
            ];
        });

        return response()->json(['account' => $account, 'opening_balance' => $openingBalance, 'data' => $rows]);
    }

    public function incomeStatement(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = $this->balancesByCategory($businessId, ['revenue', 'expense'], $filters);
        $revenue = round((float) $rows->where('category', 'revenue')->sum('credit') - (float) $rows->where('category', 'revenue')->sum('debit'), 2);
        $expenses = round((float) $rows->where('category', 'expense')->sum('debit') - (float) $rows->where('category', 'expense')->sum('credit'), 2);

        return response()->json([
            'data' => $rows,
            'totals' => ['revenue' => $revenue, 'expenses' => $expenses, 'net_income' => round($revenue - $expenses, 2)],
        ]);
    }

    public function balanceSheet(Request $request): JsonResponse
    {
        $filters = $request->validate(['to' => ['nullable', 'date']]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = $this->balancesByCategory($businessId, ['asset', 'liability', 'equity'], $filters);
        $assets = round((float) $rows->where('category', 'asset')->sum('debit') - (float) $rows->where('category', 'asset')->sum('credit'), 2);
        $liabilities = round((float) $rows->where('category', 'liability')->sum('credit') - (float) $rows->where('category', 'liability')->sum('debit'), 2);
        $equity = round((float) $rows->where('category', 'equity')->sum('credit') - (float) $rows->where('category', 'equity')->sum('debit'), 2);
        $profit = $this->balancesByCategory($businessId, ['revenue', 'expense'], $filters);
        $revenue = (float) $profit->where('category', 'revenue')->sum('credit') - (float) $profit->where('category', 'revenue')->sum('debit');
        $expenses = (float) $profit->where('category', 'expense')->sum('debit') - (float) $profit->where('category', 'expense')->sum('credit');
        $currentEarnings = round($revenue - $expenses, 2);

        return response()->json([
            'data' => $rows,
            'totals' => [
                'assets' => $assets,
                'liabilities' => $liabilities,
                'equity' => $equity,
                'current_earnings' => $currentEarnings,
                'liabilities_and_equity' => round($liabilities + $equity + $currentEarnings, 2),
            ],
        ]);
    }

    private function balancesByCategory(int $businessId, array $categories, array $filters)
    {
        return Account::query()->where('business_id', $businessId)
            ->where('is_active', true)->whereIn('category', $categories)
            ->withSum(['journalLines as debit' => fn ($q) => $q->whereHas('entry', function ($entry) use ($filters): void {
                $entry->where('status', 'posted')->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('entry_date', '>=', $date))->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('entry_date', '<=', $date));
            })], 'debit')
            ->withSum(['journalLines as credit' => fn ($q) => $q->whereHas('entry', function ($entry) use ($filters): void {
                $entry->where('status', 'posted')->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('entry_date', '>=', $date))->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('entry_date', '<=', $date));
            })], 'credit')
            ->orderBy('code')->get();
    }
}

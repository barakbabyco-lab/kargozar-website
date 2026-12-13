<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\JournalEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalEntryController extends Controller
{
    public function accounts(Request $request): JsonResponse
    {
        $rows = BusinessAccount::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'category', 'normal_balance', 'parent_id', 'is_system', 'allow_posting']);

        return response()->json(['data' => $rows]);
    }

    public function index(Request $request): JsonResponse
    {
        $rows = JournalEntry::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with('lines.account:id,code,name')
            ->orderByDesc('entry_date')
            ->orderByDesc('number')
            ->paginate(25);

        return response()->json(['data' => $rows]);
    }

    public function show(Request $request, int $entry): JsonResponse
    {
        $row = JournalEntry::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with('lines.account:id,code,name')
            ->findOrFail($entry);

        return response()->json(['data' => $row]);
    }

    public function trialBalance(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = DB::table('business_accounts as accounts')
            ->leftJoin('journal_entry_lines as lines', 'lines.business_account_id', '=', 'accounts.id')
            ->leftJoin('journal_entries as entries', function ($join) use ($businessId): void {
                $join->on('entries.id', '=', 'lines.journal_entry_id')
                    ->where('entries.business_id', $businessId)
                    ->where('entries.status', 'posted');
            })
            ->where('accounts.business_id', $businessId)
            ->where('accounts.is_active', true)
            ->select([
                'accounts.id',
                'accounts.code',
                'accounts.name',
                'accounts.category',
                'accounts.normal_balance',
            ])
            ->selectRaw('COALESCE(SUM(CASE WHEN entries.id IS NOT NULL THEN lines.debit ELSE 0 END), 0) as debit_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN entries.id IS NOT NULL THEN lines.credit ELSE 0 END), 0) as credit_total')
            ->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'accounts.category', 'accounts.normal_balance')
            ->orderBy('accounts.code')
            ->get()
            ->map(function ($row): array {
                $debit = round((float) $row->debit_total, 2);
                $credit = round((float) $row->credit_total, 2);

                return [
                    'id' => $row->id,
                    'code' => $row->code,
                    'name' => $row->name,
                    'category' => $row->category,
                    'normal_balance' => $row->normal_balance,
                    'debit_total' => number_format($debit, 2, '.', ''),
                    'credit_total' => number_format($credit, 2, '.', ''),
                    'debit_balance' => number_format(max(0, $debit - $credit), 2, '.', ''),
                    'credit_balance' => number_format(max(0, $credit - $debit), 2, '.', ''),
                ];
            });

        $totalDebit = round($rows->sum(fn (array $row): float => (float) $row['debit_total']), 2);
        $totalCredit = round($rows->sum(fn (array $row): float => (float) $row['credit_total']), 2);

        return response()->json([
            'data' => $rows,
            'summary' => [
                'total_debit' => number_format($totalDebit, 2, '.', ''),
                'total_credit' => number_format($totalCredit, 2, '.', ''),
                'is_balanced' => abs($totalDebit - $totalCredit) < 0.01,
            ],
        ]);
    }


}

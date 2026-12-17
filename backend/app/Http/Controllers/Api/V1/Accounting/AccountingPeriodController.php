<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountingPeriodController extends Controller
{
    private function businessId(Request $request): int
    {
        return (int) $request->attributes->get('current_business')->id;
    }

    private function canManage(Request $request): bool
    {
        $membership = DB::table('business_memberships')
            ->where('business_id', $this->businessId($request))
            ->where('customer_id', $request->user()->id)
            ->where('status', 'active')
            ->first();

        return $membership && in_array($membership->role, ['owner', 'admin'], true);
    }

    public function index(Request $request): JsonResponse
    {
        $rows = DB::table('business_accounting_periods')
            ->where('business_id', $this->businessId($request))
            ->orderByDesc('starts_on')->get();

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['error' => ['code' => 'PERIOD_MANAGEMENT_FORBIDDEN', 'message' => 'فقط مالک یا مدیر کسب‌وکار می‌تواند دوره مالی تعریف کند.']], 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);
        $businessId = $this->businessId($request);
        $overlap = DB::table('business_accounting_periods')->where('business_id', $businessId)
            ->whereDate('starts_on', '<=', $data['ends_on'])
            ->whereDate('ends_on', '>=', $data['starts_on'])->exists();
        if ($overlap) {
            return response()->json(['error' => ['code' => 'ACCOUNTING_PERIOD_OVERLAP', 'message' => 'بازه دوره مالی با یک دوره موجود هم‌پوشانی دارد.']], 409);
        }

        $id = DB::table('business_accounting_periods')->insertGetId([
            'business_id' => $businessId,
            'name' => $data['name'],
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('business_accounting_periods')->where('id', $id)->first()], 201);
    }

    public function close(Request $request, int $period): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['error' => ['code' => 'PERIOD_MANAGEMENT_FORBIDDEN', 'message' => 'فقط مالک یا مدیر کسب‌وکار می‌تواند دوره مالی را ببندد.']], 403);
        }
        $businessId = $this->businessId($request);
        $updated = DB::transaction(function () use ($businessId, $period, $request) {
            $record = DB::table('business_accounting_periods')->where('business_id', $businessId)->lockForUpdate()->find($period);
            if (! $record) abort(404);
            if ($record->status === 'closed') return $record;

            // A period must not be closed while any posted journal in it is
            // structurally incomplete or out of balance.
            $invalidJournalCount = DB::table('journal_entries as entries')
                ->leftJoin('journal_entry_lines as lines', 'lines.journal_entry_id', '=', 'entries.id')
                ->where('entries.business_id', $businessId)
                ->where('entries.status', 'posted')
                ->whereDate('entries.entry_date', '>=', $record->starts_on)
                ->whereDate('entries.entry_date', '<=', $record->ends_on)
                ->select('entries.id')
                ->groupBy('entries.id')
                ->havingRaw('COUNT(lines.id) < 2 OR ABS(COALESCE(SUM(lines.debit), 0) - COALESCE(SUM(lines.credit), 0)) >= 0.01')
                ->get()
                ->count();

            if ($invalidJournalCount > 0) {
                return response()->json([
                    'error' => [
                        'code' => 'ACCOUNTING_PERIOD_HAS_INVALID_JOURNALS',
                        'message' => 'دوره مالی بسته نشد؛ یک یا چند سند ثبت‌شده دارای ردیف ناقص یا تراز نامتعادل است.',
                        'invalid_journal_count' => $invalidJournalCount,
                    ],
                ], 409);
            }

            DB::table('business_accounting_periods')->where('id', $record->id)->update([
                'status' => 'closed',
                'closed_by_customer_id' => $request->user()->id,
                'closed_at' => now(),
                'updated_at' => now(),
            ]);
            return DB::table('business_accounting_periods')->where('id', $record->id)->first();
        });

        if ($updated instanceof JsonResponse) {
            return $updated;
        }

        return response()->json(['data' => $updated]);
    }

    public function reopen(Request $request, int $period): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['error' => ['code' => 'PERIOD_MANAGEMENT_FORBIDDEN', 'message' => 'فقط مالک یا مدیر کسب‌وکار می‌تواند دوره مالی را بازگشایی کند.']], 403);
        }
        $businessId = $this->businessId($request);
        $updated = DB::transaction(function () use ($businessId, $period) {
            $record = DB::table('business_accounting_periods')->where('business_id', $businessId)->lockForUpdate()->find($period);
            if (! $record) abort(404);
            DB::table('business_accounting_periods')->where('id', $record->id)->update([
                'status' => 'open',
                'closed_by_customer_id' => null,
                'closed_at' => null,
                'updated_at' => now(),
            ]);
            return DB::table('business_accounting_periods')->where('id', $record->id)->first();
        });

        return response()->json(['data' => $updated]);
    }
}

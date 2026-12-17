<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Services\Accounting\AccountingAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FxRevaluationController extends Controller
{
    /**
     * Read-only preview. The caller must explicitly select monetary asset/liability
     * accounts; the chart of accounts does not yet carry a monetary/non-monetary flag.
     */
    public function preview(Request $request, AccountingAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'period_id' => ['required', 'integer', 'min:1'],
            'account_ids' => ['required', 'array', 'min:1', 'max:200'],
            'account_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);

        $business = $request->attributes->get('current_business');
        $businessId = (int) $business->id;
        $period = DB::table('business_accounting_periods')
            ->where('business_id', $businessId)
            ->find($validated['period_id']);

        if (! $period) {
            return response()->json(['error' => ['code' => 'ACCOUNTING_PERIOD_NOT_FOUND', 'message' => 'دوره مالی انتخاب‌شده متعلق به این کسب‌وکار نیست.']], 404);
        }

        if ($period->status !== 'open') {
            return response()->json(['error' => ['code' => 'ACCOUNTING_PERIOD_NOT_OPEN', 'message' => 'پیش‌نمایش تسعیر فقط برای دوره مالی باز مجاز است.']], 409);
        }

        $accounts = BusinessAccount::query()
            ->where('business_id', $businessId)
            ->whereIn('id', $validated['account_ids'])
            ->where('is_active', true)
            ->whereIn('category', ['asset', 'liability'])
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'category', 'normal_balance']);

        if ($accounts->count() !== count($validated['account_ids'])) {
            return response()->json(['error' => ['code' => 'FX_REVALUATION_ACCOUNT_INVALID', 'message' => 'همه حساب‌ها باید فعال، متعلق به همین کسب‌وکار و از گروه دارایی یا بدهی باشند. حساب‌های غیرپولی و حساب‌های درآمد، هزینه و حقوق مالکانه را انتخاب نکنید.']], 422);
        }

        foreach ($accounts as $account) {
            if (! $access->canAccessAccount($request, (int) $account->id)) {
                return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'به یکی از حساب‌های انتخاب‌شده دسترسی ندارید.']], 403);
            }
        }

        $baseCode = strtoupper($business->base_currency ?: 'IRR');
        $balances = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('entries.business_id', $businessId)
            ->where('entries.status', 'posted')
            ->whereDate('entries.entry_date', '<=', $period->ends_on)
            ->whereIn('lines.business_account_id', $accounts->pluck('id'))
            ->whereNotNull('lines.currency_code')
            ->where('lines.currency_code', '<>', $baseCode)
            ->groupBy('lines.business_account_id', 'lines.currency_code')
            ->selectRaw('lines.business_account_id, lines.currency_code, SUM(COALESCE(lines.foreign_debit, 0) - COALESCE(lines.foreign_credit, 0)) as foreign_balance, SUM(lines.debit - lines.credit) as carrying_balance')
            ->havingRaw('ABS(SUM(COALESCE(lines.foreign_debit, 0) - COALESCE(lines.foreign_credit, 0))) >= 0.01')
            ->get();

        $accountMap = $accounts->keyBy('id');
        $rows = [];
        $missingRates = [];

        foreach ($balances as $balance) {
            $rate = DB::table('business_exchange_rates')
                ->where('business_id', $businessId)
                ->where('currency_code', $balance->currency_code)
                ->whereDate('rate_date', '<=', $period->ends_on)
                ->orderByDesc('rate_date')
                ->first();

            if (! $rate) {
                $missingRates[] = $balance->currency_code;
                continue;
            }

            $account = $accountMap->get($balance->business_account_id);
            $foreignBalance = round((float) $balance->foreign_balance, 2);
            $carrying = round((float) $balance->carrying_balance, 2);
            $closing = round($foreignBalance * (float) $rate->rate, 2);
            $difference = round($closing - $carrying, 2);

            // Debit-positive balances: asset increases are gains; liability
            // credit increases are gains (therefore negative signed difference).
            $gain = $account->normal_balance === 'debit' ? max($difference, 0) : max(-$difference, 0);
            $loss = $account->normal_balance === 'debit' ? max(-$difference, 0) : max($difference, 0);

            $rows[] = [
                'account_id' => (int) $account->id,
                'account_code' => $account->code,
                'account_name' => $account->name,
                'category' => $account->category,
                'currency_code' => $balance->currency_code,
                'foreign_balance' => number_format($foreignBalance, 2, '.', ''),
                'carrying_balance' => number_format($carrying, 2, '.', ''),
                'closing_rate' => number_format((float) $rate->rate, 10, '.', ''),
                'closing_balance' => number_format($closing, 2, '.', ''),
                'difference' => number_format($difference, 2, '.', ''),
                'gain' => number_format($gain, 2, '.', ''),
                'loss' => number_format($loss, 2, '.', ''),
                'rate_date' => $rate->rate_date,
                'rate_source' => $rate->source,
            ];
        }

        if ($missingRates) {
            return response()->json([
                'error' => [
                    'code' => 'FX_REVALUATION_RATE_MISSING',
                    'message' => 'برای بعضی ارزها تا تاریخ پایان دوره نرخ ثبت‌شده وجود ندارد؛ ابتدا نرخ معتبر پایان دوره را ثبت کنید.',
                    'currencies' => array_values(array_unique($missingRates)),
                ],
                'data' => $rows,
            ], 422);
        }

        return response()->json([
            'data' => $rows,
            'summary' => [
                'period_id' => (int) $period->id,
                'period_name' => $period->name,
                'period_end' => $period->ends_on,
                'base_currency' => $baseCode,
                'gain_total' => number_format(array_sum(array_map(fn ($row) => (float) $row['gain'], $rows)), 2, '.', ''),
                'loss_total' => number_format(array_sum(array_map(fn ($row) => (float) $row['loss'], $rows)), 2, '.', ''),
                'net_gain_loss' => number_format(array_sum(array_map(fn ($row) => (float) $row['gain'] - (float) $row['loss'], $rows)), 2, '.', ''),
                'is_preview_only' => true,
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Services\Accounting\AccountingAccessService;
use App\Services\Accounting\BusinessSequenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FxRevaluationController extends Controller
{
    /**
     * Read-only preview. Only posting accounts explicitly classified as monetary
     * asset/liability accounts can be remeasured.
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
            ->where('allow_posting', true)
            ->where('monetary_classification', 'monetary')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'category', 'normal_balance', 'monetary_classification']);

        if ($accounts->count() !== count($validated['account_ids'])) {
            return response()->json(['error' => ['code' => 'FX_REVALUATION_ACCOUNT_INVALID', 'message' => 'همه حساب‌ها باید فعال، قابل ثبت، متعلق به همین کسب‌وکار و صریحاً به‌عنوان پولی از گروه دارایی یا بدهی طبقه‌بندی شده باشند.']], 422);
        }

        foreach ($accounts as $account) {
            if (! $access->canAccessAccount($request, (int) $account->id)) {
                return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'به یکی از حساب‌های انتخاب‌شده دسترسی ندارید.']], 403);
            }
        }

        $baseCode = strtoupper($business->base_currency ?: 'IRR');
        $allowedDocumentIds = $access->selectedDocumentIds($request);
        $balancesQuery = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('entries.business_id', $businessId)
            ->where('entries.status', 'posted')
            ->whereDate('entries.entry_date', '<=', $period->ends_on)
            ->whereIn('lines.business_account_id', $accounts->pluck('id'))
            ->when($allowedDocumentIds !== null, fn ($query) => $query->whereIn('entries.id', $allowedDocumentIds))
            ->whereNotNull('lines.currency_code')
            ->where('lines.currency_code', '<>', $baseCode)
            ->groupBy('lines.business_account_id', 'lines.currency_code')
            ->orderBy('lines.business_account_id')
            ->orderBy('lines.currency_code')
            ->selectRaw('lines.business_account_id, lines.currency_code, SUM(COALESCE(lines.foreign_debit, 0) - COALESCE(lines.foreign_credit, 0)) as foreign_balance, SUM(lines.debit - lines.credit) as carrying_balance')
            ->havingRaw('ABS(SUM(COALESCE(lines.foreign_debit, 0) - COALESCE(lines.foreign_credit, 0))) >= 0.01');
        $balances = $balancesQuery->get();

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

            // The signed ledger balance is debit minus credit. A positive
            // remeasurement difference increases net assets; a negative one
            // decreases them, regardless of whether the account is asset or liability.
            $gain = max($difference, 0);
            $loss = max(-$difference, 0);

            $rows[] = [
                'account_id' => (int) $account->id,
                'account_code' => $account->code,
                'account_name' => $account->name,
                'category' => $account->category,
                'normal_balance' => $account->normal_balance,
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

        $summary = [
            'period_id' => (int) $period->id,
            'period_name' => $period->name,
            'period_end' => $period->ends_on,
            'base_currency' => $baseCode,
            'gain_total' => number_format(array_sum(array_map(fn ($row) => (float) $row['gain'], $rows)), 2, '.', ''),
            'loss_total' => number_format(array_sum(array_map(fn ($row) => (float) $row['loss'], $rows)), 2, '.', ''),
            'net_gain_loss' => number_format(array_sum(array_map(fn ($row) => (float) $row['gain'] - (float) $row['loss'], $rows)), 2, '.', ''),
            'is_preview_only' => true,
        ];
        $previewHash = hash('sha256', json_encode(['data' => $rows, 'summary' => $summary], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return response()->json([
            'data' => $rows,
            'summary' => $summary,
            'preview_hash' => $previewHash,
        ]);
    }

    private function canManage(Request $request): bool
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $membership = DB::table('business_memberships')
            ->where('business_id', $businessId)
            ->where('customer_id', $request->user()->id)
            ->where('status', 'active')
            ->first();

        return $membership && in_array($membership->role, ['owner', 'admin'], true);
    }

    private function ensureSequence(int $businessId): void
    {
        DB::table('business_sequences')->insertOrIgnore([
            'business_id' => $businessId,
            'sequence_key' => 'journal',
            'next_value' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['error' => ['code' => 'FX_REVALUATION_FORBIDDEN', 'message' => 'مشاهده سوابق تسعیر فقط برای مالک یا مدیر کسب‌وکار مجاز است.']], 403);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = DB::table('business_fx_revaluations as runs')
            ->leftJoin('business_accounting_periods as periods', 'periods.id', '=', 'runs.period_id')
            ->leftJoin('journal_entries as journals', 'journals.id', '=', 'runs.journal_entry_id')
            ->leftJoin('journal_entries as reversals', 'reversals.id', '=', 'runs.reversed_journal_entry_id')
            ->where('runs.business_id', $businessId)
            ->orderByDesc('runs.id')
            ->get([
                'runs.id', 'runs.period_id', 'periods.name as period_name',
                'runs.status', 'runs.gain_total', 'runs.loss_total',
                'runs.journal_entry_id', 'journals.number as journal_number',
                'runs.reversed_journal_entry_id', 'reversals.number as reversal_number',
                'runs.reversal_reason', 'runs.created_at', 'runs.reversed_at',
            ]);

        return response()->json(['data' => $rows]);
    }

    public function post(Request $request, AccountingAccessService $access, BusinessSequenceService $sequences): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['error' => ['code' => 'FX_REVALUATION_FORBIDDEN', 'message' => 'ثبت سند تسعیر فقط برای مالک یا مدیر کسب‌وکار مجاز است.']], 403);
        }

        $validated = $request->validate([
            'period_id' => ['required', 'integer', 'min:1'],
            'account_ids' => ['required', 'array', 'min:1', 'max:200'],
            'account_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:80', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'preview_hash' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'],
        ]);

        $businessId = (int) $request->attributes->get('current_business')->id;
        $existing = DB::table('business_fx_revaluations')
            ->where('business_id', $businessId)
            ->where('idempotency_key', $validated['idempotency_key'])
            ->first();
        if ($existing) {
            $storedIds = json_decode($existing->account_ids, true) ?: [];
            $requestedIds = array_map('intval', $validated['account_ids']);
            sort($storedIds);
            sort($requestedIds);
            if ((int) $existing->period_id !== (int) $validated['period_id'] || $storedIds !== $requestedIds || ! hash_equals((string) $existing->preview_hash, $validated['preview_hash'])) {
                return response()->json(['error' => ['code' => 'FX_REVALUATION_IDEMPOTENCY_KEY_REUSED', 'message' => 'کلید تکرار با دوره یا حساب‌های متفاوت استفاده شده است.']], 409);
            }

            return response()->json([
                'data' => [
                    'run' => $existing,
                    'journal' => DB::table('journal_entries')->where('id', $existing->journal_entry_id)->first(),
                ],
                'idempotent_replay' => true,
            ]);
        }

        $preview = $this->preview($request, $access);
        if ($preview->getStatusCode() !== 200) {
            return $preview;
        }
        $previewData = $preview->getData(true);
        $rows = $previewData['data'] ?? [];
        $summary = $previewData['summary'] ?? [];
        $baseCode = $summary['base_currency'] ?? 'IRR';

        if (array_sum(array_map(fn ($row) => abs((float) $row['difference']), $rows)) < 0.01) {
            return response()->json(['error' => ['code' => 'FX_REVALUATION_NO_ADJUSTMENT', 'message' => 'برای حساب‌های انتخاب‌شده تعدیل ارزی لازم نیست.']], 422);
        }

        $result = DB::transaction(function () use ($businessId, $validated, $request, $sequences, $access): array {
            $period = DB::table('business_accounting_periods')
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->find($validated['period_id']);
            if (! $period) {
                abort(404);
            }
            if ($period->status !== 'open') {
                abort(response()->json(['error' => ['code' => 'ACCOUNTING_PERIOD_NOT_OPEN', 'message' => 'دوره مالی بسته است و امکان ثبت تسعیر ندارد.']], 409));
            }

            $sameKey = DB::table('business_fx_revaluations')
                ->where('business_id', $businessId)
                ->where('idempotency_key', $validated['idempotency_key'])
                ->lockForUpdate()
                ->first();
            if ($sameKey) {
                $storedIds = json_decode($sameKey->account_ids, true) ?: [];
                $requestedIds = array_map('intval', $validated['account_ids']);
                sort($storedIds);
                sort($requestedIds);
                if ((int) $sameKey->period_id !== (int) $validated['period_id'] || $storedIds !== $requestedIds || ! hash_equals((string) $sameKey->preview_hash, $validated['preview_hash'])) {
                    abort(response()->json(['error' => ['code' => 'FX_REVALUATION_IDEMPOTENCY_KEY_REUSED', 'message' => 'کلید تکرار با دوره یا حساب‌های متفاوت استفاده شده است.']], 409));
                }

                return [
                    'run' => $sameKey,
                    'journal' => DB::table('journal_entries')->where('id', $sameKey->journal_entry_id)->first(),
                    'idempotent_replay' => true,
                ];
            }

            $existingActive = DB::table('business_fx_revaluations')
                ->where('business_id', $businessId)
                ->where('active_period_key', (string) $period->id)
                ->lockForUpdate()
                ->first();
            if ($existingActive) {
                abort(response()->json(['error' => ['code' => 'FX_REVALUATION_ALREADY_POSTED', 'message' => 'برای این دوره یک تسعیر فعال ثبت شده است؛ ابتدا سند قبلی را بررسی یا برگشت دهید.']], 409));
            }

            // Recalculate after locking the period so no journal can be posted
            // concurrently against this period between preview and journal creation.
            $freshPreview = $this->preview($request, $access);
            if ($freshPreview->getStatusCode() !== 200) {
                abort($freshPreview);
            }
            $freshData = $freshPreview->getData(true);
            if (! hash_equals($validated['preview_hash'], (string) ($freshData['preview_hash'] ?? ''))) {
                abort(response()->json(['error' => ['code' => 'FX_REVALUATION_PREVIEW_STALE', 'message' => 'نرخ یا مانده ارزی پس از پیش‌نمایش تغییر کرده است؛ دوباره پیش‌نمایش بگیرید و سپس ثبت کنید.']], 409));
            }
            $rows = $freshData['data'] ?? [];
            $summary = $freshData['summary'] ?? [];
            $baseCode = $summary['base_currency'] ?? 'IRR';
            if (array_sum(array_map(fn ($row) => abs((float) $row['difference']), $rows)) < 0.01) {
                abort(response()->json(['error' => ['code' => 'FX_REVALUATION_NO_ADJUSTMENT', 'message' => 'پس از محاسبه مجدد، تعدیل ارزی لازم نیست.']], 422));
            }

            DB::table('business_accounts')->insertOrIgnore([
                [
                    'business_id' => $businessId, 'code' => '4300', 'name' => 'سود تسعیر ارز',
                    'category' => 'revenue', 'normal_balance' => 'credit', 'is_system' => true,
                    'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
                ],
                [
                    'business_id' => $businessId, 'code' => '5400', 'name' => 'زیان تسعیر ارز',
                    'category' => 'expense', 'normal_balance' => 'debit', 'is_system' => true,
                    'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
                ],
            ]);
            $gainAccount = DB::table('business_accounts')->where('business_id', $businessId)->where('code', '4300')->first();
            $lossAccount = DB::table('business_accounts')->where('business_id', $businessId)->where('code', '5400')->first();
            if (! $gainAccount || ! $lossAccount
                || $gainAccount->category !== 'revenue' || $gainAccount->normal_balance !== 'credit' || ! $gainAccount->is_active || ! $gainAccount->allow_posting
                || $lossAccount->category !== 'expense' || $lossAccount->normal_balance !== 'debit' || ! $lossAccount->is_active || ! $lossAccount->allow_posting) {
                abort(response()->json(['error' => ['code' => 'FX_REVALUATION_ACCOUNTS_INVALID', 'message' => 'حساب‌های سیستمی سود و زیان تسعیر ارز وجود ندارند یا تنظیمات آن‌ها معتبر نیست.']], 409));
            }

            $runId = DB::table('business_fx_revaluations')->insertGetId([
                'business_id' => $businessId,
                'period_id' => $period->id,
                'idempotency_key' => $validated['idempotency_key'],
                'preview_hash' => $validated['preview_hash'],
                'status' => 'posted',
                'active_period_key' => (string) $period->id,
                'account_ids' => json_encode(array_values($validated['account_ids']), JSON_THROW_ON_ERROR),
                'calculation_snapshot' => json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'gain_total' => $summary['gain_total'],
                'loss_total' => $summary['loss_total'],
                'created_by_customer_id' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $lines = [];
            foreach ($rows as $row) {
                $difference = round((float) $row['difference'], 2);
                if (abs($difference) < 0.01) {
                    continue;
                }

                $accountDebit = 0.0;
                $accountCredit = 0.0;
                $gain = 0.0;
                $loss = 0.0;
                if ($difference > 0) {
                    $accountDebit = $difference;
                    $gain = $difference;
                } else {
                    $accountCredit = abs($difference);
                    $loss = abs($difference);
                }

                $lines[] = [
                    'business_account_id' => (int) $row['account_id'],
                    'debit' => $accountDebit, 'credit' => $accountCredit,
                    'description' => 'تعدیل مانده '.$row['currency_code'].' - '.$row['account_name'],
                ];
                if ($gain > 0) {
                    $lines[] = ['business_account_id' => (int) $gainAccount->id, 'debit' => 0, 'credit' => $gain, 'description' => 'سود تحقق‌نیافته تسعیر '.$row['currency_code']];
                }
                if ($loss > 0) {
                    $lines[] = ['business_account_id' => (int) $lossAccount->id, 'debit' => $loss, 'credit' => 0, 'description' => 'زیان تحقق‌نیافته تسعیر '.$row['currency_code']];
                }
            }

            $debitCents = array_sum(array_map(fn ($line) => (int) round($line['debit'] * 100), $lines));
            $creditCents = array_sum(array_map(fn ($line) => (int) round($line['credit'] * 100), $lines));
            if (count($lines) < 2 || $debitCents !== $creditCents) {
                throw new RuntimeException('FX revaluation journal is not balanced.');
            }

            $this->ensureSequence($businessId);
            $number = $sequences->next($businessId, 'journal');
            $journalId = DB::table('journal_entries')->insertGetId([
                'business_id' => $businessId,
                'number' => $number,
                'entry_date' => $period->ends_on,
                'status' => 'posted',
                'source_type' => 'fx_revaluation',
                'source_id' => $runId,
                'description' => 'سند تسعیر ارز پایان دوره '.$period->name,
                'posted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($lines as $line) {
                $debit = round((float) $line['debit'], 2);
                $credit = round((float) $line['credit'], 2);
                DB::table('journal_entry_lines')->insert([
                    'journal_entry_id' => $journalId,
                    'business_account_id' => $line['business_account_id'],
                    'currency_code' => $baseCode,
                    'exchange_rate' => '1.0000000000',
                    'foreign_debit' => number_format($debit, 2, '.', ''),
                    'foreign_credit' => number_format($credit, 2, '.', ''),
                    'debit' => number_format($debit, 2, '.', ''),
                    'credit' => number_format($credit, 2, '.', ''),
                    'description' => $line['description'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('business_fx_revaluations')->where('id', $runId)->update([
                'journal_entry_id' => $journalId,
                'updated_at' => now(),
            ]);

            return [
                'run' => DB::table('business_fx_revaluations')->where('id', $runId)->first(),
                'journal' => DB::table('journal_entries')->where('id', $journalId)->first(),
            ];
        });

        if (! empty($result['idempotent_replay'])) {
            return response()->json(['data' => ['run' => $result['run'], 'journal' => $result['journal']], 'idempotent_replay' => true]);
        }

        return response()->json(['data' => $result], 201);
    }

    public function reverse(Request $request, int $run, BusinessSequenceService $sequences): JsonResponse
    {
        if (! $this->canManage($request)) {
            return response()->json(['error' => ['code' => 'FX_REVALUATION_FORBIDDEN', 'message' => 'برگشت سند تسعیر فقط برای مالک یا مدیر کسب‌وکار مجاز است.']], 403);
        }

        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $businessId = (int) $request->attributes->get('current_business')->id;

        $result = DB::transaction(function () use ($businessId, $run, $validated, $request, $sequences): array {
            $record = DB::table('business_fx_revaluations')
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->find($run);
            if (! $record) {
                abort(404);
            }
            if ($record->status === 'reversed' || $record->reversed_journal_entry_id) {
                abort(response()->json(['error' => ['code' => 'FX_REVALUATION_ALREADY_REVERSED', 'message' => 'این سند قبلاً برگشت داده شده است.']], 409));
            }

            $period = DB::table('business_accounting_periods')
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->find($record->period_id);
            if (! $period || $period->status !== 'open') {
                abort(response()->json(['error' => ['code' => 'ACCOUNTING_PERIOD_NOT_OPEN', 'message' => 'برای برگشت سند تسعیر، دوره مالی باید باز باشد.']], 409));
            }

            $original = DB::table('journal_entries')->where('business_id', $businessId)->where('id', $record->journal_entry_id)->first();
            if (! $original || $original->status !== 'posted') {
                abort(response()->json(['error' => ['code' => 'FX_REVALUATION_JOURNAL_NOT_POSTED', 'message' => 'سند اصلی تسعیر ثبت‌شده و معتبر نیست.']], 409));
            }

            $originalLines = DB::table('journal_entry_lines')->where('journal_entry_id', $original->id)->orderBy('id')->get();
            if ($originalLines->count() < 2) {
                abort(response()->json(['error' => ['code' => 'FX_REVALUATION_JOURNAL_INVALID', 'message' => 'سند اصلی ردیف‌های کافی ندارد.']], 409));
            }

            $this->ensureSequence($businessId);
            $number = $sequences->next($businessId, 'journal');
            $reversalId = DB::table('journal_entries')->insertGetId([
                'business_id' => $businessId,
                'number' => $number,
                'entry_date' => $original->entry_date,
                'status' => 'posted',
                'source_type' => 'fx_revaluation_reversal',
                'source_id' => $record->id,
                'description' => 'برگشت سند تسعیر شماره '.$original->number.' - '.$validated['reason'],
                'posted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($originalLines as $line) {
                DB::table('journal_entry_lines')->insert([
                    'journal_entry_id' => $reversalId,
                    'business_account_id' => $line->business_account_id,
                    'party_id' => $line->party_id,
                    'cost_center_id' => $line->cost_center_id,
                    'project_id' => $line->project_id,
                    'currency_code' => $line->currency_code,
                    'exchange_rate' => $line->exchange_rate,
                    'foreign_debit' => $line->foreign_credit,
                    'foreign_credit' => $line->foreign_debit,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'description' => 'برگشت: '.$line->description,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('business_fx_revaluations')->where('id', $record->id)->update([
                'status' => 'reversed',
                'active_period_key' => null,
                'reversed_journal_entry_id' => $reversalId,
                'reversal_reason' => $validated['reason'],
                'reversed_by_customer_id' => $request->user()->id,
                'reversed_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'run' => DB::table('business_fx_revaluations')->where('id', $record->id)->first(),
                'reversal' => DB::table('journal_entries')->where('id', $reversalId)->first(),
            ];
        });

        return response()->json(['data' => $result], 201);
    }

}

<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\BusinessParty;
use App\Models\BusinessCurrency;
use App\Models\BusinessExchangeRate;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\JournalEntry;
use App\Services\Accounting\BusinessSequenceService;
use App\Services\Accounting\AccountingPeriodService;
use App\Services\Accounting\AccountingAccessService;
use App\Services\Accounting\XlsxWorkbook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalEntryController extends Controller
{
    public function accounts(Request $request, AccountingAccessService $access): JsonResponse
    {
        $query = BusinessAccount::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->where('is_active', true);
        $access->applyAccountVisibility($query, $request, 'business_accounts.id');
        $rows = $query
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'category', 'normal_balance', 'parent_id', 'is_system', 'allow_posting']);

        return response()->json(['data' => $rows]);
    }

    public function index(Request $request, AccountingAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'number' => ['nullable', 'integer', 'min:1'],
            'source_type' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'in:draft,posted,voided,reversed'],
            'account_id' => ['nullable', 'integer', 'min:1'],
            'party_id' => ['nullable', 'integer', 'min:1'],
            'line_description' => ['nullable', 'string', 'max:500'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $businessId = (int) $request->attributes->get('current_business')->id;
        if (! empty($validated['party_id'])) {
            abort_unless(BusinessParty::query()->where('business_id', $businessId)->whereKey($validated['party_id'])->exists(), 404);
        }
        if (! empty($validated['account_id'])) {
            abort_unless($access->canAccessAccount($request, (int) $validated['account_id']), 404);
            abort_unless(BusinessAccount::query()->where('business_id', $businessId)
                ->whereKey($validated['account_id'])->exists(), 404);
        }

        $query = JournalEntry::query()->where('business_id', $businessId);
        $access->applyJournalVisibility($query, $request);

        if (! empty($validated['from_date'])) {
            $query->whereDate('entry_date', '>=', $validated['from_date']);
        }
        if (! empty($validated['to_date'])) {
            $query->whereDate('entry_date', '<=', $validated['to_date']);
        }
        if (! empty($validated['number'])) {
            $query->where('number', $validated['number']);
        }
        if (! empty($validated['source_type'])) {
            $query->where('source_type', $validated['source_type']);
        }
        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (! empty($validated['search'])) {
            $term = trim($validated['search']);
            $query->where(function ($searchQuery) use ($term): void {
                $searchQuery->where('description', 'like', '%'.$term.'%')
                    ->orWhere('document_number_2', 'like', '%'.$term.'%')
                    ->orWhere('document_number_3', 'like', '%'.$term.'%');
            });
        }
        if (! empty($validated['account_id']) || ! empty($validated['party_id']) || ! empty($validated['line_description'])) {
            $query->whereHas('lines', function ($lineQuery) use ($validated): void {
                if (! empty($validated['account_id'])) {
                    $lineQuery->where('business_account_id', $validated['account_id']);
                }
                if (! empty($validated['party_id'])) {
                    $lineQuery->where('party_id', $validated['party_id']);
                }
                if (! empty($validated['line_description'])) {
                    $lineQuery->where('description', 'like', '%'.trim($validated['line_description']).'%');
                }
            });
        }

        $rows = $query
            ->with(['lines.account:id,code,name', 'lines.party:id,code,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name'])
            ->orderByDesc('entry_date')
            ->orderByDesc('number')
            ->paginate((int) ($validated['per_page'] ?? 25));

        return response()->json(['data' => $rows]);
    }

    public function accountMatrix(Request $request, AccountingAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'account_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $businessId = (int) $request->attributes->get('current_business')->id;
        $allowedAccountIds = $access->selectedAccountIds($request);
        $allowedDocumentIds = $access->selectedDocumentIds($request);

        $query = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->join('business_accounts as accounts', 'accounts.id', '=', 'lines.business_account_id')
            ->where('entries.business_id', $businessId)
            ->where('entries.status', 'posted')
            ->where('accounts.business_id', $businessId)
            ->where('accounts.is_active', true)
            ->whereDate('entries.entry_date', '>=', $validated['from_date'])
            ->whereDate('entries.entry_date', '<=', $validated['to_date'])
            ->when($allowedAccountIds !== null, fn ($q) => $q->whereIn('accounts.id', $allowedAccountIds))
            ->when($allowedDocumentIds !== null, fn ($q) => $q->whereIn('entries.id', $allowedDocumentIds));

        if (! empty($validated['account_id'])) {
            abort_unless(BusinessAccount::query()->where('business_id', $businessId)->whereKey($validated['account_id'])->exists(), 404);
            abort_unless($access->canAccessAccount($request, (int) $validated['account_id']), 404);
            $query->where('accounts.id', $validated['account_id']);
        }

        $rows = $query
            ->select(['accounts.id as account_id', 'accounts.code', 'accounts.name', 'accounts.category'])
            ->selectRaw("SUBSTR(entries.entry_date, 1, 7) as period")
            ->selectRaw('COALESCE(SUM(lines.debit), 0) as debit_total')
            ->selectRaw('COALESCE(SUM(lines.credit), 0) as credit_total')
            ->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'accounts.category')
            ->groupByRaw('SUBSTR(entries.entry_date, 1, 7)')
            ->orderBy('accounts.code')
            ->orderBy('period')
            ->get();

        $periods = $rows->pluck('period')->unique()->values();
        $accounts = $rows->groupBy('account_id')->map(function ($items): array {
            $first = $items->first();
            $periods = $items->mapWithKeys(fn ($row): array => [$row->period => [
                'debit' => number_format((float) $row->debit_total, 2, '.', ''),
                'credit' => number_format((float) $row->credit_total, 2, '.', ''),
            ]]);

            return [
                'account_id' => (int) $first->account_id,
                'code' => (string) $first->code,
                'name' => (string) $first->name,
                'category' => (string) $first->category,
                'periods' => $periods,
            ];
        })->values();

        $chart = $rows->groupBy('period')->map(fn ($items): array => [
            'period' => (string) $items->first()->period,
            'debit_total' => number_format((float) $items->sum('debit_total'), 2, '.', ''),
            'credit_total' => number_format((float) $items->sum('credit_total'), 2, '.', ''),
        ])->values();

        return response()->json(['data' => [
            'from_date' => $validated['from_date'],
            'to_date' => $validated['to_date'],
            'periods' => $periods,
            'accounts' => $accounts,
            'chart' => $chart,
        ]]);
    }

    public function journalSummary(Request $request, AccountingAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'group_by' => ['nullable', 'in:source_type,status,month'],
            'source_type' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'in:draft,posted,voided,reversed'],
            'account_id' => ['nullable', 'integer', 'min:1'],
            'party_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $businessId = (int) $request->attributes->get('current_business')->id;
        if (! empty($validated['party_id'])) {
            abort_unless(BusinessParty::query()->where('business_id', $businessId)->whereKey($validated['party_id'])->exists(), 404);
        }
        if (! empty($validated['account_id'])) {
            abort_unless($access->canAccessAccount($request, (int) $validated['account_id']), 404);
            abort_unless(BusinessAccount::query()->where('business_id', $businessId)
                ->whereKey($validated['account_id'])->exists(), 404);
        }

        $visibleEntries = JournalEntry::query()->where('business_id', $businessId);
        $access->applyJournalVisibility($visibleEntries, $request);

        $query = DB::table('journal_entries as entries')
            ->join('journal_entry_lines as lines', 'lines.journal_entry_id', '=', 'entries.id')
            ->where('entries.business_id', $businessId)
            ->whereIn('entries.id', $visibleEntries->select('journal_entries.id'));

        if (! empty($validated['from_date'])) {
            $query->whereDate('entries.entry_date', '>=', $validated['from_date']);
        }
        if (! empty($validated['to_date'])) {
            $query->whereDate('entries.entry_date', '<=', $validated['to_date']);
        }
        if (! empty($validated['source_type'])) {
            $query->where('entries.source_type', $validated['source_type']);
        }
        if (! empty($validated['status'])) {
            $query->where('entries.status', $validated['status']);
        }
        if (! empty($validated['account_id'])) {
            $query->where('lines.business_account_id', $validated['account_id']);
        }
        if (! empty($validated['party_id'])) {
            $query->where('lines.party_id', $validated['party_id']);
        }

        $groupBy = $validated['group_by'] ?? 'source_type';
        $groupExpression = match ($groupBy) {
            'status' => 'entries.status',
            'month' => "DATE_FORMAT(entries.entry_date, '%Y-%m')",
            default => 'COALESCE(entries.source_type, \'unknown\')',
        };

        $groups = (clone $query)
            ->selectRaw($groupExpression.' as group_key')
            ->selectRaw('COUNT(DISTINCT entries.id) as document_count')
            ->selectRaw('COALESCE(SUM(lines.debit), 0) as debit_total')
            ->selectRaw('COALESCE(SUM(lines.credit), 0) as credit_total')
            ->groupByRaw($groupExpression)
            ->orderBy('group_key')
            ->get()
            ->map(fn ($row): array => [
                'key' => (string) $row->group_key,
                'document_count' => (int) $row->document_count,
                'debit_total' => number_format((float) $row->debit_total, 2, '.', ''),
                'credit_total' => number_format((float) $row->credit_total, 2, '.', ''),
            ]);

        $totals = (clone $query)
            ->selectRaw('COUNT(DISTINCT entries.id) as document_count')
            ->selectRaw('COALESCE(SUM(lines.debit), 0) as debit_total')
            ->selectRaw('COALESCE(SUM(lines.credit), 0) as credit_total')
            ->first();

        return response()->json(['data' => [
            'group_by' => $groupBy,
            'groups' => $groups,
            'totals' => [
                'document_count' => (int) ($totals->document_count ?? 0),
                'debit_total' => number_format((float) ($totals->debit_total ?? 0), 2, '.', ''),
                'credit_total' => number_format((float) ($totals->credit_total ?? 0), 2, '.', ''),
            ],
        ]]);
    }

    public function store(Request $request, BusinessSequenceService $sequences, AccountingPeriodService $periods, AccountingAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'document_number_2' => ['nullable', 'string', 'max:64'],
            'document_number_3' => ['nullable', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:2', 'max:200'],
            'lines.*.account_id' => ['required', 'integer', 'min:1'],
            'lines.*.party_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.cost_center_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.project_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.currency_code' => ['nullable', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'lines.*.foreign_debit' => ['nullable', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.foreign_credit' => ['nullable', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.credit' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
        ]);

        $businessId = (int) $request->attributes->get('current_business')->id;
        $accountIds = collect($validated['lines'])->pluck('account_id')->map(fn ($id) => (int) $id)->unique()->values();
        foreach ($accountIds as $accountId) {
            if (! $access->canAccessAccount($request, $accountId)) {
                return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'به یکی از حساب‌های انتخاب‌شده برای ثبت سند دسترسی ندارید.']], 403);
            }
        }
        $accounts = BusinessAccount::query()->where('business_id', $businessId)
            ->where('is_active', true)->where('allow_posting', true)
            ->whereIn('id', $accountIds)->get()->keyBy('id');
        if ($accounts->count() !== $accountIds->count()) {
            return response()->json(['error' => ['code' => 'ACCOUNT_NOT_FOUND', 'message' => 'یکی از حساب‌ها در این کسب‌وکار وجود ندارد یا اجازه ثبت ندارد.']], 422);
        }

        $partyIds = collect($validated['lines'])->pluck('party_id')->filter()->unique()->values();
        if ($partyIds->isNotEmpty()) {
            $validParties = BusinessParty::query()->where('business_id', $businessId)->whereIn('id', $partyIds)->count();
            if ($validParties !== $partyIds->count()) {
                return response()->json(['error' => ['code' => 'PARTY_NOT_FOUND', 'message' => 'یکی از طرف‌حساب‌ها متعلق به این کسب‌وکار نیست.']], 422);
            }
            if (BusinessParty::query()->where('business_id', $businessId)->whereIn('parent_id', $partyIds)->exists()) {
                return response()->json(['error' => ['code' => 'PARTY_GROUP_NOT_POSTABLE', 'message' => 'برای ثبت سند باید تفصیلی نهایی را انتخاب کنید؛ گروه تفصیلی قابل ثبت نیست.']], 422);
            }
        }

        $costCenterIds = collect($validated['lines'])->pluck('cost_center_id')->filter()->unique()->values();
        if ($costCenterIds->isNotEmpty() && DB::table('business_cost_centers')->where('business_id', $businessId)->where('is_active', true)->whereIn('id', $costCenterIds)->count() !== $costCenterIds->count()) {
            return response()->json(['error' => ['code' => 'COST_CENTER_NOT_FOUND', 'message' => 'یکی از مراکز هزینه فعال متعلق به این کسب‌وکار نیست.']], 422);
        }

        $projectIds = collect($validated['lines'])->pluck('project_id')->filter()->unique()->values();
        if ($projectIds->isNotEmpty() && DB::table('business_projects')->where('business_id', $businessId)->where('status', 'active')->whereIn('id', $projectIds)->count() !== $projectIds->count()) {
            return response()->json(['error' => ['code' => 'PROJECT_NOT_FOUND', 'message' => 'یکی از پروژه‌های فعال متعلق به این کسب‌وکار نیست.']], 422);
        }

        $business = $request->attributes->get('current_business');
        $baseCurrency = strtoupper($business->base_currency ?: 'IRR');
        $currencyCodes = collect($validated['lines'])->pluck('currency_code')->filter()->map(fn ($code) => strtoupper($code))->unique()->values();
        $currencies = BusinessCurrency::query()->where('business_id', $businessId)->where('is_active', true)
            ->whereIn('code', $currencyCodes)->get()->keyBy('code');
        foreach ($currencyCodes as $code) {
            if ($code !== $baseCurrency && ! $currencies->has($code)) {
                return response()->json(['error' => ['code' => 'CURRENCY_NOT_FOUND', 'message' => 'ارز انتخاب‌شده برای این کسب‌وکار فعال نیست.']], 422);
            }
        }

        foreach ($validated['lines'] as &$line) {
            $code = strtoupper($line['currency_code'] ?? $baseCurrency);
            if ($code === $baseCurrency) {
                if (isset($line['foreign_debit']) || isset($line['foreign_credit'])) {
                    return response()->json(['error' => ['code' => 'BASE_CURRENCY_FOREIGN_AMOUNT_INVALID', 'message' => 'برای ارز پایه مبلغ ارزی جداگانه وارد نمی‌شود.']], 422);
                }
                $line['currency_code'] = $baseCurrency;
                $line['exchange_rate'] = '1.0000000000';
                $line['foreign_debit'] = $line['debit'];
                $line['foreign_credit'] = $line['credit'];
                continue;
            }

            $rate = BusinessExchangeRate::query()->where('business_id', $businessId)
                ->where('currency_code', $code)->whereDate('rate_date', '<=', $validated['entry_date'])
                ->orderByDesc('rate_date')->first();
            if (! $rate) {
                return response()->json(['error' => ['code' => 'EXCHANGE_RATE_NOT_FOUND', 'message' => 'برای ارز انتخاب‌شده تا تاریخ سند نرخ معتبری ثبت نشده است.']], 422);
            }
            $foreignDebit = (float) ($line['foreign_debit'] ?? 0);
            $foreignCredit = (float) ($line['foreign_credit'] ?? 0);
            if (($foreignDebit > 0 && $foreignCredit > 0) || ($foreignDebit <= 0 && $foreignCredit <= 0)) {
                return response()->json(['error' => ['code' => 'INVALID_FOREIGN_JOURNAL_LINE', 'message' => 'هر ردیف ارزی باید فقط در یک طرف و با مبلغ بیشتر از صفر ثبت شود.']], 422);
            }
            $expectedDebit = round($foreignDebit * (float) $rate->rate, 2);
            $expectedCredit = round($foreignCredit * (float) $rate->rate, 2);
            if (round((float) $line['debit'], 2) !== $expectedDebit || round((float) $line['credit'], 2) !== $expectedCredit) {
                return response()->json(['error' => ['code' => 'FOREIGN_AMOUNT_CONVERSION_MISMATCH', 'message' => 'مبلغ پایه باید با نرخ ثبت‌شده در تاریخ سند مطابقت داشته باشد.']], 422);
            }
            $line['currency_code'] = $code;
            $line['exchange_rate'] = $rate->rate;
        }
        unset($line);

        $debitTotal = 0;
        $creditTotal = 0;
        foreach ($validated['lines'] as $line) {
            $debit = (int) round((float) $line['debit'] * 100);
            $credit = (int) round((float) $line['credit'] * 100);
            if (($debit > 0 && $credit > 0) || ($debit === 0 && $credit === 0)) {
                return response()->json(['error' => ['code' => 'INVALID_JOURNAL_LINE', 'message' => 'هر ردیف سند باید فقط در یک طرف و با مبلغ بیشتر از صفر ثبت شود.']], 422);
            }
            $debitTotal += $debit;
            $creditTotal += $credit;
        }
        if ($debitTotal !== $creditTotal) {
            return response()->json(['error' => ['code' => 'JOURNAL_NOT_BALANCED', 'message' => 'جمع بدهکار و بستانکار سند باید برابر باشد.']], 422);
        }

        $entry = DB::transaction(function () use ($businessId, $validated, $sequences, $accounts, $periods): JournalEntry {
            $periods->assertOpen($businessId, $validated['entry_date']);
            $number = $sequences->next($businessId, 'journal');
            $entry = JournalEntry::create([
                'business_id' => $businessId,
                'number' => $number,
                'entry_date' => $validated['entry_date'],
                'document_number_2' => $validated['document_number_2'] ?? null,
                'document_number_3' => $validated['document_number_3'] ?? null,
                'status' => 'posted',
                'source_type' => 'manual',
                'source_id' => $number,
                'description' => $validated['description'] ?? null,
                'posted_at' => now(),
            ]);

            foreach ($validated['lines'] as $line) {
                $entry->lines()->create([
                    'business_account_id' => $accounts->get($line['account_id'])->id,
                    'party_id' => $line['party_id'] ?? null,
                    'cost_center_id' => $line['cost_center_id'] ?? null,
                    'project_id' => $line['project_id'] ?? null,
                    'currency_code' => $line['currency_code'] ?? null,
                    'exchange_rate' => $line['exchange_rate'] ?? null,
                    'foreign_debit' => number_format(round((float) $line['foreign_debit'], 2), 2, '.', ''),
                    'foreign_credit' => number_format(round((float) $line['foreign_credit'], 2), 2, '.', ''),
                    'description' => $line['description'] ?? null,
                    'debit' => number_format(round((float) $line['debit'], 2), 2, '.', ''),
                    'credit' => number_format(round((float) $line['credit'], 2), 2, '.', ''),
                ]);
            }

            return $entry->fresh()->load(['lines.account:id,code,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name']);
        });

        return response()->json(['data' => $entry], 201);
    }

    public function show(Request $request, int $entry, AccountingAccessService $access): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $row = JournalEntry::query()
            ->where('business_id', $businessId)
            ->with('lines.account:id,code,name')
            ->findOrFail($entry);
        abort_unless($access->canAccessJournalEntry($request, (int) $row->id, $businessId), 404);

        return response()->json(['data' => $row]);
    }

    public function generalLedger(Request $request, AccountingAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $account = BusinessAccount::query()->where('business_id', $businessId)->findOrFail($validated['account_id']);
        abort_unless($access->canAccessAccount($request, (int) $account->id), 404);

        $base = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->leftJoin('business_parties as parties', function ($join) use ($businessId): void {
                $join->on('parties.id', '=', 'lines.party_id')->where('parties.business_id', '=', $businessId);
            })
            ->where('entries.business_id', $businessId)
            ->where('entries.status', 'posted')
            ->where('lines.business_account_id', $account->id);
        $documentIds = $access->selectedDocumentIds($request);
        if ($documentIds !== null) {
            $base->whereIn('entries.id', $documentIds);
        }

        $openingQuery = clone $base;
        if (! empty($validated['from_date'])) {
            $openingQuery->whereDate('entries.entry_date', '<', $validated['from_date']);
        } else {
            $openingQuery->whereRaw('1 = 0');
        }
        $opening = (float) $openingQuery->selectRaw('COALESCE(SUM(lines.debit - lines.credit), 0) as balance')->value('balance');

        $rowsQuery = clone $base;
        if (! empty($validated['from_date'])) {
            $rowsQuery->whereDate('entries.entry_date', '>=', $validated['from_date']);
        }
        if (! empty($validated['to_date'])) {
            $rowsQuery->whereDate('entries.entry_date', '<=', $validated['to_date']);
        }
        $rows = $rowsQuery->orderBy('entries.entry_date')->orderBy('entries.number')->orderBy('lines.id')
            ->get([
                'lines.id', 'entries.number', 'entries.entry_date', 'entries.description as entry_description',
                'lines.description', 'lines.debit', 'lines.credit', 'parties.id as party_id', 'parties.name as party_name',
            ])->map(function ($line) use (&$opening): array {
                $opening = round($opening + (float) $line->debit - (float) $line->credit, 2);

                return [
                    'id' => $line->id,
                    'entry_number' => $line->number,
                    'entry_date' => $line->entry_date,
                    'description' => $line->description ?: $line->entry_description,
                    'party_id' => $line->party_id,
                    'party_name' => $line->party_name,
                    'debit' => number_format((float) $line->debit, 2, '.', ''),
                    'credit' => number_format((float) $line->credit, 2, '.', ''),
                    'running_balance' => number_format($opening, 2, '.', ''),
                ];
            });

        return response()->json([
            'account' => ['id' => $account->id, 'code' => $account->code, 'name' => $account->name, 'normal_balance' => $account->normal_balance],
            'opening_balance' => number_format($rows->isEmpty() ? $opening : (float) $rows->first()['running_balance'] - (float) $rows->first()['debit'] + (float) $rows->first()['credit'], 2, '.', ''),
            'data' => $rows,
            'closing_balance' => number_format($opening, 2, '.', ''),
        ]);
    }

    public function partyLedger(Request $request, AccountingAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'party_id' => ['required', 'integer'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'include_descendants' => ['sometimes', 'boolean'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $party = BusinessParty::query()->where('business_id', $businessId)->findOrFail($validated['party_id']);
        $partyIds = [(int) $party->id];
        if ($request->boolean('include_descendants')) {
            $allParties = BusinessParty::query()->where('business_id', $businessId)->get(['id', 'parent_id']);
            $children = $allParties->groupBy(fn ($row) => $row->parent_id ?: 0);
            $visited = [(int) $party->id => true];
            $frontier = [(int) $party->id];
            while ($frontier !== []) {
                $next = [];
                foreach ($frontier as $parentId) {
                    foreach ($children->get($parentId, collect()) as $child) {
                        $childId = (int) $child->id;
                        if (! isset($visited[$childId])) {
                            $visited[$childId] = true;
                            $partyIds[] = $childId;
                            $next[] = $childId;
                        }
                    }
                }
                $frontier = $next;
            }
        }

        $base = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->join('business_accounts as accounts', 'accounts.id', '=', 'lines.business_account_id')
            ->leftJoin('business_parties as line_parties', function ($join) use ($businessId): void {
                $join->on('line_parties.id', '=', 'lines.party_id')->where('line_parties.business_id', '=', $businessId);
            })
            ->where('entries.business_id', $businessId)->where('entries.status', 'posted')
            ->where('accounts.business_id', $businessId)->whereIn('lines.party_id', $partyIds);
        $allowedAccountIds = $access->selectedAccountIds($request);
        if ($allowedAccountIds !== null) {
            $base->whereIn('lines.business_account_id', $allowedAccountIds);
        }
        $allowedDocumentIds = $access->selectedDocumentIds($request);
        if ($allowedDocumentIds !== null) {
            $base->whereIn('entries.id', $allowedDocumentIds);
        }

        $openingQuery = clone $base;
        if (! empty($validated['from_date'])) $openingQuery->whereDate('entries.entry_date', '<', $validated['from_date']);
        else $openingQuery->whereRaw('1 = 0');
        $opening = (float) $openingQuery->selectRaw('COALESCE(SUM(lines.debit - lines.credit), 0) as balance')->value('balance');

        $rowsQuery = clone $base;
        if (! empty($validated['from_date'])) $rowsQuery->whereDate('entries.entry_date', '>=', $validated['from_date']);
        if (! empty($validated['to_date'])) $rowsQuery->whereDate('entries.entry_date', '<=', $validated['to_date']);
        $rows = $rowsQuery->orderBy('entries.entry_date')->orderBy('entries.number')->orderBy('lines.id')
            ->get([
                'lines.id', 'entries.number', 'entries.entry_date', 'entries.description as entry_description',
                'lines.description', 'lines.debit', 'lines.credit', 'accounts.code as account_code',
                'accounts.name as account_name', 'line_parties.code as party_code', 'line_parties.name as party_name',
            ])->map(function ($line) use (&$opening): array {
                $opening = round($opening + (float) $line->debit - (float) $line->credit, 2);
                return [
                    'id' => $line->id, 'entry_number' => $line->number, 'entry_date' => $line->entry_date,
                    'party_code' => $line->party_code, 'party_name' => $line->party_name,
                    'account_code' => $line->account_code, 'account_name' => $line->account_name,
                    'description' => $line->description ?: $line->entry_description,
                    'debit' => number_format((float) $line->debit, 2, '.', ''),
                    'credit' => number_format((float) $line->credit, 2, '.', ''),
                    'running_balance' => number_format($opening, 2, '.', ''),
                ];
            });
        $first = $rows->first();
        $openingBalance = $first
            ? round((float) $first['running_balance'] - (float) $first['debit'] + (float) $first['credit'], 2)
            : $opening;

        return response()->json([
            'party' => ['id' => $party->id, 'code' => $party->code, 'name' => $party->name],
            'included_party_count' => count($partyIds),
            'opening_balance' => number_format($openingBalance, 2, '.', ''),
            'data' => $rows,
            'closing_balance' => number_format($opening, 2, '.', ''),
        ]);
    }

    public function trialBalance(Request $request, AccountingAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $fromDate = $validated['from_date'] ?? null;
        $toDate = $validated['to_date'] ?? null;
        $allowedAccountIds = $access->selectedAccountIds($request);
        $allowedDocumentIds = $access->selectedDocumentIds($request);

        $rows = DB::table('business_accounts as accounts')
            ->leftJoin('journal_entry_lines as lines', 'lines.business_account_id', '=', 'accounts.id')
            ->leftJoin('journal_entries as entries', function ($join) use ($businessId, $toDate): void {
                $join->on('entries.id', '=', 'lines.journal_entry_id')
                    ->where('entries.business_id', $businessId)
                    ->where('entries.status', 'posted');
                if ($toDate) {
                    $join->whereDate('entries.entry_date', '<=', $toDate);
                }
            })
            ->where('accounts.business_id', $businessId)
            ->where('accounts.is_active', true)
            ->when($allowedAccountIds !== null, fn ($query) => $query->whereIn('accounts.id', $allowedAccountIds))
            ->when($allowedDocumentIds !== null, fn ($query) => $query->whereIn('entries.id', $allowedDocumentIds))
            ->select([
                'accounts.id',
                'accounts.code',
                'accounts.name',
                'accounts.category',
                'accounts.normal_balance',
            ])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN entries.id IS NOT NULL AND (? IS NOT NULL AND DATE(entries.entry_date) < ?) THEN lines.debit ELSE 0 END), 0) as opening_debit_total',
                [$fromDate, $fromDate]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN entries.id IS NOT NULL AND (? IS NOT NULL AND DATE(entries.entry_date) < ?) THEN lines.credit ELSE 0 END), 0) as opening_credit_total',
                [$fromDate, $fromDate]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN entries.id IS NOT NULL AND (? IS NULL OR DATE(entries.entry_date) >= ?) THEN lines.debit ELSE 0 END), 0) as period_debit_total',
                [$fromDate, $fromDate]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN entries.id IS NOT NULL AND (? IS NULL OR DATE(entries.entry_date) >= ?) THEN lines.credit ELSE 0 END), 0) as period_credit_total',
                [$fromDate, $fromDate]
            )
            ->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'accounts.category', 'accounts.normal_balance')
            ->orderBy('accounts.code')
            ->get()
            ->map(function ($row): array {
                $openingDebit = round((float) $row->opening_debit_total, 2);
                $openingCredit = round((float) $row->opening_credit_total, 2);
                $periodDebit = round((float) $row->period_debit_total, 2);
                $periodCredit = round((float) $row->period_credit_total, 2);
                $closingNet = round(($openingDebit - $openingCredit) + ($periodDebit - $periodCredit), 2);

                return [
                    'id' => $row->id,
                    'code' => $row->code,
                    'name' => $row->name,
                    'category' => $row->category,
                    'normal_balance' => $row->normal_balance,
                    'opening_debit_total' => number_format($openingDebit, 2, '.', ''),
                    'opening_credit_total' => number_format($openingCredit, 2, '.', ''),
                    'period_debit_total' => number_format($periodDebit, 2, '.', ''),
                    'period_credit_total' => number_format($periodCredit, 2, '.', ''),
                    'closing_debit_balance' => number_format(max(0, $closingNet), 2, '.', ''),
                    'closing_credit_balance' => number_format(max(0, -$closingNet), 2, '.', ''),
                    // Backward-compatible aliases used by existing report screens.
                    'debit_total' => number_format($periodDebit, 2, '.', ''),
                    'credit_total' => number_format($periodCredit, 2, '.', ''),
                    'debit_balance' => number_format(max(0, $closingNet), 2, '.', ''),
                    'credit_balance' => number_format(max(0, -$closingNet), 2, '.', ''),
                ];
            });

        $baseCurrency = strtoupper((string) DB::table('businesses')->where('id', $businessId)->value('base_currency') ?: 'IRR');

        // Keep currency ledgers separate. The legacy/base columns above remain
        // unchanged and continue to drive the 8-column base-currency report.
        $currencyRows = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->join('business_accounts as accounts', 'accounts.id', '=', 'lines.business_account_id')
            ->where('entries.business_id', $businessId)
            ->where('entries.status', 'posted')
            ->where('accounts.business_id', $businessId)
            ->where('accounts.is_active', true)
            ->when($allowedAccountIds !== null, fn ($query) => $query->whereIn('accounts.id', $allowedAccountIds))
            ->when($allowedDocumentIds !== null, fn ($query) => $query->whereIn('entries.id', $allowedDocumentIds))
            ->when($toDate, fn ($query) => $query->whereDate('entries.entry_date', '<=', $toDate))
            ->select(['accounts.id as account_id'])
            // Normalize legacy NULL currency codes and explicit base-currency codes
            // before grouping so both generations of journal lines share one balance.
            ->selectRaw('COALESCE(lines.currency_code, ?) as resolved_currency_code', [$baseCurrency])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN (? IS NOT NULL AND DATE(entries.entry_date) < ?) THEN CASE WHEN COALESCE(lines.currency_code, ?) = ? THEN COALESCE(lines.foreign_debit, lines.debit) ELSE COALESCE(lines.foreign_debit, 0) END ELSE 0 END), 0) as opening_debit_total',
                [$fromDate, $fromDate, $baseCurrency, $baseCurrency]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN (? IS NOT NULL AND DATE(entries.entry_date) < ?) THEN CASE WHEN COALESCE(lines.currency_code, ?) = ? THEN COALESCE(lines.foreign_credit, lines.credit) ELSE COALESCE(lines.foreign_credit, 0) END ELSE 0 END), 0) as opening_credit_total',
                [$fromDate, $fromDate, $baseCurrency, $baseCurrency]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN (? IS NULL OR DATE(entries.entry_date) >= ?) THEN CASE WHEN COALESCE(lines.currency_code, ?) = ? THEN COALESCE(lines.foreign_debit, lines.debit) ELSE COALESCE(lines.foreign_debit, 0) END ELSE 0 END), 0) as period_debit_total',
                [$fromDate, $fromDate, $baseCurrency, $baseCurrency]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN (? IS NULL OR DATE(entries.entry_date) >= ?) THEN CASE WHEN COALESCE(lines.currency_code, ?) = ? THEN COALESCE(lines.foreign_credit, lines.credit) ELSE COALESCE(lines.foreign_credit, 0) END ELSE 0 END), 0) as period_credit_total',
                [$fromDate, $fromDate, $baseCurrency, $baseCurrency]
            )
            ->groupBy('accounts.id')
            ->groupByRaw('COALESCE(lines.currency_code, ?)', [$baseCurrency])
            ->orderBy('accounts.id')
            ->orderBy('resolved_currency_code')
            ->get()
            ->map(function ($row): array {
                $openingDebit = round((float) $row->opening_debit_total, 2);
                $openingCredit = round((float) $row->opening_credit_total, 2);
                $periodDebit = round((float) $row->period_debit_total, 2);
                $periodCredit = round((float) $row->period_credit_total, 2);
                $closingNet = round(($openingDebit - $openingCredit) + ($periodDebit - $periodCredit), 2);

                return [
                    'account_id' => (int) $row->account_id,
                    'currency_code' => $row->resolved_currency_code,
                    'opening_debit_total' => number_format($openingDebit, 2, '.', ''),
                    'opening_credit_total' => number_format($openingCredit, 2, '.', ''),
                    'period_debit_total' => number_format($periodDebit, 2, '.', ''),
                    'period_credit_total' => number_format($periodCredit, 2, '.', ''),
                    'closing_debit_balance' => number_format(max(0, $closingNet), 2, '.', ''),
                    'closing_credit_balance' => number_format(max(0, -$closingNet), 2, '.', ''),
                ];
            })
            ->groupBy('account_id');

        $currencyCount = $currencyRows->flatMap(fn ($balances) => $balances)->pluck('currency_code')->unique()->count();
        $rows = $rows->map(function (array $row) use ($currencyRows): array {
            $row['currency_balances'] = $currencyRows->get($row['id'], collect())
                ->map(fn (array $balance): array => collect($balance)->except('account_id')->all())
                ->values()->all();

            return $row;
        });

        $totalOpeningDebit = round($rows->sum(fn (array $row): float => (float) $row['opening_debit_total']), 2);
        $totalOpeningCredit = round($rows->sum(fn (array $row): float => (float) $row['opening_credit_total']), 2);
        $totalPeriodDebit = round($rows->sum(fn (array $row): float => (float) $row['period_debit_total']), 2);
        $totalPeriodCredit = round($rows->sum(fn (array $row): float => (float) $row['period_credit_total']), 2);
        $totalClosingDebit = round($rows->sum(fn (array $row): float => (float) $row['closing_debit_balance']), 2);
        $totalClosingCredit = round($rows->sum(fn (array $row): float => (float) $row['closing_credit_balance']), 2);

        return response()->json([
            'data' => $rows,
            'summary' => [
                'opening_debit_total' => number_format($totalOpeningDebit, 2, '.', ''),
                'opening_credit_total' => number_format($totalOpeningCredit, 2, '.', ''),
                'period_debit_total' => number_format($totalPeriodDebit, 2, '.', ''),
                'period_credit_total' => number_format($totalPeriodCredit, 2, '.', ''),
                'closing_debit_total' => number_format($totalClosingDebit, 2, '.', ''),
                'closing_credit_total' => number_format($totalClosingCredit, 2, '.', ''),
                'total_debit' => number_format($totalPeriodDebit, 2, '.', ''),
                'total_credit' => number_format($totalPeriodCredit, 2, '.', ''),
                'base_currency' => $baseCurrency,
                'currency_count' => $currencyCount,
                'is_balanced' => abs($totalClosingDebit - $totalClosingCredit) < 0.01,
            ],
        ]);
    }


    public function partyBalances(Request $request, AccountingAccessService $access): JsonResponse
    {
        $type = (string) $request->query('type', 'receivable');
        if (! in_array($type, ['receivable', 'payable'], true)) {
            return response()->json(['error' => ['code' => 'INVALID_TYPE', 'message' => 'نوع مانده طرف‌حساب معتبر نیست.']], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $controlCode = $type === 'receivable' ? '1100' : '2100';
        $this->assertControlAccountAccess($request, $access, $businessId, $controlCode);
        $invoiceType = $type === 'receivable' ? 'sales' : 'purchase';
        $model = $type === 'receivable' ? SalesInvoice::class : PurchaseInvoice::class;
        $documentType = $type === 'receivable' ? 'receipt' : 'payment';
        $openingSide = $type === 'receivable' ? 'debit' : 'credit';

        $invoiceTotals = $model::query()->where('business_id', $businessId)->where('status', 'posted')
            ->selectRaw('party_id, SUM(grand_total) as invoiced_total')
            ->groupBy('party_id')->get()->keyBy('party_id');

        $settledTotals = DB::table('treasury_allocations')
            ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
            ->where('treasury_allocations.business_id', $businessId)
            ->where('treasury_allocations.invoice_type', $invoiceType)
            ->where('treasury_documents.type', $documentType)
            ->where('treasury_documents.status', 'posted')
            ->selectRaw('treasury_documents.party_id, SUM(treasury_allocations.amount) as settled_total')
            ->groupBy('treasury_documents.party_id')->get()->keyBy('party_id');

        $openingSettledTotals = DB::table('treasury_allocations')
            ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
            ->where('treasury_allocations.business_id', $businessId)
            ->where('treasury_allocations.invoice_type', 'opening_balance')
            ->where('treasury_documents.type', $documentType)
            ->where('treasury_documents.status', 'posted')
            ->selectRaw('treasury_documents.party_id, SUM(treasury_allocations.amount) as settled_total')
            ->groupBy('treasury_documents.party_id')->get()->keyBy('party_id');

        $rows = BusinessParty::query()->where('business_id', $businessId)->orderBy('name')->get(['id', 'code', 'name', 'type', 'opening_balance', 'opening_balance_side'])
            ->map(function (BusinessParty $party) use ($invoiceTotals, $settledTotals, $openingSettledTotals, $openingSide): array {
                $invoiced = round((float) ($invoiceTotals->get($party->id)?->invoiced_total ?? 0), 2);
                $invoiceSettled = round((float) ($settledTotals->get($party->id)?->settled_total ?? 0), 2);
                $openingSettled = round((float) ($openingSettledTotals->get($party->id)?->settled_total ?? 0), 2);
                $settled = round($invoiceSettled + $openingSettled, 2);
                $opening = $party->opening_balance_side === $openingSide ? round((float) $party->opening_balance, 2) : 0.0;
                $remaining = round(max(0, $invoiced + $opening - $settled), 2);

                return [
                    'party_id' => $party->id,
                    'code' => $party->code,
                    'name' => $party->name,
                    'invoiced_total' => number_format($invoiced, 2, '.', ''),
                    'opening_balance_total' => number_format($opening, 2, '.', ''),
                    'opening_balance_settled_total' => number_format($openingSettled, 2, '.', ''),
                    'settled_total' => number_format($settled, 2, '.', ''),
                    'outstanding_balance' => number_format($remaining, 2, '.', ''),
                ];
            });

        return response()->json([
            'data' => $rows,
            'summary' => [
                'invoiced_total' => number_format($rows->sum(fn (array $row): float => (float) $row['invoiced_total']), 2, '.', ''),
                'opening_balance_total' => number_format($rows->sum(fn (array $row): float => (float) $row['opening_balance_total']), 2, '.', ''),
                'settled_total' => number_format($rows->sum(fn (array $row): float => (float) $row['settled_total']), 2, '.', ''),
                'outstanding_balance' => number_format($rows->sum(fn (array $row): float => (float) $row['outstanding_balance']), 2, '.', ''),
            ],
        ]);
    }

    public function exportJournalEntriesXlsx(Request $request, AccountingAccessService $access, XlsxWorkbook $workbook)
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'number' => ['nullable', 'integer', 'min:1'],
            'source_type' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'in:draft,posted,voided,reversed'],
            'account_id' => ['nullable', 'integer', 'min:1'],
            'party_id' => ['nullable', 'integer', 'min:1'],
            'line_description' => ['nullable', 'string', 'max:500'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $businessId = (int) $request->attributes->get('current_business')->id;
        if (! empty($validated['account_id'])) {
            abort_unless($access->canAccessAccount($request, (int) $validated['account_id']), 404);
            abort_unless(BusinessAccount::query()->where('business_id', $businessId)
                ->whereKey($validated['account_id'])->exists(), 404);
        }

        $query = JournalEntry::query()->where('business_id', $businessId);
        $access->applyJournalVisibility($query, $request);

        if (! empty($validated['from_date'])) {
            $query->whereDate('entry_date', '>=', $validated['from_date']);
        }
        if (! empty($validated['to_date'])) {
            $query->whereDate('entry_date', '<=', $validated['to_date']);
        }
        if (! empty($validated['number'])) {
            $query->where('number', $validated['number']);
        }
        if (! empty($validated['source_type'])) {
            $query->where('source_type', $validated['source_type']);
        }
        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (! empty($validated['search'])) {
            $term = trim($validated['search']);
            $query->where(function ($searchQuery) use ($term): void {
                $searchQuery->where('description', 'like', '%'.$term.'%')
                    ->orWhere('document_number_2', 'like', '%'.$term.'%')
                    ->orWhere('document_number_3', 'like', '%'.$term.'%');
            });
        }
        if (! empty($validated['account_id']) || ! empty($validated['party_id']) || ! empty($validated['line_description'])) {
            $query->whereHas('lines', function ($lineQuery) use ($validated): void {
                if (! empty($validated['account_id'])) {
                    $lineQuery->where('business_account_id', $validated['account_id']);
                }
                if (! empty($validated['party_id'])) {
                    $lineQuery->where('party_id', $validated['party_id']);
                }
                if (! empty($validated['line_description'])) {
                    $lineQuery->where('description', 'like', '%'.trim($validated['line_description']).'%');
                }
            });
        }

        $entries = $query->with('lines.account:id,code,name')
            ->orderBy('entry_date')->orderBy('number')->get();
        $rows = [];
        foreach ($entries as $entry) {
            foreach ($entry->lines as $line) {
                $rows[] = [
                    $entry->entry_date?->toDateString() ?? '',
                    $entry->number,
                    $entry->document_number_2 ?? '',
                    $entry->document_number_3 ?? '',
                    $entry->status,
                    $entry->source_type,
                    $line->account?->code ?? '',
                    $line->account?->name ?? '',
                    $entry->description ?? '',
                    $line->description ?? '',
                    $line->debit,
                    $line->credit,
                ];
            }
        }

        return $this->xlsxResponse(
            $workbook,
            'اسناد حسابداری',
            ['تاریخ', 'شماره سند', 'شماره دوم', 'شماره سوم', 'وضعیت', 'منشأ', 'کد حساب', 'عنوان حساب', 'شرح سند', 'شرح ردیف', 'بدهکار', 'بستانکار'],
            $rows,
            [10, 11],
            'journal-entries'
        );
    }

    public function exportGeneralLedgerXlsx(Request $request, AccountingAccessService $access, XlsxWorkbook $workbook)
    {
        $payload = $this->generalLedger($request, $access)->getData(true);
        $rows = [];
        foreach (($payload['data'] ?? []) as $line) {
            $rows[] = [
                $line['entry_date'] ?? '',
                $line['entry_number'] ?? '',
                $line['description'] ?? '',
                $line['party_name'] ?? '',
                $line['debit'] ?? '0',
                $line['credit'] ?? '0',
                $line['running_balance'] ?? '0',
            ];
        }

        return $this->xlsxResponse($workbook, 'گردش حساب', ['تاریخ', 'شماره سند', 'شرح', 'طرف‌حساب', 'بدهکار', 'بستانکار', 'مانده'], $rows, [4, 5, 6], 'general-ledger');
    }

    public function exportPartyLedgerXlsx(Request $request, AccountingAccessService $access, XlsxWorkbook $workbook)
    {
        $payload = $this->partyLedger($request, $access)->getData(true);
        $rows = [];
        foreach (($payload['data'] ?? []) as $line) {
            $rows[] = [
                $line['entry_date'] ?? '',
                $line['entry_number'] ?? '',
                $line['party_code'] ?? '',
                $line['party_name'] ?? '',
                $line['account_code'] ?? '',
                $line['account_name'] ?? '',
                $line['description'] ?? '',
                $line['debit'] ?? '0',
                $line['credit'] ?? '0',
                $line['running_balance'] ?? '0',
            ];
        }

        return $this->xlsxResponse($workbook, 'گردش طرف حساب', ['تاریخ', 'شماره سند', 'کد تفصیلی', 'طرف‌حساب', 'کد حساب', 'عنوان حساب', 'شرح', 'بدهکار', 'بستانکار', 'مانده'], $rows, [7, 8, 9], 'party-ledger');
    }

    public function exportPartyBalancesXlsx(Request $request, AccountingAccessService $access, XlsxWorkbook $workbook)
    {
        $payload = $this->partyBalances($request, $access)->getData(true);
        $rows = [];
        foreach (($payload['data'] ?? []) as $line) {
            $rows[] = [
                $line['code'] ?? '',
                $line['name'] ?? '',
                $line['invoiced_total'] ?? '0',
                $line['opening_balance_total'] ?? '0',
                $line['opening_balance_settled_total'] ?? '0',
                $line['settled_total'] ?? '0',
                $line['outstanding_balance'] ?? '0',
            ];
        }

        $type = $request->query('type', 'receivable') === 'payable' ? 'payables' : 'receivables';
        $title = $type === 'payables' ? 'مانده بدهکاران' : 'مانده بستانکاران';

        return $this->xlsxResponse($workbook, $title, ['کد طرف‌حساب', 'نام طرف‌حساب', 'جمع فاکتورها', 'مانده افتتاحیه', 'تسویه افتتاحیه', 'جمع پرداخت/دریافت', 'مانده باز'], $rows, [2, 3, 4, 5, 6], $type);
    }

    public function exportReconciliationXlsx(Request $request, AccountingAccessService $access, XlsxWorkbook $workbook)
    {
        $payload = $this->reconciliation($request, $access)->getData(true);
        $data = $payload['data'] ?? [];
        $rows = [];
        foreach (['receivables' => 'دریافتنی‌ها', 'payables' => 'پرداختنی‌ها'] as $key => $label) {
            $item = $data[$key] ?? [];
            $rows[] = [
                $label,
                $item['subledger_balance'] ?? '0',
                $item['general_ledger_balance'] ?? '0',
                $item['difference'] ?? '0',
                ! empty($item['is_reconciled']) ? 'تطبیق‌شده' : 'دارای اختلاف',
            ];
        }

        return $this->xlsxResponse($workbook, 'مغایرت‌گیری', ['سرفصل', 'مانده تفصیلی', 'مانده کل', 'اختلاف', 'وضعیت'], $rows, [1, 2, 3], 'account-reconciliation');
    }

    private function xlsxResponse(XlsxWorkbook $workbook, string $sheetName, array $headers, array $rows, array $numericColumns, string $prefix)
    {
        $binary = $workbook->make($sheetName, $headers, $rows, $numericColumns);
        $filename = $prefix . '-' . now()->format('Ymd-His') . '.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8' . "''" . rawurlencode($filename),
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportTrialBalanceXlsx(Request $request, AccountingAccessService $access, XlsxWorkbook $workbook)
    {
        $payload = $this->trialBalance($request, $access)->getData(true);
        $headers = ['کد حساب', 'عنوان حساب', 'گروه', 'ارز', 'مانده اول بدهکار', 'مانده اول بستانکار', 'گردش بدهکار', 'گردش بستانکار', 'مانده پایان بدهکار', 'مانده پایان بستانکار'];
        $categoryNames = ['asset' => 'دارایی', 'liability' => 'بدهی', 'equity' => 'حقوق مالکانه', 'revenue' => 'درآمد', 'expense' => 'هزینه'];
        $rows = [];

        foreach (($payload['data'] ?? []) as $account) {
            $category = $categoryNames[$account['category'] ?? ''] ?? ($account['category'] ?? '');
            $rows[] = [
                $account['code'] ?? '',
                $account['name'] ?? '',
                $category,
                $payload['summary']['base_currency'] ?? 'IRR',
                $account['opening_debit_total'] ?? '0',
                $account['opening_credit_total'] ?? '0',
                $account['period_debit_total'] ?? '0',
                $account['period_credit_total'] ?? '0',
                $account['closing_debit_balance'] ?? '0',
                $account['closing_credit_balance'] ?? '0',
            ];

            foreach (($account['currency_balances'] ?? []) as $currency) {
                if (($currency['currency_code'] ?? null) === ($payload['summary']['base_currency'] ?? 'IRR')) {
                    continue;
                }
                $rows[] = [
                    $account['code'] ?? '',
                    $account['name'] ?? '',
                    $category . ' - گردش ارزی',
                    $currency['currency_code'] ?? '',
                    $currency['opening_debit_total'] ?? '0',
                    $currency['opening_credit_total'] ?? '0',
                    $currency['period_debit_total'] ?? '0',
                    $currency['period_credit_total'] ?? '0',
                    $currency['closing_debit_balance'] ?? '0',
                    $currency['closing_credit_balance'] ?? '0',
                ];
            }
        }

        $binary = $workbook->make('تراز آزمایشی', $headers, $rows, [4, 5, 6, 7, 8, 9]);
        $filename = 'trial-balance-' . now()->format('Ymd-His') . '.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8\'\'' . rawurlencode($filename),
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function reconciliation(Request $request, AccountingAccessService $access): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $this->assertControlAccountAccess($request, $access, $businessId, '1100');
        $this->assertControlAccountAccess($request, $access, $businessId, '2100');
        $receivableRows = $this->partyBalanceRows($businessId, 'receivable');
        $payableRows = $this->partyBalanceRows($businessId, 'payable');
        $receivableSubledger = round($receivableRows->sum(fn (array $row): float => (float) $row['outstanding_balance']), 2);
        $payableSubledger = round($payableRows->sum(fn (array $row): float => (float) $row['outstanding_balance']), 2);

        $receivableGl = $this->accountNetBalance($businessId, '1100');
        $payableGl = -$this->accountNetBalance($businessId, '2100');
        $receivableDifference = round($receivableGl - $receivableSubledger, 2);
        $payableDifference = round($payableGl - $payableSubledger, 2);

        return response()->json([
            'data' => [
                'receivables' => [
                    'subledger_balance' => number_format($receivableSubledger, 2, '.', ''),
                    'general_ledger_balance' => number_format($receivableGl, 2, '.', ''),
                    'difference' => number_format($receivableDifference, 2, '.', ''),
                    'is_reconciled' => abs($receivableDifference) < 0.01,
                ],
                'payables' => [
                    'subledger_balance' => number_format($payableSubledger, 2, '.', ''),
                    'general_ledger_balance' => number_format($payableGl, 2, '.', ''),
                    'difference' => number_format($payableDifference, 2, '.', ''),
                    'is_reconciled' => abs($payableDifference) < 0.01,
                ],
                'is_reconciled' => abs($receivableDifference) < 0.01 && abs($payableDifference) < 0.01,
            ],
        ]);
    }


    private function assertControlAccountAccess(Request $request, AccountingAccessService $access, int $businessId, string $code): void
    {
        $accountId = BusinessAccount::query()
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->value('id');
        abort_unless($accountId && $access->canAccessAccount($request, (int) $accountId), 404);
        abort_if($access->selectedDocumentIds($request) !== null, 403, 'برای مشاهده این گزارش، دسترسی به همه اسناد حسابداری لازم است.');
    }

    private function partyBalanceRows(int $businessId, string $type): \Illuminate\Support\Collection
    {
        $model = $type === 'receivable' ? SalesInvoice::class : PurchaseInvoice::class;
        $invoiceType = $type === 'receivable' ? 'sales' : 'purchase';
        $documentType = $type === 'receivable' ? 'receipt' : 'payment';
        $openingSide = $type === 'receivable' ? 'debit' : 'credit';

        $invoiceTotals = $model::query()->where('business_id', $businessId)->where('status', 'posted')
            ->selectRaw('party_id, SUM(grand_total) as invoiced_total')
            ->groupBy('party_id')->get()->keyBy('party_id');
        $settledTotals = DB::table('treasury_allocations')
            ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
            ->where('treasury_allocations.business_id', $businessId)
            ->where('treasury_allocations.invoice_type', $invoiceType)
            ->where('treasury_documents.type', $documentType)
            ->where('treasury_documents.status', 'posted')
            ->selectRaw('treasury_documents.party_id, SUM(treasury_allocations.amount) as settled_total')
            ->groupBy('treasury_documents.party_id')->get()->keyBy('party_id');

        $openingSettledTotals = DB::table('treasury_allocations')
            ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
            ->where('treasury_allocations.business_id', $businessId)
            ->where('treasury_allocations.invoice_type', 'opening_balance')
            ->where('treasury_documents.type', $documentType)
            ->where('treasury_documents.status', 'posted')
            ->selectRaw('treasury_documents.party_id, SUM(treasury_allocations.amount) as settled_total')
            ->groupBy('treasury_documents.party_id')->get()->keyBy('party_id');

        return BusinessParty::query()->where('business_id', $businessId)
            ->get(['id', 'opening_balance', 'opening_balance_side'])
            ->map(function (BusinessParty $party) use ($invoiceTotals, $settledTotals, $openingSettledTotals, $openingSide): array {
                $invoiced = (float) ($invoiceTotals->get($party->id)?->invoiced_total ?? 0);
                $settled = (float) ($settledTotals->get($party->id)?->settled_total ?? 0)
                    + (float) ($openingSettledTotals->get($party->id)?->settled_total ?? 0);
                $opening = $party->opening_balance_side === $openingSide ? (float) $party->opening_balance : 0.0;

                return ['outstanding_balance' => number_format(max(0, $invoiced + $opening - $settled), 2, '.', '')];
            });
    }

    private function accountNetBalance(int $businessId, string $code): float
    {
        return (float) DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->join('business_accounts', 'business_accounts.id', '=', 'journal_entry_lines.business_account_id')
            ->where('journal_entries.business_id', $businessId)
            ->where('journal_entries.status', 'posted')
            ->where('business_accounts.business_id', $businessId)
            ->where('business_accounts.code', $code)
            ->selectRaw('COALESCE(SUM(journal_entry_lines.debit - journal_entry_lines.credit), 0) as balance')
            ->value('balance');
    }


}

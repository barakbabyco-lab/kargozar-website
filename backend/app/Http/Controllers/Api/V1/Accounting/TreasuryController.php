<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\BusinessCashAccount;
use App\Models\BusinessParty;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\TreasuryDocument;
use App\Models\JournalEntry;
use App\Services\Accounting\BusinessSequenceService;
use App\Services\Accounting\AccountingAccessService;
use App\Services\Accounting\AccountingPeriodService;
use App\Services\Accounting\InvoiceCurrencyResolver;
use App\Services\Accounting\XlsxWorkbook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TreasuryController extends Controller
{
    private function invoiceConfig(string $type): array
    {
        return $type === 'receipt'
            ? [SalesInvoice::class, 'sales', '1100', 'دریافت از مشتری']
            : [PurchaseInvoice::class, 'purchase', '2100', 'پرداخت به تأمین‌کننده'];
    }

    public function openInvoices(Request $request): JsonResponse
    {
        $type = (string) $request->query('type', 'receipt');
        if (! in_array($type, ['receipt', 'payment'], true)) {
            return response()->json(['error' => ['code' => 'INVALID_TYPE', 'message' => 'نوع عملیات معتبر نیست.']], 422);
        }

        [$model, $invoiceType] = $this->invoiceConfig($type);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $invoices = $model::query()->where('business_id', $businessId)->where('status', 'posted')
            ->with('party:id,name')->orderBy('invoice_date')->orderBy('number')->get();

        $rows = $invoices->map(function ($invoice) use ($businessId, $invoiceType): array {
            $settledBase = DB::table('treasury_allocations')
                ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
                ->where('treasury_allocations.business_id', $businessId)
                ->where('treasury_allocations.invoice_type', $invoiceType)
                ->where('treasury_allocations.invoice_id', $invoice->id)
                ->where('treasury_documents.status', 'posted')
                ->sum('treasury_allocations.amount');
            $settledForeign = DB::table('treasury_allocations')
                ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
                ->where('treasury_allocations.business_id', $businessId)
                ->where('treasury_allocations.invoice_type', $invoiceType)
                ->where('treasury_allocations.invoice_id', $invoice->id)
                ->where('treasury_documents.status', 'posted')
                ->sum('treasury_allocations.foreign_amount');

            $baseTotal = (float) $invoice->grand_total;
            $foreignTotal = (float) ($invoice->foreign_grand_total ?? $invoice->grand_total);
            $remaining = round($baseTotal - (float) $settledBase, 2);
            $remainingForeign = round($foreignTotal - (float) $settledForeign, 2);

            return [
                'id' => $invoice->id,
                'selection_key' => 'invoice:'.$invoice->id,
                'allocation_type' => 'invoice',
                'number' => $invoice->number,
                'party_id' => $invoice->party_id,
                'party_name' => $invoice->party?->name,
                'invoice_date' => $invoice->invoice_date?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'currency_code' => strtoupper($invoice->currency_code ?: 'IRR'),
                'exchange_rate' => $invoice->exchange_rate ?: '1.0000000000',
                'grand_total' => number_format($baseTotal, 2, '.', ''),
                'foreign_grand_total' => number_format($foreignTotal, 2, '.', ''),
                'settled_amount' => number_format((float) $settledBase, 2, '.', ''),
                'settled_foreign_amount' => number_format((float) $settledForeign, 2, '.', ''),
                'remaining_amount' => number_format(max(0, $remaining), 2, '.', ''),
                'remaining_foreign_amount' => number_format(max(0, $remainingForeign), 2, '.', ''),
            ];
        })->filter(fn (array $row): bool => (float) $row['remaining_foreign_amount'] > 0)->values();

        $business = $request->attributes->get('current_business');
        $baseCurrency = strtoupper($business->base_currency ?: 'IRR');
        $openingSide = $type === 'receipt' ? 'debit' : 'credit';
        $openingRows = BusinessParty::query()->where('business_id', $businessId)
            ->where('opening_balance_side', $openingSide)->where('opening_balance', '>', 0)
            ->orderBy('name')->get()->map(function (BusinessParty $party) use ($businessId, $type, $baseCurrency): array {
                $settled = DB::table('treasury_allocations')
                    ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
                    ->where('treasury_allocations.business_id', $businessId)
                    ->where('treasury_allocations.invoice_type', 'opening_balance')
                    ->where('treasury_allocations.invoice_id', $party->id)
                    ->where('treasury_documents.type', $type)
                    ->where('treasury_documents.status', 'posted')
                    ->sum('treasury_allocations.amount');
                $remaining = round((float) $party->opening_balance - (float) $settled, 2);

                return [
                    'id' => $party->id,
                    'selection_key' => 'opening_balance:'.$party->id,
                    'allocation_type' => 'opening_balance',
                    'number' => 'افتتاحیه',
                    'party_id' => $party->id,
                    'party_name' => $party->name,
                    'currency_code' => $baseCurrency,
                    'exchange_rate' => '1.0000000000',
                    'grand_total' => number_format((float) $party->opening_balance, 2, '.', ''),
                    'foreign_grand_total' => number_format((float) $party->opening_balance, 2, '.', ''),
                    'settled_amount' => number_format((float) $settled, 2, '.', ''),
                    'settled_foreign_amount' => number_format((float) $settled, 2, '.', ''),
                    'remaining_amount' => number_format(max(0, $remaining), 2, '.', ''),
                    'remaining_foreign_amount' => number_format(max(0, $remaining), 2, '.', ''),
                ];
            })->filter(fn (array $row): bool => (float) $row['remaining_amount'] > 0)->values();

        return response()->json(['data' => $rows->concat($openingRows)->values()]);
    }

    public function index(Request $request): JsonResponse
    {
        $rows = TreasuryDocument::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with(['party:id,name', 'cashAccount:id,name,type', 'allocations'])
            ->orderByDesc('document_date')->orderByDesc('number')->paginate(25);

        return response()->json(['data' => $rows]);
    }

    public function exportIndex(Request $request, XlsxWorkbook $workbook)
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $documents = TreasuryDocument::query()->where('business_id', $businessId)
            ->with(['party:id,code,name', 'cashAccount:id,name,type'])
            ->orderByDesc('document_date')->orderByDesc('number')->get();
        $rows = $documents->map(fn (TreasuryDocument $document): array => [
            $document->number,
            $document->type === 'receipt' ? 'دریافت' : 'پرداخت',
            $document->document_date?->toDateString() ?? '',
            $document->party?->code ?? '',
            $document->party?->name ?? '',
            $document->cashAccount?->name ?? '',
            strtoupper($document->currency_code ?: 'IRR'),
            $document->exchange_rate ?: '1.0000000000',
            $document->amount,
            $document->foreign_amount ?? $document->amount,
            $document->reference ?? '',
            $document->status,
            $document->description ?? '',
        ])->all();
        $binary = $workbook->make('اسناد خزانه‌داری', [
            'شماره', 'نوع', 'تاریخ', 'کد طرف‌حساب', 'طرف‌حساب', 'صندوق / بانک', 'ارز',
            'نرخ ارز', 'مبلغ پایه', 'مبلغ ارزی', 'مرجع', 'وضعیت', 'شرح',
        ], $rows, [0, 7, 8, 9]);
        $filename = 'treasury-documents-' . now()->format('Ymd-His') . '.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8' . "''" . rawurlencode($filename),
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Request $request, int $document): JsonResponse
    {
        $row = TreasuryDocument::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with(['party:id,name', 'cashAccount:id,name,type', 'allocations'])
            ->findOrFail($document);

        return response()->json(['data' => $row]);
    }

    public function store(Request $request, BusinessSequenceService $sequences, ?InvoiceCurrencyResolver $currencyResolver = null, ?AccountingAccessService $access = null): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => ['required', 'in:receipt,payment'],
            'cash_account_id' => ['required', 'integer'],
            'party_id' => ['required', 'integer'],
            'document_date' => ['required', 'date'],
            'currency_code' => ['nullable', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999999999'],
            'reference' => ['nullable', 'string', 'max:128'],
            'description' => ['nullable', 'string', 'max:5000'],
            'allocations' => ['required', 'array', 'min:1', 'max:100'],
            'allocations.*.allocation_type' => ['sometimes', 'in:invoice,opening_balance'],
            'allocations.*.invoice_id' => ['required', 'integer'],
            'allocations.*.amount' => ['required', 'numeric', 'gt:0', 'max:999999999999999999'],
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات دریافت یا پرداخت معتبر نیست.', 'details' => $validator->errors()]], 422);
        }

        $data = $validator->validated();
        foreach ($data['allocations'] as &$allocation) {
            $allocation['allocation_type'] = $allocation['allocation_type'] ?? 'invoice';
        }
        unset($allocation);

        $business = $request->attributes->get('current_business');
        $businessId = (int) $business->id;
        $baseCurrency = strtoupper($business->base_currency ?: 'IRR');
        $currencyResolver ??= app(InvoiceCurrencyResolver::class);
        try {
            $currency = $currencyResolver->resolve(
                $businessId,
                $baseCurrency,
                $data['currency_code'] ?? $baseCurrency,
                $data['document_date']
            );
        } catch (\DomainException $exception) {
            return response()->json(['error' => ['code' => 'TREASURY_CURRENCY_INVALID', 'message' => $exception->getMessage()]], 422);
        }

        $cashAccount = BusinessCashAccount::query()->where('business_id', $businessId)
            ->where('is_active', true)->find($data['cash_account_id']);
        if (! $cashAccount) {
            return response()->json(['error' => ['code' => 'CASH_ACCOUNT_NOT_FOUND', 'message' => 'صندوق یا بانک فعال پیدا نشد.']], 422);
        }
        $access ??= app(AccountingAccessService::class);
        if (! $access->canAccessAccount($request, (int) $cashAccount->business_account_id)) {
            return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'به حساب صندوق یا بانک انتخاب‌شده دسترسی ندارید.']], 403);
        }
        if (! BusinessParty::query()->where('business_id', $businessId)->whereKey($data['party_id'])->exists()) {
            return response()->json(['error' => ['code' => 'PARTY_NOT_FOUND', 'message' => 'طرف‌حساب در این کسب‌وکار پیدا نشد.']], 422);
        }

        $allocationTotalForeign = array_sum(array_map(fn (array $a): int => $this->toCents($a['amount']), $data['allocations']));
        $foreignAmountCents = $this->toCents($data['amount']);
        if ($allocationTotalForeign !== $foreignAmountCents) {
            return response()->json(['error' => ['code' => 'ALLOCATION_TOTAL_MISMATCH', 'message' => 'جمع تخصیص‌ها باید دقیقاً برابر مبلغ سند در ارز انتخاب‌شده باشد.']], 422);
        }

        [$model, $invoiceType] = $this->invoiceConfig($data['type']);
        $containsOpening = collect($data['allocations'])->contains(fn (array $a): bool => $a['allocation_type'] === 'opening_balance');
        if ($containsOpening && $currency['currency_code'] !== $baseCurrency) {
            return response()->json(['error' => ['code' => 'OPENING_BALANCE_BASE_CURRENCY_ONLY', 'message' => 'تسویه مانده افتتاحیه فعلاً فقط با ارز پایه کسب‌وکار مجاز است.']], 422);
        }

        $record = DB::transaction(function () use ($businessId, $baseCurrency, $currency, $data, $sequences, $model, $invoiceType): TreasuryDocument {
            $invoiceAllocations = collect($data['allocations'])->where('allocation_type', 'invoice')->values();
            $invoiceIds = $invoiceAllocations->pluck('invoice_id')->map(fn ($id) => (int) $id)->unique()->sort()->values();
            $invoices = $model::query()->where('business_id', $businessId)->where('status', 'posted')
                ->where('party_id', $data['party_id'])->whereIn('id', $invoiceIds)->lockForUpdate()->get()->keyBy('id');
            if ($invoices->count() !== $invoiceIds->count()) {
                abort(response()->json(['error' => ['code' => 'INVOICE_NOT_FOUND', 'message' => 'فاکتور نهایی‌شده متعلق به این طرف‌حساب پیدا نشد.']], 422));
            }

            $preparedAllocations = [];
            foreach ($data['allocations'] as $allocation) {
                if ($allocation['allocation_type'] === 'opening_balance') {
                    if ((int) $allocation['invoice_id'] !== (int) $data['party_id']) {
                        abort(response()->json(['error' => ['code' => 'OPENING_BALANCE_PARTY_MISMATCH', 'message' => 'مانده افتتاحیه انتخاب‌شده متعلق به این طرف‌حساب نیست.']], 422));
                    }
                    $party = BusinessParty::query()->where('business_id', $businessId)->find($data['party_id']);
                    $expectedSide = $data['type'] === 'receipt' ? 'debit' : 'credit';
                    if (! $party || $party->opening_balance_side !== $expectedSide || (float) $party->opening_balance <= 0) {
                        abort(response()->json(['error' => ['code' => 'OPENING_BALANCE_NOT_SETTLEABLE', 'message' => 'برای این طرف‌حساب مانده افتتاحیه قابل تسویه وجود ندارد.']], 422));
                    }
                    $baseAllocation = $this->toMoney($this->toCents($allocation['amount']));
                    $preparedAllocations[] = [
                        'invoice_type' => 'opening_balance',
                        'invoice_id' => $allocation['invoice_id'],
                        'amount' => $baseAllocation,
                        'foreign_amount' => $allocation['amount'],
                    ];
                    continue;
                }

                $invoice = $invoices->get((int) $allocation['invoice_id']);
                $invoiceCurrency = strtoupper($invoice->currency_code ?: $baseCurrency);
                if ($invoiceCurrency !== $currency['currency_code']) {
                    abort(response()->json(['error' => ['code' => 'TREASURY_INVOICE_CURRENCY_MISMATCH', 'message' => 'ارز سند دریافت یا پرداخت باید با ارز فاکتورهای تخصیص‌یافته یکسان باشد.']], 422));
                }
                $invoiceRate = (float) ($invoice->exchange_rate ?: 1);
                $baseAllocationCents = $this->toCents((float) $allocation['amount'] * $invoiceRate);
                $preparedAllocations[] = [
                    'invoice_type' => $invoiceType,
                    'invoice_id' => $allocation['invoice_id'],
                    'amount' => $this->toMoney($baseAllocationCents),
                    'foreign_amount' => $allocation['amount'],
                ];
            }

            $foreignAmountCents = $this->toCents($data['amount']);
            $baseAmountCents = $this->toCents((float) $data['amount'] * (float) $currency['exchange_rate']);
            $record = TreasuryDocument::create([
                'business_id' => $businessId,
                'number' => $sequences->next($businessId, $data['type']),
                'type' => $data['type'],
                'cash_account_id' => $data['cash_account_id'],
                'party_id' => $data['party_id'],
                'document_date' => $data['document_date'],
                'currency_code' => $currency['currency_code'],
                'exchange_rate' => $currency['exchange_rate'],
                'foreign_amount' => $this->toMoney($foreignAmountCents),
                'amount' => $this->toMoney($baseAmountCents),
                'status' => 'draft',
                'reference' => $data['reference'] ?? null,
                'description' => $data['description'] ?? null,
            ]);

            foreach ($preparedAllocations as $allocation) {
                $record->allocations()->create([
                    'business_id' => $businessId,
                    ...$allocation,
                ]);
            }

            return $record->load(['party:id,name', 'cashAccount:id,name,type', 'allocations']);
        });

        return response()->json(['data' => $record], 201);
    }

    public function post(Request $request, int $document, BusinessSequenceService $sequences, AccountingPeriodService $periods, ?AccountingAccessService $access = null): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $business = $request->attributes->get('current_business');
        $baseCurrency = strtoupper($business->base_currency ?: 'IRR');
        $access ??= app(AccountingAccessService::class);

        $record = DB::transaction(function () use ($request, $access, $businessId, $baseCurrency, $document, $sequences, $periods): TreasuryDocument {
            $targetDate = TreasuryDocument::query()->where('business_id', $businessId)->whereKey($document)->value('document_date');
            $periods->assertOpen($businessId, (string) $targetDate);
            $record = TreasuryDocument::query()->where('business_id', $businessId)
                ->with('allocations')->lockForUpdate()->findOrFail($document);
            if ($record->status !== 'draft') {
                abort(response()->json(['error' => ['code' => 'TREASURY_DOCUMENT_LOCKED', 'message' => 'فقط پیش‌نویس دریافت یا پرداخت قابل تأیید است.']], 409));
            }

            $cashAccount = BusinessCashAccount::query()->where('business_id', $businessId)
                ->where('is_active', true)->with('account')->lockForUpdate()->find($record->cash_account_id);
            if (! $cashAccount || ! $cashAccount->account) {
                abort(response()->json(['error' => ['code' => 'CASH_ACCOUNT_NOT_FOUND', 'message' => 'صندوق یا بانک فعال پیدا نشد.']], 409));
            }
            if (! $access->canAccessAccount($request, (int) $cashAccount->business_account_id)) {
                abort(response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'به حساب صندوق یا بانک انتخاب‌شده دسترسی ندارید.']], 403));
            }

            [$model, $invoiceType, $counterCode] = $this->invoiceConfig($record->type);
            $invoiceAllocations = $record->allocations->where('invoice_type', $invoiceType)->values();
            $openingAllocations = $record->allocations->where('invoice_type', 'opening_balance')->values();
            $invoiceIds = $invoiceAllocations->pluck('invoice_id')->map(fn ($id) => (int) $id)->unique()->sort()->values();
            $invoices = $model::query()->where('business_id', $businessId)->where('party_id', $record->party_id)
                ->where('status', 'posted')->whereIn('id', $invoiceIds)->lockForUpdate()->get()->keyBy('id');
            if ($invoices->count() !== $invoiceIds->count() || ($invoiceIds->isEmpty() && $openingAllocations->isEmpty())) {
                abort(response()->json(['error' => ['code' => 'INVOICE_NOT_FOUND', 'message' => 'فاکتور یا مانده معتبر برای تسویه پیدا نشد.']], 409));
            }

            $documentCurrency = strtoupper($record->currency_code ?: $baseCurrency);
            if ($openingAllocations->isNotEmpty() && $documentCurrency !== $baseCurrency) {
                abort(response()->json(['error' => ['code' => 'OPENING_BALANCE_BASE_CURRENCY_ONLY', 'message' => 'تسویه مانده افتتاحیه فقط با ارز پایه مجاز است.']], 409));
            }

            $partyAmountCents = 0;
            foreach ($invoiceAllocations as $allocation) {
                $invoice = $invoices->get((int) $allocation->invoice_id);
                if (strtoupper($invoice->currency_code ?: $baseCurrency) !== $documentCurrency) {
                    abort(response()->json(['error' => ['code' => 'TREASURY_INVOICE_CURRENCY_MISMATCH', 'message' => 'ارز سند دریافت یا پرداخت با ارز فاکتور یکسان نیست.']], 409));
                }

                $settledForeign = DB::table('treasury_allocations')
                    ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
                    ->where('treasury_allocations.business_id', $businessId)
                    ->where('treasury_allocations.invoice_type', $invoiceType)
                    ->where('treasury_allocations.invoice_id', $invoice->id)
                    ->where('treasury_documents.status', 'posted')
                    ->sum('treasury_allocations.foreign_amount');
                $invoiceForeignTotal = (float) ($invoice->foreign_grand_total ?? $invoice->grand_total);
                if ($this->toCents($settledForeign) + $this->toCents($allocation->foreign_amount) > $this->toCents($invoiceForeignTotal)) {
                    abort(response()->json(['error' => ['code' => 'INVOICE_ALREADY_SETTLED', 'message' => 'مبلغ تخصیص‌یافته از مانده ارزی فاکتور بیشتر است.']], 409));
                }

                $partyAmountCents += $this->toCents($allocation->amount);
            }

            if ($openingAllocations->isNotEmpty()) {
                $party = BusinessParty::query()->where('business_id', $businessId)->lockForUpdate()->find($record->party_id);
                $expectedSide = $record->type === 'receipt' ? 'debit' : 'credit';
                $settledOpening = DB::table('treasury_allocations')
                    ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
                    ->where('treasury_allocations.business_id', $businessId)
                    ->where('treasury_allocations.invoice_type', 'opening_balance')
                    ->where('treasury_allocations.invoice_id', $record->party_id)
                    ->where('treasury_documents.type', $record->type)
                    ->where('treasury_documents.status', 'posted')
                    ->sum('treasury_allocations.amount');
                $newOpeningAmount = $openingAllocations->sum(fn ($allocation) => $this->toCents($allocation->amount));
                if (! $party || $party->opening_balance_side !== $expectedSide
                    || $this->toCents($settledOpening) + $newOpeningAmount > $this->toCents($party->opening_balance)) {
                    abort(response()->json(['error' => ['code' => 'OPENING_BALANCE_ALREADY_SETTLED', 'message' => 'مبلغ تخصیص‌یافته از مانده افتتاحیه طرف‌حساب بیشتر است.']], 409));
                }
                $partyAmountCents += $newOpeningAmount;
            }

            $allocationForeignTotal = $record->allocations->sum(fn ($allocation) => $this->toCents($allocation->foreign_amount));
            if ($allocationForeignTotal !== $this->toCents($record->foreign_amount)) {
                abort(response()->json(['error' => ['code' => 'ALLOCATION_TOTAL_MISMATCH', 'message' => 'جمع تخصیص‌های ارزی با مبلغ ارزی سند برابر نیست.']], 409));
            }

            $cashAmountCents = $this->toCents($record->amount);
            if ($record->type === 'payment') {
                $available = DB::table('journal_entry_lines')
                    ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                    ->where('journal_entries.business_id', $businessId)
                    ->where('journal_entries.status', 'posted')
                    ->where('journal_entry_lines.business_account_id', $cashAccount->business_account_id)
                    ->selectRaw('COALESCE(SUM(journal_entry_lines.debit - journal_entry_lines.credit), 0) as balance')
                    ->value('balance');
                if ($this->toCents($available) < $cashAmountCents) {
                    abort(response()->json(['error' => ['code' => 'INSUFFICIENT_CASH_BALANCE', 'message' => 'مانده صندوق یا بانک برای این پرداخت کافی نیست.']], 409));
                }
            }

            $delta = $cashAmountCents - $partyAmountCents;
            $requiredCodes = [$cashAccount->account->code, $counterCode];
            if ($delta !== 0) {
                $requiredCodes[] = ($record->type === 'receipt' && $delta > 0) || ($record->type === 'payment' && $delta < 0)
                    ? '4300'
                    : '5400';
            }
            $accounting = BusinessAccount::query()->where('business_id', $businessId)
                ->whereIn('code', array_unique($requiredCodes))
                ->where('is_active', true)->where('allow_posting', true)->get()->keyBy('code');
            if ($accounting->count() !== count(array_unique($requiredCodes))) {
                abort(response()->json(['error' => ['code' => 'ACCOUNTING_SETUP_INCOMPLETE', 'message' => 'حساب صندوق/بانک، حساب طرف‌حساب یا حساب سود و زیان تسعیر ارز فعال نیست.']], 409));
            }
            foreach ($accounting as $account) {
                if (! $access->canAccessAccount($request, (int) $account->id)) {
                    abort(response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'یکی از حساب‌های موردنیاز سند خزانه خارج از محدوده دسترسی شماست.']], 403));
                }
            }

            $entry = JournalEntry::create([
                'business_id' => $businessId,
                'number' => $sequences->next($businessId, 'journal'),
                'entry_date' => $record->document_date,
                'status' => 'posted',
                'source_type' => 'treasury_'.$record->type,
                'source_id' => $record->id,
                'description' => ($record->type === 'receipt' ? 'سند دریافت شماره ' : 'سند پرداخت شماره ').$record->number,
                'posted_at' => now(),
            ]);

            $baseAmount = $this->toMoney($cashAmountCents);
            $foreignAmount = $record->foreign_amount ?: $record->amount;
            $entry->lines()->create([
                'business_account_id' => $accounting->get($cashAccount->account->code)->id,
                'party_id' => null,
                'description' => $record->type === 'receipt' ? 'افزایش موجودی صندوق/بانک' : 'کاهش موجودی صندوق/بانک',
                'currency_code' => $documentCurrency,
                'exchange_rate' => $record->exchange_rate ?: '1.0000000000',
                'foreign_debit' => $record->type === 'receipt' ? $foreignAmount : '0.00',
                'foreign_credit' => $record->type === 'payment' ? $foreignAmount : '0.00',
                'debit' => $record->type === 'receipt' ? $baseAmount : '0.00',
                'credit' => $record->type === 'payment' ? $baseAmount : '0.00',
            ]);

            foreach ($record->allocations as $allocation) {
                $allocationCurrency = $baseCurrency;
                $allocationRate = '1.0000000000';
                if ($allocation->invoice_type === $invoiceType) {
                    $invoice = $invoices->get((int) $allocation->invoice_id);
                    $allocationCurrency = strtoupper($invoice->currency_code ?: $baseCurrency);
                    $allocationRate = $invoice->exchange_rate ?: '1.0000000000';
                }
                $allocationBase = $this->toMoney($this->toCents($allocation->amount));
                $allocationForeign = $allocation->foreign_amount ?: $allocation->amount;
                $entry->lines()->create([
                    'business_account_id' => $accounting->get($counterCode)->id,
                    'party_id' => $record->party_id,
                    'description' => $record->type === 'receipt' ? 'تسویه حساب دریافتنی طرف‌حساب' : 'تسویه حساب پرداختنی طرف‌حساب',
                    'currency_code' => $allocationCurrency,
                    'exchange_rate' => $allocationRate,
                    'foreign_debit' => $record->type === 'payment' ? $allocationForeign : '0.00',
                    'foreign_credit' => $record->type === 'receipt' ? $allocationForeign : '0.00',
                    'debit' => $record->type === 'payment' ? $allocationBase : '0.00',
                    'credit' => $record->type === 'receipt' ? $allocationBase : '0.00',
                ]);
            }

            if ($delta !== 0) {
                $isGain = ($record->type === 'receipt' && $delta > 0) || ($record->type === 'payment' && $delta < 0);
                $fxAmount = $this->toMoney(abs($delta));
                $entry->lines()->create([
                    'business_account_id' => $accounting->get($isGain ? '4300' : '5400')->id,
                    'party_id' => null,
                    'description' => $isGain ? 'سود تحقق‌یافته تسعیر ارز' : 'زیان تحقق‌یافته تسعیر ارز',
                    'currency_code' => $baseCurrency,
                    'exchange_rate' => '1.0000000000',
                    'foreign_debit' => $isGain ? '0.00' : $fxAmount,
                    'foreign_credit' => $isGain ? $fxAmount : '0.00',
                    'debit' => $isGain ? '0.00' : $fxAmount,
                    'credit' => $isGain ? $fxAmount : '0.00',
                ]);
            }

            $debit = $this->toCents($entry->lines()->sum('debit'));
            $credit = $this->toCents($entry->lines()->sum('credit'));
            if ($debit !== $credit) {
                abort(response()->json(['error' => ['code' => 'TREASURY_JOURNAL_UNBALANCED', 'message' => 'سند حسابداری دریافت یا پرداخت تراز نیست؛ عملیات لغو شد.']], 409));
            }

            $record->update(['status' => 'posted', 'posted_at' => now()]);
            return $record->fresh()->load(['party:id,name', 'cashAccount:id,name,type', 'allocations']);
        });

        return response()->json(['data' => $record]);
    }

    private function toCents(string|int|float|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function toMoney(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}

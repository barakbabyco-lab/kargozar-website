<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\BusinessCashAccount;
use App\Models\BusinessCheque;
use App\Models\BusinessParty;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\TreasuryDocument;
use App\Models\JournalEntry;
use App\Services\Accounting\BusinessSequenceService;
use App\Services\Accounting\AccountingPeriodService;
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
            $settled = DB::table('treasury_allocations')
                ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
                ->where('treasury_allocations.business_id', $businessId)
                ->where('treasury_allocations.invoice_type', $invoiceType)
                ->where('treasury_allocations.invoice_id', $invoice->id)
                ->where('treasury_documents.status', 'posted')
                ->sum('treasury_allocations.amount');
            $remaining = round((float) $invoice->grand_total - (float) $settled, 2);

            return [
                'id' => $invoice->id,
                'selection_key' => 'invoice:'.$invoice->id,
                'allocation_type' => 'invoice',
                'number' => $invoice->number,
                'party_id' => $invoice->party_id,
                'party_name' => $invoice->party?->name,
                'invoice_date' => $invoice->invoice_date?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'grand_total' => $invoice->grand_total,
                'settled_amount' => number_format((float) $settled, 2, '.', ''),
                'remaining_amount' => number_format(max(0, $remaining), 2, '.', ''),
            ];
        })->filter(fn (array $row): bool => (float) $row['remaining_amount'] > 0)->values();

        $openingSide = $type === 'receipt' ? 'debit' : 'credit';
        $openingRows = BusinessParty::query()->where('business_id', $businessId)
            ->where('opening_balance_side', $openingSide)->where('opening_balance', '>', 0)
            ->orderBy('name')->get()->map(function (BusinessParty $party) use ($businessId, $type): array {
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
                    'grand_total' => $party->opening_balance,
                    'settled_amount' => number_format((float) $settled, 2, '.', ''),
                    'remaining_amount' => number_format(max(0, $remaining), 2, '.', ''),
                ];
            })->filter(fn (array $row): bool => (float) $row['remaining_amount'] > 0)->values();

        return response()->json(['data' => $rows->concat($openingRows)->values()]);
    }

    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = TreasuryDocument::query()
            ->where('business_id', $businessId)
            ->with(['party:id,name', 'cashAccount:id,name,type', 'allocations'])
            ->orderByDesc('document_date')->orderByDesc('number')->paginate(25);
        $chequeDocumentIds = BusinessCheque::query()->where('business_id', $businessId)
            ->whereIn('treasury_document_id', $rows->getCollection()->pluck('id'))
            ->pluck('treasury_document_id')->all();
        $rows->getCollection()->transform(function (TreasuryDocument $row) use ($chequeDocumentIds): TreasuryDocument {
            $row->setAttribute('has_cheque', in_array($row->id, $chequeDocumentIds, true));
            return $row;
        });

        return response()->json(['data' => $rows]);
    }

    public function show(Request $request, int $document): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $row = TreasuryDocument::query()->where('business_id', $businessId)
            ->with(['party:id,name', 'cashAccount:id,name,type', 'allocations'])
            ->findOrFail($document);
        $row->setAttribute('has_cheque', BusinessCheque::query()->where('business_id', $businessId)
            ->where('treasury_document_id', $row->id)->exists());

        return response()->json(['data' => $row]);
    }

    public function store(Request $request, BusinessSequenceService $sequences): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => ['required', 'in:receipt,payment'],
            'cash_account_id' => ['required', 'integer'],
            'party_id' => ['required', 'integer'],
            'document_date' => ['required', 'date'],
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
        foreach ($data['allocations'] as &$allocation) { $allocation['allocation_type'] = $allocation['allocation_type'] ?? 'invoice'; }
        unset($allocation);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $cashAccount = BusinessCashAccount::query()->where('business_id', $businessId)
            ->where('is_active', true)->find($data['cash_account_id']);
        if (! $cashAccount) {
            return response()->json(['error' => ['code' => 'CASH_ACCOUNT_NOT_FOUND', 'message' => 'صندوق یا بانک فعال پیدا نشد.']], 422);
        }
        if (! BusinessParty::query()->where('business_id', $businessId)->whereKey($data['party_id'])->exists()) {
            return response()->json(['error' => ['code' => 'PARTY_NOT_FOUND', 'message' => 'طرف‌حساب در این کسب‌وکار پیدا نشد.']], 422);
        }

        [$model, $invoiceType] = $this->invoiceConfig($data['type']);
        $allocationTotal = $this->toCents(0);
        foreach ($data['allocations'] as $allocation) {
            $allocationTotal += $this->toCents($allocation['amount']);
        }
        if ($allocationTotal !== $this->toCents($data['amount'])) {
            return response()->json(['error' => ['code' => 'ALLOCATION_TOTAL_MISMATCH', 'message' => 'جمع تخصیص‌ها باید دقیقاً برابر مبلغ دریافت یا پرداخت باشد.']], 422);
        }

        $record = DB::transaction(function () use ($businessId, $data, $sequences, $model, $invoiceType): TreasuryDocument {
                $invoiceAllocations = collect($data['allocations'])->where('allocation_type', 'invoice')->values();
                $invoiceIds = $invoiceAllocations->pluck('invoice_id')->map(fn ($id) => (int) $id)->sort()->values();
                $invoices = $model::query()->where('business_id', $businessId)->where('status', 'posted')
                    ->where('party_id', $data['party_id'])->whereIn('id', $invoiceIds)->lockForUpdate()->get()->keyBy('id');
                if ($invoices->count() !== $invoiceIds->count()) {
                    abort(response()->json(['error' => ['code' => 'INVOICE_NOT_FOUND', 'message' => 'فاکتور نهایی‌شده متعلق به این طرف‌حساب پیدا نشد.']], 422));
                }
                foreach ($data['allocations'] as $allocation) {
                    if ($allocation['allocation_type'] === 'opening_balance' && (int) $allocation['invoice_id'] !== (int) $data['party_id']) {
                        abort(response()->json(['error' => ['code' => 'OPENING_BALANCE_PARTY_MISMATCH', 'message' => 'مانده افتتاحیه انتخاب‌شده متعلق به این طرف‌حساب نیست.']], 422));
                    }
                }
                if (collect($data['allocations'])->contains(fn (array $allocation): bool => $allocation['allocation_type'] === 'opening_balance')) {
                    $party = BusinessParty::query()->where('business_id', $businessId)->find($data['party_id']);
                    $expectedSide = $data['type'] === 'receipt' ? 'debit' : 'credit';
                    if (! $party || $party->opening_balance_side !== $expectedSide || (float) $party->opening_balance <= 0) {
                        abort(response()->json(['error' => ['code' => 'OPENING_BALANCE_NOT_SETTLEABLE', 'message' => 'برای این طرف‌حساب مانده افتتاحیه قابل تسویه وجود ندارد.']], 422));
                    }
                }

                $record = TreasuryDocument::create([
                    'business_id' => $businessId,
                    'number' => $sequences->next($businessId, $data['type']),
                    'type' => $data['type'],
                    'cash_account_id' => $data['cash_account_id'],
                    'party_id' => $data['party_id'],
                    'document_date' => $data['document_date'],
                    'amount' => $data['amount'],
                    'status' => 'draft',
                    'reference' => $data['reference'] ?? null,
                    'description' => $data['description'] ?? null,
                ]);

                foreach ($data['allocations'] as $allocation) {
                    $record->allocations()->create([
                        'business_id' => $businessId,
                        'invoice_type' => $allocation['allocation_type'] === 'opening_balance' ? 'opening_balance' : $invoiceType,
                        'invoice_id' => $allocation['invoice_id'],
                        'amount' => $allocation['amount'],
                    ]);
                }

                return $record->load(['party:id,name', 'cashAccount:id,name,type', 'allocations']);
            });
        return response()->json(['data' => $record], 201);
    }

    public function post(Request $request, int $document, BusinessSequenceService $sequences, AccountingPeriodService $periods): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = DB::transaction(function () use ($businessId, $document, $sequences, $periods): TreasuryDocument {
            $targetDate = TreasuryDocument::query()->where('business_id', $businessId)->whereKey($document)->value('document_date');
            $periods->assertOpen($businessId, (string) $targetDate);
            $record = TreasuryDocument::query()->where('business_id', $businessId)
                ->with('allocations')->lockForUpdate()->findOrFail($document);
            if ($record->status !== 'draft') {
                abort(response()->json(['error' => ['code' => 'TREASURY_DOCUMENT_LOCKED', 'message' => 'فقط پیش‌نویس دریافت یا پرداخت قابل تأیید است.']], 409));
            }

            $cashAccount = BusinessCashAccount::query()->where('business_id', $businessId)
                ->where('is_active', true)->lockForUpdate()->find($record->cash_account_id);
            if (! $cashAccount) {
                abort(response()->json(['error' => ['code' => 'CASH_ACCOUNT_NOT_FOUND', 'message' => 'صندوق یا بانک غیرفعال است.']], 409));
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

            foreach ($invoiceAllocations as $allocation) {
                $invoice = $invoices->get((int) $allocation->invoice_id);
                $settled = DB::table('treasury_allocations')
                    ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
                    ->where('treasury_allocations.business_id', $businessId)
                    ->where('treasury_allocations.invoice_type', $invoiceType)
                    ->where('treasury_allocations.invoice_id', $invoice->id)
                    ->where('treasury_documents.status', 'posted')
                    ->sum('treasury_allocations.amount');
                if ($this->toCents($settled) + $this->toCents($allocation->amount) > $this->toCents($invoice->grand_total)) {
                    abort(response()->json(['error' => ['code' => 'INVOICE_ALREADY_SETTLED', 'message' => 'مبلغ تخصیص‌یافته از مانده فاکتور بیشتر است.']], 409));
                }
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
            }

            $allocationTotal = $record->allocations->sum(fn ($allocation) => $this->toCents($allocation->amount));
            if ($allocationTotal !== $this->toCents($record->amount)) {
                abort(response()->json(['error' => ['code' => 'ALLOCATION_TOTAL_MISMATCH', 'message' => 'جمع تخصیص‌ها با مبلغ سند برابر نیست.']], 409));
            }

            $amountCents = $this->toCents($record->amount);
            if ($record->type === 'payment') {
                $available = DB::table('journal_entry_lines')
                    ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                    ->where('journal_entries.business_id', $businessId)
                    ->where('journal_entries.status', 'posted')
                    ->where('journal_entry_lines.business_account_id', $cashAccount->business_account_id)
                    ->selectRaw('COALESCE(SUM(journal_entry_lines.debit - journal_entry_lines.credit), 0) as balance')
                    ->value('balance');
                if ($this->toCents($available) < $amountCents) {
                    abort(response()->json(['error' => ['code' => 'INSUFFICIENT_CASH_BALANCE', 'message' => 'مانده صندوق یا بانک برای این پرداخت کافی نیست.']], 409));
                }
            }

            $accounting = BusinessAccount::query()->where('business_id', $businessId)
                ->whereIn('code', [$cashAccount->account?->code, $counterCode])
                ->where('is_active', true)->where('allow_posting', true)->get()->keyBy('code');
            if (! $cashAccount->account || $accounting->count() !== 2) {
                abort(response()->json(['error' => ['code' => 'ACCOUNTING_SETUP_INCOMPLETE', 'message' => 'حساب صندوق/بانک یا حساب طرف‌حساب فعال نیست.']], 409));
            }

            $amount = $this->toMoney($this->toCents($record->amount));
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

            $cashLine = [
                'business_account_id' => $accounting->get($cashAccount->account->code)->id,
                'party_id' => null,
                'description' => $record->type === 'receipt' ? 'افزایش موجودی صندوق/بانک' : 'کاهش موجودی صندوق/بانک',
                'debit' => $record->type === 'receipt' ? $amount : '0.00',
                'credit' => $record->type === 'payment' ? $amount : '0.00',
            ];
            $partyLine = [
                'business_account_id' => $accounting->get($counterCode)->id,
                'party_id' => $record->party_id,
                'description' => $record->type === 'receipt' ? 'تسویه حساب دریافتنی مشتری' : 'تسویه حساب پرداختنی تأمین‌کننده',
                'debit' => $record->type === 'payment' ? $amount : '0.00',
                'credit' => $record->type === 'receipt' ? $amount : '0.00',
            ];
            $entry->lines()->create($cashLine);
            $entry->lines()->create($partyLine);

            $record->update(['status' => 'posted', 'posted_at' => now()]);
            return $record->fresh()->load(['party:id,name', 'cashAccount:id,name,type', 'allocations']);
        });

        return response()->json(['data' => $record]);
    }


    public function reverse(Request $request, int $document, BusinessSequenceService $sequences, AccountingPeriodService $periods): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = DB::transaction(function () use ($businessId, $document, $sequences, $periods): TreasuryDocument {
            $row = TreasuryDocument::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($document);
            if ($row->status !== 'posted') {
                abort(response()->json(['error' => ['code' => 'TREASURY_DOCUMENT_STATUS_INVALID', 'message' => 'فقط سند دریافت یا پرداخت ثبت‌شده قابل برگشت است.']], 409));
            }
            if (BusinessCheque::query()->where('business_id', $businessId)->where('treasury_document_id', $row->id)->exists()) {
                abort(response()->json(['error' => ['code' => 'TREASURY_DOCUMENT_LINKED_TO_CHEQUE', 'message' => 'این سند به چک یا سفته متصل است؛ برگشت آن باید از دفتر چک‌ها انجام شود تا وضعیت سند تضمینی نیز هماهنگ بماند.']], 409));
            }

            BusinessCashAccount::query()->where('business_id', $businessId)
                ->whereKey($row->cash_account_id)->lockForUpdate()->first();
            $periods->assertOpen($businessId, now()->toDateString());
            $sourceType = 'treasury_'.$row->type;
            $originalEntry = JournalEntry::query()->where('business_id', $businessId)
                ->where('source_type', $sourceType)->where('source_id', $row->id)
                ->where('status', 'posted')->with('lines')->lockForUpdate()->first();
            if (! $originalEntry || $originalEntry->lines->isEmpty()) {
                abort(response()->json(['error' => ['code' => 'TREASURY_JOURNAL_MISSING', 'message' => 'سند حسابداری اصلی پیدا نشد؛ برگشت انجام نشد.']], 409));
            }
            $reversalSource = $sourceType.'_return';
            if (JournalEntry::query()->where('business_id', $businessId)->where('source_type', $reversalSource)->where('source_id', $row->id)->exists()) {
                abort(response()->json(['error' => ['code' => 'TREASURY_DOCUMENT_ALREADY_REVERSED', 'message' => 'برای این سند قبلاً برگشت حسابداری صادر شده است.']], 409));
            }

            $reversal = JournalEntry::create([
                'business_id' => $businessId,
                'number' => $sequences->next($businessId, 'journal'),
                'entry_date' => now()->toDateString(),
                'status' => 'posted',
                'source_type' => $reversalSource,
                'source_id' => $row->id,
                'description' => 'برگشت سند خزانه شماره '.$row->number,
                'posted_at' => now(),
            ]);
            foreach ($originalEntry->lines as $line) {
                $reversal->lines()->create([
                    'business_account_id' => $line->business_account_id,
                    'party_id' => $line->party_id,
                    'cost_center_id' => $line->cost_center_id,
                    'project_id' => $line->project_id,
                    'description' => 'برگشت: '.($line->description ?: $originalEntry->description),
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                ]);
            }
            $row->update(['status' => 'reversed', 'reversed_at' => now(), 'reversal_journal_entry_id' => $reversal->id]);

            return $row->fresh()->load(['party:id,name', 'cashAccount:id,name,type', 'allocations']);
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

<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessItem;
use App\Models\BusinessAccount;
use App\Models\BusinessParty;
use App\Models\BusinessWarehouse;
use App\Models\InventoryDocument;
use App\Models\JournalEntry;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Services\Accounting\BusinessSequenceService;
use App\Services\Accounting\AccountingAccessService;
use App\Services\Accounting\AccountingPeriodService;
use App\Services\Accounting\InventoryCostingService;
use App\Services\Accounting\InvoiceJournalPostingService;
use App\Services\Accounting\XlsxWorkbook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InvoiceController extends Controller
{
    private function config(string $kind): array
    {
        return $kind === 'sales'
            ? [SalesInvoice::class, SalesInvoiceLine::class, 'sales_invoice']
            : [PurchaseInvoice::class, PurchaseInvoiceLine::class, 'purchase_invoice'];
    }

    public function index(Request $request, string $kind, AccountingAccessService $access): JsonResponse
    {
        [$model] = $this->config($kind);
        $query = $model::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with('party:id,name');
        $access->applySourceJournalVisibility($query, $request, [$kind.'_invoice']);
        $rows = $query->orderByDesc('invoice_date')->orderByDesc('number')->paginate(25);

        return response()->json(['data' => $rows]);
    }

    public function exportIndex(Request $request, string $kind, XlsxWorkbook $workbook, AccountingAccessService $access)
    {
        [$model] = $this->config($kind);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = $model::query()->where('business_id', $businessId)->with('party:id,code,name');
        $access->applySourceJournalVisibility($query, $request, [$kind.'_invoice']);
        $invoices = $query->orderByDesc('invoice_date')->orderByDesc('number')->get();
        $rows = $invoices->map(fn ($invoice): array => [
            $invoice->number,
            $invoice->invoice_date?->toDateString() ?? '',
            $invoice->due_date?->toDateString() ?? '',
            $invoice->party?->code ?? '',
            $invoice->party?->name ?? '',
            strtoupper($invoice->currency_code ?: 'IRR'),
            $invoice->exchange_rate ?: '1.0000000000',
            $invoice->subtotal,
            $invoice->discount_total,
            $invoice->tax_total,
            $invoice->grand_total,
            $invoice->foreign_grand_total ?? $invoice->grand_total,
            $invoice->status,
            $invoice->description ?? '',
        ])->all();
        $title = $kind === 'sales' ? 'فاکتورهای فروش' : 'فاکتورهای خرید';
        $binary = $workbook->make($title, [
            'شماره فاکتور', 'تاریخ', 'سررسید', 'کد طرف‌حساب', 'طرف‌حساب', 'ارز', 'نرخ ارز',
            'جمع جزء', 'تخفیف', 'مالیات', 'مبلغ پایه', 'مبلغ ارزی', 'وضعیت', 'شرح',
        ], $rows, [0, 6, 7, 8, 9, 10, 11]);
        $filename = $kind . '-invoices-' . now()->format('Ymd-His') . '.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8' . "''" . rawurlencode($filename),
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function prepareInvoiceAmounts(array $lines, $items, string $exchangeRate): array
    {
        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxTotal = 0.0;
        $foreignSubtotal = 0.0;
        $foreignDiscountTotal = 0.0;
        $foreignTaxTotal = 0.0;
        $prepared = [];

        foreach ($lines as $line) {
            $item = $items->get((int) $line['item_id']);
            $quantity = (float) $line['quantity'];
            $foreignUnitPrice = round((float) $line['unit_price'], 2);
            $foreignBase = round($quantity * $foreignUnitPrice, 2);
            $foreignDiscount = round((float) ($line['discount_amount'] ?? 0), 2);
            if ($foreignDiscount > $foreignBase) {
                throw new \InvalidArgumentException('تخفیف هر ردیف نمی‌تواند از مبلغ آن بیشتر باشد.');
            }

            // Preserve the invoice currency values while keeping all existing
            // ledger, inventory and receivable amounts in the business base currency.
            $baseUnitPrice = round($foreignUnitPrice * (float) $exchangeRate, 2);
            $base = round($quantity * $baseUnitPrice, 2);
            $baseDiscount = round($foreignDiscount * (float) $exchangeRate, 2);
            if ($baseDiscount > $base) {
                throw new \InvalidArgumentException('تخفیف تبدیل‌شده هر ردیف از مبلغ پایه آن بیشتر است.');
            }

            $taxRate = (float) ($line['tax_rate'] ?? 0);
            $baseTax = round(($base - $baseDiscount) * ($taxRate / 100), 2);
            $foreignTax = round(($foreignBase - $foreignDiscount) * ($taxRate / 100), 2);
            $baseLineTotal = round($base - $baseDiscount + $baseTax, 2);
            $foreignLineTotal = round($foreignBase - $foreignDiscount + $foreignTax, 2);

            $subtotal += $base;
            $discountTotal += $baseDiscount;
            $taxTotal += $baseTax;
            $foreignSubtotal += $foreignBase;
            $foreignDiscountTotal += $foreignDiscount;
            $foreignTaxTotal += $foreignTax;

            $prepared[] = [
                'item_id' => $item->id,
                'item_name' => $item->name,
                'quantity' => $line['quantity'],
                'unit' => $item->unit,
                'unit_price' => number_format($baseUnitPrice, 2, '.', ''),
                'discount_amount' => number_format($baseDiscount, 2, '.', ''),
                'tax_rate' => $taxRate,
                'line_total' => number_format($baseLineTotal, 2, '.', ''),
                'foreign_unit_price' => number_format($foreignUnitPrice, 2, '.', ''),
                'foreign_discount_amount' => number_format($foreignDiscount, 2, '.', ''),
                'foreign_line_total' => number_format($foreignLineTotal, 2, '.', ''),
            ];
        }

        $subtotal = round($subtotal, 2);
        $discountTotal = round($discountTotal, 2);
        $taxTotal = round($taxTotal, 2);
        $foreignSubtotal = round($foreignSubtotal, 2);
        $foreignDiscountTotal = round($foreignDiscountTotal, 2);
        $foreignTaxTotal = round($foreignTaxTotal, 2);

        return [
            'lines' => $prepared,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'tax_total' => $taxTotal,
            'grand_total' => round($subtotal - $discountTotal + $taxTotal, 2),
            'foreign_subtotal' => $foreignSubtotal,
            'foreign_discount_total' => $foreignDiscountTotal,
            'foreign_tax_total' => $foreignTaxTotal,
            'foreign_grand_total' => round($foreignSubtotal - $foreignDiscountTotal + $foreignTaxTotal, 2),
        ];
    }

    private function resolveInvoiceCurrency(Request $request, int $businessId, string $invoiceDate, ?string $currencyCode): array
    {
        $business = $request->attributes->get('current_business');
        try {
            return app(\App\Services\Accounting\InvoiceCurrencyResolver::class)->resolve(
                $businessId,
                (string) ($business->base_currency ?: 'IRR'),
                $currencyCode,
                $invoiceDate
            );
        } catch (\DomainException $exception) {
            throw new \InvalidArgumentException($exception->getMessage());
        }
    }

    public function store(Request $request, string $kind, BusinessSequenceService $sequences): JsonResponse
    {
        [$model, $lineModel, $sequence] = $this->config($kind);
        $validator = Validator::make($request->all(), [
            'party_id' => ['required', 'integer'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'currency_code' => ['nullable', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:500'],
            'lines.*.item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات فاکتور معتبر نیست.', 'details' => $validator->errors()]], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $data = $validator->validated();
        $party = BusinessParty::query()->where('business_id', $businessId)->find($data['party_id']);
        if (! $party) {
            return response()->json(['error' => ['code' => 'PARTY_NOT_FOUND', 'message' => 'طرف‌حساب در این کسب‌وکار وجود ندارد.']], 422);
        }
        if (BusinessParty::query()->where('business_id', $businessId)->where('parent_id', $party->id)->exists()) {
            return response()->json(['error' => ['code' => 'PARTY_GROUP_NOT_POSTABLE', 'message' => 'برای صدور فاکتور باید تفصیلی نهایی را انتخاب کنید؛ گروه تفصیلی قابل استفاده نیست.']], 422);
        }

        $uniqueItemIds = collect($data['lines'])->pluck('item_id')->unique();
        $items = BusinessItem::query()->where('business_id', $businessId)->whereIn('id', $uniqueItemIds)->get()->keyBy('id');
        if ($items->count() !== $uniqueItemIds->count()) {
            return response()->json(['error' => ['code' => 'ITEM_NOT_FOUND', 'message' => 'یک یا چند کالا/خدمت در این کسب‌وکار وجود ندارد.']], 422);
        }

        try {
            $currency = $this->resolveInvoiceCurrency($request, $businessId, $data['invoice_date'], $data['currency_code'] ?? null);
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['error' => ['code' => 'INVOICE_CURRENCY_INVALID', 'message' => $exception->getMessage()]], 422);
        }
        try {
            $amounts = $this->prepareInvoiceAmounts($data['lines'], $items, $currency['exchange_rate']);
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['error' => ['code' => 'INVALID_INVOICE_LINE', 'message' => $exception->getMessage()]], 422);
        }

        $invoice = DB::transaction(function () use ($model, $lineModel, $sequences, $sequence, $businessId, $data, $currency, $amounts): object {
            $number = $sequences->next($businessId, $sequence);
            $header = $model::create([
                'business_id' => $businessId,
                'party_id' => $data['party_id'],
                'number' => $number,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'status' => 'draft',
                'currency_code' => $currency['currency_code'],
                'exchange_rate' => $currency['exchange_rate'],
                'subtotal' => $amounts['subtotal'],
                'discount_total' => $amounts['discount_total'],
                'tax_total' => $amounts['tax_total'],
                'grand_total' => $amounts['grand_total'],
                'foreign_subtotal' => $amounts['foreign_subtotal'],
                'foreign_discount_total' => $amounts['foreign_discount_total'],
                'foreign_tax_total' => $amounts['foreign_tax_total'],
                'foreign_grand_total' => $amounts['foreign_grand_total'],
                'description' => $data['description'] ?? null,
            ]);
            foreach ($amounts['lines'] as $line) {
                $lineModel::create(['invoice_id' => $header->id, ...$line]);
            }

            return $header->load(['party:id,name', 'lines']);
        });

        return response()->json(['data' => $invoice], 201);
    }

    public function update(Request $request, string $kind, int $invoice, AccountingAccessService $access): JsonResponse
    {
        [$model, $lineModel] = $this->config($kind);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validator = Validator::make($request->all(), [
            'party_id' => ['required', 'integer'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'currency_code' => ['nullable', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:500'],
            'lines.*.item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات فاکتور معتبر نیست.', 'details' => $validator->errors()]], 422);
        }

        $data = $validator->validated();
        if (! BusinessParty::query()->where('business_id', $businessId)->whereKey($data['party_id'])->exists()) {
            return response()->json(['error' => ['code' => 'PARTY_NOT_FOUND', 'message' => 'طرف‌حساب در این کسب‌وکار وجود ندارد.']], 422);
        }
        if (BusinessParty::query()->where('business_id', $businessId)->where('parent_id', $data['party_id'])->exists()) {
            return response()->json(['error' => ['code' => 'PARTY_GROUP_NOT_POSTABLE', 'message' => 'برای صدور فاکتور باید تفصیلی نهایی را انتخاب کنید؛ گروه تفصیلی قابل استفاده نیست.']], 422);
        }

        $uniqueItemIds = collect($data['lines'])->pluck('item_id')->unique();
        $items = BusinessItem::query()->where('business_id', $businessId)->whereIn('id', $uniqueItemIds)->get()->keyBy('id');
        if ($items->count() !== $uniqueItemIds->count()) {
            return response()->json(['error' => ['code' => 'ITEM_NOT_FOUND', 'message' => 'یک یا چند کالا/خدمت در این کسب‌وکار وجود ندارد.']], 422);
        }

        try {
            $currency = $this->resolveInvoiceCurrency($request, $businessId, $data['invoice_date'], $data['currency_code'] ?? null);
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['error' => ['code' => 'INVOICE_CURRENCY_INVALID', 'message' => $exception->getMessage()]], 422);
        }
        try {
            $amounts = $this->prepareInvoiceAmounts($data['lines'], $items, $currency['exchange_rate']);
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['error' => ['code' => 'INVALID_INVOICE_LINE', 'message' => $exception->getMessage()]], 422);
        }

        try {
            $updated = DB::transaction(function () use ($request, $access, $model, $lineModel, $businessId, $kind, $invoice, $data, $currency, $amounts): object {
                $query = $model::query()->where('business_id', $businessId);
                $access->applySourceJournalVisibility($query, $request, [$kind.'_invoice']);
                $record = $query->lockForUpdate()->findOrFail($invoice);
                if ($record->status !== 'draft') {
                    throw new \DomainException('فقط پیش‌نویس قابل ویرایش است.');
                }
                $record->update([
                    'party_id' => $data['party_id'],
                    'invoice_date' => $data['invoice_date'],
                    'due_date' => $data['due_date'] ?? null,
                    'currency_code' => $currency['currency_code'],
                    'exchange_rate' => $currency['exchange_rate'],
                    'subtotal' => $amounts['subtotal'],
                    'discount_total' => $amounts['discount_total'],
                    'tax_total' => $amounts['tax_total'],
                    'grand_total' => $amounts['grand_total'],
                    'foreign_subtotal' => $amounts['foreign_subtotal'],
                    'foreign_discount_total' => $amounts['foreign_discount_total'],
                    'foreign_tax_total' => $amounts['foreign_tax_total'],
                    'foreign_grand_total' => $amounts['foreign_grand_total'],
                    'description' => $data['description'] ?? null,
                ]);
                $record->lines()->delete();
                foreach ($amounts['lines'] as $line) {
                    $lineModel::create(['invoice_id' => $record->id, ...$line]);
                }

                return $record->fresh()->load(['party:id,name', 'lines']);
            });
        } catch (\DomainException $exception) {
            return response()->json(['error' => ['code' => 'INVOICE_LOCKED', 'message' => $exception->getMessage()]], 409);
        }

        return response()->json(['data' => $updated]);
    }

    public function post(Request $request, string $kind, int $invoice, BusinessSequenceService $sequences, InvoiceJournalPostingService $journalPosting, AccountingPeriodService $periods, AccountingAccessService $access): JsonResponse
    {
        [$model] = $this->config($kind);
        $businessId = (int) $request->attributes->get('current_business')->id;

        $result = DB::transaction(function () use ($request, $access, $model, $businessId, $invoice, $kind, $sequences, $journalPosting, $periods): array { 
            $targetDate = $model::query()->where('business_id', $businessId)->whereKey($invoice)->value('invoice_date');
            $periods->assertOpen($businessId, (string) $targetDate);
            // Serialize stock-affecting invoice posting within this business.
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();

            $record = $model::query()->where('business_id', $businessId)
                ->with('lines')->lockForUpdate()->findOrFail($invoice);

            if ($record->status !== 'draft') {
                abort(response()->json([
                    'error' => ['code' => 'INVOICE_LOCKED', 'message' => 'این فاکتور قبلاً نهایی شده یا قابل تأیید نیست.'],
                ], 409));
            }

            $itemIds = $record->lines->pluck('item_id')->unique();
            $items = BusinessItem::query()->where('business_id', $businessId)
                ->whereIn('id', $itemIds)->get()->keyBy('id');
            if ($items->count() !== $itemIds->count()) {
                abort(response()->json([
                    'error' => ['code' => 'INVOICE_ITEM_INVALID', 'message' => 'یکی از کالاها یا خدمات فاکتور متعلق به این کسب‌وکار نیست.'],
                ], 409));
            }

            $goodsLines = $record->lines->filter(function ($line) use ($items): bool {
                return $items->has($line->item_id) && $items->get($line->item_id)->type === 'goods';
            });

            $inventoryDocument = null;
            $costOfGoodsSold = 0.0;
            if ($goodsLines->isNotEmpty()) {
                $warehouse = BusinessWarehouse::query()->where('business_id', $businessId)
                    ->where('is_default', true)->where('is_active', true)->lockForUpdate()->first();

                if (! $warehouse) {
                    abort(response()->json([
                        'error' => [
                            'code' => 'DEFAULT_WAREHOUSE_REQUIRED',
                            'message' => 'برای نهایی‌کردن فاکتور دارای کالا، ابتدا یک انبار پیش‌فرض فعال تعریف کنید.',
                        ],
                    ], 409));
                }

                $quantities = [];
                foreach ($goodsLines as $line) {
                    $itemId = (int) $line->item_id;
                    $quantities[$itemId] = ($quantities[$itemId] ?? 0) + $this->toMilliUnits($line->quantity);
                }
                ksort($quantities);

                $costing = app(InventoryCostingService::class);
                $costByItem = [];
                $costByLine = [];

                if ($kind === 'sales') {
                    foreach ($quantities as $itemId => $quantityUnits) {
                        $movement = $costing->issue(
                            $businessId,
                            (int) $warehouse->id,
                            (int) $itemId,
                            $this->fromMilliUnits($quantityUnits)
                        );
                        $costOfGoodsSold += $movement['total_cost'];
                        $costByItem[(int) $itemId] = $movement['unit_cost'];
                    }
                } else {
                    foreach ($goodsLines as $line) {
                        $unitCost = round(
                            (round((float) $line->quantity * (float) $line->unit_price, 2) - (float) $line->discount_amount)
                            / (float) $line->quantity,
                            2
                        );
                        $costing->receive($businessId, (int) $warehouse->id, (int) $line->item_id, $line->quantity, $unitCost);
                        $costByLine[(int) $line->id] = $unitCost;
                    }
                }

                $inventoryType = $kind === 'sales' ? 'issue' : 'receipt';
                $inventoryDocument = InventoryDocument::create([
                    'business_id' => $businessId,
                    'number' => $sequences->next($businessId, $inventoryType === 'issue' ? 'warehouse_issue' : 'warehouse_receipt'),
                    'type' => $inventoryType,
                    'warehouse_id' => $warehouse->id,
                    'destination_warehouse_id' => null,
                    'document_date' => $record->invoice_date,
                    'status' => 'posted',
                    'description' => ($kind === 'sales' ? 'حواله خروج خودکار از فاکتور فروش شماره ' : 'رسید ورود خودکار از فاکتور خرید شماره ').$record->number,
                    'posted_at' => now(),
                    'source_type' => $kind.'_invoice',
                    'source_id' => $record->id,
                ]);

                foreach ($goodsLines as $line) {
                    $inventoryDocument->lines()->create([
                        'item_id' => $line->item_id,
                        'item_name' => $line->item_name,
                        'quantity' => $line->quantity,
                        'unit_cost' => $costByLine[(int) $line->id] ?? $costByItem[(int) $line->item_id] ?? null,
                    ]);
                }
            }

            try {
                $journalEntry = $journalPosting->post($record, $kind, $businessId, $sequences, $costOfGoodsSold);
            } catch (\DomainException $exception) {
                abort(response()->json([
                    'error' => ['code' => 'ACCOUNTING_SETUP_INCOMPLETE', 'message' => $exception->getMessage()],
                ], 409));
            }
            if (! $access->canAccessJournalEntry($request, (int) $journalEntry->id, $businessId)) {
                abort(response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'سند فاکتور شامل حساب یا سندی خارج از محدوده دسترسی شماست؛ عملیات ثبت نشد.']], 403));
            }

            $record->update(['status' => 'posted', 'posted_at' => now()]);

            return [
                'invoice' => $record->fresh()->load(['party:id,name', 'lines']),
                'inventory_document' => $inventoryDocument?->fresh()->load('lines'),
                'journal_entry' => $journalEntry,
            ];
        });

        return response()->json(['data' => $result]);
    }



    /**
     * Reverse a fully posted invoice without deleting its audit trail.
     * Sales returns restore stock at the original issue cost. Purchase returns
     * issue stock at the current moving-average cost and post any valuation
     * difference to the inventory adjustment account (3900).
     */
    public function reverse(Request $request, string $kind, int $invoice, BusinessSequenceService $sequences, AccountingPeriodService $periods, AccountingAccessService $access): JsonResponse
    {
        [$model] = $this->config($kind);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $reversalDate = now()->toDateString();

        $result = DB::transaction(function () use ($request, $access, $model, $businessId, $invoice, $kind, $sequences, $periods, $reversalDate): array {
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();
            $periods->assertOpen($businessId, $reversalDate);

            $record = $model::query()->where('business_id', $businessId)
                ->with('lines')->lockForUpdate()->findOrFail($invoice);

            if ($record->status !== 'posted') {
                abort(response()->json([
                    'error' => ['code' => 'INVOICE_NOT_REVERSIBLE', 'message' => 'فقط فاکتور تأییدشده و برگشت‌نخورده قابل برگشت است.'],
                ], 409));
            }

            $invoiceType = $kind === 'sales' ? 'sales' : 'purchase';
            $hasPostedAllocations = DB::table('treasury_allocations')
                ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
                ->where('treasury_allocations.business_id', $businessId)
                ->where('treasury_allocations.invoice_type', $invoiceType)
                ->where('treasury_allocations.invoice_id', $record->id)
                ->where('treasury_documents.status', 'posted')
                ->exists();
            if ($hasPostedAllocations) {
                abort(response()->json([
                    'error' => [
                        'code' => 'INVOICE_HAS_SETTLEMENTS',
                        'message' => 'این فاکتور دریافت یا پرداخت ثبت‌شده دارد؛ ابتدا سند تسویه یا تخصیص آن را تعیین تکلیف کنید، سپس برگشت فاکتور انجام شود.',
                    ],
                ], 409));
            }

            $reversalType = $kind.'_invoice_reversal';
            if (JournalEntry::query()->where('business_id', $businessId)
                ->where('source_type', $reversalType)->where('source_id', $record->id)->exists()) {
                abort(response()->json([
                    'error' => ['code' => 'INVOICE_ALREADY_REVERSED', 'message' => 'برای این فاکتور قبلاً سند برگشت ثبت شده است.'],
                ], 409));
            }

            $originalJournal = JournalEntry::query()->where('business_id', $businessId)
                ->where('source_type', $kind.'_invoice')->where('source_id', $record->id)
                ->where('status', 'posted')->with('lines.account')->lockForUpdate()->first();
            if (! $originalJournal || $originalJournal->lines->isEmpty()) {
                abort(response()->json([
                    'error' => ['code' => 'ORIGINAL_JOURNAL_NOT_FOUND', 'message' => 'سند حسابداری اصلی فاکتور پیدا نشد؛ برگشت انجام نشد.'],
                ], 409));
            }
            if (! $access->canAccessJournalEntry($request, (int) $originalJournal->id, $businessId)) {
                abort(response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'به همه حساب‌های سند اصلی فاکتور دسترسی ندارید.']], 403));
            }

            $originalInventory = InventoryDocument::query()->where('business_id', $businessId)
                ->where('source_type', $kind.'_invoice')->where('source_id', $record->id)
                ->where('status', 'posted')->with('lines')->lockForUpdate()->first();

            $reversalInventory = null;
            $actualPurchaseReturnCost = 0;
            $originalPurchaseInventoryCost = 0;

            if ($originalInventory && $originalInventory->lines->isNotEmpty()) {
                $warehouse = BusinessWarehouse::query()->where('business_id', $businessId)
                    ->find($originalInventory->warehouse_id);
                if (! $warehouse) {
                    abort(response()->json([
                        'error' => ['code' => 'ORIGINAL_WAREHOUSE_NOT_FOUND', 'message' => 'انبار سند اصلی پیدا نشد؛ برگشت موجودی ممکن نیست.'],
                    ], 409));
                }

                $costing = app(InventoryCostingService::class);
                $inventoryType = $kind === 'sales' ? 'receipt' : 'issue';
                $inventorySequence = $inventoryType === 'receipt' ? 'warehouse_receipt' : 'warehouse_issue';
                $reversalInventory = InventoryDocument::create([
                    'business_id' => $businessId,
                    'number' => $sequences->next($businessId, $inventorySequence),
                    'type' => $inventoryType,
                    'warehouse_id' => $originalInventory->warehouse_id,
                    'destination_warehouse_id' => null,
                    'document_date' => $reversalDate,
                    'status' => 'posted',
                    'description' => ($kind === 'sales' ? 'رسید برگشت از فروش فاکتور شماره ' : 'حواله برگشت از خرید فاکتور شماره ').$record->number,
                    'posted_at' => now(),
                    'source_type' => $reversalType,
                    'source_id' => $record->id,
                ]);

                if ($kind === 'sales') {
                    foreach ($originalInventory->lines as $line) {
                        if ($line->unit_cost === null) {
                            abort(response()->json([
                                'error' => ['code' => 'ORIGINAL_COST_MISSING', 'message' => 'بهای تمام‌شده سند خروج اصلی مشخص نیست؛ برگشت انجام نشد.'],
                            ], 409));
                        }
                        $costing->receive($businessId, (int) $warehouse->id, (int) $line->item_id, $line->quantity, $line->unit_cost);
                        $reversalInventory->lines()->create([
                            'item_id' => $line->item_id,
                            'item_name' => $line->item_name,
                            'quantity' => $line->quantity,
                            'unit_cost' => $line->unit_cost,
                        ]);
                    }
                } else {
                    $grouped = $originalInventory->lines->groupBy('item_id');
                    $unitCosts = [];
                    foreach ($grouped as $itemId => $lines) {
                        $quantity = $lines->sum(fn ($line) => (float) $line->quantity);
                        $movement = $costing->issue($businessId, (int) $warehouse->id, (int) $itemId, $quantity);
                        $unitCosts[(int) $itemId] = $movement['unit_cost'];
                        $actualPurchaseReturnCost += (int) round($movement['total_cost'] * 100);
                    }
                    foreach ($originalInventory->lines as $line) {
                        $reversalInventory->lines()->create([
                            'item_id' => $line->item_id,
                            'item_name' => $line->item_name,
                            'quantity' => $line->quantity,
                            'unit_cost' => number_format($unitCosts[(int) $line->item_id], 2, '.', ''),
                        ]);
                    }
                }
            }

            $baseCurrency = strtoupper((string) DB::table('businesses')->where('id', $businessId)->value('base_currency') ?: 'IRR');

            $reversalEntry = JournalEntry::create([
                'business_id' => $businessId,
                'number' => $sequences->next($businessId, 'journal'),
                'entry_date' => $reversalDate,
                'status' => 'posted',
                'source_type' => $reversalType,
                'source_id' => $record->id,
                'description' => ($kind === 'sales' ? 'سند برگشت از فروش فاکتور شماره ' : 'سند برگشت از خرید فاکتور شماره ').$record->number,
                'posted_at' => now(),
            ]);

            $inventoryAccountId = null;
            if ($kind === 'purchase') {
                foreach ($originalJournal->lines as $line) {
                    if ($line->account?->code === '1200') {
                        $originalPurchaseInventoryCost += (int) round(((float) $line->debit - (float) $line->credit) * 100);
                        $inventoryAccountId ??= (int) $line->business_account_id;
                    }
                }
            }

            foreach ($originalJournal->lines as $line) {
                if ($kind === 'purchase' && $line->account?->code === '1200') {
                    continue;
                }
                $reversalEntry->lines()->create([
                    'business_account_id' => $line->business_account_id,
                    'party_id' => $line->party_id,
                    'cost_center_id' => $line->cost_center_id,
                    'project_id' => $line->project_id,
                    'currency_code' => $line->currency_code,
                    'exchange_rate' => $line->exchange_rate,
                    'foreign_debit' => $line->foreign_credit,
                    'foreign_credit' => $line->foreign_debit,
                    'description' => 'برگشت: '.($line->description ?? ''),
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                ]);
            }

            if ($kind === 'purchase' && $inventoryAccountId !== null) {
                $reversalEntry->lines()->create([
                    'business_account_id' => $inventoryAccountId,
                    'currency_code' => $baseCurrency,
                    'exchange_rate' => '1.0000000000',
                    'foreign_debit' => '0.00',
                    'foreign_credit' => number_format($actualPurchaseReturnCost / 100, 2, '.', ''),
                    'description' => 'برگشت بهای موجودی خرید',
                    'debit' => '0.00',
                    'credit' => number_format($actualPurchaseReturnCost / 100, 2, '.', ''),
                ]);
                $variance = $actualPurchaseReturnCost - $originalPurchaseInventoryCost;
                if ($variance !== 0) {
                    $adjustment = BusinessAccount::query()->where('business_id', $businessId)
                        ->where('code', '5300')->where('is_active', true)->where('allow_posting', true)->first();
                    if (! $adjustment) {
                        abort(response()->json([
                            'error' => ['code' => 'INVENTORY_ADJUSTMENT_ACCOUNT_REQUIRED', 'message' => 'برای ثبت اختلاف بهای برگشت خرید، حساب تعدیلات بهای موجودی با کد 5300 باید فعال باشد.'],
                        ], 409));
                    }
                    $reversalEntry->lines()->create([
                        'business_account_id' => $adjustment->id,
                        'currency_code' => $baseCurrency,
                        'exchange_rate' => '1.0000000000',
                        'foreign_debit' => number_format(max(0, $variance) / 100, 2, '.', ''),
                        'foreign_credit' => number_format(max(0, -$variance) / 100, 2, '.', ''),
                        'description' => 'اختلاف بهای تمام‌شده برگشت از خرید',
                        'debit' => number_format(max(0, $variance) / 100, 2, '.', ''),
                        'credit' => number_format(max(0, -$variance) / 100, 2, '.', ''),
                    ]);
                }
            }

            $debit = (int) round((float) $reversalEntry->lines()->sum('debit') * 100);
            $credit = (int) round((float) $reversalEntry->lines()->sum('credit') * 100);
            if ($debit !== $credit) {
                abort(response()->json([
                    'error' => ['code' => 'REVERSAL_JOURNAL_UNBALANCED', 'message' => 'سند برگشت تراز نیست؛ تمام عملیات لغو شد.'],
                ], 409));
            }
            if (! $access->canAccessJournalEntry($request, (int) $reversalEntry->id, $businessId)) {
                abort(response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'سند برگشت شامل حساب یا سندی خارج از محدوده دسترسی شماست؛ عملیات لغو شد.']], 403));
            }

            $record->update(['status' => 'reversed']);

            return [
                'invoice' => $record->fresh()->load(['party:id,name', 'lines']),
                'inventory_document' => $reversalInventory?->fresh()->load('lines'),
                'journal_entry' => $reversalEntry->fresh()->load('lines.account:id,code,name'),
            ];
        });

        return response()->json(['data' => $result]);
    }

    private function toMilliUnits(string|int|float $quantity): int
    {
        $value = (string) $quantity;
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $fraction = substr(str_pad($fraction, 3, '0'), 0, 3);

        return ((int) $whole * 1000) + (int) $fraction;
    }

    private function fromMilliUnits(int $quantity): string
    {
        return intdiv($quantity, 1000).'.'.str_pad((string) ($quantity % 1000), 3, '0', STR_PAD_LEFT);
    }

    public function show(Request $request, string $kind, int $invoice, AccountingAccessService $access): JsonResponse
    {
        [$model] = $this->config($kind);
        $query = $model::query()->where('business_id', $request->attributes->get('current_business')->id)
            ->with(['party:id,name', 'lines']);
        $access->applySourceJournalVisibility($query, $request, [$kind.'_invoice']);
        $row = $query->findOrFail($invoice);

        return response()->json(['data' => $row]);
    }

    public function destroy(Request $request, string $kind, int $invoice, AccountingAccessService $access): JsonResponse
    {
        [$model] = $this->config($kind);
        $query = $model::query()->where('business_id', $request->attributes->get('current_business')->id);
        $access->applySourceJournalVisibility($query, $request, [$kind.'_invoice']);
        $row = $query->findOrFail($invoice);
        if ($row->status !== 'draft') {
            return response()->json(['error'=>['code'=>'INVOICE_LOCKED','message'=>'فقط پیش‌نویس قابل حذف است.']], 409);
        }
        $row->delete();

        return response()->json(['data'=>['deleted'=>true]]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessItem;
use App\Models\BusinessParty;
use App\Models\BusinessWarehouse;
use App\Models\InventoryDocument;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Services\Accounting\BusinessSequenceService;
use App\Services\Accounting\AccountingPeriodService;
use App\Services\Accounting\InventoryCostingService;
use App\Services\Accounting\InvoiceJournalPostingService;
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

    public function index(Request $request, string $kind): JsonResponse
    {
        [$model] = $this->config($kind);
        $rows = $model::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with('party:id,name')
            ->orderByDesc('invoice_date')->orderByDesc('number')->paginate(25);

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, string $kind, BusinessSequenceService $sequences): JsonResponse
    {
        [$model, $lineModel, $sequence] = $this->config($kind);
        $validator = Validator::make($request->all(), [
            'party_id' => ['required', 'integer'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:500'],
            'lines.*.item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => ['code'=>'VALIDATION_ERROR','message'=>'اطلاعات فاکتور معتبر نیست.','details'=>$validator->errors()]], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $data = $validator->validated();
        $party = BusinessParty::query()->where('business_id', $businessId)->find($data['party_id']);
        if (! $party) {
            return response()->json(['error'=>['code'=>'PARTY_NOT_FOUND','message'=>'طرف‌حساب در این کسب‌وکار وجود ندارد.']], 422);
        }
        if (BusinessParty::query()->where('business_id', $businessId)->where('parent_id', $party->id)->exists()) {
            return response()->json(['error' => ['code' => 'PARTY_GROUP_NOT_POSTABLE', 'message' => 'برای صدور فاکتور باید تفصیلی نهایی را انتخاب کنید؛ گروه تفصیلی قابل استفاده نیست.']], 422);
        }

        $items = BusinessItem::query()->where('business_id', $businessId)
            ->whereIn('id', collect($data['lines'])->pluck('item_id')->unique())->get()->keyBy('id');
        if ($items->count() !== collect($data['lines'])->pluck('item_id')->unique()->count()) {
            return response()->json(['error'=>['code'=>'ITEM_NOT_FOUND','message'=>'یک یا چند کالا/خدمت در این کسب‌وکار وجود ندارد.']], 422);
        }

        try {
            $invoice = DB::transaction(function () use ($model, $lineModel, $sequences, $sequence, $businessId, $data, $items): object {
            $number = $sequences->next($businessId, $sequence);
            $subtotal = 0.0;
            $discountTotal = 0.0;
            $taxTotal = 0.0;
            $prepared = [];

            foreach ($data['lines'] as $line) {
                $item = $items->get((int) $line['item_id']);
                $base = round((float) $line['quantity'] * (float) $line['unit_price'], 2);
                $discount = round((float) ($line['discount_amount'] ?? 0), 2);
                if ($discount > $base) {
                    throw new \InvalidArgumentException('تخفیف هر ردیف نمی‌تواند از مبلغ آن بیشتر باشد.');
                }
                $taxable = $base - $discount;
                $tax = round($taxable * ((float) ($line['tax_rate'] ?? 0) / 100), 2);
                $total = round($taxable + $tax, 2);
                $subtotal += $base;
                $discountTotal += $discount;
                $taxTotal += $tax;
                $prepared[] = [
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'quantity' => $line['quantity'],
                    'unit' => $item->unit,
                    'unit_price' => $line['unit_price'],
                    'discount_amount' => $discount,
                    'tax_rate' => $line['tax_rate'] ?? 0,
                    'line_total' => $total,
                ];
            }

            $header = $model::create([
                'business_id' => $businessId,
                'party_id' => $data['party_id'],
                'number' => $number,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'status' => 'draft',
                'subtotal' => round($subtotal, 2),
                'discount_total' => round($discountTotal, 2),
                'tax_total' => round($taxTotal, 2),
                'grand_total' => round($subtotal - $discountTotal + $taxTotal, 2),
                'description' => $data['description'] ?? null,
            ]);
            foreach ($prepared as $row) {
                $lineModel::create(['invoice_id' => $header->id, ...$row]);
            }

            return $header->load(['party:id,name', 'lines']);
        });

        } catch (\InvalidArgumentException $exception) {
            return response()->json(['error'=>['code'=>'INVALID_INVOICE_LINE','message'=>$exception->getMessage()]], 422);
        }

        return response()->json(['data' => $invoice], 201);
    }

    public function update(Request $request, string $kind, int $invoice): JsonResponse
    {
        [$model, $lineModel] = $this->config($kind);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validator = Validator::make($request->all(), [
            'party_id' => ['required', 'integer'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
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
            $updated = DB::transaction(function () use ($model, $lineModel, $businessId, $invoice, $data, $items): object {
                $record = $model::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($invoice);
                if ($record->status !== 'draft') {
                    throw new \DomainException('فقط پیش‌نویس قابل ویرایش است.');
                }

                $subtotal = 0.0;
                $discountTotal = 0.0;
                $taxTotal = 0.0;
                $prepared = [];
                foreach ($data['lines'] as $line) {
                    $item = $items->get((int) $line['item_id']);
                    $base = round((float) $line['quantity'] * (float) $line['unit_price'], 2);
                    $discount = round((float) ($line['discount_amount'] ?? 0), 2);
                    if ($discount > $base) {
                        throw new \InvalidArgumentException('تخفیف هر ردیف نمی‌تواند از مبلغ آن بیشتر باشد.');
                    }
                    $taxable = $base - $discount;
                    $tax = round($taxable * ((float) ($line['tax_rate'] ?? 0) / 100), 2);
                    $subtotal += $base;
                    $discountTotal += $discount;
                    $taxTotal += $tax;
                    $prepared[] = [
                        'item_id' => $item->id,
                        'item_name' => $item->name,
                        'quantity' => $line['quantity'],
                        'unit' => $item->unit,
                        'unit_price' => $line['unit_price'],
                        'discount_amount' => $discount,
                        'tax_rate' => $line['tax_rate'] ?? 0,
                        'line_total' => round($taxable + $tax, 2),
                    ];
                }

                $record->update([
                    'party_id' => $data['party_id'],
                    'invoice_date' => $data['invoice_date'],
                    'due_date' => $data['due_date'] ?? null,
                    'description' => $data['description'] ?? null,
                    'subtotal' => round($subtotal, 2),
                    'discount_total' => round($discountTotal, 2),
                    'tax_total' => round($taxTotal, 2),
                    'grand_total' => round($subtotal - $discountTotal + $taxTotal, 2),
                ]);
                $record->lines()->delete();
                foreach ($prepared as $row) {
                    $lineModel::create(['invoice_id' => $record->id, ...$row]);
                }

                return $record->fresh()->load(['party:id,name', 'lines']);
            });
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['error' => ['code' => 'INVALID_INVOICE_LINE', 'message' => $exception->getMessage()]], 422);
        } catch (\DomainException $exception) {
            return response()->json(['error' => ['code' => 'INVOICE_LOCKED', 'message' => $exception->getMessage()]], 409);
        }

        return response()->json(['data' => $updated]);
    }


    public function post(Request $request, string $kind, int $invoice, BusinessSequenceService $sequences, InvoiceJournalPostingService $journalPosting, AccountingPeriodService $periods): JsonResponse
    {
        [$model] = $this->config($kind);
        $businessId = (int) $request->attributes->get('current_business')->id;

        $result = DB::transaction(function () use ($model, $businessId, $invoice, $kind, $sequences, $journalPosting, $periods): array { 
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

            $record->update(['status' => 'posted', 'posted_at' => now()]);

            return [
                'invoice' => $record->fresh()->load(['party:id,name', 'lines']),
                'inventory_document' => $inventoryDocument?->fresh()->load('lines'),
                'journal_entry' => $journalEntry,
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

    public function show(Request $request, string $kind, int $invoice): JsonResponse
    {
        [$model] = $this->config($kind);
        $row = $model::query()->where('business_id', $request->attributes->get('current_business')->id)
            ->with(['party:id,name', 'lines'])->findOrFail($invoice);

        return response()->json(['data' => $row]);
    }

    public function destroy(Request $request, string $kind, int $invoice): JsonResponse
    {
        [$model] = $this->config($kind);
        $row = $model::query()->where('business_id', $request->attributes->get('current_business')->id)
            ->findOrFail($invoice);
        if ($row->status !== 'draft') {
            return response()->json(['error'=>['code'=>'INVOICE_LOCKED','message'=>'فقط پیش‌نویس قابل حذف است.']], 409);
        }
        $row->delete();

        return response()->json(['data'=>['deleted'=>true]]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessItem;
use App\Models\BusinessWarehouse;
use App\Models\InventoryDocument;
use App\Services\Accounting\BusinessSequenceService;
use App\Services\Accounting\AccountingAccessService;
use App\Services\Accounting\AccountingPeriodService;
use App\Services\Accounting\InventoryCostingService;
use App\Services\Accounting\InventoryDocumentJournalPostingService;
use App\Services\Accounting\XlsxWorkbook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InventoryDocumentController extends Controller
{
    private function sequenceKey(string $type): string
    {
        return match ($type) {
            'receipt' => 'warehouse_receipt',
            'issue' => 'warehouse_issue',
            'transfer' => 'warehouse_transfer',
            default => throw ValidationException::withMessages(['type' => 'نوع سند انبار معتبر نیست.']),
        };
    }

    public function index(Request $request, AccountingAccessService $access): JsonResponse
    {
        $query = InventoryDocument::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with(['warehouse:id,name', 'destinationWarehouse:id,name']);
        $access->applySourceJournalVisibility($query, $request, ['inventory_receipt', 'inventory_issue']);
        $rows = $query->orderByDesc('document_date')->orderByDesc('number')->paginate(25);

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, BusinessSequenceService $sequences): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => ['required', 'in:receipt,issue,transfer'],
            'warehouse_id' => ['required', 'integer'],
            'destination_warehouse_id' => ['nullable', 'integer'],
            'document_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:500'],
            'lines.*.item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'lines.*.unit_cost' => ['required_if:type,receipt', 'nullable', 'numeric', 'min:0', 'max:999999999999999999'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات سند انبار معتبر نیست.', 'details' => $validator->errors()],
            ], 422);
        }

        $data = $validator->validated();
        $businessId = (int) $request->attributes->get('current_business')->id;
        $type = $data['type'];
        $warehouse = BusinessWarehouse::query()->where('business_id', $businessId)
            ->where('is_active', true)->find($data['warehouse_id']);
        if (! $warehouse) {
            return response()->json(['error' => ['code' => 'WAREHOUSE_NOT_FOUND', 'message' => 'انبار مبدأ معتبر یا فعال نیست.']], 422);
        }

        $destination = null;
        if ($type === 'transfer') {
            if (empty($data['destination_warehouse_id']) || (int) $data['destination_warehouse_id'] === (int) $warehouse->id) {
                return response()->json(['error' => ['code' => 'INVALID_DESTINATION', 'message' => 'برای انتقال، انبار مقصد متفاوت و معتبر الزامی است.']], 422);
            }
            $destination = BusinessWarehouse::query()->where('business_id', $businessId)
                ->where('is_active', true)->find($data['destination_warehouse_id']);
            if (! $destination) {
                return response()->json(['error' => ['code' => 'WAREHOUSE_NOT_FOUND', 'message' => 'انبار مقصد معتبر یا فعال نیست.']], 422);
            }
        } elseif (! empty($data['destination_warehouse_id'])) {
            return response()->json(['error' => ['code' => 'UNEXPECTED_DESTINATION', 'message' => 'انبار مقصد فقط برای سند انتقال استفاده می‌شود.']], 422);
        }

        $itemIds = collect($data['lines'])->pluck('item_id')->unique();
        $items = BusinessItem::query()->where('business_id', $businessId)
            ->where('type', 'goods')->where('is_active', true)
            ->whereIn('id', $itemIds)->get()->keyBy('id');
        if ($items->count() !== $itemIds->count()) {
            return response()->json(['error' => ['code' => 'ITEM_NOT_FOUND', 'message' => 'یک یا چند کالای فعال در این کسب‌وکار پیدا نشد.']], 422);
        }

        $document = DB::transaction(function () use ($businessId, $data, $items, $sequences, $type, $warehouse, $destination): InventoryDocument {
            $record = InventoryDocument::create([
                'business_id' => $businessId,
                'number' => $sequences->next($businessId, $this->sequenceKey($type)),
                'type' => $type,
                'warehouse_id' => $warehouse->id,
                'destination_warehouse_id' => $destination?->id,
                'document_date' => $data['document_date'],
                'status' => 'draft',
                'description' => $data['description'] ?? null,
            ]);

            foreach ($data['lines'] as $line) {
                $item = $items->get((int) $line['item_id']);
                $record->lines()->create([
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'quantity' => $line['quantity'],
                    'unit_cost' => $line['unit_cost'] ?? null,
                ]);
            }

            return $record->load(['warehouse:id,name', 'destinationWarehouse:id,name', 'lines']);
        });

        return response()->json(['data' => $document], 201);
    }

    public function exportIndex(Request $request, XlsxWorkbook $workbook, AccountingAccessService $access)
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = InventoryDocument::query()->where('business_id', $businessId)
            ->with(['warehouse:id,code,name', 'destinationWarehouse:id,code,name', 'lines.item:id,code,name']);
        $access->applySourceJournalVisibility($query, $request, ['inventory_receipt', 'inventory_issue']);
        $documents = $query->orderByDesc('document_date')->orderByDesc('number')->get();
        $typeLabels = ['receipt' => 'رسید', 'issue' => 'حواله', 'transfer' => 'انتقال'];
        $rows = [];
        foreach ($documents as $document) {
            foreach ($document->lines as $line) {
                $quantity = (float) $line->quantity;
                $unitCost = (float) ($line->unit_cost ?? 0);
                $rows[] = [
                    $document->number,
                    $typeLabels[$document->type] ?? $document->type,
                    $document->document_date?->toDateString() ?? '',
                    $document->warehouse?->code ?? '',
                    $document->warehouse?->name ?? '',
                    $document->destinationWarehouse?->code ?? '',
                    $document->destinationWarehouse?->name ?? '',
                    $line->item?->code ?? '',
                    $line->item_name ?: ($line->item?->name ?? ''),
                    $quantity,
                    $unitCost,
                    round($quantity * $unitCost, 2),
                    $document->status,
                    $document->description ?? '',
                ];
            }
        }
        $binary = $workbook->make('اسناد انبار', [
            'شماره سند', 'نوع', 'تاریخ', 'کد انبار', 'انبار مبدأ', 'کد مقصد', 'انبار مقصد',
            'کد کالا', 'شرح کالا', 'مقدار', 'بهای واحد', 'مبلغ ردیف', 'وضعیت', 'شرح سند',
        ], $rows, [0, 9, 10, 11]);
        $filename = 'inventory-documents-' . now()->format('Ymd-His') . '.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8' . "''" . rawurlencode($filename),
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Request $request, int $document, AccountingAccessService $access): JsonResponse
    {
        $query = InventoryDocument::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with(['warehouse:id,name', 'destinationWarehouse:id,name', 'lines']);
        $access->applySourceJournalVisibility($query, $request, ['inventory_receipt', 'inventory_issue']);
        $record = $query->findOrFail($document);

        return response()->json(['data' => $record]);
    }

    public function post(Request $request, int $document, BusinessSequenceService $sequences, AccountingPeriodService $periods, AccountingAccessService $access): JsonResponse
    {
        if (! $access->canAccessInventoryLedger($request)) {
            return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'برای ثبت عملیات انبار، دسترسی به حساب موجودی کالا لازم است.']], 403);
        }
        $businessId = (int) $request->attributes->get('current_business')->id;

        $record = DB::transaction(function () use ($request, $access, $businessId, $document, $sequences, $periods): InventoryDocument {
            $targetDate = InventoryDocument::query()->where('business_id', $businessId)->whereKey($document)->value('document_date');
            $periods->assertOpen($businessId, (string) $targetDate);
            $record = InventoryDocument::query()->where('business_id', $businessId)
                ->with('lines')->lockForUpdate()->findOrFail($document);

            $sourceWarehouse = BusinessWarehouse::query()->where('business_id', $businessId)
                ->where('is_active', true)->find($record->warehouse_id);
            $destinationWarehouse = $record->destination_warehouse_id
                ? BusinessWarehouse::query()->where('business_id', $businessId)->where('is_active', true)->find($record->destination_warehouse_id)
                : null;
            if (! $sourceWarehouse || ($record->type === 'transfer' && ! $destinationWarehouse)) {
                abort(response()->json([
                    'error' => ['code' => 'WAREHOUSE_INACTIVE', 'message' => 'انبار مبدأ یا مقصد غیرفعال است و سند قابل تأیید نیست.'],
                ], 409));
            }

            if ($record->status !== 'draft') {
                abort(response()->json([
                    'error' => ['code' => 'INVENTORY_DOCUMENT_LOCKED', 'message' => 'فقط پیش‌نویس قابل تأیید است.'],
                ], 409));
            }

            $quantities = [];
            foreach ($record->lines as $line) {
                $itemId = (int) $line->item_id;
                $quantities[$itemId] = ($quantities[$itemId] ?? 0) + $this->toMilliUnits($line->quantity);
            }
            ksort($quantities);

            $costing = app(InventoryCostingService::class);
            foreach ($quantities as $itemId => $quantityUnits) {
                $quantity = $this->fromMilliUnits($quantityUnits);
                $matchingLines = $record->lines->where('item_id', (int) $itemId);

                if ($record->type === 'transfer') {
                    $movement = $costing->transfer(
                        $businessId,
                        (int) $record->warehouse_id,
                        (int) $record->destination_warehouse_id,
                        (int) $itemId,
                        $quantity
                    );
                } elseif ($record->type === 'issue') {
                    $movement = $costing->issue(
                        $businessId,
                        (int) $record->warehouse_id,
                        (int) $itemId,
                        $quantity
                    );
                } else {
                    $unitCost = 0.0;
                    foreach ($matchingLines as $line) {
                        $lineCost = (float) ($line->unit_cost ?? 0);
                        $costing->receive($businessId, (int) $record->warehouse_id, (int) $itemId, $line->quantity, $lineCost);
                        $unitCost = $lineCost;
                    }
                    $movement = ['unit_cost' => $unitCost];
                }

                if ($record->type !== 'receipt') {
                    foreach ($matchingLines as $line) {
                        $line->update(['unit_cost' => $movement['unit_cost']]);
                    }
                }
            }

            $record->update(['status' => 'posted', 'posted_at' => now()]);
            $posted = $record->fresh()->load(['warehouse:id,name', 'destinationWarehouse:id,name', 'lines']);
            try {
                $journalEntry = app(InventoryDocumentJournalPostingService::class)->post($posted, $businessId, $sequences);
            } catch (\DomainException $exception) {
                abort(response()->json([
                    'error' => ['code' => 'ACCOUNTING_SETUP_INCOMPLETE', 'message' => $exception->getMessage()],
                ], 409));
            }
            if ($journalEntry && ! $access->canAccessJournalEntry($request, (int) $journalEntry->id, $businessId)) {
                abort(response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'سند انبار شامل حساب یا سندی خارج از محدوده دسترسی شماست؛ عملیات ثبت نشد.']], 403));
            }
            $posted->setAttribute('journal_entry', $journalEntry);

            return $posted;
        });

        return response()->json(['data' => $record]);
    }

    public function destroy(Request $request, int $document, AccountingAccessService $access): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $deleted = DB::transaction(function () use ($request, $access, $businessId, $document): bool {
            $query = InventoryDocument::query()->where('business_id', $businessId);
            $access->applySourceJournalVisibility($query, $request, ['inventory_receipt', 'inventory_issue']);
            $record = $query->lockForUpdate()->findOrFail($document);

            if ($record->status !== 'draft') {
                return false;
            }

            $record->delete();

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'error' => ['code' => 'INVENTORY_DOCUMENT_LOCKED', 'message' => 'سند تأییدشده قابل حذف نیست.'],
            ], 409);
        }

        return response()->json(['data' => ['deleted' => true]]);
    }


    public function card(Request $request, int $itemId, AccountingAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'warehouse_id' => ['nullable', 'integer'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        if (! $access->canAccessInventoryLedger($request)) {
            return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'به حساب موجودی کالا دسترسی ندارید.']], 403);
        }
        $item = BusinessItem::query()->where('business_id', $businessId)->findOrFail($itemId);
        $warehouse = null;
        if (! empty($validated['warehouse_id'])) {
            $warehouse = BusinessWarehouse::query()->where('business_id', $businessId)->findOrFail($validated['warehouse_id']);
        }

        $documents = InventoryDocument::query()
            ->where('business_id', $businessId)
            ->where('status', 'posted')
            ->whereHas('lines', fn ($query) => $query->where('item_id', $item->id))
            ->with([
                'warehouse:id,name',
                'destinationWarehouse:id,name',
                'lines' => fn ($query) => $query->where('item_id', $item->id)->orderBy('id'),
            ])
            ->orderBy('document_date')
            ->orderBy('number')
            ->get();

        $movements = [];
        foreach ($documents as $document) {
            foreach ($document->lines as $line) {
                $quantity = (float) $line->quantity;
                $unitCost = (float) ($line->unit_cost ?? 0);
                $base = [
                    'document_id' => $document->id,
                    'document_number' => $document->number,
                    'document_date' => $document->document_date?->toDateString(),
                    'document_type' => $document->type,
                    'description' => $document->description,
                    'unit_cost' => number_format($unitCost, 2, '.', ''),
                ];
                if ($document->type === 'receipt') {
                    if (empty($validated['warehouse_id']) || (int) $validated['warehouse_id'] === (int) $document->warehouse_id) {
                        $movements[] = $base + [
                            'warehouse_id' => $document->warehouse_id,
                            'warehouse_name' => $document->warehouse?->name,
                            'direction' => 'in',
                            'quantity_in' => $quantity,
                            'quantity_out' => 0,
                            'movement_value' => round($quantity * $unitCost, 2),
                        ];
                    }
                } elseif ($document->type === 'issue') {
                    if (empty($validated['warehouse_id']) || (int) $validated['warehouse_id'] === (int) $document->warehouse_id) {
                        $movements[] = $base + [
                            'warehouse_id' => $document->warehouse_id,
                            'warehouse_name' => $document->warehouse?->name,
                            'direction' => 'out',
                            'quantity_in' => 0,
                            'quantity_out' => $quantity,
                            'movement_value' => round($quantity * $unitCost, 2),
                        ];
                    }
                } elseif ($document->type === 'transfer') {
                    if (empty($validated['warehouse_id']) || (int) $validated['warehouse_id'] === (int) $document->warehouse_id) {
                        $movements[] = $base + [
                            'warehouse_id' => $document->warehouse_id,
                            'warehouse_name' => $document->warehouse?->name,
                            'destination_warehouse_name' => $document->destinationWarehouse?->name,
                            'direction' => 'out',
                            'quantity_in' => 0,
                            'quantity_out' => $quantity,
                            'movement_value' => round($quantity * $unitCost, 2),
                        ];
                    }
                    if (empty($validated['warehouse_id']) || (int) $validated['warehouse_id'] === (int) $document->destination_warehouse_id) {
                        $movements[] = $base + [
                            'warehouse_id' => $document->destination_warehouse_id,
                            'warehouse_name' => $document->destinationWarehouse?->name,
                            'destination_warehouse_name' => $document->warehouse?->name,
                            'direction' => 'in',
                            'quantity_in' => $quantity,
                            'quantity_out' => 0,
                            'movement_value' => round($quantity * $unitCost, 2),
                        ];
                    }
                }
            }
        }

        usort($movements, function (array $a, array $b): int {
            $dateCompare = strcmp((string) $a['document_date'], (string) $b['document_date']);
            if ($dateCompare !== 0) return $dateCompare;
            $numberCompare = ((int) $a['document_number']) <=> ((int) $b['document_number']);
            if ($numberCompare !== 0) return $numberCompare;
            return ($a['direction'] === 'out' ? 0 : 1) <=> ($b['direction'] === 'out' ? 0 : 1);
        });

        $openingQuantity = 0.0;
        $periodMovements = [];
        $totalIn = 0.0;
        $totalOut = 0.0;
        foreach ($movements as $movement) {
            $date = (string) $movement['document_date'];
            if (! empty($validated['from_date']) && $date < $validated['from_date']) {
                $openingQuantity += (float) $movement['quantity_in'] - (float) $movement['quantity_out'];
                continue;
            }
            if (! empty($validated['to_date']) && $date > $validated['to_date']) continue;
            $periodMovements[] = $movement;
            $totalIn += (float) $movement['quantity_in'];
            $totalOut += (float) $movement['quantity_out'];
        }

        $running = $openingQuantity;
        foreach ($periodMovements as &$movement) {
            $running += (float) $movement['quantity_in'] - (float) $movement['quantity_out'];
            $movement['balance'] = number_format($running, 3, '.', '');
        }
        unset($movement);

        return response()->json([
            'data' => [
                'item' => ['id' => $item->id, 'code' => $item->code, 'name' => $item->name, 'unit' => $item->unit],
                'warehouse' => $warehouse ? ['id' => $warehouse->id, 'name' => $warehouse->name] : null,
                'opening_quantity' => number_format($openingQuantity, 3, '.', ''),
                'total_in' => number_format($totalIn, 3, '.', ''),
                'total_out' => number_format($totalOut, 3, '.', ''),
                'closing_quantity' => number_format($running, 3, '.', ''),
                'movements' => $periodMovements,
            ],
        ]);
    }

    public function balances(Request $request, AccountingAccessService $access): JsonResponse
    {
        if (! $access->canAccessInventoryLedger($request)) {
            return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'به حساب موجودی کالا دسترسی ندارید.']], 403);
        }
        $rows = DB::table('inventory_balances')
            ->join('business_items', 'business_items.id', '=', 'inventory_balances.item_id')
            ->join('business_warehouses', 'business_warehouses.id', '=', 'inventory_balances.warehouse_id')
            ->where('inventory_balances.business_id', $request->attributes->get('current_business')->id)
            ->select([
                'inventory_balances.id',
                'inventory_balances.warehouse_id',
                'business_warehouses.name as warehouse_name',
                'inventory_balances.item_id',
                'business_items.code as item_code',
                'business_items.name as item_name',
                'business_items.unit',
                'inventory_balances.quantity',
                'inventory_balances.average_unit_cost',
                DB::raw('ROUND(inventory_balances.quantity * inventory_balances.average_unit_cost, 2) as inventory_value'),
            ])
            ->orderBy('business_warehouses.name')->orderBy('business_items.code')
            ->paginate(50);

        return response()->json(['data' => $rows]);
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

    private function lockedBalance(int $businessId, int $warehouseId, int $itemId): \App\Models\InventoryBalance
    {
        DB::table('inventory_balances')->insertOrIgnore([
            'business_id' => $businessId,
            'warehouse_id' => $warehouseId,
            'item_id' => $itemId,
            'quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return \App\Models\InventoryBalance::query()
            ->where('business_id', $businessId)
            ->where('warehouse_id', $warehouseId)
            ->where('item_id', $itemId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function exportBalances(Request $request, XlsxWorkbook $workbook, AccountingAccessService $access)
    {
        if (! $access->canAccessInventoryLedger($request)) {
            return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'به حساب موجودی کالا دسترسی ندارید.']], 403);
        }
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = DB::table('inventory_balances')
            ->join('business_items', 'business_items.id', '=', 'inventory_balances.item_id')
            ->join('business_warehouses', 'business_warehouses.id', '=', 'inventory_balances.warehouse_id')
            ->where('inventory_balances.business_id', $businessId)
            ->select([
                'business_items.code as item_code', 'business_items.name as item_name',
                'business_warehouses.code as warehouse_code', 'business_warehouses.name as warehouse_name',
                'business_items.unit', 'inventory_balances.quantity', 'inventory_balances.average_unit_cost',
                DB::raw('ROUND(inventory_balances.quantity * inventory_balances.average_unit_cost, 2) as inventory_value'),
            ])->orderBy('business_warehouses.name')->orderBy('business_items.code')->get()
            ->map(fn ($row): array => [
                $row->item_code, $row->item_name, $row->warehouse_code, $row->warehouse_name,
                $row->quantity, $row->unit, $row->average_unit_cost, $row->inventory_value,
            ])->all();
        $binary = $workbook->make('مانده موجودی انبار', [
            'کد کالا', 'نام کالا', 'کد انبار', 'نام انبار', 'مقدار موجود', 'واحد',
            'میانگین بهای واحد (ریال)', 'ارزش موجودی (ریال)',
        ], $rows, [4, 6, 7]);
        $filename = 'inventory-balances-' . now()->format('Ymd-His') . '.xlsx';
        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8' . "''" . rawurlencode($filename),
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

}

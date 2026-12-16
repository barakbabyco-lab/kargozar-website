<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\InventoryAdjustment;
use App\Models\AccountingV2\InventoryBalance;
use App\Models\AccountingV2\Item;
use App\Models\AccountingV2\JournalEntry;
use App\Models\AccountingV2\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InventoryAdjustmentService
{
    public function __construct(
        private readonly SequenceService $sequences,
        private readonly WarehouseBootstrapService $warehouses,
        private readonly AccountBootstrapService $accounts,
    ) {
    }

    public function createDraft(int $businessId, array $input): InventoryAdjustment
    {
        $validated = Validator::make($input, [
            'warehouse_id' => ['nullable', 'integer', 'min:1'],
            'adjustment_date' => ['required', 'date'],
            'kind' => ['required', 'in:opening,increase,decrease'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'integer', 'min:1'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
        ])->validate();
                return DB::transaction(function () use ($businessId, $validated): InventoryAdjustment {
            app(PeriodGuard::class)->assertOpen($businessId, $validated['adjustment_date']);
            $warehouse = $this->warehouses->resolve(
                $businessId,
                isset($validated['warehouse_id']) ? (int) $validated['warehouse_id'] : null,
            );

            $adjustment = InventoryAdjustment::query()->create([
                'business_id' => $businessId,
                'warehouse_id' => $warehouse->id,
                'number' => $this->sequences->next($businessId, 'inventory_adjustment'),
                'adjustment_date' => $validated['adjustment_date'],
                'kind' => $validated['kind'],
                'status' => 'draft',
                'description' => $validated['description'] ?? null,
            ]);

            foreach (array_values($validated['lines']) as $index => $line) {
                $item = Item::query()->where('business_id', $businessId)
                    ->where('is_active', true)->where('tracks_inventory', true)
                    ->find($line['item_id']);

                if (! $item) {
                    throw ValidationException::withMessages([
                        "lines.$index.item_id" => 'فقط کالای انباری فعال در تعدیل موجودی قابل انتخاب است.',
                    ]);
                }

                $quantity = round((float) $line['quantity'], 3);
                $unitCost = $validated['kind'] === 'decrease'
                    ? 0.0
                    : round((float) ($line['unit_cost'] ?? 0), 2);

                if ($validated['kind'] !== 'decrease' && $unitCost <= 0) {
                    throw ValidationException::withMessages([
                        "lines.$index.unit_cost" => 'برای ورود یا موجودی افتتاحیه، بهای واحد باید بیشتر از صفر باشد.',
                    ]);
                }

                $adjustment->lines()->create([
                    'business_id' => $businessId,
                    'item_id' => $item->id,
                    'position' => $index + 1,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => round($quantity * $unitCost, 2),
                ]);
            }

            return $adjustment->load(['warehouse', 'lines.item']);
        }, 3);
    }

    public function issue(int $businessId, int $adjustmentId): InventoryAdjustment
    {
        return DB::transaction(function () use ($businessId, $adjustmentId): InventoryAdjustment {
            $adjustment = InventoryAdjustment::query()->where('business_id', $businessId)
                ->lockForUpdate()->with('lines.item')->findOrFail($adjustmentId);

            if ($adjustment->journal_entry_id) {
                return $adjustment->load('journalEntry.lines.account');
            }
            if ($adjustment->status !== 'draft' || $adjustment->lines->isEmpty()) {
                throw ValidationException::withMessages(['adjustment' => 'فقط تعدیل پیش‌نویس و دارای ردیف قابل قطعی‌سازی است.']);
            }
            app(PeriodGuard::class)->assertOpen($businessId, $adjustment->adjustment_date->toDateString());

            $inventoryTotal = 0.0;
            $lossTotal = 0.0;

            foreach ($adjustment->lines as $line) {
                $balance = $this->lockedBalance($businessId, $adjustment->warehouse_id, $line->item_id);
                $quantity = round((float) $line->quantity, 3);

                if (in_array($adjustment->kind, ['opening', 'increase'], true)) {
                    $unitCost = (float) $line->unit_cost;
                    $totalCost = round($quantity * $unitCost, 2);
                    $newQuantity = round((float) $balance->quantity + $quantity, 3);
                    $newValue = round((float) $balance->total_value + $totalCost, 2);
                    $direction = 'in';
                } else {
                    $available = (float) $balance->quantity;
                    if ($available + 0.0001 < $quantity) {
                        throw ValidationException::withMessages([
                            'lines' => 'موجودی کالا «'.$line->item->name.'» برای کسری ثبت‌شده کافی نیست.',
                        ]);
                    }
                    $unitCost = (float) $balance->average_unit_cost;
                    if ($unitCost <= 0) {
                        throw ValidationException::withMessages(['lines' => 'برای ثبت کسری، بهای تمام‌شده موجودی باید مشخص باشد.']);
                    }
                    $totalCost = round($quantity * $unitCost, 2);
                    $newQuantity = round($available - $quantity, 3);
                    $newValue = round(max(0, (float) $balance->total_value - $totalCost), 2);
                    if ($newQuantity <= 0.0001) {
                        $newQuantity = 0;
                        $newValue = 0;
                    }
                    $direction = 'out';
                    $lossTotal += $totalCost;
                }

                if (in_array($adjustment->kind, ['opening', 'increase'], true)) {
                    $inventoryTotal += $totalCost;
                }

                $balance->forceFill([
                    'quantity' => $newQuantity,
                    'total_value' => $newValue,
                    'average_unit_cost' => $newQuantity > 0 ? round($newValue / $newQuantity, 2) : 0,
                ])->save();

                StockMovement::query()->create([
                    'business_id' => $businessId,
                    'warehouse_id' => $adjustment->warehouse_id,
                    'item_id' => $line->item_id,
                    'movement_date' => $adjustment->adjustment_date,
                    'direction' => $direction,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'source_type' => 'inventory_adjustment',
                    'source_id' => $adjustment->id,
                    'source_line_id' => $line->id,
                    'description' => 'تعدیل موجودی شماره '.$adjustment->number,
                ]);
            }

            $accountMap = $this->accounts->ensure($businessId);
            $journalLines = [];
            if (in_array($adjustment->kind, ['opening', 'increase'], true)) {
                $counterAccount = $adjustment->kind === 'opening' ? $accountMap['3100'] : $accountMap['4300'];
                $journalLines = [
                    ['account_id' => $accountMap['1300']->id, 'debit' => $inventoryTotal, 'credit' => 0, 'description' => 'افزایش موجودی انبار'],
                    ['account_id' => $counterAccount->id, 'debit' => 0, 'credit' => $inventoryTotal, 'description' => $adjustment->kind === 'opening' ? 'مانده افتتاحیه موجودی' : 'سایر درآمد ناشی از افزایش موجودی'],
                ];
            } else {
                $journalLines = [
                    ['account_id' => $accountMap['5300']->id, 'debit' => $lossTotal, 'credit' => 0, 'description' => 'کسری و تعدیلات موجودی'],
                    ['account_id' => $accountMap['1300']->id, 'debit' => 0, 'credit' => $lossTotal, 'description' => 'کاهش موجودی انبار'],
                ];
            }

            $journal = JournalEntry::query()->create([
                'business_id' => $businessId,
                'number' => $this->sequences->next($businessId, 'journal'),
                'entry_date' => $adjustment->adjustment_date,
                'source_type' => 'inventory_adjustment',
                'source_id' => $adjustment->id,
                'status' => 'posted',
                'description' => 'قطعی‌سازی تعدیل موجودی شماره '.$adjustment->number,
                'posted_at' => now(),
            ]);

            foreach ($journalLines as $index => $line) {
                if ((float) $line['debit'] <= 0 && (float) $line['credit'] <= 0) {
                    continue;
                }
                $journal->lines()->create([
                    'business_id' => $businessId,
                    'account_id' => $line['account_id'],
                    'position' => $index + 1,
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'description' => $line['description'],
                ]);
            }

            $adjustment->forceFill([
                'status' => 'issued',
                'journal_entry_id' => $journal->id,
            ])->save();

            return $adjustment->load(['warehouse', 'lines.item', 'journalEntry.lines.account']);
        }, 3);
    }

    private function lockedBalance(int $businessId, int $warehouseId, int $itemId): InventoryBalance
    {
        DB::table('accounting_v2_inventory_balances')->insertOrIgnore([
            'business_id' => $businessId,
            'warehouse_id' => $warehouseId,
            'item_id' => $itemId,
            'quantity' => 0,
            'average_unit_cost' => 0,
            'total_value' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return InventoryBalance::query()->where('business_id', $businessId)
            ->where('warehouse_id', $warehouseId)->where('item_id', $itemId)
            ->lockForUpdate()->firstOrFail();
    }
}

<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\InventoryBalance;
use App\Models\AccountingV2\InventoryTransfer;
use App\Models\AccountingV2\Item;
use App\Models\AccountingV2\StockMovement;
use App\Models\AccountingV2\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InventoryTransferService
{
    public function __construct(private readonly SequenceService $sequences)
    {
    }

    public function createDraft(int $businessId, array $input): InventoryTransfer
    {
        $validated = Validator::make($input, [
            'from_warehouse_id' => ['required', 'integer', 'min:1'],
            'to_warehouse_id' => ['required', 'integer', 'min:1', 'different:from_warehouse_id'],
            'transfer_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'integer', 'min:1'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
        ])->validate();

        return DB::transaction(function () use ($businessId, $validated): InventoryTransfer {
            app(PeriodGuard::class)->assertOpen($businessId, $validated['transfer_date']);

            $from = Warehouse::query()->where('business_id', $businessId)
                ->where('is_active', true)->find($validated['from_warehouse_id']);
            $to = Warehouse::query()->where('business_id', $businessId)
                ->where('is_active', true)->find($validated['to_warehouse_id']);

            if (! $from || ! $to || $from->id === $to->id) {
                throw ValidationException::withMessages([
                    'to_warehouse_id' => 'انبار مبدأ و مقصد باید دو انبار فعال و متفاوت در همین کسب‌وکار باشند.',
                ]);
            }

            $transfer = InventoryTransfer::query()->create([
                'business_id' => $businessId,
                'from_warehouse_id' => $from->id,
                'to_warehouse_id' => $to->id,
                'number' => $this->sequences->next($businessId, 'inventory_transfer'),
                'transfer_date' => $validated['transfer_date'],
                'status' => 'draft',
                'description' => $validated['description'] ?? null,
            ]);

            foreach (array_values($validated['lines']) as $index => $line) {
                $item = Item::query()->where('business_id', $businessId)
                    ->where('is_active', true)->where('tracks_inventory', true)
                    ->find($line['item_id']);

                if (! $item) {
                    throw ValidationException::withMessages([
                        "lines.$index.item_id" => 'فقط کالای انباری فعال قابل انتقال است.',
                    ]);
                }

                $transfer->lines()->create([
                    'business_id' => $businessId,
                    'item_id' => $item->id,
                    'position' => $index + 1,
                    'item_code_snapshot' => (string) $item->code,
                    'item_name_snapshot' => $item->name,
                    'unit_snapshot' => $item->unit,
                    'quantity' => round((float) $line['quantity'], 3),
                    'unit_cost' => 0,
                    'total_cost' => 0,
                ]);
            }

            return $transfer->load(['fromWarehouse', 'toWarehouse', 'lines.item']);
        }, 3);
    }

    public function issue(int $businessId, int $transferId): InventoryTransfer
    {
        return DB::transaction(function () use ($businessId, $transferId): InventoryTransfer {
            $transfer = InventoryTransfer::query()->where('business_id', $businessId)
                ->lockForUpdate()->with('lines.item')->findOrFail($transferId);

            if ($transfer->status === 'issued') {
                return $transfer->load(['fromWarehouse', 'toWarehouse', 'lines.item']);
            }
            if ($transfer->status !== 'draft' || $transfer->lines->isEmpty()) {
                throw ValidationException::withMessages(['transfer' => 'فقط حواله انتقال پیش‌نویس و دارای ردیف قابل قطعی‌سازی است.']);
            }

            app(PeriodGuard::class)->assertOpen($businessId, $transfer->transfer_date->toDateString());

            foreach ($transfer->lines as $line) {
                $source = $this->lockedBalance($businessId, $transfer->from_warehouse_id, $line->item_id);
                $destination = $this->lockedBalance($businessId, $transfer->to_warehouse_id, $line->item_id);
                $quantity = round((float) $line->quantity, 3);
                $available = (float) $source->quantity;

                if ($available + 0.0001 < $quantity) {
                    throw ValidationException::withMessages([
                        'lines' => 'موجودی کالا «'.$line->item_name_snapshot.'» در انبار مبدأ کافی نیست.',
                    ]);
                }

                $unitCost = (float) $source->average_unit_cost;
                if ($unitCost <= 0) {
                    throw ValidationException::withMessages([
                        'lines' => 'بهای تمام‌شده کالا «'.$line->item_name_snapshot.'» در انبار مبدأ مشخص نیست.',
                    ]);
                }
                $totalCost = round($quantity * $unitCost, 2);

                $sourceQuantity = round($available - $quantity, 3);
                $sourceValue = max(0, round((float) $source->total_value - $totalCost, 2));
                $source->forceFill([
                    'quantity' => $sourceQuantity,
                    'total_value' => $sourceQuantity <= 0 ? 0 : $sourceValue,
                    'average_unit_cost' => $sourceQuantity <= 0 ? 0 : round($sourceValue / $sourceQuantity, 2),
                ])->save();

                $destinationQuantity = round((float) $destination->quantity + $quantity, 3);
                $destinationValue = round((float) $destination->total_value + $totalCost, 2);
                $destination->forceFill([
                    'quantity' => $destinationQuantity,
                    'total_value' => $destinationValue,
                    'average_unit_cost' => round($destinationValue / $destinationQuantity, 2),
                ])->save();

                $line->forceFill(['unit_cost' => $unitCost, 'total_cost' => $totalCost])->save();

                $this->movement($businessId, $transfer, $line, $transfer->from_warehouse_id, 'out', $unitCost, $totalCost, 'انتقال به '.$transfer->toWarehouse->name, null, 'warehouse_transfer_out');
                $this->movement($businessId, $transfer, $line, $transfer->to_warehouse_id, 'in', $unitCost, $totalCost, 'انتقال از '.$transfer->fromWarehouse->name, null, 'warehouse_transfer_in');
            }

            $transfer->forceFill(['status' => 'issued', 'issued_at' => now()])->save();

            return $transfer->load(['fromWarehouse', 'toWarehouse', 'lines.item']);
        }, 3);
    }

    public function reverse(int $businessId, int $transferId, string $reversalDate): InventoryTransfer
    {
        return DB::transaction(function () use ($businessId, $transferId, $reversalDate): InventoryTransfer {
            $transfer = InventoryTransfer::query()->where('business_id', $businessId)
                ->lockForUpdate()->with('lines.item')->findOrFail($transferId);

            if ($transfer->status === 'reversed') {
                return $transfer->load(['fromWarehouse', 'toWarehouse', 'lines.item']);
            }
            if ($transfer->status !== 'issued') {
                throw ValidationException::withMessages(['transfer' => 'فقط انتقال قطعی‌شده قابل برگشت است.']);
            }

            app(PeriodGuard::class)->assertOpen($businessId, $reversalDate);

            foreach ($transfer->lines as $line) {
                $source = $this->lockedBalance($businessId, $transfer->from_warehouse_id, $line->item_id);
                $destination = $this->lockedBalance($businessId, $transfer->to_warehouse_id, $line->item_id);
                $quantity = round((float) $line->quantity, 3);
                $available = (float) $destination->quantity;

                if ($available + 0.0001 < $quantity) {
                    throw ValidationException::withMessages([
                        'transfer' => 'موجودی کالا «'.$line->item_name_snapshot.'» در انبار مقصد برای برگشت کافی نیست.',
                    ]);
                }

                $unitCost = (float) $destination->average_unit_cost;
                if ($unitCost <= 0) {
                    throw ValidationException::withMessages(['transfer' => 'بهای تمام‌شده موجودی مقصد برای برگشت انتقال مشخص نیست.']);
                }
                $totalCost = round($quantity * $unitCost, 2);
                $destinationQuantity = round($available - $quantity, 3);
                $destinationValue = max(0, round((float) $destination->total_value - $totalCost, 2));
                $destination->forceFill([
                    'quantity' => $destinationQuantity,
                    'total_value' => $destinationQuantity <= 0 ? 0 : $destinationValue,
                    'average_unit_cost' => $destinationQuantity <= 0 ? 0 : round($destinationValue / $destinationQuantity, 2),
                ])->save();

                $sourceQuantity = round((float) $source->quantity + $quantity, 3);
                $sourceValue = round((float) $source->total_value + $totalCost, 2);
                $source->forceFill([
                    'quantity' => $sourceQuantity,
                    'total_value' => $sourceValue,
                    'average_unit_cost' => round($sourceValue / $sourceQuantity, 2),
                ])->save();

                $this->movement($businessId, $transfer, $line, $transfer->to_warehouse_id, 'out', $unitCost, $totalCost, 'برگشت انتقال به '.$transfer->fromWarehouse->name, $reversalDate, 'warehouse_transfer_reversal_out');
                $this->movement($businessId, $transfer, $line, $transfer->from_warehouse_id, 'in', $unitCost, $totalCost, 'برگشت انتقال از '.$transfer->toWarehouse->name, $reversalDate, 'warehouse_transfer_reversal_in');
            }

            $transfer->forceFill(['status' => 'reversed', 'reversed_at' => now()])->save();

            return $transfer->load(['fromWarehouse', 'toWarehouse', 'lines.item']);
        }, 3);
    }

    private function lockedBalance(int $businessId, int $warehouseId, int $itemId): InventoryBalance
    {
        $balance = InventoryBalance::query()->where('business_id', $businessId)
            ->where('warehouse_id', $warehouseId)->where('item_id', $itemId)
            ->lockForUpdate()->first();

        if ($balance) {
            return $balance;
        }

        return InventoryBalance::query()->create([
            'business_id' => $businessId,
            'warehouse_id' => $warehouseId,
            'item_id' => $itemId,
            'quantity' => 0,
            'average_unit_cost' => 0,
            'total_value' => 0,
        ]);
    }

    private function movement(
        int $businessId,
        InventoryTransfer $transfer,
        $line,
        int $warehouseId,
        string $direction,
        float $unitCost,
        float $totalCost,
        string $description,
        ?string $date = null,
        string $sourceType = 'warehouse_transfer',
    ): void {
        StockMovement::query()->create([
            'business_id' => $businessId,
            'warehouse_id' => $warehouseId,
            'item_id' => $line->item_id,
            'movement_date' => $date ?? $transfer->transfer_date,
            'direction' => $direction,
            'quantity' => $line->quantity,
            'unit_cost' => $unitCost,
            'total_cost' => $totalCost,
            'source_type' => $sourceType,
            'source_id' => $transfer->id,
            'source_line_id' => $line->id,
            'description' => $description,
        ]);
    }
}

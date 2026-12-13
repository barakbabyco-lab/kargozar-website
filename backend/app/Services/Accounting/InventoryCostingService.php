<?php

namespace App\\Services\\Accounting;

use App\\Models\\InventoryBalance;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\ValidationException;

class InventoryCostingService
{
    public function receive(int $businessId, int $warehouseId, int $itemId, string|int|float $quantity, string|int|float $unitCost): void
    {
        $balance = $this->lockedBalance($businessId, $warehouseId, $itemId);
        $oldQty = (float) $balance->quantity;
        $incomingQty = (float) $quantity;
        $newQty = $oldQty + $incomingQty;
        $oldValue = $oldQty * (float) $balance->average_unit_cost;
        $incomingValue = $incomingQty * (float) $unitCost;
        $average = $newQty > 0 ? round(($oldValue + $incomingValue) / $newQty, 2) : 0;

        $balance->update(['quantity' => round($newQty, 3), 'average_unit_cost' => $average]);
    }

    public function issue(int $businessId, int $warehouseId, int $itemId, string|int|float $quantity): array
    {
        $balance = $this->lockedBalance($businessId, $warehouseId, $itemId);
        $requested = (float) $quantity;
        $available = (float) $balance->quantity;
        if ($requested <= 0 || $available + 0.0000001 < $requested) {
            throw ValidationException::withMessages([
                'stock' => "موجودی کالا با شناسه {$itemId} برای خروج کافی نیست.",
            ]);
        }

        $unitCost = round((float) $balance->average_unit_cost, 2);
        $totalCost = round($requested * $unitCost, 2);
        $remaining = round($available - $requested, 3);
        $balance->update([
            'quantity' => $remaining,
            'average_unit_cost' => $remaining > 0 ? $unitCost : 0,
        ]);

        return ['unit_cost' => $unitCost, 'total_cost' => $totalCost];
    }

    public function transfer(int $businessId, int $sourceWarehouseId, int $destinationWarehouseId, int $itemId, string|int|float $quantity): array
    {
        $ids = [$sourceWarehouseId, $destinationWarehouseId];
        sort($ids);
        $balances = [];
        foreach ($ids as $warehouseId) {
            $balances[$warehouseId] = $this->lockedBalance($businessId, $warehouseId, $itemId);
        }

        $source = $balances[$sourceWarehouseId];
        $destination = $balances[$destinationWarehouseId];
        $requested = (float) $quantity;
        $available = (float) $source->quantity;
        if ($requested <= 0 || $available + 0.0000001 < $requested) {
            throw ValidationException::withMessages([
                'stock' => "موجودی کالا با شناسه {$itemId} در انبار مبدأ کافی نیست.",
            ]);
        }

        $unitCost = round((float) $source->average_unit_cost, 2);
        $sourceRemaining = round($available - $requested, 3);
        $destinationQty = (float) $destination->quantity;
        $destinationNewQty = $destinationQty + $requested;
        $destinationAverage = $destinationNewQty > 0
            ? round((($destinationQty * (float) $destination->average_unit_cost) + ($requested * $unitCost)) / $destinationNewQty, 2)
            : 0;

        $source->update([
            'quantity' => $sourceRemaining,
            'average_unit_cost' => $sourceRemaining > 0 ? $unitCost : 0,
        ]);
        $destination->update([
            'quantity' => round($destinationNewQty, 3),
            'average_unit_cost' => $destinationAverage,
        ]);

        return ['unit_cost' => $unitCost, 'total_cost' => round($requested * $unitCost, 2)];
    }

    private function lockedBalance(int $businessId, int $warehouseId, int $itemId): InventoryBalance
    {
        DB::table('inventory_balances')->insertOrIgnore([
            'business_id' => $businessId,
            'warehouse_id' => $warehouseId,
            'item_id' => $itemId,
            'quantity' => 0,
            'average_unit_cost' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return InventoryBalance::query()
            ->where('business_id', $businessId)
            ->where('warehouse_id', $warehouseId)
            ->where('item_id', $itemId)
            ->lockForUpdate()
            ->firstOrFail();
    }
}

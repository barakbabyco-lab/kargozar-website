<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\InventoryBalance;
use App\Models\AccountingV2\PurchaseInvoice;
use App\Models\AccountingV2\SalesInvoice;
use App\Models\AccountingV2\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryPostingService
{
    public function receivePurchase(PurchaseInvoice $invoice): void
    {
        foreach ($invoice->lines as $line) {
            if (! $line->item || ! $line->item->tracks_inventory) {
                continue;
            }

            $balance = $this->lockedBalance($invoice->business_id, $invoice->warehouse_id, $line->item_id);
            $quantity = round((float) $line->quantity, 3);
            $totalCost = round($quantity * (float) $line->unit_price - (float) $line->discount_amount, 2);
            $unitCost = $quantity > 0 ? round($totalCost / $quantity, 2) : 0.0;

            $oldQuantity = (float) $balance->quantity;
            $newQuantity = round($oldQuantity + $quantity, 3);
            $newValue = round((float) $balance->total_value + $totalCost, 2);

            $balance->forceFill([
                'quantity' => $newQuantity,
                'total_value' => $newValue,
                'average_unit_cost' => $newQuantity > 0 ? round($newValue / $newQuantity, 2) : 0,
            ])->save();

            StockMovement::query()->create([
                'business_id' => $invoice->business_id,
                'warehouse_id' => $invoice->warehouse_id,
                'item_id' => $line->item_id,
                'movement_date' => $invoice->invoice_date,
                'direction' => 'in',
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'source_type' => 'purchase_invoice',
                'source_id' => $invoice->id,
                'source_line_id' => $line->id,
                'description' => 'ورود از فاکتور خرید شماره '.$invoice->number,
            ]);
        }
    }

    public function issueSales(SalesInvoice $invoice): float
    {
        $costOfGoodsSold = 0.0;

        foreach ($invoice->lines as $line) {
            if (! $line->item || ! $line->item->tracks_inventory) {
                continue;
            }

            $balance = $this->lockedBalance($invoice->business_id, $invoice->warehouse_id, $line->item_id);
            $quantity = round((float) $line->quantity, 3);
            $available = (float) $balance->quantity;

            if ($available + 0.0001 < $quantity) {
                throw ValidationException::withMessages([
                    'lines' => 'موجودی کالا «'.$line->item_name_snapshot.'» در انبار انتخاب‌شده کافی نیست. موجودی: '.$available.'، درخواست: '.$quantity,
                ]);
            }

            $unitCost = (float) $balance->average_unit_cost;
            $totalCost = round($quantity * $unitCost, 2);
            $newQuantity = round($available - $quantity, 3);
            $newValue = round(max(0, (float) $balance->total_value - $totalCost), 2);

            if ($newQuantity <= 0.0001) {
                $newQuantity = 0;
                $newValue = 0;
            }

            $balance->forceFill([
                'quantity' => $newQuantity,
                'total_value' => $newValue,
                'average_unit_cost' => $newQuantity > 0 ? round($newValue / $newQuantity, 2) : 0,
            ])->save();

            StockMovement::query()->create([
                'business_id' => $invoice->business_id,
                'warehouse_id' => $invoice->warehouse_id,
                'item_id' => $line->item_id,
                'movement_date' => $invoice->invoice_date,
                'direction' => 'out',
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'source_type' => 'sales_invoice',
                'source_id' => $invoice->id,
                'source_line_id' => $line->id,
                'description' => 'خروج از فاکتور فروش شماره '.$invoice->number,
            ]);

            $costOfGoodsSold += $totalCost;
        }

        return round($costOfGoodsSold, 2);
    }

    public function reverseSales(SalesInvoice $invoice): void
    {
        $movements = StockMovement::query()->where('business_id', $invoice->business_id)
            ->where('source_type', 'sales_invoice')->where('source_id', $invoice->id)
            ->orderBy('id')->get();

        foreach ($movements as $movement) {
            $balance = $this->lockedBalance($invoice->business_id, $movement->warehouse_id, $movement->item_id);
            $quantity = (float) $movement->quantity;
            $newQuantity = round((float) $balance->quantity + $quantity, 3);
            $newValue = round((float) $balance->total_value + (float) $movement->total_cost, 2);

            $balance->forceFill([
                'quantity' => $newQuantity,
                'total_value' => $newValue,
                'average_unit_cost' => $newQuantity > 0 ? round($newValue / $newQuantity, 2) : 0,
            ])->save();

            StockMovement::query()->create([
                'business_id' => $invoice->business_id,
                'warehouse_id' => $movement->warehouse_id,
                'item_id' => $movement->item_id,
                'movement_date' => now()->toDateString(),
                'direction' => 'in',
                'quantity' => $quantity,
                'unit_cost' => $movement->unit_cost,
                'total_cost' => $movement->total_cost,
                'source_type' => 'sales_invoice_reversal',
                'source_id' => $invoice->id,
                'source_line_id' => $movement->source_line_id,
                'description' => 'برگشت خروج فاکتور فروش شماره '.$invoice->number,
            ]);
        }
    }

    public function reversePurchase(PurchaseInvoice $invoice): void
    {
        $movements = StockMovement::query()->where('business_id', $invoice->business_id)
            ->where('source_type', 'purchase_invoice')->where('source_id', $invoice->id)
            ->orderBy('id')->get();

        foreach ($movements as $movement) {
            $laterMovementExists = StockMovement::query()
                ->where('business_id', $invoice->business_id)
                ->where('warehouse_id', $movement->warehouse_id)
                ->where('item_id', $movement->item_id)
                ->where('id', '>', $movement->id)
                ->where(function ($query) use ($invoice): void {
                    $query->where('source_type', '!=', 'purchase_invoice')
                        ->orWhere('source_id', '!=', $invoice->id);
                })
                ->exists();

            if ($laterMovementExists) {
                throw ValidationException::withMessages([
                    'invoice' => 'این خرید پس از ثبت گردش‌های بعدی انبار قابل برگشت نیست. ابتدا اسناد بعدی مرتبط با کالا را اصلاح یا برگشت کنید.',
                ]);
            }

            $balance = $this->lockedBalance($invoice->business_id, $movement->warehouse_id, $movement->item_id);
            $quantity = (float) $movement->quantity;
            $available = (float) $balance->quantity;

            if ($available + 0.0001 < $quantity) {
                throw ValidationException::withMessages([
                    'invoice' => 'موجودی فعلی برای برگشت کامل این فاکتور خرید کافی نیست.',
                ]);
            }

            $newQuantity = round($available - $quantity, 3);
            $newValue = round(max(0, (float) $balance->total_value - (float) $movement->total_cost), 2);
            if ($newQuantity <= 0.0001) {
                $newQuantity = 0;
                $newValue = 0;
            }

            $balance->forceFill([
                'quantity' => $newQuantity,
                'total_value' => $newValue,
                'average_unit_cost' => $newQuantity > 0 ? round($newValue / $newQuantity, 2) : 0,
            ])->save();

            StockMovement::query()->create([
                'business_id' => $invoice->business_id,
                'warehouse_id' => $movement->warehouse_id,
                'item_id' => $movement->item_id,
                'movement_date' => now()->toDateString(),
                'direction' => 'out',
                'quantity' => $quantity,
                'unit_cost' => $movement->unit_cost,
                'total_cost' => $movement->total_cost,
                'source_type' => 'purchase_invoice_reversal',
                'source_id' => $invoice->id,
                'source_line_id' => $movement->source_line_id,
                'description' => 'برگشت ورود فاکتور خرید شماره '.$invoice->number,
            ]);
        }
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

        return InventoryBalance::query()
            ->where('business_id', $businessId)
            ->where('warehouse_id', $warehouseId)
            ->where('item_id', $itemId)
            ->lockForUpdate()->firstOrFail();
    }
}

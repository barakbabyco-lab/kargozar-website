<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarehouseBootstrapService
{
    public function __construct(private readonly SequenceService $sequences)
    {
    }

    public function defaultWarehouse(int $businessId): Warehouse
    {
        return DB::transaction(function () use ($businessId): Warehouse {
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();

            $warehouse = Warehouse::query()->where('business_id', $businessId)
                ->where('is_default', true)->where('is_active', true)
                ->orderBy('id')->first();

            if ($warehouse) {
                return $warehouse;
            }

            return Warehouse::query()->create([
                'business_id' => $businessId,
                'code' => $this->sequences->next($businessId, 'warehouse'),
                'name' => 'انبار اصلی',
                'is_default' => true,
                'is_active' => true,
            ]);
        }, 3);
    }

    public function resolve(int $businessId, ?int $warehouseId = null): Warehouse
    {
        if (! $warehouseId) {
            return $this->defaultWarehouse($businessId);
        }

        $warehouse = Warehouse::query()->where('business_id', $businessId)
            ->where('is_active', true)->find($warehouseId);

        if (! $warehouse) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'انبار انتخاب‌شده در این فضای کسب‌وکار فعال نیست.',
            ]);
        }

        return $warehouse;
    }
}

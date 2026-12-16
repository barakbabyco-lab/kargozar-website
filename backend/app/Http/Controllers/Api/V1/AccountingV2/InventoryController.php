<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\InventoryBalance;
use App\Models\AccountingV2\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function balances(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $balances = InventoryBalance::query()->where('business_id', $businessId)
            ->with(['item:id,code,name,unit', 'warehouse:id,code,name'])
            ->whereHas('item', fn ($query) => $query->where('tracks_inventory', true))
            ->orderBy('warehouse_id')->orderBy('item_id')->paginate(50);

        return response()->json(['data' => $balances]);
    }

    public function movements(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $movements = StockMovement::query()->where('business_id', $businessId)
            ->with(['item:id,code,name,unit', 'warehouse:id,code,name'])
            ->orderByDesc('movement_date')->orderByDesc('id')->paginate(50);

        return response()->json(['data' => $movements]);
    }
}

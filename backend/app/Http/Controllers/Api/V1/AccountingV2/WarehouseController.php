<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\Warehouse;
use App\Services\AccountingV2\SequenceService;
use App\Services\AccountingV2\WarehouseBootstrapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WarehouseController extends Controller
{
    public function index(Request $request, WarehouseBootstrapService $bootstrap): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $bootstrap->defaultWarehouse($businessId);

        return response()->json([
            'data' => Warehouse::query()->where('business_id', $businessId)
                ->where('is_active', true)->orderByDesc('is_default')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request, SequenceService $sequences): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $membership = $request->attributes->get('business_membership');
        if (! $membership || ! in_array($membership->role, ['owner', 'admin'], true)) {
            return response()->json(['error' => ['code' => 'WAREHOUSE_EDIT_FORBIDDEN', 'message' => 'فقط مالک یا مدیر می‌تواند انبارها را مدیریت کند.']], 403);
        }

        $validated = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:191'],
            'is_default' => ['sometimes', 'boolean'],
        ])->validate();

        $warehouse = DB::transaction(function () use ($businessId, $validated, $sequences): Warehouse {
            if ($validated['is_default'] ?? false) {
                Warehouse::query()->where('business_id', $businessId)->update(['is_default' => false]);
            }

            return Warehouse::query()->create([
                'business_id' => $businessId,
                'code' => $sequences->next($businessId, 'warehouse'),
                'name' => $validated['name'],
                'is_default' => $validated['is_default'] ?? false,
                'is_active' => true,
            ]);
        }, 3);

        return response()->json(['data' => $warehouse], 201);
    }
}

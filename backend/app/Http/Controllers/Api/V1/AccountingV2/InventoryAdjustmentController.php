<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\InventoryAdjustment;
use App\Services\AccountingV2\InventoryAdjustmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryAdjustmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = InventoryAdjustment::query()->where('business_id', $businessId)
            ->with(['warehouse:id,name', 'lines.item:id,code,name,unit'])
            ->orderByDesc('adjustment_date')->orderByDesc('number')->paginate(30);

        return response()->json(['data' => $rows]);
    }

    public function show(Request $request, int $adjustment): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = InventoryAdjustment::query()->where('business_id', $businessId)
            ->with(['warehouse', 'lines.item', 'journalEntry.lines.account'])
            ->findOrFail($adjustment);

        return response()->json(['data' => $record]);
    }

    public function store(Request $request, InventoryAdjustmentService $adjustments): JsonResponse
    {
        $membership = $request->attributes->get('business_membership');
        if (! $membership || ! in_array($membership->role, ['owner', 'admin', 'accountant', 'inventory'], true)) {
            return response()->json(['error' => ['code' => 'INVENTORY_POST_FORBIDDEN', 'message' => 'مجوز ثبت تعدیل موجودی را ندارید.']], 403);
        }
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $adjustments->createDraft($businessId, $request->all());

        return response()->json(['data' => $record], 201);
    }

    public function reverse(Request $request, int $adjustment, InventoryAdjustmentService $adjustments): JsonResponse
    {
        $validated = $request->validate(['reversal_date' => ['nullable', 'date']]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $adjustments->reverse($businessId, $adjustment, $validated['reversal_date'] ?? now()->toDateString());

        return response()->json(['data' => $record]);
    }

    public function issue(Request $request, int $adjustment, InventoryAdjustmentService $adjustments): JsonResponse
    {
        $membership = $request->attributes->get('business_membership');
        if (! $membership || ! in_array($membership->role, ['owner', 'admin', 'accountant', 'inventory'], true)) {
            return response()->json(['error' => ['code' => 'INVENTORY_POST_FORBIDDEN', 'message' => 'مجوز قطعی‌سازی تعدیل موجودی را ندارید.']], 403);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $adjustments->issue($businessId, $adjustment);

        return response()->json(['data' => $record], 200);
    }
}

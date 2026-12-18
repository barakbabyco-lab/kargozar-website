<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\InventoryTransfer;
use App\Services\AccountingV2\InventoryTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryTransferController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = InventoryTransfer::query()->where('business_id', $businessId)
            ->with(['fromWarehouse:id,name', 'toWarehouse:id,name', 'lines'])
            ->orderByDesc('transfer_date')->orderByDesc('number')->paginate(30);

        return response()->json(['data' => $rows]);
    }

    public function show(Request $request, int $transfer): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = InventoryTransfer::query()->where('business_id', $businessId)
            ->with(['fromWarehouse', 'toWarehouse', 'lines.item'])
            ->findOrFail($transfer);

        return response()->json(['data' => $record]);
    }

    public function store(Request $request, InventoryTransferService $transfers): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $transfers->createDraft($businessId, $request->all());

        return response()->json(['data' => $record], 201);
    }

    public function destroy(Request $request, int $transfer): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;

        DB::transaction(function () use ($businessId, $transfer): void {
            $record = InventoryTransfer::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($transfer);
            if ($record->status !== 'draft') {
                throw ValidationException::withMessages(['transfer' => 'فقط پیش‌نویس انتقال قابل حذف است.']);
            }
            $record->delete();
        }, 3);

        return response()->json(['data' => ['deleted' => true]]);
    }

    public function issue(Request $request, int $transfer, InventoryTransferService $transfers): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $transfers->issue($businessId, $transfer);

        return response()->json(['data' => $record]);
    }

    public function reverse(Request $request, int $transfer, InventoryTransferService $transfers): JsonResponse
    {
        $validated = $request->validate(['reversal_date' => ['nullable', 'date']]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $transfers->reverse($businessId, $transfer, $validated['reversal_date'] ?? now()->toDateString());

        return response()->json(['data' => $record]);
    }
}

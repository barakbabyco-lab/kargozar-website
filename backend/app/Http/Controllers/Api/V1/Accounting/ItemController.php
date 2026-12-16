<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessItem;
use App\Models\PurchaseInvoiceLine;
use App\Models\SalesInvoiceLine;
use App\Services\Accounting\BusinessSequenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['q' => ['sometimes', 'string', 'max:191'], 'type' => ['sometimes', 'in:goods,service'], 'is_active' => ['sometimes', 'boolean']]);
        $query = BusinessItem::query()
            ->where('business_id', $request->attributes->get('current_business')->id);

        $term = trim((string) ($filters['q'] ?? ''));
        if ($term !== '') {
            $query->where(function ($builder) use ($term): void {
                $builder->where('code', 'like', $term.'%')
                    ->orWhere('name', 'like', '%'.$term.'%')
                    ->orWhere('unit', 'like', '%'.$term.'%')
                    ->orWhere('description', 'like', '%'.$term.'%');
            });
        }

        $type = $filters['type'] ?? null;
        if ($type !== null) {
            $query->where('type', $type);
        }
        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active']);
        }

        $items = $query->orderBy('code')->paginate(25)->withQueryString();

        return response()->json(['data' => $items]);
    }

    public function store(Request $request, BusinessSequenceService $sequences): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:191'],
            'type' => ['sometimes', 'in:goods,service'],
            'unit' => ['sometimes', 'string', 'max:32'],
            'sale_price' => ['sometimes', 'numeric', 'min:0', 'max:999999999999999999'],
            'purchase_price' => ['sometimes', 'numeric', 'min:0', 'max:999999999999999999'],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات کالا یا خدمت معتبر نیست.', 'details' => $validator->errors()]], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $item = DB::transaction(function () use ($businessId, $validator, $sequences): BusinessItem {
            return BusinessItem::create([
                ...$validator->validated(),
                'business_id' => $businessId,
                'code' => $sequences->next($businessId, 'item'),
            ]);
        });

        return response()->json(['data' => $item], 201);
    }

    public function show(Request $request, int $item): JsonResponse
    {
        return response()->json(['data' => $this->findForBusiness($request, $item)]);
    }

    public function update(Request $request, int $item): JsonResponse
    {
        $record = $this->findForBusiness($request, $item);
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:191'],
            'type' => ['sometimes', 'in:goods,service'],
            'unit' => ['sometimes', 'string', 'max:32'],
            'sale_price' => ['sometimes', 'numeric', 'min:0', 'max:999999999999999999'],
            'purchase_price' => ['sometimes', 'numeric', 'min:0', 'max:999999999999999999'],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات کالا یا خدمت معتبر نیست.', 'details' => $validator->errors()]], 422);
        }
        $record->update($validator->validated());

        return response()->json(['data' => $record->refresh()]);
    }

    public function destroy(Request $request, int $item): JsonResponse
    {
        $record = $this->findForBusiness($request, $item);
        $inUse = SalesInvoiceLine::where('item_id', $record->id)->exists()
            || PurchaseInvoiceLine::where('item_id', $record->id)->exists();

        if ($inUse) {
            return response()->json([
                'error' => ['code' => 'ITEM_IN_USE', 'message' => 'این کالا یا خدمت در فاکتورهای ثبت‌شده استفاده شده و قابل حذف نیست.'],
            ], 409);
        }

        $record->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    private function findForBusiness(Request $request, int $id): BusinessItem
    {
        return BusinessItem::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->findOrFail($id);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\Item;
use App\Models\AccountingV2\Party;
use App\Services\AccountingV2\SequenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MasterDataController extends Controller
{
    public function parties(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = Party::query()->where('business_id', $businessId)
            ->orderBy('code')->paginate(50);

        return response()->json(['data' => $rows]);
    }

    public function storeParty(Request $request, SequenceService $sequences): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:191'],
            'kind' => ['required', 'in:customer,supplier,both,other'],
            'national_id' => ['nullable', 'string', 'max:20'],
            'mobile' => ['nullable', 'string', 'max:16'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:191'],
            'address' => ['nullable', 'string', 'max:5000'],
            'opening_debit' => ['nullable', 'numeric', 'min:0'],
            'opening_credit' => ['nullable', 'numeric', 'min:0'],
        ])->validate();

        $businessId = (int) $request->attributes->get('current_business')->id;
        $party = DB::transaction(function () use ($businessId, $validated, $sequences): Party {
            return Party::query()->create([
                ...$validated,
                'business_id' => $businessId,
                'code' => $sequences->next($businessId, 'party'),
                'is_active' => true,
            ]);
        }, 3);

        return response()->json(['data' => $party], 201);
    }

    public function items(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = Item::query()->where('business_id', $businessId)
            ->orderBy('code')->paginate(50);

        return response()->json(['data' => $rows]);
    }

    public function storeItem(Request $request, SequenceService $sequences): JsonResponse
    {
        foreach (['sku', 'barcode'] as $identifier) {
            $value = $request->input($identifier);
            if (is_string($value) && trim($value) === '') {
                $request->merge([$identifier => null]);
            }
        }
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validated = Validator::make($request->all(), [
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('accounting_v2_items', 'sku')->where('business_id', $businessId)],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('accounting_v2_items', 'barcode')->where('business_id', $businessId)],
            'name' => ['required', 'string', 'min:2', 'max:191'],
            'kind' => ['required', 'in:goods,service'],
            'unit' => ['required', 'string', 'max:32'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'between:0,100'],
            'tracks_inventory' => ['sometimes', 'boolean'],
        ])->validate();

        $item = DB::transaction(function () use ($businessId, $validated, $sequences): Item {
            return Item::query()->create([
                ...$validated,
                'business_id' => $businessId,
                'code' => $sequences->next($businessId, 'item'),
                'sale_price' => $validated['sale_price'] ?? 0,
                'purchase_price' => $validated['purchase_price'] ?? 0,
                'tax_rate' => $validated['tax_rate'] ?? 0,
                'tracks_inventory' => $validated['tracks_inventory'] ?? ($validated['kind'] === 'goods'),
                'is_active' => true,
            ]);
        }, 3);

        return response()->json(['data' => $item], 201);
    }
}

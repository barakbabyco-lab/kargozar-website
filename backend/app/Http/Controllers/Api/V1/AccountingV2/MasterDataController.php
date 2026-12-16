<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\Item;
use App\Models\AccountingV2\Party;
use App\Services\AccountingV2\SequenceService;
use App\Services\AccountingV2\AccessService;
use App\Services\AccountingV2\PartyOpeningBalanceService;
use App\Services\AccountingV2\AccessService;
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

    public function storeParty(Request $request, SequenceService $sequences, PartyOpeningBalanceService $openingBalances): JsonResponse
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
        $party = DB::transaction(function () use ($businessId, $validated, $sequences, $openingBalances): Party {
            $party = Party::query()->create([
                ...$validated,
                'business_id' => $businessId,
                'code' => $sequences->next($businessId, 'party'),
                'is_active' => true,
            ]);
            $openingBalances->post($businessId, $party);

            return $party;
        }, 3);

        return response()->json(['data' => $party], 201);
    }

    public function updateParty(Request $request, int $party): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = Party::query()->where('business_id', $businessId)->findOrFail($party);
        $validated = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:191'],
            'kind' => ['sometimes', 'required', 'in:customer,supplier,both,other'],
            'national_id' => ['sometimes', 'nullable', 'string', 'max:20'],
            'mobile' => ['sometimes', 'nullable', 'string', 'max:16'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'email' => ['sometimes', 'nullable', 'email', 'max:191'],
            'address' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'opening_debit' => ['sometimes', 'numeric', 'min:0'],
            'opening_credit' => ['sometimes', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();

        $record->fill($validated)->save();

        return response()->json(['data' => $record->refresh()]);
    }

    public function updateParty(Request $request, int $party): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = Party::query()->where('business_id', $businessId)->findOrFail($party);
        $validated = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:191'],
            'kind' => ['sometimes', 'required', 'in:customer,supplier,both,other'],
            'national_id' => ['sometimes', 'nullable', 'string', 'max:20'],
            'mobile' => ['sometimes', 'nullable', 'string', 'max:16'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'email' => ['sometimes', 'nullable', 'email', 'max:191'],
            'address' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'opening_debit' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'opening_credit' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ])->validate();

        $record->fill($validated)->save();

        return response()->json(['data' => $record->refresh()]);
    }

    public function items(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = Item::query()->where('business_id', $businessId)
            ->orderBy('code')->paginate(50);

        return response()->json(['data' => $rows]);
    }

    public function updateItem(Request $request, int $item): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = Item::query()->where('business_id', $businessId)->findOrFail($item);

        foreach (['sku', 'barcode'] as $identifier) {
            $value = $request->input($identifier);
            if (is_string($value) && trim($value) === '') {
                $request->merge([$identifier => null]);
            }
        }

        $validated = Validator::make($request->all(), [
            'sku' => ['sometimes', 'nullable', 'string', 'max:64', Rule::unique('accounting_v2_items', 'sku')->where('business_id', $businessId)->ignore($record->id)],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:64', Rule::unique('accounting_v2_items', 'barcode')->where('business_id', $businessId)->ignore($record->id)],
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:191'],
            'kind' => ['sometimes', 'required', 'in:goods,service'],
            'unit' => ['sometimes', 'required', 'string', 'max:32'],
            'sale_price' => ['sometimes', 'numeric', 'min:0'],
            'purchase_price' => ['sometimes', 'numeric', 'min:0'],
            'tax_rate' => ['sometimes', 'numeric', 'between:0,100'],
            'tracks_inventory' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();

        $priceFields = ['sale_price', 'purchase_price', 'tax_rate'];
        $priceChanged = collect($priceFields)->contains(
            fn (string $field): bool => array_key_exists($field, $validated)
                && abs((float) $validated[$field] - (float) $record->{$field}) > 0.0001
        );

        if ($priceChanged && ! app(AccessService::class)->canOverrideItemPricing($request)) {
            return response()->json([
                'error' => [
                    'code' => 'PRICE_OVERRIDE_FORBIDDEN',
                    'message' => 'فقط مالک، مدیر یا کاربر دارای مجوز می‌تواند قیمت/مالیات کالا را تغییر دهد.',
                ],
            ], 403);
        }

        $record->fill($validated)->save();

        return response()->json(['data' => $record->refresh()]);
    }

    public function updateItem(Request $request, int $item): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = Item::query()->where('business_id', $businessId)->findOrFail($item);
        $validated = Validator::make($request->all(), [
            'sku' => ['sometimes', 'nullable', 'string', 'max:64', Rule::unique('accounting_v2_items', 'sku')->where('business_id', $businessId)->ignore($record->id)],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:64', Rule::unique('accounting_v2_items', 'barcode')->where('business_id', $businessId)->ignore($record->id)],
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:191'],
            'kind' => ['sometimes', 'required', 'in:goods,service'],
            'unit' => ['sometimes', 'required', 'string', 'max:32'],
            'sale_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'purchase_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'tax_rate' => ['sometimes', 'nullable', 'numeric', 'between:0,100'],
            'tracks_inventory' => ['sometimes', 'boolean'],
        ])->validate();

        $pricingFields = ['sale_price', 'purchase_price', 'tax_rate'];
        $pricingChanged = collect($pricingFields)->contains(
            fn (string $field): bool => array_key_exists($field, $validated)
                && abs((float) $validated[$field] - (float) $record->{$field}) > 0.0001
        );
        if ($pricingChanged && ! app(AccessService::class)->canOverrideItemPricing($request)) {
            return response()->json(['error' => ['code' => 'PRICE_OVERRIDE_FORBIDDEN', 'message' => 'مجوز تغییر قیمت یا نرخ مالیات کالا را ندارید.']], 403);
        }

        if (array_key_exists('tracks_inventory', $validated) && ! $validated['tracks_inventory']) {
            $hasStock = \App\Models\AccountingV2\InventoryBalance::query()
                ->where('business_id', $businessId)->where('item_id', $record->id)
                ->where('quantity', '>', 0)->exists();
            if ($hasStock) {
                return response()->json(['error' => ['code' => 'ITEM_HAS_STOCK', 'message' => 'تا زمانی که موجودی کالا صفر نشده، نمی‌توان آن را از کالای انباری به خدمت تبدیل کرد.']], 422);
            }
        }

        $record->fill($validated)->save();

        return response()->json(['data' => $record->refresh()]);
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

<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessCurrency;
use App\Models\BusinessExchangeRate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountingCurrencyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $business = $request->attributes->get('current_business');
        $businessId = (int) $business->id;
        $baseCode = strtoupper($business->base_currency ?: 'IRR');
        BusinessCurrency::query()->firstOrCreate(
            ['business_id' => $businessId, 'code' => $baseCode],
            ['name' => $baseCode === 'IRT' ? 'تومان' : ($baseCode === 'IRR' ? 'ریال' : $baseCode), 'symbol' => null, 'decimal_places' => 0, 'is_base' => true, 'is_active' => true]
        );
        $currencies = BusinessCurrency::query()->where('business_id', $businessId)
            ->orderByDesc('is_base')->orderBy('code')->get();

        return response()->json(['data' => $currencies]);
    }

    public function store(Request $request): JsonResponse
    {
        $business = $request->attributes->get('current_business');
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'name' => ['required', 'string', 'max:80'],
            'symbol' => ['nullable', 'string', 'max:12'],
            'decimal_places' => ['required', 'integer', 'between:0,6'],
        ]);
        $code = strtoupper($validated['code']);
        if ($code === strtoupper($business->base_currency ?: 'IRR')) {
            return response()->json(['error' => ['code' => 'BASE_CURRENCY_ALREADY_CONFIGURED', 'message' => 'ارز پایه از تنظیمات کسب‌وکار دریافت می‌شود.']], 409);
        }
        $currency = BusinessCurrency::query()->firstOrCreate(
            ['business_id' => $business->id, 'code' => $code],
            ['name' => $validated['name'], 'symbol' => $validated['symbol'] ?? null, 'decimal_places' => $validated['decimal_places'], 'is_base' => false, 'is_active' => true]
        );
        if (! $currency->wasRecentlyCreated) {
            return response()->json(['error' => ['code' => 'CURRENCY_ALREADY_EXISTS', 'message' => 'این ارز قبلاً برای کسب‌وکار ثبت شده است.']], 409);
        }

        return response()->json(['data' => $currency], 201);
    }

    public function rates(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validated = $request->validate([
            'currency_code' => ['nullable', 'string', 'size:3'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $query = BusinessExchangeRate::query()->where('business_id', $businessId);
        if (! empty($validated['currency_code'])) {
            $query->where('currency_code', strtoupper($validated['currency_code']));
        }
        if (! empty($validated['from_date'])) {
            $query->whereDate('rate_date', '>=', $validated['from_date']);
        }
        if (! empty($validated['to_date'])) {
            $query->whereDate('rate_date', '<=', $validated['to_date']);
        }

        return response()->json(['data' => $query->orderByDesc('rate_date')->orderBy('currency_code')->paginate(50)]);
    }

    public function storeRate(Request $request): JsonResponse
    {
        $business = $request->attributes->get('current_business');
        $validated = $request->validate([
            'currency_code' => ['required', 'string', 'size:3'],
            'rate_date' => ['required', 'date'],
            'rate' => ['required', 'numeric', 'gt:0', 'max:99999999999999.9999999999'],
            'source' => ['nullable', 'string', 'max:80'],
        ]);
        $code = strtoupper($validated['currency_code']);
        $currency = BusinessCurrency::query()->where('business_id', $business->id)->where('code', $code)->where('is_active', true)->first();
        if (! $currency) {
            return response()->json(['error' => ['code' => 'CURRENCY_NOT_FOUND', 'message' => 'ارز فعال در این کسب‌وکار ثبت نشده است.']], 422);
        }
        if ($code === strtoupper($business->base_currency)) {
            return response()->json(['error' => ['code' => 'BASE_CURRENCY_RATE_NOT_REQUIRED', 'message' => 'برای ارز پایه نرخ تبدیل جداگانه ثبت نمی‌شود.']], 422);
        }

        $rate = BusinessExchangeRate::query()->updateOrCreate(
            ['business_id' => $business->id, 'currency_code' => $code, 'rate_date' => $validated['rate_date']],
            ['rate' => $validated['rate'], 'source' => $validated['source'] ?? null, 'created_by' => $request->user()?->getAuthIdentifier()]
        );

        return response()->json(['data' => $rate], 201);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\Account;
use App\Services\AccountingV2\AccountBootstrapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(Request $request, AccountBootstrapService $bootstrap): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $bootstrap->ensure($businessId);

        return response()->json([
            'data' => Account::query()->where('business_id', $businessId)
                ->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $membership = $request->attributes->get('business_membership');
        if (! $membership || ! in_array($membership->role, ['owner', 'admin'], true)) {
            return response()->json(['error' => ['code' => 'CHART_EDIT_FORBIDDEN', 'message' => 'فقط مالک یا مدیر می‌تواند کدینگ حساب‌ها را تغییر دهد.']], 403);
        }

        $validated = Validator::make($request->all(), [
            'code' => ['required', 'string', 'max:32', Rule::unique('accounting_v2_accounts', 'code')->where('business_id', $businessId)],
            'name' => ['required', 'string', 'min:2', 'max:191'],
            'category' => ['required', 'in:asset,liability,equity,revenue,expense'],
            'normal_balance' => ['required', 'in:debit,credit'],
            'parent_id' => ['nullable', 'integer', Rule::exists('accounting_v2_accounts', 'id')->where('business_id', $businessId)],
            'allow_posting' => ['sometimes', 'boolean'],
        ])->validate();

        $account = Account::query()->create([
            ...$validated,
            'business_id' => $businessId,
            'is_system' => false,
            'allow_posting' => $validated['allow_posting'] ?? true,
            'is_active' => true,
        ]);

        return response()->json(['data' => $account], 201);
    }

    public function update(Request $request, int $account): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $membership = $request->attributes->get('business_membership');
        if (! $membership || ! in_array($membership->role, ['owner', 'admin'], true)) {
            return response()->json(['error' => ['code' => 'CHART_EDIT_FORBIDDEN', 'message' => 'فقط مالک یا مدیر می‌تواند کدینگ حساب‌ها را تغییر دهد.']], 403);
        }

        $record = Account::query()->where('business_id', $businessId)->findOrFail($account);
        $validated = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:191'],
            'category' => ['sometimes', 'required', 'in:asset,liability,equity,revenue,expense'],
            'normal_balance' => ['sometimes', 'required', 'in:debit,credit'],
            'parent_id' => ['sometimes', 'nullable', 'integer', Rule::exists('accounting_v2_accounts', 'id')->where('business_id', $businessId)],
            'allow_posting' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();

        $record->fill($validated)->save();

        return response()->json(['data' => $record->refresh()]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\CashAccount;
use App\Services\AccountingV2\CashAccountBootstrapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CashAccountController extends Controller
{
    public function index(Request $request, CashAccountBootstrapService $bootstrap): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $bootstrap->defaultAccount($businessId);

        return response()->json([
            'data' => CashAccount::query()->where('business_id', $businessId)
                ->where('is_active', true)->with('account:id,code,name')
                ->orderByDesc('is_default')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request, CashAccountBootstrapService $bootstrap): JsonResponse
    {
        $membership = $request->attributes->get('business_membership');
        if (! $membership || ! in_array($membership->role, ['owner', 'admin'], true)) {
            return response()->json(['error' => ['code' => 'CASH_ACCOUNT_EDIT_FORBIDDEN', 'message' => 'فقط مالک یا مدیر می‌تواند صندوق و بانک را مدیریت کند.']], 403);
        }

        $validated = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:191'],
            'kind' => ['required', 'in:cash,bank'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:64'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
        ])->validate();

        $businessId = (int) $request->attributes->get('current_business')->id;
        $account = $bootstrap->create(
            $businessId,
            $validated['name'],
            $validated['kind'],
            (float) ($validated['opening_balance'] ?? 0),
            $validated['bank_name'] ?? null,
            $validated['account_number'] ?? null,
        );

        return response()->json(['data' => $account], 201);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\CashTransaction;
use App\Services\AccountingV2\CashTransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashTransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = CashTransaction::query()->where('business_id', $businessId)
            ->with(['cashAccount:id,name,kind', 'relatedCashAccount:id,name,kind', 'party:id,name', 'journalEntry:id,number'])
            ->orderByDesc('transaction_date')->orderByDesc('number')->paginate(30);

        return response()->json(['data' => $rows]);
    }

    public function reverse(Request $request, int $transaction, CashTransactionService $transactions): JsonResponse
    {
        $membership = $request->attributes->get('business_membership');
        if (! $membership || ! in_array($membership->role, ['owner', 'admin', 'accountant', 'finance'], true)) {
            return response()->json(['error' => ['code' => 'CASH_TRANSACTION_FORBIDDEN', 'message' => 'مجوز برگشت عملیات خزانه را ندارید.']], 403);
        }

        $validated = $request->validate([
            'reversal_date' => ['nullable', 'date'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $transactions->reverse($businessId, $transaction, $validated['reversal_date'] ?? now()->toDateString());

        return response()->json(['data' => $record], 200);
    }

    public function store(Request $request, CashTransactionService $transactions): JsonResponse
    {
        $membership = $request->attributes->get('business_membership');
        if (! $membership || ! in_array($membership->role, ['owner', 'admin', 'accountant', 'finance'], true)) {
            return response()->json(['error' => ['code' => 'CASH_TRANSACTION_FORBIDDEN', 'message' => 'مجوز ثبت عملیات خزانه را ندارید.']], 403);
        }
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $transactions->create($businessId, $request->all());

        return response()->json(['data' => $record], 201);
    }
}

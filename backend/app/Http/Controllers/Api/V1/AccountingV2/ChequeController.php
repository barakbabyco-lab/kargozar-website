<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\Cheque;
use App\Services\AccountingV2\ChequeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChequeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = Cheque::query()->where('business_id', $businessId)
            ->with(['party:id,name', 'events.cashAccount'])
            ->orderByDesc('due_date')->orderByDesc('number')->paginate(50);

        return response()->json(['data' => $rows]);
    }

    public function show(Request $request, int $cheque): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = Cheque::query()->where('business_id', $businessId)
            ->with(['party', 'events.journalEntry', 'events.cashAccount'])
            ->findOrFail($cheque);

        return response()->json(['data' => $record]);
    }

    public function store(Request $request, ChequeService $cheques): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $cheques->create($businessId, $request->all());

        return response()->json(['data' => $record], 201);
    }

    public function settle(Request $request, int $cheque, ChequeService $cheques): JsonResponse
    {
        $validated = $request->validate([
            'cash_account_id' => ['required', 'integer', 'min:1'],
            'event_date' => ['required', 'date'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $cheques->settle($businessId, $cheque, (int) $validated['cash_account_id'], $validated['event_date']);

        return response()->json(['data' => $record]);
    }

    public function bounce(Request $request, int $cheque, ChequeService $cheques): JsonResponse
    {
        $validated = $request->validate(['event_date' => ['required', 'date']]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $cheques->bounce($businessId, $cheque, $validated['event_date']);

        return response()->json(['data' => $record]);
    }
}

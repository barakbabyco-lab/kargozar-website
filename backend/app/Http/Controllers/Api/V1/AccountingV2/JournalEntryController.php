<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\JournalEntry;
use App\Services\AccountingV2\ManualJournalEntryService;
use App\Services\AccountingV2\JournalReversalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JournalEntryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $entries = JournalEntry::query()->where('business_id', $businessId)
            ->with('lines.account:id,code,name')
            ->orderByDesc('entry_date')->orderByDesc('number')->paginate(30);

        return response()->json(['data' => $entries]);
    }

    public function store(Request $request, ManualJournalEntryService $journals): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $entry = $journals->create($businessId, $request->all());

        return response()->json(['data' => $entry], 201);
    }

    public function reverse(Request $request, int $entry, JournalReversalService $reversals): JsonResponse
    {
        $membership = $request->attributes->get('business_membership');
        if (! $membership || ! in_array($membership->role, ['owner', 'admin', 'accountant', 'finance'], true)) {
            return response()->json(['error' => ['code' => 'JOURNAL_REVERSE_FORBIDDEN', 'message' => 'مجوز برگشت سند حسابداری را ندارید.']], 403);
        }

        $validated = $request->validate(['reversal_date' => ['nullable', 'date']]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $reversals->reverse($businessId, $entry, $validated['reversal_date'] ?? now()->toDateString());

        return response()->json(['data' => $record], 200);
    }

    public function show(Request $request, int $entry): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = JournalEntry::query()->where('business_id', $businessId)
            ->with('lines.account')->findOrFail($entry);

        return response()->json(['data' => $record]);
    }
}

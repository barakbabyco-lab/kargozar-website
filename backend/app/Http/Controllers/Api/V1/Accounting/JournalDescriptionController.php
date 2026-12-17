<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingJournalDescription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JournalDescriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $rows = AccountingJournalDescription::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $request->merge([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'description' => is_string($request->input('description')) ? trim($request->input('description')) : $request->input('description'),
        ]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('accounting_journal_descriptions', 'name')->where('business_id', $businessId)],
            'description' => ['required', 'string', 'max:500'],
        ]);

        $record = AccountingJournalDescription::create([
            'business_id' => $businessId,
            'name' => trim($validated['name']),
            'description' => trim($validated['description']),
            'created_by' => $request->user()?->id,
        ]);

        return response()->json(['data' => $record], 201);
    }

    public function destroy(Request $request, int $description): JsonResponse
    {
        $record = AccountingJournalDescription::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->findOrFail($description);
        $record->delete();

        return response()->json(['data' => ['id' => $record->id, 'deleted' => true]]);
    }
}

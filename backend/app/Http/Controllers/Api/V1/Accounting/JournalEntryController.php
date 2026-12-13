<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\JournalEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JournalEntryController extends Controller
{
    public function accounts(Request $request): JsonResponse
    {
        $rows = BusinessAccount::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'category', 'normal_balance', 'parent_id', 'is_system', 'allow_posting']);

        return response()->json(['data' => $rows]);
    }

    public function index(Request $request): JsonResponse
    {
        $rows = JournalEntry::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with('lines.account:id,code,name')
            ->orderByDesc('entry_date')
            ->orderByDesc('number')
            ->paginate(25);

        return response()->json(['data' => $rows]);
    }

    public function show(Request $request, int $entry): JsonResponse
    {
        $row = JournalEntry::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with('lines.account:id,code,name')
            ->findOrFail($entry);

        return response()->json(['data' => $row]);
    }
}

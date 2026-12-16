<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\JournalEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalEntryPrintController extends Controller
{
    public function show(Request $request, int $entry): View
    {
        $business = $request->attributes->get('current_business');
        $record = JournalEntry::query()->where('business_id', $business->id)
            ->with('lines.account')->findOrFail($entry);

        return view('accounting.print.journal-entry-v2', [
            'business' => $business,
            'entry' => $record,
        ]);
    }
}

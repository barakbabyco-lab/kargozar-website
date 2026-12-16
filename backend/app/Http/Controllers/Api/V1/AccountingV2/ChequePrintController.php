<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\Cheque;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChequePrintController extends Controller
{
    public function show(Request $request, int $cheque): View
    {
        $business = $request->attributes->get('current_business');
        $record = Cheque::query()->where('business_id', $business->id)
            ->with(['party', 'events.cashAccount', 'events.journalEntry'])
            ->findOrFail($cheque);

        return view('accounting.print.cheque-v2', [
            'business' => $business,
            'cheque' => $record,
        ]);
    }
}

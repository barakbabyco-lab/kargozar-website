<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\CashTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashTransactionPrintController extends Controller
{
    public function show(Request $request, int $transaction): View
    {
        $business = $request->attributes->get('current_business');
        $record = CashTransaction::query()->where('business_id', $business->id)
            ->with(['cashAccount', 'relatedCashAccount', 'party', 'journalEntry'])
            ->findOrFail($transaction);

        return view('accounting.print.cash-transaction-v2', [
            'business' => $business,
            'transaction' => $record,
        ]);
    }
}

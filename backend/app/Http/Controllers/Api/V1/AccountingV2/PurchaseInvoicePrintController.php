<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\PurchaseInvoice;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseInvoicePrintController extends Controller
{
    public function show(Request $request, int $invoice): View
    {
        $business = $request->attributes->get('current_business');

        $record = PurchaseInvoice::query()
            ->where('business_id', $business->id)
            ->with(['party', 'warehouse', 'cashAccount', 'lines', 'paymentTerms'])
            ->findOrFail($invoice);

        return view('accounting.print.purchase-invoice-v2', [
            'business' => $business,
            'invoice' => $record,
        ]);
    }
}

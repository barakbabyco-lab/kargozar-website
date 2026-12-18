<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\SalesInvoice;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesInvoicePrintController extends Controller
{
    public function show(Request $request, int $invoice): View
    {
        $business = $request->attributes->get('current_business');

        $record = SalesInvoice::query()
            ->where('business_id', $business->id)
            ->with(['party', 'warehouse', 'cashAccount', 'lines', 'paymentTerms'])
            ->findOrFail($invoice);

        return view('accounting.print.sales-invoice-v2', [
            'business' => $business,
            'invoice' => $record,
        ]);
    }
}

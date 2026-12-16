<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\SalesInvoice;
use App\Services\AccountingV2\SalesInvoiceDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalesInvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;

        $invoices = SalesInvoice::query()
            ->where('business_id', $businessId)
            ->with(['party:id,name', 'lines'])
            ->orderByDesc('invoice_date')
            ->orderByDesc('number')
            ->paginate(25);

        return response()->json(['data' => $invoices]);
    }

    public function show(Request $request, int $invoice): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;

        $record = SalesInvoice::query()
            ->where('business_id', $businessId)
            ->with(['party', 'lines', 'paymentTerms'])
            ->findOrFail($invoice);

        return response()->json(['data' => $record]);
    }

    public function store(Request $request, SalesInvoiceDraftService $drafts): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $invoice = $drafts->create($businessId, $request->all());

        return response()->json(['data' => $invoice], 201);
    }
}

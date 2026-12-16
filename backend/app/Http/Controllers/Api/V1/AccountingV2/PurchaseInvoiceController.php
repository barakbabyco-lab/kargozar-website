<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\PurchaseInvoice;
use App\Services\AccountingV2\PurchaseInvoiceDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseInvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = PurchaseInvoice::query()->where('business_id', $businessId)
            ->with(['party:id,name', 'lines'])
            ->orderByDesc('invoice_date')->orderByDesc('number')->paginate(25);

        return response()->json(['data' => $rows]);
    }

    public function show(Request $request, int $invoice): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = PurchaseInvoice::query()->where('business_id', $businessId)
            ->with(['party', 'lines', 'paymentTerms'])->findOrFail($invoice);

        return response()->json(['data' => $record]);
    }

    public function store(Request $request, PurchaseInvoiceDraftService $drafts): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $invoice = $drafts->create($businessId, $request->all());

        return response()->json(['data' => $invoice], 201);
    }
}

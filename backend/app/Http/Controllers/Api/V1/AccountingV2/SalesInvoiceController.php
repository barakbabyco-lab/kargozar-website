<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\SalesInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\AccountingV2\SalesInvoiceDraftService;
use App\Services\AccountingV2\InvoicePostingService;
use App\Models\AccountingV2\Item;
use App\Services\AccountingV2\AccessService;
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

    public function reverse(Request $request, int $invoice, InvoicePostingService $posting): JsonResponse
    {
        $validated = $request->validate([
            'reversal_date' => ['nullable', 'date'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = $posting->reverseSales($businessId, $invoice, $validated['reversal_date'] ?? now()->toDateString());

        return response()->json(['data' => $record], 200);
    }

    public function issue(Request $request, int $invoice, InvoicePostingService $posting): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $invoiceRecord = $posting->issueSales($businessId, $invoice);

        return response()->json(['data' => $invoiceRecord], 200);
    }

    public function update(Request $request, int $invoice, SalesInvoiceDraftService $drafts): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $taxEnabled = (bool) data_get($request->attributes->get('current_business')->settings, 'tax_enabled', true);
        if (! app(AccessService::class)->canOverrideItemPricing($request)) {
            foreach ((array) $request->input('lines', []) as $line) {
                $item = Item::query()->where('business_id', $businessId)->find($line['item_id'] ?? 0);
                if (! $item) {
                    continue;
                }
                $priceChanged = isset($line['unit_price']) && abs((float) $line['unit_price'] - (float) $item->sale_price) > 0.0001;
                $taxChanged = $taxEnabled && isset($line['tax_rate']) && abs((float) $line['tax_rate'] - (float) $item->tax_rate) > 0.0001;
                if ($priceChanged || $taxChanged) {
                    return response()->json(['error' => ['code' => 'PRICE_OVERRIDE_FORBIDDEN', 'message' => 'فقط مالک، مدیر یا کاربر دارای مجوز می‌تواند قیمت/مالیات پیش‌فرض کالا را تغییر دهد.']], 403);
                }
            }
        }
        $record = $drafts->update($businessId, $invoice, $request->all());

        return response()->json(['data' => $record]);
    }

    public function destroy(Request $request, int $invoice): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;

        DB::transaction(function () use ($businessId, $invoice): void {
            $record = SalesInvoice::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($invoice);
            if ($record->status !== 'draft' || $record->journal_entry_id) {
                throw ValidationException::withMessages(['invoice' => 'فقط پیش‌نویس فاکتور قابل حذف است.']);
            }

            $record->delete();
        }, 3);

        return response()->json(['data' => ['deleted' => true]]);
    }

    public function store(Request $request, SalesInvoiceDraftService $drafts): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $taxEnabled = (bool) data_get($request->attributes->get('current_business')->settings, 'tax_enabled', true);
        if (! app(AccessService::class)->canOverrideItemPricing($request)) {
            foreach ((array) $request->input('lines', []) as $line) {
                $item = Item::query()->where('business_id', $businessId)->find($line['item_id'] ?? 0);
                if (! $item) {
                    continue;
                }
                $priceChanged = isset($line['unit_price']) && abs((float) $line['unit_price'] - (float) $item->sale_price) > 0.0001;
                $taxChanged = $taxEnabled && isset($line['tax_rate']) && abs((float) $line['tax_rate'] - (float) $item->tax_rate) > 0.0001;
                if ($priceChanged || $taxChanged) {
                    return response()->json(['error' => ['code' => 'PRICE_OVERRIDE_FORBIDDEN', 'message' => 'فقط مالک، مدیر یا کاربر دارای مجوز می‌تواند قیمت/مالیات پیش‌فرض کالا را تغییر دهد.']], 403);
                }
            }
        }
        $invoice = $drafts->create($businessId, $request->all());

        return response()->json(['data' => $invoice], 201);
    }
}

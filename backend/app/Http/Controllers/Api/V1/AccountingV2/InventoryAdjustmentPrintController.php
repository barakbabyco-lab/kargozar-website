<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\InventoryAdjustment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryAdjustmentPrintController extends Controller
{
    public function show(Request $request, int $adjustment): View
    {
        $business = $request->attributes->get('current_business');
        $record = InventoryAdjustment::query()->where('business_id', $business->id)
            ->with(['warehouse', 'lines.item', 'journalEntry'])
            ->findOrFail($adjustment);

        return view('accounting.print.inventory-adjustment-v2', [
            'business' => $business,
            'adjustment' => $record,
        ]);
    }
}

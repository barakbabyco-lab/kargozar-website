<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\InventoryTransfer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryTransferPrintController extends Controller
{
    public function show(Request $request, int $transfer): View
    {
        $business = $request->attributes->get('current_business');
        $record = InventoryTransfer::query()->where('business_id', $business->id)
            ->with(['fromWarehouse', 'toWarehouse', 'lines.item'])
            ->findOrFail($transfer);

        return view('accounting.print.inventory-transfer-v2', [
            'business' => $business,
            'transfer' => $record,
        ]);
    }
}

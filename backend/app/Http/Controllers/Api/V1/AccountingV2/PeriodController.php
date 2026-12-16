<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2\AccountingPeriod;
use App\Models\AccountingV2\InventoryAdjustment;
use App\Models\AccountingV2\InventoryTransfer;
use App\Models\AccountingV2\PurchaseInvoice;
use App\Models\AccountingV2\SalesInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PeriodController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = AccountingPeriod::query()->where('business_id', $businessId)
            ->orderByDesc('starts_on')->get();

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizePeriodManagement($request, ['owner', 'admin']);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', Rule::unique('accounting_v2_periods', 'name')->where('business_id', $businessId)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);

        $period = DB::transaction(function () use ($businessId, $validated): AccountingPeriod {
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();
            $overlap = AccountingPeriod::query()->where('business_id', $businessId)
                ->whereDate('starts_on', '<=', $validated['ends_on'])
                ->whereDate('ends_on', '>=', $validated['starts_on'])
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'starts_on' => 'بازه انتخاب‌شده با یک دوره مالی دیگر هم‌پوشانی دارد.',
                ]);
            }

            return AccountingPeriod::query()->create([
                'business_id' => $businessId,
                'name' => $validated['name'],
                'starts_on' => $validated['starts_on'],
                'ends_on' => $validated['ends_on'],
                'status' => 'open',
            ]);
        }, 3);

        return response()->json(['data' => $period], 201);
    }

    public function close(Request $request, int $period): JsonResponse
    {
        $this->authorizePeriodManagement($request, ['owner', 'admin', 'accountant', 'finance']);
        $businessId = (int) $request->attributes->get('current_business')->id;

        $record = DB::transaction(function () use ($businessId, $period, $request): AccountingPeriod {
            $record = AccountingPeriod::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($period);

            if ($record->status === 'closed') {
                return $record;
            }

            $hasDraftSales = SalesInvoice::query()->where('business_id', $businessId)
                ->where('status', 'draft')->whereBetween('invoice_date', [$record->starts_on, $record->ends_on])->exists();
            $hasDraftPurchases = PurchaseInvoice::query()->where('business_id', $businessId)
                ->where('status', 'draft')->whereBetween('invoice_date', [$record->starts_on, $record->ends_on])->exists();
            $hasDraftAdjustments = InventoryAdjustment::query()->where('business_id', $businessId)
                ->where('status', 'draft')->whereBetween('adjustment_date', [$record->starts_on, $record->ends_on])->exists();
            $hasDraftTransfers = InventoryTransfer::query()->where('business_id', $businessId)
                ->where('status', 'draft')->whereBetween('transfer_date', [$record->starts_on, $record->ends_on])->exists();

            if ($hasDraftSales || $hasDraftPurchases || $hasDraftAdjustments || $hasDraftTransfers) {
                throw ValidationException::withMessages([
                    'period' => 'برای بستن دوره، ابتدا پیش‌نویس‌های فروش، خرید، تعدیل و انتقال انبار این بازه را تعیین تکلیف کنید.',
                ]);
            }

            $membership = $request->attributes->get('business_membership');
            $record->forceFill([
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by_membership_id' => $membership?->id,
            ])->save();

            return $record;
        }, 3);

        return response()->json(['data' => $record]);
    }

    public function reopen(Request $request, int $period): JsonResponse
    {
        $this->authorizePeriodManagement($request, ['owner']);
        $businessId = (int) $request->attributes->get('current_business')->id;

        $record = DB::transaction(function () use ($businessId, $period): AccountingPeriod {
            $record = AccountingPeriod::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($period);
            $record->forceFill([
                'status' => 'open',
                'closed_at' => null,
                'closed_by_membership_id' => null,
            ])->save();

            return $record;
        }, 3);

        return response()->json(['data' => $record]);
    }

    private function authorizePeriodManagement(Request $request, array $roles): void
    {
        $membership = $request->attributes->get('business_membership');
        if (! $membership || ! in_array($membership->role, $roles, true)) {
            abort(403, 'مجوز مدیریت دوره مالی را ندارید.');
        }
    }
}

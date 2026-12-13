<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessParty;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Services\Accounting\BusinessSequenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PartyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $parties = BusinessParty::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->orderBy('code')
            ->paginate(25);

        return response()->json(['data' => $parties]);
    }

    public function store(Request $request, BusinessSequenceService $sequences): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:191'],
            'type' => ['sometimes', 'in:customer,supplier,both,other'],
            'mobile' => ['nullable', 'regex:/^09[0-9]{9}$/'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:191'],
            'address' => ['nullable', 'string', 'max:5000'],
            'opening_balance' => ['sometimes', 'numeric', 'between:-999999999999999999,999999999999999999'],
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات شخص معتبر نیست.', 'details' => $validator->errors()]], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $party = DB::transaction(function () use ($businessId, $validator, $sequences): BusinessParty {
            return BusinessParty::create([
                ...$validator->validated(),
                'business_id' => $businessId,
                'code' => $sequences->next($businessId, 'party'),
            ]);
        });

        return response()->json(['data' => $party], 201);
    }

    public function show(Request $request, int $party): JsonResponse
    {
        return response()->json(['data' => $this->findForBusiness($request, $party)]);
    }

    public function update(Request $request, int $party): JsonResponse
    {
        $record = $this->findForBusiness($request, $party);
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:191'],
            'type' => ['sometimes', 'in:customer,supplier,both,other'],
            'mobile' => ['sometimes', 'nullable', 'regex:/^09[0-9]{9}$/'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'email' => ['sometimes', 'nullable', 'email', 'max:191'],
            'address' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'opening_balance' => ['sometimes', 'numeric', 'between:-999999999999999999,999999999999999999'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات شخص معتبر نیست.', 'details' => $validator->errors()]], 422);
        }
        $record->update($validator->validated());

        return response()->json(['data' => $record->refresh()]);
    }

    public function destroy(Request $request, int $party): JsonResponse
    {
        $record = $this->findForBusiness($request, $party);
        $inUse = SalesInvoice::where('business_id', $record->business_id)->where('party_id', $record->id)->exists()
            || PurchaseInvoice::where('business_id', $record->business_id)->where('party_id', $record->id)->exists();

        if ($inUse) {
            return response()->json([
                'error' => ['code' => 'PARTY_IN_USE', 'message' => 'این طرف‌حساب در فاکتورهای ثبت‌شده استفاده شده و قابل حذف نیست.'],
            ], 409);
        }

        $record->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    private function findForBusiness(Request $request, int $id): BusinessParty
    {
        return BusinessParty::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->findOrFail($id);
    }
}

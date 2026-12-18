<?php

namespace App\Http\Controllers\Api\V1\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollEmployee;
use App\Models\PayrollPersonnelOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PersonnelOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = PayrollPersonnelOrder::query()->where('business_id', $businessId)
            ->with('employee:id,employee_code,first_name,last_name')
            ->orderByDesc('effective_date')->orderByDesc('id');
        if ($request->filled('employee_id')) $query->where('employee_id', $request->integer('employee_id'));
        if ($request->filled('status')) $query->where('status', $request->query('status'));
        return response()->json(['data' => $query->paginate(min(100, max(1, $request->integer('per_page', 25))))]);
    }

    public function store(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validator = Validator::make($request->all(), [
            'employee_id' => ['required', 'integer'],
            'order_type' => ['sometimes', 'in:employment,salary_change,position_change,allowance_change,termination,other'],
            'issue_date' => ['required', 'date'],
            'effective_date' => ['required', 'date'],
            'changes' => ['required', 'array', 'min:1', 'max:50'],
            'changes.*' => ['nullable'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
        if ($validator->fails()) return $this->invalid($validator->errors()->toArray());
        $data = $validator->validated();
        $employee = PayrollEmployee::query()->where('business_id', $businessId)->find($data['employee_id']);
        if (! $employee) return response()->json(['error' => ['code' => 'EMPLOYEE_NOT_FOUND', 'message' => 'پرسنل انتخاب‌شده در این کسب‌وکار وجود ندارد.']], 404);

        $order = DB::transaction(function () use ($businessId, $employee, $data, $request): PayrollPersonnelOrder {
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();
            $last = PayrollPersonnelOrder::where('business_id', $businessId)->orderByDesc('id')->value('order_number');
            $sequence = $last && preg_match('/^(?:ORD-)?(\d+)$/', $last, $match) ? (int) $match[1] + 1
                : PayrollPersonnelOrder::where('business_id', $businessId)->count() + 1;
            do {
                $number = 'ORD-'.str_pad((string) $sequence++, 6, '0', STR_PAD_LEFT);
            } while (PayrollPersonnelOrder::where('business_id', $businessId)->where('order_number', $number)->exists());
            return PayrollPersonnelOrder::create([
                'business_id' => $businessId, 'employee_id' => $employee->id,
                'order_number' => $number, 'order_type' => $data['order_type'] ?? 'employment',
                'issue_date' => $data['issue_date'], 'effective_date' => $data['effective_date'],
                'status' => 'draft', 'changes' => $data['changes'],
                'description' => $data['description'] ?? null,
                'created_by_customer_id' => $request->user()->getAuthIdentifier(),
            ]);
        });
        return response()->json(['data' => $order->load('employee:id,employee_code,first_name,last_name')], 201);
    }

    public function show(Request $request, int $order): JsonResponse
    {
        return response()->json(['data' => $this->findForBusiness($request, $order)->load('employee')]);
    }

    public function approve(Request $request, int $order): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $updated = DB::transaction(function () use ($businessId, $order, $request) {
            $record = PayrollPersonnelOrder::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($order);
            if ($record->status !== 'draft') {
                return null;
            }
            $record->update([
                'status' => 'approved',
                'approved_by_customer_id' => $request->user()->getAuthIdentifier(),
                'approved_at' => now(),
            ]);
            return $record->refresh()->load('employee:id,employee_code,first_name,last_name');
        });
        if (! $updated) return response()->json(['error' => ['code' => 'ORDER_NOT_DRAFT', 'message' => 'فقط حکم پیش‌نویس قابل تأیید است.']], 409);
        return response()->json(['data' => $updated]);
    }

    private function findForBusiness(Request $request, int $id): PayrollPersonnelOrder
    {
        return PayrollPersonnelOrder::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->findOrFail($id);
    }

    private function invalid(array $fields): JsonResponse
    {
        return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات حکم کارگزینی معتبر نیست.', 'fields' => $fields]], 422);
    }
}

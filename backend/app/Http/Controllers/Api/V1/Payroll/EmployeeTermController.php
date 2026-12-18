<?php

namespace App\Http\Controllers\Api\V1\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollEmployee;
use App\Models\PayrollEmployeeTerm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class EmployeeTermController extends Controller
{
    public function index(Request $request, int $employee): JsonResponse
    {
        $record = $this->employee($request, $employee);
        $terms = PayrollEmployeeTerm::query()->where('business_id', $record->business_id)
            ->where('employee_id', $record->id)->orderByDesc('effective_from')->paginate(50);
        return response()->json(['data' => $terms]);
    }

    public function store(Request $request, int $employee): JsonResponse
    {
        $record = $this->employee($request, $employee);
        $businessId = (int) $record->business_id;
        $validator = Validator::make($request->all(), [
            'contract_type' => ['required', Rule::in(['permanent', 'fixed_term', 'hourly', 'project', 'piece_rate', 'consultant', 'probation'])],
            'wage_basis' => ['required', Rule::in(['monthly', 'daily', 'hourly', 'piece', 'commission'])],
            'base_salary' => ['nullable', 'integer', 'min:0'],
            'daily_wage' => ['nullable', 'integer', 'min:0'],
            'hourly_wage' => ['nullable', 'integer', 'min:0'],
            'standard_minutes_monthly' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'overtime_multiplier' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'personnel_order_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'business_id' => ['prohibited'],
            'employee_id' => ['prohibited'],
            'status' => ['prohibited'],
        ]);
        if ($validator->fails()) return $this->invalid($validator->errors()->toArray());
        $data = $validator->validated();
        if (!empty($data['personnel_order_id']) && !\App\Models\PayrollPersonnelOrder::query()
            ->where('business_id', $businessId)->where('employee_id', $record->id)
            ->where('status', 'approved')->whereKey($data['personnel_order_id'])->exists()) {
            return $this->invalid(['personnel_order_id' => ['حکم تأییدشده متعلق به این پرسنل و کسب‌وکار نیست.']]);
        }

        $hasWage = match ($data['wage_basis']) {
            'monthly' => isset($data['base_salary']),
            'daily' => isset($data['daily_wage']),
            'hourly' => isset($data['hourly_wage']),
            default => true,
        };
        if (!$hasWage) return $this->invalid(['wage_basis' => ['مبلغ پایه متناسب با مبنای دستمزد الزامی است.']]);

        $term = PayrollEmployeeTerm::create([
            ...$data,
            'business_id' => $businessId,
            'employee_id' => $record->id,
            'status' => 'draft',
            'created_by_customer_id' => $request->user()->getAuthIdentifier(),
        ]);
        return response()->json(['data' => $term], 201);
    }

    public function approve(Request $request, int $employee, int $term): JsonResponse
    {
        $record = $this->employee($request, $employee);
        $updated = DB::transaction(function () use ($request, $record, $term) {
            DB::table('payroll_employees')->where('id', $record->id)->lockForUpdate()->first();
            $current = PayrollEmployeeTerm::query()->where('business_id', $record->business_id)
                ->where('employee_id', $record->id)->lockForUpdate()->findOrFail($term);
            if ($current->status !== 'draft') return ['conflict' => true];

            $overlap = PayrollEmployeeTerm::query()->where('business_id', $record->business_id)
                ->where('employee_id', $record->id)->where('status', 'approved')
                ->whereDate('effective_from', '<=', $current->effective_until ?? '9999-12-31')
                ->where(function ($query) use ($current): void {
                    $query->whereNull('effective_until')->orWhereDate('effective_until', '>=', $current->effective_from);
                })->exists();
            if ($overlap) return ['overlap' => true];

            $current->update([
                'status' => 'approved',
                'approved_by_customer_id' => $request->user()->getAuthIdentifier(),
                'approved_at' => now(),
            ]);
            return ['data' => $current->refresh()];
        });
        if (isset($updated['conflict'])) return response()->json(['error' => ['code' => 'TERM_NOT_DRAFT', 'message' => 'فقط شرایط پیش‌نویس قابل تأیید است.']], 409);
        if (isset($updated['overlap'])) return response()->json(['error' => ['code' => 'TERM_DATE_OVERLAP', 'message' => 'بازه اعتبار با شرایط تأییدشده دیگری هم‌پوشانی دارد.']], 422);
        return response()->json(['data' => $updated['data']]);
    }

    private function employee(Request $request, int $id): PayrollEmployee
    {
        return PayrollEmployee::query()->where('business_id', $request->attributes->get('current_business')->id)->findOrFail($id);
    }

    private function invalid(array $fields): JsonResponse
    {
        return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات شرایط استخدامی معتبر نیست.', 'fields' => $fields]], 422);
    }
}

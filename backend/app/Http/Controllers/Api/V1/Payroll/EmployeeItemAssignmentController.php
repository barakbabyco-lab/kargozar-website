<?php

namespace App\Http\Controllers\Api\V1\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollEmployee;
use App\Models\PayrollEmployeeItemAssignment;
use App\Models\PayrollEmployeeTerm;
use App\Models\PayrollItem;
use App\Models\PayrollItemFormulaVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class EmployeeItemAssignmentController extends Controller
{
    public function index(Request $request, int $employee): JsonResponse
    {
        $record = $this->employee($request, $employee);
        $query = PayrollEmployeeItemAssignment::query()->with(['payrollItem', 'employeeTerm'])
            ->where('business_id', $record->business_id)->where('employee_id', $record->id)
            ->orderByDesc('effective_from');
        if ($request->filled('status')) $query->where('status', $request->query('status'));
        return response()->json(['data' => $query->paginate(100)]);
    }

    public function store(Request $request, int $employee): JsonResponse
    {
        $record = $this->employee($request, $employee);
        $businessId = (int) $record->business_id;
        $validator = Validator::make($request->all(), [
            'payroll_item_id' => ['required', 'integer'],
            'employee_term_id' => ['nullable', 'integer'],
            'formula_version_id' => ['nullable', 'integer'],
            'calculation_source' => ['required', Rule::in(['manual_amount', 'unit_rate', 'formula_reference'])],
            'amount' => ['nullable', 'integer', 'min:0'],
            'unit_rate' => ['nullable', 'integer', 'min:0'],
            'default_quantity' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'frequency' => ['required', Rule::in(['monthly', 'per_occurrence', 'annual', 'one_time'])],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'business_id' => ['prohibited'],
            'employee_id' => ['prohibited'],
            'status' => ['prohibited'],
            'approved_by_customer_id' => ['prohibited'],
        ]);
        if ($validator->fails()) return $this->invalid($validator->errors()->toArray());
        $data = $validator->validated();

        $item = PayrollItem::query()->where('business_id', $businessId)->where('is_active', true)->find($data['payroll_item_id']);
        if (!$item) return $this->invalid(['payroll_item_id' => ['آیتم فعال متعلق به این کسب‌وکار پیدا نشد.']]);

        if (!empty($data['employee_term_id']) && !PayrollEmployeeTerm::query()
            ->where('business_id', $businessId)->where('employee_id', $record->id)
            ->where('status', 'approved')->whereKey($data['employee_term_id'])->exists()) {
            return $this->invalid(['employee_term_id' => ['شرایط استخدامی تأییدشده متعلق به این پرسنل نیست.']]);
        }

        if ($data['calculation_source'] === 'manual_amount' && !array_key_exists('amount', $data)) {
            return $this->invalid(['amount' => ['برای مبلغ دستی، مبلغ الزامی است.']]);
        }
        if ($data['calculation_source'] === 'unit_rate' && !array_key_exists('unit_rate', $data)) {
            return $this->invalid(['unit_rate' => ['برای محاسبه بر مبنای نرخ، نرخ واحد الزامی است.']]);
        }
        if ($data['calculation_source'] === 'formula_reference') {
            if (empty($data['formula_version_id']) || !PayrollItemFormulaVersion::query()
                ->where('business_id', $businessId)->where('payroll_item_id', $item->id)
                ->whereKey($data['formula_version_id'])->exists()) {
                return $this->invalid(['formula_version_id' => ['نسخه فرمول باید متعلق به همین آیتم و کسب‌وکار باشد.']]);
            }
        } elseif (!empty($data['formula_version_id'])) {
            return $this->invalid(['formula_version_id' => ['اتصال نسخه فرمول فقط برای روش فرمولی مجاز است.']]);
        }

        $assignment = PayrollEmployeeItemAssignment::create([
            ...$data,
            'business_id' => $businessId,
            'employee_id' => $record->id,
            'status' => 'draft',
            'created_by_customer_id' => $request->user()->getAuthIdentifier(),
        ]);
        return response()->json(['data' => $assignment->load(['payrollItem', 'employeeTerm'])], 201);
    }

    public function approve(Request $request, int $employee, int $assignment): JsonResponse
    {
        $record = $this->employee($request, $employee);
        $result = DB::transaction(function () use ($request, $record, $assignment) {
            DB::table('payroll_employees')->where('id', $record->id)->lockForUpdate()->first();
            $current = PayrollEmployeeItemAssignment::query()->where('business_id', $record->business_id)
                ->where('employee_id', $record->id)->lockForUpdate()->findOrFail($assignment);
            if ($current->status !== 'draft') return ['conflict' => true];

            if ($current->calculation_source === 'formula_reference') {
                $formula = PayrollItemFormulaVersion::query()
                    ->where('business_id', $record->business_id)
                    ->where('payroll_item_id', $current->payroll_item_id)
                    ->where('status', 'approved')
                    ->whereKey($current->formula_version_id)
                    ->first();
                if (!$formula || $formula->effective_from->gt($current->effective_until ?? '9999-12-31')
                    || ($formula->effective_until && $formula->effective_until->lt($current->effective_from))) {
                    return ['formula_invalid' => true];
                }
            }

            $overlap = PayrollEmployeeItemAssignment::query()->where('business_id', $record->business_id)
                ->where('employee_id', $record->id)->where('payroll_item_id', $current->payroll_item_id)
                ->where('status', 'approved')->whereDate('effective_from', '<=', $current->effective_until ?? '9999-12-31')
                ->where(function ($query) use ($current): void {
                    $query->whereNull('effective_until')->orWhereDate('effective_until', '>=', $current->effective_from);
                })->exists();
            if ($overlap) return ['overlap' => true];

            $current->update([
                'status' => 'approved',
                'approved_by_customer_id' => $request->user()->getAuthIdentifier(),
                'approved_at' => now(),
            ]);
            return ['data' => $current->refresh()->load(['payrollItem', 'employeeTerm'])];
        });
        if (isset($result['conflict'])) return response()->json(['error' => ['code' => 'ASSIGNMENT_NOT_DRAFT', 'message' => 'فقط تخصیص پیش‌نویس قابل تأیید است.']], 409);
        if (isset($result['formula_invalid'])) return response()->json(['error' => ['code' => 'APPROVED_FORMULA_REQUIRED', 'message' => 'نسخه فرمول باید تأییدشده و دارای بازه اعتبار سازگار باشد.']], 422);
        if (isset($result['overlap'])) return response()->json(['error' => ['code' => 'ASSIGNMENT_DATE_OVERLAP', 'message' => 'برای همین آیتم، بازه اعتبار با تخصیص تأییدشده دیگری هم‌پوشانی دارد.']], 422);
        return response()->json(['data' => $result['data']]);
    }

    private function employee(Request $request, int $id): PayrollEmployee
    {
        return PayrollEmployee::query()->where('business_id', $request->attributes->get('current_business')->id)->findOrFail($id);
    }

    private function invalid(array $fields): JsonResponse
    {
        return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات تخصیص آیتم حقوقی معتبر نیست.', 'fields' => $fields]], 422);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollEmployee;
use App\Models\PayrollEmployeeItemAssignment;
use App\Models\PayrollEmployeeTerm;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\PayrollRunLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PayrollRunController extends Controller
{
    public function periods(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        return response()->json(['data' => PayrollPeriod::query()->where('business_id', $businessId)->with('run')->orderByDesc('year')->orderByDesc('month')->paginate(50)]);
    }

    public function createPeriod(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:1300', 'max:1600'],
            'month' => ['required', 'integer', 'between:1,12'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);
        $period = PayrollPeriod::create([...$data, 'business_id' => $businessId, 'created_by_customer_id' => $request->user()->getAuthIdentifier()]);
        return response()->json(['data' => $period], 201);
    }

    public function runs(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        return response()->json(['data' => PayrollRun::query()->where('business_id', $businessId)->with(['period', 'lines'])->orderByDesc('id')->paginate(30)]);
    }

    public function calculate(Request $request, int $period): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $periodRecord = PayrollPeriod::query()->where('business_id', $businessId)->findOrFail($period);
        if ($periodRecord->status !== 'open') return response()->json(['error' => ['code' => 'PERIOD_NOT_OPEN', 'message' => 'دوره حقوقی باز نیست.']], 409);

        $run = DB::transaction(function () use ($request, $businessId, $periodRecord) {
            $lockedPeriod = PayrollPeriod::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($periodRecord->id);
            $current = PayrollRun::query()->where('business_id', $businessId)->where('payroll_period_id', $lockedPeriod->id)->lockForUpdate()->first();
            if ($current && $current->status !== 'draft') return null;

            $run = $current ?: PayrollRun::create([
                'business_id' => $businessId,
                'payroll_period_id' => $lockedPeriod->id,
                'run_number' => 'PAY-' . $lockedPeriod->year . str_pad((string) $lockedPeriod->month, 2, '0', STR_PAD_LEFT),
                'status' => 'draft',
                'created_by_customer_id' => $request->user()->getAuthIdentifier(),
            ]);
            $run->lines()->delete();
            $earnings = 0;
            $deductions = 0;
            $employeeCount = 0;
            $warnings = [];

            $employees = PayrollEmployee::query()->where('business_id', $businessId)->where('employment_status', 'active')->orderBy('id')->get();
            foreach ($employees as $employee) {
                $term = PayrollEmployeeTerm::query()->where('business_id', $businessId)->where('employee_id', $employee->id)
                    ->where('status', 'approved')->whereDate('effective_from', '<=', $lockedPeriod->ends_on)
                    ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $lockedPeriod->starts_on))
                    ->orderByDesc('effective_from')->first();
                if (!$term) { $warnings[] = ['employee_id' => $employee->id, 'code' => 'MISSING_APPROVED_TERM']; continue; }

                $employeeHasLine = false;
                if ($term->wage_basis === 'monthly' && $term->base_salary !== null) {
                    $amount = (int) $term->base_salary;
                    $this->line($businessId, $run, $employee->id, 'earning', 'BASE', 'حقوق پایه ماهانه', $amount, [
                        'term_id' => $term->id, 'wage_basis' => $term->wage_basis, 'base_salary' => $term->base_salary,
                        'effective_from' => $term->effective_from?->toDateString(), 'effective_until' => $term->effective_until?->toDateString(),
                    ]);
                    $earnings += $amount;
                    $employeeHasLine = true;
                } elseif (in_array($term->wage_basis, ['daily', 'hourly', 'piece', 'commission'], true)) {
                    $warnings[] = ['employee_id' => $employee->id, 'code' => 'ATTENDANCE_OR_PRODUCTION_INPUT_REQUIRED', 'wage_basis' => $term->wage_basis];
                    continue;
                } else {
                    $warnings[] = ['employee_id' => $employee->id, 'code' => 'INVALID_OR_UNSUPPORTED_WAGE_TERM'];
                    continue;
                }

                $assignments = PayrollEmployeeItemAssignment::query()->with('payrollItem')
                    ->where('business_id', $businessId)->where('employee_id', $employee->id)->where('status', 'approved')
                    ->whereDate('effective_from', '<=', $lockedPeriod->ends_on)
                    ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $lockedPeriod->starts_on))->get();
                foreach ($assignments as $assignment) {
                    if ($assignment->calculation_source === 'formula_reference' || $assignment->calculation_source === 'unit_rate') {
                        $warnings[] = ['employee_id' => $employee->id, 'assignment_id' => $assignment->id, 'code' => 'CALCULATION_ENGINE_NOT_READY'];
                        continue;
                    }
                    if ($assignment->frequency !== 'monthly') continue;
                    $amount = (int) ($assignment->amount ?? 0);
                    $isDeduction = $assignment->payrollItem?->item_type === 'deduction';
                    $type = $isDeduction ? 'deduction' : 'earning';
                    $this->line($businessId, $run, $employee->id, $type, $assignment->payrollItem?->item_code, $assignment->payrollItem?->title ?? 'آیتم حقوقی', $amount, [
                        'assignment_id' => $assignment->id, 'payroll_item_id' => $assignment->payroll_item_id,
                        'calculation_source' => $assignment->calculation_source, 'frequency' => $assignment->frequency,
                        'amount' => $assignment->amount, 'item_type' => $assignment->payrollItem?->item_type,
                    ]);
                    if ($isDeduction) $deductions += $amount; else $earnings += $amount;
                    $employeeHasLine = true;
                }
                if ($employeeHasLine) $employeeCount++;
            }

            $run->update([
                'employee_count' => $employeeCount,
                'total_earnings' => $earnings,
                'total_deductions' => $deductions,
                'total_net' => max(0, $earnings - $deductions),
                'calculation_warnings' => $warnings,
                'calculated_at' => now(),
                'status' => 'draft',
            ]);
            return $run->fresh(['period', 'lines']);
        });

        if (!$run) return response()->json(['error' => ['code' => 'PAYROLL_RUN_LOCKED', 'message' => 'اجرای حقوق از حالت پیش‌نویس خارج شده و قابل محاسبه مجدد نیست.']], 409);
        return response()->json(['data' => $run]);
    }

    private function line(int $businessId, PayrollRun $run, int $employeeId, string $type, ?string $code, string $description, int $amount, array $snapshot): void
    {
        PayrollRunLine::create([
            'business_id' => $businessId, 'payroll_run_id' => $run->id, 'employee_id' => $employeeId,
            'line_type' => $type, 'item_code' => $code, 'description' => $description,
            'quantity_milli' => 1000, 'unit_amount' => $amount, 'line_amount' => $amount,
            'source_snapshot' => $snapshot,
        ]);
    }
}
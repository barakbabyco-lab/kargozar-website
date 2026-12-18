<?php

namespace App\Http\Controllers\Api\V1\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollAttendanceRecord;
use App\Models\PayrollEmployee;
use App\Models\PayrollProductionRecord;
use App\Models\PayrollWorkSchedule;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class WorkRecordController extends Controller
{
    public function attendance(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = PayrollAttendanceRecord::query()->with('employee:id,employee_code,first_name,last_name')
            ->where('business_id', $businessId)->orderByDesc('work_date')->orderByDesc('id');
        if ($request->filled('employee_id')) $query->where('employee_id', $request->integer('employee_id'));
        if ($request->filled('from')) $query->whereDate('work_date', '>=', $request->query('from'));
        if ($request->filled('to')) $query->whereDate('work_date', '<=', $request->query('to'));
        if ($request->filled('status')) $query->where('status', $request->query('status'));
        return response()->json(['data' => $query->paginate(100)]);
    }

    public function storeAttendance(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validator = Validator::make($request->all(), [
            'employee_id' => ['required', 'integer'],
            'work_date' => ['required', 'date'],
            'scheduled_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'worked_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'overtime_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'late_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'early_leave_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'absence_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'paid_leave_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'unpaid_leave_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'arduous_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'day_type' => ['sometimes', Rule::in(['working', 'weekly_rest', 'official_holiday', 'shift_rest'])],
            'source' => ['sometimes', Rule::in(['manual', 'device_import', 'excel_import', 'module_sync'])],
            'source_reference' => ['nullable', 'string', 'max:120'],
            'override_reason' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'business_id' => ['prohibited'], 'status' => ['prohibited'],
            'approved_by_customer_id' => ['prohibited'],
        ]);
        if ($validator->fails()) return $this->invalid($validator->errors()->toArray());
        $data = $validator->validated();
        if (!PayrollEmployee::query()->where('business_id', $businessId)->whereKey($data['employee_id'])->exists()) {
            return $this->invalid(['employee_id' => ['پرسنل متعلق به این کسب‌وکار نیست.']]);
        }
        $day = (string) Carbon::parse($data['work_date'])->dayOfWeekIso;
        $schedule = PayrollWorkSchedule::query()->where('business_id', $businessId)
            ->where('employee_id', $data['employee_id'])->where('status', 'approved')
            ->whereDate('effective_from', '<=', $data['work_date'])
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $data['work_date']))
            ->orderByDesc('effective_from')->first();
        if (!array_key_exists('scheduled_minutes', $data)) {
            if (!$schedule || !isset($schedule->weekly_rules[$day])) {
                return $this->invalid(['scheduled_minutes' => ['برای این روز برنامه کاری تأییدشده وجود ندارد؛ دقایق موظفی باید از برنامه معتبر تأمین شود.']]);
            }
            $data['scheduled_minutes'] = (int) $schedule->weekly_rules[$day]['minutes'];
        } elseif ($schedule && isset($schedule->weekly_rules[$day])
            && (int) $data['scheduled_minutes'] !== (int) $schedule->weekly_rules[$day]['minutes']
            && empty($data['override_reason'])) {
            return $this->invalid(['override_reason' => ['تغییر دقایق موظفی نسبت به برنامه مصوب نیازمند ذکر علت است.']]);
        }
        $allocated = (int) ($data['worked_minutes'] ?? 0) + (int) ($data['absence_minutes'] ?? 0)
            + (int) ($data['paid_leave_minutes'] ?? 0) + (int) ($data['unpaid_leave_minutes'] ?? 0);
        if ($allocated > (int) $data['scheduled_minutes']) {
            return $this->invalid(['worked_minutes' => ['مجموع کارکرد، غیبت و مرخصی نباید از دقایق برنامه‌ریزی‌شده بیشتر شود.']]);
        }
        if ((int) ($data['arduous_minutes'] ?? 0) > (int) $data['worked_minutes'] + (int) ($data['overtime_minutes'] ?? 0)) {
            return $this->invalid(['arduous_minutes' => ['دقایق کار سخت نمی‌تواند از کل دقایق کارکرد بیشتر باشد.']]);
        }
        if (($data['source'] ?? 'manual') === 'manual' && empty($data['override_reason'])) {
            return $this->invalid(['override_reason' => ['برای ثبت دستی یا اصلاح کارکرد، ذکر علت الزامی است.']]);
        }
        try {
            $record = PayrollAttendanceRecord::create([
                ...$data, 'business_id' => $businessId, 'status' => 'draft',
                'created_by_customer_id' => $request->user()->getAuthIdentifier(),
            ]);
        } catch (\Illuminate\Database\QueryException $exception) {
            $duplicate = PayrollAttendanceRecord::query()->where('business_id', $businessId)
                ->where('employee_id', $data['employee_id'])->whereDate('work_date', $data['work_date'])->exists();
            if ($duplicate) {
                return response()->json(['error' => ['code' => 'ATTENDANCE_DAY_EXISTS', 'message' => 'برای این پرسنل در این تاریخ قبلاً رکورد کارکرد ثبت شده است.']], 409);
            }
            throw $exception;
        }
        return response()->json(['data' => $record->load('employee:id,employee_code,first_name,last_name')], 201);
    }

    public function approveAttendance(Request $request, int $record): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $result = DB::transaction(function () use ($request, $businessId, $record) {
            $row = PayrollAttendanceRecord::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($record);
            if ($row->status !== 'draft') return null;
            $row->update(['status' => 'approved', 'approved_by_customer_id' => $request->user()->getAuthIdentifier(), 'approved_at' => now()]);
            return $row->refresh()->load('employee:id,employee_code,first_name,last_name');
        });
        if (!$result) return response()->json(['error' => ['code' => 'ATTENDANCE_NOT_DRAFT', 'message' => 'فقط رکورد پیش‌نویس قابل تأیید است.']], 409);
        return response()->json(['data' => $result]);
    }

    public function production(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = PayrollProductionRecord::query()->with('employee:id,employee_code,first_name,last_name')
            ->where('business_id', $businessId)->orderByDesc('work_date')->orderByDesc('id');
        if ($request->filled('employee_id')) $query->where('employee_id', $request->integer('employee_id'));
        if ($request->filled('from')) $query->whereDate('work_date', '>=', $request->query('from'));
        if ($request->filled('to')) $query->whereDate('work_date', '<=', $request->query('to'));
        if ($request->filled('status')) $query->where('status', $request->query('status'));
        return response()->json(['data' => $query->paginate(100)]);
    }

    public function storeProduction(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validator = Validator::make($request->all(), [
            'employee_id' => ['required', 'integer'], 'work_date' => ['required', 'date'],
            'product_code' => ['nullable', 'string', 'max:80'], 'product_title' => ['required', 'string', 'max:190'],
            'operation_code' => ['nullable', 'string', 'max:80'], 'operation_title' => ['nullable', 'string', 'max:190'],
            'work_order_reference' => ['nullable', 'string', 'max:100'],
            'accepted_quantity' => ['required', 'numeric', 'min:0', 'max:999999999.999'],
            'rejected_quantity' => ['sometimes', 'numeric', 'min:0', 'max:999999999.999'],
            'unit_rate' => ['required', 'integer', 'min:0'], 'source' => ['sometimes', Rule::in(['manual', 'device_import', 'excel_import', 'module_sync'])],
            'source_reference' => ['nullable', 'string', 'max:120'], 'notes' => ['nullable', 'string', 'max:3000'],
            'business_id' => ['prohibited'], 'status' => ['prohibited'], 'calculated_amount' => ['prohibited'],
            'approved_by_customer_id' => ['prohibited'],
        ]);
        if ($validator->fails()) return $this->invalid($validator->errors()->toArray());
        $data = $validator->validated();
        if (!PayrollEmployee::query()->where('business_id', $businessId)->whereKey($data['employee_id'])->exists()) {
            return $this->invalid(['employee_id' => ['پرسنل متعلق به این کسب‌وکار نیست.']]);
        }
        $amount = (int) round((float) $data['accepted_quantity'] * (int) $data['unit_rate']);
        if ($amount > 9000000000000000) return $this->invalid(['accepted_quantity' => ['مبلغ محاسبه‌شده خارج از محدوده مجاز است.']]);
        try {
            $record = PayrollProductionRecord::create([
                ...$data, 'business_id' => $businessId, 'calculated_amount' => $amount,
                'status' => 'draft', 'created_by_customer_id' => $request->user()->getAuthIdentifier(),
            ]);
        } catch (\Illuminate\Database\QueryException $exception) {
            $duplicate = !empty($data['source_reference']) && PayrollProductionRecord::query()
                ->where('business_id', $businessId)->where('source_reference', $data['source_reference'])->exists();
            if ($duplicate) {
                return response()->json(['error' => ['code' => 'PRODUCTION_SOURCE_EXISTS', 'message' => 'این رکورد منبع قبلاً وارد شده است.']], 409);
            }
            throw $exception;
        }
        return response()->json(['data' => $record->load('employee:id,employee_code,first_name,last_name')], 201);
    }

    public function approveProduction(Request $request, int $record): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $result = DB::transaction(function () use ($request, $businessId, $record) {
            $row = PayrollProductionRecord::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($record);
            if ($row->status !== 'draft') return null;
            $row->update(['status' => 'approved', 'approved_by_customer_id' => $request->user()->getAuthIdentifier(), 'approved_at' => now()]);
            return $row->refresh()->load('employee:id,employee_code,first_name,last_name');
        });
        if (!$result) return response()->json(['error' => ['code' => 'PRODUCTION_NOT_DRAFT', 'message' => 'فقط رکورد پیش‌نویس قابل تأیید است.']], 409);
        return response()->json(['data' => $result]);
    }

    private function invalid(array $fields): JsonResponse
    {
        return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات کارکرد یا تولید معتبر نیست.', 'fields' => $fields]], 422);
    }
}
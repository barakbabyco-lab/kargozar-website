<?php

namespace App\Http\Controllers\Api\V1\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollEmployee;
use App\Models\PayrollWorkSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WorkScheduleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = PayrollWorkSchedule::query()->with('employee:id,employee_code,first_name,last_name')
            ->where('business_id', $businessId)->orderByDesc('effective_from');
        if ($request->filled('employee_id')) $query->where('employee_id', $request->integer('employee_id'));
        if ($request->filled('status')) $query->where('status', $request->query('status'));
        return response()->json(['data' => $query->paginate(100)]);
    }

    public function store(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validator = Validator::make($request->all(), [
            'employee_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:150'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'weekly_rules' => ['required', 'array'],
            'weekly_rules.*' => ['array'],
            'weekly_rules.*.working' => ['required', 'boolean'],
            'weekly_rules.*.minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'weekly_rules.*.start' => ['nullable', 'date_format:H:i'],
            'weekly_rules.*.end' => ['nullable', 'date_format:H:i'],
            'daily_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'business_id' => ['prohibited'], 'status' => ['prohibited'],
            'approved_by_customer_id' => ['prohibited'],
        ]);
        if ($validator->fails()) return $this->invalid($validator->errors()->toArray());
        $data = $validator->validated();
        if (!PayrollEmployee::query()->where('business_id', $businessId)->whereKey($data['employee_id'])->exists()) {
            return $this->invalid(['employee_id' => ['پرسنل متعلق به این کسب‌وکار نیست.']]);
        }
        $allowedDays = ['1','2','3','4','5','6','7'];
        if (array_diff(array_keys($data['weekly_rules']), $allowedDays) || array_diff($allowedDays, array_keys($data['weekly_rules']))) {
            return $this->invalid(['weekly_rules' => ['برای هر هفت روز هفته، از کلید ۱ تا ۷، وضعیت روز کاری و دقایق آن را مشخص کنید.']]);
        }
        $schedule = PayrollWorkSchedule::create([
            ...$data, 'business_id' => $businessId, 'status' => 'draft',
            'created_by_customer_id' => $request->user()->getAuthIdentifier(),
        ]);
        return response()->json(['data' => $schedule->load('employee:id,employee_code,first_name,last_name')], 201);
    }

    public function approve(Request $request, int $schedule): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $result = DB::transaction(function () use ($request, $businessId, $schedule) {
            $employeeId = PayrollWorkSchedule::query()->where('business_id', $businessId)->whereKey($schedule)->value('employee_id');
            if (!$employeeId) abort(404);
            PayrollEmployee::query()->where('business_id', $businessId)->whereKey($employeeId)->lockForUpdate()->firstOrFail();
            $row = PayrollWorkSchedule::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($schedule);
            if ($row->status !== 'draft') return ['conflict' => true];
            $overlap = PayrollWorkSchedule::query()->where('business_id', $businessId)
                ->where('employee_id', $row->employee_id)->where('status', 'approved')
                ->whereDate('effective_from', '<=', $row->effective_until ?? '9999-12-31')
                ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $row->effective_from))
                ->exists();
            if ($overlap) return ['overlap' => true];
            $row->update([
                'status' => 'approved',
                'approved_by_customer_id' => $request->user()->getAuthIdentifier(),
                'approved_at' => now(),
            ]);
            return ['data' => $row->refresh()->load('employee:id,employee_code,first_name,last_name')];
        });
        if (isset($result['conflict'])) return response()->json(['error' => ['code' => 'SCHEDULE_NOT_DRAFT', 'message' => 'فقط برنامه پیش‌نویس قابل تأیید است.']], 409);
        if (isset($result['overlap'])) return response()->json(['error' => ['code' => 'SCHEDULE_DATE_OVERLAP', 'message' => 'بازه برنامه با برنامه تأییدشده دیگری هم‌پوشانی دارد.']], 422);
        return response()->json(['data' => $result['data']]);
    }

    private function invalid(array $fields): JsonResponse
    {
        return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات برنامه کاری معتبر نیست.', 'fields' => $fields]], 422);
    }
}
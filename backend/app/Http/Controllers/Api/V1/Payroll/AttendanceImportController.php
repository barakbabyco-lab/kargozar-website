<?php

namespace App\Http\Controllers\Api\V1\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollAttendanceImportBatch;
use App\Models\PayrollAttendanceRecord;
use App\Models\PayrollEmployee;
use App\Models\PayrollWorkSchedule;
use App\Services\Payroll\AttendanceSpreadsheetReader;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AttendanceImportController extends Controller
{
    public function preview(Request $request): JsonResponse
    {
        if ($request->hasFile('file')) {
            try {
                $rows = (new AttendanceSpreadsheetReader())->read($request->file('file'));
                $request->merge(['rows' => $rows, 'source_name' => $request->file('file')->getClientOriginalName()]);
            } catch (\Throwable $exception) {
                return response()->json(['error' => [
                    'code' => 'IMPORT_FILE_INVALID',
                    'message' => $exception->getMessage(),
                ]], 422);
            }
        }
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validator = Validator::make($request->all(), [
            'source_name' => ['nullable', 'string', 'max:190'],
            'file' => ['nullable', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
            'rows' => ['required', 'array', 'min:1', 'max:2000'],
            'rows.*.employee_code' => ['required', 'string', 'max:40'],
            'rows.*.work_date' => ['required', 'date'],
            'rows.*.worked_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'rows.*.overtime_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'rows.*.late_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'rows.*.early_leave_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'rows.*.absence_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'rows.*.paid_leave_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'rows.*.unpaid_leave_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'rows.*.arduous_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
        ]);
        if ($validator->fails()) return response()->json(['error' => ['code' => 'IMPORT_VALIDATION_ERROR', 'fields' => $validator->errors()]], 422);
        $input = $validator->validated();
        $normalized = [];
        $seen = [];
        foreach ($input['rows'] as $index => $row) {
            $employee = PayrollEmployee::query()->where('business_id', $businessId)
                ->where('employee_code', $row['employee_code'])->first();
            $date = Carbon::parse($row['work_date'])->toDateString();
            $key = ($row['employee_code'] . '|' . $date);
            $errors = [];
            if (!$employee) $errors[] = 'کد پرسنلی در این کسب‌وکار یافت نشد.';
            if (isset($seen[$key])) $errors[] = 'این پرسنل و تاریخ در فایل تکراری است.';
            $seen[$key] = true;
            if ($employee && PayrollAttendanceRecord::query()->where('business_id', $businessId)
                ->where('employee_id', $employee->id)->whereDate('work_date', $date)->exists()) {
                $errors[] = 'برای این پرسنل و تاریخ قبلاً رکورد کارکرد ثبت شده است.';
            }
            $scheduled = null;
            if ($employee) {
                $schedule = PayrollWorkSchedule::query()->where('business_id', $businessId)
                    ->where('employee_id', $employee->id)->where('status', 'approved')
                    ->whereDate('effective_from', '<=', $date)
                    ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $date))
                    ->orderByDesc('effective_from')->first();
                $day = (string) Carbon::parse($date)->dayOfWeekIso;
                if (!$schedule || !isset($schedule->weekly_rules[$day])) $errors[] = 'برنامه کاری تأییدشده برای این روز وجود ندارد.';
                else $scheduled = (int) $schedule->weekly_rules[$day]['minutes'];
            }
            $worked = (int) $row['worked_minutes'];
            $absence = (int) ($row['absence_minutes'] ?? 0);
            $paid = (int) ($row['paid_leave_minutes'] ?? 0);
            $unpaid = (int) ($row['unpaid_leave_minutes'] ?? 0);
            if ($scheduled !== null && $worked + $absence + $paid + $unpaid > $scheduled) $errors[] = 'مجموع کارکرد، غیبت و مرخصی از دقایق موظفی بیشتر است.';
            $arduous = (int) ($row['arduous_minutes'] ?? 0);
            if ($arduous > $worked + (int) ($row['overtime_minutes'] ?? 0)) $errors[] = 'دقایق کار سخت از کل کارکرد بیشتر است.';
            $normalized[] = [
                'row_number' => $index + 2, 'employee_id' => $employee?->id,
                'employee_code' => $row['employee_code'], 'work_date' => $date,
                'scheduled_minutes' => $scheduled, 'worked_minutes' => $worked,
                'overtime_minutes' => (int) ($row['overtime_minutes'] ?? 0),
                'late_minutes' => (int) ($row['late_minutes'] ?? 0),
                'early_leave_minutes' => (int) ($row['early_leave_minutes'] ?? 0),
                'absence_minutes' => $absence, 'paid_leave_minutes' => $paid,
                'unpaid_leave_minutes' => $unpaid, 'arduous_minutes' => $arduous,
                'errors' => $errors, 'valid' => count($errors) === 0,
            ];
        }
        $hash = hash('sha256', json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $batch = PayrollAttendanceImportBatch::firstOrCreate(
            ['business_id' => $businessId, 'content_hash' => $hash],
            [
                'source_name' => $input['source_name'] ?? null, 'status' => 'previewed',
                'row_count' => count($normalized), 'valid_count' => count(array_filter($normalized, fn ($r) => $r['valid'])),
                'invalid_count' => count(array_filter($normalized, fn ($r) => !$r['valid'])),
                'rows' => $normalized, 'created_by_customer_id' => $request->user()->getAuthIdentifier(),
            ]
        );
        return response()->json(['data' => $batch, 'summary' => [
            'total' => count($normalized), 'valid' => $batch->valid_count, 'invalid' => $batch->invalid_count,
            'already_previewed' => !$batch->wasRecentlyCreated,
        ]], $batch->wasRecentlyCreated ? 201 : 200);
    }

    public function commit(Request $request, int $batch): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $result = DB::transaction(function () use ($businessId, $batch) {
            $row = PayrollAttendanceImportBatch::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($batch);
            if ($row->status === 'committed') return ['conflict' => 'این فایل قبلاً ثبت شده است.'];
            if ($row->invalid_count > 0) return ['invalid' => true];
            foreach ($row->rows as $item) {
                $employee = PayrollEmployee::query()->where('business_id', $businessId)->whereKey($item['employee_id'])->first();
                if (!$employee || PayrollAttendanceRecord::query()->where('business_id', $businessId)
                    ->where('employee_id', $item['employee_id'])->whereDate('work_date', $item['work_date'])->exists()) {
                    return ['conflict' => 'اطلاعات از زمان پیش‌نمایش تغییر کرده است؛ فایل را دوباره پیش‌نمایش کنید.'];
                }
                PayrollAttendanceRecord::create([
                    'business_id' => $businessId, 'employee_id' => $item['employee_id'],
                    'work_date' => $item['work_date'], 'scheduled_minutes' => $item['scheduled_minutes'],
                    'worked_minutes' => $item['worked_minutes'], 'overtime_minutes' => $item['overtime_minutes'],
                    'late_minutes' => $item['late_minutes'], 'early_leave_minutes' => $item['early_leave_minutes'],
                    'absence_minutes' => $item['absence_minutes'], 'paid_leave_minutes' => $item['paid_leave_minutes'],
                    'unpaid_leave_minutes' => $item['unpaid_leave_minutes'], 'arduous_minutes' => $item['arduous_minutes'],
                    'source' => 'excel_import', 'source_reference' => 'attendance-import:' . $row->id . ':' . $item['row_number'],
                    'status' => 'draft', 'notes' => 'ورود گروهی؛ نیازمند تأیید مسئول حقوق و دستمزد.',
                    'created_by_customer_id' => $row->created_by_customer_id,
                ]);
            }
            $row->update(['status' => 'committed', 'committed_at' => now()]);
            return ['data' => $row->refresh()];
        });
        if (isset($result['conflict'])) return response()->json(['error' => ['code' => 'IMPORT_ALREADY_COMMITTED', 'message' => $result['conflict']]], 409);
        if (isset($result['invalid'])) return response()->json(['error' => ['code' => 'IMPORT_HAS_INVALID_ROWS', 'message' => 'تا رفع خطاهای تمام ردیف‌ها، ثبت گروهی مجاز نیست.']], 422);
        return response()->json(['data' => $result['data']]);
    }
}
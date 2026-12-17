<?php

namespace App\Http\Controllers\Api\V1\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PayrollEmployee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = PayrollEmployee::query()->where('business_id', $businessId)->orderBy('employee_code');
        if ($request->filled('q')) {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim((string) $request->query('q'))).'%';
            $query->where(fn ($builder) => $builder->where('employee_code', 'like', $term)
                ->orWhere('first_name', 'like', $term)->orWhere('last_name', 'like', $term)
                ->orWhere('national_id', 'like', $term));
        }
        if ($request->filled('status')) {
            $query->where('employment_status', $request->query('status'));
        }
        return response()->json(['data' => $query->paginate(min(100, max(1, $request->integer('per_page', 25))))]);
    }

    public function store(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validator = Validator::make($request->all(), $this->rules($businessId));
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->toArray());
        }
        $data = $validator->validated();
        $employee = DB::transaction(function () use ($businessId, $data): PayrollEmployee {
            // Serialize code allocation per business. Ignore client-supplied employee_code.
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();
            $last = PayrollEmployee::withTrashed()->where('business_id', $businessId)
                ->orderByDesc('id')->value('employee_code');
            $sequence = $last && preg_match('/^(?:EMP-)?(\d+)$/', $last, $match) ? (int) $match[1] + 1
                : PayrollEmployee::withTrashed()->where('business_id', $businessId)->count() + 1;
            do {
                $code = 'EMP-'.str_pad((string) $sequence++, 6, '0', STR_PAD_LEFT);
            } while (PayrollEmployee::withTrashed()->where('business_id', $businessId)->where('employee_code', $code)->exists());
            return PayrollEmployee::create([...$data, 'business_id' => $businessId, 'employee_code' => $code]);
        });
        return response()->json(['data' => $employee], 201);
    }

    public function show(Request $request, int $employee): JsonResponse
    {
        return response()->json(['data' => $this->findForBusiness($request, $employee)]);
    }

    public function update(Request $request, int $employee): JsonResponse
    {
        $record = $this->findForBusiness($request, $employee);
        $validator = Validator::make($request->all(), $this->rules((int) $record->business_id, true));
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->toArray());
        }
        $data = $validator->validated();
        unset($data['employee_code'], $data['business_id']);
        $record->update($data);
        return response()->json(['data' => $record->refresh()]);
    }

    public function destroy(Request $request, int $employee): JsonResponse
    {
        $record = $this->findForBusiness($request, $employee);
        $record->delete();
        return response()->json(['data' => ['id' => $record->id, 'deleted' => true]]);
    }

    private function findForBusiness(Request $request, int $id): PayrollEmployee
    {
        return PayrollEmployee::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->findOrFail($id);
    }

    private function rules(int $businessId, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';
        return [
            'first_name' => [$required, 'string', 'min:1', 'max:100'],
            'last_name' => [$required, 'string', 'min:1', 'max:100'],
            'national_id' => ['sometimes', 'nullable', 'string', 'max:20',
                Rule::unique('payroll_employees', 'national_id')->where('business_id', $businessId)->ignore(request()->route('employee'))],
            'birth_date' => ['sometimes', 'nullable', 'date'],
            'mobile' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'nullable', 'email', 'max:191'],
            'employment_type' => ['sometimes', Rule::in(['permanent', 'fixed_term', 'project', 'hourly', 'piece_rate', 'commission', 'negotiated'])],
            'employment_status' => ['sometimes', Rule::in(['active', 'suspended', 'terminated'])],
            'hire_date' => ['sometimes', 'nullable', 'date'],
            'termination_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:hire_date'],
            'job_title' => ['sometimes', 'nullable', 'string', 'max:150'],
            'department' => ['sometimes', 'nullable', 'string', 'max:150'],
            'workshop' => ['sometimes', 'nullable', 'string', 'max:150'],
            'project_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'cost_center_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'bank_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'account_number' => ['sometimes', 'nullable', 'string', 'max:64'],
            'sheba' => ['sometimes', 'nullable', 'string', 'max:32'],
            'address' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'employee_code' => ['prohibited'],
            'business_id' => ['prohibited'],
        ];
    }

    private function validationError(array $fields): JsonResponse
    {
        return response()->json(['error' => [
            'code' => 'VALIDATION_ERROR',
            'message' => 'اطلاعات پرونده پرسنلی معتبر نیست.',
            'fields' => $fields,
        ]], 422);
    }
}

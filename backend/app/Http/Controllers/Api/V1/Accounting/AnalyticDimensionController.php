<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AnalyticDimensionController extends Controller
{
    private function config(string $kind): array
    {
        return match ($kind) {
            'cost-centers' => ['business_cost_centers', 'مرکز هزینه'],
            'projects' => ['business_projects', 'پروژه'],
            default => abort(404),
        };
    }

    private function businessId(Request $request): int
    {
        return (int) $request->attributes->get('current_business')->id;
    }

    public function index(Request $request, string $kind): JsonResponse
    {
        [$table] = $this->config($kind);
        $rows = DB::table($table)->where('business_id', $this->businessId($request))
            ->orderBy('code')->paginate(100);

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, string $kind): JsonResponse
    {
        [$table, $label] = $this->config($kind);
        $rules = [
            'code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'min:2', 'max:191'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
        if ($kind === 'cost-centers') {
            $rules['is_active'] = ['sometimes', 'boolean'];
        } else {
            $rules['starts_on'] = ['nullable', 'date'];
            $rules['ends_on'] = ['nullable', 'date', 'after_or_equal:starts_on'];
            $rules['status'] = ['sometimes', 'in:active,paused,completed,cancelled'];
        }
        $validated = Validator::make($request->all(), $rules);
        if ($validated->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات '.$label.' معتبر نیست.', 'details' => $validated->errors()]], 422);
        }

        $businessId = $this->businessId($request);
        $data = $validated->validated();
        if (DB::table($table)->where('business_id', $businessId)->where('code', $data['code'])->exists()) {
            return response()->json(['error' => ['code' => 'ANALYTIC_CODE_EXISTS', 'message' => 'کد '.$label.' تکراری است.']], 409);
        }
        $now = now();
        $id = DB::table($table)->insertGetId([
            ...$data,
            'business_id' => $businessId,
            ...($kind === 'cost-centers' ? ['is_active' => $data['is_active'] ?? true] : ['status' => $data['status'] ?? 'active']),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json(['data' => DB::table($table)->where('id', $id)->first()], 201);
    }

    public function update(Request $request, string $kind, int $dimension): JsonResponse
    {
        [$table, $label] = $this->config($kind);
        $businessId = $this->businessId($request);
        $record = DB::table($table)->where('business_id', $businessId)->where('id', $dimension)->first();
        if (! $record) abort(404);

        $rules = [
            'code' => ['sometimes', 'required', 'string', 'max:32'],
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:191'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
        if ($kind === 'cost-centers') {
            $rules['is_active'] = ['sometimes', 'boolean'];
        } else {
            $rules['starts_on'] = ['sometimes', 'nullable', 'date'];
            $rules['ends_on'] = ['sometimes', 'nullable', 'date', 'after_or_equal:starts_on'];
            $rules['status'] = ['sometimes', 'in:active,paused,completed,cancelled'];
        }
        $validated = Validator::make($request->all(), $rules);
        if ($validated->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات '.$label.' معتبر نیست.', 'details' => $validated->errors()]], 422);
        }
        $data = $validated->validated();
        if (isset($data['code']) && DB::table($table)->where('business_id', $businessId)->where('code', $data['code'])->where('id', '<>', $dimension)->exists()) {
            return response()->json(['error' => ['code' => 'ANALYTIC_CODE_EXISTS', 'message' => 'کد '.$label.' تکراری است.']], 409);
        }
        if ($data) {
            $data['updated_at'] = now();
            DB::table($table)->where('id', $dimension)->update($data);
        }

        return response()->json(['data' => DB::table($table)->where('id', $dimension)->first()]);
    }

    public function destroy(Request $request, string $kind, int $dimension): JsonResponse
    {
        [$table, $label] = $this->config($kind);
        $record = DB::table($table)->where('business_id', $this->businessId($request))->where('id', $dimension)->first();
        if (! $record) abort(404);

        $column = $kind === 'cost-centers' ? 'cost_center_id' : 'project_id';
        if (DB::table('journal_entry_lines')->where($column, $dimension)->exists()) {
            return response()->json(['error' => ['code' => 'ANALYTIC_DIMENSION_IN_USE', 'message' => 'این '.$label.' در اسناد حسابداری استفاده شده و قابل حذف نیست.']], 409);
        }

        DB::table($table)->where('id', $dimension)->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }
}

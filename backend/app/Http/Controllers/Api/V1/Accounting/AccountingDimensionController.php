<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessCostCenter;
use App\Models\BusinessProject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountingDimensionController extends Controller
{
    private function businessId(Request $request): int
    {
        return (int) $request->attributes->get('current_business')->id;
    }

    public function costCenters(Request $request): JsonResponse
    {
        $rows = BusinessCostCenter::query()->where('business_id', $this->businessId($request))
            ->orderBy('code')->get();
        return response()->json(['data' => $rows]);
    }

    public function storeCostCenter(Request $request): JsonResponse
    {
        $businessId = $this->businessId($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', Rule::unique('business_cost_centers')->where('business_id', $businessId)],
            'name' => ['required', 'string', 'max:191'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $row = BusinessCostCenter::create([...$data, 'business_id' => $businessId]);
        return response()->json(['data' => $row], 201);
    }

    public function updateCostCenter(Request $request, int $id): JsonResponse
    {
        $businessId = $this->businessId($request);
        $row = BusinessCostCenter::query()->where('business_id', $businessId)->findOrFail($id);
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:32', Rule::unique('business_cost_centers')->where('business_id', $businessId)->ignore($row->id)],
            'name' => ['sometimes', 'required', 'string', 'max:191'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $row->update($data);
        return response()->json(['data' => $row->fresh()]);
    }

    public function deleteCostCenter(Request $request, int $id): JsonResponse
    {
        $row = BusinessCostCenter::query()->where('business_id', $this->businessId($request))->findOrFail($id);
        if (DB::table('journal_entry_lines')->where('cost_center_id', $row->id)->exists()) {
            return response()->json(['error' => ['code' => 'COST_CENTER_IN_USE', 'message' => 'مرکز هزینه در اسناد حسابداری استفاده شده و قابل حذف نیست.']], 409);
        }
        $row->delete();
        return response()->json(['data' => ['deleted' => true]]);
    }

    public function projects(Request $request): JsonResponse
    {
        $rows = BusinessProject::query()->where('business_id', $this->businessId($request))
            ->orderBy('code')->get();
        return response()->json(['data' => $rows]);
    }

    public function storeProject(Request $request): JsonResponse
    {
        $businessId = $this->businessId($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', Rule::unique('business_projects')->where('business_id', $businessId)],
            'name' => ['required', 'string', 'max:191'],
            'status' => ['sometimes', Rule::in(['active', 'completed', 'archived'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
        $row = BusinessProject::create([...$data, 'business_id' => $businessId]);
        return response()->json(['data' => $row], 201);
    }

    public function updateProject(Request $request, int $id): JsonResponse
    {
        $businessId = $this->businessId($request);
        $row = BusinessProject::query()->where('business_id', $businessId)->findOrFail($id);
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:32', Rule::unique('business_projects')->where('business_id', $businessId)->ignore($row->id)],
            'name' => ['sometimes', 'required', 'string', 'max:191'],
            'status' => ['sometimes', Rule::in(['active', 'completed', 'archived'])],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:start_date'],
        ]);
        $row->update($data);
        return response()->json(['data' => $row->fresh()]);
    }

    public function deleteProject(Request $request, int $id): JsonResponse
    {
        $row = BusinessProject::query()->where('business_id', $this->businessId($request))->findOrFail($id);
        if (DB::table('journal_entry_lines')->where('project_id', $row->id)->exists()) {
            return response()->json(['error' => ['code' => 'PROJECT_IN_USE', 'message' => 'پروژه در اسناد حسابداری استفاده شده و قابل حذف نیست.']], 409);
        }
        $row->delete();
        return response()->json(['data' => ['deleted' => true]]);
    }
}

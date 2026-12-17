<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Services\Accounting\AccountingAccessService;
use App\Services\Accounting\XlsxWorkbook;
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

    public function costCenterReport(Request $request, AccountingAccessService $access): JsonResponse
    {
        return $this->report($request, 'cost-centers', $access);
    }

    public function projectReport(Request $request, AccountingAccessService $access): JsonResponse
    {
        return $this->report($request, 'projects', $access);
    }

    public function exportCostCenterReportXlsx(Request $request, AccountingAccessService $access, XlsxWorkbook $workbook)
    {
        return $this->exportDimensionReport($request, 'cost-centers', $access, $workbook);
    }

    public function exportProjectReportXlsx(Request $request, AccountingAccessService $access, XlsxWorkbook $workbook)
    {
        return $this->exportDimensionReport($request, 'projects', $access, $workbook);
    }

    private function exportDimensionReport(Request $request, string $dimension, AccountingAccessService $access, XlsxWorkbook $workbook)
    {
        $payload = $this->report($request, $dimension, $access)->getData(true);
        $rows = [];
        foreach (($payload['data'] ?? []) as $item) {
            foreach (($item['accounts'] ?? []) as $account) {
                $rows[] = [
                    $item['code'] ?? '',
                    $item['name'] ?? '',
                    $account['account_code'] ?? '',
                    $account['account_name'] ?? '',
                    $account['debit_total'] ?? '0',
                    $account['credit_total'] ?? '0',
                    $account['net_balance'] ?? '0',
                ];
            }
        }

        $title = $dimension === 'projects' ? 'گزارش پروژه‌ها' : 'گزارش مراکز هزینه';
        $binary = $workbook->make($title, ['کد', 'عنوان', 'کد حساب', 'عنوان حساب', 'بدهکار', 'بستانکار', 'مانده خالص'], $rows, [4, 5, 6]);
        $filename = $dimension . '-' . now()->format('Ymd-His') . '.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8' . "''" . rawurlencode($filename),
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function report(Request $request, string $dimension, AccountingAccessService $access): JsonResponse
    {
        $config = match ($dimension) {
            'cost-centers' => ['table' => 'business_cost_centers', 'column' => 'cost_center_id', 'label' => 'مرکز هزینه'],
            'projects' => ['table' => 'business_projects', 'column' => 'project_id', 'label' => 'پروژه'],
            default => abort(404),
        };
        $businessId = $this->businessId($request);
        $filters = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'account_id' => ['nullable', 'integer', Rule::exists('business_accounts', 'id')->where('business_id', $businessId)],
        ]);

        $query = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->join('business_accounts as accounts', 'accounts.id', '=', 'lines.business_account_id')
            ->join($config['table'].' as dimensions', 'dimensions.id', '=', 'lines.'.$config['column'])
            ->where('entries.business_id', $businessId)
            ->where('entries.status', 'posted')
            ->where('dimensions.business_id', $businessId)
            ->where('accounts.business_id', $businessId)
            ->whereNotNull('lines.'.$config['column']);
        if (! empty($filters['from_date'])) {
            $query->whereDate('entries.entry_date', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->whereDate('entries.entry_date', '<=', $filters['to_date']);
        }
        $allowedAccountIds = $access->selectedAccountIds($request);
        if ($allowedAccountIds !== null) {
            $query->whereIn('lines.business_account_id', $allowedAccountIds);
        }
        $allowedDocumentIds = $access->selectedDocumentIds($request);
        if ($allowedDocumentIds !== null) {
            $query->whereIn('entries.id', $allowedDocumentIds);
        }
        if (! empty($filters['account_id'])) {
            abort_unless($access->canAccessAccount($request, (int) $filters['account_id']), 404);
            $query->where('lines.business_account_id', $filters['account_id']);
        }

        $rows = $query->select([
                'dimensions.id as dimension_id', 'dimensions.code as dimension_code',
                'dimensions.name as dimension_name', 'accounts.id as account_id',
                'accounts.code as account_code', 'accounts.name as account_name',
            ])
            ->selectRaw('COALESCE(SUM(lines.debit), 0) as debit_total')
            ->selectRaw('COALESCE(SUM(lines.credit), 0) as credit_total')
            ->groupBy('dimensions.id', 'dimensions.code', 'dimensions.name', 'accounts.id', 'accounts.code', 'accounts.name')
            ->orderBy('dimensions.code')->orderBy('accounts.code')->get();

        $data = $rows->groupBy('dimension_id')->map(function ($items): array {
            $first = $items->first();
            $debit = round($items->sum(fn ($row): float => (float) $row->debit_total), 2);
            $credit = round($items->sum(fn ($row): float => (float) $row->credit_total), 2);
            return [
                'id' => (int) $first->dimension_id,
                'code' => $first->dimension_code,
                'name' => $first->dimension_name,
                'debit_total' => number_format($debit, 2, '.', ''),
                'credit_total' => number_format($credit, 2, '.', ''),
                'net_balance' => number_format($debit - $credit, 2, '.', ''),
                'accounts' => $items->map(fn ($row): array => [
                    'account_id' => (int) $row->account_id,
                    'account_code' => $row->account_code,
                    'account_name' => $row->account_name,
                    'debit_total' => number_format((float) $row->debit_total, 2, '.', ''),
                    'credit_total' => number_format((float) $row->credit_total, 2, '.', ''),
                    'net_balance' => number_format((float) $row->debit_total - (float) $row->credit_total, 2, '.', ''),
                ])->values(),
            ];
        })->values();

        $debitTotal = round($rows->sum(fn ($row): float => (float) $row->debit_total), 2);
        $creditTotal = round($rows->sum(fn ($row): float => (float) $row->credit_total), 2);
        return response()->json([
            'dimension' => $config['label'],
            'filters' => $filters,
            'data' => $data,
            'summary' => [
                'dimension_count' => $data->count(),
                'debit_total' => number_format($debitTotal, 2, '.', ''),
                'credit_total' => number_format($creditTotal, 2, '.', ''),
                'net_balance' => number_format($debitTotal - $creditTotal, 2, '.', ''),
            ],
        ]);
    }

}

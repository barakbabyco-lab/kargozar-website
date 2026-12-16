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

    public function ledger(Request $request, string $kind, int $dimension): JsonResponse
    {
        [$table, $label] = $this->config($kind);
        $businessId = $this->businessId($request);
        $record = DB::table($table)->where('business_id', $businessId)->where('id', $dimension)->first();
        if (! $record) abort(404);

        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $column = $kind === 'cost-centers' ? 'lines.cost_center_id' : 'lines.project_id';
        $base = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->join('business_accounts as accounts', 'accounts.id', '=', 'lines.business_account_id')
            ->leftJoin('business_parties as parties', 'parties.id', '=', 'lines.party_id')
            ->where('entries.business_id', $businessId)
            ->where('entries.status', 'posted')
            ->where('accounts.business_id', $businessId)
            ->where($column, $dimension);

        $opening = 0.0;
        if (! empty($validated['from_date'])) {
            $opening = (float) (clone $base)->whereDate('entries.entry_date', '<', $validated['from_date'])
                ->selectRaw('COALESCE(SUM(lines.debit - lines.credit), 0) as balance')->value('balance');
        }

        $query = clone $base;
        if (! empty($validated['from_date'])) $query->whereDate('entries.entry_date', '>=', $validated['from_date']);
        if (! empty($validated['to_date'])) $query->whereDate('entries.entry_date', '<=', $validated['to_date']);
        $totalDebit = (float) (clone $query)->sum('lines.debit');
        $totalCredit = (float) (clone $query)->sum('lines.credit');
        $running = $opening;
        $rows = $query->orderBy('entries.entry_date')->orderBy('entries.number')->orderBy('lines.id')
            ->get([
                'entries.number', 'entries.entry_date', 'entries.description as entry_description',
                'lines.description', 'lines.debit', 'lines.credit',
                'accounts.code as account_code', 'accounts.name as account_name',
                'parties.name as party_name',
            ])->map(function ($line) use (&$running): array {
                $running = round($running + (float) $line->debit - (float) $line->credit, 2);
                return [
                    'entry_number' => $line->number,
                    'entry_date' => $line->entry_date,
                    'description' => $line->description ?: $line->entry_description,
                    'account_code' => $line->account_code,
                    'account_name' => $line->account_name,
                    'party_name' => $line->party_name,
                    'debit' => number_format((float) $line->debit, 2, '.', ''),
                    'credit' => number_format((float) $line->credit, 2, '.', ''),
                    'running_balance' => number_format($running, 2, '.', ''),
                ];
            });

        return response()->json([
            'dimension' => ['id' => $record->id, 'code' => $record->code, 'name' => $record->name, 'type' => $label],
            'opening_balance' => number_format($opening, 2, '.', ''),
            'total_debit' => number_format($totalDebit, 2, '.', ''),
            'total_credit' => number_format($totalCredit, 2, '.', ''),
            'data' => $rows,
            'closing_balance' => number_format($running, 2, '.', ''),
        ]);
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

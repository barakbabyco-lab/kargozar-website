<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessParty;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Services\Accounting\BusinessSequenceService;
use App\Services\Accounting\PartyOpeningBalanceService;
use App\Services\Accounting\XlsxWorkbook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PartyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $parties = BusinessParty::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with(['parent:id,code,name'])
            ->withCount('children')
            ->orderBy('code')
            ->paginate(25);

        return response()->json(['data' => $parties]);
    }

    public function hierarchyReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'type' => ['nullable', 'in:customer,supplier,both,other'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $parties = BusinessParty::query()->where('business_id', $businessId)
            ->orderBy('code')->get(['id', 'code', 'name', 'type', 'parent_id', 'mobile', 'phone', 'email', 'address', 'opening_balance', 'opening_balance_side']);
        $periodQuery = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('entries.business_id', $businessId)->where('entries.status', 'posted')
            ->whereNotNull('lines.party_id');
        if (! empty($validated['from_date'])) $periodQuery->whereDate('entries.entry_date', '>=', $validated['from_date']);
        if (! empty($validated['to_date'])) $periodQuery->whereDate('entries.entry_date', '<=', $validated['to_date']);
        $period = (clone $periodQuery)->selectRaw('lines.party_id, SUM(lines.debit) as debit_total, SUM(lines.credit) as credit_total')
            ->groupBy('lines.party_id')->get()->keyBy('party_id');
        $opening = collect();
        if (! empty($validated['from_date'])) {
            $opening = DB::table('journal_entry_lines as lines')
                ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
                ->where('entries.business_id', $businessId)->where('entries.status', 'posted')
                ->whereDate('entries.entry_date', '<', $validated['from_date'])->whereNotNull('lines.party_id')
                ->selectRaw('lines.party_id, SUM(lines.debit) as debit_total, SUM(lines.credit) as credit_total')
                ->groupBy('lines.party_id')->get()->keyBy('party_id');
        }
        $children = $parties->groupBy(fn ($party) => $party->parent_id ?: 0);
        $visited = [];
        $build = function ($party) use (&$build, &$visited, $children, $period, $opening): ?array {
            $id = (int) $party->id;
            if (isset($visited[$id])) return null;
            $visited[$id] = true;
            $p = $period->get($id); $o = $opening->get($id);
            $node = [
                'id' => $id, 'code' => $party->code, 'name' => $party->name, 'type' => $party->type,
                'parent_id' => $party->parent_id,
                'opening_debit_total' => round((float) ($o->debit_total ?? 0), 2),
                'opening_credit_total' => round((float) ($o->credit_total ?? 0), 2),
                'debit_total' => round((float) ($p->debit_total ?? 0), 2),
                'credit_total' => round((float) ($p->credit_total ?? 0), 2), 'children' => [],
            ];
            foreach ($children->get($id, collect()) as $child) {
                $childNode = $build($child);
                if ($childNode) {
                    $node['children'][] = $childNode;
                    foreach (['opening_debit_total', 'opening_credit_total', 'debit_total', 'credit_total'] as $key) $node[$key] += $childNode[$key];
                }
            }
            $node['opening_net_balance'] = round($node['opening_debit_total'] - $node['opening_credit_total'], 2);
            $node['period_net_balance'] = round($node['debit_total'] - $node['credit_total'], 2);
            $node['closing_net_balance'] = round($node['opening_net_balance'] + $node['period_net_balance'], 2);
            return $node;
        };
        $roots = [];
        foreach ($children->get(0, collect()) as $party) {
            if (isset($validated['type']) && $validated['type'] !== $party->type && $party->type !== 'both' && $validated['type'] !== 'both') continue;
            $node = $build($party);
            if ($node) $roots[] = $node;
        }
        $summary = ['party_count' => $parties->count(), 'root_count' => count($roots), 'debit_total' => round(array_sum(array_column($roots, 'debit_total')), 2), 'credit_total' => round(array_sum(array_column($roots, 'credit_total')), 2)];
        return response()->json(['data' => $roots, 'summary' => $summary]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $rows = BusinessParty::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->withCount('children')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'type', 'parent_id']);

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, BusinessSequenceService $sequences, PartyOpeningBalanceService $openingBalances): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:191'],
            'type' => ['sometimes', 'in:customer,supplier,both,other'],
            'parent_id' => ['nullable', 'integer'],
            'mobile' => ['nullable', 'regex:/^09[0-9]{9}$/'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:191'],
            'address' => ['nullable', 'string', 'max:5000'],
            'opening_balance' => ['sometimes', 'numeric', 'min:0', 'between:0,999999999999999999'],
            'opening_balance_side' => ['nullable', 'in:debit,credit'],
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات شخص معتبر نیست.', 'details' => $validator->errors()]], 422);
        }

        $data = $validator->validated();
        $businessId = (int) $request->attributes->get('current_business')->id;
        if (! $this->validParent($businessId, $data['parent_id'] ?? null, $data['type'] ?? 'customer')) {
            return response()->json(['error' => ['code' => 'INVALID_PARTY_PARENT', 'message' => 'سطح بالادستی باید متعلق به همین کسب‌وکار و هم‌نوع با طرف‌حساب باشد.']], 422);
        }
        $type = $data['type'] ?? 'customer';
        $amount = (float) ($data['opening_balance'] ?? 0);
        $side = $data['opening_balance_side'] ?? null;
        if ($amount > 0 && ! $this->validOpeningSide($type, $side)) {
            return response()->json(['error' => ['code' => 'INVALID_OPENING_BALANCE_SIDE', 'message' => 'ماهیت مانده افتتاحیه با نوع طرف‌حساب سازگار نیست.']], 422);
        }
        if ($amount <= 0) {
            $data['opening_balance'] = 0;
            $data['opening_balance_side'] = null;
        }

        $party = DB::transaction(function () use ($businessId, $data, $amount, $side, $sequences, $openingBalances): BusinessParty {
            $party = BusinessParty::create([
                ...$data,
                'business_id' => $businessId,
                // Ignore any client-supplied code; reserve the next value inside this transaction.
                'code' => $sequences->next($businessId, 'party'),
            ]);
            if ($amount > 0) {
                $openingBalances->post($party, $side, $sequences);
            }

            return $party;
        });

        return response()->json(['data' => $party->refresh()], 201);
    }

    public function show(Request $request, int $party): JsonResponse
    {
        return response()->json(['data' => $this->findForBusiness($request, $party)]);
    }

    public function update(Request $request, int $party, BusinessSequenceService $sequences, PartyOpeningBalanceService $openingBalances): JsonResponse
    {
        $record = $this->findForBusiness($request, $party);
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:191'],
            'type' => ['sometimes', 'in:customer,supplier,both,other'],
            'parent_id' => ['sometimes', 'nullable', 'integer'],
            'mobile' => ['sometimes', 'nullable', 'regex:/^09[0-9]{9}$/'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'email' => ['sometimes', 'nullable', 'email', 'max:191'],
            'address' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'opening_balance' => ['sometimes', 'numeric', 'min:0', 'between:0,999999999999999999'],
            'opening_balance_side' => ['sometimes', 'nullable', 'in:debit,credit'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات شخص معتبر نیست.', 'details' => $validator->errors()]], 422);
        }

        $data = $validator->validated();
        $businessId = (int) $record->business_id;
        $newType = $data['type'] ?? $record->type;
        $newParentId = array_key_exists('parent_id', $data) ? $data['parent_id'] : $record->parent_id;
        if ((int) ($newParentId ?? 0) === (int) $record->id || ! $this->validParent($businessId, $newParentId, $newType, (int) $record->id)) {
            return response()->json(['error' => ['code' => 'INVALID_PARTY_PARENT', 'message' => 'سطح بالادستی نامعتبر است یا باعث ایجاد چرخه در ساختار تفصیلی می‌شود.']], 422);
        }
        $updated = DB::transaction(function () use ($record, $data, $businessId, $sequences, $openingBalances): BusinessParty|JsonResponse {
            $locked = BusinessParty::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($record->id);
            $newType = $data['type'] ?? $locked->type;
            $newAmount = array_key_exists('opening_balance', $data) ? (float) $data['opening_balance'] : (float) $locked->opening_balance;
            $newSide = array_key_exists('opening_balance_side', $data) ? $data['opening_balance_side'] : $locked->opening_balance_side;

            if ($newAmount > 0 && ! $this->validOpeningSide($newType, $newSide)) {
                return response()->json(['error' => ['code' => 'INVALID_OPENING_BALANCE_SIDE', 'message' => 'ماهیت مانده افتتاحیه با نوع طرف‌حساب سازگار نیست.']], 422);
            }

            $existingEntry = DB::table('journal_entries')
                ->where('business_id', $businessId)
                ->whereIn('source_type', ['party_opening_balance', 'party_opening_balance_legacy'])
                ->where('source_id', $locked->id)
                ->exists();
            $openingChanged = round((float) $locked->opening_balance, 2) !== round($newAmount, 2)
                || $locked->opening_balance_side !== $newSide
                || $locked->type !== $newType;

            if ($existingEntry && $openingChanged) {
                return response()->json(['error' => ['code' => 'OPENING_BALANCE_ALREADY_POSTED', 'message' => 'مانده افتتاحیه قبلاً در دفتر کل ثبت شده است؛ برای اصلاح آن باید سند تعدیلی صادر شود.']], 409);
            }

            $data['opening_balance'] = $newAmount;
            $data['opening_balance_side'] = $newAmount > 0 ? $newSide : null;
            $locked->update($data);

            if (! $existingEntry && $newAmount > 0) {
                $openingBalances->post($locked->refresh(), $newSide, $sequences);
            }

            return $locked->refresh();
        });

        if ($updated instanceof JsonResponse) {
            return $updated;
        }

        return response()->json(['data' => $updated]);
    }

    public function destroy(Request $request, int $party): JsonResponse
    {
        $record = $this->findForBusiness($request, $party);
        $inUse = SalesInvoice::where('business_id', $record->business_id)->where('party_id', $record->id)->exists()
            || PurchaseInvoice::where('business_id', $record->business_id)->where('party_id', $record->id)->exists()
            || BusinessParty::where('business_id', $record->business_id)->where('parent_id', $record->id)->exists()
            || DB::table('journal_entry_lines')->where('party_id', $record->id)->exists();

        if ($inUse) {
            return response()->json([
                'error' => ['code' => 'PARTY_IN_USE', 'message' => 'این طرف‌حساب در فاکتورهای ثبت‌شده استفاده شده و قابل حذف نیست.'],
            ], 409);
        }

        $record->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    private function validParent(int $businessId, mixed $parentId, string $type, ?int $excludeId = null): bool
    {
        if ($parentId === null || $parentId === '') {
            return true;
        }
        $parent = BusinessParty::query()->where('business_id', $businessId)->find($parentId);
        if (! $parent || ($parent->type !== $type && $parent->type !== 'both' && $type !== 'both') || $this->hasFinancialUsage($parent)) {
            return false;
        }
        $visited = [];
        while ($parent) {
            if ($excludeId !== null && (int) $parent->id === $excludeId) {
                return false;
            }
            if (in_array((int) $parent->id, $visited, true)) {
                return false;
            }
            $visited[] = (int) $parent->id;
            $parent = $parent->parent_id
                ? BusinessParty::query()->where('business_id', $businessId)->find($parent->parent_id)
                : null;
        }
        return true;
    }

    private function hasFinancialUsage(BusinessParty $party): bool
    {
        return (float) $party->opening_balance > 0
            || SalesInvoice::where('business_id', $party->business_id)->where('party_id', $party->id)->exists()
            || PurchaseInvoice::where('business_id', $party->business_id)->where('party_id', $party->id)->exists()
            || DB::table('journal_entry_lines')->where('party_id', $party->id)->exists();
    }

    private function validOpeningSide(string $type, ?string $side): bool
    {
        return match ($type) {
            'customer' => $side === 'debit',
            'supplier' => $side === 'credit',
            'both' => in_array($side, ['debit', 'credit'], true),
            default => false,
        };
    }

    private function findForBusiness(Request $request, int $id): BusinessParty
    {
        return BusinessParty::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->findOrFail($id);
    }
    public function exportXlsx(Request $request, XlsxWorkbook $workbook)
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $records = BusinessParty::query()->where('business_id', $businessId)->with('parent:id,code,name')->orderBy('code')->get();
        $rows = $records->map(fn (BusinessParty $party): array => [$party->code, $party->name, ['customer' => 'مشتری', 'supplier' => 'تأمین‌کننده', 'both' => 'مشتری و تأمین‌کننده', 'other' => 'سایر'][$party->type] ?? $party->type, $party->parent?->code ?? '', $party->parent?->name ?? '', $party->mobile ?? '', $party->phone ?? '', $party->email ?? '', $party->address ?? '', (float) $party->opening_balance, $party->opening_balance_side === 'debit' ? 'بدهکار' : ($party->opening_balance_side === 'credit' ? 'بستانکار' : '')])->all();
        $binary = $workbook->make('فهرست اشخاص و طرف‌حساب‌ها', ['کد شخص', 'نام شخص / شرکت', 'نوع', 'کد بالادستی', 'نام بالادستی', 'موبایل', 'تلفن', 'ایمیل', 'نشانی', 'مانده افتتاحیه (ریال)', 'ماهیت مانده'], $rows, []);
        $filename = 'parties-' . now()->format('Ymd-His') . '.xlsx';
        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8' . "''" . rawurlencode($filename),
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

}

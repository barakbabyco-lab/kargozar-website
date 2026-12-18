<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessWarehouse;
use App\Services\Accounting\BusinessSequenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\Accounting\XlsxWorkbook;

class WarehouseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $rows = BusinessWarehouse::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->orderByDesc('is_default')
            ->orderBy('code')
            ->paginate(25);

        return response()->json(['data' => $rows]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $rows = BusinessWarehouse::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->orderByDesc('is_default')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'location', 'is_default', 'is_active']);

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, BusinessSequenceService $sequences): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'location' => ['nullable', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'اطلاعات انبار معتبر نیست.',
                    'details' => $validator->errors(),
                ],
            ], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $data = $validator->validated();

        $warehouse = DB::transaction(function () use ($businessId, $data, $sequences): BusinessWarehouse {
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();
            $hasWarehouse = BusinessWarehouse::query()
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->exists();
            $requestedActive = $data['is_active'] ?? true;
            if (! $requestedActive && (! $hasWarehouse || ($data['is_default'] ?? false))) {
                abort(response()->json([
                    'error' => [
                        'code' => 'INACTIVE_DEFAULT_WAREHOUSE',
                        'message' => 'انبار پیش‌فرض باید فعال باشد.',
                    ],
                ], 422));
            }

            $makeDefault = (bool) ($data['is_default'] ?? false) || ! $hasWarehouse;

            if ($makeDefault) {
                BusinessWarehouse::query()->where('business_id', $businessId)
                    ->update(['is_default' => false]);
            }

            return BusinessWarehouse::create([
                'business_id' => $businessId,
                'code' => $sequences->next($businessId, 'warehouse'),
                'name' => $data['name'],
                'location' => $data['location'] ?? null,
                'is_default' => $makeDefault,
                'is_active' => $data['is_active'] ?? true,
            ]);
        });

        return response()->json(['data' => $warehouse], 201);
    }

    public function show(Request $request, int $warehouse): JsonResponse
    {
        return response()->json(['data' => $this->findForBusiness($request, $warehouse)]);
    }

    public function update(Request $request, int $warehouse): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:160'],
            'location' => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'اطلاعات انبار معتبر نیست.',
                    'details' => $validator->errors(),
                ],
            ], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $data = $validator->validated();

        $record = DB::transaction(function () use ($businessId, $warehouse, $data): BusinessWarehouse {
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();
            $record = BusinessWarehouse::query()
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->findOrFail($warehouse);

            if (($data['is_default'] ?? null) === false && $record->is_default) {
                abort(response()->json([
                    'error' => [
                        'code' => 'DEFAULT_WAREHOUSE_REQUIRED',
                        'message' => 'هر کسب‌وکار باید یک انبار پیش‌فرض داشته باشد؛ ابتدا انبار دیگری را پیش‌فرض کنید.',
                    ],
                ], 409));
            }

            if (($data['is_active'] ?? null) === false && $record->is_default) {
                abort(response()->json([
                    'error' => [
                        'code' => 'DEFAULT_WAREHOUSE_REQUIRED',
                        'message' => 'انبار پیش‌فرض را نمی‌توان غیرفعال کرد؛ ابتدا انبار دیگری را پیش‌فرض کنید.',
                    ],
                ], 409));
            }

            if (($data['is_active'] ?? null) === false) {
                $hasStock = DB::table('inventory_balances')
                    ->where('business_id', $businessId)
                    ->where('warehouse_id', $record->id)
                    ->where('quantity', '<>', 0)
                    ->exists();
                if ($hasStock) {
                    abort(response()->json([
                        'error' => [
                            'code' => 'WAREHOUSE_HAS_STOCK',
                            'message' => 'انبار دارای موجودی است و تا زمان تعیین تکلیف موجودی قابل غیرفعال‌سازی نیست.',
                        ],
                    ], 409));
                }
            }

            if (($data['is_default'] ?? false) === true) {
                if (($data['is_active'] ?? $record->is_active) !== true) {
                    abort(response()->json([
                        'error' => [
                            'code' => 'INACTIVE_DEFAULT_WAREHOUSE',
                            'message' => 'انبار غیرفعال نمی‌تواند انبار پیش‌فرض باشد.',
                        ],
                    ], 422));
                }

                BusinessWarehouse::query()->where('business_id', $businessId)
                    ->where('id', '<>', $record->id)
                    ->update(['is_default' => false]);
            }

            $record->update($data);

            return $record->refresh();
        });

        return response()->json(['data' => $record]);
    }

    public function destroy(Request $request, int $warehouse): JsonResponse
    {
        $record = $this->findForBusiness($request, $warehouse);

        $inUse = DB::table('inventory_documents')
            ->where('business_id', $record->business_id)
            ->where(function ($query) use ($record): void {
                $query->where('warehouse_id', $record->id)
                    ->orWhere('destination_warehouse_id', $record->id);
            })->exists() || DB::table('inventory_balances')
                ->where('business_id', $record->business_id)
                ->where('warehouse_id', $record->id)
                ->exists();

        if ($inUse) {
            return response()->json([
                'error' => [
                    'code' => 'WAREHOUSE_IN_USE',
                    'message' => 'این انبار در اسناد یا سوابق موجودی استفاده شده و قابل حذف نیست.',
                ],
            ], 409);
        }

        if ($record->is_default) {
            return response()->json([
                'error' => [
                    'code' => 'DEFAULT_WAREHOUSE',
                    'message' => 'انبار پیش‌فرض قابل حذف نیست؛ ابتدا انبار پیش‌فرض دیگری انتخاب کنید.',
                ],
            ], 409);
        }

        $record->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    private function findForBusiness(Request $request, int $id): BusinessWarehouse
    {
        return BusinessWarehouse::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->findOrFail($id);
    }
    public function exportXlsx(Request $request, XlsxWorkbook $workbook)
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $records = BusinessWarehouse::query()->where('business_id', $businessId)->orderByDesc('is_default')->orderBy('code')->get();
        $rows = $records->map(fn (BusinessWarehouse $warehouse): array => [$warehouse->code, $warehouse->name, $warehouse->location ?? '', $warehouse->is_default ? 'پیش‌فرض' : 'عادی', $warehouse->is_active ? 'فعال' : 'غیرفعال'])->all();
        $binary = $workbook->make('فهرست انبارها', ['کد انبار', 'نام انبار', 'محل استقرار', 'نوع', 'وضعیت'], $rows, []);
        $filename = 'warehouses-' . now()->format('Ymd-His') . '.xlsx';
        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8' . "''" . rawurlencode($filename),
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

}

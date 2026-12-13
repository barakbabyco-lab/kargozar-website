<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessItem;
use App\Models\BusinessParty;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Services\Accounting\BusinessSequenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InvoiceController extends Controller
{
    private function config(string $kind): array
    {
        return $kind === 'sales'
            ? [SalesInvoice::class, SalesInvoiceLine::class, 'sales_invoice']
            : [PurchaseInvoice::class, PurchaseInvoiceLine::class, 'purchase_invoice'];
    }

    public function index(Request $request, string $kind): JsonResponse
    {
        [$model] = $this->config($kind);
        $rows = $model::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with('party:id,name')
            ->orderByDesc('invoice_date')->orderByDesc('number')->paginate(25);

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, string $kind, BusinessSequenceService $sequences): JsonResponse
    {
        [$model, $lineModel, $sequence] = $this->config($kind);
        $validator = Validator::make($request->all(), [
            'party_id' => ['required', 'integer'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:500'],
            'lines.*.item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => ['code'=>'VALIDATION_ERROR','message'=>'اطلاعات فاکتور معتبر نیست.','details'=>$validator->errors()]], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $data = $validator->validated();
        $party = BusinessParty::query()->where('business_id', $businessId)->find($data['party_id']);
        if (! $party) {
            return response()->json(['error'=>['code'=>'PARTY_NOT_FOUND','message'=>'طرف‌حساب در این کسب‌وکار وجود ندارد.']], 422);
        }

        $items = BusinessItem::query()->where('business_id', $businessId)
            ->whereIn('id', collect($data['lines'])->pluck('item_id')->unique())->get()->keyBy('id');
        if ($items->count() !== collect($data['lines'])->pluck('item_id')->unique()->count()) {
            return response()->json(['error'=>['code'=>'ITEM_NOT_FOUND','message'=>'یک یا چند کالا/خدمت در این کسب‌وکار وجود ندارد.']], 422);
        }

        try {
            $invoice = DB::transaction(function () use ($model, $lineModel, $sequences, $sequence, $businessId, $data, $items): object {
            $number = $sequences->next($businessId, $sequence);
            $subtotal = 0.0;
            $discountTotal = 0.0;
            $taxTotal = 0.0;
            $prepared = [];

            foreach ($data['lines'] as $line) {
                $item = $items->get((int) $line['item_id']);
                $base = round((float) $line['quantity'] * (float) $line['unit_price'], 2);
                $discount = round((float) ($line['discount_amount'] ?? 0), 2);
                if ($discount > $base) {
                    throw new \InvalidArgumentException('تخفیف هر ردیف نمی‌تواند از مبلغ آن بیشتر باشد.');
                }
                $taxable = $base - $discount;
                $tax = round($taxable * ((float) ($line['tax_rate'] ?? 0) / 100), 2);
                $total = round($taxable + $tax, 2);
                $subtotal += $base;
                $discountTotal += $discount;
                $taxTotal += $tax;
                $prepared[] = [
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'quantity' => $line['quantity'],
                    'unit' => $item->unit,
                    'unit_price' => $line['unit_price'],
                    'discount_amount' => $discount,
                    'tax_rate' => $line['tax_rate'] ?? 0,
                    'line_total' => $total,
                ];
            }

            $header = $model::create([
                'business_id' => $businessId,
                'party_id' => $data['party_id'],
                'number' => $number,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'status' => 'draft',
                'subtotal' => round($subtotal, 2),
                'discount_total' => round($discountTotal, 2),
                'tax_total' => round($taxTotal, 2),
                'grand_total' => round($subtotal - $discountTotal + $taxTotal, 2),
                'description' => $data['description'] ?? null,
            ]);
            foreach ($prepared as $row) {
                $lineModel::create(['invoice_id' => $header->id, ...$row]);
            }

            return $header->load(['party:id,name', 'lines']);
        });

        } catch (\InvalidArgumentException $exception) {
            return response()->json(['error'=>['code'=>'INVALID_INVOICE_LINE','message'=>$exception->getMessage()]], 422);
        }

        return response()->json(['data' => $invoice], 201);
    }

    public function update(Request $request, string $kind, int $invoice): JsonResponse
    {
        [$model, $lineModel] = $this->config($kind);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $validator = Validator::make($request->all(), [
            'party_id' => ['required', 'integer'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:500'],
            'lines.*.item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات فاکتور معتبر نیست.', 'details' => $validator->errors()]], 422);
        }

        $data = $validator->validated();
        if (! BusinessParty::query()->where('business_id', $businessId)->whereKey($data['party_id'])->exists()) {
            return response()->json(['error' => ['code' => 'PARTY_NOT_FOUND', 'message' => 'طرف‌حساب در این کسب‌وکار وجود ندارد.']], 422);
        }

        $uniqueItemIds = collect($data['lines'])->pluck('item_id')->unique();
        $items = BusinessItem::query()->where('business_id', $businessId)->whereIn('id', $uniqueItemIds)->get()->keyBy('id');
        if ($items->count() !== $uniqueItemIds->count()) {
            return response()->json(['error' => ['code' => 'ITEM_NOT_FOUND', 'message' => 'یک یا چند کالا/خدمت در این کسب‌وکار وجود ندارد.']], 422);
        }

        try {
            $updated = DB::transaction(function () use ($model, $lineModel, $businessId, $invoice, $data, $items): object {
                $record = $model::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($invoice);
                if ($record->status !== 'draft') {
                    throw new \\DomainException('فقط پیش‌نویس قابل ویرایش است.');
                }

                $subtotal = 0.0;
                $discountTotal = 0.0;
                $taxTotal = 0.0;
                $prepared = [];
                foreach ($data['lines'] as $line) {
                    $item = $items->get((int) $line['item_id']);
                    $base = round((float) $line['quantity'] * (float) $line['unit_price'], 2);
                    $discount = round((float) ($line['discount_amount'] ?? 0), 2);
                    if ($discount > $base) {
                        throw new \\InvalidArgumentException('تخفیف هر ردیف نمی‌تواند از مبلغ آن بیشتر باشد.');
                    }
                    $taxable = $base - $discount;
                    $tax = round($taxable * ((float) ($line['tax_rate'] ?? 0) / 100), 2);
                    $subtotal += $base;
                    $discountTotal += $discount;
                    $taxTotal += $tax;
                    $prepared[] = [
                        'item_id' => $item->id,
                        'item_name' => $item->name,
                        'quantity' => $line['quantity'],
                        'unit' => $item->unit,
                        'unit_price' => $line['unit_price'],
                        'discount_amount' => $discount,
                        'tax_rate' => $line['tax_rate'] ?? 0,
                        'line_total' => round($taxable + $tax, 2),
                    ];
                }

                $record->update([
                    'party_id' => $data['party_id'],
                    'invoice_date' => $data['invoice_date'],
                    'due_date' => $data['due_date'] ?? null,
                    'description' => $data['description'] ?? null,
                    'subtotal' => round($subtotal, 2),
                    'discount_total' => round($discountTotal, 2),
                    'tax_total' => round($taxTotal, 2),
                    'grand_total' => round($subtotal - $discountTotal + $taxTotal, 2),
                ]);
                $record->lines()->delete();
                foreach ($prepared as $row) {
                    $lineModel::create(['invoice_id' => $record->id, ...$row]);
                }

                return $record->fresh()->load(['party:id,name', 'lines']);
            });
        } catch (\\InvalidArgumentException $exception) {
            return response()->json(['error' => ['code' => 'INVALID_INVOICE_LINE', 'message' => $exception->getMessage()]], 422);
        } catch (\\DomainException $exception) {
            return response()->json(['error' => ['code' => 'INVOICE_LOCKED', 'message' => $exception->getMessage()]], 409);
        }

        return response()->json(['data' => $updated]);
    }

    public function show(Request $request, string $kind, int $invoice): JsonResponse
    {
        [$model] = $this->config($kind);
        $row = $model::query()->where('business_id', $request->attributes->get('current_business')->id)
            ->with(['party:id,name', 'lines'])->findOrFail($invoice);

        return response()->json(['data' => $row]);
    }

    public function destroy(Request $request, string $kind, int $invoice): JsonResponse
    {
        [$model] = $this->config($kind);
        $row = $model::query()->where('business_id', $request->attributes->get('current_business')->id)
            ->findOrFail($invoice);
        if ($row->status !== 'draft') {
            return response()->json(['error'=>['code'=>'INVOICE_LOCKED','message'=>'فقط پیش‌نویس قابل حذف است.']], 409);
        }
        $row->delete();

        return response()->json(['data'=>['deleted'=>true]]);
    }
}

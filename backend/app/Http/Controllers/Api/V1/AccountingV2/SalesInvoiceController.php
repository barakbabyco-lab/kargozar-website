<?php

namespace App\Http\Controllers\Api\V1\AccountingV2;

use App\Http\Controllers\Controller;
use App\Models\AccountingV2DocumentSequence;
use App\Models\AccountingV2Item;
use App\Models\AccountingV2Party;
use App\Models\AccountingV2SalesInvoice;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesInvoiceController extends Controller
{
    public function items(Request $request): JsonResponse
    {
        $business = $request->attributes->get('current_business');
        $query = AccountingV2Item::query()
            ->where('business_id', $business->id)
            ->where('is_active', true);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%')
                    ->orWhere('barcode', $search);
            });
        }

        return response()->json([
            'data' => $query->orderBy('name')->limit(30)->get([
                'id', 'code', 'barcode', 'item_type', 'name', 'unit',
                'default_sales_price', 'tax_rate',
            ]),
        ]);
    }

    public function parties(Request $request): JsonResponse
    {
        $business = $request->attributes->get('current_business');
        $query = AccountingV2Party::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->whereIn('type', ['customer', 'both']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('display_name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%')
                    ->orWhere('mobile', 'like', '%'.$search.'%');
            });
        }

        return response()->json([
            'data' => $query->orderBy('display_name')->limit(30)->get([
                'id', 'code', 'display_name', 'mobile',
            ]),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $business = $request->attributes->get('current_business');

        $invoices = AccountingV2SalesInvoice::query()
            ->with('party:id,display_name,code')
            ->where('business_id', $business->id)
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(min(max((int) $request->query('per_page', 20), 1), 100));

        return response()->json($invoices);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'party_id' => ['required', 'integer'],
            'invoice_date' => ['required', 'date'],
            'settlement_type' => ['sometimes', 'in:cash,credit,mixed'],
            'warehouse_code' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:5000'],
            'currency_code' => ['sometimes', 'string', 'size:3'],
            'exchange_rate' => ['sometimes', 'numeric', 'gt:0'],
            'lines' => ['required', 'array', 'min:1', 'max:500'],
            'lines.*.item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'lines.*.unit_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'lines.*.discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ]);

        $business = $request->attributes->get('current_business');
        $party = AccountingV2Party::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->whereIn('type', ['customer', 'both'])
            ->find($validated['party_id']);

        if (! $party) {
            throw ValidationException::withMessages([
                'party_id' => 'طرف‌حساب انتخاب‌شده در این فضای کسب‌وکار معتبر نیست.',
            ]);
        }

        $preparedLines = [];
        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxTotal = 0.0;

        foreach ($validated['lines'] as $index => $line) {
            $item = AccountingV2Item::query()
                ->where('business_id', $business->id)
                ->where('is_active', true)
                ->find($line['item_id']);

            if (! $item) {
                throw ValidationException::withMessages([
                    "lines.$index.item_id" => 'کالا یا خدمت انتخاب‌شده در این فضای کسب‌وکار وجود ندارد.',
                ]);
            }

            $quantity = (float) $line['quantity'];
            $unitPrice = array_key_exists('unit_price', $line) && $line['unit_price'] !== null
                ? (float) $line['unit_price']
                : (float) $item->default_sales_price;
            $gross = round($quantity * $unitPrice, 2);
            $discount = round((float) ($line['discount_amount'] ?? 0), 2);

            if ($discount > $gross) {
                throw ValidationException::withMessages([
                    "lines.$index.discount_amount" => 'تخفیف ردیف نمی‌تواند از مبلغ ناخالص همان ردیف بیشتر باشد.',
                ]);
            }

            $taxRate = (float) ($line['tax_rate'] ?? $item->tax_rate);
            $tax = round(($gross - $discount) * $taxRate / 100, 2);
            $lineTotal = round($gross - $discount + $tax, 2);

            $preparedLines[] = [
                'item_id' => $item->id,
                'line_number' => $index + 1,
                'item_code' => $item->code,
                'description' => $item->name,
                'unit' => $item->unit,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_amount' => $discount,
                'tax_rate' => $taxRate,
                'tax_amount' => $tax,
                'line_total' => $lineTotal,
            ];

            $subtotal += $gross;
            $discountTotal += $discount;
            $taxTotal += $tax;
        }

        try {
            $invoice = DB::transaction(function () use ($business, $party, $validated, $preparedLines, $subtotal, $discountTotal, $taxTotal, $request): AccountingV2SalesInvoice {
                DB::table('accounting_v2_document_sequences')->insertOrIgnore([
                    'business_id' => $business->id,
                    'document_type' => 'sales_invoice',
                    'next_number' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $sequence = AccountingV2DocumentSequence::query()
                    ->where('business_id', $business->id)
                    ->where('document_type', 'sales_invoice')
                    ->lockForUpdate()
                    ->firstOrFail();

                $number = (int) $sequence->next_number;
                $sequence->next_number = $number + 1;
                $sequence->save();

                $invoice = AccountingV2SalesInvoice::create([
                    'business_id' => $business->id,
                    'party_id' => $party->id,
                    'document_number' => 'SF-'.str_pad((string) $number, 8, '0', STR_PAD_LEFT),
                    'invoice_date' => $validated['invoice_date'],
                    'status' => 'draft',
                    'settlement_type' => $validated['settlement_type'] ?? 'cash',
                    'warehouse_code' => $validated['warehouse_code'] ?? null,
                    'currency_code' => strtoupper($validated['currency_code'] ?? 'IRR'),
                    'exchange_rate' => $validated['exchange_rate'] ?? 1,
                    'subtotal' => round($subtotal, 2),
                    'discount_total' => round($discountTotal, 2),
                    'tax_total' => round($taxTotal, 2),
                    'grand_total' => round($subtotal - $discountTotal + $taxTotal, 2),
                    'description' => $validated['description'] ?? null,
                    'created_by_customer_id' => $request->user()->getAuthIdentifier(),
                ]);

                $invoice->lines()->createMany($preparedLines);

                return $invoice->load('party:id,display_name,code', 'lines');
            }, 3);
        } catch (QueryException $exception) {
            throw $exception;
        }

        return response()->json(['data' => $invoice], 201);
    }
}

<?php

namespace App\Services\AccountingV2;

use App\Models\Business;

use App\Models\AccountingV2\Item;
use App\Models\AccountingV2\Party;
use App\Models\AccountingV2\SalesInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SalesInvoiceDraftService
{
    public function __construct(
        private readonly SequenceService $sequences,
        private readonly WarehouseBootstrapService $warehouses,
        private readonly CashAccountBootstrapService $cashAccounts,
    )
    {
    }

    /**
     * Create a draft using only master data owned by the active business.
     * Product defaults are snapshotted; a supplied unit price is an intentional override.
     */
    public function create(int $businessId, array $input): SalesInvoice
    {
        return $this->persist($businessId, $input, null);
    }

    public function update(int $businessId, int $invoiceId, array $input): SalesInvoice
    {
        return $this->persist($businessId, $input, $invoiceId);
    }

    private function persist(int $businessId, array $input, ?int $invoiceId): SalesInvoice
    {
        Validator::make($input, [
            'party_id' => ['required', 'integer', 'min:1'],
            'warehouse_id' => ['nullable', 'integer', 'min:1'],
            'cash_account_id' => ['nullable', 'integer', 'min:1'],
            'invoice_date' => ['required', 'date'],
            'settlement_type' => ['required', 'in:cash,credit,mixed'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'integer', 'min:1'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['nullable', 'numeric', 'between:0,100'],
            'payment_terms' => ['sometimes', 'array'],
            'payment_terms.*.due_date' => ['required_with:payment_terms', 'date'],
            'payment_terms.*.amount' => ['required_with:payment_terms', 'numeric', 'gt:0'],
            'payment_terms.*.description' => ['nullable', 'string', 'max:191'],
        ])->validate();
                return DB::transaction(function () use ($businessId, $input, $invoiceId): SalesInvoice {
            app(PeriodGuard::class)->assertOpen($businessId, $input['invoice_date']);
            $business = Business::query()->findOrFail($businessId);
            $taxEnabled = (bool) data_get($business->settings, 'tax_enabled', true);
            $party = Party::query()
                ->where('business_id', $businessId)
                ->where('is_active', true)
                ->whereIn('kind', ['customer', 'both'])
                ->find($input['party_id']);

            if (! $party) {
                throw ValidationException::withMessages([
                    'party_id' => 'طرف حساب انتخاب‌شده در این فضای کسب‌وکار فعال نیست.',
                ]);
            }

            $warehouse = $this->warehouses->resolve(
                $businessId,
                isset($input['warehouse_id']) ? (int) $input['warehouse_id'] : null,
            );
            $cashAccount = $this->cashAccounts->resolve(
                $businessId,
                isset($input['cash_account_id']) ? (int) $input['cash_account_id'] : null,
            );

            if ($invoiceId) {
                $invoice = SalesInvoice::query()->where('business_id', $businessId)
                    ->lockForUpdate()->findOrFail($invoiceId);
                if ($invoice->status !== 'draft' || $invoice->journal_entry_id) {
                    throw ValidationException::withMessages(['invoice' => 'فقط پیش‌نویس فاکتور قابل ویرایش است.']);
                }
                $invoice->lines()->delete();
                $invoice->paymentTerms()->delete();
                $invoice->forceFill([
                    'party_id' => $party->id,
                    'warehouse_id' => $warehouse->id,
                    'cash_account_id' => $cashAccount->id,
                    'invoice_date' => $input['invoice_date'],
                    'settlement_type' => $input['settlement_type'],
                    'description' => $input['description'] ?? null,
                    'subtotal' => 0,
                    'discount_total' => 0,
                    'tax_total' => 0,
                    'grand_total' => 0,
                ])->save();
            } else {
                $invoice = new SalesInvoice([
                    'business_id' => $businessId,
                    'party_id' => $party->id,
                    'warehouse_id' => $warehouse->id,
                    'cash_account_id' => $cashAccount->id,
                    'number' => $this->sequences->next($businessId, 'sales_invoice'),
                    'invoice_date' => $input['invoice_date'],
                    'status' => 'draft',
                    'settlement_type' => $input['settlement_type'],
                    'description' => $input['description'] ?? null,
                    'subtotal' => 0,
                    'discount_total' => 0,
                    'tax_total' => 0,
                    'grand_total' => 0,
                ]);
                $invoice->save();
            }

            $subtotal = 0.0;
            $discountTotal = 0.0;
            $taxTotal = 0.0;

            foreach (array_values($input['lines']) as $index => $line) {
                $item = Item::query()
                    ->where('business_id', $businessId)
                    ->where('is_active', true)
                    ->find($line['item_id']);

                if (! $item) {
                    throw ValidationException::withMessages([
                        "lines.$index.item_id" => 'کالای انتخاب‌شده در این فضای کسب‌وکار فعال نیست.',
                    ]);
                }

                $quantity = (float) $line['quantity'];
                $unitPrice = array_key_exists('unit_price', $line) && $line['unit_price'] !== null
                    ? (float) $line['unit_price']
                    : (float) $item->sale_price;
                $discount = round((float) ($line['discount_amount'] ?? 0), 2);
                $taxRate = $taxEnabled
                    ? (array_key_exists('tax_rate', $line) && $line['tax_rate'] !== null
                        ? (float) $line['tax_rate']
                        : (float) $item->tax_rate)
                    : 0.0;

                $gross = round($quantity * $unitPrice, 2);
                if ($discount > $gross) {
                    throw ValidationException::withMessages([
                        "lines.$index.discount_amount" => 'تخفیف ردیف نمی‌تواند از مبلغ ناخالص بیشتر باشد.',
                    ]);
                }

                $taxable = round($gross - $discount, 2);
                $tax = round($taxable * $taxRate / 100, 2);
                $lineTotal = round($taxable + $tax, 2);

                $invoice->lines()->create([
                    'business_id' => $businessId,
                    'item_id' => $item->id,
                    'position' => $index + 1,
                    'item_code_snapshot' => (string) $item->code,
                    'item_name_snapshot' => $item->name,
                    'unit_snapshot' => $item->unit,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $discount,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $tax,
                    'line_total' => $lineTotal,
                ]);

                $subtotal += $gross;
                $discountTotal += $discount;
                $taxTotal += $tax;
            }

            $grandTotal = round($subtotal - $discountTotal + $taxTotal, 2);
            $invoice->forceFill([
                'subtotal' => round($subtotal, 2),
                'discount_total' => round($discountTotal, 2),
                'tax_total' => round($taxTotal, 2),
                'grand_total' => $grandTotal,
            ])->save();

            $termsTotal = 0.0;
            foreach (array_values($input['payment_terms'] ?? []) as $term) {
                $amount = round((float) $term['amount'], 2);
                $termsTotal += $amount;
                $invoice->paymentTerms()->create([
                    'due_date' => $term['due_date'],
                    'amount' => $amount,
                    'description' => $term['description'] ?? null,
                ]);
            }

            if ($input['settlement_type'] === 'cash' && $termsTotal > 0) {
                throw ValidationException::withMessages([
                    'payment_terms' => 'برای تسویه نقدی نباید سررسید اعتباری ثبت شود.',
                ]);
            }

            if ($termsTotal > $grandTotal) {
                throw ValidationException::withMessages([
                    'payment_terms' => 'جمع برنامه پرداخت نمی‌تواند از مبلغ فاکتور بیشتر باشد.',
                ]);
            }

            if ($input['settlement_type'] === 'credit' && abs($termsTotal - $grandTotal) > 0.01) {
                throw ValidationException::withMessages([
                    'payment_terms' => 'برای تسویه اعتباری، برنامه سررسیدها باید کل مبلغ فاکتور را پوشش دهد.',
                ]);
            }

            return $invoice->load(['party', 'lines', 'paymentTerms']);
        }, 3);
    }
}

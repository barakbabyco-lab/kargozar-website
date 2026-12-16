<?php

namespace App\Services\Accounting;

use App\Models\BusinessAccount;
use Illuminate\Support\Facades\DB;
use App\Models\BusinessItem;
use App\Models\JournalEntry;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use DomainException;

class InvoiceJournalPostingService
{
    public function post(
        SalesInvoice|PurchaseInvoice $invoice,
        string $kind,
        int $businessId,
        BusinessSequenceService $sequences,
        string|int|float $costOfGoodsSold = 0
    ): JournalEntry {
        $requiredCodes = $kind === 'sales'
            ? ['1100', '1200', '4100', '4200', '2200', '5200']
            : ['1200', '1300', '2100', '5100'];

        $accounts = BusinessAccount::query()
            ->where('business_id', $businessId)
            ->whereIn('code', array_merge($requiredCodes, $kind === 'purchase' ? ['5300'] : []))
            ->where('is_active', true)
            ->where('allow_posting', true)
            ->get()->keyBy('code');

        $requiredAccounts = $accounts->filter(fn (BusinessAccount $account): bool => in_array((string) $account->code, $requiredCodes, true));
        if ($requiredAccounts->count() !== count($requiredCodes)) {
            throw new DomainException('کدینگ حسابداری پیش‌فرض کامل یا فعال نیست؛ سند مالی ایجاد نشد.');
        }

        $lines = [];
        $debitTotal = 0;
        $creditTotal = 0;
        $baseCurrency = strtoupper((string) DB::table('businesses')->where('id', $businessId)->value('base_currency') ?: 'IRR');
        $invoiceCurrency = strtoupper((string) ($invoice->currency_code ?: $baseCurrency));
        $exchangeRate = (string) ($invoice->exchange_rate ?: '1.0000000000');

        $addLine = function (
            string $code,
            int $debit,
            int $credit,
            ?int $partyId = null,
            ?string $description = null,
            ?int $foreignDebit = null,
            ?int $foreignCredit = null,
            bool $baseCurrencyLine = false
        ) use (&$lines, &$debitTotal, &$creditTotal, $accounts, $baseCurrency, $invoiceCurrency, $exchangeRate): void {
            $lineCurrency = $baseCurrencyLine ? $baseCurrency : $invoiceCurrency;
            $lineRate = $baseCurrencyLine ? '1.0000000000' : $exchangeRate;
            $lines[] = [
                'business_account_id' => $accounts->get($code)->id,
                'party_id' => $partyId,
                'description' => $description,
                'currency_code' => $lineCurrency,
                'exchange_rate' => $lineRate,
                'foreign_debit' => $this->fromCents($baseCurrencyLine ? $debit : ($foreignDebit ?? $debit)),
                'foreign_credit' => $this->fromCents($baseCurrencyLine ? $credit : ($foreignCredit ?? $credit)),
                'debit' => $this->fromCents($debit),
                'credit' => $this->fromCents($credit),
            ];
            $debitTotal += $debit;
            $creditTotal += $credit;
        };

        $partyId = (int) $invoice->party_id;
        $subtotal = $this->toCents($invoice->subtotal);
        $discount = $this->toCents($invoice->discount_total);
        $tax = $this->toCents($invoice->tax_total);
        $grandTotal = $this->toCents($invoice->grand_total);
        $foreignSubtotal = $this->toCents($invoice->foreign_subtotal ?? $invoice->subtotal);
        $foreignDiscount = $this->toCents($invoice->foreign_discount_total ?? $invoice->discount_total);
        $foreignTax = $this->toCents($invoice->foreign_tax_total ?? $invoice->tax_total);
        $foreignGrandTotal = $this->toCents($invoice->foreign_grand_total ?? $invoice->grand_total);

        if ($kind === 'sales') {
            $addLine('1100', $grandTotal, 0, $partyId, 'بدهکار شدن حساب مشتری', $foreignGrandTotal, 0);
            if ($discount > 0 || $foreignDiscount > 0) {
                $addLine('4200', $discount, 0, $partyId, 'تخفیف فروش', $foreignDiscount, 0);
            }
            $addLine('4100', 0, $subtotal, null, 'درآمد فروش کالا و خدمات', 0, $foreignSubtotal);
            $cogs = $this->toCents($costOfGoodsSold);
            if ($cogs > 0) {
                $addLine('5200', $cogs, 0, null, 'بهای تمام‌شده کالای فروش‌رفته', null, null, true);
                $addLine('1200', 0, $cogs, null, 'کاهش ارزش موجودی کالای فروش‌رفته', null, null, true);
            }
            if ($tax > 0 || $foreignTax > 0) {
                $addLine('2200', 0, $tax, null, 'مالیات فروش', 0, $foreignTax);
            }
        } else {
            $itemIds = $invoice->lines->pluck('item_id')->unique();
            $items = BusinessItem::query()->where('business_id', $businessId)
                ->whereIn('id', $itemIds)->get()->keyBy('id');

            if ($items->count() !== $itemIds->count()) {
                throw new DomainException('یکی از کالاها یا خدمات فاکتور خرید متعلق به این کسب‌وکار نیست.');
            }

            $goodsNet = 0;
            $goodsInventoryValue = 0;
            $serviceNet = 0;
            $foreignGoodsNet = 0;
            $foreignServiceNet = 0;
            foreach ($invoice->lines as $line) {
                $base = $this->toCents(round((float) $line->quantity * (float) $line->unit_price, 2));
                $lineDiscount = $this->toCents($line->discount_amount);
                $net = $base - $lineDiscount;
                $foreignBase = $this->toCents(round((float) $line->quantity * (float) ($line->foreign_unit_price ?? $line->unit_price), 2));
                $foreignLineDiscount = $this->toCents($line->foreign_discount_amount ?? $line->discount_amount);
                $foreignNet = $foreignBase - $foreignLineDiscount;
                if ($net < 0) {
                    throw new DomainException('مبلغ خالص یکی از ردیف‌های فاکتور خرید منفی است.');
                }

                if ($items->get($line->item_id)->type === 'goods') {
                    $goodsNet += $net;
                    $foreignGoodsNet += $foreignNet;
                    // Inventory unit costs are stored to two decimal places;
                    // post the exact value represented by the stock ledger.
                    $unitCost = round(($net / 100) / (float) $line->quantity, 2);
                    $goodsInventoryValue += $this->toCents(round((float) $line->quantity * $unitCost, 2));
                } else {
                    $serviceNet += $net;
                    $foreignServiceNet += $foreignNet;
                }
            }

            if ($goodsInventoryValue > 0) {
                $addLine('1200', $goodsInventoryValue, 0, null, 'افزایش بهای موجودی کالا', $foreignGoodsNet, 0);
            }
            $inventoryRoundingDifference = $goodsInventoryValue - $goodsNet;
            if ($inventoryRoundingDifference !== 0 && ! $accounts->has('5300')) {
                throw new DomainException('برای ثبت اختلاف گرد کردن بهای موجودی، حساب تعدیلات بهای موجودی با کد 5300 باید فعال باشد.');
            }
            if ($inventoryRoundingDifference > 0) {
                $addLine('5300', 0, $inventoryRoundingDifference, null, 'تعدیل گرد کردن بهای واحد موجودی خرید', null, null, true);
            } elseif ($inventoryRoundingDifference < 0) {
                $addLine('5300', -$inventoryRoundingDifference, 0, null, 'تعدیل گرد کردن بهای واحد موجودی خرید', null, null, true);
            }
            if ($serviceNet > 0) {
                $addLine('5100', $serviceNet, 0, $partyId, 'هزینه خدمات خریداری‌شده', $foreignServiceNet, 0);
            }
            if ($tax > 0) {
                $addLine('1300', $tax, 0, $partyId, 'مالیات خرید', $foreignTax, 0);
            }
            $addLine('2100', 0, $grandTotal, $partyId, 'بستانکار شدن حساب تأمین‌کننده', 0, $foreignGrandTotal);

            // A zero-value invoice still receives a traceable, balanced journal.
            if ($lines === []) {
                $addLine('1200', 0, 0, null, 'سند خرید بدون مبلغ');
                $addLine('2100', 0, 0, $partyId, 'سند خرید بدون مبلغ');
            }
        }

        if ($debitTotal !== $creditTotal) {
            throw new DomainException('سند حسابداری تراز نیست؛ عملیات فاکتور و موجودی لغو شد.');
        }

        $entry = JournalEntry::create([
            'business_id' => $businessId,
            'number' => $sequences->next($businessId, 'journal'),
            'entry_date' => $invoice->invoice_date,
            'status' => 'posted',
            'source_type' => $kind.'_invoice',
            'source_id' => $invoice->id,
            'description' => ($kind === 'sales' ? 'سند حسابداری فاکتور فروش شماره ' : 'سند حسابداری فاکتور خرید شماره ').$invoice->number,
            'posted_at' => now(),
        ]);

        foreach ($lines as $line) {
            $entry->lines()->create($line);
        }

        return $entry->fresh()->load('lines.account:id,code,name');
    }

    private function toCents(string|int|float|null $amount): int
    {
        $formatted = number_format(round((float) $amount, 2), 2, '.', '');
        [$whole, $fraction] = explode('.', $formatted, 2);

        return ((int) $whole * 100) + (int) $fraction;
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}

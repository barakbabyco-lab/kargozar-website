<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\JournalEntry;
use App\Models\AccountingV2\PurchaseInvoice;
use App\Models\AccountingV2\SalesInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class InvoicePostingService
{
    public function __construct(
        private readonly AccountBootstrapService $accounts,
        private readonly SequenceService $sequences,
        private readonly InventoryPostingService $inventory,
        private readonly CashAccountBootstrapService $cashAccounts,
    ) {
    }

    public function issueSales(int $businessId, int $invoiceId): SalesInvoice
    {
        return DB::transaction(function () use ($businessId, $invoiceId): SalesInvoice {
            $invoice = SalesInvoice::query()->where('business_id', $businessId)
                ->lockForUpdate()->with(['lines.item', 'paymentTerms'])
                ->findOrFail($invoiceId);

            if ($invoice->journal_entry_id) {
                return $invoice->load('journalEntry.lines.account');
            }
            if ($invoice->status !== 'draft') {
                throw ValidationException::withMessages(['invoice' => 'فقط پیش‌نویس فاکتور قابل قطعی‌سازی است.']);
            }
            if ($invoice->lines->isEmpty()) {
                throw ValidationException::withMessages(['lines' => 'فاکتور بدون ردیف قابل قطعی‌سازی نیست.']);
            }
            app(PeriodGuard::class)->assertOpen($businessId, $invoice->invoice_date->toDateString());

            $accounts = $this->accounts->ensure($businessId);
            $costOfGoodsSold = $this->inventory->issueSales($invoice);
            $total = round((float) $invoice->grand_total, 2);
            $terms = round((float) $invoice->paymentTerms->sum('amount'), 2);
            [$cash, $receivable] = $this->settlementSplit($invoice->settlement_type, $total, $terms);
            $cashAccount = $this->cashAccounts->resolve($businessId, $invoice->cash_account_id);
            if ($cash > 0) {
                $cashAccount->current_balance = round((float) $cashAccount->current_balance + $cash, 2);
                $cashAccount->save();
            }

            $lines = [];
            $this->append($lines, $cashAccount->account_id, $cash, 0, 'دریافت نقدی فاکتور فروش');
            $this->append($lines, $accounts['1200']->id, $receivable, 0, 'مطالبات از مشتری', $invoice->party_id);
            $this->append($lines, $accounts['4100']->id, 0, (float) $invoice->subtotal, 'درآمد فروش کالا و خدمات');
            $this->append($lines, $accounts['4200']->id, (float) $invoice->discount_total, 0, 'تخفیف فروش');
            $this->append($lines, $accounts['2200']->id, 0, (float) $invoice->tax_total, 'مالیات بر ارزش افزوده فروش');
            $this->append($lines, $accounts['5200']->id, $costOfGoodsSold, 0, 'بهای تمام‌شده کالای فروش‌رفته');
            $this->append($lines, $accounts['1300']->id, 0, $costOfGoodsSold, 'کاهش موجودی کالا');

            $entry = $this->createJournal(
                $businessId,
                'sales_invoice',
                $invoice->id,
                $invoice->invoice_date->toDateString(),
                'قطعی‌سازی فاکتور فروش شماره '.$invoice->number,
                $lines,
            );

            $invoice->forceFill([
                'status' => 'issued',
                'issued_at' => now(),
                'journal_entry_id' => $entry->id,
            ])->save();

            return $invoice->load(['party', 'lines', 'paymentTerms', 'journalEntry.lines.account']);
        }, 3);
    }

    public function issuePurchase(int $businessId, int $invoiceId): PurchaseInvoice
    {
        return DB::transaction(function () use ($businessId, $invoiceId): PurchaseInvoice {
            $invoice = PurchaseInvoice::query()->where('business_id', $businessId)
                ->lockForUpdate()->with(['lines.item', 'paymentTerms'])
                ->findOrFail($invoiceId);

            if ($invoice->journal_entry_id) {
                return $invoice->load('journalEntry.lines.account');
            }
            if ($invoice->status !== 'draft') {
                throw ValidationException::withMessages(['invoice' => 'فقط پیش‌نویس فاکتور قابل قطعی‌سازی است.']);
            }
            if ($invoice->lines->isEmpty()) {
                throw ValidationException::withMessages(['lines' => 'فاکتور بدون ردیف قابل قطعی‌سازی نیست.']);
            }
            app(PeriodGuard::class)->assertOpen($businessId, $invoice->invoice_date->toDateString());

            $accounts = $this->accounts->ensure($businessId);
            $this->inventory->receivePurchase($invoice);
            $total = round((float) $invoice->grand_total, 2);
            $terms = round((float) $invoice->paymentTerms->sum('amount'), 2);
            [$cash, $payable] = $this->settlementSplit($invoice->settlement_type, $total, $terms);
            $cashAccount = $this->cashAccounts->resolve($businessId, $invoice->cash_account_id);
            if ($cash > 0) {
                if ((float) $cashAccount->current_balance + 0.0001 < $cash) {
                    throw ValidationException::withMessages(['settlement_type' => 'موجودی صندوق پیش‌فرض برای تسویه نقدی فاکتور خرید کافی نیست.']);
                }
                $cashAccount->current_balance = round((float) $cashAccount->current_balance - $cash, 2);
                $cashAccount->save();
            }

            $lines = [];
            $inventoryDebit = 0.0;
            $expenseDebit = 0.0;

            foreach ($invoice->lines as $line) {
                $net = round((float) $line->quantity * (float) $line->unit_price - (float) $line->discount_amount, 2);
                if ($line->item && $line->item->tracks_inventory) {
                    $inventoryDebit += $net;
                } else {
                    $expenseDebit += $net;
                }
            }

            $this->append($lines, $accounts['1300']->id, $inventoryDebit, 0, 'افزایش بهای موجودی کالا');
            $this->append($lines, $accounts['5100']->id, $expenseDebit, 0, 'هزینه خرید خدمات و اقلام غیرانبارشونده');
            $this->append($lines, $accounts['1310']->id, (float) $invoice->tax_total, 0, 'مالیات بر ارزش افزوده خرید');
            $this->append($lines, $cashAccount->account_id, 0, $cash, 'پرداخت نقدی فاکتور خرید');
            $this->append($lines, $accounts['2100']->id, 0, $payable, 'بدهی به تأمین‌کننده', $invoice->party_id);

            $entry = $this->createJournal(
                $businessId,
                'purchase_invoice',
                $invoice->id,
                $invoice->invoice_date->toDateString(),
                'قطعی‌سازی فاکتور خرید شماره '.$invoice->number,
                $lines,
            );

            $invoice->forceFill([
                'status' => 'issued',
                'issued_at' => now(),
                'journal_entry_id' => $entry->id,
            ])->save();

            return $invoice->load(['party', 'lines', 'paymentTerms', 'journalEntry.lines.account']);
        }, 3);
    }

    public function reverseSales(int $businessId, int $invoiceId, string $reversalDate): SalesInvoice
    {
        return DB::transaction(function () use ($businessId, $invoiceId, $reversalDate): SalesInvoice {
            $invoice = SalesInvoice::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($invoiceId);

            if ($invoice->status === 'reversed') {
                return $invoice->load('journalEntry');
            }
            if ($invoice->status !== 'issued' || ! $invoice->journal_entry_id) {
                throw ValidationException::withMessages(['invoice' => 'فقط فاکتور قطعی‌شده قابل برگشت است.']);
            }
            app(PeriodGuard::class)->assertOpen($businessId, $reversalDate);

            $original = JournalEntry::query()->where('business_id', $businessId)
                ->with('lines')->lockForUpdate()->findOrFail($invoice->journal_entry_id);
            $this->inventory->reverseSales($invoice);
            $cashAccount = $this->cashAccounts->resolve($businessId, $invoice->cash_account_id);
            $cashOut = round((float) $original->lines->where('account_id', $cashAccount->account_id)->sum('debit'), 2);
            if ($cashOut > (float) $cashAccount->current_balance + 0.0001) {
                throw ValidationException::withMessages(['invoice' => 'موجودی صندوق برای برگشت بخش نقدی این فاکتور کافی نیست.']);
            }
            if ($cashOut > 0) {
                $cashAccount->current_balance = round((float) $cashAccount->current_balance - $cashOut, 2);
                $cashAccount->save();
            }
            $reversalLines = $original->lines->map(fn ($line): array => [
                'account_id' => $line->account_id,
                'debit' => (float) $line->credit,
                'credit' => (float) $line->debit,
                'description' => 'برگشت: '.($line->description ?: ''),
            ])->all();

            $reversal = $this->createJournal(
                $businessId,
                'sales_invoice_reversal',
                $invoice->id,
                $reversalDate,
                'برگشت فاکتور فروش شماره '.$invoice->number,
                $reversalLines,
                $original->id,
            );

            $original->forceFill(['status' => 'reversed'])->save();
            $invoice->forceFill(['status' => 'reversed'])->save();

            return $invoice->load('journalEntry');
        }, 3);
    }

    public function reversePurchase(int $businessId, int $invoiceId, string $reversalDate): PurchaseInvoice
    {
        return DB::transaction(function () use ($businessId, $invoiceId, $reversalDate): PurchaseInvoice {
            $invoice = PurchaseInvoice::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($invoiceId);

            if ($invoice->status === 'reversed') {
                return $invoice->load('journalEntry');
            }
            if ($invoice->status !== 'issued' || ! $invoice->journal_entry_id) {
                throw ValidationException::withMessages(['invoice' => 'فقط فاکتور قطعی‌شده قابل برگشت است.']);
            }
            app(PeriodGuard::class)->assertOpen($businessId, $reversalDate);

            $original = JournalEntry::query()->where('business_id', $businessId)
                ->with('lines')->lockForUpdate()->findOrFail($invoice->journal_entry_id);
            $this->inventory->reversePurchase($invoice);
            $cashAccount = $this->cashAccounts->resolve($businessId, $invoice->cash_account_id);
            $cashIn = round((float) $original->lines->where('account_id', $cashAccount->account_id)->sum('credit'), 2);
            if ($cashIn > 0) {
                $cashAccount->current_balance = round((float) $cashAccount->current_balance + $cashIn, 2);
                $cashAccount->save();
            }
            $reversalLines = $original->lines->map(fn ($line): array => [
                'account_id' => $line->account_id,
                'debit' => (float) $line->credit,
                'credit' => (float) $line->debit,
                'description' => 'برگشت: '.($line->description ?: ''),
            ])->all();

            $this->createJournal(
                $businessId,
                'purchase_invoice_reversal',
                $invoice->id,
                $reversalDate,
                'برگشت فاکتور خرید شماره '.$invoice->number,
                $reversalLines,
                $original->id,
            );

            $original->forceFill(['status' => 'reversed'])->save();
            $invoice->forceFill(['status' => 'reversed'])->save();

            return $invoice->load('journalEntry');
        }, 3);
    }

    private function settlementSplit(string $type, float $total, float $terms): array
    {
        if ($terms > $total + 0.01) {
            throw ValidationException::withMessages(['payment_terms' => 'جمع برنامه پرداخت از مبلغ سند بیشتر است.']);
        }

        return match ($type) {
            'cash' => $terms <= 0.01 ? [$total, 0.0] : throw ValidationException::withMessages(['payment_terms' => 'برای تسویه نقدی برنامه سررسید ثبت نکنید.']),
            'credit' => abs($terms - $total) <= 0.01 ? [0.0, $total] : throw ValidationException::withMessages(['payment_terms' => 'برنامه پرداخت اعتباری باید کل مبلغ سند را پوشش دهد.']),
            'mixed' => [round($total - $terms, 2), $terms],
            default => throw ValidationException::withMessages(['settlement_type' => 'نوع تسویه معتبر نیست.']),
        };
    }

    private function append(array &$lines, int $accountId, float $debit, float $credit, string $description, ?int $partyId = null): void
    {
        $debit = round($debit, 2);
        $credit = round($credit, 2);
        if ($debit <= 0 && $credit <= 0) {
            return;
        }
        if ($debit > 0 && $credit > 0) {
            throw new RuntimeException('A journal line cannot contain both debit and credit.');
        }

        $lines[] = [
            'account_id' => $accountId,
            'party_id' => $partyId,
            'debit' => $debit,
            'credit' => $credit,
            'description' => $description,
        ];
    }

    private function createJournal(
        int $businessId,
        string $sourceType,
        int $sourceId,
        string $date,
        string $description,
        array $lines,
        ?int $reversalOfId = null,
    ): JournalEntry {
        $debit = round(array_sum(array_column($lines, 'debit')), 2);
        $credit = round(array_sum(array_column($lines, 'credit')), 2);

        if ($lines === [] || abs($debit - $credit) > 0.01) {
            throw new RuntimeException('The generated accounting entry is not balanced.');
        }

        $entry = JournalEntry::query()->create([
            'business_id' => $businessId,
            'number' => $this->sequences->next($businessId, 'journal'),
            'entry_date' => $date,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'status' => 'posted',
            'description' => $description,
            'reversal_of_id' => $reversalOfId,
            'posted_at' => now(),
        ]);

        foreach ($lines as $index => $line) {
            $entry->lines()->create([
                'business_id' => $businessId,
                'account_id' => $line['account_id'],
                'party_id' => $line['party_id'] ?? null,
                'position' => $index + 1,
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'description' => $line['description'],
            ]);
        }

        return $entry->load('lines.account');
    }
}

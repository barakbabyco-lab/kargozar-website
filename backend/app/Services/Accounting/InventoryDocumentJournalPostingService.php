<?php

namespace App\\Services\\Accounting;

use App\\Models\\BusinessAccount;
use App\\Models\\InventoryDocument;
use App\\Models\\JournalEntry;
use DomainException;

class InventoryDocumentJournalPostingService
{
    public function post(InventoryDocument $document, int $businessId, BusinessSequenceService $sequences): ?JournalEntry
    {
        if ($document->type === 'transfer') {
            return null;
        }

        $accounts = BusinessAccount::query()
            ->where('business_id', $businessId)
            ->whereIn('code', ['1200', '3900'])
            ->where('is_active', true)
            ->where('allow_posting', true)
            ->get()->keyBy('code');

        if ($accounts->count() !== 2) {
            throw new DomainException('حساب موجودی کالا یا حساب تعدیلات موجودی فعال نیست؛ سند انبار ثبت نشد.');
        }

        $amountCents = 0;
        foreach ($document->lines as $line) {
            $quantity = (float) $line->quantity;
            $unitCost = (float) ($line->unit_cost ?? 0);
            $amountCents += (int) round($quantity * $unitCost * 100);
        }

        $entry = JournalEntry::create([
            'business_id' => $businessId,
            'number' => $sequences->next($businessId, 'journal'),
            'entry_date' => $document->document_date,
            'status' => 'posted',
            'source_type' => 'inventory_'.$document->type,
            'source_id' => $document->id,
            'description' => ($document->type === 'receipt' ? 'سند حسابداری ورود دستی انبار شماره ' : 'سند حسابداری خروج دستی انبار شماره ').$document->number,
            'posted_at' => now(),
        ]);

        $amount = $this->fromCents($amountCents);
        $inventory = $accounts->get('1200')->id;
        $adjustment = $accounts->get('3900')->id;

        if ($document->type === 'receipt') {
            $entry->lines()->create([
                'business_account_id' => $inventory,
                'description' => 'افزایش موجودی از طریق رسید دستی',
                'debit' => $amount,
                'credit' => '0.00',
            ]);
            $entry->lines()->create([
                'business_account_id' => $adjustment,
                'description' => 'مانده افتتاحیه و تعدیلات افزایشی موجودی',
                'debit' => '0.00',
                'credit' => $amount,
            ]);
        } else {
            $entry->lines()->create([
                'business_account_id' => $adjustment,
                'description' => 'هزینه/تعدیلات کاهشی موجودی',
                'debit' => $amount,
                'credit' => '0.00',
            ]);
            $entry->lines()->create([
                'business_account_id' => $inventory,
                'description' => 'کاهش موجودی از طریق حواله دستی',
                'debit' => '0.00',
                'credit' => $amount,
            ]);
        }

        return $entry->fresh()->load('lines.account:id,code,name');
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}

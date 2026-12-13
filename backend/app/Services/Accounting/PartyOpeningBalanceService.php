<?php

namespace App\\Services\\Accounting;

use App\\Models\\BusinessAccount;
use App\\Models\\BusinessParty;
use App\\Models\\JournalEntry;
use Illuminate\\Validation\\ValidationException;

class PartyOpeningBalanceService
{
    public function post(BusinessParty $party, string $side, BusinessSequenceService $sequences): JournalEntry
    {
        $amount = round((float) $party->opening_balance, 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['opening_balance' => 'برای ثبت سند افتتاحیه، مبلغ باید بیشتر از صفر باشد.']);
        }

        $debitCode = $side === 'debit' ? '1100' : '3100';
        $creditCode = $side === 'debit' ? '3100' : '2100';
        $accounts = BusinessAccount::query()
            ->where('business_id', $party->business_id)
            ->whereIn('code', [$debitCode, $creditCode])
            ->where('is_active', true)
            ->where('allow_posting', true)
            ->get()->keyBy('code');

        if ($accounts->count() !== 2) {
            throw ValidationException::withMessages(['opening_balance' => 'حساب‌های لازم برای ثبت مانده افتتاحیه فعال نیستند.']);
        }

        $entry = JournalEntry::create([
            'business_id' => $party->business_id,
            'number' => $sequences->next((int) $party->business_id, 'journal'),
            'entry_date' => now()->toDateString(),
            'status' => 'posted',
            'source_type' => 'party_opening_balance',
            'source_id' => $party->id,
            'description' => 'سند افتتاحیه مانده طرف‌حساب '.$party->name,
            'posted_at' => now(),
        ]);

        $entry->lines()->create([
            'business_account_id' => $accounts[$debitCode]->id,
            'party_id' => $side === 'debit' ? $party->id : null,
            'description' => 'مانده افتتاحیه طرف‌حساب',
            'debit' => number_format($amount, 2, '.', ''),
            'credit' => '0.00',
        ]);
        $entry->lines()->create([
            'business_account_id' => $accounts[$creditCode]->id,
            'party_id' => $side === 'credit' ? $party->id : null,
            'description' => 'طرف مقابل مانده افتتاحیه',
            'debit' => '0.00',
            'credit' => number_format($amount, 2, '.', ''),
        ]);

        return $entry->fresh()->load('lines.account:id,code,name');
    }
}

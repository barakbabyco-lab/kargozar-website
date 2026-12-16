<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\JournalEntry;
use App\Models\AccountingV2\Party;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PartyOpeningBalanceService
{
    public function __construct(
        private readonly AccountBootstrapService $accounts,
        private readonly SequenceService $sequences,
    ) {
    }

    public function post(int $businessId, Party $party): ?JournalEntry
    {
        $debit = round((float) $party->opening_debit, 2);
        $credit = round((float) $party->opening_credit, 2);

        if ($debit <= 0 && $credit <= 0) {
            return null;
        }
        if ($debit > 0 && $credit > 0) {
            throw ValidationException::withMessages(['opening_balance' => 'مانده افتتاحیه بدهکار و بستانکار را هم‌زمان وارد نکنید.']);
        }
        if ($debit > 0 && ! in_array($party->kind, ['customer', 'both'], true)) {
            throw ValidationException::withMessages(['opening_debit' => 'مانده بدهکار افتتاحیه فقط برای مشتری قابل ثبت است.']);
        }
        if ($credit > 0 && ! in_array($party->kind, ['supplier', 'both'], true)) {
            throw ValidationException::withMessages(['opening_credit' => 'مانده بستانکار افتتاحیه فقط برای تأمین‌کننده قابل ثبت است.']);
        }

        return DB::transaction(function () use ($businessId, $party, $debit, $credit): JournalEntry {
            $accounts = $this->accounts->ensure($businessId);
            $lines = $debit > 0
                ? [
                    ['account_id' => $accounts['1200']->id, 'party_id' => $party->id, 'debit' => $debit, 'credit' => 0, 'description' => 'مانده بدهکار افتتاحیه مشتری'],
                    ['account_id' => $accounts['3100']->id, 'party_id' => null, 'debit' => 0, 'credit' => $debit, 'description' => 'طرف مقابل مانده افتتاحیه'],
                ]
                : [
                    ['account_id' => $accounts['3100']->id, 'party_id' => null, 'debit' => $credit, 'credit' => 0, 'description' => 'طرف مقابل مانده افتتاحیه'],
                    ['account_id' => $accounts['2100']->id, 'party_id' => $party->id, 'debit' => 0, 'credit' => $credit, 'description' => 'مانده بستانکار افتتاحیه تأمین‌کننده'],
                ];

            $journal = JournalEntry::query()->create([
                'business_id' => $businessId,
                'number' => $this->sequences->next($businessId, 'journal'),
                'entry_date' => now()->toDateString(),
                'source_type' => 'party_opening_balance',
                'source_id' => $party->id,
                'status' => 'posted',
                'description' => 'مانده افتتاحیه طرف حساب '.$party->name,
                'posted_at' => now(),
            ]);

            foreach ($lines as $index => $line) {
                $journal->lines()->create([
                    'business_id' => $businessId,
                    'account_id' => $line['account_id'],
                    'party_id' => $line['party_id'],
                    'position' => $index + 1,
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'description' => $line['description'],
                ]);
            }

            return $journal->load('lines.account');
        }, 3);
    }
}

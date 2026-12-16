<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\JournalEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalReversalService
{
    public function __construct(private readonly SequenceService $sequences)
    {
    }

    public function reverse(int $businessId, int $entryId, string $reversalDate): JournalEntry
    {
        return DB::transaction(function () use ($businessId, $entryId, $reversalDate): JournalEntry {
            $original = JournalEntry::query()->where('business_id', $businessId)
                ->with('lines')->lockForUpdate()->findOrFail($entryId);

            if ($original->status === 'reversed') {
                return JournalEntry::query()->where('business_id', $businessId)
                    ->where('reversal_of_id', $original->id)
                    ->with('lines.account')->firstOrFail();
            }

            if ($original->source_type !== 'manual' || $original->status !== 'posted') {
                throw ValidationException::withMessages([
                    'entry' => 'فقط اسناد دستی قطعی و برگشت‌نشده از این بخش قابل برگشت هستند.',
                ]);
            }

            app(PeriodGuard::class)->assertOpen($businessId, $reversalDate);

            if ($original->lines->isEmpty()) {
                throw ValidationException::withMessages(['entry' => 'سند بدون ردیف قابل برگشت نیست.']);
            }

            $reversal = JournalEntry::query()->create([
                'business_id' => $businessId,
                'number' => $this->sequences->next($businessId, 'journal'),
                'entry_date' => $reversalDate,
                'source_type' => 'manual_reversal',
                'source_id' => $original->id,
                'status' => 'posted',
                'description' => 'برگشت سند دستی شماره '.$original->number,
                'reversal_of_id' => $original->id,
                'posted_at' => now(),
            ]);

            foreach ($original->lines as $index => $line) {
                $reversal->lines()->create([
                    'business_id' => $businessId,
                    'account_id' => $line->account_id,
                    'party_id' => $line->party_id,
                    'position' => $index + 1,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'description' => 'برگشت: '.($line->description ?: ''),
                ]);
            }

            $original->forceFill(['status' => 'reversed'])->save();

            return $reversal->load('lines.account');
        }, 3);
    }
}

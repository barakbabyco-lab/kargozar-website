<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\Account;
use App\Models\AccountingV2\JournalEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ManualJournalEntryService
{
    public function __construct(private readonly SequenceService $sequences)
    {
    }

    public function create(int $businessId, array $input): JournalEntry
    {
        Validator::make($input, [
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'min:3', 'max:5000'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'integer', 'min:1'],
            'lines.*.party_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.description' => ['nullable', 'string', 'max:191'],
        ])->validate();
                return DB::transaction(function () use ($businessId, $input): JournalEntry {
            app(PeriodGuard::class)->assertOpen($businessId, $input['entry_date']);
            $debitTotal = 0.0;
            $creditTotal = 0.0;
            $prepared = [];

            foreach (array_values($input['lines']) as $index => $line) {
                $account = Account::query()->where('business_id', $businessId)
                    ->where('is_active', true)->where('allow_posting', true)
                    ->find($line['account_id']);

                if (! $account) {
                    throw ValidationException::withMessages([
                        "lines.$index.account_id" => 'حساب انتخاب‌شده فعال یا قابل ثبت مستقیم نیست.',
                    ]);
                }

                $debit = round((float) ($line['debit'] ?? 0), 2);
                $credit = round((float) ($line['credit'] ?? 0), 2);
                if (($debit > 0 && $credit > 0) || ($debit <= 0 && $credit <= 0)) {
                    throw ValidationException::withMessages([
                        "lines.$index" => 'هر ردیف باید فقط مبلغ بدهکار یا فقط مبلغ بستانکار داشته باشد.',
                    ]);
                }

                $partyId = $line['party_id'] ?? null;
                if ($partyId !== null && ! DB::table('accounting_v2_parties')
                    ->where('business_id', $businessId)->where('id', $partyId)->exists()) {
                    throw ValidationException::withMessages([
                        "lines.$index.party_id" => 'طرف حساب انتخاب‌شده متعلق به این کسب‌وکار نیست.',
                    ]);
                }

                $debitTotal += $debit;
                $creditTotal += $credit;
                $prepared[] = [
                    'account_id' => $account->id,
                    'party_id' => $partyId,
                    'debit' => $debit,
                    'credit' => $credit,
                    'description' => $line['description'] ?? null,
                ];
            }

            $debitTotal = round($debitTotal, 2);
            $creditTotal = round($creditTotal, 2);
            if (abs($debitTotal - $creditTotal) > 0.01) {
                throw ValidationException::withMessages([
                    'lines' => 'سند تراز نیست؛ جمع بدهکار و بستانکار باید برابر باشد.',
                ]);
            }

            $entry = JournalEntry::query()->create([
                'business_id' => $businessId,
                'number' => $this->sequences->next($businessId, 'journal'),
                'entry_date' => $input['entry_date'],
                'source_type' => 'manual',
                'source_id' => null,
                'status' => 'posted',
                'description' => $input['description'],
                'posted_at' => now(),
            ]);

            foreach ($prepared as $index => $line) {
                $entry->lines()->create([
                    'business_id' => $businessId,
                    'position' => $index + 1,
                    ...$line,
                ]);
            }

            return $entry->load('lines.account');
        }, 3);
    }
}

<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\CashAccount;
use App\Models\AccountingV2\Cheque;
use App\Models\AccountingV2\JournalEntry;
use App\Models\AccountingV2\Party;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ChequeService
{
    public function __construct(
        private readonly SequenceService $sequences,
        private readonly AccountBootstrapService $accounts,
    ) {
    }

    public function create(int $businessId, array $input): Cheque
    {
        $validated = Validator::make($input, [
            'party_id' => ['required', 'integer', 'min:1'],
            'direction' => ['required', 'in:receivable,payable'],
            'cheque_number' => ['required', 'string', 'max:64'],
            'bank_name' => ['required', 'string', 'max:100'],
            'branch_name' => ['nullable', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:64'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'description' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        return DB::transaction(function () use ($businessId, $validated): Cheque {
            app(PeriodGuard::class)->assertOpen($businessId, $validated['issue_date']);

            $party = Party::query()->where('business_id', $businessId)
                ->where('is_active', true)
                ->whereIn('kind', $validated['direction'] === 'receivable' ? ['customer', 'both'] : ['supplier', 'both'])
                ->find($validated['party_id']);

            if (! $party) {
                throw ValidationException::withMessages([
                    'party_id' => 'طرف حساب انتخاب‌شده با نوع چک سازگار نیست یا فعال نیست.',
                ]);
            }

            $cheque = Cheque::query()->create([
                'business_id' => $businessId,
                'party_id' => $party->id,
                'number' => $this->sequences->next($businessId, 'cheque'),
                'cheque_number' => $validated['cheque_number'],
                'bank_name' => $validated['bank_name'],
                'branch_name' => $validated['branch_name'] ?? null,
                'account_number' => $validated['account_number'] ?? null,
                'direction' => $validated['direction'],
                'issue_date' => $validated['issue_date'],
                'due_date' => $validated['due_date'],
                'amount' => round((float) $validated['amount'], 2),
                'status' => $validated['direction'] === 'receivable' ? 'received' : 'issued',
                'description' => $validated['description'] ?? null,
            ]);

            $ledger = $this->accounts->ensure($businessId);
            if ($cheque->direction === 'receivable') {
                $journal = $this->journal(
                    $businessId,
                    $cheque,
                    $cheque->issue_date->toDateString(),
                    'cheque_received',
                    'ثبت چک دریافتی شماره '.$cheque->cheque_number,
                    [
                        [$ledger['1210']->id, $party->id, $cheque->amount, 0],
                        [$ledger['1200']->id, $party->id, 0, $cheque->amount],
                    ],
                );
                $eventType = 'received';
            } else {
                $journal = $this->journal(
                    $businessId,
                    $cheque,
                    $cheque->issue_date->toDateString(),
                    'cheque_issued',
                    'ثبت چک پرداختی شماره '.$cheque->cheque_number,
                    [
                        [$ledger['2100']->id, $party->id, $cheque->amount, 0],
                        [$ledger['2110']->id, $party->id, 0, $cheque->amount],
                    ],
                );
                $eventType = 'issued';
            }

            $cheque->events()->create([
                'business_id' => $businessId,
                'journal_entry_id' => $journal->id,
                'event_type' => $eventType,
                'event_date' => $cheque->issue_date,
                'amount' => $cheque->amount,
                'description' => $cheque->description,
            ]);

            return $cheque->load(['party', 'events.journalEntry']);
        }, 3);
    }

    public function settle(int $businessId, int $chequeId, int $cashAccountId, string $eventDate): Cheque
    {
        return DB::transaction(function () use ($businessId, $chequeId, $cashAccountId, $eventDate): Cheque {
            $cheque = Cheque::query()->where('business_id', $businessId)
                ->lockForUpdate()->with('party')->findOrFail($chequeId);

            $expected = $cheque->direction === 'receivable' ? 'received' : 'issued';
            if ($cheque->status === 'cleared' || $cheque->status === 'paid') {
                return $cheque->load(['party', 'events.journalEntry', 'events.cashAccount']);
            }
            if ($cheque->status !== $expected) {
                throw ValidationException::withMessages(['cheque' => 'وضعیت فعلی چک برای وصول یا پرداخت مناسب نیست.']);
            }

            app(PeriodGuard::class)->assertOpen($businessId, $eventDate);
            $cashAccount = CashAccount::query()->where('business_id', $businessId)
                ->where('is_active', true)->lockForUpdate()->find($cashAccountId);

            if (! $cashAccount) {
                throw ValidationException::withMessages(['cash_account_id' => 'حساب خزانه انتخاب‌شده فعال نیست.']);
            }

            $amount = (float) $cheque->amount;
            $current = (float) $cashAccount->current_balance;
            if ($cheque->direction === 'payable' && $current + 0.0001 < $amount) {
                throw ValidationException::withMessages(['cash_account_id' => 'موجودی حساب خزانه برای پرداخت چک کافی نیست.']);
            }

            $ledger = $this->accounts->ensure($businessId);
            if ($cheque->direction === 'receivable') {
                $journal = $this->journal(
                    $businessId,
                    $cheque,
                    $eventDate,
                    'cheque_cleared',
                    'وصول چک دریافتی شماره '.$cheque->cheque_number,
                    [
                        [$cashAccount->account_id, null, $amount, 0],
                        [$ledger['1210']->id, $cheque->party_id, 0, $amount],
                    ],
                );
                $newBalance = $current + $amount;
                $status = 'cleared';
                $eventType = 'cleared';
            } else {
                $journal = $this->journal(
                    $businessId,
                    $cheque,
                    $eventDate,
                    'cheque_paid',
                    'پرداخت چک شماره '.$cheque->cheque_number,
                    [
                        [$ledger['2110']->id, $cheque->party_id, $amount, 0],
                        [$cashAccount->account_id, null, 0, $amount],
                    ],
                );
                $newBalance = $current - $amount;
                $status = 'paid';
                $eventType = 'paid';
            }

            $cashAccount->forceFill(['current_balance' => round($newBalance, 2)])->save();
            $cheque->forceFill(['status' => $status])->save();
            $cheque->events()->create([
                'business_id' => $businessId,
                'journal_entry_id' => $journal->id,
                'cash_account_id' => $cashAccount->id,
                'event_type' => $eventType,
                'event_date' => $eventDate,
                'amount' => $amount,
            ]);

            return $cheque->load(['party', 'events.journalEntry', 'events.cashAccount']);
        }, 3);
    }

    public function bounce(int $businessId, int $chequeId, string $eventDate): Cheque
    {
        return DB::transaction(function () use ($businessId, $chequeId, $eventDate): Cheque {
            $cheque = Cheque::query()->where('business_id', $businessId)
                ->lockForUpdate()->with('party')->findOrFail($chequeId);

            $expected = $cheque->direction === 'receivable' ? 'received' : 'issued';
            if ($cheque->status === 'bounced') {
                return $cheque->load(['party', 'events.journalEntry']);
            }
            if ($cheque->status !== $expected) {
                throw ValidationException::withMessages(['cheque' => 'فقط چک در انتظار وصول یا پرداخت قابل برگشت است.']);
            }

            app(PeriodGuard::class)->assertOpen($businessId, $eventDate);
            $ledger = $this->accounts->ensure($businessId);
            $amount = (float) $cheque->amount;

            if ($cheque->direction === 'receivable') {
                $journal = $this->journal(
                    $businessId,
                    $cheque,
                    $eventDate,
                    'cheque_bounced',
                    'برگشت چک دریافتی شماره '.$cheque->cheque_number,
                    [
                        [$ledger['1200']->id, $cheque->party_id, $amount, 0],
                        [$ledger['1210']->id, $cheque->party_id, 0, $amount],
                    ],
                );
            } else {
                $journal = $this->journal(
                    $businessId,
                    $cheque,
                    $eventDate,
                    'cheque_bounced',
                    'برگشت چک پرداختی شماره '.$cheque->cheque_number,
                    [
                        [$ledger['2110']->id, $cheque->party_id, $amount, 0],
                        [$ledger['2100']->id, $cheque->party_id, 0, $amount],
                    ],
                );
            }

            $cheque->forceFill(['status' => 'bounced'])->save();
            $cheque->events()->create([
                'business_id' => $businessId,
                'journal_entry_id' => $journal->id,
                'event_type' => 'bounced',
                'event_date' => $eventDate,
                'amount' => $amount,
            ]);

            return $cheque->load(['party', 'events.journalEntry']);
        }, 3);
    }

    private function journal(
        int $businessId,
        Cheque $cheque,
        string $date,
        string $sourceType,
        string $description,
        array $lines,
    ): JournalEntry {
        $journal = JournalEntry::query()->create([
            'business_id' => $businessId,
            'number' => $this->sequences->next($businessId, 'journal'),
            'entry_date' => $date,
            'source_type' => $sourceType,
            'source_id' => $cheque->id,
            'status' => 'posted',
            'description' => $description,
            'posted_at' => now(),
        ]);

        foreach ($lines as $index => [$accountId, $partyId, $debit, $credit]) {
            $journal->lines()->create([
                'business_id' => $businessId,
                'account_id' => $accountId,
                'party_id' => $partyId,
                'position' => $index + 1,
                'debit' => $debit,
                'credit' => $credit,
                'description' => $description,
            ]);
        }

        return $journal;
    }
}

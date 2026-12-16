<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\Account;
use App\Models\AccountingV2\CashAccount;
use App\Models\AccountingV2\CashTransaction;
use App\Models\AccountingV2\JournalEntry;
use App\Models\AccountingV2\Party;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CashTransactionService
{
    public function __construct(
        private readonly AccountBootstrapService $accounts,
        private readonly SequenceService $sequences,
    ) {
    }

    public function create(int $businessId, array $input): CashTransaction
    {
        $validated = Validator::make($input, [
            'type' => ['required', 'in:receipt,payment,transfer'],
            'cash_account_id' => ['required', 'integer', 'min:1'],
            'related_cash_account_id' => ['nullable', 'integer', 'different:cash_account_id'],
            'party_id' => ['nullable', 'integer', 'min:1'],
            'transaction_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference_number' => ['nullable', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        if ($validated['type'] === 'transfer' && empty($validated['related_cash_account_id'])) {
            throw ValidationException::withMessages(['related_cash_account_id' => 'برای انتقال، حساب مقصد را انتخاب کنید.']);
        }
        if ($validated['type'] !== 'transfer' && empty($validated['party_id'])) {
            throw ValidationException::withMessages(['party_id' => 'برای دریافت یا پرداخت، طرف حساب را انتخاب کنید.']);
        }

                return DB::transaction(function () use ($businessId, $validated): CashTransaction {
            app(PeriodGuard::class)->assertOpen($businessId, $validated['transaction_date']);
            $cashAccount = CashAccount::query()->where('business_id', $businessId)
                ->where('is_active', true)->lockForUpdate()->find($validated['cash_account_id']);

            if (! $cashAccount) {
                throw ValidationException::withMessages(['cash_account_id' => 'صندوق یا بانک انتخاب‌شده فعال نیست.']);
            }

            $related = null;
            if ($validated['type'] === 'transfer') {
                $related = CashAccount::query()->where('business_id', $businessId)
                    ->where('is_active', true)->lockForUpdate()->find($validated['related_cash_account_id']);
                if (! $related) {
                    throw ValidationException::withMessages(['related_cash_account_id' => 'حساب مقصد فعال نیست.']);
                }
            }

            $party = null;
            if ($validated['type'] !== 'transfer') {
                $allowedKinds = $validated['type'] === 'receipt' ? ['customer', 'both'] : ['supplier', 'both'];
                $party = Party::query()->where('business_id', $businessId)
                    ->where('is_active', true)->whereIn('kind', $allowedKinds)
                    ->find($validated['party_id']);

                if (! $party) {
                    throw ValidationException::withMessages(['party_id' => 'طرف حساب انتخاب‌شده برای این عملیات فعال یا معتبر نیست.']);
                }
            }

            $amount = round((float) $validated['amount'], 2);
            if (in_array($validated['type'], ['payment', 'transfer'], true)
                && (float) $cashAccount->current_balance + 0.0001 < $amount) {
                throw ValidationException::withMessages(['amount' => 'موجودی صندوق یا بانک مبدأ برای این پرداخت کافی نیست.']);
            }

            $accountMap = $this->accounts->ensure($businessId);
            $transaction = CashTransaction::query()->create([
                'business_id' => $businessId,
                'cash_account_id' => $cashAccount->id,
                'related_cash_account_id' => $related?->id,
                'party_id' => $party?->id,
                'number' => $this->sequences->next($businessId, 'cash_transaction'),
                'transaction_date' => $validated['transaction_date'],
                'type' => $validated['type'],
                'amount' => $amount,
                'reference_number' => $validated['reference_number'] ?? null,
                'status' => 'posted',
                'description' => $validated['description'] ?? null,
            ]);

            $journalLines = match ($validated['type']) {
                'receipt' => [
                    ['account_id' => $cashAccount->account_id, 'party_id' => null, 'debit' => $amount, 'credit' => 0, 'description' => 'دریافت وجه'],
                    ['account_id' => $accountMap['1200']->id, 'party_id' => $party->id, 'debit' => 0, 'credit' => $amount, 'description' => 'کاهش مطالبات مشتری'],
                ],
                'payment' => [
                    ['account_id' => $accountMap['2100']->id, 'party_id' => $party->id, 'debit' => $amount, 'credit' => 0, 'description' => 'کاهش بدهی به تأمین‌کننده'],
                    ['account_id' => $cashAccount->account_id, 'party_id' => null, 'debit' => 0, 'credit' => $amount, 'description' => 'پرداخت وجه'],
                ],
                'transfer' => [
                    ['account_id' => $related->account_id, 'party_id' => null, 'debit' => $amount, 'credit' => 0, 'description' => 'ورود وجه به حساب مقصد'],
                    ['account_id' => $cashAccount->account_id, 'party_id' => null, 'debit' => 0, 'credit' => $amount, 'description' => 'خروج وجه از حساب مبدأ'],
                ],
            };

            $journal = JournalEntry::query()->create([
                'business_id' => $businessId,
                'number' => $this->sequences->next($businessId, 'journal'),
                'entry_date' => $validated['transaction_date'],
                'source_type' => 'cash_'.$validated['type'],
                'source_id' => $transaction->id,
                'status' => 'posted',
                'description' => ($validated['description'] ?? null) ?: match ($validated['type']) {
                    'receipt' => 'رسید دریافت شماره '.$transaction->number,
                    'payment' => 'سند پرداخت شماره '.$transaction->number,
                    'transfer' => 'انتقال وجه شماره '.$transaction->number,
                },
                'posted_at' => now(),
            ]);

            foreach ($journalLines as $index => $line) {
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

            if ($validated['type'] === 'receipt') {
                $cashAccount->current_balance = round((float) $cashAccount->current_balance + $amount, 2);
                $cashAccount->save();
            } elseif ($validated['type'] === 'payment') {
                $cashAccount->current_balance = round((float) $cashAccount->current_balance - $amount, 2);
                $cashAccount->save();
            } else {
                $cashAccount->current_balance = round((float) $cashAccount->current_balance - $amount, 2);
                $cashAccount->save();
                $related->current_balance = round((float) $related->current_balance + $amount, 2);
                $related->save();
            }

            $transaction->forceFill(['journal_entry_id' => $journal->id])->save();

            return $transaction->load(['cashAccount', 'relatedCashAccount', 'party', 'journalEntry']);
        }, 3);
    }
    public function reverse(int $businessId, int $transactionId, string $reversalDate): CashTransaction
    {
        return DB::transaction(function () use ($businessId, $transactionId, $reversalDate): CashTransaction {
            $transaction = CashTransaction::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($transactionId);

            if ($transaction->status === 'reversed') {
                return $transaction->load(['cashAccount', 'relatedCashAccount', 'party', 'journalEntry']);
            }
            app(PeriodGuard::class)->assertOpen($businessId, $reversalDate);

            $original = JournalEntry::query()->where('business_id', $businessId)
                ->with('lines')->lockForUpdate()->findOrFail($transaction->journal_entry_id);
            $cashAccount = CashAccount::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($transaction->cash_account_id);
            $related = $transaction->related_cash_account_id
                ? CashAccount::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($transaction->related_cash_account_id)
                : null;
            $amount = (float) $transaction->amount;

            if (in_array($transaction->type, ['receipt', 'transfer'], true)) {
                $balanceAccount = $transaction->type === 'transfer' ? $related : $cashAccount;
                if ((float) $balanceAccount->current_balance + 0.0001 < $amount) {
                    throw ValidationException::withMessages([
                        'transaction' => 'موجودی فعلی حساب برای برگشت این عملیات کافی نیست.',
                    ]);
                }
            }

            if ($transaction->type === 'receipt') {
                $cashAccount->current_balance = round((float) $cashAccount->current_balance - $amount, 2);
                $cashAccount->save();
            } elseif ($transaction->type === 'payment') {
                $cashAccount->current_balance = round((float) $cashAccount->current_balance + $amount, 2);
                $cashAccount->save();
            } else {
                $related->current_balance = round((float) $related->current_balance - $amount, 2);
                $related->save();
                $cashAccount->current_balance = round((float) $cashAccount->current_balance + $amount, 2);
                $cashAccount->save();
            }

            $journal = JournalEntry::query()->create([
                'business_id' => $businessId,
                'number' => $this->sequences->next($businessId, 'journal'),
                'entry_date' => $reversalDate,
                'source_type' => 'cash_'.$transaction->type.'_reversal',
                'source_id' => $transaction->id,
                'reversal_of_id' => $original->id,
                'status' => 'posted',
                'description' => 'برگشت عملیات خزانه شماره '.$transaction->number,
                'posted_at' => now(),
            ]);

            foreach ($original->lines as $index => $line) {
                $journal->lines()->create([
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
            $transaction->forceFill(['status' => 'reversed'])->save();

            return $transaction->load(['cashAccount', 'relatedCashAccount', 'party', 'journalEntry']);
        }, 3);
    }

}

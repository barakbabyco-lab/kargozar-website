<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\Account;
use App\Models\AccountingV2\CashAccount;
use App\Models\AccountingV2\JournalEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashAccountBootstrapService
{
    public function __construct(
        private readonly AccountBootstrapService $accounts,
        private readonly SequenceService $sequences,
    ) {
    }

    public function defaultAccount(int $businessId): CashAccount
    {
        return DB::transaction(function () use ($businessId): CashAccount {
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();

            $existing = CashAccount::query()->where('business_id', $businessId)
                ->where('is_default', true)->where('is_active', true)
                ->with('account')->first();

            if ($existing) {
                return $existing;
            }

            $accounts = $this->accounts->ensure($businessId);

            return CashAccount::query()->create([
                'business_id' => $businessId,
                'code' => $this->sequences->next($businessId, 'cash_account'),
                'account_id' => $accounts['1100']->id,
                'name' => 'صندوق اصلی',
                'kind' => 'cash',
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_default' => true,
                'is_active' => true,
            ])->load('account');
        }, 3);
    }

    public function resolve(int $businessId, ?int $cashAccountId = null): CashAccount
    {
        if (! $cashAccountId) {
            return $this->defaultAccount($businessId);
        }

        $account = CashAccount::query()->where('business_id', $businessId)
            ->where('is_active', true)->with('account')->find($cashAccountId);

        if (! $account) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'صندوق یا بانک انتخاب‌شده در این فضای کسب‌وکار فعال نیست.',
            ]);
        }

        return $account;
    }

    public function create(
        int $businessId,
        string $name,
        string $kind,
        float $openingBalance = 0,
        ?string $bankName = null,
        ?string $accountNumber = null,
    ): CashAccount {
        if (! in_array($kind, ['cash', 'bank'], true) || $openingBalance < 0) {
            throw ValidationException::withMessages(['cash_account' => 'اطلاعات صندوق یا بانک معتبر نیست.']);
        }

        return DB::transaction(function () use ($businessId, $name, $kind, $openingBalance, $bankName, $accountNumber): CashAccount {
            $code = $this->sequences->next($businessId, 'cash_account');
            $accounts = $this->accounts->ensure($businessId);
            $glCode = (string) (1100 + $code);

            $glAccount = Account::query()->firstOrCreate(
                ['business_id' => $businessId, 'code' => $glCode],
                [
                    'name' => ($kind === 'bank' ? 'بانک - ' : 'صندوق - ').$name,
                    'category' => 'asset',
                    'normal_balance' => 'debit',
                    'is_system' => false,
                    'allow_posting' => true,
                    'is_active' => true,
                ],
            );

            if ($glAccount->id === $accounts['1100']->id) {
                throw ValidationException::withMessages(['cash_account' => 'کد حساب صندوق تکراری است.']);
            }

            $cashAccount = CashAccount::query()->create([
                'business_id' => $businessId,
                'code' => $code,
                'account_id' => $glAccount->id,
                'name' => $name,
                'kind' => $kind,
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'opening_balance' => round($openingBalance, 2),
                'current_balance' => round($openingBalance, 2),
                'is_default' => false,
                'is_active' => true,
            ]);

            if ($openingBalance > 0) {
                $journal = JournalEntry::query()->create([
                    'business_id' => $businessId,
                    'number' => $this->sequences->next($businessId, 'journal'),
                    'entry_date' => now()->toDateString(),
                    'source_type' => 'cash_account_opening',
                    'source_id' => $cashAccount->id,
                    'status' => 'posted',
                    'description' => 'مانده افتتاحیه '.$name,
                    'posted_at' => now(),
                ]);

                $journal->lines()->createMany([
                    [
                        'business_id' => $businessId,
                        'account_id' => $glAccount->id,
                        'position' => 1,
                        'debit' => round($openingBalance, 2),
                        'credit' => 0,
                        'description' => 'مانده افتتاحیه صندوق/بانک',
                    ],
                    [
                        'business_id' => $businessId,
                        'account_id' => $accounts['3100']->id,
                        'position' => 2,
                        'debit' => 0,
                        'credit' => round($openingBalance, 2),
                        'description' => 'سرمایه و مانده افتتاحیه',
                    ],
                ]);
            }

            return $cashAccount->load('account');
        }, 3);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingCurrencyTest extends TestCase
{
    use RefreshDatabase;

    private function context(string $mobile): array
    {
        $owner = Customer::create(['mobile' => $mobile, 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'کسب‌وکار ارزی',
            'status' => 'active',
        ]);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        return [$business, $owner->createToken('currency-test')->plainTextToken, $owner];
    }

    private function addCurrency(string $token, array $headers, string $code = 'USD'): void
    {
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/currencies', [
            'code' => $code,
            'name' => $code === 'EUR' ? 'یورو' : 'دلار آمریکا',
            'symbol' => $code === 'EUR' ? '€' : '$',
            'decimal_places' => 2,
        ])->assertCreated();
    }

    private function addJournalAccounts(Business $business): array
    {
        DB::table('business_sequences')->insert([
            'business_id' => $business->id,
            'sequence_key' => 'journal',
            'next_value' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $debit = DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id,
            'code' => '1100',
            'name' => 'حساب دریافتنی',
            'category' => 'asset',
            'normal_balance' => 'debit',
            'is_system' => true,
            'is_active' => true,
            'allow_posting' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $credit = DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id,
            'code' => '3100',
            'name' => 'سرمایه',
            'category' => 'equity',
            'normal_balance' => 'credit',
            'is_system' => true,
            'is_active' => true,
            'allow_posting' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$debit, $credit];
    }

    public function test_currency_registry_seeds_base_currency_and_accepts_additional_currency(): void
    {
        [$business, $token] = $this->context('09127771001');
        $headers = ['X-Business-Id' => (string) $business->id];

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'IRR')
            ->assertJsonPath('data.0.is_base', true);

        $this->addCurrency($token, $headers);

        $this->assertDatabaseHas('business_currencies', [
            'business_id' => $business->id,
            'code' => 'USD',
            'is_base' => false,
            'is_active' => true,
        ]);
    }

    public function test_exchange_rates_are_date_specific_and_isolated_by_business(): void
    {
        [$business, $token, $owner] = $this->context('09127771002');
        [$otherBusiness] = $this->context('09127771003');
        BusinessMembership::create([
            'business_id' => $otherBusiness->id,
            'customer_id' => $owner->id,
            'role' => 'accountant',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        $headers = ['X-Business-Id' => (string) $business->id];
        $otherHeaders = ['X-Business-Id' => (string) $otherBusiness->id];

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->addCurrency($token, $headers, 'EUR');

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'EUR',
            'rate_date' => '2026-12-01',
            'rate' => '750000.0000000000',
            'source' => 'ثبت دستی',
        ])->assertCreated()->assertJsonPath('data.currency_code', 'EUR');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/exchange-rates?currency_code=EUR&from_date=2026-12-01')
            ->assertOk()->assertJsonPath('data.total', 1);

        $this->withToken($token)->withHeaders($otherHeaders)
            ->getJson('/api/v1/accounting/exchange-rates?currency_code=EUR')
            ->assertOk()->assertJsonPath('data.total', 0);
    }

    public function test_base_currency_does_not_accept_a_separate_exchange_rate(): void
    {
        [$business, $token] = $this->context('09127771004');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'IRR',
            'rate_date' => '2026-12-01',
            'rate' => 1,
        ])->assertStatus(422)->assertJsonPath('error.code', 'BASE_CURRENCY_RATE_NOT_REQUIRED');
    }

    public function test_manual_journal_stores_foreign_amount_and_historical_rate(): void
    {
        [$business, $token] = $this->context('09127771005');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->addCurrency($token, $headers);
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD',
            'rate_date' => '2026-12-01',
            'rate' => '750000',
        ])->assertCreated();

        [$debitAccount, $creditAccount] = $this->addJournalAccounts($business);

        $response = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'description' => 'سند دریافت ارزی',
            'lines' => [
                [
                    'account_id' => $debitAccount,
                    'currency_code' => 'USD',
                    'foreign_debit' => 10,
                    'foreign_credit' => 0,
                    'debit' => 7500000,
                    'credit' => 0,
                ],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 7500000],
            ],
        ])->assertCreated();

        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $response->json('data.id'),
            'currency_code' => 'USD',
            'exchange_rate' => '750000.0000000000',
            'foreign_debit' => '10.00',
            'foreign_credit' => '0.00',
            'debit' => '7500000.00',
        ]);
    }

    public function test_foreign_journal_line_rejects_base_amount_that_does_not_match_saved_rate(): void
    {
        [$business, $token] = $this->context('09127771006');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->addCurrency($token, $headers);
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD',
            'rate_date' => '2026-12-01',
            'rate' => 750000,
        ])->assertCreated();

        [$debitAccount, $creditAccount] = $this->addJournalAccounts($business);

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'lines' => [
                [
                    'account_id' => $debitAccount,
                    'currency_code' => 'USD',
                    'foreign_debit' => 10,
                    'foreign_credit' => 0,
                    'debit' => 7000000,
                    'credit' => 0,
                ],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 7000000],
            ],
        ])->assertStatus(422)->assertJsonPath('error.code', 'FOREIGN_AMOUNT_CONVERSION_MISMATCH');

        $this->assertDatabaseCount('journal_entries', 0);
    }
}

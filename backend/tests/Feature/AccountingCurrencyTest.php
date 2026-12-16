<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingCurrencyTest extends TestCase
{
    use RefreshDatabase;

    private function context(string $mobile): array
    {
        $owner = Customer::create(['mobile' => $mobile, 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'کسب‌وکار ارزی', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);

        return [$business, $owner->createToken('currency-test')->plainTextToken, $owner];
    }

    public function test_currency_registry_seeds_base_currency_and_accepts_additional_iso_currency(): void
    {
        [$business, $token] = $this->context('09127771001');
        $headers = ['X-Business-Id' => (string) $business->id];

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')
            ->assertOk()->assertJsonPath('data.0.code', 'IRR')->assertJsonPath('data.0.is_base', true);

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/currencies', [
            'code' => 'usd', 'name' => 'دلار آمریکا', 'symbol' => '$', 'decimal_places' => 2,
        ])->assertCreated()->assertJsonPath('data.code', 'USD')->assertJsonPath('data.is_base', false);

        $this->assertDatabaseHas('business_currencies', ['business_id' => $business->id, 'code' => 'USD', 'is_active' => true]);
    }

    public function test_exchange_rates_are_date_specific_and_isolated_by_business(): void
    {
        [$business, $token, $owner] = $this->context('09127771002');
        [$otherBusiness] = $this->context('09127771003');
        BusinessMembership::create(['business_id' => $otherBusiness->id, 'customer_id' => $owner->id, 'role' => 'accountant', 'status' => 'active', 'joined_at' => now()]);
        $headers = ['X-Business-Id' => (string) $business->id];
        $otherHeaders = ['X-Business-Id' => (string) $otherBusiness->id];

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/currencies', [
            'code' => 'EUR', 'name' => 'یورو', 'decimal_places' => 2,
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'EUR', 'rate_date' => '2026-12-01', 'rate' => '750000.0000000000', 'source' => 'ثبت دستی',
        ])->assertCreated()->assertJsonPath('data.currency_code', 'EUR');

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/exchange-rates?currency_code=EUR&from_date=2026-12-01')
            ->assertOk()->assertJsonPath('data.total', 1);

        $this->withToken($token)->withHeaders($otherHeaders)->getJson('/api/v1/accounting/exchange-rates?currency_code=EUR')
            ->assertOk()->assertJsonPath('data.total', 0);
    }

    public function test_base_currency_does_not_accept_a_separate_exchange_rate(): void
    {
        [$business, $token] = $this->context('09127771004');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'IRR', 'rate_date' => '2026-12-01', 'rate' => 1,
        ])->assertStatus(422)->assertJsonPath('error.code', 'BASE_CURRENCY_RATE_NOT_REQUIRED');
    }

    public function test_manual_journal_stores_foreign_amount_and_historical_rate_with_base_equivalent(): void
    {
        [$business, $token] = $this->context('09127771005');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/currencies', [
            'code' => 'USD', 'name' => 'دلار آمریکا', 'symbol' => '
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD', 'rate_date' => '2026-12-01', 'rate' => '750000',
        ])->assertCreated();

        \\Illuminate\\Support\\Facades\\DB::table('business_sequences')->insert([
            'business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $debitAccount = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id, 'code' => '1100', 'name' => 'دریافتنی ارزی',
            'category' => 'asset', 'normal_balance' => 'debit', 'is_system' => true,
            'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $creditAccount = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id, 'code' => '3100', 'name' => 'سرمایه',
            'category' => 'equity', 'normal_balance' => 'credit', 'is_system' => true,
            'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'description' => 'سند دریافت ارزی',
            'lines' => [
                ['account_id' => $debitAccount, 'currency_code' => 'USD', 'foreign_debit' => 10, 'foreign_credit' => 0, 'debit' => 7500000, 'credit' => 0],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 7500000],
            ],
        ])->assertCreated();

        $entryId = $created->json('data.id');
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $entryId, 'currency_code' => 'USD',
            'exchange_rate' => '750000.0000000000', 'foreign_debit' => '10.00',
            'foreign_credit' => '0.00', 'debit' => '7500000.00',
        ]);
    }

    public function test_foreign_journal_line_rejects_base_amount_that_does_not_match_the_saved_rate(): void
    {
        [$business, $token] = $this->context('09127771006');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/currencies', [
            'code' => 'USD', 'name' => 'دلار آمریکا', 'decimal_places' => 2,
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD', 'rate_date' => '2026-12-01', 'rate' => 750000,
        ])->assertCreated();

        \\Illuminate\\Support\\Facades\\DB::table('business_sequences')->insert([
            'business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $ids = [];
        foreach ([['1100', 'دریافتنی', 'asset', 'debit'], ['3100', 'سرمایه', 'equity', 'credit']] as [$code, $name, $category, $normal]) {
            $ids[] = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
                'business_id' => $business->id, 'code' => $code, 'name' => $name,
                'category' => $category, 'normal_balance' => $normal, 'is_system' => true,
                'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'lines' => [
                ['account_id' => $ids[0], 'currency_code' => 'USD', 'foreign_debit' => 10, 'foreign_credit' => 0, 'debit' => 7000000, 'credit' => 0],
                ['account_id' => $ids[1], 'debit' => 0, 'credit' => 7000000],
            ],
        ])->assertStatus(422)->assertJsonPath('error.code', 'FOREIGN_AMOUNT_CONVERSION_MISMATCH');
        $this->assertDatabaseCount('journal_entries', 0);
    }

}
, 'decimal_places' => 2,
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD', 'rate_date' => '2026-12-01', 'rate' => '750000',
        ])->assertCreated();

        \\Illuminate\\Support\\Facades\\DB::table('business_sequences')->insert([
            'business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $debitAccount = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id, 'code' => '1100', 'name' => 'دریافتنی ارزی',
            'category' => 'asset', 'normal_balance' => 'debit', 'is_system' => true,
            'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $creditAccount = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id, 'code' => '3100', 'name' => 'سرمایه',
            'category' => 'equity', 'normal_balance' => 'credit', 'is_system' => true,
            'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'description' => 'سند دریافت ارزی',
            'lines' => [
                ['account_id' => $debitAccount, 'currency_code' => 'USD', 'foreign_debit' => 10, 'foreign_credit' => 0, 'debit' => 7500000, 'credit' => 0],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 7500000],
            ],
        ])->assertCreated();

        $entryId = $created->json('data.id');
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $entryId, 'currency_code' => 'USD',
            'exchange_rate' => '750000.0000000000', 'foreign_debit' => '10.00',
            'foreign_credit' => '0.00', 'debit' => '7500000.00',
        ]);
    }

    public function test_foreign_journal_line_rejects_base_amount_that_does_not_match_the_saved_rate(): void
    {
        [$business, $token] = $this->context('09127771006');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/currencies', [
            'code' => 'USD', 'name' => 'دلار آمریکا', 'decimal_places' => 2,
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD', 'rate_date' => '2026-12-01', 'rate' => 750000,
        ])->assertCreated();

        \\Illuminate\\Support\\Facades\\DB::table('business_sequences')->insert([
            'business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $ids = [];
        foreach ([['1100', 'دریافتنی', 'asset', 'debit'], ['3100', 'سرمایه', 'equity', 'credit']] as [$code, $name, $category, $normal]) {
            $ids[] = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
                'business_id' => $business->id, 'code' => $code, 'name' => $name,
                'category' => $category, 'normal_balance' => $normal, 'is_system' => true,
                'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'lines' => [
                ['account_id' => $ids[0], 'currency_code' => 'USD', 'foreign_debit' => 10, 'foreign_credit' => 0, 'debit' => 7000000, 'credit' => 0],
                ['account_id' => $ids[1], 'debit' => 0, 'credit' => 7000000],
            ],
        ])->assertStatus(422)->assertJsonPath('error.code', 'FOREIGN_AMOUNT_CONVERSION_MISMATCH');
        $this->assertDatabaseCount('journal_entries', 0);
    }

}
, 'decimal_places' => 2,
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD', 'rate_date' => '2026-12-01', 'rate' => '750000',
        ])->assertCreated();

        \\Illuminate\\Support\\Facades\\DB::table('business_sequences')->insert([
            'business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $debitAccount = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id, 'code' => '1100', 'name' => 'دریافتنی ارزی',
            'category' => 'asset', 'normal_balance' => 'debit', 'is_system' => true,
            'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $creditAccount = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id, 'code' => '3100', 'name' => 'سرمایه',
            'category' => 'equity', 'normal_balance' => 'credit', 'is_system' => true,
            'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'description' => 'سند دریافت ارزی',
            'lines' => [
                ['account_id' => $debitAccount, 'currency_code' => 'USD', 'foreign_debit' => 10, 'foreign_credit' => 0, 'debit' => 7500000, 'credit' => 0],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 7500000],
            ],
        ])->assertCreated();

        $entryId = $created->json('data.id');
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $entryId, 'currency_code' => 'USD',
            'exchange_rate' => '750000.0000000000', 'foreign_debit' => '10.00',
            'foreign_credit' => '0.00', 'debit' => '7500000.00',
        ]);
    }

    public function test_foreign_journal_line_rejects_base_amount_that_does_not_match_the_saved_rate(): void
    {
        [$business, $token] = $this->context('09127771006');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/currencies', [
            'code' => 'USD', 'name' => 'دلار آمریکا', 'decimal_places' => 2,
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD', 'rate_date' => '2026-12-01', 'rate' => 750000,
        ])->assertCreated();

        \\Illuminate\\Support\\Facades\\DB::table('business_sequences')->insert([
            'business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $ids = [];
        foreach ([['1100', 'دریافتنی', 'asset', 'debit'], ['3100', 'سرمایه', 'equity', 'credit']] as [$code, $name, $category, $normal]) {
            $ids[] = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
                'business_id' => $business->id, 'code' => $code, 'name' => $name,
                'category' => $category, 'normal_balance' => $normal, 'is_system' => true,
                'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'lines' => [
                ['account_id' => $ids[0], 'currency_code' => 'USD', 'foreign_debit' => 10, 'foreign_credit' => 0, 'debit' => 7000000, 'credit' => 0],
                ['account_id' => $ids[1], 'debit' => 0, 'credit' => 7000000],
            ],
        ])->assertStatus(422)->assertJsonPath('error.code', 'FOREIGN_AMOUNT_CONVERSION_MISMATCH');
        $this->assertDatabaseCount('journal_entries', 0);
    }

}
, 'decimal_places' => 2,
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD', 'rate_date' => '2026-12-01', 'rate' => '750000',
        ])->assertCreated();

        \\Illuminate\\Support\\Facades\\DB::table('business_sequences')->insert([
            'business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $debitAccount = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id, 'code' => '1100', 'name' => 'دریافتنی ارزی',
            'category' => 'asset', 'normal_balance' => 'debit', 'is_system' => true,
            'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $creditAccount = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id, 'code' => '3100', 'name' => 'سرمایه',
            'category' => 'equity', 'normal_balance' => 'credit', 'is_system' => true,
            'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'description' => 'سند دریافت ارزی',
            'lines' => [
                ['account_id' => $debitAccount, 'currency_code' => 'USD', 'foreign_debit' => 10, 'foreign_credit' => 0, 'debit' => 7500000, 'credit' => 0],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 7500000],
            ],
        ])->assertCreated();

        $entryId = $created->json('data.id');
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $entryId, 'currency_code' => 'USD',
            'exchange_rate' => '750000.0000000000', 'foreign_debit' => '10.00',
            'foreign_credit' => '0.00', 'debit' => '7500000.00',
        ]);
    }

    public function test_foreign_journal_line_rejects_base_amount_that_does_not_match_the_saved_rate(): void
    {
        [$business, $token] = $this->context('09127771006');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/currencies', [
            'code' => 'USD', 'name' => 'دلار آمریکا', 'decimal_places' => 2,
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD', 'rate_date' => '2026-12-01', 'rate' => 750000,
        ])->assertCreated();

        \\Illuminate\\Support\\Facades\\DB::table('business_sequences')->insert([
            'business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $ids = [];
        foreach ([['1100', 'دریافتنی', 'asset', 'debit'], ['3100', 'سرمایه', 'equity', 'credit']] as [$code, $name, $category, $normal]) {
            $ids[] = \\Illuminate\\Support\\Facades\\DB::table('business_accounts')->insertGetId([
                'business_id' => $business->id, 'code' => $code, 'name' => $name,
                'category' => $category, 'normal_balance' => $normal, 'is_system' => true,
                'is_active' => true, 'allow_posting' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'lines' => [
                ['account_id' => $ids[0], 'currency_code' => 'USD', 'foreign_debit' => 10, 'foreign_credit' => 0, 'debit' => 7000000, 'credit' => 0],
                ['account_id' => $ids[1], 'debit' => 0, 'credit' => 7000000],
            ],
        ])->assertStatus(422)->assertJsonPath('error.code', 'FOREIGN_AMOUNT_CONVERSION_MISMATCH');
        $this->assertDatabaseCount('journal_entries', 0);
    }

}

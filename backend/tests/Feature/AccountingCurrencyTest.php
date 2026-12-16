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
}

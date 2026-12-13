<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingPartyOpeningBalanceTest extends TestCase
{
    use RefreshDatabase;

    private function setupBusiness(): array
    {
        $owner = Customer::create(['mobile' => '09129990001', 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'کسب‌وکار مانده افتتاحیه',
            'status' => 'active',
        ]);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        foreach (['party', 'journal'] as $key) {
            DB::table('business_sequences')->insert([
                'business_id' => $business->id,
                'sequence_key' => $key,
                'next_value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ([
            ['1100', 'حساب‌های دریافتنی', 'asset', 'debit'],
            ['2100', 'حساب‌های پرداختنی', 'liability', 'credit'],
            ['3100', 'سرمایه و مانده افتتاحیه', 'equity', 'credit'],
        ] as [$code, $name, $category, $normal]) {
            DB::table('business_accounts')->insert([
                'business_id' => $business->id,
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'normal_balance' => $normal,
                'is_system' => true,
                'is_active' => true,
                'allow_posting' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [$owner, $business, $owner->createToken('opening-balance-test')->plainTextToken];
    }

    public function test_customer_and_supplier_opening_balances_post_and_reconcile(): void
    {
        [$owner, $business, $token] = $this->setupBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];

        $customer = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'مشتری دارای مانده',
            'type' => 'customer',
            'opening_balance' => 120000,
            'opening_balance_side' => 'debit',
        ])->assertCreated()->assertJsonPath('data.opening_balance_side', 'debit');

        $supplier = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'تأمین‌کننده دارای مانده',
            'type' => 'supplier',
            'opening_balance' => 70000,
            'opening_balance_side' => 'credit',
        ])->assertCreated()->assertJsonPath('data.opening_balance_side', 'credit');

        $customerId = $customer->json('data.id');
        $supplierId = $supplier->json('data.id');
        $this->assertDatabaseHas('journal_entries', [
            'business_id' => $business->id,
            'source_type' => 'party_opening_balance',
            'source_id' => $customerId,
            'status' => 'posted',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'business_id' => $business->id,
            'source_type' => 'party_opening_balance',
            'source_id' => $supplierId,
            'status' => 'posted',
        ]);

        $receivable = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-balances?type=receivable')
            ->assertOk()->assertJsonPath('summary.opening_balance_total', '120000.00')
            ->assertJsonPath('summary.outstanding_balance', '120000.00');
        $payable = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-balances?type=payable')
            ->assertOk()->assertJsonPath('summary.opening_balance_total', '70000.00')
            ->assertJsonPath('summary.outstanding_balance', '70000.00');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/account-reconciliation')
            ->assertOk()->assertJsonPath('data.is_reconciled', true);

        $this->assertDatabaseHas('journal_entry_lines', [
            'business_account_id' => DB::table('business_accounts')->where('business_id', $business->id)->where('code', '1100')->value('id'),
            'party_id' => $customerId,
            'debit' => '120000.00',
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'business_account_id' => DB::table('business_accounts')->where('business_id', $business->id)->where('code', '2100')->value('id'),
            'party_id' => $supplierId,
            'credit' => '70000.00',
        ]);
    }

    public function test_opening_balance_direction_is_validated_and_posted_balance_cannot_be_overwritten(): void
    {
        [$owner, $business, $token] = $this->setupBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'مشتری نامعتبر',
            'type' => 'customer',
            'opening_balance' => 5000,
            'opening_balance_side' => 'credit',
        ])->assertStatus(422)->assertJsonPath('error.code', 'INVALID_OPENING_BALANCE_SIDE');

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'مشتری معتبر',
            'type' => 'customer',
            'opening_balance' => 5000,
            'opening_balance_side' => 'debit',
        ])->assertCreated();
        $id = $created->json('data.id');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/parties/'.$id, [
            'name' => 'مشتری ویرایش‌شده',
        ])->assertOk()->assertJsonPath('data.name', 'مشتری ویرایش‌شده');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/parties/'.$id, [
            'opening_balance' => 9000,
            'opening_balance_side' => 'debit',
        ])->assertStatus(409)->assertJsonPath('error.code', 'OPENING_BALANCE_ALREADY_POSTED');
    }
}

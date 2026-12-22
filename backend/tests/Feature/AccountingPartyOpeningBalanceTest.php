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
        $owner = Customer::create(['mobile' => '09129990001', 'username' => 'test-opening-balance', 'status' => 'active']);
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

        foreach (['party', 'journal', 'cash_account', 'receipt', 'payment'] as $key) {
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

    public function test_receipt_and_payment_can_settle_party_opening_balances(): void
    {
        [$owner, $business, $token] = $this->setupBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];

        $customer = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'مشتری افتتاحیه',
            'type' => 'customer',
            'opening_balance' => 100000,
            'opening_balance_side' => 'debit',
        ])->assertCreated();
        $supplier = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'تأمین‌کننده افتتاحیه',
            'type' => 'supplier',
            'opening_balance' => 50000,
            'opening_balance_side' => 'credit',
        ])->assertCreated();

        $cash = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-accounts', [
            'name' => 'صندوق تسویه',
            'type' => 'cash',
            'opening_balance' => 50000,
        ])->assertCreated();
        $cashId = $cash->json('data.id');

        $receipt = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/treasury-documents', [
            'type' => 'receipt',
            'cash_account_id' => $cashId,
            'party_id' => $customer->json('data.id'),
            'document_date' => now()->toDateString(),
            'amount' => 30000,
            'allocations' => [[
                'allocation_type' => 'opening_balance',
                'invoice_id' => $customer->json('data.id'),
                'amount' => 30000,
            ]],
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/treasury-documents/'.$receipt->json('data.id').'/post')
            ->assertOk()->assertJsonPath('data.status', 'posted');

        $payment = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/treasury-documents', [
            'type' => 'payment',
            'cash_account_id' => $cashId,
            'party_id' => $supplier->json('data.id'),
            'document_date' => now()->toDateString(),
            'amount' => 20000,
            'allocations' => [[
                'allocation_type' => 'opening_balance',
                'invoice_id' => $supplier->json('data.id'),
                'amount' => 20000,
            ]],
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/treasury-documents/'.$payment->json('data.id').'/post')
            ->assertOk()->assertJsonPath('data.status', 'posted');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-balances?type=receivable')
            ->assertOk()->assertJsonPath('summary.opening_balance_total', '100000.00')
            ->assertJsonPath('summary.settled_total', '30000.00')
            ->assertJsonPath('summary.outstanding_balance', '70000.00');
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-balances?type=payable')
            ->assertOk()->assertJsonPath('summary.opening_balance_total', '50000.00')
            ->assertJsonPath('summary.settled_total', '20000.00')
            ->assertJsonPath('summary.outstanding_balance', '30000.00');
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/account-reconciliation')
            ->assertOk()->assertJsonPath('data.is_reconciled', true);
    }


    public function test_general_and_party_ledgers_return_running_balances_and_date_openings(): void
    {
        [$owner, $business, $token] = $this->setupBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];
        $party = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'مشتری دفتر معین',
            'type' => 'customer',
            'opening_balance' => 85000,
            'opening_balance_side' => 'debit',
        ])->assertCreated();
        $partyId = $party->json('data.id');
        $accountId = DB::table('business_accounts')->where('business_id', $business->id)->where('code', '1100')->value('id');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/general-ledger?account_id='.$accountId)
            ->assertOk()->assertJsonPath('account.code', '1100')
            ->assertJsonPath('opening_balance', '0.00')
            ->assertJsonPath('closing_balance', '85000.00')
            ->assertJsonPath('data.0.party_name', 'مشتری دفتر معین');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-ledger?party_id='.$partyId)
            ->assertOk()->assertJsonPath('party.name', 'مشتری دفتر معین')
            ->assertJsonPath('opening_balance', '0.00')
            ->assertJsonPath('closing_balance', '85000.00')
            ->assertJsonPath('data.0.account_code', '1100');

        $tomorrow = now()->addDay()->toDateString();
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-ledger?party_id='.$partyId.'&from_date='.$tomorrow)
            ->assertOk()->assertJsonPath('opening_balance', '85000.00')
            ->assertJsonPath('closing_balance', '85000.00')
            ->assertJsonCount(0, 'data');
    }


    public function test_manual_journal_entry_requires_balance_and_uses_automatic_number(): void
    {
        [$owner, $business, $token] = $this->setupBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];
        $party = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'طرف‌حساب سند دستی',
            'type' => 'customer',
        ])->assertCreated();
        $receivable = DB::table('business_accounts')->where('business_id', $business->id)->where('code', '1100')->value('id');
        $equity = DB::table('business_accounts')->where('business_id', $business->id)->where('code', '3100')->value('id');

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => now()->toDateString(),
            'description' => 'سند دستی آزمایشی',
            'lines' => [
                ['account_id' => $receivable, 'party_id' => $party->json('data.id'), 'debit' => 25000, 'credit' => 0],
                ['account_id' => $equity, 'debit' => 0, 'credit' => 25000],
            ],
        ])->assertCreated()->assertJsonPath('data.number', 1)->assertJsonPath('data.status', 'posted');

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => now()->toDateString(),
            'description' => 'سند نامتوازن',
            'lines' => [
                ['account_id' => $receivable, 'debit' => 1000, 'credit' => 0],
                ['account_id' => $equity, 'debit' => 0, 'credit' => 900],
            ],
        ])->assertStatus(422)->assertJsonPath('error.code', 'JOURNAL_NOT_BALANCED');

        $this->assertDatabaseHas('business_sequences', [
            'business_id' => $business->id,
            'sequence_key' => 'journal',
            'next_value' => 2,
        ]);
    }

}

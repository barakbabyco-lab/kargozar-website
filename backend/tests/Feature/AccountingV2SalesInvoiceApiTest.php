<?php

namespace Tests\Feature;

use App\Models\AccountingV2Item;
use App\Models\AccountingV2Party;
use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingV2SalesInvoiceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_invoice_uses_saved_item_price_and_allocates_number_atomically(): void
    {
        $owner = Customer::create(['mobile' => '09129991001', 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'کسب‌وکار نسخه دوم',
            'status' => 'active',
        ]);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $party = AccountingV2Party::create([
            'business_id' => $business->id,
            'code' => 'C-0001',
            'type' => 'customer',
            'display_name' => 'مشتری نسخه دوم',
        ]);
        $item = AccountingV2Item::create([
            'business_id' => $business->id,
            'code' => 'I-0001',
            'item_type' => 'goods',
            'name' => 'کالای دارای قیمت',
            'unit' => 'عدد',
            'default_sales_price' => 125000,
            'tax_rate' => 10,
        ]);

        $token = $owner->createToken('accounting-v2-test')->plainTextToken;
        $payload = [
            'party_id' => $party->id,
            'invoice_date' => '2026-12-17',
            'lines' => [[
                'item_id' => $item->id,
                'quantity' => 2,
            ]],
        ];

        $this->withToken($token)
            ->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting-v2/sales-invoices', $payload)
            ->assertCreated()
            ->assertJsonPath('data.document_number', 'SF-00000001')
            ->assertJsonPath('data.subtotal', '250000.00')
            ->assertJsonPath('data.tax_total', '25000.00')
            ->assertJsonPath('data.grand_total', '275000.00')
            ->assertJsonPath('data.lines.0.unit_price', '125000.00')
            ->assertJsonMissingPath('data.due_date');

        $this->withToken($token)
            ->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting-v2/sales-invoices', $payload)
            ->assertCreated()
            ->assertJsonPath('data.document_number', 'SF-00000002');
    }

    public function test_master_data_endpoints_create_sequential_parties_and_items(): void
    {
        $owner = Customer::create(['mobile' => '09129991004', 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'فضای داده پایه',
            'status' => 'active',
        ]);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        $token = $owner->createToken('accounting-v2-master-data')->plainTextToken;

        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting-v2/parties', [
                'type' => 'customer',
                'display_name' => 'مشتری اول',
                'mobile' => '09120000000',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'P-00000001');

        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting-v2/items', [
                'item_type' => 'goods',
                'name' => 'محصول اول',
                'unit' => 'عدد',
                'default_sales_price' => 45000,
                'tax_rate' => 10,
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'I-00000001')
            ->assertJsonPath('data.default_sales_price', '45000.00');
    }

    public function test_sales_invoice_cannot_use_an_item_from_another_business(): void
    {
        $owner = Customer::create(['mobile' => '09129991002', 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'کسب‌وکار الف',
            'status' => 'active',
        ]);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        $party = AccountingV2Party::create([
            'business_id' => $business->id,
            'code' => 'C-0001',
            'type' => 'customer',
            'display_name' => 'مشتری',
        ]);

        $otherOwner = Customer::create(['mobile' => '09129991003', 'status' => 'active']);
        $otherBusiness = Business::create([
            'owner_customer_id' => $otherOwner->id,
            'display_name' => 'کسب‌وکار ب',
            'status' => 'active',
        ]);
        $foreignItem = AccountingV2Item::create([
            'business_id' => $otherBusiness->id,
            'code' => 'I-FOREIGN',
            'item_type' => 'goods',
            'name' => 'کالای متعلق به فضای دیگر',
            'unit' => 'عدد',
            'default_sales_price' => 5000,
        ]);

        $token = $owner->createToken('accounting-v2-scope-test')->plainTextToken;
        $this->withToken($token)
            ->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting-v2/sales-invoices', [
                'party_id' => $party->id,
                'invoice_date' => '2026-12-17',
                'lines' => [['item_id' => $foreignItem->id, 'quantity' => 1]],
            ])
            ->assertStatus(422);
    }
}

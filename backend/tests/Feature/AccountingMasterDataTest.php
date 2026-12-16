<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountingMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function workspace(Customer $owner, string $name): Business
    {
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => $name,
            'status' => 'active',
        ]);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        foreach (['party', 'item'] as $key) {
            DB::table('business_sequences')->insert([
                'business_id' => $business->id,
                'sequence_key' => $key,
                'next_value' => $key === 'party' ? 10001122 : 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $business;
    }

    public function test_party_and_item_codes_are_automatic_and_independent_per_business(): void
    {
        $owner = Customer::create(['mobile' => '09121110011', 'status' => 'active']);
        $first = $this->workspace($owner, 'کسب‌وکار اول');
        $second = $this->workspace($owner, 'کسب‌وکار دوم');
        $token = $owner->createToken('test')->plainTextToken;

        $this->withToken($token)->withHeader('X-Business-Id', (string) $first->id)
            ->postJson('/api/v1/accounting/parties', ['name' => 'مشتری اول'])
            ->assertCreated()->assertJsonPath('data.code', 10001122);

        $this->withToken($token)->withHeader('X-Business-Id', (string) $first->id)
            ->postJson('/api/v1/accounting/parties', ['name' => 'تأمین‌کننده اول', 'type' => 'supplier'])
            ->assertCreated()->assertJsonPath('data.code', 10001123);

        $this->withToken($token)->withHeader('X-Business-Id', (string) $second->id)
            ->postJson('/api/v1/accounting/parties', ['name' => 'مشتری دوم'])
            ->assertCreated()->assertJsonPath('data.code', 10001122);

        $this->withToken($token)->withHeader('X-Business-Id', (string) $first->id)
            ->postJson('/api/v1/accounting/parties', ['name' => 'مشتری سوم', 'code' => 7])
            ->assertCreated()->assertJsonPath('data.code', 10001124);

        $this->withToken($token)->withHeader('X-Business-Id', (string) $first->id)
            ->postJson('/api/v1/accounting/items', ['name' => 'کالای اول', 'sale_price' => 120000])
            ->assertCreated()->assertJsonPath('data.code', 1);

        $this->withToken($token)->withHeader('X-Business-Id', (string) $second->id)
            ->postJson('/api/v1/accounting/items', ['name' => 'خدمت دوم', 'type' => 'service'])
            ->assertCreated()->assertJsonPath('data.code', 1);
    }


    public function test_party_and_item_search_filters_all_paginated_records_by_business(): void
    {
        $owner = Customer::create(['mobile' => '09121110015', 'status' => 'active']);
        $business = $this->workspace($owner, 'جست‌وجوی اطلاعات');
        $token = $owner->createToken('search-test')->plainTextToken;

        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting/parties', ['name' => 'شرکت آفتاب', 'mobile' => '09120000001'])
            ->assertCreated();
        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting/parties', ['name' => 'فروشگاه باران', 'mobile' => '09120000002'])
            ->assertCreated();

        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->getJson('/api/v1/accounting/parties?q=آفتاب')
            ->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.data.0.name', 'شرکت آفتاب');

        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting/items', ['name' => 'پارچه پنبه‌ای', 'unit' => 'متر'])
            ->assertCreated();
        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting/items', ['name' => 'دوخت سفارشی', 'type' => 'service', 'unit' => 'دستگاه'])
            ->assertCreated();

        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->getJson('/api/v1/accounting/items?q=پنبه')
            ->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.data.0.name', 'پارچه پنبه‌ای');
    }


    public function test_master_data_search_rejects_oversized_terms_and_invalid_filters(): void
    {
        $owner = Customer::create(['mobile' => '09121110016', 'status' => 'active']);
        $business = $this->workspace($owner, 'اعتبارسنجی جست‌وجو');
        $token = $owner->createToken('search-validation')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/parties?q='.str_repeat('x', 192))->assertUnprocessable();
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/parties?type=unknown')->assertUnprocessable();
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/items?type=unknown')->assertUnprocessable();
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/items?is_active=perhaps')->assertUnprocessable();
    }

    public function test_member_cannot_read_or_change_another_business_party_or_item(): void
    {
        $owner = Customer::create(['mobile' => '09121110012', 'status' => 'active']);
        $outsider = Customer::create(['mobile' => '09121110013', 'status' => 'active']);
        $business = $this->workspace($owner, 'فضای خصوصی');
        $ownerToken = $owner->createToken('owner')->plainTextToken;

        $created = $this->withToken($ownerToken)->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting/parties', ['name' => 'مشتری محرمانه'])
            ->assertCreated();
        $partyId = $created->json('data.id');

        Sanctum::actingAs($outsider);
        $this->withHeader('X-Business-Id', (string) $business->id)
            ->getJson('/api/v1/accounting/parties/'.$partyId)
            ->assertNotFound();

        Sanctum::actingAs($outsider);
        $this->withHeader('X-Business-Id', (string) $business->id)
            ->patchJson('/api/v1/accounting/parties/'.$partyId, ['name' => 'دستکاری'])
            ->assertNotFound();
    }

    public function test_accounting_master_data_requires_authentication_and_business_context(): void
    {
        $this->getJson('/api/v1/accounting/parties')->assertUnauthorized();

        $owner = Customer::create(['mobile' => '09121110014', 'status' => 'active']);
        $this->withToken($owner->createToken('test')->plainTextToken)
            ->getJson('/api/v1/accounting/items')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'BUSINESS_CONTEXT_REQUIRED');
    }
}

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
        $owner = Customer::create(['mobile' => '09121110011', 'username' => 'test-' . md5((string) ('09121110011')), 'status' => 'active']);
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

    public function test_member_cannot_read_or_change_another_business_party_or_item(): void
    {
        $owner = Customer::create(['mobile' => '09121110012', 'username' => 'test-' . md5((string) ('09121110012')), 'status' => 'active']);
        $outsider = Customer::create(['mobile' => '09121110013', 'username' => 'test-' . md5((string) ('09121110013')), 'status' => 'active']);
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

        $owner = Customer::create(['mobile' => '09121110014', 'username' => 'test-' . md5((string) ('09121110014')), 'status' => 'active']);
        $this->withToken($owner->createToken('test')->plainTextToken)
            ->getJson('/api/v1/accounting/items')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'BUSINESS_CONTEXT_REQUIRED');
    }

    public function test_full_lookups_return_all_active_items_and_mark_non_postable_party_groups(): void
    {
        $owner = Customer::create(['mobile' => '09121110015', 'username' => 'test-' . md5((string) ('09121110015')), 'status' => 'active']);
        $business = $this->workspace($owner, 'فهرست کامل');
        $otherBusiness = $this->workspace($owner, 'فضای دوم');
        $token = $owner->createToken('complete-lookups')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $root = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/parties', ['name' => 'گروه مشتریان'])
            ->assertCreated();
        $child = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/parties', [
                'name' => 'مشتری نهایی',
                'parent_id' => $root->json('data.id'),
            ])->assertCreated();

        for ($i = 1; $i <= 30; $i++) {
            $this->withToken($token)->withHeaders($headers)
                ->postJson('/api/v1/accounting/items', [
                    'name' => 'کالای شماره '.$i,
                    'type' => 'goods',
                ])->assertCreated();
        }
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/items', [
                'name' => 'کالای غیرفعال',
                'type' => 'goods',
                'is_active' => false,
            ])->assertCreated();
        $this->withToken($token)->withHeader('X-Business-Id', (string) $otherBusiness->id)
            ->postJson('/api/v1/accounting/items', ['name' => 'کالای فضای دوم'])
            ->assertCreated();

        $partyLookup = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/parties/lookup')
            ->assertOk();
        $this->assertSame(1, $partyLookup->json('data.0.children_count'));
        $this->assertSame(0, $partyLookup->json('data.1.children_count'));
        $this->assertSame($root->json('data.id'), $partyLookup->json('data.0.id'));
        $this->assertSame($child->json('data.id'), $partyLookup->json('data.1.id'));

        $itemLookup = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/items/lookup')
            ->assertOk();
        $this->assertCount(31, $itemLookup->json('data'));
        $this->assertSame('کالای شماره 30', $itemLookup->json('data.29.name'));
        $this->assertContains('کالای غیرفعال', array_column($itemLookup->json('data'), 'name'));
        $this->assertNotContains('کالای فضای دوم', array_column($itemLookup->json('data'), 'name'));
    }

}

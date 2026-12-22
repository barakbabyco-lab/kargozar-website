<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountingWarehouseTest extends TestCase
{
    use RefreshDatabase;

    private function business(Customer $owner, string $name): Business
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
        DB::table('business_sequences')->insert([
            'business_id' => $business->id,
            'sequence_key' => 'warehouse',
            'next_value' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $business;
    }

    public function test_warehouse_codes_are_automatic_and_independent_per_business(): void
    {
        $owner = Customer::create(['mobile' => '09121113001', 'username' => 'test-' . md5((string) ('09121113001')), 'status' => 'active']);
        $first = $this->business($owner, 'انبارداری اول');
        $second = $this->business($owner, 'انبارداری دوم');
        $token = $owner->createToken('warehouse-test')->plainTextToken;

        $this->withToken($token)->withHeader('X-Business-Id', (string) $first->id)
            ->postJson('/api/v1/accounting/warehouses', ['name' => 'انبار مرکزی'])
            ->assertCreated()
            ->assertJsonPath('data.code', 1)
            ->assertJsonPath('data.is_default', true);

        $this->withToken($token)->withHeader('X-Business-Id', (string) $first->id)
            ->postJson('/api/v1/accounting/warehouses', ['name' => 'انبار شعبه'])
            ->assertCreated()
            ->assertJsonPath('data.code', 2)
            ->assertJsonPath('data.is_default', false);

        $this->withToken($token)->withHeader('X-Business-Id', (string) $second->id)
            ->postJson('/api/v1/accounting/warehouses', ['name' => 'انبار دوم'])
            ->assertCreated()
            ->assertJsonPath('data.code', 1);
    }

    public function test_setting_a_new_default_clears_the_previous_default(): void
    {
        $owner = Customer::create(['mobile' => '09121113002', 'username' => 'test-' . md5((string) ('09121113002')), 'status' => 'active']);
        $business = $this->business($owner, 'انبار پیش‌فرض');
        $token = $owner->createToken('warehouse-default-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $first = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/warehouses', ['name' => 'مرکزی'])->assertCreated();
        $second = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/warehouses', ['name' => 'شعبه'])->assertCreated();

        $this->withToken($token)->withHeaders($headers)
            ->patchJson('/api/v1/accounting/warehouses/'.$second->json('data.id'), ['is_default' => true])
            ->assertOk()->assertJsonPath('data.is_default', true);

        $this->assertDatabaseHas('business_warehouses', [
            'id' => $first->json('data.id'),
            'is_default' => false,
        ]);
        $this->assertDatabaseHas('business_warehouses', [
            'id' => $second->json('data.id'),
            'is_default' => true,
        ]);
    }

    public function test_first_warehouse_must_be_active(): void
    {
        $owner = Customer::create(['mobile' => '09121113007', 'username' => 'test-' . md5((string) ('09121113007')), 'status' => 'active']);
        $business = $this->business($owner, 'اولین انبار');
        $token = $owner->createToken('warehouse-first-active-test')->plainTextToken;

        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting/warehouses', ['name' => 'انبار غیرفعال', 'is_active' => false])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INACTIVE_DEFAULT_WAREHOUSE');
    }

    public function test_default_warehouse_cannot_be_unset_or_deactivated(): void
    {
        $owner = Customer::create(['mobile' => '09121113006', 'username' => 'test-' . md5((string) ('09121113006')), 'status' => 'active']);
        $business = $this->business($owner, 'انبار فعال');
        $token = $owner->createToken('warehouse-active-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $created = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/warehouses', ['name' => 'انبار اصلی'])
            ->assertCreated();

        $id = $created->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->patchJson('/api/v1/accounting/warehouses/'.$id, ['is_default' => false])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'DEFAULT_WAREHOUSE_REQUIRED');

        $this->withToken($token)->withHeaders($headers)
            ->patchJson('/api/v1/accounting/warehouses/'.$id, ['is_active' => false])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'DEFAULT_WAREHOUSE_REQUIRED');
    }

    public function test_default_warehouse_cannot_be_deleted_and_other_business_data_is_hidden(): void
    {
        $owner = Customer::create(['mobile' => '09121113003', 'username' => 'test-' . md5((string) ('09121113003')), 'status' => 'active']);
        $outsider = Customer::create(['mobile' => '09121113004', 'username' => 'test-' . md5((string) ('09121113004')), 'status' => 'active']);
        $business = $this->business($owner, 'انبار خصوصی');
        $token = $owner->createToken('warehouse-owner')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $created = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/warehouses', ['name' => 'انبار اصلی'])->assertCreated();

        $this->withToken($token)->withHeaders($headers)
            ->deleteJson('/api/v1/accounting/warehouses/'.$created->json('data.id'))
            ->assertStatus(409)->assertJsonPath('error.code', 'DEFAULT_WAREHOUSE');

        Sanctum::actingAs($outsider);
        $this->withHeaders($headers)->getJson('/api/v1/accounting/warehouses')
            ->assertNotFound();
    }

    public function test_warehouse_api_requires_authentication_and_business_context(): void
    {
        $this->getJson('/api/v1/accounting/warehouses')->assertUnauthorized();

        $owner = Customer::create(['mobile' => '09121113005', 'username' => 'test-' . md5((string) ('09121113005')), 'status' => 'active']);
        $this->withToken($owner->createToken('warehouse-context')->plainTextToken)
            ->getJson('/api/v1/accounting/warehouses')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'BUSINESS_CONTEXT_REQUIRED');
    }

    public function test_warehouse_lookup_returns_all_active_warehouses_beyond_first_page(): void
    {
        $owner = Customer::create(['mobile' => '09121113008', 'username' => 'test-' . md5((string) ('09121113008')), 'status' => 'active']);
        $business = $this->business($owner, 'فهرست کامل انبارها');
        $token = $owner->createToken('warehouse-lookup-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        for ($i = 1; $i <= 30; $i++) {
            $this->withToken($token)->withHeaders($headers)
                ->postJson('/api/v1/accounting/warehouses', ['name' => 'انبار شماره '.$i])
                ->assertCreated();
        }
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/warehouses', ['name' => 'انبار غیرفعال', 'is_active' => false])
            ->assertCreated();

        $lookup = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/warehouses/lookup')
            ->assertOk();
        $this->assertCount(31, $lookup->json('data'));
        $this->assertSame('انبار شماره 30', $lookup->json('data.29.name'));
        $this->assertContains('انبار غیرفعال', array_column($lookup->json('data'), 'name'));
    }

}

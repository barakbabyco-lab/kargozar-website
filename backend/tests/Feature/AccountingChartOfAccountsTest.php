<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingChartOfAccountsTest extends TestCase
{
    use RefreshDatabase;

    private function setupBusiness(): array
    {
        $owner = Customer::create(['mobile' => '09128880001', 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'کسب‌وکار کدینگ', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        DB::table('business_sequences')->insert(['business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1, 'created_at' => now(), 'updated_at' => now()]);
        foreach ([['1100','دریافتنی','asset','debit'],['3100','سرمایه','equity','credit']] as [$code,$name,$category,$normal]) {
            DB::table('business_accounts')->insert(['business_id'=>$business->id,'code'=>$code,'name'=>$name,'category'=>$category,'normal_balance'=>$normal,'is_system'=>true,'is_active'=>true,'allow_posting'=>true,'created_at'=>now(),'updated_at'=>now()]);
        }
        return [$business, $owner->createToken('chart-test')->plainTextToken];
    }

    public function test_custom_account_can_be_created_updated_and_deleted_until_used(): void
    {
        [$business, $token] = $this->setupBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];
        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/accounts', [
            'code' => '1110', 'name' => 'بانک‌های جاری', 'category' => 'asset', 'normal_balance' => 'debit',
        ])->assertCreated()->assertJsonPath('data.is_system', false);
        $id = $created->json('data.id');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/accounts/'.$id, [
            'name' => 'حساب بانک‌های جاری',
        ])->assertOk()->assertJsonPath('data.name', 'حساب بانک‌های جاری');

        $this->withToken($token)->withHeaders($headers)->deleteJson('/api/v1/accounting/accounts/'.$id)
            ->assertOk()->assertJsonPath('data.deleted', true);
    }

    public function test_system_or_used_accounts_cannot_be_deleted_and_parent_must_be_valid(): void
    {
        [$business, $token] = $this->setupBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];
        $systemId = DB::table('business_accounts')->where('business_id', $business->id)->where('code', '1100')->value('id');
        $this->withToken($token)->withHeaders($headers)->deleteJson('/api/v1/accounting/accounts/'.$systemId)
            ->assertStatus(409)->assertJsonPath('error.code', 'SYSTEM_ACCOUNT_PROTECTED');

        $group = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/accounts', [
            'code' => '1000', 'name' => 'دارایی‌های جاری', 'category' => 'asset', 'normal_balance' => 'debit', 'allow_posting' => false,
        ])->assertCreated();
        $groupId = $group->json('data.id');
        $child = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/accounts', [
            'code' => '1110', 'name' => 'بانک', 'category' => 'asset', 'normal_balance' => 'debit', 'parent_id' => $groupId,
        ])->assertCreated();
        $childId = $child->json('data.id');

        DB::table('journal_entries')->insert([
            'business_id'=>$business->id,'number'=>1,'entry_date'=>now()->toDateString(),'status'=>'posted','source_type'=>'manual','source_id'=>1,'created_at'=>now(),'updated_at'=>now(),
        ]);
        DB::table('journal_entry_lines')->insert([
            'journal_entry_id'=>DB::table('journal_entries')->where('business_id',$business->id)->value('id'),
            'business_account_id'=>$childId,'debit'=>10,'credit'=>0,'created_at'=>now(),'updated_at'=>now(),
        ]);
        $this->withToken($token)->withHeaders($headers)->deleteJson('/api/v1/accounting/accounts/'.$childId)
            ->assertStatus(409)->assertJsonPath('error.code', 'ACCOUNT_IN_USE');
        $this->withToken($token)->withHeaders($headers)->deleteJson('/api/v1/accounting/accounts/'.$groupId)
            ->assertStatus(409)->assertJsonPath('error.code', 'ACCOUNT_IN_USE');
    }


    public function test_account_hierarchy_rejects_cycles_and_parent_deactivation_with_active_children(): void
    {
        [$business, $token] = $this->setupBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];

        $parent = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/accounts', [
            'code' => '1200', 'name' => 'دارایی جاری', 'category' => 'asset', 'normal_balance' => 'debit', 'allow_posting' => false,
        ])->assertCreated();
        $parentId = $parent->json('data.id');

        $child = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/accounts', [
            'code' => '1210', 'name' => 'زیرگروه بانک‌ها', 'category' => 'asset', 'normal_balance' => 'debit', 'allow_posting' => false, 'parent_id' => $parentId,
        ])->assertCreated();
        $childId = $child->json('data.id');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/accounts/'.$parentId, [
            'parent_id' => $childId,
        ])->assertUnprocessable()->assertJsonPath('error.code', 'ACCOUNT_HIERARCHY_CYCLE');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/accounts/'.$parentId, [
            'is_active' => false,
        ])->assertStatus(409)->assertJsonPath('error.code', 'ACTIVE_ACCOUNT_CHILDREN');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/accounts/'.$childId, [
            'is_active' => false,
        ])->assertOk()->assertJsonPath('data.is_active', false);

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/accounts/'.$parentId, [
            'is_active' => false,
        ])->assertOk()->assertJsonPath('data.is_active', false);
    }

    public function test_account_endpoints_are_tenant_scoped(): void
    {
        [$business, $token] = $this->setupBusiness();
        $outsider = Customer::create(['mobile' => '09128880002', 'status' => 'active']);
        $this->actingAs($outsider);
        $this->withHeader('X-Business-Id', (string) $business->id)->getJson('/api/v1/accounting/accounts')->assertNotFound();
    }
}

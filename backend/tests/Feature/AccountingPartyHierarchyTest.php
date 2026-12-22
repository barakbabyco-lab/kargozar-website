<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingPartyHierarchyTest extends TestCase
{
    use RefreshDatabase;

    private function context(string $mobile): array
    {
        $owner = Customer::create(['mobile' => $mobile, 'username' => 'test-' . md5((string) ($mobile)), 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'کسب‌وکار تفصیلی شناور', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        DB::table('business_sequences')->insert([
            'business_id' => $business->id, 'sequence_key' => 'party', 'next_value' => 10001122,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('business_sequences')->insert([
            'business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([['1100', 'بانک', 'asset', 'debit'], ['4100', 'درآمد', 'revenue', 'credit']] as [$code, $name, $category, $normal]) {
            DB::table('business_accounts')->insert([
                'business_id' => $business->id, 'code' => $code, 'name' => $name, 'category' => $category,
                'normal_balance' => $normal, 'is_system' => true, 'is_active' => true, 'allow_posting' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        return [$business, $owner->createToken('party-hierarchy-test')->plainTextToken];
    }

    public function test_party_details_support_parent_child_levels_and_prevent_cycles(): void
    {
        [$business, $token] = $this->context('09128880121');
        $headers = ['X-Business-Id' => (string) $business->id];

        $parent = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'گروه مشتریان عمده', 'type' => 'customer',
        ])->assertCreated();
        $parentId = $parent->json('data.id');

        $child = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'مشتری عمده شماره یک', 'type' => 'customer', 'parent_id' => $parentId,
        ])->assertCreated()->assertJsonPath('data.parent_id', $parentId);
        $childId = $child->json('data.id');

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/parties?page=1')
            ->assertOk()
            ->assertJsonPath('data.data.1.parent.id', $parentId)
            ->assertJsonPath('data.data.0.children_count', 1);

        $accounts = DB::table('business_accounts')->where('business_id', $business->id)->orderBy('code')->pluck('id')->values();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-06-15',
            'lines' => [
                ['account_id' => $accounts[0], 'party_id' => $parentId, 'debit' => 100, 'credit' => 0],
                ['account_id' => $accounts[1], 'debit' => 0, 'credit' => 100],
            ],
        ])->assertStatus(422)->assertJsonPath('error.code', 'PARTY_GROUP_NOT_POSTABLE');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/parties/'.$parentId, [
            'parent_id' => $childId,
        ])->assertStatus(422)->assertJsonPath('error.code', 'INVALID_PARTY_PARENT');

        $this->withToken($token)->withHeaders($headers)->deleteJson('/api/v1/accounting/parties/'.$parentId)
            ->assertStatus(409)->assertJsonPath('error.code', 'PARTY_IN_USE');
    }

    public function test_hierarchy_report_aggregates_posted_movements_from_descendants(): void
    {
        [$business, $token] = $this->context('09128880124');
        $headers = ['X-Business-Id' => (string) $business->id];
        $parent = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'گروه فروش سازمانی', 'type' => 'customer',
        ])->assertCreated();
        $parentId = $parent->json('data.id');
        $child = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/parties', [
            'name' => 'مشتری سازمانی الف', 'type' => 'customer', 'parent_id' => $parentId,
        ])->assertCreated();
        $childId = $child->json('data.id');
        $accounts = DB::table('business_accounts')->where('business_id', $business->id)->orderBy('code')->pluck('id')->values();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-06-15',
            'lines' => [
                ['account_id' => $accounts[0], 'party_id' => $childId, 'debit' => 1250, 'credit' => 0],
                ['account_id' => $accounts[1], 'debit' => 0, 'credit' => 1250],
            ],
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/parties/hierarchy-report?from_date=2026-06-01&to_date=2026-06-30')
            ->assertOk()
            ->assertJsonPath('summary.party_count', 2)
            ->assertJsonPath('summary.debit_total', 1250)
            ->assertJsonPath('data.0.id', $parentId)
            ->assertJsonPath('data.0.debit_total', 1250)
            ->assertJsonPath('data.0.children.0.id', $childId)
            ->assertJsonPath('data.0.children.0.debit_total', 1250)
            ->assertJsonPath('data.0.closing_net_balance', 1250);

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-ledger?party_id='.$parentId.'&include_descendants=1&from_date=2026-06-01&to_date=2026-06-30')
            ->assertOk()
            ->assertJsonPath('included_party_count', 2)
            ->assertJsonPath('data.0.party_name', 'مشتری سازمانی الف')
            ->assertJsonPath('closing_balance', '1250.00');
    }

    public function test_party_parent_must_belong_to_same_business_and_be_compatible(): void
    {
        [$business, $token] = $this->context('09128880122');
        [$otherBusiness] = $this->context('09128880123');
        $otherPartyId = DB::table('business_parties')->insertGetId([
            'business_id' => $otherBusiness->id, 'code' => '10001122', 'name' => 'طرف‌حساب خارجی',
            'type' => 'customer', 'opening_balance' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->withToken($token)->withHeaders(['X-Business-Id' => (string) $business->id])
            ->postJson('/api/v1/accounting/parties', [
                'name' => 'مشتری وابسته', 'type' => 'customer', 'parent_id' => $otherPartyId,
            ])->assertStatus(422)->assertJsonPath('error.code', 'INVALID_PARTY_PARENT');
    }
}

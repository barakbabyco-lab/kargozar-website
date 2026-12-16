<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingDimensionsTest extends TestCase
{
    use RefreshDatabase;

    private function businessContext(string $mobile): array
    {
        $owner = Customer::create(['mobile' => $mobile, 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'کسب‌وکار ابعاد حسابداری', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        DB::table('business_sequences')->insert(['business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1, 'created_at' => now(), 'updated_at' => now()]);
        foreach ([['1100','بانک','asset','debit'],['4100','درآمد','revenue','credit']] as [$code,$name,$category,$normal]) {
            DB::table('business_accounts')->insert(['business_id'=>$business->id,'code'=>$code,'name'=>$name,'category'=>$category,'normal_balance'=>$normal,'is_system'=>true,'is_active'=>true,'allow_posting'=>true,'created_at'=>now(),'updated_at'=>now()]);
        }
        return [$business, $owner->createToken('dimensions-test')->plainTextToken];
    }

    public function test_cost_centers_and_projects_are_tenant_scoped_and_protected_when_used(): void
    {
        [$business, $token] = $this->businessContext('09128880101');
        [$otherBusiness, $otherToken] = $this->businessContext('09128880102');
        $headers = ['X-Business-Id' => (string) $business->id];
        $otherHeaders = ['X-Business-Id' => (string) $otherBusiness->id];

        $center = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cost-centers', [
            'code' => 'CC-01', 'name' => 'مرکز تولید',
        ])->assertCreated();
        $centerId = $center->json('data.id');
        $project = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/projects', [
            'code' => 'PR-01', 'name' => 'پروژه توسعه',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ])->assertCreated();
        $projectId = $project->json('data.id');

        $this->withToken($otherToken)->withHeaders($otherHeaders)->getJson('/api/v1/accounting/cost-centers')
            ->assertOk()->assertJsonCount(0, 'data');
        $this->withToken($otherToken)->withHeaders($otherHeaders)->patchJson('/api/v1/accounting/cost-centers/'.$centerId, ['name' => 'دستکاری'])
            ->assertNotFound();

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-06-15',
            'description' => 'سند دارای ابعاد تحلیلی',
            'lines' => [
                ['account_id' => DB::table('business_accounts')->where('business_id', $business->id)->where('code', '1100')->value('id'), 'cost_center_id' => $centerId, 'project_id' => $projectId, 'debit' => 250, 'credit' => 0],
                ['account_id' => DB::table('business_accounts')->where('business_id', $business->id)->where('code', '4100')->value('id'), 'debit' => 0, 'credit' => 250],
            ],
        ])->assertCreated();

        $line = DB::table('journal_entry_lines')->whereNotNull('cost_center_id')->first();
        $this->assertNotNull($line);
        $this->assertSame($centerId, (int) $line->cost_center_id);
        $this->assertSame($projectId, (int) $line->project_id);

        $this->withToken($token)->withHeaders($headers)->deleteJson('/api/v1/accounting/cost-centers/'.$centerId)
            ->assertStatus(409)->assertJsonPath('error.code', 'COST_CENTER_IN_USE');
        $this->withToken($token)->withHeaders($headers)->deleteJson('/api/v1/accounting/projects/'.$projectId)
            ->assertStatus(409)->assertJsonPath('error.code', 'PROJECT_IN_USE');
    }

    public function test_journal_lines_reject_dimensions_from_another_business(): void
    {
        [$business, $token] = $this->businessContext('09128880103');
        [$otherBusiness, $otherToken] = $this->businessContext('09128880104');
        $otherCenter = $this->withToken($otherToken)->withHeaders(['X-Business-Id' => (string) $otherBusiness->id])
            ->postJson('/api/v1/accounting/cost-centers', ['code' => 'CC-X', 'name' => 'مرکز خارجی'])
            ->assertCreated()->json('data.id');
        $headers = ['X-Business-Id' => (string) $business->id];
        $accounts = DB::table('business_accounts')->where('business_id', $business->id)->orderBy('code')->pluck('id')->values();

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-06-15',
            'lines' => [
                ['account_id' => $accounts[0], 'cost_center_id' => $otherCenter, 'debit' => 100, 'credit' => 0],
                ['account_id' => $accounts[1], 'debit' => 0, 'credit' => 100],
            ],
        ])->assertStatus(422)->assertJsonPath('error.code', 'COST_CENTER_NOT_FOUND');
    }
}

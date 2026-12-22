<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountingDimensionsTest extends TestCase
{
    use RefreshDatabase;

    private function businessContext(string $mobile): array
    {
        $owner = Customer::create(['mobile' => $mobile, 'username' => 'test-' . md5((string) ($mobile)), 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'کسب‌وکار ابعاد حسابداری', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        DB::table('business_sequences')->insert(['business_id' => $business->id, 'sequence_key' => 'journal', 'next_value' => 1, 'created_at' => now(), 'updated_at' => now()]);
        foreach ([['1100','بانک','asset','debit'],['4100','درآمد','revenue','credit']] as [$code,$name,$category,$normal]) {
            DB::table('business_accounts')->insert(['business_id'=>$business->id,'code'=>$code,'name'=>$name,'category'=>$category,'normal_balance'=>$normal,'is_system'=>true,'is_active'=>true,'allow_posting'=>true,'created_at'=>now(),'updated_at'=>now()]);
        }
        return [$business, $owner->createToken('dimensions-test')->plainTextToken];
    }

    public function test_cost_centers_and_projects_are_persisted_and_protected_when_used(): void
    {
        [$business, $token] = $this->businessContext('09128880101');
        $headers = ['X-Business-Id' => (string) $business->id];

        $center = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cost-centers', [
            'code' => 'CC-01', 'name' => 'مرکز تولید',
        ])->assertCreated();
        $centerId = $center->json('data.id');
        $project = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/projects', [
            'code' => 'PR-01', 'name' => 'پروژه توسعه',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ])->assertCreated();
        $projectId = $project->json('data.id');

        $journal = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-06-15',
            'document_number_2' => 'EXT-2026-01',
            'document_number_3' => 'BR-0007',
            'description' => 'سند دارای ابعاد تحلیلی',
            'lines' => [
                ['account_id' => DB::table('business_accounts')->where('business_id', $business->id)->where('code', '1100')->value('id'), 'cost_center_id' => $centerId, 'project_id' => $projectId, 'debit' => 250, 'credit' => 0],
                ['account_id' => DB::table('business_accounts')->where('business_id', $business->id)->where('code', '4100')->value('id'), 'debit' => 0, 'credit' => 250],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.document_number_2', 'EXT-2026-01')
            ->assertJsonPath('data.document_number_3', 'BR-0007');

        $this->assertDatabaseHas('journal_entries', ['document_number_2' => 'EXT-2026-01', 'document_number_3' => 'BR-0007']);
        $line = DB::table('journal_entry_lines')->whereNotNull('cost_center_id')->first();
        $this->assertNotNull($line);
        $this->assertSame($centerId, (int) $line->cost_center_id);
        $this->assertSame($projectId, (int) $line->project_id);

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/reports/cost-centers?from_date=2026-06-01&to_date=2026-06-30')
            ->assertOk()
            ->assertJsonPath('summary.dimension_count', 1)
            ->assertJsonPath('data.0.id', $centerId)
            ->assertJsonPath('data.0.debit_total', '250.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/reports/projects?from_date=2026-06-01&to_date=2026-06-30')
            ->assertOk()
            ->assertJsonPath('summary.dimension_count', 1)
            ->assertJsonPath('data.0.id', $projectId)
            ->assertJsonPath('data.0.credit_total', '0.00');


        $this->withToken($token)->withHeaders($headers)->deleteJson('/api/v1/accounting/cost-centers/'.$centerId)
            ->assertStatus(409)->assertJsonPath('error.code', 'COST_CENTER_IN_USE');
        $this->withToken($token)->withHeaders($headers)->deleteJson('/api/v1/accounting/projects/'.$projectId)
            ->assertStatus(409)->assertJsonPath('error.code', 'PROJECT_IN_USE');
    }

    public function test_journal_lines_reject_dimensions_from_another_business(): void
    {
        [$business, $token] = $this->businessContext('09128880103');
        [$otherBusiness] = $this->businessContext('09128880104');
        $otherCenter = DB::table('business_cost_centers')->insertGetId([
            'business_id' => $otherBusiness->id, 'code' => 'CC-X', 'name' => 'مرکز خارجی',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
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

    public function test_chart_of_accounts_supports_parent_child_and_protects_group_accounts(): void
    {
        [$business, $token] = $this->businessContext('09128880105');
        $headers = ['X-Business-Id' => (string) $business->id];

        $group = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/accounts', [
            'code' => '1200', 'name' => 'حساب‌های دریافتنی', 'category' => 'asset',
            'normal_balance' => 'debit', 'allow_posting' => false,
        ])->assertCreated();
        $groupId = $group->json('data.id');

        $leaf = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/accounts', [
            'code' => '1201', 'name' => 'مشتریان', 'category' => 'asset',
            'normal_balance' => 'debit', 'parent_id' => $groupId,
        ])->assertCreated()->assertJsonPath('data.parent_id', $groupId);
        $leafId = $leaf->json('data.id');

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/accounts')
            ->assertOk()
            ->assertJsonFragment(['id' => $groupId, 'children_count' => 1])
            ->assertJsonFragment(['id' => $leafId, 'parent_id' => $groupId]);

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/accounts/'.$groupId, [
            'parent_id' => $leafId,
        ])->assertStatus(422)->assertJsonPath('error.code', 'ACCOUNT_HIERARCHY_CYCLE');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/accounts/'.$groupId, [
            'allow_posting' => true,
        ])->assertStatus(409)->assertJsonPath('error.code', 'ACCOUNT_HAS_CHILDREN');

        $this->withToken($token)->withHeaders($headers)->deleteJson('/api/v1/accounting/accounts/'.$groupId)
            ->assertStatus(409)->assertJsonPath('error.code', 'ACCOUNT_IN_USE');
    }

    public function test_chart_of_accounts_rejects_parent_from_another_business(): void
    {
        [$business, $token] = $this->businessContext('09128880106');
        [$otherBusiness] = $this->businessContext('09128880107');
        // Seed the foreign parent directly so this test does not switch Sanctum identities
        // midway through one test case; the request itself must remain authenticated as owner.
        $otherGroupId = DB::table('business_accounts')->insertGetId([
            'business_id' => $otherBusiness->id, 'code' => '1200', 'name' => 'گروه خارجی',
            'category' => 'asset', 'normal_balance' => 'debit', 'is_system' => false,
            'is_active' => true, 'allow_posting' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->withToken($token)->withHeaders(['X-Business-Id' => (string) $business->id])
            ->postJson('/api/v1/accounting/accounts', [
                'code' => '1201', 'name' => 'حساب وابسته', 'category' => 'asset',
                'normal_balance' => 'debit', 'parent_id' => $otherGroupId,
            ])->assertStatus(422)->assertJsonPath('error.code', 'INVALID_ACCOUNT_PARENT');
    }


    public function test_journal_templates_are_business_scoped_and_reusable(): void
    {
        [$business, $token] = $this->businessContext('09128880115');
        [$otherBusiness] = $this->businessContext('09128880116');
        BusinessMembership::create(['business_id' => $otherBusiness->id, 'customer_id' => $business->owner_customer_id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        $headers = ['X-Business-Id' => (string) $business->id];
        $accountId = DB::table('business_accounts')->where('business_id', $business->id)->where('code', '1100')->value('id');
        $offsetAccountId = DB::table('business_accounts')->where('business_id', $business->id)->where('code', '4100')->value('id');

        $created = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-templates', [
                'name' => 'الگوی دریافت از مشتری',
                'description' => 'الگوی سند دریافت',
                'lines' => [
                    ['account_id' => $accountId, 'debit' => 0, 'credit' => 0, 'description' => 'بدهکار'],
                    ['account_id' => $offsetAccountId, 'debit' => 0, 'credit' => 0, 'description' => 'بستانکار'],
                ],
            ])->assertCreated()
            ->assertJsonPath('data.name', 'الگوی دریافت از مشتری');
        $templateId = $created->json('data.id');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-templates')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.lines.0.account_id', $accountId);

        $this->withToken($token)->withHeader('X-Business-Id', (string) $otherBusiness->id)
            ->getJson('/api/v1/accounting/journal-templates')
            ->assertOk()->assertJsonCount(0, 'data');
        $this->withToken($token)->withHeader('X-Business-Id', (string) $otherBusiness->id)
            ->deleteJson('/api/v1/accounting/journal-templates/'.$templateId)
            ->assertNotFound();

        $this->withToken($token)->withHeaders($headers)
            ->deleteJson('/api/v1/accounting/journal-templates/'.$templateId)
            ->assertOk()->assertJsonPath('data.deleted', true);
    }


    public function test_journal_attachments_are_business_scoped_and_downloadable(): void
    {
        Storage::fake('local');
        [$business, $token] = $this->businessContext('09128880117');
        $headers = ['X-Business-Id' => (string) $business->id];
        $debitAccount = DB::table('business_accounts')->where('business_id', $business->id)->where('code', '1100')->value('id');
        $creditAccount = DB::table('business_accounts')->where('business_id', $business->id)->where('code', '4100')->value('id');

        $journal = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-entries', [
                'entry_date' => now()->toDateString(),
                'description' => 'سند دارای پیوست',
                'lines' => [
                    ['account_id' => $debitAccount, 'debit' => 100, 'credit' => 0],
                    ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 100],
                ],
            ])->assertCreated();
        $entryId = $journal->json('data.id');

        $uploaded = $this->withToken($token)->withHeaders($headers)
            ->post('/api/v1/accounting/journal-entries/'.$entryId.'/attachments', [
                'file' => UploadedFile::fake()->create('supporting-document.pdf', 100, 'application/pdf'),
            ])->assertCreated()
            ->assertJsonPath('data.original_name', 'supporting-document.pdf');
        $attachmentId = $uploaded->json('data.id');
        $path = DB::table('journal_entry_attachments')->where('id', $attachmentId)->value('path');
        Storage::disk('local')->assertExists($path);

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries/'.$entryId.'/attachments')
            ->assertOk()->assertJsonCount(1, 'data');
        $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/journal-entry-attachments/'.$attachmentId.'/download')
            ->assertOk();
        $this->withToken($token)->withHeaders($headers)
            ->deleteJson('/api/v1/accounting/journal-entry-attachments/'.$attachmentId)
            ->assertOk()->assertJsonPath('data.deleted', true);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseMissing('journal_entry_attachments', ['id' => $attachmentId]);
    }

}

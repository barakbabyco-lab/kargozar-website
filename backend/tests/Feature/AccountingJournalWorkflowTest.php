<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingJournalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_journal_is_excluded_from_ledger_until_it_is_posted(): void
    {
        $owner = Customer::create(['mobile' => '09121115009', 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'کسب‌وکار آزمون گردش سند',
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
            'sequence_key' => 'journal',
            'next_value' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $debitAccount = DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id,
            'code' => '1100',
            'name' => 'حساب دریافتنی',
            'category' => 'asset',
            'normal_balance' => 'debit',
            'is_system' => true,
            'is_active' => true,
            'allow_posting' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $creditAccount = DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id,
            'code' => '4100',
            'name' => 'درآمد فروش',
            'category' => 'revenue',
            'normal_balance' => 'credit',
            'is_system' => true,
            'is_active' => true,
            'allow_posting' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = $owner->createToken('journal-workflow-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $costCenter = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/analytic-dimensions/cost-centers', [
                'code' => 'CC-01',
                'name' => 'مرکز اداری',
            ])->assertCreated();
        $project = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/analytic-dimensions/projects', [
                'code' => 'PR-01',
                'name' => 'پروژه نمونه',
                'status' => 'active',
            ])->assertCreated();
        $costCenterId = $costCenter->json('data.id');
        $projectId = $project->json('data.id');
        $payload = [
            'entry_date' => now()->toDateString(),
            'description' => 'سند آزمایشی پیش‌نویس',
            'status' => 'draft',
            'lines' => [
                ['account_id' => $debitAccount, 'cost_center_id' => $costCenterId, 'project_id' => $projectId, 'debit' => 125000, 'credit' => 0],
                ['account_id' => $creditAccount, 'cost_center_id' => $costCenterId, 'project_id' => $projectId, 'debit' => 0, 'credit' => 125000],
            ],
        ];

        $created = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-entries', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.posted_at', null);

        $entryId = $created->json('data.id');

        $template = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-templates', [
                'name' => 'الگوی فروش آزمایشی',
                'description' => 'الگوی سند نمونه',
                'lines' => $payload['lines'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'الگوی فروش آزمایشی');
        $templateId = $template->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-templates/'.$templateId)
            ->assertOk()
            ->assertJsonCount(2, 'data.lines')
            ->assertJsonPath('data.lines.0.cost_center_id', $costCenterId)
            ->assertJsonPath('data.lines.0.project_id', $projectId);
        $this->withToken($token)->withHeaders($headers)
            ->deleteJson('/api/v1/accounting/journal-templates/'.$templateId)
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $updatedPayload = $payload;
        $updatedPayload['description'] = 'پیش‌نویس ویرایش‌شده';
        $updatedPayload['lines'][0]['debit'] = 130000;
        $updatedPayload['lines'][1]['credit'] = 130000;
        $this->withToken($token)->withHeaders($headers)
            ->patchJson('/api/v1/accounting/journal-entries/'.$entryId, $updatedPayload)
            ->assertOk()
            ->assertJsonPath('data.description', 'پیش‌نویس ویرایش‌شده');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/trial-balance')
            ->assertOk()
            ->assertJsonPath('summary.total_debit', '0.00')
            ->assertJsonPath('summary.total_credit', '0.00');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-entries/'.$entryId.'/transition', ['status' => 'temporary'])
            ->assertOk()
            ->assertJsonPath('data.status', 'temporary');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-entries/'.$entryId.'/transition', ['status' => 'approved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/trial-balance')
            ->assertOk()
            ->assertJsonPath('summary.total_debit', '0.00')
            ->assertJsonPath('summary.total_credit', '0.00');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-entries/'.$entryId.'/post')
            ->assertOk()
            ->assertJsonPath('data.status', 'posted');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/trial-balance')
            ->assertOk()
            ->assertJsonPath('summary.total_debit', '130000.00')
            ->assertJsonPath('summary.total_credit', '130000.00');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-entries/'.$entryId.'/post')
            ->assertOk()
            ->assertJsonPath('data.status', 'posted');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/analytic-dimensions/cost-centers/'.$costCenterId.'/ledger')
            ->assertOk()
            ->assertJsonPath('total_debit', '130000.00')
            ->assertJsonPath('total_credit', '130000.00');
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/analytic-dimensions/projects/'.$projectId.'/ledger')
            ->assertOk()
            ->assertJsonPath('total_debit', '130000.00')
            ->assertJsonPath('total_credit', '130000.00');

        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $entryId,
            'business_account_id' => $debitAccount,
            'cost_center_id' => $costCenterId,
            'project_id' => $projectId,
        ]);
        $this->assertSame(1, DB::table('journal_entries')->where('business_id', $business->id)->count());
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/journal-book')
            ->assertOk()->assertJsonPath('summary.entry_count', 1)
            ->assertJsonPath('summary.line_count', 2)
            ->assertJsonPath('summary.total_debit', '130000.00')
            ->assertJsonPath('summary.total_credit', '130000.00');


        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-entries/'.$entryId.'/reverse')
            ->assertOk()->assertJsonPath('data.status', 'posted');
        $this->assertNotNull(DB::table('journal_entries')->where('id', $entryId)->value('reversed_at'));
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/journal-book')
            ->assertOk()->assertJsonPath('summary.entry_count', 2)
            ->assertJsonPath('summary.line_count', 4)
            ->assertJsonPath('summary.total_debit', '260000.00')
            ->assertJsonPath('summary.total_credit', '260000.00')
            ->assertJsonPath('data.data.0.is_reversed', true);

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/trial-balance')
            ->assertOk()
            ->assertJsonPath('summary.total_debit', '260000.00')
            ->assertJsonPath('summary.total_credit', '260000.00');
        foreach ([$debitAccount, $creditAccount] as $accountId) {
            $net = DB::table('journal_entry_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                ->where('journal_entries.business_id', $business->id)
                ->where('journal_entries.status', 'posted')
                ->where('journal_entry_lines.business_account_id', $accountId)
                ->selectRaw('COALESCE(SUM(journal_entry_lines.debit - journal_entry_lines.credit), 0) as balance')
                ->value('balance');
            $this->assertSame(0.0, (float) $net);
        }
        $this->assertDatabaseHas('journal_entries', [
            'id' => $entryId,
            'business_id' => $business->id,
            'status' => 'posted',
        ]);
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/analytic-dimensions/cost-centers/'.$costCenterId.'/ledger')
            ->assertOk()
            ->assertJsonPath('closing_balance', '0.00');
        $this->assertDatabaseHas('journal_entries', [
            'business_id' => $business->id,
            'source_type' => 'manual_journal_reversal',
            'source_id' => $entryId,
            'status' => 'posted',
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'business_account_id' => $debitAccount,
            'cost_center_id' => $costCenterId,
            'project_id' => $projectId,
            'credit' => '130000.00',
        ]);
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-entries/'.$entryId.'/reverse')
            ->assertStatus(409)->assertJsonPath('error.code', 'JOURNAL_ALREADY_REVERSED');
        $this->assertSame(2, DB::table('journal_entries')->where('business_id', $business->id)->count());
    }
}

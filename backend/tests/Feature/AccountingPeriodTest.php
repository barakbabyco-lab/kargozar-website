<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use App\Services\Accounting\AccountingPeriodService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccountingPeriodTest extends TestCase
{
    use RefreshDatabase;

    private function ownerContext(): array
    {
        $owner = Customer::create(['mobile' => '09127770001', 'username' => 'test-' . md5((string) ('09127770001')), 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'دوره مالی', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);

        return [$business, $owner->createToken('period-test')->plainTextToken];
    }

    public function test_owner_can_create_close_and_reopen_non_overlapping_periods(): void
    {
        [$business, $token] = $this->ownerContext();
        $headers = ['X-Business-Id' => (string) $business->id];
        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/periods', [
            'name' => 'سال مالی ۱۴۰۵', 'starts_on' => '2026-03-21', 'ends_on' => '2027-03-20',
        ])->assertCreated();
        $id = $created->json('data.id');

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/periods', [
            'name' => 'دوره هم‌پوشان', 'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31',
        ])->assertStatus(409)->assertJsonPath('error.code', 'ACCOUNTING_PERIOD_OVERLAP');

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/periods/'.$id.'/close')
            ->assertOk()->assertJsonPath('data.status', 'closed');
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/periods/'.$id.'/reopen')
            ->assertOk()->assertJsonPath('data.status', 'open');
    }

    public function test_closed_period_rejects_posting_dates(): void
    {
        [$business] = $this->ownerContext();
        \Illuminate\Support\Facades\DB::table('business_accounting_periods')->insert([
            'business_id' => $business->id,
            'name' => 'بسته',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'closed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            app(AccountingPeriodService::class)->assertOpen($business->id, '2026-06-15');
            $this->fail('A closed accounting period must reject posting.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
    }

    public function test_non_owner_cannot_manage_periods(): void
    {
        [$business] = $this->ownerContext();
        $member = Customer::create(['mobile' => '09127770002', 'username' => 'test-' . md5((string) ('09127770002')), 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $member->id, 'role' => 'accountant', 'status' => 'active', 'joined_at' => now()]);
        $token = $member->createToken('period-member')->plainTextToken;

        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting/periods', [
                'name' => 'غیرمجاز', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
            ])->assertForbidden()->assertJsonPath('error.code', 'PERIOD_MANAGEMENT_FORBIDDEN');
    }
    public function test_manual_journal_posting_is_blocked_inside_a_closed_period(): void
    {
        [$business, $token] = $this->ownerContext();
        \Illuminate\Support\Facades\DB::table('business_accounting_periods')->insert([
            'business_id' => $business->id,
            'name' => 'دوره بسته',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'closed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \Illuminate\Support\Facades\DB::table('business_sequences')->insert([
            'business_id' => $business->id,
            'sequence_key' => 'journal',
            'next_value' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ids = [];
        foreach ([['1100','دریافتنی','asset','debit'], ['3100','سرمایه','equity','credit']] as [$code,$name,$category,$normal]) {
            $ids[] = \Illuminate\Support\Facades\DB::table('business_accounts')->insertGetId([
                'business_id' => $business->id, 'code' => $code, 'name' => $name,
                'category' => $category, 'normal_balance' => $normal,
                'is_system' => true, 'is_active' => true, 'allow_posting' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting/journal-entries', [
                'entry_date' => '2026-06-15',
                'description' => 'سند در دوره بسته',
                'lines' => [
                    ['account_id' => $ids[0], 'debit' => 100, 'credit' => 0],
                    ['account_id' => $ids[1], 'debit' => 0, 'credit' => 100],
                ],
            ])->assertStatus(422);
        $this->assertDatabaseCount('journal_entries', 0);
    }


    public function test_period_cannot_close_while_a_posted_journal_is_unbalanced(): void
    {
        [$business, $token] = $this->ownerContext();
        $periodId = \Illuminate\Support\Facades\DB::table('business_accounting_periods')->insertGetId([
            'business_id' => $business->id,
            'name' => 'دوره نیازمند اصلاح',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $accountIds = [];
        foreach ([['1100', 'دریافتنی', 'asset', 'debit'], ['3100', 'سرمایه', 'equity', 'credit']] as [$code, $name, $category, $normal]) {
            $accountIds[] = \Illuminate\Support\Facades\DB::table('business_accounts')->insertGetId([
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

        $entryId = \Illuminate\Support\Facades\DB::table('journal_entries')->insertGetId([
            'business_id' => $business->id,
            'number' => 1,
            'entry_date' => '2026-06-15',
            'status' => 'posted',
            'description' => 'سند نامتوازن آزمایشی',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \Illuminate\Support\Facades\DB::table('journal_entry_lines')->insert([
            ['journal_entry_id' => $entryId, 'business_account_id' => $accountIds[0], 'debit' => 100, 'credit' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['journal_entry_id' => $entryId, 'business_account_id' => $accountIds[1], 'debit' => 0, 'credit' => 90, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withToken($token)->withHeader('X-Business-Id', (string) $business->id)
            ->postJson('/api/v1/accounting/periods/'.$periodId.'/close')
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'ACCOUNTING_PERIOD_HAS_INVALID_JOURNALS')
            ->assertJsonPath('error.invalid_journal_count', 1);

        $this->assertDatabaseHas('business_accounting_periods', ['id' => $periodId, 'status' => 'open']);
    }

}

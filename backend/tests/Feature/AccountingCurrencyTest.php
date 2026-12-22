<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\BusinessItem;
use App\Models\BusinessParty;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingCurrencyTest extends TestCase
{
    use RefreshDatabase;

    private function context(string $mobile): array
    {
        $owner = Customer::create(['mobile' => $mobile, 'username' => 'test-' . md5((string) ($mobile)), 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'کسب‌وکار ارزی',
            'status' => 'active',
        ]);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        return [$business, $owner->createToken('currency-test')->plainTextToken, $owner];
    }

    private function addCurrency(string $token, array $headers, string $code = 'USD'): void
    {
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/currencies', [
            'code' => $code,
            'name' => $code === 'EUR' ? 'یورو' : 'دلار آمریکا',
            'symbol' => $code === 'EUR' ? '€' : '$',
            'decimal_places' => 2,
        ])->assertCreated();
    }

    private function addJournalAccounts(Business $business): array
    {
        DB::table('business_sequences')->insert([
            'business_id' => $business->id,
            'sequence_key' => 'journal',
            'next_value' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $debit = DB::table('business_accounts')->insertGetId([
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
        $credit = DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id,
            'code' => '3100',
            'name' => 'سرمایه',
            'category' => 'equity',
            'normal_balance' => 'credit',
            'is_system' => true,
            'is_active' => true,
            'allow_posting' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$debit, $credit];
    }

    public function test_fx_revaluation_preview_uses_period_end_rate_for_selected_monetary_asset(): void
    {
        [$business, $token] = $this->context('09127771019');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->addCurrency($token, $headers, 'USD');

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD',
            'rate_date' => '2026-12-31',
            'rate' => 11000,
            'source' => 'آزمون نرخ پایان دوره',
        ])->assertCreated();

        [$assetAccount, $equityAccount] = $this->addJournalAccounts($business);
        DB::table('business_accounts')->where('id', $assetAccount)->update(['monetary_classification' => 'monetary']);
        $periodId = DB::table('business_accounting_periods')->insertGetId([
            'business_id' => $business->id,
            'name' => 'دوره آزمایشی ۱۴۰۵',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $entryId = DB::table('journal_entries')->insertGetId([
            'business_id' => $business->id,
            'number' => 9001,
            'entry_date' => '2026-12-20',
            'status' => 'posted',
            'source_type' => 'manual',
            'source_id' => 9001,
            'description' => 'مانده ارزی آزمایشی',
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('journal_entry_lines')->insert([
            [
                'journal_entry_id' => $entryId,
                'business_account_id' => $assetAccount,
                'currency_code' => 'USD',
                'exchange_rate' => '10000.0000000000',
                'foreign_debit' => '100.00',
                'foreign_credit' => '0.00',
                'debit' => '1000000.00',
                'credit' => '0.00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'journal_entry_id' => $entryId,
                'business_account_id' => $equityAccount,
                'currency_code' => 'IRR',
                'exchange_rate' => '1.0000000000',
                'foreign_debit' => '0.00',
                'foreign_credit' => '1000000.00',
                'debit' => '0.00',
                'credit' => '1000000.00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/fx-revaluation/preview', [
            'period_id' => $periodId,
            'account_ids' => [$assetAccount],
        ])->assertOk()
            ->assertJsonPath('summary.is_preview_only', true)
            ->assertJsonPath('summary.gain_total', '100000.00')
            ->assertJsonPath('summary.loss_total', '0.00')
            ->assertJsonPath('data.0.foreign_balance', '100.00')
            ->assertJsonPath('data.0.carrying_balance', '1000000.00')
            ->assertJsonPath('data.0.closing_balance', '1100000.00');

        $this->assertSame(1, DB::table('journal_entries')->where('business_id', $business->id)->count(), 'Preview must not post or mutate journal entries.');
    }

    public function test_fx_preview_respects_selected_journal_document_visibility(): void
    {
        [$business, $ownerToken, $owner] = $this->context('09127771991');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->addCurrency($ownerToken, $headers, 'USD');
        $this->withToken($ownerToken)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD', 'rate_date' => '2026-12-31', 'rate' => 11000, 'source' => 'تست دسترسی اسناد',
        ])->assertCreated();
        [$assetAccount, $equityAccount] = $this->addJournalAccounts($business);
        DB::table('business_accounts')->where('id', $assetAccount)->update(['monetary_classification' => 'monetary']);
        $periodId = DB::table('business_accounting_periods')->insertGetId([
            'business_id' => $business->id, 'name' => 'دوره تست دسترسی', 'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $entryIds = [];
        foreach ([[9001, 100, 1000000], [9002, 200, 2000000]] as [$number, $foreign, $base]) {
            $entryId = DB::table('journal_entries')->insertGetId([
                'business_id' => $business->id, 'number' => $number, 'entry_date' => '2026-12-20',
                'status' => 'posted', 'source_type' => 'manual', 'source_id' => $number,
                'description' => 'سند ارزی '.$number, 'posted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $entryIds[] = $entryId;
            DB::table('journal_entry_lines')->insert([
                ['journal_entry_id' => $entryId, 'business_account_id' => $assetAccount, 'currency_code' => 'USD',
                    'exchange_rate' => '10000.0000000000', 'foreign_debit' => number_format($foreign, 2, '.', ''),
                    'foreign_credit' => '0.00', 'debit' => number_format($base, 2, '.', ''), 'credit' => '0.00',
                    'created_at' => now(), 'updated_at' => now()],
                ['journal_entry_id' => $entryId, 'business_account_id' => $equityAccount, 'currency_code' => 'IRR',
                    'exchange_rate' => '1.0000000000', 'foreign_debit' => '0.00',
                    'foreign_credit' => number_format($base, 2, '.', ''), 'debit' => '0.00',
                    'credit' => number_format($base, 2, '.', ''), 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        $member = Customer::create(['mobile' => '09127771992', 'username' => 'test-' . md5((string) ('09127771992')), 'status' => 'active']);
        BusinessMembership::create([
            'business_id' => $business->id, 'customer_id' => $member->id, 'role' => 'accountant', 'status' => 'active',
            'permissions' => ['accounting' => ['documents' => ['mode' => 'selected', 'ids' => [$entryIds[0]]]]],
            'joined_at' => now(),
        ]);
        $memberToken = $member->createToken('fx-selected-documents')->plainTextToken;

        // Reset the cached Sanctum guard after the owner requests above so the
        // restricted member token is resolved as the authenticated user.
        \Illuminate\Support\Facades\Auth::forgetGuards();

        $this->withToken($memberToken)->withHeaders($headers)
            ->postJson('/api/v1/accounting/fx-revaluation/preview', ['period_id' => $periodId, 'account_ids' => [$assetAccount]])
            ->assertOk()
            ->assertJsonPath('data.0.foreign_balance', '100.00')
            ->assertJsonPath('data.0.carrying_balance', '1000000.00')
            ->assertJsonPath('summary.gain_total', '100000.00');
    }

    public function test_fx_revaluation_requires_explicit_monetary_classification(): void
    {
        [$business, $token] = $this->context('09127771030');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->addCurrency($token, $headers, 'USD');
        [$assetAccount] = $this->addJournalAccounts($business);
        $periodId = DB::table('business_accounting_periods')->insertGetId([
            'business_id' => $business->id,
            'name' => 'دوره طبقه‌بندی حساب',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $payload = ['period_id' => $periodId, 'account_ids' => [$assetAccount]];
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/fx-revaluation/preview', $payload)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'FX_REVALUATION_ACCOUNT_INVALID');

        $this->withToken($token)->withHeaders($headers)
            ->patchJson('/api/v1/accounting/accounts/'.$assetAccount, ['monetary_classification' => 'non_monetary'])
            ->assertOk()
            ->assertJsonPath('data.monetary_classification', 'non_monetary');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/fx-revaluation/preview', $payload)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'FX_REVALUATION_ACCOUNT_INVALID');

        $this->withToken($token)->withHeaders($headers)
            ->patchJson('/api/v1/accounting/accounts/'.$assetAccount, ['monetary_classification' => 'monetary'])
            ->assertOk()
            ->assertJsonPath('data.monetary_classification', 'monetary');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/fx-revaluation/preview', $payload)
            ->assertOk()
            ->assertJsonPath('summary.is_preview_only', true);
    }

    public function test_fx_revaluation_posts_once_and_creates_a_balanced_reversal(): void
    {
        [$business, $token] = $this->context('09127771020');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->addCurrency($token, $headers, 'USD');
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD',
            'rate_date' => '2026-12-31',
            'rate' => 11000,
            'source' => 'آزمون ثبت تسعیر',
        ])->assertCreated();

        [$assetAccount, $equityAccount] = $this->addJournalAccounts($business);
        $liabilityAccount = DB::table('business_accounts')->insertGetId([
            'business_id' => $business->id,
            'code' => '2100',
            'name' => 'حساب پرداختنی ارزی',
            'category' => 'liability',
            'normal_balance' => 'credit',
            'is_system' => true,
            'is_active' => true,
            'allow_posting' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('business_accounts')->whereIn('id', [$assetAccount, $liabilityAccount])->update(['monetary_classification' => 'monetary']);
        $periodId = DB::table('business_accounting_periods')->insertGetId([
            'business_id' => $business->id,
            'name' => 'دوره تسعیر آزمایشی',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $entryId = DB::table('journal_entries')->insertGetId([
            'business_id' => $business->id,
            'number' => 9002,
            'entry_date' => '2026-12-20',
            'status' => 'posted',
            'source_type' => 'manual',
            'source_id' => 9002,
            'description' => 'مانده ارزی برای ثبت تسعیر',
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('journal_entry_lines')->insert([
            [
                'journal_entry_id' => $entryId, 'business_account_id' => $assetAccount,
                'currency_code' => 'USD', 'exchange_rate' => '10000.0000000000',
                'foreign_debit' => '100.00', 'foreign_credit' => '0.00',
                'debit' => '1000000.00', 'credit' => '0.00',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'journal_entry_id' => $entryId, 'business_account_id' => $liabilityAccount,
                'currency_code' => 'USD', 'exchange_rate' => '10000.0000000000',
                'foreign_debit' => '0.00', 'foreign_credit' => '50.00',
                'debit' => '0.00', 'credit' => '500000.00',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'journal_entry_id' => $entryId, 'business_account_id' => $equityAccount,
                'currency_code' => 'IRR', 'exchange_rate' => '1.0000000000',
                'foreign_debit' => '0.00', 'foreign_credit' => '500000.00',
                'debit' => '0.00', 'credit' => '500000.00',
                'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        $preview = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/fx-revaluation/preview', [
            'period_id' => $periodId,
            'account_ids' => [$assetAccount, $liabilityAccount],
        ])->assertOk();
        $previewHash = $preview->json('preview_hash');
        $this->assertSame(64, strlen($previewHash));

        DB::table('business_exchange_rates')->where('business_id', $business->id)
            ->where('currency_code', 'USD')->whereDate('rate_date', '2026-12-31')
            ->update(['rate' => '12000.0000000000']);
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/fx-revaluations', [
            'period_id' => $periodId,
            'account_ids' => [$assetAccount, $liabilityAccount],
            'preview_hash' => $previewHash,
            'idempotency_key' => 'fx-period-2026-unique-01',
        ])->assertStatus(409)->assertJsonPath('error.code', 'FX_REVALUATION_PREVIEW_STALE');
        DB::table('business_exchange_rates')->where('business_id', $business->id)
            ->where('currency_code', 'USD')->whereDate('rate_date', '2026-12-31')
            ->update(['rate' => '11000.0000000000']);

        $posted = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/fx-revaluations', [
            'period_id' => $periodId,
            'account_ids' => [$assetAccount, $liabilityAccount],
            'preview_hash' => $previewHash,
            'idempotency_key' => 'fx-period-2026-unique-01',
        ])->assertCreated()
            ->assertJsonPath('data.run.status', 'posted')
            ->assertJsonPath('data.journal.source_type', 'fx_revaluation')
            ->assertJsonPath('data.run.gain_total', 100000)
            ->assertJsonPath('data.run.loss_total', 50000);

        $runId = $posted->json('data.run.id');
        $journalId = $posted->json('data.journal.id');
        $this->assertSame(2, DB::table('journal_entries')->where('business_id', $business->id)->count());
        $this->assertSame(150000.0, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $journalId)->sum('debit'));
        $this->assertSame(150000.0, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $journalId)->sum('credit'));

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/fx-revaluations', [
            'period_id' => $periodId,
            'account_ids' => [$assetAccount, $liabilityAccount],
            'preview_hash' => $previewHash,
            'idempotency_key' => 'fx-period-2026-unique-01',
        ])->assertOk()->assertJsonPath('idempotent_replay', true);
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/fx-revaluations', [
            'period_id' => $periodId,
            'account_ids' => [$assetAccount],
            'preview_hash' => $previewHash,
            'idempotency_key' => 'fx-period-2026-unique-01',
        ])->assertStatus(409)->assertJsonPath('error.code', 'FX_REVALUATION_IDEMPOTENCY_KEY_REUSED');
        $this->assertSame(2, DB::table('journal_entries')->where('business_id', $business->id)->count());

        $reversed = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/fx-revaluations/'.$runId.'/reverse', [
            'reason' => 'اصلاح نرخ پایان دوره',
        ])->assertCreated()->assertJsonPath('data.run.status', 'reversed');

        $reversalId = $reversed->json('data.reversal.id');
        $this->assertSame(3, DB::table('journal_entries')->where('business_id', $business->id)->count());
        $this->assertSame('2026-12-31', DB::table('journal_entries')->where('id', $reversalId)->value('entry_date'));
        $this->assertSame(150000.0, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $reversalId)->sum('debit'));
        $this->assertSame(150000.0, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $reversalId)->sum('credit'));
        $this->assertDatabaseHas('business_fx_revaluations', [
            'id' => $runId,
            'status' => 'reversed',
            'active_period_key' => null,
            'reversed_journal_entry_id' => $reversalId,
            'reversal_reason' => 'اصلاح نرخ پایان دوره',
        ]);

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/fx-revaluations/'.$runId.'/reverse', [
            'reason' => 'تلاش برای برگشت مجدد',
        ])->assertStatus(409)->assertJsonPath('error.code', 'FX_REVALUATION_ALREADY_REVERSED');
    }

    public function test_non_admin_cannot_post_or_view_fx_revaluation_history(): void
    {
        [$business, $ownerToken] = $this->context('09127771021');
        $member = Customer::create(['mobile' => '09127771022', 'username' => 'test-' . md5((string) ('09127771022')), 'status' => 'active']);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $member->id,
            'role' => 'accountant',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        $headers = ['X-Business-Id' => (string) $business->id];
        $memberToken = $member->createToken('accountant-fx-test')->plainTextToken;

        $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/fx-revaluations')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FX_REVALUATION_FORBIDDEN');

        $this->withToken($memberToken)->withHeaders($headers)
            ->postJson('/api/v1/accounting/fx-revaluations', [])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FX_REVALUATION_FORBIDDEN');
    }

    public function test_currency_registry_seeds_base_currency_and_accepts_additional_currency(): void
    {
        [$business, $token] = $this->context('09127771001');
        $headers = ['X-Business-Id' => (string) $business->id];

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'IRR')
            ->assertJsonPath('data.0.is_base', true);

        $this->addCurrency($token, $headers);

        $this->assertDatabaseHas('business_currencies', [
            'business_id' => $business->id,
            'code' => 'USD',
            'is_base' => false,
            'is_active' => true,
        ]);
    }

    public function test_exchange_rates_are_date_specific_and_isolated_by_business(): void
    {
        [$business, $token, $owner] = $this->context('09127771002');
        [$otherBusiness] = $this->context('09127771003');
        BusinessMembership::create([
            'business_id' => $otherBusiness->id,
            'customer_id' => $owner->id,
            'role' => 'accountant',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        $headers = ['X-Business-Id' => (string) $business->id];
        $otherHeaders = ['X-Business-Id' => (string) $otherBusiness->id];

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->addCurrency($token, $headers, 'EUR');

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'EUR',
            'rate_date' => '2026-12-01',
            'rate' => '750000.0000000000',
            'source' => 'ثبت دستی',
        ])->assertCreated()->assertJsonPath('data.currency_code', 'EUR');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/exchange-rates?currency_code=EUR&from_date=2026-12-01')
            ->assertOk()->assertJsonPath('data.total', 1);

        $this->withToken($token)->withHeaders($otherHeaders)
            ->getJson('/api/v1/accounting/exchange-rates?currency_code=EUR')
            ->assertOk()->assertJsonPath('data.total', 0);
    }

    public function test_base_currency_does_not_accept_a_separate_exchange_rate(): void
    {
        [$business, $token] = $this->context('09127771004');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'IRR',
            'rate_date' => '2026-12-01',
            'rate' => 1,
        ])->assertStatus(422)->assertJsonPath('error.code', 'BASE_CURRENCY_RATE_NOT_REQUIRED');
    }

    public function test_manual_journal_stores_foreign_amount_and_historical_rate(): void
    {
        [$business, $token] = $this->context('09127771005');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->addCurrency($token, $headers);
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD',
            'rate_date' => '2026-12-01',
            'rate' => '750000',
        ])->assertCreated();

        [$debitAccount, $creditAccount] = $this->addJournalAccounts($business);

        $response = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'description' => 'سند دریافت ارزی',
            'lines' => [
                [
                    'account_id' => $debitAccount,
                    'currency_code' => 'USD',
                    'foreign_debit' => 10,
                    'foreign_credit' => 0,
                    'debit' => 7500000,
                    'credit' => 0,
                ],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 7500000],
            ],
        ])->assertCreated();

        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $response->json('data.id'),
            'currency_code' => 'USD',
            'exchange_rate' => '750000.0000000000',
            'foreign_debit' => '10.00',
            'foreign_credit' => '0.00',
            'debit' => '7500000.00',
        ]);
    }

    public function test_foreign_journal_line_rejects_base_amount_that_does_not_match_saved_rate(): void
    {
        [$business, $token] = $this->context('09127771006');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->addCurrency($token, $headers);
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD',
            'rate_date' => '2026-12-01',
            'rate' => 750000,
        ])->assertCreated();

        [$debitAccount, $creditAccount] = $this->addJournalAccounts($business);

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'lines' => [
                [
                    'account_id' => $debitAccount,
                    'currency_code' => 'USD',
                    'foreign_debit' => 10,
                    'foreign_credit' => 0,
                    'debit' => 7000000,
                    'credit' => 0,
                ],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 7000000],
            ],
        ])->assertStatus(422)->assertJsonPath('error.code', 'FOREIGN_AMOUNT_CONVERSION_MISMATCH');

        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_sales_and_purchase_invoices_keep_foreign_totals_post_base_journals_and_reverse_foreign_values(): void
    {
        [$business, $token] = $this->context('09127771007');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        $this->addCurrency($token, $headers);
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/exchange-rates', [
            'currency_code' => 'USD',
            'rate_date' => '2026-12-01',
            'rate' => '750000',
        ])->assertCreated();

        $now = now();
        foreach ([
            ['sales_invoice', 1],
            ['purchase_invoice', 1],
            ['journal', 1],
        ] as [$key, $next]) {
            DB::table('business_sequences')->insert([
                'business_id' => $business->id,
                'sequence_key' => $key,
                'next_value' => $next,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $accounts = [];
        foreach ([
            ['1100', 'حساب دریافتنی', 'asset', 'debit'],
            ['1200', 'موجودی کالا', 'asset', 'debit'],
            ['1300', 'مالیات خرید', 'asset', 'debit'],
            ['2100', 'حساب پرداختنی', 'liability', 'credit'],
            ['2200', 'مالیات فروش', 'liability', 'credit'],
            ['4100', 'درآمد فروش', 'revenue', 'credit'],
            ['4200', 'تخفیف فروش', 'revenue', 'debit'],
            ['5100', 'هزینه خدمات خرید', 'expense', 'debit'],
            ['5200', 'بهای تمام‌شده', 'expense', 'debit'],
            ['5300', 'تعدیلات موجودی', 'expense', 'debit'],
        ] as [$code, $name, $category, $normal]) {
            $accounts[$code] = DB::table('business_accounts')->insertGetId([
                'business_id' => $business->id,
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'normal_balance' => $normal,
                'is_system' => true,
                'is_active' => true,
                'allow_posting' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $customer = BusinessParty::create([
            'business_id' => $business->id, 'code' => 1, 'name' => 'مشتری ارزی', 'type' => 'customer',
        ]);
        $supplier = BusinessParty::create([
            'business_id' => $business->id, 'code' => 2, 'name' => 'تأمین‌کننده ارزی', 'type' => 'supplier',
        ]);
        $service = BusinessItem::create([
            'business_id' => $business->id, 'code' => 1, 'name' => 'خدمت ارزی',
            'type' => 'service', 'unit' => 'عدد', 'sale_price' => 10, 'purchase_price' => 4,
        ]);

        $sales = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id' => $customer->id,
            'invoice_date' => '2026-12-16',
            'currency_code' => 'USD',
            'lines' => [[
                'item_id' => $service->id, 'quantity' => 2, 'unit_price' => 10,
                'discount_amount' => 2, 'tax_rate' => 10,
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.currency_code', 'USD')
            ->assertJsonPath('data.exchange_rate', '750000.0000000000')
            ->assertJsonPath('data.foreign_subtotal', '20.00')
            ->assertJsonPath('data.foreign_discount_total', '2.00')
            ->assertJsonPath('data.foreign_tax_total', '1.80')
            ->assertJsonPath('data.foreign_grand_total', '19.80')
            ->assertJsonPath('data.subtotal', '15000000.00')
            ->assertJsonPath('data.discount_total', '1500000.00')
            ->assertJsonPath('data.tax_total', '1350000.00')
            ->assertJsonPath('data.grand_total', '14850000.00');

        $salesId = $sales->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$salesId.'/post')
            ->assertOk()->assertJsonPath('data.invoice.status', 'posted');

        $salesJournal = DB::table('journal_entries')->where('business_id', $business->id)
            ->where('source_type', 'sales_invoice')->where('source_id', $salesId)->first();
        $this->assertNotNull($salesJournal);
        $this->assertSame(16350000.0, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $salesJournal->id)->sum('debit'));
        $this->assertSame(16350000.0, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $salesJournal->id)->sum('credit'));
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $salesJournal->id,
            'business_account_id' => $accounts['1100'],
            'currency_code' => 'USD',
            'exchange_rate' => '750000.0000000000',
            'foreign_debit' => '19.80',
            'foreign_credit' => '0.00',
            'debit' => '14850000.00',
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $salesJournal->id,
            'business_account_id' => $accounts['4100'],
            'currency_code' => 'USD',
            'foreign_debit' => '0.00',
            'foreign_credit' => '20.00',
            'credit' => '15000000.00',
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $salesJournal->id,
            'business_account_id' => $accounts['4200'],
            'currency_code' => 'USD',
            'foreign_debit' => '2.00',
            'foreign_credit' => '0.00',
            'debit' => '1500000.00',
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $salesJournal->id,
            'business_account_id' => $accounts['2200'],
            'currency_code' => 'USD',
            'foreign_debit' => '0.00',
            'foreign_credit' => '1.80',
            'credit' => '1350000.00',
        ]);

        $purchase = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
            'party_id' => $supplier->id,
            'invoice_date' => '2026-12-16',
            'currency_code' => 'USD',
            'lines' => [[
                'item_id' => $service->id, 'quantity' => 3, 'unit_price' => 4,
                'discount_amount' => 0.5, 'tax_rate' => 10,
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.currency_code', 'USD')
            ->assertJsonPath('data.foreign_subtotal', '12.00')
            ->assertJsonPath('data.foreign_discount_total', '0.50')
            ->assertJsonPath('data.foreign_tax_total', '1.15')
            ->assertJsonPath('data.foreign_grand_total', '12.65')
            ->assertJsonPath('data.subtotal', '9000000.00')
            ->assertJsonPath('data.discount_total', '375000.00')
            ->assertJsonPath('data.tax_total', '862500.00')
            ->assertJsonPath('data.grand_total', '9487500.00');

        $purchaseId = $purchase->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$purchaseId.'/post')
            ->assertOk()->assertJsonPath('data.invoice.status', 'posted');

        $purchaseJournal = DB::table('journal_entries')->where('business_id', $business->id)
            ->where('source_type', 'purchase_invoice')->where('source_id', $purchaseId)->first();
        $this->assertNotNull($purchaseJournal);
        $this->assertSame(9487500.0, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $purchaseJournal->id)->sum('debit'));
        $this->assertSame(9487500.0, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $purchaseJournal->id)->sum('credit'));
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $purchaseJournal->id,
            'business_account_id' => $accounts['2100'],
            'currency_code' => 'USD',
            'exchange_rate' => '750000.0000000000',
            'foreign_debit' => '0.00',
            'foreign_credit' => '12.65',
            'credit' => '9487500.00',
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $purchaseJournal->id,
            'business_account_id' => $accounts['5100'],
            'currency_code' => 'USD',
            'foreign_debit' => '11.50',
            'foreign_credit' => '0.00',
            'debit' => '8625000.00',
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $purchaseJournal->id,
            'business_account_id' => $accounts['1300'],
            'currency_code' => 'USD',
            'foreign_debit' => '1.15',
            'foreign_credit' => '0.00',
            'debit' => '862500.00',
        ]);

        $trialResponse = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/trial-balance')->assertOk();
        $trialRows = collect($trialResponse->json('data'));
        $receivableTrial = $trialRows->firstWhere('id', $accounts['1100']);
        $revenueTrial = $trialRows->firstWhere('id', $accounts['4100']);
        $this->assertSame('14850000.00', $receivableTrial['period_debit_total']);
        $this->assertSame('19.80', collect($receivableTrial['currency_balances'])
            ->firstWhere('currency_code', 'USD')['period_debit_total']);
        $this->assertSame('15000000.00', $revenueTrial['period_credit_total']);
        $this->assertSame('20.00', collect($revenueTrial['currency_balances'])
            ->firstWhere('currency_code', 'USD')['period_credit_total']);
        $this->assertSame(1, $trialResponse->json('summary.currency_count'));

        $trialResponse = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/trial-balance?from_date=2026-12-16&to_date=2026-12-16')
            ->assertOk();
        $trialReceivable = collect($trialResponse->json('data'))->firstWhere('id', $accounts['1100']);
        $trialPayable = collect($trialResponse->json('data'))->firstWhere('id', $accounts['2100']);
        $receivableUsd = collect($trialReceivable['currency_balances'] ?? [])->firstWhere('currency_code', 'USD');
        $payableUsd = collect($trialPayable['currency_balances'] ?? [])->firstWhere('currency_code', 'USD');
        $this->assertSame('19.80', $receivableUsd['period_debit_total'] ?? null);
        $this->assertSame('19.80', $receivableUsd['closing_debit_balance'] ?? null);
        $this->assertSame('12.65', $payableUsd['period_credit_total'] ?? null);
        $this->assertSame('12.65', $payableUsd['closing_credit_balance'] ?? null);
        $this->assertSame('IRR', $trialResponse->json('summary.base_currency'));

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$salesId.'/reverse')
            ->assertOk()->assertJsonPath('data.invoice.status', 'reversed');
        $salesReversal = DB::table('journal_entries')->where('business_id', $business->id)
            ->where('source_type', 'sales_invoice_reversal')->where('source_id', $salesId)->first();
        $this->assertNotNull($salesReversal);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $salesReversal->id,
            'business_account_id' => $accounts['1100'],
            'currency_code' => 'USD',
            'foreign_debit' => '0.00',
            'foreign_credit' => '19.80',
            'debit' => '0.00',
            'credit' => '14850000.00',
        ]);

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$purchaseId.'/reverse')
            ->assertOk()->assertJsonPath('data.invoice.status', 'reversed');
        $purchaseReversal = DB::table('journal_entries')->where('business_id', $business->id)
            ->where('source_type', 'purchase_invoice_reversal')->where('source_id', $purchaseId)->first();
        $this->assertNotNull($purchaseReversal);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $purchaseReversal->id,
            'business_account_id' => $accounts['2100'],
            'currency_code' => 'USD',
            'foreign_debit' => '12.65',
            'foreign_credit' => '0.00',
            'debit' => '9487500.00',
            'credit' => '0.00',
        ]);
    }

    public function test_trial_balance_can_be_downloaded_as_a_native_xlsx_workbook(): void
    {
        [$business, $token] = $this->context('09127771009');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        [$debitAccount, $creditAccount] = $this->addJournalAccounts($business);

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'description' => 'آزمون خروجی اکسل',
            'lines' => [
                ['account_id' => $debitAccount, 'debit' => 1250, 'credit' => 0],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 1250],
            ],
        ])->assertCreated();

        $response = $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/trial-balance/export.xlsx?from_date=2026-12-16&to_date=2026-12-16');

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('Content-Type')
        );
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));
        $this->assertSame("PK\x03\x04", substr($response->getContent(), 0, 4));
        $this->assertStringContainsString('xl/workbook.xml', $response->getContent());
        $this->assertStringContainsString('حساب دریافتنی', $response->getContent());
        $this->assertStringContainsString('1250.00', $response->getContent());
        $temporaryFile = tempnam(sys_get_temp_dir(), 'kargozar-xlsx-');
        try {
            file_put_contents($temporaryFile, $response->getContent());
            $archive = new \ZipArchive();
            $this->assertTrue($archive->open($temporaryFile) === true, 'The response must be a valid ZIP-based XLSX archive.');
            $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
            $this->assertIsString($sheet);
            $this->assertStringContainsString('حساب دریافتنی', $sheet);
            $this->assertStringContainsString('1250.00', $sheet);
            $archive->close();
        } finally {
            @unlink($temporaryFile);
        }
    }

    public function test_general_ledger_can_be_downloaded_as_a_native_xlsx_workbook(): void
    {
        [$business, $token] = $this->context('09127771029');
        $headers = ['X-Business-Id' => (string) $business->id];
        [$debitAccount, $creditAccount] = $this->addJournalAccounts($business);

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'description' => 'آزمون خروجی گردش حساب',
            'lines' => [
                ['account_id' => $debitAccount, 'debit' => 2750, 'credit' => 0],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 2750],
            ],
        ])->assertCreated();

        $response = $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/general-ledger/export.xlsx?account_id='.$debitAccount.'&from_date=2026-12-16&to_date=2026-12-16');

        $response->assertOk();
        $this->assertSame("PK\x03\x04", substr($response->getContent(), 0, 4));
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $response->headers->get('Content-Type'));
        $temporaryFile = tempnam(sys_get_temp_dir(), 'kargozar-ledger-xlsx-');
        try {
            file_put_contents($temporaryFile, $response->getContent());
            $archive = new \ZipArchive();
            $this->assertTrue($archive->open($temporaryFile) === true);
            $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
            $this->assertIsString($sheet);
            $this->assertStringContainsString('آزمون خروجی گردش حساب', $sheet);
            $this->assertStringContainsString('2750.00', $sheet);
            $archive->close();
        } finally {
            @unlink($temporaryFile);
        }
    }

    public function test_trial_balance_merges_legacy_null_and_explicit_base_currency_lines(): void
    {
        [$business, $token] = $this->context('09127771008');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/currencies')->assertOk();
        [$debitAccount, $creditAccount] = $this->addJournalAccounts($business);

        $legacy = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'description' => 'سند قدیمی ریالی',
            'lines' => [
                ['account_id' => $debitAccount, 'debit' => 100, 'credit' => 0],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 100],
            ],
        ])->assertCreated();
        $legacyEntryId = $legacy->json('data.id');

        // Simulate rows created before currency columns were populated.
        DB::table('journal_entry_lines')->where('journal_entry_id', $legacyEntryId)->update([
            'currency_code' => null,
            'exchange_rate' => null,
            'foreign_debit' => null,
            'foreign_credit' => null,
        ]);

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/journal-entries', [
            'entry_date' => '2026-12-16',
            'description' => 'سند جدید ریالی',
            'lines' => [
                ['account_id' => $debitAccount, 'debit' => 200, 'credit' => 0],
                ['account_id' => $creditAccount, 'debit' => 0, 'credit' => 200],
            ],
        ])->assertCreated();

        $trial = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/trial-balance?from_date=2026-12-16&to_date=2026-12-16')
            ->assertOk();

        $debitRow = collect($trial->json('data'))->firstWhere('id', $debitAccount);
        $baseBalances = collect($debitRow['currency_balances'])
            ->where('currency_code', 'IRR')
            ->values();

        $this->assertCount(1, $baseBalances, 'Legacy NULL and explicit IRR lines must be one currency balance.');
        $this->assertSame('300.00', $baseBalances->first()['period_debit_total']);
        $this->assertSame('300.00', $baseBalances->first()['closing_debit_balance']);
        $this->assertSame(1, $trial->json('summary.currency_count'));
    }

    public function test_fx_preview_rejects_closed_period_missing_rate_and_restricted_account(): void
    {
        [$business, $ownerToken] = $this->context('09127771991');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->addCurrency($ownerToken, $headers, 'USD');

        [$assetAccount, $equityAccount] = $this->addJournalAccounts($business);
        DB::table('business_accounts')->where('id', $assetAccount)
            ->update(['monetary_classification' => 'monetary']);

        $periodId = DB::table('business_accounting_periods')->insertGetId([
            'business_id' => $business->id,
            'name' => 'دوره کنترل خطاهای تسعیر',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'closed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $entryId = DB::table('journal_entries')->insertGetId([
            'business_id' => $business->id,
            'number' => 9091,
            'entry_date' => '2026-12-20',
            'status' => 'posted',
            'source_type' => 'manual',
            'source_id' => 9091,
            'description' => 'مانده ارزی برای آزمون کنترل‌ها',
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('journal_entry_lines')->insert([
            [
                'journal_entry_id' => $entryId,
                'business_account_id' => $assetAccount,
                'currency_code' => 'USD',
                'exchange_rate' => '10000.0000000000',
                'foreign_debit' => '25.00',
                'foreign_credit' => '0.00',
                'debit' => '250000.00',
                'credit' => '0.00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'journal_entry_id' => $entryId,
                'business_account_id' => $equityAccount,
                'currency_code' => 'IRR',
                'exchange_rate' => '1.0000000000',
                'foreign_debit' => '0.00',
                'foreign_credit' => '250000.00',
                'debit' => '0.00',
                'credit' => '250000.00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $payload = ['period_id' => $periodId, 'account_ids' => [$assetAccount]];

        $this->withToken($ownerToken)->withHeaders($headers)
            ->postJson('/api/v1/accounting/fx-revaluation/preview', $payload)
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'ACCOUNTING_PERIOD_NOT_OPEN');

        DB::table('business_accounting_periods')->where('id', $periodId)->update(['status' => 'open']);

        $this->withToken($ownerToken)->withHeaders($headers)
            ->postJson('/api/v1/accounting/fx-revaluation/preview', $payload)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'FX_REVALUATION_RATE_MISSING')
            ->assertJsonPath('error.currencies.0', 'USD');

        $member = Customer::create(['mobile' => '09127771992', 'username' => 'test-' . md5((string) ('09127771992')), 'status' => 'active']);
        $membership = BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $member->id,
            'role' => 'accountant',
            'status' => 'active',
            'joined_at' => now(),
            'permissions' => [
                'accounting' => [
                    'accounts' => ['mode' => 'selected', 'ids' => []],
                    'documents' => ['mode' => 'all', 'ids' => []],
                ],
            ],
        ]);
        $memberToken = $member->createToken('restricted-fx-preview')->plainTextToken;

        // Ensure Sanctum resolves the member token rather than reusing the prior owner's guard.
        \Illuminate\Support\Facades\Auth::forgetGuards();

        $this->withToken($memberToken)->withHeaders($headers)
            ->postJson('/api/v1/accounting/fx-revaluation/preview', $payload)
            ->assertForbidden()
            ->assertJsonPath('error.code', 'ACCOUNT_ACCESS_FORBIDDEN');

        $this->assertSame(1, DB::table('journal_entries')->where('business_id', $business->id)->count());
        $this->assertNotNull($membership->id);
    }

}

<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use App\Services\Accounting\AccountingAccessService;
use Illuminate\Http\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingAccessTest extends TestCase
{
    use RefreshDatabase;

    private function businessContext(string $suffix = '01'): array
    {
        $owner = Customer::create(['mobile' => '091266600'.$suffix, 'username' => 'test-' . md5((string) ('091266600'.$suffix)), 'status' => 'active']);
        $member = Customer::create(['mobile' => '091277700'.$suffix, 'username' => 'test-' . md5((string) ('091277700'.$suffix)), 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'کسب‌وکار دسترسی',
            'status' => 'active',
        ]);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        $memberMembership = BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $member->id,
            'role' => 'accountant',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        return [
            $business,
            $owner->createToken('account-access-owner')->plainTextToken,
            $member->createToken('account-access-member')->plainTextToken,
            $memberMembership,
        ];
    }

    private function createAccount(int $businessId, string $code): int
    {
        return (int) DB::table('business_accounts')->insertGetId([
            'business_id' => $businessId,
            'code' => $code,
            'name' => 'حساب '.$code,
            'category' => 'asset',
            'normal_balance' => 'debit',
            'is_system' => false,
            'is_active' => true,
            'allow_posting' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createJournal(int $businessId, int $number, int $debitAccountId, int $creditAccountId): int
    {
        $entryId = (int) DB::table('journal_entries')->insertGetId([
            'business_id' => $businessId,
            'number' => $number,
            'entry_date' => '2026-12-10',
            'status' => 'posted',
            'source_type' => 'manual',
            'source_id' => $number,
            'description' => 'سند '.$number,
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('journal_entry_lines')->insert([
            [
                'journal_entry_id' => $entryId,
                'business_account_id' => $debitAccountId,
                'description' => 'بدهکار',
                'debit' => '100.00',
                'credit' => '0.00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'journal_entry_id' => $entryId,
                'business_account_id' => $creditAccountId,
                'description' => 'بستانکار',
                'debit' => '0.00',
                'credit' => '100.00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        return $entryId;
    }

    public function test_owner_can_limit_member_to_selected_accounts_and_documents(): void
    {
        [$business, $ownerToken, $memberToken, $membership] = $this->businessContext('01');
        $headers = ['X-Business-Id' => (string) $business->id];

        $selectedDebit = $this->createAccount($business->id, '1101');
        $selectedCredit = $this->createAccount($business->id, '3101');
        $hiddenDebit = $this->createAccount($business->id, '1102');
        $hiddenCredit = $this->createAccount($business->id, '3102');

        $selectedEntry = $this->createJournal($business->id, 1, $selectedDebit, $selectedCredit);
        $hiddenEntry = $this->createJournal($business->id, 2, $hiddenDebit, $hiddenCredit);
        $selectedCenter = (int) DB::table('business_cost_centers')->insertGetId([
            'business_id' => $business->id, 'code' => 'CC01', 'name' => 'مرکز مجاز',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $hiddenCenter = (int) DB::table('business_cost_centers')->insertGetId([
            'business_id' => $business->id, 'code' => 'CC02', 'name' => 'مرکز غیرمجاز',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('journal_entry_lines')->where('journal_entry_id', $selectedEntry)->where('business_account_id', $selectedDebit)->update(['cost_center_id' => $selectedCenter]);
        DB::table('journal_entry_lines')->where('journal_entry_id', $hiddenEntry)->where('business_account_id', $hiddenDebit)->update(['cost_center_id' => $hiddenCenter]);

        $this->withToken($ownerToken)->withHeaders($headers)
            ->putJson('/api/v1/accounting/access/memberships/'.$membership->id, [
                'accounts_mode' => 'selected',
                'account_ids' => [$selectedDebit, $selectedCredit],
                'documents_mode' => 'selected',
                'document_ids' => [$selectedEntry],
            ])->assertOk()
            ->assertJsonPath('data.permissions.accounting.accounts.mode', 'selected')
            ->assertJsonPath('data.permissions.accounting.documents.mode', 'selected');

        $managementData = $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/access/memberships')
            ->assertOk()
            ->assertJsonPath('documents_limit', 1000);
        $this->assertContains($selectedDebit, collect($managementData->json('accounts'))->pluck('id')->map(fn ($id) => (int) $id)->all());
        $this->assertContains($selectedEntry, collect($managementData->json('documents'))->pluck('id')->map(fn ($id) => (int) $id)->all());

        $stored = json_decode((string) DB::table('business_memberships')->where('id', $membership->id)->value('permissions'), true);
        $this->assertSame([$selectedDebit, $selectedCredit], $stored['accounting']['accounts']['ids']);

        $member = Customer::query()->where('mobile', '09127770001')->first();
        $accessRequest = Request::create('/api/v1/accounting/accounts', 'GET');
        $accessRequest->attributes->set('current_business', $business);
        $accessRequest->setUserResolver(fn () => $member);
        $this->assertSame([$selectedDebit, $selectedCredit], app(AccountingAccessService::class)->selectedAccountIds($accessRequest));

        // Each simulated HTTP request must resolve the bearer token afresh; otherwise
        // Sanctum's cached guard user can leak the previous owner's identity into this request.
        Auth::forgetGuards();
        $accountResponse = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/accounts')
            ->assertOk();
        $visibleAccountIds = collect($accountResponse->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertContains($selectedDebit, $visibleAccountIds);
        $this->assertNotContains($hiddenDebit, $visibleAccountIds);

        $entries = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries')
            ->assertOk();
        $this->assertSame([$selectedEntry], collect($entries->json('data.data'))->pluck('id')->map(fn ($id) => (int) $id)->all());

        $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries/'.$selectedEntry)
            ->assertOk();
        $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries/'.$hiddenEntry)
            ->assertNotFound();

        $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/general-ledger?account_id='.$hiddenDebit)
            ->assertNotFound();
        $this->withToken($memberToken)->withHeaders($headers)
            ->patchJson('/api/v1/accounting/accounts/'.$hiddenDebit, ['name' => 'تغییر غیرمجاز'])
            ->assertNotFound();
        $this->withToken($memberToken)->withHeaders($headers)
            ->deleteJson('/api/v1/accounting/accounts/'.$hiddenDebit)
            ->assertNotFound();

        $this->withToken($memberToken)->withHeaders($headers)
            ->get('/api/v1/accounting/general-ledger/export.xlsx?account_id='.$selectedDebit)
            ->assertOk();
        $this->withToken($memberToken)->withHeaders($headers)
            ->get('/api/v1/accounting/general-ledger/export.xlsx?account_id='.$hiddenDebit)
            ->assertNotFound();
        $journalExport = $this->withToken($memberToken)->withHeaders($headers)
            ->get('/api/v1/accounting/journal-entries/export.xlsx')
            ->assertOk();
        $this->assertStringContainsString('سند 1', $journalExport->getContent());
        $this->assertStringNotContainsString('سند 2', $journalExport->getContent());

        $dimensionReport = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/reports/cost-centers')
            ->assertOk();
        $visibleDimensionIds = collect($dimensionReport->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertContains($selectedCenter, $visibleDimensionIds);
        $this->assertNotContains($hiddenCenter, $visibleDimensionIds);
        $dimensionExport = $this->withToken($memberToken)->withHeaders($headers)
            ->get('/api/v1/accounting/reports/cost-centers/export.xlsx')
            ->assertOk();
        $this->assertSame("PK\x03\x04", substr($dimensionExport->getContent(), 0, 4));
        $this->assertStringContainsString('مرکز مجاز', $dimensionExport->getContent());
        $this->assertStringNotContainsString('مرکز غیرمجاز', $dimensionExport->getContent());

        $trial = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/trial-balance')
            ->assertOk();
        $visibleIds = collect($trial->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertContains($selectedDebit, $visibleIds);
        $this->assertNotContains($hiddenDebit, $visibleIds);

        $matrix = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/reports/account-matrix?from_date=2026-12-01&to_date=2026-12-31')
            ->assertOk();
        $matrixAccountIds = collect($matrix->json('data.accounts'))->pluck('account_id')->map(fn ($id) => (int) $id)->all();
        $this->assertContains($selectedDebit, $matrixAccountIds);
        $this->assertNotContains($hiddenDebit, $matrixAccountIds);
    }

    public function test_owner_admin_default_access_is_not_limited_and_non_manager_cannot_change_permissions(): void
    {
        [$business, $ownerToken, $memberToken, $membership] = $this->businessContext('02');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->createAccount($business->id, '1110');
        $this->createAccount($business->id, '1120');

        $this->withToken($memberToken)->withHeaders($headers)
            ->putJson('/api/v1/accounting/access/memberships/'.$membership->id, [
                'accounts_mode' => 'all',
                'documents_mode' => 'all',
            ])->assertForbidden()
            ->assertJsonPath('error.code', 'ACCOUNTING_ACCESS_MANAGEMENT_FORBIDDEN');

        $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/accounts')
            ->assertOk()
            ->assertJsonFragment(['id' => DB::table('business_accounts')->where('business_id', $business->id)->where('code', '1110')->value('id')])
            ->assertJsonFragment(['id' => DB::table('business_accounts')->where('business_id', $business->id)->where('code', '1120')->value('id')]);
    }

    public function test_access_configuration_rejects_accounts_and_documents_from_other_businesses(): void
    {
        [$business, $ownerToken, , $membership] = $this->businessContext('03');
        [$otherBusiness] = $this->businessContext('04');
        $headers = ['X-Business-Id' => (string) $business->id];
        $foreignAccount = $this->createAccount($otherBusiness->id, '1199');

        $this->withToken($ownerToken)->withHeaders($headers)
            ->putJson('/api/v1/accounting/access/memberships/'.$membership->id, [
                'accounts_mode' => 'selected',
                'account_ids' => [$foreignAccount],
                'documents_mode' => 'all',
                'document_ids' => [],
            ])->assertStatus(422)
            ->assertJsonPath('error.code', 'ACCOUNT_ACCESS_SCOPE_INVALID');
    }

    public function test_selected_account_scope_covers_cash_accounts_and_journal_templates(): void
    {
        [$business, $ownerToken, $memberToken, $membership] = $this->businessContext('05');
        $headers = ['X-Business-Id' => (string) $business->id];
        $visibleAccount = $this->createAccount($business->id, '1151');
        $hiddenAccount = $this->createAccount($business->id, '1152');

        $visibleCash = (int) DB::table('business_cash_accounts')->insertGetId([
            'business_id' => $business->id,
            'business_account_id' => $visibleAccount,
            'name' => 'صندوق مجاز',
            'type' => 'cash',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $hiddenCash = (int) DB::table('business_cash_accounts')->insertGetId([
            'business_id' => $business->id,
            'business_account_id' => $hiddenAccount,
            'name' => 'صندوق غیرمجاز',
            'type' => 'cash',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('business_memberships')->where('id', $membership->id)->update([
            'permissions' => json_encode([
                'accounting' => [
                    'accounts' => ['mode' => 'selected', 'ids' => [$visibleAccount]],
                    'documents' => ['mode' => 'all', 'ids' => []],
                ],
            ]),
        ]);

        Auth::forgetGuards();
        $cashResponse = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/cash-accounts')->assertOk();
        $cashIds = collect($cashResponse->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertSame([$visibleCash], $cashIds);
        $this->withToken($memberToken)->withHeaders($headers)
            ->get('/api/v1/accounting/cash-accounts/export.xlsx')->assertOk();

        $partyId = (int) DB::table('business_parties')->insertGetId([
            'business_id' => $business->id,
            'code' => 7001,
            'name' => 'طرف‌حساب آزمون',
            'type' => 'customer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('business_cheques')->insert([
            [
                'business_id' => $business->id, 'number' => 1, 'type' => 'received',
                'party_id' => $partyId, 'cash_account_id' => $visibleCash,
                'cheque_number' => 'V-001', 'bank_name' => 'بانک آزمون', 'amount' => '100.00',
                'issue_date' => '2026-12-01', 'due_date' => '2026-12-20', 'status' => 'registered',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'business_id' => $business->id, 'number' => 2, 'type' => 'received',
                'party_id' => $partyId, 'cash_account_id' => $hiddenCash,
                'cheque_number' => 'H-001', 'bank_name' => 'بانک آزمون', 'amount' => '200.00',
                'issue_date' => '2026-12-01', 'due_date' => '2026-12-21', 'status' => 'registered',
                'created_at' => now(), 'updated_at' => now(),
            ],
        ]);
        Auth::forgetGuards();
        $cheques = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/cheques')->assertOk();
        $this->assertSame(['V-001'], collect($cheques->json('data.data'))->pluck('cheque_number')->all());
        $this->withToken($memberToken)->withHeaders($headers)
            ->get('/api/v1/accounting/cheques/export.xlsx')->assertOk();

        $visibleInvoice = (int) DB::table('sales_invoices')->insertGetId([
            'business_id' => $business->id, 'party_id' => $partyId, 'number' => 101,
            'invoice_date' => '2026-12-10', 'status' => 'posted',
            'subtotal' => '100.00', 'discount_total' => '0.00', 'tax_total' => '0.00',
            'grand_total' => '100.00', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $hiddenInvoice = (int) DB::table('sales_invoices')->insertGetId([
            'business_id' => $business->id, 'party_id' => $partyId, 'number' => 102,
            'invoice_date' => '2026-12-11', 'status' => 'posted',
            'subtotal' => '200.00', 'discount_total' => '0.00', 'tax_total' => '0.00',
            'grand_total' => '200.00', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $visibleInvoiceEntry = $this->createJournal($business->id, 201, $visibleAccount, $visibleAccount);
        DB::table('journal_entries')->where('id', $visibleInvoiceEntry)->update(['source_type' => 'sales_invoice', 'source_id' => $visibleInvoice]);
        $hiddenInvoiceEntry = $this->createJournal($business->id, 202, $visibleAccount, $hiddenAccount);
        DB::table('journal_entries')->where('id', $hiddenInvoiceEntry)->update(['source_type' => 'sales_invoice', 'source_id' => $hiddenInvoice]);

        Auth::forgetGuards();
        $invoiceList = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/sales-invoices')->assertOk();
        $this->assertSame([$visibleInvoice], collect($invoiceList->json('data.data'))->pluck('id')->map(fn ($id) => (int) $id)->all());
        $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/sales-invoices/'.$hiddenInvoice)->assertNotFound();

        $warehouseId = (int) DB::table('business_warehouses')->insertGetId([
            'business_id' => $business->id, 'code' => 1, 'name' => 'انبار دسترسی',
            'is_default' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $visibleInventory = (int) DB::table('inventory_documents')->insertGetId([
            'business_id' => $business->id, 'number' => 301, 'type' => 'receipt',
            'warehouse_id' => $warehouseId, 'document_date' => '2026-12-10',
            'status' => 'posted', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $hiddenInventory = (int) DB::table('inventory_documents')->insertGetId([
            'business_id' => $business->id, 'number' => 302, 'type' => 'receipt',
            'warehouse_id' => $warehouseId, 'document_date' => '2026-12-11',
            'status' => 'posted', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $visibleInventoryEntry = $this->createJournal($business->id, 203, $visibleAccount, $visibleAccount);
        DB::table('journal_entries')->where('id', $visibleInventoryEntry)->update(['source_type' => 'inventory_receipt', 'source_id' => $visibleInventory]);
        $hiddenInventoryEntry = $this->createJournal($business->id, 204, $visibleAccount, $hiddenAccount);
        DB::table('journal_entries')->where('id', $hiddenInventoryEntry)->update(['source_type' => 'inventory_receipt', 'source_id' => $hiddenInventory]);

        Auth::forgetGuards();
        $inventoryList = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/inventory-documents')->assertOk();
        $this->assertSame([$visibleInventory], collect($inventoryList->json('data.data'))->pluck('id')->map(fn ($id) => (int) $id)->all());
        $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/inventory-documents/'.$hiddenInventory)->assertNotFound();
        $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/inventory-balances')->assertForbidden()
            ->assertJsonPath('error.code', 'ACCOUNT_ACCESS_FORBIDDEN');

        $this->withToken($memberToken)->withHeaders($headers)
            ->postJson('/api/v1/accounting/cash-accounts', [
                'name' => 'صندوق جدید خارج از محدوده',
                'type' => 'cash',
            ])->assertForbidden()
            ->assertJsonPath('error.code', 'ACCOUNT_ACCESS_FORBIDDEN');

        Auth::forgetGuards();
        $this->withToken($ownerToken)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-templates', [
                'name' => 'الگوی حساب پنهان',
                'lines' => [
                    ['account_id' => $hiddenAccount, 'debit' => 100, 'credit' => 0],
                    ['account_id' => $visibleAccount, 'debit' => 0, 'credit' => 100],
                ],
            ])->assertCreated();

        Auth::forgetGuards();
        $templates = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-templates')->assertOk();
        $this->assertCount(0, $templates->json('data'));

        $this->withToken($memberToken)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-templates', [
                'name' => 'الگوی غیرمجاز',
                'lines' => [
                    ['account_id' => $hiddenAccount, 'debit' => 100, 'credit' => 0],
                    ['account_id' => $visibleAccount, 'debit' => 0, 'credit' => 100],
                ],
            ])->assertForbidden()
            ->assertJsonPath('error.code', 'ACCOUNT_ACCESS_FORBIDDEN');
    }

    public function test_journal_register_supports_line_filters_and_rejects_restricted_account_filters(): void
    {
        [$business, $ownerToken, $memberToken, $membership] = $this->businessContext('05');
        $headers = ['X-Business-Id' => (string) $business->id];

        $selectedDebit = $this->createAccount($business->id, '1151');
        $selectedCredit = $this->createAccount($business->id, '3151');
        $hiddenDebit = $this->createAccount($business->id, '1152');
        $hiddenCredit = $this->createAccount($business->id, '3152');
        $visibleEntry = $this->createJournal($business->id, 1, $selectedDebit, $selectedCredit);
        $this->createJournal($business->id, 2, $hiddenDebit, $hiddenCredit);

        $this->withToken($ownerToken)->withHeaders($headers)
            ->putJson('/api/v1/accounting/access/memberships/'.$membership->id, [
                'accounts_mode' => 'selected',
                'account_ids' => [$selectedDebit, $selectedCredit],
                'documents_mode' => 'all',
            ])->assertOk();

        Auth::forgetGuards();
        $filtered = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries?account_id='.$selectedDebit.'&line_description='.urlencode('بدهکار').'&from_date=2026-12-10&to_date=2026-12-10')
            ->assertOk();
        $this->assertSame(
            [$visibleEntry],
            collect($filtered->json('data.data'))->pluck('id')->map(fn ($id) => (int) $id)->all()
        );

        $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries?account_id='.$hiddenDebit)
            ->assertNotFound();

        $filteredExport = $this->withToken($memberToken)->withHeaders($headers)
            ->get('/api/v1/accounting/journal-entries/export.xlsx?account_id='.$selectedDebit.'&status=posted')
            ->assertOk();
        $this->assertSame("PK\x03\x04", substr($filteredExport->getContent(), 0, 4));
        $this->assertStringContainsString('سند 1', $filteredExport->getContent());
        $this->assertStringNotContainsString('سند 2', $filteredExport->getContent());
    }

    public function test_journal_register_rejects_unknown_status_and_foreign_party_filters(): void
    {
        [$business, $ownerToken] = $this->businessContext('07');
        [$otherBusiness] = $this->businessContext('08');
        $headers = ['X-Business-Id' => (string) $business->id];

        $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries?status=unexpected')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $foreignPartyId = (int) DB::table('business_parties')->insertGetId([
            'business_id' => $otherBusiness->id,
            'code' => 1,
            'name' => 'تفصیلی کسب‌وکار دیگر',
            'type' => 'customer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Auth::forgetGuards();
        $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries?party_id='.$foreignPartyId)
            ->assertNotFound();

        $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/reports/journal-summary?party_id='.$foreignPartyId)
            ->assertNotFound();
    }

    public function test_account_matrix_groups_posted_activity_by_month_and_account(): void
    {
        [$business, $ownerToken] = $this->businessContext('09');
        [$otherBusiness] = $this->businessContext('10');
        $debitAccount = $this->createAccount((int) $business->id, '1101');
        $creditAccount = $this->createAccount((int) $business->id, '4101');
        $foreignAccount = $this->createAccount((int) $otherBusiness->id, '1101');
        $this->createJournal((int) $business->id, 1, $debitAccount, $creditAccount);
        $headers = ['X-Business-Id' => (string) $business->id];

        $response = $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/reports/account-matrix?from_date=2026-12-01&to_date=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.periods.0', '2026-12')
            ->assertJsonPath('data.chart.0.debit_total', '100.00')
            ->assertJsonPath('data.chart.0.credit_total', '100.00');

        $this->assertCount(2, $response->json('data.accounts'));
        $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/reports/account-matrix?from_date=2026-12-01&to_date=2026-12-31&account_id='.$foreignAccount)
            ->assertNotFound();
    }

    public function test_grouped_journal_summary_aggregates_visible_documents_only(): void
    {
        [$business, $ownerToken, $memberToken, $membership] = $this->businessContext('06');
        $headers = ['X-Business-Id' => (string) $business->id];

        $visibleDebit = $this->createAccount($business->id, '1161');
        $visibleCredit = $this->createAccount($business->id, '3161');
        $hiddenDebit = $this->createAccount($business->id, '1162');
        $hiddenCredit = $this->createAccount($business->id, '3162');
        $visibleEntry = $this->createJournal($business->id, 1, $visibleDebit, $visibleCredit);
        $hiddenEntry = $this->createJournal($business->id, 2, $hiddenDebit, $hiddenCredit);
        DB::table('journal_entries')->where('id', $visibleEntry)->update(['source_type' => 'manual']);
        DB::table('journal_entries')->where('id', $hiddenEntry)->update(['source_type' => 'sales_invoice']);

        $this->withToken($ownerToken)->withHeaders($headers)
            ->putJson('/api/v1/accounting/access/memberships/'.$membership->id, [
                'accounts_mode' => 'selected',
                'account_ids' => [$visibleDebit, $visibleCredit],
                'documents_mode' => 'all',
            ])->assertOk();

        Auth::forgetGuards();
        $summary = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/reports/journal-summary?group_by=source_type')
            ->assertOk()
            ->assertJsonPath('data.group_by', 'source_type')
            ->assertJsonPath('data.totals.document_count', 1)
            ->assertJsonPath('data.totals.debit_total', '100.00')
            ->assertJsonPath('data.totals.credit_total', '100.00');

        $this->assertSame(['manual'], collect($summary->json('data.groups'))->pluck('key')->all());

        $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/reports/journal-summary?account_id='.$hiddenDebit)
            ->assertNotFound();

        $postedRegister = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries?status=posted')
            ->assertOk();
        $this->assertSame(
            [$visibleEntry],
            collect($postedRegister->json('data.data'))->pluck('id')->map(fn ($id) => (int) $id)->all()
        );

        $draftRegister = $this->withToken($memberToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries?status=draft')
            ->assertOk();
        $this->assertSame([], $draftRegister->json('data.data'));
    }


    public function test_journal_register_paginates_with_line_relations_required_by_continuous_print(): void
    {
        [$business, $ownerToken] = $this->businessContext('05');
        $headers = ['X-Business-Id' => (string) $business->id];

        $debit = $this->createAccount($business->id, '1151');
        $credit = $this->createAccount($business->id, '3151');
        $first = $this->createJournal($business->id, 1, $debit, $credit);
        $second = $this->createJournal($business->id, 2, $debit, $credit);

        $pageOne = $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries?per_page=1&page=1')
            ->assertOk()
            ->assertJsonPath('data.current_page', 1)
            ->assertJsonPath('data.last_page', 2)
            ->assertJsonCount(1, 'data.data');

        $firstPageEntry = $pageOne->json('data.data.0');
        $this->assertNotEmpty($firstPageEntry['lines']);
        $this->assertSame('1151', $firstPageEntry['lines'][0]['account']['code']);
        $this->assertSame('3151', $firstPageEntry['lines'][1]['account']['code']);

        Auth::forgetGuards();
        $pageTwo = $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-entries?per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('data.current_page', 2)
            ->assertJsonCount(1, 'data.data');

        $secondPageEntry = $pageTwo->json('data.data.0');
        $this->assertNotSame((int) $firstPageEntry['id'], (int) $secondPageEntry['id']);
        $this->assertEqualsCanonicalizing(
            [(int) $first, (int) $second],
            [(int) $firstPageEntry['id'], (int) $secondPageEntry['id']]
        );
        $this->assertNotEmpty($secondPageEntry['lines']);
    }

    public function test_journal_descriptions_are_business_scoped_and_reject_duplicate_names(): void
    {
        [$business, $ownerToken] = $this->businessContext('06');
        [$otherBusiness, $otherOwnerToken] = $this->businessContext('07');
        $headers = ['X-Business-Id' => (string) $business->id];
        $otherHeaders = ['X-Business-Id' => (string) $otherBusiness->id];

        $created = $this->withToken($ownerToken)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-descriptions', [
                'name' => 'خرید نقدی',
                'description' => 'بابت خرید نقدی کالا طبق فاکتور',
            ])->assertCreated()
            ->assertJsonPath('data.name', 'خرید نقدی')
            ->assertJsonPath('data.description', 'بابت خرید نقدی کالا طبق فاکتور');

        Auth::forgetGuards();
        $this->withToken($ownerToken)->withHeaders($headers)
            ->postJson('/api/v1/accounting/journal-descriptions', [
                'name' => 'خرید نقدی',
                'description' => 'شرح تکراری',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        Auth::forgetGuards();
        $this->withToken($otherOwnerToken)->withHeaders($otherHeaders)
            ->getJson('/api/v1/accounting/journal-descriptions')
            ->assertOk()->assertJsonCount(0, 'data');

        Auth::forgetGuards();
        $this->withToken($otherOwnerToken)->withHeaders($otherHeaders)
            ->deleteJson('/api/v1/accounting/journal-descriptions/'.$created->json('data.id'))
            ->assertNotFound();

        Auth::forgetGuards();
        $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/journal-descriptions')
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_journal_description_requires_name_and_nonempty_text(): void
    {
        [$business, $ownerToken] = $this->businessContext('08');

        $this->withToken($ownerToken)->withHeaders(['X-Business-Id' => (string) $business->id])
            ->postJson('/api/v1/accounting/journal-descriptions', [
                'name' => '',
                'description' => '',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'description']);
    }

    public function test_general_ledger_returns_period_opening_running_and_closing_balances(): void
    {
        [$business, $ownerToken] = $this->businessContext('11');
        $debitAccount = $this->createAccount((int) $business->id, '1171');
        $creditAccount = $this->createAccount((int) $business->id, '4171');

        $openingEntry = $this->createJournal((int) $business->id, 1, $debitAccount, $creditAccount);
        DB::table('journal_entries')->where('id', $openingEntry)->update(['entry_date' => '2026-11-30']);

        $periodEntry = $this->createJournal((int) $business->id, 2, $debitAccount, $creditAccount);
        DB::table('journal_entries')->where('id', $periodEntry)->update(['entry_date' => '2026-12-10']);
        DB::table('journal_entry_lines')->where('journal_entry_id', $periodEntry)
            ->where('business_account_id', $debitAccount)->update(['debit' => '50.00']);

        $response = $this->withToken($ownerToken)->withHeaders(['X-Business-Id' => (string) $business->id])
            ->getJson('/api/v1/accounting/general-ledger?account_id='.$debitAccount.'&from_date=2026-12-01&to_date=2026-12-31')
            ->assertOk()
            ->assertJsonPath('opening_balance', '100.00')
            ->assertJsonPath('closing_balance', '150.00')
            ->assertJsonPath('data.0.entry_number', 2)
            ->assertJsonPath('data.0.running_balance', '150.00');

        $this->assertCount(1, $response->json('data'));
    }

    public function test_general_ledger_does_not_expose_a_party_from_another_business(): void
    {
        [$business, $ownerToken] = $this->businessContext('13');
        [$otherBusiness] = $this->businessContext('14');
        $debitAccount = $this->createAccount((int) $business->id, '1173');
        $creditAccount = $this->createAccount((int) $business->id, '4173');
        $entryId = $this->createJournal((int) $business->id, 1, $debitAccount, $creditAccount);
        $foreignPartyId = (int) DB::table('business_parties')->insertGetId([
            'business_id' => $otherBusiness->id,
            'code' => 999,
            'name' => 'اطلاعات محرمانه کسب‌وکار دیگر',
            'type' => 'customer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('journal_entry_lines')->where('journal_entry_id', $entryId)
            ->where('business_account_id', $debitAccount)->update(['party_id' => $foreignPartyId]);

        $response = $this->withToken($ownerToken)->withHeaders(['X-Business-Id' => (string) $business->id])
            ->getJson('/api/v1/accounting/general-ledger?account_id='.$debitAccount)
            ->assertOk()
            ->assertJsonPath('data.0.party_id', null)
            ->assertJsonPath('data.0.party_name', null);

        $this->assertStringNotContainsString('اطلاعات محرمانه کسب‌وکار دیگر', $response->getContent());
    }

    public function test_party_ledger_opening_balance_and_descendant_scope_are_consistent(): void
    {
        [$business, $ownerToken] = $this->businessContext('12');
        $debitAccount = $this->createAccount((int) $business->id, '1172');
        $creditAccount = $this->createAccount((int) $business->id, '4172');
        $parentParty = (int) DB::table('business_parties')->insertGetId([
            'business_id' => $business->id, 'code' => 101, 'name' => 'مشتریان اصلی',
            'type' => 'customer', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $childParty = (int) DB::table('business_parties')->insertGetId([
            'business_id' => $business->id, 'code' => 102, 'name' => 'مشتری زیرمجموعه',
            'type' => 'customer', 'parent_id' => $parentParty, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $openingEntry = $this->createJournal((int) $business->id, 1, $debitAccount, $creditAccount);
        DB::table('journal_entries')->where('id', $openingEntry)->update(['entry_date' => '2026-11-30']);
        DB::table('journal_entry_lines')->where('journal_entry_id', $openingEntry)
            ->where('business_account_id', $debitAccount)->update(['party_id' => $parentParty]);

        $periodEntry = $this->createJournal((int) $business->id, 2, $debitAccount, $creditAccount);
        DB::table('journal_entries')->where('id', $periodEntry)->update(['entry_date' => '2026-12-10']);
        DB::table('journal_entry_lines')->where('journal_entry_id', $periodEntry)
            ->where('business_account_id', $debitAccount)->update(['party_id' => $childParty, 'debit' => '50.00']);

        $headers = ['X-Business-Id' => (string) $business->id];
        $direct = $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-ledger?party_id='.$parentParty.'&from_date=2026-12-01&to_date=2026-12-31')
            ->assertOk()
            ->assertJsonPath('included_party_count', 1)
            ->assertJsonPath('opening_balance', '100.00')
            ->assertJsonPath('closing_balance', '100.00');
        $this->assertCount(0, $direct->json('data'));

        $withDescendants = $this->withToken($ownerToken)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-ledger?party_id='.$parentParty.'&from_date=2026-12-01&to_date=2026-12-31&include_descendants=1')
            ->assertOk()
            ->assertJsonPath('included_party_count', 2)
            ->assertJsonPath('opening_balance', '100.00')
            ->assertJsonPath('closing_balance', '150.00')
            ->assertJsonPath('data.0.party_name', 'مشتری زیرمجموعه')
            ->assertJsonPath('data.0.running_balance', '150.00');

        $this->assertCount(1, $withDescendants->json('data'));
    }


}

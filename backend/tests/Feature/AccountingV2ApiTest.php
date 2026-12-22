<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use App\Models\AccountingV2\Item;
use App\Models\AccountingV2\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountingV2ApiTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;
    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = Customer::query()->create([
            'mobile' => '09121110000',
            'username' => 'v2-api-test-user',
            'full_name' => 'V2 API Test',
            'status' => 'active',
        ]);

        $this->business = Business::query()->create([
            'owner_customer_id' => $this->customer->id,
            'display_name' => 'V2 API Test Business',
            'status' => 'active',
            'timezone' => 'Asia/Tehran',
            'base_currency' => 'IRR',
        ]);

        BusinessMembership::query()->create([
            'business_id' => $this->business->id,
            'customer_id' => $this->customer->id,
            'role' => 'owner',
            'status' => 'active',
        ]);

        Sanctum::actingAs($this->customer);
    }

    private function businessHeaders(): array
    {
        return ['X-Business-Id' => (string) $this->business->id];
    }

    public function test_master_data_endpoints_assign_business_scoped_codes(): void
    {
        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/parties', [
                'name' => 'مشتری آزمون',
                'kind' => 'customer',
                'mobile' => '09120000000',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 1);

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/items', [
                'name' => 'کالای آزمون',
                'kind' => 'goods',
                'unit' => 'عدد',
                'sale_price' => 125000,
                'purchase_price' => 80000,
                'tax_rate' => 10,
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 1)
            ->assertJsonPath('data.sale_price', '125000.00');

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/items', [
                'name' => 'کالای دوم',
                'kind' => 'goods',
                'unit' => 'عدد',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 2);
    }

    public function test_sales_api_uses_saved_price_and_returns_printable_white_invoice(): void
    {
        $party = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'مشتری چاپ',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'کالای چاپ',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 200000,
            'purchase_price' => 100000,
            'tax_rate' => 0,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        $response = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices', [
                'party_id' => $party->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'cash',
                'lines' => [['item_id' => $item->id, 'quantity' => 2]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.grand_total', '400000.00');

        $invoiceId = $response->json('data.id');

        $this->withHeaders($this->businessHeaders())
            ->get('/api/v1/accounting-v2/sales-invoices/'.$invoiceId.'/print')
            ->assertOk()
            ->assertSee('فاکتور فروش')
            ->assertSee('کالای چاپ')
            ->assertSee('background:#fff');
    }

    public function test_purchase_api_returns_white_print_layout_with_supplier_as_vendor(): void
    {
        $supplier = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'تأمین‌کننده چاپ',
            'kind' => 'supplier',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'کالای خرید',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 150000,
            'purchase_price' => 90000,
            'tax_rate' => 0,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        $response = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/purchase-invoices', [
                'party_id' => $supplier->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'cash',
                'lines' => [['item_id' => $item->id, 'quantity' => 2]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.grand_total', '180000.00');

        $invoiceId = $response->json('data.id');

        $this->withHeaders($this->businessHeaders())
            ->get('/api/v1/accounting-v2/purchase-invoices/'.$invoiceId.'/print')
            ->assertOk()
            ->assertSee('فاکتور خرید')
            ->assertSee('تأمین‌کننده چاپ')
            ->assertSee('کالای خرید')
            ->assertSee('خریدار');
    }

    public function test_non_owner_cannot_override_saved_item_pricing(): void
    {
        $party = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'مشتری',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'کالا',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 100000,
            'purchase_price' => 50000,
            'tax_rate' => 0,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        BusinessMembership::query()->where('business_id', $this->business->id)
            ->where('customer_id', $this->customer->id)
            ->update(['role' => 'accountant']);

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices', [
                'party_id' => $party->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'cash',
                'lines' => [[
                    'item_id' => $item->id,
                    'quantity' => 1,
                    'unit_price' => 90000,
                ]],
            ])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'PRICE_OVERRIDE_FORBIDDEN');
    }

    public function test_issuing_sales_invoice_posts_a_balanced_idempotent_journal(): void
    {
        $party = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'مشتری قطعی',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'کالای قطعی',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 100000,
            'purchase_price' => 60000,
            'tax_rate' => 10,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        $warehouse = app(\App\Services\AccountingV2\WarehouseBootstrapService::class)->defaultWarehouse($this->business->id);
        $opening = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/inventory-adjustments', [
                'warehouse_id' => $warehouse->id,
                'adjustment_date' => '2026-12-16',
                'kind' => 'opening',
                'description' => 'موجودی افتتاحیه آزمایشی',
                'lines' => [['item_id' => $item->id, 'quantity' => 10, 'unit_cost' => 60000]],
            ])
            ->assertCreated();
        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/inventory-adjustments/'.$opening->json('data.id').'/issue')
            ->assertOk()
            ->assertJsonPath('data.status', 'issued');

        $created = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices', [
                'party_id' => $party->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'cash',
                'lines' => [[
                    'item_id' => $item->id,
                    'quantity' => 2,
                    'discount_amount' => 10000,
                ]],
            ])
            ->assertCreated();

        $invoiceId = $created->json('data.id');
        $issued = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices/'.$invoiceId.'/issue')
            ->assertOk()
            ->assertJsonPath('data.status', 'issued');

        $journalId = $issued->json('data.journal_entry_id');
        $journal = \App\Models\AccountingV2\JournalEntry::query()->with('lines.account')->findOrFail($journalId);
        $this->assertSame('sales_invoice', $journal->source_type);
        $this->assertEquals(339000.00, (float) $journal->lines->sum('debit'));
        $this->assertEquals(339000.00, (float) $journal->lines->sum('credit'));
        $balance = \App\Models\AccountingV2\InventoryBalance::query()->where('business_id', $this->business->id)->where('item_id', $item->id)->firstOrFail();
        $this->assertSame('8.000', $balance->quantity);
        $this->assertSame('480000.00', $balance->total_value);
        $cashAccount = \App\Models\AccountingV2\CashAccount::query()->where('business_id', $this->business->id)->where('is_default', true)->firstOrFail();
        $this->assertSame('209000.00', $cashAccount->current_balance);
        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/inventory/balances')
            ->assertOk()
            ->assertJsonPath('data.data.0.quantity', '8.000');
        $this->assertSame(1, \App\Models\AccountingV2\JournalEntry::query()
            ->where('business_id', $this->business->id)
            ->where('source_type', 'sales_invoice')
            ->where('source_id', $invoiceId)->count());

        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/journal-entries')
            ->assertOk()
            ->assertJsonCount(2, 'data.data');

        $trialBalanceResponse = $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/reports/trial-balance')
            ->assertOk();
        $trialBalanceResponse->assertJsonPath('totals.debit', 939000)
            ->assertJsonPath('totals.credit', 939000);

        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/reports/income-statement')
            ->assertOk()
            ->assertJsonPath('data.revenue', 190000)
            ->assertJsonPath('data.expenses', 120000)
            ->assertJsonPath('data.net_profit', 70000);

        $cashGlId = \App\Models\AccountingV2\Account::query()->where('business_id', $this->business->id)->where('code', '1100')->value('id');
        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/reports/accounts/'.$cashGlId.'/ledger')
            ->assertOk()
            ->assertJsonPath('data.data.0.balance', 209000);

        $this->withHeaders($this->businessHeaders())
            ->get('/api/v1/accounting-v2/journal-entries/'.$journalId.'/print')
            ->assertOk()
            ->assertSee('سند حسابداری')
            ->assertSee('درآمد فروش کالا و خدمات')
            ->assertSee('background:#fff');

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices/'.$invoiceId.'/issue')
            ->assertOk()
            ->assertJsonPath('data.journal_entry_id', $journalId);

        $this->assertSame(1, \App\Models\AccountingV2\JournalEntry::query()
            ->where('business_id', $this->business->id)
            ->where('source_type', 'sales_invoice')
            ->where('source_id', $invoiceId)->count());

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices/'.$invoiceId.'/reverse', ['reversal_date' => '2026-12-18'])
            ->assertOk()
            ->assertJsonPath('data.status', 'reversed');

        $journal->refresh();
        $this->assertSame('reversed', $journal->status);
        $reversal = \App\Models\AccountingV2\JournalEntry::query()
            ->where('business_id', $this->business->id)
            ->where('source_type', 'sales_invoice_reversal')
            ->where('source_id', $invoiceId)->firstOrFail();
        $this->assertSame($journalId, $reversal->reversal_of_id);
        $this->assertEquals(339000.00, (float) $reversal->lines()->sum('debit'));
        $this->assertEquals(339000.00, (float) $reversal->lines()->sum('credit'));
        $balance->refresh();
        $this->assertSame('10.000', $balance->quantity);
        $this->assertSame('600000.00', $balance->total_value);
        $cashAccount->refresh();
        $this->assertSame('0.00', $cashAccount->current_balance);
        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/inventory/balances')
            ->assertOk()
            ->assertJsonPath('data.data.0.quantity', '10.000');

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices/'.$invoiceId.'/reverse')
            ->assertOk();
        $this->assertSame(1, \App\Models\AccountingV2\JournalEntry::query()
            ->where('business_id', $this->business->id)
            ->where('source_type', 'sales_invoice_reversal')
            ->where('source_id', $invoiceId)->count());
    }

    public function test_inventory_decrease_adjustment_uses_weighted_average_cost(): void
    {
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'کالای تعدیلی',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 150000,
            'purchase_price' => 100000,
            'tax_rate' => 0,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);
        $warehouse = app(\App\Services\AccountingV2\WarehouseBootstrapService::class)->defaultWarehouse($this->business->id);

        $opening = app(\App\Services\AccountingV2\InventoryAdjustmentService::class)->createDraft($this->business->id, [
            'warehouse_id' => $warehouse->id,
            'adjustment_date' => '2026-12-16',
            'kind' => 'opening',
            'lines' => [['item_id' => $item->id, 'quantity' => 5, 'unit_cost' => 100000]],
        ]);
        app(\App\Services\AccountingV2\InventoryAdjustmentService::class)->issue($this->business->id, $opening->id);

        $this->withHeaders($this->businessHeaders())
            ->get('/api/v1/accounting-v2/inventory-adjustments/'.$opening->id.'/print')
            ->assertOk()
            ->assertSee('موجودی افتتاحیه');

        $decrease = app(\App\Services\AccountingV2\InventoryAdjustmentService::class)->createDraft($this->business->id, [
            'warehouse_id' => $warehouse->id,
            'adjustment_date' => '2026-12-17',
            'kind' => 'decrease',
            'lines' => [['item_id' => $item->id, 'quantity' => 2]],
        ]);
        $issued = app(\App\Services\AccountingV2\InventoryAdjustmentService::class)->issue($this->business->id, $decrease->id);

        $balance = \App\Models\AccountingV2\InventoryBalance::query()
            ->where('business_id', $this->business->id)->where('item_id', $item->id)->firstOrFail();
        $this->assertSame('3.000', $balance->quantity);
        $this->assertSame('100000.00', $balance->average_unit_cost);
        $this->assertSame('300000.00', $balance->total_value);

        $journal = $issued->journalEntry()->with('lines.account')->firstOrFail();
        $this->assertEquals(200000.00, (float) $journal->lines->sum('debit'));
        $this->assertEquals(200000.00, (float) $journal->lines->sum('credit'));
        $this->assertTrue($journal->lines->contains(
            fn ($line) => $line->account->code === '5300' && (float) $line->debit === 200000.0
        ));

        $reversed = app(\App\Services\AccountingV2\InventoryAdjustmentService::class)
            ->reverse($this->business->id, $decrease->id, '2026-12-18');
        $this->assertSame('reversed', $reversed->status);
        $balance->refresh();
        $this->assertSame('5.000', $balance->quantity);
        $this->assertSame('500000.00', $balance->total_value);
        $journal->refresh();
        $this->assertSame('reversed', $journal->status);
    }

    public function test_sales_finalization_rejects_insufficient_stock_without_partial_posting(): void
    {
        $party = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'مشتری موجودی',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'کالای کم‌موجودی',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 100000,
            'purchase_price' => 50000,
            'tax_rate' => 0,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        $created = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices', [
                'party_id' => $party->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'cash',
                'lines' => [['item_id' => $item->id, 'quantity' => 2]],
            ])
            ->assertCreated();

        $invoiceId = $created->json('data.id');
        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices/'.$invoiceId.'/issue')
            ->assertUnprocessable();

        $this->assertDatabaseHas('accounting_v2_sales_invoices', [
            'id' => $invoiceId,
            'business_id' => $this->business->id,
            'status' => 'draft',
            'journal_entry_id' => null,
        ]);
        $this->assertDatabaseMissing('accounting_v2_journal_entries', [
            'business_id' => $this->business->id,
            'source_type' => 'sales_invoice',
            'source_id' => $invoiceId,
        ]);
        $this->assertDatabaseMissing('accounting_v2_stock_movements', [
            'business_id' => $this->business->id,
            'source_type' => 'sales_invoice',
            'source_id' => $invoiceId,
        ]);
    }

    public function test_sales_invoice_uses_selected_bank_account_for_cash_settlement(): void
    {
        $party = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'مشتری بانکی',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'خدمت بانکی',
            'kind' => 'service',
            'unit' => 'خدمت',
            'sale_price' => 100000,
            'purchase_price' => 0,
            'tax_rate' => 0,
            'tracks_inventory' => false,
            'is_active' => true,
        ]);
        $bank = app(\App\Services\AccountingV2\CashAccountBootstrapService::class)->create(
            $this->business->id,
            'بانک منتخب',
            'bank',
            0,
            'بانک آزمون',
            '987654',
        );

        $created = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices', [
                'party_id' => $party->id,
                'cash_account_id' => $bank->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'cash',
                'lines' => [['item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertCreated();

        $invoiceId = $created->json('data.id');
        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices/'.$invoiceId.'/issue')
            ->assertOk();

        $bank->refresh();
        $this->assertSame('100000.00', $bank->current_balance);
        $this->assertDatabaseMissing('accounting_v2_cash_accounts', [
            'business_id' => $this->business->id,
            'is_default' => true,
        ]);
        $this->assertDatabaseHas('accounting_v2_journal_lines', [
            'business_id' => $this->business->id,
            'account_id' => $bank->account_id,
            'debit' => 100000,
        ]);
    }

    public function test_issuing_credit_purchase_invoice_posts_inventory_and_payable(): void
    {
        $supplier = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'تأمین‌کننده قطعی',
            'kind' => 'supplier',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'کالای خرید قطعی',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 150000,
            'purchase_price' => 90000,
            'tax_rate' => 10,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        $created = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/purchase-invoices', [
                'party_id' => $supplier->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'credit',
                'lines' => [['item_id' => $item->id, 'quantity' => 2]],
                'payment_terms' => [['due_date' => '2027-01-17', 'amount' => 198000]],
            ])
            ->assertCreated();

        $invoiceId = $created->json('data.id');
        $issued = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/purchase-invoices/'.$invoiceId.'/issue')
            ->assertOk()
            ->assertJsonPath('data.status', 'issued');

        $journal = \App\Models\AccountingV2\JournalEntry::query()
            ->with('lines.account')->findOrFail($issued->json('data.journal_entry_id'));
        $this->assertSame('purchase_invoice', $journal->source_type);
        $this->assertEquals(198000.00, (float) $journal->lines->sum('debit'));
        $this->assertEquals(198000.00, (float) $journal->lines->sum('credit'));
        $this->assertTrue($journal->lines->contains(
            fn ($line) => $line->account->code === '1300' && (float) $line->debit === 180000.0
        ));
        $this->assertTrue($journal->lines->contains(
            fn ($line) => $line->account->code === '2100' && (float) $line->credit === 198000.0
        ));

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/purchase-invoices/'.$invoiceId.'/reverse')
            ->assertOk()
            ->assertJsonPath('data.status', 'reversed');

        $reversal = \App\Models\AccountingV2\JournalEntry::query()
            ->where('business_id', $this->business->id)
            ->where('source_type', 'purchase_invoice_reversal')
            ->where('source_id', $invoiceId)->firstOrFail();
        $this->assertSame($journal->id, $reversal->reversal_of_id);
        $this->assertEquals(198000.00, (float) $reversal->lines()->sum('debit'));
        $this->assertEquals(198000.00, (float) $reversal->lines()->sum('credit'));
        $balance = \App\Models\AccountingV2\InventoryBalance::query()->where('business_id', $this->business->id)->where('item_id', $item->id)->firstOrFail();
        $this->assertSame('0.000', $balance->quantity);
        $this->assertSame('0.00', $balance->total_value);
    }

    public function test_master_data_can_be_edited_and_item_price_updates_are_permission_checked(): void
    {
        $party = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'نام اولیه',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'کالای اولیه',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 100000,
            'purchase_price' => 50000,
            'tax_rate' => 0,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        $this->withHeaders($this->businessHeaders())
            ->patchJson('/api/v1/accounting-v2/parties/'.$party->id, ['name' => 'مشتری ویرایش‌شده'])
            ->assertOk()
            ->assertJsonPath('data.name', 'مشتری ویرایش‌شده');

        $this->withHeaders($this->businessHeaders())
            ->patchJson('/api/v1/accounting-v2/items/'.$item->id, [
                'name' => 'کالای ویرایش‌شده',
                'sale_price' => 125000,
            ])
            ->assertOk()
            ->assertJsonPath('data.sale_price', '125000.00');

        BusinessMembership::query()->where('business_id', $this->business->id)
            ->where('customer_id', $this->customer->id)
            ->update(['role' => 'accountant']);

        $this->withHeaders($this->businessHeaders())
            ->patchJson('/api/v1/accounting-v2/items/'.$item->id, ['sale_price' => 130000])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'PRICE_OVERRIDE_FORBIDDEN');

        $this->withHeaders($this->businessHeaders())
            ->patchJson('/api/v1/accounting-v2/items/'.$item->id, ['name' => 'ویرایش مجاز'])
            ->assertOk()
            ->assertJsonPath('data.name', 'ویرایش مجاز');
    }

    public function test_cash_receipt_payment_and_transfer_update_balances_and_journals(): void
    {
        $customer = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'مشتری خزانه',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $supplier = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 2,
            'name' => 'تأمین‌کننده خزانه',
            'kind' => 'supplier',
            'is_active' => true,
        ]);

        $accounts = $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/cash-accounts')
            ->assertOk()
            ->json('data');
        $cash = collect($accounts)->firstWhere('is_default', true);
        $this->assertNotNull($cash);
        $this->assertSame('0.00', $cash['current_balance']);

        $receipt = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cash-transactions', [
                'type' => 'receipt',
                'cash_account_id' => $cash['id'],
                'party_id' => $customer->id,
                'transaction_date' => '2026-12-17',
                'amount' => 250000,
            ])
            ->assertCreated()
            ->assertJsonPath('data.number', 1);

        $this->assertSame('250000.00', $receipt->json('data.cash_account.current_balance'));

        $this->withHeaders($this->businessHeaders())
            ->get('/api/v1/accounting-v2/cash-transactions/'.$receipt->json('data.id').'/print')
            ->assertOk()
            ->assertSee('رسید دریافت وجه')
            ->assertSee('کارگزار');

        $payment = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cash-transactions', [
                'type' => 'payment',
                'cash_account_id' => $cash['id'],
                'party_id' => $supplier->id,
                'transaction_date' => '2026-12-17',
                'amount' => 100000,
            ])
            ->assertCreated();

        $bank = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cash-accounts', [
                'name' => 'حساب بانک آزمایشی',
                'kind' => 'bank',
                'bank_name' => 'بانک نمونه',
                'account_number' => '123456',
                'opening_balance' => 500000,
            ])
            ->assertCreated()
            ->json('data');

        $transfer = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cash-transactions', [
                'type' => 'transfer',
                'cash_account_id' => $cash['id'],
                'related_cash_account_id' => $bank['id'],
                'transaction_date' => '2026-12-17',
                'amount' => 50000,
            ])
            ->assertCreated();

        $this->assertSame('100000.00', \App\Models\AccountingV2\CashAccount::query()->findOrFail($cash['id'])->current_balance);
        $this->assertSame('550000.00', \App\Models\AccountingV2\CashAccount::query()->findOrFail($bank['id'])->current_balance);
        $this->assertSame(3, \App\Models\AccountingV2\CashTransaction::query()
            ->where('business_id', $this->business->id)->count());

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cash-transactions/'.$transfer->json('data.id').'/reverse')
            ->assertOk()
            ->assertJsonPath('data.status', 'reversed');
        $this->assertSame('150000.00', \App\Models\AccountingV2\CashAccount::query()->findOrFail($cash['id'])->current_balance);
        $this->assertSame('500000.00', \App\Models\AccountingV2\CashAccount::query()->findOrFail($bank['id'])->current_balance);

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cash-transactions/'.$payment->json('data.id').'/reverse')
            ->assertOk()
            ->assertJsonPath('data.status', 'reversed');
        $this->assertSame('250000.00', \App\Models\AccountingV2\CashAccount::query()->findOrFail($cash['id'])->current_balance);

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cash-transactions/'.$receipt->json('data.id').'/reverse')
            ->assertOk()
            ->assertJsonPath('data.status', 'reversed');
        $this->assertSame('0.00', \App\Models\AccountingV2\CashAccount::query()->findOrFail($cash['id'])->current_balance);

        $journal = \App\Models\AccountingV2\JournalEntry::query()
            ->where('business_id', $this->business->id)
            ->where('source_type', 'cash_receipt')->firstOrFail();
        $receivableAccountId = \App\Models\AccountingV2\Account::query()
            ->where('business_id', $this->business->id)->where('code', '1200')->value('id');
        $this->assertSame($customer->id, $journal->lines()->where('account_id', $receivableAccountId)->value('party_id'));
    }

    public function test_chart_of_accounts_is_seeded_and_editable_by_business_owner(): void
    {
        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/accounts')
            ->assertOk()
            ->assertJsonFragment(['code' => '1100', 'name' => 'صندوق و وجه نقد']);

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/accounts', [
                'code' => '1130',
                'name' => 'تنخواه‌گردان',
                'category' => 'asset',
                'normal_balance' => 'debit',
                'allow_posting' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', '1130');

        BusinessMembership::query()->where('business_id', $this->business->id)
            ->where('customer_id', $this->customer->id)
            ->update(['role' => 'accountant']);

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/accounts', [
                'code' => '1140',
                'name' => 'حساب غیرمجاز',
                'category' => 'asset',
                'normal_balance' => 'debit',
            ])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'CHART_EDIT_FORBIDDEN');
    }

    public function test_business_tax_setting_disables_item_tax_on_invoice_calculation(): void
    {
        $this->business->forceFill(['settings' => ['tax_enabled' => false, 'default_tax_rate' => 9]])->save();
        $party = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'مشتری بدون مالیات',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'خدمت معاف',
            'kind' => 'service',
            'unit' => 'خدمت',
            'sale_price' => 100000,
            'purchase_price' => 0,
            'tax_rate' => 9,
            'tracks_inventory' => false,
            'is_active' => true,
        ]);

        $response = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices', [
                'party_id' => $party->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'cash',
                'lines' => [['item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertCreated();

        $this->assertSame('0.00', $response->json('data.tax_total'));
        $this->assertSame('100000.00', $response->json('data.grand_total'));
    }

    public function test_sales_invoice_draft_can_be_edited_without_renumbering_and_deleted(): void
    {
        $party = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'مشتری پیش‌نویس',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'خدمت پیش‌نویس',
            'kind' => 'service',
            'unit' => 'خدمت',
            'sale_price' => 100000,
            'purchase_price' => 0,
            'tax_rate' => 0,
            'tracks_inventory' => false,
            'is_active' => true,
        ]);

        $created = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices', [
                'party_id' => $party->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'cash',
                'lines' => [['item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertCreated();

        $invoiceId = $created->json('data.id');
        $number = $created->json('data.number');

        $updated = $this->withHeaders($this->businessHeaders())
            ->patchJson('/api/v1/accounting-v2/sales-invoices/'.$invoiceId, [
                'party_id' => $party->id,
                'invoice_date' => '2026-12-18',
                'settlement_type' => 'cash',
                'description' => 'پیش‌نویس ویرایش‌شده',
                'lines' => [['item_id' => $item->id, 'quantity' => 2]],
            ])
            ->assertOk();

        $this->assertSame($number, $updated->json('data.number'));
        $this->assertSame('200000.00', $updated->json('data.grand_total'));
        $this->assertSame('پیش‌نویس ویرایش‌شده', $updated->json('data.description'));

        $this->withHeaders($this->businessHeaders())
            ->deleteJson('/api/v1/accounting-v2/sales-invoices/'.$invoiceId)
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->assertDatabaseMissing('accounting_v2_sales_invoices', [
            'id' => $invoiceId,
            'business_id' => $this->business->id,
        ]);
    }

    public function test_customer_opening_balance_creates_party_dimension_journal(): void
    {
        $created = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/parties', [
                'name' => 'مشتری دارای مانده',
                'kind' => 'customer',
                'opening_debit' => 175000,
                'opening_credit' => 0,
            ])
            ->assertCreated();

        $partyId = $created->json('data.id');
        $journal = \App\Models\AccountingV2\JournalEntry::query()
            ->where('business_id', $this->business->id)
            ->where('source_type', 'party_opening_balance')
            ->where('source_id', $partyId)->firstOrFail();
        $this->assertEquals(175000.00, (float) $journal->lines()->sum('debit'));
        $this->assertEquals(175000.00, (float) $journal->lines()->sum('credit'));

        $receivableId = \App\Models\AccountingV2\Account::query()
            ->where('business_id', $this->business->id)->where('code', '1200')->value('id');
        $this->assertSame($partyId, $journal->lines()->where('account_id', $receivableId)->value('party_id'));

        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/reports/party-balances')
            ->assertOk()
            ->assertJsonPath('data.0.receivable_balance', 175000);

        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/reports/parties/'.$partyId.'/ledger')
            ->assertOk()
            ->assertJsonPath('data.data.0.account_code', '1200');

        $this->withHeaders($this->businessHeaders())
            ->patchJson('/api/v1/accounting-v2/parties/'.$partyId, ['opening_debit' => 200000])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'OPENING_BALANCE_IMMUTABLE');
    }

    public function test_financial_reports_return_business_scoped_balances(): void
    {
        $cash = \App\Models\AccountingV2\Account::query()->create([
            'business_id' => $this->business->id,
            'code' => '1000',
            'name' => 'صندوق',
            'category' => 'asset',
            'normal_balance' => 'debit',
            'is_system' => false,
            'allow_posting' => true,
            'is_active' => true,
        ]);
        $sales = \App\Models\AccountingV2\Account::query()->create([
            'business_id' => $this->business->id,
            'code' => '4000',
            'name' => 'فروش',
            'category' => 'revenue',
            'normal_balance' => 'credit',
            'is_system' => false,
            'allow_posting' => true,
            'is_active' => true,
        ]);
        $capital = \App\Models\AccountingV2\Account::query()->create([
            'business_id' => $this->business->id,
            'code' => '3000',
            'name' => 'سرمایه',
            'category' => 'equity',
            'normal_balance' => 'credit',
            'allow_posting' => true,
            'is_active' => true,
        ]);
        $opening = \App\Models\AccountingV2\JournalEntry::query()->create([
            'business_id' => $this->business->id,
            'number' => 1,
            'entry_date' => '2026-11-30',
            'source_type' => 'test',
            'source_id' => 2,
            'status' => 'posted',
            'description' => 'مانده افتتاحیه',
            'posted_at' => now(),
        ]);
        $opening->lines()->createMany([
            ['business_id' => $this->business->id, 'account_id' => $cash->id, 'position' => 1, 'debit' => 100000, 'credit' => 0],
            ['business_id' => $this->business->id, 'account_id' => $capital->id, 'position' => 2, 'debit' => 0, 'credit' => 100000],
        ]);
        $entry = \App\Models\AccountingV2\JournalEntry::query()->create([
            'business_id' => $this->business->id,
            'number' => 2,
            'entry_date' => '2026-12-17',
            'source_type' => 'test',
            'source_id' => 1,
            'status' => 'posted',
            'description' => 'ثبت آزمایشی گزارش‌ها',
            'posted_at' => now(),
        ]);
        $entry->lines()->createMany([
            ['business_id' => $this->business->id, 'account_id' => $cash->id, 'position' => 1, 'debit' => 250000, 'credit' => 0],
            ['business_id' => $this->business->id, 'account_id' => $sales->id, 'position' => 2, 'debit' => 0, 'credit' => 250000],
        ]);

        $reportResponse = $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/reports/trial-balance?from=2026-12-01&to=2026-12-31')
            ->assertOk();
        $reportResponse
            ->assertJsonPath('data.0.code', '1000')
            ->assertJsonPath('data.0.total_debit', 250000)
            ->assertJsonPath('data.0.debit_balance', 350000)
            ->assertJsonPath('data.1.credit_balance', 100000)
            ->assertJsonPath('data.2.credit_balance', 250000)
            ->assertJsonPath('totals.debit', 250000)
            ->assertJsonPath('totals.credit', 250000);

        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/reports/income-statement?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.revenue', 250000)
            ->assertJsonPath('data.expenses', 0)
            ->assertJsonPath('data.net_profit', 250000);

        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/reports/balance-sheet?to=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.assets', 350000)
            ->assertJsonPath('data.equity', 100000)
            ->assertJsonPath('data.current_period_profit', 250000)
            ->assertJsonPath('data.liabilities_and_equity', 350000)
            ->assertJsonPath('data.is_balanced', true);

        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/reports/accounts/'.$cash->id.'/ledger?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonPath('opening_balance', 100000)
            ->assertJsonPath('data.data.0.debit', 250000)
            ->assertJsonPath('data.data.0.balance', 350000);
    }

    public function test_manual_journal_entry_requires_balanced_business_owned_posting_accounts(): void
    {
        $cash = \App\Models\AccountingV2\Account::query()->create([
            'business_id' => $this->business->id,
            'code' => '1010',
            'name' => 'صندوق',
            'category' => 'asset',
            'normal_balance' => 'debit',
            'allow_posting' => true,
            'is_active' => true,
        ]);
        $capital = \App\Models\AccountingV2\Account::query()->create([
            'business_id' => $this->business->id,
            'code' => '3010',
            'name' => 'سرمایه',
            'category' => 'equity',
            'normal_balance' => 'credit',
            'allow_posting' => true,
            'is_active' => true,
        ]);

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/journal-entries', [
                'entry_date' => '2026-12-17',
                'description' => 'ثبت دستی افتتاحیه',
                'lines' => [
                    ['account_id' => $cash->id, 'debit' => 500000, 'credit' => 0],
                    ['account_id' => $capital->id, 'debit' => 0, 'credit' => 500000],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.number', 1)
            ->assertJsonPath('data.status', 'posted');

        $this->assertDatabaseHas('accounting_v2_journal_lines', [
            'business_id' => $this->business->id,
            'account_id' => $cash->id,
            'debit' => 500000,
            'credit' => 0,
        ]);

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/journal-entries', [
                'entry_date' => '2026-12-17',
                'description' => 'سند نامتوازن',
                'lines' => [
                    ['account_id' => $cash->id, 'debit' => 100000, 'credit' => 0],
                    ['account_id' => $capital->id, 'debit' => 0, 'credit' => 90000],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lines');
    }

    public function test_manual_journal_reversal_creates_balanced_audit_document(): void
    {
        $cash = \App\Models\AccountingV2\Account::query()->create([
            'business_id' => $this->business->id,
            'code' => '1010',
            'name' => 'صندوق',
            'category' => 'asset',
            'normal_balance' => 'debit',
            'allow_posting' => true,
            'is_active' => true,
        ]);
        $capital = \App\Models\AccountingV2\Account::query()->create([
            'business_id' => $this->business->id,
            'code' => '3010',
            'name' => 'سرمایه',
            'category' => 'equity',
            'normal_balance' => 'credit',
            'allow_posting' => true,
            'is_active' => true,
        ]);

        $created = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/journal-entries', [
                'entry_date' => '2026-12-17',
                'description' => 'ثبت دستی قابل برگشت',
                'lines' => [
                    ['account_id' => $cash->id, 'debit' => 75000, 'credit' => 0],
                    ['account_id' => $capital->id, 'debit' => 0, 'credit' => 75000],
                ],
            ])
            ->assertCreated();

        $entryId = $created->json('data.id');
        $reversed = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/journal-entries/'.$entryId.'/reverse', [
                'reversal_date' => '2026-12-18',
            ])
            ->assertOk()
            ->assertJsonPath('data.source_type', 'manual_reversal')
            ->assertJsonPath('data.reversal_of_id', $entryId);

        $this->assertSame('reversed', \App\Models\AccountingV2\JournalEntry::query()->findOrFail($entryId)->status);
        $reversalId = $reversed->json('data.id');
        $this->assertEquals(75000, (float) \App\Models\AccountingV2\JournalLine::query()->where('journal_entry_id', $reversalId)->sum('debit'));
        $this->assertEquals(75000, (float) \App\Models\AccountingV2\JournalLine::query()->where('journal_entry_id', $reversalId)->sum('credit'));

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/journal-entries/'.$entryId.'/reverse')
            ->assertOk()
            ->assertJsonPath('data.id', $reversalId);
    }

    public function test_sales_invoice_draft_can_be_updated_and_deleted_via_api(): void
    {
        $party = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'مشتری پیش‌نویس',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'کالای پیش‌نویس',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 100000,
            'purchase_price' => 70000,
            'tax_rate' => 0,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        $created = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices', [
                'party_id' => $party->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'cash',
                'lines' => [['item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertCreated();

        $invoiceId = $created->json('data.id');
        $number = $created->json('data.number');

        $this->withHeaders($this->businessHeaders())
            ->patchJson('/api/v1/accounting-v2/sales-invoices/'.$invoiceId, [
                'party_id' => $party->id,
                'invoice_date' => '2026-12-18',
                'settlement_type' => 'cash',
                'lines' => [['item_id' => $item->id, 'quantity' => 2]],
            ])
            ->assertOk()
            ->assertJsonPath('data.number', $number)
            ->assertJsonPath('data.grand_total', '200000.00');

        $this->withHeaders($this->businessHeaders())
            ->deleteJson('/api/v1/accounting-v2/sales-invoices/'.$invoiceId)
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/sales-invoices/'.$invoiceId)
            ->assertNotFound();
    }

    public function test_closed_fiscal_period_blocks_posting_and_requires_draft_resolution(): void
    {
        $period = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/periods', [
                'name' => 'سال مالی ۱۴۰۵',
                'starts_on' => '2026-01-01',
                'ends_on' => '2026-12-31',
            ])
            ->assertCreated()
            ->json('data');

        $party = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'مشتری دوره مالی',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'کالای دوره مالی',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 100000,
            'purchase_price' => 70000,
            'tax_rate' => 0,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        $draft = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices', [
                'party_id' => $party->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'cash',
                'lines' => [['item_id' => $item->id, 'quantity' => 1]],
            ])
            ->assertCreated();
        $draftId = $draft->json('data.id');

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/periods/'.$period['id'].'/close')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('period');

        $this->withHeaders($this->businessHeaders())
            ->deleteJson('/api/v1/accounting-v2/sales-invoices/'.$draftId)
            ->assertOk();

        $from = app(\App\Services\AccountingV2\WarehouseBootstrapService::class)->defaultWarehouse($this->business->id);
        $to = \App\Models\AccountingV2\Warehouse::query()->create([
            'business_id' => $this->business->id,
            'code' => 'WH-PERIOD',
            'name' => 'انبار دوره',
            'is_default' => false,
            'is_active' => true,
        ]);
        $transfer = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/inventory-transfers', [
                'from_warehouse_id' => $from->id,
                'to_warehouse_id' => $to->id,
                'transfer_date' => '2026-12-18',
                'lines' => [['item_id' => $item->id, 'quantity' => 1]],
            ])->assertCreated();

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/periods/'.$period['id'].'/close')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('period');

        $this->withHeaders($this->businessHeaders())
            ->deleteJson('/api/v1/accounting-v2/inventory-transfers/'.$transfer->json('data.id'))
            ->assertOk();

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/periods/'.$period['id'].'/close')
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        $accounts = app(\App\Services\AccountingV2\AccountBootstrapService::class)->ensure($this->business->id);
        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/journal-entries', [
                'entry_date' => '2026-12-20',
                'description' => 'سند در دوره بسته',
                'lines' => [
                    ['account_id' => $accounts['1100']->id, 'debit' => 10000, 'credit' => 0],
                    ['account_id' => $accounts['3100']->id, 'debit' => 0, 'credit' => 10000],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date');

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/periods/'.$period['id'].'/reopen')
            ->assertOk()
            ->assertJsonPath('data.status', 'open');
    }

    public function test_warehouse_transfer_moves_average_cost_stock_and_can_be_reversed(): void
    {
        $from = app(\App\Services\AccountingV2\WarehouseBootstrapService::class)->defaultWarehouse($this->business->id);
        $to = \App\Models\AccountingV2\Warehouse::query()->create([
            'business_id' => $this->business->id,
            'code' => 'WH-2',
            'name' => 'انبار دوم',
            'is_default' => false,
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 7001,
            'name' => 'کالای قابل انتقال',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 150000,
            'purchase_price' => 100000,
            'tax_rate' => 0,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);
        \App\Models\AccountingV2\InventoryBalance::query()->create([
            'business_id' => $this->business->id,
            'warehouse_id' => $from->id,
            'item_id' => $item->id,
            'quantity' => 10,
            'average_unit_cost' => 100,
            'total_value' => 1000,
        ]);

        $created = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/inventory-transfers', [
                'from_warehouse_id' => $from->id,
                'to_warehouse_id' => $to->id,
                'transfer_date' => '2026-12-17',
                'description' => 'انتقال آزمایشی',
                'lines' => [['item_id' => $item->id, 'quantity' => 3]],
            ])
            ->assertCreated();

        $transferId = $created->json('data.id');
        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/inventory-transfers/'.$transferId.'/issue')
            ->assertOk()
            ->assertJsonPath('data.status', 'issued');

        $this->withHeaders($this->businessHeaders())
            ->get('/api/v1/accounting-v2/inventory-transfers/'.$transferId.'/print')
            ->assertOk()
            ->assertSee('حواله انتقال بین انبارها')
            ->assertSee('انبار دوم');

        $source = \App\Models\AccountingV2\InventoryBalance::query()
            ->where('warehouse_id', $from->id)->where('item_id', $item->id)->firstOrFail();
        $destination = \App\Models\AccountingV2\InventoryBalance::query()
            ->where('warehouse_id', $to->id)->where('item_id', $item->id)->firstOrFail();
        $this->assertSame('7.000', $source->quantity);
        $this->assertSame('3.000', $destination->quantity);
        $this->assertSame('100.00', $destination->average_unit_cost);

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/inventory-transfers/'.$transferId.'/reverse', [
                'reversal_date' => '2026-12-18',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'reversed');

        $source->refresh();
        $destination->refresh();
        $this->assertSame('10.000', $source->quantity);
        $this->assertSame('0.000', $destination->quantity);
        $this->assertDatabaseCount('accounting_v2_stock_movements', 4);

        $draft = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/inventory-transfers', [
                'from_warehouse_id' => $from->id,
                'to_warehouse_id' => $to->id,
                'transfer_date' => '2026-12-19',
                'lines' => [['item_id' => $item->id, 'quantity' => 1]],
            ])->assertCreated();
        $this->withHeaders($this->businessHeaders())
            ->deleteJson('/api/v1/accounting-v2/inventory-transfers/'.$draft->json('data.id'))
            ->assertOk()
            ->assertJsonPath('data.deleted', true);
    }

    public function test_tax_summary_report_separates_sales_and_purchase_tax(): void
    {
        $supplier = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'تأمین‌کننده مالیاتی',
            'kind' => 'supplier',
            'is_active' => true,
        ]);
        $customer = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 2,
            'name' => 'مشتری مالیاتی',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $item = Item::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'کالای مشمول مالیات',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 100,
            'purchase_price' => 50,
            'tax_rate' => 10,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);

        $purchase = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/purchase-invoices', [
                'party_id' => $supplier->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'credit',
                'lines' => [['item_id' => $item->id, 'quantity' => 2]],
                'payment_terms' => [['due_date' => '2027-01-17', 'amount' => 110]],
            ])->assertCreated();
        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/purchase-invoices/'.$purchase->json('data.id').'/issue')
            ->assertOk();

        $sale = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices', [
                'party_id' => $customer->id,
                'invoice_date' => '2026-12-17',
                'settlement_type' => 'cash',
                'lines' => [['item_id' => $item->id, 'quantity' => 1]],
            ])->assertCreated();
        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/sales-invoices/'.$sale->json('data.id').'/issue')
            ->assertOk();

        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/reports/tax-summary?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.sales_tax', 10)
            ->assertJsonPath('data.purchase_tax', 10)
            ->assertJsonPath('data.net_tax', 0);
    }

    public function test_receivable_and_payable_cheque_lifecycle_posts_balanced_entries(): void
    {
        $customer = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 1,
            'name' => 'مشتری چک',
            'kind' => 'customer',
            'is_active' => true,
        ]);
        $supplier = Party::query()->create([
            'business_id' => $this->business->id,
            'code' => 2,
            'name' => 'تأمین‌کننده چک',
            'kind' => 'supplier',
            'is_active' => true,
        ]);
        $cash = app(\App\Services\AccountingV2\CashAccountBootstrapService::class)
            ->defaultAccount($this->business->id);

        $receivable = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cheques', [
                'party_id' => $customer->id,
                'direction' => 'receivable',
                'cheque_number' => 'R-1001',
                'bank_name' => 'بانک آزمایشی',
                'issue_date' => '2026-12-17',
                'due_date' => '2027-01-17',
                'amount' => 250000,
            ])->assertCreated();
        $receivableId = $receivable->json('data.id');

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cheques/'.$receivableId.'/settle', [
                'cash_account_id' => $cash->id,
                'event_date' => '2027-01-17',
            ])->assertOk()->assertJsonPath('data.status', 'cleared');
        $cash->refresh();
        $this->assertSame('250000.00', $cash->current_balance);

        $payable = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cheques', [
                'party_id' => $supplier->id,
                'direction' => 'payable',
                'cheque_number' => 'P-2001',
                'bank_name' => 'بانک آزمایشی',
                'issue_date' => '2026-12-17',
                'due_date' => '2027-01-17',
                'amount' => 100000,
            ])->assertCreated();
        $payableId = $payable->json('data.id');

        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cheques/'.$payableId.'/settle', [
                'cash_account_id' => $cash->id,
                'event_date' => '2027-01-17',
            ])->assertOk()->assertJsonPath('data.status', 'paid');
        $cash->refresh();
        $this->assertSame('150000.00', $cash->current_balance);

        $bounced = $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cheques', [
                'party_id' => $customer->id,
                'direction' => 'receivable',
                'cheque_number' => 'R-1002',
                'bank_name' => 'بانک آزمایشی',
                'issue_date' => '2026-12-17',
                'due_date' => '2027-01-17',
                'amount' => 50000,
            ])->assertCreated();
        $this->withHeaders($this->businessHeaders())
            ->postJson('/api/v1/accounting-v2/cheques/'.$bounced->json('data.id').'/bounce', [
                'event_date' => '2027-01-17',
            ])->assertOk()->assertJsonPath('data.status', 'bounced');

        $this->withHeaders($this->businessHeaders())
            ->getJson('/api/v1/accounting-v2/cheques')
            ->assertOk()
            ->assertJsonPath('data.total', 3);
    }

    public function test_business_context_rejects_an_unrelated_business(): void
    {
        $other = Business::query()->create([
            'owner_customer_id' => $this->customer->id,
            'display_name' => 'فضای دیگر',
            'status' => 'active',
            'timezone' => 'Asia/Tehran',
            'base_currency' => 'IRR',
        ]);

        $this->withHeaders(['X-Business-Id' => (string) $other->id])
            ->getJson('/api/v1/accounting-v2/parties')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'BUSINESS_NOT_FOUND');
    }
}

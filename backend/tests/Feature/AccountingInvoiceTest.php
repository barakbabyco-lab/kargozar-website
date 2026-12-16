<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessItem;
use App\Models\BusinessMembership;
use App\Models\BusinessParty;
use App\Models\BusinessWarehouse;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingInvoiceTest extends TestCase
{

    use RefreshDatabase;

    private function seedDefaultAccounts(Business $business): void
    {
        $accounts = [
            ['code'=>'1100','name'=>'حساب‌های دریافتنی','category'=>'asset','normal_balance'=>'debit'],
            ['code'=>'1200','name'=>'موجودی کالا','category'=>'asset','normal_balance'=>'debit'],
            ['code'=>'1300','name'=>'مالیات بر ارزش افزوده خرید','category'=>'asset','normal_balance'=>'debit'],
            ['code'=>'2100','name'=>'حساب‌های پرداختنی','category'=>'liability','normal_balance'=>'credit'],
            ['code'=>'2200','name'=>'مالیات بر ارزش افزوده فروش','category'=>'liability','normal_balance'=>'credit'],
            ['code'=>'4100','name'=>'درآمد فروش کالا و خدمات','category'=>'revenue','normal_balance'=>'credit'],
            ['code'=>'4200','name'=>'تخفیفات فروش','category'=>'revenue','normal_balance'=>'debit'],
            ['code'=>'5100','name'=>'هزینه خدمات خریداری‌شده','category'=>'expense','normal_balance'=>'debit'],
            ['code'=>'5200','name'=>'بهای تمام‌شده کالای فروش‌رفته','category'=>'expense','normal_balance'=>'debit'],
            ['code'=>'3900','name'=>'تعدیلات موجودی','category'=>'revenue','normal_balance'=>'credit'],
        ];
        foreach ($accounts as $account) {
            DB::table('business_accounts')->insert([
                'business_id'=>$business->id,
                ...$account,
                'is_system'=>true,
                'is_active'=>true,
                'allow_posting'=>true,
                'created_at'=>now(),
                'updated_at'=>now(),
            ]);
        }
        DB::table('business_sequences')->insert([
            'business_id'=>$business->id,
            'sequence_key'=>'journal',
            'next_value'=>1,
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);
    }

    public function test_sales_invoice_number_and_totals_are_generated_by_server(): void
    {
        $owner = Customer::create(['mobile' => '09121112001', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'فروشگاه آزمایشی','status'=>'active']);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        DB::table('business_sequences')->insert([
            ['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()],
            ['business_id'=>$business->id,'sequence_key'=>'purchase_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()],
        ]);
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری تست','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای تست','type'=>'goods','unit'=>'عدد','sale_price'=>100000,'purchase_price'=>70000]);
        $token = $owner->createToken('invoice-test')->plainTextToken;

        $payload = [
            'party_id'=>$party->id,
            'invoice_date'=>now()->toDateString(),
            'lines'=>[[
                'item_id'=>$item->id,'quantity'=>2,'unit_price'=>100000,
                'discount_amount'=>10000,'tax_rate'=>10,
            ]],
        ];

        $this->withToken($token)->withHeader('X-Business-Id',(string)$business->id)
            ->postJson('/api/v1/accounting/sales-invoices',$payload)
            ->assertCreated()
            ->assertJsonPath('data.number',1)
            ->assertJsonPath('data.subtotal','200000.00')
            ->assertJsonPath('data.discount_total','10000.00')
            ->assertJsonPath('data.tax_total','19000.00')
            ->assertJsonPath('data.grand_total','209000.00');

        $this->withToken($token)->withHeader('X-Business-Id',(string)$business->id)
            ->postJson('/api/v1/accounting/sales-invoices',$payload)
            ->assertCreated()->assertJsonPath('data.number',2);
    }

    public function test_invoice_rejects_discount_larger_than_line_amount_without_consuming_number(): void
    {
        $owner = Customer::create(['mobile' => '09121112002', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'کسب‌وکار تست','status'=>'active']);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالا','type'=>'goods']);
        $token = $owner->createToken('invoice-test')->plainTextToken;
        $payload = ['party_id'=>$party->id,'invoice_date'=>now()->toDateString(),'lines'=>[['item_id'=>$item->id,'quantity'=>1,'unit_price'=>100,'discount_amount'=>150]]];

        $this->withToken($token)->withHeader('X-Business-Id',(string)$business->id)
            ->postJson('/api/v1/accounting/sales-invoices',$payload)
            ->assertStatus(422)->assertJsonPath('error.code','INVALID_INVOICE_LINE');

        $this->assertDatabaseHas('business_sequences',['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1]);
        $this->assertDatabaseCount('sales_invoices',0);
    }
    public function test_draft_invoice_can_be_edited_without_changing_its_number(): void
    {
        $owner = Customer::create(['mobile' => '09121112003', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'فروشگاه ویرایش','status'=>'active']);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری تست','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای تست','type'=>'goods','unit'=>'عدد']);
        $token = $owner->createToken('invoice-edit-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$party->id,
            'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>1,'unit_price'=>1000]],
        ])->assertCreated();
        $invoiceId = $created->json('data.id');
        $number = $created->json('data.number');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/sales-invoices/'.$invoiceId, [
            'party_id'=>$party->id,
            'invoice_date'=>now()->toDateString(),
            'description'=>'اصلاح پیش‌نویس',
            'lines'=>[['item_id'=>$item->id,'quantity'=>3,'unit_price'=>2000,'discount_amount'=>500]],
        ])->assertOk()
            ->assertJsonPath('data.number',$number)
            ->assertJsonPath('data.subtotal','6000.00')
            ->assertJsonPath('data.discount_total','500.00')
            ->assertJsonPath('data.grand_total','5500.00')
            ->assertJsonPath('data.description','اصلاح پیش‌نویس');

        $this->assertDatabaseCount('sales_invoice_lines',1);
        $this->assertDatabaseHas('sales_invoices',['id'=>$invoiceId,'number'=>$number,'grand_total'=>'5500.00']);
    }

    public function test_non_draft_invoice_cannot_be_edited(): void
    {
        $owner = Customer::create(['mobile' => '09121112004', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'فروشگاه قفل','status'=>'active']);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری تست','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای تست','type'=>'goods']);
        $token = $owner->createToken('invoice-lock-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>1,'unit_price'=>1000]],
        ])->assertCreated();
        DB::table('sales_invoices')->where('id',$created->json('data.id'))->update(['status'=>'issued']);

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/sales-invoices/'.$created->json('data.id'), [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>2,'unit_price'=>1000]],
        ])->assertStatus(409)->assertJsonPath('error.code','INVOICE_LOCKED');
    }


    public function test_posting_sales_invoice_reduces_stock_once_and_creates_linked_issue_document(): void
    {
        $owner = Customer::create(['mobile' => '09121112005', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'فروشگاه فروش نهایی','status'=>'active']);
        $this->seedDefaultAccounts($business);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        foreach (['sales_invoice', 'warehouse_issue'] as $key) {
            DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>$key,'next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        }
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای فروش','type'=>'goods','unit'=>'عدد']);
        $warehouse = BusinessWarehouse::create(['business_id'=>$business->id,'code'=>1,'name'=>'انبار اصلی','is_default'=>true,'is_active'=>true]);
        DB::table('inventory_balances')->insert(['business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,'quantity'=>'10.000','average_unit_cost'=>'400.00','created_at'=>now(),'updated_at'=>now()]);
        $token = $owner->createToken('invoice-sales-post-test')->plainTextToken;
        $headers = ['X-Business-Id'=>(string)$business->id];
        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[
                ['item_id'=>$item->id,'quantity'=>3,'unit_price'=>1200,'discount_amount'=>200,'tax_rate'=>10],
                ['item_id'=>$item->id,'quantity'=>2,'unit_price'=>1200,'tax_rate'=>10],
            ],
        ])->assertCreated();
        $invoiceId = $created->json('data.id');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$invoiceId.'/post')
            ->assertOk()->assertJsonPath('data.invoice.status','posted')
            ->assertJsonPath('data.inventory_document.type','issue')
            ->assertJsonPath('data.inventory_document.source_type','sales_invoice')
            ->assertJsonPath('data.inventory_document.lines.0.unit_cost','400.00')
            ->assertJsonPath('data.inventory_document.lines.1.unit_cost','400.00')
            ->assertJsonPath('data.journal_entry.source_type','sales_invoice');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,'quantity'=>'5.000','average_unit_cost'=>'400.00',
        ]);
        $this->assertDatabaseHas('inventory_documents', [
            'business_id'=>$business->id,'source_type'=>'sales_invoice','source_id'=>$invoiceId,'status'=>'posted',
        ]);
        $journal = DB::table('journal_entries')->where('business_id', $business->id)
            ->where('source_type', 'sales_invoice')->where('source_id', $invoiceId)->first();
        $this->assertNotNull($journal);
        $this->assertEquals(8580, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $journal->id)->sum('debit'));
        $this->assertEquals(8580, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $journal->id)->sum('credit'));
        $receivableAccountId = DB::table('business_accounts')->where('business_id',$business->id)->where('code','1100')->value('id');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/general-ledger?account_id='.$receivableAccountId)
            ->assertOk()->assertJsonPath('account.code','1100')->assertJsonPath('closing_balance','8580.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/party-balances?type=receivable')
            ->assertOk()->assertJsonPath('summary.outstanding_balance','8580.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/account-reconciliation')
            ->assertOk()->assertJsonPath('data.receivables.subledger_balance','8580.00')
            ->assertJsonPath('data.receivables.general_ledger_balance','8580.00')
            ->assertJsonPath('data.receivables.difference','0.00')
            ->assertJsonPath('data.receivables.is_reconciled',true)
            ->assertJsonPath('data.is_reconciled',true);


        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$invoiceId.'/post')
            ->assertStatus(409)->assertJsonPath('error.code','INVOICE_LOCKED');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,'quantity'=>'5.000','average_unit_cost'=>'400.00',
        ]);
        $this->assertDatabaseCount('inventory_documents',1);
    }

    public function test_posting_purchase_invoice_increases_stock_and_service_lines_do_not_affect_inventory(): void
    {
        $owner = Customer::create(['mobile' => '09121112006', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'فروشگاه خرید نهایی','status'=>'active']);
        $this->seedDefaultAccounts($business);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        foreach (['purchase_invoice', 'warehouse_receipt'] as $key) {
            DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>$key,'next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        }
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'تأمین‌کننده','type'=>'supplier']);
        $goods = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای خرید','type'=>'goods','unit'=>'عدد']);
        $service = BusinessItem::create(['business_id'=>$business->id,'code'=>2,'name'=>'خدمت نصب','type'=>'service','unit'=>'خدمت']);
        $warehouse = BusinessWarehouse::create(['business_id'=>$business->id,'code'=>1,'name'=>'انبار اصلی','is_default'=>true,'is_active'=>true]);
        $token = $owner->createToken('invoice-purchase-post-test')->plainTextToken;
        $headers = ['X-Business-Id'=>(string)$business->id];

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[
                ['item_id'=>$goods->id,'quantity'=>4,'unit_price'=>800,'discount_amount'=>400],
                ['item_id'=>$goods->id,'quantity'=>2,'unit_price'=>1000],
                ['item_id'=>$service->id,'quantity'=>1,'unit_price'=>5000],
            ],
        ])->assertCreated();
        $invoiceId = $created->json('data.id');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$invoiceId.'/post')
            ->assertOk()->assertJsonPath('data.invoice.status','posted')
            ->assertJsonPath('data.inventory_document.type','receipt')
            ->assertJsonPath('data.inventory_document.lines.0.unit_cost','700.00')
            ->assertJsonPath('data.inventory_document.lines.1.unit_cost','1000.00')
            ->assertJsonPath('data.journal_entry.source_type','purchase_invoice');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$goods->id,'quantity'=>6,
            'average_unit_cost'=>'800.00',
        ]);
        $this->assertDatabaseMissing('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$service->id,
        ]);
        $this->assertDatabaseHas('inventory_documents', [
            'business_id'=>$business->id,'source_type'=>'purchase_invoice','source_id'=>$invoiceId,'status'=>'posted',
        ]);
        $journal = DB::table('journal_entries')->where('business_id', $business->id)
            ->where('source_type', 'purchase_invoice')->where('source_id', $invoiceId)->first();
        $this->assertNotNull($journal);
        $this->assertEquals(9800, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $journal->id)->sum('debit'));
        $this->assertEquals(9800, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $journal->id)->sum('credit'));
        $payableAccountId = DB::table('business_accounts')->where('business_id',$business->id)->where('code','2100')->value('id');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/general-ledger?account_id='.$payableAccountId)
            ->assertOk()->assertJsonPath('account.code','2100')->assertJsonPath('closing_balance','-9800.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/party-balances?type=payable')
            ->assertOk()->assertJsonPath('summary.outstanding_balance','9800.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/account-reconciliation')
            ->assertOk()->assertJsonPath('data.payables.subledger_balance','9800.00')
            ->assertJsonPath('data.payables.general_ledger_balance','9800.00')
            ->assertJsonPath('data.payables.difference','0.00')
            ->assertJsonPath('data.payables.is_reconciled',true)
            ->assertJsonPath('data.is_reconciled',true);

    }


 
    public function test_moving_weighted_average_cost_posts_cogs_and_reduces_inventory_value(): void
    {
        $owner = Customer::create(['mobile' => '09121112007', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'آزمون میانگین موزون','status'=>'active']);
        $this->seedDefaultAccounts($business);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        foreach (['purchase_invoice', 'sales_invoice', 'warehouse_receipt', 'warehouse_issue'] as $key) {
            DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>$key,'next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        }
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'تأمین‌کننده و مشتری','type'=>'both']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای میانگین','type'=>'goods','unit'=>'عدد']);
        $warehouse = BusinessWarehouse::create(['business_id'=>$business->id,'code'=>1,'name'=>'انبار اصلی','is_default'=>true,'is_active'=>true]);
        $token = $owner->createToken('weighted-average-test')->plainTextToken;
        $headers = ['X-Business-Id'=>(string)$business->id];

        foreach ([100, 200] as $unitPrice) {
            $purchase = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
                'party_id'=>$party->id,
                'invoice_date'=>now()->toDateString(),
                'lines'=>[['item_id'=>$item->id,'quantity'=>10,'unit_price'=>$unitPrice]],
            ])->assertCreated();
            $this->withToken($token)->withHeaders($headers)
                ->postJson('/api/v1/accounting/purchase-invoices/'.$purchase->json('data.id').'/post')
                ->assertOk();
        }

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,
            'quantity'=>'20.000','average_unit_cost'=>'150.00',
        ]);

        $sale = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$party->id,
            'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>4,'unit_price'=>300]],
        ])->assertCreated();
        $posted = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$sale->json('data.id').'/post')
            ->assertOk()
            ->assertJsonPath('data.inventory_document.lines.0.unit_cost','150.00');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,
            'quantity'=>'16.000','average_unit_cost'=>'150.00',
        ]);
        $journalId = $posted->json('data.journal_entry.id');
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id'=>$journalId,
            'business_account_id'=>DB::table('business_accounts')->where('business_id',$business->id)->where('code','5200')->value('id'),
            'debit'=>'600.00',
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id'=>$journalId,
            'business_account_id'=>DB::table('business_accounts')->where('business_id',$business->id)->where('code','1200')->value('id'),
            'credit'=>'600.00',
        ]);
    }

    public function test_draft_invoice_update_rejects_group_party_and_keeps_original_party(): void
    {
        $owner = Customer::create(['mobile' => '09121112008', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'آزمون گروه تفصیلی فاکتور','status'=>'active']);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $group = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'گروه مشتریان','type'=>'customer']);
        $leaf = BusinessParty::create(['business_id'=>$business->id,'code'=>2,'name'=>'مشتری نهایی','type'=>'customer','parent_id'=>$group->id]);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای تست','type'=>'goods','unit'=>'عدد']);
        $token = $owner->createToken('invoice-party-group-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$leaf->id,
            'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>1,'unit_price'=>1000]],
        ])->assertCreated();
        $invoiceId = $created->json('data.id');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/sales-invoices/'.$invoiceId, [
            'party_id'=>$group->id,
            'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>2,'unit_price'=>1000]],
        ])->assertStatus(422)->assertJsonPath('error.code','PARTY_GROUP_NOT_POSTABLE');

        $this->assertDatabaseHas('sales_invoices', ['id'=>$invoiceId,'party_id'=>$leaf->id,'grand_total'=>'1000.00']);
        $this->assertDatabaseCount('sales_invoice_lines',1);
    }


    public function test_sales_invoice_reversal_restores_stock_and_posts_exact_mirror_journal_once(): void
    {
        $owner = Customer::create(['mobile' => '09121112009', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'آزمون برگشت فروش','status'=>'active']);
        $this->seedDefaultAccounts($business);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        foreach (['sales_invoice','warehouse_issue','warehouse_receipt'] as $key) {
            DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>$key,'next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        }
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری برگشت فروش','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای برگشتی','type'=>'goods','unit'=>'عدد']);
        $warehouse = BusinessWarehouse::create(['business_id'=>$business->id,'code'=>1,'name'=>'انبار اصلی','is_default'=>true,'is_active'=>true]);
        DB::table('inventory_balances')->insert(['business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,'quantity'=>'10.000','average_unit_cost'=>'400.00','created_at'=>now(),'updated_at'=>now()]);
        $token = $owner->createToken('sales-invoice-reversal-test')->plainTextToken;
        $headers = ['X-Business-Id'=>(string)$business->id];

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>2,'unit_price'=>1000,'tax_rate'=>10]],
        ])->assertCreated();
        $invoiceId = $created->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$invoiceId.'/post')->assertOk();

        $reversed = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$invoiceId.'/reverse')
            ->assertOk()
            ->assertJsonPath('data.invoice.status','reversed')
            ->assertJsonPath('data.inventory_document.type','receipt')
            ->assertJsonPath('data.inventory_document.lines.0.unit_cost','400.00')
            ->assertJsonPath('data.journal_entry.source_type','sales_invoice_reversal');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,
            'quantity'=>'10.000','average_unit_cost'=>'400.00',
        ]);
        $reversalId = $reversed->json('data.journal_entry.id');
        $this->assertEquals(
            (float) DB::table('journal_entry_lines')->where('journal_entry_id',$reversalId)->sum('debit'),
            (float) DB::table('journal_entry_lines')->where('journal_entry_id',$reversalId)->sum('credit')
        );
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$invoiceId.'/reverse')
            ->assertStatus(409)->assertJsonPath('error.code','INVOICE_NOT_REVERSIBLE');
        $this->assertDatabaseCount('inventory_documents',2);
        $this->assertDatabaseCount('journal_entries',2);
        $receivableId = DB::table('business_accounts')->where('business_id',$business->id)->where('code','1100')->value('id');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/general-ledger?account_id='.$receivableId)
            ->assertOk()->assertJsonPath('closing_balance','0.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/party-balances?type=receivable')
            ->assertOk()->assertJsonPath('summary.outstanding_balance','0.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/account-reconciliation')
            ->assertOk()->assertJsonPath('data.receivables.is_reconciled',true)
            ->assertJsonPath('data.is_reconciled',true);

    }

    public function test_purchase_invoice_reversal_uses_current_weighted_cost_and_books_variance(): void
    {
        $owner = Customer::create(['mobile' => '09121112010', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'آزمون برگشت خرید','status'=>'active']);
        $this->seedDefaultAccounts($business);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        foreach (['purchase_invoice','warehouse_receipt','warehouse_issue'] as $key) {
            DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>$key,'next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        }
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'تأمین‌کننده برگشت خرید','type'=>'supplier']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای خریداری‌شده','type'=>'goods','unit'=>'عدد']);
        BusinessWarehouse::create(['business_id'=>$business->id,'code'=>1,'name'=>'انبار اصلی','is_default'=>true,'is_active'=>true]);
        $token = $owner->createToken('purchase-invoice-reversal-test')->plainTextToken;
        $headers = ['X-Business-Id'=>(string)$business->id];

        $first = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>4,'unit_price'=>100]],
        ])->assertCreated();
        $firstId = $first->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$firstId.'/post')->assertOk();

        $second = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>4,'unit_price'=>200]],
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$second->json('data.id').'/post')->assertOk();

        $reversed = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$firstId.'/reverse')
            ->assertOk()
            ->assertJsonPath('data.invoice.status','reversed')
            ->assertJsonPath('data.inventory_document.type','issue')
            ->assertJsonPath('data.inventory_document.lines.0.unit_cost','150.00')
            ->assertJsonPath('data.journal_entry.source_type','purchase_invoice_reversal');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'item_id'=>$item->id,'quantity'=>'4.000','average_unit_cost'=>'150.00',
        ]);
        $reversalId = $reversed->json('data.journal_entry.id');
        $adjustmentId = DB::table('business_accounts')->where('business_id',$business->id)->where('code','3900')->value('id');
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id'=>$reversalId,'business_account_id'=>$adjustmentId,'debit'=>'200.00','credit'=>'0.00',
        ]);
<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessItem;
use App\Models\BusinessMembership;
use App\Models\BusinessParty;
use App\Models\BusinessWarehouse;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingInvoiceTest extends TestCase
{

    use RefreshDatabase;

    private function seedDefaultAccounts(Business $business): void
    {
        $accounts = [
            ['code'=>'1100','name'=>'حساب‌های دریافتنی','category'=>'asset','normal_balance'=>'debit'],
            ['code'=>'1200','name'=>'موجودی کالا','category'=>'asset','normal_balance'=>'debit'],
            ['code'=>'1300','name'=>'مالیات بر ارزش افزوده خرید','category'=>'asset','normal_balance'=>'debit'],
            ['code'=>'2100','name'=>'حساب‌های پرداختنی','category'=>'liability','normal_balance'=>'credit'],
            ['code'=>'2200','name'=>'مالیات بر ارزش افزوده فروش','category'=>'liability','normal_balance'=>'credit'],
            ['code'=>'4100','name'=>'درآمد فروش کالا و خدمات','category'=>'revenue','normal_balance'=>'credit'],
            ['code'=>'4200','name'=>'تخفیفات فروش','category'=>'revenue','normal_balance'=>'debit'],
            ['code'=>'5100','name'=>'هزینه خدمات خریداری‌شده','category'=>'expense','normal_balance'=>'debit'],
            ['code'=>'5200','name'=>'بهای تمام‌شده کالای فروش‌رفته','category'=>'expense','normal_balance'=>'debit'],
            ['code'=>'3900','name'=>'تعدیلات موجودی','category'=>'revenue','normal_balance'=>'credit'],
        ];
        foreach ($accounts as $account) {
            DB::table('business_accounts')->insert([
                'business_id'=>$business->id,
                ...$account,
                'is_system'=>true,
                'is_active'=>true,
                'allow_posting'=>true,
                'created_at'=>now(),
                'updated_at'=>now(),
            ]);
        }
        DB::table('business_sequences')->insert([
            'business_id'=>$business->id,
            'sequence_key'=>'journal',
            'next_value'=>1,
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);
    }

    public function test_sales_invoice_number_and_totals_are_generated_by_server(): void
    {
        $owner = Customer::create(['mobile' => '09121112001', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'فروشگاه آزمایشی','status'=>'active']);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        DB::table('business_sequences')->insert([
            ['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()],
            ['business_id'=>$business->id,'sequence_key'=>'purchase_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()],
        ]);
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری تست','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای تست','type'=>'goods','unit'=>'عدد','sale_price'=>100000,'purchase_price'=>70000]);
        $token = $owner->createToken('invoice-test')->plainTextToken;

        $payload = [
            'party_id'=>$party->id,
            'invoice_date'=>now()->toDateString(),
            'lines'=>[[
                'item_id'=>$item->id,'quantity'=>2,'unit_price'=>100000,
                'discount_amount'=>10000,'tax_rate'=>10,
            ]],
        ];

        $this->withToken($token)->withHeader('X-Business-Id',(string)$business->id)
            ->postJson('/api/v1/accounting/sales-invoices',$payload)
            ->assertCreated()
            ->assertJsonPath('data.number',1)
            ->assertJsonPath('data.subtotal','200000.00')
            ->assertJsonPath('data.discount_total','10000.00')
            ->assertJsonPath('data.tax_total','19000.00')
            ->assertJsonPath('data.grand_total','209000.00');

        $this->withToken($token)->withHeader('X-Business-Id',(string)$business->id)
            ->postJson('/api/v1/accounting/sales-invoices',$payload)
            ->assertCreated()->assertJsonPath('data.number',2);
    }

    public function test_invoice_rejects_discount_larger_than_line_amount_without_consuming_number(): void
    {
        $owner = Customer::create(['mobile' => '09121112002', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'کسب‌وکار تست','status'=>'active']);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالا','type'=>'goods']);
        $token = $owner->createToken('invoice-test')->plainTextToken;
        $payload = ['party_id'=>$party->id,'invoice_date'=>now()->toDateString(),'lines'=>[['item_id'=>$item->id,'quantity'=>1,'unit_price'=>100,'discount_amount'=>150]]];

        $this->withToken($token)->withHeader('X-Business-Id',(string)$business->id)
            ->postJson('/api/v1/accounting/sales-invoices',$payload)
            ->assertStatus(422)->assertJsonPath('error.code','INVALID_INVOICE_LINE');

        $this->assertDatabaseHas('business_sequences',['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1]);
        $this->assertDatabaseCount('sales_invoices',0);
    }
    public function test_draft_invoice_can_be_edited_without_changing_its_number(): void
    {
        $owner = Customer::create(['mobile' => '09121112003', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'فروشگاه ویرایش','status'=>'active']);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری تست','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای تست','type'=>'goods','unit'=>'عدد']);
        $token = $owner->createToken('invoice-edit-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$party->id,
            'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>1,'unit_price'=>1000]],
        ])->assertCreated();
        $invoiceId = $created->json('data.id');
        $number = $created->json('data.number');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/sales-invoices/'.$invoiceId, [
            'party_id'=>$party->id,
            'invoice_date'=>now()->toDateString(),
            'description'=>'اصلاح پیش‌نویس',
            'lines'=>[['item_id'=>$item->id,'quantity'=>3,'unit_price'=>2000,'discount_amount'=>500]],
        ])->assertOk()
            ->assertJsonPath('data.number',$number)
            ->assertJsonPath('data.subtotal','6000.00')
            ->assertJsonPath('data.discount_total','500.00')
            ->assertJsonPath('data.grand_total','5500.00')
            ->assertJsonPath('data.description','اصلاح پیش‌نویس');

        $this->assertDatabaseCount('sales_invoice_lines',1);
        $this->assertDatabaseHas('sales_invoices',['id'=>$invoiceId,'number'=>$number,'grand_total'=>'5500.00']);
    }

    public function test_non_draft_invoice_cannot_be_edited(): void
    {
        $owner = Customer::create(['mobile' => '09121112004', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'فروشگاه قفل','status'=>'active']);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری تست','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای تست','type'=>'goods']);
        $token = $owner->createToken('invoice-lock-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>1,'unit_price'=>1000]],
        ])->assertCreated();
        DB::table('sales_invoices')->where('id',$created->json('data.id'))->update(['status'=>'issued']);

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/sales-invoices/'.$created->json('data.id'), [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>2,'unit_price'=>1000]],
        ])->assertStatus(409)->assertJsonPath('error.code','INVOICE_LOCKED');
    }


    public function test_posting_sales_invoice_reduces_stock_once_and_creates_linked_issue_document(): void
    {
        $owner = Customer::create(['mobile' => '09121112005', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'فروشگاه فروش نهایی','status'=>'active']);
        $this->seedDefaultAccounts($business);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        foreach (['sales_invoice', 'warehouse_issue'] as $key) {
            DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>$key,'next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        }
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای فروش','type'=>'goods','unit'=>'عدد']);
        $warehouse = BusinessWarehouse::create(['business_id'=>$business->id,'code'=>1,'name'=>'انبار اصلی','is_default'=>true,'is_active'=>true]);
        DB::table('inventory_balances')->insert(['business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,'quantity'=>'10.000','average_unit_cost'=>'400.00','created_at'=>now(),'updated_at'=>now()]);
        $token = $owner->createToken('invoice-sales-post-test')->plainTextToken;
        $headers = ['X-Business-Id'=>(string)$business->id];
        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[
                ['item_id'=>$item->id,'quantity'=>3,'unit_price'=>1200,'discount_amount'=>200,'tax_rate'=>10],
                ['item_id'=>$item->id,'quantity'=>2,'unit_price'=>1200,'tax_rate'=>10],
            ],
        ])->assertCreated();
        $invoiceId = $created->json('data.id');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$invoiceId.'/post')
            ->assertOk()->assertJsonPath('data.invoice.status','posted')
            ->assertJsonPath('data.inventory_document.type','issue')
            ->assertJsonPath('data.inventory_document.source_type','sales_invoice')
            ->assertJsonPath('data.inventory_document.lines.0.unit_cost','400.00')
            ->assertJsonPath('data.inventory_document.lines.1.unit_cost','400.00')
            ->assertJsonPath('data.journal_entry.source_type','sales_invoice');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,'quantity'=>'5.000','average_unit_cost'=>'400.00',
        ]);
        $this->assertDatabaseHas('inventory_documents', [
            'business_id'=>$business->id,'source_type'=>'sales_invoice','source_id'=>$invoiceId,'status'=>'posted',
        ]);
        $journal = DB::table('journal_entries')->where('business_id', $business->id)
            ->where('source_type', 'sales_invoice')->where('source_id', $invoiceId)->first();
        $this->assertNotNull($journal);
        $this->assertEquals(8580, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $journal->id)->sum('debit'));
        $this->assertEquals(8580, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $journal->id)->sum('credit'));
        $receivableAccountId = DB::table('business_accounts')->where('business_id',$business->id)->where('code','1100')->value('id');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/general-ledger?account_id='.$receivableAccountId)
            ->assertOk()->assertJsonPath('account.code','1100')->assertJsonPath('closing_balance','8580.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/party-balances?type=receivable')
            ->assertOk()->assertJsonPath('summary.outstanding_balance','8580.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/account-reconciliation')
            ->assertOk()->assertJsonPath('data.receivables.subledger_balance','8580.00')
            ->assertJsonPath('data.receivables.general_ledger_balance','8580.00')
            ->assertJsonPath('data.receivables.difference','0.00')
            ->assertJsonPath('data.receivables.is_reconciled',true)
            ->assertJsonPath('data.is_reconciled',true);


        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$invoiceId.'/post')
            ->assertStatus(409)->assertJsonPath('error.code','INVOICE_LOCKED');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,'quantity'=>'5.000','average_unit_cost'=>'400.00',
        ]);
        $this->assertDatabaseCount('inventory_documents',1);
    }

    public function test_posting_purchase_invoice_increases_stock_and_service_lines_do_not_affect_inventory(): void
    {
        $owner = Customer::create(['mobile' => '09121112006', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'فروشگاه خرید نهایی','status'=>'active']);
        $this->seedDefaultAccounts($business);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        foreach (['purchase_invoice', 'warehouse_receipt'] as $key) {
            DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>$key,'next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        }
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'تأمین‌کننده','type'=>'supplier']);
        $goods = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای خرید','type'=>'goods','unit'=>'عدد']);
        $service = BusinessItem::create(['business_id'=>$business->id,'code'=>2,'name'=>'خدمت نصب','type'=>'service','unit'=>'خدمت']);
        $warehouse = BusinessWarehouse::create(['business_id'=>$business->id,'code'=>1,'name'=>'انبار اصلی','is_default'=>true,'is_active'=>true]);
        $token = $owner->createToken('invoice-purchase-post-test')->plainTextToken;
        $headers = ['X-Business-Id'=>(string)$business->id];

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[
                ['item_id'=>$goods->id,'quantity'=>4,'unit_price'=>800,'discount_amount'=>400],
                ['item_id'=>$goods->id,'quantity'=>2,'unit_price'=>1000],
                ['item_id'=>$service->id,'quantity'=>1,'unit_price'=>5000],
            ],
        ])->assertCreated();
        $invoiceId = $created->json('data.id');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$invoiceId.'/post')
            ->assertOk()->assertJsonPath('data.invoice.status','posted')
            ->assertJsonPath('data.inventory_document.type','receipt')
            ->assertJsonPath('data.inventory_document.lines.0.unit_cost','700.00')
            ->assertJsonPath('data.inventory_document.lines.1.unit_cost','1000.00')
            ->assertJsonPath('data.journal_entry.source_type','purchase_invoice');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$goods->id,'quantity'=>6,
            'average_unit_cost'=>'800.00',
        ]);
        $this->assertDatabaseMissing('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$service->id,
        ]);
        $this->assertDatabaseHas('inventory_documents', [
            'business_id'=>$business->id,'source_type'=>'purchase_invoice','source_id'=>$invoiceId,'status'=>'posted',
        ]);
        $journal = DB::table('journal_entries')->where('business_id', $business->id)
            ->where('source_type', 'purchase_invoice')->where('source_id', $invoiceId)->first();
        $this->assertNotNull($journal);
        $this->assertEquals(9800, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $journal->id)->sum('debit'));
        $this->assertEquals(9800, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $journal->id)->sum('credit'));
        $payableAccountId = DB::table('business_accounts')->where('business_id',$business->id)->where('code','2100')->value('id');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/general-ledger?account_id='.$payableAccountId)
            ->assertOk()->assertJsonPath('account.code','2100')->assertJsonPath('closing_balance','-9800.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/party-balances?type=payable')
            ->assertOk()->assertJsonPath('summary.outstanding_balance','9800.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/account-reconciliation')
            ->assertOk()->assertJsonPath('data.payables.subledger_balance','9800.00')
            ->assertJsonPath('data.payables.general_ledger_balance','9800.00')
            ->assertJsonPath('data.payables.difference','0.00')
            ->assertJsonPath('data.payables.is_reconciled',true)
            ->assertJsonPath('data.is_reconciled',true);

    }


 
    public function test_moving_weighted_average_cost_posts_cogs_and_reduces_inventory_value(): void
    {
        $owner = Customer::create(['mobile' => '09121112007', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'آزمون میانگین موزون','status'=>'active']);
        $this->seedDefaultAccounts($business);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        foreach (['purchase_invoice', 'sales_invoice', 'warehouse_receipt', 'warehouse_issue'] as $key) {
            DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>$key,'next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        }
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'تأمین‌کننده و مشتری','type'=>'both']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای میانگین','type'=>'goods','unit'=>'عدد']);
        $warehouse = BusinessWarehouse::create(['business_id'=>$business->id,'code'=>1,'name'=>'انبار اصلی','is_default'=>true,'is_active'=>true]);
        $token = $owner->createToken('weighted-average-test')->plainTextToken;
        $headers = ['X-Business-Id'=>(string)$business->id];

        foreach ([100, 200] as $unitPrice) {
            $purchase = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
                'party_id'=>$party->id,
                'invoice_date'=>now()->toDateString(),
                'lines'=>[['item_id'=>$item->id,'quantity'=>10,'unit_price'=>$unitPrice]],
            ])->assertCreated();
            $this->withToken($token)->withHeaders($headers)
                ->postJson('/api/v1/accounting/purchase-invoices/'.$purchase->json('data.id').'/post')
                ->assertOk();
        }

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,
            'quantity'=>'20.000','average_unit_cost'=>'150.00',
        ]);

        $sale = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$party->id,
            'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>4,'unit_price'=>300]],
        ])->assertCreated();
        $posted = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$sale->json('data.id').'/post')
            ->assertOk()
            ->assertJsonPath('data.inventory_document.lines.0.unit_cost','150.00');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,
            'quantity'=>'16.000','average_unit_cost'=>'150.00',
        ]);
        $journalId = $posted->json('data.journal_entry.id');
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id'=>$journalId,
            'business_account_id'=>DB::table('business_accounts')->where('business_id',$business->id)->where('code','5200')->value('id'),
            'debit'=>'600.00',
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id'=>$journalId,
            'business_account_id'=>DB::table('business_accounts')->where('business_id',$business->id)->where('code','1200')->value('id'),
            'credit'=>'600.00',
        ]);
    }

    public function test_draft_invoice_update_rejects_group_party_and_keeps_original_party(): void
    {
        $owner = Customer::create(['mobile' => '09121112008', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'آزمون گروه تفصیلی فاکتور','status'=>'active']);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>'sales_invoice','next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $group = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'گروه مشتریان','type'=>'customer']);
        $leaf = BusinessParty::create(['business_id'=>$business->id,'code'=>2,'name'=>'مشتری نهایی','type'=>'customer','parent_id'=>$group->id]);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای تست','type'=>'goods','unit'=>'عدد']);
        $token = $owner->createToken('invoice-party-group-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$leaf->id,
            'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>1,'unit_price'=>1000]],
        ])->assertCreated();
        $invoiceId = $created->json('data.id');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/sales-invoices/'.$invoiceId, [
            'party_id'=>$group->id,
            'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>2,'unit_price'=>1000]],
        ])->assertStatus(422)->assertJsonPath('error.code','PARTY_GROUP_NOT_POSTABLE');

        $this->assertDatabaseHas('sales_invoices', ['id'=>$invoiceId,'party_id'=>$leaf->id,'grand_total'=>'1000.00']);
        $this->assertDatabaseCount('sales_invoice_lines',1);
    }


    public function test_sales_invoice_reversal_restores_stock_and_posts_exact_mirror_journal_once(): void
    {
        $owner = Customer::create(['mobile' => '09121112009', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'آزمون برگشت فروش','status'=>'active']);
        $this->seedDefaultAccounts($business);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        foreach (['sales_invoice','warehouse_issue','warehouse_receipt'] as $key) {
            DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>$key,'next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        }
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'مشتری برگشت فروش','type'=>'customer']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای برگشتی','type'=>'goods','unit'=>'عدد']);
        $warehouse = BusinessWarehouse::create(['business_id'=>$business->id,'code'=>1,'name'=>'انبار اصلی','is_default'=>true,'is_active'=>true]);
        DB::table('inventory_balances')->insert(['business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,'quantity'=>'10.000','average_unit_cost'=>'400.00','created_at'=>now(),'updated_at'=>now()]);
        $token = $owner->createToken('sales-invoice-reversal-test')->plainTextToken;
        $headers = ['X-Business-Id'=>(string)$business->id];

        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>2,'unit_price'=>1000,'tax_rate'=>10]],
        ])->assertCreated();
        $invoiceId = $created->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$invoiceId.'/post')->assertOk();

        $reversed = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$invoiceId.'/reverse')
            ->assertOk()
            ->assertJsonPath('data.invoice.status','reversed')
            ->assertJsonPath('data.inventory_document.type','receipt')
            ->assertJsonPath('data.inventory_document.lines.0.unit_cost','400.00')
            ->assertJsonPath('data.journal_entry.source_type','sales_invoice_reversal');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'warehouse_id'=>$warehouse->id,'item_id'=>$item->id,
            'quantity'=>'10.000','average_unit_cost'=>'400.00',
        ]);
        $reversalId = $reversed->json('data.journal_entry.id');
        $this->assertEquals(
            (float) DB::table('journal_entry_lines')->where('journal_entry_id',$reversalId)->sum('debit'),
            (float) DB::table('journal_entry_lines')->where('journal_entry_id',$reversalId)->sum('credit')
        );
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$invoiceId.'/reverse')
            ->assertStatus(409)->assertJsonPath('error.code','INVOICE_NOT_REVERSIBLE');
        $this->assertDatabaseCount('inventory_documents',2);
        $this->assertDatabaseCount('journal_entries',2);
        $receivableId = DB::table('business_accounts')->where('business_id',$business->id)->where('code','1100')->value('id');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/general-ledger?account_id='.$receivableId)
            ->assertOk()->assertJsonPath('closing_balance','0.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/party-balances?type=receivable')
            ->assertOk()->assertJsonPath('summary.outstanding_balance','0.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/account-reconciliation')
            ->assertOk()->assertJsonPath('data.receivables.is_reconciled',true)
            ->assertJsonPath('data.is_reconciled',true);

    }

    public function test_purchase_invoice_reversal_uses_current_weighted_cost_and_books_variance(): void
    {
        $owner = Customer::create(['mobile' => '09121112010', 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'آزمون برگشت خرید','status'=>'active']);
        $this->seedDefaultAccounts($business);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);
        foreach (['purchase_invoice','warehouse_receipt','warehouse_issue'] as $key) {
            DB::table('business_sequences')->insert(['business_id'=>$business->id,'sequence_key'=>$key,'next_value'=>1,'created_at'=>now(),'updated_at'=>now()]);
        }
        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'تأمین‌کننده برگشت خرید','type'=>'supplier']);
        $item = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'کالای خریداری‌شده','type'=>'goods','unit'=>'عدد']);
        BusinessWarehouse::create(['business_id'=>$business->id,'code'=>1,'name'=>'انبار اصلی','is_default'=>true,'is_active'=>true]);
        $token = $owner->createToken('purchase-invoice-reversal-test')->plainTextToken;
        $headers = ['X-Business-Id'=>(string)$business->id];

        $first = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>4,'unit_price'=>100]],
        ])->assertCreated();
        $firstId = $first->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$firstId.'/post')->assertOk();

        $second = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>4,'unit_price'=>200]],
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$second->json('data.id').'/post')->assertOk();

        $reversed = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$firstId.'/reverse')
            ->assertOk()
            ->assertJsonPath('data.invoice.status','reversed')
            ->assertJsonPath('data.inventory_document.type','issue')
            ->assertJsonPath('data.inventory_document.lines.0.unit_cost','150.00')
            ->assertJsonPath('data.journal_entry.source_type','purchase_invoice_reversal');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id'=>$business->id,'item_id'=>$item->id,'quantity'=>'4.000','average_unit_cost'=>'150.00',
        ]);
        $reversalId = $reversed->json('data.journal_entry.id');
        $adjustmentId = DB::table('business_accounts')->where('business_id',$business->id)->where('code','3900')->value('id');
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id'=>$reversalId,'business_account_id'=>$adjustmentId,'debit'=>'200.00','credit'=>'0.00',
        ]);

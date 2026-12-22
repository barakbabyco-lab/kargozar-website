<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\BusinessParty;
use App\Models\BusinessItem;
use App\Models\BusinessWarehouse;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingTreasuryTest extends TestCase
{
    use RefreshDatabase;

    private function setupTreasuryBusiness(): array
    {
        $owner = Customer::create(['mobile' => '09121115001', 'username' => 'test-' . md5((string) ('09121115001')), 'status' => 'active']);
        $business = Business::create(['owner_customer_id'=>$owner->id,'display_name'=>'کسب‌وکار خزانه‌داری','status'=>'active']);
        BusinessMembership::create(['business_id'=>$business->id,'customer_id'=>$owner->id,'role'=>'owner','status'=>'active','joined_at'=>now()]);

        foreach (['cash_account','receipt','payment','journal','sales_invoice','purchase_invoice','cheque'] as $key) {
            DB::table('business_sequences')->insert([
                'business_id'=>$business->id,'sequence_key'=>$key,'next_value'=>1,'created_at'=>now(),'updated_at'=>now(),
            ]);
        }

        $accounts = [
            ['1100','حساب‌های دریافتنی','asset','debit'],
            ['1120','چک‌های دریافتنی','asset','debit'],
            ['1200','موجودی کالا','asset','debit'],
            ['1300','مالیات خرید','asset','debit'],
            ['2100','حساب‌های پرداختنی','liability','credit'],
            ['2120','چک‌های پرداختنی','liability','credit'],
            ['2200','مالیات فروش','liability','credit'],
            ['4100','درآمد فروش','revenue','credit'],
            ['4200','تخفیفات فروش','revenue','debit'],
            ['5100','هزینه خدمات خرید','expense','debit'],
            ['5200','بهای تمام‌شده','expense','debit'],
            ['3100','سرمایه و مانده افتتاحیه','equity','credit'],
        ];
        foreach ($accounts as [$code,$name,$category,$normal]) {
            DB::table('business_accounts')->insert([
                'business_id'=>$business->id,'code'=>$code,'name'=>$name,'category'=>$category,
                'normal_balance'=>$normal,'is_system'=>true,'is_active'=>true,'allow_posting'=>true,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        }

        $party = BusinessParty::create(['business_id'=>$business->id,'code'=>1,'name'=>'طرف‌حساب خزانه','type'=>'both']);
        $service = BusinessItem::create(['business_id'=>$business->id,'code'=>1,'name'=>'خدمت تست','type'=>'service','unit'=>'خدمت']);
        $token = $owner->createToken('treasury-test')->plainTextToken;

        return [$owner,$business,$party,$service,$token];
    }

    public function test_treasury_register_can_be_downloaded_as_a_native_xlsx_workbook(): void
    {
        [$owner, $business, $party, $service, $token] = $this->setupTreasuryBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];
        $cash = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-accounts', [
            'name' => 'بانک آزمون', 'type' => 'bank', 'opening_balance' => 0,
        ])->assertCreated();
        DB::table('treasury_documents')->insert([
            'business_id' => $business->id,
            'number' => 1,
            'type' => 'receipt',
            'cash_account_id' => $cash->json('data.id'),
            'party_id' => $party->id,
            'document_date' => '2026-12-17',
            'amount' => '12500.00',
            'currency_code' => 'IRR',
            'exchange_rate' => '1.0000000000',
            'foreign_amount' => '12500.00',
            'status' => 'posted',
            'reference' => 'BANK-TEST-01',
            'description' => 'سند دریافت آزمون',
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $export = $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/treasury-documents/export.xlsx')->assertOk();
        $this->assertSame("PK\x03\x04", substr($export->getContent(), 0, 4));
        $this->assertStringContainsString('طرف‌حساب خزانه', $export->getContent());
        $this->assertStringContainsString('BANK-TEST-01', $export->getContent());
    }

    public function test_receipt_and_payment_settle_invoices_and_post_balanced_journals(): void
    {
        [$owner,$business,$party,$service,$token] = $this->setupTreasuryBusiness();
        $headers = ['X-Business-Id'=>(string)$business->id];

        $cash = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-accounts', [
            'name'=>'حساب بانکی اصلی','type'=>'bank','account_number'=>'IR0001','opening_balance'=>5000,
        ])->assertCreated()->assertJsonPath('data.account.code','10001');
        $cashId = $cash->json('data.id');
        $cashGlId = $cash->json('data.business_account_id') ?: DB::table('business_cash_accounts')->where('id',$cashId)->value('business_account_id');
        $openingEntry = DB::table('journal_entries')->where('business_id',$business->id)->where('source_type','cash_account_opening')->first();
        $this->assertNotNull($openingEntry);
        $equityAccountId = DB::table('business_accounts')->where('business_id',$business->id)->where('code','3100')->value('id');
        $this->assertDatabaseHas('journal_entry_lines',['journal_entry_id'=>$openingEntry->id,'business_account_id'=>$cashGlId,'debit'=>'5000.00']);
        $this->assertDatabaseHas('journal_entry_lines',['journal_entry_id'=>$openingEntry->id,'business_account_id'=>$equityAccountId,'credit'=>'5000.00']);

        $sale = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$service->id,'quantity'=>1,'unit_price'=>1000]],
        ])->assertCreated();
        $saleId = $sale->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$saleId.'/post')->assertOk();

        $receipt = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/treasury-documents', [
            'type'=>'receipt','cash_account_id'=>$cashId,'party_id'=>$party->id,
            'document_date'=>now()->toDateString(),'amount'=>400,
            'allocations'=>[['invoice_id'=>$saleId,'amount'=>400]],
        ])->assertCreated();
        $receiptId = $receipt->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/treasury-documents/'.$receiptId.'/post')
            ->assertOk()->assertJsonPath('data.status','posted');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$saleId.'/reverse')
            ->assertStatus(409)->assertJsonPath('error.code','INVOICE_HAS_SETTLEMENTS');
        $this->assertDatabaseHas('sales_invoices', ['id'=>$saleId,'status'=>'posted']);


        $open = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/treasury-open-invoices?type=receipt')->assertOk();
        $this->assertSame('600.00', $open->json('data.0.remaining_amount'));

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/treasury-documents', [
            'type'=>'receipt','cash_account_id'=>$cashId,'party_id'=>$party->id,
            'document_date'=>now()->toDateString(),'amount'=>700,
            'allocations'=>[['invoice_id'=>$saleId,'amount'=>700]],
        ])->assertCreated();
        $overpayment = DB::table('treasury_documents')->where('business_id',$business->id)->where('type','receipt')->where('number',2)->first();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/treasury-documents/'.$overpayment->id.'/post')
            ->assertStatus(409)->assertJsonPath('error.code','INVOICE_ALREADY_SETTLED');

        $purchase = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$service->id,'quantity'=>1,'unit_price'=>800]],
        ])->assertCreated();
        $purchaseId = $purchase->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$purchaseId.'/post')->assertOk();

        $payment = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/treasury-documents', [
            'type'=>'payment','cash_account_id'=>$cashId,'party_id'=>$party->id,
            'document_date'=>now()->toDateString(),'amount'=>300,
            'allocations'=>[['invoice_id'=>$purchaseId,'amount'=>300]],
        ])->assertCreated();
        $paymentId = $payment->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/treasury-documents/'.$paymentId.'/post')
            ->assertOk()->assertJsonPath('data.status','posted');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$purchaseId.'/reverse')
            ->assertStatus(409)->assertJsonPath('error.code','INVOICE_HAS_SETTLEMENTS');
        $this->assertDatabaseHas('purchase_invoices', ['id'=>$purchaseId,'status'=>'posted']);


        $receivableBalances = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-balances?type=receivable')->assertOk();
        $payableBalances = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-balances?type=payable')->assertOk();
        $this->assertSame('600.00', $receivableBalances->json('summary.outstanding_balance'));
        $this->assertSame('500.00', $payableBalances->json('summary.outstanding_balance'));
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/account-reconciliation')
            ->assertOk()->assertJsonPath('data.is_reconciled', true);

        $accounts = $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/cash-accounts')->assertOk();
        $this->assertSame('5100.00', $accounts->json('data.0.balance'));

        $receiptEntry = DB::table('journal_entries')->where('business_id',$business->id)->where('source_type','treasury_receipt')->first();
        $paymentEntry = DB::table('journal_entries')->where('business_id',$business->id)->where('source_type','treasury_payment')->first();
        $this->assertNotNull($receiptEntry);
        $this->assertNotNull($paymentEntry);
        $this->assertDatabaseHas('journal_entry_lines',['journal_entry_id'=>$receiptEntry->id,'business_account_id'=>$cashGlId,'debit'=>'400.00']);
        $this->assertDatabaseHas('journal_entry_lines',['journal_entry_id'=>$paymentEntry->id,'business_account_id'=>$cashGlId,'credit'=>'300.00']);
        $this->assertEquals(
            DB::table('journal_entry_lines')->where('journal_entry_id',$paymentEntry->id)->sum('debit'),
            DB::table('journal_entry_lines')->where('journal_entry_id',$paymentEntry->id)->sum('credit')
        );
    }

    public function test_payment_cannot_exceed_cash_account_balance(): void
    {
        [$owner,$business,$party,$service,$token] = $this->setupTreasuryBusiness();
        $headers = ['X-Business-Id'=>(string)$business->id];
        $cash = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-accounts', [
            'name'=>'صندوق بدون موجودی','type'=>'cash','opening_balance'=>0,
        ])->assertCreated();
        $purchase = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
            'party_id'=>$party->id,'invoice_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$service->id,'quantity'=>1,'unit_price'=>100]],
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$purchase->json('data.id').'/post')->assertOk();

        $doc = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/treasury-documents', [
            'type'=>'payment','cash_account_id'=>$cash->json('data.id'),'party_id'=>$party->id,
            'document_date'=>now()->toDateString(),'amount'=>50,
            'allocations'=>[['invoice_id'=>$purchase->json('data.id'),'amount'=>50]],
        ])->assertCreated();

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/treasury-documents/'.$doc->json('data.id').'/post')
            ->assertStatus(409)->assertJsonPath('error.code','INSUFFICIENT_CASH_BALANCE');
        $this->assertDatabaseHas('treasury_documents',['id'=>$doc->json('data.id'),'status'=>'draft']);
    }

    public function test_trial_balance_totals_debits_and_credits_for_current_business(): void
    {
        [$owner,$business,$party,$service,$token] = $this->setupTreasuryBusiness();
        $debitAccount = DB::table('business_accounts')->where('business_id',$business->id)->where('code','1100')->value('id');
        $creditAccount = DB::table('business_accounts')->where('business_id',$business->id)->where('code','2100')->value('id');
        $entryId = DB::table('journal_entries')->insertGetId([
            'business_id'=>$business->id,'number'=>1,'entry_date'=>now()->toDateString(),
            'status'=>'posted','source_type'=>'test_trial_balance','source_id'=>1,
            'description'=>'آزمون تراز آزمایشی','posted_at'=>now(),'created_at'=>now(),'updated_at'=>now(),
        ]);
        DB::table('journal_entry_lines')->insert([
            ['journal_entry_id'=>$entryId,'business_account_id'=>$debitAccount,'debit'=>'1250.00','credit'=>'0.00','created_at'=>now(),'updated_at'=>now()],
            ['journal_entry_id'=>$entryId,'business_account_id'=>$creditAccount,'debit'=>'0.00','credit'=>'1250.00','created_at'=>now(),'updated_at'=>now()],
        ]);

        $response = $this->withToken($token)->withHeader('X-Business-Id',(string)$business->id)
            ->getJson('/api/v1/accounting/trial-balance')
            ->assertOk()
            ->assertJsonPath('summary.total_debit','1250.00')
            ->assertJsonPath('summary.total_credit','1250.00')
            ->assertJsonPath('summary.is_balanced',true);

        $rows = collect($response->json('data'))->keyBy('code');
        $this->assertSame('1250.00',$rows->get('1100')['debit_balance']);
        $this->assertSame('1250.00',$rows->get('2100')['credit_balance']);
    }


    public function test_goods_purchase_sale_receipt_and_payment_reconcile_end_to_end(): void
    {
        [$owner, $business, $party, $service, $token] = $this->setupTreasuryBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];

        foreach (['warehouse_receipt', 'warehouse_issue'] as $key) {
            DB::table('business_sequences')->insert([
                'business_id' => $business->id,
                'sequence_key' => $key,
                'next_value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $goods = BusinessItem::create([
            'business_id' => $business->id,
            'code' => 2,
            'name' => 'کالای گردش کامل',
            'type' => 'goods',
            'unit' => 'عدد',
            'sale_price' => 180,
            'purchase_price' => 100,
        ]);
        $warehouse = BusinessWarehouse::create([
            'business_id' => $business->id,
            'code' => 1,
            'name' => 'انبار اصلی',
            'is_default' => true,
            'is_active' => true,
        ]);

        $cash = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-accounts', [
            'name' => 'بانک گردش کامل',
            'type' => 'bank',
            'opening_balance' => 1000,
        ])->assertCreated();
        $cashId = $cash->json('data.id');

        $purchase = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/purchase-invoices', [
            'party_id' => $party->id,
            'invoice_date' => now()->toDateString(),
            'lines' => [['item_id' => $goods->id, 'quantity' => 5, 'unit_price' => 100]],
        ])->assertCreated();
        $purchaseId = $purchase->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/purchase-invoices/'.$purchaseId.'/post')
            ->assertOk()
            ->assertJsonPath('data.inventory_document.type', 'receipt')
            ->assertJsonPath('data.journal_entry.source_type', 'purchase_invoice');

        $sale = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id' => $party->id,
            'invoice_date' => now()->toDateString(),
            'lines' => [['item_id' => $goods->id, 'quantity' => 2, 'unit_price' => 180]],
        ])->assertCreated();
        $saleId = $sale->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/sales-invoices/'.$saleId.'/post')
            ->assertOk()
            ->assertJsonPath('data.inventory_document.type', 'issue')
            ->assertJsonPath('data.journal_entry.source_type', 'sales_invoice');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id' => $business->id,
            'warehouse_id' => $warehouse->id,
            'item_id' => $goods->id,
            'quantity' => '3.000',
            'average_unit_cost' => '100.00',
        ]);

        $receipt = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/treasury-documents', [
            'type' => 'receipt',
            'cash_account_id' => $cashId,
            'party_id' => $party->id,
            'document_date' => now()->toDateString(),
            'amount' => 360,
            'allocations' => [['invoice_id' => $saleId, 'amount' => 360]],
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/treasury-documents/'.$receipt->json('data.id').'/post')
            ->assertOk()
            ->assertJsonPath('data.status', 'posted');

        $payment = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/treasury-documents', [
            'type' => 'payment',
            'cash_account_id' => $cashId,
            'party_id' => $party->id,
            'document_date' => now()->toDateString(),
            'amount' => 500,
            'allocations' => [['invoice_id' => $purchaseId, 'amount' => 500]],
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/treasury-documents/'.$payment->json('data.id').'/post')
            ->assertOk()
            ->assertJsonPath('data.status', 'posted');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-balances?type=receivable')
            ->assertOk()
            ->assertJsonPath('summary.outstanding_balance', '0.00');
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/party-balances?type=payable')
            ->assertOk()
            ->assertJsonPath('summary.outstanding_balance', '0.00');
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/account-reconciliation')
            ->assertOk()
            ->assertJsonPath('data.is_reconciled', true);
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/trial-balance')
            ->assertOk()
            ->assertJsonPath('summary.is_balanced', true);

        $cashAccounts = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/cash-accounts')
            ->assertOk();
        $this->assertSame('860.00', $cashAccounts->json('data.0.balance'));
        $this->assertDatabaseCount('inventory_documents', 2);
        $this->assertDatabaseCount('treasury_documents', 2);
    }


    public function test_received_cheque_does_not_change_bank_until_cleared(): void
    {
        [$owner, $business, $party, $service, $token] = $this->setupTreasuryBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];
        $cash = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-accounts', [
            'name' => 'بانک چک‌ها', 'type' => 'bank', 'opening_balance' => 1000,
        ])->assertCreated();
        $cashId = $cash->json('data.id');
        $sale = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id' => $party->id, 'invoice_date' => now()->toDateString(),
            'lines' => [['item_id' => $service->id, 'quantity' => 1, 'unit_price' => 500]],
        ])->assertCreated();
        $saleId = $sale->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices/'.$saleId.'/post')->assertOk();

        $cheque = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cheques', [
            'type' => 'received', 'cash_account_id' => $cashId, 'party_id' => $party->id,
            'invoice_id' => $saleId, 'cheque_number' => 'CHQ-10001', 'bank_name' => 'بانک آزمایشی',
            'branch' => 'شعبه مرکزی', 'amount' => 500,
            'issue_date' => now()->toDateString(), 'due_date' => now()->addDays(3)->toDateString(),
        ])->assertCreated()->assertJsonPath('data.status', 'registered');
        $chequeId = $cheque->json('data.id');

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/cash-accounts')
            ->assertOk()->assertJsonPath('data.0.balance', '1000.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/treasury-open-invoices?type=receipt')
            ->assertOk()->assertJsonPath('data.0.remaining_amount', '500.00');

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cheques/'.$chequeId.'/transition', [
            'action' => 'deposit',
        ])->assertOk()->assertJsonPath('data.status', 'deposited');
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cheques/'.$chequeId.'/transition', [
            'action' => 'clear',
        ])->assertOk()->assertJsonPath('data.status', 'cleared');

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/cash-accounts')
            ->assertOk()->assertJsonPath('data.0.balance', '1500.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/treasury-open-invoices?type=receipt')
            ->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('journal_entries', ['business_id' => $business->id, 'source_type' => 'treasury_receipt']);

        // A bank return after clearance reverses the original journal and reopens the receivable.
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cheques/'.$chequeId.'/transition', [
            'action' => 'return',
        ])->assertOk()->assertJsonPath('data.status', 'returned');

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/cash-accounts')
            ->assertOk()->assertJsonPath('data.0.balance', '1000.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/treasury-open-invoices?type=receipt')
            ->assertOk()->assertJsonPath('data.0.remaining_amount', '500.00');
        $this->assertDatabaseHas('treasury_documents', [
            'id' => $cheque->json('data.treasury_document_id'),
            'status' => 'reversed',
        ]);
        $reversal = DB::table('journal_entries')->where('business_id', $business->id)
            ->where('source_type', 'cheque_return')->where('source_id', $chequeId)->first();
        $this->assertNotNull($reversal);
        $this->assertEquals(500.0, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $reversal->id)->sum('debit'));
        $this->assertEquals(500.0, (float) DB::table('journal_entry_lines')->where('journal_entry_id', $reversal->id)->sum('credit'));
    }


    public function test_cash_accounts_can_be_downloaded_as_a_native_xlsx_workbook_with_ledger_balance(): void
    {
        [$owner, $business, $party, $service, $token] = $this->setupTreasuryBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-accounts', [
            'name' => 'بانک صادرات آزمون', 'type' => 'bank', 'account_number' => 'IR123456', 'opening_balance' => 12500,
        ])->assertCreated();

        $export = $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/cash-accounts/export.xlsx')->assertOk();
        $this->assertSame("PK\x03\x04", substr($export->getContent(), 0, 4));
        $this->assertStringContainsString('بانک صادرات آزمون', $export->getContent());
        $this->assertStringContainsString('12500', $export->getContent());
    }

    public function test_cheque_register_can_be_downloaded_as_a_native_xlsx_workbook(): void
    {
        [$owner, $business, $party, $service, $token] = $this->setupTreasuryBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];
        $cash = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-accounts', [
            'name' => 'بانک چک‌ها', 'type' => 'bank', 'opening_balance' => 0,
        ])->assertCreated();

        DB::table('business_cheques')->insert([
            'business_id' => $business->id,
            'number' => 1,
            'type' => 'received',
            'party_id' => $party->id,
            'cash_account_id' => $cash->json('data.id'),
            'cheque_number' => 'CHQ-XLSX-01',
            'bank_name' => 'بانک آزمون',
            'branch' => 'شعبه مرکزی',
            'account_number' => 'IR987654',
            'amount' => '87500.00',
            'issue_date' => '2026-12-10',
            'due_date' => '2026-12-30',
            'status' => 'registered',
            'description' => 'چک آزمایشی برای خروجی اکسل',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $export = $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/cheques/export.xlsx')->assertOk();
        $this->assertSame("PK\x03\x04", substr($export->getContent(), 0, 4));
        $this->assertStringContainsString('CHQ-XLSX-01', $export->getContent());
        $this->assertStringContainsString('طرف‌حساب خزانه', $export->getContent());
    }


    public function test_party_master_data_can_be_downloaded_as_a_native_xlsx_workbook(): void
    {
        [$owner, $business, $party, $service, $token] = $this->setupTreasuryBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];

        $export = $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/parties/export.xlsx')->assertOk();
        $this->assertSame("PK\x03\x04", substr($export->getContent(), 0, 4));
        $this->assertStringContainsString('طرف‌حساب خزانه', $export->getContent());
    }

}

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
        $owner = Customer::create(['mobile' => '09121115001', 'status' => 'active']);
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

    public function test_receipt_and_payment_settle_invoices_and_post_balanced_journals(): void
    {
        [$owner,$business,$party,$service,$token] = $this->setupTreasuryBusiness();
        $headers = ['X-Business-Id'=>(string)$business->id];

        $cash = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-accounts', [
            'name'=>'حساب بانکی اصلی','type'=>'bank','account_number'=>'00012345','bank_name'=>'بانک تست','branch_name'=>'شعبه مرکزی','branch_code'=>'0123','iban'=>'IR000000000000000000000000','card_number'=>'6037990000000000','account_holder'=>'صاحب حساب آزمایشی','pos_terminal_id'=>'POS-01','signatories'=>'امضادار اول','opening_balance'=>5000,
        ])->assertCreated()->assertJsonPath('data.account.code','10001')->assertJsonPath('data.bank_name','بانک تست')->assertJsonPath('data.branch_name','شعبه مرکزی')->assertJsonPath('data.iban','IR000000000000000000000000');
        $cashId = $cash->json('data.id');
        $cashGlId = $cash->json('data.business_account_id') ?: DB::table('business_cash_accounts')->where('id',$cashId)->value('business_account_id');
        $openingEntry = DB::table('journal_entries')->where('business_id',$business->id)->where('source_type','cash_account_opening')->first();
        $this->assertNotNull($openingEntry);
        $equityAccountId = DB::table('business_accounts')->where('business_id',$business->id)->where('code','3100')->value('id');
        $this->assertDatabaseHas('journal_entry_lines',['journal_entry_id'=>$openingEntry->id,'business_account_id'=>$cashGlId,'debit'=>'5000.00']);
        $this->assertDatabaseHas('journal_entry_lines',['journal_entry_id'=>$openingEntry->id,'business_account_id'=>$equityAccountId,'credit'=>'5000.00']);

        $secondCash = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-accounts', [
            'name' => 'تنخواه مقصد انتقال',
            'type' => 'petty_cash',
            'opening_balance' => 0,
        ])->assertCreated();
        $secondCashId = $secondCash->json('data.id');
        $secondGlId = DB::table('business_cash_accounts')->where('id', $secondCashId)->value('business_account_id');
        $transfer = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-transfers', [
            'from_cash_account_id' => $cashId,
            'to_cash_account_id' => $secondCashId,
            'transfer_date' => now()->toDateString(),
            'amount' => 1000,
            'reference' => 'TR-001',
        ])->assertCreated()->assertJsonPath('data.status', 'draft');
        $transferId = $transfer->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/cash-transfers/'.$transferId.'/post')
            ->assertOk()->assertJsonPath('data.status', 'posted');
        $fromBalance = (float) DB::table('journal_entry_lines')->join('journal_entries','journal_entries.id','=','journal_entry_lines.journal_entry_id')
            ->where('journal_entries.business_id',$business->id)->where('journal_entries.status','posted')
            ->where('journal_entry_lines.business_account_id',$cashGlId)->selectRaw('SUM(debit-credit) as balance')->value('balance');
        $toBalance = (float) DB::table('journal_entry_lines')->join('journal_entries','journal_entries.id','=','journal_entry_lines.journal_entry_id')
            ->where('journal_entries.business_id',$business->id)->where('journal_entries.status','posted')
            ->where('journal_entry_lines.business_account_id',$secondGlId)->selectRaw('SUM(debit-credit) as balance')->value('balance');
        $this->assertSame(4000.0, $fromBalance);
        $this->assertSame(1000.0, $toBalance);

        $excessTransfer = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-transfers', [
            'from_cash_account_id' => $cashId,
            'to_cash_account_id' => $secondCashId,
            'transfer_date' => now()->toDateString(),
            'amount' => 5000,
        ])->assertCreated();
        $excessTransferId = $excessTransfer->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/cash-transfers/'.$excessTransferId.'/post')
            ->assertStatus(409)->assertJsonPath('error.code', 'INSUFFICIENT_CASH_BALANCE');
        $this->assertDatabaseHas('business_cash_transfers', [
            'id' => $excessTransferId,
            'business_id' => $business->id,
            'status' => 'draft',
        ]);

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
        $accountBalances = collect($accounts->json('data'))->keyBy('id');
        $this->assertSame('4100.00', $accountBalances->get($cashId)['balance']);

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

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/cash-transfers/'.$transferId.'/reverse')
            ->assertOk()->assertJsonPath('data.status', 'reversed');

        $reversedBalances = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/cash-accounts')->assertOk();
        $reversedById = collect($reversedBalances->json('data'))->keyBy('id');
        $this->assertSame('5100.00', $reversedById->get($cashId)['balance']);
        $this->assertSame('0.00', $reversedById->get($secondCashId)['balance']);
        $this->assertDatabaseHas('business_cash_transfers', [
            'id' => $transferId,
            'business_id' => $business->id,
            'status' => 'reversed',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'business_id' => $business->id,
            'source_type' => 'cash_transfer_reversal',
            'source_id' => $transferId,
            'status' => 'posted',
        ]);
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/cash-transfers/'.$transferId.'/reverse')
            ->assertStatus(409)->assertJsonPath('error.code', 'TRANSFER_STATUS_INVALID');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/treasury-documents/'.$receiptId.'/reverse')
            ->assertOk()->assertJsonPath('data.status', 'reversed');
        $afterReceiptReversal = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/cash-accounts')->assertOk();
        $afterReceiptById = collect($afterReceiptReversal->json('data'))->keyBy('id');
        $this->assertSame('4700.00', $afterReceiptById->get($cashId)['balance']);
        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/treasury-open-invoices?type=receipt')
            ->assertOk()->assertJsonPath('data.0.remaining_amount', '1000.00');
        $this->assertDatabaseHas('treasury_documents', [
            'id' => $receiptId,
            'business_id' => $business->id,
            'status' => 'reversed',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'business_id' => $business->id,
            'source_type' => 'treasury_receipt_return',
            'source_id' => $receiptId,
            'status' => 'posted',
        ]);
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/treasury-documents/'.$receiptId.'/reverse')
            ->assertStatus(409)->assertJsonPath('error.code', 'TREASURY_DOCUMENT_STATUS_INVALID');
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



    public function test_cash_account_metadata_can_be_updated_and_deactivated_after_pending_documents_clear(): void
    {
        [$owner, $business, $party, $service, $token] = $this->setupTreasuryBusiness();
        $headers = ['X-Business-Id' => (string) $business->id];
        $cash = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cash-accounts', [
            'name' => 'بانک اولیه', 'type' => 'bank', 'bank_name' => 'بانک آزمایشی',
        ])->assertCreated();
        $cashId = $cash->json('data.id');
        $accountId = $cash->json('data.account.id');

        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/cash-accounts/'.$cashId, [
            'name' => 'بانک مرکزی', 'branch_name' => 'شعبه تهران', 'branch_code' => '001',
            'iban' => 'IR000000000000000000000000', 'card_number' => '6037990000000000',
            'account_holder' => 'شرکت نمونه', 'pos_terminal_id' => 'POS-100',
            'signatories' => 'مدیرعامل و صاحب امضا',
        ])->assertOk()->assertJsonPath('data.name', 'بانک مرکزی')
            ->assertJsonPath('data.account.name', 'بانک - بانک مرکزی');

        $invoice = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices', [
            'party_id' => $party->id,
            'invoice_date' => now()->toDateString(),
            'lines' => [['item_id' => $service->id, 'quantity' => 1, 'unit_price' => 100]],
        ])->assertCreated();
        $invoiceId = $invoice->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/sales-invoices/'.$invoiceId.'/post')->assertOk();

        $draft = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/treasury-documents', [
            'type' => 'receipt', 'cash_account_id' => $cashId, 'party_id' => $party->id,
            'document_date' => now()->toDateString(), 'amount' => 100,
            'allocations' => [['invoice_id' => $invoiceId, 'amount' => 100]],
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/cash-accounts/'.$cashId, [
            'is_active' => false,
        ])->assertStatus(409)->assertJsonPath('error.code', 'CASH_ACCOUNT_HAS_PENDING_DOCUMENTS');

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/treasury-documents/'.$draft->json('data.id').'/post')->assertOk();
        $this->withToken($token)->withHeaders($headers)->patchJson('/api/v1/accounting/cash-accounts/'.$cashId, [
            'is_active' => false,
        ])->assertOk()->assertJsonPath('data.is_active', false);
        $this->assertDatabaseHas('business_accounts', [
            'id' => $accountId,
            'business_id' => $business->id,
            'is_active' => false,
        ]);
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

        $promissoryNote = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cheques', [
            'type' => 'received', 'instrument_type' => 'promissory_note', 'purpose' => 'guarantee',
            'cash_account_id' => $cashId, 'party_id' => $party->id,
            'invoice_id' => $saleId, 'cheque_number' => 'PN-1001',
            'amount' => 100, 'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
        ])->assertCreated()
            ->assertJsonPath('data.instrument_type', 'promissory_note')
            ->assertJsonPath('data.purpose', 'guarantee');
        $this->assertDatabaseHas('business_cheques', [
            'id' => $promissoryNote->json('data.id'),
            'instrument_type' => 'promissory_note',
            'purpose' => 'guarantee',
        ]);

        $promissoryNoteId = $promissoryNote->json('data.id');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/cheques/'.$promissoryNoteId)
            ->assertOk()->assertJsonPath('data.instrument_type', 'promissory_note')
            ->assertJsonPath('data.purpose', 'guarantee');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/cheques?instrument_type=promissory_note&purpose=guarantee')
            ->assertOk()->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $promissoryNoteId);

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

        $treasuryDocumentId = $cheque->json('data.treasury_document_id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/treasury-documents/'.$treasuryDocumentId.'/reverse')
            ->assertStatus(409)->assertJsonPath('error.code', 'TREASURY_DOCUMENT_LINKED_TO_CHEQUE');
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cheques/'.$chequeId.'/transition', [
            'action' => 'return',
        ])->assertOk()->assertJsonPath('data.status', 'returned');

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/cash-accounts')
            ->assertOk()->assertJsonPath('data.0.balance', '1000.00');
        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/treasury-open-invoices?type=receipt')
            ->assertOk()->assertJsonPath('data.0.remaining_amount', '500.00');
        $this->assertDatabaseHas('treasury_documents', [
            'id' => $treasuryDocumentId,
            'business_id' => $business->id,
            'status' => 'reversed',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'business_id' => $business->id,
            'source_type' => 'treasury_receipt_return',
            'source_id' => $treasuryDocumentId,
            'status' => 'posted',
        ]);

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/cheques/'.$chequeId.'/transition', [
            'action' => 'return',
        ])->assertStatus(409)->assertJsonPath('error.code', 'INVALID_CHEQUE_TRANSITION');

        $this->withToken($token)->withHeaders($headers)->getJson('/api/v1/accounting/cheques/'.$chequeId)
            ->assertOk()->assertJsonCount(4, 'data.status_history')
            ->assertJsonPath('data.status_history.0.action', 'register')
            ->assertJsonPath('data.status_history.3.to_status', 'returned');
    }

}

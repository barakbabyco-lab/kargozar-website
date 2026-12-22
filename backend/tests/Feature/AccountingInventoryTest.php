<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessItem;
use App\Models\BusinessMembership;
use App\Models\BusinessWarehouse;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingInventoryTest extends TestCase
{
    use RefreshDatabase;

    private function setupBusiness(Customer $owner): array
    {
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'کسب‌وکار انبارداری',
            'status' => 'active',
        ]);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        foreach (['warehouse_receipt', 'warehouse_issue', 'warehouse_transfer', 'journal'] as $key) {
            DB::table('business_sequences')->insert([
                'business_id' => $business->id,
                'sequence_key' => $key,
                'next_value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $now = now();
        DB::table('business_accounts')->insert([
            ['business_id'=>$business->id,'code'=>'1200','name'=>'موجودی کالا','category'=>'asset','normal_balance'=>'debit','is_system'=>true,'is_active'=>true,'allow_posting'=>true,'created_at'=>$now,'updated_at'=>$now],
            ['business_id'=>$business->id,'code'=>'3900','name'=>'مانده افتتاحیه و تعدیلات موجودی','category'=>'equity','normal_balance'=>'credit','is_system'=>true,'is_active'=>true,'allow_posting'=>true,'created_at'=>$now,'updated_at'=>$now],
        ]);
        $first = BusinessWarehouse::create([
            'business_id' => $business->id, 'code' => 1, 'name' => 'انبار مرکزی',
            'is_default' => true, 'is_active' => true,
        ]);
        $second = BusinessWarehouse::create([
            'business_id' => $business->id, 'code' => 2, 'name' => 'انبار شعبه',
            'is_default' => false, 'is_active' => true,
        ]);
        $item = BusinessItem::create([
            'business_id' => $business->id, 'code' => 1, 'name' => 'کالای آزمایشی',
            'type' => 'goods', 'unit' => 'عدد', 'is_active' => true,
        ]);
        return [$business, $first, $second, $item];
    }

    public function test_inventory_document_register_can_be_downloaded_as_a_native_xlsx_workbook(): void
    {
        $owner = Customer::create(['mobile' => '09121114009', 'username' => 'test-' . md5((string) ('09121114009')), 'status' => 'active']);
        [$business, $warehouse, $destination, $item] = $this->setupBusiness($owner);
        $token = $owner->createToken('inventory-xlsx-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];
        $documentId = (int) DB::table('inventory_documents')->insertGetId([
            'business_id' => $business->id,
            'number' => 1,
            'type' => 'receipt',
            'warehouse_id' => $warehouse->id,
            'document_date' => '2026-12-17',
            'status' => 'posted',
            'description' => 'رسید آزمون انبار',
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('inventory_document_lines')->insert([
            'inventory_document_id' => $documentId,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'quantity' => '4.000',
            'unit_cost' => '2500.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $export = $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/inventory-documents/export.xlsx')->assertOk();
        $this->assertSame("PK\x03\x04", substr($export->getContent(), 0, 4));
        $this->assertStringContainsString('کالای آزمایشی', $export->getContent());
        $this->assertStringContainsString('10000', $export->getContent());
    }

    public function test_receipt_updates_stock_only_after_posting_and_issue_cannot_make_stock_negative(): void
    {
        $owner = Customer::create(['mobile' => '09121114001', 'username' => 'test-' . md5((string) ('09121114001')), 'status' => 'active']);
        [$business, $warehouse, $destination, $item] = $this->setupBusiness($owner);
        $token = $owner->createToken('inventory-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $receipt = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents', [
                'type' => 'receipt',
                'warehouse_id' => $warehouse->id,
                'document_date' => now()->toDateString(),
                'lines' => [['item_id' => $item->id, 'quantity' => 10, 'unit_cost' => 500]],
            ])->assertCreated()->assertJsonPath('data.number', 1);

        $this->assertDatabaseMissing('inventory_balances', [
            'business_id' => $business->id, 'warehouse_id' => $warehouse->id, 'item_id' => $item->id,
        ]);

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents/'.$receipt->json('data.id').'/post')
            ->assertOk()->assertJsonPath('data.status', 'posted');

        $this->assertDatabaseHas('inventory_balances', [
            'business_id' => $business->id, 'warehouse_id' => $warehouse->id, 'item_id' => $item->id, 'quantity' => 10,
        ]);
        $receiptEntry = DB::table('journal_entries')->where('business_id', $business->id)->where('source_type', 'inventory_receipt')->first();
        $this->assertNotNull($receiptEntry);
        $this->assertDatabaseHas('journal_entry_lines', ['journal_entry_id'=>$receiptEntry->id,'debit'=>'5000.00','business_account_id'=>DB::table('business_accounts')->where('business_id',$business->id)->where('code','1200')->value('id')]);
        $this->assertDatabaseHas('journal_entry_lines', ['journal_entry_id'=>$receiptEntry->id,'credit'=>'5000.00','business_account_id'=>DB::table('business_accounts')->where('business_id',$business->id)->where('code','3900')->value('id')]);

        $issue = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents', [
                'type' => 'issue',
                'warehouse_id' => $warehouse->id,
                'document_date' => now()->toDateString(),
                'lines' => [['item_id' => $item->id, 'quantity' => 11]],
            ])->assertCreated();

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents/'.$issue->json('data.id').'/post')
            ->assertStatus(422);

        $this->assertDatabaseHas('inventory_balances', [
            'business_id' => $business->id, 'warehouse_id' => $warehouse->id, 'item_id' => $item->id, 'quantity' => 10,
        ]);

        $this->withToken($token)->withHeaders($headers)
            ->patchJson('/api/v1/accounting/warehouses/'.$destination->id, ['is_default' => true])
            ->assertOk();
        $this->withToken($token)->withHeaders($headers)
            ->patchJson('/api/v1/accounting/warehouses/'.$warehouse->id, ['is_active' => false])
            ->assertStatus(409)->assertJsonPath('error.code', 'WAREHOUSE_HAS_STOCK');
    }

    public function test_transfer_moves_stock_between_warehouses_atomically(): void
    {
        $owner = Customer::create(['mobile' => '09121114002', 'username' => 'test-' . md5((string) ('09121114002')), 'status' => 'active']);
        [$business, $source, $destination, $item] = $this->setupBusiness($owner);
        $token = $owner->createToken('inventory-transfer-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $receipt = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents', [
                'type' => 'receipt', 'warehouse_id' => $source->id,
                'document_date' => now()->toDateString(),
                'lines' => [['item_id' => $item->id, 'quantity' => 8, 'unit_cost' => 40]],
            ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents/'.$receipt->json('data.id').'/post')->assertOk();

        $transfer = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents', [
                'type' => 'transfer', 'warehouse_id' => $source->id,
                'destination_warehouse_id' => $destination->id,
                'document_date' => now()->toDateString(),
                'lines' => [['item_id' => $item->id, 'quantity' => 3]],
            ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents/'.$transfer->json('data.id').'/post')->assertOk();

        $this->assertDatabaseHas('inventory_balances', [
            'business_id' => $business->id, 'warehouse_id' => $source->id, 'item_id' => $item->id, 'quantity' => 5,
        ]);
        $this->assertDatabaseHas('inventory_balances', [
            'business_id' => $business->id, 'warehouse_id' => $destination->id, 'item_id' => $item->id, 'quantity' => 3,
        ]);
        $this->assertDatabaseHas('inventory_balances', [
            'business_id' => $business->id, 'warehouse_id' => $destination->id, 'item_id' => $item->id, 'average_unit_cost' => '40.00',
        ]);
    }

    public function test_posted_inventory_document_cannot_be_deleted_or_posted_twice(): void
    {
        $owner = Customer::create(['mobile' => '09121114003', 'username' => 'test-' . md5((string) ('09121114003')), 'status' => 'active']);
        [$business, $warehouse, , $item] = $this->setupBusiness($owner);
        $token = $owner->createToken('inventory-lock-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $doc = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents', [
                'type' => 'receipt', 'warehouse_id' => $warehouse->id,
                'document_date' => now()->toDateString(),
                'lines' => [['item_id' => $item->id, 'quantity' => 1, 'unit_cost' => 25]],
            ])->assertCreated();
        $url = '/api/v1/accounting/inventory-documents/'.$doc->json('data.id').'/post';

        $this->withToken($token)->withHeaders($headers)->postJson($url)->assertOk();
        $this->withToken($token)->withHeaders($headers)->postJson($url)
            ->assertStatus(409)->assertJsonPath('error.code', 'INVENTORY_DOCUMENT_LOCKED');
        $this->withToken($token)->withHeaders($headers)
            ->deleteJson('/api/v1/accounting/inventory-documents/'.$doc->json('data.id'))
            ->assertStatus(409);
    }

    public function test_manual_issue_posts_balanced_inventory_adjustment_journal(): void
    {
        $owner = Customer::create(['mobile' => '09121114004', 'username' => 'test-' . md5((string) ('09121114004')), 'status' => 'active']);
        [$business, $warehouse, , $item] = $this->setupBusiness($owner);
        $token = $owner->createToken('inventory-journal-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $receipt = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/inventory-documents', [
            'type'=>'receipt','warehouse_id'=>$warehouse->id,'document_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>10,'unit_cost'=>50]],
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/inventory-documents/'.$receipt->json('data.id').'/post')->assertOk();

        $issue = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/inventory-documents', [
            'type'=>'issue','warehouse_id'=>$warehouse->id,'document_date'=>now()->toDateString(),
            'lines'=>[['item_id'=>$item->id,'quantity'=>3]],
        ])->assertCreated();
        $response = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents/'.$issue->json('data.id').'/post')
            ->assertOk()->assertJsonPath('data.journal_entry.source_type','inventory_issue');

        $entryId = $response->json('data.journal_entry.id');
        $inventoryAccount = DB::table('business_accounts')->where('business_id',$business->id)->where('code','1200')->value('id');
        $adjustmentAccount = DB::table('business_accounts')->where('business_id',$business->id)->where('code','3900')->value('id');
        $this->assertDatabaseHas('journal_entry_lines',['journal_entry_id'=>$entryId,'business_account_id'=>$adjustmentAccount,'debit'=>'150.00']);
        $this->assertDatabaseHas('journal_entry_lines',['journal_entry_id'=>$entryId,'business_account_id'=>$inventoryAccount,'credit'=>'150.00']);
        $this->assertEquals(
            DB::table('journal_entry_lines')->where('journal_entry_id',$entryId)->sum('debit'),
            DB::table('journal_entry_lines')->where('journal_entry_id',$entryId)->sum('credit')
        );
    }



    public function test_duplicate_item_lines_keep_weighted_receipt_cost_and_aggregate_issue_cost(): void
    {
        $owner = Customer::create(['mobile' => '09121114005', 'username' => 'test-' . md5((string) ('09121114005')), 'status' => 'active']);
        [$business, $warehouse, , $item] = $this->setupBusiness($owner);
        $token = $owner->createToken('inventory-weighted-cost-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $receipt = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/inventory-documents', [
            'type' => 'receipt',
            'warehouse_id' => $warehouse->id,
            'document_date' => now()->toDateString(),
            'lines' => [
                ['item_id' => $item->id, 'quantity' => 2, 'unit_cost' => 100],
                ['item_id' => $item->id, 'quantity' => 3, 'unit_cost' => 200],
            ],
        ])->assertCreated();

        $postedReceipt = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents/'.$receipt->json('data.id').'/post')
            ->assertOk();

        $this->assertDatabaseHas('inventory_balances', [
            'business_id' => $business->id,
            'warehouse_id' => $warehouse->id,
            'item_id' => $item->id,
            'quantity' => '5.000',
            'average_unit_cost' => '160.00',
        ]);
        $this->assertSame('100.00', $postedReceipt->json('data.lines.0.unit_cost'));
        $this->assertSame('200.00', $postedReceipt->json('data.lines.1.unit_cost'));

        $receiptEntry = DB::table('journal_entries')
            ->where('business_id', $business->id)
            ->where('source_type', 'inventory_receipt')
            ->where('source_id', $receipt->json('data.id'))
            ->first();
        $this->assertNotNull($receiptEntry);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $receiptEntry->id,
            'debit' => '800.00',
        ]);

        $issue = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/inventory-documents', [
            'type' => 'issue',
            'warehouse_id' => $warehouse->id,
            'document_date' => now()->toDateString(),
            'lines' => [
                ['item_id' => $item->id, 'quantity' => 1],
                ['item_id' => $item->id, 'quantity' => 1],
            ],
        ])->assertCreated();

        $postedIssue = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents/'.$issue->json('data.id').'/post')
            ->assertOk();
        $this->assertSame('160.00', $postedIssue->json('data.lines.0.unit_cost'));
        $this->assertSame('160.00', $postedIssue->json('data.lines.1.unit_cost'));
        $this->assertDatabaseHas('inventory_balances', [
            'business_id' => $business->id,
            'warehouse_id' => $warehouse->id,
            'item_id' => $item->id,
            'quantity' => '3.000',
            'average_unit_cost' => '160.00',
        ]);

        $issueEntry = DB::table('journal_entries')
            ->where('business_id', $business->id)
            ->where('source_type', 'inventory_issue')
            ->where('source_id', $issue->json('data.id'))
            ->first();
        $this->assertNotNull($issueEntry);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $issueEntry->id,
            'debit' => '320.00',
        ]);
    }


    public function test_draft_inventory_document_can_be_deleted_without_leaving_lines(): void
    {
        $owner = Customer::create(['mobile' => '09121114006', 'username' => 'test-' . md5((string) ('09121114006')), 'status' => 'active']);
        [$business, $warehouse, , $item] = $this->setupBusiness($owner);
        $token = $owner->createToken('inventory-draft-delete-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $draft = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/accounting/inventory-documents', [
            'type' => 'receipt',
            'warehouse_id' => $warehouse->id,
            'document_date' => now()->toDateString(),
            'lines' => [['item_id' => $item->id, 'quantity' => 2, 'unit_cost' => 50]],
        ])->assertCreated();

        $documentId = $draft->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->deleteJson('/api/v1/accounting/inventory-documents/'.$documentId)
            ->assertOk()->assertJsonPath('data.deleted', true);

        $this->assertDatabaseMissing('inventory_documents', ['id' => $documentId]);
        $this->assertDatabaseMissing('inventory_document_lines', ['inventory_document_id' => $documentId]);
    }


    public function test_inventory_card_reconciles_receipt_issue_and_transfer_by_warehouse_and_date(): void
    {
        $owner = Customer::create(['mobile' => '09121114009', 'username' => 'test-' . md5((string) ('09121114009')), 'status' => 'active']);
        [$business, $warehouse, $destination, $item] = $this->setupBusiness($owner);
        $token = $owner->createToken('inventory-card-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];
        $date = now()->toDateString();

        $receipt = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents', [
                'type' => 'receipt', 'warehouse_id' => $warehouse->id, 'document_date' => $date,
                'lines' => [['item_id' => $item->id, 'quantity' => 10, 'unit_cost' => 500]],
            ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents/'.$receipt->json('data.id').'/post')
            ->assertOk();

        $issue = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents', [
                'type' => 'issue', 'warehouse_id' => $warehouse->id, 'document_date' => $date,
                'lines' => [['item_id' => $item->id, 'quantity' => 3]],
            ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents/'.$issue->json('data.id').'/post')
            ->assertOk();

        $transfer = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents', [
                'type' => 'transfer', 'warehouse_id' => $warehouse->id,
                'destination_warehouse_id' => $destination->id, 'document_date' => $date,
                'lines' => [['item_id' => $item->id, 'quantity' => 2]],
            ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/accounting/inventory-documents/'.$transfer->json('data.id').'/post')
            ->assertOk();

        $all = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/items/'.$item->id.'/inventory-card')
            ->assertOk()
            ->assertJsonPath('data.opening_quantity', '0.000')
            ->assertJsonPath('data.total_in', '12.000')
            ->assertJsonPath('data.total_out', '5.000')
            ->assertJsonPath('data.closing_quantity', '7.000');
        $this->assertCount(4, $all->json('data.movements'));

        $source = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/items/'.$item->id.'/inventory-card?warehouse_id='.$warehouse->id)
            ->assertOk()
            ->assertJsonPath('data.total_in', '10.000')
            ->assertJsonPath('data.total_out', '5.000')
            ->assertJsonPath('data.closing_quantity', '5.000');
        $this->assertCount(3, $source->json('data.movements'));

        $tomorrow = now()->addDay()->toDateString();
        $period = $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/accounting/items/'.$item->id.'/inventory-card?from_date='.$tomorrow.'&to_date='.$tomorrow)
            ->assertOk()
            ->assertJsonPath('data.opening_quantity', '7.000')
            ->assertJsonPath('data.total_in', '0.000')
            ->assertJsonPath('data.total_out', '0.000')
            ->assertJsonPath('data.closing_quantity', '7.000');
        $this->assertCount(0, $period->json('data.movements'));
    }


    public function test_inventory_balances_can_be_downloaded_as_a_native_xlsx_workbook(): void
    {
        $owner = Customer::create(['mobile' => '09121114019', 'username' => 'test-' . md5((string) ('09121114019')), 'status' => 'active']);
        [$business, $warehouse, $destination, $item] = $this->setupBusiness($owner);
        $token = $owner->createToken('inventory-balances-xlsx-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        DB::table('inventory_balances')->insert([
            'business_id' => $business->id,
            'warehouse_id' => $warehouse->id,
            'item_id' => $item->id,
            'quantity' => '4.000',
            'average_unit_cost' => '2500.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $export = $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/inventory-balances/export.xlsx')->assertOk();
        $this->assertSame("PK\x03\x04", substr($export->getContent(), 0, 4));
        $this->assertStringContainsString('کالای آزمایشی', $export->getContent());
        $this->assertStringContainsString('10000', $export->getContent());
    }


    public function test_item_and_warehouse_master_data_can_be_downloaded_as_native_xlsx_workbooks(): void
    {
        $owner = Customer::create(['mobile' => '09121114029', 'username' => 'test-' . md5((string) ('09121114029')), 'status' => 'active']);
        [$business, $warehouse, $destination, $item] = $this->setupBusiness($owner);
        $token = $owner->createToken('master-data-xlsx-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $items = $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/items/export.xlsx')->assertOk();
        $this->assertSame("PK\x03\x04", substr($items->getContent(), 0, 4));
        $this->assertStringContainsString('کالای آزمایشی', $items->getContent());

        $warehouses = $this->withToken($token)->withHeaders($headers)
            ->get('/api/v1/accounting/warehouses/export.xlsx')->assertOk();
        $this->assertSame("PK\x03\x04", substr($warehouses->getContent(), 0, 4));
        $this->assertStringContainsString('انبار مرکزی', $warehouses->getContent());
        $this->assertStringContainsString('انبار شعبه', $warehouses->getContent());
    }

}

<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessItem;
use App\Models\BusinessMembership;
use App\Models\BusinessParty;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingInvoiceTest extends TestCase
{
    use RefreshDatabase;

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

}

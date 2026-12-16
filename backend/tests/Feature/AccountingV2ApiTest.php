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

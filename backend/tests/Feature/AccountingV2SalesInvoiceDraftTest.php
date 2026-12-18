<?php

namespace Tests\Feature;

use App\Models\AccountingV2\Item;
use App\Models\AccountingV2\Party;
use App\Services\AccountingV2\SalesInvoiceDraftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountingV2SalesInvoiceDraftTest extends TestCase
{
    use RefreshDatabase;

    private int $businessId;

    protected function setUp(): void
    {
        parent::setUp();

        $customerId = DB::table('customers')->insertGetId([
            'mobile' => '09120000001',
            'full_name' => 'Accounting V2 Test',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->businessId = DB::table('businesses')->insertGetId([
            'owner_customer_id' => $customerId,
            'display_name' => 'Test Business',
            'status' => 'active',
            'timezone' => 'Asia/Tehran',
            'base_currency' => 'IRR',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_it_uses_saved_item_defaults_and_keeps_due_dates_out_of_invoice_header(): void
    {
        $party = $this->party($this->businessId);
        $item = $this->item($this->businessId, 125000, 10);

        $invoice = app(SalesInvoiceDraftService::class)->create($this->businessId, [
            'party_id' => $party->id,
            'invoice_date' => '2026-12-17',
            'settlement_type' => 'cash',
            'lines' => [
                ['item_id' => $item->id, 'quantity' => 2],
            ],
        ]);

        $this->assertSame(1, $invoice->number);
        $this->assertSame('250000.00', $invoice->subtotal);
        $this->assertSame('25000.00', $invoice->tax_total);
        $this->assertSame('275000.00', $invoice->grand_total);
        $this->assertArrayNotHasKey('due_date', $invoice->getAttributes());
        $this->assertSame('125000.00', $invoice->lines->first()->unit_price);
        $this->assertSame('عدد', $invoice->lines->first()->unit_snapshot);
        $this->assertCount(0, $invoice->paymentTerms);
    }

    public function test_it_stores_credit_due_dates_only_as_separate_payment_terms(): void
    {
        $party = $this->party($this->businessId);
        $item = $this->item($this->businessId, 100000, 0);

        $invoice = app(SalesInvoiceDraftService::class)->create($this->businessId, [
            'party_id' => $party->id,
            'invoice_date' => '2026-12-17',
            'settlement_type' => 'credit',
            'lines' => [
                ['item_id' => $item->id, 'quantity' => 1],
            ],
            'payment_terms' => [
                ['due_date' => '2027-01-17', 'amount' => 100000],
            ],
        ]);

        $this->assertSame('100000.00', $invoice->grand_total);
        $this->assertCount(1, $invoice->paymentTerms);
        $this->assertSame('2027-01-17', $invoice->paymentTerms->first()->due_date->format('Y-m-d'));
    }

    public function test_it_rejects_a_party_from_another_business(): void
    {
        $otherCustomerId = DB::table('customers')->insertGetId([
            'mobile' => '09120000002',
            'full_name' => 'Other Owner',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherBusinessId = DB::table('businesses')->insertGetId([
            'owner_customer_id' => $otherCustomerId,
            'display_name' => 'Other Business',
            'status' => 'active',
            'timezone' => 'Asia/Tehran',
            'base_currency' => 'IRR',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $foreignParty = $this->party($otherBusinessId);

        $this->expectException(ValidationException::class);

        app(SalesInvoiceDraftService::class)->create($this->businessId, [
            'party_id' => $foreignParty->id,
            'invoice_date' => '2026-12-17',
            'settlement_type' => 'cash',
            'lines' => [
                ['item_id' => 1, 'quantity' => 1],
            ],
        ]);
    }

    public function test_it_rejects_an_item_from_another_business(): void
    {
        $party = $this->party($this->businessId);
        $otherCustomerId = DB::table('customers')->insertGetId([
            'mobile' => '09120000003',
            'full_name' => 'Third Owner',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherBusinessId = DB::table('businesses')->insertGetId([
            'owner_customer_id' => $otherCustomerId,
            'display_name' => 'Third Business',
            'status' => 'active',
            'timezone' => 'Asia/Tehran',
            'base_currency' => 'IRR',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $foreignItem = $this->item($otherBusinessId, 50000, 0);

        $this->expectException(ValidationException::class);

        app(SalesInvoiceDraftService::class)->create($this->businessId, [
            'party_id' => $party->id,
            'invoice_date' => '2026-12-17',
            'settlement_type' => 'cash',
            'lines' => [
                ['item_id' => $foreignItem->id, 'quantity' => 1],
            ],
        ]);
    }

    public function test_document_numbers_increment_independently_per_business(): void
    {
        $party = $this->party($this->businessId);
        $item = $this->item($this->businessId, 50000, 0);
        $service = app(SalesInvoiceDraftService::class);

        $first = $service->create($this->businessId, [
            'party_id' => $party->id,
            'invoice_date' => '2026-12-17',
            'settlement_type' => 'cash',
            'lines' => [['item_id' => $item->id, 'quantity' => 1]],
        ]);
        $second = $service->create($this->businessId, [
            'party_id' => $party->id,
            'invoice_date' => '2026-12-17',
            'settlement_type' => 'cash',
            'lines' => [['item_id' => $item->id, 'quantity' => 1]],
        ]);

        $this->assertSame(1, $first->number);
        $this->assertSame(2, $second->number);
    }

    public function test_purchase_invoice_uses_supplier_purchase_price_and_separate_payment_terms(): void
    {
        $supplier = Party::query()->create([
            'business_id' => $this->businessId,
            'code' => 1,
            'name' => 'Test Supplier',
            'kind' => 'supplier',
            'is_active' => true,
        ]);
        $item = $this->item($this->businessId, 120000, 0);
        $item->update(['purchase_price' => 85000]);

        $invoice = app(\App\Services\AccountingV2\PurchaseInvoiceDraftService::class)->create($this->businessId, [
            'party_id' => $supplier->id,
            'invoice_date' => '2026-12-17',
            'settlement_type' => 'credit',
            'lines' => [
                ['item_id' => $item->id, 'quantity' => 3],
            ],
            'payment_terms' => [
                ['due_date' => '2027-01-17', 'amount' => 255000],
            ],
        ]);

        $this->assertSame(1, $invoice->number);
        $this->assertSame('255000.00', $invoice->grand_total);
        $this->assertSame('85000.00', $invoice->lines->first()->unit_price);
        $this->assertArrayNotHasKey('due_date', $invoice->getAttributes());
        $this->assertCount(1, $invoice->paymentTerms);
    }

    public function test_isolated_dark_workspace_preview_renders(): void
    {
        $this->get('/accounting/workspace-v2-preview')
            ->assertOk()
            ->assertSee('داشبورد جامع حسابداری و مالی')
            ->assertSee('صدور فاکتور فروش')
            ->assertSee('مدیریت عملیات')
            ->assertSee('گزارش‌های مدیریتی و تجاری')
            ->assertSee('ورود و خروج کالا')
            ->assertSee('تنظیمات');
    }

    public function test_price_override_requires_owner_admin_or_explicit_permission(): void
    {
        $request = \Illuminate\Http\Request::create('/');
        $membership = (object) ['role' => 'accountant', 'permissions' => []];
        $request->attributes->set('business_membership', $membership);
        $access = app(\App\Services\AccountingV2\AccessService::class);

        $this->assertFalse($access->canOverrideItemPricing($request));

        $membership->permissions = ['accounting_v2' => ['price_override' => true]];
        $this->assertTrue($access->canOverrideItemPricing($request));

        $membership->role = 'owner';
        $membership->permissions = [];
        $this->assertTrue($access->canOverrideItemPricing($request));
    }

    public function test_sales_invoice_draft_can_be_edited_without_changing_its_number(): void
    {
        $party = $this->party($this->businessId);
        $item = $this->item($this->businessId, 120000, 9);
        $service = app(\App\Services\AccountingV2\SalesInvoiceDraftService::class);

        $draft = $service->create($this->businessId, [
            'party_id' => $party->id,
            'invoice_date' => '2026-12-17',
            'settlement_type' => 'cash',
            'lines' => [['item_id' => $item->id, 'quantity' => 1]],
        ]);

        $updated = $service->update($this->businessId, $draft->id, [
            'party_id' => $party->id,
            'invoice_date' => '2026-12-18',
            'settlement_type' => 'credit',
            'lines' => [['item_id' => $item->id, 'quantity' => 2, 'unit_price' => 110000]],
            'payment_terms' => [['due_date' => '2027-01-18', 'amount' => 239800]],
        ]);

        $this->assertSame($draft->number, $updated->number);
        $this->assertSame('2026-12-18', $updated->invoice_date->format('Y-m-d'));
        $this->assertSame('239800.00', $updated->grand_total);
        $this->assertSame('110000.00', $updated->lines->first()->unit_price);
        $this->assertCount(1, $updated->paymentTerms);
    }

    private function party(int $businessId): Party
    {
        return Party::query()->create([
            'business_id' => $businessId,
            'code' => 1,
            'name' => 'Test Customer',
            'kind' => 'customer',
            'is_active' => true,
        ]);
    }

    private function item(int $businessId, int $salePrice, float $taxRate): Item
    {
        return Item::query()->create([
            'business_id' => $businessId,
            'code' => 1,
            'name' => 'Test Item',
            'kind' => 'goods',
            'unit' => 'عدد',
            'sale_price' => $salePrice,
            'purchase_price' => 0,
            'tax_rate' => $taxRate,
            'tracks_inventory' => true,
            'is_active' => true,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BusinessWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_an_isolated_accounting_business_workspace(): void
    {
        $customer = Customer::create(['mobile' => '09121110001', 'username' => 'test-' . md5((string) ('09121110001')), 'status' => 'active']);
        $token = $customer->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/businesses', [
            'display_name' => 'فروشگاه آزمایشی',
            'legal_name' => 'شرکت آزمایشی',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.display_name', 'فروشگاه آزمایشی')
            ->assertJsonPath('data.memberships.0.role', 'owner')
            ->assertJsonPath('data.entitlements.0.module_key', 'accounting_web')
            ->assertJsonPath('data.entitlements.0.status', 'trial');

        $this->assertDatabaseHas('business_sequences', [
            'business_id' => $response->json('data.id'),
            'sequence_key' => 'sales_invoice',
            'next_value' => 1,
        ]);

        $this->assertDatabaseHas('business_warehouses', [
            'business_id' => $response->json('data.id'),
            'code' => 1,
            'name' => 'انبار اصلی',
            'is_default' => true,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('business_sequences', [
            'business_id' => $response->json('data.id'),
            'sequence_key' => 'warehouse',
            'next_value' => 2,
        ]);
        $this->assertDatabaseHas('business_sequences', [
            'business_id' => $response->json('data.id'),
            'sequence_key' => 'cash_account',
            'next_value' => 1,
        ]);
        $this->assertDatabaseHas('business_accounts', [
            'business_id' => $response->json('data.id'),
            'code' => '3100',
            'name' => 'سرمایه و مانده افتتاحیه صندوق و بانک',
            'is_system' => true,
            'allow_posting' => true,
        ]);
        $this->assertDatabaseHas('business_accounts', [
            'business_id' => $response->json('data.id'),
            'code' => '1100',
            'name' => 'حساب‌های دریافتنی',
            'is_system' => true,
            'allow_posting' => true,
        ]);
    }

    public function test_business_context_rejects_a_customer_without_membership(): void
    {
        $owner = Customer::create(['mobile' => '09121110002', 'username' => 'test-' . md5((string) ('09121110002')), 'status' => 'active']);
        $outsider = Customer::create(['mobile' => '09121110003', 'username' => 'test-' . md5((string) ('09121110003')), 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'کسب‌وکار خصوصی',
            'status' => 'active',
        ]);
        $token = $outsider->createToken('outsider')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/businesses/'.$business->id)
            ->assertNotFound()
            ->assertJsonPath('error.code', 'BUSINESS_NOT_FOUND');
    }

    public function test_customer_can_only_list_businesses_where_they_are_an_active_member(): void
    {
        $customer = Customer::create(['mobile' => '09121110004', 'username' => 'test-' . md5((string) ('09121110004')), 'status' => 'active']);
        $other = Customer::create(['mobile' => '09121110005', 'username' => 'test-' . md5((string) ('09121110005')), 'status' => 'active']);
        $token = $customer->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/businesses', [
            'display_name' => 'کسب‌وکار من',
        ])->assertCreated();

        Business::create([
            'owner_customer_id' => $other->id,
            'display_name' => 'کسب‌وکار دیگران',
            'status' => 'active',
        ]);

        $this->withToken($token)->getJson('/api/v1/businesses')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.display_name', 'کسب‌وکار من');
    }

    public function test_business_owner_can_update_business_profile_and_accounting_settings(): void
    {
        $customer = Customer::create(['mobile' => '09121110006', 'username' => 'test-' . md5((string) ('09121110006')), 'status' => 'active']);
        $token = $customer->createToken('settings-test')->plainTextToken;
        $business = Business::create([
            'owner_customer_id' => $customer->id,
            'display_name' => 'فروشگاه قبلی',
            'status' => 'active',
            'timezone' => 'Asia/Tehran',
            'base_currency' => 'IRR',
        ]);
        $business->memberships()->create([
            'customer_id' => $customer->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->withToken($token)
            ->withHeader('X-Business-Id', (string) $business->id)
            ->patchJson('/api/v1/businesses/'.$business->id, [
                'display_name' => 'فروشگاه جدید',
                'legal_name' => 'شرکت نمونه',
                'timezone' => 'Asia/Tehran',
                'base_currency' => 'IRT',
                'settings' => [
                    'national_id' => '1234567890',
                    'tax_enabled' => true,
                    'default_tax_rate' => 10,
                    'invoice_prefix' => 'BAR',
                    'document_header_name' => 'باراک مد',
                    'document_subtitle' => 'فروش مستقیم از تولیدی',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.display_name', 'فروشگاه جدید')
            ->assertJsonPath('data.base_currency', 'IRT')
            ->assertJsonPath('data.settings.national_id', '1234567890')
            ->assertJsonPath('data.settings.tax_enabled', true)
            ->assertJsonPath('data.settings.invoice_prefix', 'BAR')
            ->assertJsonPath('data.settings.document_header_name', 'باراک مد')
            ->assertJsonPath('data.settings.document_subtitle', 'فروش مستقیم از تولیدی');

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'display_name' => 'فروشگاه جدید',
            'base_currency' => 'IRT',
        ]);
    }

    public function test_non_manager_cannot_update_business_settings(): void
    {
        $owner = Customer::create(['mobile' => '09121110007', 'username' => 'test-' . md5((string) ('09121110007')), 'status' => 'active']);
        $member = Customer::create(['mobile' => '09121110008', 'username' => 'test-' . md5((string) ('09121110008')), 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'فضای مشترک',
            'status' => 'active',
        ]);
        $business->memberships()->create([
            'customer_id' => $member->id,
            'role' => 'viewer',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        $token = $member->createToken('viewer')->plainTextToken;

        $this->withToken($token)
            ->withHeader('X-Business-Id', (string) $business->id)
            ->patchJson('/api/v1/businesses/'.$business->id, [
                'display_name' => 'تغییر غیرمجاز',
                'timezone' => 'Asia/Tehran',
                'base_currency' => 'IRR',
            ])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'BUSINESS_SETTINGS_FORBIDDEN');
    }


    public function test_business_owner_can_upload_and_process_a_document_logo(): void
    {
        Storage::fake('local');

        $customer = Customer::create(['mobile' => '09121110009', 'username' => 'test-' . md5((string) ('09121110009')), 'status' => 'active']);
        $token = $customer->createToken('branding-test')->plainTextToken;
        $business = Business::create([
            'owner_customer_id' => $customer->id,
            'display_name' => 'کسب‌وکار دارای سربرگ',
            'status' => 'active',
            'timezone' => 'Asia/Tehran',
            'base_currency' => 'IRR',
        ]);
        $business->memberships()->create([
            'customer_id' => $customer->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $response = $this->withToken($token)
            ->withHeader('X-Business-Id', (string) $business->id)
            ->post('/api/v1/businesses/'.$business->id.'/branding/logo', [
                'file' => UploadedFile::fake()->image('logo.png', 320, 120),
            ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('data.asset', 'logo')
            ->assertJsonPath('data.width', 1200)
            ->assertJsonPath('data.height', 400);

        $path = $response->json('data.business.settings.logo_path');
        $this->assertIsString($path);
        $this->assertFileExists(public_path($path));
        $this->assertStringEndsWith('.png', $path);

        File::deleteDirectory(public_path('accounting-assets/'.$business->id));
    }


}

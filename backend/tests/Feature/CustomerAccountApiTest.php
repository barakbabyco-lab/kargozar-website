<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerAccountApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_save_name_or_skip_the_first_login_prompt(): void
    {
        $customer = Customer::create(['mobile' => '09120000011', 'status' => 'active']);
        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.needs_name_prompt', true);

        $this->actingAs($customer, 'sanctum')
            ->patchJson('/api/v1/me/profile', [
                'first_name' => 'حسین',
                'last_name' => 'کشوری',
            ])
            ->assertOk()
            ->assertJsonPath('data.full_name', 'حسین کشوری')
            ->assertJsonPath('data.display_name', 'حسین کشوری');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'full_name' => 'حسین کشوری',
        ]);
    }

    public function test_skipping_name_prompt_uses_mobile_as_display_name_and_does_not_repeat_prompt(): void
    {
        $customer = Customer::create(['mobile' => '09120000012', 'status' => 'active']);

        $this->actingAs($customer, 'sanctum')
            ->patchJson('/api/v1/me/profile', [
                'first_name' => '',
                'last_name' => '',
            ])
            ->assertOk()
            ->assertJsonPath('data.full_name', null)
            ->assertJsonPath('data.display_name', '09120000012');

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.needs_name_prompt', false);
    }

    public function test_customer_can_upload_unlimited_private_documents_and_cannot_access_another_customers_file(): void
    {
        Storage::fake('local');
        $owner = Customer::create(['mobile' => '09120000013', 'status' => 'active']);
        $other = Customer::create(['mobile' => '09120000014', 'status' => 'active']);

        $response = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/v1/me/documents', [
                'file' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'),
                'category' => 'business',
            ])
            ->assertCreated()
            ->assertJsonPath('data.category', 'business');

        $documentId = (int) $response->json('data.id');

        $this->actingAs($owner, 'sanctum')
            ->get('/api/v1/me/documents/'.$documentId.'/download')
            ->assertOk();

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/v1/me/documents')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($other, 'sanctum')
            ->get('/api/v1/me/documents/'.$documentId.'/download')
            ->assertNotFound();
    }
}

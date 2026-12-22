<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_save_name_and_read_their_account_profile(): void
    {
        $customer = Customer::create(['mobile' => '09120000011', 'status' => 'active']);
        $token = $customer->createToken('test')->plainTextToken;

        $this->withToken($token)->patchJson('/api/v1/me/profile', [
            'first_name' => 'حسین',
            'last_name' => 'کشوری',
        ])->assertOk()->assertJsonPath('data.full_name', 'حسین کشوری');

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.full_name', 'حسین کشوری')
            ->assertJsonPath('data.mobile', '09120000011');
    }

    public function test_customer_documents_are_private_and_can_be_uploaded_without_a_count_limit(): void
    {
        Storage::fake('local');
        $owner = Customer::create(['mobile' => '09120000012', 'status' => 'active']);
        $other = Customer::create(['mobile' => '09120000013', 'status' => 'active']);
        $ownerToken = $owner->createToken('owner')->plainTextToken;
        $otherToken = $other->createToken('other')->plainTextToken;

        foreach (['one.pdf', 'two.pdf', 'three.pdf'] as $index => $name) {
            $types = ['national_id_front', 'national_id_back', 'birth_certificate'];
            $this->withToken($ownerToken)
                ->postJson('/api/v1/me/documents', [
                    'document' => UploadedFile::fake()->create($name, 20, 'application/pdf'),
                    'document_type' => $types[$index],
                ])->assertCreated()
                ->assertJsonPath('data.document_type', $types[$index]);
        }

        $this->withToken($ownerToken)->getJson('/api/v1/me/documents')
            ->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.document_type', 'birth_certificate');

        $this->actingAs($other, 'sanctum')->getJson('/api/v1/me/documents')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }


    public function test_customer_can_skip_name_prompt_and_the_choice_is_persisted(): void
    {
        $customer = Customer::create(['mobile' => '09120000015', 'status' => 'active']);
        $token = $customer->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.name_prompted', false);

        $this->withToken($token)->patchJson('/api/v1/me/profile', [
            'skip_name_prompt' => true,
        ])->assertOk()
            ->assertJsonPath('data.name_prompted', true);

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.name_prompted', true);
    }

    public function test_customer_name_is_validated(): void
    {
        $customer = Customer::create(['mobile' => '09120000014', 'status' => 'active']);
        $token = $customer->createToken('test')->plainTextToken;

        $this->withToken($token)->patchJson('/api/v1/me/profile', [
            'first_name' => 'ح',
            'last_name' => '',
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }
}

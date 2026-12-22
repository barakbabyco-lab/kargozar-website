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
        $customer = Customer::create(['mobile' => '09120000011', 'username' => 'user-1', 'status' => 'active']);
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
        $owner = Customer::create(['mobile' => '09120000012', 'username' => 'user-2', 'status' => 'active']);
        $other = Customer::create(['mobile' => '09120000013', 'username' => 'user-3', 'status' => 'active']);
        $ownerToken = $owner->createToken('owner')->plainTextToken;
        $otherToken = $other->createToken('other')->plainTextToken;

        $uploads = [
            ['one.pdf', 'national_id_front'],
            ['two.pdf', 'national_id_back'],
            ['receipt.pdf', 'national_id_receipt'],
            ['birth.pdf', 'birth_certificate'],
            ['ownership.pdf', 'ownership'],
            ['other-one.pdf', 'other_1'],
            ['other-two.pdf', 'other_2'],
            ['other-three.pdf', 'other_3'],
            ['replacement-front.pdf', 'national_id_front'],
        ];

        foreach ($uploads as [$name, $type]) {
            $this->withToken($ownerToken)
                ->postJson('/api/v1/me/documents', [
                    'document' => UploadedFile::fake()->create($name, 20, 'application/pdf'),
                    'document_type' => $type,
                ])->assertCreated()
                ->assertJsonPath('data.document_type', $type);
        }

        $this->withToken($ownerToken)->getJson('/api/v1/me/documents')
            ->assertOk()->assertJsonCount(9, 'data')
            ->assertJsonPath('data.0.document_type', 'national_id_front')
            ->assertJsonPath('data.0.name', 'replacement-front.pdf');

        $this->actingAs($other, 'sanctum')->getJson('/api/v1/me/documents')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }


    public function test_customer_can_skip_name_prompt_and_the_choice_is_persisted(): void
    {
        $customer = Customer::create(['mobile' => '09120000015', 'username' => 'user-4', 'status' => 'active']);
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
        $customer = Customer::create(['mobile' => '09120000014', 'username' => 'user-5', 'status' => 'active']);
        $token = $customer->createToken('test')->plainTextToken;

        $this->withToken($token)->patchJson('/api/v1/me/profile', [
            'first_name' => 'ح',
            'last_name' => '',
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_customer_can_save_and_read_all_profile_fields_with_mobile_read_only(): void
    {
        $customer = Customer::create(['mobile' => '09120000016', 'username' => 'user-6', 'status' => 'active']);
        $token = $customer->createToken('test')->plainTextToken;

        $this->withToken($token)->patchJson('/api/v1/me/profile', [
            'first_name' => 'حسین',
            'last_name' => 'کشوری',
            'father_name' => 'علی',
            'birth_date' => '1362/11/20',
            'place_of_issue' => 'تهران',
            'identity_number' => '۱۲۳۴۵۶',
            'national_code' => '۰۰۰۰۰۰۰۰۰۰',
            'email' => 'customer@example.com',
            'postal_address' => 'تهران، خیابان نمونه، پلاک ۱',
            'postal_code' => '۱۲۳۴۵۶۷۸۹۰',
            'secondary_phone_1' => '02112345678',
            'secondary_phone_2' => '09121112233',
            'mobile' => '09129999999',
        ])->assertUnprocessable();

        $this->withToken($token)->patchJson('/api/v1/me/profile', [
            'first_name' => 'حسین',
            'last_name' => 'کشوری',
            'father_name' => 'علی',
            'birth_date' => '1362/11/20',
            'place_of_issue' => 'تهران',
            'identity_number' => '123456',
            'email' => 'customer@example.com',
            'postal_address' => 'تهران، خیابان نمونه، پلاک ۱',
            'postal_code' => '1234567890',
            'secondary_phone_1' => '02112345678',
            'secondary_phone_2' => '09121112233',
            'mobile' => '09129999999',
        ])->assertOk()->assertJsonPath('data.full_name', 'حسین کشوری');

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.profile_schema_version', 1)
            ->assertJsonPath('data.father_name', 'علی')
            ->assertJsonPath('data.birth_date', '1362/11/20')
            ->assertJsonPath('data.mobile', '09120000016')
            ->assertJsonPath('data.postal_code', '1234567890');
    }

    public function test_customer_profile_rejects_invalid_national_code_and_postal_code(): void
    {
        $customer = Customer::create(['mobile' => '09120000017', 'username' => 'user-7', 'status' => 'active']);
        $token = $customer->createToken('test')->plainTextToken;

        $this->withToken($token)->patchJson('/api/v1/me/profile', [
            'first_name' => 'حسین',
            'last_name' => 'کشوری',
            'national_code' => '1234567890',
            'postal_code' => '12345',
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }


    public function test_customer_must_register_a_unique_username_before_using_the_account(): void
    {
        $customer = Customer::create(['mobile' => '09120000021', 'status' => 'active']);
        $token = $customer->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.username', null)
            ->assertJsonPath('data.username_required', true);

        $this->withToken($token)->getJson('/api/v1/me/documents')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'USERNAME_REQUIRED');

        $this->withToken($token)->postJson('/api/v1/me/username', [
            'username' => 'حسین_کشوری',
        ])->assertOk()
            ->assertJsonPath('data.username', 'حسین_کشوری')
            ->assertJsonPath('data.username_required', false);

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.username', 'حسین_کشوری')
            ->assertJsonPath('data.username_required', false);

        $this->withToken($token)->getJson('/api/v1/me/documents')
            ->assertOk();
    }

    public function test_customer_username_must_be_valid_unique_and_is_set_only_once(): void
    {
        Customer::create(['mobile' => '09120000022', 'username' => 'unique-user', 'status' => 'active']);
        $customer = Customer::create(['mobile' => '09120000023', 'status' => 'active']);
        $token = $customer->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/me/username', [
            'username' => 'ab',
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $this->withToken($token)->postJson('/api/v1/me/username', [
            'username' => 'unique-user',
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $this->withToken($token)->postJson('/api/v1/me/username', [
            'username' => 'fresh-user',
        ])->assertOk();

        $this->withToken($token)->postJson('/api/v1/me/username', [
            'username' => 'another-user',
        ])->assertStatus(409)
            ->assertJsonPath('error.code', 'USERNAME_ALREADY_SET');
    }

}

<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServiceRequestDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_attach_a_permit_and_only_the_customer_can_download_it(): void
    {
        Storage::fake('local');

        $customer = Customer::create(['mobile' => '09120000021', 'username' => 'test-0021', 'status' => 'active']);
        $other = Customer::create(['mobile' => '09120000022', 'username' => 'test-0022', 'status' => 'active']);
        $category = ServiceCategory::create([
            'name' => 'آزمایشی',
            'slug' => 'test-category',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'خدمت آزمایشی',
            'slug' => 'test-service',
            'description' => 'تست',
            'requirements' => [],
            'estimated_days' => 2,
            'base_price' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $serviceRequest = ServiceRequest::create([
            'public_id' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'tracking_code' => 'KG-DELIVERABLE21',
            'status' => 'completed',
            'currency' => 'IRR',
        ]);
        $staff = StaffUser::create([
            'name' => 'کارشناس تست',
            'email' => 'deliverable-test@example.com',
            'mobile' => '09120000023',
            'password' => 'test-password',
            'role' => 'expert',
            'is_active' => true,
        ]);
        $staffToken = $staff->createToken('test')->plainTextToken;
        $customerToken = $customer->createToken('customer')->plainTextToken;
        $otherToken = $other->createToken('other')->plainTextToken;

        $upload = $this->withToken($staffToken)->postJson(
            '/api/v1/staff/service-requests/'.$serviceRequest->tracking_code.'/documents',
            [
                'document' => UploadedFile::fake()->create('permit.pdf', 20, 'application/pdf'),
                'category' => 'permit',
            ],
        );

        $upload->assertCreated()->assertJsonPath('data.category', 'permit');

        $list = $this->actingAs($customer, 'sanctum')->getJson('/api/v1/me/service-requests');
        $list->assertOk()->assertJsonPath('data.0.documents.0.name', 'permit.pdf');

        $documentId = $list->json('data.0.documents.0.id');
        $this->actingAs($customer, 'sanctum')
            ->get('/api/v1/me/service-requests/'.$serviceRequest->tracking_code.'/documents/'.$documentId)
            ->assertOk();

        $this->actingAs($other, 'sanctum')
            ->get('/api/v1/me/service-requests/'.$serviceRequest->tracking_code.'/documents/'.$documentId)
            ->assertNotFound();
    }
}

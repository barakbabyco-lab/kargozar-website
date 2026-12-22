<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use App\Services\Accounting\BusinessSequenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BusinessSequenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sequence_numbers_are_independent_for_each_business(): void
    {
        $owner = Customer::create(['mobile' => '09121110006', 'username' => 'test-' . md5((string) ('09121110006')), 'status' => 'active']);
        $first = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'شرکت اول',
            'status' => 'active',
        ]);
        $second = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'شرکت دوم',
            'status' => 'active',
        ]);

        foreach ([$first, $second] as $business) {
            DB::table('business_sequences')->insert([
                'business_id' => $business->id,
                'sequence_key' => 'sales_invoice',
                'next_value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $service = app(BusinessSequenceService::class);

        $this->assertSame(1, DB::transaction(fn () => $service->next($first->id, 'sales_invoice')));
        $this->assertSame(2, DB::transaction(fn () => $service->next($first->id, 'sales_invoice')));
        $this->assertSame(1, DB::transaction(fn () => $service->next($second->id, 'sales_invoice')));
    }

    public function test_sequence_service_rejects_an_uninitialized_sequence(): void
    {
        $owner = Customer::create(['mobile' => '09121110007', 'username' => 'test-' . md5((string) ('09121110007')), 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => 'شرکت سوم',
            'status' => 'active',
        ]);

        $this->expectException(\RuntimeException::class);
        app(BusinessSequenceService::class)->next($business->id, 'sales_invoice');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollEmployeeItemAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function context(string $mobile): array
    {
        $owner = Customer::create(['mobile' => $mobile, 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'Payroll Assignment', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        return [$business, $owner->createToken('payroll-assignment-test')->plainTextToken];
    }

    private function employee(string $token, int $businessId): int
    {
        return (int) $this->withToken($token)->withHeaders(['X-Business-Id' => (string) $businessId])
            ->postJson('/api/v1/payroll/employees', ['first_name' => 'سارا', 'last_name' => 'احمدی'])
            ->assertCreated()->json('data.id');
    }

    private function item(string $token, int $businessId, string $title): int
    {
        $this->app['auth']->forgetGuards();
        return (int) $this->withToken($token)->withHeaders(['X-Business-Id' => (string) $businessId])
            ->postJson('/api/v1/payroll/items', ['title' => $title, 'item_type' => 'earning', 'calculation_method' => 'fixed'])
            ->assertCreated()->json('data.id');
    }

    public function test_employee_specific_item_assignment_can_be_approved_and_overlaps_are_blocked(): void
    {
        [$business, $token] = $this->context('09125550401');
        $employeeId = $this->employee($token, $business->id);
        $itemId = $this->item($token, $business->id, 'حق مسکن اختصاصی');
        $headers = ['X-Business-Id' => (string) $business->id];
        $payload = [
            'payroll_item_id' => $itemId,
            'calculation_source' => 'manual_amount',
            'amount' => 12000000,
            'frequency' => 'monthly',
            'effective_from' => '2027-01-01',
            'effective_until' => '2027-06-30',
        ];

        $first = $this->withToken($token)->withHeaders($headers)
            ->postJson("/api/v1/payroll/employees/{$employeeId}/item-assignments", $payload)
            ->assertCreated()->assertJsonPath('data.status', 'draft');
        $assignmentId = (int) $first->json('data.id');

        $this->withToken($token)->withHeaders($headers)
            ->postJson("/api/v1/payroll/employees/{$employeeId}/item-assignments/{$assignmentId}/approve")
            ->assertOk()->assertJsonPath('data.status', 'approved');

        $payload['effective_from'] = '2027-06-01';
        $payload['effective_until'] = '2027-12-31';
        $second = $this->withToken($token)->withHeaders($headers)
            ->postJson("/api/v1/payroll/employees/{$employeeId}/item-assignments", $payload)
            ->assertCreated();
        $this->withToken($token)->withHeaders($headers)
            ->postJson("/api/v1/payroll/employees/{$employeeId}/item-assignments/".$second->json('data.id')."/approve")
            ->assertUnprocessable()->assertJsonPath('error.code', 'ASSIGNMENT_DATE_OVERLAP');

        $this->withToken($token)->withHeaders($headers)
            ->getJson("/api/v1/payroll/employees/{$employeeId}/item-assignments")
            ->assertOk()->assertJsonCount(2, 'data.data');
    }

    public function test_assignment_cannot_reference_another_business_payroll_item(): void
    {
        [$businessA, $tokenA] = $this->context('09125550402');
        $owner = Customer::where('mobile', '09125550402')->firstOrFail();
        $businessB = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'Second Payroll Business', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $businessB->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        $employeeId = $this->employee($tokenA, $businessA->id);
        $foreignItemId = $this->item($tokenA, $businessB->id, 'آیتم کسب‌وکار دیگر');

        $this->withToken($tokenA)->withHeaders(['X-Business-Id' => (string) $businessA->id])
            ->postJson("/api/v1/payroll/employees/{$employeeId}/item-assignments", [
                'payroll_item_id' => $foreignItemId,
                'calculation_source' => 'manual_amount',
                'amount' => 5000000,
                'frequency' => 'monthly',
                'effective_from' => '2027-01-01',
            ])->assertUnprocessable();
    }
}

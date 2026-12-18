<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollPersonnelOrderTest extends TestCase
{
    use RefreshDatabase;

    private function context(string $mobile): array
    {
        $owner = Customer::create(['mobile' => $mobile, 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'Payroll Orders', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        return [$business, $owner->createToken('payroll-order-test')->plainTextToken];
    }

    public function test_personnel_order_is_numbered_and_requires_draft_before_approval(): void
    {
        [$business, $token] = $this->context('09125550101');
        $headers = ['X-Business-Id' => (string) $business->id];
        $employee = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/employees', [
            'first_name' => 'سارا', 'last_name' => 'حسینی',
        ])->assertCreated();
        $employeeId = (int) $employee->json('data.id');

        $order = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/personnel-orders', [
            'employee_id' => $employeeId,
            'order_type' => 'salary_change',
            'issue_date' => '2026-12-18',
            'effective_date' => '2027-01-01',
            'changes' => ['base_salary' => 250000000, 'job_title' => 'کارشناس'],
        ])->assertCreated()
            ->assertJsonPath('data.order_number', 'ORD-000001')
            ->assertJsonPath('data.status', 'draft');
        $orderId = (int) $order->json('data.id');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/payroll/personnel-orders/'.$orderId.'/approve')
            ->assertOk()->assertJsonPath('data.status', 'approved');

        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/payroll/personnel-orders/'.$orderId.'/approve')
            ->assertStatus(409)->assertJsonPath('error.code', 'ORDER_NOT_DRAFT');
    }

    public function test_personnel_order_cannot_reference_employee_from_another_business(): void
    {
        [$businessA, $tokenA] = $this->context('09125550102');
        [$businessB, $tokenB] = $this->context('09125550103');
        $employee = $this->withToken($tokenA)->withHeaders(['X-Business-Id' => (string) $businessA->id])
            ->postJson('/api/v1/payroll/employees', ['first_name' => 'علی', 'last_name' => 'رضایی'])
            ->assertCreated();
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenB)->withHeaders(['X-Business-Id' => (string) $businessB->id])
            ->postJson('/api/v1/payroll/personnel-orders', [
                'employee_id' => $employee->json('data.id'),
                'issue_date' => '2026-12-18',
                'effective_date' => '2026-12-18',
                'changes' => ['job_title' => 'مدیر'],
            ])->assertNotFound()->assertJsonPath('error.code', 'EMPLOYEE_NOT_FOUND');
    }
}

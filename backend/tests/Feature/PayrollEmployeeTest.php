<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollEmployeeTest extends TestCase
{
    use RefreshDatabase;

    private function businessWithToken(string $mobile, string $name): array
    {
        $owner = Customer::create(['mobile' => $mobile, 'status' => 'active']);
        $business = Business::create([
            'owner_customer_id' => $owner->id,
            'display_name' => $name,
            'status' => 'active',
        ]);
        BusinessMembership::create([
            'business_id' => $business->id,
            'customer_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        return [$business, $owner->createToken('payroll-test')->plainTextToken];
    }

    public function test_owner_can_create_and_update_employee_with_server_generated_code(): void
    {
        [$business, $token] = $this->businessWithToken('09125550001', 'Payroll A');
        $headers = ['X-Business-Id' => (string) $business->id];

        $created = $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/payroll/employees', [
                'first_name' => 'علی',
                'last_name' => 'رضایی',
                'national_id' => '0012345678',
                'employment_type' => 'piece_rate',
                'hire_date' => '2026-01-01',
                'employee_code' => 'CLIENT-CODE',
            ])
            ->assertCreated()
            ->assertJsonPath('data.employee_code', 'EMP-000001')
            ->assertJsonPath('data.employment_type', 'piece_rate');

        $employeeId = (int) $created->json('data.id');
        $this->withToken($token)->withHeaders($headers)
            ->postJson('/api/v1/payroll/employees', [
                'first_name' => 'مینا',
                'last_name' => 'احمدی',
            ])
            ->assertCreated()
            ->assertJsonPath('data.employee_code', 'EMP-000002');

        $this->withToken($token)->withHeaders($headers)
            ->putJson('/api/v1/payroll/employees/'.$employeeId, [
                'job_title' => 'سرپرست تولید',
                'department' => 'تولید',
            ])
            ->assertOk()
            ->assertJsonPath('data.job_title', 'سرپرست تولید')
            ->assertJsonPath('data.employee_code', 'EMP-000001');

        $this->withToken($token)->withHeaders($headers)
            ->getJson('/api/v1/payroll/employees?q=رضایی')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $employeeId);
    }

    public function test_payroll_employee_records_are_isolated_between_businesses(): void
    {
        [$businessA, $tokenA] = $this->businessWithToken('09125550002', 'Payroll A');
        [$businessB, $tokenB] = $this->businessWithToken('09125550003', 'Payroll B');

        $created = $this->withToken($tokenA)->withHeaders(['X-Business-Id' => (string) $businessA->id])
            ->postJson('/api/v1/payroll/employees', [
                'first_name' => 'حسن',
                'last_name' => 'محمدی',
            ])->assertCreated();
        $employeeId = (int) $created->json('data.id');

        $this->withToken($tokenB)->withHeaders(['X-Business-Id' => (string) $businessB->id])
            ->getJson('/api/v1/payroll/employees/'.$employeeId)
            ->assertNotFound();

        $this->withToken($tokenB)->withHeaders(['X-Business-Id' => (string) $businessB->id])
            ->putJson('/api/v1/payroll/employees/'.$employeeId, ['job_title' => 'غیرمجاز'])
            ->assertNotFound();
    }

    public function test_employee_code_and_business_id_cannot_be_supplied_by_client(): void
    {
        [$business, $token] = $this->businessWithToken('09125550004', 'Payroll A');
        $this->withToken($token)->withHeaders(['X-Business-Id' => (string) $business->id])
            ->postJson('/api/v1/payroll/employees', [
                'first_name' => 'رضا',
                'last_name' => 'کریمی',
                'employee_code' => 'EMP-999999',
                'business_id' => $business->id,
            ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_national_id_is_unique_inside_a_business(): void
    {
        [$business, $token] = $this->businessWithToken('09125550005', 'Payroll A');
        $headers = ['X-Business-Id' => (string) $business->id];
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/employees', [
            'first_name' => 'نفر',
            'last_name' => 'اول',
            'national_id' => '1234567890',
        ])->assertCreated();

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/employees', [
            'first_name' => 'نفر',
            'last_name' => 'دوم',
            'national_id' => '1234567890',
        ])->assertUnprocessable();
    }
}

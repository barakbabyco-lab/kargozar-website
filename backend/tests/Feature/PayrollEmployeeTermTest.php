<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollEmployeeTermTest extends TestCase
{
    use RefreshDatabase;

    private function context(): array
    {
        $owner = Customer::create(['mobile' => '09125550301', 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'Payroll Terms', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        return [$business, $owner->createToken('payroll-term-test')->plainTextToken];
    }

    public function test_employee_terms_are_effective_dated_and_approved_terms_cannot_overlap(): void
    {
        [$business, $token] = $this->context();
        $headers = ['X-Business-Id' => (string) $business->id];
        $employee = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/employees', [
            'first_name' => 'مینا', 'last_name' => 'محمدی',
        ])->assertCreated();
        $employeeId = (int) $employee->json('data.id');

        $first = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/employees/{$employeeId}/terms", [
            'contract_type' => 'fixed_term',
            'wage_basis' => 'monthly',
            'base_salary' => 180000000,
            'standard_minutes_monthly' => 10560,
            'overtime_multiplier' => 1.4,
            'effective_from' => '2027-01-01',
            'effective_until' => '2027-06-30',
        ])->assertCreated()->assertJsonPath('data.status', 'draft');
        $termId = (int) $first->json('data.id');

        $this->withToken($token)->withHeaders($headers)
            ->postJson("/api/v1/payroll/employees/{$employeeId}/terms/{$termId}/approve")
            ->assertOk()->assertJsonPath('data.status', 'approved');

        $second = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/employees/{$employeeId}/terms", [
            'contract_type' => 'fixed_term',
            'wage_basis' => 'monthly',
            'base_salary' => 200000000,
            'effective_from' => '2027-06-01',
            'effective_until' => '2027-12-31',
        ])->assertCreated();
        $secondId = (int) $second->json('data.id');

        $this->withToken($token)->withHeaders($headers)
            ->postJson("/api/v1/payroll/employees/{$employeeId}/terms/{$secondId}/approve")
            ->assertUnprocessable()->assertJsonPath('error.code', 'TERM_DATE_OVERLAP');
    }

    public function test_monthly_terms_require_a_base_salary(): void
    {
        [$business, $token] = $this->context();
        $headers = ['X-Business-Id' => (string) $business->id];
        $employee = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/employees', [
            'first_name' => 'رضا', 'last_name' => 'کاظمی',
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/employees/'.$employee->json('data.id').'/terms', [
            'contract_type' => 'permanent',
            'wage_basis' => 'monthly',
            'effective_from' => '2027-01-01',
        ])->assertUnprocessable();
    }
}

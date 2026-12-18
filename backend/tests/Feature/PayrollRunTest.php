<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollRunTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_payroll_run_creates_itemized_draft_snapshot_and_recalculates_idempotently(): void
    {
        $owner = Customer::create(['mobile' => '09125550991', 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'Payroll Run Test', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        $token = $owner->createToken('payroll-run-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $employee = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/employees', [
            'first_name' => 'مینا', 'last_name' => 'رضایی',
        ])->assertCreated();
        $employeeId = (int) $employee->json('data.id');

        $term = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/employees/{$employeeId}/terms", [
            'contract_type' => 'fixed_term', 'wage_basis' => 'monthly', 'base_salary' => 85000000,
            'effective_from' => '2027-01-01',
        ])->assertCreated();
        $termId = (int) $term->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/employees/{$employeeId}/terms/{$termId}/approve")
            ->assertOk()->assertJsonPath('data.status', 'approved');

        $period = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/periods', [
            'year' => 1405, 'month' => 10, 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31',
        ])->assertCreated();
        $periodId = (int) $period->json('data.id');

        $first = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/periods/{$periodId}/calculate")
            ->assertOk()->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.employee_count', 1)
            ->assertJsonPath('data.total_earnings', 85000000)
            ->assertJsonPath('data.total_deductions', 0)
            ->assertJsonPath('data.total_net', 85000000)
            ->assertJsonCount(1, 'data.lines');
        $runId = (int) $first->json('data.id');

        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/periods/{$periodId}/calculate")
            ->assertOk()->assertJsonPath('data.id', $runId)->assertJsonCount(1, 'data.lines');

        $this->assertDatabaseCount('payroll_runs', 1);
        $this->assertDatabaseCount('payroll_run_lines', 1);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollWorkInputCalculationTest extends TestCase
{
    use RefreshDatabase;



    public function test_piece_rate_assignment_uses_only_matching_approved_production_quantity(): void
    {
        $owner = Customer::create(['mobile' => '09125550179', 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'Piece Rate Test', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        $token = $owner->createToken('piece-rate-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $employee = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/employees', [
            'first_name' => 'مهدی', 'last_name' => 'کریمی',
        ])->assertCreated();
        $employeeId = (int) $employee->json('data.id');
        $term = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/employees/{$employeeId}/terms", [
            'contract_type' => 'piece_rate', 'wage_basis' => 'piece', 'effective_from' => '2027-01-01',
        ])->assertCreated();
        $termId = (int) $term->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/employees/{$employeeId}/terms/{$termId}/approve")->assertOk();

        $item = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/items', [
            'title' => 'اجرت دوخت پیراهن', 'item_type' => 'earning', 'calculation_method' => 'piece_rate',
        ])->assertCreated();
        $itemId = (int) $item->json('data.id');
        $itemCode = $item->json('data.item_code');
        $assignment = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/employees/{$employeeId}/item-assignments", [
            'payroll_item_id' => $itemId, 'calculation_source' => 'unit_rate',
            'unit_rate' => 75000, 'frequency' => 'monthly', 'effective_from' => '2027-01-01',
        ])->assertCreated();
        $assignmentId = (int) $assignment->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/employees/{$employeeId}/item-assignments/{$assignmentId}/approve")->assertOk();

        $production = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/production-records', [
            'employee_id' => $employeeId, 'work_date' => '2027-01-12',
            'product_code' => $itemCode, 'product_title' => 'پیراهن',
            'accepted_quantity' => 8, 'rejected_quantity' => 2, 'unit_rate' => 1,
            'source' => 'module_sync', 'source_reference' => 'piece-job:4321',
        ])->assertCreated();
        $productionId = (int) $production->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/production-records/{$productionId}/approve")->assertOk();

        // An unrelated product's accepted quantity must not leak into this item's piece-rate total.
        $unrelatedProduction = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/production-records', [
            'employee_id' => $employeeId, 'work_date' => '2027-01-13',
            'product_code' => 'UNRELATED-ITEM', 'product_title' => 'محصول نامرتبط',
            'accepted_quantity' => 100, 'unit_rate' => 1,
            'source' => 'module_sync', 'source_reference' => 'piece-job:unrelated:4322',
        ])->assertCreated();
        $unrelatedId = (int) $unrelatedProduction->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/production-records/{$unrelatedId}/approve")->assertOk();

        $period = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/periods', [
            'year' => 1405, 'month' => 10, 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31',
        ])->assertCreated();
        $run = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/periods/'.$period->json('data.id').'/calculate')
            ->assertOk()->assertJsonPath('data.total_earnings', 600000);
        $this->assertSame(600000, (int) $run->json('data.lines.0.line_amount'));
        $this->assertSame(8.0, (float) $run->json('data.lines.0.source_snapshot.production_quantity'));
    }


    public function test_monthly_payroll_calculates_overtime_only_from_approved_attendance_and_snapshots_inputs(): void
    {
        $owner = Customer::create(['mobile' => '09125550178', 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'Payroll Work Input Test', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        $token = $owner->createToken('payroll-work-input-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];

        $employee = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/employees', [
            'first_name' => 'مینا', 'last_name' => 'رضایی',
        ])->assertCreated();
        $employeeId = (int) $employee->json('data.id');

        $term = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/employees/{$employeeId}/terms", [
            'contract_type' => 'fixed_term', 'wage_basis' => 'monthly', 'base_salary' => 4800000,
            'standard_minutes_monthly' => 9600, 'overtime_multiplier' => 1.4,
            'effective_from' => '2027-01-01',
        ])->assertCreated();
        $termId = (int) $term->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/employees/{$employeeId}/terms/{$termId}/approve")->assertOk();

        $attendance = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/attendance', [
            'employee_id' => $employeeId, 'work_date' => '2027-01-10',
            'scheduled_minutes' => 480, 'worked_minutes' => 480, 'overtime_minutes' => 120,
            'override_reason' => 'ورود اولیه کارکرد تأییدشده',
        ])->assertCreated();
        $attendanceId = (int) $attendance->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/attendance/{$attendanceId}/approve")->assertOk();

        $unpaidDay = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/attendance', [
            'employee_id' => $employeeId, 'work_date' => '2027-01-11',
            'scheduled_minutes' => 480, 'worked_minutes' => 400, 'absence_minutes' => 40,
            'unpaid_leave_minutes' => 40, 'override_reason' => 'ثبت غیبت و مرخصی بدون حقوق',
        ])->assertCreated();
        $unpaidDayId = (int) $unpaidDay->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/attendance/{$unpaidDayId}/approve")->assertOk();

        $period = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/periods', [
            'year' => 1405, 'month' => 10, 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31',
        ])->assertCreated();
        $periodId = (int) $period->json('data.id');

        $run = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/periods/{$periodId}/calculate")
            ->assertOk()->assertJsonPath('data.total_earnings', 4884000)
            ->assertJsonPath('data.total_deductions', 40000)
            ->assertJsonPath('data.total_net', 4844000)
            ->assertJsonCount(3, 'data.lines');
        $overtimeLine = collect($run->json('data.lines'))->firstWhere('item_code', 'OVERTIME');
        $this->assertSame(84000, (int) $overtimeLine['line_amount']);
        $this->assertSame(120.0, (float) $overtimeLine['source_snapshot']['attendance']['overtime_minutes']);
        $unpaidLine = collect($run->json('data.lines'))->firstWhere('item_code', 'UNPAID_TIME');
        $this->assertSame(40000, (int) $unpaidLine['line_amount']);
    }
}
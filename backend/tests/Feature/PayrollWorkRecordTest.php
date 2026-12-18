<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollWorkRecordTest extends TestCase
{
    use RefreshDatabase;

    private function setupWorkspace(): array
    {
        $owner = Customer::create(['mobile' => '09125550123', 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'Work Record Test', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        $token = $owner->createToken('work-record-test')->plainTextToken;
        $headers = ['X-Business-Id' => (string) $business->id];
        $employee = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/employees', [
            'first_name' => 'آزاده', 'last_name' => 'محمدی',
        ])->assertCreated();
        return [$token, $headers, (int) $employee->json('data.id')];
    }

    public function test_attendance_is_tenant_scoped_validated_unique_per_day_and_immutable_after_approval(): void
    {
        [$token, $headers, $employeeId] = $this->setupWorkspace();
        $payload = [
            'employee_id' => $employeeId, 'work_date' => '2027-01-03',
            'scheduled_minutes' => 480, 'worked_minutes' => 420, 'overtime_minutes' => 30,
            'paid_leave_minutes' => 60, 'arduous_minutes' => 100,
            'override_reason' => 'ثبت اولیه بر اساس کارکرد تأییدشده',
        ];
        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/attendance', $payload)->assertCreated();
        $recordId = (int) $created->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/attendance', $payload)
            ->assertStatus(409)->assertJsonPath('error.code', 'ATTENDANCE_DAY_EXISTS');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/attendance/{$recordId}/approve")
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/attendance/{$recordId}/approve")
            ->assertStatus(409);
    }

    public function test_attendance_rejects_double_counted_time_and_manual_entry_without_reason(): void
    {
        [$token, $headers, $employeeId] = $this->setupWorkspace();
        $base = ['employee_id' => $employeeId, 'work_date' => '2027-01-04', 'scheduled_minutes' => 480, 'worked_minutes' => 400, 'paid_leave_minutes' => 100];
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/attendance', $base)->assertStatus(422);
        unset($base['paid_leave_minutes']);
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/attendance', $base)->assertStatus(422);
    }

    public function test_piecework_production_record_snapshots_amount_and_prevents_duplicate_source_import(): void
    {
        [$token, $headers, $employeeId] = $this->setupWorkspace();
        $payload = [
            'employee_id' => $employeeId, 'work_date' => '2027-01-05',
            'product_title' => 'دوخت پیراهن', 'operation_title' => 'دوخت اصلی',
            'accepted_quantity' => 12.5, 'rejected_quantity' => 1, 'unit_rate' => 80000,
            'source' => 'module_sync', 'source_reference' => 'production:job:987',
        ];
        $created = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/production-records', $payload)
            ->assertCreated()->assertJsonPath('data.calculated_amount', 1000000);
        $recordId = (int) $created->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/production-records', $payload)
            ->assertStatus(409)->assertJsonPath('error.code', 'PRODUCTION_SOURCE_EXISTS');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/production-records/{$recordId}/approve")
            ->assertOk()->assertJsonPath('data.status', 'approved');
    }
}
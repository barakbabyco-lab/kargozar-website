<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollItemTest extends TestCase
{
    use RefreshDatabase;

    private function context(string $mobile): array
    {
        $owner = Customer::create(['mobile' => $mobile, 'status' => 'active']);
        $business = Business::create(['owner_customer_id' => $owner->id, 'display_name' => 'Payroll Items', 'status' => 'active']);
        BusinessMembership::create(['business_id' => $business->id, 'customer_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
        return [$business, $owner->createToken('payroll-item-test')->plainTextToken];
    }

    public function test_item_codes_are_generated_and_formula_versions_are_immutable_drafts(): void
    {
        [$business, $token] = $this->context('09125550201');
        $headers = ['X-Business-Id' => (string) $business->id];
        $item = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/items', [
            'title' => 'حقوق پایه',
            'item_type' => 'earning',
            'calculation_method' => 'formula',
            'unit' => 'rial',
            'is_taxable' => true,
            'is_insurable' => true,
            'is_fixed' => true,
        ])->assertCreated()
            ->assertJsonPath('data.item_code', 'PAY-000001')
            ->assertJsonPath('data.is_taxable', true);
        $itemId = (int) $item->json('data.id');

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/items/'.$itemId.'/formulas', [
            'effective_from' => '2027-01-01',
            'expression' => 'base_salary + fixed_allowance',
            'variables' => ['base_salary', 'fixed_allowance'],
        ])->assertCreated()
            ->assertJsonPath('data.version', 1)
            ->assertJsonPath('data.status', 'draft');

        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/items/'.$itemId.'/formulas', [
            'effective_from' => '2027-02-01',
            'expression' => 'base_salary * 1.1',
        ])->assertCreated()->assertJsonPath('data.version', 2);
    }

    public function test_formula_preview_evaluates_only_declared_variables_and_approved_functions(): void
    {
        [$business, $token] = $this->context('09125550203');
        $headers = ['X-Business-Id' => (string) $business->id];
        $item = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/items', [
            'title' => 'محاسبه مزایا', 'item_type' => 'earning', 'calculation_method' => 'formula',
        ])->assertCreated();
        $itemId = $item->json('data.id');
        $formula = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/items/{$itemId}/formulas", [
            'effective_from' => '2027-01-01',
            'expression' => 'round(base_salary + max(fixed_allowance, 10), 0)',
            'variables' => ['base_salary', 'fixed_allowance'],
        ])->assertCreated();
        $formulaId = $formula->json('data.id');

        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/items/{$itemId}/formulas/{$formulaId}/preview", [
            'values' => ['base_salary' => 100, 'fixed_allowance' => 25],
        ])->assertOk()->assertJsonPath('data.result', 125);

        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/items/{$itemId}/formulas/{$formulaId}/preview", [
            'values' => ['base_salary' => 100, 'unexpected' => 25],
        ])->assertUnprocessable();
    }

    public function test_formula_approval_prevents_overlapping_approved_versions(): void
    {
        [$business, $token] = $this->context('09125550204');
        $headers = ['X-Business-Id' => (string) $business->id];
        $item = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/items', [
            'title' => 'حق جذب', 'item_type' => 'earning', 'calculation_method' => 'formula',
        ])->assertCreated();
        $itemId = $item->json('data.id');

        $first = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/items/{$itemId}/formulas", [
            'effective_from' => '2027-01-01', 'effective_until' => '2027-03-31',
            'expression' => 'base_salary * 0.1', 'variables' => ['base_salary'],
        ])->assertCreated();
        $firstId = $first->json('data.id');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/items/{$itemId}/formulas/{$firstId}/approve")
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/items/{$itemId}/formulas/{$firstId}/approve")
            ->assertStatus(409);

        $second = $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/items/{$itemId}/formulas", [
            'effective_from' => '2027-03-01', 'expression' => 'base_salary * 0.2', 'variables' => ['base_salary'],
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson("/api/v1/payroll/items/{$itemId}/formulas/".$second->json('data.id')."/approve")
            ->assertStatus(409);
    }

    public function test_formula_expression_rejects_executable_constructs(): void
    {
        [$business, $token] = $this->context('09125550202');
        $headers = ['X-Business-Id' => (string) $business->id];
        $item = $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/items', [
            'title' => 'اضافه کاری',
            'item_type' => 'earning',
            'calculation_method' => 'formula',
        ])->assertCreated();
        $this->withToken($token)->withHeaders($headers)->postJson('/api/v1/payroll/items/'.$item->json('data.id').'/formulas', [
            'effective_from' => '2027-01-01',
            'expression' => 'eval(base_salary)',
        ])->assertUnprocessable();
    }
}

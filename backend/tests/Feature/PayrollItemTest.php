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

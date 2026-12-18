<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_employee_terms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('payroll_employees')->cascadeOnDelete();
            $table->foreignId('personnel_order_id')->nullable()->constrained('payroll_personnel_orders')->nullOnDelete();
            $table->string('contract_type', 32);
            $table->string('wage_basis', 20);
            $table->unsignedBigInteger('base_salary')->nullable();
            $table->unsignedBigInteger('daily_wage')->nullable();
            $table->unsignedBigInteger('hourly_wage')->nullable();
            $table->unsignedInteger('standard_minutes_monthly')->nullable();
            $table->decimal('overtime_multiplier', 8, 4)->nullable();
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('approved_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'employee_id', 'status', 'effective_from'], 'payroll_terms_employee_effective_idx');
            $table->index(['business_id', 'contract_type', 'wage_basis'], 'payroll_terms_type_basis_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_employee_terms');
    }
};

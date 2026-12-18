<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_employee_item_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id');
            $table->foreignId('employee_id');
            $table->foreignId('payroll_item_id');
            $table->foreignId('employee_term_id')->nullable();
            $table->foreignId('formula_version_id')->nullable();
            $table->string('calculation_source', 24); // manual_amount, unit_rate, formula_reference
            $table->unsignedBigInteger('amount')->nullable();
            $table->unsignedBigInteger('unit_rate')->nullable();
            $table->decimal('default_quantity', 14, 4)->nullable();
            $table->string('frequency', 24)->default('monthly');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_customer_id')->nullable();
            $table->foreignId('approved_by_customer_id')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->foreign('business_id', 'pea_business_fk')->references('id')->on('businesses')->cascadeOnDelete();
            $table->foreign('employee_id', 'pea_employee_fk')->references('id')->on('payroll_employees')->cascadeOnDelete();
            $table->foreign('payroll_item_id', 'pea_item_fk')->references('id')->on('payroll_items')->cascadeOnDelete();
            $table->foreign('employee_term_id', 'pea_term_fk')->references('id')->on('payroll_employee_terms')->nullOnDelete();
            $table->foreign('formula_version_id', 'pea_formula_fk')->references('id')->on('payroll_item_formula_versions')->nullOnDelete();
            $table->foreign('created_by_customer_id', 'pea_created_customer_fk')->references('id')->on('customers')->nullOnDelete();
            $table->foreign('approved_by_customer_id', 'pea_approved_customer_fk')->references('id')->on('customers')->nullOnDelete();
            $table->index(['business_id', 'employee_id', 'status', 'effective_from'], 'payroll_assignment_employee_effective_idx');
            $table->index(['business_id', 'payroll_item_id', 'status'], 'payroll_assignment_item_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_employee_item_assignments');
    }
};

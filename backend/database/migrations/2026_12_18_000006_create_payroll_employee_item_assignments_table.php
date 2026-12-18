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
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('payroll_employees')->cascadeOnDelete();
            $table->foreignId('payroll_item_id')->constrained('payroll_items')->cascadeOnDelete();
            $table->foreignId('employee_term_id')->nullable()->constrained('payroll_employee_terms')->nullOnDelete();
            $table->foreignId('formula_version_id')->nullable()->constrained('payroll_item_formula_versions')->nullOnDelete();
            $table->string('calculation_source', 24); // manual_amount, unit_rate, formula_reference
            $table->unsignedBigInteger('amount')->nullable();
            $table->unsignedBigInteger('unit_rate')->nullable();
            $table->decimal('default_quantity', 14, 4)->nullable();
            $table->string('frequency', 24)->default('monthly');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('approved_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'employee_id', 'status', 'effective_from'], 'payroll_assignment_employee_effective_idx');
            $table->index(['business_id', 'payroll_item_id', 'status'], 'payroll_assignment_item_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_employee_item_assignments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_personnel_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('payroll_employees')->cascadeOnDelete();
            $table->string('order_number', 40);
            $table->string('order_type', 32)->default('employment');
            $table->date('issue_date');
            $table->date('effective_date');
            $table->string('status', 20)->default('draft');
            $table->json('changes');
            $table->text('description')->nullable();
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('approved_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'order_number'], 'payroll_order_business_number_unique');
            $table->index(['business_id', 'employee_id', 'effective_date'], 'payroll_order_employee_effective_idx');
            $table->index(['business_id', 'status', 'issue_date'], 'payroll_order_status_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_personnel_orders');
    }
};

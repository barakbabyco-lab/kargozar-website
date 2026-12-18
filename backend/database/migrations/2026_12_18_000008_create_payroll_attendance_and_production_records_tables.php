<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payroll_attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('payroll_employees')->cascadeOnDelete();
            $table->date('work_date');
            $table->unsignedInteger('scheduled_minutes')->default(0);
            $table->unsignedInteger('worked_minutes')->default(0);
            $table->unsignedInteger('overtime_minutes')->default(0);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('early_leave_minutes')->default(0);
            $table->unsignedInteger('absence_minutes')->default(0);
            $table->unsignedInteger('paid_leave_minutes')->default(0);
            $table->unsignedInteger('unpaid_leave_minutes')->default(0);
            $table->unsignedInteger('arduous_minutes')->default(0);
            $table->string('day_type', 24)->default('working');
            $table->string('source', 24)->default('manual');
            $table->string('source_reference', 120)->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('override_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('approved_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'employee_id', 'work_date'], 'pay_attendance_employee_day_unique');
            $table->index(['business_id', 'work_date', 'status'], 'pay_attendance_period_idx');
        });

        Schema::create('payroll_production_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('payroll_employees')->cascadeOnDelete();
            $table->date('work_date');
            $table->string('product_code', 80)->nullable();
            $table->string('product_title', 190);
            $table->string('operation_code', 80)->nullable();
            $table->string('operation_title', 190)->nullable();
            $table->string('work_order_reference', 100)->nullable();
            $table->decimal('accepted_quantity', 14, 3)->default(0);
            $table->decimal('rejected_quantity', 14, 3)->default(0);
            $table->unsignedBigInteger('unit_rate');
            $table->unsignedBigInteger('calculated_amount');
            $table->string('source', 24)->default('manual');
            $table->string('source_reference', 120)->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('approved_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'source_reference'], 'pay_production_source_unique');
            $table->index(['business_id', 'employee_id', 'work_date'], 'pay_production_employee_day_idx');
            $table->index(['business_id', 'work_date', 'status'], 'pay_production_period_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_production_records');
        Schema::dropIfExists('payroll_attendance_records');
    }
};
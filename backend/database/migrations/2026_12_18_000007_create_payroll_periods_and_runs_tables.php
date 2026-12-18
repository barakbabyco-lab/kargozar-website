<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payroll_periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('open');
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamps();
            $table->unique(['business_id', 'year', 'month'], 'payroll_period_business_month_unique');
            $table->index(['business_id', 'status', 'starts_on'], 'payroll_period_status_idx');
        });

        Schema::create('payroll_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->string('run_number', 32);
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('employee_count')->default(0);
            $table->unsignedBigInteger('total_earnings')->default(0);
            $table->unsignedBigInteger('total_deductions')->default(0);
            $table->unsignedBigInteger('total_net')->default(0);
            $table->json('calculation_warnings')->nullable();
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'run_number'], 'payroll_run_number_unique');
            $table->unique(['business_id', 'payroll_period_id'], 'payroll_run_period_unique');
            $table->index(['business_id', 'status'], 'payroll_run_status_idx');
        });

        Schema::create('payroll_run_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('payroll_employees')->cascadeOnDelete();
            $table->string('line_type', 24);
            $table->string('item_code', 40)->nullable();
            $table->string('description', 190);
            $table->unsignedBigInteger('quantity_milli')->default(1000);
            $table->unsignedBigInteger('unit_amount')->default(0);
            $table->unsignedBigInteger('line_amount')->default(0);
            $table->json('source_snapshot');
            $table->timestamps();
            $table->index(['business_id', 'payroll_run_id', 'employee_id'], 'payroll_run_line_employee_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_run_lines');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('payroll_periods');
    }
};
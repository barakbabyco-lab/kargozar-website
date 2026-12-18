<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payroll_work_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('payroll_employees')->cascadeOnDelete();
            $table->string('title', 150);
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->json('weekly_rules');
            $table->unsignedSmallInteger('daily_minutes')->default(0);
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('approved_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'employee_id', 'effective_from'], 'pws_employee_effective_idx');
            $table->index(['business_id', 'status'], 'pws_business_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_work_schedules');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_employees', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('employee_code', 32);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('national_id', 20)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('mobile', 20)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('employment_type', 32)->default('fixed_term');
            $table->string('employment_status', 24)->default('active');
            $table->date('hire_date')->nullable();
            $table->date('termination_date')->nullable();
            $table->string('job_title', 150)->nullable();
            $table->string('department', 150)->nullable();
            $table->string('workshop', 150)->nullable();
            $table->string('project_code', 64)->nullable();
            $table->string('cost_center_code', 64)->nullable();
            $table->string('bank_name', 120)->nullable();
            $table->string('account_number', 64)->nullable();
            $table->string('sheba', 32)->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['business_id', 'employee_code'], 'payroll_employee_business_code_unique');
            $table->index(['business_id', 'employment_status', 'last_name'], 'payroll_employee_business_status_name_idx');
            $table->unique(['business_id', 'national_id'], 'payroll_employee_business_national_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_employees');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_item_formula_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payroll_item_id')->constrained('payroll_items')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->text('expression');
            $table->json('variables')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamps();
            $table->unique(['business_id', 'payroll_item_id', 'version'], 'payroll_formula_item_version_unique');
            $table->index(['business_id', 'payroll_item_id', 'effective_from'], 'payroll_formula_effective_idx');
            $table->index(['business_id', 'status'], 'payroll_formula_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_item_formula_versions');
    }
};

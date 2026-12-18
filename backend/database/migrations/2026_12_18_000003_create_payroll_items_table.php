<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('item_code', 40);
            $table->string('title', 160);
            $table->string('item_type', 32); // earning, deduction, employer_contribution
            $table->string('calculation_method', 32)->default('manual');
            $table->string('unit', 24)->default('amount');
            $table->boolean('is_taxable')->default(false);
            $table->boolean('is_insurable')->default(false);
            $table->boolean('is_fixed')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'item_code'], 'payroll_item_business_code_unique');
            $table->unique(['business_id', 'title'], 'payroll_item_business_title_unique');
            $table->index(['business_id', 'item_type', 'is_active'], 'payroll_item_business_type_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
    }
};

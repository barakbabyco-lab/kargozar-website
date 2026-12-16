<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_journal_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('name', 191);
            $table->text('description')->nullable();
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamps();
            $table->unique(['business_id', 'name']);
            $table->index(['business_id', 'created_at']);
        });

        Schema::create('business_journal_template_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_id')->constrained('business_journal_templates')->cascadeOnDelete();
            $table->foreignId('business_account_id')->constrained('business_accounts')->restrictOnDelete();
            $table->foreignId('party_id')->nullable()->constrained('business_parties')->nullOnDelete();
            $table->string('description', 500)->nullable();
            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('credit', 20, 2)->default(0);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['template_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_journal_template_lines');
        Schema::dropIfExists('business_journal_templates');
    }
};

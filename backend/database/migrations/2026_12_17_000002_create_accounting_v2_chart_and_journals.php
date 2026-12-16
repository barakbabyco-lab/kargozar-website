<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('accounting_v2_accounts')->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 191);
            $table->string('account_level', 16)->default('detail');
            $table->string('category', 20);
            $table->string('normal_balance', 8);
            $table->boolean('allow_posting')->default(true);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code'], 'av2_account_business_code_unique');
            $table->index(['business_id', 'parent_id']);
            $table->index(['business_id', 'category', 'is_active']);
        });

        Schema::create('accounting_v2_journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('document_number', 40);
            $table->date('entry_date');
            $table->string('status', 20)->default('draft');
            $table->string('origin_type', 40)->nullable();
            $table->unsignedBigInteger('origin_id')->nullable();
            $table->text('description')->nullable();
            $table->decimal('total_debit', 20, 2)->default(0);
            $table->decimal('total_credit', 20, 2)->default(0);
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamps();
            $table->unique(['business_id', 'document_number'], 'av2_journal_business_number_unique');
            $table->index(['business_id', 'entry_date', 'status']);
            $table->index(['business_id', 'origin_type', 'origin_id']);
        });

        Schema::create('accounting_v2_journal_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('accounting_v2_journal_entries')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounting_v2_accounts')->restrictOnDelete();
            $table->foreignId('party_id')->nullable()->constrained('accounting_v2_parties')->restrictOnDelete();
            $table->unsignedInteger('line_number');
            $table->text('description')->nullable();
            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('credit', 20, 2)->default(0);
            $table->timestamps();
            $table->unique(['journal_entry_id', 'line_number'], 'av2_journal_line_number_unique');
            $table->index(['account_id', 'journal_entry_id']);
            $table->index(['party_id', 'journal_entry_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_v2_journal_lines');
        Schema::dropIfExists('accounting_v2_journal_entries');
        Schema::dropIfExists('accounting_v2_accounts');
    }
};

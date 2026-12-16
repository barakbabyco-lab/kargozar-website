<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_accounts', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name', 191);
            $table->string('category', 24);
            $table->string('normal_balance', 8);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('allow_posting')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->unique(['business_id', 'id']);
            $table->foreign(['business_id', 'parent_id'], 'acct_v2_account_parent_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_accounts')->restrictOnDelete();
            $table->index(['business_id', 'category', 'is_active']);
        });

        Schema::create('accounting_v2_journal_entries', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('number');
            $table->date('entry_date');
            $table->string('source_type', 32)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('status', 20)->default('posted');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('reversal_of_id')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'number']);
            $table->unique(['business_id', 'id']);
            $table->unique(['business_id', 'source_type', 'source_id'], 'acct_v2_journal_source_unique');
            $table->foreign(['business_id', 'reversal_of_id'], 'acct_v2_journal_reversal_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_journal_entries')->restrictOnDelete();
            $table->index(['business_id', 'entry_date', 'status'], 'acct_v2_journal_date_status_idx');
        });

        Schema::create('accounting_v2_journal_lines', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('journal_entry_id');
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('party_id')->nullable();
            $table->unsignedInteger('position');
            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('credit', 20, 2)->default(0);
            $table->string('description', 191)->nullable();
            $table->timestamps();
            $table->foreign(['business_id', 'journal_entry_id'], 'acct_v2_journal_line_entry_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_journal_entries')->cascadeOnDelete();
            $table->foreign(['business_id', 'account_id'], 'acct_v2_journal_line_account_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_accounts')->restrictOnDelete();
            $table->foreign(['business_id', 'party_id'], 'acct_v2_journal_line_party_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_parties')->restrictOnDelete();
            $table->unique(['journal_entry_id', 'position']);
            $table->index(['business_id', 'account_id']);
        });

        Schema::table('accounting_v2_sales_invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('journal_entry_id')->nullable()->after('issued_at');
            $table->unique(['business_id', 'journal_entry_id'], 'acct_v2_sales_journal_unique');
            $table->foreign(['business_id', 'journal_entry_id'], 'acct_v2_sales_journal_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_journal_entries')->restrictOnDelete();
        });

        Schema::table('accounting_v2_purchase_invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('journal_entry_id')->nullable()->after('issued_at');
            $table->unique(['business_id', 'journal_entry_id'], 'acct_v2_purchase_journal_unique');
            $table->foreign(['business_id', 'journal_entry_id'], 'acct_v2_purchase_journal_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_journal_entries')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounting_v2_purchase_invoices', function (Blueprint $table): void {
            $table->dropForeign('acct_v2_purchase_journal_fk');
            $table->dropUnique('acct_v2_purchase_journal_unique');
            $table->dropColumn('journal_entry_id');
        });
        Schema::table('accounting_v2_sales_invoices', function (Blueprint $table): void {
            $table->dropForeign('acct_v2_sales_journal_fk');
            $table->dropUnique('acct_v2_sales_journal_unique');
            $table->dropColumn('journal_entry_id');
        });
        Schema::dropIfExists('accounting_v2_journal_lines');
        Schema::dropIfExists('accounting_v2_journal_entries');
        Schema::dropIfExists('accounting_v2_accounts');
    }
};

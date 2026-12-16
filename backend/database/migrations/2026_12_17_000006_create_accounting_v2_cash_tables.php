<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_cash_accounts', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('code');
            $table->unsignedBigInteger('account_id');
            $table->string('name', 191);
            $table->string('kind', 12)->default('cash');
            $table->string('bank_name', 100)->nullable();
            $table->string('account_number', 64)->nullable();
            $table->decimal('opening_balance', 20, 2)->default(0);
            $table->decimal('current_balance', 20, 2)->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->unique(['business_id', 'id']);
            $table->unique(['business_id', 'account_id'], 'acct_v2_cash_gl_account_unique');
            $table->foreign(['business_id', 'account_id'], 'acct_v2_cash_gl_account_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_accounts')->restrictOnDelete();
            $table->index(['business_id', 'kind', 'is_active'], 'acct_v2_cash_kind_active_idx');
        });

        Schema::create('accounting_v2_cash_transactions', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('cash_account_id');
            $table->unsignedBigInteger('related_cash_account_id')->nullable();
            $table->unsignedBigInteger('party_id')->nullable();
            $table->unsignedBigInteger('number');
            $table->date('transaction_date');
            $table->string('type', 12);
            $table->decimal('amount', 20, 2);
            $table->string('reference_number', 64)->nullable();
            $table->string('status', 20)->default('posted');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'number']);
            $table->unique(['business_id', 'id']);
            $table->unique(['business_id', 'journal_entry_id'], 'acct_v2_cash_journal_unique');
            $table->foreign(['business_id', 'cash_account_id'], 'acct_v2_cash_tx_account_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_cash_accounts')->restrictOnDelete();
            $table->foreign(['business_id', 'related_cash_account_id'], 'acct_v2_cash_tx_related_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_cash_accounts')->restrictOnDelete();
            $table->foreign(['business_id', 'party_id'], 'acct_v2_cash_tx_party_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_parties')->restrictOnDelete();
            $table->foreign(['business_id', 'journal_entry_id'], 'acct_v2_cash_tx_journal_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_journal_entries')->restrictOnDelete();
            $table->index(['business_id', 'transaction_date', 'type'], 'acct_v2_cash_tx_date_type_idx');
        });

        Schema::table('accounting_v2_sales_invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('cash_account_id')->nullable()->after('warehouse_id');
            $table->foreign(['business_id', 'cash_account_id'], 'acct_v2_sales_cash_account_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_cash_accounts')->restrictOnDelete();
        });

        Schema::table('accounting_v2_purchase_invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('cash_account_id')->nullable()->after('warehouse_id');
            $table->foreign(['business_id', 'cash_account_id'], 'acct_v2_purchase_cash_account_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_cash_accounts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounting_v2_purchase_invoices', function (Blueprint $table): void {
            $table->dropForeign('acct_v2_purchase_cash_account_fk');
            $table->dropColumn('cash_account_id');
        });
        Schema::table('accounting_v2_sales_invoices', function (Blueprint $table): void {
            $table->dropForeign('acct_v2_sales_cash_account_fk');
            $table->dropColumn('cash_account_id');
        });
        Schema::dropIfExists('accounting_v2_cash_transactions');
        Schema::dropIfExists('accounting_v2_cash_accounts');
    }
};

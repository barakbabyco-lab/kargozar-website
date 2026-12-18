<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_checks', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('number');
            $table->string('kind', 12);
            $table->unsignedBigInteger('party_id');
            $table->unsignedBigInteger('cash_account_id')->nullable();
            $table->string('check_number', 64);
            $table->string('bank_name', 100);
            $table->date('issue_date');
            $table->date('due_date');
            $table->decimal('amount', 20, 2);
            $table->string('status', 16)->default('pending');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->unsignedBigInteger('settlement_journal_entry_id')->nullable();
            $table->timestamp('cleared_at')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'number']);
            $table->unique(['business_id', 'id']);
            $table->unique(['business_id', 'kind', 'bank_name', 'check_number'], 'acct_v2_check_bank_no_unique');
            $table->unique(['business_id', 'journal_entry_id'], 'acct_v2_check_journal_unique');
            $table->unique(['business_id', 'settlement_journal_entry_id'], 'acct_v2_check_settle_journal_unique');
            $table->foreign(['business_id', 'party_id'], 'acct_v2_check_party_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_parties')->restrictOnDelete();
            $table->foreign(['business_id', 'cash_account_id'], 'acct_v2_check_cash_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_cash_accounts')->restrictOnDelete();
            $table->foreign(['business_id', 'journal_entry_id'], 'acct_v2_check_journal_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_journal_entries')->restrictOnDelete();
            $table->foreign(['business_id', 'settlement_journal_entry_id'], 'acct_v2_check_settle_journal_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_journal_entries')->restrictOnDelete();
            $table->index(['business_id', 'kind', 'status', 'due_date'], 'acct_v2_check_due_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_v2_checks');
    }
};

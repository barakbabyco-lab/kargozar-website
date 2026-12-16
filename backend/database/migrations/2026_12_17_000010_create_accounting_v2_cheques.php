<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_cheques', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('party_id');
            $table->unsignedBigInteger('number');
            $table->string('cheque_number', 64);
            $table->string('bank_name', 100);
            $table->string('branch_name', 100)->nullable();
            $table->string('account_number', 64)->nullable();
            $table->string('direction', 16);
            $table->date('issue_date');
            $table->date('due_date');
            $table->decimal('amount', 20, 2);
            $table->string('status', 20);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->foreign(['business_id', 'party_id'], 'acct_v2_cheque_party_fk')->references(['business_id', 'id'])->on('accounting_v2_parties')->restrictOnDelete();
            $table->unique(['business_id', 'number'], 'acct_v2_cheque_number_uq');
            $table->unique(['business_id', 'bank_name', 'cheque_number'], 'acct_v2_cheque_bank_ref_uq');
            $table->unique(['business_id', 'id'], 'acct_v2_cheque_business_id_uq');
            $table->index(['business_id', 'direction', 'status'], 'acct_v2_cheque_status_idx');
            $table->index(['business_id', 'due_date'], 'acct_v2_cheque_due_idx');
        });

        Schema::create('accounting_v2_cheque_events', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('cheque_id');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->unsignedBigInteger('cash_account_id')->nullable();
            $table->string('event_type', 24);
            $table->date('event_date');
            $table->decimal('amount', 20, 2);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->foreign(['business_id', 'cheque_id'], 'acct_v2_cheque_event_header_fk')->references(['business_id', 'id'])->on('accounting_v2_cheques')->cascadeOnDelete();
            $table->foreign(['business_id', 'journal_entry_id'], 'acct_v2_cheque_event_journal_fk')->references(['business_id', 'id'])->on('accounting_v2_journal_entries')->restrictOnDelete();
            $table->foreign(['business_id', 'cash_account_id'], 'acct_v2_cheque_event_cash_fk')->references(['business_id', 'id'])->on('accounting_v2_cash_accounts')->restrictOnDelete();
            $table->index(['cheque_id', 'event_date'], 'acct_v2_cheque_event_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_v2_cheque_events');
        Schema::dropIfExists('accounting_v2_cheques');
    }
};

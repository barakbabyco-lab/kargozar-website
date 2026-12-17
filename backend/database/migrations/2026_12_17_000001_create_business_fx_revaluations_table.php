<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_fx_revaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('period_id')->constrained('business_accounting_periods')->restrictOnDelete();
            $table->string('idempotency_key', 80);
            $table->char('preview_hash', 64);
            $table->string('status', 16)->default('posted');
            $table->string('active_period_key', 32)->nullable();
            $table->json('account_ids');
            $table->json('calculation_snapshot');
            $table->decimal('gain_total', 20, 2)->default(0);
            $table->decimal('loss_total', 20, 2)->default(0);
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('reversed_journal_entry_id')->nullable()->constrained('journal_entries')->restrictOnDelete();
            $table->text('reversal_reason')->nullable();
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('reversed_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'idempotency_key'], 'business_fx_revaluation_idempotency_unique');
            $table->unique(['business_id', 'active_period_key'], 'business_fx_revaluation_active_period_unique');
            $table->index(['business_id', 'period_id', 'status'], 'business_fx_revaluation_period_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_fx_revaluations');
    }
};

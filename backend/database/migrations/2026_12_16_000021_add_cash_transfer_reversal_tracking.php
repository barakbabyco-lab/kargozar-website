<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_cash_transfers', function (Blueprint $table): void {
            $table->timestamp('reversed_at')->nullable();
            $table->unsignedBigInteger('reversal_journal_entry_id')->nullable();
            $table->index(['business_id', 'status', 'reversed_at'], 'cash_transfers_reversal_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('business_cash_transfers', function (Blueprint $table): void {
            $table->dropIndex('cash_transfers_reversal_status_idx');
            $table->dropColumn(['reversed_at', 'reversal_journal_entry_id']);
        });
    }
};

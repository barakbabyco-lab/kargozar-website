<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treasury_documents', function (Blueprint $table): void {
            $table->timestamp('reversed_at')->nullable();
            // A plain indexed reference keeps compatibility with existing MariaDB installations.
            $table->unsignedBigInteger('reversal_journal_entry_id')->nullable();
            $table->index(['business_id', 'status', 'reversed_at'], 'treasury_documents_reversal_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('treasury_documents', function (Blueprint $table): void {
            $table->dropIndex('treasury_documents_reversal_status_idx');
            $table->dropColumn(['reversed_at', 'reversal_journal_entry_id']);
        });
    }
};

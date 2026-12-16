<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_cash_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('number');
            $table->foreignId('from_cash_account_id')->constrained('business_cash_accounts')->restrictOnDelete();
            $table->foreignId('to_cash_account_id')->constrained('business_cash_accounts')->restrictOnDelete();
            $table->date('transfer_date');
            $table->decimal('amount', 20, 2);
            $table->string('reference', 128)->nullable();
            $table->text('description')->nullable();
            $table->string('status', 16)->default('draft');
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'number']);
            $table->index(['business_id', 'transfer_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_cash_transfers');
    }
};

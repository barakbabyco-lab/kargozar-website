<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_cheque_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('cheque_id')->constrained('business_cheques')->cascadeOnDelete();
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->string('action', 24);
            $table->foreignId('changed_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['cheque_id', 'created_at']);
            $table->index(['business_id', 'to_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_cheque_status_histories');
    }
};

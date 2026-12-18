<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_sequences', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('sequence_key', 48);
            $table->unsignedBigInteger('next_value')->default(1);
            $table->timestamps();
            $table->unique(['business_id', 'sequence_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_v2_sequences');
    }
};

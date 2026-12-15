<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_parties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('code');
            $table->string('name', 191);
            $table->string('type', 24)->default('customer');
            $table->string('mobile', 11)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email', 191)->nullable();
            $table->text('address')->nullable();
            $table->decimal('opening_balance', 20, 2)->default(0);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'name']);
            $table->index(['business_id', 'type']);
        });

        Schema::create('business_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('code');
            $table->string('name', 191);
            $table->string('type', 24)->default('goods');
            $table->string('unit', 32)->default('عدد');
            $table->decimal('sale_price', 20, 2)->default(0);
            $table->decimal('purchase_price', 20, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'name']);
            $table->index(['business_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_items');
        Schema::dropIfExists('business_parties');
    }
};

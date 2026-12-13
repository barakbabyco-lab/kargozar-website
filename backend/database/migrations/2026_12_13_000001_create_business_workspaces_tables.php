<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('display_name', 160);
            $table->string('legal_name', 191)->nullable();
            $table->string('status', 24)->default('active')->index();
            $table->string('timezone', 64)->default('Asia/Tehran');
            $table->string('base_currency', 3)->default('IRR');
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->index(['owner_customer_id', 'status']);
        });

        Schema::create('business_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('role', 32)->default('viewer');
            $table->string('status', 24)->default('active')->index();
            $table->json('permissions')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'customer_id']);
            $table->index(['customer_id', 'status']);
        });

        Schema::create('business_module_entitlements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('module_key', 64);
            $table->string('status', 24)->default('enabled');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('configuration')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'module_key']);
            $table->index(['module_key', 'status']);
        });

        Schema::create('business_sequences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('sequence_key', 64);
            $table->unsignedBigInteger('next_value')->default(1);
            $table->timestamps();

            $table->unique(['business_id', 'sequence_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_sequences');
        Schema::dropIfExists('business_module_entitlements');
        Schema::dropIfExists('business_memberships');
        Schema::dropIfExists('businesses');
    }
};

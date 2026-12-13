<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_cash_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('business_account_id')->constrained('business_accounts')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('type', 16);
            $table->string('account_number', 64)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique('business_account_id');
            $table->index(['business_id', 'type', 'is_active']);
        });

        Schema::create('treasury_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('number');
            $table->string('type', 16);
            $table->foreignId('cash_account_id')->constrained('business_cash_accounts')->restrictOnDelete();
            $table->foreignId('party_id')->constrained('business_parties')->restrictOnDelete();
            $table->date('document_date');
            $table->decimal('amount', 20, 2);
            $table->string('status', 16)->default('draft');
            $table->string('reference', 128)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'type', 'number']);
            $table->index(['business_id', 'type', 'status', 'document_date']);
        });

        Schema::create('treasury_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('treasury_document_id')->constrained('treasury_documents')->cascadeOnDelete();
            $table->string('invoice_type', 16);
            $table->unsignedBigInteger('invoice_id');
            $table->decimal('amount', 20, 2);
            $table->timestamps();
            $table->index(['business_id', 'invoice_type', 'invoice_id']);
        });

        foreach (DB::table('businesses')->pluck('id') as $businessId) {
            DB::table('business_accounts')->insertOrIgnore([
                'business_id' => $businessId,
                'code' => '3100',
                'name' => 'سرمایه و مانده افتتاحیه صندوق و بانک',
                'category' => 'equity',
                'normal_balance' => 'credit',
                'is_system' => true,
                'is_active' => true,
                'allow_posting' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $now = now();
            foreach (['cash_account', 'receipt', 'payment'] as $key) {
                DB::table('business_sequences')->insertOrIgnore([
                    'business_id' => $businessId,
                    'sequence_key' => $key,
                    'next_value' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_allocations');
        Schema::dropIfExists('treasury_documents');
        Schema::dropIfExists('business_cash_accounts');
    }
};

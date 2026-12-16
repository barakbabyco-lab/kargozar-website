<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A prior interrupted MariaDB DDL may leave this new table without a migration record.
        if (Schema::hasTable('business_cheques')) {
            Schema::drop('business_cheques');
        }

        Schema::create('business_cheques', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('number');
            $table->string('type', 12);
            $table->unsignedBigInteger('party_id');
            $table->unsignedBigInteger('cash_account_id');
            $table->unsignedBigInteger('treasury_document_id')->nullable();
            $table->string('cheque_number', 64);
            $table->string('bank_name', 160);
            $table->string('branch', 160)->nullable();
            $table->string('account_number', 64)->nullable();
            $table->decimal('amount', 20, 2);
            $table->date('issue_date');
            $table->date('due_date');
            $table->string('status', 16)->default('registered');
            $table->timestamp('deposited_at')->nullable();
            $table->timestamp('cleared_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'type', 'number']);
            $table->unique(['business_id', 'type', 'cheque_number']);
            $table->index(['business_id', 'status', 'due_date']);
            $table->index(['business_id', 'party_id']);
            $table->index(['business_id', 'cash_account_id']);
            $table->index('treasury_document_id');
        });

        foreach (DB::table('businesses')->pluck('id') as $businessId) {
            $now = now();
            DB::table('business_accounts')->insertOrIgnore([
                ['business_id' => $businessId, 'code' => '1120', 'name' => 'چک‌های دریافتنی', 'category' => 'asset', 'normal_balance' => 'debit', 'is_system' => true, 'is_active' => true, 'allow_posting' => true, 'created_at' => $now, 'updated_at' => $now],
                ['business_id' => $businessId, 'code' => '2120', 'name' => 'چک‌های پرداختنی', 'category' => 'liability', 'normal_balance' => 'credit', 'is_system' => true, 'is_active' => true, 'allow_posting' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
            DB::table('business_sequences')->insertOrIgnore([
                'business_id' => $businessId,
                'sequence_key' => 'cheque',
                'next_value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('business_cheques');
    }
};

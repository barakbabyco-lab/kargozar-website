<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_currencies', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->char('code', 3);
            $table->string('name', 80);
            $table->string('symbol', 12)->nullable();
            $table->unsignedTinyInteger('decimal_places')->default(2);
            $table->boolean('is_base')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'is_active']);
        });

        Schema::create('business_exchange_rates', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->char('currency_code', 3);
            $table->date('rate_date');
            $table->decimal('rate', 24, 10);
            $table->string('source', 80)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamps();
            $table->unique(['business_id', 'currency_code', 'rate_date'], 'business_exchange_rate_date_unique');
            $table->index(['business_id', 'rate_date']);
        });

        Schema::table('journal_entry_lines', function (Blueprint $table): void {
            $table->char('currency_code', 3)->nullable()->after('project_id');
            $table->decimal('exchange_rate', 24, 10)->nullable()->after('currency_code');
            $table->decimal('foreign_debit', 20, 2)->nullable()->after('exchange_rate');
            $table->decimal('foreign_credit', 20, 2)->nullable()->after('foreign_debit');
            $table->index(['currency_code', 'journal_entry_id']);
        });

        foreach (DB::table('businesses')->get(['id', 'base_currency']) as $business) {
            $code = strtoupper($business->base_currency ?: 'IRR');
            DB::table('business_currencies')->insertOrIgnore([
                'business_id' => $business->id,
                'code' => $code,
                'name' => $code === 'IRT' ? 'تومان' : ($code === 'IRR' ? 'ریال' : $code),
                'symbol' => $code === 'IRT' ? 'تومان' : ($code === 'IRR' ? 'ریال' : null),
                'decimal_places' => 0,
                'is_base' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('journal_entry_lines', function (Blueprint $table): void {
            $table->dropIndex(['currency_code', 'journal_entry_id']);
            $table->dropColumn(['currency_code', 'exchange_rate', 'foreign_debit', 'foreign_credit']);
        });
        Schema::dropIfExists('business_exchange_rates');
        Schema::dropIfExists('business_currencies');
    }
};

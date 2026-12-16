<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treasury_documents', function (Blueprint $table): void {
            $table->char('currency_code', 3)->nullable();
            $table->decimal('exchange_rate', 24, 10)->default(1);
            $table->decimal('foreign_amount', 20, 2)->default(0);
            $table->index(['business_id', 'currency_code', 'document_date']);
        });

        Schema::table('treasury_allocations', function (Blueprint $table): void {
            $table->decimal('foreign_amount', 20, 2)->default(0);
        });

        foreach (DB::table('businesses')->get(['id', 'base_currency']) as $business) {
            $base = strtoupper($business->base_currency ?: 'IRR');
            DB::table('business_accounts')->insertOrIgnore([
                [
                    'business_id' => $business->id,
                    'code' => '4300',
                    'name' => 'سود تسعیر ارز',
                    'category' => 'revenue',
                    'normal_balance' => 'credit',
                    'is_system' => true,
                    'is_active' => true,
                    'allow_posting' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'business_id' => $business->id,
                    'code' => '5400',
                    'name' => 'زیان تسعیر ارز',
                    'category' => 'expense',
                    'normal_balance' => 'debit',
                    'is_system' => true,
                    'is_active' => true,
                    'allow_posting' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            foreach (DB::table('treasury_documents')->where('business_id', $business->id)->get(['id', 'amount']) as $document) {
                DB::table('treasury_documents')->where('id', $document->id)->update([
                    'currency_code' => $base,
                    'exchange_rate' => '1.0000000000',
                    'foreign_amount' => $document->amount,
                ]);
            }
            foreach (DB::table('treasury_allocations')->where('business_id', $business->id)->get(['id', 'amount']) as $allocation) {
                DB::table('treasury_allocations')->where('id', $allocation->id)->update([
                    'foreign_amount' => $allocation->amount,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('treasury_allocations', function (Blueprint $table): void {
            $table->dropColumn('foreign_amount');
        });
        Schema::table('treasury_documents', function (Blueprint $table): void {
            $table->dropIndex(['business_id', 'currency_code', 'document_date']);
            $table->dropColumn(['currency_code', 'exchange_rate', 'foreign_amount']);
        });
    }
};

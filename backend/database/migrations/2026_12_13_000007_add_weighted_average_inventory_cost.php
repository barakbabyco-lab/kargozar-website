<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_balances', function (Blueprint $table): void {
            $table->decimal('average_unit_cost', 20, 2)->default(0)->after('quantity');
        });

        $now = now();
        foreach (DB::table('businesses')->pluck('id') as $businessId) {
            DB::table('business_accounts')->insertOrIgnore([
                'business_id' => $businessId,
                'code' => '5200',
                'name' => 'بهای تمام‌شده کالای فروش‌رفته',
                'category' => 'expense',
                'normal_balance' => 'debit',
                'is_system' => true,
                'is_active' => true,
                'allow_posting' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('inventory_balances', function (Blueprint $table): void {
            $table->dropColumn('average_unit_cost');
        });
        DB::table('business_accounts')->where('code', '5200')->delete();
    }
};

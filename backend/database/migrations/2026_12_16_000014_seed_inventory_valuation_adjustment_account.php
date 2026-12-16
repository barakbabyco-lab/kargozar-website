<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        foreach (DB::table('businesses')->pluck('id') as $businessId) {
            DB::table('business_accounts')->insertOrIgnore([
                'business_id' => $businessId,
                'code' => '5300',
                'name' => 'تعدیلات بهای تمام‌شده موجودی',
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
        DB::table('business_accounts')->where('code', '5300')->delete();
    }
};

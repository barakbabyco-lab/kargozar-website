<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\Account;
use Illuminate\Support\Facades\DB;

class AccountBootstrapService
{
    private const DEFAULTS = [
        ['code' => '1000', 'name' => 'دارایی‌ها', 'category' => 'asset', 'normal_balance' => 'debit', 'allow_posting' => false],
        ['code' => '1100', 'name' => 'صندوق و وجه نقد', 'category' => 'asset', 'normal_balance' => 'debit', 'allow_posting' => true],
        ['code' => '1200', 'name' => 'حساب‌های دریافتنی تجاری', 'category' => 'asset', 'normal_balance' => 'debit', 'allow_posting' => true],
        ['code' => '1210', 'name' => 'اسناد دریافتنی', 'category' => 'asset', 'normal_balance' => 'debit', 'allow_posting' => true],
        ['code' => '1300', 'name' => 'موجودی کالا', 'category' => 'asset', 'normal_balance' => 'debit', 'allow_posting' => true],
        ['code' => '1310', 'name' => 'مالیات بر ارزش افزوده خرید', 'category' => 'asset', 'normal_balance' => 'debit', 'allow_posting' => true],
        ['code' => '2000', 'name' => 'بدهی‌ها', 'category' => 'liability', 'normal_balance' => 'credit', 'allow_posting' => false],
        ['code' => '2100', 'name' => 'حساب‌های پرداختنی تجاری', 'category' => 'liability', 'normal_balance' => 'credit', 'allow_posting' => true],
        ['code' => '2110', 'name' => 'اسناد پرداختنی', 'category' => 'liability', 'normal_balance' => 'credit', 'allow_posting' => true],
        ['code' => '2200', 'name' => 'مالیات بر ارزش افزوده فروش', 'category' => 'liability', 'normal_balance' => 'credit', 'allow_posting' => true],
        ['code' => '3000', 'name' => 'حقوق مالکانه', 'category' => 'equity', 'normal_balance' => 'credit', 'allow_posting' => false],
        ['code' => '3100', 'name' => 'سرمایه و مانده افتتاحیه', 'category' => 'equity', 'normal_balance' => 'credit', 'allow_posting' => true],
        ['code' => '4000', 'name' => 'درآمدها', 'category' => 'revenue', 'normal_balance' => 'credit', 'allow_posting' => false],
        ['code' => '4100', 'name' => 'درآمد فروش کالا و خدمات', 'category' => 'revenue', 'normal_balance' => 'credit', 'allow_posting' => true],
        ['code' => '4200', 'name' => 'تخفیفات فروش', 'category' => 'revenue', 'normal_balance' => 'debit', 'allow_posting' => true],
        ['code' => '4300', 'name' => 'سایر درآمدها و افزایش موجودی', 'category' => 'revenue', 'normal_balance' => 'credit', 'allow_posting' => true],
        ['code' => '5000', 'name' => 'هزینه‌ها', 'category' => 'expense', 'normal_balance' => 'debit', 'allow_posting' => false],
        ['code' => '5100', 'name' => 'هزینه خرید خدمات و اقلام غیرانبارشونده', 'category' => 'expense', 'normal_balance' => 'debit', 'allow_posting' => true],
        ['code' => '5200', 'name' => 'بهای تمام‌شده کالای فروش‌رفته', 'category' => 'expense', 'normal_balance' => 'debit', 'allow_posting' => true],
        ['code' => '5300', 'name' => 'کسری و تعدیلات موجودی', 'category' => 'expense', 'normal_balance' => 'debit', 'allow_posting' => true],
    ];

    public function ensure(int $businessId): array
    {
        return DB::transaction(function () use ($businessId): array {
            $accounts = [];

            foreach (self::DEFAULTS as $definition) {
                $account = Account::query()->firstOrCreate(
                    ['business_id' => $businessId, 'code' => $definition['code']],
                    [
                        'name' => $definition['name'],
                        'category' => $definition['category'],
                        'normal_balance' => $definition['normal_balance'],
                        'is_system' => true,
                        'allow_posting' => $definition['allow_posting'],
                        'is_active' => true,
                    ],
                );

                $accounts[$definition['code']] = $account;
            }

            return $accounts;
        }, 3);
    }
}

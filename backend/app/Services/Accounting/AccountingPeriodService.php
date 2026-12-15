<?php

namespace App\Services\Accounting;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingPeriodService
{
    public function assertOpen(int $businessId, string $date): void
    {
        $period = DB::table('business_accounting_periods')
            ->where('business_id', $businessId)
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->lockForUpdate()
            ->first();

        if ($period && $period->status === 'closed') {
            throw ValidationException::withMessages([
                'date' => 'این تاریخ در دوره مالی بسته‌شده «'.$period->name.'» قرار دارد؛ ثبت سند در این بازه مجاز نیست.',
            ]);
        }
    }
}

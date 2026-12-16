<?php

namespace App\Services\AccountingV2;

use App\Models\AccountingV2\AccountingPeriod;
use Illuminate\Validation\ValidationException;

class PeriodGuard
{
    public function assertOpen(int $businessId, string $date): void
    {
        $period = AccountingPeriod::query()
            ->where('business_id', $businessId)
            ->where('status', 'closed')
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->first();

        if ($period) {
            throw ValidationException::withMessages([
                'date' => 'دوره مالی «'.$period->name.'» بسته است و ثبت سند در این تاریخ مجاز نیست.',
            ]);
        }
    }
}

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
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->lockForUpdate()
            ->first();

        if ($period && $period->status === 'closed') {
            throw ValidationException::withMessages([
                'date' => 'دوره مالی «'.$period->name.'» بسته است و ثبت سند در این تاریخ مجاز نیست.',
            ]);
        }
    }
}

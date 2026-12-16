<?php

namespace App\Services\Accounting;

use App\Models\BusinessCurrency;
use App\Models\BusinessExchangeRate;
use DomainException;

class InvoiceCurrencyResolver
{
    /**
     * Resolve the exchange rate effective on the document date.
     * The returned rate always means base-currency units per one foreign unit.
     *
     * @return array{currency_code:string, exchange_rate:string}
     */
    public function resolve(int $businessId, string $baseCurrency, ?string $currencyCode, string $documentDate): array
    {
        $base = strtoupper($baseCurrency ?: 'IRR');
        $code = strtoupper($currencyCode ?: $base);

        if (! preg_match('/^[A-Z]{3}$/', $code)) {
            throw new DomainException('کد ارز باید یک کد سه‌حرفی معتبر باشد.');
        }

        if ($code === $base) {
            return ['currency_code' => $base, 'exchange_rate' => '1.0000000000'];
        }

        $currency = BusinessCurrency::query()
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if (! $currency) {
            throw new DomainException('ارز انتخاب‌شده برای این کسب‌وکار فعال نیست.');
        }

        $rate = BusinessExchangeRate::query()
            ->where('business_id', $businessId)
            ->where('currency_code', $code)
            ->whereDate('rate_date', '<=', $documentDate)
            ->orderByDesc('rate_date')
            ->first();

        if (! $rate || (float) $rate->rate <= 0) {
            throw new DomainException('برای این ارز تا تاریخ سند نرخ تبدیل معتبری ثبت نشده است.');
        }

        return [
            'currency_code' => $code,
            'exchange_rate' => number_format((float) $rate->rate, 10, '.', ''),
        ];
    }

    public function toBase(string|int|float $foreignAmount, string|int|float $exchangeRate): string
    {
        return number_format(round((float) $foreignAmount * (float) $exchangeRate, 2), 2, '.', '');
    }
}

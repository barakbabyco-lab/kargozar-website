<?php

namespace App\Providers;

use App\Services\DisabledOtpDelivery;
use App\Services\FarazSmsOtpDelivery;
use App\Services\IppanelOtpDelivery;
use App\Services\OtpDelivery;
use App\Services\Support\GuidedSupportAssistant;
use App\Services\Support\SupportAssistant;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SupportAssistant::class, GuidedSupportAssistant::class);

        $this->app->bind(OtpDelivery::class, function ($app): OtpDelivery {
            $provider = (string) config('services.otp.provider', 'auto');

            if ($provider === 'farazsms') {
                return $app->make(FarazSmsOtpDelivery::class);
            }

            if ($provider === 'ippanel') {
                return $app->make(IppanelOtpDelivery::class);
            }

            if ($provider === 'disabled') {
                return $app->make(DisabledOtpDelivery::class);
            }

            // Backward compatibility for existing deployments without OTP_PROVIDER.
            $farazConfigured = config('services.farazsms.api_key')
                && config('services.farazsms.pattern_code')
                && config('services.farazsms.line_number');

            if ($farazConfigured) {
                return $app->make(FarazSmsOtpDelivery::class);
            }

            $ippanelConfigured = config('services.ippanel.api_key')
                && config('services.ippanel.pattern_code')
                && config('services.ippanel.from_number');

            return $ippanelConfigured
                ? $app->make(IppanelOtpDelivery::class)
                : $app->make(DisabledOtpDelivery::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
    }
}

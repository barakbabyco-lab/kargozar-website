<?php

namespace App\\Providers;

use App\\Services\\DisabledOtpDelivery;
use App\\Services\\FarazSmsOtpDelivery;
use App\\Services\\IppanelOtpDelivery;
use App\\Services\\OtpDelivery;
use App\\Services\\Support\\GuidedSupportAssistant;
use App\\Services\\Support\\SupportAssistant;
use Illuminate\\Support\\Facades\\Schema;
use Illuminate\\Support\\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SupportAssistant::class, GuidedSupportAssistant::class);

        $this->app->bind(OtpDelivery::class, function ($app): OtpDelivery {
            return match (config('services.otp.provider')) {
                'farazsms' => $app->make(FarazSmsOtpDelivery::class),
                'ippanel' => $app->make(IppanelOtpDelivery::class),
                default => $app->make(DisabledOtpDelivery::class),
            };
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

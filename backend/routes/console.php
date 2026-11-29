<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('farazsms:inspect-account', function () {
    $apiKey = (string) config('services.farazsms.api_key');

    if ($apiKey === '') {
        $this->error('FARAZSMS_API_KEY is not configured in the server environment.');

        return self::FAILURE;
    }

    foreach ([
        'Accessible sender lines' => '/ws/v1/lines/accessible',
        'SMS patterns and their variables' => '/ws/v1/patterns',
    ] as $label => $path) {
        $response = Http::acceptJson()
            ->withHeaders(['Api-Key' => $apiKey])
            ->timeout(20)
            ->get('https://api.iranpayamak.com'.$path);

        $this->newLine();
        $this->info($label);

        if (! $response->successful()) {
            $this->error('FarazSMS API request failed with HTTP '.$response->status().'.');
            $this->line((string) $response->body());

            return self::FAILURE;
        }

        $this->line(json_encode(
            $response->json(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        ));
    }

    return self::SUCCESS;
})->purpose('Inspect FarazSMS sender lines and approved pattern variables without exposing the API key');

Schedule::command('kargozar:cleanup-expired')->dailyAt('02:30')->withoutOverlapping();

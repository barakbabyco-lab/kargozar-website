<?php

namespace App\\Services;

use Illuminate\\Support\\Facades\\Http;
use RuntimeException;

class FarazSmsOtpDelivery implements OtpDelivery
{
    public function send(string $mobile, string $code): void
    {
        $apiKey = (string) config('services.farazsms.api_key');
        $patternCode = (string) config('services.farazsms.pattern_code');
        $lineNumber = (string) config('services.farazsms.line_number');

        if ($apiKey === '' || $patternCode === '' || $lineNumber === '') {
            throw new RuntimeException('FarazSMS OTP configuration is incomplete.');
        }

        if (preg_match('/^09[0-9]{9}$/', $mobile) !== 1) {
            throw new RuntimeException('Invalid Iranian mobile number for FarazSMS.');
        }

        $response = Http::acceptJson()
            ->withHeaders(['Api-Key' => $apiKey])
            ->timeout(20)
            ->post('https://api.iranpayamak.com/ws/v1/sms/pattern', [
                'code' => $patternCode,
                'attributes' => [
                    'code' => $code,
                ],
                'recipient' => $mobile,
                'line_number' => $lineNumber,
                'number_format' => 'english',
            ]);

        if (! $response->successful() || $response->json('status') !== 'success') {
            throw new RuntimeException('FarazSMS did not accept the OTP message.');
        }
    }
}

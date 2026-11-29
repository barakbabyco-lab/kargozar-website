<?php

namespace Tests\Unit;

use App\Services\FarazSmsOtpDelivery;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class FarazSmsOtpDeliveryTest extends TestCase
{
    public function test_it_sends_an_otp_using_the_farazsms_pattern_api(): void
    {
        config([
            'services.farazsms.api_key' => 'test-api-key',
            'services.farazsms.pattern_code' => 'approved-pattern-code',
            'services.farazsms.line_number' => '90008361',
        ]);

        Http::fake([
            'https://api.iranpayamak.com/ws/v1/sms/pattern' => Http::response([
                'status' => 'success',
                'data' => 0,
                'messages' => 'sent',
            ], 201),
        ]);

        app(FarazSmsOtpDelivery::class)->send('09123456789', '123456');

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.iranpayamak.com/ws/v1/sms/pattern'
                && $request->method() === 'POST'
                && $request->hasHeader('Api-Key', 'test-api-key')
                && $request['code'] === 'approved-pattern-code'
                && $request['attributes'] === ['code' => '123456']
                && $request['recipient'] === '09123456789'
                && $request['line_number'] === '90008361'
                && $request['number_format'] === 'english';
        });
    }

    public function test_it_rejects_an_unaccepted_pattern_request(): void
    {
        config([
            'services.farazsms.api_key' => 'test-api-key',
            'services.farazsms.pattern_code' => 'approved-pattern-code',
            'services.farazsms.line_number' => '90008361',
        ]);

        Http::fake([
            'https://api.iranpayamak.com/ws/v1/sms/pattern' => Http::response([
                'status' => 'error',
                'messages' => 'rejected',
            ], 422),
        ]);

        $this->expectException(RuntimeException::class);

        app(FarazSmsOtpDelivery::class)->send('09123456789', '123456');
    }

    public function test_it_rejects_invalid_mobile_numbers_before_sending(): void
    {
        config([
            'services.farazsms.api_key' => 'test-api-key',
            'services.farazsms.pattern_code' => 'approved-pattern-code',
            'services.farazsms.line_number' => '90008361',
        ]);

        Http::fake();

        try {
            app(FarazSmsOtpDelivery::class)->send('+989123456789', '123456');
            $this->fail('Expected invalid mobile number to be rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Invalid Iranian mobile number', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_it_rejects_incomplete_configuration(): void
    {
        config([
            'services.farazsms.api_key' => '',
            'services.farazsms.pattern_code' => '',
            'services.farazsms.line_number' => '',
        ]);

        Http::fake();

        $this->expectException(RuntimeException::class);

        app(FarazSmsOtpDelivery::class)->send('09123456789', '123456');
    }
}

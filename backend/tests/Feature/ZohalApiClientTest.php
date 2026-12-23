<?php

namespace Tests\Feature;

use App\Services\Zohal\ZohalApiClient;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ZohalApiClientTest extends TestCase
{
    public function test_it_sends_json_requests_to_zohal_with_bearer_authentication(): void
    {
        config([
            'zohal.base_url' => 'https://service.zohal.io',
            'zohal.gateways.mobile.token' => 'mobile-test-token',
        ]);

        Http::fake([
            'service.zohal.io/api/v0/services/inquiry/shahkar' => Http::response([
                'result' => 1,
                'response_body' => [
                    'data' => ['matched' => true],
                    'message' => 'موفق',
                    'error_code' => null,
                ],
            ], 200),
        ]);

        $response = app(ZohalApiClient::class)->post(
            'mobile',
            '/api/v0/services/inquiry/shahkar',
            ['mobile' => '09123456789', 'national_code' => '0012345678'],
        );

        $this->assertSame(1, $response->json('result'));

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://service.zohal.io/api/v0/services/inquiry/shahkar'
                && $request->hasHeader('Authorization', 'Bearer mobile-test-token')
                && $request['mobile'] === '09123456789'
                && $request['national_code'] === '0012345678';
        });
    }

    public function test_it_refuses_to_call_zohal_without_a_server_side_token(): void
    {
        config(['zohal.gateways.postal_code.token' => '']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Zohal token is not configured for gateway: postal_code');

        app(ZohalApiClient::class)->post('postal_code', '/api/v0/services/inquiry/postal_code_inquiry', []);
    }

    public function test_it_sends_postal_code_inquiry_to_the_documented_zohal_endpoint(): void
    {
        config([
            'zohal.base_url' => 'https://service.zohal.io',
            'zohal.gateways.postal_code.token' => 'postal-test-token',
        ]);

        Http::fake([
            'service.zohal.io/api/v0/services/inquiry/postal_code_inquiry' => Http::response([
                'result' => 1,
                'response_body' => [
                    'data' => ['address' => 'تهران، خیابان نمونه'],
                    'message' => 'موفق',
                    'error_code' => null,
                ],
            ], 200),
        ]);

        $response = app(ZohalApiClient::class)->post(
            'postal_code',
            '/api/v0/services/inquiry/postal_code_inquiry',
            ['postal_code' => '1234567890'],
        );

        $this->assertSame(1, $response->json('result'));
        $this->assertSame('تهران، خیابان نمونه', $response->json('response_body.data.address'));

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://service.zohal.io/api/v0/services/inquiry/postal_code_inquiry'
                && $request->hasHeader('Authorization', 'Bearer postal-test-token')
                && $request->hasHeader('Content-Type', 'application/json')
                && $request['postal_code'] === '1234567890';
        });
    }

}

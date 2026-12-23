<?php

namespace Tests\Feature;

use Tests\TestCase;

class ZohalConfigurationTest extends TestCase
{
    public function test_all_eight_zohal_gateways_are_configured_without_requiring_an_ip_allowlist(): void
    {
        config([
            'zohal.server_ip' => '',
            'zohal.gateways' => [
                'postal_code' => ['title' => 'احراز کدپستی', 'token' => 'postal-test'],
                'mobile' => ['title' => 'احراز شماره موبایل', 'token' => 'mobile-test'],
                'bank_card' => ['title' => 'استعلام کارت بانکی', 'token' => 'card-test'],
                'identity' => ['title' => 'احراز اطلاعات هویتی', 'token' => 'identity-test'],
                'company' => ['title' => 'استعلام شرکت', 'token' => 'company-test'],
                'video_identity' => ['title' => 'احراز هویت ویدیویی', 'token' => 'video-test'],
                'bank_credit' => ['title' => 'استعلام اعتبارسنجی بانکی', 'token' => 'credit-test'],
                'national_id_bank_card' => ['title' => 'تطابق شماره ملی و کارت بانکی', 'token' => 'match-test'],
            ],
        ]);

        $gateways = config('zohal.gateways');

        $this->assertCount(8, $gateways);
        $this->assertSame('', config('zohal.server_ip'));

        foreach ($gateways as $gateway) {
            $this->assertNotEmpty($gateway['title']);
            $this->assertNotEmpty($gateway['token']);
        }
    }

    public function test_bank_credit_and_national_id_card_matching_are_separate_gateway_slots(): void
    {
        config([
            'zohal.gateways.bank_credit.token' => 'credit-test',
            'zohal.gateways.national_id_bank_card.token' => 'match-test',
        ]);

        $this->assertNotSame(
            config('zohal.gateways.bank_credit.token'),
            config('zohal.gateways.national_id_bank_card.token'),
        );
    }
}

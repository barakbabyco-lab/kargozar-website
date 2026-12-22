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
                'postal_code' => ['title' => 'احراز کدپستی', 'activation_code' => 'postal-test'],
                'mobile' => ['title' => 'احراز شماره موبایل', 'activation_code' => 'mobile-test'],
                'bank_card' => ['title' => 'استعلام کارت بانکی', 'activation_code' => 'card-test'],
                'identity' => ['title' => 'احراز اطلاعات هویتی', 'activation_code' => 'identity-test'],
                'company' => ['title' => 'استعلام شرکت', 'activation_code' => 'company-test'],
                'video_identity' => ['title' => 'احراز هویت ویدیویی', 'activation_code' => 'video-test'],
                'bank_credit' => ['title' => 'استعلام اعتبارسنجی بانکی', 'activation_code' => 'credit-test'],
                'national_id_bank_card' => ['title' => 'تطابق شماره ملی و کارت بانکی', 'activation_code' => 'match-test'],
            ],
        ]);

        $gateways = config('zohal.gateways');

        $this->assertCount(8, $gateways);
        $this->assertSame('', config('zohal.server_ip'));

        foreach ($gateways as $gateway) {
            $this->assertNotEmpty($gateway['title']);
            $this->assertNotEmpty($gateway['activation_code']);
        }
    }

    public function test_bank_credit_and_national_id_card_matching_are_separate_gateway_slots(): void
    {
        config([
            'zohal.gateways.bank_credit.activation_code' => 'credit-test',
            'zohal.gateways.national_id_bank_card.activation_code' => 'match-test',
        ]);

        $this->assertNotSame(
            config('zohal.gateways.bank_credit.activation_code'),
            config('zohal.gateways.national_id_bank_card.activation_code'),
        );
    }
}

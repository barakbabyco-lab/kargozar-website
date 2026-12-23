<?php

namespace App\Services\Zohal;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ZohalApiClient
{
    private function request(string $gateway): PendingRequest
    {
        $token = (string) config("zohal.gateways.{$gateway}.token", '');
        $baseUrl = rtrim((string) config('zohal.base_url', 'https://service.zohal.io'), '/');

        if ($token === '') {
            throw new RuntimeException("Zohal token is not configured for gateway: {$gateway}.");
        }

        return Http::baseUrl($baseUrl)
            ->acceptJson()
            ->withToken($token)
            ->timeout(30)
            ->connectTimeout(10);
    }

    public function post(string $gateway, string $path, array $payload)
    {
        return $this->request($gateway)->asJson()->post(ltrim($path, '/'), $payload);
    }

    public function postMultipart(string $gateway, string $path, array $payload)
    {
        return $this->request($gateway)->asMultipart()->post(ltrim($path, '/'), $payload);
    }

    public function get(string $gateway, string $path)
    {
        return $this->request($gateway)->get(ltrim($path, '/'));
    }
}

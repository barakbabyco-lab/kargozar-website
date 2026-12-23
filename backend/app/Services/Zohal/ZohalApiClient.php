<?php

namespace App\Services\Zohal;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ZohalApiClient
{
    private function request(string $service): PendingRequest
    {
        $token = (string) config("zohal.gateways.{$service}.activation_code", '');
        $baseUrl = rtrim((string) config('zohal.base_url', 'https://service.zohal.io'), '/');

        if ($token === '') {
            throw new RuntimeException("Zohal service token is not configured for {$service}.");
        }

        return Http::baseUrl($baseUrl)
            ->acceptJson()
            ->withToken($token)
            ->timeout(30)
            ->connectTimeout(10);
    }

    public function post(string $service, string $path, array $payload)
    {
        return $this->request($service)->asJson()->post(ltrim($path, '/'), $payload);
    }

    public function postMultipart(string $service, string $path, array $payload)
    {
        return $this->request($service)->asMultipart()->post(ltrim($path, '/'), $payload);
    }

    public function get(string $service, string $path)
    {
        return $this->request($service)->get(ltrim($path, '/'));
    }
}

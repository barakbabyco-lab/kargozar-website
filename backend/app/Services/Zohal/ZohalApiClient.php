<?php

namespace App\\Services\\Zohal;

use Illuminate\\Http\\Client\\PendingRequest;
use Illuminate\\Support\\Facades\\Http;
use RuntimeException;

class ZohalApiClient
{
    private function request(): PendingRequest
    {
        $token = (string) config('zohal.api_token', '');
        $baseUrl = rtrim((string) config('zohal.base_url', 'https://service.zohal.io'), '/');

        if ($token === '') {
            throw new RuntimeException('Zohal API token is not configured on the server.');
        }

        return Http::baseUrl($baseUrl)
            ->acceptJson()
            ->withToken($token)
            ->timeout(30)
            ->connectTimeout(10);
    }

    public function post(string $path, array $payload)
    {
        return $this->request()->asJson()->post(ltrim($path, '/'), $payload);
    }

    public function postMultipart(string $path, array $payload)
    {
        return $this->request()->asMultipart()->post(ltrim($path, '/'), $payload);
    }

    public function get(string $path)
    {
        return $this->request()->get(ltrim($path, '/'));
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Zohal\ZohalApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class ZohalVerificationController extends Controller
{
    public function __construct(private readonly ZohalApiClient $zohal)
    {
    }

    public function postalCode(Request $request): JsonResponse
    {
        return $this->forward($request, 'postal_code', 'postal_code', 'postal_code', '/api/v0/services/inquiry/postal_code_inquiry', [
            'postal_code' => ['required', 'string', 'regex:/^[0-9]{10}$/'],
        ]);
    }

    public function mobile(Request $request): JsonResponse
    {
        return $this->forward($request, 'mobile', 'mobile', 'mobile', '/api/v0/services/inquiry/shahkar', [
            'mobile' => ['required', 'string', 'size:11'],
            'national_code' => ['required', 'string', 'size:10'],
        ]);
    }

    public function bankCard(Request $request): JsonResponse
    {
        return $this->forward($request, 'bank_card', 'bank_card', 'bank_card', '/api/v0/services/inquiry/card_inquiry', [
            'card_number' => ['required', 'string', 'size:16'],
        ]);
    }

    public function identity(Request $request): JsonResponse
    {
        return $this->forward($request, 'identity', 'identity', 'identity', '/api/v0/services/inquiry/national_identity_inquiry', [
            'national_code' => ['required', 'string', 'size:10'],
            'birth_date' => ['required', 'string', 'regex:/^\d{4}([\/.-]?)\d{2}\1\d{2}$|^\d{8}$/'],
            'gender' => ['sometimes', 'boolean'],
        ]);
    }

    public function company(Request $request): JsonResponse
    {
        return $this->forward($request, 'company', 'company', 'company', '/api/v0/services/inquiry/company_inquiry', [
            'national_id' => ['required', 'string', 'size:11'],
        ]);
    }

    public function bankCredit(): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'ZOHAL_ENDPOINT_NOT_DOCUMENTED',
                'message' => 'مسیر وب‌سرویس اعتبارسنجی بانکی در مستندات API بارگذاری‌شده وجود ندارد؛ برای جلوگیری از فراخوانی اشتباه، این سرویس غیرفعال است.',
            ],
        ], 501);
    }

    public function nationalIdBankCard(Request $request): JsonResponse
    {
        return $this->forward($request, 'national_id_bank_card', 'national_id_bank_card', 'national_id_bank_card', '/api/v0/services/inquiry/check_card_with_national_code', [
            'national_code' => ['required', 'string', 'size:10'],
            'birth_date' => ['required', 'string', 'regex:/^\d{4}([\/.-]?)\d{2}\1\d{2}$|^\d{8}$/'],
            'card_number' => ['required', 'string', 'size:16'],
        ]);
    }

    public function uploadVideoMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string'],
            'file' => ['required', 'url'],
        ]);

        return $this->send(fn () => $this->zohal->postMultipart(
            'video_identity',
            '/api/v0/services/biometric/media/',
            $validated,
        ));
    }

    public function startVideoIdentity(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'media' => ['required', 'array'],
            'birth_date' => ['required', 'string'],
            'national_code' => ['required', 'string', 'size:10'],
            'national_card_serial' => ['required', 'string', 'size:10'],
            'gender' => ['sometimes', 'string'],
            'callback_url' => ['sometimes', 'url'],
        ]);

        return $this->forwardValidated('video_identity', '/api/v0/services/biometric/session/liveness/', $validated);
    }

    public function videoIdentityResult(string $sessionId): JsonResponse
    {
        return $this->send(fn () => $this->zohal->get(
            'video_identity',
            '/api/v0/services/biometric/session/'.rawurlencode($sessionId).'/result/',
        ));
    }

    private function forward(Request $request, string $service, string $path, array $rules): JsonResponse
    {
        return $this->forwardValidated($service, $path, $request->validate($rules));
    }

    private function forwardValidated(string $service, string $path, array $payload): JsonResponse
    {
        return $this->send(fn () => $this->zohal->post($service, $path, $payload));
    }

    private function send(callable $request): JsonResponse
    {
        try {
            $response = $request();

            return response()->json([
                'provider' => 'zohal',
                'http_status' => $response->status(),
                'provider_response' => $response->json() ?? ['raw' => $response->body()],
            ], $response->status());
        } catch (RuntimeException $exception) {
            return response()->json([
                'error' => [
                    'code' => 'ZOHAL_NOT_CONFIGURED',
                    'message' => $exception->getMessage(),
                ],
            ], 503);
        } catch (Throwable $exception) {
            Log::warning('Zohal API request failed.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'error' => [
                    'code' => 'ZOHAL_CONNECTION_FAILED',
                    'message' => 'ارتباط با سرویس زحل برقرار نشد.',
                ],
            ], 502);
        }
    }
}

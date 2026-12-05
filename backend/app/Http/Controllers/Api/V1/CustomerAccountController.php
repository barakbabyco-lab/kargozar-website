<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CustomerDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerAccountController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $customer = $request->user();

        return response()->json(['data' => [
            'id' => (string) $customer->id,
            'mobile' => $customer->mobile,
            'full_name' => $customer->full_name,
            'mobile_verified' => $customer->mobile_verified_at !== null,
            'profile_prompted_at' => $customer->profile_prompted_at?->toISOString(),
            'needs_name_prompt' => blank($customer->full_name) && $customer->profile_prompted_at === null,
            'verification' => [
                'level' => $customer->mobile_verified_at ? 'mobile_verified' : 'basic',
                'items' => [
                    ['key' => 'mobile', 'title' => 'تأیید شماره موبایل', 'status' => $customer->mobile_verified_at ? 'verified' : 'pending'],
                    ['key' => 'national_id_mobile', 'title' => 'تطابق کد ملی و موبایل (شاهکار)', 'status' => 'not_started'],
                    ['key' => 'postal_code', 'title' => 'استعلام کد پستی', 'status' => 'not_started'],
                    ['key' => 'bank_card', 'title' => 'تطابق کارت بانکی و کد ملی', 'status' => 'not_started'],
                ],
            ],
        ]]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'first_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'نام و نام خانوادگی معتبر نیست.',
                    'fields' => $validator->errors()->toArray(),
                ],
            ], 422);
        }

        $data = $validator->validated();
        $first = trim((string) ($data['first_name'] ?? ''));
        $last = trim((string) ($data['last_name'] ?? ''));
        $fullName = trim($first.' '.$last);

        $customer = $request->user();
        $customer->forceFill([
            'full_name' => $fullName !== '' ? $fullName : null,
            'profile_prompted_at' => now(),
        ])->save();

        return response()->json(['data' => [
            'full_name' => $customer->full_name,
            'display_name' => $customer->full_name ?: $customer->mobile,
            'profile_prompted_at' => $customer->profile_prompted_at?->toISOString(),
        ]]);
    }

    public function documents(Request $request): JsonResponse
    {
        $documents = CustomerDocument::query()
            ->where('customer_id', $request->user()->getAuthIdentifier())
            ->latest()
            ->get()
            ->map(fn (CustomerDocument $document) => $this->documentPayload($document));

        return response()->json(['data' => $documents]);
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'max:20480', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx'],
            'title' => ['nullable', 'string', 'max:160'],
            'category' => ['required', Rule::in(['personal', 'business', 'other'])],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'فایل یا اطلاعات مدرک معتبر نیست. حداکثر حجم هر فایل ۲۰ مگابایت است.',
                    'fields' => $validator->errors()->toArray(),
                ],
            ], 422);
        }

        $file = $request->file('file');
        $path = $file->store('customer-documents/'.$request->user()->getAuthIdentifier(), 'local');

        $document = CustomerDocument::create([
            'customer_id' => $request->user()->getAuthIdentifier(),
            'title' => trim((string) $request->input('title')) ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'category' => $request->input('category'),
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
        ]);

        return response()->json(['data' => $this->documentPayload($document)], 201);
    }

    public function downloadDocument(Request $request, int $documentId): StreamedResponse
    {
        $document = CustomerDocument::query()
            ->where('customer_id', $request->user()->getAuthIdentifier())
            ->whereKey($documentId)
            ->firstOrFail();

        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);

        return Storage::disk($document->disk)->download(
            $document->path,
            $document->original_name,
            ['Content-Type' => $document->mime_type],
        );
    }

    public function deleteDocument(Request $request, int $documentId): JsonResponse
    {
        $document = CustomerDocument::query()
            ->where('customer_id', $request->user()->getAuthIdentifier())
            ->whereKey($documentId)
            ->firstOrFail();

        Storage::disk($document->disk)->delete($document->path);
        $document->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    private function documentPayload(CustomerDocument $document): array
    {
        return [
            'id' => (string) $document->id,
            'title' => $document->title,
            'category' => $document->category,
            'original_name' => $document->original_name,
            'mime_type' => $document->mime_type,
            'size' => $document->size,
            'created_at' => $document->created_at?->toISOString(),
            'download_url' => '/api/v1/me/documents/'.$document->id.'/download',
        ];
    }
}

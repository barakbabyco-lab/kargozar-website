<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CustomerDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
            'name_prompted' => $customer->full_name !== null || $customer->name_prompted_at !== null,
            'created_at' => $customer->created_at?->toISOString(),
        ]]);
    }

    public function update(Request $request): JsonResponse
    {
        if ($request->boolean('skip_name_prompt')) {
            $request->user()->forceFill(['name_prompted_at' => now()])->save();

            return response()->json(['data' => [
                'full_name' => $request->user()->full_name,
                'name_prompted' => true,
            ]]);
        }

        $validator = Validator::make($request->all(), [
            'first_name' => ['required', 'string', 'min:2', 'max:80'],
            'last_name' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'نام و نام خانوادگی را به‌درستی وارد کنید.',
                    'fields' => $validator->errors()->toArray(),
                ],
            ], 422);
        }

        $data = $validator->validated();
        $fullName = trim($data['first_name'].' '.$data['last_name']);
        $request->user()->forceFill(['full_name' => $fullName, 'name_prompted_at' => now()])->save();

        return response()->json(['data' => [
            'full_name' => $request->user()->full_name,
            'name_prompted' => true,
        ]]);
    }

    public function documents(Request $request): JsonResponse
    {
        $items = CustomerDocument::query()
            ->where('customer_id', $request->user()->getAuthIdentifier())
            ->latest()
            ->get()
            ->map(fn (CustomerDocument $document) => [
                'id' => (string) $document->id,
                'name' => $document->original_name,
                'mime_type' => $document->mime_type,
                'size_bytes' => $document->size_bytes,
                'created_at' => $document->created_at?->toISOString(),
            ]);

        return response()->json(['data' => $items]);
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'document' => ['required', 'file', 'max:20480', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'فایل معتبر نیست. فرمت‌های PDF، تصویر و Word تا حجم ۲۰ مگابایت پذیرفته می‌شوند.',
                    'fields' => $validator->errors()->toArray(),
                ],
            ], 422);
        }

        $file = $request->file('document');
        $customerId = $request->user()->getAuthIdentifier();
        $path = $file->store('customer-documents/'.$customerId, 'local');

        $document = CustomerDocument::create([
            'customer_id' => $customerId,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'stored_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
        ]);

        return response()->json(['data' => [
            'id' => (string) $document->id,
            'name' => $document->original_name,
            'mime_type' => $document->mime_type,
            'size_bytes' => $document->size_bytes,
            'created_at' => $document->created_at?->toISOString(),
        ]], 201);
    }

    public function downloadDocument(Request $request, int $documentId): BinaryFileResponse
    {
        $document = CustomerDocument::query()
            ->where('customer_id', $request->user()->getAuthIdentifier())
            ->whereKey($documentId)
            ->firstOrFail();

        abort_unless(Storage::disk('local')->exists($document->stored_path), 404);

        return response()->download(
            Storage::disk('local')->path($document->stored_path),
            $document->original_name,
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }
}

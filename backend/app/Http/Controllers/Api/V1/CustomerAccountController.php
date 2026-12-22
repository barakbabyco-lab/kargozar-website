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
            'profile_schema_version' => 1,
            'mobile' => $customer->mobile,
            'username' => $customer->username,
            'username_required' => blank($customer->username),
            'full_name' => $customer->full_name,
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'father_name' => $customer->father_name,
            'birth_date' => $customer->birth_date,
            'place_of_issue' => $customer->place_of_issue,
            'identity_number' => $customer->identity_number,
            'national_code' => $customer->national_code,
            'email' => $customer->email,
            'postal_address' => $customer->postal_address,
            'postal_code' => $customer->postal_code,
            'secondary_phone_1' => $customer->secondary_phone_1,
            'secondary_phone_2' => $customer->secondary_phone_2,
            'mobile_verified' => $customer->mobile_verified_at !== null,
            'name_prompted' => $customer->full_name !== null || $customer->name_prompted_at !== null,
            'created_at' => $customer->created_at?->toISOString(),
        ]]);
    }

    public function updateUsername(Request $request): JsonResponse
    {
        $customer = $request->user();

        if (filled($customer->username)) {
            return response()->json([
                'error' => [
                    'code' => 'USERNAME_ALREADY_SET',
                    'message' => 'نام کاربری این حساب قبلاً ثبت شده است.',
                ],
            ], 409);
        }

        $rawUsername = trim((string) $request->input('username', ''));
        $rawUsername = strtr($rawUsername, ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک']);
        $request->merge(['username' => mb_strtolower($rawUsername, 'UTF-8')]);

        $validator = Validator::make($request->all(), [
            'username' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:/^[\\p{L}\\p{N}][\\p{L}\\p{N}_.-]{2,29}$/u',
                'unique:customers,username',
            ],
        ], [
            'username.required' => 'نام کاربری را وارد کنید.',
            'username.min' => 'نام کاربری باید حداقل ۳ نویسه باشد.',
            'username.max' => 'نام کاربری نمی‌تواند بیش از ۳۰ نویسه باشد.',
            'username.regex' => 'نام کاربری فقط می‌تواند شامل حروف، اعداد، نقطه، خط تیره و زیرخط باشد و باید با حرف یا عدد شروع شود.',
            'username.unique' => 'این نام کاربری قبلاً انتخاب شده است؛ نام دیگری وارد کنید.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'نام کاربری معتبر نیست.',
                    'fields' => $validator->errors()->toArray(),
                ],
            ], 422);
        }

        try {
            $customer->forceFill(['username' => $validator->validated()['username']])->save();
        } catch (\\Illuminate\\Database\\QueryException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'duplicate')) {
                return response()->json([
                    'error' => [
                        'code' => 'USERNAME_TAKEN',
                        'message' => 'این نام کاربری قبلاً انتخاب شده است؛ نام دیگری وارد کنید.',
                    ],
                ], 409);
            }
            throw $exception;
        }

        return response()->json(['data' => [
            'username' => $customer->username,
            'username_required' => false,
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

        $digitMap = ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9'];
        foreach (['national_code', 'postal_code', 'secondary_phone_1', 'secondary_phone_2'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => strtr($request->input($field), $digitMap)]);
            }
        }

        $validator = Validator::make($request->all(), [
            'first_name' => ['required', 'string', 'min:2', 'max:80'],
            'last_name' => ['required', 'string', 'min:2', 'max:80'],
            'father_name' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'string', 'regex:/^(13|14)[0-9]{2}\\/(0[1-9]|1[0-2])\\/(0[1-9]|[12][0-9]|3[01])$/'],
            'place_of_issue' => ['nullable', 'string', 'max:100'],
            'identity_number' => ['nullable', 'string', 'max:20'],
            'national_code' => ['nullable', 'string', 'regex:/^[0-9]{10}$/', function ($attribute, $value, $fail) {
                if (! $this->isValidIranianNationalCode($value)) {
                    $fail('کد ملی واردشده معتبر نیست.');
                }
            }],
            'email' => ['nullable', 'email', 'max:190'],
            'postal_address' => ['nullable', 'string', 'max:2000'],
            'postal_code' => ['nullable', 'string', 'regex:/^[0-9]{10}$/'],
            'secondary_phone_1' => ['nullable', 'string', 'regex:/^[0-9]{7,15}$/'],
            'secondary_phone_2' => ['nullable', 'string', 'regex:/^[0-9]{7,15}$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'اطلاعات واردشده را بررسی کنید.',
                    'fields' => $validator->errors()->toArray(),
                ],
            ], 422);
        }

        $data = $validator->validated();
        $fullName = trim($data['first_name'].' '.$data['last_name']);
        $request->user()->forceFill($data + [
            'full_name' => $fullName,
            'name_prompted_at' => now(),
        ])->save();

        return response()->json(['data' => [
            'full_name' => $request->user()->full_name,
            'name_prompted' => true,
        ]]);
    }

    private function isValidIranianNationalCode(string $code): bool
    {
        if (preg_match('/^([0-9])\\1{9}$/', $code)) {
            return false;
        }

        $sum = 0;
        for ($index = 0; $index < 9; $index++) {
            $sum += (int) $code[$index] * (10 - $index);
        }
        $remainder = $sum % 11;
        $check = (int) $code[9];

        return $remainder < 2 ? $check === $remainder : $check === 11 - $remainder;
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
                'document_type' => $document->document_type ?? 'other_1',
                'created_at' => $document->created_at?->toISOString(),
            ]);

        return response()->json(['data' => $items]);
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'document' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp'],
            'document_type' => ['nullable', 'string', 'in:national_id_front,national_id_back,national_id_receipt,birth_certificate,ownership,other_1,other_2,other_3'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'فایل معتبر نیست. فرمت‌های PDF، JPG، PNG و WebP تا حجم ۱۰ مگابایت پذیرفته می‌شوند.',
                    'fields' => $validator->errors()->toArray(),
                ],
            ], 422);
        }

        $data = $validator->validated();
        $file = $request->file('document');
        $customerId = $request->user()->getAuthIdentifier();
        $path = $file->store('customer-documents/'.$customerId, 'local');

        $document = CustomerDocument::create([
            'customer_id' => $customerId,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'stored_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'document_type' => $data['document_type'] ?? 'other_1',
        ]);

        return response()->json(['data' => [
            'id' => (string) $document->id,
            'name' => $document->original_name,
            'mime_type' => $document->mime_type,
            'size_bytes' => $document->size_bytes,
            'document_type' => $document->document_type,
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

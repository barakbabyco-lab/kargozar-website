<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\BusinessWarehouse;
use App\Services\Accounting\BrandingAssetProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BusinessWorkspaceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businesses = Business::query()
            ->whereHas('memberships', function ($query) use ($request): void {
                $query->where('customer_id', $request->user()->getAuthIdentifier())
                    ->where('status', 'active');
            })
            ->with(['memberships' => function ($query) use ($request): void {
                $query->where('customer_id', $request->user()->getAuthIdentifier())
                    ->where('status', 'active');
            }, 'entitlements'])
            ->orderBy('display_name')
            ->get();

        return response()->json(['data' => $businesses]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'display_name' => ['required', 'string', 'min:2', 'max:160'],
            'legal_name' => ['nullable', 'string', 'max:191'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'اطلاعات ارسالی معتبر نیست.',
                    'details' => $validator->errors(),
                ],
            ], 422);
        }

        $business = DB::transaction(function () use ($request, $validator): Business {
            $business = Business::create([
                'owner_customer_id' => $request->user()->getAuthIdentifier(),
                'display_name' => $validator->validated()['display_name'],
                'legal_name' => $validator->validated()['legal_name'] ?? null,
                'status' => 'active',
            ]);

            BusinessMembership::create([
                'business_id' => $business->id,
                'customer_id' => $request->user()->getAuthIdentifier(),
                'role' => 'owner',
                'status' => 'active',
                'joined_at' => now(),
            ]);

            $business->entitlements()->create([
                'module_key' => 'accounting_web',
                'status' => 'trial',
                'starts_at' => now(),
                'expires_at' => now()->addDays(14),
            ]);

            $sequenceKeys = [
                'party', 'item', 'warehouse', 'sales_invoice', 'purchase_invoice',
                'journal', 'receipt', 'payment', 'warehouse_receipt',
                'warehouse_issue', 'warehouse_transfer', 'cash_account', 'cheque',
            ];

            foreach ($sequenceKeys as $sequenceKey) {
                DB::table('business_sequences')->insert([
                    'business_id' => $business->id,
                    'sequence_key' => $sequenceKey,
                    'next_value' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $defaultAccounts = [
                ['code'=>'1100','name'=>'حساب‌های دریافتنی','category'=>'asset','normal_balance'=>'debit'],
                ['code'=>'1120','name'=>'چک‌های دریافتنی','category'=>'asset','normal_balance'=>'debit'],
                ['code'=>'1200','name'=>'موجودی کالا','category'=>'asset','normal_balance'=>'debit'],
                ['code'=>'1300','name'=>'مالیات بر ارزش افزوده خرید','category'=>'asset','normal_balance'=>'debit'],
                ['code'=>'2100','name'=>'حساب‌های پرداختنی','category'=>'liability','normal_balance'=>'credit'],
                ['code'=>'2120','name'=>'چک‌های پرداختنی','category'=>'liability','normal_balance'=>'credit'],
                ['code'=>'2200','name'=>'مالیات بر ارزش افزوده فروش','category'=>'liability','normal_balance'=>'credit'],
                ['code'=>'4100','name'=>'درآمد فروش کالا و خدمات','category'=>'revenue','normal_balance'=>'credit'],
                ['code'=>'4200','name'=>'تخفیفات فروش','category'=>'revenue','normal_balance'=>'debit'],
                ['code'=>'5100','name'=>'هزینه خدمات خریداری‌شده','category'=>'expense','normal_balance'=>'debit'],
                ['code'=>'5200','name'=>'بهای تمام‌شده کالای فروش‌رفته','category'=>'expense','normal_balance'=>'debit'],
                ['code'=>'5300','name'=>'تعدیلات بهای تمام‌شده موجودی','category'=>'expense','normal_balance'=>'debit'],
                ['code'=>'4300','name'=>'سود تسعیر ارز','category'=>'revenue','normal_balance'=>'credit'],
                ['code'=>'5400','name'=>'زیان تسعیر ارز','category'=>'expense','normal_balance'=>'debit'],
                ['code'=>'3900','name'=>'مانده افتتاحیه و تعدیلات موجودی','category'=>'equity','normal_balance'=>'credit'],
                ['code'=>'3100','name'=>'سرمایه و مانده افتتاحیه صندوق و بانک','category'=>'equity','normal_balance'=>'credit'],
            ];
            $now = now();
            DB::table('business_accounts')->insert(array_map(
                fn (array $account): array => [
                    'business_id' => $business->id,
                    ...$account,
                    'is_system' => true,
                    'is_active' => true,
                    'allow_posting' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $defaultAccounts
            ));

            BusinessWarehouse::create([
                'business_id' => $business->id,
                'code' => 1,
                'name' => 'انبار اصلی',
                'is_default' => true,
                'is_active' => true,
            ]);
            DB::table('business_sequences')->where('business_id', $business->id)
                ->where('sequence_key', 'warehouse')->update(['next_value' => 2, 'updated_at' => now()]);

            return $business->load(['memberships', 'entitlements']);
        });

        return response()->json(['data' => $business], 201);
    }


    public function update(Request $request): JsonResponse
    {
        /** @var Business $business */
        $business = $request->attributes->get('current_business');
        $membership = $request->attributes->get('business_membership');

        if (! $membership || ! in_array($membership->role, ['owner', 'admin'], true)) {
            return response()->json([
                'error' => [
                    'code' => 'BUSINESS_SETTINGS_FORBIDDEN',
                    'message' => 'فقط مالک یا مدیر فضای کسب‌وکار می‌تواند تنظیمات را تغییر دهد.',
                ],
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'display_name' => ['required', 'string', 'min:2', 'max:160'],
            'legal_name' => ['nullable', 'string', 'max:191'],
            'timezone' => ['required', 'timezone'],
            'base_currency' => ['required', 'in:IRR,IRT'],
            'settings' => ['nullable', 'array'],
            'settings.national_id' => ['nullable', 'string', 'max:20'],
            'settings.registration_number' => ['nullable', 'string', 'max:40'],
            'settings.economic_code' => ['nullable', 'string', 'max:40'],
            'settings.phone' => ['nullable', 'string', 'max:30'],
            'settings.email' => ['nullable', 'email', 'max:191'],
            'settings.website' => ['nullable', 'url', 'max:500'],
            'settings.postal_code' => ['nullable', 'string', 'max:20'],
            'settings.address' => ['nullable', 'string', 'max:1000'],
            'settings.fiscal_year_start' => ['nullable', 'date'],
            'settings.fiscal_year_end' => ['nullable', 'date', 'after_or_equal:settings.fiscal_year_start'],
            'settings.tax_enabled' => ['nullable', 'boolean'],
            'settings.default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'settings.invoice_prefix' => ['nullable', 'string', 'max:12'],
            'settings.invoice_footer' => ['nullable', 'string', 'max:1000'],
            'settings.document_header_name' => ['nullable', 'string', 'max:160'],
            'settings.document_subtitle' => ['nullable', 'string', 'max:500'],
            'settings.logo_url' => ['nullable', 'url', 'max:500'],
            'settings.stamp_url' => ['nullable', 'url', 'max:500'],
            'settings.signature_url' => ['nullable', 'url', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'اطلاعات تنظیمات معتبر نیست.',
                    'details' => $validator->errors(),
                ],
            ], 422);
        }

        $data = $validator->validated();
        $business->fill([
            'display_name' => $data['display_name'],
            'legal_name' => $data['legal_name'] ?? null,
            'timezone' => $data['timezone'],
            'base_currency' => $data['base_currency'],
            'settings' => array_merge($business->settings ?? [], $data['settings'] ?? []),
        ]);
        $business->save();

        return response()->json(['data' => $business->fresh()]);
    }

    public function uploadBrandingAsset(Request $request, string $businessRouteId, string $asset, BrandingAssetProcessor $processor): JsonResponse
    {
        /** @var Business $business */
        $business = $request->attributes->get('current_business');
        $membership = $request->attributes->get('business_membership');

        if (! $membership || ! in_array($membership->role, ['owner', 'admin'], true)) {
            return response()->json([
                'error' => ['code' => 'BUSINESS_SETTINGS_FORBIDDEN', 'message' => 'فقط مالک یا مدیر می‌تواند فایل‌های اسناد را تغییر دهد.'],
            ], 403);
        }

        if (! in_array($asset, ['logo', 'stamp', 'signature'], true)) {
            return response()->json([
                'error' => ['code' => 'INVALID_BRANDING_ASSET', 'message' => 'نوع فایل درخواستی معتبر نیست.'],
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => ['code' => 'INVALID_BRANDING_FILE', 'message' => 'فایل باید تصویر PNG، JPG یا WEBP و حداکثر ۱۲ مگابایت باشد.', 'details' => $validator->errors()],
            ], 422);
        }

        $file = $request->file('file');
        $originalName = Str::uuid().'.'.$file->guessExtension();
        $originalPath = $file->storeAs('business-branding/'.$business->id.'/originals', $originalName, 'local');

        try {
            $processed = $processor->process($file, $asset, (int) $business->id);
        } catch (\RuntimeException $exception) {
            Storage::disk('local')->delete($originalPath);
            $status = str_contains($exception->getMessage(), 'افزونه GD') ? 503 : 422;
            return response()->json([
                'error' => ['code' => 'BRANDING_IMAGE_PROCESSING_FAILED', 'message' => $exception->getMessage()],
            ], $status);
        }

        $settings = $business->settings ?? [];
        $urlKey = $asset.'_url';
        $pathKey = $asset.'_path';
        $originalKey = $asset.'_original_path';
        $oldPath = $settings[$pathKey] ?? null;
        $oldOriginal = $settings[$originalKey] ?? null;

        $settings[$urlKey] = $processed['url'];
        $settings[$pathKey] = $processed['path'];
        $settings[$originalKey] = $originalPath;
        $settings[$asset.'_dimensions'] = $processed['width'].'x'.$processed['height'];
        $settings[$asset.'_processed_at'] = now()->toIso8601String();
        $business->forceFill(['settings' => $settings])->save();

        $ownedPrefix = 'accounting-assets/'.$business->id.'/';
        if (is_string($oldPath) && str_starts_with($oldPath, $ownedPrefix) && $oldPath !== $processed['path']) {
            File::delete($processor->absolutePublicPath($oldPath));
        }
        if (is_string($oldOriginal) && str_starts_with($oldOriginal, 'business-branding/'.$business->id.'/')) {
            Storage::disk('local')->delete($oldOriginal);
        }

        return response()->json([
            'data' => [
                'asset' => $asset,
                'url' => $processed['url'],
                'width' => $processed['width'],
                'height' => $processed['height'],
                'business' => $business->fresh(),
            ],
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        /** @var Business $business */
        $business = $request->attributes->get('current_business');

        return response()->json([
            'data' => $business->load(['memberships.customer:id,mobile,full_name', 'entitlements']),
        ]);
    }
}

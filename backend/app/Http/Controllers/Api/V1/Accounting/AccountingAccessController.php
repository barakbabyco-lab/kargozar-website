<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountingAccessController extends Controller
{
    private function assertManager(Request $request): ?JsonResponse
    {
        $membership = $request->attributes->get('business_membership');
        if (! $membership || ! in_array($membership->role, ['owner', 'admin'], true)) {
            return response()->json([
                'error' => ['code' => 'ACCOUNTING_ACCESS_MANAGEMENT_FORBIDDEN', 'message' => 'فقط مالک یا مدیر کسب‌وکار می‌تواند دسترسی حسابداری کاربران را مدیریت کند.'],
            ], 403);
        }

        return null;
    }

    public function index(Request $request): JsonResponse
    {
        if ($forbidden = $this->assertManager($request)) {
            return $forbidden;
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = BusinessMembership::query()->where('business_id', $businessId)
            ->with('customer:id,mobile,full_name')
            ->orderBy('role')->orderBy('id')
            ->get(['id', 'business_id', 'customer_id', 'role', 'status', 'permissions']);

        $accounts = DB::table('business_accounts')->where('business_id', $businessId)
            ->orderBy('code')->get(['id', 'code', 'name', 'category', 'is_active']);
        $selectedDocumentIds = $rows->flatMap(function (BusinessMembership $row): array {
            $permissions = $row->permissions ?? [];
            if (is_string($permissions)) {
                $permissions = json_decode($permissions, true) ?: [];
            }

            return data_get($permissions, 'accounting.documents.ids', []);
        })->map(fn ($id) => (int) $id)->filter(fn (int $id) => $id > 0)->unique()->values();
        $recentDocumentIds = DB::table('journal_entries')->where('business_id', $businessId)
            ->orderByDesc('entry_date')->orderByDesc('number')->limit(1000)->pluck('id');
        $documentIds = $recentDocumentIds->merge($selectedDocumentIds)->unique()->values();
        $documents = DB::table('journal_entries')->where('business_id', $businessId)
            ->whereIn('id', $documentIds)->orderByDesc('entry_date')->orderByDesc('number')
            ->get(['id', 'number', 'entry_date', 'description', 'source_type']);

        return response()->json([
            'data' => $rows,
            'accounts' => $accounts,
            'documents' => $documents,
            'documents_limit' => 1000,
        ]);
    }

    public function update(Request $request, int $membership): JsonResponse
    {
        if ($forbidden = $this->assertManager($request)) {
            return $forbidden;
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $target = BusinessMembership::query()->where('business_id', $businessId)->findOrFail($membership);
        if (in_array($target->role, ['owner', 'admin'], true)) {
            return response()->json([
                'error' => ['code' => 'PRIVILEGED_MEMBERSHIP_LOCKED', 'message' => 'محدودیت حسابداری برای مالک یا مدیر اصلی از این مسیر اعمال نمی‌شود.'],
            ], 409);
        }

        $data = $request->validate([
            'accounts_mode' => ['required', 'in:all,selected'],
            'account_ids' => ['sometimes', 'array', 'max:500'],
            'account_ids.*' => ['integer', 'min:1'],
            'documents_mode' => ['required', 'in:all,selected'],
            'document_ids' => ['sometimes', 'array', 'max:5000'],
            'document_ids.*' => ['integer', 'min:1'],
        ]);

        $accountIds = array_values(array_unique(array_map('intval', $data['account_ids'] ?? [])));
        $documentIds = array_values(array_unique(array_map('intval', $data['document_ids'] ?? [])));

        if ($data['accounts_mode'] === 'selected' && $accountIds !== []
            && DB::table('business_accounts')->where('business_id', $businessId)->whereIn('id', $accountIds)->count() !== count($accountIds)) {
            return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_SCOPE_INVALID', 'message' => 'یک یا چند حساب انتخاب‌شده متعلق به این کسب‌وکار نیست.']], 422);
        }

        if ($data['documents_mode'] === 'selected' && $documentIds !== []
            && DB::table('journal_entries')->where('business_id', $businessId)->whereIn('id', $documentIds)->count() !== count($documentIds)) {
            return response()->json(['error' => ['code' => 'DOCUMENT_ACCESS_SCOPE_INVALID', 'message' => 'یک یا چند سند انتخاب‌شده متعلق به این کسب‌وکار نیست.']], 422);
        }

        $permissions = $target->permissions ?? [];
        $permissions['accounting'] = array_merge($permissions['accounting'] ?? [], [
            'accounts' => ['mode' => $data['accounts_mode'], 'ids' => $accountIds],
            'documents' => ['mode' => $data['documents_mode'], 'ids' => $documentIds],
        ]);
        $target->forceFill(['permissions' => $permissions])->save();

        return response()->json(['data' => $target->fresh()->load('customer:id,mobile,full_name')]);
    }
}

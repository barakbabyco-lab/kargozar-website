<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Services\Accounting\AccountingAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    private function businessId(Request $request): int
    {
        return (int) $request->attributes->get('current_business')->id;
    }

    public function index(Request $request, AccountingAccessService $access): JsonResponse
    {
        $query = BusinessAccount::query()
            ->where('business_id', $this->businessId($request))
            ->with('parent:id,code,name')
            ->withCount('children')
            ->orderBy('code');
        $rows = $query->get();
        $allowedAccountIds = $access->selectedAccountIds($request);
        if ($allowedAccountIds !== null) {
            $allowedLookup = array_fill_keys($allowedAccountIds, true);
            $rows = $rows->filter(fn (BusinessAccount $account): bool => isset($allowedLookup[(int) $account->id]))->values();
        }

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request): JsonResponse
    {
        $businessId = $this->businessId($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:16', 'regex:/^[0-9A-Za-z._-]+$/', Rule::unique('business_accounts')->where('business_id', $businessId)],
            'name' => ['required', 'string', 'max:191'],
            'category' => ['required', Rule::in(['asset', 'liability', 'equity', 'revenue', 'expense'])],
            'normal_balance' => ['required', Rule::in(['debit', 'credit'])],
            'parent_id' => ['nullable', 'integer'],
            'allow_posting' => ['sometimes', 'boolean'],
            'monetary_classification' => ['sometimes', Rule::in(['unclassified', 'monetary', 'non_monetary'])],
        ]);

        $classification = $data['monetary_classification'] ?? 'unclassified';
        $allowPosting = $data['allow_posting'] ?? true;
        if ($classification !== 'unclassified' && (! in_array($data['category'], ['asset', 'liability'], true) || ! $allowPosting)) {
            return response()->json(['error' => ['code' => 'INVALID_MONETARY_CLASSIFICATION', 'message' => 'ماهیت پولی یا غیرپولی فقط برای حساب‌های قابل ثبت از گروه دارایی و بدهی قابل تعیین است.']], 422);
        }

        $parent = null;
        if (! empty($data['parent_id'])) {
            $parent = BusinessAccount::query()->where('business_id', $businessId)->find($data['parent_id']);
            if (! $parent || $parent->category !== $data['category'] || $parent->allow_posting) {
                return response()->json(['error' => ['code' => 'INVALID_ACCOUNT_PARENT', 'message' => 'حساب بالادستی باید متعلق به همین کسب‌وکار، هم‌گروه و غیرقابل ثبت باشد.']], 422);
            }
        }

        $account = BusinessAccount::create([
            'business_id' => $businessId,
            'code' => $data['code'],
            'name' => $data['name'],
            'category' => $data['category'],
            'normal_balance' => $data['normal_balance'],
            'parent_id' => $parent?->id,
            'is_system' => false,
            'is_active' => true,
            'allow_posting' => $allowPosting,
            'monetary_classification' => $classification,
        ]);

        return response()->json(['data' => $account], 201);
    }

    public function update(Request $request, int $account, AccountingAccessService $access): JsonResponse
    {
        $businessId = $this->businessId($request);
        $record = BusinessAccount::query()->where('business_id', $businessId)->findOrFail($account);
        abort_unless($access->canAccessAccount($request, (int) $record->id), 404);
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:16', 'regex:/^[0-9A-Za-z._-]+$/', Rule::unique('business_accounts')->where('business_id', $businessId)->ignore($record->id)],
            'name' => ['sometimes', 'required', 'string', 'max:191'],
            'category' => ['sometimes', 'required', Rule::in(['asset', 'liability', 'equity', 'revenue', 'expense'])],
            'normal_balance' => ['sometimes', 'required', Rule::in(['debit', 'credit'])],
            'parent_id' => ['sometimes', 'nullable', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
            'allow_posting' => ['sometimes', 'boolean'],
            'monetary_classification' => ['sometimes', Rule::in(['unclassified', 'monetary', 'non_monetary'])],
        ]);

        if ($record->is_system && (isset($data['code']) || isset($data['category']) || array_key_exists('parent_id', $data))) {
            return response()->json(['error' => ['code' => 'SYSTEM_ACCOUNT_PROTECTED', 'message' => 'کد، گروه و ساختار حساب سیستمی قابل تغییر نیست.']], 409);
        }

        $category = $data['category'] ?? $record->category;
        $classification = $data['monetary_classification'] ?? $record->monetary_classification;
        $allowPosting = $data['allow_posting'] ?? $record->allow_posting;
        if ($classification !== 'unclassified' && (! in_array($category, ['asset', 'liability'], true) || ! $allowPosting)) {
            return response()->json(['error' => ['code' => 'INVALID_MONETARY_CLASSIFICATION', 'message' => 'ماهیت پولی یا غیرپولی فقط برای حساب‌های قابل ثبت از گروه دارایی و بدهی قابل تعیین است.']], 422);
        }
        $parentId = array_key_exists('parent_id', $data) ? $data['parent_id'] : $record->parent_id;
        if ($parentId) {
            $parent = BusinessAccount::query()->where('business_id', $businessId)->find($parentId);
            if (! $parent || $parent->category !== $category) {
                return response()->json(['error' => ['code' => 'INVALID_ACCOUNT_PARENT', 'message' => 'حساب بالادستی معتبر نیست.']], 422);
            }
            // Detect a cycle before checking whether the proposed parent is postable.
            // A descendant can be a postable leaf, but it must never become its own ancestor.
            $ancestor = $parent;
            while ($ancestor) {
                if ($ancestor->id === $record->id) {
                    return response()->json(['error' => ['code' => 'ACCOUNT_HIERARCHY_CYCLE', 'message' => 'ساختار حساب‌ها نمی‌تواند چرخه ایجاد کند.']], 422);
                }
                $ancestor = $ancestor->parent_id
                    ? BusinessAccount::query()->where('business_id', $businessId)->find($ancestor->parent_id)
                    : null;
            }
            if ($parent->allow_posting) {
                return response()->json(['error' => ['code' => 'INVALID_ACCOUNT_PARENT', 'message' => 'حساب بالادستی باید گروه غیرقابل ثبت باشد.']], 422);
            }
        }
        $hasFinancialUsage = DB::table('journal_entry_lines')->where('business_account_id', $record->id)->exists()
            || DB::table('business_cash_accounts')->where('business_account_id', $record->id)->exists();
        if ($hasFinancialUsage && (isset($data['category']) || isset($data['normal_balance']))) {
            return response()->json(['error' => ['code' => 'ACCOUNT_FINANCIAL_HISTORY_LOCKED', 'message' => 'گروه و ماهیت حساب دارای سابقه مالی قابل تغییر نیست.']], 409);
        }
        if (($data['is_active'] ?? true) === false && $hasFinancialUsage) {
            return response()->json(['error' => ['code' => 'ACCOUNT_FINANCIAL_HISTORY_LOCKED', 'message' => 'حساب دارای سابقه مالی یا وابستگی فعال قابل غیرفعال‌سازی نیست.']], 409);
        }
        if (isset($data['category']) && $record->children()->exists()) {
            return response()->json(['error' => ['code' => 'ACCOUNT_HAS_CHILDREN', 'message' => 'گروه حساب دارای زیرحساب است و گروه آن قابل تغییر نیست.']], 409);
        }
        if (($data['allow_posting'] ?? false) && $record->children()->exists()) {
            return response()->json(['error' => ['code' => 'ACCOUNT_HAS_CHILDREN', 'message' => 'حساب دارای زیرحساب نمی‌تواند محل ثبت سند باشد.']], 409);
        }
        if (array_key_exists('is_active', $data) && ! $data['is_active'] && $record->children()->where('is_active', true)->exists()) {
            return response()->json(['error' => ['code' => 'ACTIVE_ACCOUNT_CHILDREN', 'message' => 'ابتدا زیرحساب‌های فعال را غیرفعال کنید.']], 409);
        }

        $record->fill($data)->save();

        return response()->json(['data' => $record->fresh()]);
    }

    public function destroy(Request $request, int $account, AccountingAccessService $access): JsonResponse
    {
        $record = BusinessAccount::query()->where('business_id', $this->businessId($request))->findOrFail($account);
        abort_unless($access->canAccessAccount($request, (int) $record->id), 404);
        if ($record->is_system) {
            return response()->json(['error' => ['code' => 'SYSTEM_ACCOUNT_PROTECTED', 'message' => 'حساب سیستمی حذف نمی‌شود؛ در صورت نیاز آن را غیرفعال کنید.']], 409);
        }
        if ($record->children()->exists() || DB::table('journal_entry_lines')->where('business_account_id', $record->id)->exists() ||
            DB::table('business_cash_accounts')->where('business_account_id', $record->id)->exists()) {
            return response()->json(['error' => ['code' => 'ACCOUNT_IN_USE', 'message' => 'حساب دارای زیرحساب یا گردش/وابستگی مالی است و قابل حذف نیست.']], 409);
        }

        $record->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }
}

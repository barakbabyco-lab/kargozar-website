<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingJournalTemplate;
use App\Models\BusinessAccount;
use App\Models\BusinessParty;
use App\Services\Accounting\AccountingAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalTemplateController extends Controller
{
    public function index(Request $request, AccountingAccessService $access): JsonResponse
    {
        $rows = AccountingJournalTemplate::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->orderBy('name')
            ->get()
            ->filter(fn (AccountingJournalTemplate $template): bool => collect($template->lines ?? [])->every(
                fn (array $line): bool => $access->canAccessAccount($request, (int) ($line['account_id'] ?? 0))
            ))
            ->values();

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, AccountingAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:2', 'max:200'],
            'lines.*.account_id' => ['required', 'integer', 'min:1'],
            'lines.*.party_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.cost_center_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.project_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0', 'max:999999999999999999'],
        ]);

        $businessId = (int) $request->attributes->get('current_business')->id;
        $accountIds = collect($validated['lines'])->pluck('account_id')->unique()->values();
        foreach ($accountIds as $accountId) {
            if (! $access->canAccessAccount($request, (int) $accountId)) {
                return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'الگو شامل حسابی خارج از محدوده دسترسی شماست.']], 403);
            }
        }
        $accounts = BusinessAccount::query()
            ->where('business_id', $businessId)->where('is_active', true)->where('allow_posting', true)
            ->whereIn('id', $accountIds)->count();
        if ($accounts !== $accountIds->count()) {
            return response()->json(['error' => ['code' => 'TEMPLATE_ACCOUNT_NOT_FOUND', 'message' => 'یکی از حساب‌های الگو فعال یا قابل ثبت نیست.']], 422);
        }

        $partyIds = collect($validated['lines'])->pluck('party_id')->filter()->unique()->values();
        if ($partyIds->isNotEmpty()) {
            if (BusinessParty::query()->where('business_id', $businessId)->whereIn('id', $partyIds)->count() !== $partyIds->count()) {
                return response()->json(['error' => ['code' => 'TEMPLATE_PARTY_NOT_FOUND', 'message' => 'یکی از طرف‌حساب‌های الگو متعلق به این کسب‌وکار نیست.']], 422);
            }
            if (BusinessParty::query()->where('business_id', $businessId)->whereIn('parent_id', $partyIds)->exists()) {
                return response()->json(['error' => ['code' => 'TEMPLATE_PARTY_GROUP', 'message' => 'در الگو فقط تفصیلی نهایی قابل انتخاب است.']], 422);
            }
        }

        $costCenterIds = collect($validated['lines'])->pluck('cost_center_id')->filter()->unique()->values();
        if ($costCenterIds->isNotEmpty() && DB::table('business_cost_centers')->where('business_id', $businessId)->where('is_active', true)->whereIn('id', $costCenterIds)->count() !== $costCenterIds->count()) {
            return response()->json(['error' => ['code' => 'TEMPLATE_COST_CENTER_NOT_FOUND', 'message' => 'یکی از مراکز هزینه الگو معتبر نیست.']], 422);
        }

        $projectIds = collect($validated['lines'])->pluck('project_id')->filter()->unique()->values();
        if ($projectIds->isNotEmpty() && DB::table('business_projects')->where('business_id', $businessId)->where('status', 'active')->whereIn('id', $projectIds)->count() !== $projectIds->count()) {
            return response()->json(['error' => ['code' => 'TEMPLATE_PROJECT_NOT_FOUND', 'message' => 'یکی از پروژه‌های الگو معتبر نیست.']], 422);
        }

        $template = AccountingJournalTemplate::create([
            'business_id' => $businessId,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'lines' => collect($validated['lines'])->map(fn (array $line): array => [
                'account_id' => (int) $line['account_id'],
                'party_id' => isset($line['party_id']) ? (int) $line['party_id'] : null,
                'cost_center_id' => isset($line['cost_center_id']) ? (int) $line['cost_center_id'] : null,
                'project_id' => isset($line['project_id']) ? (int) $line['project_id'] : null,
                'description' => $line['description'] ?? null,
                'debit' => number_format((float) ($line['debit'] ?? 0), 2, '.', ''),
                'credit' => number_format((float) ($line['credit'] ?? 0), 2, '.', ''),
            ])->values()->all(),
            'created_by' => $request->user()?->id,
        ]);

        return response()->json(['data' => $template], 201);
    }

    public function destroy(Request $request, int $template, AccountingAccessService $access): JsonResponse
    {
        $record = AccountingJournalTemplate::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->findOrFail($template);
        foreach (collect($record->lines ?? []) as $line) {
            if (! $access->canAccessAccount($request, (int) ($line['account_id'] ?? 0))) {
                return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'الگو شامل حسابی خارج از محدوده دسترسی شماست.']], 403);
            }
        }
        $record->delete();

        return response()->json(['data' => ['id' => $record->id, 'deleted' => true]]);
    }
}

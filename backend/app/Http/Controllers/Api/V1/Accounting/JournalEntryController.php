<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\BusinessJournalTemplate;
use App\Models\BusinessParty;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\JournalEntry;
use App\Services\Accounting\BusinessSequenceService;
use App\Services\Accounting\AccountingPeriodService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalEntryController extends Controller
{
    public function accounts(Request $request): JsonResponse
    {
        $rows = BusinessAccount::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'category', 'normal_balance', 'parent_id', 'is_system', 'allow_posting']);

        return response()->json(['data' => $rows]);
    }

    public function index(Request $request): JsonResponse
    {
        $rows = JournalEntry::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with('lines.account:id,code,name', 'lines.party:id,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name')
            ->orderByDesc('entry_date')
            ->orderByDesc('number')
            ->paginate(25);

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, BusinessSequenceService $sequences, AccountingPeriodService $periods): JsonResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['sometimes', 'in:draft,posted'],
            'lines' => ['required', 'array', 'min:2', 'max:200'],
            'lines.*.account_id' => ['required', 'integer', 'min:1'],
            'lines.*.party_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.cost_center_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.project_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.credit' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
        ]);

        $businessId = (int) $request->attributes->get('current_business')->id;
        $status = $validated['status'] ?? 'posted';
        $accountIds = collect($validated['lines'])->pluck('account_id')->unique()->values();
        $accounts = BusinessAccount::query()->where('business_id', $businessId)
            ->where('is_active', true)->where('allow_posting', true)
            ->whereIn('id', $accountIds)->get()->keyBy('id');
        if ($accounts->count() !== $accountIds->count()) {
            return response()->json(['error' => ['code' => 'ACCOUNT_NOT_FOUND', 'message' => 'یکی از حساب‌ها در این کسب‌وکار وجود ندارد یا اجازه ثبت ندارد.']], 422);
        }

        $partyIds = collect($validated['lines'])->pluck('party_id')->filter()->unique()->values();
        if ($partyIds->isNotEmpty()) {
            $validParties = BusinessParty::query()->where('business_id', $businessId)->whereIn('id', $partyIds)->count();
            if ($validParties !== $partyIds->count()) {
                return response()->json(['error' => ['code' => 'PARTY_NOT_FOUND', 'message' => 'یکی از طرف‌حساب‌ها متعلق به این کسب‌وکار نیست.']], 422);
            }
        }
        $costCenterIds = collect($validated['lines'])->pluck('cost_center_id')->filter()->unique()->values();
        if ($costCenterIds->isNotEmpty() && DB::table('business_cost_centers')->where('business_id', $businessId)->whereIn('id', $costCenterIds)->where('is_active', true)->count() !== $costCenterIds->count()) {
            return response()->json(['error' => ['code' => 'COST_CENTER_NOT_FOUND', 'message' => 'مرکز هزینه انتخاب‌شده معتبر یا فعال نیست.']], 422);
        }
        $projectIds = collect($validated['lines'])->pluck('project_id')->filter()->unique()->values();
        if ($projectIds->isNotEmpty() && DB::table('business_projects')->where('business_id', $businessId)->whereIn('id', $projectIds)->where('status', 'active')->count() !== $projectIds->count()) {
            return response()->json(['error' => ['code' => 'PROJECT_NOT_FOUND', 'message' => 'پروژه انتخاب‌شده معتبر یا فعال نیست.']], 422);
        }

        $debitTotal = 0;
        $creditTotal = 0;
        foreach ($validated['lines'] as $line) {
            $debit = (int) round((float) $line['debit'] * 100);
            $credit = (int) round((float) $line['credit'] * 100);
            if (($debit > 0 && $credit > 0) || ($debit === 0 && $credit === 0)) {
                return response()->json(['error' => ['code' => 'INVALID_JOURNAL_LINE', 'message' => 'هر ردیف سند باید فقط در یک طرف و با مبلغ بیشتر از صفر ثبت شود.']], 422);
            }
            $debitTotal += $debit;
            $creditTotal += $credit;
        }
        if ($debitTotal !== $creditTotal) {
            return response()->json(['error' => ['code' => 'JOURNAL_NOT_BALANCED', 'message' => 'جمع بدهکار و بستانکار سند باید برابر باشد.']], 422);
        }

        $entry = DB::transaction(function () use ($businessId, $validated, $sequences, $accounts, $periods, $status): JournalEntry {
            $periods->assertOpen($businessId, $validated['entry_date']);
            $number = $sequences->next($businessId, 'journal');
            $entry = JournalEntry::create([
                'business_id' => $businessId,
                'number' => $number,
                'entry_date' => $validated['entry_date'],
                'status' => $status,
                'source_type' => 'manual',
                'source_id' => $number,
                'description' => $validated['description'] ?? null,
                'posted_at' => $status === 'posted' ? now() : null,
            ]);

            foreach ($validated['lines'] as $line) {
                $entry->lines()->create([
                    'business_account_id' => $accounts->get($line['account_id'])->id,
                    'party_id' => $line['party_id'] ?? null,
                    'cost_center_id' => $line['cost_center_id'] ?? null,
                    'project_id' => $line['project_id'] ?? null,
                    'description' => $line['description'] ?? null,
                    'debit' => number_format(round((float) $line['debit'], 2), 2, '.', ''),
                    'credit' => number_format(round((float) $line['credit'], 2), 2, '.', ''),
                ]);
            }

            return $entry->fresh()->load('lines.account:id,code,name', 'lines.party:id,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name');
        });

        return response()->json(['data' => $entry], 201);
    }

    public function post(Request $request, int $entry, AccountingPeriodService $periods): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = DB::transaction(function () use ($businessId, $entry, $periods, $request): JournalEntry {
            $journal = JournalEntry::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($entry);
            if ($journal->status === 'posted') {
                return $journal->fresh()->load('lines.account:id,code,name', 'lines.party:id,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name');
            }
            if ($journal->status !== 'approved') {
                abort(response()->json(['error' => ['code' => 'JOURNAL_STATUS_INVALID', 'message' => 'برای ثبت در دفتر، سند ابتدا باید تأیید شود.']], 409));
            }
            $membership = DB::table('business_memberships')->where('business_id', $businessId)->where('customer_id', $request->user()->id)->where('status', 'active')->first();
            if (! $membership || ! in_array($membership->role, ['owner', 'admin'], true)) {
                abort(403, 'فقط مالک یا مدیر کسب‌وکار می‌تواند سند تأییدشده را در دفتر ثبت کند.');
            }
            $periods->assertOpen($businessId, $journal->entry_date->toDateString());
            $journal->update(['status' => 'posted', 'posted_at' => now()]);
            return $journal->fresh()->load('lines.account:id,code,name', 'lines.party:id,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name');
        });

        return response()->json(['data' => $record]);
    }

    public function update(Request $request, int $entry, AccountingPeriodService $periods): JsonResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:2', 'max:200'],
            'lines.*.account_id' => ['required', 'integer', 'min:1'],
            'lines.*.party_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.cost_center_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.project_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.credit' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
        ]);

        $businessId = (int) $request->attributes->get('current_business')->id;
        $accountIds = collect($validated['lines'])->pluck('account_id')->unique()->values();
        $accounts = BusinessAccount::query()->where('business_id', $businessId)
            ->where('is_active', true)->where('allow_posting', true)
            ->whereIn('id', $accountIds)->get()->keyBy('id');
        if ($accounts->count() !== $accountIds->count()) {
            return response()->json(['error' => ['code' => 'ACCOUNT_NOT_FOUND', 'message' => 'یکی از حساب‌ها در این کسب‌وکار وجود ندارد یا اجازه ثبت ندارد.']], 422);
        }

        $partyIds = collect($validated['lines'])->pluck('party_id')->filter()->unique()->values();
        if ($partyIds->isNotEmpty()) {
            $validParties = BusinessParty::query()->where('business_id', $businessId)->whereIn('id', $partyIds)->count();
            if ($validParties !== $partyIds->count()) {
                return response()->json(['error' => ['code' => 'PARTY_NOT_FOUND', 'message' => 'یکی از طرف‌حساب‌ها متعلق به این کسب‌وکار نیست.']], 422);
            }
        }
        $costCenterIds = collect($validated['lines'])->pluck('cost_center_id')->filter()->unique()->values();
        if ($costCenterIds->isNotEmpty() && DB::table('business_cost_centers')->where('business_id', $businessId)->whereIn('id', $costCenterIds)->where('is_active', true)->count() !== $costCenterIds->count()) {
            return response()->json(['error' => ['code' => 'COST_CENTER_NOT_FOUND', 'message' => 'مرکز هزینه انتخاب‌شده معتبر یا فعال نیست.']], 422);
        }
        $projectIds = collect($validated['lines'])->pluck('project_id')->filter()->unique()->values();
        if ($projectIds->isNotEmpty() && DB::table('business_projects')->where('business_id', $businessId)->whereIn('id', $projectIds)->where('status', 'active')->count() !== $projectIds->count()) {
            return response()->json(['error' => ['code' => 'PROJECT_NOT_FOUND', 'message' => 'پروژه انتخاب‌شده معتبر یا فعال نیست.']], 422);
        }

        $debitTotal = 0;
        $creditTotal = 0;
        foreach ($validated['lines'] as $line) {
            $debit = (int) round((float) $line['debit'] * 100);
            $credit = (int) round((float) $line['credit'] * 100);
            if (($debit > 0 && $credit > 0) || ($debit === 0 && $credit === 0)) {
                return response()->json(['error' => ['code' => 'INVALID_JOURNAL_LINE', 'message' => 'هر ردیف سند باید فقط در یک طرف و با مبلغ بیشتر از صفر ثبت شود.']], 422);
            }
            $debitTotal += $debit;
            $creditTotal += $credit;
        }
        if ($debitTotal !== $creditTotal) {
            return response()->json(['error' => ['code' => 'JOURNAL_NOT_BALANCED', 'message' => 'جمع بدهکار و بستانکار سند باید برابر باشد.']], 422);
        }

        $record = DB::transaction(function () use ($businessId, $entry, $validated, $accounts, $periods): JournalEntry {
            $journal = JournalEntry::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($entry);
            if ($journal->status !== 'draft' || $journal->source_type !== 'manual') {
                abort(response()->json(['error' => ['code' => 'JOURNAL_NOT_EDITABLE', 'message' => 'فقط پیش‌نویس سند دستی قابل ویرایش است.']], 409));
            }
            $periods->assertOpen($businessId, $validated['entry_date']);
            $journal->update([
                'entry_date' => $validated['entry_date'],
                'description' => $validated['description'] ?? null,
            ]);
            $journal->lines()->delete();
            foreach ($validated['lines'] as $line) {
                $journal->lines()->create([
                    'business_account_id' => $accounts->get($line['account_id'])->id,
                    'party_id' => $line['party_id'] ?? null,
                    'cost_center_id' => $line['cost_center_id'] ?? null,
                    'project_id' => $line['project_id'] ?? null,
                    'description' => $line['description'] ?? null,
                    'debit' => number_format(round((float) $line['debit'], 2), 2, '.', ''),
                    'credit' => number_format(round((float) $line['credit'], 2), 2, '.', ''),
                ]);
            }

            return $journal->fresh()->load('lines.account:id,code,name', 'lines.party:id,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name');
        });

        return response()->json(['data' => $record]);
    }

    public function transition(Request $request, int $entry): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', 'in:temporary,approved']]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $target = $validated['status'];

        $record = DB::transaction(function () use ($businessId, $entry, $target, $request): JournalEntry {
            $journal = JournalEntry::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($entry);
            if ($journal->status === $target) {
                return $journal->fresh()->load('lines.account:id,code,name', 'lines.party:id,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name');
            }

            $allowed = ($journal->status === 'draft' && $target === 'temporary')
                || ($journal->status === 'temporary' && $target === 'approved');
            if (! $allowed) {
                abort(response()->json(['error' => ['code' => 'JOURNAL_STATUS_TRANSITION_INVALID', 'message' => 'تغییر وضعیت سند با گردش تأیید مجاز سازگار نیست.']], 409));
            }

            if ($target === 'approved') {
                $membership = DB::table('business_memberships')
                    ->where('business_id', $businessId)
                    ->where('customer_id', $request->user()->id)
                    ->where('status', 'active')
                    ->first();
                if (! $membership || ! in_array($membership->role, ['owner', 'admin'], true)) {
                    abort(403, 'فقط مالک یا مدیر کسب‌وکار می‌تواند سند را تأیید کند.');
                }
            }

            $journal->update(['status' => $target]);
            return $journal->fresh()->load('lines.account:id,code,name', 'lines.party:id,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name');
        });

        return response()->json(['data' => $record]);
    }

    public function templates(Request $request): JsonResponse
    {
        $rows = BusinessJournalTemplate::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->withCount('lines')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:191'],
            'description' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:2', 'max:200'],
            'lines.*.account_id' => ['required', 'integer', 'min:1'],
            'lines.*.party_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.cost_center_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.project_id' => ['nullable', 'integer', 'min:1'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
            'lines.*.credit' => ['required', 'numeric', 'min:0', 'max:999999999999999999'],
        ]);

        $businessId = (int) $request->attributes->get('current_business')->id;
        $accountIds = collect($validated['lines'])->pluck('account_id')->unique()->values();
        $accounts = BusinessAccount::query()->where('business_id', $businessId)
            ->where('is_active', true)->where('allow_posting', true)
            ->whereIn('id', $accountIds)->get()->keyBy('id');
        if ($accounts->count() !== $accountIds->count()) {
            return response()->json(['error' => ['code' => 'ACCOUNT_NOT_FOUND', 'message' => 'یکی از حساب‌های الگو معتبر نیست.']], 422);
        }

        $partyIds = collect($validated['lines'])->pluck('party_id')->filter()->unique()->values();
        if ($partyIds->isNotEmpty() && BusinessParty::query()->where('business_id', $businessId)->whereIn('id', $partyIds)->count() !== $partyIds->count()) {
            return response()->json(['error' => ['code' => 'PARTY_NOT_FOUND', 'message' => 'یکی از طرف‌حساب‌های الگو متعلق به این کسب‌وکار نیست.']], 422);
        }
        $costCenterIds = collect($validated['lines'])->pluck('cost_center_id')->filter()->unique()->values();
        if ($costCenterIds->isNotEmpty() && DB::table('business_cost_centers')->where('business_id', $businessId)->whereIn('id', $costCenterIds)->where('is_active', true)->count() !== $costCenterIds->count()) {
            return response()->json(['error' => ['code' => 'COST_CENTER_NOT_FOUND', 'message' => 'مرکز هزینه انتخاب‌شده معتبر یا فعال نیست.']], 422);
        }
        $projectIds = collect($validated['lines'])->pluck('project_id')->filter()->unique()->values();
        if ($projectIds->isNotEmpty() && DB::table('business_projects')->where('business_id', $businessId)->whereIn('id', $projectIds)->where('status', 'active')->count() !== $projectIds->count()) {
            return response()->json(['error' => ['code' => 'PROJECT_NOT_FOUND', 'message' => 'پروژه انتخاب‌شده معتبر یا فعال نیست.']], 422);
        }

        $debitTotal = 0;
        $creditTotal = 0;
        foreach ($validated['lines'] as $line) {
            $debit = (int) round((float) $line['debit'] * 100);
            $credit = (int) round((float) $line['credit'] * 100);
            if (($debit > 0 && $credit > 0) || ($debit === 0 && $credit === 0)) {
                return response()->json(['error' => ['code' => 'INVALID_TEMPLATE_LINE', 'message' => 'هر ردیف الگو باید فقط یک طرف و مبلغ مثبت داشته باشد.']], 422);
            }
            $debitTotal += $debit;
            $creditTotal += $credit;
        }
        if ($debitTotal !== $creditTotal) {
            return response()->json(['error' => ['code' => 'TEMPLATE_NOT_BALANCED', 'message' => 'جمع بدهکار و بستانکار الگو باید برابر باشد.']], 422);
        }

        if (DB::table('business_journal_templates')->where('business_id', $businessId)->where('name', $validated['name'])->exists()) {
            return response()->json(['error' => ['code' => 'JOURNAL_TEMPLATE_NAME_EXISTS', 'message' => 'الگویی با این نام قبلاً ثبت شده است.']], 409);
        }

        $template = DB::transaction(function () use ($businessId, $validated, $request): BusinessJournalTemplate {
            $template = BusinessJournalTemplate::create([
                'business_id' => $businessId,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'created_by_customer_id' => $request->user()->id,
            ]);
            foreach ($validated['lines'] as $index => $line) {
                $template->lines()->create([
                    'business_account_id' => $line['account_id'],
                    'party_id' => $line['party_id'] ?? null,
                    'cost_center_id' => $line['cost_center_id'] ?? null,
                    'project_id' => $line['project_id'] ?? null,
                    'description' => $line['description'] ?? null,
                    'debit' => number_format(round((float) $line['debit'], 2), 2, '.', ''),
                    'credit' => number_format(round((float) $line['credit'], 2), 2, '.', ''),
                    'position' => $index,
                ]);
            }
            return $template->fresh()->load('lines.account:id,code,name', 'lines.party:id,name');
        });

        return response()->json(['data' => $template], 201);
    }

    public function showTemplate(Request $request, int $template): JsonResponse
    {
        $row = BusinessJournalTemplate::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with('lines.account:id,code,name', 'lines.party:id,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name')
            ->findOrFail($template);

        return response()->json(['data' => $row]);
    }

    public function destroyTemplate(Request $request, int $template): JsonResponse
    {
        $row = BusinessJournalTemplate::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->findOrFail($template);
        $row->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    public function show(Request $request, int $entry): JsonResponse
    {
        $row = JournalEntry::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with('lines.account:id,code,name', 'lines.party:id,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name')
            ->findOrFail($entry);

        return response()->json(['data' => $row]);
    }

    public function generalLedger(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $account = BusinessAccount::query()->where('business_id', $businessId)->findOrFail($validated['account_id']);

        $base = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->leftJoin('business_parties as parties', 'parties.id', '=', 'lines.party_id')
            ->where('entries.business_id', $businessId)
            ->where('entries.status', 'posted')
            ->where('lines.business_account_id', $account->id);

        $openingQuery = clone $base;
        if (! empty($validated['from_date'])) {
            $openingQuery->whereDate('entries.entry_date', '<', $validated['from_date']);
        } else {
            $openingQuery->whereRaw('1 = 0');
        }
        $opening = (float) $openingQuery->selectRaw('COALESCE(SUM(lines.debit - lines.credit), 0) as balance')->value('balance');

        $rowsQuery = clone $base;
        if (! empty($validated['from_date'])) {
            $rowsQuery->whereDate('entries.entry_date', '>=', $validated['from_date']);
        }
        if (! empty($validated['to_date'])) {
            $rowsQuery->whereDate('entries.entry_date', '<=', $validated['to_date']);
        }
        $rows = $rowsQuery->orderBy('entries.entry_date')->orderBy('entries.number')->orderBy('lines.id')
            ->get([
                'lines.id', 'entries.number', 'entries.entry_date', 'entries.description as entry_description',
                'lines.description', 'lines.debit', 'lines.credit', 'parties.id as party_id', 'parties.name as party_name',
            ])->map(function ($line) use (&$opening): array {
                $opening = round($opening + (float) $line->debit - (float) $line->credit, 2);

                return [
                    'id' => $line->id,
                    'entry_number' => $line->number,
                    'entry_date' => $line->entry_date,
                    'description' => $line->description ?: $line->entry_description,
                    'party_id' => $line->party_id,
                    'party_name' => $line->party_name,
                    'debit' => number_format((float) $line->debit, 2, '.', ''),
                    'credit' => number_format((float) $line->credit, 2, '.', ''),
                    'running_balance' => number_format($opening, 2, '.', ''),
                ];
            });

        return response()->json([
            'account' => ['id' => $account->id, 'code' => $account->code, 'name' => $account->name, 'normal_balance' => $account->normal_balance],
            'opening_balance' => number_format($rows->isEmpty() ? $opening : (float) $rows->first()['running_balance'] - (float) $rows->first()['debit'] + (float) $rows->first()['credit'], 2, '.', ''),
            'data' => $rows,
            'closing_balance' => number_format($opening, 2, '.', ''),
        ]);
    }

    public function partyLedger(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'party_id' => ['required', 'integer'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $party = BusinessParty::query()->where('business_id', $businessId)->findOrFail($validated['party_id']);

        $base = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->join('business_accounts as accounts', 'accounts.id', '=', 'lines.business_account_id')
            ->where('entries.business_id', $businessId)
            ->where('entries.status', 'posted')
            ->where('accounts.business_id', $businessId)
            ->where('lines.party_id', $party->id);

        $openingQuery = clone $base;
        if (! empty($validated['from_date'])) {
            $openingQuery->whereDate('entries.entry_date', '<', $validated['from_date']);
        } else {
            $openingQuery->whereRaw('1 = 0');
        }
        $opening = (float) $openingQuery->selectRaw('COALESCE(SUM(lines.debit - lines.credit), 0) as balance')->value('balance');

        $rowsQuery = clone $base;
        if (! empty($validated['from_date'])) {
            $rowsQuery->whereDate('entries.entry_date', '>=', $validated['from_date']);
        }
        if (! empty($validated['to_date'])) {
            $rowsQuery->whereDate('entries.entry_date', '<=', $validated['to_date']);
        }
        $rows = $rowsQuery->orderBy('entries.entry_date')->orderBy('entries.number')->orderBy('lines.id')
            ->get([
                'lines.id', 'entries.number', 'entries.entry_date', 'entries.description as entry_description',
                'lines.description', 'lines.debit', 'lines.credit', 'accounts.code as account_code', 'accounts.name as account_name',
            ])->map(function ($line) use (&$opening): array {
                $opening = round($opening + (float) $line->debit - (float) $line->credit, 2);

                return [
                    'id' => $line->id,
                    'entry_number' => $line->number,
                    'entry_date' => $line->entry_date,
                    'account_code' => $line->account_code,
                    'account_name' => $line->account_name,
                    'description' => $line->description ?: $line->entry_description,
                    'debit' => number_format((float) $line->debit, 2, '.', ''),
                    'credit' => number_format((float) $line->credit, 2, '.', ''),
                    'running_balance' => number_format($opening, 2, '.', ''),
                ];
            });

        $first = $rows->first();
        $openingBalance = $first
            ? round((float) $first['running_balance'] - (float) $first['debit'] + (float) $first['credit'], 2)
            : $opening;

        return response()->json([
            'party' => ['id' => $party->id, 'code' => $party->code, 'name' => $party->name],
            'opening_balance' => number_format($openingBalance, 2, '.', ''),
            'data' => $rows,
            'closing_balance' => number_format($opening, 2, '.', ''),
        ]);
    }

    public function trialBalance(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $rows = DB::table('business_accounts as accounts')
            ->leftJoin('journal_entry_lines as lines', 'lines.business_account_id', '=', 'accounts.id')
            ->leftJoin('journal_entries as entries', function ($join) use ($businessId, $validated): void {
                $join->on('entries.id', '=', 'lines.journal_entry_id')
                    ->where('entries.business_id', $businessId)
                    ->where('entries.status', 'posted');
                if (! empty($validated['from_date'])) {
                    $join->whereDate('entries.entry_date', '>=', $validated['from_date']);
                }
                if (! empty($validated['to_date'])) {
                    $join->whereDate('entries.entry_date', '<=', $validated['to_date']);
                }
            })
            ->where('accounts.business_id', $businessId)
            ->where('accounts.is_active', true)
            ->select([
                'accounts.id',
                'accounts.code',
                'accounts.name',
                'accounts.category',
                'accounts.normal_balance',
            ])
            ->selectRaw('COALESCE(SUM(CASE WHEN entries.id IS NOT NULL THEN lines.debit ELSE 0 END), 0) as debit_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN entries.id IS NOT NULL THEN lines.credit ELSE 0 END), 0) as credit_total')
            ->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'accounts.category', 'accounts.normal_balance')
            ->orderBy('accounts.code')
            ->get()
            ->map(function ($row): array {
                $debit = round((float) $row->debit_total, 2);
                $credit = round((float) $row->credit_total, 2);

                return [
                    'id' => $row->id,
                    'code' => $row->code,
                    'name' => $row->name,
                    'category' => $row->category,
                    'normal_balance' => $row->normal_balance,
                    'debit_total' => number_format($debit, 2, '.', ''),
                    'credit_total' => number_format($credit, 2, '.', ''),
                    'debit_balance' => number_format(max(0, $debit - $credit), 2, '.', ''),
                    'credit_balance' => number_format(max(0, $credit - $debit), 2, '.', ''),
                ];
            });

        $totalDebit = round($rows->sum(fn (array $row): float => (float) $row['debit_total']), 2);
        $totalCredit = round($rows->sum(fn (array $row): float => (float) $row['credit_total']), 2);

        return response()->json([
            'data' => $rows,
            'summary' => [
                'total_debit' => number_format($totalDebit, 2, '.', ''),
                'total_credit' => number_format($totalCredit, 2, '.', ''),
                'is_balanced' => abs($totalDebit - $totalCredit) < 0.01,
            ],
        ]);
    }



    public function partyBalances(Request $request): JsonResponse
    {
        $type = (string) $request->query('type', 'receivable');
        if (! in_array($type, ['receivable', 'payable'], true)) {
            return response()->json(['error' => ['code' => 'INVALID_TYPE', 'message' => 'نوع مانده طرف‌حساب معتبر نیست.']], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        $invoiceType = $type === 'receivable' ? 'sales' : 'purchase';
        $model = $type === 'receivable' ? SalesInvoice::class : PurchaseInvoice::class;
        $documentType = $type === 'receivable' ? 'receipt' : 'payment';
        $openingSide = $type === 'receivable' ? 'debit' : 'credit';

        $invoiceTotals = $model::query()->where('business_id', $businessId)->where('status', 'posted')
            ->selectRaw('party_id, SUM(grand_total) as invoiced_total')
            ->groupBy('party_id')->get()->keyBy('party_id');

        $settledTotals = DB::table('treasury_allocations')
            ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
            ->where('treasury_allocations.business_id', $businessId)
            ->where('treasury_allocations.invoice_type', $invoiceType)
            ->where('treasury_documents.type', $documentType)
            ->where('treasury_documents.status', 'posted')
            ->selectRaw('treasury_documents.party_id, SUM(treasury_allocations.amount) as settled_total')
            ->groupBy('treasury_documents.party_id')->get()->keyBy('party_id');

        $openingSettledTotals = DB::table('treasury_allocations')
            ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
            ->where('treasury_allocations.business_id', $businessId)
            ->where('treasury_allocations.invoice_type', 'opening_balance')
            ->where('treasury_documents.type', $documentType)
            ->where('treasury_documents.status', 'posted')
            ->selectRaw('treasury_documents.party_id, SUM(treasury_allocations.amount) as settled_total')
            ->groupBy('treasury_documents.party_id')->get()->keyBy('party_id');

        $rows = BusinessParty::query()->where('business_id', $businessId)->orderBy('name')->get(['id', 'code', 'name', 'type', 'opening_balance', 'opening_balance_side'])
            ->map(function (BusinessParty $party) use ($invoiceTotals, $settledTotals, $openingSettledTotals, $openingSide): array {
                $invoiced = round((float) ($invoiceTotals->get($party->id)?->invoiced_total ?? 0), 2);
                $invoiceSettled = round((float) ($settledTotals->get($party->id)?->settled_total ?? 0), 2);
                $openingSettled = round((float) ($openingSettledTotals->get($party->id)?->settled_total ?? 0), 2);
                $settled = round($invoiceSettled + $openingSettled, 2);
                $opening = $party->opening_balance_side === $openingSide ? round((float) $party->opening_balance, 2) : 0.0;
                $remaining = round(max(0, $invoiced + $opening - $settled), 2);

                return [
                    'party_id' => $party->id,
                    'code' => $party->code,
                    'name' => $party->name,
                    'invoiced_total' => number_format($invoiced, 2, '.', ''),
                    'opening_balance_total' => number_format($opening, 2, '.', ''),
                    'opening_balance_settled_total' => number_format($openingSettled, 2, '.', ''),
                    'settled_total' => number_format($settled, 2, '.', ''),
                    'outstanding_balance' => number_format($remaining, 2, '.', ''),
                ];
            });

        return response()->json([
            'data' => $rows,
            'summary' => [
                'invoiced_total' => number_format($rows->sum(fn (array $row): float => (float) $row['invoiced_total']), 2, '.', ''),
                'opening_balance_total' => number_format($rows->sum(fn (array $row): float => (float) $row['opening_balance_total']), 2, '.', ''),
                'settled_total' => number_format($rows->sum(fn (array $row): float => (float) $row['settled_total']), 2, '.', ''),
                'outstanding_balance' => number_format($rows->sum(fn (array $row): float => (float) $row['outstanding_balance']), 2, '.', ''),
            ],
        ]);
    }

    public function reconciliation(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $receivableRows = $this->partyBalanceRows($businessId, 'receivable');
        $payableRows = $this->partyBalanceRows($businessId, 'payable');
        $receivableSubledger = round($receivableRows->sum(fn (array $row): float => (float) $row['outstanding_balance']), 2);
        $payableSubledger = round($payableRows->sum(fn (array $row): float => (float) $row['outstanding_balance']), 2);

        $receivableGl = $this->accountNetBalance($businessId, '1100');
        $payableGl = -$this->accountNetBalance($businessId, '2100');
        $receivableDifference = round($receivableGl - $receivableSubledger, 2);
        $payableDifference = round($payableGl - $payableSubledger, 2);

        return response()->json([
            'data' => [
                'receivables' => [
                    'subledger_balance' => number_format($receivableSubledger, 2, '.', ''),
                    'general_ledger_balance' => number_format($receivableGl, 2, '.', ''),
                    'difference' => number_format($receivableDifference, 2, '.', ''),
                    'is_reconciled' => abs($receivableDifference) < 0.01,
                ],
                'payables' => [
                    'subledger_balance' => number_format($payableSubledger, 2, '.', ''),
                    'general_ledger_balance' => number_format($payableGl, 2, '.', ''),
                    'difference' => number_format($payableDifference, 2, '.', ''),
                    'is_reconciled' => abs($payableDifference) < 0.01,
                ],
                'is_reconciled' => abs($receivableDifference) < 0.01 && abs($payableDifference) < 0.01,
            ],
        ]);
    }

    private function partyBalanceRows(int $businessId, string $type): \Illuminate\Support\Collection
    {
        $model = $type === 'receivable' ? SalesInvoice::class : PurchaseInvoice::class;
        $invoiceType = $type === 'receivable' ? 'sales' : 'purchase';
        $documentType = $type === 'receivable' ? 'receipt' : 'payment';
        $openingSide = $type === 'receivable' ? 'debit' : 'credit';

        $invoiceTotals = $model::query()->where('business_id', $businessId)->where('status', 'posted')
            ->selectRaw('party_id, SUM(grand_total) as invoiced_total')
            ->groupBy('party_id')->get()->keyBy('party_id');
        $settledTotals = DB::table('treasury_allocations')
            ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
            ->where('treasury_allocations.business_id', $businessId)
            ->where('treasury_allocations.invoice_type', $invoiceType)
            ->where('treasury_documents.type', $documentType)
            ->where('treasury_documents.status', 'posted')
            ->selectRaw('treasury_documents.party_id, SUM(treasury_allocations.amount) as settled_total')
            ->groupBy('treasury_documents.party_id')->get()->keyBy('party_id');

        $openingSettledTotals = DB::table('treasury_allocations')
            ->join('treasury_documents', 'treasury_documents.id', '=', 'treasury_allocations.treasury_document_id')
            ->where('treasury_allocations.business_id', $businessId)
            ->where('treasury_allocations.invoice_type', 'opening_balance')
            ->where('treasury_documents.type', $documentType)
            ->where('treasury_documents.status', 'posted')
            ->selectRaw('treasury_documents.party_id, SUM(treasury_allocations.amount) as settled_total')
            ->groupBy('treasury_documents.party_id')->get()->keyBy('party_id');

        return BusinessParty::query()->where('business_id', $businessId)
            ->get(['id', 'opening_balance', 'opening_balance_side'])
            ->map(function (BusinessParty $party) use ($invoiceTotals, $settledTotals, $openingSettledTotals, $openingSide): array {
                $invoiced = (float) ($invoiceTotals->get($party->id)?->invoiced_total ?? 0);
                $settled = (float) ($settledTotals->get($party->id)?->settled_total ?? 0)
                    + (float) ($openingSettledTotals->get($party->id)?->settled_total ?? 0);
                $opening = $party->opening_balance_side === $openingSide ? (float) $party->opening_balance : 0.0;

                return ['outstanding_balance' => number_format(max(0, $invoiced + $opening - $settled), 2, '.', '')];
            });
    }



    public function journalBook(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'per_page' => ['sometimes', 'integer', 'min:10', 'max:500'],
        ]);
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = DB::table('journal_entries as entries')
            ->join('journal_entry_lines as lines', 'lines.journal_entry_id', '=', 'entries.id')
            ->join('business_accounts as accounts', 'accounts.id', '=', 'lines.business_account_id')
            ->leftJoin('business_parties as parties', 'parties.id', '=', 'lines.party_id')
            ->leftJoin('business_cost_centers as centers', 'centers.id', '=', 'lines.cost_center_id')
            ->leftJoin('business_projects as projects', 'projects.id', '=', 'lines.project_id')
            ->where('entries.business_id', $businessId)
            ->where('entries.status', 'posted')
            ->where('accounts.business_id', $businessId);
        if (! empty($filters['from_date'])) $query->whereDate('entries.entry_date', '>=', $filters['from_date']);
        if (! empty($filters['to_date'])) $query->whereDate('entries.entry_date', '<=', $filters['to_date']);

        $totalDebit = (float) (clone $query)->sum('lines.debit');
        $totalCredit = (float) (clone $query)->sum('lines.credit');
        $entryCount = (clone $query)->distinct()->count('entries.id');
        $lineCount = (clone $query)->count('lines.id');
        $rows = $query->orderBy('entries.entry_date')->orderBy('entries.number')->orderBy('lines.id')
            ->paginate((int) ($filters['per_page'] ?? 100), [
                'entries.id as entry_id', 'entries.number as entry_number', 'entries.entry_date',
                'entries.description as entry_description', 'entries.source_type', 'entries.reversed_at',
                'accounts.code as account_code', 'accounts.name as account_name',
                'parties.name as party_name', 'centers.code as cost_center_code', 'centers.name as cost_center_name',
                'projects.code as project_code', 'projects.name as project_name',
                'lines.description as line_description', 'lines.debit', 'lines.credit',
            ], 'page');

        $rows->getCollection()->transform(function ($row): array {
            return [
                'entry_id' => $row->entry_id,
                'entry_number' => $row->entry_number,
                'entry_date' => $row->entry_date,
                'entry_description' => $row->entry_description,
                'source_type' => $row->source_type,
                'is_reversed' => $row->reversed_at !== null,
                'account_code' => $row->account_code,
                'account_name' => $row->account_name,
                'party_name' => $row->party_name,
                'cost_center_code' => $row->cost_center_code,
                'cost_center_name' => $row->cost_center_name,
                'project_code' => $row->project_code,
                'project_name' => $row->project_name,
                'description' => $row->line_description ?: $row->entry_description,
                'debit' => number_format((float) $row->debit, 2, '.', ''),
                'credit' => number_format((float) $row->credit, 2, '.', ''),
            ];
        });

        return response()->json([
            'data' => $rows,
            'summary' => [
                'entry_count' => $entryCount,
                'line_count' => $lineCount,
                'total_debit' => number_format($totalDebit, 2, '.', ''),
                'total_credit' => number_format($totalCredit, 2, '.', ''),
            ],
            'filters' => ['from_date' => $filters['from_date'] ?? null, 'to_date' => $filters['to_date'] ?? null],
        ]);
    }

    public function reverse(Request $request, int $entry, BusinessSequenceService $sequences, AccountingPeriodService $periods): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $record = DB::transaction(function () use ($request, $businessId, $entry, $sequences, $periods): JournalEntry {
            $journal = JournalEntry::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($entry);
            if ($journal->status !== 'posted' || $journal->source_type !== 'manual') {
                abort(response()->json(['error' => ['code' => 'JOURNAL_NOT_REVERSIBLE', 'message' => 'فقط سند دستی ثبت‌شده در دفتر قابل صدور سند معکوس است.']], 409));
            }

            $membership = DB::table('business_memberships')->where('business_id', $businessId)
                ->where('customer_id', $request->user()->id)->where('status', 'active')->first();
            if (! $membership || ! in_array($membership->role, ['owner', 'admin'], true)) {
                abort(403, 'فقط مالک یا مدیر کسب‌وکار می‌تواند سند ثبت‌شده را برگشت بزند.');
            }

            $originalLines = $journal->lines()->lockForUpdate()->get();
            if ($originalLines->isEmpty()) {
                abort(response()->json(['error' => ['code' => 'JOURNAL_LINES_MISSING', 'message' => 'ردیف‌های سند اصلی پیدا نشد؛ برگشت انجام نشد.']], 409));
            }
            if (JournalEntry::query()->where('business_id', $businessId)
                ->where('source_type', 'manual_journal_reversal')->where('source_id', $journal->id)->exists()) {
                abort(response()->json(['error' => ['code' => 'JOURNAL_ALREADY_REVERSED', 'message' => 'برای این سند قبلاً سند معکوس صادر شده است.']], 409));
            }

            $reversalDate = now()->toDateString();
            $periods->assertOpen($businessId, $reversalDate);
            $reversal = JournalEntry::create([
                'business_id' => $businessId,
                'number' => $sequences->next($businessId, 'journal'),
                'entry_date' => $reversalDate,
                'status' => 'posted',
                'source_type' => 'manual_journal_reversal',
                'source_id' => $journal->id,
                'description' => 'برگشت سند حسابداری شماره '.$journal->number,
                'posted_at' => now(),
            ]);

            foreach ($originalLines as $line) {
                $reversal->lines()->create([
                    'business_account_id' => $line->business_account_id,
                    'party_id' => $line->party_id,
                    'cost_center_id' => $line->cost_center_id,
                    'project_id' => $line->project_id,
                    'description' => 'برگشت: '.($line->description ?: $journal->description),
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                ]);
            }

            // Keep the original entry posted in the ledger; the posted reversal entry neutralizes it.
            $journal->update([
                'reversed_at' => now(),
                'reversal_journal_entry_id' => $reversal->id,
            ]);

            return $journal->fresh()->load('lines.account:id,code,name', 'lines.party:id,name', 'lines.costCenter:id,code,name', 'lines.project:id,code,name');
        });

        return response()->json(['data' => $record]);
    }

    private function accountNetBalance(int $businessId, string $code): float
    {
        return (float) DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->join('business_accounts', 'business_accounts.id', '=', 'journal_entry_lines.business_account_id')
            ->where('journal_entries.business_id', $businessId)
            ->where('journal_entries.status', 'posted')
            ->where('business_accounts.business_id', $businessId)
            ->where('business_accounts.code', $code)
            ->selectRaw('COALESCE(SUM(journal_entry_lines.debit - journal_entry_lines.credit), 0) as balance')
            ->value('balance');
    }


}

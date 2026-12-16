<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessCashAccount;
use App\Models\BusinessCashTransfer;
use App\Models\JournalEntry;
use App\Services\Accounting\AccountingPeriodService;
use App\Services\Accounting\BusinessSequenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashTransferController extends Controller
{
    private function businessId(Request $request): int
    {
        return (int) $request->attributes->get('current_business')->id;
    }

    public function index(Request $request): JsonResponse
    {
        $rows = BusinessCashTransfer::query()
            ->where('business_id', $this->businessId($request))
            ->with(['fromCashAccount:id,name,type', 'toCashAccount:id,name,type'])
            ->orderByDesc('transfer_date')->orderByDesc('number')->paginate(25);

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, BusinessSequenceService $sequences): JsonResponse
    {
        $validated = $request->validate([
            'from_cash_account_id' => ['required', 'integer', 'min:1'],
            'to_cash_account_id' => ['required', 'integer', 'different:from_cash_account_id', 'min:1'],
            'transfer_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999999999'],
            'reference' => ['nullable', 'string', 'max:128'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $businessId = $this->businessId($request);
        $accounts = BusinessCashAccount::query()->where('business_id', $businessId)
            ->where('is_active', true)
            ->whereIn('id', [$validated['from_cash_account_id'], $validated['to_cash_account_id']])
            ->get()->keyBy('id');
        if ($accounts->count() !== 2) {
            return response()->json(['error' => ['code' => 'CASH_ACCOUNT_NOT_FOUND', 'message' => 'هر دو حساب مبدأ و مقصد باید فعال و متعلق به همین کسب‌وکار باشند.']], 422);
        }

        $transfer = DB::transaction(function () use ($businessId, $validated, $sequences): BusinessCashTransfer {
            DB::table('business_sequences')->insertOrIgnore([
                'business_id' => $businessId,
                'sequence_key' => 'cash_transfer',
                'next_value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            return BusinessCashTransfer::create([
                'business_id' => $businessId,
                'number' => $sequences->next($businessId, 'cash_transfer'),
                'from_cash_account_id' => $validated['from_cash_account_id'],
                'to_cash_account_id' => $validated['to_cash_account_id'],
                'transfer_date' => $validated['transfer_date'],
                'amount' => number_format(round((float) $validated['amount'], 2), 2, '.', ''),
                'reference' => $validated['reference'] ?? null,
                'description' => $validated['description'] ?? null,
                'status' => 'draft',
            ]);
        });

        return response()->json(['data' => $transfer->load(['fromCashAccount:id,name,type', 'toCashAccount:id,name,type'])], 201);
    }

    public function show(Request $request, int $transfer): JsonResponse
    {
        $row = BusinessCashTransfer::query()
            ->where('business_id', $this->businessId($request))
            ->with(['fromCashAccount:id,name,type', 'toCashAccount:id,name,type'])
            ->findOrFail($transfer);

        return response()->json(['data' => $row]);
    }

    public function post(Request $request, int $transfer, BusinessSequenceService $sequences, AccountingPeriodService $periods): JsonResponse
    {
        $businessId = $this->businessId($request);
        $record = DB::transaction(function () use ($businessId, $transfer, $sequences, $periods): BusinessCashTransfer {
            $document = BusinessCashTransfer::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($transfer);
            if ($document->status === 'posted') {
                return $document->fresh()->load(['fromCashAccount:id,name,type', 'toCashAccount:id,name,type']);
            }
            if ($document->status !== 'draft') {
                abort(response()->json(['error' => ['code' => 'TRANSFER_STATUS_INVALID', 'message' => 'وضعیت سند انتقال قابل ثبت نیست.']], 409));
            }
            $periods->assertOpen($businessId, $document->transfer_date->toDateString());

            // Lock both cash accounts in a stable order so concurrent opposite transfers cannot overdraw or deadlock.
            $lockedAccounts = BusinessCashAccount::query()
                ->where('business_id', $businessId)
                ->where('is_active', true)
                ->whereIn('id', [$document->from_cash_account_id, $document->to_cash_account_id])
                ->orderBy('id')
                ->lockForUpdate()
                ->with('account')
                ->get()
                ->keyBy('id');
            $from = $lockedAccounts->get($document->from_cash_account_id);
            $to = $lockedAccounts->get($document->to_cash_account_id);
            if (! $from || ! $to) {
                abort(response()->json(['error' => ['code' => 'CASH_ACCOUNT_NOT_FOUND', 'message' => 'حساب مبدأ یا مقصد دیگر فعال و در دسترس نیست.']], 409));
            }
            if ($from->id === $to->id) {
                abort(response()->json(['error' => ['code' => 'TRANSFER_SAME_ACCOUNT', 'message' => 'حساب مبدأ و مقصد نمی‌توانند یکسان باشند.']], 422));
            }

            $balanceCents = (int) round((float) DB::table('journal_entry_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                ->where('journal_entries.business_id', $businessId)
                ->where('journal_entries.status', 'posted')
                ->where('journal_entry_lines.business_account_id', $from->business_account_id)
                ->selectRaw('COALESCE(SUM(journal_entry_lines.debit - journal_entry_lines.credit), 0) as balance')
                ->value('balance') * 100);
            $amountCents = (int) round((float) $document->amount * 100);
            if ($balanceCents < $amountCents) {
                abort(response()->json(['error' => ['code' => 'INSUFFICIENT_CASH_BALANCE', 'message' => 'مانده حساب مبدأ برای انجام این انتقال کافی نیست.']], 409));
            }

            $entry = JournalEntry::create([
                'business_id' => $businessId,
                'number' => $sequences->next($businessId, 'journal'),
                'entry_date' => $document->transfer_date,
                'status' => 'posted',
                'source_type' => 'cash_transfer',
                'source_id' => $document->id,
                'description' => $document->description ?: 'انتقال وجه از '.$from->name.' به '.$to->name,
                'posted_at' => now(),
            ]);
            $entry->lines()->create([
                'business_account_id' => $to->business_account_id,
                'description' => 'واریز به '.$to->name,
                'debit' => $document->amount,
                'credit' => '0.00',
            ]);
            $entry->lines()->create([
                'business_account_id' => $from->business_account_id,
                'description' => 'برداشت از '.$from->name,
                'debit' => '0.00',
                'credit' => $document->amount,
            ]);

            $document->update(['status' => 'posted', 'posted_at' => now()]);

            return $document->fresh()->load(['fromCashAccount:id,name,type', 'toCashAccount:id,name,type']);
        });

        return response()->json(['data' => $record]);
    }
    public function reverse(Request $request, int $transfer, BusinessSequenceService $sequences, AccountingPeriodService $periods): JsonResponse
    {
        $businessId = $this->businessId($request);
        $record = DB::transaction(function () use ($businessId, $transfer, $sequences, $periods): BusinessCashTransfer {
            $document = BusinessCashTransfer::query()->where('business_id', $businessId)
                ->lockForUpdate()->findOrFail($transfer);
            if ($document->status !== 'posted') {
                abort(response()->json(['error' => ['code' => 'TRANSFER_STATUS_INVALID', 'message' => 'فقط انتقال ثبت‌شده در دفتر قابل برگشت است.']], 409));
            }

            $lockedAccounts = BusinessCashAccount::query()
                ->where('business_id', $businessId)
                ->whereIn('id', [$document->from_cash_account_id, $document->to_cash_account_id])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($lockedAccounts->count() !== 2) {
                abort(response()->json(['error' => ['code' => 'TRANSFER_ACCOUNTS_MISSING', 'message' => 'حساب مبدأ یا مقصد انتقال پیدا نشد؛ برگشت انجام نشد.']], 409));
            }

            $originalEntry = JournalEntry::query()
                ->where('business_id', $businessId)
                ->where('source_type', 'cash_transfer')
                ->where('source_id', $document->id)
                ->where('status', 'posted')
                ->with('lines')
                ->lockForUpdate()
                ->first();
            if (! $originalEntry || $originalEntry->lines->isEmpty()) {
                abort(response()->json(['error' => ['code' => 'TRANSFER_JOURNAL_MISSING', 'message' => 'سند حسابداری اصلی انتقال پیدا نشد؛ برگشت انجام نشد.']], 409));
            }
            if (JournalEntry::query()->where('business_id', $businessId)->where('source_type', 'cash_transfer_reversal')->where('source_id', $document->id)->exists()) {
                abort(response()->json(['error' => ['code' => 'TRANSFER_ALREADY_REVERSED', 'message' => 'برای این انتقال قبلاً سند برگشت صادر شده است.']], 409));
            }

            $reversalDate = now()->toDateString();
            $periods->assertOpen($businessId, $reversalDate);
            $reversal = JournalEntry::create([
                'business_id' => $businessId,
                'number' => $sequences->next($businessId, 'journal'),
                'entry_date' => $reversalDate,
                'status' => 'posted',
                'source_type' => 'cash_transfer_reversal',
                'source_id' => $document->id,
                'description' => 'برگشت انتقال وجه شماره '.$document->number,
                'posted_at' => now(),
            ]);

            foreach ($originalEntry->lines as $line) {
                $reversal->lines()->create([
                    'business_account_id' => $line->business_account_id,
                    'party_id' => $line->party_id,
                    'cost_center_id' => $line->cost_center_id,
                    'project_id' => $line->project_id,
                    'description' => 'برگشت: '.($line->description ?: $originalEntry->description),
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                ]);
            }

            $document->update([
                'status' => 'reversed',
                'reversed_at' => now(),
                'reversal_journal_entry_id' => $reversal->id,
            ]);

            return $document->fresh()->load(['fromCashAccount:id,name,type', 'toCashAccount:id,name,type']);
        });

        return response()->json(['data' => $record]);
    }

}

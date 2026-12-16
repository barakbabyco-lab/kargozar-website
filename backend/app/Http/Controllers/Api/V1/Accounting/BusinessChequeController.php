<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessCheque;
use App\Models\BusinessChequeStatusHistory;
use App\Models\BusinessCashAccount;
use App\Models\BusinessParty;
use App\Models\JournalEntry;
use App\Models\JournalEntry;
use App\Models\TreasuryDocument;
use App\Services\Accounting\AccountingPeriodService;
use App\Services\Accounting\BusinessSequenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BusinessChequeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = BusinessCheque::query()->where('business_id', $businessId)
            ->with(['party:id,name', 'cashAccount:id,name,type', 'treasuryDocument:id,number,status'])
            ->orderByDesc('due_date')->orderByDesc('number');

        if ($request->filled('type') && in_array($request->query('type'), ['received', 'issued'], true)) {
            $query->where('type', $request->query('type'));
        }
        if ($request->filled('instrument_type') && in_array($request->query('instrument_type'), ['cheque', 'promissory_note'], true)) {
            $query->where('instrument_type', $request->query('instrument_type'));
        }
        if ($request->filled('purpose') && in_array($request->query('purpose'), ['standard', 'guarantee'], true)) {
            $query->where('purpose', $request->query('purpose'));
        }
        if ($request->filled('status') && in_array($request->query('status'), ['registered', 'deposited', 'cleared', 'returned', 'cancelled'], true)) {
            $query->where('status', $request->query('status'));
        }

        return response()->json(['data' => $query->paginate(50)]);
    }

    public function store(Request $request, BusinessSequenceService $sequences, TreasuryController $treasury): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => ['required', 'in:received,issued'],
            'instrument_type' => ['sometimes', 'in:cheque,promissory_note'],
            'purpose' => ['sometimes', 'in:standard,guarantee'],
            'cash_account_id' => ['required', 'integer'],
            'party_id' => ['required', 'integer'],
            'invoice_id' => ['required', 'integer'],
            'allocation_type' => ['nullable', 'in:invoice,opening_balance'],
            'cheque_number' => ['required', 'string', 'max:64'],
            'bank_name' => ['nullable', 'required_if:instrument_type,cheque', 'required_without:instrument_type', 'string', 'max:160'],
            'branch' => ['nullable', 'string', 'max:160'],
            'account_number' => ['nullable', 'string', 'max:64'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999999999'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات چک معتبر نیست.', 'details' => $validator->errors()]], 422);
        }

        $data = $validator->validated();
        $businessId = (int) $request->attributes->get('current_business')->id;
        if (! BusinessCashAccount::query()->where('business_id', $businessId)->where('is_active', true)->where('type', 'bank')->whereKey($data['cash_account_id'])->exists()) {
            return response()->json(['error' => ['code' => 'CASH_ACCOUNT_NOT_FOUND', 'message' => 'حساب بانکی فعال متعلق به این کسب‌وکار پیدا نشد؛ چک فقط به حساب بانکی متصل می‌شود.']], 422);
        }
        if (! BusinessParty::query()->where('business_id', $businessId)->whereKey($data['party_id'])->exists()) {
            return response()->json(['error' => ['code' => 'PARTY_NOT_FOUND', 'message' => 'طرف‌حساب متعلق به این کسب‌وکار پیدا نشد.']], 422);
        }
        if (BusinessCheque::query()->where('business_id', $businessId)->where('type', $data['type'])->where('instrument_type', $data['instrument_type'] ?? 'cheque')->where('cheque_number', $data['cheque_number'])->exists()) {
            return response()->json(['error' => ['code' => 'DUPLICATE_CHEQUE_NUMBER', 'message' => 'این شماره چک قبلاً برای همین نوع ثبت شده است.']], 409);
        }

        $record = DB::transaction(function () use ($request, $data, $businessId, $sequences, $treasury): BusinessCheque {
            $treasuryType = $data['type'] === 'received' ? 'receipt' : 'payment';
            $treasuryRequest = Request::create('/api/v1/accounting/treasury-documents', 'POST', [
                'type' => $treasuryType,
                'cash_account_id' => $data['cash_account_id'],
                'party_id' => $data['party_id'],
                'document_date' => $data['due_date'],
                'amount' => $data['amount'],
                'reference' => $data['cheque_number'],
                'description' => $data['description'] ?? (($data['type'] === 'received' ? 'چک دریافتی ' : 'چک پرداختی ').$data['cheque_number']),
                'allocations' => [[
                    'invoice_id' => $data['invoice_id'],
                    'allocation_type' => $data['allocation_type'] ?? 'invoice',
                    'amount' => $data['amount'],
                ]],
            ]);
            $treasuryRequest->attributes->set('current_business', $request->attributes->get('current_business'));
            $treasuryResponse = $treasury->store($treasuryRequest, $sequences);
            if ($treasuryResponse->getStatusCode() >= 400) {
                throw new \RuntimeException((string) ($treasuryResponse->getData(true)['error']['message'] ?? 'ثبت سند خزانه چک ناموفق بود.'));
            }
            $treasuryDocumentId = (int) $treasuryResponse->getData(true)['data']['id'];

            $cheque = BusinessCheque::create([
                'business_id' => $businessId,
                'number' => $sequences->next($businessId, 'cheque'),
                'type' => $data['type'],
                'instrument_type' => $data['instrument_type'] ?? 'cheque',
                'purpose' => $data['purpose'] ?? 'standard',
                'party_id' => $data['party_id'],
                'cash_account_id' => $data['cash_account_id'],
                'treasury_document_id' => $treasuryDocumentId,
                'cheque_number' => $data['cheque_number'],
                'bank_name' => $data['bank_name'],
                'branch' => $data['branch'] ?? null,
                'account_number' => $data['account_number'] ?? null,
                'amount' => $data['amount'],
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'status' => 'registered',
                'description' => $data['description'] ?? null,
            ]);
            BusinessChequeStatusHistory::create([
                'business_id' => $businessId,
                'cheque_id' => $cheque->id,
                'from_status' => null,
                'to_status' => 'registered',
                'action' => 'register',
                'changed_by_customer_id' => $request->user()->id,
                'note' => 'ثبت اولیه سند دریافتنی/پرداختنی',
            ]);
            return $cheque->load(['party:id,name', 'cashAccount:id,name,type', 'treasuryDocument:id,number,status']);
        });

        return response()->json(['data' => $record], 201);
    }

    public function show(Request $request, int $cheque): JsonResponse
    {
        $record = BusinessCheque::query()
            ->where('business_id', $request->attributes->get('current_business')->id)
            ->with(['party:id,name', 'cashAccount:id,name,type', 'treasuryDocument:id,number,status', 'statusHistory.changedBy:id,full_name'])
            ->findOrFail($cheque);

        return response()->json(['data' => $record]);
    }

    public function transition(
        Request $request,
        int $cheque,
        BusinessSequenceService $sequences,
        AccountingPeriodService $periods,
        TreasuryController $treasury
    ): JsonResponse {
        $action = (string) $request->input('action');
        if (! in_array($action, ['deposit', 'clear', 'return', 'cancel'], true)) {
            return response()->json(['error' => ['code' => 'INVALID_CHEQUE_ACTION', 'message' => 'عملیات درخواستی برای چک معتبر نیست.']], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        return DB::transaction(function () use ($request, $cheque, $action, $businessId, $sequences, $periods, $treasury): JsonResponse {
            $record = BusinessCheque::query()->where('business_id', $businessId)->lockForUpdate()->findOrFail($cheque);
            $previousStatus = $record->status;

            if ($action === 'deposit') {
                if ($record->type !== 'received' || $record->status !== 'registered') {
                    return response()->json(['error' => ['code' => 'INVALID_CHEQUE_TRANSITION', 'message' => 'فقط چک دریافتی ثبت‌شده قابل واگذاری به بانک است.']], 409);
                }
                $record->update(['status' => 'deposited', 'deposited_at' => now()]);
            } elseif ($action === 'clear') {
                if (! in_array($record->status, ['registered', 'deposited'], true) || ! $record->treasury_document_id) {
                    return response()->json(['error' => ['code' => 'INVALID_CHEQUE_TRANSITION', 'message' => 'این چک در وضعیت قابل وصول یا پرداخت نیست.']], 409);
                }
                $response = $treasury->post($request, (int) $record->treasury_document_id, $sequences, $periods);
                if ($response->getStatusCode() >= 400) {
                    return $response;
                }
                $record->update(['status' => 'cleared', 'cleared_at' => now()]);
            } elseif ($action === 'return' && $record->status === 'cleared') {
                if (! $record->treasury_document_id) {
                    return response()->json(['error' => ['code' => 'CHEQUE_TREASURY_DOCUMENT_MISSING', 'message' => 'سند خزانه چک وصول‌شده پیدا نشد؛ برگشت خودکار ممکن نیست.']], 409);
                }

                $treasuryDocument = TreasuryDocument::query()
                    ->where('business_id', $businessId)
                    ->lockForUpdate()
                    ->find($record->treasury_document_id);
                if (! $treasuryDocument || $treasuryDocument->status !== 'posted') {
                    return response()->json(['error' => ['code' => 'CHEQUE_TREASURY_DOCUMENT_NOT_POSTED', 'message' => 'سند خزانه اصلی در وضعیت ثبت‌شده نیست.']], 409);
                }

                $sourceType = 'treasury_'.$treasuryDocument->type;
                $originalEntry = JournalEntry::query()
                    ->where('business_id', $businessId)
                    ->where('source_type', $sourceType)
                    ->where('source_id', $treasuryDocument->id)
                    ->where('status', 'posted')
                    ->with('lines')
                    ->lockForUpdate()
                    ->first();
                if (! $originalEntry || $originalEntry->lines->isEmpty()) {
                    return response()->json(['error' => ['code' => 'CHEQUE_ORIGINAL_ENTRY_MISSING', 'message' => 'سند حسابداری اصلی چک پیدا نشد؛ برای جلوگیری از مغایرت، برگشت انجام نشد.']], 409);
                }

                $reversalSource = $sourceType.'_return';
                if (JournalEntry::query()->where('business_id', $businessId)->where('source_type', $reversalSource)->where('source_id', $treasuryDocument->id)->exists()) {
                    return response()->json(['error' => ['code' => 'CHEQUE_ALREADY_REVERSED', 'message' => 'برای این چک قبلاً سند برگشت صادر شده است.']], 409);
                }

                $reversalDate = now()->toDateString();
                $periods->assertOpen($businessId, $reversalDate);
                $reversal = JournalEntry::create([
                    'business_id' => $businessId,
                    'number' => $sequences->next($businessId, 'journal'),
                    'entry_date' => $reversalDate,
                    'status' => 'posted',
                    'source_type' => $reversalSource,
                    'source_id' => $treasuryDocument->id,
                    'description' => 'برگشت چک شماره ثبت '.$record->number.' / شماره چک '.$record->cheque_number,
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

                $treasuryDocument->update([
                    'status' => 'reversed',
                    'reversed_at' => now(),
                    'reversal_journal_entry_id' => $reversal->id,
                ]);
                $record->update(['status' => 'returned', 'returned_at' => now()]);
            } elseif ($action === 'return' && $record->status === 'cleared') {
                if (! $record->treasury_document_id) {
                    return response()->json(['error' => ['code' => 'CHEQUE_TREASURY_DOCUMENT_MISSING', 'message' => 'سند خزانه مرتبط با چک وصول‌شده پیدا نشد.']], 409);
                }
                $treasuryDocument = TreasuryDocument::query()->where('business_id', $businessId)
                    ->whereKey($record->treasury_document_id)->lockForUpdate()->first();
                if (! $treasuryDocument || $treasuryDocument->status !== 'posted') {
                    return response()->json(['error' => ['code' => 'CHEQUE_TREASURY_DOCUMENT_INVALID', 'message' => 'سند خزانه چک در وضعیت قابل برگشت نیست.']], 409);
                }
                $sourceType = 'treasury_'.$treasuryDocument->type;
                $originalEntry = JournalEntry::query()->where('business_id', $businessId)
                    ->where('source_type', $sourceType)->where('source_id', $treasuryDocument->id)
                    ->with('lines')->first();
                if (! $originalEntry) {
                    return response()->json(['error' => ['code' => 'CHEQUE_JOURNAL_ENTRY_MISSING', 'message' => 'سند حسابداری اصلی چک پیدا نشد.']], 409);
                }
                $periods->assertOpen($businessId, now()->toDateString());
                $reversalType = $sourceType.'_return';
                if (JournalEntry::query()->where('business_id', $businessId)->where('source_type', $reversalType)->where('source_id', $treasuryDocument->id)->exists()) {
                    return response()->json(['error' => ['code' => 'CHEQUE_ALREADY_REVERSED', 'message' => 'سند برگشت این چک قبلاً ثبت شده است.']], 409);
                }
                $reversal = JournalEntry::create([
                    'business_id' => $businessId,
                    'number' => $sequences->next($businessId, 'journal'),
                    'entry_date' => now()->toDateString(),
                    'status' => 'posted',
                    'source_type' => $reversalType,
                    'source_id' => $treasuryDocument->id,
                    'description' => 'برگشت چک شماره '.$record->cheque_number.' و معکوس‌سازی سند خزانه',
                    'posted_at' => now(),
                ]);
                foreach ($originalEntry->lines as $line) {
                    $reversal->lines()->create([
                        'business_account_id' => $line->business_account_id,
                        'party_id' => $line->party_id,
                        'description' => 'برگشت: '.($line->description ?: $originalEntry->description),
                        'debit' => $line->credit,
                        'credit' => $line->debit,
                    ]);
                }
                $treasuryDocument->update(['status' => 'reversed']);
                $record->update(['status' => 'returned', 'returned_at' => now()]);
            } elseif (in_array($action, ['return', 'cancel'], true)) {
                if (! in_array($record->status, ['registered', 'deposited'], true)) {
                    return response()->json(['error' => ['code' => 'INVALID_CHEQUE_TRANSITION', 'message' => 'فقط چک ثبت‌شده یا واگذارشده و هنوز وصول‌نشده قابل برگشت یا ابطال است.']], 409);
                }
                if ($record->treasury_document_id) {
                    TreasuryDocument::query()->where('business_id', $businessId)
                        ->whereKey($record->treasury_document_id)->where('status', 'draft')->delete();
                }
                $record->update([
                    'status' => $action === 'return' ? 'returned' : 'cancelled',
                    'returned_at' => $action === 'return' ? now() : null,
                    'treasury_document_id' => null,
                ]);
            }

            if ($record->status !== $previousStatus) {
                BusinessChequeStatusHistory::create([
                    'business_id' => $businessId,
                    'cheque_id' => $record->id,
                    'from_status' => $previousStatus,
                    'to_status' => $record->status,
                    'action' => $action,
                    'changed_by_customer_id' => $request->user()->id,
                    'note' => $action === 'return' && $previousStatus === 'cleared'
                        ? 'ثبت سند معکوس حسابداری برای برگشت چک وصول‌شده'
                        : null,
                ]);
            }

            return response()->json(['data' => $record->fresh()->load(['party:id,name', 'cashAccount:id,name,type', 'statusHistory.changedBy:id,full_name'])]);
        });
    }
}

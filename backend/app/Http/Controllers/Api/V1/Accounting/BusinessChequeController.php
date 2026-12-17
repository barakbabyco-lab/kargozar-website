<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessCheque;
use App\Models\BusinessCashAccount;
use App\Models\BusinessParty;
use App\Models\JournalEntry;
use App\Models\TreasuryDocument;
use App\Services\Accounting\AccountingPeriodService;
use App\Services\Accounting\BusinessSequenceService;
use App\Services\Accounting\AccountingAccessService;
use App\Services\Accounting\XlsxWorkbook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BusinessChequeController extends Controller
{
    public function index(Request $request, AccountingAccessService $access): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = BusinessCheque::query()->where('business_id', $businessId)
            ->with(['party:id,name', 'cashAccount:id,name,type', 'treasuryDocument:id,number,status'])
            ->whereHas('cashAccount', fn ($cash) => $access->applyAccountVisibility($cash, $request, 'business_cash_accounts.business_account_id'))
            ->orderByDesc('due_date')->orderByDesc('number');

        if ($request->filled('type') && in_array($request->query('type'), ['received', 'issued'], true)) {
            $query->where('type', $request->query('type'));
        }
        if ($request->filled('status') && in_array($request->query('status'), ['registered', 'deposited', 'cleared', 'returned', 'cancelled'], true)) {
            $query->where('status', $request->query('status'));
        }

        return response()->json(['data' => $query->paginate(50)]);
    }

    public function store(Request $request, BusinessSequenceService $sequences, TreasuryController $treasury, AccountingAccessService $access): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => ['required', 'in:received,issued'],
            'cash_account_id' => ['required', 'integer'],
            'party_id' => ['required', 'integer'],
            'invoice_id' => ['required', 'integer'],
            'allocation_type' => ['nullable', 'in:invoice,opening_balance'],
            'cheque_number' => ['required', 'string', 'max:64'],
            'bank_name' => ['required', 'string', 'max:160'],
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
        $cashAccount = BusinessCashAccount::query()->where('business_id', $businessId)->where('is_active', true)->where('type', 'bank')->whereKey($data['cash_account_id'])->first();
        if (! $cashAccount) {
            return response()->json(['error' => ['code' => 'CASH_ACCOUNT_NOT_FOUND', 'message' => 'حساب بانکی فعال متعلق به این کسب‌وکار پیدا نشد؛ چک فقط به حساب بانکی متصل می‌شود.']], 422);
        }
        if (! $access->canAccessAccount($request, (int) $cashAccount->business_account_id)) {
            return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'به حساب بانکی انتخاب‌شده دسترسی ندارید.']], 403);
        }
        if (! BusinessParty::query()->where('business_id', $businessId)->whereKey($data['party_id'])->exists()) {
            return response()->json(['error' => ['code' => 'PARTY_NOT_FOUND', 'message' => 'طرف‌حساب متعلق به این کسب‌وکار پیدا نشد.']], 422);
        }
        if (BusinessCheque::query()->where('business_id', $businessId)->where('type', $data['type'])->where('cheque_number', $data['cheque_number'])->exists()) {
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

            return BusinessCheque::create([
                'business_id' => $businessId,
                'number' => $sequences->next($businessId, 'cheque'),
                'type' => $data['type'],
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
            ])->load(['party:id,name', 'cashAccount:id,name,type', 'treasuryDocument:id,number,status']);
        });

        return response()->json(['data' => $record], 201);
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
            $cashAccountId = (int) BusinessCashAccount::query()->where('business_id', $businessId)
                ->whereKey($record->cash_account_id)->value('business_account_id');
            if (! app(AccountingAccessService::class)->canAccessAccount($request, $cashAccountId)) {
                return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'به حساب بانکی مرتبط با این چک دسترسی ندارید.']], 403);
            }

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
            } elseif (in_array($action, ['return', 'cancel'], true)) {
                $isClearedReturn = $action === 'return' && $record->status === 'cleared';
                if (! $isClearedReturn && ! in_array($record->status, ['registered', 'deposited'], true)) {
                    return response()->json(['error' => ['code' => 'INVALID_CHEQUE_TRANSITION', 'message' => 'فقط چک ثبت‌شده، واگذارشده یا چک وصول‌شده‌ای که برگشت بانکی آن ثبت می‌شود قابل برگشت است.']], 409);
                }

                if ($isClearedReturn) {
                    // A cleared cheque must be reversed with a dated, balanced journal entry.
                    // Keep the original treasury document and its allocations for the audit trail,
                    // but exclude it from settlement calculations by marking it reversed.
                    $periods->assertOpen($businessId, now()->toDateString());
                    $treasuryDocument = TreasuryDocument::query()->where('business_id', $businessId)
                        ->lockForUpdate()->find($record->treasury_document_id);
                    if (! $treasuryDocument || $treasuryDocument->status !== 'posted') {
                        return response()->json(['error' => ['code' => 'CHEQUE_ORIGINAL_DOCUMENT_NOT_FOUND', 'message' => 'سند اصلی وصول چک برای ثبت برگشت پیدا نشد.']], 409);
                    }

                    $originalEntry = JournalEntry::query()->where('business_id', $businessId)
                        ->where('source_type', 'treasury_'.$treasuryDocument->type)
                        ->where('source_id', $treasuryDocument->id)
                        ->with('lines')->lockForUpdate()->first();
                    if (! $originalEntry || $originalEntry->lines->isEmpty()) {
                        return response()->json(['error' => ['code' => 'CHEQUE_ORIGINAL_JOURNAL_NOT_FOUND', 'message' => 'سند حسابداری اصلی چک برای برگشت پیدا نشد.']], 409);
                    }

                    $reversal = JournalEntry::create([
                        'business_id' => $businessId,
                        'number' => $sequences->next($businessId, 'journal'),
                        'entry_date' => now()->toDateString(),
                        'status' => 'posted',
                        'source_type' => 'cheque_return',
                        'source_id' => $record->id,
                        'description' => 'برگشت بانکی چک شماره '.$record->cheque_number.'؛ عطف به سند حسابداری '.$originalEntry->number,
                        'posted_at' => now(),
                    ]);

                    foreach ($originalEntry->lines as $line) {
                        $reversal->lines()->create([
                            'business_account_id' => $line->business_account_id,
                            'party_id' => $line->party_id,
                            'description' => 'برگشت: '.($line->description ?? 'سند اصلی چک'),
                            'debit' => $line->credit,
                            'credit' => $line->debit,
                        ]);
                    }

                    $treasuryDocument->update(['status' => 'reversed']);
                    $record->update(['status' => 'returned', 'returned_at' => now()]);
                } else {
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
            }

            return response()->json(['data' => $record->fresh()->load(['party:id,name', 'cashAccount:id,name,type'])]);
        });
    }

    public function exportIndex(Request $request, XlsxWorkbook $workbook, AccountingAccessService $access)
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = BusinessCheque::query()->where('business_id', $businessId)
            ->with(['party:id,name', 'cashAccount:id,name,type', 'treasuryDocument:id,number,status'])
            ->whereHas('cashAccount', fn ($cash) => $access->applyAccountVisibility($cash, $request, 'business_cash_accounts.business_account_id'));
        $records = $query->orderByDesc('due_date')->orderByDesc('number')->get();
        $typeLabels = ['received' => 'دریافتی', 'issued' => 'پرداختی'];
        $statusLabels = ['registered' => 'ثبت‌شده', 'deposited' => 'واگذارشده', 'cleared' => 'وصول/پاس‌شده', 'returned' => 'برگشتی', 'cancelled' => 'لغوشده'];
        $rows = $records->map(fn (BusinessCheque $record): array => [
            $record->number, $record->cheque_number, $typeLabels[$record->type] ?? $record->type,
            $record->bank_name, $record->branch ?? '', $record->account_number ?? '',
            $record->party?->name ?? '', $record->cashAccount?->name ?? '',
            $record->issue_date?->toDateString() ?? '', $record->due_date?->toDateString() ?? '',
            (float) $record->amount, $statusLabels[$record->status] ?? $record->status,
            $record->treasuryDocument?->number ?? '', $record->description ?? '',
        ])->all();
        $binary = $workbook->make('دفتر چک‌ها', [
            'شماره ثبت', 'شماره چک', 'نوع', 'بانک', 'شعبه', 'شماره حساب',
            'طرف‌حساب', 'حساب بانکی مرتبط', 'تاریخ صدور', 'تاریخ سررسید',
            'مبلغ (ریال)', 'وضعیت', 'شماره سند خزانه', 'شرح',
        ], $rows, [0, 10, 12]);
        $filename = 'cheques-' . now()->format('Ymd-His') . '.xlsx';
        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8' . "''" . rawurlencode($filename),
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

}

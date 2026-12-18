<?php

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\BusinessCashAccount;
use App\Models\JournalEntry;
use App\Services\Accounting\BusinessSequenceService;
use App\Services\Accounting\AccountingAccessService;
use App\Services\Accounting\XlsxWorkbook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CashAccountController extends Controller
{
    public function index(Request $request, AccountingAccessService $access): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = BusinessCashAccount::query()->where('business_id', $businessId);
        $access->applyAccountVisibility($query, $request, 'business_cash_accounts.business_account_id');
        $accounts = $query->with('account:id,code,name')->orderBy('name')->get();

        $rows = $accounts->map(function (BusinessCashAccount $cashAccount): array {
            $balance = DB::table('journal_entry_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                ->where('journal_entries.business_id', $cashAccount->business_id)
                ->where('journal_entries.status', 'posted')
                ->where('journal_entry_lines.business_account_id', $cashAccount->business_account_id)
                ->selectRaw('COALESCE(SUM(journal_entry_lines.debit - journal_entry_lines.credit), 0) as balance')
                ->value('balance');

            return [
                'id' => $cashAccount->id,
                'name' => $cashAccount->name,
                'type' => $cashAccount->type,
                'account_number' => $cashAccount->account_number,
                'is_active' => $cashAccount->is_active,
                'account' => $cashAccount->account,
                'balance' => number_format((float) $balance, 2, '.', ''),
            ];
        });

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, BusinessSequenceService $sequences): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'type' => ['required', 'in:cash,bank'],
            'account_number' => ['nullable', 'string', 'max:64'],
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:999999999999999999'],
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات صندوق یا بانک معتبر نیست.', 'details' => $validator->errors()]], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
        if (app(AccountingAccessService::class)->selectedAccountIds($request) !== null) {
            return response()->json(['error' => ['code' => 'ACCOUNT_ACCESS_FORBIDDEN', 'message' => 'ایجاد صندوق یا بانک جدید خارج از محدوده حساب‌های مجاز است.']], 403);
        }
        $data = $validator->validated();
        $cashAccount = DB::transaction(function () use ($businessId, $data, $sequences): BusinessCashAccount {
            $sequence = $sequences->next($businessId, 'cash_account');
            $code = (string) (10000 + $sequence);
            $account = BusinessAccount::create([
                'business_id' => $businessId,
                'code' => $code,
                'name' => ($data['type'] === 'cash' ? 'صندوق - ' : 'بانک - ').$data['name'],
                'category' => 'asset',
                'normal_balance' => 'debit',
                'is_system' => true,
                'is_active' => true,
                'allow_posting' => true,
            ]);

            $cashAccount = BusinessCashAccount::create([
                'business_id' => $businessId,
                'business_account_id' => $account->id,
                'name' => $data['name'],
                'type' => $data['type'],
                'account_number' => $data['account_number'] ?? null,
                'is_active' => true,
            ]);
            $opening = (int) round((float) ($data['opening_balance'] ?? 0) * 100);
            if ($opening > 0) {
                $equity = BusinessAccount::query()->where('business_id', $businessId)->where('code', '3100')
                    ->where('is_active', true)->where('allow_posting', true)->first();
                if (! $equity) {
                    throw new \DomainException('حساب مانده افتتاحیه فعال نیست.');
                }
                $entry = \App\Models\JournalEntry::create([
                    'business_id' => $businessId,
                    'number' => $sequences->next($businessId, 'journal'),
                    'entry_date' => now()->toDateString(),
                    'status' => 'posted',
                    'source_type' => 'cash_account_opening',
                    'source_id' => $cashAccount->id,
                    'description' => 'مانده افتتاحیه '.$data['name'],
                    'posted_at' => now(),
                ]);
                $money = intdiv($opening, 100).'.'.str_pad((string) ($opening % 100), 2, '0', STR_PAD_LEFT);
                $entry->lines()->create(['business_account_id' => $account->id, 'description' => 'مانده افتتاحیه صندوق/بانک', 'debit' => $money, 'credit' => '0.00']);
                $entry->lines()->create(['business_account_id' => $equity->id, 'description' => 'سرمایه و مانده افتتاحیه', 'debit' => '0.00', 'credit' => $money]);
            }
            return $cashAccount->load('account:id,code,name');
        });

        return response()->json(['data' => $cashAccount], 201);
    }

    public function exportIndex(Request $request, XlsxWorkbook $workbook, AccountingAccessService $access)
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $query = BusinessCashAccount::query()->where('business_id', $businessId);
        $access->applyAccountVisibility($query, $request, 'business_cash_accounts.business_account_id');
        $accounts = $query->with('account:id,code,name')->orderBy('name')->get();
        $rows = $accounts->map(function (BusinessCashAccount $cashAccount): array {
            $balance = DB::table('journal_entry_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                ->where('journal_entries.business_id', $cashAccount->business_id)
                ->where('journal_entries.status', 'posted')
                ->where('journal_entry_lines.business_account_id', $cashAccount->business_account_id)
                ->selectRaw('COALESCE(SUM(journal_entry_lines.debit - journal_entry_lines.credit), 0) as balance')
                ->value('balance');
            return [
                $cashAccount->name, $cashAccount->type === 'bank' ? 'بانک' : 'صندوق',
                $cashAccount->account?->code ?? '', $cashAccount->account_number ?? '',
                $cashAccount->is_active ? 'فعال' : 'غیرفعال', (float) $balance,
            ];
        })->all();
        $binary = $workbook->make('صندوق‌ها و بانک‌ها', [
            'عنوان', 'نوع', 'کد حساب کل', 'شماره حساب / شبا', 'وضعیت', 'مانده (ریال)',
        ], $rows, [5]);
        $filename = 'cash-accounts-' . now()->format('Ymd-His') . '.xlsx';
        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"; filename*=UTF-8' . "''" . rawurlencode($filename),
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

}

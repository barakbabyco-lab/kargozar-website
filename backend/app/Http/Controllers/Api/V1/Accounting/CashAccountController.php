<?php

namespace App\\Http\\Controllers\\Api\\V1\\Accounting;

use App\\Http\\Controllers\\Controller;
use App\\Models\\BusinessAccount;
use App\\Models\\BusinessCashAccount;
use App\\Services\\Accounting\\BusinessSequenceService;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Validator;

class CashAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $businessId = (int) $request->attributes->get('current_business')->id;
        $accounts = BusinessCashAccount::query()
            ->where('business_id', $businessId)
            ->with('account:id,code,name')
            ->orderBy('name')->get();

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
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'اطلاعات صندوق یا بانک معتبر نیست.', 'details' => $validator->errors()]], 422);
        }

        $businessId = (int) $request->attributes->get('current_business')->id;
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

            return BusinessCashAccount::create([
                'business_id' => $businessId,
                'business_account_id' => $account->id,
                'name' => $data['name'],
                'type' => $data['type'],
                'account_number' => $data['account_number'] ?? null,
                'is_active' => true,
            ])->load('account:id,code,name');
        });

        return response()->json(['data' => $cashAccount], 201);
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_parties', function (Blueprint $table): void {
            $table->string('opening_balance_side', 8)->nullable()->after('opening_balance');
        });

        DB::table('business_parties')->orderBy('id')->chunkById(200, function ($parties): void {
            foreach ($parties as $party) {
                $amount = round((float) $party->opening_balance, 2);
                if ($amount == 0.0) {
                    continue;
                }

                $side = $party->type === 'supplier' ? 'credit' : 'debit';
                if ($amount < 0) {
                    $side = $side === 'debit' ? 'credit' : 'debit';
                    $amount = abs($amount);
                }

                DB::table('business_parties')->where('id', $party->id)->update([
                    'opening_balance' => number_format($amount, 2, '.', ''),
                    'opening_balance_side' => $side,
                ]);

                $businessId = (int) $party->business_id;
                $alreadyPosted = DB::table('journal_entries')->where('business_id', $businessId)
                    ->where('source_type', 'party_opening_balance_legacy')->where('source_id', $party->id)->exists();
                if ($alreadyPosted) {
                    continue;
                }
                $accountCodes = ['1100', '2100', '3100'];
                $accounts = DB::table('business_accounts')->where('business_id', $businessId)
                    ->whereIn('code', $accountCodes)->pluck('id', 'code');
                if ($accounts->count() !== 3) {
                    throw new \\RuntimeException('Default receivable, payable, or opening equity account is missing for business '.$businessId);
                }

                $sequence = DB::table('business_sequences')->where('business_id', $businessId)
                    ->where('sequence_key', 'journal')->lockForUpdate()->first();
                if (! $sequence) {
                    throw new \\RuntimeException('Journal sequence is missing for business '.$businessId);
                }

                $number = (int) $sequence->next_value;
                DB::table('business_sequences')->where('id', $sequence->id)->update([
                    'next_value' => $number + 1,
                    'updated_at' => now(),
                ]);

                $entryId = DB::table('journal_entries')->insertGetId([
                    'business_id' => $businessId,
                    'number' => $number,
                    'entry_date' => now()->toDateString(),
                    'status' => 'posted',
                    'source_type' => 'party_opening_balance_legacy',
                    'source_id' => $party->id,
                    'description' => 'سند افتتاحیه مانده طرف‌حساب '.$party->name,
                    'posted_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $debitAccount = $side === 'debit' ? $accounts['1100'] : $accounts['3100'];
                $creditAccount = $side === 'debit' ? $accounts['3100'] : $accounts['2100'];
                $amountValue = number_format($amount, 2, '.', '');
                DB::table('journal_entry_lines')->insert([
                    [
                        'journal_entry_id' => $entryId,
                        'business_account_id' => $debitAccount,
                        'party_id' => $side === 'debit' ? $party->id : null,
                        'description' => 'مانده افتتاحیه طرف‌حساب',
                        'debit' => $amountValue,
                        'credit' => '0.00',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'journal_entry_id' => $entryId,
                        'business_account_id' => $creditAccount,
                        'party_id' => $side === 'credit' ? $party->id : null,
                        'description' => 'طرف مقابل مانده افتتاحیه',
                        'debit' => '0.00',
                        'credit' => $amountValue,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('business_parties', function (Blueprint $table): void {
            $table->dropColumn('opening_balance_side');
        });
    }
};

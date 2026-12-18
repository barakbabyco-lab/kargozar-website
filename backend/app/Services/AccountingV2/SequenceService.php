<?php

namespace App\Services\AccountingV2;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SequenceService
{
    public function next(int $businessId, string $key): int
    {
        if ($businessId < 1 || ! preg_match('/^[a-z][a-z0-9_]{1,47}$/', $key)) {
            throw new InvalidArgumentException('Invalid accounting sequence scope.');
        }

        return DB::transaction(function () use ($businessId, $key): int {
            $now = now();

            DB::table('accounting_v2_sequences')->insertOrIgnore([
                'business_id' => $businessId,
                'sequence_key' => $key,
                'next_value' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $sequence = DB::table('accounting_v2_sequences')
                ->where('business_id', $businessId)
                ->where('sequence_key', $key)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                throw new \RuntimeException('Could not lock the accounting sequence.');
            }

            $number = (int) $sequence->next_value;

            DB::table('accounting_v2_sequences')
                ->where('id', $sequence->id)
                ->update([
                    'next_value' => $number + 1,
                    'updated_at' => $now,
                ]);

            return $number;
        }, 3);
    }
}

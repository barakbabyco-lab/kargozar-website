<?php

namespace App\Services\Accounting;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class BusinessSequenceService
{
    /**
     * Reserve and return the next number for one sequence inside one business.
     * Call this from the same database transaction that creates the record.
     */
    public function next(int $businessId, string $sequenceKey): int
    {
        if ($businessId < 1 || ! preg_match('/^[a-z][a-z0-9_]{1,63}$/', $sequenceKey)) {
            throw new RuntimeException('Invalid business sequence identifier.');
        }

        $sequence = DB::table('business_sequences')
            ->where('business_id', $businessId)
            ->where('sequence_key', $sequenceKey)
            ->lockForUpdate()
            ->first();

        if (! $sequence) {
            throw new RuntimeException('Business sequence is not initialized.');
        }

        $number = (int) $sequence->next_value;

        DB::table('business_sequences')
            ->where('id', $sequence->id)
            ->update([
                'next_value' => $number + 1,
                'updated_at' => now(),
            ]);

        return $number;
    }
}

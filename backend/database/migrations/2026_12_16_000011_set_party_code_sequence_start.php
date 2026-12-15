<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $minimumPartyCode = 10001122;

        DB::table('businesses')->orderBy('id')->each(function (object $business) use ($minimumPartyCode): void {
            $businessId = (int) $business->id;
            $lastCode = (int) (DB::table('business_parties')
                ->where('business_id', $businessId)
                ->max('code') ?? 0);
            $sequence = DB::table('business_sequences')
                ->where('business_id', $businessId)
                ->where('sequence_key', 'party')
                ->first();

            $nextValue = max($minimumPartyCode, $lastCode + 1, (int) ($sequence->next_value ?? 1));
            DB::table('business_sequences')->updateOrInsert(
                ['business_id' => $businessId, 'sequence_key' => 'party'],
                ['next_value' => $nextValue, 'created_at' => now(), 'updated_at' => now()]
            );
        });
    }

    public function down(): void
    {
        // Keep allocated party numbers stable; rolling back must not reuse codes.
    }
};

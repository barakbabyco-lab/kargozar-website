<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_warehouses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('code');
            $table->string('name', 160);
            $table->string('location', 500)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'is_active']);
            $table->index(['business_id', 'is_default']);
        });

        // Initialize the warehouse sequence for businesses created before this migration.
        foreach (DB::table('businesses')->pluck('id') as $businessId) {
            DB::table('business_sequences')->insertOrIgnore([
                'business_id' => $businessId,
                'sequence_key' => 'warehouse',
                'next_value' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('business_sequences')->where('business_id', $businessId)
                ->where('sequence_key', 'warehouse')->update(['next_value' => 2, 'updated_at' => now()]);
            DB::table('business_warehouses')->insert([
                'business_id' => $businessId,
                'code' => 1,
                'name' => 'انبار اصلی',
                'is_default' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('business_warehouses');
        DB::table('business_sequences')->where('sequence_key', 'warehouse')->delete();
    }
};

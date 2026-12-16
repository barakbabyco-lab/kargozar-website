<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_cheques', function (Blueprint $table): void {
            $table->string('bank_name', 160)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('business_cheques')->whereNull('bank_name')->update(['bank_name' => '']);
        Schema::table('business_cheques', function (Blueprint $table): void {
            $table->string('bank_name', 160)->nullable(false)->change();
        });
    }
};

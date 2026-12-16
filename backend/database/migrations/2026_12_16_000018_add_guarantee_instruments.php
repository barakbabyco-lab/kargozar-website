<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_cheques', function (Blueprint $table): void {
            $table->string('instrument_type', 24)->default('cheque')->after('type');
            $table->string('purpose', 24)->default('standard')->after('instrument_type');
        });
    }

    public function down(): void
    {
        Schema::table('business_cheques', function (Blueprint $table): void {
            $table->dropColumn(['instrument_type', 'purpose']);
        });
    }
};

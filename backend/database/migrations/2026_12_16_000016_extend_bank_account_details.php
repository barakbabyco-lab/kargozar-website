<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_cash_accounts', function (Blueprint $table): void {
            $table->string('bank_name', 160)->nullable()->after('account_number');
            $table->string('branch_name', 160)->nullable()->after('bank_name');
            $table->string('branch_code', 32)->nullable()->after('branch_name');
            $table->string('iban', 34)->nullable()->after('branch_code');
            $table->string('card_number', 32)->nullable()->after('iban');
            $table->string('account_holder', 191)->nullable()->after('card_number');
            $table->string('pos_terminal_id', 64)->nullable()->after('account_holder');
            $table->text('signatories')->nullable()->after('pos_terminal_id');
        });
    }

    public function down(): void
    {
        Schema::table('business_cash_accounts', function (Blueprint $table): void {
            $table->dropColumn(['bank_name', 'branch_name', 'branch_code', 'iban', 'card_number', 'account_holder', 'pos_terminal_id', 'signatories']);
        });
    }
};

<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_accounts', function (Blueprint $table): void {
            $table->string('monetary_classification', 20)->default('unclassified')->after('category');
            $table->index(['business_id', 'monetary_classification'], 'business_accounts_monetary_classification_idx');
        });
    }

    public function down(): void
    {
        Schema::table('business_accounts', function (Blueprint $table): void {
            $table->dropIndex('business_accounts_monetary_classification_idx');
            $table->dropColumn('monetary_classification');
        });
    }
};

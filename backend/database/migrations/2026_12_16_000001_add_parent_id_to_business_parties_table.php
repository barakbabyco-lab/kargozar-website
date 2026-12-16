<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_parties', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->after('business_id')
                ->constrained('business_parties')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('business_parties', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};

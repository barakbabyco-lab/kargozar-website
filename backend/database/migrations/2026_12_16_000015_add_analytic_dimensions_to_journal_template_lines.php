<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_journal_template_lines', function (Blueprint $table): void {
            $table->foreignId('cost_center_id')->nullable()->after('party_id')
                ->constrained('business_cost_centers')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->after('cost_center_id')
                ->constrained('business_projects')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('business_journal_template_lines', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('project_id');
            $table->dropConstrainedForeignId('cost_center_id');
        });
    }
};

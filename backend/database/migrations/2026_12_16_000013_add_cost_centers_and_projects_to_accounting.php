<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_cost_centers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name', 191);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'is_active']);
        });

        Schema::create('business_projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name', 191);
            $table->string('status', 16)->default('active');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'status']);
        });

        Schema::table('journal_entry_lines', function (Blueprint $table): void {
            $table->foreignId('cost_center_id')->nullable()->after('party_id')->constrained('business_cost_centers')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->after('cost_center_id')->constrained('business_projects')->nullOnDelete();
            $table->index(['cost_center_id', 'project_id']);
        });
    }

    public function down(): void
    {
        Schema::table('journal_entry_lines', function (Blueprint $table): void {
            $table->dropIndex(['cost_center_id', 'project_id']);
            $table->dropConstrainedForeignId('project_id');
            $table->dropConstrainedForeignId('cost_center_id');
        });
        Schema::dropIfExists('business_projects');
        Schema::dropIfExists('business_cost_centers');
    }
};

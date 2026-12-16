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
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'name']);
        });

        Schema::create('business_projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name', 191);
            $table->text('description')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status', 24)->default('active');
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'name']);
        });

        Schema::table('journal_entry_lines', function (Blueprint $table): void {
            $table->foreignId('cost_center_id')->nullable()->after('party_id')
                ->constrained('business_cost_centers')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->after('cost_center_id')
                ->constrained('business_projects')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('journal_entry_lines', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('project_id');
            $table->dropConstrainedForeignId('cost_center_id');
        });
        Schema::dropIfExists('business_projects');
        Schema::dropIfExists('business_cost_centers');
    }
};

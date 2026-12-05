<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_categories', function (Blueprint $table): void {
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 180)->nullable();
            $table->longText('seo_content')->nullable();
            $table->boolean('is_indexable')->default(false)->index();
        });

        Schema::table('services', function (Blueprint $table): void {
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 180)->nullable();
            $table->text('summary')->nullable();
            $table->longText('activity_description')->nullable();
            $table->json('prerequisites')->nullable();
            $table->json('required_documents')->nullable();
            $table->json('process_steps')->nullable();
            $table->string('official_source_name', 160)->nullable();
            $table->string('official_source_url', 2048)->nullable();
            $table->timestamp('source_checked_at')->nullable();
            $table->boolean('is_indexable')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->dropIndex(['is_indexable']);
            $table->dropColumn([
                'seo_title', 'seo_description', 'summary', 'activity_description',
                'prerequisites', 'required_documents', 'process_steps',
                'official_source_name', 'official_source_url', 'source_checked_at', 'is_indexable',
            ]);
        });

        Schema::table('service_categories', function (Blueprint $table): void {
            $table->dropIndex(['is_indexable']);
            $table->dropColumn(['seo_title', 'seo_description', 'seo_content', 'is_indexable']);
        });
    }
};

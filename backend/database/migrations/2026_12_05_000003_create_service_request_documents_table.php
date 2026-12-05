<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('service_request_documents')) {
            Schema::create('service_request_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('service_request_id');
                $table->unsignedBigInteger('uploaded_by_staff_id')->nullable();
                $table->string('category', 32)->default('final_document');
                $table->string('original_name', 255);
                $table->string('stored_path', 500);
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('size_bytes');
                $table->timestamps();
                $table->index(['service_request_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_documents');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_document_attachments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('business_id')->index();
            $table->string('document_type', 40);
            $table->unsignedBigInteger('document_id');
            $table->string('disk', 32)->default('local');
            $table->string('file_path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('size_bytes');
            $table->string('description', 500)->nullable();
            $table->unsignedBigInteger('uploaded_by_customer_id')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'document_type', 'document_id'], 'business_document_attachments_owner_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_document_attachments');
    }
};

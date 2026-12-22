<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_documents', function (Blueprint $table) {
            $table->string('document_type', 32)->default('other_1')->after('customer_id');
            $table->index(['customer_id', 'document_type', 'created_at'], 'customer_docs_type_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('customer_documents', function (Blueprint $table) {
            $table->dropIndex('customer_docs_type_created_idx');
            $table->dropColumn('document_type');
        });
    }
};

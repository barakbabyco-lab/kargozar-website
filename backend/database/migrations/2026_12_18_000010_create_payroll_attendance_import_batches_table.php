<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payroll_attendance_import_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->char('content_hash', 64);
            $table->string('source_name', 190)->nullable();
            $table->string('status', 20)->default('previewed');
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedInteger('valid_count')->default(0);
            $table->unsignedInteger('invalid_count')->default(0);
            $table->json('rows');
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamp('committed_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'content_hash'], 'pay_att_import_hash_unique');
            $table->index(['business_id', 'status'], 'pay_att_import_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_attendance_import_batches');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['sales_invoices', 'purchase_invoices'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
                $table->foreignId('party_id')->constrained('business_parties')->restrictOnDelete();
                $table->unsignedBigInteger('number');
                $table->date('invoice_date');
                $table->date('due_date')->nullable();
                $table->string('status', 20)->default('draft');
                $table->decimal('subtotal', 20, 2)->default(0);
                $table->decimal('discount_total', 20, 2)->default(0);
                $table->decimal('tax_total', 20, 2)->default(0);
                $table->decimal('grand_total', 20, 2)->default(0);
                $table->text('description')->nullable();
                $table->timestamp('posted_at')->nullable();
                $table->timestamps();
                $table->unique(['business_id', 'number']);
                $table->index(['business_id', 'invoice_date']);
                $table->index(['business_id', 'status']);
            });
        }

        foreach (['sales_invoice_lines', 'purchase_invoice_lines'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('invoice_id');
                $table->foreignId('item_id')->constrained('business_items')->restrictOnDelete();
                $table->string('item_name', 191);
                $table->decimal('quantity', 18, 3);
                $table->string('unit', 32)->default('عدد');
                $table->decimal('unit_price', 20, 2);
                $table->decimal('discount_amount', 20, 2)->default(0);
                $table->decimal('tax_rate', 7, 4)->default(0);
                $table->decimal('line_total', 20, 2);
                $table->timestamps();
            });
        }

        Schema::table('sales_invoice_lines', function (Blueprint $table): void {
            $table->foreign('invoice_id')->references('id')->on('sales_invoices')->cascadeOnDelete();
        });
        Schema::table('purchase_invoice_lines', function (Blueprint $table): void {
            $table->foreign('invoice_id')->references('id')->on('purchase_invoices')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_invoice_lines');
        Schema::dropIfExists('sales_invoice_lines');
        Schema::dropIfExists('purchase_invoices');
        Schema::dropIfExists('sales_invoices');
    }
};

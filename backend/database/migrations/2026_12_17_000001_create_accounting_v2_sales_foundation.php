<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_document_sequences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('document_type', 40);
            $table->unsignedBigInteger('next_number')->default(1);
            $table->timestamps();
            $table->unique(['business_id', 'document_type'], 'av2_sequence_business_type_unique');
        });

        Schema::create('accounting_v2_parties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('type', 20)->default('customer');
            $table->string('display_name', 191);
            $table->string('national_id', 20)->nullable();
            $table->string('mobile', 24)->nullable();
            $table->string('phone', 24)->nullable();
            $table->string('email', 191)->nullable();
            $table->text('address')->nullable();
            $table->decimal('opening_balance', 20, 2)->default(0);
            $table->string('opening_balance_side', 12)->default('receivable');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code'], 'av2_party_business_code_unique');
            $table->index(['business_id', 'display_name']);
            $table->index(['business_id', 'type', 'is_active']);
        });

        Schema::create('accounting_v2_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('barcode', 80)->nullable();
            $table->string('item_type', 16)->default('goods');
            $table->string('name', 191);
            $table->string('unit', 32)->default('عدد');
            $table->decimal('default_sales_price', 20, 2)->default(0);
            $table->decimal('default_purchase_price', 20, 2)->default(0);
            $table->decimal('tax_rate', 6, 3)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code'], 'av2_item_business_code_unique');
            $table->unique(['business_id', 'barcode'], 'av2_item_business_barcode_unique');
            $table->index(['business_id', 'name']);
            $table->index(['business_id', 'item_type', 'is_active']);
        });

        Schema::create('accounting_v2_sales_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('accounting_v2_parties')->restrictOnDelete();
            $table->string('document_number', 40);
            $table->date('invoice_date');
            $table->string('status', 20)->default('draft');
            $table->string('settlement_type', 20)->default('cash');
            $table->string('warehouse_code', 40)->nullable();
            $table->string('currency_code', 3)->default('IRR');
            $table->decimal('exchange_rate', 20, 6)->default(1);
            $table->decimal('subtotal', 20, 2)->default(0);
            $table->decimal('discount_total', 20, 2)->default(0);
            $table->decimal('tax_total', 20, 2)->default(0);
            $table->decimal('grand_total', 20, 2)->default(0);
            $table->text('description')->nullable();
            $table->foreignId('created_by_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamps();
            $table->unique(['business_id', 'document_number'], 'av2_sales_invoice_business_number_unique');
            $table->index(['business_id', 'invoice_date', 'status']);
            $table->index(['business_id', 'party_id', 'invoice_date']);
        });

        Schema::create('accounting_v2_sales_invoice_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sales_invoice_id')->constrained('accounting_v2_sales_invoices')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('accounting_v2_items')->nullOnDelete();
            $table->unsignedInteger('line_number');
            $table->string('item_code', 40)->nullable();
            $table->string('description', 191);
            $table->string('unit', 32);
            $table->decimal('quantity', 18, 3);
            $table->decimal('unit_price', 20, 2);
            $table->decimal('discount_amount', 20, 2)->default(0);
            $table->decimal('tax_rate', 6, 3)->default(0);
            $table->decimal('tax_amount', 20, 2)->default(0);
            $table->decimal('line_total', 20, 2);
            $table->timestamps();
            $table->unique(['sales_invoice_id', 'line_number'], 'av2_sales_line_invoice_number_unique');
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_v2_sales_invoice_lines');
        Schema::dropIfExists('accounting_v2_sales_invoices');
        Schema::dropIfExists('accounting_v2_items');
        Schema::dropIfExists('accounting_v2_parties');
        Schema::dropIfExists('accounting_v2_document_sequences');
    }
};

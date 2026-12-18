<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_parties', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('code');
            $table->string('name', 191);
            $table->string('kind', 24)->default('customer');
            $table->string('national_id', 20)->nullable();
            $table->string('mobile', 16)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email', 191)->nullable();
            $table->text('address')->nullable();
            $table->decimal('opening_debit', 20, 2)->default(0);
            $table->decimal('opening_credit', 20, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->unique(['business_id', 'id']);
            $table->index(['business_id', 'name']);
            $table->index(['business_id', 'kind', 'is_active']);
        });

        Schema::create('accounting_v2_items', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('code');
            $table->string('sku', 64)->nullable();
            $table->string('barcode', 64)->nullable();
            $table->string('name', 191);
            $table->string('kind', 24)->default('goods');
            $table->string('unit', 32)->default('عدد');
            $table->decimal('sale_price', 20, 2)->default(0);
            $table->decimal('purchase_price', 20, 2)->default(0);
            $table->decimal('tax_rate', 7, 4)->default(0);
            $table->boolean('tracks_inventory')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->unique(['business_id', 'id']);
            $table->unique(['business_id', 'sku']);
            $table->index(['business_id', 'name']);
            $table->unique(['business_id', 'barcode']);
        });

        Schema::create('accounting_v2_sales_invoices', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('party_id');
            $table->unsignedBigInteger('number');
            $table->date('invoice_date');
            $table->string('status', 20)->default('draft');
            $table->string('settlement_type', 20)->default('cash');
            $table->decimal('subtotal', 20, 2)->default(0);
            $table->decimal('discount_total', 20, 2)->default(0);
            $table->decimal('tax_total', 20, 2)->default(0);
            $table->decimal('grand_total', 20, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
            $table->foreign(['business_id', 'party_id'], 'acct_v2_sales_party_fk')->references(['business_id', 'id'])->on('accounting_v2_parties')->restrictOnDelete();
            $table->unique(['business_id', 'number']);
            $table->unique(['business_id', 'id']);
            $table->index(['business_id', 'invoice_date']);
            $table->index(['business_id', 'status']);
        });

        Schema::create('accounting_v2_sales_invoice_lines', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('item_id');
            $table->unsignedInteger('position');
            $table->string('item_code_snapshot', 64);
            $table->string('item_name_snapshot', 191);
            $table->string('unit_snapshot', 32);
            $table->decimal('quantity', 18, 3);
            $table->decimal('unit_price', 20, 2);
            $table->decimal('discount_amount', 20, 2)->default(0);
            $table->decimal('tax_rate', 7, 4)->default(0);
            $table->decimal('tax_amount', 20, 2)->default(0);
            $table->decimal('line_total', 20, 2);
            $table->timestamps();
            $table->foreign(['business_id', 'invoice_id'], 'acct_v2_sales_line_invoice_fk')->references(['business_id', 'id'])->on('accounting_v2_sales_invoices')->cascadeOnDelete();
            $table->foreign(['business_id', 'item_id'], 'acct_v2_sales_line_item_fk')->references(['business_id', 'id'])->on('accounting_v2_items')->restrictOnDelete();
            $table->unique(['invoice_id', 'position']);
        });

        Schema::create('accounting_v2_payment_terms', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('invoice_id')->constrained('accounting_v2_sales_invoices')->cascadeOnDelete();
            $table->date('due_date');
            $table->decimal('amount', 20, 2);
            $table->string('description', 191)->nullable();
            $table->timestamps();
            $table->index(['invoice_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_v2_payment_terms');
        Schema::dropIfExists('accounting_v2_sales_invoice_lines');
        Schema::dropIfExists('accounting_v2_sales_invoices');
        Schema::dropIfExists('accounting_v2_items');
        Schema::dropIfExists('accounting_v2_parties');
    }
};

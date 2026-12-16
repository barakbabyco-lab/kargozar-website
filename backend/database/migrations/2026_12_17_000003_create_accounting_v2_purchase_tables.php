<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_purchase_invoices', function (Blueprint $table): void {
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
            $table->foreign(['business_id', 'party_id'], 'acct_v2_purchase_party_fk')->references(['business_id', 'id'])->on('accounting_v2_parties')->restrictOnDelete();
            $table->unique(['business_id', 'number']);
            $table->unique(['business_id', 'id']);
            $table->index(['business_id', 'invoice_date']);
            $table->index(['business_id', 'status']);
        });

        Schema::create('accounting_v2_purchase_invoice_lines', function (Blueprint $table): void {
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
            $table->foreign(['business_id', 'invoice_id'], 'acct_v2_purchase_line_invoice_fk')->references(['business_id', 'id'])->on('accounting_v2_purchase_invoices')->cascadeOnDelete();
            $table->foreign(['business_id', 'item_id'], 'acct_v2_purchase_line_item_fk')->references(['business_id', 'id'])->on('accounting_v2_items')->restrictOnDelete();
            $table->unique(['invoice_id', 'position']);
        });

        Schema::create('accounting_v2_purchase_payment_terms', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('invoice_id')->constrained('accounting_v2_purchase_invoices')->cascadeOnDelete();
            $table->date('due_date');
            $table->decimal('amount', 20, 2);
            $table->string('description', 191)->nullable();
            $table->timestamps();
            $table->index(['invoice_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_v2_purchase_payment_terms');
        Schema::dropIfExists('accounting_v2_purchase_invoice_lines');
        Schema::dropIfExists('accounting_v2_purchase_invoices');
    }
};

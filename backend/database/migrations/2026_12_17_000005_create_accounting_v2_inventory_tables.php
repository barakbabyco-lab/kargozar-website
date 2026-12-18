<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_warehouses', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('code');
            $table->string('name', 191);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->unique(['business_id', 'id']);
            $table->index(['business_id', 'is_default', 'is_active'], 'acct_v2_warehouse_default_idx');
        });

        Schema::create('accounting_v2_inventory_balances', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('item_id');
            $table->decimal('quantity', 18, 3)->default(0);
            $table->decimal('average_unit_cost', 20, 2)->default(0);
            $table->decimal('total_value', 20, 2)->default(0);
            $table->timestamps();
            $table->unique(['business_id', 'warehouse_id', 'item_id'], 'acct_v2_stock_balance_unique');
            $table->foreign(['business_id', 'warehouse_id'], 'acct_v2_stock_balance_warehouse_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_warehouses')->restrictOnDelete();
            $table->foreign(['business_id', 'item_id'], 'acct_v2_stock_balance_item_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_items')->restrictOnDelete();
        });

        Schema::create('accounting_v2_stock_movements', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('item_id');
            $table->date('movement_date');
            $table->string('direction', 8);
            $table->decimal('quantity', 18, 3);
            $table->decimal('unit_cost', 20, 2)->default(0);
            $table->decimal('total_cost', 20, 2)->default(0);
            $table->string('source_type', 32);
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('source_line_id');
            $table->string('description', 191)->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'source_type', 'source_line_id'], 'acct_v2_stock_source_line_unique');
            $table->foreign(['business_id', 'warehouse_id'], 'acct_v2_stock_move_warehouse_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_warehouses')->restrictOnDelete();
            $table->foreign(['business_id', 'item_id'], 'acct_v2_stock_move_item_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_items')->restrictOnDelete();
            $table->index(['business_id', 'item_id', 'movement_date'], 'acct_v2_stock_item_date_idx');
            $table->index(['business_id', 'source_type', 'source_id'], 'acct_v2_stock_source_idx');
        });

        Schema::table('accounting_v2_sales_invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('warehouse_id')->nullable()->after('party_id');
            $table->foreign(['business_id', 'warehouse_id'], 'acct_v2_sales_warehouse_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_warehouses')->restrictOnDelete();
        });

        Schema::table('accounting_v2_purchase_invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('warehouse_id')->nullable()->after('party_id');
            $table->foreign(['business_id', 'warehouse_id'], 'acct_v2_purchase_warehouse_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_warehouses')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounting_v2_purchase_invoices', function (Blueprint $table): void {
            $table->dropForeign('acct_v2_purchase_warehouse_fk');
            $table->dropColumn('warehouse_id');
        });
        Schema::table('accounting_v2_sales_invoices', function (Blueprint $table): void {
            $table->dropForeign('acct_v2_sales_warehouse_fk');
            $table->dropColumn('warehouse_id');
        });
        Schema::dropIfExists('accounting_v2_stock_movements');
        Schema::dropIfExists('accounting_v2_inventory_balances');
        Schema::dropIfExists('accounting_v2_warehouses');
    }
};

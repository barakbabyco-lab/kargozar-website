<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_inventory_adjustments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('number');
            $table->date('adjustment_date');
            $table->string('kind', 16);
            $table->string('status', 16)->default('draft');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'number']);
            $table->unique(['business_id', 'id']);
            $table->unique(['business_id', 'journal_entry_id'], 'acct_v2_adjust_journal_unique');
            $table->foreign(['business_id', 'warehouse_id'], 'acct_v2_adjust_warehouse_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_warehouses')->restrictOnDelete();
            $table->foreign(['business_id', 'journal_entry_id'], 'acct_v2_adjust_journal_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_journal_entries')->restrictOnDelete();
            $table->index(['business_id', 'adjustment_date', 'status'], 'acct_v2_adjust_date_status_idx');
        });

        Schema::create('accounting_v2_inventory_adjustment_lines', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('adjustment_id');
            $table->unsignedBigInteger('item_id');
            $table->unsignedInteger('position');
            $table->decimal('quantity', 18, 3);
            $table->decimal('unit_cost', 20, 2);
            $table->decimal('total_cost', 20, 2);
            $table->timestamps();
            $table->foreign(['business_id', 'adjustment_id'], 'acct_v2_adjust_line_header_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_inventory_adjustments')->cascadeOnDelete();
            $table->foreign(['business_id', 'item_id'], 'acct_v2_adjust_line_item_fk')
                ->references(['business_id', 'id'])->on('accounting_v2_items')->restrictOnDelete();
            $table->unique(['adjustment_id', 'position'], 'acct_v2_adjust_line_position_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_v2_inventory_adjustment_lines');
        Schema::dropIfExists('accounting_v2_inventory_adjustments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_v2_inventory_transfers', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('from_warehouse_id');
            $table->unsignedBigInteger('to_warehouse_id');
            $table->unsignedBigInteger('number');
            $table->date('transfer_date');
            $table->string('status', 20)->default('draft');
            $table->text('description')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();
            $table->foreign(['business_id', 'from_warehouse_id'], 'acct_v2_transfer_from_wh_fk')->references(['business_id', 'id'])->on('accounting_v2_warehouses')->restrictOnDelete();
            $table->foreign(['business_id', 'to_warehouse_id'], 'acct_v2_transfer_to_wh_fk')->references(['business_id', 'id'])->on('accounting_v2_warehouses')->restrictOnDelete();
            $table->unique(['business_id', 'number'], 'acct_v2_transfer_business_number_uq');
            $table->unique(['business_id', 'id'], 'acct_v2_transfer_business_id_uq');
            $table->index(['business_id', 'transfer_date'], 'acct_v2_transfer_date_idx');
            $table->index(['business_id', 'status'], 'acct_v2_transfer_status_idx');
        });

        Schema::create('accounting_v2_inventory_transfer_lines', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('transfer_id');
            $table->unsignedBigInteger('item_id');
            $table->unsignedInteger('position');
            $table->string('item_code_snapshot', 64);
            $table->string('item_name_snapshot', 191);
            $table->string('unit_snapshot', 32);
            $table->decimal('quantity', 18, 3);
            $table->decimal('unit_cost', 20, 2)->default(0);
            $table->decimal('total_cost', 20, 2)->default(0);
            $table->timestamps();
            $table->foreign(['business_id', 'transfer_id'], 'acct_v2_transfer_line_header_fk')->references(['business_id', 'id'])->on('accounting_v2_inventory_transfers')->cascadeOnDelete();
            $table->foreign(['business_id', 'item_id'], 'acct_v2_transfer_line_item_fk')->references(['business_id', 'id'])->on('accounting_v2_items')->restrictOnDelete();
            $table->unique(['transfer_id', 'position'], 'acct_v2_transfer_line_position_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_v2_inventory_transfer_lines');
        Schema::dropIfExists('accounting_v2_inventory_transfers');
    }
};

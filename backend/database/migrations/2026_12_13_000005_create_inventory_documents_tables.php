<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->unsignedBigInteger('number');
            $table->string('type', 16);
            $table->foreignId('warehouse_id')->constrained('business_warehouses')->restrictOnDelete();
            $table->foreignId('destination_warehouse_id')->nullable()->constrained('business_warehouses')->restrictOnDelete();
            $table->date('document_date');
            $table->string('status', 16)->default('draft');
            $table->text('description')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'type', 'number']);
            $table->index(['business_id', 'status', 'document_date']);
            $table->index(['business_id', 'warehouse_id', 'status']);
            $table->index(['business_id', 'destination_warehouse_id', 'status'], 'inv_docs_business_dest_status_idx');
        });

        Schema::create('inventory_document_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_document_id')->constrained('inventory_documents')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('business_items')->restrictOnDelete();
            $table->string('item_name', 191);
            $table->decimal('quantity', 18, 3);
            $table->decimal('unit_cost', 20, 2)->nullable();
            $table->timestamps();
            $table->index(['inventory_document_id', 'item_id']);
        });

        Schema::create('inventory_balances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('business_warehouses')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('business_items')->restrictOnDelete();
            $table->decimal('quantity', 18, 3)->default(0);
            $table->timestamps();
            $table->unique(['business_id', 'warehouse_id', 'item_id']);
            $table->index(['business_id', 'item_id']);
        });

        foreach (DB::table('businesses')->pluck('id') as $businessId) {
            DB::table('business_sequences')->insert([
                'business_id' => $businessId,
                'sequence_key' => 'warehouse_transfer',
                'next_value' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_balances');
        Schema::dropIfExists('inventory_document_lines');
        Schema::dropIfExists('inventory_documents');
        DB::table('business_sequences')->where('sequence_key', 'warehouse_transfer')->delete();
    }
};

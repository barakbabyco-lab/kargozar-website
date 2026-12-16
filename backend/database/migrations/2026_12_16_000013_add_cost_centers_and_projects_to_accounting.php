<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The production MariaDB server may default to MyISAM. Convert every
        // existing accounting parent/child table before introducing foreign keys.
        $transactionalTables = [
            'customers',
            'businesses',
            'business_memberships',
            'business_module_entitlements',
            'business_sequences',
            'business_parties',
            'business_items',
            'sales_invoices',
            'purchase_invoices',
            'sales_invoice_lines',
            'purchase_invoice_lines',
            'business_warehouses',
            'inventory_documents',
            'inventory_document_lines',
            'inventory_balances',
            'business_accounts',
            'journal_entries',
            'journal_entry_lines',
            'business_cash_accounts',
            'treasury_documents',
            'treasury_allocations',
            'business_accounting_periods',
            'business_cheques',
        ];

        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            foreach ($transactionalTables as $tableName) {
                if (! Schema::hasTable($tableName)) {
                    continue;
                }

                $engine = DB::selectOne(
                    'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                    [$tableName],
                )?->ENGINE;

                if (strtolower((string) $engine) !== 'innodb') {
                    DB::statement('ALTER TABLE `'.$tableName.'` ENGINE=InnoDB');
                }
            }
        }

        // A previous MySQL/MariaDB DDL failure can leave an empty table behind
        // without recording this migration. Recreate only empty partial tables;
        // never discard data if a manual or earlier attempt populated them.
        foreach (['business_projects', 'business_cost_centers'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                if (DB::table($tableName)->exists()) {
                    throw new RuntimeException("Refusing to replace non-empty partial table: {$tableName}");
                }
                Schema::drop($tableName);
            }
        }

        Schema::create('business_cost_centers', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name', 191);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'is_active']);
        });

        Schema::create('business_projects', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name', 191);
            $table->string('status', 16)->default('active');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->index(['business_id', 'status']);
        });

        Schema::table('journal_entry_lines', function (Blueprint $table): void {
            $table->foreignId('cost_center_id')->nullable()->after('party_id')->constrained('business_cost_centers')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->after('cost_center_id')->constrained('business_projects')->nullOnDelete();
            $table->index(['cost_center_id', 'project_id']);
        });
    }

    public function down(): void
    {
        Schema::table('journal_entry_lines', function (Blueprint $table): void {
            $table->dropIndex(['cost_center_id', 'project_id']);
            $table->dropConstrainedForeignId('project_id');
            $table->dropConstrainedForeignId('cost_center_id');
        });
        Schema::dropIfExists('business_projects');
        Schema::dropIfExists('business_cost_centers');
    }
};

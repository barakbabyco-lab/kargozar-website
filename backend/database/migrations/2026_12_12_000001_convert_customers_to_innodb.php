<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'], true) || ! Schema::hasTable('customers')) {
            return;
        }

        $engine = DB::selectOne(
            'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            ['customers'],
        )?->ENGINE;

        if (strtolower((string) $engine) === 'innodb') {
            return;
        }

        $backupTable = 'customers_pre_accounting_innodb_backup';

        if (! Schema::hasTable($backupTable)) {
            DB::statement("CREATE TABLE `{$backupTable}` LIKE `customers`");
            DB::statement("INSERT INTO `{$backupTable}` SELECT * FROM `customers`");
        }

        DB::statement('ALTER TABLE `customers` ENGINE=InnoDB');
    }

    public function down(): void
    {
        // Intentionally irreversible: converting transactional tables back to MyISAM is unsafe.
    }
};

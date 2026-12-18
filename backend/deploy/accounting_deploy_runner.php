<?php
// Production deployment runner: full backup, controlled source sync, and scoped accounting migrations.
declare(strict_types=1);
ignore_user_abort(true);
set_time_limit(600);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$expectedHash = '__TOKEN_HASH__';
$provided = (string) ($_SERVER['HTTP_X_KARGOZAR_DEPLOY_KEY'] ?? '');
if ($provided === '' || ! hash_equals($expectedHash, hash('sha256', $provided))) { http_response_code(404); exit; }

$app = __DIR__.'/app';
$archive = $app.'/storage/app/kargozar-accounting-source.zip';
$backupDir = $app.'/storage/app/backups';
$logPath = $app.'/storage/logs/accounting-backend-deploy.log';
$result = ['ok' => false];
$writeLog = static function (string $line) use ($logPath): void {
    file_put_contents($logPath, '['.date('c').'] '.$line.PHP_EOL, FILE_APPEND | LOCK_EX);
};

try {
    if (! class_exists(ZipArchive::class)) throw new RuntimeException('ZipArchive extension is unavailable; no production files were changed.');
    if (! is_file($archive) || ! is_file($app.'/vendor/autoload.php')) throw new RuntimeException('Source archive or Laravel autoloader is missing.');
    if (! is_dir($backupDir) && ! mkdir($backupDir, 0700, true) && ! is_dir($backupDir)) throw new RuntimeException('Could not create the protected backup directory.');
    @chmod($backupDir, 0700);

    require $app.'/vendor/autoload.php';
    $laravel = require $app.'/bootstrap/app.php';
    $kernel = $laravel->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();

    $stamp = gmdate('Ymd\THis\Z');
    $codeBackup = $backupDir.'/accounting-source-before-'.$stamp.'.zip';
    $zip = new ZipArchive();
    if ($zip->open($codeBackup, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Could not create the source-code backup.');
    $backupPaths = ['app/Http','app/Models','app/Services','bootstrap/app.php','config/database.php','config/services.php','database/migrations','resources/views/accounting','routes/api.php','routes/web.php'];
    foreach ($backupPaths as $relative) {
        $full = $app.'/'.$relative;
        if (is_file($full)) $zip->addFile($full, $relative);
        elseif (is_dir($full)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($full, FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $item) if ($item->isFile()) {
                $entry = $relative.'/'.substr($item->getPathname(), strlen($full) + 1);
                $zip->addFile($item->getPathname(), $entry);
            }
        }
    }
    $zip->close();
    if (! is_file($codeBackup) || filesize($codeBackup) < 100) throw new RuntimeException('The source-code backup is incomplete.');

    $pdo = Illuminate\Support\Facades\DB::connection()->getPdo();
    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
    if (! $tables) throw new RuntimeException('Database table discovery returned no tables; migration was not started.');
    $quotedTables = array_map(static fn ($row) => '`'.str_replace('`', '``', $row[0]).'`', $tables);
    $pdo->exec('LOCK TABLES '.implode(', ', array_map(static fn ($t) => $t.' READ', $quotedTables)));
    $dbBackup = $backupDir.'/database-before-accounting-'.$stamp.'.sql.gz';
    $gz = gzopen($dbBackup, 'wb9');
    if ($gz === false) { $pdo->exec('UNLOCK TABLES'); throw new RuntimeException('Could not create the compressed database backup.'); }
    $writeSql = static function (string $sql) use ($gz): void {
        if (gzwrite($gz, $sql) === false) throw new RuntimeException('Writing the database backup failed.');
    };
    try {
        $writeSql("SET FOREIGN_KEY_CHECKS=0;\n");
        foreach ($tables as $tableRow) {
            $table = (string) $tableRow[0];
            $safe = '`'.str_replace('`', '``', $table).'`';
            $create = $pdo->query("SHOW CREATE TABLE $safe")->fetch(PDO::FETCH_NUM);
            if (! isset($create[1])) throw new RuntimeException('Could not read the schema for a production table.');
            $writeSql("\nDROP TABLE IF EXISTS $safe;\n".$create[1].";\n");
            $statement = $pdo->query("SELECT * FROM $safe");
            while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                $columns = array_map(static fn ($c) => '`'.str_replace('`', '``', $c).'`', array_keys($row));
                $values = [];
                foreach ($row as $value) {
                    if ($value === null) $values[] = 'NULL';
                    else {
                        $quoted = $pdo->quote((string) $value);
                        if ($quoted === false) throw new RuntimeException('Could not encode a database value for backup.');
                        $values[] = $quoted;
                    }
                }
                $writeSql('INSERT INTO '.$safe.' ('.implode(',', $columns).') VALUES ('.implode(',', $values).");\n");
            }
        }
        $writeSql("\nSET FOREIGN_KEY_CHECKS=1;\n");
    } finally {
        gzclose($gz);
        $pdo->exec('UNLOCK TABLES');
    }
    if (! is_file($dbBackup) || filesize($dbBackup) < 100) throw new RuntimeException('The database backup is incomplete.');
    $writeLog('Verified full database backup and source backup: '.$dbBackup.'; '.$codeBackup);

    $sourceZip = new ZipArchive();
    if ($sourceZip->open($archive) !== true) throw new RuntimeException('Could not open the uploaded source archive.');
    for ($i = 0; $i < $sourceZip->numFiles; $i++) {
        $name = $sourceZip->getNameIndex($i);
        if ($name === false || str_starts_with($name, '/') || preg_match('~(^|/)\.\.(/|$)~', $name)) {
            $sourceZip->close(); throw new RuntimeException('The source archive contains an unsafe path.');
        }
        if (! preg_match('~^(app/|bootstrap/$|bootstrap/app\.php$|config/$|config/(database|services)\.php$|database/$|database/migrations/|resources/$|resources/views/$|resources/views/accounting/|routes/$|routes/(api|web)\.php$)~', $name)) {
            $sourceZip->close(); throw new RuntimeException('The source archive contains an unexpected path.');
        }
    }
    if (! $sourceZip->extractTo($app)) { $sourceZip->close(); throw new RuntimeException('Extracting the source archive failed.'); }
    $sourceZip->close();
    @unlink($archive);
    $writeLog('Accounting backend source extracted.');

    $kernel->call('optimize:clear');
    unset($kernel, $laravel);
    $laravel = require $app.'/bootstrap/app.php';
    $kernel = $laravel->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();

    $migrationFiles = [
        '2026_12_12_000001_convert_customers_to_innodb.php',
        '2026_12_13_000001_create_business_workspaces_tables.php',
        '2026_12_13_000002_create_accounting_master_data_tables.php',
        '2026_12_13_000003_create_accounting_invoices_tables.php',
        '2026_12_13_000004_create_business_warehouses_table.php',
        '2026_12_13_000005_create_inventory_documents_tables.php',
        '2026_12_13_000006_create_accounting_journals_tables.php',
        '2026_12_13_000007_add_weighted_average_inventory_cost.php',
        '2026_12_13_000008_seed_inventory_adjustment_account.php',
        '2026_12_13_000009_create_treasury_tables.php',
        '2026_12_13_000010_add_party_opening_balance_side.php',
        '2026_12_16_000001_add_parent_id_to_business_parties_table.php',
        '2026_12_16_000010_create_business_accounting_periods_table.php',
        '2026_12_16_000011_set_party_code_sequence_start.php',
        '2026_12_16_000012_create_business_cheques_table.php',
        '2026_12_16_000013_add_cost_centers_and_projects_to_accounting.php',
        '2026_12_16_000014_seed_inventory_valuation_adjustment_account.php',
        '2026_12_16_000015_add_secondary_journal_document_numbers.php',
        '2026_12_16_000016_create_accounting_journal_templates_table.php',
        '2026_12_16_000017_create_journal_entry_attachments_table.php',
        '2026_12_16_000018_create_accounting_multi_currency_tables.php',
        '2026_12_16_000019_add_currency_fields_to_accounting_invoices.php',
        '2026_12_16_000020_add_multi_currency_treasury_and_fx_accounts.php',
        '2026_12_17_000001_create_business_fx_revaluations_table.php',
        '2026_12_17_000002_add_monetary_classification_to_business_accounts.php',
        '2026_12_18_000001_create_accounting_journal_descriptions_table.php',
        '2026_12_17_000001_create_accounting_v2_foundation_tables.php',
        '2026_12_17_000002_create_accounting_v2_sequences_table.php',
        '2026_12_17_000003_create_accounting_v2_purchase_tables.php',
        '2026_12_17_000004_create_accounting_v2_chart_and_journals.php',
        '2026_12_17_000005_create_accounting_v2_inventory_tables.php',
        '2026_12_17_000006_create_accounting_v2_cash_tables.php',
        '2026_12_17_000007_create_accounting_v2_inventory_adjustments.php',
        '2026_12_17_000008_create_accounting_v2_checks.php',
        '2026_12_17_000008_create_accounting_v2_periods.php',
        '2026_12_17_000009_create_accounting_v2_inventory_transfers.php',
        '2026_12_17_000010_create_accounting_v2_cheques.php',
    ];
    $migrationOutput = [];
    foreach ($migrationFiles as $migration) {
        $status = $kernel->call('migrate', ['--force' => true, '--path' => 'database/migrations/'.$migration]);
        $migrationOutput[] = ['migration' => $migration, 'exit_code' => $status, 'output' => trim($kernel->output())];
        if ($status !== 0) throw new RuntimeException('Migration failed: '.$migration.'; review the protected deployment log.');
    }

    $requiredTables = [
        'businesses','business_memberships','business_module_entitlements','business_sequences',
        'business_parties','business_items','sales_invoices','purchase_invoices','sales_invoice_lines',
        'purchase_invoice_lines','business_warehouses','inventory_documents','inventory_document_lines',
        'inventory_balances','business_accounts','journal_entries','journal_entry_lines',
        'business_cash_accounts','treasury_documents','treasury_allocations','business_accounting_periods','business_cheques',
        'business_cost_centers','business_projects','accounting_journal_templates','journal_entry_attachments',
        'business_currencies','business_exchange_rates',
        'accounting_v2_parties',
        'accounting_v2_items',
        'accounting_v2_sales_invoices',
        'accounting_v2_sales_invoice_lines',
        'accounting_v2_payment_terms',
        'accounting_v2_sequences',
        'accounting_v2_purchase_invoices',
        'accounting_v2_purchase_invoice_lines',
        'accounting_v2_purchase_payment_terms',
        'accounting_v2_accounts',
        'accounting_v2_journal_entries',
        'accounting_v2_journal_lines',
        'accounting_v2_warehouses',
        'accounting_v2_inventory_balances',
        'accounting_v2_stock_movements',
        'accounting_v2_cash_accounts',
        'accounting_v2_cash_transactions',
        'accounting_v2_inventory_adjustments',
        'accounting_v2_inventory_adjustment_lines',
        'accounting_v2_checks',
        'accounting_v2_periods',
        'accounting_v2_inventory_transfers',
        'accounting_v2_inventory_transfer_lines',
        'accounting_v2_cheques',
        'accounting_v2_cheque_events',
        'business_fx_revaluations',
        'accounting_journal_descriptions',
    ];
    $missing = [];
    foreach ($requiredTables as $table) if (! Illuminate\Support\Facades\Schema::hasTable($table)) $missing[] = $table;
    $requiredColumns = [
        'business_accounts' => ['monetary_classification'],
        'business_parties' => ['parent_id'],
        'journal_entries' => ['document_number_2', 'document_number_3'],
        'journal_entry_lines' => ['cost_center_id', 'project_id', 'currency_code', 'exchange_rate', 'foreign_debit', 'foreign_credit'],
        'sales_invoices' => ['currency_code', 'exchange_rate', 'foreign_subtotal', 'foreign_discount_total', 'foreign_tax_total', 'foreign_grand_total'],
        'purchase_invoices' => ['currency_code', 'exchange_rate', 'foreign_subtotal', 'foreign_discount_total', 'foreign_tax_total', 'foreign_grand_total'],
        'sales_invoice_lines' => ['foreign_unit_price', 'foreign_discount_amount', 'foreign_line_total'],
        'purchase_invoice_lines' => ['foreign_unit_price', 'foreign_discount_amount', 'foreign_line_total'],
        'treasury_documents' => ['currency_code', 'exchange_rate', 'foreign_amount'],
        'treasury_allocations' => ['foreign_amount'],
    ];
    $missingColumns = [];
    foreach ($requiredColumns as $table => $columns) {
        foreach ($columns as $column) {
            if (Illuminate\Support\Facades\Schema::hasTable($table) && ! Illuminate\Support\Facades\Schema::hasColumn($table, $column)) {
                $missingColumns[] = $table.'.'.$column;
            }
        }
    }
    $requiredInnoDbTables = [
        'customers','businesses','business_memberships','business_module_entitlements','business_sequences',
        'business_parties','business_items','sales_invoices','purchase_invoices','sales_invoice_lines',
        'purchase_invoice_lines','business_warehouses','inventory_documents','inventory_document_lines',
        'inventory_balances','business_accounts','journal_entries','journal_entry_lines',
        'business_cash_accounts','treasury_documents','treasury_allocations','business_accounting_periods',
        'business_cheques','business_cost_centers','business_projects','accounting_journal_templates',
        'journal_entry_attachments','business_currencies','business_exchange_rates',
        'accounting_v2_parties',
        'accounting_v2_items',
        'accounting_v2_sales_invoices',
        'accounting_v2_sales_invoice_lines',
        'accounting_v2_payment_terms',
        'accounting_v2_sequences',
        'accounting_v2_purchase_invoices',
        'accounting_v2_purchase_invoice_lines',
        'accounting_v2_purchase_payment_terms',
        'accounting_v2_accounts',
        'accounting_v2_journal_entries',
        'accounting_v2_journal_lines',
        'accounting_v2_warehouses',
        'accounting_v2_inventory_balances',
        'accounting_v2_stock_movements',
        'accounting_v2_cash_accounts',
        'accounting_v2_cash_transactions',
        'accounting_v2_inventory_adjustments',
        'accounting_v2_inventory_adjustment_lines',
        'accounting_v2_checks',
        'accounting_v2_periods',
        'accounting_v2_inventory_transfers',
        'accounting_v2_inventory_transfer_lines',
        'accounting_v2_cheques',
        'accounting_v2_cheque_events',
        'business_fx_revaluations',
        'accounting_journal_descriptions',
    ];
    $wrongEngines = [];
    foreach ($requiredInnoDbTables as $table) {
        $engine = Illuminate\Support\Facades\DB::selectOne(
            'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table]
        )?->ENGINE;
        if (strtolower((string) $engine) !== 'innodb') $wrongEngines[] = $table.':'.(string) $engine;
    }
    if ($wrongEngines) throw new RuntimeException('Accounting tables are not InnoDB: '.implode(', ', $wrongEngines));

    $customerEngine = Illuminate\Support\Facades\DB::selectOne(
        'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', ['customers']
    )?->ENGINE;
    if (strtolower((string) $customerEngine) !== 'innodb') throw new RuntimeException('The customers table was not converted to InnoDB.');
    if ($missing) throw new RuntimeException('Accounting tables are missing after migration: '.implode(', ', $missing));
    if ($missingColumns) throw new RuntimeException('Accounting columns are missing after migration: '.implode(', ', $missingColumns));

    $migrationNames = array_map(static fn ($file) => substr($file, 0, -4), $migrationFiles);
    $recorded = Illuminate\Support\Facades\DB::table('migrations')->whereIn('migration', $migrationNames)->pluck('migration')->all();
    $notRecorded = array_values(array_diff($migrationNames, $recorded));
    if ($notRecorded) throw new RuntimeException('Migration records are missing: '.implode(', ', $notRecorded));

    $result = ['ok'=>true,'code_backup'=>basename($codeBackup),'database_backup'=>basename($dbBackup),'customer_engine'=>$customerEngine,'accounting_tables_verified'=>count($requiredTables),'migrations'=>$migrationOutput];
    $writeLog('SUCCESS: '.json_encode($result, JSON_UNESCAPED_UNICODE));
} catch (Throwable $e) {
    $writeLog('FAILURE: '.$e->getMessage());
    http_response_code(500);
    $result = ['ok'=>false,'error'=>$e->getMessage(),'backup_directory'=>'app/storage/app/backups'];
} finally {
    @unlink($archive);
    @unlink(__FILE__);
}
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

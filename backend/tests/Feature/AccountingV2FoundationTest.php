<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountingV2FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_sales_schema_is_isolated_from_legacy_accounting_tables(): void
    {
        $this->assertTrue(Schema::hasTable('accounting_v2_parties'));
        $this->assertTrue(Schema::hasTable('accounting_v2_items'));
        $this->assertTrue(Schema::hasTable('accounting_v2_sales_invoices'));
        $this->assertTrue(Schema::hasTable('accounting_v2_sales_invoice_lines'));
        $this->assertTrue(Schema::hasTable('accounting_v2_document_sequences'));
        $this->assertTrue(Schema::hasTable('accounting_v2_accounts'));
        $this->assertTrue(Schema::hasTable('accounting_v2_journal_entries'));
        $this->assertTrue(Schema::hasTable('accounting_v2_journal_lines'));

        $this->assertFalse(Schema::hasColumn('accounting_v2_sales_invoices', 'due_date'));
        $this->assertTrue(Schema::hasColumn('accounting_v2_sales_invoices', 'invoice_date'));
        $this->assertTrue(Schema::hasColumn('accounting_v2_items', 'default_sales_price'));
        $this->assertTrue(Schema::hasColumn('accounting_v2_sales_invoice_lines', 'unit_price'));
        $this->assertTrue(Schema::hasColumn('accounting_v2_accounts', 'parent_id'));
        $this->assertTrue(Schema::hasColumn('accounting_v2_journal_entries', 'entry_date'));
        $this->assertTrue(Schema::hasColumn('accounting_v2_journal_lines', 'debit'));
        $this->assertTrue(Schema::hasColumn('accounting_v2_journal_lines', 'credit'));
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['sales_invoices', 'purchase_invoices'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->char('currency_code', 3)->nullable();
                $table->decimal('exchange_rate', 24, 10)->default(1);
                $table->decimal('foreign_subtotal', 20, 2)->default(0);
                $table->decimal('foreign_discount_total', 20, 2)->default(0);
                $table->decimal('foreign_tax_total', 20, 2)->default(0);
                $table->decimal('foreign_grand_total', 20, 2)->default(0);
                $table->index(['business_id', 'currency_code', 'invoice_date']);
            });
        }

        foreach (['sales_invoice_lines', 'purchase_invoice_lines'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->decimal('foreign_unit_price', 20, 2)->default(0);
                $table->decimal('foreign_discount_amount', 20, 2)->default(0);
                $table->decimal('foreign_line_total', 20, 2)->default(0);
            });
        }

        foreach (['sales_invoices', 'purchase_invoices'] as $invoiceTable) {
            $lineTable = $invoiceTable === 'sales_invoices' ? 'sales_invoice_lines' : 'purchase_invoice_lines';
            $invoices = DB::table($invoiceTable)
                ->join('businesses', 'businesses.id', '=', $invoiceTable.'.business_id')
                ->get([
                    $invoiceTable.'.id',
                    $invoiceTable.'.subtotal',
                    $invoiceTable.'.discount_total',
                    $invoiceTable.'.tax_total',
                    $invoiceTable.'.grand_total',
                    'businesses.base_currency',
                ]);
            foreach ($invoices as $invoice) {
                DB::table($invoiceTable)->where('id', $invoice->id)->update([
                    'currency_code' => strtoupper($invoice->base_currency ?: 'IRR'),
                    'exchange_rate' => '1.0000000000',
                    'foreign_subtotal' => $invoice->subtotal,
                    'foreign_discount_total' => $invoice->discount_total,
                    'foreign_tax_total' => $invoice->tax_total,
                    'foreign_grand_total' => $invoice->grand_total,
                ]);
                foreach (DB::table($lineTable)->where('invoice_id', $invoice->id)->get(['id', 'unit_price', 'discount_amount', 'line_total']) as $line) {
                    DB::table($lineTable)->where('id', $line->id)->update([
                        'foreign_unit_price' => $line->unit_price,
                        'foreign_discount_amount' => $line->discount_amount,
                        'foreign_line_total' => $line->line_total,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['sales_invoice_lines', 'purchase_invoice_lines'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn(['foreign_unit_price', 'foreign_discount_amount', 'foreign_line_total']);
            });
        }

        foreach (['sales_invoices', 'purchase_invoices'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropIndex([$tableName === 'sales_invoices' ? 'business_id' : 'business_id', 'currency_code', 'invoice_date']);
                $table->dropColumn(['currency_code', 'exchange_rate', 'foreign_subtotal', 'foreign_discount_total', 'foreign_tax_total', 'foreign_grand_total']);
            });
        }
    }
};

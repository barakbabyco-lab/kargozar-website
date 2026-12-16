<?php

namespace Tests\Feature;

use Tests\TestCase;

class AccountingWorkspaceRebuildTest extends TestCase
{
    public function test_accounting_route_uses_the_new_dark_workspace(): void
    {
        $response = $this->get('/accounting');

        $response->assertOk();
        $response->assertSee('حسابداری کارگزار');
        $response->assertSee('--bg:#101222', false);
        $response->assertSee('داشبورد مالی');
        $response->assertSee('فاکتور فروش');
        $response->assertSee('اسناد حسابداری');
        $response->assertSee('گزارش‌های مالی و عملیاتی');
    }

    public function test_sales_invoice_header_does_not_expose_a_due_date_field(): void
    {
        $response = $this->get('/accounting');
        $html = $response->getContent();

        $this->assertStringContainsString('id="invoiceDate"', $html);
        $this->assertStringNotContainsString('id="dueDate"', $html);
        $this->assertStringNotContainsString('for="dueDate"', $html);
    }

    public function test_login_and_print_styles_follow_the_approved_palette(): void
    {
        $login = $this->get('/accounting/login');
        $login->assertOk();
        $login->assertSee('#101222', false);
        $login->assertSee('#191b33', false);

        $workspace = $this->get('/accounting');
        $workspace->assertSee('@media print', false);
        $workspace->assertSee('.page.active{display:block!important}', false);
    }

    public function test_non_accounting_modules_are_not_nested_in_accounting_navigation(): void
    {
        $response = $this->get('/accounting');
        $html = $response->getContent();

        $this->assertStringContainsString('ماژول‌های منابع انسانی، قراردادها و طراحی', $html);
        $this->assertStringNotContainsString('data-page="hr"', $html);
        $this->assertStringNotContainsString('data-page="contracts"', $html);
    }
}

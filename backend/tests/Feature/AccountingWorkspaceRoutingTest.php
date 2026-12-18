<?php

namespace Tests\Feature;

use Tests\TestCase;

class AccountingWorkspaceRoutingTest extends TestCase
{
    public function test_accounting_route_uses_the_rebuilt_workspace(): void
    {
        $this->get('/accounting')
            ->assertOk()
            ->assertViewIs('accounting.workspace-v2');
    }

    public function test_legacy_accounting_route_keeps_the_previous_workspace_available(): void
    {
        $this->get('/accounting/legacy')
            ->assertOk()
            ->assertViewIs('accounting.app');
    }

    public function test_accounting_login_route_remains_available(): void
    {
        $this->get('/accounting/login')
            ->assertOk()
            ->assertViewIs('accounting.login');
    }
}

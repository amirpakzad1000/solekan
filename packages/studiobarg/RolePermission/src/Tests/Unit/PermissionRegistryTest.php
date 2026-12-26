<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Studiobarg\RolePermission\Infrastructure\Services\ConfigPermissionRegistry;

class PermissionRegistryTest extends TestCase
{
    public function test_registry_supports_ocp_module_permission_and_group_registration(): void
    {
        $registry = new ConfigPermissionRegistry(
            defaultGuard: 'web',
            defaultPermissions: ['super admin' => 'security'],
            configuredPermissions: ['custom.permission' => 'general'],
            groups: ['security' => ['title' => 'Security', 'icon' => 'dw-shield']]
        );

        $registry->registerGroup('billing', 'Billing', 'dw-money');
        $registry->registerMany([
            'billing.view'   => ['group' => 'billing', 'label' => 'View Invoices'],
            'billing.refund' => ['group' => 'billing', 'label' => 'Issue Refunds'],
        ], 'billing');

        $all = $registry->all('web');
        $this->assertContains('super admin', $all);
        $this->assertContains('custom.permission', $all);
        $this->assertContains('billing.view', $all);
        $this->assertContains('billing.refund', $all);

        $this->assertSame('billing', $registry->groupFor('billing.view'));
        $this->assertSame('View Invoices', $registry->labelFor('billing.view'));
        $this->assertArrayHasKey('billing', $registry->groups());
    }
}

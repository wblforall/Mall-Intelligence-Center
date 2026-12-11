<?php

use App\Libraries\MenuAccess;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Budget Departemen hanya lewat hak per orang (keputusan 11 Des 2026):
 * hak departemen — termasuk yang masih tersimpan di sesi lama — tidak membuka menu ini.
 */
final class MenuPerOrangTest extends CIUnitTestCase
{
    private array $deptPenuh = ['budget_dept' => ['can_view' => true, 'can_edit' => true, 'can_approve' => false],
                                'events'      => ['can_view' => true, 'can_edit' => true, 'can_approve' => false]];

    public function testHakDeptTidakMembukaBudget(): void
    {
        $this->assertFalse(MenuAccess::allowed(false, [], $this->deptPenuh, 'budget_dept', 'can_view'));
        $this->assertFalse(MenuAccess::allowed(false, [], $this->deptPenuh, 'budget_dept', 'can_edit'));
    }

    public function testMenuLainTetapLewatDept(): void
    {
        $this->assertTrue(MenuAccess::allowed(false, [], $this->deptPenuh, 'events', 'can_view'));
    }

    public function testHakPerOrangMembukaBudget(): void
    {
        $user = ['budget_dept' => ['can_view' => true, 'can_edit' => false, 'can_approve' => false]];
        $this->assertTrue(MenuAccess::allowed(false, $user, $this->deptPenuh, 'budget_dept', 'can_view'));
        $this->assertFalse(MenuAccess::allowed(false, $user, $this->deptPenuh, 'budget_dept', 'can_edit'));
        $this->assertTrue(MenuAccess::allowed(false, $user, null, 'budget_dept', 'can_view'));
    }

    public function testAdminTetapBoleh(): void
    {
        $this->assertTrue(MenuAccess::allowed(true, [], null, 'budget_dept', 'can_edit'));
    }
}

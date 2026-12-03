<?php

use App\Models\WorkInitiativeModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Edit Deputy: mengganti "Assign ke Departemen" memindahkan pemilik program.
 *
 * @internal
 */
final class WorkReportPindahDeptTest extends CIUnitTestCase
{
    public function testPindahDariDeptAKeDeptB(): void
    {
        $item = ['dept_id' => 21, 'assigned_to_dept_id' => 21];
        $this->assertSame(22, WorkInitiativeModel::deptSetelahAssign($item, 22, 0));
    }

    public function testAssignTidakBerubahDeptTidakDisentuh(): void
    {
        $this->assertNull(WorkInitiativeModel::deptSetelahAssign(['dept_id' => 21, 'assigned_to_dept_id' => '21'], 21, 0));
        // Program buatan Dept Head (tak di-assign) diedit Deputy tanpa memilih dept → tetap milik dept-nya.
        $this->assertNull(WorkInitiativeModel::deptSetelahAssign(['dept_id' => 21, 'assigned_to_dept_id' => null], 0, 0));
        $this->assertNull(WorkInitiativeModel::deptSetelahAssign(['dept_id' => 21, 'assigned_to_dept_id' => null], null, 0));
    }

    public function testProgramLevelDivisiDiAssignKeDept(): void
    {
        $this->assertSame(4, WorkInitiativeModel::deptSetelahAssign(['dept_id' => 0, 'assigned_to_dept_id' => null], 4, 0));
    }

    public function testAssignDicabutKembaliKeDeptDeputy(): void
    {
        $this->assertSame(0, WorkInitiativeModel::deptSetelahAssign(['dept_id' => 22, 'assigned_to_dept_id' => 22], 0, 0));
        $this->assertSame(9, WorkInitiativeModel::deptSetelahAssign(['dept_id' => 22, 'assigned_to_dept_id' => 22], null, 9));
    }
}

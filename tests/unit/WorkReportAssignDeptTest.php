<?php

use App\Controllers\WorkReportDeputyCtrl;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Progress Report: Deputy hanya boleh meng-assign program kerja ke departemen
 * di divisi program itu.
 *
 * @internal
 */
final class WorkReportAssignDeptTest extends CIUnitTestCase
{
    private const DEPT_DIVISI = [11, 12, 13];

    public function testTanpaAssignSelaluSah(): void
    {
        $this->assertTrue(WorkReportDeputyCtrl::assignDeptSah(null, self::DEPT_DIVISI));
        $this->assertTrue(WorkReportDeputyCtrl::assignDeptSah(0, self::DEPT_DIVISI));
    }

    public function testDeptDivisiSendiriSah(): void
    {
        $this->assertTrue(WorkReportDeputyCtrl::assignDeptSah(12, self::DEPT_DIVISI));
        $this->assertTrue(WorkReportDeputyCtrl::assignDeptSah(12, ['11', '12']));
    }

    public function testDeptDiLuarDivisiDitolak(): void
    {
        $this->assertFalse(WorkReportDeputyCtrl::assignDeptSah(99, self::DEPT_DIVISI));
        $this->assertFalse(WorkReportDeputyCtrl::assignDeptSah(99, []));
    }

    public function testNilaiLamaDiLuarDivisiTetapBolehDisimpanTanpaDiubah(): void
    {
        $this->assertTrue(WorkReportDeputyCtrl::assignDeptSah(99, self::DEPT_DIVISI, 99));
        $this->assertFalse(WorkReportDeputyCtrl::assignDeptSah(98, self::DEPT_DIVISI, 99));
    }
}

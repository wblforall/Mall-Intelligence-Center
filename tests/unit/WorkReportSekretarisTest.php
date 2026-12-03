<?php

use App\Models\WorkInitiativeModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Progress Report: Sekretaris GM / CFO (grade 3) bukan Deputy — tak boleh
 * Flag atau mengelola program divisi. Dikenali dari nama jabatan.
 *
 * @internal
 */
final class WorkReportSekretarisTest extends CIUnitTestCase
{
    public function testNamaJabatanSekretarisDikenali(): void
    {
        $this->assertTrue(WorkInitiativeModel::jabatanSekretaris('Sekretaris GM'));
        $this->assertTrue(WorkInitiativeModel::jabatanSekretaris('SEKRETARIS CFO'));
        $this->assertTrue(WorkInitiativeModel::jabatanSekretaris('Executive Secretary'));
        $this->assertFalse(WorkInitiativeModel::jabatanSekretaris('Deputy GM Relation & Services'));
        $this->assertFalse(WorkInitiativeModel::jabatanSekretaris(null));
    }

    public function testSekretarisGrade3BukanDeputy(): void
    {
        $sek = ['grade' => 3, 'jabatan_nama' => 'Sekretaris GM', 'dept_id' => null, 'divisi_id' => null];
        $this->assertFalse(WorkInitiativeModel::deputyGm($sek));
        $this->assertFalse(WorkInitiativeModel::deputy($sek));
        // Meski kelak diberi divisi tanpa dept, tetap bukan Deputy / manajer divisi.
        $this->assertFalse(WorkInitiativeModel::deputy(['divisi_id' => 2] + $sek));
    }

    public function testDeputyGmAsliTetapDeputy(): void
    {
        $dep = ['grade' => '3', 'jabatan_nama' => 'Deputy GM Business & People Development', 'dept_id' => null, 'divisi_id' => 3];
        $this->assertTrue(WorkInitiativeModel::deputyGm($dep));
        $this->assertTrue(WorkInitiativeModel::deputy($dep));
    }

    public function testManajerDivisiTanpaDeptTetapViewDeputyTanpaFlag(): void
    {
        $mgr = ['grade' => 4, 'jabatan_nama' => 'Senior Manager', 'dept_id' => null, 'divisi_id' => 2];
        $this->assertTrue(WorkInitiativeModel::deputy($mgr));
        $this->assertFalse(WorkInitiativeModel::deputyGm($mgr));
    }

    public function testDeptHeadBukanDeputy(): void
    {
        $this->assertFalse(WorkInitiativeModel::deputy(['grade' => 5, 'jabatan_nama' => 'Kepala Dept', 'dept_id' => 4, 'divisi_id' => 1]));
    }
}

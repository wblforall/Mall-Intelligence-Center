<?php

use App\Models\WorkInitiativeModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Progress Report (skala 9 level Struktur 2027: 3 GM, 4 Deputy, 5 Sr Manager):
 * Sekretaris (pendukung) bukan Deputy — tak boleh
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
        $dep = ['grade' => '4', 'jabatan_nama' => 'Deputy GM Technology & Innovation', 'dept_id' => null, 'divisi_id' => 10];
        $this->assertTrue(WorkInitiativeModel::deputyGm($dep));
        $this->assertTrue(WorkInitiativeModel::deputy($dep));
    }

    public function testManajerDivisiTanpaDeptTetapViewDeputyTanpaFlag(): void
    {
        $mgr = ['grade' => 5, 'jabatan_nama' => 'Senior Manager', 'dept_id' => null, 'divisi_id' => 2];
        $this->assertTrue(WorkInitiativeModel::deputy($mgr));
        $this->assertFalse(WorkInitiativeModel::deputyGm($mgr));
    }

    public function testPendukungDanGmBukanDeputy(): void
    {
        // Sekretaris kini G8 pendukung; Advisor G3 pendukung — keduanya di luar garis komando.
        $this->assertFalse(WorkInitiativeModel::deputy(['grade' => 8, 'pendukung' => 1, 'jabatan_nama' => 'Sekretaris GM', 'dept_id' => null, 'divisi_id' => 7]));
        $this->assertFalse(WorkInitiativeModel::deputyGm(['grade' => 4, 'pendukung' => 1, 'jabatan_nama' => 'Advisor', 'dept_id' => null, 'divisi_id' => 8]));
        // GM punya divisi tanpa dept, tapi BUKAN "manajer divisi" (view Deputy).
        $this->assertFalse(WorkInitiativeModel::deputy(['grade' => 3, 'jabatan_nama' => 'GM Operations', 'dept_id' => null, 'divisi_id' => 1]));
        $this->assertTrue(\App\Libraries\OrgTree::adalahDeputy(['grade' => 4, 'pendukung' => 0]));
        $this->assertFalse(\App\Libraries\OrgTree::adalahDeputy(['grade' => 3, 'pendukung' => 0]));
    }

    public function testDeptHeadBukanDeputy(): void
    {
        $this->assertFalse(WorkInitiativeModel::deputy(['grade' => 6, 'jabatan_nama' => 'Kepala Dept', 'dept_id' => 4, 'divisi_id' => 1]));
    }
}

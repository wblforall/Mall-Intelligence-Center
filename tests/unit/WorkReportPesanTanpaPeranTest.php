<?php

use App\Controllers\WorkReportCtrl;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Progress Report: pesan bagi akun tanpa peran (mis. Sekretaris GM/CFO).
 *
 * @internal
 */
final class WorkReportPesanTanpaPeranTest extends CIUnitTestCase
{
    public function testSekretarisDiberiPesanPeranBukanBelumTerhubung(): void
    {
        foreach (['Sekretaris GM', 'Sekretaris CFO', 'Executive Secretary'] as $jab) {
            $pesan = WorkReportCtrl::pesanTanpaPeran(['jabatan_nama' => $jab, 'dept_id' => null]);
            $this->assertStringContainsString('dikelola GM, Deputy, dan Kepala Departemen', $pesan);
            $this->assertStringNotContainsString('belum terhubung', $pesan);
        }
    }

    public function testAkunTanpaKaryawanTetapBelumTerhubung(): void
    {
        $this->assertStringContainsString('belum terhubung ke data karyawan', WorkReportCtrl::pesanTanpaPeran(null));
    }

    public function testKaryawanLainTanpaDeptBelumTerhubungKeDepartemen(): void
    {
        $this->assertStringContainsString('belum terhubung ke departemen',
            WorkReportCtrl::pesanTanpaPeran(['jabatan_nama' => 'Staff', 'dept_id' => null]));
    }
}

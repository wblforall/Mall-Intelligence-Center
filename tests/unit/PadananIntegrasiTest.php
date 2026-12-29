<?php

use App\Libraries\PadananIntegrasi;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\SkemaIntegrasi;

/** Padanan departemen lama ke struktur One WBL. Semua data karangan. @internal */
final class PadananIntegrasiTest extends CIUnitTestCase
{
    private $sqlite;
    private PadananIntegrasi $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sqlite = db_connect();
        SkemaIntegrasi::buat($this->sqlite);
        $this->sqlite->table('departments')->insertBatch([
            ['id' => 11, 'name' => 'Dept Lain', 'uji' => 0], ['id' => 12, 'name' => 'Dept Uji', 'uji' => 1],
        ]);
        SkemaIntegrasi::karyawan($this->sqlite, ['id' => 1, 'dept_id' => 10]);
        SkemaIntegrasi::karyawan($this->sqlite, ['id' => 2, 'dept_id' => null]);
        foreach ([[1, 'LAMA  Satu', 1, 1], [2, 'Lama Satu', 1, 1], [3, 'Lama Satu', 1, 1], [4, 'Lama Satu', 0, 1], [5, null, 1, 1], [6, 'Sudah Hilang', 1, 0]] as [$id, $d, $aktif, $ada]) {
            $this->sqlite->table('integrasi_akun')->insert(['sistem' => 'opsjobs', 'akun_id' => $id, 'nama' => "Akun $id", 'departemen' => $d, 'aktif' => $aktif, 'ada' => $ada]);
        }
        $this->sqlite->table('integrasi_tautan')->insertBatch([
            ['sistem' => 'opsjobs', 'akun_id' => 1, 'keputusan' => 'karyawan', 'karyawan_id' => 1],
            ['sistem' => 'opsjobs', 'akun_id' => 2, 'keputusan' => 'karyawan', 'karyawan_id' => 2],
        ]);
        $this->p = new PadananIntegrasi($this->sqlite);
    }

    private function baris(string $nama): array
    {
        foreach ($this->p->muat() as $b) if (PadananIntegrasi::kunci($b['nama']) === PadananIntegrasi::kunci($nama)) return $b;
        $this->fail("$nama tidak ada");
    }

    public function testNamaDigabungDanAkunDihitungMenurutPemiliknya(): void
    {
        $this->assertCount(2, $this->p->muat(), 'beda huruf dan spasi tetap satu nama; akun yang sudah tidak ada dilewati');
        $b = $this->baris('Lama Satu');
        $this->assertSame([3, 1, [10 => 1], 1, 1, null], [$b['aktif'], $b['nonaktif'], $b['pemilik'], $b['tanpa_dept'], $b['belum'], $b['cara']]);
        $this->assertSame(1, $this->baris('')['aktif']);
    }

    public function testPutuskanUbahDanBatalkan(): void
    {
        $this->assertNull($this->p->putuskan('opsjobs', 'lama satu', 'departemen', 11, ' catatan ', 7));
        $b = $this->baris('Lama Satu');
        $this->assertSame(['departemen', 11, 'catatan'], [$b['cara'], $b['dept_id'], $b['catatan']]);

        $this->assertNull($this->p->putuskan('opsjobs', 'LAMA SATU', 'orang', 11, '', 7));
        $b = $this->baris('Lama Satu');
        $this->assertSame(['orang', null, null], [$b['cara'], $b['dept_id'], $b['catatan']]);
        $this->assertSame(1, $this->sqlite->table('integrasi_padanan')->countAllResults(), 'satu nama satu baris');

        $this->assertNull($this->p->putuskan('opsjobs', 'Lama Satu', null, null, '', 7));
        $this->assertNull($this->baris('Lama Satu')['cara']);
        $this->assertSame(3, $this->sqlite->table('activity_logs')->where('module', 'integrasi_padanan')->countAllResults());
    }

    public function testMenolakPilihanYangTidakSah(): void
    {
        $this->assertNotNull($this->p->putuskan('lain', 'Lama Satu', 'orang', null, '', 7));
        $this->assertNotNull($this->p->putuskan('opsjobs', 'Lama Satu', 'asal', null, '', 7));
        $this->assertNotNull($this->p->putuskan('opsjobs', 'Tidak Ada', 'orang', null, '', 7));
        foreach ([null, 12, 99] as $d) $this->assertNotNull($this->p->putuskan('opsjobs', 'Lama Satu', 'departemen', $d, '', 7));
        $this->assertSame(0, $this->sqlite->table('integrasi_padanan')->countAllResults());
    }

    public function testDepartemenTujuanYangDihapusKembaliBelumDiputuskan(): void
    {
        $this->p->putuskan('opsjobs', 'Lama Satu', 'departemen', 11, '', 7);
        $this->sqlite->table('departments')->delete(['id' => 11]);
        $b = $this->baris('Lama Satu');
        $this->assertNull($b['cara']);
        $this->assertTrue($b['hilang']);
    }

    public function testNamaTanpaAkunTetapTampil(): void
    {
        $this->assertNull($this->p->simpan('flowstore', 'Tanpa Akun', 'tetap', null, '', 0));
        $this->assertSame([0, 'tetap'], [$this->baris('Tanpa Akun')['aktif'], $this->baris('Tanpa Akun')['cara']]);
    }
}

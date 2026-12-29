<?php

use App\Libraries\AntreanSinkron;
use App\Libraries\AppSync;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\SkemaIntegrasi;

/**
 * Antrean kiriman: diulang terus dengan jeda, berhenti bila permanen, dan
 * admin diberi tahu sekali per kiriman.
 *
 * @internal
 */
final class AntreanSinkronTest extends CIUnitTestCase
{
    private $sqlite;
    private int $mulai;
    private array $dikirim = [];
    private array $kabar = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->mulai  = strtotime('2026-12-29 08:00:00');
        $this->sqlite = SkemaIntegrasi::koneksi();
        SkemaIntegrasi::buat($this->sqlite);
        $this->sqlite->table('apps')->insert(['id' => 1, 'kode' => 'contoh', 'nama' => 'Aplikasi Contoh']);
        SkemaIntegrasi::karyawan($this->sqlite, ['id' => 5]);
    }

    private function antre(string $aksi = 'nonaktifkan', int $menit = 0): int
    {
        $this->sqlite->table('app_sync_queue')->insert(['app_id' => 1, 'employee_id' => 5, 'id_lokal' => '77', 'aksi' => $aksi,
            'created_at' => date('Y-m-d H:i:s', $this->mulai + $menit * 60)]);

        return $this->sqlite->insertID();
    }

    /** Satu putaran cron pada menit ke-$menit. */
    private function putaran(int $menit, array $hasil): void
    {
        $a = new AntreanSinkron($this->sqlite, function ($b) use ($hasil, $menit) {
            $this->dikirim[] = $menit . ':' . $b['aksi'];

            return $hasil;
        }, function ($b, $judul, $isi) { $this->kabar[] = [$judul, $isi]; }, $this->mulai + $menit * 60);
        foreach ($a->ambil() as $b) $a->proses($b);
        $a->beritahuMasalah();
    }

    private function baris(int $id): array
    {
        return $this->sqlite->table('app_sync_queue')->where('id', $id)->get()->getRowArray();
    }

    public function testJedaMakinPanjang(): void
    {
        $this->assertSame([5, 10, 20, 40, 60, 60, 60], array_map([AntreanSinkron::class, 'jeda'], [1, 2, 3, 4, 5, 6, 300]));
    }

    public function testDiulangTerusLaluTerkirim(): void
    {
        $id = $this->antre();
        for ($m = 0; $m <= 260; $m += 5) $this->putaran($m, ['failed', 'HTTP 500: mati', false]);
        $this->assertSame(['0', '5', '15', '35', '75', '135', '195', '255'], array_map(static fn ($d) => strtok($d, ':'), $this->dikirim));
        $this->assertSame('pending', $this->baris($id)['status']);
        $this->assertEquals(8, $this->baris($id)['attempts']);

        $this->putaran(315, ['sent', null, false]);
        $b = $this->baris($id);
        $this->assertSame('sent', $b['status']);
        $this->assertNull($b['last_error']);
        $this->assertNotNull($b['sent_at']);
    }

    public function testMacetDiberitahukanSekaliSetelahSatuJam(): void
    {
        $this->antre();
        for ($m = 0; $m < 60; $m += 5) $this->putaran($m, ['failed', 'HTTP 0: curl', false]);
        $this->assertSame([], $this->kabar);
        for ($m = 60; $m <= 300; $m += 5) $this->putaran($m, ['failed', 'HTTP 0: curl', false]);
        $this->assertCount(1, $this->kabar);
        $this->assertSame('Kiriman ke Aplikasi Contoh macet lebih dari 1 jam', $this->kabar[0][0]);
        $this->assertStringContainsString('Contoh 5: tutup akun', $this->kabar[0][1]);
    }

    public function testGagalPermanenBerhentiDanDiberitahukanSekali(): void
    {
        $id = $this->antre();
        foreach ([0, 5, 90] as $m) $this->putaran($m, ['failed', 'HTTP 404: tidak ada', true]);
        $this->assertCount(1, $this->dikirim);
        $this->assertCount(1, $this->kabar);
        $this->assertStringContainsString('menjawab error 404.', $this->kabar[0][1]);
        $this->assertSame('failed', $this->baris($id)['status']);

        $a = new AntreanSinkron($this->sqlite, static fn () => ['sent', null, false], static fn () => null, $this->mulai + 6000);
        $this->assertTrue($a->ulang($id));
        $this->assertFalse($a->ulang($id));
        $this->assertCount(1, $a->ambil());
    }

    public function testBelumDikonfigurasiTidakMenghitungPercobaan(): void
    {
        $id = $this->antre();
        for ($m = 0; $m <= 70; $m += 5) $this->putaran($m, ['skipped', 'belum dikonfigurasi', false]);
        $this->assertSame('skipped', $this->baris($id)['status']);
        $this->assertEquals(0, $this->baris($id)['attempts']);
        $this->assertCount(1, $this->kabar);
        $this->putaran(75, ['sent', null, false]);
        $this->assertSame('sent', $this->baris($id)['status']);
    }

    public function testPerintahLamaDibatalkanBilaAdaYangLebihBaru(): void
    {
        $lama = $this->antre('nonaktifkan');
        $this->putaran(0, ['failed', 'HTTP 500', false]);
        $baru = $this->antre('aktifkan', 2);
        $this->putaran(5, ['sent', null, false]);
        $this->putaran(90, ['sent', null, false]);
        $this->assertSame(['0:nonaktifkan', '5:aktifkan'], $this->dikirim);
        $this->assertSame('batal', $this->baris($lama)['status']);
        $this->assertSame('sent', $this->baris($baru)['status']);
        $this->assertSame([], $this->kabar);
    }

    public function testNotifikasiGagalDicobaLagi(): void
    {
        $id = $this->antre();
        $a  = new AntreanSinkron($this->sqlite, static fn () => ['failed', 'HTTP 400', true],
            static function () { throw new RuntimeException('tidak ada admin'); }, $this->mulai);
        foreach ($a->ambil() as $b) $a->proses($b);
        $this->assertSame(0, $a->beritahuMasalah());
        $this->assertNull($this->baris($id)['diberitahu_pada']);
    }

    public function testKesalahanPermanen(): void
    {
        foreach ([400, 404, 422] as $k) $this->assertTrue(AppSync::permanen($k), (string) $k);
        foreach ([0, 301, 401, 403, 408, 429, 500, 502, 503] as $k) $this->assertFalse(AppSync::permanen($k), (string) $k);
    }
}

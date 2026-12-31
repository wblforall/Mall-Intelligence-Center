<?php

use App\Libraries\SakelarIntegrasi;
use App\Libraries\SelisihIntegrasi;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\SkemaIntegrasi;

/** Selisih per akun dan sakelar per sistem. Semua data karangan. @internal */
final class SelisihSakelarIntegrasiTest extends CIUnitTestCase
{
    private const GEDUNG = ['EWALK' => 'E-Walk', 'PENTACITY' => 'Pentacity'];

    private $sqlite;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sqlite = db_connect();
        SkemaIntegrasi::buat($this->sqlite);
        SkemaIntegrasi::karyawan($this->sqlite, ['id' => 1, 'nama' => 'Atasan', 'jabatan' => 'Manager']);
        SkemaIntegrasi::karyawan($this->sqlite, ['id' => 2, 'nama' => 'Atasan Resign', 'status' => 'resign', 'atasan_id' => 1]);
        SkemaIntegrasi::karyawan($this->sqlite, ['id' => 3, 'nama' => 'Budi Contoh', 'dept_id' => 10, 'atasan_id' => 2, 'email_akun' => 'budi@contoh.test', 'gedung_tugas' => '["EWALK"]']);
        $this->akun('opsjobs', 7, 3, ['nama' => 'BUDI  contoh', 'email' => 'Budi@contoh.test', 'departemen' => 'dept contoh', 'gedung' => '["EWALK"]']);
    }

    private function akun(string $s, int $id, ?int $orang, array $isi = []): void
    {
        $this->sqlite->table('integrasi_akun')->insert($isi + ['sistem' => $s, 'akun_id' => $id, 'nama' => 'Akun ' . $id]);
        if ($orang) $this->sqlite->table('integrasi_tautan')->insert(['sistem' => $s, 'akun_id' => $id, 'keputusan' => 'karyawan', 'karyawan_id' => $orang, 'status' => 'diterapkan']);
    }

    private function satu(int $id = 7): array
    {
        foreach ((new SelisihIntegrasi($this->sqlite))->muat(self::GEDUNG) as $r) if ($r['akun_id'] === $id) return $r;
        $this->fail("akun $id tidak ada");
    }

    private function ubahAkun(array $isi): void
    {
        $this->sqlite->table('integrasi_akun')->where('akun_id', 7)->update($isi);
    }

    public function testBedaHurufDanSpasiBukanSelisihDanAtasanResignDilewati(): void
    {
        $r = $this->satu();
        $this->assertSame(['sama', []], [$r['keadaan'], $r['selisih']]);
        $this->assertSame('Atasan', $r['atasan']['nama']);
    }

    public function testSelisihDanDampakGedung(): void
    {
        $this->ubahAkun(['departemen' => 'Lama', 'gedung' => '["PENTACITY"]', 'email' => 'lama@contoh.test']);
        $r = $this->satu();
        $this->assertSame('belum', $r['keadaan']);
        $this->assertSame(['email', 'departemen', 'gedung'], array_column($r['selisih'], 'isi'));
        $this->assertSame('Bertambah: E-Walk. Hilang: Pentacity.', $r['selisih'][2]['dampak']);

        $this->ubahAkun(['gedung' => '["*"]']);
        $this->assertSame('Hanya bisa melihat data E-Walk.', $this->satu()['selisih'][2]['dampak']);
    }

    public function testDataKosongTidakBisaDitandai(): void
    {
        $this->sqlite->table('employees')->where('id', 3)->update(['gedung_tugas' => null, 'email_akun' => null]);
        $r = $this->satu();
        $this->assertSame('kurang', $r['keadaan']);
        $this->assertSame([0, 1], (new SelisihIntegrasi($this->sqlite))->tandai(['opsjobs:7' => $r['sidik']], self::GEDUNG, 1));
    }

    public function testDireksiTanpaDepartemenBukanDataKurang(): void
    {
        $this->sqlite->table('employees')->where('id', 3)->update(['dept_id' => null]);
        $r = $this->satu();
        $this->assertSame(['belum', 'Tanpa departemen'], [$r['keadaan'], $r['selisih'][0]['baru']]);
        $this->ubahAkun(['departemen' => null]);
        $this->assertSame('sama', $this->satu()['keadaan']);
    }

    public function testTandaGugurBilaIsinyaBerubahAtauSidiknyaLama(): void
    {
        $s = new SelisihIntegrasi($this->sqlite);
        $this->ubahAkun(['departemen' => 'Lama']);
        $sidik = $this->satu()['sidik'];
        $this->assertSame([1, 0], $s->tandai(['opsjobs:7' => $sidik], self::GEDUNG, 1));
        $this->assertSame('sudah', $this->satu()['keadaan']);

        $this->sqlite->table('employees')->where('id', 3)->update(['atasan_id' => null]);
        $this->assertSame('belum', $this->satu()['keadaan'], 'atasannya ikut diperiksa');
        $this->assertSame([0, 1], $s->tandai(['opsjobs:7' => $sidik], self::GEDUNG, 1), 'sidik dari layar lama ditolak');

        $this->sqlite->table('employees')->where('id', 3)->update(['atasan_id' => 2]);
        $this->assertTrue($s->batalkan('opsjobs', 7));
        $this->assertSame('belum', $this->satu()['keadaan']);
    }

    public function testHanyaAkunAktifMilikKaryawan(): void
    {
        $this->akun('opsjobs', 8, null);
        $this->akun('flowstore', 9, 2, ['aktif' => 1]);
        $this->akun('esign', 10, 1, ['aktif' => 0]);
        $semua = (new SelisihIntegrasi($this->sqlite))->muat(self::GEDUNG);
        $this->assertEqualsCanonicalizing([7, 9], array_column($semua, 'akun_id'));
        $this->assertSame(['status'], array_column($this->satu(9)['selisih'], 'isi'), 'resign: hanya perlu ditutup');
    }

    private function pantau(array $isi = []): void
    {
        $this->sqlite->table('integrasi_pantau')->where('sistem', 'opsjobs')->delete();
        $this->sqlite->table('integrasi_pantau')->insert($isi + ['sistem' => 'opsjobs', 'keadaan' => 'berjalan', 'sukses_terakhir' => date('Y-m-d H:i:s'), 'siap_nyala' => 1]);
    }

    public function testNyalaTerkunciSampaiSemuaSyaratLulus(): void
    {
        $s = new SakelarIntegrasi($this->sqlite);
        $this->sqlite->table('integrasi_padanan')->insert(['sistem' => 'opsjobs', 'nama_lama' => 'Dept Contoh', 'cara' => 'orang']);
        $gagal = function (string $kenapa) use ($s) {
            $this->assertNotNull($s->ubah('opsjobs', 'nyala', '', self::GEDUNG, 1), $kenapa);
            $this->assertSame('uji', SakelarIntegrasi::status($this->sqlite, 'opsjobs'));
        };
        $gagal('belum pernah dipantau');
        $this->pantau(['siap_nyala' => 0]);
        $gagal('sistemnya belum siap');
        $this->pantau(['sukses_terakhir' => date('Y-m-d H:i:s', time() - 7200)]);
        $gagal('data basi');
        $this->pantau();
        $this->akun('opsjobs', 8, null, ['departemen' => 'Dept Contoh']);
        $gagal('ada akun belum diputuskan');
        $this->sqlite->table('integrasi_akun')->where('akun_id', 8)->update(['aktif' => 0]);
        $this->sqlite->table('employees')->where('id', 3)->update(['gedung_tugas' => null]);
        $gagal('gedung kosong');
        $this->sqlite->table('employees')->where('id', 3)->update(['gedung_tugas' => '["PENTACITY"]']);
        $gagal('selisih belum diperiksa');
        (new SelisihIntegrasi($this->sqlite))->tandai(['opsjobs:7' => $this->satu()['sidik']], self::GEDUNG, 1);

        $this->assertNull($s->ubah('opsjobs', 'nyala', '', self::GEDUNG, 1));
        $this->assertSame('nyala', SakelarIntegrasi::status($this->sqlite, 'opsjobs'));
        $this->assertNotNull($s->ubah('opsjobs', 'mati', 'x', self::GEDUNG, 1), 'harus lewat Uji');
        $this->assertNotNull($s->ubah('opsjobs', 'uji', '  ', self::GEDUNG, 1), 'mengembalikan wajib beralasan');
        $this->assertNull($s->ubah('opsjobs', 'uji', 'ada masalah', self::GEDUNG, 1));
        $this->assertNotNull($s->ubah('flowstore', 'nyala', '', self::GEDUNG, 1), 'tanpa akun tidak dianggap lulus');
    }

    public function testJadwalTidakMenyalakanApaPun(): void
    {
        $s = new SakelarIntegrasi($this->sqlite, strtotime('2027-01-01 10:00:00'));
        foreach (['2027-01-01T09:00', '2027-02-31T10:00', 'besok'] as $w) $this->assertNotNull($s->jadwalkan($w, 1), $w);
        $this->assertNull($s->jadwalkan('2027-01-09T22:00', 1));
        $this->assertSame(3, $this->sqlite->table('integrasi_sakelar')->where('jadwal', '2027-01-09 22:00:00')->where('status', 'uji')->countAllResults());
        $this->assertNull($s->jadwalkan('', 1));
        $this->assertSame(0, $this->sqlite->table('integrasi_sakelar')->where('jadwal IS NOT NULL')->countAllResults());
    }
}

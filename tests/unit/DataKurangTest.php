<?php

use App\Libraries\DataKurang;
use App\Libraries\GedungTugas;
use App\Models\EmployeeModel;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\SkemaIntegrasi;

/**
 * Email akun, gedung tugas, dan laporan Data Kurang.
 *
 * @internal
 */
final class DataKurangTest extends CIUnitTestCase
{
    private const KODE = ['EWALK', 'PENTACITY', 'RUBY'];

    public function testNormalisasiGedungTugas(): void
    {
        $this->assertNull(GedungTugas::tulis([], self::KODE));
        $this->assertNull(GedungTugas::tulis(null, self::KODE));
        $this->assertSame('["EWALK","PENTACITY"]', GedungTugas::tulis(['pentacity', 'EWALK', 'EWALK', 'ASING'], self::KODE));
        $this->assertSame('["*"]', GedungTugas::tulis(['EWALK', '*'], self::KODE));
        // Semua kotak dicentang satu per satu BUKAN "semua gedung".
        $this->assertSame('["EWALK","PENTACITY","RUBY"]', GedungTugas::tulis(self::KODE, self::KODE));
        $this->assertSame(['ASING'], GedungTugas::takDikenal(['EWALK', '*', 'ASING'], self::KODE));

        foreach ([null, '', '[]', 'rusak', '"EWALK"', '[1]'] as $kosong) $this->assertNull(GedungTugas::baca($kosong));
        $this->assertSame('Belum ditentukan', GedungTugas::label(null, []));
        $this->assertSame('Semua gedung', GedungTugas::label('["*"]', []));
        $this->assertSame('E-Walk, RUBY', GedungTugas::label('["EWALK","RUBY"]', ['EWALK' => 'E-Walk']));
    }

    public function testEmailAkunUnikDanKosongJadiNull(): void
    {
        $db = SkemaIntegrasi::koneksi();
        SkemaIntegrasi::buat($db);
        $m = new EmployeeModel($db);
        $a = $m->insert(['nama' => 'Contoh A', 'email_akun' => ' Satu@Contoh.test ']);
        $b = $m->insert(['nama' => 'Contoh B', 'email_akun' => '']);
        $c = $m->insert(['nama' => 'Contoh C', 'email_akun' => '  ', 'gedung_tugas' => '']);
        $this->assertSame('satu@contoh.test', $m->find($a)['email_akun']);
        $this->assertNull($m->find($b)['email_akun']);
        $this->assertNull($m->find($c)['email_akun']);
        $this->assertNull($m->find($c)['gedung_tugas']);

        $this->assertNull($m->periksaEmailAkun('', $b));
        $this->assertNull($m->periksaEmailAkun('SATU@contoh.test', $a));
        $this->assertStringContainsString('Contoh A', $m->periksaEmailAkun('SATU@contoh.test', $b));
        $this->assertStringContainsString('Format', $m->periksaEmailAkun('bukan-email', $b));

        $m->update($a, ['email_akun' => '']);
        $this->assertNull($m->periksaEmailAkun('satu@contoh.test', $b));
    }

    public function testNikWajar(): void
    {
        foreach ([null, '', ' ', '1', '000000', '00000000', '123'] as $n) $this->assertFalse(DataKurang::nikWajar($n));
        foreach (['20260001', '001234'] as $n) $this->assertTrue(DataKurang::nikWajar($n));
    }

    public function testJenisKekurangan(): void
    {
        $db = SkemaIntegrasi::koneksi();
        SkemaIntegrasi::buat($db);
        $db->table('users')->insert(['id' => 1, 'email' => 'login@contoh.test']);
        $isi = fn (array $r) => SkemaIntegrasi::karyawan($db, $r);
        $isi(['id' => 1, 'nik' => '20260001', 'email_akun' => 'satu@contoh.test', 'gedung_tugas' => '["*"]', 'jabatan_id' => 100, 'dept_id' => 10]);
        $isi(['id' => 2, 'nik' => '0020260002', 'email' => 'pribadi@contoh.test', 'email_kerja' => 'kerja@contoh.test',
            'jabatan_id' => 101, 'dept_id' => 10, 'atasan_id' => 1]);
        $isi(['id' => 3, 'nik' => '20260002', 'email' => 'Pribadi@contoh.test', 'status' => 'resign']);
        $isi(['id' => 4, 'nik' => '00000000', 'user_id' => 1, 'gedung_tugas' => '["EWALK"]']);
        $isi(['id' => 5, 'uji' => 1]);
        // Jabatan setingkat divisi/direksi memang tanpa departemen: bukan kekurangan.
        $isi(['id' => 6, 'nik' => '20260006', 'email_akun' => 'enam@contoh.test', 'gedung_tugas' => '["*"]', 'jabatan_id' => 100]);

        $baris = DataKurang::periksa(DataKurang::ambil($db));
        $this->assertSame([4, 2], array_map(static fn ($r) => (int) $r['id'], $baris));   // punya akun lebih dulu; lengkap, resign, uji tidak ikut
        $this->assertSame(['email_akun', 'nik', 'atasan', 'departemen', 'jabatan'], array_keys($baris[0]['kurang']));
        $this->assertSame(['email_akun', 'email_beda', 'email_ganda', 'nik_ganda', 'gedung'], array_keys($baris[1]['kurang']));
        $this->assertSame('Sama dengan Contoh 3 (resign)', $baris[1]['kurang']['nik_ganda']);

        $r = DataKurang::ringkas($baris);
        $this->assertSame(['jumlah' => 2, 'berakun' => 1], $r['email_akun']);
        $this->assertSame(['jumlah' => 1, 'berakun' => 0], $r['gedung']);

        $lembar = DataKurang::lembar($baris, $r, [], static fn ($x) => (string) $x['departemen']);
        $this->assertCount(3, $lembar[1]['rows']);
        $this->assertCount(count($lembar[1]['rows'][0]), $lembar[1]['rows'][1]);
    }
}

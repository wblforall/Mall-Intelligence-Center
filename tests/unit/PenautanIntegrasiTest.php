<?php

use App\Libraries\AkunKlien;
use App\Libraries\PenautanIntegrasi;
use App\Libraries\UsulanTautan;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\SkemaIntegrasi;

/**
 * Penautan akun. Kiriman dan tarikan diuji lewat HTTP sungguhan ke tiruan
 * sistem penerima (tests/_support/TiruanSistem.php). Semua data karangan.
 *
 * @internal
 */
final class PenautanIntegrasiTest extends CIUnitTestCase
{
    private const KUNCI = '0123456789abcdef0123456789abcdef';

    private static $proses;
    private static string $alamat;
    private static string $berkas;

    private $sqlite;
    private int $mulai;
    private array $kabar = [];

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        $s = stream_socket_server('tcp://127.0.0.1:0');
        self::$alamat = stream_socket_get_name($s, false);
        fclose($s);
        self::$berkas = tempnam(sys_get_temp_dir(), 'tiruan');
        self::$proses = proc_open([PHP_BINARY, '-S', self::$alamat, dirname(__DIR__) . '/_support/TiruanSistem.php'],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipa, null, ['TIRUAN_FILE' => self::$berkas] + getenv());
        [$host, $port] = explode(':', self::$alamat);
        for ($i = 0; $i < 50 && ! @fsockopen($host, (int) $port); $i++) usleep(100000);
    }

    public static function tearDownAfterClass(): void
    {
        proc_terminate(self::$proses);
        proc_close(self::$proses);
        unlink(self::$berkas);
        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->mulai  = time();
        $this->sqlite = db_connect();
        SkemaIntegrasi::buat($this->sqlite);
        foreach ([1, 2, 3] as $i) SkemaIntegrasi::karyawan($this->sqlite, ['id' => $i, 'dept_id' => 10]);
        $this->sana(['sistem' => 'opsjobs', 'kunci' => self::KUNCI, 'karyawan' => [1, 2, 3], 'nonce' => [], 'log' => [], 'mode' => null,
            'akun' => [self::akun(7), self::akun(8), self::akun(9)]]);
        $this->pasang(self::$alamat);
        $this->atur('flowstore');
        $this->atur('esign');
    }

    protected function tearDown(): void
    {
        foreach (array_keys(PenautanIntegrasi::SISTEM) as $s) unset($_ENV['integrasi.akun.url.' . $s], $_ENV['integrasi.akun.kunci.' . $s]);
        parent::tearDown();
    }

    private function atur(string $sistem, string $url = '', string $kunci = ''): void
    {
        $_ENV['integrasi.akun.url.' . $sistem]   = $url;
        $_ENV['integrasi.akun.kunci.' . $sistem] = $kunci;
    }

    private function pasang(string $alamat, string $kunci = self::KUNCI): void
    {
        $this->atur('opsjobs', 'http://' . $alamat . '/', $kunci);
    }

    private static function akun(int $id, array $isi = []): array
    {
        return $isi + ['id' => $id, 'nama' => 'Akun Tiruan ' . $id, 'nama_pengguna' => 'tiruan' . $id, 'email' => "tiruan{$id}@contoh.test",
            'peran' => 'Staff', 'departemen' => 'Dept Contoh', 'gedung' => ['EWALK'], 'aktif' => true, 'login_terakhir' => null,
            'karyawan_id' => null, 'keputusan' => null, 'tautan_versi' => 0];
    }

    /** Baca keadaan di sistem tiruan; $ubah ditimpakan lebih dulu. */
    private function sana(array $ubah = []): array
    {
        $d = array_replace(json_decode(file_get_contents(self::$berkas), true) ?? [], $ubah);
        if ($ubah) file_put_contents(self::$berkas, json_encode($d));

        return $d;
    }

    private function akunSana(int $id): array
    {
        return array_column($this->sana()['akun'], null, 'id')[$id];
    }

    private function putaran(int $menit = 0, bool $paksa = false): array
    {
        $p = new PenautanIntegrasi($this->sqlite, $this->mulai + $menit * 60);

        return $p->jalankan($paksa, function ($judul, $isi) { $this->kabar[] = $judul . ' | ' . $isi; })['opsjobs'];
    }

    private function putuskan(int $akun, ?string $k, ?int $orang = null, ?string $catatan = null): ?string
    {
        return (new PenautanIntegrasi($this->sqlite))->putuskan('opsjobs', $akun, $k, $orang, $catatan, 5);
    }

    private function tautan(int $akun): array
    {
        return $this->sqlite->table('integrasi_tautan')->where('akun_id', $akun)->get()->getRowArray();
    }

    private function keadaan(): array
    {
        return $this->sqlite->table('integrasi_sistem')->where('sistem', 'opsjobs')->get()->getRowArray();
    }

    /** Kiriman POST yang sampai di sana, sebagai daftar "akun>karyawan". */
    private function dikirim(): array
    {
        $out = [];
        foreach ($this->sana()['log'] as $l) {
            if (! str_starts_with($l, 'POST ')) continue;
            $out[] = array_map(static fn ($t) => $t['akun_id'] . '>' . ($t['karyawan_id'] ?? $t['keputusan'] ?? 'lepas'), json_decode(substr($l, 5), true)['tautan']);
        }

        return $out;
    }

    public function testVektorTandaTangan(): void
    {
        $this->assertSame('6ac0e9a78954d8564a03c8ed5eb3bbd36712e7ead15f4e8476e38d210c4f4ad7', AkunKlien::tandaTangan(
            self::KUNCI, 'POST', 'api/integrasi/tautan', 'esign', '1798500000', 'abcdefghijklmnop1234', '{"versi":1,"tautan":[]}'));
    }

    public function testTarikPutuskanKirim(): void
    {
        $this->assertSame(['error' => null, 'ditarik' => 3, 'terkirim' => 0, 'ditolak' => 0], $this->putaran());
        $this->assertNull($this->putuskan(7, 'karyawan', 1));
        $this->assertStringContainsString('catatan', $this->putuskan(8, 'bukan_karyawan'));
        $this->assertNull($this->putuskan(8, 'bukan_karyawan', null, 'Akun bersama'));
        $this->assertNull($this->putuskan(9, 'minta_tutup'));
        $this->assertStringContainsString('Lepas dulu', $this->putuskan(9, 'karyawan', 1));
        $this->assertStringContainsString('Pilih karyawan', $this->putuskan(9, 'karyawan', 99));

        // Belum waktunya menarik lagi, tetapi keputusan langsung dikirim.
        $this->assertSame(['error' => null, 'ditarik' => null, 'terkirim' => 3, 'ditolak' => 0], $this->putaran(5));
        $this->assertSame('diterapkan', $this->tautan(7)['status']);
        $this->assertSame([1, 'karyawan', 2], [$this->akunSana(7)['karyawan_id'], $this->akunSana(7)['keputusan'], $this->akunSana(7)['tautan_versi']]);
        $this->assertSame('bukan_karyawan', $this->akunSana(8)['keputusan']);
        $this->assertSame('minta_tutup', $this->akunSana(9)['keputusan']);
        $this->assertSame(0, $this->putaran(10)['terkirim']);

        $this->assertNull($this->putuskan(7, null));
        $this->putaran(15);
        $this->assertNull($this->akunSana(7)['keputusan']);
        $this->assertSame(4, $this->sqlite->table('activity_logs')->where('module', 'integrasi_tautan')->countAllResults());
    }

    public function testPindahDanTukarPemilik(): void
    {
        $this->putaran();
        $this->putuskan(7, 'karyawan', 1);
        $this->putuskan(8, 'karyawan', 2);
        $this->putaran(5);

        // Pindah: 7 harus dilepas di sana sebelum 9 ditautkan.
        $this->putuskan(7, null);
        $this->putuskan(9, 'karyawan', 1);
        $this->sana(['log' => []]);
        $this->assertSame(0, $this->putaran(10)['ditolak']);
        $this->assertSame([['7>lepas'], ['9>1']], $this->dikirim());

        // Tukar: 8 dan 9 bertukar pemilik sebelum sempat dikirim.
        $this->putuskan(8, null);
        $this->putuskan(9, 'karyawan', 2);
        $this->putuskan(8, 'karyawan', 1);
        $this->assertSame(['error' => null, 'ditarik' => null, 'terkirim' => 2, 'ditolak' => 0], $this->putaran(15));
        $this->assertSame([1, 2], [$this->akunSana(8)['karyawan_id'], $this->akunSana(9)['karyawan_id']]);
    }

    public function testPenolakanDiulangHanyaBilaKaryawanBelumAda(): void
    {
        $this->putaran();
        $this->sana(['karyawan' => [2], 'akun' => [self::akun(7), self::akun(8), self::akun(9, ['karyawan_id' => 2, 'keputusan' => 'karyawan', 'tautan_versi' => 1])]]);
        $this->putuskan(7, 'karyawan', 1);
        $this->putuskan(8, 'karyawan', 2);
        $this->assertSame(2, $this->putaran()['ditolak']);
        $this->assertSame(['ditolak', 'karyawan_belum_ada', 'Karyawan belum ada di salinan'],
            [$this->tautan(7)['status'], $this->tautan(7)['kode'], $this->tautan(7)['alasan']]);
        $this->assertSame('karyawan_sudah_punya_akun', $this->tautan(8)['kode']);

        $this->sana(['karyawan' => [1, 2], 'log' => []]);
        $this->putaran(5);
        $this->assertSame([], $this->dikirim());
        $this->assertSame(1, $this->putaran(15)['terkirim']);
        $this->assertSame([['7>1']], $this->dikirim());
        $this->assertNull($this->tautan(7)['alasan']);

        // Kode asing = ditolak, tidak diulang.
        $this->sqlite->table('integrasi_tautan')->where('akun_id', 8)->update(['kode' => 'kode_baru']);
        $this->sana(['log' => []]);
        $this->putaran(300, true);
        $this->assertSame([], $this->dikirim());
    }

    public function testErrorSementaraDiulangDenganJeda(): void
    {
        $this->putaran();
        $this->putuskan(7, 'karyawan', 1);
        foreach ([[1, 429], [6, 500]] as [$menit, $mode]) {
            $this->sana(['mode' => $mode]);
            $this->assertSame('Menjawab error ' . $mode, $this->putaran($menit)['error']);
            $this->assertSame('menunggu', $this->tautan(7)['status']);
        }
        $this->sana(['mode' => null, 'log' => []]);
        $this->putaran(11);                                           // jeda kedua 10 menit: belum waktunya
        $this->assertSame([], $this->dikirim());
        $h = $this->putaran(16);
        $this->assertSame([1, 3], [$h['terkirim'], $h['ditarik']]);   // pulih, jadi daftar ikut ditarik
        $this->assertNull($this->keadaan()['error']);
    }

    public function testTidakTerjangkauDaftarTetapDanDiberitahukanSekali(): void
    {
        $this->putaran();
        $this->pasang('127.0.0.1:1');
        for ($m = 60; $m <= 240; $m += 5) $this->putaran($m);
        $this->assertSame(date('Y-m-d H:i:s', $this->mulai), $this->keadaan()['ditarik_pada']);
        $this->assertSame('Tidak bisa dihubungi', $this->keadaan()['error']);
        $this->assertSame(3, $this->sqlite->table('integrasi_akun')->where('ada', 1)->countAllResults());
        $this->assertCount(1, $this->kabar);
        $this->assertStringContainsString('OpsJobs tidak terhubung lebih dari 1 jam', $this->kabar[0]);

        $this->pasang(self::$alamat);
        $this->putaran(300);
        $this->assertNull($this->keadaan()['diberitahu_pada']);
    }

    public function testBalasanJanggalDanKunciSalah(): void
    {
        $this->putaran();
        $this->sana(['mode' => 'rusak']);
        $this->assertSame('Daftar akun kosong atau terpotong', $this->putaran(60)['error']);
        $this->sana(['mode' => null, 'akun' => [self::akun(7), self::akun(7)]]);
        $this->assertStringContainsString('ganda', $this->putaran(75)['error']);
        $this->assertSame(3, $this->sqlite->table('integrasi_akun')->where('ada', 1)->countAllResults());

        $this->pasang(self::$alamat, str_repeat('x', 32));
        $this->assertStringContainsString('404', $this->putaran(90)['error']);
        $this->pasang(self::$alamat, 'pendek');
        $this->assertSame([], (new PenautanIntegrasi($this->sqlite))->jalankan(true));
    }

    public function testAkunHilangDanKeadaanDiSanaBerbeda(): void
    {
        $this->putaran();
        $this->putuskan(7, 'karyawan', 1);
        $this->putaran(5);
        // Dipulihkan dari cadangan lama: tautannya hilang di sana, dan akun 9 dihapus.
        $this->sana(['akun' => [self::akun(7), self::akun(8)]]);
        $this->putaran(65);
        $this->assertSame(['menunggu', 'tidak_cocok'], [$this->tautan(7)['status'], $this->tautan(7)['kode']]);
        $this->assertSame(2, $this->sqlite->table('integrasi_akun')->where('ada', 1)->countAllResults());
        $this->putaran(70);
        $this->assertSame(1, $this->akunSana(7)['karyawan_id']);
        $this->assertNull($this->tautan(7)['kode']);
    }

    public function testVersiSetelahOneWblDipulihkanDariCadangan(): void
    {
        // Di sana sudah versi 9; One WBL kembali ke keadaan lama dan belum tahu.
        $this->putaran();
        $this->putuskan(7, 'karyawan', 1);
        $this->sana(['akun' => [self::akun(7, ['karyawan_id' => 2, 'keputusan' => 'karyawan', 'tautan_versi' => 9]), self::akun(8), self::akun(9)]]);
        $this->putaran(5);                                                             // dijawab "dilewati"
        $this->assertSame(['diterapkan', 2], [$this->tautan(7)['status'], $this->akunSana(7)['karyawan_id']]);
        $this->putaran(65);
        $this->assertSame([11, 'tidak_cocok'], [(int) $this->tautan(7)['tautan_versi'], $this->tautan(7)['kode']]);
        $this->putaran(70);
        $this->assertSame([1, 11], [$this->akunSana(7)['karyawan_id'], $this->akunSana(7)['tautan_versi']]);

        // Keputusan baru selalu di atas versi yang dilaporkan daftar akun.
        $this->sana(['akun' => [self::akun(7), self::akun(8, ['tautan_versi' => 30]), self::akun(9)]]);
        $this->putaran(130);
        $this->putuskan(8, 'karyawan', 2);
        $this->assertSame(2, $this->putaran(131)['terkirim']);                   // 7 (tidak cocok) dan 8
        $this->assertSame(2, $this->akunSana(8)['karyawan_id']);
    }

    public function testUsulanPemilik(): void
    {
        $k = static fn (string $nama, ?string $email = null, ?string $kerja = null) => ['nama' => $nama, 'email' => $email, 'email_kerja' => $kerja, 'email_akun' => null];
        $karyawan = [1 => $k('Budi Santoso', 'budi@contoh.test'), 2 => $k('Citra Dewi'), 3 => $k('Dodi Ahmad'), 4 => $k('Dodi Ahmad'),
            5 => $k('Eka Putri', null, 'eka@contoh.test'), 6 => $k('Fajar Nugroho')];
        $a = static fn (int $id, string $nama, ?string $email = null, int $aktif = 1) => ['akun_id' => $id, 'nama' => $nama, 'email' => $email, 'nama_pengguna' => null, 'aktif' => $aktif, 'departemen' => null];
        $h = UsulanTautan::cari([
            $a(10, 'Lain', 'BUDI@contoh.test'), $a(11, 'citra  dewi'), $a(12, 'Dodi Ahmad'), $a(13, 'Eka P', 'eka@contoh.test'),
            $a(14, 'Fajar N'), $a(15, 'Budi Santoso', null, 0), $a(16, 'Admin Gudang'),
        ], $karyawan, [5 => true]);

        $this->assertSame([1, 'email'], [$h[10]['usulan'], $h[10]['cara']]);
        $this->assertSame([2, 'nama'], [$h[11]['usulan'], $h[11]['cara']]);
        $this->assertSame([null, [3, 4]], [$h[12]['usulan'], $h[12]['saran']]);       // nama tidak tunggal
        $this->assertSame([null, 5], [$h[13]['usulan'], $h[13]['bentrok']]);           // sudah punya akun lain
        $this->assertSame([null, [6]], [$h[14]['usulan'], $h[14]['saran']]);           // mirip = saran saja
        $this->assertSame([null, [1]], [$h[15]['usulan'], $h[15]['saran']]);           // akun kedua orang yang sama
        $this->assertSame(['usulan' => null, 'cara' => null, 'saran' => [], 'bentrok' => null], $h[16]);
    }

    public function testMuatTandaDanUsulanEmail(): void
    {
        $db = $this->sqlite;
        $db->table('employees')->where('id', 1)->update(['email_kerja' => 'kerja1@contoh.test', 'email' => 'tiruan7@contoh.test']);
        $db->table('employees')->where('id', 2)->update(['email' => 'dua@contoh.test']);
        $db->table('employees')->where('id', 3)->update(['email_kerja' => 'dua@contoh.test', 'email' => 'tiga@contoh.test']);
        SkemaIntegrasi::karyawan($db, ['id' => 4, 'email' => 'tiruan8@contoh.test', 'status' => 'resign']);
        SkemaIntegrasi::karyawan($db, ['id' => 5, 'email' => 'tiruan9@contoh.test', 'uji' => 1]);
        $this->sana(['akun' => [self::akun(7, ['login_terakhir' => date('c')]), self::akun(8), self::akun(9)]]);
        $this->putaran();

        ['sistem' => $s, 'akun' => $daftar, 'karyawan' => $k] = (new PenautanIntegrasi($db))->muat();
        $akun = array_column($daftar, null, 'akun_id');
        $this->assertSame([3, 3, true], [$s['opsjobs']['total'], $s['opsjobs']['belum'], $s['opsjobs']['siap']]);
        $this->assertFalse($s['esign']['siap']);
        $this->assertSame([1, false, false], [$akun[7]['usulan'], $akun[7]['lama'], $akun[7]['resign']]);
        $this->assertSame([4, true, true], [$akun[8]['usulan'], $akun[8]['lama'], $akun[8]['resign']]);
        $this->assertNull($akun[9]['usulan']);                                         // data uji tidak ikut
        $this->assertArrayNotHasKey(5, $k);

        $this->assertSame(['kerja1@contoh.test', 'kerja'], [$k[1]['email_usulan'], $k[1]['email_asal']]);
        // Email kerja 3 juga email pribadi 2: tidak diusulkan, dan tidak pindah ke email pribadi.
        $this->assertSame([null, null], [$k[2]['email_usulan'], $k[3]['email_usulan']]);
        $this->assertStringContainsString('Contoh 2', $k[3]['email_bentrok']);
        $this->assertNull($k[4]['email_usulan']);
        $this->assertCount(1, PenautanIntegrasi::daftarEmail($k));

        $d = PenautanIntegrasi::daftarUsulan($daftar, 'email');
        $this->assertSame([7, 8], array_map(static fn ($a) => (int) $a['akun_id'], $d));
        $this->assertSame([], PenautanIntegrasi::daftarUsulan($daftar, 'email', 'esign'));
        $this->assertSame(PenautanIntegrasi::sidik($d), PenautanIntegrasi::sidik(array_reverse($d)));
        $this->assertNotSame(PenautanIntegrasi::sidik($d), PenautanIntegrasi::sidik([$d[0]]));
    }

    public function testUsulanGedungTidakPernahSemua(): void
    {
        $u = static fn (string $sistem, ?string $gedung) => PenautanIntegrasi::usulanGedung([['sistem' => $sistem, 'gedung' => $gedung]], ['EWALK', 'PENTACITY']);
        $this->assertSame(['EWALK', 'PENTACITY'], $u('opsjobs', '["PENTACITY","EWALK","ASING"]'));
        $this->assertNull($u('opsjobs', '["*"]'));
        $this->assertNull($u('opsjobs', '["*","EWALK"]'));
        $this->assertNull($u('opsjobs', null));
        $this->assertNull($u('flowstore', '["EWALK"]'));
    }
}

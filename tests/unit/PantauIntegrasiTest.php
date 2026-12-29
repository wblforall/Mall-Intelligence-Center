<?php

use App\Commands\IntegrasiPantau;
use App\Libraries\PantauIntegrasi;
use App\Libraries\PenautanIntegrasi;
use CodeIgniter\Config\Services;
use CodeIgniter\Email\Email;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\SkemaIntegrasi;

/**
 * Pemantauan sinkron dan peringatannya. Status ditanya lewat HTTP sungguhan ke
 * tiruan sistem penerima (tests/_support/TiruanSistem.php). Semua data karangan.
 *
 * @internal
 */
final class PantauIntegrasiTest extends CIUnitTestCase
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
        $this->mulai  = strtotime('2026-12-29 10:00:00');
        $this->sqlite = db_connect();
        SkemaIntegrasi::buat($this->sqlite);
        $this->status(['sukses_terakhir' => $this->iso(0), 'coba_terakhir' => $this->iso(0), 'hasil_terakhir' => 'sukses', 'jumlah_aktif' => 5]);
        foreach (['flowstore', 'esign'] as $s) $this->atur($s, '', '');
        $this->atur('opsjobs', 'http://' . self::$alamat, self::KUNCI);
    }

    protected function tearDown(): void
    {
        foreach (array_keys(PenautanIntegrasi::SISTEM) as $s) unset($_ENV['integrasi.akun.url.' . $s], $_ENV['integrasi.akun.kunci.' . $s]);
        Services::reset();
        parent::tearDown();
    }

    private function atur(string $s, string $url, string $kunci): void
    {
        $_ENV['integrasi.akun.url.' . $s]   = $url;
        $_ENV['integrasi.akun.kunci.' . $s] = $kunci;
    }

    private function mati(): void
    {
        $this->atur('opsjobs', 'http://127.0.0.1:1', self::KUNCI);
    }

    private function hidup(): void
    {
        $this->atur('opsjobs', 'http://' . self::$alamat, self::KUNCI);
    }

    private function iso(int $menit): string
    {
        return date('c', $this->mulai + $menit * 60);
    }

    /** Jawaban status sistem tiruan. */
    private function status(array $sinkron, array $lain = []): void
    {
        file_put_contents(self::$berkas, json_encode($lain + ['sistem' => 'opsjobs', 'kunci' => self::KUNCI, 'nonce' => [], 'log' => [], 'mode' => null, 'akun' => [], 'karyawan' => [],
            'sinkron' => $sinkron + ['keadaan' => 'berjalan', 'sukses_terakhir' => null, 'coba_terakhir' => null, 'hasil_terakhir' => null, 'pesan' => null, 'jumlah_aktif' => null]]));
    }

    /** @return list<string> judul kabar putaran ini */
    private function putaran(int $menit): array
    {
        $h = (new PantauIntegrasi($this->sqlite, $this->mulai + $menit * 60))->periksa(function ($judul, $isi) { $this->kabar[] = $judul . ' | ' . $isi; });

        return array_column($h['kabar'], 'judul');
    }

    private function kejadian(): array
    {
        return $this->sqlite->table('integrasi_kejadian')->orderBy('id')->get()->getResultArray();
    }

    private function pantau(): ?array
    {
        return $this->sqlite->table('integrasi_pantau')->where('sistem', 'opsjobs')->get()->getRowArray();
    }

    public function testSistemTidakMenjawab59Dan61Menit(): void
    {
        $this->assertSame([], $this->putaran(0));
        $this->status(['sukses_terakhir' => $this->iso(3000), 'hasil_terakhir' => 'sukses']);
        $this->mati();
        foreach ([5, 59, 60] as $m) $this->assertSame([], $this->putaran($m));
        $this->assertSame(['OpsJobs tidak menjawab'], $this->putaran(61));
        $this->assertSame('OpsJobs tidak menjawab | Sejak 29/12/2026 10.00. Penyebab: Tidak bisa dihubungi. Terus dicoba otomatis.', $this->kabar[0]);
        foreach ([66, 600, 1440] as $m) $this->assertSame([], $this->putaran($m));
        $this->assertSame(['OpsJobs tidak menjawab (belum pulih)'], $this->putaran(61 + 1440));
        $this->assertSame([], $this->putaran(66 + 1440));

        $this->hidup();
        $this->assertSame(['OpsJobs menjawab lagi'], $this->putaran(1600));
        $this->assertSame([], $this->putaran(1605));
        $this->assertCount(3, $this->kabar);
        [$k] = $this->kejadian();
        $this->assertSame(['jawaban', '2026-12-29 10:00:00', 'pulih', 2], [$k['jenis'], $k['mulai_pada'], $k['akhir'], (int) $k['jumlah_kabar']]);
    }

    public function testBelumPernahMenjawabDihitungSejakDipantau(): void
    {
        $this->mati();
        $this->assertSame([], $this->putaran(0));
        $this->assertSame([], $this->putaran(59));
        $this->assertSame(['OpsJobs tidak menjawab'], $this->putaran(61));
        $this->assertStringContainsString('Belum pernah menjawab', $this->kabar[0]);
    }

    public function testDataKaryawanTidakMasuk59Dan61Menit(): void
    {
        $this->assertSame([], $this->putaran(59));
        $this->status(['sukses_terakhir' => $this->iso(0), 'hasil_terakhir' => 'gagal', 'pesan' => 'One WBL menjawab 503.']);
        $this->assertSame(['Data karyawan tidak masuk ke OpsJobs'], $this->putaran(61));
        $this->assertStringContainsString('Pesan OpsJobs: One WBL menjawab 503. Terus', $this->kabar[0]);

        // Sistemnya ikut mati: keadaan datanya tidak diketahui, jadi tidak dianggap pulih.
        $this->mati();
        $this->assertSame([], $this->putaran(66));
        $this->hidup();
        $this->status(['sukses_terakhir' => $this->iso(70), 'hasil_terakhir' => 'sukses']);
        $this->assertSame(['Data karyawan masuk lagi ke OpsJobs'], $this->putaran(71));
    }

    public function testBelumPernahSuksesDihitungSejakPertamaTerpantauBerjalan(): void
    {
        $this->status(['keadaan' => 'mati']);
        $this->putaran(0);
        $this->status([]);
        $this->assertSame([], $this->putaran(100));
        $this->assertSame([], $this->putaran(159));
        $this->assertSame(['Data karyawan tidak masuk ke OpsJobs'], $this->putaran(161));
    }

    public function testMatiDanBelumDipasangTanpaPeringatan(): void
    {
        foreach (['mati', 'belum_dipasang'] as $keadaan) {
            $this->status(['keadaan' => $keadaan, 'sukses_terakhir' => $this->iso(-5000)]);
            $this->assertSame([], $this->putaran(0));
            $this->assertSame([], $this->putaran(500));
            $this->assertSame($keadaan, $this->pantau()['keadaan']);
        }
        // Kunci di sini kosong: tidak dipantau sama sekali.
        $this->atur('opsjobs', '', '');
        $this->assertSame([], $this->putaran(9000));
        $this->assertNull($this->pantau());
        $this->assertSame([], $this->kejadian());
    }

    public function testDimatikanSaatTergangguDitutupTanpaKabarPulih(): void
    {
        $this->assertCount(1, $this->putaran(61));
        $this->status(['keadaan' => 'mati', 'sukses_terakhir' => $this->iso(0)]);
        $this->assertSame([], $this->putaran(66));
        $this->assertSame('dihentikan', $this->kejadian()[0]['akhir']);
    }

    public function testKirimanMacet59Dan61Menit(): void
    {
        $p = $this->sqlite;
        $p->table('integrasi_akun')->insertBatch([['sistem' => 'opsjobs', 'akun_id' => 7, 'ada' => 1], ['sistem' => 'opsjobs', 'akun_id' => 8, 'ada' => 0]]);
        // Keputusan lama yang baru masuk antrean lagi; akun 8 sudah tidak ada di sana, jadi tidak pernah dikirim.
        $p->table('integrasi_tautan')->insertBatch([
            ['sistem' => 'opsjobs', 'akun_id' => 7, 'status' => 'menunggu', 'diputuskan_pada' => '2026-12-01 08:00:00', 'antre_sejak' => '2026-12-29 10:00:00'],
            ['sistem' => 'opsjobs', 'akun_id' => 8, 'status' => 'menunggu', 'diputuskan_pada' => '2026-12-01 08:00:00', 'antre_sejak' => '2026-12-01 08:00:00'],
        ]);
        $this->status(['sukses_terakhir' => $this->iso(3000), 'hasil_terakhir' => 'sukses']);
        $this->assertSame([], $this->putaran(59));
        $this->assertSame(['Kiriman ke OpsJobs macet'], $this->putaran(61));
        $p->table('integrasi_tautan')->where('akun_id', 7)->update(['status' => 'diterapkan']);
        $this->assertSame(['Kiriman ke OpsJobs lancar lagi'], $this->putaran(66));

        // Perintah akun: yang tertahan dihitung, yang menunggu token tidak.
        $p->table('apps')->insert(['id' => 5, 'kode' => 'opsjobs', 'nama' => 'OpsJobs']);
        $p->table('app_sync_queue')->insertBatch([
            ['app_id' => 5, 'employee_id' => 1, 'aksi' => 'nonaktifkan', 'status' => 'skipped', 'created_at' => '2026-12-01 08:00:00'],
            ['app_id' => 5, 'employee_id' => 1, 'aksi' => 'nonaktifkan', 'status' => 'failed', 'created_at' => '2026-12-01 08:00:00'],
        ]);
        $this->assertSame([], $this->putaran(100));
        $p->table('app_sync_queue')->insert(['app_id' => 5, 'employee_id' => 2, 'aksi' => 'nonaktifkan', 'status' => 'pending', 'created_at' => '2026-12-29 11:40:00']);
        $this->assertSame([], $this->putaran(159));
        $this->assertSame(['Kiriman ke OpsJobs macet'], $this->putaran(161));
        $this->assertSame(['jumlah' => 1, 'tertua' => '2026-12-29 11:40:00', 'dilewati' => 1], (new PantauIntegrasi($p))->muat()['sistem']['opsjobs']['antrean']);
    }

    public function testDaftarAkunGagalDitarikSelagiSistemMenjawab(): void
    {
        $this->status(['sukses_terakhir' => $this->iso(3000), 'hasil_terakhir' => 'sukses']);
        $this->sqlite->table('integrasi_sistem')->insert(['sistem' => 'opsjobs', 'gagal_sejak' => '2026-12-29 08:00:00', 'error' => 'Menjawab error 500']);
        $this->assertSame([], $this->putaran(0));   // error lama dari masa sistemnya mati tidak langsung diperingatkan
        $this->assertSame([], $this->putaran(59));
        $this->assertSame(['Kiriman ke OpsJobs macet'], $this->putaran(61));
        $this->mati();
        $this->assertSame([], $this->putaran(66));  // tidak diketahui, bukan pulih
    }

    public function testDuaPutaranPadaSaatSamaTidakDobel(): void
    {
        $this->assertCount(1, $this->putaran(61));
        $this->assertSame([], $this->putaran(61));
        $this->assertCount(1, $this->putaran(61 + 1440));
        $this->assertSame([], $this->putaran(61 + 1440));
        $this->assertCount(2, $this->kabar);
    }

    public function testNotifikasiGagalTidakMencatatKejadianDanDicobaLagi(): void
    {
        $h = (new PantauIntegrasi($this->sqlite, $this->mulai + 61 * 60))->periksa(static function () { throw new \RuntimeException('putus'); });
        $this->assertSame([], $h['kabar']);
        $this->assertSame([], $this->kejadian());
        $this->assertCount(1, $this->putaran(66));
    }

    public function testJawabanTidakSahDanKunciSalahSamaDenganTidakMenjawab(): void
    {
        $this->putaran(0);
        $janggal = 'Jawaban status tidak sesuai kontrak';
        foreach ([['keadaan' => 'lain'], ['hasil_terakhir' => 'berhasil'], ['sukses_terakhir' => '2026-12-29 10:00:00'], ['sukses_terakhir' => 5]] as $i => $isi) {
            $this->status($isi);
            $this->putaran(5 + $i);
            $this->assertSame($janggal, $this->pantau()['error']);
        }
        $this->status([], ['mode' => 500]);
        $this->putaran(20);
        $this->assertSame('Menjawab error 500', $this->pantau()['error']);
        $this->status([]);
        $this->atur('opsjobs', 'http://' . self::$alamat, str_repeat('x', 32));
        $this->assertSame(['OpsJobs tidak menjawab'], $this->putaran(61));
        $this->assertStringContainsString('404', $this->kabar[0]);
        $this->assertSame('2026-12-29 10:00:00', $this->pantau()['menjawab_pada']);
    }

    public function testEmailGagalTidakMenghentikan(): void
    {
        $p = $this->sqlite;
        foreach (["department_menu_access (id INTEGER PRIMARY KEY, department_id INT, menu_key TEXT, can_view INT DEFAULT 0, can_edit INT DEFAULT 0)",
            "user_menu_access (id INTEGER PRIMARY KEY, user_id INT, menu_key TEXT, can_view INT DEFAULT 0, can_edit INT DEFAULT 0)"] as $t) {
            $p->query('DROP TABLE IF EXISTS ' . $p->DBPrefix . strtok($t, ' '));
            $p->query('CREATE TABLE ' . $p->DBPrefix . $t);
        }
        foreach (['users' => 'department_id INT', 'departments' => 'is_outsource INT DEFAULT 0'] as $t => $kolom) $p->query("ALTER TABLE {$p->DBPrefix}{$t} ADD COLUMN {$kolom}");
        $p->table('users')->insertBatch([
            ['id' => 1, 'email' => 'satu@contoh.test', 'role' => 'admin', 'is_active' => 1], ['id' => 2, 'email' => 'dua@contoh.test', 'role' => 'user', 'is_active' => 1],
            ['id' => 3, 'email' => 'tiga@contoh.test', 'role' => 'user', 'is_active' => 1], ['id' => 4, 'email' => 'empat@contoh.test', 'role' => 'user', 'is_active' => 0],
        ]);
        $email = new class (config('Email')) extends Email {
            public array $ke = [];
            public string $judul = '';
            public string $isi = '';

            public function setTo($to) { $this->ke[] = $to; return $this; }
            public function setSubject($subject) { $this->judul = $subject; return $this; }
            public function setMessage($body) { $this->isi = $body; return $this; }
            public function send($autoClear = true)
            {
                if (end($this->ke) === 'dua@contoh.test') throw new \RuntimeException('server email mati');

                return end($this->ke) !== 'satu@contoh.test';
            }
        };
        Services::injectMock('email', $email);

        $this->assertSame(0, IntegrasiPantau::kirimEmail([]));
        // Belum diberikan ke siapa pun: admin.
        $this->assertSame(1, IntegrasiPantau::kirimEmail([['judul' => 'A <b>', 'isi' => 'x']]));
        $this->assertSame(['satu@contoh.test'], $email->ke);
        $this->assertStringContainsString('A &lt;b&gt;', $email->isi);

        $p->table('user_menu_access')->insertBatch([
            ['user_id' => 2, 'menu_key' => 'integrasi', 'can_view' => 1], ['user_id' => 3, 'menu_key' => 'integrasi', 'can_view' => 1],
            ['user_id' => 4, 'menu_key' => 'integrasi', 'can_view' => 1], ['user_id' => 1, 'menu_key' => 'lain', 'can_view' => 1],
        ]);
        $email->ke = [];
        $this->assertSame(1, IntegrasiPantau::kirimEmail([['judul' => 'A', 'isi' => 'x'], ['judul' => 'B', 'isi' => 'y']]));
        $this->assertSame(['dua@contoh.test', 'tiga@contoh.test'], $email->ke);   // yang gagal tidak menahan berikutnya
        $this->assertSame('2 kabar integrasi: A, dan lainnya', $email->judul);
    }
}

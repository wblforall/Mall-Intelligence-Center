<?php

use App\Libraries\KaryawanIntegrasi;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\SkemaIntegrasi;

/**
 * API karyawan versi 2: tanda tangan, penolakan, dan bentuk balasan.
 *
 * @internal
 */
final class KaryawanIntegrasiTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const KUNCI = '0123456789abcdef0123456789abcdef';
    private const WAKTU = 1798500000;
    private const NONCE = 'abcdefghijklmnop1234';
    private const TANDA = 'dd0b07a53e62fc16ce6d77ee9e4bf00aab82289bf3c580081e51fdd07befd895';

    private array $terpakai = [];

    private function periksa(array $minta = [], array $atur = [], bool $laju = true, int $sekarang = self::WAKTU): ?string
    {
        $atur += ['integrasi.karyawan.kunci.opsjobs' => self::KUNCI, 'integrasi.karyawan.ip.opsjobs' => '10.0.0.1, 10.0.0.2'];

        return KaryawanIntegrasi::periksa(
            $minta + ['sistem' => 'opsjobs', 'waktu' => (string) self::WAKTU, 'nonce' => self::NONCE,
                'tanda' => self::TANDA, 'ip' => '10.0.0.2', 'aman' => true],
            static fn (string $n) => $atur[$n] ?? '',
            static fn () => $laju,
            function (string $n) {
                if (isset($this->terpakai[$n])) return false;

                return $this->terpakai[$n] = true;
            },
            $sekarang
        );
    }

    public function testVektorUjiKontrak(): void
    {
        $this->assertSame(self::TANDA, KaryawanIntegrasi::tandaTangan(self::KUNCI, 'opsjobs', (string) self::WAKTU, self::NONCE));
        $this->assertNull($this->periksa());
    }

    public function testNonceSekaliPakai(): void
    {
        $this->assertNull($this->periksa());
        $this->assertSame('nonce-terulang', $this->periksa());
    }

    public function testNonceTidakTerbakarOlehTandaSalah(): void
    {
        $this->assertSame('tanda-salah', $this->periksa(['tanda' => str_repeat('a', 64)]));
        $this->assertNull($this->periksa());
    }

    public function testPenolakan(): void
    {
        $k = 'integrasi.karyawan.';
        $this->assertSame('kunci-belum-diisi', $this->periksa([], [$k . 'kunci.opsjobs' => '']));
        $this->assertSame('kunci-belum-diisi', $this->periksa([], [$k . 'kunci.opsjobs' => 'pendek']));
        $this->assertSame('sistem-tidak-dikenal', $this->periksa(['sistem' => 'lain']));
        $this->assertSame('sistem-tidak-dikenal', $this->periksa(['sistem' => '']));
        $this->assertSame('bukan-https', $this->periksa(['aman' => false]));
        $this->assertSame('ip-tidak-diizinkan', $this->periksa(['ip' => '10.0.0.3']));
        $this->assertSame('ip-tidak-diizinkan', $this->periksa([], [$k . 'ip.opsjobs' => '']));
        $this->assertSame('batas-laju', $this->periksa([], [], false));
        $this->assertSame('waktu', $this->periksa([], [], true, self::WAKTU + 301));
        $this->assertSame('waktu', $this->periksa([], [], true, self::WAKTU - 301));
        $this->assertSame('waktu', $this->periksa(['waktu' => 'x']));
        $this->assertSame('nonce-format', $this->periksa(['nonce' => 'pendek']));
        $this->assertSame('tanda-format', $this->periksa(['tanda' => 'zz']));
        $this->assertNull($this->periksa([], [], true, self::WAKTU + 300));
    }

    public function testKunciSatuSistemTidakBerlakuUntukSistemLain(): void
    {
        $lain = ['integrasi.karyawan.kunci.esign' => str_repeat('e', 32), 'integrasi.karyawan.ip.esign' => '10.0.0.2'];
        $this->assertSame('tanda-salah', $this->periksa(['sistem' => 'esign'], $lain));
        // Kunci sama pun tanda tangannya berbeda, karena memuat nama sistem.
        $this->assertSame('tanda-salah', $this->periksa(['sistem' => 'esign'], ['integrasi.karyawan.kunci.esign' => self::KUNCI] + $lain));
    }

    public function testKunciLamaBerlakuSelamaRotasi(): void
    {
        $baru = ['integrasi.karyawan.kunci.opsjobs' => str_repeat('b', 32)];
        $this->assertSame('tanda-salah', $this->periksa([], $baru));
        $this->assertNull($this->periksa([], $baru + ['integrasi.karyawan.kunci_lama.opsjobs' => self::KUNCI]));
    }

    private function isi($db): void
    {
        SkemaIntegrasi::buat($db);
        SkemaIntegrasi::karyawan($db, ['id' => 1, 'jabatan_id' => 100, 'division_id' => 2, 'gedung_tugas' => '["*"]']);
        SkemaIntegrasi::karyawan($db, ['id' => 2, 'nik' => ' 00112233 ', 'email_akun' => 'Dua@Contoh.test', 'dept_id' => 10,
            'division_id' => 2, 'jabatan_id' => 101, 'atasan_id' => 1, 'gedung_tugas' => '["EWALK","PENTACITY"]',
            'status' => 'cuti_panjang', 'nik_ktp' => 'RAHASIA']);
        SkemaIntegrasi::karyawan($db, ['id' => 3, 'status' => 'resign', 'atasan_id' => 9, 'updated_at' => null, 'created_at' => '2026-01-02 03:04:05']);
        SkemaIntegrasi::karyawan($db, ['id' => 9, 'uji' => 1]);
    }

    public function testBentukBalasan(): void
    {
        $db = SkemaIntegrasi::koneksi();
        $this->isi($db);
        $isi = KaryawanIntegrasi::balasan(KaryawanIntegrasi::ambil($db), self::WAKTU);

        $this->assertSame(['versi', 'dibuat', 'jumlah', 'jumlah_aktif', 'karyawan'], array_keys($isi));
        $this->assertSame([2, 3, 2], [$isi['versi'], $isi['jumlah'], $isi['jumlah_aktif']]);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-]\d\d:\d\d$/', $isi['dibuat']);
        $this->assertSame([
            'id' => 2, 'nik' => '00112233', 'nama' => 'Contoh 2', 'email_akun' => 'dua@contoh.test', 'status' => 'cuti_panjang',
            'divisi_id' => 1, 'divisi' => 'Divisi Satu', 'departemen_id' => 10, 'departemen' => 'Dept Contoh',
            'jabatan_id' => 101, 'jabatan' => 'Staff Contoh', 'level' => 9, 'atasan_id' => 1,
            'gedung_tugas' => ['EWALK', 'PENTACITY'], 'diubah' => date('c', strtotime('2026-12-29 09:00:00')),
        ], $isi['karyawan'][1]);
        $this->assertSame(['*'], $isi['karyawan'][0]['gedung_tugas']);
        $this->assertSame(2, $isi['karyawan'][0]['divisi_id']);          // tanpa departemen: divisinya sendiri
        $this->assertNull($isi['karyawan'][2]['gedung_tugas']);
        $this->assertNull($isi['karyawan'][2]['atasan_id']);             // atasannya data uji, tidak ikut dikirim
        $this->assertStringStartsWith('2026-01-02T03:04:05', $isi['karyawan'][2]['diubah']);
    }

    public function testLewatHttp(): void
    {
        $this->isi(db_connect());
        $nama = 'integrasi.karyawan.kunci.opsjobs';
        $ip   = 'integrasi.karyawan.ip.opsjobs';
        $lama = [$nama => $_ENV[$nama] ?? null, $ip => $_ENV[$ip] ?? null];
        $_ENV[$nama] = self::KUNCI;
        $_ENV[$ip]   = service('request')->getIPAddress();
        service('superglobals')->setServer('HTTPS', 'on');

        try {
            $waktu  = (string) time();
            $nonce  = bin2hex(random_bytes(12));
            $kepala = ['X-Integrasi-Sistem' => 'opsjobs', 'X-Integrasi-Waktu' => $waktu, 'X-Integrasi-Nonce' => $nonce,
                'X-Integrasi-Tanda' => KaryawanIntegrasi::tandaTangan(self::KUNCI, 'opsjobs', $waktu, $nonce)];

            $ok = $this->withHeaders($kepala)->get('api/integrasi/karyawan');
            $ok->assertStatus(200);
            $this->assertSame(3, json_decode($ok->getJSON(), true)['jumlah']);

            foreach ([$kepala, []] as $h) {   // diulang persis, dan tanpa tanda tangan
                $tolak = $this->withHeaders($h)->get('api/integrasi/karyawan');
                $tolak->assertStatus(404);
                $this->assertSame(['error' => 'Tidak ditemukan.'], json_decode($tolak->getJSON(), true));
            }
        } finally {
            foreach ($lama as $k => $v) {
                if ($v === null) unset($_ENV[$k]); else $_ENV[$k] = $v;
            }
            service('superglobals')->unsetServer('HTTPS');
        }
    }
}

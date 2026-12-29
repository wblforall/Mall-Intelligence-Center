<?php

namespace App\Libraries;

/**
 * Pemanggil bertanda tangan ke OpsJobs, FlowStore, dan e-Sign
 * (KONTRAK-PENAUTAN-AKUN.md dan KONTRAK-PEMANTAUAN.md, repo integrasi).
 *
 * .env: integrasi.akun.url.<sistem> (alamat dasar) dan integrasi.akun.kunci.<sistem>.
 * Kuncinya BERBEDA dari kunci data karyawan; arahnya memang kebalikannya.
 */
class AkunKlien
{
    public const JALUR_AKUN   = 'api/integrasi/akun';
    public const JALUR_TAUTAN = 'api/integrasi/tautan';
    public const JALUR_STATUS = 'api/integrasi/status';

    private const MAKS_BYTE = 10 * 1024 * 1024;

    public static function tandaTangan(string $kunci, string $metode, string $jalur, string $sistem, string $waktu, string $nonce, string $badan = ''): string
    {
        return hash_hmac('sha256', implode("\n", [$metode, $jalur, $sistem, $waktu, $nonce, hash('sha256', $badan)]), $kunci);
    }

    public static function siap(string $sistem): bool
    {
        return self::atur('url', $sistem) !== '' && strlen(self::atur('kunci', $sistem)) >= KaryawanIntegrasi::KUNCI_MIN;
    }

    /** @throws \RuntimeException pesan aman untuk layar (tanpa alamat, kunci, atau isi balasan) */
    public static function daftarAkun(string $sistem): array
    {
        return self::panggil($sistem, 'GET', self::JALUR_AKUN);
    }

    /** Keadaan sinkron karyawan di sistem itu. @throws \RuntimeException */
    public static function status(string $sistem): array
    {
        return self::panggil($sistem, 'GET', self::JALUR_STATUS);
    }

    /** @throws \RuntimeException */
    public static function simpanTautan(string $sistem, array $tautan): array
    {
        return self::panggil($sistem, 'POST', self::JALUR_TAUTAN, json_encode(['versi' => 1, 'tautan' => $tautan]));
    }

    private static function panggil(string $sistem, string $metode, string $jalur, string $badan = ''): array
    {
        if (! self::siap($sistem)) throw new \RuntimeException('Kunci belum dipasang');
        $url = rtrim(self::atur('url', $sistem), '/') . '/' . $jalur;
        if (ENVIRONMENT === 'production' && ! str_starts_with($url, 'https://')) throw new \RuntimeException('Alamat sistem harus memakai HTTPS');

        $waktu = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $isi   = '';
        $ch    = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $metode,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Content-Type: application/json',
                'X-Integrasi-Sistem: ' . $sistem,
                'X-Integrasi-Waktu: ' . $waktu,
                'X-Integrasi-Nonce: ' . $nonce,
                'X-Integrasi-Tanda: ' . self::tandaTangan(self::atur('kunci', $sistem), $metode, $jalur, $sistem, $waktu, $nonce, $badan),
            ],
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_WRITEFUNCTION  => static function ($ch, $potong) use (&$isi) {
                $isi .= $potong;

                return strlen($isi) > self::MAKS_BYTE ? 0 : strlen($potong);
            },
        ]);
        if ($badan !== '') curl_setopt($ch, CURLOPT_POSTFIELDS, $badan);
        $ok   = curl_exec($ch);
        $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (! $ok) throw new \RuntimeException(strlen($isi) > self::MAKS_BYTE ? 'Balasan terlalu besar' : 'Tidak bisa dihubungi');
        if ($kode === 404) throw new \RuntimeException('Ditolak (404): periksa kunci, alamat, dan daftar IP di sistem itu');
        if ($kode !== 200) throw new \RuntimeException('Menjawab error ' . $kode);
        $data = json_decode($isi, true);
        if (! is_array($data)) throw new \RuntimeException('Balasan tidak bisa dibaca');

        return $data;
    }

    private static function atur(string $nama, string $sistem): string
    {
        return trim((string) env('integrasi.akun.' . $nama . '.' . $sistem, ''));
    }
}

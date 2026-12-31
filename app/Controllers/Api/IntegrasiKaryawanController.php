<?php

namespace App\Controllers\Api;

use App\Libraries\KaryawanIntegrasi;
use App\Libraries\SakelarIntegrasi;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Jalur baca-saja data karyawan untuk OpsJobs, FlowStore, dan e-Sign (versi 2).
 *
 * Lapisan pengaman (gagal satu = 404 tanpa keterangan, sebabnya hanya di log):
 *  1. Kunci, kunci lama (rotasi), dan daftar IP TERPISAH per sistem di .env:
 *       integrasi.karyawan.kunci.<sistem>, .kunci_lama.<sistem>, .ip.<sistem>
 *     Kunci sistem itu kosong / kurang dari 32 karakter = jalurnya tertutup.
 *  2. HTTPS wajib (kecuali ENVIRONMENT=development untuk uji lokal).
 *  3. IP pemanggil harus ada di daftar IP sistem itu; maks 20 permintaan/menit.
 *  4. Tanda tangan HMAC-SHA256 yang memuat nama sistem; waktu maks selisih
 *     300 detik; nonce sekali pakai. Kunci tidak pernah dikirim atau dicatat.
 *  5. Data minimum: TANPA KTP, KK, NPWP, alamat, no HP, tanggal lahir.
 *
 * Aturan dan bentuk balasan ada di {@see KaryawanIntegrasi}.
 */
class IntegrasiKaryawanController extends Controller
{
    public function index(): ResponseInterface
    {
        $ip     = $this->request->getIPAddress();
        $sistem = $this->request->getHeaderLine('X-Integrasi-Sistem');
        $sebab  = KaryawanIntegrasi::periksa(
            [
                'sistem' => $sistem,
                'waktu'  => $this->request->getHeaderLine('X-Integrasi-Waktu'),
                'nonce'  => $this->request->getHeaderLine('X-Integrasi-Nonce'),
                'tanda'  => $this->request->getHeaderLine('X-Integrasi-Tanda'),
                'ip'     => $ip,
                'aman'   => ENVIRONMENT === 'development' || $this->request->isSecure(),
            ],
            static fn (string $nama): string => trim((string) env($nama, '')),
            static fn (string $s): bool => service('throttler')->check('integrasi_karyawan_' . md5($s . $ip), 20, MINUTE),
            static fn (string $nonce): bool => self::simpanNonce($nonce)
        );

        // Nama sistem dari luar hanya dicatat bila memang dikenal.
        $tercatat = in_array($sistem, KaryawanIntegrasi::SISTEM, true) ? $sistem : '-';

        // Diperiksa setelah tanda tangannya sah, supaya keadaan sakelar tidak terbaca pihak lain.
        $sakelar = $sebab === null ? SakelarIntegrasi::status(db_connect(), $sistem) : null;
        if ($sakelar === 'mati') $sebab = 'sakelar-mati';

        if ($sebab !== null) {
            log_message('warning', '[integrasi-karyawan] DITOLAK sistem={sistem} ip={ip} sebab={sebab}',
                ['sistem' => $tercatat, 'ip' => $ip, 'sebab' => $sebab]);

            return $this->response->setStatusCode(404)->setHeader('Cache-Control', 'no-store, max-age=0')
                ->setJSON(['error' => 'Tidak ditemukan.']);
        }

        $isi = KaryawanIntegrasi::balasan(KaryawanIntegrasi::ambil(db_connect()));
        // Hanya ditambahkan saat Nyala, jadi kiriman selama Uji sama persis dengan sebelumnya.
        if ($sakelar === 'nyala') $isi['sakelar'] = 'nyala';
        log_message('info', '[integrasi-karyawan] OK sistem={sistem} ip={ip} jumlah={n}',
            ['sistem' => $tercatat, 'ip' => $ip, 'n' => $isi['jumlah']]);

        return $this->response
            ->setHeader('Cache-Control', 'no-store, max-age=0')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON($isi);
    }

    /** Disimpan lebih lama dari jendela waktu. Gagal menyimpan = ditolak, bukan diloloskan. */
    private static function simpanNonce(string $nonce): bool
    {
        $cache = service('cache');
        $nama  = 'integrasi_nonce_' . hash('sha256', $nonce);

        return $cache->get($nama) === null && $cache->save($nama, 1, KaryawanIntegrasi::JENDELA_DETIK * 2);
    }
}

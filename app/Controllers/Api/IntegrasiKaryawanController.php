<?php

namespace App\Controllers\Api;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Jalur baca-saja data karyawan untuk sistem lain (pertama: OpsJobs — pemakai aset
 * & serah terima perangkat saat resign). Dibuat 23 Des 2026.
 *
 * Lapisan pengaman (semuanya wajib, gagal satu = 404 tanpa keterangan):
 *  1. Fitur mati bila kunci belum diisi di .env (integrasi.karyawan.kunci).
 *  2. HTTPS wajib (kecuali ENVIRONMENT=development untuk uji lokal).
 *  3. IP pemanggil harus ada di daftar izin (integrasi.karyawan.ip, dipisah koma).
 *  4. Tanda tangan HMAC-SHA256 — kunci tidak pernah dikirim lewat jaringan:
 *       X-Integrasi-Waktu : unix detik (selisih maks 300 dtk dari jam server)
 *       X-Integrasi-Nonce : 16–64 karakter [A-Za-z0-9_-], sekali pakai (ditolak bila terulang)
 *       X-Integrasi-Tanda : hex HMAC-SHA256(kunci, "GET\napi/integrasi/karyawan\n{waktu}\n{nonce}")
 *     Rotasi kunci: integrasi.karyawan.kunci_lama tetap diterima selama masa peralihan.
 *  5. Batas laju 20 permintaan/menit per IP.
 *  6. Data minimum: TANPA KTP, KK, NPWP, alamat, no HP, tanggal lahir, agama, foto, kontrak.
 *  7. Setiap akses (berhasil/gagal) dicatat di log aplikasi; jawaban tidak disimpan di cache.
 */
class IntegrasiKaryawanController extends Controller
{
    private const JENDELA_DETIK = 300;
    /** Jalur yang ditandatangani (tetap, tidak bergantung subfolder/baseURL server). */
    public const JALUR = 'api/integrasi/karyawan';

    public function index(): ResponseInterface
    {
        $ip    = $this->request->getIPAddress();
        $tolak = $this->periksa($ip);
        if ($tolak !== null) {
            log_message('warning', '[integrasi-karyawan] DITOLAK ip={ip} sebab={sebab}', ['ip' => $ip, 'sebab' => $tolak]);
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Tidak ditemukan.']);
        }

        $db   = \Config\Database::connect();
        $rows = $db->query(
            "SELECT e.id, e.nik, e.nama, COALESCE(NULLIF(e.email_kerja,''), e.email) AS email, e.status,
                    e.tanggal_masuk, e.project AS gedung, e.atasan_id, e.user_id,
                    e.jabatan_id, COALESCE(j.nama, e.jabatan) AS jabatan, j.grade AS level,
                    e.dept_id, d.name AS departemen, di.nama AS divisi, c.nama AS perusahaan,
                    e.updated_at
               FROM employees e
               LEFT JOIN jabatans j    ON j.id = e.jabatan_id
               LEFT JOIN departments d ON d.id = e.dept_id
               LEFT JOIN divisions di  ON di.id = COALESCE(e.division_id, d.division_id)
               LEFT JOIN companies c   ON c.id = e.company_id
              ORDER BY e.id"
        )->getResultArray();

        $karyawan = array_map(static fn (array $r) => [
            'id'            => (int) $r['id'],
            'nik'           => $r['nik'] ?: null,
            'nama'          => $r['nama'],
            'email'         => $r['email'] ? strtolower(trim($r['email'])) : null,
            'status'        => $r['status'],
            'tanggal_masuk' => $r['tanggal_masuk'],
            'gedung'        => $r['gedung'] ?: null,
            'perusahaan'    => $r['perusahaan'],
            'divisi'        => $r['divisi'],
            'departemen_id' => $r['dept_id'] !== null ? (int) $r['dept_id'] : null,
            'departemen'    => $r['departemen'],
            'jabatan_id'    => $r['jabatan_id'] !== null ? (int) $r['jabatan_id'] : null,
            'jabatan'       => $r['jabatan'],
            'level'         => $r['level'] !== null ? (int) $r['level'] : null,
            'atasan_id'     => $r['atasan_id'] !== null ? (int) $r['atasan_id'] : null,
            'punya_akun'    => $r['user_id'] !== null,
            'diubah'        => $r['updated_at'],
        ], $rows);

        log_message('info', '[integrasi-karyawan] OK ip={ip} jumlah={n}', ['ip' => $ip, 'n' => count($karyawan)]);

        return $this->response
            ->setHeader('Cache-Control', 'no-store, max-age=0')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON(['versi' => 1, 'dibuat' => date('c'), 'karyawan' => $karyawan]);
    }

    /** null = lolos; selain itu = sebab penolakan (hanya untuk log, tidak dikirim ke pemanggil). */
    private function periksa(string $ip): ?string
    {
        $kunci = (string) env('integrasi.karyawan.kunci', '');
        if (strlen($kunci) < 32) return 'fitur-mati';

        if (ENVIRONMENT !== 'development' && ! $this->request->isSecure()) return 'bukan-https';

        $izin = array_filter(array_map('trim', explode(',', (string) env('integrasi.karyawan.ip', ''))));
        if (! $izin || ! in_array($ip, $izin, true)) return 'ip-tidak-diizinkan';

        if (\Config\Services::throttler()->check('integrasi_karyawan_' . md5($ip), 20, MINUTE) === false) return 'batas-laju';

        $waktu = $this->request->getHeaderLine('X-Integrasi-Waktu');
        $nonce = $this->request->getHeaderLine('X-Integrasi-Nonce');
        $tanda = strtolower($this->request->getHeaderLine('X-Integrasi-Tanda'));
        if (! ctype_digit($waktu) || abs(time() - (int) $waktu) > self::JENDELA_DETIK) return 'waktu';
        if (! preg_match('/^[A-Za-z0-9_-]{16,64}$/', $nonce)) return 'nonce-format';
        if (! preg_match('/^[0-9a-f]{64}$/', $tanda)) return 'tanda-format';

        $pesan = "GET\n" . self::JALUR . "\n{$waktu}\n{$nonce}";
        $cocok = false;
        foreach ([$kunci, (string) env('integrasi.karyawan.kunci_lama', '')] as $k) {
            if (strlen($k) >= 32 && hash_equals(hash_hmac('sha256', $pesan, $k), $tanda)) { $cocok = true; break; }
        }
        if (! $cocok) return 'tanda-salah';

        // Nonce sekali pakai — disimpan sedikit lebih lama dari jendela waktu.
        $cache = \Config\Services::cache();
        $kNonce = 'integrasi_nonce_' . hash('sha256', $nonce);
        if ($cache->get($kNonce)) return 'nonce-terulang';
        $cache->save($kNonce, 1, self::JENDELA_DETIK * 2);

        return null;
    }
}

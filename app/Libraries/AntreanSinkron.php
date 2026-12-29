<?php

namespace App\Libraries;

/**
 * Aturan antrean kiriman ke aplikasi lain (`app_sync_queue`).
 *
 *  - Gagal sementara (tidak terjangkau, 5xx, 401, 403, 408, 429) → tetap `pending` dan
 *    diulang TERUS dengan jeda makin panjang: 5, 10, 20, 40, 60 menit, lalu
 *    tiap 60 menit. Dulu berhenti setelah 3 kali (±15 menit), sehingga aplikasi
 *    tujuan yang mati setengah jam membuat pencabutan akses hilang.
 *  - Gagal permanen (aksi tidak dikenal, 4xx lain) → `failed`, berhenti.
 *  - Belum dikonfigurasi di sini → `skipped`, diperiksa lagi tiap 5 menit dan
 *    tidak menaikkan `attempts` (percobaannya memang tidak pernah terjadi).
 *  - Ada perintah lebih baru untuk akun yang sama → `batal`. Tanpa ini,
 *    pencabutan lama yang berhasil belakangan bisa menutup akun orang yang
 *    sudah diaktifkan kembali.
 *  - Macet lebih dari 1 jam atau gagal permanen → admin diberi tahu, SEKALI
 *    per kiriman (`diberitahu_pada`).
 */
class AntreanSinkron
{
    public const JEDA_MENIT = [5, 10, 20, 40, 60];

    public const MACET_DETIK = 3600;

    /** Cron berjalan tiap 5 menit; tanpa toleransi, jeda 5 menit bisa menjadi 10. */
    private const TOLERANSI_DETIK = 60;

    private int $sekarang;

    /**
     * @param callable(array):array{0:string,1:?string,2?:bool} $kirim      lihat AppSync::kirim()
     * @param callable(array,string,string):void                $beritahu   (baris, judul, isi)
     */
    public function __construct(private $db, private $kirim, private $beritahu, ?int $sekarang = null)
    {
        $this->sekarang = $sekarang ?? time();
    }

    /** Menit tunggu setelah percobaan ke-$percobaan gagal (mulai dari 1). */
    public static function jeda(int $percobaan): int
    {
        return self::JEDA_MENIT[max(0, min($percobaan, count(self::JEDA_MENIT)) - 1)];
    }

    /** Kiriman yang sudah waktunya dicoba. */
    public function ambil(int $batas = 100): array
    {
        return $this->kueri()
            ->whereIn('q.status', ['pending', 'skipped'])
            ->groupStart()
                ->where('q.coba_lagi_pada', null)
                ->orWhere('q.coba_lagi_pada <=', $this->waktu(self::TOLERANSI_DETIK))
            ->groupEnd()
            // Bukan created_at saja: ratusan kiriman lama yang belum bisa jalan
            // akan selalu mengisi batas dan menutup giliran yang baru.
            ->orderBy('COALESCE(q.coba_lagi_pada, q.created_at)', 'ASC', false)
            ->orderBy('q.id')
            ->limit($batas)
            ->get()->getResultArray();
    }

    /**
     * Kirim satu baris dan simpan hasilnya.
     *
     * @return array{status:string, error:?string, percobaan:int}
     */
    public function proses(array $baris): array
    {
        $percobaan = (int) $baris['attempts'];

        if ($this->adaYangLebihBaru($baris)) {
            $error = 'Dibatalkan: ada perintah lebih baru untuk akun ini.';
            $this->simpan($baris, ['status' => 'batal', 'last_error' => $error, 'coba_lagi_pada' => null]);

            return ['status' => 'batal', 'error' => $error, 'percobaan' => $percobaan];
        }

        $hasil    = ($this->kirim)($baris);
        $status   = $hasil[0];
        $error    = $hasil[1] !== null ? mb_substr($hasil[1], 0, 255) : null;
        $permanen = $hasil[2] ?? false;

        if ($status === 'skipped') {
            $ubah = ['coba_lagi_pada' => $this->waktu(self::JEDA_MENIT[0] * 60)];
        } else {
            $percobaan++;
            $ubah = ['coba_lagi_pada' => null];
            if ($status === 'sent') {
                $ubah['sent_at'] = $this->waktu();
            } elseif (! $permanen) {
                $status = 'pending';
                $ubah['coba_lagi_pada'] = $this->waktu(self::jeda($percobaan) * 60);
            }
        }
        $this->simpan($baris, $ubah + ['status' => $status, 'attempts' => $percobaan, 'last_error' => $error]);

        return ['status' => $status, 'error' => $error, 'percobaan' => $percobaan];
    }

    /** Beri tahu admin soal kiriman macet / gagal permanen yang belum pernah diberitahukan. */
    public function beritahuMasalah(): int
    {
        $rows = $this->kueri()
            ->where('q.diberitahu_pada', null)
            ->groupStart()
                ->where('q.status', 'failed')
                ->orGroupStart()
                    ->whereIn('q.status', ['pending', 'skipped'])
                    ->where('q.created_at <=', $this->waktu(-self::MACET_DETIK))
                ->groupEnd()
            ->groupEnd()
            ->orderBy('q.id')
            ->get()->getResultArray();

        $n = 0;
        foreach ($rows as $r) {
            $gagal = $r['status'] === 'failed';
            $judul = $gagal ? 'Kiriman ke ' . $r['app_nama'] . ' gagal' : 'Kiriman ke ' . $r['app_nama'] . ' macet lebih dari 1 jam';
            $isi   = self::label($r) . '. Penyebab: ' . self::sebab($r['last_error']) . '. '
                . ($gagal ? 'Tidak diulang otomatis; kerjakan manual di ' . $r['app_nama'] . ' atau hubungi IT.'
                          : 'Terus diulang otomatis sampai diterima.');
            try {
                ($this->beritahu)($r, $judul, $isi);
            } catch (\Throwable $e) {
                // Belum ditandai, jadi dicoba lagi pada putaran berikutnya.
                log_message('error', '[app-sync] notifikasi kiriman #' . $r['id'] . ' gagal: ' . $e->getMessage());
                continue;
            }
            $this->simpan($r, ['diberitahu_pada' => $this->waktu()]);
            $n++;
        }

        return $n;
    }

    /** Kembalikan satu kiriman `failed` ke antrean, setelah penyebabnya dibereskan. */
    public function ulang(int $id): bool
    {
        $this->db->table('app_sync_queue')->where('id', $id)->where('status', 'failed')->update([
            'status' => 'pending', 'attempts' => 0, 'coba_lagi_pada' => null, 'diberitahu_pada' => null,
            // Dihitung dari sekarang; tanpa ini langsung dianggap macet lebih dari 1 jam.
            'created_at' => $this->waktu(),
        ]);

        return $this->db->affectedRows() > 0;
    }

    /** Penyebab untuk notifikasi. Isi jawaban aplikasi tujuan lengkapnya tetap di `last_error`. */
    private static function sebab(?string $error): string
    {
        if (! $error) return 'belum sempat dicoba';
        if (! preg_match('/^HTTP (\d+)/', $error, $m)) return $error;

        return $m[1] === '0' ? 'aplikasi tujuan tidak bisa dihubungi' : 'aplikasi tujuan menjawab error ' . $m[1];
    }

    /** "Nama: tutup akun" */
    public static function label(array $baris): string
    {
        $aksi = [AppSync::AKSI_NONAKTIFKAN => 'tutup akun', AppSync::AKSI_AKTIFKAN => 'buka akun'][$baris['aksi']] ?? $baris['aksi'];

        return ($baris['karyawan'] ?? 'Karyawan #' . $baris['employee_id']) . ': ' . $aksi;
    }

    private function kueri()
    {
        return $this->db->table('app_sync_queue q')
            ->select('q.*, a.kode AS app_kode, a.nama AS app_nama, e.nama AS karyawan')
            ->join('apps a', 'a.id = q.app_id')
            ->join('employees e', 'e.id = q.employee_id', 'left');
    }

    private function adaYangLebihBaru(array $baris): bool
    {
        return $this->db->table('app_sync_queue')
            ->where('app_id', $baris['app_id'])
            ->where('employee_id', $baris['employee_id'])
            ->where('id_lokal', $baris['id_lokal'])
            ->where('id >', $baris['id'])
            ->countAllResults() > 0;
    }

    private function simpan(array $baris, array $ubah): void
    {
        $this->db->table('app_sync_queue')->where('id', $baris['id'])->update($ubah);
    }

    private function waktu(int $geserDetik = 0): string
    {
        return date('Y-m-d H:i:s', $this->sekarang + $geserDetik);
    }
}

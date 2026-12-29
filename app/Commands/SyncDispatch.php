<?php

namespace App\Commands;

use App\Libraries\ActivityLog;
use App\Libraries\AntreanSinkron;
use App\Libraries\AppSync;
use App\Libraries\Notify;
use App\Libraries\OrgRecipients;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Kirim antrian perintah ke aplikasi lain (mis. nonaktifkan akun di PAM e-Sign).
 *
 * Cron yang disarankan — tiap 5 menit. Ditulis dalam bentuk daftar menit
 * (bukan bentuk singkat dengan garis miring) supaya bisa disalin langsung:
 *
 *   0,5,10,15,20,25,30,35,40,45,50,55 * * * * cd ~/public_html/mic && php spark mic:sync-dispatch
 *
 * Tidak perlu tiap menit: propagasi resign tidak menuntut hitungan detik, dan
 * jeda 5 menit mengurangi panggilan sia-sia saat antrian kosong.
 *
 * Kapan diulang, berhenti, dibatalkan, dan kapan admin diberi tahu: lihat
 * {@see AntreanSinkron}. Aman dijalankan sebelum token layanan disiapkan —
 * kiriman yang dilewati diambil lagi begitu tokennya diset.
 *
 * Hanya satu proses pada satu waktu: putaran yang lambat (tujuan tidak
 * menjawab) tidak boleh ditumpuk cron berikutnya dan mengirim dua kali.
 *
 * Kiriman yang gagal permanen dikembalikan ke antrean, setelah penyebabnya
 * dibereskan (mis. token salah), dengan `mic:sync-dispatch --ulang <id>`.
 */
class SyncDispatch extends BaseCommand
{
    protected $group       = 'MIC';
    protected $name        = 'mic:sync-dispatch';
    protected $description = 'Kirim antrian perintah ke aplikasi lain (nonaktifkan akun, dst)';
    protected $usage       = 'mic:sync-dispatch [--batas N] [--dry-run] [--ulang <id>]';

    public function run(array $params)
    {
        $db = db_connect();

        // GET_LOCK berlaku se-server MySQL, jadi namanya memuat nama basis data
        // (devmic dan produksi satu server). Lepas sendiri bila proses mati.
        $kunci = 'mic_sync_dispatch_' . md5($db->getDatabase());
        if ((int) ($db->query('SELECT GET_LOCK(?, 0) AS k', [$kunci])->getRowArray()['k'] ?? 0) !== 1) {
            CLI::write('Pengiriman sebelumnya masih berjalan.', 'yellow');

            return;
        }

        try {
            $this->jalankan($db);
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$kunci]);
        }
    }

    private function jalankan($db): void
    {
        $antrean = new AntreanSinkron($db, [AppSync::class, 'kirim'], [self::class, 'beritahuAdmin']);

        if (($ulang = (int) CLI::getOption('ulang')) > 0) {
            if (! $antrean->ulang($ulang)) {
                CLI::error("Kiriman #{$ulang} tidak ada atau tidak berstatus gagal.");

                return;
            }
            CLI::write("Kiriman #{$ulang} dikembalikan ke antrean.", 'green');
        }

        $rows = $antrean->ambil((int) (CLI::getOption('batas') ?: 100));
        CLI::write($rows ? count($rows) . ' perintah siap dikirim.' : 'Tidak ada yang perlu dikirim.', $rows ? 'white' : 'yellow');

        $kering = (bool) CLI::getOption('dry-run');
        $rekap  = ['sent' => 0, 'pending' => 0, 'failed' => 0, 'skipped' => 0, 'batal' => 0];
        $warna  = ['sent' => 'green', 'pending' => 'red', 'failed' => 'red'];
        $sebut  = ['sent' => 'TERKIRIM', 'pending' => 'DIULANG NANTI', 'failed' => 'GAGAL', 'skipped' => 'DILEWATI', 'batal' => 'BATAL'];

        foreach ($rows as $baris) {
            $label = ($baris['karyawan'] ?? '#' . $baris['employee_id'])
                . ' → ' . $baris['app_nama'] . ' (' . $baris['aksi'] . ')';

            if ($kering) {
                CLI::write('  [dry-run] ' . $label, 'cyan');
                continue;
            }

            $hasil = $antrean->proses($baris);
            $rekap[$hasil['status']]++;
            CLI::write('  ' . $sebut[$hasil['status']] . ' — ' . $label . ($hasil['error'] ? ' :: ' . $hasil['error'] : ''),
                $warna[$hasil['status']] ?? 'yellow');

            // Percobaan yang masih akan diulang tidak dicatat ke ActivityLog —
            // log audit tidak perlu baris berulang untuk satu kejadian.
            if (in_array($hasil['status'], ['sent', 'failed', 'batal'], true)) {
                $akhiran = ['sent' => '', 'failed' => ' — GAGAL', 'batal' => ' — BATAL'][$hasil['status']];
                ActivityLog::write('update', 'app_sync', (string) $baris['id'], $label . $akhiran, [
                    'aksi'       => $baris['aksi'],
                    'aplikasi'   => $baris['app_nama'],
                    'id_lokal'   => $baris['id_lokal'],
                    'last_error' => $hasil['error'],
                    'percobaan'  => $hasil['percobaan'],
                ]);
            }
        }

        if ($kering) return;

        $diberitahu = $antrean->beritahuMasalah();
        if ($rows || $diberitahu) {
            CLI::write("Selesai: {$rekap['sent']} terkirim, {$rekap['pending']} diulang nanti, {$rekap['failed']} gagal, "
                . "{$rekap['skipped']} dilewati, {$rekap['batal']} batal, {$diberitahu} diberitahukan ke admin.", 'white');
        }
    }

    /** Notifikasi dalam aplikasi (dan push) ke semua admin aktif. */
    public static function beritahuAdmin(array $baris, string $judul, string $isi): void
    {
        $admin = OrgRecipients::admins();
        if (! $admin) throw new \RuntimeException('tidak ada admin aktif');

        Notify::send($admin, 0, 'app_sync', 'sync_error', $judul, $isi,
            'employee', (int) $baris['employee_id'], 'people/employees/' . $baris['employee_id']);
    }
}

<?php

namespace App\Commands;

use App\Libraries\EmailNotifier;
use App\Libraries\Notify;
use App\Libraries\OrgRecipients;
use App\Libraries\PantauIntegrasi;
use App\Libraries\PenautanIntegrasi;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Tanya keadaan sinkron OpsJobs, FlowStore, e-Sign, dan peringatkan pemegang
 * hak menu `integrasi` bila terganggu lebih dari 60 menit. Lihat {@see PantauIntegrasi}.
 *
 *   0,5,10,15,20,25,30,35,40,45,50,55 * * * * cd ~/public_html/mic && php spark mic:integrasi-pantau
 */
class IntegrasiPantau extends BaseCommand
{
    protected $group       = 'MIC';
    protected $name        = 'mic:integrasi-pantau';
    protected $description = 'Pantau sinkron OpsJobs, FlowStore, e-Sign dan peringatkan IT';

    public function run(array $params)
    {
        $db    = db_connect();
        $hasil = null;
        PenautanIntegrasi::sendirian($db, static function () use ($db, &$hasil) {
            $hasil = (new PantauIntegrasi($db))->periksa([self::class, 'beritahu']);
        }, 'pantau');
        if ($hasil === null) {
            CLI::write('Pemantauan sebelumnya masih berjalan.', 'yellow');

            return;
        }

        if (! $hasil['sistem']) CLI::write('Belum ada sistem yang kuncinya dipasang.', 'yellow');
        foreach ($hasil['sistem'] as $s => $error) {
            CLI::write(PenautanIntegrasi::SISTEM[$s] . ': ' . ($error === null ? 'menjawab' : 'ERROR ' . $error), $error === null ? 'green' : 'red');
        }
        // Sesudah kuncinya dilepas: server email yang lambat tidak menahan putaran berikutnya.
        $gagal = self::kirimEmail($hasil['kabar']);
        foreach ($hasil['kabar'] as $k) CLI::write('Kabar: ' . $k['judul'], 'yellow');
        if ($gagal) CLI::write($gagal . ' email gagal dikirim (notifikasi dalam aplikasi tetap masuk).', 'red');
    }

    public static function beritahu(string $judul, string $isi): void
    {
        $penerima = self::penerima();
        if (! $penerima) throw new \RuntimeException('tidak ada penerima');
        Notify::send($penerima, 0, 'integrasi', 'pantau', $judul, $isi, null, null, 'integrasi/pemantauan');
    }

    /**
     * Satu email per penerima untuk semua kabar putaran ini.
     *
     * @return int jumlah email yang gagal
     */
    public static function kirimEmail(array $kabar): int
    {
        if (! $kabar) return 0;
        $judul  = count($kabar) === 1 ? $kabar[0]['judul'] : count($kabar) . ' kabar integrasi: ' . $kabar[0]['judul'] . ', dan lainnya';
        $gagal  = 0;
        try {
            $isi    = EmailNotifier::integrasiPantau($kabar, base_url('integrasi/pemantauan'));
            $alamat = db_connect()->table('users')->select('email')->whereIn('id', self::penerima() ?: [0])->get()->getResultArray();
            foreach (array_unique(array_filter(array_column($alamat, 'email'))) as $ke) {
                try {
                    $ok = EmailNotifier::send($ke, $judul, $isi);
                } catch (\Throwable $e) {
                    $ok = false;
                }
                if (! $ok) $gagal++;
            }
        } catch (\Throwable $e) {
            log_message('error', '[pantau] email: ' . $e->getMessage());
            $gagal++;
        }
        if ($gagal) log_message('error', "[pantau] {$gagal} email peringatan gagal dikirim");

        return $gagal;
    }

    /** Pemegang hak menu `integrasi`; bila belum diberikan ke siapa pun, admin sistem. */
    private static function penerima(): array
    {
        return OrgRecipients::orAdmins(OrgRecipients::menuViewers('integrasi'));
    }
}

<?php

namespace App\Commands;

use App\Libraries\Notify;
use App\Libraries\OrgRecipients;
use App\Libraries\PenautanIntegrasi;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Kirim keputusan penautan akun dan tarik daftar akun OpsJobs, FlowStore, e-Sign.
 *
 * Cron tiap 5 menit: keputusan baru langsung dikirim, daftar akun ditarik tiap
 * jam. Sistem yang kuncinya belum dipasang dilewati. Lihat {@see PenautanIntegrasi}.
 *
 *   0,5,10,15,20,25,30,35,40,45,50,55 * * * * cd ~/public_html/mic && php spark mic:integrasi-akun
 */
class IntegrasiAkun extends BaseCommand
{
    protected $group       = 'MIC';
    protected $name        = 'mic:integrasi-akun';
    protected $description = 'Kirim penautan akun dan tarik daftar akun OpsJobs, FlowStore, e-Sign';
    protected $usage       = 'mic:integrasi-akun [--sekarang]';
    protected $options     = ['--sekarang' => 'Abaikan jadwal, kerjakan semuanya sekarang'];

    public function run(array $params)
    {
        $db    = db_connect();
        $hasil = [];
        $paksa = array_key_exists('sekarang', $params) || CLI::getOption('sekarang');
        $jalan = PenautanIntegrasi::sendirian($db, static function () use ($db, $paksa, &$hasil) {
            $hasil = (new PenautanIntegrasi($db))->jalankan((bool) $paksa, [self::class, 'beritahuAdmin']);
        });
        if (! $jalan) {
            CLI::write('Proses sebelumnya masih berjalan.', 'yellow');

            return;
        }
        if (! $hasil) CLI::write('Belum ada sistem yang kuncinya dipasang.', 'yellow');
        foreach ($hasil as $s => $h) {
            CLI::write(PenautanIntegrasi::SISTEM[$s] . ': ' . ($h['error'] !== null ? 'ERROR ' . $h['error'] . '. ' : '')
                . ($h['ditarik'] !== null ? $h['ditarik'] . ' akun ditarik, ' : '') . $h['terkirim'] . ' tautan diterapkan, ' . $h['ditolak'] . ' ditolak',
                $h['error'] !== null ? 'red' : 'green');
        }
    }

    public static function beritahuAdmin(string $judul, string $isi): void
    {
        $admin = OrgRecipients::admins();
        if (! $admin) throw new \RuntimeException('tidak ada admin aktif');
        Notify::send($admin, 0, 'integrasi', 'sync_error', $judul, $isi, null, null, 'integrasi/penautan-akun');
    }
}

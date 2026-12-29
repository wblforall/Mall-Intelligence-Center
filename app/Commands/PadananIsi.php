<?php

namespace App\Commands;

use App\Libraries\PadananIntegrasi;
use App\Libraries\PenautanIntegrasi;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Isi awal padanan departemen dari CSV: sistem;nama lama;cara;departemen tujuan;catatan.
 * Tanpa --jalan hanya memeriksa. Baris yang sudah diputuskan di layar tidak ditimpa.
 */
class PadananIsi extends BaseCommand
{
    protected $group       = 'MIC';
    protected $name        = 'mic:padanan-isi';
    protected $description = 'Isi awal padanan departemen integrasi dari berkas CSV';
    protected $usage       = 'mic:padanan-isi <berkas.csv> [--jalan]';

    public function run(array $params)
    {
        $berkas = $params[0] ?? '';
        if (! is_file($berkas)) { CLI::error('Berkas CSV tidak ditemukan.'); return EXIT_ERROR; }
        $p    = new PadananIntegrasi(db_connect());
        $dept = $p->departemen();
        $id   = array_change_key_case(array_flip($dept));
        $ada  = [];
        foreach ($p->muat() as $b) $ada[$b['sistem'] . '|' . PadananIntegrasi::kunci($b['nama'])] = $b;

        $isi = $salah = []; $lewat = 0;
        $h = fopen($berkas, 'r');
        for ($n = 1; ($r = fgetcsv($h, 0, ';', '"', '')) !== false; $n++) {
            [$sistem, $nama, $cara, $tujuan, $catatan] = array_map('trim', array_pad($r, 5, ''));
            $d = $id[mb_strtolower($tujuan)] ?? null;
            if (! isset(PenautanIntegrasi::SISTEM[$sistem], PadananIntegrasi::CARA[$cara])) $salah[] = "Baris $n: sistem atau cara tidak dikenal";
            elseif ($cara === 'departemen' && ! $d) $salah[] = "Baris $n: departemen \"$tujuan\" tidak ada";
            elseif (($ada[$sistem . '|' . PadananIntegrasi::kunci($nama)]['cara'] ?? null) !== null) $lewat++;
            else $isi[$sistem . '|' . PadananIntegrasi::kunci($nama)] = [$sistem, $nama, $cara, $d, $catatan];
        }
        fclose($h);
        foreach ($salah as $s) CLI::error($s);
        if ($salah) return EXIT_ERROR;
        $jalan = array_key_exists('jalan', $params) || CLI::getOption('jalan') !== null;
        if ($jalan) foreach ($isi as $i) $p->simpan(...[...$i, 0, $dept]);
        $belum = array_diff_key($ada, $isi);
        foreach ($belum as $b) if ($b['cara'] === null) CLI::write('Belum ada di berkas: ' . PenautanIntegrasi::SISTEM[$b['sistem']] . ' ' . PadananIntegrasi::sebut($b['nama']), 'yellow');
        CLI::write(count($isi) . ($jalan ? ' disimpan, ' : ' akan disimpan, ') . $lewat . ' sudah diputuskan.' . ($jalan ? '' : ' Tambahkan --jalan untuk menyimpan.'));
    }
}

<?php

namespace App\Commands;

use App\Libraries\ActivityLog;
use App\Libraries\AppSync;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Tutup akses karyawan yang resign, dari server — untuk saat layar tidak bisa
 * dipakai (mis. dikerjakan IT lewat SSH). Melakukan hal yang sama dengan dua
 * langkah di layar:
 *
 *   1. Users → nonaktifkan akun (`users.is_active = 0`). Sesi web dan token
 *      aplikasi HP sudah memeriksa status ini tiap permintaan, jadi akses
 *      langsung putus.
 *   2. Data Karyawan → status `resign`, yang mengantrekan pencabutan akses di
 *      aplikasi tertaut (AppSync). Akses yang belum tertaut dilaporkan untuk
 *      dicabut manual.
 *
 *   php spark mic:resign <email>                      — hanya menampilkan
 *   php spark mic:resign <email> --ya --oleh <email>  — menjalankan
 *
 * Kunci pencarian sengaja EMAIL (unik), bukan nama: salah orang di sini
 * berarti mematikan akses orang lain.
 */
class Resign extends BaseCommand
{
    protected $group       = 'MIC';
    protected $name        = 'mic:resign';
    protected $description = 'Nonaktifkan akun + tandai karyawan resign + antrekan pencabutan akses aplikasi lain.';
    protected $usage       = 'mic:resign <email> [--ya] [--oleh <email pelaku>]  |  mic:resign --karyawan <id> [--ya] [--oleh <email>]';
    protected $arguments   = ['email' => 'Email akun MIC karyawan yang resign'];
    protected $options     = [
        '--ya'   => 'Jalankan sungguhan (tanpa ini hanya menampilkan)',
        '--oleh' => 'Email akun MIC yang bertanggung jawab (untuk Activity Log)',
        '--karyawan' => 'ID karyawan, untuk karyawan yang tidak punya akun (email tidak perlu)',
    ];

    public function run(array $params)
    {
        $email = strtolower(trim((string) ($params[0] ?? '')));
        $idKar = (int) CLI::getOption('karyawan');
        $db    = db_connect();

        if ($idKar > 0) {
            // Karyawan tanpa akun (mis. staf lapangan): cukup tandai resign + antre pencabutan.
            $emp = $db->table('employees')->where('id', $idKar)->get()->getRowArray();
            if (! $emp) {
                CLI::error("Tidak ada karyawan #{$idKar}.");
                return EXIT_ERROR;
            }
            $u = ! empty($emp['user_id']) ? $db->table('users')->where('id', $emp['user_id'])->get()->getRowArray() : null;
            if ($u && ($u['role'] ?? '') === 'admin') {
                CLI::error('Akun admin tidak diproses lewat perintah ini.');
                return EXIT_ERROR;
            }
        } else {
            if ($email === '') {
                CLI::error('Sebutkan email akunnya, atau --karyawan <id> untuk karyawan tanpa akun.');
                return EXIT_ERROR;
            }
            $u = $db->table('users')->where('LOWER(email)', $email)->get()->getRowArray();
            if (! $u) {
                CLI::error("Tidak ada akun dengan email {$email}.");
                return EXIT_ERROR;
            }
            if (($u['role'] ?? '') === 'admin') {
                CLI::error('Akun admin tidak diproses lewat perintah ini.');
                return EXIT_ERROR;
            }
            $emp = $db->table('employees')->where('user_id', $u['id'])->get()->getRowArray();
        }

        CLI::write('Akun     : ' . ($u ? "#{$u['id']} {$u['name']} ({$u['email']}) — " . ($u['is_active'] ? 'aktif' : 'sudah nonaktif') : '(tidak punya akun)'));
        CLI::write('Karyawan : ' . ($emp ? "#{$emp['id']} {$emp['nama']} — status {$emp['status']}" : '(tidak tertaut data karyawan)'));

        if (! CLI::getOption('ya')) {
            CLI::write('Belum dijalankan. Tambahkan --ya untuk menonaktifkan.', 'yellow');
            return EXIT_SUCCESS;
        }

        $oleh = strtolower(trim((string) CLI::getOption('oleh')));
        if ($oleh !== '') {
            $pelaku = $db->table('users')->select('id')->where('LOWER(email)', $oleh)->get()->getRowArray();
            if (! $pelaku) {
                CLI::error("Pelaku {$oleh} tidak ditemukan.");
                return EXIT_ERROR;
            }
            ActivityLog::sebagai((int) $pelaku['id']);
        }

        $now = date('Y-m-d H:i:s');
        if ($u && $u['is_active']) {
            $db->table('users')->where('id', $u['id'])->update(['is_active' => 0, 'perms_changed_at' => $now]);
            ActivityLog::captureBefore(['is_active' => 'Aktif']);
            ActivityLog::captureAfter(['is_active' => 'Nonaktif']);
            ActivityLog::write('update', 'user', (string) $u['id'], $u['name'], ['alasan' => 'resign']);
            CLI::write('Akun dinonaktifkan.', 'green');
        }

        if ($emp && $emp['status'] === 'aktif') {
            $db->table('employees')->where('id', $emp['id'])->update(['status' => 'resign']);
            ActivityLog::captureBefore(['status' => 'aktif']);
            ActivityLog::captureAfter(['status' => 'resign']);
            ActivityLog::write('update', 'employee', (string) $emp['id'], $emp['nama']);
            $h = AppSync::antreSemuaAplikasi((int) $emp['id'], AppSync::AKSI_NONAKTIFKAN, 'status di MIC berubah menjadi resign');
            CLI::write("Karyawan ditandai resign. Pencabutan diantrekan: {$h['diantre']} aplikasi.", 'green');
            if ($h['tanpa_tautan'] > 0) {
                CLI::write("PERHATIAN: {$h['tanpa_tautan']} akses aplikasi belum tertaut — cabut manual.", 'yellow');
            }
        }

        return EXIT_SUCCESS;
    }
}

<?php

namespace App\Commands;

use App\Libraries\ActivityLog;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Beri hak menu PER ORANG ke beberapa akun sekaligus, dari server.
 *
 *   php spark mic:beri-menu budget_dept a@x.com,b@y.com --hak lihat,ubah            — hanya menampilkan
 *   php spark mic:beri-menu budget_dept a@x.com,b@y.com --hak lihat,ubah --ya --oleh admin@x.com
 *
 * Hak yang sudah ada hanya DITAMBAH, tidak pernah dikurangi. Penerima diminta
 * login ulang (perms_changed_at) agar haknya terbaca. Kunci = email, bukan nama.
 */
class BeriMenu extends BaseCommand
{
    protected $group       = 'MIC';
    protected $name        = 'mic:beri-menu';
    protected $description = 'Beri hak menu per orang ke daftar email.';
    protected $usage       = 'mic:beri-menu <menu_key> <email,email,...> --hak lihat[,ubah][,setujui] [--ya] [--oleh <email>]';

    private const HAK = ['lihat' => 'can_view', 'ubah' => 'can_edit', 'setujui' => 'can_approve'];

    public function run(array $params)
    {
        $menu   = (string) ($params[0] ?? '');
        $emails = array_filter(array_map(fn ($e) => strtolower(trim($e)), explode(',', (string) ($params[1] ?? ''))));
        if (! isset(\App\Libraries\SectionConfig::MENU_LABELS[$menu]) || ! $emails) {
            CLI::error('Pakai: ' . $this->usage);
            return EXIT_ERROR;
        }
        $kolom = [];
        foreach (explode(',', (string) CLI::getOption('hak')) as $h) {
            if (! isset(self::HAK[trim($h)])) { CLI::error("Hak tidak dikenal: {$h}"); return EXIT_ERROR; }
            $kolom[] = self::HAK[trim($h)];
        }
        $jalan = (bool) CLI::getOption('ya');
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        if ($jalan && ($oleh = strtolower(trim((string) CLI::getOption('oleh'))))) {
            $p = $db->table('users')->select('id')->where('LOWER(email)', $oleh)->get()->getRowArray();
            if (! $p) { CLI::error("Pelaku {$oleh} tidak ditemukan."); return EXIT_ERROR; }
            ActivityLog::sebagai((int) $p['id']);
        }

        foreach ($emails as $email) {
            $u = $db->table('users')->select('id, name, is_active')->where('LOWER(email)', $email)->get()->getRowArray();
            if (! $u || ! $u['is_active']) { CLI::write("LEWATI {$email}: " . ($u ? 'akun nonaktif' : 'tidak ada'), 'yellow'); continue; }
            $ada = $db->table('user_menu_access')->where('user_id', $u['id'])->where('menu_key', $menu)->get()->getRowArray();
            $kurang = array_filter($kolom, fn ($k) => empty($ada[$k]));
            if (! $kurang) { CLI::write("sudah punya: {$u['name']}"); continue; }
            if (! $jalan) { CLI::write("akan diberi: {$u['name']}"); continue; }
            $set = array_fill_keys($kurang, 1) + ['updated_at' => $now];
            if ($ada) {
                $db->table('user_menu_access')->where('id', $ada['id'])->update($set);
            } else {
                $db->table('user_menu_access')->insert($set + ['user_id' => $u['id'], 'menu_key' => $menu, 'created_at' => $now]);
            }
            $db->table('users')->where('id', $u['id'])->update(['perms_changed_at' => $now]);
            ActivityLog::write('update', 'user_menu_access', (string) $u['id'], $u['name'], ['menu' => $menu, 'diberi' => array_values($kurang)]);
            CLI::write("diberi: {$u['name']}", 'green');
        }
        if (! $jalan) CLI::write('Belum dijalankan. Tambahkan --ya.', 'yellow');
        return EXIT_SUCCESS;
    }
}

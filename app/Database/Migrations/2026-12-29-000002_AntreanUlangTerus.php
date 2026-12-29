<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Antrean kiriman ke aplikasi lain diulang terus dengan jeda makin panjang.
 *
 * `coba_lagi_pada`  — kapan boleh dicoba berikutnya (NULL = sekarang).
 * `diberitahu_pada` — kapan admin diberi tahu bahwa kiriman ini macet/gagal,
 *                     supaya satu kiriman hanya memberi satu notifikasi.
 * `attempts`        — dilebarkan: TINYINT (maks 255) habis dalam ±10 hari
 *                     bila tujuan mati dan kiriman diulang tiap jam.
 * status `batal`    — ada perintah lebih baru untuk akun yang sama, jadi
 *                     perintah lama tidak dikirim lagi.
 */
class AntreanUlangTerus extends Migration
{
    public function up()
    {
        $t = 'app_sync_queue';
        if (! $this->db->fieldExists('coba_lagi_pada', $t)) {
            $this->forge->addColumn($t, [
                'coba_lagi_pada'  => ['type' => 'DATETIME', 'null' => true, 'after' => 'last_error'],
                'diberitahu_pada' => ['type' => 'DATETIME', 'null' => true, 'after' => 'coba_lagi_pada'],
            ]);
        }
        $this->forge->modifyColumn($t, [
            'attempts' => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'null' => false],
            'status'   => ['type' => 'ENUM', 'constraint' => ['pending', 'sent', 'failed', 'skipped', 'batal'],
                'default' => 'pending', 'null' => false],
        ]);
    }

    public function down()
    {
        $t = 'app_sync_queue';
        $this->db->table($t)->where('status', 'batal')->update(['status' => 'failed']);
        $this->db->table($t)->where('attempts >', 255)->update(['attempts' => 255]);
        $this->forge->modifyColumn($t, [
            'attempts' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 0, 'null' => false],
            'status'   => ['type' => 'ENUM', 'constraint' => ['pending', 'sent', 'failed', 'skipped'],
                'default' => 'pending', 'null' => false],
        ]);
        foreach (['coba_lagi_pada', 'diberitahu_pada'] as $k) {
            if ($this->db->fieldExists($k, $t)) $this->forge->dropColumn($t, $k);
        }
    }
}

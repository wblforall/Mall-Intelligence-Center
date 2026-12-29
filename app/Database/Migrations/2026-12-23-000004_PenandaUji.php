<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Penanda data uji (akun uji devmic). Karyawan, jabatan, dan departemen
 * bertanda uji = 1 tidak digambar di bagan Struktur Organisasi; akunnya
 * tetap bisa login dan dipakai menguji seperti biasa.
 */
class PenandaUji extends Migration
{
    private const TABEL = ['employees', 'jabatans', 'departments'];

    public function up()
    {
        foreach (self::TABEL as $t) {
            if (! $this->db->fieldExists('uji', $t)) {
                $this->forge->addColumn($t, [
                    'uji' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'null' => false,
                        'comment' => '1 = data uji, tidak tampil di bagan struktur'],
                ]);
            }
        }
    }

    public function down()
    {
        foreach (self::TABEL as $t) {
            if ($this->db->fieldExists('uji', $t)) $this->forge->dropColumn($t, 'uji');
        }
    }
}

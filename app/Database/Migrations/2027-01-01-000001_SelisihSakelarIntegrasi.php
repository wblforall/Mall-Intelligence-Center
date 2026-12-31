<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Integrasi tahap 4 dan 5.
 *
 * integrasi_selisih        — tanda "sudah diperiksa" per akun. Sidiknya mengikat tanda itu ke isi
 *                            selisih yang dilihat; isinya berubah = belum diperiksa lagi.
 * integrasi_sakelar        — Mati, Uji, Nyala per sistem. Tidak ada baris = Uji (keadaan sekarang).
 * integrasi_pantau.siap_nyala — diakui sendiri oleh sistem itu lewat jalur status.
 */
class SelisihSakelarIntegrasi extends Migration
{
    public function up()
    {
        $waktu = ['type' => 'DATETIME', 'null' => true];
        $oleh  = ['type' => 'INT', 'unsigned' => true, 'null' => true];

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'sistem'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'akun_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'sidik'          => ['type' => 'CHAR', 'constraint' => 64],
            'diperiksa_oleh' => $oleh,
            'diperiksa_pada' => $waktu,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['sistem', 'akun_id']);
        $this->forge->createTable('integrasi_selisih', true);

        $this->forge->addField([
            'sistem'      => ['type' => 'VARCHAR', 'constraint' => 20],
            'status'      => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'uji', 'comment' => 'mati, uji, nyala'],
            'jadwal'      => $waktu,
            'alasan'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'diubah_oleh' => $oleh,
            'diubah_pada' => $waktu,
        ]);
        $this->forge->addKey('sistem', true);
        $this->forge->createTable('integrasi_sakelar', true);

        if (! $this->db->fieldExists('siap_nyala', 'integrasi_pantau')) {
            $this->forge->addColumn('integrasi_pantau', ['siap_nyala' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0]]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('integrasi_selisih', true);
        $this->forge->dropTable('integrasi_sakelar', true);
        $this->forge->dropColumn('integrasi_pantau', 'siap_nyala');
    }
}

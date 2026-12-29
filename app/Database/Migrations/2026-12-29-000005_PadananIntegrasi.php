<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Padanan nama departemen lama di OpsJobs, FlowStore, e-Sign ke struktur One WBL
 * (integrasi tahap 3). Hanya KEPUTUSAN; belum mengubah apa pun di sistem lain.
 */
class PadananIntegrasi extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'sistem'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'nama_lama'       => ['type' => 'VARCHAR', 'constraint' => 190, 'default' => '', 'comment' => "'' = akun tanpa departemen"],
            'cara'            => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'comment' => 'departemen, orang, tetap; NULL = belum diputuskan'],
            'dept_id'         => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'catatan'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'diputuskan_oleh' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'diputuskan_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['sistem', 'nama_lama']);
        $this->forge->createTable('integrasi_padanan', true);
    }

    public function down()
    {
        $this->forge->dropTable('integrasi_padanan', true);
    }
}

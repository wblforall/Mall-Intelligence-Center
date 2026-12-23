<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Struktur 2027: satu orang bisa merangkap jabatan kedua (mis. GM yang memegang dua jalur).
 * jabatans.dirangkap_oleh = id karyawan perangkap; dipakai bila kursi tidak punya pemegang tetap.
 */
class JabatanRangkap extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('dirangkap_oleh', 'jabatans')) {
            $this->forge->addColumn('jabatans', [
                'dirangkap_oleh' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'parent_jabatan_id',
                    'comment' => 'employees.id yang merangkap kursi ini (bila tidak ada pemegang tetap)'],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('dirangkap_oleh', 'jabatans')) {
            $this->forge->dropColumn('jabatans', 'dirangkap_oleh');
        }
    }
}

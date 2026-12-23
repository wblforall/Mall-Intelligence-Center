<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Struktur 2027: sub-departemen. departments.induk_id = departemen induk
 * (mis. CCD & VM bagian dari Event & Promotion). Nama departemen tidak diubah
 * karena sebagian kode mengenali departemen dari namanya.
 */
class DeptInduk extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('induk_id', 'departments')) {
            $this->forge->addColumn('departments', [
                'induk_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'division_id',
                    'comment' => 'departments.id induk bila departemen ini sub-departemen'],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('induk_id', 'departments')) {
            $this->forge->dropColumn('departments', 'induk_id');
        }
    }
}

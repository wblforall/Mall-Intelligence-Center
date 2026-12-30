<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pemantauan AI — token pengganti yang MENUNGGU persetujuan.
 *
 * Endpoint enroll tidak memakai kunci. Dulu siapa pun yang tahu machine_id
 * laptop yang sudah disetujui bisa meminta token baru atas namanya, dan token
 * laptop aslinya langsung mati. Kini token pengganti disimpan di sini; token
 * lama tetap berlaku sampai IT menekan "Setujui token baru".
 */
class AiDeviceTokenMenunggu extends Migration
{
    public function up()
    {
        $this->forge->addColumn('ai_devices', [
            'token_hash_baru' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true, 'after' => 'token_hash'],
            'token_baru_at'   => ['type' => 'DATETIME', 'null' => true, 'after' => 'token_hash_baru'],
            'token_baru_asal' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true, 'after' => 'token_baru_at'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('ai_devices', ['token_hash_baru', 'token_baru_at', 'token_baru_asal']);
    }
}

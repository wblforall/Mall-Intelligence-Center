<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Penautan akun OpsJobs, FlowStore, e-Sign ke karyawan (integrasi tahap 2).
 *
 * integrasi_sistem — keadaan hubungan per sistem (kapan ditarik, sejak kapan gagal).
 * integrasi_akun   — SALINAN daftar akun tiap sistem; boleh ditimpa kapan saja.
 * integrasi_tautan — KEPUTUSAN, sumber kebenaran, sekaligus antrean kirimnya.
 *                    Satu baris per akun; satu karyawan paling banyak satu akun
 *                    per sistem (dijaga kunci unik).
 */
class PenautanAkunIntegrasi extends Migration
{
    public function up()
    {
        $waktu = ['type' => 'DATETIME', 'null' => true];
        $teks  = static fn (int $n) => ['type' => 'VARCHAR', 'constraint' => $n, 'null' => true];

        $this->forge->addField([
            'sistem'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'ditarik_pada'    => $waktu,                                   // tarikan terakhir yang berhasil
            'tarik_lagi_pada' => $waktu,
            'kirim_gagal'     => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'kirim_lagi_pada' => $waktu,
            'gagal_sejak'     => $waktu,
            'diberitahu_pada' => $waktu,
            'error'           => $teks(255),
        ]);
        $this->forge->addKey('sistem', true);
        $this->forge->createTable('integrasi_sistem', true);

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'sistem'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'akun_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'nama'           => $teks(190),
            'nama_pengguna'  => $teks(190),
            'email'          => $teks(190),
            'peran'          => $teks(120),
            'departemen'     => $teks(190),
            'gedung'         => ['type' => 'TEXT', 'null' => true],
            'aktif'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'login_terakhir' => $waktu,
            'ada'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1, 'comment' => '0 = tidak ada lagi di daftar terakhir'],
            'versi_di_sana'  => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['sistem', 'akun_id']);
        $this->forge->createTable('integrasi_akun', true);

        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'sistem'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'akun_id'         => ['type' => 'BIGINT', 'unsigned' => true],
            'keputusan'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'comment' => 'karyawan, bukan_karyawan, minta_tutup; NULL = dilepas'],
            'karyawan_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'catatan'         => $teks(255),
            'tautan_versi'    => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'lepas_dulu'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'comment' => '1 = pemilik lama di sistem itu dilepas sebelum yang baru dikirim'],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'menunggu', 'comment' => 'menunggu, diterapkan, ditolak'],
            'kode'            => $teks(40),                                // kode penolakan dari sistem itu
            'alasan'          => $teks(255),
            'dikirim_pada'    => $waktu,
            'diputuskan_oleh' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'diputuskan_pada' => $waktu,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['sistem', 'akun_id']);
        $this->forge->addUniqueKey(['sistem', 'karyawan_id']);
        $this->forge->addKey('karyawan_id');
        $this->forge->createTable('integrasi_tautan', true);
    }

    public function down()
    {
        foreach (['integrasi_tautan', 'integrasi_akun', 'integrasi_sistem'] as $t) $this->forge->dropTable($t, true);
    }
}

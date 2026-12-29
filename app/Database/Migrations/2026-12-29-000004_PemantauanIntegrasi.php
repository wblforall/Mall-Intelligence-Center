<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pemantauan sinkron OpsJobs, FlowStore, e-Sign (KONTRAK-PEMANTAUAN.md).
 *
 * integrasi_pantau   — jawaban status terakhir tiap sistem.
 * integrasi_kejadian — satu baris per gangguan yang sudah diperingatkan;
 *                      `selesai_pada` NULL = belum pulih.
 *
 * integrasi_tautan.antre_sejak — sejak kapan keputusan menunggu dikirim.
 * `diputuskan_pada` tidak bisa dipakai: keputusan lama bisa masuk antrean lagi.
 * integrasi_sistem.diberitahu_pada dibuang: peringatannya sekarang dari sini.
 */
class PemantauanIntegrasi extends Migration
{
    public function up()
    {
        $waktu = ['type' => 'DATETIME', 'null' => true];
        $teks  = static fn (int $n) => ['type' => 'VARCHAR', 'constraint' => $n, 'null' => true];

        $this->forge->addField([
            'sistem'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'dipantau_sejak'  => $waktu,
            'diperiksa_pada'  => $waktu,
            'menjawab_pada'   => $waktu,                                   // jawaban sah terakhir
            'menjawab_sejak'  => $waktu,                                   // NULL = pemeriksaan terakhir tidak dijawab
            'berjalan_sejak'  => $waktu,                                   // NULL = sinkron di sana mati / belum dipasang
            'error'           => $teks(255),
            'keadaan'         => $teks(20),
            'sukses_terakhir' => $waktu,
            'coba_terakhir'   => $waktu,
            'hasil_terakhir'  => $teks(20),
            'pesan'           => $teks(255),
            'jumlah_aktif'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addKey('sistem', true);
        $this->forge->createTable('integrasi_pantau', true);

        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'sistem'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'jenis'           => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'jawaban, data, kiriman'],
            'mulai_pada'      => $waktu,                                   // sejak kapan gangguannya, bukan kapan diperingatkan
            'keterangan'      => $teks(500),
            'diberitahu_pada' => $waktu,                                   // peringatan terakhir
            'jumlah_kabar'    => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'selesai_pada'    => $waktu,
            'akhir'           => ['type' => 'VARCHAR', 'constraint' => 12, 'null' => true, 'comment' => 'pulih, dihentikan'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['sistem', 'jenis', 'selesai_pada']);
        $this->forge->createTable('integrasi_kejadian', true);

        if (! $this->db->fieldExists('antre_sejak', 'integrasi_tautan')) {
            $this->forge->addColumn('integrasi_tautan', ['antre_sejak' => $waktu + ['after' => 'alasan']]);
            $this->db->query('UPDATE ' . $this->db->prefixTable('integrasi_tautan') . ' SET antre_sejak = diputuskan_pada');
        }
        if ($this->db->fieldExists('diberitahu_pada', 'integrasi_sistem')) $this->forge->dropColumn('integrasi_sistem', 'diberitahu_pada');
    }

    public function down()
    {
        $this->forge->addColumn('integrasi_sistem', ['diberitahu_pada' => ['type' => 'DATETIME', 'null' => true, 'after' => 'gagal_sejak']]);
        $this->forge->dropColumn('integrasi_tautan', 'antre_sejak');
        foreach (['integrasi_kejadian', 'integrasi_pantau'] as $t) $this->forge->dropTable($t, true);
    }
}

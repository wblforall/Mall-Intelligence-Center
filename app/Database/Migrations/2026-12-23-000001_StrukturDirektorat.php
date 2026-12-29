<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Kerangka struktur organisasi 2027 (skema saja, tanpa data orang):
 *  - tabel `direktorats` (puncak: direktur);
 *  - divisions.direktorat_id, divisions.urutan, divisions.aktif — divisi = jalur GM;
 *  - jabatans.direktorat_id — untuk jabatan yang langsung di bawah direktur (Direktur, GM, Corp Secretary, dsb.);
 *  - employees.tanggal_masuk boleh kosong (pimpinan yang datanya belum ada di HRIS);
 *  - level jabatan jadi 9 tingkat (keputusan pemilik 23 Des 2026):
 *      G1 Direktur Utama · G2 Direktur · G3 General Manager · G4 Deputy GM / Head · G5 Senior Manager ·
 *      G6 Manager · G7 Assistant Manager · G8 Supervisor / Koordinator · G9 Staff (termasuk non-staff).
 *    Jabatan lama G2..G8 digeser +1 (sekali saja, ditandai oleh kolom `pendukung`).
 *  - jabatans.pendukung = jabatan di luar garis komando (Sekretaris, Advisor, Asst Director, Corp Secretary):
 *    diberi level sesuai bobot tetapi tidak pernah dianggap atasan/penyetuju. Sekretaris → G8.
 * Atasan & penyetuju ditentukan pohon jabatan (parent_jabatan_id), bukan angka level.
 * Isi struktur dan penempatan orang dijalankan terpisah di server (repo ini publik).
 */
class StrukturDirektorat extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('direktorats')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'nama'       => ['type' => 'VARCHAR', 'constraint' => 150],
                'urutan'     => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
                'aktif'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('direktorats');
        }

        $kolomDivisi = [];
        if (! $this->db->fieldExists('direktorat_id', 'divisions')) {
            $kolomDivisi['direktorat_id'] = ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'id'];
        }
        if (! $this->db->fieldExists('urutan', 'divisions')) {
            $kolomDivisi['urutan'] = ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0];
        }
        if (! $this->db->fieldExists('aktif', 'divisions')) {
            $kolomDivisi['aktif'] = ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1];
        }
        if ($kolomDivisi) {
            $this->forge->addColumn('divisions', $kolomDivisi);
        }

        if (! $this->db->fieldExists('direktorat_id', 'jabatans')) {
            $this->forge->addColumn('jabatans', [
                'direktorat_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'division_id'],
            ]);
        }

        if (! $this->db->fieldExists('pendukung', 'jabatans')) {
            $this->forge->addColumn('jabatans', [
                'pendukung' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'grade'],
            ]);
            // Penomoran ulang ke 9 level — hanya sekali (kolom pendukung baru saja dibuat).
            $this->db->query('UPDATE jabatans SET grade = grade + 1 WHERE grade >= 2');
            $this->db->query("UPDATE jabatans SET pendukung = 1, grade = 8 WHERE nama LIKE 'Sekretaris%'");
            $this->db->query("ALTER TABLE jabatans MODIFY grade TINYINT UNSIGNED NOT NULL DEFAULT 6
                COMMENT '1 Dirut, 2 Direktur, 3 GM, 4 Deputy GM/Head, 5 Sr Manager, 6 Manager, 7 Asst Manager, 8 Supervisor, 9 Staff'");
        }

        $this->forge->modifyColumn('employees', [
            'tanggal_masuk' => ['name' => 'tanggal_masuk', 'type' => 'DATE', 'null' => true],
        ]);
    }

    public function down()
    {
        if ($this->db->fieldExists('pendukung', 'jabatans')) {
            $this->db->query('UPDATE jabatans SET grade = grade - 1 WHERE grade >= 3');
            $this->forge->dropColumn('jabatans', 'pendukung');
        }
        if ($this->db->fieldExists('direktorat_id', 'jabatans')) {
            $this->forge->dropColumn('jabatans', 'direktorat_id');
        }
        foreach (['direktorat_id', 'urutan', 'aktif'] as $k) {
            if ($this->db->fieldExists($k, 'divisions')) {
                $this->forge->dropColumn('divisions', $k);
            }
        }
        $this->forge->dropTable('direktorats', true);
        // tanggal_masuk tidak dikembalikan ke NOT NULL: bisa gagal bila sudah ada baris kosong.
    }
}

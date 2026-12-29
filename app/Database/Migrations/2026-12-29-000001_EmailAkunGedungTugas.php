<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Integrasi 4 sistem, tahap 0: email akun dan gedung tugas per karyawan.
 *
 * `email_akun`   — satu email resmi untuk login di semua sistem, terpisah dari
 *                  email pribadi dan email kerja. Unik; kosong = NULL.
 * `gedung_tugas` — JSON daftar kode gedung. ["*"] = semua gedung (dipilih
 *                  sengaja), NULL = belum ditentukan (BUKAN semua).
 *
 * Keduanya sengaja TIDAK diisi otomatis dari kolom lain: aturan memilih email
 * belum diputuskan, dan tidak ada bawaan gedung menurut departemen.
 */
class EmailAkunGedungTugas extends Migration
{
    private const GEDUNG = [
        'EWALK'     => 'E-Walk',
        'PENTACITY' => 'Pentacity',
        'RUBY'      => 'Ruby Tower',
        'AEROPOLIS' => 'Aeropolis Tower',
        'RUKO'      => 'Ruko',
        'PAMTOWER'  => 'PAM Tower',
    ];

    public function up()
    {
        if (! $this->db->fieldExists('email_akun', 'employees')) {
            $this->forge->addColumn('employees', [
                'email_akun' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'after' => 'email_kerja',
                    'comment' => 'Email resmi untuk login di semua sistem'],
            ]);
            $this->db->query('ALTER TABLE ' . $this->db->prefixTable('employees') . ' ADD UNIQUE KEY employees_email_akun (email_akun)');
        }
        if (! $this->db->fieldExists('gedung_tugas', 'employees')) {
            $this->forge->addColumn('employees', [
                'gedung_tugas' => ['type' => 'TEXT', 'null' => true, 'after' => 'project',
                    'comment' => 'JSON daftar kode gedung; ["*"] = semua, NULL = belum ditentukan'],
            ]);
        }

        if (! $this->db->tableExists('gedung_referensi')) {
            $this->forge->addField([
                'kode'   => ['type' => 'VARCHAR', 'constraint' => 20],
                'nama'   => ['type' => 'VARCHAR', 'constraint' => 60],
                'urutan' => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
                'aktif'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            ]);
            $this->forge->addKey('kode', true);
            $this->forge->createTable('gedung_referensi');

            $baris = [];
            foreach (array_keys(self::GEDUNG) as $i => $kode) {
                $baris[] = ['kode' => $kode, 'nama' => self::GEDUNG[$kode], 'urutan' => ($i + 1) * 10, 'aktif' => 1];
            }
            $this->db->table('gedung_referensi')->insertBatch($baris);
        }
    }

    public function down()
    {
        $this->forge->dropTable('gedung_referensi', true);
        foreach (['email_akun', 'gedung_tugas'] as $k) {
            if ($this->db->fieldExists($k, 'employees')) $this->forge->dropColumn('employees', $k);
        }
    }
}

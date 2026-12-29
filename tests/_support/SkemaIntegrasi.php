<?php

namespace Tests\Support;

/** Tabel SQLite seperlunya untuk tes integrasi karyawan. Semua data karangan. */
class SkemaIntegrasi
{
    public static function buat($db): void
    {
        $p = $db->DBPrefix;
        foreach ([
            "{$p}divisions (id INTEGER PRIMARY KEY, nama TEXT)",
            "{$p}departments (id INTEGER PRIMARY KEY, name TEXT, division_id INT)",
            "{$p}jabatans (id INTEGER PRIMARY KEY, nama TEXT, grade INT, dept_id INT)",
            "{$p}users (id INTEGER PRIMARY KEY, email TEXT, is_active INT DEFAULT 1, role TEXT)",
            "{$p}employees (id INTEGER PRIMARY KEY, nik TEXT, nama TEXT, email TEXT, email_kerja TEXT,
                email_akun TEXT UNIQUE, gedung_tugas TEXT, status TEXT DEFAULT 'aktif', dept_id INT, division_id INT,
                jabatan TEXT, jabatan_id INT, atasan_id INT, user_id INT, nik_ktp TEXT, uji INT DEFAULT 0,
                created_at TEXT, updated_at TEXT)",
            "{$p}apps (id INTEGER PRIMARY KEY, kode TEXT, nama TEXT)",
            "{$p}app_sync_queue (id INTEGER PRIMARY KEY AUTOINCREMENT, app_id INT, employee_id INT, id_lokal TEXT,
                aksi TEXT, alasan TEXT, status TEXT DEFAULT 'pending', attempts INT DEFAULT 0, last_error TEXT,
                coba_lagi_pada TEXT, diberitahu_pada TEXT, created_at TEXT, sent_at TEXT)",
        ] as $t) {
            $db->query('DROP TABLE IF EXISTS ' . strtok($t, ' '));
            $db->query('CREATE TABLE ' . $t);
        }
        $db->table('divisions')->insertBatch([['id' => 1, 'nama' => 'Divisi Satu'], ['id' => 2, 'nama' => 'Divisi Dua']]);
        $db->table('departments')->insert(['id' => 10, 'name' => 'Dept Contoh', 'division_id' => 1]);
        $db->table('jabatans')->insertBatch([
            ['id' => 100, 'nama' => 'Direktur Utama', 'grade' => 1, 'dept_id' => null],
            ['id' => 101, 'nama' => 'Staff Contoh', 'grade' => 9, 'dept_id' => 10],
        ]);
    }

    public static function karyawan($db, array $isi): void
    {
        $db->table('employees')->insert($isi + ['nama' => 'Contoh ' . $isi['id'], 'updated_at' => '2026-12-29 09:00:00']);
    }

    /** Koneksi SQLite di memori, terpisah dari basis data mana pun. */
    public static function koneksi()
    {
        return \Config\Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true], false);
    }
}

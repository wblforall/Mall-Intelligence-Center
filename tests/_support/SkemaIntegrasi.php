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
            "{$p}departments (id INTEGER PRIMARY KEY, name TEXT, division_id INT, uji INT DEFAULT 0)",
            "{$p}jabatans (id INTEGER PRIMARY KEY, nama TEXT, grade INT, dept_id INT)",
            "{$p}users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, is_active INT DEFAULT 1, role TEXT)",
            "{$p}employees (id INTEGER PRIMARY KEY, nik TEXT, nama TEXT, email TEXT, email_kerja TEXT,
                email_akun TEXT UNIQUE, gedung_tugas TEXT, status TEXT DEFAULT 'aktif', dept_id INT, division_id INT,
                jabatan TEXT, jabatan_id INT, atasan_id INT, user_id INT, nik_ktp TEXT, uji INT DEFAULT 0,
                created_at TEXT, updated_at TEXT)",
            "{$p}apps (id INTEGER PRIMARY KEY, kode TEXT, nama TEXT)",
            "{$p}app_sync_queue (id INTEGER PRIMARY KEY AUTOINCREMENT, app_id INT, employee_id INT, id_lokal TEXT,
                aksi TEXT, alasan TEXT, status TEXT DEFAULT 'pending', attempts INT DEFAULT 0, last_error TEXT,
                coba_lagi_pada TEXT, diberitahu_pada TEXT, created_at TEXT, sent_at TEXT)",
            "{$p}integrasi_sistem (sistem TEXT PRIMARY KEY, ditarik_pada TEXT, tarik_lagi_pada TEXT, kirim_gagal INT DEFAULT 0,
                kirim_lagi_pada TEXT, gagal_sejak TEXT, error TEXT)",
            "{$p}integrasi_pantau (sistem TEXT PRIMARY KEY, dipantau_sejak TEXT, diperiksa_pada TEXT, menjawab_pada TEXT, menjawab_sejak TEXT,
                berjalan_sejak TEXT, error TEXT, keadaan TEXT, sukses_terakhir TEXT, coba_terakhir TEXT, hasil_terakhir TEXT, pesan TEXT, jumlah_aktif INT, siap_nyala INT DEFAULT 0)",
            "{$p}integrasi_kejadian (id INTEGER PRIMARY KEY AUTOINCREMENT, sistem TEXT, jenis TEXT, mulai_pada TEXT, keterangan TEXT,
                diberitahu_pada TEXT, jumlah_kabar INT DEFAULT 1, selesai_pada TEXT, akhir TEXT)",
            "{$p}integrasi_akun (id INTEGER PRIMARY KEY AUTOINCREMENT, sistem TEXT, akun_id INT, nama TEXT, nama_pengguna TEXT, email TEXT,
                peran TEXT, departemen TEXT, gedung TEXT, aktif INT DEFAULT 1, login_terakhir TEXT, ada INT DEFAULT 1,
                versi_di_sana INT DEFAULT 0, UNIQUE (sistem, akun_id))",
            "{$p}integrasi_tautan (id INTEGER PRIMARY KEY AUTOINCREMENT, sistem TEXT, akun_id INT, keputusan TEXT, karyawan_id INT, catatan TEXT,
                tautan_versi INT DEFAULT 0, lepas_dulu INT DEFAULT 0, status TEXT DEFAULT 'menunggu', kode TEXT, alasan TEXT, antre_sejak TEXT, dikirim_pada TEXT,
                diputuskan_oleh INT, diputuskan_pada TEXT, UNIQUE (sistem, akun_id), UNIQUE (sistem, karyawan_id))",
            "{$p}integrasi_padanan (id INTEGER PRIMARY KEY AUTOINCREMENT, sistem TEXT, nama_lama TEXT DEFAULT '', cara TEXT, dept_id INT, catatan TEXT,
                diputuskan_oleh INT, diputuskan_pada TEXT, UNIQUE (sistem, nama_lama))",
            "{$p}integrasi_selisih (id INTEGER PRIMARY KEY AUTOINCREMENT, sistem TEXT, akun_id INT, sidik TEXT, diperiksa_oleh INT, diperiksa_pada TEXT,
                UNIQUE (sistem, akun_id))",
            "{$p}integrasi_sakelar (sistem TEXT PRIMARY KEY, status TEXT DEFAULT 'uji', jadwal TEXT, alasan TEXT, diubah_oleh INT, diubah_pada TEXT)",
            "{$p}activity_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, user_name TEXT, user_role TEXT, action TEXT, module TEXT,
                target_id TEXT, target_label TEXT, detail TEXT, ip_address TEXT, computer_name TEXT, created_at TEXT)",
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

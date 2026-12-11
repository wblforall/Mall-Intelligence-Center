<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Budget Departemen jadi hak PER ORANG (keputusan 11 Des 2026): hak departemen
 * membuat seluruh anggota dept bisa melihat dan mengisi budget. Kode
 * (MenuAccess::HANYA_PER_ORANG) sudah mengabaikan hak dept untuk menu ini;
 * migrasi ini membuang barisnya agar data sama dengan aturan.
 *
 * Hak per orang TIDAK diberikan di sini (repo publik — tanpa nama karyawan):
 * berikan lewat Users → Akses Menu, atau `php spark mic:beri-menu`.
 *
 * down() mengembalikan baris dept yang dicadangkan up() ke tabel sementara.
 */
class BudgetDeptPerOrang extends Migration
{
    private const MENU = 'budget_dept';
    private const CADANGAN = 'zz_cadangan_dept_budget_20261211';

    public function up()
    {
        $this->db->query('CREATE TABLE IF NOT EXISTS ' . self::CADANGAN . ' AS SELECT * FROM department_menu_access WHERE menu_key = ?', [self::MENU]);
        $this->db->table('department_menu_access')->where('menu_key', self::MENU)->delete();
        if (is_cli()) echo '  [budget_dept] hak departemen dihapus: ' . $this->db->affectedRows() . ' baris' . PHP_EOL;
    }

    public function down()
    {
        if (! $this->db->tableExists(self::CADANGAN)) return;
        $this->db->query('INSERT INTO department_menu_access (department_id, menu_key, section_type, can_view, can_edit, can_approve)
                          SELECT department_id, menu_key, section_type, can_view, can_edit, can_approve FROM ' . self::CADANGAN);
        $this->db->query('DROP TABLE ' . self::CADANGAN);
    }
}

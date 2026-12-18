<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pisahkan "Loyalty Program & Sponsorship" (keputusan pemilik 18 Des 2026, mengikuti struktur 2027):
 *  - Departemen diganti nama jadi "Customer Relation Management" (id tetap, anggota & hak Loyalty tetap).
 *  - Sponsorship pindah ke departemen "Casual Leasing":
 *      · hak menu sponsorship_main & sponsors dicabut dari CRM, diberikan ke Casual Leasing (lihat + ubah);
 *      · pos anggaran "Sponsor" beserta rencana & realisasinya pindah ke Casual Leasing.
 * Dicari lewat nama, aman dijalankan ulang. down() mengembalikan semuanya.
 */
class PisahLoyaltySponsorship extends Migration
{
    const LAMA = 'Loyalty Program & Sponsorship';
    const BARU = 'Customer Relation Management';
    const CL   = 'Casual Leasing';
    const MENU = ['sponsorship_main', 'sponsors'];
    const POS  = 'Sponsor';

    private function idDept(string $nama): ?int
    {
        $r = $this->db->table('departments')->select('id')->where('name', $nama)->get()->getRowArray();
        return $r ? (int) $r['id'] : null;
    }

    private function pindah(int $dari, int $ke): void
    {
        $this->db->table('department_menu_access')->where('department_id', $dari)->whereIn('menu_key', self::MENU)->delete();
        foreach (self::MENU as $menu) {
            $ada = $this->db->table('department_menu_access')->where(['department_id' => $ke, 'menu_key' => $menu])->countAllResults();
            if (! $ada) {
                $this->db->table('department_menu_access')->insert(['department_id' => $ke, 'menu_key' => $menu,
                    'section_type' => 'all', 'can_view' => 1, 'can_edit' => 1, 'can_approve' => 0]);
            }
        }
        $pos = $this->db->table('budget_pos')->select('id')->where(['dept_id' => $dari, 'nama' => self::POS])->get()->getResultArray();
        $idPos = array_map(fn ($p) => (int) $p['id'], $pos);
        if ($idPos) {
            $this->db->table('budget_pos')->whereIn('id', $idPos)->update(['dept_id' => $ke]);
            $this->db->table('budget_realisasi')->whereIn('pos_id', $idPos)->update(['dept_id' => $ke]);
            $this->db->table('budget_fs_pemetaan')->whereIn('pos_id', $idPos)->update(['dept_id' => $ke]);
        }
    }

    public function up()
    {
        $id = $this->idDept(self::LAMA) ?? $this->idDept(self::BARU);
        $cl = $this->idDept(self::CL);
        if (! $id || ! $cl) return;
        $this->db->table('departments')->where('id', $id)->update(['name' => self::BARU]);
        $this->pindah($id, $cl);
    }

    public function down()
    {
        $id = $this->idDept(self::BARU);
        $cl = $this->idDept(self::CL);
        if (! $id || ! $cl) return;
        $this->db->table('departments')->where('id', $id)->update(['name' => self::LAMA]);
        // Kembalikan pos Sponsor & hak menu ke departemen lama; hak CL dicabut lagi.
        $pos = $this->db->table('budget_pos')->select('id')->where(['dept_id' => $cl, 'nama' => self::POS])->get()->getResultArray();
        $idPos = array_map(fn ($p) => (int) $p['id'], $pos);
        if ($idPos) {
            $this->db->table('budget_pos')->whereIn('id', $idPos)->update(['dept_id' => $id]);
            $this->db->table('budget_realisasi')->whereIn('pos_id', $idPos)->update(['dept_id' => $id]);
            $this->db->table('budget_fs_pemetaan')->whereIn('pos_id', $idPos)->update(['dept_id' => $id]);
        }
        $this->db->table('department_menu_access')->where('department_id', $cl)->whereIn('menu_key', self::MENU)->delete();
        foreach (self::MENU as $menu) {
            $this->db->table('department_menu_access')->insert(['department_id' => $id, 'menu_key' => $menu,
                'section_type' => 'all', 'can_view' => 1, 'can_edit' => 1, 'can_approve' => 0]);
        }
    }
}

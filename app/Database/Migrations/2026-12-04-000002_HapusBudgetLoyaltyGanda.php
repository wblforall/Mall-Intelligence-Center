<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Total Budget event menghitung anggaran program Loyalty dua kali (dipastikan dengan data 4 Des 2026: event #13, #15, #41
 * punya baris event_budgets "Program Loyalty — Total dari N program" yang nilainya sama persis dengan jumlah
 * event_loyalty_programs.budget). Baris cermin itu dibuang; modul Loyalty tidak menulisnya lagi (EventLoyaltyCtrl).
 *
 * Hanya baris bertanda kategori 'Program Loyalty' DAN keterangan "Total dari N program" (tulisan otomatis) yang dihapus;
 * baris Other Cost yang diketik manual tidak disentuh. down() menulis ulang baris cermin dari event_loyalty_programs (perkiraan:
 * id & pembuat baru, dan juga untuk event yang dulu tak punya baris cermin).
 */
class HapusBudgetLoyaltyGanda extends Migration
{
    public function up()
    {
        $this->db->query("DELETE FROM event_budgets WHERE kategori = 'Program Loyalty' AND keterangan REGEXP '^Total dari [0-9]+ program$'");
    }

    public function down()
    {
        $dept = $this->db->table('departments')->select('id')->where('name', 'Loyalty Program & Sponsorship')->get()->getRowArray();
        if (! $dept) return;
        $now = date('Y-m-d H:i:s');
        foreach ($this->db->query('SELECT event_id, COUNT(*) n, SUM(budget) total FROM event_loyalty_programs GROUP BY event_id HAVING SUM(budget) > 0')->getResultArray() as $r) {
            $this->db->table('event_budgets')->insert(['event_id' => $r['event_id'], 'department_id' => $dept['id'], 'kategori' => 'Program Loyalty',
                'keterangan' => 'Total dari ' . $r['n'] . ' program', 'jumlah' => $r['total'], 'created_at' => $now, 'updated_at' => $now]);
        }
    }
}

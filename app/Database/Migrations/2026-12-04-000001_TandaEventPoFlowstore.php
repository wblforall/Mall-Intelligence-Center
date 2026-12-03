<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tanda event pada baris PO FlowStore (keputusan pemilik 4 Des 2026).
 *
 * Departemen mana pun yang mencatat baris BTB di tab FlowStore Budget Departemen boleh menandai baris itu "untuk event"
 * (paling banyak SATU event per baris, tanpa pembagian nilai). Pencatatan ke pos & bulan budget dept tidak berubah —
 * tanda ini dimensi tambahan: di event, baris bertanda = realisasi dept pemilik PO untuk event itu (dibandingkan dengan
 * anggaran dept di event_budgets). FlowStore tidak diubah.
 *
 * - event_id   : NULL = belum dipilih (halaman boleh mengusulkan), 0 = dipilih "bukan untuk event", > 0 = events.id.
 * - event_oleh / event_pada : siapa & kapan tanda terakhir diubah.
 *
 * Hanya MENAMBAH kolom + indeks.
 */
class TandaEventPoFlowstore extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('event_id', 'budget_fs_pemetaan')) {
            $this->forge->addColumn('budget_fs_pemetaan', [
                'event_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'tautan_id'],
                'event_oleh' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'event_id'],
                'event_pada' => ['type' => 'DATETIME', 'null' => true, 'after' => 'event_oleh'],
            ]);
            $this->db->query('ALTER TABLE budget_fs_pemetaan ADD INDEX idx_pem_event (event_id)');
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('event_id', 'budget_fs_pemetaan')) {
            $this->db->query('ALTER TABLE budget_fs_pemetaan DROP INDEX idx_pem_event');
            $this->forge->dropColumn('budget_fs_pemetaan', ['event_id', 'event_oleh', 'event_pada']);
        }
    }
}

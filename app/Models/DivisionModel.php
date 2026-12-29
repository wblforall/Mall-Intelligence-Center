<?php

namespace App\Models;

use CodeIgniter\Model;

class DivisionModel extends Model
{
    protected $table         = 'divisions';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['nama', 'kode', 'deskripsi', 'direktorat_id', 'urutan', 'aktif'];
    protected $useTimestamps = true;

    /** Divisi aktif (Struktur 2027: jalur GM), urut bagan — untuk pilihan di form. */
    /**
     * Divisi aktif, ditambah divisi nonaktif yang masih dipegang ($tetapIds) —
     * supaya form edit tidak mengosongkan divisi karyawan di divisi lama.
     */
    public function aktif(array $tetapIds = []): array
    {
        $tetapIds = array_values(array_filter(array_map('intval', $tetapIds)));
        $this->groupStart()->where('aktif', 1);
        if ($tetapIds) $this->orWhereIn('id', $tetapIds);
        return $this->groupEnd()->orderBy('urutan')->orderBy('nama')->findAll();
    }

    // Returns divisions with their department count and departments list
    public function getAllWithDepts(): array
    {
        $divs  = $this->orderBy('nama')->findAll();
        $depts = db_connect()->table('departments d')
            ->select('d.id, d.name, d.division_id')
            ->where('d.division_id IS NOT NULL', null, false)
            ->orderBy('d.name')
            ->get()->getResultArray();

        $deptMap = [];
        foreach ($depts as $d) {
            $deptMap[$d['division_id']][] = $d;
        }

        foreach ($divs as &$div) {
            $div['departments'] = $deptMap[$div['id']] ?? [];
            $div['dept_count']  = count($div['departments']);
        }
        return $divs;
    }
}

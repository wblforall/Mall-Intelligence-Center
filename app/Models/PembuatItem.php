<?php

namespace App\Models;

/** Melengkapi baris item dengan nama pembuatnya (`pembuat`), dari kolom created_by. */
trait PembuatItem
{
    protected function denganPembuat(array $rows): array
    {
        $ids  = array_values(array_unique(array_filter(array_column($rows, 'created_by'))));
        $nama = $ids ? array_column($this->db->table('users')->select('id, name')->whereIn('id', $ids)->get()->getResultArray(), 'name', 'id') : [];
        foreach ($rows as &$r) $r['pembuat'] = $nama[$r['created_by'] ?? 0] ?? null;
        return $rows;
    }
}

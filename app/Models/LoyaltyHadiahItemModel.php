<?php

namespace App\Models;

use CodeIgniter\Model;

class LoyaltyHadiahItemModel extends Model
{
    use PembuatItem;

    protected $table         = 'loyalty_hadiah_items';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'program_id', 'barang_id', 'batch_id', 'nama_hadiah', 'stok', 'nilai_satuan', 'catatan', 'created_by',
    ];

    public function getByProgram(int $programId): array
    {
        return $this->where('program_id', $programId)->orderBy('id')->findAll();
    }

    // Keyed by program_id → list of items
    public function getByPrograms(array $programIds): array
    {
        if (empty($programIds)) return [];
        $rows = $this->whereIn('program_id', $programIds)->orderBy('program_id')->orderBy('id')->findAll();
        $grouped = [];
        foreach ($this->denganPembuat($rows) as $row) { $grouped[$row['program_id']][] = $row; }
        return $grouped;
    }
}

<?php

namespace App\Models;

use CodeIgniter\Model;

class DepartmentModel extends Model
{
    protected $table         = 'departments';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['name', 'description', 'is_outsource', 'induk_id'];
    protected $useTimestamps = true;

    // Departemen yang boleh tampil di dropdown People-dev / org (exclude outsource)
    public function selectable(): array
    {
        $rows  = $this->where('is_outsource', 0)->orderBy('name')->findAll();
        $label = self::labelPenuh();
        foreach ($rows as &$r) { $r['label'] = $label[(int) $r['id']] ?? $r['name']; }
        unset($r);
        usort($rows, fn($a, $b) => strcasecmp($a['label'], $b['label']));   // sub-departemen tepat di bawah induknya
        return $rows;
    }

    public function getAllWithMenuCount(): array
    {
        return $this->db->table('departments d')
            ->select('d.*, COUNT(DISTINCT ma.id) AS menu_count, COUNT(DISTINCT u.id) AS user_count')
            ->join('department_menu_access ma', 'ma.department_id = d.id', 'left')
            ->join('users u', 'u.department_id = d.id', 'left')
            ->groupBy('d.id')
            ->orderBy('d.name')
            ->get()->getResultArray();
    }

    public function getWithMenus(int $id): ?array
    {
        $dept = $this->find($id);
        if (! $dept) return null;

        $menus = (new DepartmentMenuModel())->getByDepartment($id);
        $dept['menus'] = [];
        foreach ($menus as $m) {
            $dept['menus'][$m['menu_key']] = $m;
        }
        return $dept;
    }

    /** Cache peta id => induk_id (sub-departemen, Struktur 2027). */
    private static ?array $petaInduk = null;

    private static function petaInduk(): array
    {
        if (self::$petaInduk !== null) return self::$petaInduk;
        $db = db_connect();
        if (! $db->fieldExists('induk_id', 'departments')) return self::$petaInduk = [];
        $out = [];
        foreach ($db->query('SELECT id, induk_id FROM departments')->getResultArray() as $r) {
            $out[(int) $r['id']] = $r['induk_id'] !== null ? (int) $r['induk_id'] : null;
        }
        return self::$petaInduk = $out;
    }

    public static function resetCache(): void { self::$petaInduk = null; self::$label = null; }

    /** Sub-departemen (turunan, semua tingkat) dari sebuah departemen — tidak termasuk dirinya. */
    public static function subIds(int $deptId): array
    {
        $peta = self::petaInduk();
        $out = []; $antre = [$deptId];
        while ($antre) {
            $cur = array_shift($antre);
            foreach ($peta as $id => $induk) {
                if ($induk === $cur && $id !== $deptId && ! in_array($id, $out, true)) { $out[] = $id; $antre[] = $id; }
            }
        }
        return $out;
    }

    /** Leluhur sebuah departemen (induk, induk dari induk, …). */
    public static function indukIds(int $deptId): array
    {
        $peta = self::petaInduk();
        $out = []; $cur = $peta[$deptId] ?? null;
        while ($cur !== null && ! in_array($cur, $out, true) && $cur !== $deptId) { $out[] = $cur; $cur = $peta[$cur] ?? null; }
        return $out;
    }

    private static ?array $label = null;

    /** Peta id => "Induk › Sub" untuk tampilan; departemen tanpa induk = namanya sendiri. */
    public static function labelPenuh(): array
    {
        if (self::$label !== null) return self::$label;
        $nama = array_column(db_connect()->query('SELECT id, name FROM departments')->getResultArray(), 'name', 'id');
        $out = [];
        foreach ($nama as $id => $n) {
            $jalur = array_reverse(self::indukIds((int) $id));
            $out[(int) $id] = implode(' › ', array_merge(array_map(fn($i) => $nama[$i] ?? '?', $jalur), [$n]));
        }
        return self::$label = $out;
    }

    /** Label satu departemen ("Induk › Sub"), atau nama asli bila tidak dikenal. */
    public static function label(?int $deptId, ?string $cadangan = null): string
    {
        if (! $deptId) return (string) $cadangan;
        return self::labelPenuh()[$deptId] ?? (string) $cadangan;
    }
}

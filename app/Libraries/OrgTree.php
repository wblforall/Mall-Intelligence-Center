<?php

namespace App\Libraries;

/**
 * Pohon organisasi Struktur 2027 — satu sumber untuk "siapa atasan / Deputy / GM".
 *
 * Dasar: jabatans.parent_jabatan_id (pohon), jabatans.grade (10 level:
 * 1 Dirut, 2 Direktur, 3 GM, 4 Deputy GM/Head, 5 Sr Manager, 6 Manager,
 * 7 Asst Manager, 8 Supervisor/Koordinator, 9 Staff, 10 Non-Staff/Pelaksana), jabatans.pendukung
 * (Sekretaris/Advisor — di luar garis komando, tidak pernah jadi atasan/penyetuju)
 * dan jabatans.dirangkap_oleh (kursi tanpa pemegang tetap yang dirangkap orang lain).
 *
 * GM TIDAK lagi dikenali dari nama "general manager" dan Deputy tidak dari grade
 * lama — ada beberapa GM (satu per jalur/divisi) dan Deputy bisa lebih dari satu
 * per divisi, jadi selalu tentukan lewat dept/divisi yang bersangkutan.
 */
class OrgTree
{
    public const GM       = 3;
    public const DEPUTY   = 4;
    public const SR_MGR   = 5;
    public const DEPT_HEAD_MIN = 4; // kepala dept = jabatan non-pendukung grade terkecil yang >= 4

    private static array $cacheJab = [];

    /** Jabatan (id, nama, grade, pendukung, parent, dept, divisi efektif, dirangkap_oleh). */
    public static function jabatan(int $id): ?array
    {
        if (array_key_exists($id, self::$cacheJab)) return self::$cacheJab[$id];
        $r = db_connect()->query('SELECT j.id, j.nama, j.grade, j.pendukung, j.parent_jabatan_id, j.dept_id, j.dirangkap_oleh,
                COALESCE(j.division_id, d.division_id) AS division_id
              FROM jabatans j LEFT JOIN departments d ON d.id = j.dept_id WHERE j.id = ?', [$id])->getRowArray();
        return self::$cacheJab[$id] = $r ?: null;
    }

    /** Pemegang aktif kursi (pemegang tetap; bila kosong, perangkapnya). Baris karyawan + user_id. */
    public static function pemegang(int $jabatanId): ?array
    {
        $db = db_connect();
        $r = $db->query('SELECT e.id, e.user_id, e.nama, j.nama AS jabatan_nama, j.grade
              FROM employees e JOIN jabatans j ON j.id = e.jabatan_id
              WHERE e.jabatan_id = ? AND e.status = "aktif" ORDER BY e.id LIMIT 1', [$jabatanId])->getRowArray();
        if ($r) return $r;
        $j = self::jabatan($jabatanId);
        if (! $j || empty($j['dirangkap_oleh'])) return null;
        $r = $db->query('SELECT e.id, e.user_id, e.nama FROM employees e WHERE e.id = ? AND e.status = "aktif"',
            [(int) $j['dirangkap_oleh']])->getRowArray();
        return $r ? $r + ['jabatan_nama' => $j['nama'] . ' (rangkap)', 'grade' => (int) $j['grade']] : null;
    }

    /** Jabatan atas (terdekat dulu), masing-masing dengan 'pemegang'. Tidak termasuk $jabatanId sendiri. */
    public static function leluhur(int $jabatanId): array
    {
        $out = []; $j = self::jabatan($jabatanId); $jaga = 0;
        while ($j && ! empty($j['parent_jabatan_id']) && $jaga++ < 20) {
            $j = self::jabatan((int) $j['parent_jabatan_id']);
            if (! $j) break;
            $out[] = $j + ['pemegang' => self::pemegang((int) $j['id'])];
        }
        return $out;
    }

    /** Pemegang pertama ber-grade $grade di jalur atas jabatan ini (termasuk jabatan itu sendiri bila $termasukDiri). */
    public static function keAtasGrade(int $jabatanId, int $grade, bool $termasukDiri = true): ?array
    {
        $daftar = self::leluhur($jabatanId);
        if ($termasukDiri && ($j = self::jabatan($jabatanId))) array_unshift($daftar, $j + ['pemegang' => self::pemegang($jabatanId)]);
        foreach ($daftar as $j) {
            if ((int) $j['grade'] === $grade && ! $j['pendukung'] && $j['pemegang']) return $j['pemegang'];
            if ((int) $j['grade'] < $grade) break; // sudah lewat tingkat itu
        }
        return null;
    }

    /** Jabatan puncak sebuah dept (non-pendukung, grade terkecil). */
    public static function jabatanPuncakDept(int $deptId): ?int
    {
        $r = db_connect()->query('SELECT id FROM jabatans WHERE dept_id = ? AND pendukung = 0 AND grade >= ?
              ORDER BY grade, id LIMIT 1', [$deptId, self::DEPT_HEAD_MIN])->getRowArray();
        return $r ? (int) $r['id'] : null;
    }

    /**
     * Kepala dept: pemegang kursi puncak dept (jabatan non-pendukung grade terkecil >= 4;
     * bisa beberapa kursi setingkat). Bila kursi puncak kosong, naik ke pemegang terdekat
     * di atasnya (mis. SPV K3 kosong → Asst Manager Operational), bukan staf dept.
     */
    public static function kepalaDept(int $deptId): array
    {
        if ($deptId <= 0) return [];
        $db  = db_connect();
        $jab = $db->query('SELECT id FROM jabatans WHERE dept_id = ? AND pendukung = 0 AND grade = (
                  SELECT MIN(grade) FROM jabatans WHERE dept_id = ? AND pendukung = 0 AND grade >= ?) ORDER BY id',
            [$deptId, $deptId, self::DEPT_HEAD_MIN])->getResultArray();
        $out = [];
        foreach ($jab as $j) { if ($p = self::pemegang((int) $j['id'])) $out[(int) $p['id']] = $p; }
        if ($out) return array_values($out);
        foreach ($jab ? self::leluhur((int) $jab[0]['id']) : [] as $a) {
            if (! $a['pendukung'] && $a['pemegang']) return [$a['pemegang']];
        }
        return [];
    }

    /**
     * Apakah karyawan ini kepala dept tersebut — pemegang (atau perangkap) kursi puncaknya.
     * Sengaja tidak memakai fallback naik ke atasan seperti kepalaDept(): GM/Deputy sudah
     * punya cakupan divisi sendiri.
     */
    public static function kepalaDeptAdalah(int $deptId, int $employeeId): bool
    {
        if ($deptId <= 0 || $employeeId <= 0) return false;
        $jab = db_connect()->query('SELECT id FROM jabatans WHERE dept_id = ? AND pendukung = 0 AND grade = (
                  SELECT MIN(grade) FROM jabatans WHERE dept_id = ? AND pendukung = 0 AND grade >= ?)',
            [$deptId, $deptId, self::DEPT_HEAD_MIN])->getResultArray();
        if (! $jab) return false;
        $ids = implode(',', array_map('intval', array_column($jab, 'id')));
        return (bool) db_connect()->query("SELECT 1 FROM employees e WHERE e.id = ? AND e.status = 'aktif' AND (e.jabatan_id IN ($ids)
                   OR EXISTS (SELECT 1 FROM jabatans j WHERE j.id IN ($ids) AND j.dirangkap_oleh = e.id))", [$employeeId])->getRowArray();
    }

    /** Pemegang grade tertentu di atas sebuah dept (Deputy = 4, Sr Manager = 5, GM = 3). */
    public static function untukDept(int $deptId, int $grade): ?array
    {
        $j = self::jabatanPuncakDept($deptId);
        if ($j) return self::keAtasGrade($j, $grade);
        $div = db_connect()->query('SELECT division_id FROM departments WHERE id = ?', [$deptId])->getRowArray();
        return $grade === self::GM && ! empty($div['division_id']) ? self::gmDivisi((int) $div['division_id']) : null;
    }

    /** GM sebuah divisi (pemegang tetap atau perangkap). */
    public static function gmDivisi(int $divisionId): ?array
    {
        $r = db_connect()->query('SELECT id FROM jabatans WHERE division_id = ? AND grade = ? AND pendukung = 0 ORDER BY id LIMIT 1',
            [$divisionId, self::GM])->getRowArray();
        return $r ? self::pemegang((int) $r['id']) : null;
    }

    /** Semua Deputy (grade 4, non-pendukung, aktif) di sebuah divisi. */
    public static function deputyDivisi(int $divisionId): array
    {
        if ($divisionId <= 0) return [];
        return db_connect()->query('SELECT e.id, e.user_id, e.nama, j.nama AS jabatan_nama, j.grade
              FROM employees e JOIN jabatans j ON j.id = e.jabatan_id LEFT JOIN departments d ON d.id = j.dept_id
              WHERE e.status = "aktif" AND j.grade = ? AND j.pendukung = 0
                AND COALESCE(j.division_id, d.division_id) = ? ORDER BY e.id', [self::DEPUTY, $divisionId])->getResultArray();
    }

    /** Semua GM aktif (pemegang tetap + perangkap), unik per orang. */
    public static function semuaGm(): array
    {
        $out = [];
        foreach (db_connect()->query('SELECT id FROM jabatans WHERE grade = ? AND pendukung = 0', [self::GM])->getResultArray() as $r) {
            if ($p = self::pemegang((int) $r['id'])) $out[(int) $p['id']] = $p;
        }
        return array_values($out);
    }

    /** Divisi yang dipimpin seorang karyawan sebagai GM (termasuk yang dirangkap). */
    public static function divisiGm(int $employeeId): array
    {
        // Kursi GM berdivisi → divisi itu; kursi GM langsung di bawah direktur (tanpa divisi) → semua divisi aktif direktoratnya.
        $rows = db_connect()->query('SELECT DISTINCT COALESCE(j.division_id, dv.id) AS division_id FROM jabatans j
              LEFT JOIN employees e ON e.jabatan_id = j.id AND e.status = "aktif"
              LEFT JOIN divisions dv ON j.division_id IS NULL AND j.direktorat_id IS NOT NULL
                   AND dv.direktorat_id = j.direktorat_id AND dv.aktif = 1
              WHERE j.grade = ? AND j.pendukung = 0 AND (e.id = ? OR j.dirangkap_oleh = ?)',
            [self::GM, $employeeId, $employeeId])->getResultArray();
        return array_values(array_filter(array_map('intval', array_column($rows, 'division_id'))));
    }

    /** Baris karyawan (punya kolom grade + pendukung) memegang/merangkap kursi GM? */
    public static function adalahGm(?array $emp): bool
    {
        if (! $emp) return false;
        if ((int) ($emp['grade'] ?? 0) === self::GM && empty($emp['pendukung'])) return true;
        return ! empty($emp['id']) && self::divisiGm((int) $emp['id']) !== [];
    }

    /** Deputy GM/Head (grade 4, bukan pendukung). */
    public static function adalahDeputy(?array $emp): bool
    {
        return $emp && (int) ($emp['grade'] ?? 0) === self::DEPUTY && empty($emp['pendukung']);
    }

    /** @param array<int,array> $rows → user_id unik (karyawan tanpa akun dilewati). */
    public static function userIds(array $rows): array
    {
        $ids = [];
        foreach ($rows as $r) { if ($r && ($u = (int) ($r['user_id'] ?? 0)) > 0) $ids[] = $u; }
        return array_values(array_unique($ids));
    }

    /** Untuk uji: kosongkan cache. */
    public static function reset(): void { self::$cacheJab = []; }
}

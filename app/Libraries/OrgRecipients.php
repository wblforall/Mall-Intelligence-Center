<?php

namespace App\Libraries;

/**
 * Resolusi penerima notifikasi berdasarkan struktur organisasi
 * (employees + jabatans + departments) — satu sumber, dipakai lintas modul
 * agar SQL hierarki tidak diduplikasi di banyak controller.
 *
 * Hirarki (Struktur 2027, lihat OrgTree): Kepala Dept → Deputy GM (grade 4) →
 * GM (grade 3) jalur/divisi yang bersangkutan. Ada beberapa GM, jadi GM selalu
 * ditentukan per divisi. Semua method mengembalikan array user_id (karyawan tanpa akun dilewati).
 */
class OrgRecipients
{
    /** Kepala departemen (jabatan non-pendukung grade terkecil >= 4, karyawan aktif). */
    public static function deptHead(int $deptId): array
    {
        return OrgTree::userIds(OrgTree::kepalaDept($deptId));
    }

    /** Deputy GM satu divisi (grade 4, bukan pendukung). Bisa lebih dari satu. */
    public static function deputy(int $divisionId): array
    {
        return OrgTree::userIds(OrgTree::deputyDivisi($divisionId));
    }

    /** GM sebuah divisi (pemegang atau perangkap). Tanpa divisi: semua GM (cadangan). */
    public static function gm(?int $divisionId = null): array
    {
        if ($divisionId) return OrgTree::userIds([OrgTree::gmDivisi($divisionId)]);
        return OrgTree::userIds(OrgTree::semuaGm());
    }

    /**
     * user_id atasan langsung seorang USER (lewat employees.atasan_id).
     * Hanya atasan berstatus aktif & berakun aktif — konsisten dengan
     * resolver lain di kelas ini (dulu tanpa filter, sehingga eskalasi bisa
     * mendarat di akun karyawan yang sudah resign).
     */
    public static function supervisorOfUser(int $userId): array
    {
        $db  = db_connect();
        $emp = $db->table('employees')->select('atasan_id')->where('user_id', $userId)->get()->getRowArray();
        if (! $emp || empty($emp['atasan_id'])) return [];

        return self::userIds($db->table('employees e')
            ->select('e.user_id')
            ->join('users u', 'u.id = e.user_id')
            ->where('e.id', (int) $emp['atasan_id'])
            ->where('e.status', 'aktif')->where('u.is_active', 1)
            ->get()->getResultArray());
    }

    /**
     * Sasaran eskalasi bila seorang approver membiarkan item menggantung:
     * atasan langsung (aktif) → Deputy GM divisi approver → GM.
     * Rantai ini menjaga kemandekan tetap terlihat walau atasannya sudah
     * resign atau karyawan tak punya atasan tercatat.
     */
    public static function escalationTargets(int $userId): array
    {
        if ($atasan = self::supervisorOfUser($userId)) return $atasan;

        $emp = db_connect()->table('employees')->select('jabatan_id, dept_id, division_id')
            ->where('user_id', $userId)->where('status', 'aktif')->get()->getRowArray();
        if ($emp && ! empty($emp['jabatan_id'])) {
            // Jalur atas jabatannya: pemegang berakun terdekat (melewati kursi kosong/pendukung).
            foreach (OrgTree::leluhur((int) $emp['jabatan_id']) as $j) {
                if (! $j['pendukung'] && ($ids = OrgTree::userIds([$j['pemegang']]))) return $ids;
            }
        }
        $div = (int) ($emp['division_id'] ?? 0);
        if (! $div && ! empty($emp['dept_id'])) {   // divisi kosong → divisi departemennya
            $div = (int) (db_connect()->table('departments')->select('division_id')->where('id', (int) $emp['dept_id'])
                ->get()->getRowArray()['division_id'] ?? 0);
        }
        if ($div) {
            if ($deputy = self::deputy($div)) return $deputy;
            if ($gm = self::gm($div)) return $gm;
        }

        // Divisi tak diketahui: ke admin, bukan ke semua GM (Struktur 2027 punya banyak GM).
        return self::admins();
    }

    /**
     * Semua user pemegang akses EDIT sebuah menu.
     *
     * Menggabungkan DUA sumber sesuai aturan MIC (BaseController::canEditMenu):
     * grant per-departemen (`department_menu_access`, dept non-outsource) DAN
     * grant per-user (`user_menu_access`, additive di atas dept). Sebelumnya
     * hanya membaca grant dept, sehingga pemegang grant individual tak pernah
     * menerima notifikasi HR/Legal maupun pengingat persetujuan.
     */
    public static function menuEditors(string $menuKey): array
    {
        $db = db_connect();

        $dept = $db->table('users u')
            ->select('u.id AS user_id')
            ->join('department_menu_access dma', 'dma.department_id = u.department_id')
            ->join('departments d', 'd.id = u.department_id')
            ->where('dma.menu_key', $menuKey)->where('dma.can_edit', 1)
            ->where('d.is_outsource', 0)->where('u.is_active', 1)
            ->get()->getResultArray();

        $perUser = $db->table('user_menu_access uma')
            ->select('uma.user_id')
            ->join('users u', 'u.id = uma.user_id')
            ->where('uma.menu_key', $menuKey)->where('uma.can_edit', 1)
            ->where('u.is_active', 1)
            ->get()->getResultArray();

        return self::userIds(array_merge($dept, $perUser));
    }

    /** Semua user yang boleh MEMBUKA sebuah menu (lihat atau ubah), dari grant dept maupun per-user. */
    public static function menuViewers(string $menuKey): array
    {
        $db    = db_connect();
        $boleh = static fn ($q, string $t) => $q->where($t . '.menu_key', $menuKey)->where('u.is_active', 1)
            ->groupStart()->where($t . '.can_view', 1)->orWhere($t . '.can_edit', 1)->groupEnd()->get()->getResultArray();

        $dept = $boleh($db->table('users u')->select('u.id AS user_id')
            ->join('department_menu_access dma', 'dma.department_id = u.department_id')
            ->join('departments d', 'd.id = u.department_id')->where('d.is_outsource', 0), 'dma');
        $perUser = $boleh($db->table('user_menu_access uma')->select('uma.user_id')->join('users u', 'u.id = uma.user_id'), 'uma');

        return self::userIds(array_merge($dept, $perUser));
    }

    /**
     * Semua user yang boleh MENYETUJUI pada sebuah menu (`can_approve`),
     * dari grant dept maupun grant per-user — cermin BaseController::canApproveMenu().
     *
     * Dipakai berdampingan dengan withRolePerm()/menuEditors() di titik kirim
     * notifikasi: pemegang hak setuju per-orang harus ikut diberi tahu, kalau
     * tidak item-nya muncul di Kotak Persetujuan tanpa pernah ada notifikasi.
     */
    public static function menuApprovers(string $menuKey): array
    {
        $db = db_connect();

        $dept = $db->table('users u')
            ->select('u.id AS user_id')
            ->join('department_menu_access dma', 'dma.department_id = u.department_id')
            ->join('departments d', 'd.id = u.department_id')
            ->where('dma.menu_key', $menuKey)->where('dma.can_approve', 1)
            ->where('d.is_outsource', 0)->where('u.is_active', 1)
            ->get()->getResultArray();

        $perUser = $db->table('user_menu_access uma')
            ->select('uma.user_id')
            ->join('users u', 'u.id = uma.user_id')
            ->where('uma.menu_key', $menuKey)->where('uma.can_approve', 1)
            ->where('u.is_active', 1)
            ->get()->getResultArray();

        return self::userIds(array_merge($dept, $perUser));
    }

    /** Gabung beberapa daftar penerima jadi satu (unik). */
    public static function merge(array ...$daftar): array
    {
        return array_values(array_unique(array_merge(...$daftar)));
    }

    /** Izin approve yang boleh dipakai withRolePerm() (whitelist kolom `roles`). */
    private const APPROVE_PERMS = [
        'can_approve_events', 'can_approve_promo_media', 'can_approve_pip', 'can_approve_legal',
    ];

    /**
     * Semua user yang memegang izin sistem tertentu (mis. can_approve_events),
     * termasuk pemegang role admin. Nama kolom di-whitelist.
     */
    public static function withRolePerm(string $perm): array
    {
        if (! in_array($perm, self::APPROVE_PERMS, true)) return self::admins();

        return self::userIds(db_connect()->table('users u')
            ->select('u.id AS user_id')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.is_active', 1)
            ->groupStart()->where("r.{$perm}", 1)->orWhere('r.is_admin', 1)->groupEnd()
            ->get()->getResultArray());
    }

    /**
     * Jaring pengaman: kembalikan $ids bila ada isinya, selain itu admin sistem.
     * Dipakai untuk notifikasi yang TIDAK BOLEH hilang (mis. pengajuan menunggu
     * persetujuan) — sebagian menu diakses lewat role admin, bukan grant dept,
     * sehingga resolver bisa mengembalikan kosong.
     */
    public static function orAdmins(array $ids): array
    {
        return $ids ?: self::admins();
    }

    /** Semua admin sistem aktif (fallback penerima bila hierarki tak ketemu). */
    public static function admins(): array
    {
        return self::userIds(db_connect()->table('users')
            ->select('id AS user_id')->where('role', 'admin')->where('is_active', 1)
            ->get()->getResultArray());
    }

    /** @param array<int,array> $rows */
    private static function userIds(array $rows): array
    {
        $ids = [];
        foreach ($rows as $r) {
            $uid = (int) ($r['user_id'] ?? 0);
            if ($uid > 0) $ids[] = $uid;
        }
        return array_values(array_unique($ids));
    }
}

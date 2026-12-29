<?php

namespace App\Libraries;

/**
 * Hak "manajerial" mengikuti jabatan (struktur 2027), bukan slug peran akun.
 *
 * Dulu gerbang memeriksa users.role IN ('admin','manager'), padahal peran
 * 'manager' dipasang manual dan banyak dipegang Supervisor/Staff. Kini:
 * admin, atau pemegang jabatan aktif level G7 (Asst Manager) ke atas yang
 * bukan jabatan pendukung (sekretaris/advisor).
 */
class PeranLevel
{
    public const BATAS_MANAJERIAL = 7;   // G1..G7

    /** @var array<int,?int> user_id => grade (null = tak tertaut jabatan) */
    private static array $cache = [];

    public static function grade(int $userId): ?int
    {
        if ($userId <= 0) return null;
        if (! array_key_exists($userId, self::$cache)) {
            $r = db_connect()->table('employees e')
                ->select('j.grade, j.pendukung')
                ->join('jabatans j', 'j.id = e.jabatan_id')
                ->where('e.user_id', $userId)->where('e.status', 'aktif')
                ->orderBy('j.grade', 'ASC')->get(1)->getRowArray();
            self::$cache[$userId] = ($r && ! (int) $r['pendukung']) ? (int) $r['grade'] : null;
        }
        return self::$cache[$userId];
    }

    public static function manajerial(?int $userId = null, ?string $role = null): bool
    {
        $userId ??= (int) session()->get('user_id');
        $role   ??= (string) (session()->get('user_role') ?? '');
        if ($role === 'admin' || session()->get('role_is_admin')) return true;
        $g = self::grade((int) $userId);
        return $g !== null && $g <= self::BATAS_MANAJERIAL;
    }

    public static function reset(): void { self::$cache = []; }
}

<?php

namespace App\Libraries;

/**
 * Penandatangan laporan bulanan modul (Loyalty, Sponsorship, Traffic, dst):
 * Disusun = Kepala dept penyusun,
 * Diperiksa = Senior Manager (grade 5, bila ada di jalur atas dept — tampil di kiri)
 *             berdampingan dengan Deputy GM (grade 4) di jalur atas dept tsb,
 * Mengetahui = GM jalur dept tsb (Struktur 2027 — lihat OrgTree).
 *
 * Dept penyusun = DEPT PEMILIK MODUL (pemegang hak edit menu di
 * department_menu_access, non-outsource) — laporan modul selalu bertanda
 * tangan dept pemiliknya (mis. traffic = Operational), siapa pun yang
 * mencetak. Bila mapping tidak ada, fallback ke dept karyawan si pencetak.
 */
class ReportSignatories
{
    /** @return array{disusun: ?array, diperiksa: ?array, mengetahui: ?array} */
    public static function resolve(string $fallbackMenuKey): array
    {
        $db  = db_connect();
        $uid = (int) session()->get('user_id');

        $pick = fn(?array $row) => $row ? ['nama' => $row['nama'], 'jabatan' => $row['jabatan_nama']] : null;

        // Dept pemilik modul = punya hak edit menu, bukan dept outsource
        // (mis. Security punya can_edit traffic hanya untuk input), dan
        // diprioritaskan yang juga punya can_view.
        $own = $db->table('department_menu_access dma')
            ->select('dma.department_id')
            ->join('departments d', 'd.id = dma.department_id')
            ->where('dma.menu_key', $fallbackMenuKey)
            ->where('dma.can_edit', 1)
            ->where('d.is_outsource', 0)
            ->orderBy('dma.can_view', 'DESC')
            ->get(1)->getRowArray();
        $deptId = (int) ($own['department_id'] ?? 0);
        if (! $deptId) {
            $me     = $db->table('employees')->select('dept_id')->where('user_id', $uid)->get()->getRowArray();
            $deptId = (int) ($me['dept_id'] ?? 0);
        }

        $deptHead = $deputy = $seniorManager = $gm = null;
        if ($deptId) {
            $deptHead      = OrgTree::kepalaDept($deptId)[0] ?? null;
            $seniorManager = OrgTree::untukDept($deptId, OrgTree::SR_MGR);
            $deputy        = OrgTree::untukDept($deptId, OrgTree::DEPUTY);
            $gm            = OrgTree::untukDept($deptId, OrgTree::GM);
            // Kepala dept yang sendiri Deputy/Sr Manager tidak menandatangani dua kali.
            if ($deptHead && $deputy && (int) $deputy['id'] === (int) $deptHead['id']) $deputy = null;
            if ($deptHead && $seniorManager && (int) $seniorManager['id'] === (int) $deptHead['id']) $seniorManager = null;
            // Kursi kepala kosong sampai GM: GM cukup di "Mengetahui", slot penyusun dikosongkan.
            if ($deptHead && $gm && (int) $gm['id'] === (int) $deptHead['id']) $deptHead = null;
        }
        if (! $gm) {
            // Dept tak dikenali: GM divisi pengguna; bila perusahaan hanya punya satu GM, dia.
            $me = $db->table('employees')->select('division_id')->where('user_id', $uid)->where('status', 'aktif')->get()->getRowArray();
            if (! empty($me['division_id'])) $gm = OrgTree::gmDivisi((int) $me['division_id']);
            if (! $gm && count($semua = OrgTree::semuaGm()) === 1) $gm = $semua[0];
        }

        return [
            'disusun'      => $pick($deptHead),
            'diperiksa_sm' => $pick($seniorManager), // slot kiri "Diperiksa oleh" — hanya tampil bila ada
            'diperiksa'    => $pick($deputy),
            'mengetahui'   => $pick($gm),
        ];
    }
}

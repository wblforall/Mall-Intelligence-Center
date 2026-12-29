<?php

namespace App\Commands;

use App\Libraries\OrgRecipients;
use App\Libraries\OrgTree;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Periksa hasil Struktur 2027 menurut kode (OrgTree): per departemen siapa kepala,
 * Sr Manager, Deputy, GM; per divisi GM & Deputy; karyawan aktif tanpa atasan.
 * Hanya membaca. Dipakai sesudah memindahkan data struktur (lokal/devmic/produksi).
 */
class CekStruktur extends BaseCommand
{
    protected $group       = 'MIC';
    protected $name        = 'mic:cek-struktur';
    protected $description = 'Tampilkan kepala dept, Deputy, GM tiap dept menurut pohon jabatan (baca saja).';

    public function run(array $params)
    {
        $db = db_connect();
        $n  = fn (?array $e) => $e ? $e['nama'] . (empty($e['user_id']) ? ' (tanpa akun)' : '') : '—';
        CLI::write('== Per departemen ==', 'yellow');
        foreach ($db->query('SELECT d.id, d.name, dv.nama divisi FROM departments d LEFT JOIN divisions dv ON dv.id = d.division_id
                ORDER BY dv.urutan, d.name')->getResultArray() as $d) {
            $k = OrgTree::kepalaDept((int) $d['id']);
            CLI::write(sprintf('%-34s %-28s kepala: %-30s sr: %-20s deputy: %-28s gm: %s',
                $d['name'], $d['divisi'] ?? '(tanpa divisi)', $k ? implode(', ', array_column($k, 'nama')) : '—',
                $n(OrgTree::untukDept((int) $d['id'], OrgTree::SR_MGR)), $n(OrgTree::untukDept((int) $d['id'], OrgTree::DEPUTY)),
                $n(OrgTree::untukDept((int) $d['id'], OrgTree::GM))));
        }
        CLI::write("\n== Per divisi ==", 'yellow');
        foreach ($db->query('SELECT id, nama FROM divisions WHERE aktif = 1 ORDER BY urutan')->getResultArray() as $v) {
            CLI::write(sprintf('%-32s GM: %-28s Deputy: %s', $v['nama'], $n(OrgTree::gmDivisi((int) $v['id'])),
                implode(', ', array_column(OrgTree::deputyDivisi((int) $v['id']), 'nama')) ?: '—'));
        }
        CLI::write("\n== Divisi yang dipimpin tiap GM ==", 'yellow');
        foreach (OrgTree::semuaGm() as $g) {
            $div = OrgTree::divisiGm((int) $g['id']);
            $nm  = $div ? array_column($db->table('divisions')->select('nama')->whereIn('id', $div)->get()->getResultArray(), 'nama') : [];
            CLI::write(sprintf('%-28s %s', $g['nama'], implode(', ', $nm)));
        }
        $tanpa = $db->query('SELECT e.nama, j.nama jab FROM employees e JOIN jabatans j ON j.id = e.jabatan_id
                WHERE e.status = "aktif" AND e.atasan_id IS NULL AND j.grade > 1')->getResultArray();
        CLI::write("\n== Aktif tanpa atasan (selain Dirut): " . count($tanpa), 'yellow');
        foreach ($tanpa as $t) CLI::write("  {$t['nama']} — {$t['jab']}");
        $tanpaJab = (int) $db->query('SELECT COUNT(*) n FROM employees WHERE status = "aktif" AND jabatan_id IS NULL')->getRowArray()['n'];
        CLI::write("Aktif tanpa jabatan terstruktur: $tanpaJab");
    }
}

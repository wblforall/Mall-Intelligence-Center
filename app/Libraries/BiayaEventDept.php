<?php

namespace App\Libraries;

/**
 * Biaya event dari departemen mana pun lewat tanda event pada baris PO FlowStore (keputusan pemilik 4 Des 2026).
 *
 * - Admin dept mencatat baris BTB di tab FlowStore Budget Departemen seperti biasa (pos & bulan budget dept TETAP
 *   menanggung); isian opsional "Untuk event" menandai baris itu untuk SATU event, tanpa pembagian nilai.
 * - Di event, baris bertanda = realisasi dept pemilik PO untuk event itu, dipasangkan dengan anggaran dept tersebut di
 *   menu Budget/Other Cost event (event_budgets). Dept tanpa anggaran di event itu tetap dihitung, ditandai "di luar anggaran".
 * - CEGAH HITUNG GANDA: baris yang sudah tertaut rinci lewat Content Event / Dekorasi & VM (tautan_modul) atau Creative
 *   (creative_item_id / creative_realisasi_id) sudah masuk event lewat modul itu — tidak boleh ditandai, dan bila
 *   tandanya tertinggal (draf lama) diabaikan saat menghitung. Aturan ini ditegakkan di tandai() dan di rangkum().
 * - Yang dihitung hanya baris berstatus dicatat / perlu ditinjau yang punya budget_realisasi (nilainya = nilai realisasi).
 *
 * Fungsi statis tanpa DB (saran, alasanTolak, rangkum, barisPenanggung) diuji di tests/unit/BiayaEventDeptTest.php.
 */
class BiayaEventDept
{
    const STATUS_HITUNG = ['dicatat', 'perlu_ditinjau'];
    const AMBANG_SARAN  = 0.5;
    /**
     * Dept yang TIDAK memakai tanda event (keputusan pemilik 4 Des 2026):
     *  - Customer Relation Management (dulu Loyalty Program & Sponsorship): dilarang (biaya program loyalty dihitung modul Program Loyalty);
     *  - Event & Promotion / Visual Merchandiser: biaya event dicatat lewat Content Event / Dekorasi & VM (Tautkan PO di modul itu).
     */
    const DEPT_TANPA_TANDA = [
        'Customer Relation Management'  => ['jenis' => 'larang', 'modul' => null,
            'pesan' => 'Departemen Customer Relation Management tidak menandai PO ke event — biaya program dihitung di modul Program Loyalty.'],
        // Nama lama (sebelum dipisah 18 Des 2026), tetap berlaku untuk sesi/data yang masih memakainya.
        'Loyalty Program & Sponsorship' => ['jenis' => 'larang', 'modul' => null,
            'pesan' => 'Departemen Customer Relation Management tidak menandai PO ke event — biaya program dihitung di modul Program Loyalty.'],
        'Event & Promotion'             => ['jenis' => 'modul', 'modul' => 'content',
            'pesan' => 'Biaya event Event & Promotion dicatat lewat Content Event (Tautkan PO di modul itu).'],
        'Visual Merchandiser'           => ['jenis' => 'modul', 'modul' => 'vm',
            'pesan' => 'Biaya event Visual Merchandiser dicatat lewat Dekorasi & VM (Tautkan PO di modul itu).'],
    ];

    /** Aturan dept ini bila tidak boleh menandai PO ke event, selain itu null. */
    public static function aturanDept(?string $namaDept): ?array
    {
        return self::DEPT_TANPA_TANDA[trim((string) $namaDept)] ?? null;
    }

    /** Anggaran otomatis dari modul Loyalty (EventLoyaltyCtrl) — realisasinya dihitung modul Loyalty, bukan PO. */
    const KATEGORI_OTOMATIS = ['Program Loyalty'];

    private const STOP = ['event', 'events', 'the', 'is', 'of', 'and', 'dan', 'di', 'ke', 'x', 'tbc', 'mall', 'bsb',
        'ewalk', 'e', 'walk', 'pentacity', 'penta', 'shopping', 'venue', 'untuk', 'keperluan', 'support'];
    /** Kata umum (termasuk nama kota): bobot separuh, tak cukup sendirian untuk mengusulkan (kecuali semua kata nama event cocok).
     *  Kecocokan sebagian juga wajib memuat kata khas ≥ 5 huruf — mis. "POP UP WASTAFEL" bukan "Pop Joy". */
    private const UMUM = ['regular', 'expo', 'fair', 'fest', 'festival', 'bazar', 'bazaar', 'week', 'show', 'auto', 'multi',
        'produk', 'sale', 'party', 'night', 'day', 'galeri', 'pameran', 'jakarta', 'bekasi', 'indonesia', 'nasional', 'grand', 'mega', 'big'];
    private const BULAN = ['januari' => 1, 'january' => 1, 'februari' => 2, 'february' => 2, 'maret' => 3, 'march' => 3, 'april' => 4,
        'mei' => 5, 'may' => 5, 'juni' => 6, 'june' => 6, 'juli' => 7, 'july' => 7, 'agustus' => 8, 'august' => 8,
        'september' => 9, 'oktober' => 10, 'october' => 10, 'november' => 11, 'desember' => 12, 'december' => 12];

    private $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: db_connect();
    }

    // ── Aturan (tanpa DB) ────────────────────────────────────────────

    /** Label modul bila baris sudah tertaut rinci ke event lewat modul lain, selain itu null. */
    public static function tertautModul(array $p): ?string
    {
        $m = (string) ($p['tautan_modul'] ?? '');
        if ($m !== '') return EventFsPo::MODUL[$m]['label'] ?? $m;
        if ((int) ($p['creative_item_id'] ?? 0) > 0 || (int) ($p['creative_realisasi_id'] ?? 0) > 0) return 'Creative';
        return null;
    }

    /** Pesan bila baris ini tidak boleh diberi tanda event; null = boleh. */
    public static function alasanTolak(array $p): ?string
    {
        if (($p['status'] ?? '') === 'diabaikan') return 'baris diabaikan tidak bisa ditandai event';
        $modul = self::tertautModul($p);
        if ($modul !== null) return 'sudah tertaut rinci lewat ' . $modul . ' — biayanya sudah masuk event dari modul itu, jadi tidak ditandai lagi';
        return null;
    }

    /** Baris ini dihitung sebagai biaya event? (status tercatat, ada realisasi, bertanda, tidak tertaut modul lain) */
    public static function dihitung(array $p): bool
    {
        return (int) ($p['event_id'] ?? 0) > 0 && in_array($p['status'] ?? '', self::STATUS_HITUNG, true)
            && (int) ($p['realisasi_id'] ?? 0) > 0 && self::tertautModul($p) === null;
    }

    private static function normal(string $t): string
    {
        $t = mb_strtolower($t);
        $t = preg_replace('/\be[\s.\-]?walk\b/u', ' ewalk ', $t);
        $t = preg_replace('/\breguler\b/u', 'regular', $t);
        return trim(preg_replace('/[^a-z0-9]+/u', ' ', $t));
    }

    private static function malDiTeks(string $norm): ?string
    {
        $e = (bool) preg_match('/\bewalk\b/', $norm);
        $p = (bool) preg_match('/\bpenta(city)?\b/', $norm);
        return $e === $p ? null : ($e ? 'ewalk' : 'pentacity');
    }

    /**
     * Usulan event untuk satu baris BTB dari teks keperluan / keterangan PR / keterangan PO.
     * Cocokkan nama event (kata bermakna; kata gabungan seperti "BEAUTY VERSE" = "Beautyverse"), wajib menyebut bulan
     * bila nama event memuat bulan, periode event dekat tanggal terima (mulai ≤ terima + 100 hari, selesai ≥ terima − 45 hari),
     * mal yang disebut menambah / mengurangi skor.
     *
     * @param array $f      baris fs_btb_item (keperluan, keterangan_pr, keterangan_po, tanggal_diterima)
     * @param array $events baris events (id, name, start_date, event_days, mall)
     * @return array{event_id:int,nama:string,skor:float,alasan:string}|null
     */
    public static function saran(array $f, array $events): ?array
    {
        $teks = implode(' ', array_filter([(string) ($f['keperluan'] ?? ''), (string) ($f['keterangan_pr'] ?? ''), (string) ($f['keterangan_po'] ?? '')]));
        $norm = self::normal($teks);
        if ($norm === '') return null;
        $kata = array_flip(explode(' ', $norm));
        $padat = str_replace(' ', '', $norm);
        $malTeks = self::malDiTeks($norm);
        $terima = (string) ($f['tanggal_diterima'] ?? '') ?: (string) ($f['tanggal_btb'] ?? '');
        $tTerima = $terima !== '' ? strtotime($terima) : null;

        $terbaik = null;
        foreach ($events as $ev) {
            $mulai = strtotime((string) $ev['start_date']);
            if (! $mulai) continue;
            $selesai = strtotime('+' . max(0, (int) ($ev['event_days'] ?? 1) - 1) . ' days', $mulai);
            if ($tTerima !== null && ($mulai > $tTerima + 100 * 86400 || $selesai < $tTerima - 45 * 86400)) continue;

            $tok = []; $bulanWajib = [];
            foreach (explode(' ', self::normal((string) $ev['name'])) as $w) {
                if ($w === '' || in_array($w, self::STOP, true) || preg_match('/^\d+$/', $w)) continue;
                if (isset(self::BULAN[$w])) { $bulanWajib[self::BULAN[$w]] = $w; continue; }
                $tok[$w] = in_array($w, self::UMUM, true) ? 0.5 : 1.0;
            }
            if (! $tok) continue;
            // Bulan di nama event (mis. "Regular Event eWalk November") harus disebut di teks.
            $adaBulan = true;
            foreach ($bulanWajib as $no => $w) {
                $ok = false;
                foreach (self::BULAN as $nama => $n) if ($n === $no && isset($kata[$nama])) { $ok = true; break; }
                if (! $ok) { $adaBulan = false; break; }
            }
            if (! $adaBulan) continue;

            $total = array_sum($tok); $cocok = 0.0; $cocokBermakna = false; $kena = [];
            foreach ($tok as $w => $bobot) {
                $hit = isset($kata[$w]) || (strlen($w) >= 6 && str_contains($padat, $w));
                if (! $hit) continue;
                $cocok += $bobot; $kena[] = $w;
                if ($bobot >= 1 && strlen($w) >= 5) $cocokBermakna = true;   // kata pendek ("POP") tak cukup sendirian
            }
            if (! $cocok || (! $cocokBermakna && $cocok < $total)) continue;
            $skor = $cocok / $total;
            $malEv = (string) ($ev['mall'] ?? '');
            $catMal = '';
            if ($malTeks !== null && in_array($malEv, ['ewalk', 'pentacity'], true)) {
                if ($malTeks === $malEv) { $skor += 0.25; $catMal = ' · mal sama'; }
                else { $skor *= 0.5; $catMal = ' · mal berbeda'; }
            }
            if ($skor < self::AMBANG_SARAN) continue;
            $jarak = $tTerima !== null ? abs($mulai - $tTerima) : 0;
            if ($terbaik === null || $skor > $terbaik['skor'] + 1e-9 || (abs($skor - $terbaik['skor']) < 1e-9 && $jarak < $terbaik['_jarak'])) {
                $terbaik = ['event_id' => (int) $ev['id'], 'nama' => (string) $ev['name'], 'skor' => round($skor, 2), '_jarak' => $jarak,
                    'alasan' => 'Keperluan menyebut "' . implode(' ', array_map('strtoupper', $kena)) . '"' . $catMal
                        . ' · event ' . date('d/m/Y', $mulai) . ($selesai !== $mulai ? '–' . date('d/m/Y', $selesai) : '')];
            }
        }
        if ($terbaik) unset($terbaik['_jarak']);
        return $terbaik;
    }

    /**
     * Rangkum baris bertanda untuk SATU event.
     * @param list<array> $baris    pemetaan+BTB+realisasi: dept_id, dept, pos, nilai, status, realisasi_id, event_id, tautan_modul,
     *                              creative_item_id, creative_realisasi_id, id_btb_item, no_po, no_btb, nama_barang, nama_supplier, tanggal_diterima
     * @param array<int,int> $anggaran [dept_id => anggaran dept di event_budgets]
     * @param array<int,string> $namaDept [dept_id => nama] (untuk dept yang hanya punya anggaran)
     * @return array{total:int,anggaran:int,dept:list<array>}
     */
    public static function rangkum(array $baris, array $anggaran, array $namaDept = []): array
    {
        $per = [];
        foreach ($baris as $b) {
            if (! self::dihitung($b)) continue;   // tertaut modul lain / belum dicatat → tidak dihitung (cegah ganda)
            if (self::aturanDept($b['dept'] ?? null)) continue;   // dept yang tak memakai tanda event (Loyalty, E&P, VM)
            $d = (int) $b['dept_id'];
            $per[$d] ??= ['dept_id' => $d, 'dept' => (string) ($b['dept'] ?? ($namaDept[$d] ?? 'Dept #' . $d)), 'anggaran' => 0, 'realisasi' => 0, 'baris' => []];
            $nilai = (int) round((float) $b['nilai']);
            $per[$d]['realisasi'] += $nilai;
            $per[$d]['baris'][] = [
                'id_btb_item' => (int) $b['id_btb_item'], 'no_po' => (string) ($b['no_po'] ?? ''), 'no_btb' => (string) ($b['no_btb'] ?? ''),
                'nama_barang' => (string) ($b['nama_barang'] ?? ''), 'supplier' => (string) ($b['nama_supplier'] ?? ''),
                'pos' => $b['pos'] ?? null, 'nilai' => $nilai, 'tanggal' => (string) ($b['tanggal_diterima'] ?? ''), 'status' => (string) $b['status'],
            ];
        }
        foreach ($anggaran as $d => $a) {
            if ((int) $a <= 0) continue;
            $per[(int) $d] ??= ['dept_id' => (int) $d, 'dept' => $namaDept[(int) $d] ?? 'Dept #' . $d, 'anggaran' => 0, 'realisasi' => 0, 'baris' => []];
            $per[(int) $d]['anggaran'] = (int) $a;
        }
        foreach ($per as &$p) {
            $p['di_luar'] = $p['realisasi'] > 0 && $p['anggaran'] <= 0;
            $p['sisa'] = $p['anggaran'] - $p['realisasi'];
        }
        unset($p);
        $out = array_values($per);
        usort($out, fn ($a, $b) => [$b['realisasi'], $a['dept']] <=> [$a['realisasi'], $b['dept']]);
        return ['total' => array_sum(array_column($out, 'realisasi')), 'anggaran' => array_sum(array_column($out, 'anggaran')), 'dept' => $out];
    }

    /** Baris "Pengeluaran per penanggung" (dept · pos) dari hasil rangkum(). */
    public static function barisPenanggung(array $rangkum): array
    {
        $out = [];
        foreach ($rangkum['dept'] as $d) {
            if ($d['realisasi'] <= 0) continue;
            $perPos = [];
            foreach ($d['baris'] as $b) {
                $k = (string) ($b['pos'] ?? '');
                $perPos[$k] = ($perPos[$k] ?? 0) + $b['nilai'];
            }
            foreach ($perPos as $pos => $n) {
                $out[] = ['penanggung' => $d['dept'], 'pos' => $pos !== '' ? $pos : null,
                    'sumber' => 'PO FlowStore · ditandai untuk event' . ($d['di_luar'] ? ' · di luar anggaran' : ''),
                    'nilai' => $n, 'di_luar' => $d['di_luar']];
            }
        }
        return $out;
    }

    // ── DB ───────────────────────────────────────────────────────────

    /** Event yang bisa dipilih: periode bersinggungan dengan [dari, sampai], tidak ditolak. Urut tanggal mulai. */
    public function kandidat(string $dari, string $sampai): array
    {
        return $this->db->query("SELECT id, name, start_date, event_days, mall, jenis, approval_status FROM events
             WHERE start_date <= ? AND DATE_ADD(start_date, INTERVAL GREATEST(event_days, 1) - 1 DAY) >= ?
               AND (approval_status IS NULL OR approval_status <> 'rejected')
             ORDER BY start_date, name", [$sampai, $dari])->getResultArray();
    }

    /** Label pendek event untuk pilihan: "Nama · 07 Des – 03 Jan 2027 · eWalk". */
    public static function label(array $ev): string
    {
        $m = strtotime((string) $ev['start_date']);
        $s = strtotime('+' . max(0, (int) ($ev['event_days'] ?? 1) - 1) . ' days', $m);
        $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $tgl = fn ($t, $th) => date('d', $t) . ' ' . $bln[(int) date('n', $t)] . ($th ? ' ' . date('Y', $t) : '');
        $periode = $m === $s ? $tgl($m, true) : $tgl($m, date('Y', $m) !== date('Y', $s)) . ' – ' . $tgl($s, true);
        $mal = ['ewalk' => 'eWalk', 'pentacity' => 'Pentacity', 'keduanya' => 'eWalk & Pentacity'][$ev['mall'] ?? ''] ?? '';
        return $ev['name'] . ' · ' . $periode . ($mal ? ' · ' . $mal : '');
    }

    public function event(int $id): ?array
    {
        if ($id <= 0) return null;
        $ev = $this->db->table('events')->select('id, name, start_date, event_days, mall, approval_status')->where('id', $id)->get()->getRowArray();
        return $ev && ($ev['approval_status'] ?? '') !== 'rejected' ? $ev : null;
    }

    /**
     * Beri / ubah / lepas tanda event satu baris BTB milik dept. Hak akses diperiksa PEMANGGIL (sama dengan hak Catat).
     * @param ?int $eventId >0 = event, 0 / null = lepas ("bukan untuk event")
     * @return array{0:bool,1:string} [berhasil, pesan]
     */
    public function tandai(int $btbId, int $deptId, ?int $eventId, int $uid): array
    {
        $eventId = (int) $eventId;
        $ev = null;
        if ($eventId > 0) {
            $ev = $this->event($eventId);
            if (! $ev) return [false, 'Event tidak ditemukan atau ditolak.'];
        }
        $db = $this->db;
        if ($eventId > 0) {
            $d = $db->table('departments')->select('name')->where('id', $deptId)->get()->getRowArray();
            if ($a = self::aturanDept($d['name'] ?? null)) return [false, $a['pesan']];
        }
        $db->transStart();
        $p = $db->query('SELECT * FROM budget_fs_pemetaan WHERE id_btb_item = ? AND dept_id = ? FOR UPDATE', [$btbId, $deptId])->getRowArray();
        $galat = null; $lama = null;
        if (! $p) $galat = 'Baris tidak ada di antrean departemen ini.';
        elseif ($eventId > 0 && ($t = self::alasanTolak($p)) !== null) $galat = 'Tidak bisa ditandai: ' . $t . '.';
        if ($galat === null) {
            $lama = (int) ($p['event_id'] ?? 0);
            if ($lama !== $eventId || $p['event_id'] === null) {
                $db->table('budget_fs_pemetaan')->where('id', $p['id'])->update([
                    'event_id' => $eventId, 'event_oleh' => $uid, 'event_pada' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        $db->transComplete();
        if ($galat !== null) return [false, $galat];
        if (! $db->transStatus()) return [false, 'Gagal menyimpan tanda event.'];
        if ($lama === $eventId) return [true, $eventId ? 'Tanda event tidak berubah.' : 'Baris memang tidak bertanda event.'];

        $nama = function (int $id) { if ($id <= 0) return '(bukan untuk event)'; $e = $this->db->table('events')->select('name')->where('id', $id)->get()->getRowArray(); return $e ? $e['name'] . ' #' . $id : '#' . $id; };
        $f = $db->table('fs_btb_item')->select('no_btb, no_po, nama_barang')->where('id_btb_item', $btbId)->get()->getRowArray() ?: [];
        ActivityLog::captureBefore(['untuk_event' => $nama($lama)]);
        ActivityLog::captureAfter(['untuk_event' => $nama($eventId)]);
        ActivityLog::write('update', 'budget_fs', (string) $deptId,
            ($eventId ? 'Tandai event' : 'Lepas tanda event') . ' — ' . ($f['nama_barang'] ?? '') . ' (BTB ' . ($f['no_btb'] ?? '') . ' / PO ' . ($f['no_po'] ?? '') . ')',
            ['id_btb_item' => $btbId, 'status' => $p['status'], 'event_id' => $eventId ?: null]);
        return [true, $eventId ? 'Ditandai untuk event ' . $ev['name'] . '.' : 'Tanda event dilepas.'];
    }

    /** Baris pemetaan bertanda untuk event-event ini (sudah disaring di SQL; rangkum() menyaring lagi). */
    private function barisEvent(array $eventIds): array
    {
        $eventIds = array_values(array_unique(array_filter(array_map('intval', $eventIds))));
        if (! $eventIds) return [];
        try {
            return $this->db->query("SELECT p.event_id, p.dept_id, d.name AS dept, bp.nama AS pos, x.nilai, p.status, p.realisasi_id, p.tautan_modul,
                        p.creative_item_id, p.creative_realisasi_id, f.id_btb_item, f.no_po, f.no_btb, f.nama_barang, f.nama_supplier, f.tanggal_diterima
                   FROM budget_fs_pemetaan p
                   JOIN budget_realisasi x ON x.id = p.realisasi_id
                   JOIN fs_btb_item f ON f.id_btb_item = p.id_btb_item
                   LEFT JOIN budget_pos bp ON bp.id = x.pos_id
                   LEFT JOIN departments d ON d.id = p.dept_id
                  WHERE p.event_id IN (" . implode(',', $eventIds) . ") AND p.status IN ('dicatat', 'perlu_ditinjau')
                    AND p.tautan_modul IS NULL AND COALESCE(p.creative_item_id, 0) = 0 AND p.creative_realisasi_id IS NULL
                  ORDER BY d.name, f.tanggal_diterima, f.id_btb_item")->getResultArray();
        } catch (\Throwable $e) {
            return [];   // migrasi belum jalan
        }
    }

    /** Anggaran per dept di event (event_budgets), tanpa baris otomatis Program Loyalty. @return array<int,array<int,int>> [event_id => [dept_id => jumlah]] */
    private function anggaran(array $eventIds): array
    {
        if (! $eventIds) return [];
        $out = [];
        foreach ($this->db->table('event_budgets')->select('event_id, department_id, SUM(jumlah) AS n')->whereIn('event_id', $eventIds)
                     ->whereNotIn('kategori', self::KATEGORI_OTOMATIS)->groupBy('event_id, department_id')->get()->getResultArray() as $r) {
            $out[(int) $r['event_id']][(int) $r['department_id']] = (int) $r['n'];
        }
        return $out;
    }

    /** Rangkuman satu event: total, per dept (anggaran, realisasi, di_luar, baris PO + url balik ke tab FlowStore). */
    public function untukEvent(int $eventId): array
    {
        $baris = $this->barisEvent([$eventId]);
        $ang = $this->anggaran([$eventId])[$eventId] ?? [];
        $nama = $ang ? array_column($this->db->table('departments')->select('id, name')->whereIn('id', array_keys($ang))->get()->getResultArray(), 'name', 'id') : [];
        $r = self::rangkum($baris, $ang, $nama);
        foreach ($r['dept'] as &$d) {
            foreach ($d['baris'] as &$b) {
                $b['url'] = base_url('budget-dept/flowstore') . '?' . http_build_query(['dept' => $d['dept_id'], 'tahun' => substr($b['tanggal'], 0, 4) ?: date('Y'), 'status' => 'semua', 'q' => $b['no_btb'] ?: $b['no_po']]);
            }
            unset($b);
        }
        unset($d);
        return $r;
    }

    /** @return array<int,int> [event_id => total biaya PO bertanda] */
    public function totalBulk(array $eventIds): array
    {
        $out = array_fill_keys(array_map('intval', $eventIds), 0);
        foreach ($this->barisEvent($eventIds) as $b) {
            if (self::dihitung($b)) $out[(int) $b['event_id']] += (int) round((float) $b['nilai']);
        }
        return $out;
    }

    public function totalEvent(int $eventId): int
    {
        return $this->totalBulk([$eventId])[$eventId] ?? 0;
    }
}

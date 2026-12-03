<?php

namespace App\Controllers;

use App\Models\LoyaltyProgramModel;
use App\Models\LoyaltyRealisasiModel;
use App\Models\LoyaltyHadiahItemModel;
use App\Models\LoyaltyHadiahRealisasiModel;
use App\Models\LoyaltyVoucherItemModel;
use App\Models\LoyaltyVoucherRealisasiModel;
use App\Models\EventLoyaltyModel;
use App\Models\EventLoyaltyRealisasiModel;
use App\Models\EventLoyaltyVoucherItemModel;
use App\Models\EventLoyaltyVoucherRealisasiModel;
use App\Models\EventLoyaltyHadiahItemModel;
use App\Models\EventLoyaltyHadiahRealisasiModel;
use App\Libraries\ActivityLog;
use App\Models\StockBarangModel;
use App\Models\StockBarangLogModel;
use App\Models\StockVoucherBatchModel;
use App\Models\StockVoucherKodeModel;
use App\Models\StockVoucherLogModel;
use App\Models\TenantModel;
use App\Models\LoyaltySummaryAnalysisModel;

class LoyaltyCtrl extends BaseController
{
    // ── Aturan kelengkapan analisa bulanan (Summary Loyalty) ──────────────
    /** true = cetak Laporan Bulanan ditolak bila ada program relevan yang analisanya belum lengkap. */
    public const WAJIB_LENGKAP_CETAK = true;
    /** Aturan hanya berlaku untuk bulan berjalan + sekian bulan sebelumnya; bulan lebih lama = arsip (cetak bebas). */
    public const BATAS_BULAN_WAJIB   = 2;
    /** Panjang minimum (karakter, setelah trim) tiap kolom analisa yang wajib. */
    public const ANALISA_MIN_KARAKTER = 10;
    /** Batas lunak per kolom: lebih dari ini hanya diperingatkan di layar. */
    public const ANALISA_MAKS_LUNAK  = 1000;
    /** Batas keras per kolom: server menolak isian BARU/BERUBAH yang lebih panjang (data lama yang tak berubah tetap boleh). */
    public const ANALISA_MAKS_KERAS  = 2000;
    /** Kolom analisa => label. */
    public const KOLOM_ANALISA = ['highlight' => 'Highlight', 'kendala' => 'Kendala', 'tindak_lanjut' => 'Tindak Lanjut'];

    /** Trim yang sama persis dengan JS (spasi Unicode, NBSP, BOM). */
    public static function analisaTrim(string $t): string
    {
        return (string) preg_replace('/^[\p{Z}\s\x{FEFF}]+|[\p{Z}\s\x{FEFF}]+$/u', '', $t);
    }

    /**
     * Isian sah: >= ANALISA_MIN_KARAKTER karakter (titik kode, setelah trim), memuat sedikitnya satu huruf,
     * dan bukan pengulangan satu karakter. Logika yang sama ada di loyalty-summary.js (analisaSah).
     */
    public static function analisaTeksSah(string $t): bool
    {
        $t = self::analisaTrim($t);
        if (mb_strlen($t, 'UTF-8') < self::ANALISA_MIN_KARAKTER) return false;
        if (! preg_match('/\p{L}/u', $t)) return false;
        $tanpaSpasi = (string) preg_replace('/[\p{Z}\s\x{FEFF}]+/u', '', $t);
        $huruf = preg_split('//u', mb_strtolower($tanpaSpasi, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return count(array_unique($huruf)) > 1;
    }

    /** Kolom yang wajib menurut status program: done|notarget => Highlight saja; partial|belum => ketiganya. */
    public static function analisaKolomWajib(string $status): array
    {
        return in_array($status, ['partial', 'belum', 'sebagian'], true) ? array_keys(self::KOLOM_ANALISA) : ['highlight'];
    }

    /** Evaluasi satu analisa terhadap status: ['lengkap'=>bool,'kurang'=>[kolom],'draf'=>bool(ada isi)]. */
    public static function analisaEvaluasi(string $status, array $an): array
    {
        $kurang = [];
        foreach (self::analisaKolomWajib($status) as $k) {
            if (! self::analisaTeksSah((string)($an[$k] ?? ''))) $kurang[] = $k;
        }
        $draf = false;
        foreach (array_keys(self::KOLOM_ANALISA) as $k) {
            if (self::analisaTrim((string)($an[$k] ?? '')) !== '' ) { $draf = true; break; }
        }
        return ['lengkap' => $kurang === [], 'kurang' => $kurang, 'draf' => $draf];
    }

    /** Apakah aturan kelengkapan berlaku untuk bulan ini (bulan berjalan + BATAS_BULAN_WAJIB bulan sebelumnya)? */
    public static function bulanBerlaku(string $bulan): bool
    {
        $awal = date('Y-m', strtotime('first day of this month -' . self::BATAS_BULAN_WAJIB . ' months'));
        return $bulan >= $awal && $bulan <= date('Y-m');
    }

    /**
     * Program (SEMUA, urutan sama dengan tabel Summary) beserta status target & apakah relevan di bulan itu.
     * Logika status/relevansi disalin dari view summary.php agar penjaga cetak & respons simpan selaras.
     * @return array<string,array{key:string,nama:string,status:string,relevan:bool}>
     */
    private function petaProgramBulan(string $bulan): array
    {
        $programs      = $this->mergePrograms();
        $standaloneIds = array_column(array_filter($programs, fn($p) => $p['source'] === 'standalone'), 'id');
        $eventIds      = array_column(array_filter($programs, fn($p) => $p['source'] === 'event'), 'id');

        $sModel = new LoyaltyRealisasiModel();      $eModel  = new EventLoyaltyRealisasiModel();
        $vrModel = new LoyaltyVoucherRealisasiModel(); $evrModel = new EventLoyaltyVoucherRealisasiModel();
        $hrModel = new LoyaltyHadiahRealisasiModel();  $ehrModel = new EventLoyaltyHadiahRealisasiModel();

        $vGroup  = (new LoyaltyVoucherItemModel())->getByPrograms($standaloneIds);
        $evGroup = (new EventLoyaltyVoucherItemModel())->getByPrograms($eventIds);
        $hGroup  = (new LoyaltyHadiahItemModel())->getByPrograms($standaloneIds);
        $ehGroup = (new EventLoyaltyHadiahItemModel())->getByPrograms($eventIds);
        $ids = fn(array $g): array => array_merge([], ...array_map(fn($items) => array_column($items, 'id'), array_values($g)));
        $vIds = $ids($vGroup); $evIds = $ids($evGroup); $hIds = $ids($hGroup); $ehIds = $ids($ehGroup);

        $monthly = []; $cum = [];
        foreach ($sModel->getMonthlyByPrograms($bulan, $standaloneIds) as $id => $d) $monthly['s_' . $id] = $d;
        foreach ($eModel->getMonthlyByPrograms($bulan, $eventIds) as $id => $d)      $monthly['e_' . $id] = $d;
        foreach ($sModel->getCumulativeByPrograms($bulan, $standaloneIds) as $id => $d) $cum['s_' . $id] = $d;
        foreach ($eModel->getCumulativeByPrograms($bulan, $eventIds) as $id => $d)      $cum['e_' . $id] = $d;

        $aggV = function (array $group, array $perItem): array {
            $out = [];
            foreach ($group as $pid => $items) {
                $out[$pid] = ['total_tersebar' => 0, 'total_terpakai' => 0];
                foreach ($items as $vi) {
                    if ($vd = ($perItem[$vi['id']] ?? null)) {
                        $out[$pid]['total_tersebar'] += (int)$vd['total_tersebar'];
                        $out[$pid]['total_terpakai'] += (int)$vd['total_terpakai'];
                    }
                }
            }
            return $out;
        };
        $aggH = function (array $group, array $perItem): array {
            $out = [];
            foreach ($group as $pid => $items) {
                $out[$pid] = 0;
                foreach ($items as $hi) $out[$pid] += (int)($perItem[$hi['id']] ?? 0);
            }
            return $out;
        };
        $vMon  = $aggV($vGroup,  $vrModel->getMonthlyByItems($bulan, $vIds));
        $evMon = $aggV($evGroup, $evrModel->getMonthlyByItems($bulan, $evIds));
        $vCum  = $aggV($vGroup,  $vrModel->getCumulativeByItems($bulan, $vIds));
        $evCum = $aggV($evGroup, $evrModel->getCumulativeByItems($bulan, $evIds));
        $hMon  = $aggH($hGroup,  $hrModel->getMonthlyByItems($bulan, $hIds));
        $ehMon = $aggH($ehGroup, $ehrModel->getMonthlyByItems($bulan, $ehIds));

        $awal = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));
        $semua = [];
        foreach ($programs as $p) {
            $isS = $p['source'] === 'standalone';
            $key = ($isS ? 's_' : 'e_') . $p['id'];
            $pid = $p['id'];

            // — relevansi (sama dengan $progInMonth di view)
            $mulai   = $isS ? ($p['tanggal_mulai'] ?? '')   : ($p['event_start_date'] ?? '');
            $selesai = $isS ? ($p['tanggal_selesai'] ?? '') : ($p['event_start_date'] ?? '');
            $md = $monthly[$key] ?? [];
            $vd = $isS ? ($vMon[$pid] ?? []) : ($evMon[$pid] ?? []);
            $relevan = ($mulai && $mulai <= $akhir && (empty($selesai) || $selesai >= $awal))
                || (int)($md['total_jumlah'] ?? 0) > 0 || (int)($md['total_member_aktif'] ?? 0) > 0
                || (int)($vd['total_tersebar'] ?? 0) > 0 || (int)($vd['total_terpakai'] ?? 0) > 0
                || ($isS ? (int)($hMon[$pid] ?? 0) : (int)($ehMon[$pid] ?? 0)) > 0;

            // — status target (sama dengan $buildCardData di view)
            $c = $cum[$key] ?? [];
            $vcd = $isS ? ($vCum[$pid] ?? []) : ($evCum[$pid] ?? []);
            $vQuota = 0;
            if ($isS && ($p['target_type'] ?? '') === 'evoucher' && ($p['total_voucher'] ?? 0) > 0) $vQuota = (int)$p['total_voucher'];
            elseif (! $isS && isset($evGroup[$pid])) $vQuota = array_sum(array_column($evGroup[$pid], 'total_diterbitkan'));
            $tgt = 0; $ach = 0;
            if (($p['target_peserta'] ?? 0) > 0)      { $tgt++; if ((int)($c['total_jumlah'] ?? 0)       >= (int)$p['target_peserta'])      $ach++; }
            if (($p['target_member_aktif'] ?? 0) > 0) { $tgt++; if ((int)($c['total_member_aktif'] ?? 0) >= (int)$p['target_member_aktif']) $ach++; }
            if ($vQuota > 0)                          { $tgt++; if ((int)($vcd['total_terpakai'] ?? 0)   >= $vQuota)                        $ach++; }
            $status = $tgt === 0 ? 'notarget' : ($ach === $tgt ? 'done' : ($ach > 0 ? 'partial' : 'belum'));

            $semua[$key] = ['key' => $key, 'nama' => (string)($p['nama_program'] ?? ''), 'status' => $status, 'relevan' => $relevan,
                            'grup' => $p['source'] === 'event' ? 2 : (($p['status'] ?? 'active') === 'inactive' ? 1 : 0)];
        }
        // urutan view: standalone aktif, non-aktif, event
        uasort($semua, fn($a, $b) => $a['grup'] <=> $b['grup']);
        return $semua;
    }

    /** Ringkasan kelengkapan satu bulan: program relevan yang belum lengkap + apakah aturan berlaku. */
    private function aturanBulan(string $bulan): array
    {
        $peta = $this->petaProgramBulan($bulan);
        $an   = (new LoyaltySummaryAnalysisModel())->getMapByMonth($bulan);
        $relevan = 0; $belum = [];
        foreach ($peta as $key => $p) {
            if (! $p['relevan']) continue;
            $relevan++;
            $ev = self::analisaEvaluasi($p['status'], $an[$key] ?? []);
            if (! $ev['lengkap']) $belum[$key] = ['nama' => $p['nama'], 'status' => $p['status'], 'kurang' => $ev['kurang']];
        }
        return ['berlaku' => self::bulanBerlaku($bulan), 'relevan' => $relevan, 'belum' => $belum];
    }

    /**
     * Program masih berjalan = status aktif DAN (bila standalone) belum dikunci.
     * Kunci = dievaluasi & ditutup; tidak mengubah kolom status. Dipakai KPI &
     * tab "Program Aktif" di loyalty_program/index agar angkanya sama.
     */
    public static function berjalan(array $p): bool
    {
        return ($p['status'] ?? 'active') === 'active'
            && ! (($p['source'] ?? '') === 'standalone' && ! empty($p['locked']));
    }

    /**
     * Program masih "berjalan" tetapi periodenya sudah lewat (belum dikunci / dinonaktifkan).
     * Tetap di tab Program Aktif karena masih perlu dievaluasi & dikunci (tab Closed = terkunci/nonaktif),
     * tetapi diberi penanda. Standalone: tanggal selesai (atau mulai bila tanpa selesai); event: hari terakhir event.
     */
    public static function lewatPeriode(array $p, ?string $hariIni = null): bool
    {
        if (! self::berjalan($p)) return false;
        $akhir = ($p['source'] ?? '') === 'event'
            ? (string) ($p['event_end_date'] ?? '')
            : (string) (($p['tanggal_selesai'] ?? '') ?: ($p['tanggal_mulai'] ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}/', $akhir)) return false;
        return substr($akhir, 0, 10) < ($hariIni ?? date('Y-m-d'));
    }

    private function mergePrograms(): array
    {
        $standalone = (new LoyaltyProgramModel())->getAll();
        foreach ($standalone as &$p) { $p['source'] = 'standalone'; $p['event_name'] = null; }
        unset($p);

        $eventPrograms = (new EventLoyaltyModel())->getAllWithEvent();
        foreach ($eventPrograms as &$p) {
            $p['source'] = 'event';
            $p['status'] = $p['completion_id'] ? 'inactive' : 'active';
        }
        unset($p);

        return array_merge($standalone, $eventPrograms);
    }

    private function mergeRealisasi(array $programs): array
    {
        $standaloneIds = [];
        $eventIds      = [];
        foreach ($programs as $p) {
            if ($p['source'] === 'standalone') $standaloneIds[] = $p['id'];
            else                               $eventIds[]      = $p['id'];
        }

        $sRealisasi = (new LoyaltyRealisasiModel())->getGroupedByPrograms($standaloneIds);
        $eRealisasi = (new EventLoyaltyRealisasiModel())->getGroupedByPrograms($eventIds);

        $merged = [];
        foreach ($sRealisasi as $id => $data) { $merged['s_' . $id] = $data; }
        foreach ($eRealisasi as $id => $data) { $merged['e_' . $id] = $data; }
        return $merged;
    }

    private function syncBudget(int $programId): void
    {
        $voucherItems = (new LoyaltyVoucherItemModel())->where('program_id', $programId)->findAll();
        $hadiahItems  = (new LoyaltyHadiahItemModel())->where('program_id', $programId)->findAll();

        $budget = 0;
        foreach ($voucherItems as $vi) { $budget += (int)$vi['total_diterbitkan'] * (int)$vi['nilai_voucher']; }
        foreach ($hadiahItems  as $hi) { $budget += (int)$hi['stok']              * (int)$hi['nilai_satuan'];  }

        (new LoyaltyProgramModel())->update($programId, ['budget' => $budget]);
    }

    public function index()
    {
        if (! $this->canViewMenu('loyalty_main')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }
        $programs  = $this->mergePrograms();
        $realisasi = $this->mergeRealisasi($programs);

        $standaloneProgIds = array_column(
            array_filter($programs, fn($p) => $p['source'] === 'standalone'),
            'id'
        );

        $hadiahItems     = (new LoyaltyHadiahItemModel())->getByPrograms($standaloneProgIds);
        $allHadiahIds    = array_merge(...array_map(fn($items) => array_column($items, 'id'), $hadiahItems ?: [[]]));
        $hadiahRealisasi = (new LoyaltyHadiahRealisasiModel())->getGroupedByItems($allHadiahIds);

        $voucherItems     = (new LoyaltyVoucherItemModel())->getByPrograms($standaloneProgIds);
        $allVoucherIds    = array_merge(...array_map(fn($items) => array_column($items, 'id'), $voucherItems ?: [[]]));
        $voucherRealisasi = (new LoyaltyVoucherRealisasiModel())->getGroupedByItems($allVoucherIds);

        // KPI: member from realisasi.jumlah, voucher terpakai from per-item data
        $totalMemberKpi   = 0;
        $targetMemberKpi  = 0;
        $totalTerpakaiKpi = 0;
        foreach ($programs as $p) {
            if (! self::berjalan($p)) continue;   // sama dengan tab "Program Aktif" (terkunci = selesai)
            $key = ($p['source'] === 'standalone' ? 's_' : 'e_') . $p['id'];
            $totalMemberKpi  += (int)($realisasi[$key]['total'] ?? 0);
            $targetMemberKpi += (int)($p['target_peserta'] ?? 0);
        }
        foreach ($standaloneProgIds as $pid) {
            foreach ($voucherItems[$pid] ?? [] as $vi) {
                $totalTerpakaiKpi += (int)($voucherRealisasi[$vi['id']]['total_terpakai'] ?? 0);
            }
        }

        $totalBudget = array_sum(array_column($programs, 'budget'));
        $activeCount = count(array_filter($programs, [self::class, 'berjalan']));

        return view('loyalty_program/index', [
            'user'             => $this->currentUser(),
            'programs'         => $programs,
            'realisasi'        => $realisasi,
            'hadiahItems'      => $hadiahItems,
            'hadiahRealisasi'  => $hadiahRealisasi,
            'voucherItems'     => $voucherItems,
            'voucherRealisasi' => $voucherRealisasi,
            'totalBudget'      => $totalBudget,
            'activeCount'      => $activeCount,
            'totalMemberKpi'   => $totalMemberKpi,
            'targetMemberKpi'  => $targetMemberKpi,
            'totalTerpakaiKpi' => $totalTerpakaiKpi,
            'canEdit'          => $this->canEditMenu('loyalty_main'),
            'stockBarang'      => (new StockBarangModel())->getAll(),
            'stockVoucherBatch'=> (new StockVoucherBatchModel())->getAvailable(),
            'tenants'          => (new TenantModel())->getActive(),
        ]);
    }

    // ── Hadiah items ─────────────────────────────────────────────────────────

    private function assertNotLocked(int $programId): bool
    {
        return ! (new LoyaltyProgramModel())->isLocked($programId);
    }

    public function storeHadiahItem(int $programId)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($programId)) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Program terkunci.');
        $post  = $this->request->getPost();
        $clean = fn($v) => (int)str_replace([',', '.', ' '], '', $v ?? 0);
        $hadiahModel = new LoyaltyHadiahItemModel();
        $barangId   = ($post['barang_id'] ?? '') !== '' ? (int)$post['barang_id'] : null;
        $batchId    = ($post['batch_id']  ?? '') !== '' ? (int)$post['batch_id']  : null;
        $namaHadiah = $post['nama_hadiah'] ?? null;
        $nilaiSatuan = $clean($post['nilai_satuan']);
        $stok        = (int)($post['stok'] ?? 0);
        if ($barangId) {
            $barang      = (new StockBarangModel())->find($barangId);
            $namaHadiah  = $barang['nama_barang'] ?? $namaHadiah;
            $nilaiSatuan = (int)($barang['nilai_satuan'] ?? $nilaiSatuan);
            if ($stok > 0 && $stok > ((int)$barang['stok_tersedia'] - (int)$barang['stok_reserved'])) {
                return redirect()->to('/loyalty#program-s-'.$programId)->with('error', StockBarangModel::pesanAlokasiMelebihi((string)($barang['nama_barang'] ?? ''), $stok, (int)$barang['stok_tersedia'] - (int)$barang['stok_reserved']));
            }
            if ($stok <= 0) $stok = max(0, (int)$barang['stok_tersedia'] - (int)$barang['stok_reserved']);
        } elseif ($batchId) {
            $batch       = (new StockVoucherBatchModel())->find($batchId);
            $namaHadiah  = $batch['nama_voucher'] ?? $namaHadiah;
            $nilaiSatuan = (int)($batch['nilai_voucher'] ?? $nilaiSatuan);
            if ($stok <= 0) $stok = (int)($batch['sisa_kode'] ?? 0);
        }
        $hadiahModel->insert([
            'program_id'   => $programId,
            'barang_id'    => $barangId,
            'batch_id'     => $batchId,
            'nama_hadiah'  => $namaHadiah,
            'stok'         => $stok,
            'nilai_satuan' => $nilaiSatuan,
            'catatan'      => $post['catatan'] ?? null,
            'created_by'   => $this->currentUser()['id'],
        ]);
        if ($barangId && $stok > 0) (new StockBarangModel())->reserveStock($barangId, $stok);
        if ($batchId  && $stok > 0) (new StockVoucherBatchModel())->reserveSisa($batchId, $stok);
        $this->syncBudget($programId);
        ActivityLog::write('create', 'loyalty_hadiah_item', (string)$hadiahModel->getInsertID(), $namaHadiah, ['program_id' => $programId]);
        return redirect()->to('/loyalty#program-s-' . $programId)->with('success', 'Item hadiah berhasil ditambahkan.');
    }

    public function updateHadiahItem(int $programId, int $itemId)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($programId)) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Program terkunci.');
        $hadiahModel = new LoyaltyHadiahItemModel();
        $old = $hadiahModel->find($itemId);
        if (! $old) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Item tidak ditemukan.');
        $post        = $this->request->getPost();
        $clean       = fn($v) => (int)str_replace([',', '.', ' '], '', $v ?? 0);
        $newStok     = (int)($post['stok'] ?? (int)$old['stok']);
        $namaHadiah  = $post['nama_hadiah'] ?? $old['nama_hadiah'];
        $nilaiSatuan = ($post['nilai_satuan'] ?? '') !== '' ? $clean($post['nilai_satuan']) : (int)$old['nilai_satuan'];
        if (! empty($old['barang_id']) && ($newStok - (int)$old['stok']) > 0) {
            $bebas = (new StockBarangModel())->bebas((int)$old['barang_id']);
            if (($newStok - (int)$old['stok']) > $bebas) {
                return redirect()->to('/loyalty#program-s-'.$programId)->with('error', StockBarangModel::pesanAlokasiMelebihi((string)($old['nama_hadiah'] ?? ''), $newStok - (int)$old['stok'], $bebas));
            }
        }
        ActivityLog::captureBefore($old);
        $hiData = [
            'nama_hadiah'  => $namaHadiah,
            'stok'         => $newStok,
            'nilai_satuan' => $nilaiSatuan,
            'catatan'      => $post['catatan'] ?? null,
        ];
        $hadiahModel->update($itemId, $hiData);
        ActivityLog::captureAfter($hiData);
        if (! empty($old['barang_id'])) {
            $delta = $newStok - (int)$old['stok'];
            if ($delta > 0) (new StockBarangModel())->reserveStock((int)$old['barang_id'], $delta);
            elseif ($delta < 0) (new StockBarangModel())->releaseStock((int)$old['barang_id'], abs($delta));
        }
        if (! empty($old['batch_id'])) {
            $delta = $newStok - (int)$old['stok'];
            if ($delta > 0) (new StockVoucherBatchModel())->reserveSisa((int)$old['batch_id'], $delta);
            elseif ($delta < 0) (new StockVoucherBatchModel())->releaseSisa((int)$old['batch_id'], abs($delta));
        }
        $this->syncBudget($programId);
        ActivityLog::write('update', 'loyalty_hadiah_item', (string)$itemId, $namaHadiah, ['program_id' => $programId]);
        return redirect()->to('/loyalty#program-s-' . $programId)->with('success', 'Item hadiah berhasil diperbarui.');
    }

    public function deleteHadiahItem(int $programId, int $itemId)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($programId)) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Program terkunci.');
        $hadiahModel = new LoyaltyHadiahItemModel();
        $item = $hadiahModel->find($itemId);
        if ($item) {
            $realized = (int)(db_connect()->table('loyalty_hadiah_realisasi')
                ->selectSum('jumlah_dibagikan')->where('item_id', $itemId)
                ->get()->getRowArray()['jumlah_dibagikan'] ?? 0);
            $unrealized = max(0, (int)$item['stok'] - $realized);
            if ($unrealized > 0 && ! empty($item['barang_id'])) (new StockBarangModel())->releaseStock((int)$item['barang_id'], $unrealized);
            if ($unrealized > 0 && ! empty($item['batch_id']))  (new StockVoucherBatchModel())->releaseSisa((int)$item['batch_id'], $unrealized);
        }
        (new LoyaltyHadiahRealisasiModel())->where('item_id', $itemId)->delete();
        $hadiahModel->delete($itemId);
        $this->syncBudget($programId);
        ActivityLog::write('delete', 'loyalty_hadiah_item', (string)$itemId, $item['nama_hadiah'] ?? '', ['program_id' => $programId]);
        return redirect()->to('/loyalty#program-s-' . $programId)->with('success', 'Item hadiah dihapus.');
    }

    // Upload foto bukti realisasi (wajib untuk barang & voucher fisik). Return [filename|null, error|null].
    private function uploadRealisasiFoto(): array
    {
        $file = $this->request->getFile('foto');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return [null, 'Foto bukti wajib diupload sebelum menyimpan realisasi.'];
        }
        if ($err = $this->validateUpload($file, self::MIME_IMAGE, 10)) {
            return [null, $err];
        }
        $name = 'lr_' . time() . '_' . bin2hex(random_bytes(5)) . '.' . $this->safeExt($file);
        $file->move(FCPATH . 'uploads/loyalty-realisasi', $name);
        $name = \App\Libraries\ImageCompressor::normalizeUpload(FCPATH . 'uploads/loyalty-realisasi', $name);
        return [$name, null];
    }

    public function storeHadiahRealisasi(int $programId, int $itemId)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($programId)) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Program terkunci.');
        $post = $this->request->getPost();
        if (empty($post['tanggal'])) return redirect()->to('/loyalty')->with('error', 'Tanggal wajib diisi.');
        $jumlahCek = (int)($post['jumlah_dibagikan'] ?? 0);
        if (($post['kode_id'] ?? '') === '' && $jumlahCek > 0) {
            $itemCek = (new LoyaltyHadiahItemModel())->find($itemId);
            if (! empty($itemCek['barang_id'])) {
                $tersediaCek = (new StockBarangModel())->tersedia((int)$itemCek['barang_id']);
                if ($jumlahCek > $tersediaCek) {
                    return redirect()->to('/loyalty#program-s-'.$programId)->with('error', StockBarangModel::pesanRealisasiMelebihi((string)($itemCek['nama_hadiah'] ?? ''), $jumlahCek, $tersediaCek));
                }
            }
        }
        [$fotoName, $fotoErr] = $this->uploadRealisasiFoto();
        if ($fotoErr) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', $fotoErr);
        $userId  = $this->currentUser()['id'];
        $jumlah  = (int)($post['jumlah_dibagikan'] ?? 0);
        $kodeId  = ($post['kode_id'] ?? '') !== '' ? (int)$post['kode_id'] : null;
        $hrModel = new LoyaltyHadiahRealisasiModel();
        $hrModel->insert([
            'program_id'       => $programId,
            'item_id'          => $itemId,
            'nama_penerima'    => ($post['nama_penerima'] ?? '') ?: null,
            'kode_id'          => $kodeId,
            'tanggal'          => $post['tanggal'],
            'jumlah_dibagikan' => $kodeId ? 1 : $jumlah,
            'catatan'          => $post['catatan'] ?? null,
            'foto'             => $fotoName,
            'created_by'       => $userId,
        ]);
        $rid = $hrModel->getInsertID();

        $item = (new LoyaltyHadiahItemModel())->find($itemId);
        if ($kodeId) {
            // Assign kode voucher fisik
            (new StockVoucherKodeModel())->assign($kodeId, $post['nama_penerima'] ?? '', 'standalone', $programId, $itemId, (int)$rid);
            if (! empty($item['batch_id'])) {
                $svBatch = new StockVoucherBatchModel();
                $svSisa  = (int)($svBatch->find((int)$item['batch_id'])['sisa_kode'] ?? 0);
                $svBatch->deductSisa((int)$item['batch_id']);
                $svBatch->releaseSisa((int)$item['batch_id']); // reservation terpenuhi
                (new StockVoucherLogModel())->record((int)$item['batch_id'], 'keluar', 1, $svSisa, 'program', $programId, $this->currentUser()['id'], 'Distribusi via program');
            }
        } elseif (! empty($item['barang_id']) && $jumlah > 0) {
            // Kurangi stok barang fisik + release reservation (terealisasi)
            $barangModel = new StockBarangModel();
            $barang      = $barangModel->find((int)$item['barang_id']);
            $barangModel->deductStock((int)$item['barang_id'], $jumlah);
            $barangModel->releaseStock((int)$item['barang_id'], $jumlah);
            (new StockBarangLogModel())->writeKeluar((int)$item['barang_id'], $jumlah, (int)$barang['stok_tersedia'], 'loyalty_program', $programId, $post['tanggal'], $userId, $post['catatan'] ?? null);
        }

        ActivityLog::write('create', 'loyalty_hadiah_realisasi', (string)$rid, $post['tanggal'], ['program_id' => $programId, 'item_id' => $itemId]);
        return redirect()->to('/loyalty#program-s-' . $programId)->with('success', 'Realisasi disimpan.');
    }

    public function deleteHadiahRealisasi(int $programId, int $itemId, int $rid)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($programId)) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Program terkunci.');
        $hrModel = new LoyaltyHadiahRealisasiModel();
        $entry   = $hrModel->find($rid);
        $hrModel->delete($rid);

        if ($entry) {
            if (! empty($entry['foto'])) { $f = FCPATH . 'uploads/loyalty-realisasi/' . $entry['foto']; if (is_file($f)) @unlink($f); }
            $item = (new LoyaltyHadiahItemModel())->find($itemId);
            if (! empty($entry['kode_id'])) {
                // Kembalikan kode voucher fisik
                (new StockVoucherKodeModel())->unassign((int)$entry['kode_id']);
                if (! empty($item['batch_id'])) {
                    $svBatch = new StockVoucherBatchModel();
                    $svSisa  = (int)($svBatch->find((int)$item['batch_id'])['sisa_kode'] ?? 0);
                    $svBatch->restoreSisa((int)$item['batch_id']);
                    $svBatch->reserveSisa((int)$item['batch_id']); // restore reservation
                    (new StockVoucherLogModel())->record((int)$item['batch_id'], 'retur', 1, $svSisa, 'program_batal', $programId, $this->currentUser()['id'], 'Batal realisasi program');
                }
            } elseif (! empty($item['barang_id']) && (int)($entry['jumlah_dibagikan'] ?? 0) > 0) {
                // Kembalikan stok barang fisik + restore reservation
                $jumlah      = (int)$entry['jumlah_dibagikan'];
                $barangModel = new StockBarangModel();
                $barang      = $barangModel->find((int)$item['barang_id']);
                $barangModel->restoreStock((int)$item['barang_id'], $jumlah);
                $barangModel->reserveStock((int)$item['barang_id'], $jumlah);
                (new StockBarangLogModel())->writeMasuk((int)$item['barang_id'], $jumlah, (int)$barang['stok_tersedia'], $entry['tanggal'], $this->currentUser()['id'], 'Rollback realisasi #'.$rid);
            }
        }

        ActivityLog::write('delete', 'loyalty_hadiah_realisasi', (string)$rid, '', ['program_id' => $programId]);
        return redirect()->to('/loyalty#program-s-' . $programId)->with('success', 'Entri realisasi dihapus.');
    }

    // ── Voucher items ─────────────────────────────────────────────────────────

    public function storeVoucherItem(int $programId)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($programId)) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Program terkunci.');
        $post       = $this->request->getPost();
        $clean      = fn($v) => (int)str_replace([',', '.', ' '], '', $v ?? 0);
        $penyerapan = ($post['target_penyerapan'] ?? '') !== '' ? (float)$post['target_penyerapan'] : null;
        $voucherModel = new LoyaltyVoucherItemModel();
        $batchId    = ($post['batch_id'] ?? '') !== '' ? (int)$post['batch_id'] : null;
        $namaVoucher = $post['nama_voucher'] ?? null;
        $nilaiVoucher = $clean($post['nilai_voucher']);
        if ($batchId) {
            $batch       = (new StockVoucherBatchModel())->find($batchId);
            $namaVoucher  = $batch['nama_voucher'] ?? $namaVoucher;
            $nilaiVoucher = $batch['nilai_voucher'] ?? $nilaiVoucher;
        }
        $voucherModel->insert([
            'program_id'        => $programId,
            'batch_id'          => $batchId,
            'nama_voucher'      => $namaVoucher,
            'nilai_voucher'     => $nilaiVoucher,
            'total_diterbitkan' => $batchId ? ($batch['sisa_kode'] ?? 0) : (int)($post['total_diterbitkan'] ?? 0),
            'target_penyerapan' => $penyerapan,
            'catatan'           => $post['catatan'] ?? null,
            'created_by'        => $this->currentUser()['id'],
        ]);
        $this->syncBudget($programId);
        ActivityLog::write('create', 'loyalty_voucher_item', (string)$voucherModel->getInsertID(), $post['nama_voucher'], ['program_id' => $programId]);
        return redirect()->to('/loyalty#program-s-' . $programId)->with('success', 'Voucher berhasil ditambahkan.');
    }

    public function deleteVoucherItem(int $programId, int $itemId)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($programId)) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Program terkunci.');
        $voucherModel = new LoyaltyVoucherItemModel();
        $item = $voucherModel->find($itemId);
        (new LoyaltyVoucherRealisasiModel())->where('item_id', $itemId)->delete();
        $voucherModel->delete($itemId);
        $this->syncBudget($programId);
        ActivityLog::write('delete', 'loyalty_voucher_item', (string)$itemId, $item['nama_voucher'] ?? '', ['program_id' => $programId]);
        return redirect()->to('/loyalty#program-s-' . $programId)->with('success', 'Voucher dihapus.');
    }

    public function storeVoucherRealisasi(int $programId, int $itemId)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($programId)) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Program terkunci.');
        $post = $this->request->getPost();
        if (empty($post['tanggal'])) return redirect()->to('/loyalty')->with('error', 'Tanggal wajib diisi.');
        // Foto wajib hanya untuk voucher FISIK (punya batch). E-voucher tidak perlu.
        $vItem    = (new LoyaltyVoucherItemModel())->find($itemId);
        $fotoName = null;
        if (! empty($vItem['batch_id'])) {
            [$fotoName, $fotoErr] = $this->uploadRealisasiFoto();
            if ($fotoErr) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', $fotoErr);
        }
        $userId  = $this->currentUser()['id'];
        $kodeId  = ($post['kode_id'] ?? '') !== '' ? (int)$post['kode_id'] : null;
        $vrModel = new LoyaltyVoucherRealisasiModel();
        $vrModel->insert([
            'program_id'    => $programId,
            'item_id'       => $itemId,
            'kode_id'       => $kodeId,
            'nama_penerima' => ($post['nama_penerima'] ?? '') ?: null,
            'tanggal'       => $post['tanggal'],
            'tersebar'      => $kodeId ? 1 : (int)($post['tersebar'] ?? 0),
            'terpakai'      => (int)($post['terpakai'] ?? 0),
            'catatan'       => $post['catatan'] ?? null,
            'foto'          => $fotoName,
            'created_by'    => $userId,
        ]);
        $rid = $vrModel->getInsertID();

        // Assign kode dan kurangi sisa batch
        if ($kodeId) {
            $item = (new LoyaltyVoucherItemModel())->find($itemId);
            (new StockVoucherKodeModel())->assign($kodeId, $post['nama_penerima'] ?? '', 'standalone', $programId, $itemId, (int)$rid);
            if (! empty($item['batch_id'])) {
                (new StockVoucherBatchModel())->deductSisa((int)$item['batch_id']);
            }
        }

        ActivityLog::write('create', 'loyalty_voucher_realisasi', (string)$rid, $post['tanggal'], ['program_id' => $programId, 'item_id' => $itemId]);
        return redirect()->to('/loyalty#program-s-' . $programId)->with('success', 'Realisasi voucher disimpan.');
    }

    public function deleteVoucherRealisasi(int $programId, int $itemId, int $rid)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($programId)) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Program terkunci.');
        $vrModel = new LoyaltyVoucherRealisasiModel();
        $entry   = $vrModel->find($rid);
        $vrModel->delete($rid);

        if ($entry && ! empty($entry['foto'])) { $f = FCPATH . 'uploads/loyalty-realisasi/' . $entry['foto']; if (is_file($f)) @unlink($f); }
        // Kembalikan kode ke available
        if ($entry && ! empty($entry['kode_id'])) {
            (new StockVoucherKodeModel())->unassign((int)$entry['kode_id']);
            $item = (new LoyaltyVoucherItemModel())->find($itemId);
            if (! empty($item['batch_id'])) {
                (new StockVoucherBatchModel())->restoreSisa((int)$item['batch_id']);
            }
        }

        ActivityLog::write('delete', 'loyalty_voucher_realisasi', (string)$rid, '', ['program_id' => $programId]);
        return redirect()->to('/loyalty#program-s-' . $programId)->with('success', 'Entri realisasi dihapus.');
    }

    // ── Program CRUD ──────────────────────────────────────────────────────────

    public function storeProgram()
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        $post        = $this->request->getPost();
        $progModel   = new LoyaltyProgramModel();
        $jenis      = in_array($post['jenis'] ?? '', ['internal', 'tenant']) ? $post['jenis'] : 'internal';
        $tenantId   = ($jenis === 'tenant' && ! empty($post['tenant_id'])) ? (int)$post['tenant_id'] : null;
        $progModel->insert([
            'nama_program'    => $post['nama_program'],
            'jenis'           => $jenis,
            'mall'            => in_array($post['mall'] ?? '', ['ewalk', 'pentacity', 'both']) ? $post['mall'] : null,
            'tenant_id'       => $tenantId,
            'tanggal_mulai'   => $post['tanggal_mulai']  ?? null ?: null,
            'tanggal_selesai' => $post['tanggal_selesai'] ?? null ?: null,
            'jam_mulai'       => $post['jam_mulai']       ?? null ?: null,
            'jam_selesai'     => $post['jam_selesai']     ?? null ?: null,
            'mekanisme'       => $post['mekanisme']       ?? null,
            'target_peserta'  => ($post['target_peserta'] ?? '') !== '' ? (int)$post['target_peserta'] : null,
            'budget'          => 0,
            'status'          => 'active',
            'catatan'         => $post['catatan'] ?? null,
            'created_by'      => $this->currentUser()['id'],
        ]);
        ActivityLog::write('create', 'loyalty_program', (string)$progModel->getInsertID(), $post['nama_program']);
        return redirect()->to('/loyalty')->with('success', 'Program loyalty berhasil ditambahkan.');
    }

    public function updateProgram(int $id)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($id)) return redirect()->to('/loyalty#program-s-'.$id)->with('error', 'Program terkunci.');
        $post        = $this->request->getPost();
        $loyaltyModel = new LoyaltyProgramModel();
        ActivityLog::captureBefore($loyaltyModel->find($id));
        $jenis    = in_array($post['jenis'] ?? '', ['internal', 'tenant']) ? $post['jenis'] : 'internal';
        $tenantId = ($jenis === 'tenant' && ! empty($post['tenant_id'])) ? (int)$post['tenant_id'] : null;
        $loyaltyData = [
            'nama_program'    => $post['nama_program'],
            'jenis'           => $jenis,
            'mall'            => in_array($post['mall'] ?? '', ['ewalk', 'pentacity', 'both']) ? $post['mall'] : null,
            'tenant_id'       => $tenantId,
            'tanggal_mulai'   => $post['tanggal_mulai']  ?? null ?: null,
            'tanggal_selesai' => $post['tanggal_selesai'] ?? null ?: null,
            'jam_mulai'       => $post['jam_mulai']       ?? null ?: null,
            'jam_selesai'     => $post['jam_selesai']     ?? null ?: null,
            'mekanisme'       => $post['mekanisme']       ?? null,
            'target_peserta'      => ($post['target_peserta'] ?? '') !== '' ? (int)$post['target_peserta'] : null,
            'target_member_aktif' => ($post['target_member_aktif'] ?? '') !== '' ? (int)$post['target_member_aktif'] : null,
            'catatan'             => $post['catatan'] ?? null,
        ];
        $loyaltyModel->update($id, $loyaltyData);
        ActivityLog::captureAfter($loyaltyData);
        ActivityLog::write('update', 'loyalty_program', (string)$id, $post['nama_program']);
        return redirect()->to('/loyalty')->with('success', 'Program berhasil diperbarui.');
    }

    public function deleteProgram(int $id)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($id)) return redirect()->to('/loyalty#program-s-'.$id)->with('error', 'Program terkunci.');
        $prog = (new LoyaltyProgramModel())->find($id);
        (new LoyaltyRealisasiModel())->where('program_id', $id)->delete();
        $voucherItems = (new LoyaltyVoucherItemModel())->where('program_id', $id)->findAll();
        foreach ($voucherItems as $vi) { (new LoyaltyVoucherRealisasiModel())->where('item_id', $vi['id'])->delete(); }
        (new LoyaltyVoucherItemModel())->where('program_id', $id)->delete();
        $hadiahItems = (new LoyaltyHadiahItemModel())->where('program_id', $id)->findAll();
        foreach ($hadiahItems as $hi) { (new LoyaltyHadiahRealisasiModel())->where('item_id', $hi['id'])->delete(); }
        (new LoyaltyHadiahItemModel())->where('program_id', $id)->delete();
        (new LoyaltyProgramModel())->delete($id);
        // analisa bulanan milik program ini (source 's') ikut dihapus; milik program lain tidak disentuh
        (new LoyaltySummaryAnalysisModel())->where('source', 's')->where('program_id', $id)->delete();
        ActivityLog::write('delete', 'loyalty_program', (string)$id, $prog['nama_program'] ?? '');
        return redirect()->to('/loyalty')->with('success', 'Program berhasil dihapus.');
    }

    public function toggleStatus(int $id)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        $pm = new LoyaltyProgramModel();
        if ($pm->isLocked($id)) return redirect()->to('/loyalty#program-s-'.$id)->with('error', 'Program terkunci, tidak bisa diubah.');
        ActivityLog::captureBefore($pm->find($id));
        $pm->toggleStatus($id);
        ActivityLog::captureAfter($pm->find($id));
        ActivityLog::write('update', 'loyalty_program', (string)$id, '', ['action' => 'toggle_status']);
        return redirect()->to('/loyalty')->with('success', 'Status program diperbarui.');
    }

    public function lock(int $id)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        $post       = $this->request->getPost();
        $evalStatus = in_array($post['eval_status'] ?? '', ['berhasil', 'sebagian', 'gagal']) ? $post['eval_status'] : null;
        $pm = new LoyaltyProgramModel();
        ActivityLog::captureBefore($pm->find($id));
        $db = \Config\Database::connect();
        $db->transStart();
        $pm->lock($id, $this->currentUser()['id']);
        if ($evalStatus !== null) {
            $evalKendala     = ($post['eval_kendala'] ?? '') ?: null;
            $evalRekomendasi = ($post['eval_rekomendasi'] ?? '') ?: null;
            $pm->update($id, [
                'eval_status'      => $evalStatus,
                'eval_kendala'     => $evalKendala,
                'eval_rekomendasi' => $evalRekomendasi,
            ]);

            // Carry-over evaluasi penutup → analisa bulanan (bulan program berakhir)
            // agar tak perlu ketik ulang. Hanya isi field yang MASIH kosong —
            // jangan timpa analisa bulanan yang sudah ditulis manual.
            $prog  = $pm->find($id);
            $bulan = substr((string)($prog['tanggal_selesai'] ?? '') ?: date('Y-m-d'), 0, 7);
            $am    = new LoyaltySummaryAnalysisModel();
            $cur   = $am->where('bulan', $bulan)->where('source', 's')->where('program_id', $id)->first() ?: [];
            // Istilah sama dengan pilihan di form kunci & label di Summary/Detail.
            $statusLabel = ['berhasil' => 'Berhasil', 'sebagian' => 'Sebagian', 'gagal' => 'Perlu Perbaikan'][$evalStatus] ?? $evalStatus;
            $am->saveAnalisa(
                $bulan, 's', $id, '',
                $this->currentUser()['id'],
                trim($cur['highlight']     ?? '') ?: ('Evaluasi akhir program: ' . $statusLabel),
                trim($cur['kendala']       ?? '') ?: (string) $evalKendala,
                trim($cur['tindak_lanjut'] ?? '') ?: (string) $evalRekomendasi
            );
        }
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->to('/loyalty#program-s-'.$id)->with('error', 'Gagal mengunci program.');
        }
        ActivityLog::captureAfter($pm->find($id));
        ActivityLog::write('update', 'loyalty_program', (string)$id, '', ['action' => 'lock', 'eval_status' => $evalStatus]);
        return redirect()->to('/loyalty#program-s-'.$id)->with('success', 'Program berhasil dikunci.');
    }

    public function unlock(int $id)
    {
        if (! $this->isAdmin()) return redirect()->to('/loyalty#program-s-'.$id)->with('error', 'Hanya admin yang bisa membuka kunci.');
        $pm = new LoyaltyProgramModel();
        ActivityLog::captureBefore($pm->find($id));
        $pm->unlock($id);
        ActivityLog::captureAfter($pm->find($id));
        ActivityLog::write('update', 'loyalty_program', (string)$id, '', ['action' => 'unlock']);
        return redirect()->to('/loyalty#program-s-'.$id)->with('success', 'Kunci program berhasil dibuka.');
    }

    public function duplikat(int $id)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        $orig = (new LoyaltyProgramModel())->find($id);
        if (! $orig) return redirect()->to('/loyalty')->with('error', 'Program tidak ditemukan.');
        $progModel = new LoyaltyProgramModel();
        $progModel->insert([
            'nama_program'        => $orig['nama_program'] . ' — Kopi',
            'jenis'               => $orig['jenis'],
            'tenant_id'           => $orig['tenant_id'],
            'tanggal_mulai'       => null,
            'tanggal_selesai'     => null,
            'jam_mulai'           => $orig['jam_mulai'],
            'jam_selesai'         => $orig['jam_selesai'],
            'mekanisme'           => $orig['mekanisme'],
            'target_peserta'      => $orig['target_peserta'],
            'target_member_aktif' => $orig['target_member_aktif'],
            'target_type'         => $orig['target_type'],
            'target_penyerapan'   => $orig['target_penyerapan'],
            'total_voucher'       => $orig['total_voucher'],
            'nilai_voucher'       => $orig['nilai_voucher'],
            'biaya_per_member'    => $orig['biaya_per_member'],
            'budget'              => 0,
            'status'              => 'active',
            'catatan'             => $orig['catatan'],
            'created_by'          => $this->currentUser()['id'],
        ]);
        $newId = $progModel->getInsertID();
        if (! $newId) return redirect()->to('/loyalty')->with('error', 'Gagal menduplikat program.');
        ActivityLog::write('create', 'loyalty_program', (string)$newId, $orig['nama_program'] . ' — Kopi', ['duplikat_dari' => $id]);
        return redirect()->to('/loyalty#program-s-' . $newId)->with('success', 'Program berhasil diduplikat. Perbarui tanggal dan item reward sesuai kebutuhan.');
    }

    public function storeRealisasi(int $programId)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($programId)) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Program terkunci.');
        $post = $this->request->getPost();
        if (! (new LoyaltyProgramModel())->find($programId) || empty($post['tanggal'])) {
            return redirect()->to('/loyalty')->with('error', 'Data tidak valid.');
        }
        $realModel = new LoyaltyRealisasiModel();
        $realModel->insert([
            'program_id' => $programId,
            'tanggal'    => $post['tanggal'],
            'jumlah'       => (int)($post['jumlah'] ?? 0),
            'member_aktif' => (int)($post['member_aktif'] ?? 0),
            'catatan'      => $post['catatan'] ?? null,
            'created_by'   => $this->currentUser()['id'],
        ]);
        ActivityLog::write('create', 'loyalty_realisasi', (string)$realModel->getInsertID(), $post['tanggal'], ['program_id' => $programId]);
        return redirect()->to('/loyalty#program-s-' . $programId)->with('success', 'Realisasi berhasil disimpan.');
    }

    public function deleteRealisasi(int $programId, int $rid)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty')->with('error', 'Akses ditolak.');
        if (! $this->assertNotLocked($programId)) return redirect()->to('/loyalty#program-s-'.$programId)->with('error', 'Program terkunci.');
        (new LoyaltyRealisasiModel())->delete($rid);
        ActivityLog::write('delete', 'loyalty_realisasi', (string)$rid, '', ['program_id' => $programId]);
        return redirect()->to('/loyalty#program-s-' . $programId)->with('success', 'Entri realisasi dihapus.');
    }

    // ── Summary ───────────────────────────────────────────────────────────────

    public function summary()
    {
        if (! $this->canViewMenu('loyalty_main')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }
        $programs  = $this->mergePrograms();
        $programMap = [];
        foreach ($programs as $p) {
            $key = ($p['source'] === 'standalone' ? 's_' : 'e_') . $p['id'];
            $programMap[$key] = $p;
        }

        $standaloneIds = array_column(array_filter($programs, fn($p) => $p['source'] === 'standalone'), 'id');
        $eventIds      = array_column(array_filter($programs, fn($p) => $p['source'] === 'event'), 'id');

        $bulan = $this->request->getGet('bulan') ?: date('Y-m');
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) $bulan = date('Y-m');

        $sModel  = new LoyaltyRealisasiModel();
        $eModel  = new EventLoyaltyRealisasiModel();
        $vrModel = new LoyaltyVoucherRealisasiModel();
        $evrModel = new EventLoyaltyVoucherRealisasiModel();
        $ehrModel = new EventLoyaltyHadiahRealisasiModel();

        // Voucher items — standalone
        $voucherItemsGrouped = (new LoyaltyVoucherItemModel())->getByPrograms($standaloneIds);
        $allVoucherIds = [];
        foreach ($voucherItemsGrouped as $items) {
            foreach ($items as $vi) { $allVoucherIds[] = $vi['id']; }
        }

        // Voucher items — event programs
        $evoucherItemsGrouped = (new EventLoyaltyVoucherItemModel())->getByPrograms($eventIds);
        $allEvoucherIds = [];
        foreach ($evoucherItemsGrouped as $items) {
            foreach ($items as $vi) { $allEvoucherIds[] = $vi['id']; }
        }

        // Hadiah items — standalone
        $hadiahItemsGrouped = (new LoyaltyHadiahItemModel())->getByPrograms($standaloneIds);
        $allHadiahIds = [];
        foreach ($hadiahItemsGrouped as $items) {
            foreach ($items as $hi) { $allHadiahIds[] = $hi['id']; }
        }

        // Hadiah items — event programs
        $ehadiahItemsGrouped = (new EventLoyaltyHadiahItemModel())->getByPrograms($eventIds);
        $allEhadiahIds = [];
        foreach ($ehadiahItemsGrouped as $items) {
            foreach ($items as $hi) { $allEhadiahIds[] = $hi['id']; }
        }

        // Bulan bawaan cerdas: bila parameter `bulan` TIDAK diberikan dan bulan berjalan belum punya
        // realisasi apa pun, pakai bulan terbaru yang punya data. Bulan yang diminta eksplisit dihormati.
        $bulanSekarang = date('Y-m');
        $bulanFallback = null; // diisi bila bulan bawaan dialihkan
        if (! $this->request->getGet('bulan')) {
            $adaData = [];
            $kumpul = function (array $rows, array $kolom) use (&$adaData) {
                foreach ($rows as $r) {
                    foreach ($kolom as $k) {
                        if ((int)($r[$k] ?? 0) > 0) { $adaData[$r['bulan']] = true; break; }
                    }
                }
            };
            $kumpul($sModel->getAllMonthlyTotals($standaloneIds), ['total_jumlah', 'total_member_aktif']);
            $kumpul($eModel->getAllMonthlyTotals($eventIds),      ['total_jumlah', 'total_member_aktif']);
            $kumpul($vrModel->getAllMonthlyTotals($allVoucherIds),   ['total_tersebar', 'total_terpakai']);
            $kumpul($evrModel->getAllMonthlyTotals($allEvoucherIds), ['total_tersebar', 'total_terpakai']);
            $kumpul((new LoyaltyHadiahRealisasiModel())->getAllMonthlyTotals($allHadiahIds),          ['total_dibagikan']);
            $kumpul((new EventLoyaltyHadiahRealisasiModel())->getAllMonthlyTotals($allEhadiahIds),    ['total_dibagikan']);
            if ($adaData && ! isset($adaData[$bulanSekarang])) {
                $bulanData = array_keys($adaData);
                rsort($bulanData);
                $terakhir = null;
                foreach ($bulanData as $m) { if ($m <= $bulanSekarang) { $terakhir = $m; break; } }
                $bulan = $terakhir ?? $bulanData[0];
                $bulanFallback = $bulan;
            }
        }

        $sMonths = array_column($sModel->getAvailableMonths(), 'bulan');
        $eMonths = array_column($eModel->getAvailableMonths(), 'bulan');
        $monthList = array_unique(array_merge($sMonths, $eMonths));
        if (! in_array($bulan, $monthList)) $monthList[] = $bulan;
        rsort($monthList);

        // Monthly per-program (selected month)
        $sMonthly = $sModel->getMonthlyByPrograms($bulan, $standaloneIds);
        $eMonthly = $eModel->getMonthlyByPrograms($bulan, $eventIds);

        $monthlyData = [];
        foreach ($sMonthly as $id => $data) { $monthlyData['s_' . $id] = $data; }
        foreach ($eMonthly as $id => $data) { $monthlyData['e_' . $id] = $data; }

        // Standalone voucher & hadiah — monthly
        $vMonthly = $vrModel->getMonthlyByItems($bulan, $allVoucherIds);
        $hrModel  = new LoyaltyHadiahRealisasiModel();
        $hMonthly = $hrModel->getMonthlyByItems($bulan, $allHadiahIds);
        $hAllTime = [];
        foreach ($hrModel->getGroupedByItems($allHadiahIds) as $iid => $d) {
            $hAllTime[$iid] = (int)$d['total'];
        }

        // Event voucher & hadiah — monthly
        $evMonthly = $evrModel->getMonthlyByItems($bulan, $allEvoucherIds);
        $ehMonthly = $ehrModel->getMonthlyByItems($bulan, $allEhadiahIds);
        $ehAllTime = [];
        foreach ($ehrModel->getGroupedByItems($allEhadiahIds) as $iid => $d) {
            $ehAllTime[$iid] = (int)$d['total'];
        }

        // Aggregate voucher by program_id (for per-program table)
        $voucherByProgram = [];
        foreach ($voucherItemsGrouped as $progId => $items) {
            $voucherByProgram[$progId] = ['total_tersebar' => 0, 'total_terpakai' => 0];
            foreach ($items as $vi) {
                $vd = $vMonthly[$vi['id']] ?? null;
                if ($vd) {
                    $voucherByProgram[$progId]['total_tersebar'] += (int)$vd['total_tersebar'];
                    $voucherByProgram[$progId]['total_terpakai'] += (int)$vd['total_terpakai'];
                }
            }
        }
        $evoucherByProgram = [];
        foreach ($evoucherItemsGrouped as $progId => $items) {
            $evoucherByProgram[$progId] = ['total_tersebar' => 0, 'total_terpakai' => 0];
            foreach ($items as $vi) {
                $vd = $evMonthly[$vi['id']] ?? null;
                if ($vd) {
                    $evoucherByProgram[$progId]['total_tersebar'] += (int)$vd['total_tersebar'];
                    $evoucherByProgram[$progId]['total_terpakai'] += (int)$vd['total_terpakai'];
                }
            }
        }

        // Aggregate hadiah by program_id (for per-program table)
        $hadiahByProgram = [];
        foreach ($hadiahItemsGrouped as $progId => $items) {
            $hadiahByProgram[$progId] = 0;
            foreach ($items as $hi) {
                $hadiahByProgram[$progId] += (int)($hMonthly[$hi['id']] ?? 0);
            }
        }
        $ehadiahByProgram = [];
        foreach ($ehadiahItemsGrouped as $progId => $items) {
            $ehadiahByProgram[$progId] = 0;
            foreach ($items as $hi) {
                $ehadiahByProgram[$progId] += (int)($ehMonthly[$hi['id']] ?? 0);
            }
        }

        // Cumulative totals up to selected month (for progress-vs-target across multi-month programs)
        $sCumulative  = $sModel->getCumulativeByPrograms($bulan, $standaloneIds);
        $eCumulative  = $eModel->getCumulativeByPrograms($bulan, $eventIds);
        $vCumulative  = $vrModel->getCumulativeByItems($bulan, $allVoucherIds);
        $evCumulative = $evrModel->getCumulativeByItems($bulan, $allEvoucherIds);

        $cumulativeData = [];
        foreach ($sCumulative as $id => $data) { $cumulativeData['s_' . $id] = $data; }
        foreach ($eCumulative as $id => $data) { $cumulativeData['e_' . $id] = $data; }

        $voucherCumByProgram = [];
        foreach ($voucherItemsGrouped as $progId => $items) {
            $voucherCumByProgram[$progId] = ['total_tersebar' => 0, 'total_terpakai' => 0];
            foreach ($items as $vi) {
                $vd = $vCumulative[$vi['id']] ?? null;
                if ($vd) {
                    $voucherCumByProgram[$progId]['total_tersebar'] += (int)$vd['total_tersebar'];
                    $voucherCumByProgram[$progId]['total_terpakai'] += (int)$vd['total_terpakai'];
                }
            }
        }
        $evoucherCumByProgram = [];
        foreach ($evoucherItemsGrouped as $progId => $items) {
            $evoucherCumByProgram[$progId] = ['total_tersebar' => 0, 'total_terpakai' => 0];
            foreach ($items as $vi) {
                $vd = $evCumulative[$vi['id']] ?? null;
                if ($vd) {
                    $evoucherCumByProgram[$progId]['total_tersebar'] += (int)$vd['total_tersebar'];
                    $evoucherCumByProgram[$progId]['total_terpakai'] += (int)$vd['total_terpakai'];
                }
            }
        }

        // KPIs for selected month
        $kpiMember      = 0;
        $kpiMemberAktif = 0;
        $kpiTersebar    = 0;
        $kpiTerpakai    = 0;
        $kpiHadiah      = 0;
        foreach ($monthlyData as $data) {
            $kpiMember      += (int)($data['total_jumlah']       ?? 0);
            $kpiMemberAktif += (int)($data['total_member_aktif'] ?? 0);
        }
        foreach ($vMonthly as $vd) {
            $kpiTersebar += (int)$vd['total_tersebar'];
            $kpiTerpakai += (int)$vd['total_terpakai'];
        }
        foreach ($evMonthly as $vd) {
            $kpiTersebar += (int)$vd['total_tersebar'];
            $kpiTerpakai += (int)$vd['total_terpakai'];
        }
        foreach ($hMonthly as $n)  { $kpiHadiah += (int)$n; }
        foreach ($ehMonthly as $n) { $kpiHadiah += (int)$n; }

        // Monthly trend — all months
        $sTotals  = $sModel->getAllMonthlyTotals($standaloneIds);
        $eTotals  = $eModel->getAllMonthlyTotals($eventIds);
        $vTotals  = $vrModel->getAllMonthlyTotals($allVoucherIds);
        $hTotals  = $hrModel->getAllMonthlyTotals($allHadiahIds);
        $evTotals = $evrModel->getAllMonthlyTotals($allEvoucherIds);
        $ehTotals = $ehrModel->getAllMonthlyTotals($allEhadiahIds);

        $empty = ['bulan' => '', 'total_jumlah' => 0, 'total_member_aktif' => 0, 'total_tersebar' => 0, 'total_terpakai' => 0, 'total_hadiah' => 0];
        $allMonthlyTotals = [];
        foreach ($sTotals as $row) {
            $m = $row['bulan'];
            if (! isset($allMonthlyTotals[$m])) $allMonthlyTotals[$m] = array_merge($empty, ['bulan' => $m]);
            $allMonthlyTotals[$m]['total_jumlah']       += (int)$row['total_jumlah'];
            $allMonthlyTotals[$m]['total_member_aktif'] += (int)($row['total_member_aktif'] ?? 0);
        }
        foreach ($eTotals as $row) {
            $m = $row['bulan'];
            if (! isset($allMonthlyTotals[$m])) $allMonthlyTotals[$m] = array_merge($empty, ['bulan' => $m]);
            $allMonthlyTotals[$m]['total_jumlah']       += (int)$row['total_jumlah'];
            $allMonthlyTotals[$m]['total_member_aktif'] += (int)($row['total_member_aktif'] ?? 0);
        }
        foreach ($vTotals as $row) {
            $m = $row['bulan'];
            if (! isset($allMonthlyTotals[$m])) $allMonthlyTotals[$m] = array_merge($empty, ['bulan' => $m]);
            $allMonthlyTotals[$m]['total_tersebar'] += (int)$row['total_tersebar'];
            $allMonthlyTotals[$m]['total_terpakai'] += (int)$row['total_terpakai'];
        }
        foreach ($evTotals as $row) {
            $m = $row['bulan'];
            if (! isset($allMonthlyTotals[$m])) $allMonthlyTotals[$m] = array_merge($empty, ['bulan' => $m]);
            $allMonthlyTotals[$m]['total_tersebar'] += (int)$row['total_tersebar'];
            $allMonthlyTotals[$m]['total_terpakai'] += (int)$row['total_terpakai'];
        }
        foreach ($hTotals as $row) {
            $m = $row['bulan'];
            if (! isset($allMonthlyTotals[$m])) $allMonthlyTotals[$m] = array_merge($empty, ['bulan' => $m]);
            $allMonthlyTotals[$m]['total_hadiah'] += (int)$row['total_dibagikan'];
        }
        foreach ($ehTotals as $row) {
            $m = $row['bulan'];
            if (! isset($allMonthlyTotals[$m])) $allMonthlyTotals[$m] = array_merge($empty, ['bulan' => $m]);
            $allMonthlyTotals[$m]['total_hadiah'] += (int)$row['total_dibagikan'];
        }
        ksort($allMonthlyTotals);
        $allMonthlyMap    = $allMonthlyTotals;                 // semua bulan (untuk delta lintas tahun)
        $trendYear        = substr($bulan, 0, 4);              // tren ikut tahun bulan yang dipilih
        $allMonthlyTotals = array_filter($allMonthlyTotals, fn($row) => str_starts_with($row['bulan'], $trendYear));

        // Daily data for selected month
        $sDailyRows  = $sModel->getDailyForMonth($bulan, $standaloneIds);
        $eDailyRows  = $eModel->getDailyForMonth($bulan, $eventIds);
        $vDailyRows  = $vrModel->getDailyForMonth($bulan, $allVoucherIds);
        $evDailyRows = $evrModel->getDailyForMonth($bulan, $allEvoucherIds);

        $daysInMonth   = (int)date('t', strtotime($bulan . '-01'));
        $chartDates    = [];
        $dailyMember   = array_fill(0, $daysInMonth, 0);
        $dailyTersebar = array_fill(0, $daysInMonth, 0);
        $dailyTerpakai = array_fill(0, $daysInMonth, 0);
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $chartDates[] = str_pad($d, 2, '0', STR_PAD_LEFT);
        }
        foreach ($sDailyRows as $row) {
            $idx = (int)date('j', strtotime($row['tanggal'])) - 1;
            $dailyMember[$idx] += (int)$row['jumlah'];
        }
        foreach ($eDailyRows as $row) {
            $idx = (int)date('j', strtotime($row['tanggal'])) - 1;
            $dailyMember[$idx] += (int)$row['jumlah'];
        }
        foreach ($vDailyRows as $row) {
            $idx = (int)date('j', strtotime($row['tanggal'])) - 1;
            $dailyTersebar[$idx] += (int)$row['tersebar'];
            $dailyTerpakai[$idx] += (int)$row['terpakai'];
        }
        foreach ($evDailyRows as $row) {
            $idx = (int)date('j', strtotime($row['tanggal'])) - 1;
            $dailyTersebar[$idx] += (int)$row['tersebar'];
            $dailyTerpakai[$idx] += (int)$row['terpakai'];
        }

        $totalBudget       = array_sum(array_column($programs, 'budget'));
        $totalBudgetActive = array_sum(array_column(array_filter($programs, fn($p) => $p['status'] === 'active'), 'budget'));

        // ── Nilai realisasi (Rp) & serapan budget ─────────────────────────
        $voucherNilai = $evoucherNilai = $hadiahNilai = $ehadiahNilai = [];
        foreach ($voucherItemsGrouped as $items)  foreach ($items as $vi) $voucherNilai[$vi['id']]  = (float)($vi['nilai_voucher'] ?? 0);
        foreach ($evoucherItemsGrouped as $items) foreach ($items as $vi) $evoucherNilai[$vi['id']] = (float)($vi['nilai_voucher'] ?? 0);
        foreach ($hadiahItemsGrouped as $items)   foreach ($items as $hi) $hadiahNilai[$hi['id']]   = (float)($hi['nilai_satuan'] ?? 0);
        foreach ($ehadiahItemsGrouped as $items)  foreach ($items as $hi) $ehadiahNilai[$hi['id']]  = (float)($hi['nilai_satuan'] ?? 0);

        $calcNilai = function (array $vMon, array $evMon, array $hMon, array $ehMon)
            use ($voucherNilai, $evoucherNilai, $hadiahNilai, $ehadiahNilai): array {
            $v = 0.0;
            foreach ($vMon  as $id => $d) $v += (int)($d['total_terpakai'] ?? 0) * ($voucherNilai[$id]  ?? 0);
            foreach ($evMon as $id => $d) $v += (int)($d['total_terpakai'] ?? 0) * ($evoucherNilai[$id] ?? 0);
            $h = 0.0;
            foreach ($hMon  as $id => $n) $h += (int)$n * ($hadiahNilai[$id]  ?? 0);
            foreach ($ehMon as $id => $n) $h += (int)$n * ($ehadiahNilai[$id] ?? 0);
            return [$v, $h];
        };
        [$nilaiVoucher, $nilaiHadiah] = $calcNilai($vMonthly, $evMonthly, $hMonthly, $ehMonthly);
        $nilaiRealisasi = $nilaiVoucher + $nilaiHadiah;
        $serapanPct     = $totalBudgetActive > 0 ? round($nilaiRealisasi / $totalBudgetActive * 100, 1) : 0;

        // ── Delta vs bulan sebelumnya ─────────────────────────────────────
        $prevBulan = date('Y-m', strtotime($bulan . '-01 -1 month'));
        $prevRow   = $allMonthlyMap[$prevBulan] ?? $empty;
        $kpiMemberPrev      = (int)$prevRow['total_jumlah'];
        $kpiMemberAktifPrev = (int)$prevRow['total_member_aktif'];
        $kpiTersebarPrev    = (int)$prevRow['total_tersebar'];
        $kpiTerpakaiPrev    = (int)$prevRow['total_terpakai'];
        $kpiHadiahPrev      = (int)$prevRow['total_hadiah'];
        [$nvPrev, $nhPrev]  = $calcNilai(
            $vrModel->getMonthlyByItems($prevBulan, $allVoucherIds),
            $evrModel->getMonthlyByItems($prevBulan, $allEvoucherIds),
            $hrModel->getMonthlyByItems($prevBulan, $allHadiahIds),
            $ehrModel->getMonthlyByItems($prevBulan, $allEhadiahIds)
        );
        $nilaiRealisasiPrev = $nvPrev + $nhPrev;

        return view('loyalty_program/summary', [
            'user'                 => $this->currentUser(),
            'programs'             => $programs,
            'programMap'           => $programMap,
            'bulan'                => $bulan,
            'monthList'            => $monthList,
            'monthlyData'          => $monthlyData,
            'voucherByProgram'     => $voucherByProgram,
            'evoucherByProgram'    => $evoucherByProgram,
            'evoucherItemsGrouped' => $evoucherItemsGrouped,
            'evMonthly'            => $evMonthly,
            'voucherItemsGrouped'  => $voucherItemsGrouped,
            'vMonthly'             => $vMonthly,
            'hadiahItemsGrouped'   => $hadiahItemsGrouped,
            'hMonthly'             => $hMonthly,
            'hAllTime'             => $hAllTime,
            'ehadiahItemsGrouped'  => $ehadiahItemsGrouped,
            'ehMonthly'            => $ehMonthly,
            'ehAllTime'            => $ehAllTime,
            'allMonthlyTotals'     => array_values($allMonthlyTotals),
            'kpiMember'            => $kpiMember,
            'kpiMemberAktif'       => $kpiMemberAktif,
            'kpiTersebar'          => $kpiTersebar,
            'kpiTerpakai'          => $kpiTerpakai,
            'kpiHadiah'            => $kpiHadiah,
            'hadiahByProgram'      => $hadiahByProgram,
            'ehadiahByProgram'     => $ehadiahByProgram,
            'totalBudget'          => $totalBudget,
            'totalBudgetActive'    => $totalBudgetActive,
            'nilaiRealisasi'       => $nilaiRealisasi,
            'nilaiVoucher'         => $nilaiVoucher,
            'nilaiHadiah'          => $nilaiHadiah,
            'serapanPct'           => $serapanPct,
            'nilaiRealisasiPrev'   => $nilaiRealisasiPrev,
            'cumulativeData'       => $cumulativeData,
            'voucherCumByProgram'  => $voucherCumByProgram,
            'evoucherCumByProgram' => $evoucherCumByProgram,
            'analisaMap'           => (new LoyaltySummaryAnalysisModel())->getMapByMonth($bulan),
            'prevAnalisaMap'       => (new LoyaltySummaryAnalysisModel())->getMapByMonth($prevBulan),
            'canEdit'              => $this->canEditMenu('loyalty_main'),
            'trendYear'            => $trendYear,
            'kpiMemberPrev'        => $kpiMemberPrev,
            'kpiMemberAktifPrev'   => $kpiMemberAktifPrev,
            'kpiTersebarPrev'      => $kpiTersebarPrev,
            'kpiTerpakaiPrev'      => $kpiTerpakaiPrev,
            'kpiHadiahPrev'        => $kpiHadiahPrev,
            'chartDates'           => $chartDates,
            'dailyMember'          => $dailyMember,
            'dailyTersebar'        => $dailyTersebar,
            'dailyTerpakai'        => $dailyTerpakai,
            'bulanSekarang'        => $bulanSekarang,
            'bulanFallback'        => $bulanFallback,
            'aturanAnalisa'        => [
                'wajibCetak' => self::WAJIB_LENGKAP_CETAK,
                'berlaku'    => self::bulanBerlaku($bulan),
                'arsip'      => $bulan < date('Y-m', strtotime('first day of this month -' . self::BATAS_BULAN_WAJIB . ' months')),
                'min'        => self::ANALISA_MIN_KARAKTER,
                'maksLunak'  => self::ANALISA_MAKS_LUNAK,
                'maksKeras'  => self::ANALISA_MAKS_KERAS,
                'isAdmin'    => $this->isAdmin(),
            ],
        ]);
    }

    // Simpan analisa per program (AJAX) — dipakai di halaman summary
    public function saveAnalisa()
    {
        if (! $this->canEditMenu('loyalty_main')) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Akses ditolak.']);
        }
        $bulan     = (string)$this->request->getPost('bulan');
        $source    = (string)$this->request->getPost('source');
        $programId = (int)$this->request->getPost('program_id');
        $analisa      = trim((string)$this->request->getPost('analisa'));
        $highlight    = trim((string)$this->request->getPost('highlight'));
        $kendala      = trim((string)$this->request->getPost('kendala'));
        $tindakLanjut = trim((string)$this->request->getPost('tindak_lanjut'));

        if (! preg_match('/^\d{4}-\d{2}$/', $bulan) || ! in_array($source, ['s', 'e'], true) || $programId <= 0) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'Data tidak valid.', 'csrf' => csrf_hash()]);
        }

        $am  = new LoyaltySummaryAnalysisModel();
        $key = $source . '_' . $programId;

        // Batas keras per kolom. Isian yang SAMA dengan yang tersimpan (data lama yang panjang) tetap boleh disimpan.
        $tersimpan = $am->getMapByMonth($bulan)[$key] ?? [];
        foreach (['highlight' => $highlight, 'kendala' => $kendala, 'tindak_lanjut' => $tindakLanjut] as $kolom => $nilai) {
            $panjang = mb_strlen($nilai, 'UTF-8');
            if ($panjang > self::ANALISA_MAKS_KERAS && $nilai !== trim((string)($tersimpan[$kolom] ?? ''))) {
                return $this->response->setStatusCode(422)->setJSON([
                    'ok' => false, 'csrf' => csrf_hash(),
                    'error' => 'Kolom ' . self::KOLOM_ANALISA[$kolom] . ' terlalu panjang (' . number_format($panjang, 0, ',', '.')
                        . ' karakter). Maksimum ' . number_format(self::ANALISA_MAKS_KERAS, 0, ',', '.') . ' karakter — mohon diringkas.',
                ]);
            }
        }

        $am->saveAnalisa($bulan, $source, $programId, $analisa, $this->currentUser()['id'], $highlight, $kendala, $tindakLanjut);
        ActivityLog::write('update', 'loyalty_analisa', $key, 'Analisa program — ' . $bulan, ['bulan' => $bulan]);

        $filled = $analisa !== '' || $highlight !== '' || $kendala !== '' || $tindakLanjut !== '';
        $out = ['ok' => true, 'filled' => $filled, 'csrf' => csrf_hash()];

        // Tambahan (aditif): kelengkapan menurut status target program di bulan itu. Gagal menghitung tak boleh menggagalkan simpan.
        try {
            $status = ($this->petaProgramBulan($bulan)[$key]['status'] ?? 'notarget');
            $ev = self::analisaEvaluasi($status, ['highlight' => $highlight, 'kendala' => $kendala, 'tindak_lanjut' => $tindakLanjut]);
            $out['lengkap'] = $ev['lengkap'];
            $out['kurang']  = $ev['kurang'];
            $out['status']  = $status;
        } catch (\Throwable $e) {
            log_message('error', 'saveAnalisa kelengkapan: ' . $e->getMessage());
        }
        return $this->response->setJSON($out);
    }

    public function printSummary()
    {
        if (! $this->canViewMenu('loyalty_main')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $bulan = $this->request->getGet('bulan') ?: date('Y-m');
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) $bulan = date('Y-m');

        // ── Penjaga kelengkapan analisa (hanya bulan berjalan + BATAS_BULAN_WAJIB bulan sebelumnya) ──
        $analisaBelumLengkap = 0; $analisaKurang = [];
        if (self::WAJIB_LENGKAP_CETAK && self::bulanBerlaku($bulan)) {
            $aturan = $this->aturanBulan($bulan);
            if ($aturan['belum']) {
                // `lanjut=1` HANYA dihormati untuk admin; selain itu tetap ditolak.
                $lanjutAdmin = $this->request->getGet('lanjut') === '1' && $this->isAdmin();
                if (! $lanjutAdmin) {
                    return redirect()->to('/loyalty/summary?bulan=' . $bulan . '#kelengkapan')
                        ->with('error', 'Laporan belum bisa dicetak: ' . count($aturan['belum']) . ' program belum lengkap analisanya.');
                }
                $analisaBelumLengkap = count($aturan['belum']);
                $analisaKurang = $aturan['belum'];
                ActivityLog::write('export', 'loyalty_summary', $bulan, 'cetak laporan dengan analisa belum lengkap', [
                    'bulan' => $bulan, 'belum_lengkap' => $analisaBelumLengkap, 'program' => array_column($aturan['belum'], 'nama'),
                ]);
            }
        }

        $programs      = $this->mergePrograms();
        $standaloneIds = array_column(array_filter($programs, fn($p) => $p['source'] === 'standalone'), 'id');
        $eventIds      = array_column(array_filter($programs, fn($p) => $p['source'] === 'event'), 'id');

        $sModel   = new LoyaltyRealisasiModel();
        $eModel   = new EventLoyaltyRealisasiModel();
        $vrModel  = new LoyaltyVoucherRealisasiModel();
        $evrModel = new EventLoyaltyVoucherRealisasiModel();
        $hrModel  = new LoyaltyHadiahRealisasiModel();
        $ehrModel = new EventLoyaltyHadiahRealisasiModel();

        $voucherItemsGrouped  = (new LoyaltyVoucherItemModel())->getByPrograms($standaloneIds);
        $evoucherItemsGrouped = (new EventLoyaltyVoucherItemModel())->getByPrograms($eventIds);
        $hadiahItemsGrouped   = (new LoyaltyHadiahItemModel())->getByPrograms($standaloneIds);
        $ehadiahItemsGrouped  = (new EventLoyaltyHadiahItemModel())->getByPrograms($eventIds);

        $allVoucherIds  = array_merge(...array_map(fn($g) => array_column($g, 'id'), $voucherItemsGrouped ?: [[]]));
        $allEvoucherIds = array_merge(...array_map(fn($g) => array_column($g, 'id'), $evoucherItemsGrouped ?: [[]]));
        $allHadiahIds   = array_merge(...array_map(fn($g) => array_column($g, 'id'), $hadiahItemsGrouped  ?: [[]]));
        $allEhadiahIds  = array_merge(...array_map(fn($g) => array_column($g, 'id'), $ehadiahItemsGrouped ?: [[]]));

        $sMonthly  = $sModel->getMonthlyByPrograms($bulan, $standaloneIds);
        $eMonthly  = $eModel->getMonthlyByPrograms($bulan, $eventIds);
        $vMonthly  = $vrModel->getMonthlyByItems($bulan, $allVoucherIds);
        $evMonthly = $evrModel->getMonthlyByItems($bulan, $allEvoucherIds);
        $hMonthly  = $hrModel->getMonthlyByItems($bulan, $allHadiahIds);
        $ehMonthly = $ehrModel->getMonthlyByItems($bulan, $allEhadiahIds);

        $monthlyData = [];
        foreach ($sMonthly as $id => $data) { $monthlyData['s_' . $id] = $data; }
        foreach ($eMonthly as $id => $data) { $monthlyData['e_' . $id] = $data; }

        $voucherByProgram = [];
        foreach ($voucherItemsGrouped as $progId => $items) {
            $voucherByProgram[$progId] = ['total_tersebar' => 0, 'total_terpakai' => 0];
            foreach ($items as $vi) {
                $vd = $vMonthly[$vi['id']] ?? null;
                if ($vd) {
                    $voucherByProgram[$progId]['total_tersebar'] += (int)$vd['total_tersebar'];
                    $voucherByProgram[$progId]['total_terpakai'] += (int)$vd['total_terpakai'];
                }
            }
        }
        $evoucherByProgram = [];
        foreach ($evoucherItemsGrouped as $progId => $items) {
            $evoucherByProgram[$progId] = ['total_tersebar' => 0, 'total_terpakai' => 0];
            foreach ($items as $vi) {
                $vd = $evMonthly[$vi['id']] ?? null;
                if ($vd) {
                    $evoucherByProgram[$progId]['total_tersebar'] += (int)$vd['total_tersebar'];
                    $evoucherByProgram[$progId]['total_terpakai'] += (int)$vd['total_terpakai'];
                }
            }
        }
        $hadiahByProgram = [];
        foreach ($hadiahItemsGrouped as $progId => $items) {
            $hadiahByProgram[$progId] = 0;
            foreach ($items as $hi) { $hadiahByProgram[$progId] += (int)($hMonthly[$hi['id']] ?? 0); }
        }
        $ehadiahByProgram = [];
        foreach ($ehadiahItemsGrouped as $progId => $items) {
            $ehadiahByProgram[$progId] = 0;
            foreach ($items as $hi) { $ehadiahByProgram[$progId] += (int)($ehMonthly[$hi['id']] ?? 0); }
        }

        $kpiMember = $kpiMemberAktif = $kpiTersebar = $kpiTerpakai = $kpiHadiah = 0;
        foreach ($monthlyData as $data) {
            $kpiMember      += (int)($data['total_jumlah']       ?? 0);
            $kpiMemberAktif += (int)($data['total_member_aktif'] ?? 0);
        }
        foreach (array_merge($vMonthly, $evMonthly) as $vd) {
            $kpiTersebar += (int)$vd['total_tersebar'];
            $kpiTerpakai += (int)$vd['total_terpakai'];
        }
        foreach (array_merge($hMonthly, $ehMonthly) as $n) { $kpiHadiah += (int)$n; }

        // ── Pembanding bulan lalu & kumulatif per program (program multi-bulan) ──
        $prevBulan = date('Y-m', strtotime($bulan . '-01 -1 month'));

        $aggVoucherByProgram = function (array $itemsGrouped, array $perItem): array {
            $out = [];
            foreach ($itemsGrouped as $progId => $items) {
                $out[$progId] = ['total_tersebar' => 0, 'total_terpakai' => 0];
                foreach ($items as $vi) {
                    $vd = $perItem[$vi['id']] ?? null;
                    if ($vd) {
                        $out[$progId]['total_tersebar'] += (int)$vd['total_tersebar'];
                        $out[$progId]['total_terpakai'] += (int)$vd['total_terpakai'];
                    }
                }
            }
            return $out;
        };
        $aggHadiahByProgram = function (array $itemsGrouped, array $perItem): array {
            $out = [];
            foreach ($itemsGrouped as $progId => $items) {
                $out[$progId] = 0;
                foreach ($items as $hi) { $out[$progId] += (int)($perItem[$hi['id']] ?? 0); }
            }
            return $out;
        };

        $prevMonthlyData = [];
        foreach ($sModel->getMonthlyByPrograms($prevBulan, $standaloneIds) as $id => $d) { $prevMonthlyData['s_' . $id] = $d; }
        foreach ($eModel->getMonthlyByPrograms($prevBulan, $eventIds) as $id => $d)      { $prevMonthlyData['e_' . $id] = $d; }

        $cumulativeData = [];
        foreach ($sModel->getCumulativeByPrograms($bulan, $standaloneIds) as $id => $d) { $cumulativeData['s_' . $id] = $d; }
        foreach ($eModel->getCumulativeByPrograms($bulan, $eventIds) as $id => $d)      { $cumulativeData['e_' . $id] = $d; }

        $vPrevM  = $vrModel->getMonthlyByItems($prevBulan, $allVoucherIds);
        $evPrevM = $evrModel->getMonthlyByItems($prevBulan, $allEvoucherIds);
        $hPrevM  = $hrModel->getMonthlyByItems($prevBulan, $allHadiahIds);
        $ehPrevM = $ehrModel->getMonthlyByItems($prevBulan, $allEhadiahIds);

        $prevVoucherByProgram   = $aggVoucherByProgram($voucherItemsGrouped,  $vPrevM);
        $prevEvoucherByProgram  = $aggVoucherByProgram($evoucherItemsGrouped, $evPrevM);
        $prevHadiahByProgram    = $aggHadiahByProgram($hadiahItemsGrouped,    $hPrevM);
        $prevEhadiahByProgram   = $aggHadiahByProgram($ehadiahItemsGrouped,   $ehPrevM);

        $voucherCumByProgram    = $aggVoucherByProgram($voucherItemsGrouped,  $vrModel->getCumulativeByItems($bulan, $allVoucherIds));
        $evoucherCumByProgram   = $aggVoucherByProgram($evoucherItemsGrouped, $evrModel->getCumulativeByItems($bulan, $allEvoucherIds));
        $hadiahCumByProgram     = $aggHadiahByProgram($hadiahItemsGrouped,    $hrModel->getCumulativeByItems($bulan, $allHadiahIds));
        $ehadiahCumByProgram    = $aggHadiahByProgram($ehadiahItemsGrouped,   $ehrModel->getCumulativeByItems($bulan, $allEhadiahIds));

        // ── Nilai realisasi (Rp) & serapan budget bulan ini ──────────────
        $voucherNilai = $evoucherNilai = $hadiahNilai = $ehadiahNilai = [];
        foreach ($voucherItemsGrouped as $items)  foreach ($items as $vi) $voucherNilai[$vi['id']]  = (float)($vi['nilai_voucher'] ?? 0);
        foreach ($evoucherItemsGrouped as $items) foreach ($items as $vi) $evoucherNilai[$vi['id']] = (float)($vi['nilai_voucher'] ?? 0);
        foreach ($hadiahItemsGrouped as $items)   foreach ($items as $hi) $hadiahNilai[$hi['id']]   = (float)($hi['nilai_satuan'] ?? 0);
        foreach ($ehadiahItemsGrouped as $items)  foreach ($items as $hi) $ehadiahNilai[$hi['id']]  = (float)($hi['nilai_satuan'] ?? 0);

        $nilaiRealisasi = 0.0;
        foreach ($vMonthly  as $id => $d) $nilaiRealisasi += (int)($d['total_terpakai'] ?? 0) * ($voucherNilai[$id]  ?? 0);
        foreach ($evMonthly as $id => $d) $nilaiRealisasi += (int)($d['total_terpakai'] ?? 0) * ($evoucherNilai[$id] ?? 0);
        foreach ($hMonthly  as $id => $n) $nilaiRealisasi += (int)$n * ($hadiahNilai[$id]  ?? 0);
        foreach ($ehMonthly as $id => $n) $nilaiRealisasi += (int)$n * ($ehadiahNilai[$id] ?? 0);
        $totalBudgetActive = array_sum(array_column(array_filter($programs, fn($p) => $p['status'] === 'active'), 'budget'));
        $serapanPct        = $totalBudgetActive > 0 ? round($nilaiRealisasi / $totalBudgetActive * 100, 1) : 0;

        // ── Program baru per mall (mulai di bulan terpilih) ───────────────
        $mallCounts = ['ewalk' => 0, 'pentacity' => 0, 'both' => 0, 'unset' => 0];
        foreach ($programs as $p) {
            $mulai = $p['source'] === 'standalone' ? ($p['tanggal_mulai'] ?? '') : ($p['event_start_date'] ?? '');
            if (! $mulai || substr($mulai, 0, 7) !== $bulan) continue;
            $mall = $p['source'] === 'standalone' ? ($p['mall'] ?? '') : ($p['event_mall'] ?? '');
            $mallCounts[isset($mallCounts[$mall]) ? $mall : 'unset']++;
        }

        // ── Tren 6 bulan terakhir (s/d bulan terpilih) untuk grafik ───────
        $empty = ['total_jumlah' => 0, 'total_member_aktif' => 0, 'total_tersebar' => 0, 'total_terpakai' => 0, 'total_hadiah' => 0];
        $trendMap = [];
        $addTo = function (string $m, string $k, int $v) use (&$trendMap, $empty) {
            if (! isset($trendMap[$m])) $trendMap[$m] = $empty;
            $trendMap[$m][$k] += $v;
        };
        foreach ($sModel->getAllMonthlyTotals($standaloneIds) as $r) { $addTo($r['bulan'], 'total_jumlah', (int)$r['total_jumlah']); $addTo($r['bulan'], 'total_member_aktif', (int)($r['total_member_aktif'] ?? 0)); }
        foreach ($eModel->getAllMonthlyTotals($eventIds) as $r)      { $addTo($r['bulan'], 'total_jumlah', (int)$r['total_jumlah']); $addTo($r['bulan'], 'total_member_aktif', (int)($r['total_member_aktif'] ?? 0)); }
        foreach ($vrModel->getAllMonthlyTotals($allVoucherIds) as $r)   { $addTo($r['bulan'], 'total_tersebar', (int)$r['total_tersebar']); $addTo($r['bulan'], 'total_terpakai', (int)$r['total_terpakai']); }
        foreach ($evrModel->getAllMonthlyTotals($allEvoucherIds) as $r) { $addTo($r['bulan'], 'total_tersebar', (int)$r['total_tersebar']); $addTo($r['bulan'], 'total_terpakai', (int)$r['total_terpakai']); }
        foreach ($hrModel->getAllMonthlyTotals($allHadiahIds) as $r)    { $addTo($r['bulan'], 'total_hadiah', (int)$r['total_dibagikan']); }
        foreach ($ehrModel->getAllMonthlyTotals($allEhadiahIds) as $r)  { $addTo($r['bulan'], 'total_hadiah', (int)$r['total_dibagikan']); }

        $trendMonths = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = date('Y-m', strtotime($bulan . '-01 -' . $i . ' month'));
            $trendMonths[] = ['bulan' => $m] + ($trendMap[$m] ?? $empty);
        }

        // ── Aktivitas harian bulan terpilih untuk grafik ──────────────────
        $daysInMonth   = (int)date('t', strtotime($bulan . '-01'));
        $dailyMember   = array_fill(0, $daysInMonth, 0);
        $dailyTersebar = array_fill(0, $daysInMonth, 0);
        $dailyTerpakai = array_fill(0, $daysInMonth, 0);
        foreach (array_merge($sModel->getDailyForMonth($bulan, $standaloneIds), $eModel->getDailyForMonth($bulan, $eventIds)) as $row) {
            $dailyMember[(int)date('j', strtotime($row['tanggal'])) - 1] += (int)$row['jumlah'];
        }
        foreach (array_merge($vrModel->getDailyForMonth($bulan, $allVoucherIds), $evrModel->getDailyForMonth($bulan, $allEvoucherIds)) as $row) {
            $idx = (int)date('j', strtotime($row['tanggal'])) - 1;
            $dailyTersebar[$idx] += (int)$row['tersebar'];
            $dailyTerpakai[$idx] += (int)$row['terpakai'];
        }

        // ── Insight otomatis (rule-based) untuk blok Analisa ──────────────
        $kpiMemberPrev = $kpiTerpakaiPrev = $kpiTersebarPrev = $kpiHadiahPrev = 0;
        foreach ($prevMonthlyData as $d) { $kpiMemberPrev += (int)($d['total_jumlah'] ?? 0); }
        foreach (array_merge($vPrevM, $evPrevM) as $d) { $kpiTersebarPrev += (int)$d['total_tersebar']; $kpiTerpakaiPrev += (int)$d['total_terpakai']; }
        foreach (array_merge($hPrevM, $ehPrevM) as $n) { $kpiHadiahPrev += (int)$n; }

        $idn = fn($n, int $d = 0): string => number_format((float)$n, $d, ',', '.');
        $fmtDelta = function (int $now, int $prev) use ($idn): string {
            if ($prev <= 0) return $now > 0 ? 'naik dari 0 bulan lalu' : 'sama dengan bulan lalu (0)';
            $pct = round(($now - $prev) / $prev * 100);
            return ($pct == 0 ? 'sama dengan' : ($pct > 0 ? 'naik ' . $idn(abs($pct)) . '% dari' : 'turun ' . $idn(abs($pct)) . '% dari')) . ' bulan lalu (' . $idn($prev) . ')';
        };

        // Relevansi program di bulan terpilih (sama dengan filter di view & petaProgramBulan).
        $awalBln = $bulan . '-01'; $akhirBln = date('Y-m-t', strtotime($awalBln));
        $relevanFn = function (array $p) use ($awalBln, $akhirBln, $monthlyData, $voucherByProgram, $evoucherByProgram, $hadiahByProgram, $ehadiahByProgram): bool {
            $isS = $p['source'] === 'standalone';
            $key = ($isS ? 's_' : 'e_') . $p['id'];
            $mulai   = $isS ? ($p['tanggal_mulai'] ?? '') : ($p['event_start_date'] ?? '');
            $selesai = $isS ? ($p['tanggal_selesai'] ?? '') : ($p['event_start_date'] ?? '');
            if ($mulai && $mulai <= $akhirBln && (empty($selesai) || $selesai >= $awalBln)) return true;
            $md = $monthlyData[$key] ?? [];
            if ((int)($md['total_jumlah'] ?? 0) > 0 || (int)($md['total_member_aktif'] ?? 0) > 0) return true;
            $vd = $isS ? ($voucherByProgram[$p['id']] ?? []) : ($evoucherByProgram[$p['id']] ?? []);
            if ((int)($vd['total_tersebar'] ?? 0) > 0 || (int)($vd['total_terpakai'] ?? 0) > 0) return true;
            return (int)($isS ? ($hadiahByProgram[$p['id']] ?? 0) : ($ehadiahByProgram[$p['id']] ?? 0)) > 0;
        };

        // Rincian item voucher & hadiah per program (bulan ini + kumulatif) dan capaian target kumulatif.
        $vCumItem  = $vrModel->getCumulativeByItems($bulan, $allVoucherIds);
        $evCumItem = $evrModel->getCumulativeByItems($bulan, $allEvoucherIds);
        $hCumItem  = $hrModel->getCumulativeByItems($bulan, $allHadiahIds);
        $ehCumItem = $ehrModel->getCumulativeByItems($bulan, $allEhadiahIds);
        $itemDetail = []; $capaian = [];
        $topName = null; $topScore = 0; $noActivity = 0; $relevanN = 0;
        $serapTop = null; $serapLow = null; $targetN = 0; $targetOk = 0;
        foreach ($programs as $p) {
            $isS = $p['source'] === 'standalone';
            $pid = $p['id'];
            $key = ($isS ? 's_' : 'e_') . $pid;
            $vItems = $isS ? ($voucherItemsGrouped[$pid] ?? []) : ($evoucherItemsGrouped[$pid] ?? []);
            $hItems = $isS ? ($hadiahItemsGrouped[$pid] ?? [])  : ($ehadiahItemsGrouped[$pid] ?? []);
            $vMon = $isS ? $vMonthly : $evMonthly; $vCum = $isS ? $vCumItem : $evCumItem;
            $hMon = $isS ? $hMonthly : $ehMonthly; $hCum = $isS ? $hCumItem : $ehCumItem;
            $det = ['voucher' => [], 'hadiah' => []];
            foreach ($vItems as $vi) {
                $id = $vi['id'];
                $det['voucher'][] = ['nama' => (string)$vi['nama_voucher'], 'nilai' => (int)($vi['nilai_voucher'] ?? 0),
                    'terbit' => (int)($vi['total_diterbitkan'] ?? 0),
                    'sebar' => (int)($vMon[$id]['total_tersebar'] ?? 0), 'pakai' => (int)($vMon[$id]['total_terpakai'] ?? 0),
                    'sebar_kum' => (int)($vCum[$id]['total_tersebar'] ?? 0), 'pakai_kum' => (int)($vCum[$id]['total_terpakai'] ?? 0)];
            }
            foreach ($hItems as $hi) {
                $id = $hi['id'];
                $det['hadiah'][] = ['nama' => (string)$hi['nama_hadiah'], 'nilai' => (int)($hi['nilai_satuan'] ?? 0), 'stok' => (int)($hi['stok'] ?? 0),
                    'bagi' => (int)($hMon[$id] ?? 0), 'bagi_kum' => (int)($hCum[$id] ?? 0)];
            }
            $itemDetail[$key] = $det;

            // capaian target kumulatif (aturan sama dengan petaProgramBulan)
            $c   = $cumulativeData[$key] ?? [];
            $vcd = $isS ? ($voucherCumByProgram[$pid] ?? []) : ($evoucherCumByProgram[$pid] ?? []);
            $vQuota = 0;
            if ($isS && ($p['target_type'] ?? '') === 'evoucher' && ($p['total_voucher'] ?? 0) > 0) $vQuota = (int)$p['total_voucher'];
            elseif (! $isS && $vItems) $vQuota = array_sum(array_column($vItems, 'total_diterbitkan'));
            $tgt = 0; $ach = 0; $rinci = [];
            if (($p['target_peserta'] ?? 0) > 0)      { $tgt++; $n = (int)($c['total_jumlah'] ?? 0);       if ($n >= (int)$p['target_peserta'])      $ach++; $rinci[] = 'Peserta ' . $idn($n) . ' / ' . $idn($p['target_peserta']); }
            if (($p['target_member_aktif'] ?? 0) > 0) { $tgt++; $n = (int)($c['total_member_aktif'] ?? 0); if ($n >= (int)$p['target_member_aktif']) $ach++; $rinci[] = 'Member aktif ' . $idn($n) . ' / ' . $idn($p['target_member_aktif']); }
            if ($vQuota > 0)                          { $tgt++; $n = (int)($vcd['total_terpakai'] ?? 0);   if ($n >= $vQuota)                        $ach++; $rinci[] = 'Voucher terpakai ' . $idn($n) . ' / ' . $idn($vQuota); }
            $capaian[$key] = ['status' => $tgt === 0 ? 'notarget' : ($ach === $tgt ? 'done' : ($ach > 0 ? 'partial' : 'belum')), 'rinci' => $rinci, 'tgt' => $tgt, 'ach' => $ach];

            // bahan temuan utama (hanya program relevan di bulan ini)
            if (! $relevanFn($p)) continue;
            $relevanN++;
            if ($tgt > 0) { $targetN++; if ($ach === $tgt) $targetOk++; }
            $vd    = $isS ? ($voucherByProgram[$pid] ?? []) : ($evoucherByProgram[$pid] ?? []);
            $hBln  = (int)($isS ? ($hadiahByProgram[$pid] ?? 0) : ($ehadiahByProgram[$pid] ?? 0));
            $score = (int)($monthlyData[$key]['total_jumlah'] ?? 0) + (int)($vd['total_terpakai'] ?? 0) + $hBln;
            if ($score > $topScore) { $topScore = $score; $topName = $p['nama_program'] ?? null; }
            if ($score === 0 && (int)($monthlyData[$key]['total_member_aktif'] ?? 0) === 0 && (int)($vd['total_tersebar'] ?? 0) === 0 && $p['status'] === 'active') $noActivity++;
            $sb = (int)($vd['total_tersebar'] ?? 0); $pk = (int)($vd['total_terpakai'] ?? 0);
            if ($sb >= 20) {
                $pct = $pk / $sb * 100;
                if ($serapTop === null || $pct > $serapTop['pct']) $serapTop = ['nama' => $p['nama_program'], 'pct' => $pct, 'sb' => $sb];
                if ($serapLow === null || $pct < $serapLow['pct']) $serapLow = ['nama' => $p['nama_program'], 'pct' => $pct, 'sb' => $sb];
            }
        }

        $serapBln = $kpiTersebar > 0 ? $kpiTerpakai / $kpiTersebar * 100 : null;
        $insights = [];
        $insights[] = 'Akuisisi member baru bulan ini ' . $idn($kpiMember) . ' — ' . $fmtDelta($kpiMember, $kpiMemberPrev) . '; member aktif tercatat ' . $idn($kpiMemberAktif) . '.';
        $insights[] = 'Voucher tersebar ' . $idn($kpiTersebar) . ' (' . $fmtDelta($kpiTersebar, $kpiTersebarPrev) . ') dan terpakai ' . $idn($kpiTerpakai) . ' (' . $fmtDelta($kpiTerpakai, $kpiTerpakaiPrev) . ')'
            . ($serapBln !== null ? ' — penyerapan ' . $idn($serapBln, 1) . '%.' : '.');
        $insights[] = 'Hadiah dibagikan ' . $idn($kpiHadiah) . ' (' . $fmtDelta($kpiHadiah, $kpiHadiahPrev) . ').';
        if ($topName) $insights[] = 'Program paling aktif bulan ini: ' . $topName . ' (member baru + voucher terpakai + hadiah = ' . $idn($topScore) . ').';
        if ($serapTop && $serapLow && $serapTop['nama'] !== $serapLow['nama']) {
            $insights[] = 'Penyerapan voucher tertinggi: ' . $serapTop['nama'] . ' (' . $idn($serapTop['pct']) . '% dari ' . $idn($serapTop['sb']) . ' tersebar); terendah: ' . $serapLow['nama'] . ' (' . $idn($serapLow['pct']) . '% dari ' . $idn($serapLow['sb']) . ').';
        }
        if ($targetN > 0) $insights[] = $idn($targetOk) . ' dari ' . $idn($targetN) . ' program bertarget sudah memenuhi seluruh targetnya (kumulatif s/d akhir bulan).';
        if ($noActivity > 0) $insights[] = $idn($noActivity) . ' dari ' . $idn($relevanN) . ' program aktif yang berjalan bulan ini belum mencatat realisasi apa pun — perlu ditindaklanjuti.';
        $insights[] = 'Nilai realisasi bulan ini Rp ' . $idn($nilaiRealisasi)
            . ($totalBudgetActive > 0 ? ' (' . $idn($serapanPct, 1) . '% dari total budget program aktif Rp ' . $idn($totalBudgetActive) . ').' : '.');

        return view('loyalty_program/print_summary', [
            'trendMonths'       => $trendMonths,
            'dailyMember'       => $dailyMember,
            'dailyTersebar'     => $dailyTersebar,
            'dailyTerpakai'     => $dailyTerpakai,
            'insights'          => $insights,
            'bulan'             => $bulan,
            'prevBulan'         => $prevBulan,
            'programs'          => $programs,
            'monthlyData'       => $monthlyData,
            'voucherByProgram'  => $voucherByProgram,
            'evoucherByProgram' => $evoucherByProgram,
            'hadiahByProgram'   => $hadiahByProgram,
            'ehadiahByProgram'  => $ehadiahByProgram,
            'prevMonthlyData'      => $prevMonthlyData,
            'prevVoucherByProgram' => $prevVoucherByProgram,
            'prevEvoucherByProgram'=> $prevEvoucherByProgram,
            'prevHadiahByProgram'  => $prevHadiahByProgram,
            'prevEhadiahByProgram' => $prevEhadiahByProgram,
            'cumulativeData'       => $cumulativeData,
            'voucherCumByProgram'  => $voucherCumByProgram,
            'evoucherCumByProgram' => $evoucherCumByProgram,
            'hadiahCumByProgram'   => $hadiahCumByProgram,
            'ehadiahCumByProgram'  => $ehadiahCumByProgram,
            'mallCounts'        => $mallCounts,
            'nilaiRealisasi'    => $nilaiRealisasi,
            'serapanPct'        => $serapanPct,
            'totalBudgetActive' => $totalBudgetActive,
            'kpiMember'         => $kpiMember,
            'kpiMemberAktif'    => $kpiMemberAktif,
            'kpiTersebar'       => $kpiTersebar,
            'kpiTerpakai'       => $kpiTerpakai,
            'kpiHadiah'         => $kpiHadiah,
            'analisaMap'        => (new LoyaltySummaryAnalysisModel())->getMapByMonth($bulan),
            'signatories'       => \App\Libraries\ReportSignatories::resolve('loyalty_main'),
            'printedBy'         => $this->currentUser()['name'] ?? '',
            'printedAt'         => date('d M Y H:i'),
            'analisaBelumLengkap' => $analisaBelumLengkap,
            'analisaKurang'     => $analisaKurang,
            'prevAnalisaMap'    => (new LoyaltySummaryAnalysisModel())->getMapByMonth($prevBulan),
            'itemDetail'        => $itemDetail,
            'capaian'           => $capaian,
        ]);
    }

    // ── Master Tenant ─────────────────────────────────────────────────────────

    public function indexTenants()
    {
        if (! $this->canViewMenu('loyalty_main')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }
        return view('loyalty_program/tenants', [
            'user'     => $this->currentUser(),
            'tenants'  => (new TenantModel())->getAllWithProgramCount(),
            'canEdit'  => $this->canEditMenu('loyalty_main'),
        ]);
    }

    public function storeTenant()
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty/tenants')->with('error', 'Akses ditolak.');
        $post  = $this->request->getPost();
        $model = new TenantModel();
        $model->insert([
            'nama'           => $post['nama'],
            'kategori'       => $post['kategori']       ?? null ?: null,
            'lantai'         => $post['lantai']         ?? null ?: null,
            'nomor_unit'     => $post['nomor_unit']     ?? null ?: null,
            'contact_person' => $post['contact_person'] ?? null ?: null,
            'no_hp'          => $post['no_hp']          ?? null ?: null,
            'email'          => $post['email']          ?? null ?: null,
            'catatan'        => $post['catatan']        ?? null ?: null,
            'status'         => 'active',
            'created_by'     => $this->currentUser()['id'],
        ]);
        ActivityLog::write('create', 'tenant', (string)$model->getInsertID(), $post['nama']);
        return redirect()->to('/loyalty/tenants')->with('success', 'Tenant berhasil ditambahkan.');
    }

    public function updateTenant(int $id)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty/tenants')->with('error', 'Akses ditolak.');
        $post  = $this->request->getPost();
        $model = new TenantModel();
        ActivityLog::captureBefore($model->find($id));
        $data = [
            'nama'           => $post['nama'],
            'kategori'       => $post['kategori']       ?? null ?: null,
            'lantai'         => $post['lantai']         ?? null ?: null,
            'nomor_unit'     => $post['nomor_unit']     ?? null ?: null,
            'contact_person' => $post['contact_person'] ?? null ?: null,
            'no_hp'          => $post['no_hp']          ?? null ?: null,
            'email'          => $post['email']          ?? null ?: null,
            'catatan'        => $post['catatan']        ?? null ?: null,
        ];
        $model->update($id, $data);
        ActivityLog::captureAfter($data);
        ActivityLog::write('update', 'tenant', (string)$id, $post['nama']);
        return redirect()->to('/loyalty/tenants')->with('success', 'Tenant berhasil diperbarui.');
    }

    public function deleteTenant(int $id)
    {
        if (! $this->canEditMenu('loyalty_main')) return redirect()->to('/loyalty/tenants')->with('error', 'Akses ditolak.');
        $model  = new TenantModel();
        $tenant = $model->find($id);
        if (! $tenant) return redirect()->to('/loyalty/tenants')->with('error', 'Tenant tidak ditemukan.');
        $count = db_connect()->table('loyalty_programs')->where('tenant_id', $id)->countAllResults();
        if ($count > 0) {
            return redirect()->to('/loyalty/tenants')->with('error', 'Tenant tidak bisa dihapus karena masih memiliki ' . $count . ' program terkait.');
        }
        $model->delete($id);
        ActivityLog::write('delete', 'tenant', (string)$id, $tenant['nama']);
        return redirect()->to('/loyalty/tenants')->with('success', 'Tenant berhasil dihapus.');
    }

    public function tenantDetail(int $id)
    {
        if (! $this->canViewMenu('loyalty_main')) return redirect()->to('/')->with('error', 'Akses ditolak.');
        $model  = new TenantModel();
        $tenant = $model->find($id);
        if (! $tenant) return redirect()->to('/loyalty/tenants')->with('error', 'Tenant tidak ditemukan.');
        $programs = $model->getPrograms($id);
        return view('loyalty_program/tenant_detail', [
            'user'     => $this->currentUser(),
            'tenant'   => $tenant,
            'programs' => $programs,
            'canEdit'  => $this->canEditMenu('loyalty_main'),
        ]);
    }

    // ── Detail per program ────────────────────────────────────────────────────

    public function detail(string $source, int $id)
    {
        if (! in_array($source, ['s', 'e'])) return redirect()->to('/loyalty');

        if ($source === 's') {
            $prog = (new LoyaltyProgramModel())->find($id);
            if (! $prog) return redirect()->to('/loyalty')->with('error', 'Program tidak ditemukan.');
            $prog['source']     = 'standalone';
            $prog['event_name'] = null;
            $prog['event_mall'] = null;

            $realModel  = new LoyaltyRealisasiModel();
            $allEntries = $realModel->getByProgram($id);
            $rMonthly   = $realModel->getAllMonthlyTotals([$id]);

            $voucherItems = (new LoyaltyVoucherItemModel())->where('program_id', $id)->orderBy('nilai_voucher', 'DESC')->findAll();
            $vItemIds     = array_column($voucherItems, 'id');
            $voucherReal  = (new LoyaltyVoucherRealisasiModel())->getGroupedByItems($vItemIds);
            $vMonthly     = (new LoyaltyVoucherRealisasiModel())->getAllMonthlyTotals($vItemIds);

            $hadiahItems  = (new LoyaltyHadiahItemModel())->where('program_id', $id)->orderBy('id')->findAll();
            $hItemIds     = array_column($hadiahItems, 'id');
            $hadiahReal   = (new LoyaltyHadiahRealisasiModel())->getGroupedByItems($hItemIds);
            $hMonthly     = (new LoyaltyHadiahRealisasiModel())->getAllMonthlyTotals($hItemIds);
        } else {
            $db  = \Config\Database::connect();
            $prog = $db->table('event_loyalty_programs elp')
                ->select('elp.*, e.name as event_name, e.mall as event_mall')
                ->join('events e', 'e.id = elp.event_id')
                ->where('elp.id', $id)
                ->get()->getRowArray();
            if (! $prog) return redirect()->to('/loyalty')->with('error', 'Program tidak ditemukan.');
            $prog['source'] = 'event';
            $prog['status'] = 'active';

            $realModel  = new EventLoyaltyRealisasiModel();
            $allEntries = $realModel->getByProgram($id);
            $rMonthly   = $realModel->getAllMonthlyTotals([$id]);

            $voucherItems = (new EventLoyaltyVoucherItemModel())->where('program_id', $id)->orderBy('nilai_voucher', 'DESC')->findAll();
            $vItemIds     = array_column($voucherItems, 'id');
            $voucherReal  = (new EventLoyaltyVoucherRealisasiModel())->getGroupedByItems($vItemIds);
            $vMonthly     = (new EventLoyaltyVoucherRealisasiModel())->getAllMonthlyTotals($vItemIds);

            $hadiahItems  = (new EventLoyaltyHadiahItemModel())->where('program_id', $id)->orderBy('id')->findAll();
            $hItemIds     = array_column($hadiahItems, 'id');
            $hadiahReal   = (new EventLoyaltyHadiahRealisasiModel())->getGroupedByItems($hItemIds);
            $hMonthly     = (new EventLoyaltyHadiahRealisasiModel())->getAllMonthlyTotals($hItemIds);
        }

        // All-time KPIs
        $totalMember      = array_sum(array_column($allEntries, 'jumlah'));
        $totalMemberAktif = array_sum(array_map(fn($r) => (int)($r['member_aktif'] ?? 0), $allEntries));
        $totalDiterbitkan = array_sum(array_column($voucherItems, 'total_diterbitkan'));
        $totalTersebar    = 0;
        $totalTerpakai    = 0;
        foreach ($voucherReal as $vd) {
            $totalTersebar += (int)$vd['total_tersebar'];
            $totalTerpakai += (int)$vd['total_terpakai'];
        }
        $totalHadiah = 0;
        $totalStok   = array_sum(array_column($hadiahItems, 'stok'));
        foreach ($hadiahReal as $hd) { $totalHadiah += (int)$hd['total']; }

        // Merge monthly trend
        $emptyRow = ['bulan' => '', 'total_member' => 0, 'total_aktif' => 0, 'total_tersebar' => 0, 'total_terpakai' => 0, 'total_hadiah' => 0];
        $trend = [];
        foreach ($rMonthly as $row) {
            $m = $row['bulan'];
            if (! isset($trend[$m])) $trend[$m] = array_merge($emptyRow, ['bulan' => $m]);
            $trend[$m]['total_member'] += (int)$row['total_jumlah'];
            $trend[$m]['total_aktif']  += (int)($row['total_member_aktif'] ?? 0);
        }
        foreach ($vMonthly as $row) {
            $m = $row['bulan'];
            if (! isset($trend[$m])) $trend[$m] = array_merge($emptyRow, ['bulan' => $m]);
            $trend[$m]['total_tersebar'] += (int)$row['total_tersebar'];
            $trend[$m]['total_terpakai'] += (int)$row['total_terpakai'];
        }
        foreach ($hMonthly as $row) {
            $m = $row['bulan'];
            if (! isset($trend[$m])) $trend[$m] = array_merge($emptyRow, ['bulan' => $m]);
            $trend[$m]['total_hadiah'] += (int)$row['total_dibagikan'];
        }
        ksort($trend);

        return view('loyalty_program/detail', [
            'user'             => $this->currentUser(),
            'source'           => $source,
            'prog'             => $prog,
            'allEntries'       => $allEntries,
            'voucherItems'     => $voucherItems,
            'voucherReal'      => $voucherReal,
            'hadiahItems'      => $hadiahItems,
            'hadiahReal'       => $hadiahReal,
            'totalMember'      => $totalMember,
            'totalMemberAktif' => $totalMemberAktif,
            'totalDiterbitkan' => $totalDiterbitkan,
            'totalTersebar'    => $totalTersebar,
            'totalTerpakai'    => $totalTerpakai,
            'totalHadiah'      => $totalHadiah,
            'totalStok'        => $totalStok,
            'trend'            => array_values($trend),
        ]);
    }
}

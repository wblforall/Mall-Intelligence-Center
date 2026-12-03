<?php

namespace App\Controllers;

use App\Services\SpiReportingService;

/**
 * Okupansi Intraday & Rekonsiliasi — dari rekaman snapshot live (spi_live_snapshot).
 * Tren kepadatan per jam (mobil/motor/total), heatmap hari×jam, dan banding angka
 * rekaman EOD vs data final SPI (spi_income_daily) saat sudah masuk.
 * Akses: parking_vehicles (okupansi) / parking_revenue (income & rekonsiliasi).
 */
class ParkingOccupancy extends BaseController
{
    public function index()
    {
        $canVeh = $this->canViewMenu('parking_vehicles');
        $canRev = $this->canViewMenu('parking_revenue');
        if (! $canVeh && ! $canRev) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $db = \Config\Database::connect();
        $emptyGates = ['masuk' => ['motor' => [], 'mobil' => [], 'other' => []]];
        if (! $db->tableExists('spi_live_snapshot')) {
            return view('parking/occupancy', ['empty' => true, 'canVeh' => $canVeh, 'canRev' => $canRev,
                'title' => 'Okupansi Intraday — Parkir', 'date' => date('Y-m-d'),
                'points' => [], 'peak' => ['total' => 0, 't' => null], 'days' => [], 'heat' => [],
                'heatMobil' => [], 'heatMotor' => [], 'heatM' => [], 'flowDay' => [],
                'gates' => $emptyGates, 'recon' => []]);
        }

        // Hari yang punya rekaman (untuk dropdown + ringkasan)
        $days = $db->table('spi_live_snapshot')
            ->select('tanggal, COUNT(*) AS n, MAX(total_in) AS peak')
            ->groupBy('tanggal')->orderBy('tanggal', 'DESC')->limit(60)->get()->getResultArray();

        $date = $this->request->getGet('date') ?: ($days[0]['tanggal'] ?? date('Y-m-d'));

        // Seri intraday untuk tanggal terpilih
        $rows = $db->table('spi_live_snapshot')->where('tanggal', $date)
            ->orderBy('captured_at', 'ASC')->get()->getResultArray();
        $points = array_map(fn($r) => [
            't'         => date('H:i', strtotime($r['captured_at'])),
            'mobil'     => (int) $r['mobil_in'],
            'motor'     => (int) $r['motor_in'],
            'other'     => (int) ($r['other_in'] ?? 0),
            'total'     => (int) $r['total_in'],
            'income'    => (int) $r['total_income'],
            'lotMobil'  => (int) $r['lot_mobil_avail'],
            'lotMotor'  => (int) $r['lot_motor_avail'],
        ], $rows);

        $peak = ['total' => 0, 't' => null];
        $peakInc = 0;
        foreach ($points as $p) {
            if ($p['total'] > $peak['total']) { $peak = ['total' => $p['total'], 't' => $p['t']]; }
            if ($p['income'] > $peakInc) { $peakInc = $p['income']; }
        }

        // Heatmap rata-rata okupansi: hari(1=Min..7=Sab) × jam(0..23) — di-cache 15 menit
        $heatCacheKey = 'spi_occ_heat_' . floor(time() / 900);
        $heatRaw = cache($heatCacheKey);
        if ($heatRaw === null) {
            $heatRaw = $db->query('SELECT DAYOFWEEK(tanggal) dow, HOUR(captured_at) hr, '
                . 'ROUND(AVG(total_in)) v, ROUND(AVG(mobil_in)) vm, ROUND(AVG(motor_in)) vk '
                . 'FROM spi_live_snapshot GROUP BY dow, hr')->getResultArray();
            cache()->save($heatCacheKey, $heatRaw, 900);
        }
        $heat = []; $heatMobil = []; $heatMotor = [];
        foreach ($heatRaw as $h) {
            $dw = (int) $h['dow']; $hr = (int) $h['hr'];
            $heat[$dw][$hr]      = (int) $h['v'];
            $heatMobil[$dw][$hr] = (int) $h['vm'];
            $heatMotor[$dw][$hr] = (int) $h['vk'];
        }

        // Arus per jam. KELUAR = chart SPI "Statistik Jam Keluar" (spi_hourly_flow.keluar) —
        // totalnya sama dengan total pintu keluar (28 Nov 2026: 14.988 = 14.988), jadi dipakai apa adanya.
        // MASUK TIDAK diambil dari chart "Statistik Jam Masuk" (spi_hourly_flow.masuk): isinya hanya
        // kendaraan masuk hari ini yang MASIH parkir per jam masuk (jumlahnya = okupansi live,
        // 28 Nov: 980 vs 15.281 pintu masuk). Masuk diturunkan: keluar + Δokupansi, lalu dikoreksi
        // kendaraan menginap — lihat turunkanMasukPerJam().
        $flowDay = []; $heatM = [];
        if ($db->tableExists('spi_hourly_flow')) {
            $arus = $this->arusPerJam($db, $date);
            foreach (($arus[$date] ?? []) as $h => $f) {
                $flowDay[] = ['jam' => $h, 'masuk' => $f['masuk'], 'keluar' => $f['keluar']];
            }
            $heatMCacheKey = 'spi_flow_heat_v2_' . floor(time() / 900);
            $heatM = cache($heatMCacheKey);
            if ($heatM === null) {
                $sum = []; $cnt = [];
                foreach ($this->arusPerJam($db) as $tgl => $jamList) {
                    $dw = (int) date('w', strtotime($tgl)) + 1; // 1=Min..7=Sab (sama dgn DAYOFWEEK)
                    foreach ($jamList as $h => $f) {
                        if ($f['masuk'] === null) continue;
                        $sum[$dw][$h] = ($sum[$dw][$h] ?? 0) + $f['masuk'];
                        $cnt[$dw][$h] = ($cnt[$dw][$h] ?? 0) + 1;
                    }
                }
                $heatM = [];
                foreach ($sum as $dw => $hrs) {
                    foreach ($hrs as $h => $v) $heatM[$dw][$h] = (int) round($v / $cnt[$dw][$h]);
                }
                cache()->save($heatMCacheKey, $heatM, 900);
            }
        }

        // Per pintu (gate) MASUK untuk tanggal terpilih (total per pintu masuk valid: ≈ per jenis ≈ SPI final).
        $gateRows = $db->tableExists('spi_gate_daily')
            ? $db->table('spi_gate_daily')->where('tanggal', $date)->where('arah', 'masuk')
                ->orderBy('jumlah', 'DESC')->get()->getResultArray()
            : [];
        $gates = ['masuk' => SpiReportingService::groupGates($gateRows)];

        // Rekonsiliasi: EOD rekaman (MAX income harian) vs SPI final (spi_income_daily)
        $recon = [];
        if ($canRev) {
            $hasIncome = $db->tableExists('spi_income_daily');
            $recon = $db->query(
                'SELECT s.tanggal, MAX(s.total_income) our_income'
                . ($hasIncome ? ', (SELECT total FROM spi_income_daily d WHERE d.tanggal = s.tanggal) spi_income' : ', NULL spi_income')
                . ' FROM spi_live_snapshot s GROUP BY s.tanggal ORDER BY s.tanggal DESC LIMIT 30'
            )->getResultArray();
        }

        return view('parking/occupancy', [
            'title'   => 'Okupansi Intraday — Parkir',
            'empty'   => empty($days),
            'canVeh'  => $canVeh,
            'canRev'  => $canRev,
            'date'    => $date,
            'days'    => $days,
            'points'  => $points,
            'peak'    => $peak,
            'peakInc' => $peakInc,
            'heat'      => $heat,
            'heatMobil' => $heatMobil,
            'heatMotor' => $heatMotor,
            'heatM'     => $heatM,
            'flowDay' => $flowDay,
            'gates'   => $gates,
            'recon'   => $recon,
        ]);
    }

    /**
     * Arus masuk/keluar per jam untuk satu tanggal (atau semua tanggal bila $date null):
     * [tanggal => [jam => ['masuk' => ?int, 'keluar' => int]]].
     */
    private function arusPerJam($db, ?string $date = null): array
    {
        $where = $date ? ' WHERE tanggal = ' . $db->escape($date) : '';

        $keluar = []; $capAt = [];
        foreach ($db->query('SELECT tanggal, jam, keluar, updated_at FROM spi_hourly_flow' . $where)->getResultArray() as $r) {
            $keluar[$r['tanggal']][(int) $r['jam']] = (int) $r['keluar'];
            if ($r['updated_at'] && $r['updated_at'] > ($capAt[$r['tanggal']] ?? '')) $capAt[$r['tanggal']] = $r['updated_at'];
        }
        if (! $keluar) return [];

        // Okupansi awal tiap jam = snapshot pertama di jam itu.
        $occ = [];
        foreach ($db->query('SELECT s.tanggal, HOUR(s.captured_at) hr, s.total_in FROM spi_live_snapshot s '
            . 'JOIN (SELECT tanggal, MIN(captured_at) mn FROM spi_live_snapshot' . $where
            . ' GROUP BY tanggal, HOUR(captured_at)) m ON m.tanggal = s.tanggal AND m.mn = s.captured_at')->getResultArray() as $r) {
            $occ[$r['tanggal']][(int) $r['hr']] = (int) $r['total_in'];
        }

        // Total masuk per pintu (patokan koreksi kendaraan menginap).
        $gateMasuk = [];
        if ($db->tableExists('spi_gate_daily')) {
            foreach ($db->query("SELECT tanggal, SUM(jumlah) n FROM spi_gate_daily WHERE arah = 'masuk'"
                . ($date ? ' AND tanggal = ' . $db->escape($date) : '') . ' GROUP BY tanggal')->getResultArray() as $r) {
                $gateMasuk[$r['tanggal']] = (int) $r['n'];
            }
        }

        $out = [];
        foreach ($keluar as $tgl => $kel) {
            ksort($kel);
            $cap = $capAt[$tgl] ?? null;
            // Okupansi saat chart arus direkam (snapshot terakhir <= waktu rekam) → akhir jam yang belum penuh.
            $occCap = null;
            if ($cap) {
                $row = $db->query('SELECT total_in FROM spi_live_snapshot WHERE tanggal = ? AND captured_at <= ? '
                    . 'ORDER BY captured_at DESC LIMIT 1', [$tgl, $cap])->getRowArray();
                $occCap = $row ? (int) $row['total_in'] : null;
            }
            $masuk = self::turunkanMasukPerJam($kel, $occ[$tgl] ?? [],
                $cap ? (int) date('G', strtotime($cap)) : null, $occCap, $gateMasuk[$tgl] ?? null);
            foreach ($kel as $h => $k) $out[$tgl][$h] = ['masuk' => $masuk[$h] ?? null, 'keluar' => $k];
        }
        return $out;
    }

    /**
     * Masuk per jam dari kekekalan kendaraan: masuk(h) = keluar(h) + okupansi(akhir h) − okupansi(awal h).
     *
     * - Akhir jam h = okupansi awal jam h+1; untuk jam saat chart arus direkam ($jamRekam, bucket belum
     *   penuh) = okupansi saat rekam ($occRekam). Jam tanpa okupansi awal/akhir → null (tak ditebak).
     * - Okupansi live SPI di-reset sekali sehari pada jam 0 (sejak 23 Nov 2026 tepat 00:00, sebelumnya
     *   ±00:30) dan sesudahnya hanya menghitung kendaraan yang masuk hari itu. Akibatnya:
     *   (a) jam yang memuat reset menghasilkan angka negatif (okupansi turun melebihi keluar) → jam itu
     *       diisi sisa: total pintu masuk − jumlah jam lain;
     *   (b) keluarnya kendaraan menginap tak mengurangi okupansi → kelebihan total atas total pintu masuk
     *       ($totalMasuk) dikurangkan dari jam paling pagi dulu (sebelum mal buka keluar hampir
     *       seluruhnya kendaraan menginap).
     *   Tanpa $totalMasuk tak ada koreksi; jam reset tetap null. Hasil tak pernah negatif.
     *
     * @param array<int,int> $keluar   jam => keluar
     * @param array<int,int> $occAwal  jam => okupansi awal jam
     * @return array<int,int|null> jam => masuk
     */
    public static function turunkanMasukPerJam(array $keluar, array $occAwal, ?int $jamRekam, ?int $occRekam, ?int $totalMasuk): array
    {
        ksort($keluar);
        $masuk = []; $jamReset = [];
        foreach ($keluar as $h => $k) {
            $awal  = $occAwal[$h] ?? null;
            $akhir = ($jamRekam !== null && $h === $jamRekam) ? $occRekam : ($occAwal[$h + 1] ?? null);
            if ($jamRekam !== null && $h > $jamRekam) $akhir = null;
            $v = ($awal !== null && $akhir !== null) ? $k + ($akhir - $awal) : null;
            if ($v !== null && $v < 0) { $jamReset[] = $h; $v = null; }
            $masuk[$h] = $v;
        }
        if (! $totalMasuk) return $masuk;

        // (b) kendaraan menginap: buang kelebihan dari jam paling pagi.
        $lebih = array_sum(array_filter($masuk, fn($v) => $v !== null)) - $totalMasuk;
        foreach ($masuk as $h => $v) {
            if ($lebih <= 0) break;
            if ($v === null) continue;
            $kurang = min($lebih, $keluar[$h], $v);
            $masuk[$h] = $v - $kurang;
            $lebih -= $kurang;
        }
        // (a) jam reset = sisa terhadap total pintu masuk.
        if ($jamReset) {
            $sisa = max(0, $totalMasuk - array_sum(array_filter($masuk, fn($v) => $v !== null)));
            foreach ($jamReset as $i => $h) $masuk[$h] = $i === 0 ? $sisa : 0;
        }
        return $masuk;
    }
}

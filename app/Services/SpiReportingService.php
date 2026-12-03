<?php

namespace App\Services;

/**
 * Penghubung read-only ke sistem SPI Web Reporting (parkir Balikpapan Superblock).
 *
 * Data tetap milik & sumber-kebenaran di server SPI; MIC hanya MENARIK SALINAN
 * untuk ditampilkan ulang. Tidak ada operasi tulis ke sistem mereka.
 *
 * Sumber endpoint (terverifikasi):
 *  - Live occupancy/income : {host}/parking3/load2.php?siteid={SITE}      (JSON, tanpa auth)
 *  - Qty harian / kendaraan: {base}/ajax-daily-summary-qty               (JSON, login+CSRF)
 *  - Income harian         : {base}/summary-daily-income-data            (JSON, login+CSRF)
 *                            (pengganti ajax-daily-summary-income yang HTTP 500 sejak Okt 2026)
 *  - Rincian metode bayar  : {base}/casual-parking-data                  (HTML tabel, login+CSRF)
 *                            (pengganti table-casual-income yang HTTP 500 sejak ±2 Okt 2026)
 *  - Income bulanan (tren) : {base}/income-summary-sites-data            (JSON, login+CSRF)
 *  - Distribusi durasi     : {apiHost}/reporting2_api/statistik.php      (HTML, tanpa auth)
 *
 * Konfigurasi via .env:
 *  - SPI_USER, SPI_PASS  WAJIB — TIDAK ada nilai bawaan (rahasia tidak boleh di kode/git).
 *  - SPI_SITE, SPI_BASE_URL, SPI_LIVE_HOST, SPI_API_HOST  opsional (bawaan = server SPI BSB).
 *  - SPI_PROXY           opsional (hosting yang tak bisa keluar ke port SPI).
 * Sesi login (cookie+CSRF) di-cache di writable/spi/. Respons di-cache singkat via
 * cache() agar tidak membebani server SPI.
 *
 * Mode ketat (setStrict(true), dipakai mic:spi-sync): kegagalan HTTP/struktur dilempar
 * sebagai \RuntimeException agar pemanggil bisa menghitung gagal. Mode longgar (bawaan,
 * page-load): kegagalan dicatat ke log dan fungsi mengembalikan data kosong seperti dulu.
 */
class SpiReportingService
{
    // Mapping gate masuk berdasarkan jenis kendaraan (PM1-5 = motor, PM6-10 = mobil)
    const GATE_MOTOR_MASUK = ['M01', 'M02', 'M03', 'M04', 'M05'];
    const GATE_MOBIL_MASUK = ['M06', 'M07', 'M08', 'M09', 'M10'];

    /**
     * Kelompokkan baris spi_gate_daily ke dalam bucket motor/mobil/other.
     * @param  array $rows  hasil query: [['gate'=>'M01','jumlah'=>123], ...]
     * @return array        ['motor'=>[...], 'mobil'=>[...], 'other'=>[...]]
     */
    public static function groupGates(array $rows): array
    {
        $groups = ['motor' => [], 'mobil' => [], 'other' => []];
        foreach ($rows as $r) {
            $entry = ['gate' => $r['gate'], 'jumlah' => (int) $r['jumlah']];
            if (in_array($r['gate'], self::GATE_MOTOR_MASUK))     $groups['motor'][] = $entry;
            elseif (in_array($r['gate'], self::GATE_MOBIL_MASUK)) $groups['mobil'][] = $entry;
            else                                                    $groups['other'][] = $entry;
        }
        return $groups;
    }

    private string $base;       // .../reporting2/public/index.php
    private string $liveHost;   // http://host:port  (untuk parking3/*)
    private string $apiHost;    // http://host:port  (untuk reporting2_api/*)
    private string $site;       // kode site, mis. BSB
    private string $user;
    private string $pass;
    private string $cookieFile;

    /** Mode ketat: kegagalan dilempar (lihat docblock kelas). */
    private bool $strict = false;

    /** Info HTTP terakhir — untuk membedakan sesi basi (401/419/login) dari galat server (5xx). */
    private int $lastCode = 0;
    private string $lastRedirect = '';
    private string $lastCurlError = '';

    public function __construct()
    {
        $this->base     = rtrim(env('SPI_BASE_URL', 'http://103.119.142.252:8001/reporting2/public/index.php'), '/');
        $this->liveHost = rtrim(env('SPI_LIVE_HOST', 'http://103.119.142.252:8001'), '/');
        $this->apiHost  = rtrim(env('SPI_API_HOST',  'http://103.119.142.252:83'), '/');
        $this->site     = env('SPI_SITE', 'BSB');
        // Kredensial HANYA dari .env — sengaja tanpa nilai bawaan (rahasia dilarang masuk repo).
        $this->user     = trim((string) env('SPI_USER', ''));
        $this->pass     = (string) env('SPI_PASS', '');

        // Cookie jar harus writable oleh siapa pun yang menjalankan (Apache 'daemon'
        // maupun CLI/cron user berbeda). Pakai nama file per-user agar tidak ada
        // konflik kepemilikan lintas-proses; fallback ke temp dir bila WRITEPATH/spi
        // tidak bisa dibuat/ditulisi (quirk XAMPP: PHP mkdir kadang gagal).
        $uid = function_exists('posix_geteuid') ? posix_geteuid() : get_current_user();
        $dir = WRITEPATH . 'spi';
        if (! is_dir($dir)) { @mkdir($dir, 0777, true); @chmod($dir, 0777); }
        if (! is_dir($dir) || ! is_writable($dir)) {
            $dir = rtrim(sys_get_temp_dir(), '/\\') . '/mic_spi';
            if (! is_dir($dir)) { @mkdir($dir, 0777, true); @chmod($dir, 0777); }
        }
        $this->cookieFile = $dir . '/cookies_' . md5($this->base . $this->user) . '_' . $uid . '.txt';
    }

    /** Aktifkan mode ketat (kegagalan dilempar). Dipakai mic:spi-sync. */
    public function setStrict(bool $strict = true): static
    {
        $this->strict = $strict;
        return $this;
    }

    /** True bila SPI_USER & SPI_PASS terisi di .env. */
    public function isConfigured(): bool
    {
        return $this->user !== '' && $this->pass !== '';
    }

    // ── PUBLIC API ───────────────────────────────────────────────

    /**
     * Live occupancy + income hari ini berjalan (real-time, cache 30 dtk).
     * @return array{ok:bool, mobil:int, motor:int, total:int, lot_mobil:int,
     *   lot_motor:int, lot_mobil_tersedia:int, lot_motor_tersedia:int,
     *   tunai:int, nontunai:int, totalincome:int}
     */
    public function fetchLive(): array
    {
        $cacheKey = 'spi_live_' . $this->site;
        if ($hit = cache($cacheKey)) { return $hit; }

        $raw = $this->httpGet($this->liveHost . '/parking3/load2.php?siteid=' . rawurlencode($this->site), false);
        $j   = $raw ? json_decode($raw, true) : null;
        if (! is_array($j)) {
            return ['ok' => false, 'mobil' => 0, 'motor' => 0, 'other' => 0, 'total' => 0,
                'lot_mobil' => 0, 'lot_motor' => 0, 'lot_mobil_tersedia' => 0,
                'lot_motor_tersedia' => 0, 'tunai' => 0, 'nontunai' => 0, 'totalincome' => 0];
        }
        $num = fn($v) => (int) str_replace([',', '.'], '', (string) ($v ?? '0'));
        $out = [
            'ok'                 => true,
            'mobil'              => $num($j['mobil'] ?? 0),
            'motor'              => $num($j['motor'] ?? 0),
            'other'              => $num($j['other'] ?? 0),
            'total'              => $num($j['total'] ?? 0),
            'lot_mobil'          => $num($j['lot_mobil'] ?? 0),
            'lot_motor'          => $num($j['lot_motor'] ?? 0),
            'lot_mobil_tersedia' => $num($j['lot_mobil_tersedia'] ?? 0),
            'lot_motor_tersedia' => $num($j['lot_motor_tersedia'] ?? 0),
            'tunai'              => $num($j['tunai'] ?? 0),
            'nontunai'           => $num($j['nontunai'] ?? 0),
            'totalincome'        => $num($j['totalincome'] ?? 0),
        ];
        if ($out['ok']) { cache()->save($cacheKey, $out, 15); } // jangan cache kegagalan; 15s utk Live cepat
        return $out;
    }

    /**
     * Jumlah kendaraan per hari per jenis untuk rentang tanggal.
     * @return array<int,array{tanggal:string, mobil:int, motor:int, box:int,
     *   truck:int, taxi:int, bus:int, total:int}>
     */
    public function fetchDailyQty(string $startDate, string $endDate): array
    {
        $rows = $this->postJson('/ajax-daily-summary-qty',
            ['kdsite' => $this->site, 'dates' => $this->dateRange($startDate, $endDate)], 1800);
        $out = [];
        foreach ((array) $rows as $r) {
            $out[] = [
                'tanggal' => $r['tglticket'] ?? '',
                'mobil'   => (int) ($r['mobil'] ?? 0),
                'motor'   => (int) ($r['motor'] ?? 0),
                'box'     => (int) ($r['box'] ?? 0),
                'truck'   => (int) ($r['truck'] ?? 0),
                'taxi'    => (int) ($r['taxi'] ?? 0),
                'bus'     => (int) ($r['bus'] ?? 0),
                'total'   => (int) ($r['totalqty'] ?? 0),
            ];
        }
        return $out;
    }

    /**
     * Income (rupiah) per hari per jenis untuk rentang tanggal. Basis tanggal tiket.
     * Sumber: POST summary-daily-income-data (form dt1/dt2 'Y-m-d', siteid) — pengganti
     * ajax-daily-summary-income (HTTP 500 sejak Okt 2026; angka 1–2 Sep identik).
     * @return array<int,array{tanggal:string, mobil:int, motor:int, box:int,
     *   truck:int, taxi:int, bus:int, total:int}>
     */
    public function fetchDailyIncome(string $startDate, string $endDate): array
    {
        $cacheKey = 'spi_inc_' . md5($this->site . $startDate . $endDate);
        if (($hit = cache($cacheKey)) !== null) { return $hit; }

        $body = http_build_query(['dt1' => $startDate, 'dt2' => $endDate, 'siteid' => $this->site]);
        $raw  = $this->postRaw('/summary-daily-income-data', $body, 'application/x-www-form-urlencoded',
            ['Accept: application/json']);
        if ($raw === null) { return []; }
        try {
            $out = self::parseDailyIncomeJson($raw);
        } catch (\RuntimeException $e) {
            $this->gagal('summary-daily-income-data: ' . $e->getMessage());
            return [];
        }
        if (! empty($out)) { cache()->save($cacheKey, $out, 1800); } // jangan cache kosong
        return $out;
    }

    /**
     * Parse balasan summary-daily-income-data: {"table":[{PERIODE,MOBIL,MOTOR,BOX,TAXI,BUS,TRUCK}]}.
     * Total = jumlah kolom jenis (endpoint tak mengirim total). Baris yang PERIODE-nya
     * bukan tanggal (mis. "TOTAL") dilewati. Kunci tak peka huruf besar/kecil.
     * Struktur tak dikenali → \RuntimeException (jangan diam-diam 0).
     * @return array<int,array{tanggal:string, mobil:int, motor:int, box:int,
     *   truck:int, taxi:int, bus:int, total:int}>
     */
    public static function parseDailyIncomeJson(string $raw): array
    {
        $j = json_decode($raw, true);
        if (! is_array($j)) {
            throw new \RuntimeException('balasan bukan JSON (' . self::cuplik($raw) . ')');
        }
        $j = array_change_key_case($j, CASE_LOWER);
        if (! array_key_exists('table', $j) || ! is_array($j['table'])) {
            throw new \RuntimeException('JSON tanpa kunci "table" (kunci: ' . implode(',', array_keys($j)) . ')');
        }
        $veh = ['mobil', 'motor', 'box', 'truck', 'taxi', 'bus'];
        $out = [];
        foreach ($j['table'] as $i => $r) {
            if (! is_array($r)) {
                throw new \RuntimeException("baris table[{$i}] bukan objek");
            }
            $r = array_change_key_case($r, CASE_LOWER);
            if (! array_key_exists('periode', $r)) {
                throw new \RuntimeException("baris table[{$i}] tanpa kolom PERIODE");
            }
            $tgl = self::normalizeDate((string) $r['periode']);
            if ($tgl === null) { continue; } // baris rekap/total
            $row = ['tanggal' => $tgl];
            $sum = 0;
            foreach ($veh as $v) {
                $n = self::parseAmount($r[$v] ?? 0);
                if ($n === null) {
                    throw new \RuntimeException("nilai {$v} tanggal {$tgl} bukan angka");
                }
                $row[$v] = $n;
                $sum += $n;
            }
            $row['total'] = $sum;
            $out[] = $row;
        }
        return $out;
    }

    /**
     * Tren income bulanan. $income: 0=Casual, 1=Member, 2=Casual+Member.
     * Acuan resmi laporan (basis tanggal bayar). Cache 1 jam.
     * @return array<int,array{label:string, value:int}>
     */
    public function fetchMonthlyIncome(string $startDate, string $endDate, int $income = 0): array
    {
        $cacheKey = 'spi_mon_' . md5($this->site . $startDate . $endDate . $income);
        if (($hit = cache($cacheKey)) !== null) { return $hit; }

        $body = http_build_query([
            'startDate' => $this->fmtDM($startDate),
            'endDate'   => $this->fmtDM($endDate),
            'income'    => $income,
        ]) . '&sites%5B%5D=' . rawurlencode($this->site); // sites[] = array
        $raw = $this->postRaw('/income-summary-sites-data', $body, 'application/x-www-form-urlencoded');
        if ($raw === null) { return []; }
        $j   = json_decode($raw, true);
        if (! is_array($j)) {
            $this->gagal('income-summary-sites-data: balasan bukan JSON (' . self::cuplik($raw) . ')');
            return [];
        }
        $out = [];
        if (is_array($j) && ! empty($j['labels'])) {
            $data = $j['datasets'][0]['data'] ?? [];
            foreach ($j['labels'] as $i => $lab) {
                $out[] = ['label' => $lab, 'value' => (int) ($data[$i] ?? 0)];
            }
        }
        if (! empty($out)) { cache()->save($cacheKey, $out, 3600); } // jangan cache kosong
        return $out;
    }

    /**
     * Distribusi durasi parkir (counts per bucket) untuk rentang tanggal — agregat.
     * Buckets: le1, h1_2, h2_3, h3_4, h4_5, h5_6, h6_7, gt7.
     * @return array<string,int>
     */
    public function fetchDurationDist(string $startDate, string $endDate): array
    {
        $cacheKey = 'spi_dur_' . md5($this->site . $startDate . $endDate);
        if (($hit = cache($cacheKey)) !== null) { return $hit; }

        $url = $this->apiHost . '/reporting2_api/statistik.php?site=' . rawurlencode($this->site)
            . '&tgl1=' . rawurlencode($startDate) . '&tgl2=' . rawurlencode(date('Y-m-d', strtotime($endDate . ' +1 day'))); // end eksklusif → +1 hari
        $html = $this->httpGet($url, false);
        $keys = ['le1', 'h1_2', 'h2_3', 'h3_4', 'h4_5', 'h5_6', 'h6_7', 'gt7'];
        $out  = array_fill_keys($keys, 0);
        if ($html) {
            // Tiap baris kendaraan: 8 bucket durasi lalu TOTAL. Jumlahkan kolom bucket.
            if (preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $html, $rows)) {
                foreach ($rows[1] as $row) {
                    preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $row, $cells);
                    $vals = array_map(fn($c) => (int) str_replace(',', '', trim(strip_tags($c))), $cells[1] ?? []);
                    // baris valid: kendaraan (label di kolom 0) + 8 bucket + total → minimal 9 angka di kanan
                    if (count($vals) >= 9) {
                        $slice = array_slice($vals, -9, 8); // 8 bucket sebelum TOTAL
                        foreach ($keys as $i => $k) { $out[$k] += $slice[$i] ?? 0; }
                    }
                }
            }
        }
        if (array_sum($out) > 0) { cache()->save($cacheKey, $out, 3600); } // jangan cache kosong
        return $out;
    }

    /**
     * Rincian metode pembayaran HARI INI (Tunai + e-money: eMoney/TapCash/Doomo/
     * Brizzi/Flazz). Diparse dari dashboard home SPI (server-rendered, hanya hari ini).
     * Jumlah e-money = nontunai. Cache 60 dtk.
     * @return array<int,array{method:string, amount:int}>
     */
    public function fetchPaymentBreakdown(): array
    {
        $cacheKey = 'spi_pay_' . $this->site;
        if (($hit = cache($cacheKey)) !== null) { return $hit; }

        // Kumpulkan per metode ter-normalisasi (hindari duplikat, mis. "TUNAI" vs "Tunai")
        $byMethod = []; // method => amount (urut sesuai kemunculan)
        $add = function (string $method, int $amount) use (&$byMethod) {
            $m = $this->normMethod($method);
            if (! array_key_exists($m, $byMethod)) { $byMethod[$m] = 0; }
            $byMethod[$m] += $amount;
        };

        // e-money + (kadang) tunai per metode dari home (login)
        if ($this->ensureLogin()) {
            $home = $this->httpGet($this->base . '/home', true);
            if ($home && preg_match_all(
                '/var xValues = \[([^\]]*)\];\s*var yValues = \[([^\]]*)\];.*?new Chart\("([^"]+)"/s',
                $home, $mm, PREG_SET_ORDER)) {
                foreach ($mm as $blk) {
                    if (($blk[3] ?? '') !== 'myChartTypeBar2') { continue; }
                    preg_match_all('/"([^"]*)"/', $blk[1], $xs);
                    // yValues bisa ber-leading-zero (mis. '0132000') → bersihkan lalu cast int
                    $ys = array_values(array_map(
                        fn($v) => (int) preg_replace('/^0+(?=\d)/', '', trim($v)),
                        array_filter(explode(',', $blk[2]), fn($v) => trim($v) !== '')
                    ));
                    foreach (($xs[1] ?? []) as $i => $label) {
                        $add($label, $ys[$i] ?? 0);
                    }
                    break;
                }
            }
        }
        // Tunai dari feed live HANYA jika home tidak menyertakannya
        $live = $this->fetchLive();
        if ($live['ok'] && ! array_key_exists('Tunai', $byMethod)) {
            $byMethod = ['Tunai' => $live['tunai']] + $byMethod;
        }

        $out = [];
        foreach ($byMethod as $method => $amount) { $out[] = ['method' => $method, 'amount' => $amount]; }
        if (count($out) > 1) { cache()->save($cacheKey, $out, 60); }
        return $out;
    }

    private function normMethod(string $m): string
    {
        $map = ['emoney' => 'e-Money', 'tapcash' => 'TapCash', 'doomo' => 'Doomo',
            'brizzi' => 'Brizzi', 'flazz' => 'Flazz', 'tunai' => 'Tunai'];
        return $map[strtolower(trim($m))] ?? trim($m);
    }

    /**
     * Parse statistik.php sekali → kembalikan distribusi durasi + jumlah kendaraan
     * dipisah BAYAR (Casual) vs LANGGANAN/free (Pass) per jenis. Cache 1 jam.
     * Catatan: kategori 'Other' di statistik.php diketahui bermasalah (duplikat Bus),
     * jadi diabaikan untuk paid/free; hanya 6 jenis utama dihitung.
     * @return array{duration:array<string,int>, paid:array<string,int>, free:array<string,int>}
     */
    public function fetchStatistik(string $startDate, string $endDate): array
    {
        $cacheKey = 'spi_stat_' . md5($this->site . $startDate . $endDate);
        if (($hit = cache($cacheKey)) !== null) { return $hit; }

        $durKeys = ['le1', 'h1_2', 'h2_3', 'h3_4', 'h4_5', 'h5_6', 'h6_7', 'gt7'];
        $veh     = ['mobil', 'motor', 'box', 'truck', 'taxi', 'bus'];
        $out = [
            'duration' => array_fill_keys($durKeys, 0),
            'paid'     => array_fill_keys($veh, 0),
            'free'     => array_fill_keys($veh, 0),
        ];

        $url  = $this->apiHost . '/reporting2_api/statistik.php?site=' . rawurlencode($this->site)
            . '&tgl1=' . rawurlencode($startDate) . '&tgl2=' . rawurlencode(date('Y-m-d', strtotime($endDate . ' +1 day'))); // end eksklusif → +1 hari
        $html = $this->httpGet($url, false);
        if ($html && preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $html, $rows)) {
            foreach ($rows[1] as $row) {
                preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/s', $row, $cells);
                $cellsTxt = array_map(fn($c) => trim(strip_tags($c)), $cells[1] ?? []);
                $cellsTxt = array_values(array_filter($cellsTxt, fn($c) => $c !== ''));
                if (! $cellsTxt) { continue; }

                // Label jenis ada di kolom pertama (kadang diawali tanggal "16-Jun-2026").
                $label = $cellsTxt[0];
                if (preg_match('/^\d{2}-[A-Za-z]{3}-\d{4}/', $label) && count($cellsTxt) > 1) {
                    $label = $cellsTxt[1];
                }
                if (! preg_match('/^(Mobil|Motor|Box|Truck|Taxi|Bus)\s+(Casual|Pass)/i', $label, $lm)) {
                    continue;
                }
                $v    = strtolower($lm[1]);
                $type = strtolower($lm[2]);
                $nums = array_map(fn($c) => (int) str_replace(',', '', $c),
                    array_filter($cellsTxt, fn($c) => preg_match('/^[\d,]+$/', $c)));
                $nums = array_values($nums);
                if (count($nums) < 9) { continue; }
                $total   = $nums[count($nums) - 1];
                $buckets = array_slice($nums, -9, 8);
                foreach ($durKeys as $i => $k) { $out['duration'][$k] += $buckets[$i] ?? 0; }
                if ($type === 'casual') { $out['paid'][$v] += $total; }
                else                    { $out['free'][$v] += $total; }
            }
        }
        if (array_sum($out['duration']) > 0 || array_sum($out['paid']) > 0) {
            cache()->save($cacheKey, $out, 3600);
        }
        return $out;
    }

    /**
     * Jumlah kendaraan LANGGANAN (Pass) per HARI per jenis, dari statistik.php.
     * Dipakai sync untuk mengisi kolom *_free di daily_vehicles. Cache 1 jam.
     * @return array<string,array<string,int>>  tanggal(Y-m-d) => [mobil=>,motor=>,...]
     */
    public function fetchDailyPass(string $startDate, string $endDate): array
    {
        $cacheKey = 'spi_dpass_' . md5($this->site . $startDate . $endDate);
        if (($hit = cache($cacheKey)) !== null) { return $hit; }

        $veh  = ['mobil', 'motor', 'box', 'truck', 'taxi', 'bus'];
        $out  = [];
        $url  = $this->apiHost . '/reporting2_api/statistik.php?site=' . rawurlencode($this->site)
            . '&tgl1=' . rawurlencode($startDate) . '&tgl2=' . rawurlencode(date('Y-m-d', strtotime($endDate . ' +1 day'))); // end eksklusif → +1 hari
        $html = $this->httpGet($url, false);
        $cur  = null;
        if ($html && preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $html, $rows)) {
            foreach ($rows[1] as $row) {
                preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/s', $row, $cells);
                $c = array_values(array_filter(array_map(fn($x) => trim(strip_tags($x)), $cells[1] ?? []), fn($x) => $x !== ''));
                if (! $c) { continue; }
                $label = $c[0];
                if (preg_match('/^(\d{2})-([A-Za-z]{3})-(\d{4})/', $label, $dm)) {
                    $cur   = $this->idnDate($dm[3], $dm[2], $dm[1]);
                    $label = $c[1] ?? '';
                }
                if (! $cur || ! preg_match('/^(Mobil|Motor|Box|Truck|Taxi|Bus)\s+Pass/i', $label, $lm)) { continue; }
                $v    = strtolower($lm[1]);
                $nums = array_values(array_filter($c, fn($x) => preg_match('/^[\d,]+$/', $x)));
                if (! $nums) { continue; }
                $total = (int) str_replace(',', '', $nums[count($nums) - 1]);
                $out[$cur] = $out[$cur] ?? array_fill_keys($veh, 0);
                $out[$cur][$v] = $total;
            }
        }
        if (! empty($out)) { cache()->save($cacheKey, $out, 3600); }
        return $out;
    }

    private function idnDate(string $y, string $mon, string $d): string
    {
        $m = ['Jan'=>'01','Feb'=>'02','Mar'=>'03','Apr'=>'04','May'=>'05','Jun'=>'06',
            'Jul'=>'07','Aug'=>'08','Sep'=>'09','Oct'=>'10','Nov'=>'11','Dec'=>'12'];
        return $y . '-' . ($m[$mon] ?? '01') . '-' . $d;
    }

    /**
     * Peta kode metode bayar SPI → nama tampil. Kunci = kode lama (field amount_* di
     * table-casual-income); nama tampil dipertahankan agar baris spi_payment_daily lama
     * dan baru tetap satu label. Header HTML casual-parking-data dicocokkan lewat
     * payAliases() (nama tampil maupun kode, dinormalisasi).
     */
    private const PAY_MAP = [
        'flazz' => 'Flazz', 'emoney' => 'e-Money', 'tapcash' => 'BNI TapCash', 'brizzi' => 'BRI Brizzi',
        'dana' => 'DANA', 'gopay' => 'GoPay', 'lt' => 'Lost Ticket', 'helm' => 'Helm', 'inap' => 'Inap',
        'mega' => 'Mega/Allo QR', 'vocher' => 'Voucher', 'valet1' => 'Valet 1', 'valet2' => 'Valet 2',
        'bnimobile' => 'BNI Mobile', 'vip' => 'VIP', 'ovo' => 'OVO', 'lnk' => 'LinkAja', 'domo' => 'Doomo',
        'sbt' => 'Sobatku', 'shp' => 'ShopeePay', 'valet3' => 'Valet 3', 'lbs' => 'Lebih Setor', 'on' => 'ON',
        'qrisnisp' => 'QRIS NISP', 'other' => 'Other', 'allo' => 'Allobank', 'brimo' => 'BRIMO',
        'mp' => 'QRIS Merah Putih', 'jd' => 'JakCard', 'vallet' => 'Vallet', 'vallet2' => 'Vallet 2',
        'voucher' => 'Voucher 2', 'penalty' => 'Penalty', 'others' => 'Others', 'others2' => 'Others 2',
    ];

    /** Alias header tambahan (ternormalisasi) → nama tampil. */
    private const PAY_EXTRA_ALIAS = [
        'tunai' => 'Tunai', 'cash' => 'Tunai', 'mandiriemoney' => 'e-Money', 'tapcash' => 'BNI TapCash',
        'brizzi' => 'BRI Brizzi', 'doomo' => 'Doomo', 'linkaja' => 'LinkAja', 'shopeepay' => 'ShopeePay',
        'sobatku' => 'Sobatku', 'jakcard' => 'JakCard', 'lostticket' => 'Lost Ticket', 'tikethilang' => 'Lost Ticket',
        // ejaan header casual-parking-data asli (Okt 2026) yang berbeda dari nama tampil lama
        'megaallobankqrstatis' => 'Mega/Allo QR', 'allobankintegrasi' => 'Allobank',
    ];

    /**
     * Rincian casual income per tanggal × metode bayar — HISTORIS.
     * Sumber: POST casual-parking-data (form dt1/dt2 'd M Y', dSite) → HTML tabel
     * berkolom per metode bayar. Pengganti table-casual-income (HTTP 500 sejak ±2 Okt 2026).
     * qty = jumlah kendaraan casual, paid = rupiah casual per jenis (≠ endpoint lama: hitungan),
     * free selalu 0 (langganan dari statistik.php). Lihat parseCasualHtml.
     * Struktur HTML tak dikenali → galat (mode ketat) / [] + log (mode longgar). Cache 1 jam.
     * @return array<int,array{tanggal:string, income:int, qty:array, paid:array, free:array, payments:array}>
     */
    public function fetchCasualTable(string $startDate, string $endDate): array
    {
        $cacheKey = 'spi_ctab2_' . md5($this->site . $startDate . $endDate);
        if (($hit = cache($cacheKey)) !== null) { return $hit; }

        $body = http_build_query([
            'dt1'   => self::fmtDMY($startDate),
            'dt2'   => self::fmtDMY($endDate),
            'dSite' => $this->site,
        ]);
        $raw = $this->postRaw('/casual-parking-data', $body, 'application/x-www-form-urlencoded',
            ['Accept: text/html, */*; q=0.01']);
        if ($raw === null) { return []; }
        try {
            $ignored = $baru = [];
            $out = self::parseCasualHtml($raw, $ignored, $baru);
        } catch (\RuntimeException $e) {
            $this->gagal("casual-parking-data {$startDate}..{$endDate}: " . $e->getMessage());
            return [];
        }
        if ($ignored) {
            log_message('warning', '[spi] casual-parking-data: kolom tak dikenal diabaikan: ' . implode(', ', $ignored));
        }
        if ($baru) {
            log_message('info', '[spi] casual-parking-data: metode bayar baru disimpan apa adanya: ' . implode(', ', $baru));
        }
        if (! empty($out)) { cache()->save($cacheKey, $out, 3600); }
        return $out;
    }

    /**
     * Parse HTML casual-parking-data → baris per tanggal.
     *
     * Bentuk asli SPI (Okt 2026): <thead> ber-<td>, 3 baris header —
     *   Tanggal | Total Income | Prepaid & Other | Selisih | Keterangan (rowspan 3),
     *   "Detail Casual Income" > {Mobil,Motor,Box,Truck,Taxi,Bus} > {Qty,Amount},
     *   "Detail Prepaid & Other" > {Flazz, Emoney, …, Flaplock} > {Qty,Amount}.
     * Label kolom = jalur header lengkap (grup > nama > ukuran) dengan rowspan/colspan
     * dibentangkan; nama = sel terbawah yang bukan Qty/Amount.
     *  - Kendaraan (Mobil..Bus): Qty → qty[jenis], Amount (rupiah) → paid[jenis]. free = 0
     *    (endpoint ini tak memuat langganan; free diambil dari statistik.php).
     *  - Metode bayar dikenal (payAliases) → payments[nama tampil] dari kolom Amount;
     *    Qty metode bayar tidak disimpan (spi_payment_daily hanya menyimpan rupiah).
     *  - Metode di bawah grup "Prepaid…" yang belum dikenal (mis. Flaplock) TETAP disimpan
     *    dengan nama header apa adanya dan dilaporkan via $baru.
     *  - Kolom lain yang tak dikenal diabaikan & dilaporkan via $ignored.
     *  - income = kolom Total Income; tanpa kolom itu → jumlah payments.
     *  - Baris non-tanggal (Total di tfoot, "No data") dilewati, beberapa baris per tanggal dijumlah.
     * Tabel bertajuk sederhana (header satu tingkat berisi nama metode) tetap didukung.
     * Tidak ada tabel yang cocok / sel angka bukan angka → \RuntimeException.
     * @param  array|null $ignored  diisi label header yang diabaikan
     * @param  array|null $baru     diisi nama metode bayar baru yang disimpan apa adanya
     * @return array<int,array{tanggal:string, income:int, qty:array, paid:array, free:array, payments:array}>
     */
    public static function parseCasualHtml(string $html, ?array &$ignored = null, ?array &$baru = null): array
    {
        $ignored = [];
        $baru    = [];
        if (trim($html) === '') {
            throw new \RuntimeException('balasan kosong');
        }
        if (stripos($html, '<table') === false) {
            throw new \RuntimeException('balasan tanpa <table> (' . self::cuplik($html) . ')');
        }

        $dom  = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $alias    = self::payAliases();
        $incomeKs = ['income', 'casualincome', 'totalincome', 'pendapatan', 'totalpendapatan', 'total', 'grandtotal'];
        $veh      = ['mobil', 'motor', 'box', 'truck', 'taxi', 'bus'];
        $seen     = [];

        foreach ($dom->getElementsByTagName('table') as $table) {
            [$headRows, $bodyRows] = self::splitTableRows($table);
            if (! $headRows) { continue; }
            $grid = self::tableGrid($headRows);
            $ncol = 0;
            foreach ($grid as $r) { $ncol = max($ncol, count($r) ? max(array_keys($r)) + 1 : 0); }

            // Jalur header per kolom (atas → bawah, sel rowspan yang sama tak diulang)
            $paths = [];
            for ($c = 0; $c < $ncol; $c++) {
                $path = [];
                foreach ($grid as $r) {
                    $t = $r[$c] ?? '';
                    if ($t !== '' && end($path) !== $t) { $path[] = $t; }
                }
                $paths[$c] = $path;
            }
            $seen[] = implode('|', array_filter(array_map(fn($p) => implode(' > ', $p), $paths)));

            $dateCol = null; $incomeCol = null;
            $payCols = []; // kolom => nama tampil metode (rupiah)
            $vehCols = []; // kolom => [jenis, 'qty'|'paid']
            $unknown = [];
            foreach ($paths as $c => $path) {
                if (! $path) { continue; }
                $measure = self::headerMeasure(end($path));
                $name    = $measure !== null ? (count($path) > 1 ? $path[count($path) - 2] : '') : end($path);
                $groups  = $measure !== null ? array_slice($path, 0, -2) : array_slice($path, 0, -1);
                $label   = implode(' > ', $path);
                $k       = self::normHeader($name);
                if ($k === '') { continue; }

                if ($dateCol === null && self::isDateHeader($k))                    { $dateCol = $c; continue; }
                if ($measure !== null && in_array($k, $veh, true)) {
                    $vehCols[$c] = [$k, $measure === 'qty' ? 'qty' : 'paid'];
                    continue;
                }
                if (isset($alias[$k])) {
                    if ($measure !== 'qty') { $payCols[$c] = $alias[$k]; }
                    continue;
                }
                if ($incomeCol === null && $measure === null && in_array($k, $incomeKs, true)) { $incomeCol = $c; continue; }
                if (self::isNonPaymentHeader($k))                                     { continue; }
                $inPrepaid = (bool) array_filter($groups, fn($g) => str_contains(self::normHeader($g), 'prepaid'));
                if ($inPrepaid) {
                    if ($measure !== 'qty') {
                        $nama = mb_substr(trim(preg_replace('/\s+/u', ' ', $name)), 0, 40);
                        $payCols[$c] = $nama;
                        $baru[] = $nama;
                    }
                    continue;
                }
                $unknown[] = $label;
            }
            if ($dateCol === null || ! $payCols) { continue; } // bukan tabel yang dicari

            $labelOf = fn(int $c) => implode(' > ', $paths[$c]);
            $numCols = $payCols + array_fill_keys(array_keys($vehCols), true);
            if ($incomeCol !== null) { $numCols[$incomeCol] = true; }
            $maxCol = max(array_keys($numCols));
            $byDate = [];
            $noDate = 0; // baris berangka tapi tanggalnya tak terbaca
            foreach (self::tableGrid($bodyRows) as $cells) {
                $tgl = self::normalizeDate($cells[$dateCol] ?? '');
                if ($tgl === null) { // baris total / "tidak ada data"
                    $isTotal = preg_match('/total|jumlah/i', implode(' ', $cells));
                    foreach ($payCols as $c => $_) {
                        if (! $isTotal && ($n = self::parseAmount($cells[$c] ?? '')) !== null && $n !== 0) { $noDate++; break; }
                    }
                    continue;
                }
                if (count($cells) <= $maxCol) {
                    throw new \RuntimeException("baris {$tgl} hanya " . count($cells) . " kolom, header {$ncol} kolom");
                }
                $byDate[$tgl] ??= ['payments' => [], 'income' => 0, 'hasIncome' => false,
                    'qty' => array_fill_keys($veh, 0), 'paid' => array_fill_keys($veh, 0)];
                $num = function (int $c) use ($cells, $tgl, $labelOf): int {
                    $n = self::parseAmount($cells[$c] ?? '');
                    if ($n === null) {
                        throw new \RuntimeException("kolom '" . $labelOf($c) . "' tanggal {$tgl} bukan angka: '"
                            . self::cuplik($cells[$c] ?? '') . "'");
                    }
                    return $n;
                };
                foreach ($payCols as $c => $label) {
                    $amt = $num($c);
                    if ($amt !== 0) {
                        $byDate[$tgl]['payments'][$label] = ($byDate[$tgl]['payments'][$label] ?? 0) + $amt;
                    }
                }
                foreach ($vehCols as $c => [$v, $slot]) {
                    $byDate[$tgl][$slot][$v] += $num($c);
                }
                if ($incomeCol !== null && ($n = self::parseAmount($cells[$incomeCol] ?? '')) !== null) {
                    $byDate[$tgl]['income'] += $n;
                    $byDate[$tgl]['hasIncome'] = true;
                }
            }
            if ($noDate > 0) {
                throw new \RuntimeException("{$noDate} baris berangka dengan tanggal tak terbaca di kolom '" . $labelOf($dateCol) . "'");
            }
            ksort($byDate);

            $out = [];
            foreach ($byDate as $tgl => $d) {
                $out[] = [
                    'tanggal'  => $tgl,
                    'income'   => $d['hasIncome'] ? $d['income'] : array_sum($d['payments']),
                    'qty'      => $d['qty'],
                    'paid'     => $d['paid'],
                    'free'     => array_fill_keys($veh, 0),
                    'payments' => $d['payments'],
                ];
            }
            $ignored = $unknown;
            $baru    = array_values(array_unique($baru));
            return $out;
        }

        throw new \RuntimeException('struktur tabel tak dikenali — tak ada tabel berkolom tanggal + metode bayar'
            . ($seen ? ' (header: ' . self::cuplik(implode(' ; ', $seen), 200) . ')' : ''));
    }

    /** Sel header terbawah "Qty"/"Amount" → 'qty'|'amount'; selain itu null (bukan ukuran). */
    private static function headerMeasure(string $h): ?string
    {
        $h = strtolower(trim(preg_replace('/\(.*?\)/', '', $h)));
        if (preg_match('/^(qty|quantity|jml|jml\.?\s*trx|jumlah\s+transaksi)$/', $h)) { return 'qty'; }
        if (preg_match('/^(amount|amt|nominal|rp|rupiah|amount\s+rp)$/', $h))         { return 'amount'; }
        return null;
    }

    /** Header ternormalisasi → nama tampil metode bayar (nama tampil diutamakan atas kode). */
    private static function payAliases(): array
    {
        $a = [];
        foreach (self::PAY_MAP as $label) { $a[self::normHeader($label)] ??= $label; }
        foreach (self::PAY_MAP as $key => $label) { $a[self::normHeader($key)] ??= $label; }
        foreach (self::PAY_EXTRA_ALIAS as $k => $label) { $a[self::normHeader($k)] ??= $label; }
        return $a;
    }

    /** 'Amount e-Money (Rp)' → 'emoney'. */
    private static function normHeader(string $h): string
    {
        $h = strtolower(trim($h));
        $h = preg_replace('/\(.*?\)/', '', $h);
        $h = preg_replace('/\b(rp|idr|amount|amt|nominal)\b/', '', $h);
        return preg_replace('/[^a-z0-9]/', '', $h);
    }

    private static function isDateHeader(string $k): bool
    {
        return in_array($k, ['date', 'periode', 'tglticket'], true)
            || str_starts_with($k, 'tanggal') || str_starts_with($k, 'tgl');
    }

    /** Kolom yang jelas bukan metode bayar (diabaikan tanpa peringatan). */
    private static function isNonPaymentHeader(string $k): bool
    {
        if (in_array($k, ['no', 'nomor', 'site', 'kdsite', 'siteid', 'dsite', 'kendaraan', 'jeniskendaraan',
            'transaksi', 'keterangan', 'hari', 'ket', 'shift', 'gate', 'pos', 'lokasi', 'selisih', 'prepaidother',
            'mobil', 'motor', 'box', 'truck', 'truk', 'taxi', 'bus'], true)) {
            return true;
        }
        foreach (['total', 'jumlah', 'qty', 'income', 'casual', 'pass', 'member', 'subtotal', 'grandtotal', 'pendapatan'] as $p) {
            if (str_starts_with($k, $p)) { return true; }
        }
        return false;
    }

    /**
     * Pisahkan baris header & isi milik $table (abaikan tabel bersarang).
     * Header = baris <thead>; tanpa <thead> → baris awal yang seluruh selnya <th>,
     * atau baris pertama bila tak ada <th> sama sekali.
     * @return array{0:\DOMElement[],1:\DOMElement[]}
     */
    private static function splitTableRows(\DOMElement $table): array
    {
        $rows = [];
        foreach ($table->getElementsByTagName('tr') as $tr) {
            $p = $tr->parentNode;
            while ($p && ! ($p instanceof \DOMElement && strtolower($p->nodeName) === 'table')) { $p = $p->parentNode; }
            if ($p === $table) { $rows[] = $tr; }
        }
        if (! $rows) { return [[], []]; }

        $head = []; $body = [];
        $hasThead = false;
        foreach ($rows as $tr) {
            if (strtolower($tr->parentNode->nodeName) === 'thead') { $hasThead = true; break; }
        }
        if ($hasThead) {
            foreach ($rows as $tr) {
                if (strtolower($tr->parentNode->nodeName) === 'thead') { $head[] = $tr; } else { $body[] = $tr; }
            }
            return [$head, $body];
        }
        $i = 0;
        for (; $i < count($rows); $i++) {
            $cells = self::rowCellElements($rows[$i]);
            $allTh = $cells && ! array_filter($cells, fn($c) => strtolower($c->nodeName) !== 'th');
            if (! $allTh) { break; }
            $head[] = $rows[$i];
        }
        if (! $head) { $head[] = $rows[0]; $i = 1; }
        return [$head, array_slice($rows, $i)];
    }

    /** @return \DOMElement[] sel td/th langsung milik baris */
    private static function rowCellElements(\DOMElement $tr): array
    {
        $out = [];
        foreach ($tr->childNodes as $n) {
            if ($n instanceof \DOMElement && in_array(strtolower($n->nodeName), ['td', 'th'], true)) { $out[] = $n; }
        }
        return $out;
    }

    /**
     * Ubah baris <tr> menjadi grid teks dengan colspan/rowspan dibentangkan.
     * @param  \DOMElement[] $rows
     * @return array<int,array<int,string>>
     */
    private static function tableGrid(array $rows): array
    {
        $grid  = [];
        $carry = []; // kolom => ['t'=>teks, 'n'=>sisa baris] dari rowspan
        foreach ($rows as $r => $tr) {
            $line = [];
            $c    = 0;
            $fill = function () use (&$line, &$c, &$carry) {
                while (isset($carry[$c]) && $carry[$c]['n'] > 0) {
                    $line[$c] = $carry[$c]['t'];
                    if (--$carry[$c]['n'] === 0) { unset($carry[$c]); }
                    $c++;
                }
            };
            $new = [];
            foreach (self::rowCellElements($tr) as $cell) {
                $fill();
                $txt = trim(preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', $cell->textContent)));
                $cs  = max(1, min(100, (int) $cell->getAttribute('colspan')));
                $rs  = max(1, min(400, (int) $cell->getAttribute('rowspan')));
                for ($k = 0; $k < $cs; $k++) {
                    $line[$c + $k] = $txt;
                    if ($rs > 1) { $new[$c + $k] = ['t' => $txt, 'n' => $rs - 1]; }
                }
                $c += $cs;
            }
            // rowspan dari baris atas di kolom-kolom paling kanan
            foreach (array_keys($carry) as $col) {
                if ($col >= $c && $carry[$col]['n'] > 0) {
                    $line[$col] = $carry[$col]['t'];
                    if (--$carry[$col]['n'] === 0) { unset($carry[$col]); }
                }
            }
            $carry = $new + $carry;
            ksort($line);
            $grid[$r] = $line;
        }
        return array_values($grid);
    }

    /** Agregat metode pembayaran (rupiah) untuk rentang — HISTORIS. method=>amount, urut desc. */
    public function fetchPaymentHistory(string $startDate, string $endDate): array
    {
        $agg = [];
        foreach ($this->fetchCasualTable($startDate, $endDate) as $row) {
            foreach ($row['payments'] as $m => $amt) { $agg[$m] = ($agg[$m] ?? 0) + $amt; }
        }
        arsort($agg);
        return $agg;
    }

    /**
     * casual-parking-data per potongan ≤7 hari lalu gabung.
     * Dipakai SYNC (lambat) — JANGAN dipakai di page-load.
     * @return array<int,array> sama bentuk dgn fetchCasualTable
     */
    public function fetchCasualTableChunked(string $startDate, string $endDate, int $chunkDays = 7): array
    {
        $out = [];
        foreach (self::splitRange($startDate, $endDate, $chunkDays) as [$cs, $ce]) {
            foreach ($this->fetchCasualTable($cs, $ce) as $r) { $out[] = $r; }
        }
        return $out;
    }

    /**
     * Potong rentang [start..end] menjadi potongan ≤ $days hari (inklusif).
     * Tanggal tak valid → satu potongan apa adanya.
     * @return array<int,array{0:string,1:string}>
     */
    public static function splitRange(string $startDate, string $endDate, int $days): array
    {
        $days = max(1, $days);
        try { $cur = new \DateTime($startDate); $end = new \DateTime($endDate); }
        catch (\Throwable $t) { return [[$startDate, $endDate]]; }
        $out = [];
        $guard = 0;
        while ($cur <= $end && $guard < 1000) {
            $ce = clone $cur; $ce->modify('+' . ($days - 1) . ' days');
            if ($ce > $end) { $ce = clone $end; }
            $out[] = [$cur->format('Y-m-d'), $ce->format('Y-m-d')];
            $cur->modify('+' . $days . ' days');
            $guard++;
        }
        return $out;
    }

    /**
     * Tanggal terakhir yang SUDAH ada datanya (qty>0). Untuk banner "data masuk s/d ...".
     * Diambil dari salinan lokal (spi_vehicle_daily, MAX tanggal) — TIDAK menyentuh SPI live.
     * Fallback LIVE 14 hari hanya bila tabel lokal belum ada/masih kosong. Cache 1 jam.
     */
    public function latestDataDate(): ?string
    {
        $cacheKey = 'spi_latest_' . $this->site;
        if (($hit = cache($cacheKey)) !== null) { return $hit ?: null; }

        $latest = '';
        $db = \Config\Database::connect();
        if ($db->tableExists('spi_vehicle_daily')) {
            $row = $db->table('spi_vehicle_daily')->selectMax('tanggal', 'mx')
                ->where('total >', 0)->get()->getRowArray();
            $latest = (string) ($row['mx'] ?? '');
        }
        if ($latest === '') { // fallback LIVE (DB belum terisi)
            $start = date('Y-m-d', strtotime('-14 days'));
            foreach ($this->fetchDailyQty($start, date('Y-m-d')) as $r) {
                if (($r['total'] ?? 0) > 0 && $r['tanggal'] > $latest) { $latest = $r['tanggal']; }
            }
        }
        if ($latest !== '') { cache()->save($cacheKey, $latest, 3600); }
        return $latest ?: null;
    }

    /** Bucket durasi (urut) — dipakai parser & penyimpanan. */
    private const DUR_KEYS = ['le1', 'h1_2', 'h2_3', 'h3_4', 'h4_5', 'h5_6', 'h6_7', 'gt7'];

    /**
     * Statistik PER HARI dari statistik.php: distribusi durasi (8 bucket) + jumlah Casual (paid)
     * & Pass (free) per jenis. Endpoint balik kosong utk rentang besar → di-chunk ≤ $chunkDays.
     * Sumber LENGKAP (≠ table-casual-income yg patchy). Dipakai SYNC (lambat, JANGAN di page-load).
     * @return array<string,array{dur:array<string,int>, paid:array<string,int>, free:array<string,int>}>
     */
    public function fetchStatistikDaily(string $startDate, string $endDate, int $chunkDays = 45): array
    {
        $out = [];
        try { $cur = new \DateTime($startDate); $end = new \DateTime($endDate); }
        catch (\Throwable $t) { return $out; }
        $guard = 0;
        while ($cur <= $end && $guard < 200) {
            $cs = clone $cur;
            $ce = clone $cur; $ce->modify('+' . ($chunkDays - 1) . ' days');
            if ($ce > $end) { $ce = clone $end; }
            $this->parseStatistikChunk($cs->format('Y-m-d'), $ce->format('Y-m-d'), $out);
            $cur->modify('+' . $chunkDays . ' days');
            $guard++;
        }
        return $out;
    }

    /** Parse satu potongan statistik.php → akumulasi durasi + paid/free per jenis per tanggal. */
    private function parseStatistikChunk(string $start, string $end, array &$out): void
    {
        $veh = ['mobil', 'motor', 'box', 'truck', 'taxi', 'bus'];
        $url = $this->apiHost . '/reporting2_api/statistik.php?site=' . rawurlencode($this->site)
            . '&tgl1=' . rawurlencode($start)
            . '&tgl2=' . rawurlencode(date('Y-m-d', strtotime($end . ' +1 day'))); // end eksklusif
        $html = $this->httpGet($url, false);
        if ($html === null) { // galat transport/server — kosong ('') = memang tanpa data
            $this->gagal("statistik.php {$start}..{$end}: " . $this->httpInfo());
            return;
        }
        if (! preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $html, $rows)) { return; }
        $curDate = null;
        foreach ($rows[1] as $row) {
            preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/s', $row, $cells);
            $txt = array_values(array_filter(
                array_map(fn($c) => trim(strip_tags($c)), $cells[1] ?? []),
                fn($c) => $c !== ''
            ));
            if (! $txt) { continue; }
            $idx = 0;
            if (preg_match('/^(\d{2}-[A-Za-z]{3}-\d{4})/', $txt[0], $dm)) {
                $ts = strtotime($dm[1]);
                if ($ts) { $curDate = date('Y-m-d', $ts); }
                $idx = 1; // label kendaraan di kolom berikutnya
            }
            $label = $txt[$idx] ?? '';
            if (! $curDate || ! preg_match('/^(Mobil|Motor|Box|Truck|Taxi|Bus)\s+(Casual|Pass)/i', $label, $lm)) { continue; }
            $v    = strtolower($lm[1]);
            $type = strtolower($lm[2]);
            $nums = array_values(array_map(
                fn($c) => (int) str_replace(',', '', $c),
                array_filter($txt, fn($c) => preg_match('/^[\d,]+$/', $c))
            ));
            if (count($nums) < 9) { continue; }
            $buckets = array_slice($nums, -9, 8);   // 8 bucket sebelum TOTAL
            $total   = $nums[count($nums) - 1];      // TOTAL baris (= jumlah kendaraan jenis×tipe hari itu)
            if (! isset($out[$curDate])) {
                $out[$curDate] = ['dur' => array_fill_keys(self::DUR_KEYS, 0),
                    'paid' => array_fill_keys($veh, 0), 'free' => array_fill_keys($veh, 0)];
            }
            foreach (self::DUR_KEYS as $i => $k) { $out[$curDate]['dur'][$k] += $buckets[$i] ?? 0; }
            if ($type === 'pass') { $out[$curDate]['free'][$v] += $total; }
            else                  { $out[$curDate]['paid'][$v] += $total; }
        }
    }

    /**
     * Arus masuk/keluar HARI INI dari dashboard SPI /home (server-rendered, kumulatif berjalan):
     *  - hourly: per jam, jumlah SEMUA jenis kendaraan (sum datasets).
     *            PERHATIAN: 'masuk' (chart "Statistik Jam Masuk") hanya kendaraan masuk hari ini yang
     *            MASIH parkir, per jam masuk (jumlahnya = okupansi live), BUKAN seluruh transaksi masuk.
     *            'keluar' lengkap (= total pintu keluar). Masuk per jam: ParkingOccupancy::turunkanMasukPerJam().
     *  - gates:  per pintu (gate), masuk & keluar.
     * @return array{hourly:array<int,array{masuk:int,keluar:int}>, gates:array{masuk:array<string,int>,keluar:array<string,int>}}
     */
    public function fetchDashboardFlows(): array
    {
        $out = ['hourly' => [], 'gates' => ['masuk' => [], 'keluar' => []], 'types' => [], 'payments' => []];
        if (! $this->ensureLogin()) { return $out; }
        $html = $this->httpGet($this->base . '/home', true);
        if (! $html) { return $out; }

        $out['gates']['masuk']  = $this->parseGateChart($html, 'myChartAksesMasuk');
        $out['gates']['keluar'] = $this->parseGateChart($html, 'myChartAksesKeluar');

        // Per jenis kendaraan (dikelompokkan ke jenis dasar mobil/motor/box/truck/taxi/bus):
        //  - masuk dari "Jenis Kendaraan" (myChartJenisKendaraan)
        //  - income dari "Income per Jenis" (myChartTypeBar) — label ber-prefix operator
        $types = [];
        foreach ($this->parseGateChart($html, 'myChartJenisKendaraan') as $lab => $v) {
            $bt = $this->baseType($lab); $types[$bt]['masuk'] = ($types[$bt]['masuk'] ?? 0) + (int) $v;
        }
        foreach ($this->parseGateChart($html, 'myChartTypeBar') as $lab => $v) {
            $bt = $this->baseType($lab); $types[$bt]['income'] = ($types[$bt]['income'] ?? 0) + (int) $v;
        }
        $out['types'] = $types;

        // Income per metode pembayaran (myChartTypeBar2 "Jenis Pembayaran")
        foreach ($this->parseGateChart($html, 'myChartTypeBar2') as $lab => $v) {
            $out['payments'][$lab] = (int) $v;
        }

        $masuk  = $this->parseHourChart($html, 'myChartMasukStatistik');
        $keluar = $this->parseHourChart($html, 'statistics');
        foreach ($masuk as $h => $v)  { $out['hourly'][$h]['masuk']  = $v; $out['hourly'][$h]['keluar'] ??= 0; }
        foreach ($keluar as $h => $v) { $out['hourly'][$h]['keluar'] = $v; $out['hourly'][$h]['masuk']  ??= 0; }
        ksort($out['hourly']);
        return $out;
    }

    /** Chart per-pintu: ambil var xValues/yValues terakhir sebelum new Chart("$canvas"). */
    private function parseGateChart(string $html, string $canvas): array
    {
        $p = strpos($html, 'new Chart("' . $canvas . '"');
        if ($p === false) { $p = strpos($html, "new Chart('" . $canvas . "'"); }
        if ($p === false) { return []; }
        $pre = substr($html, 0, $p);
        if (! preg_match_all('/var\s+xValues\s*=\s*\[([^\]]*)\]/s', $pre, $xm)
            || ! preg_match_all('/var\s+yValues\s*=\s*\[([^\]]*)\]/s', $pre, $ym)) { return []; }
        $gates = array_map(fn($s) => trim($s, " \t\n\r\"'"), array_filter(explode(',', end($xm[1])), fn($s) => trim($s) !== ''));
        $vals  = array_map(fn($s) => (int) trim($s), array_filter(explode(',', end($ym[1])), fn($s) => trim($s) !== ''));
        $res = [];
        foreach ($gates as $i => $g) { if ($g !== '') { $res[$g] = (int) ($vals[$i] ?? 0); } }
        return $res;
    }

    /** Chart jam: jumlahkan semua dataset data:[...] per bucket, map label "H - H+1" → jam. */
    private function parseHourChart(string $html, string $canvas): array
    {
        $p = strpos($html, 'new Chart("' . $canvas . '"');
        if ($p === false) { $p = strpos($html, "new Chart('" . $canvas . "'"); }
        if ($p === false) { return []; }
        $pre = substr($html, 0, $p);
        if (! preg_match_all('/var\s+xValues\s*=\s*\[([^\]]*)\]/s', $pre, $xm)) { return []; }
        $labels = array_values(array_filter(array_map('trim', explode(',', end($xm[1])))));
        $labels = array_map(fn($s) => trim($s, " \t\n\r\"'"), $labels);

        $nextP = strpos($html, 'new Chart(', $p + 10);
        $block = substr($html, $p, $nextP !== false ? $nextP - $p : 5000);
        preg_match_all('/data:\s*\[([^\]]*)\]/s', $block, $dm);
        $sum = array_fill(0, count($labels), 0);
        foreach ($dm[1] as $arr) {
            $i = 0;
            foreach (explode(',', $arr) as $tok) {
                $tok = trim($tok);
                if ($tok === '') { continue; }
                if (isset($sum[$i])) { $sum[$i] += (int) $tok; }
                $i++;
            }
        }
        $res = [];
        foreach ($labels as $i => $lab) {
            if (preg_match('/^(\d+)\s*-\s*(\d+)/', $lab, $lm)) { $res[(int) $lm[1]] = $sum[$i] ?? 0; }
        }
        return $res;
    }

    /** Kelompokkan label kendaraan (kadang ber-prefix operator: MOBILJATRA) ke jenis dasar. */
    private function baseType(string $label): string
    {
        $l = strtolower(preg_replace('/[^a-z]/i', '', $label));
        foreach (['mobil', 'motor', 'box', 'taxi', 'bus'] as $t) {
            if (str_starts_with($l, $t)) { return $t; }
        }
        if (str_starts_with($l, 'truk') || str_starts_with($l, 'truck')) { return 'truck'; }
        return 'lain';
    }

    private const MSG_NOT_CONFIGURED = 'SPI belum dikonfigurasi: isi SPI_USER dan SPI_PASS di .env.';

    /**
     * Cek kredensial & konektivitas (untuk diagnostik / awal sync).
     * Kredensial kosong → \RuntimeException "SPI belum dikonfigurasi" (selalu dilempar).
     */
    public function ping(): bool
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException(self::MSG_NOT_CONFIGURED);
        }
        return $this->ensureLogin();
    }

    // ── INTERNAL: auth ───────────────────────────────────────────

    private string $csrf = '';

    private function ensureLogin(): bool
    {
        if ($this->csrf !== '') { return true; }
        if (! $this->isConfigured()) {
            $this->gagal(self::MSG_NOT_CONFIGURED);
            return false;
        }

        // 0) REUSE sesi dari cookie bila masih valid — hindari login berulang yang
        //    saling mematikan sesi (SPI hanya izinkan 1 sesi aktif per user).
        if (is_file($this->cookieFile)) {
            $home = $this->httpGet($this->base . '/home', true);
            if ($home && preg_match('/<meta name="csrf-token" content="([^"]+)"/', $home, $mr)
                && ! self::isLoginPage($home)) {
                $this->csrf = $mr[1];
                return true;
            }
            // Server galat (5xx/koneksi putus) ≠ sesi basi → JANGAN login ulang: login baru
            // memutus sesi yang sedang dipakai proses lain (spi-snapshot). Coba lagi run berikutnya.
            if ($home === null && ! $this->sessionRejected()) {
                $this->gagal('halaman /home tak bisa dibuka (' . $this->httpInfo() . ') — login ulang ditunda');
                return false;
            }
        }

        // 1) ambil halaman login utk _token + cookie awal
        $loginHtml = $this->httpGet($this->base . '/login', true);
        if (! $loginHtml) {
            $this->gagal('halaman login tak bisa dibuka (' . $this->httpInfo() . ')');
            return false;
        }
        if (! preg_match('/name="_token"[^>]*value="([^"]+)"/', $loginHtml, $m)) {
            $this->gagal('token _token tak ditemukan di halaman login');
            return false;
        }
        $token = $m[1];

        // 2) POST login
        $body = http_build_query([
            '_token'   => $token,
            'kduser'   => $this->user,
            'password' => $this->pass,
            'remember' => 'on',
        ]);
        $this->httpPost($this->base . '/login', $body, 'application/x-www-form-urlencoded', []);

        // 3) ambil csrf-token dari halaman home (dipakai sebagai X-CSRF-TOKEN untuk endpoint ajax)
        $home = $this->httpGet($this->base . '/home', true);
        if ($home && preg_match('/<meta name="csrf-token" content="([^"]+)"/', $home, $mm)
            && ! self::isLoginPage($home)) {
            $this->csrf = $mm[1];
            return true;
        }
        $this->gagal('login ditolak / home tak terbuka setelah login (' . $this->httpInfo()
            . ') — periksa SPI_USER/SPI_PASS');
        return false;
    }

    /** True bila balasan HTML adalah halaman login SPI (sesi basi/ditolak). */
    public static function isLoginPage(string $raw): bool
    {
        return stripos($raw, 'name="kduser"') !== false
            || preg_match('/<form[^>]+action="[^"]*\/login"/i', $raw) === 1;
    }

    /** Respons HTTP terakhir menandakan sesi ditolak: 401/419 atau redirect ke halaman login. */
    private function sessionRejected(): bool
    {
        return self::isSessionRejectedCode($this->lastCode, $this->lastRedirect);
    }

    /** Kode yang memicu login ulang. 5xx/0 (koneksi) TIDAK termasuk. */
    public static function isSessionRejectedCode(int $code, string $redirect = ''): bool
    {
        if ($code === 401 || $code === 419) { return true; }
        return $code >= 300 && $code < 400 && stripos($redirect, 'login') !== false;
    }

    /** Perlu login ulang? Hanya bila sesi ditolak — bukan pada galat server. */
    private function needsRelogin(?string $raw): bool
    {
        return $this->sessionRejected() || ($raw !== null && self::isLoginPage($raw));
    }

    /** POST JSON ke endpoint ajax (login+CSRF). Return array hasil decode atau []. */
    private function postJson(string $path, array $payload, int $ttl = 0)
    {
        $cacheKey = 'spi_pj_' . md5($path . json_encode($payload));
        if ($ttl > 0 && ($hit = cache($cacheKey)) !== null) { return $hit; }

        $raw = $this->postRaw($path, json_encode($payload), 'application/json', ['Accept: application/json']);
        if ($raw === null) { return []; }
        $j = json_decode($raw, true);
        if (! is_array($j)) {
            $this->gagal("{$path}: balasan bukan JSON (" . self::cuplik($raw) . ')');
            return [];
        }
        if ($ttl > 0 && ! empty($j)) { cache()->save($cacheKey, $j, $ttl); } // jangan cache kosong
        return $j;
    }

    /**
     * POST ber-CSRF (form/JSON). Return raw string, atau null bila gagal
     * (mode ketat: dilempar). Login ulang SEKALI hanya bila sesi ditolak
     * (401/419/redirect ke login/halaman login); 5xx & koneksi putus → galat,
     * tanpa login ulang (biarkan run berikutnya mencoba lagi).
     */
    private function postRaw(string $path, string $body, string $ctype, array $headers = []): ?string
    {
        if (! $this->ensureLogin()) { return null; }
        $send = fn() => $this->httpPost($this->base . $path, $body, $ctype, array_merge([
            'X-CSRF-TOKEN: ' . $this->csrf,
            'X-Requested-With: XMLHttpRequest',
        ], $headers));

        $raw = $send();
        if ($this->needsRelogin($raw)) {
            $this->csrf = '';
            @unlink($this->cookieFile);
            if (! $this->ensureLogin()) { return null; }
            $raw = $send();
            if ($this->needsRelogin($raw)) {
                $this->gagal("{$path}: sesi masih ditolak setelah login ulang ({$this->httpInfo()})");
                return null;
            }
        }
        if ($raw === null) {
            $this->gagal("{$path}: " . $this->httpInfo());
            return null;
        }
        return $raw;
    }

    /** Kegagalan: mode ketat → lempar \RuntimeException; mode longgar → catat log saja. */
    private function gagal(string $msg): void
    {
        if ($this->strict) { throw new \RuntimeException('SPI ' . $msg); }
        log_message('error', '[spi] ' . $msg);
    }

    /** Ringkasan respons HTTP terakhir untuk pesan galat (tanpa URL/kredensial). */
    private function httpInfo(): string
    {
        if ($this->lastCode > 0) { return 'HTTP ' . $this->lastCode; }
        return 'koneksi gagal' . ($this->lastCurlError !== '' ? ': ' . $this->lastCurlError : '');
    }

    // ── INTERNAL: low-level HTTP ────────────────────────────────

    /**
     * Bila SPI_PROXY diset (mis. hosting tak bisa outbound ke port SPI), bungkus URL target
     * ke proxy sebagai base64url di path (hindari ".php" di path — diblok sebagian proxy).
     * Transparan: tanpa SPI_PROXY → URL apa adanya (dev lokal tak terpengaruh).
     */
    private function viaProxy(string $url): string
    {
        $proxy = env('SPI_PROXY', '');
        if ($proxy === '' || ! str_starts_with($url, 'http://103.119.142.252')) { return $url; }
        return rtrim($proxy, '/') . '/' . rtrim(strtr(base64_encode($url), '+/', '-_'), '=');
    }

    /** Jumlah percobaan untuk kegagalan transien (koneksi/timeout/502-504). */
    private const HTTP_TRIES = 3;

    /**
     * Ulang hanya untuk galat transien: koneksi/timeout (kode 0) & gateway 502/503/504.
     * 500 = galat aplikasi SPI (mis. endpoint mati) → tak diulang, agar tak membuang waktu.
     */
    public static function isTransient(int $code): bool
    {
        return $code === 0 || in_array($code, [502, 503, 504], true);
    }

    private function httpGet(string $url, bool $withCookies): ?string
    {
        $opt = [CURLOPT_TIMEOUT => 30];
        if ($withCookies) {
            $opt[CURLOPT_COOKIEJAR]  = $this->cookieFile;
            $opt[CURLOPT_COOKIEFILE] = $this->cookieFile;
        }
        return $this->curlWithRetry($url, $opt);
    }

    private function httpPost(string $url, string $body, string $ctype, array $headers): ?string
    {
        return $this->curlWithRetry($url, [
            CURLOPT_TIMEOUT    => 35,
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_COOKIEJAR  => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: ' . $ctype], $headers),
        ]);
    }

    /** Eksekusi cURL + retry transien. Mencatat kode/redirect/galat terakhir. 2xx/3xx → body. */
    private function curlWithRetry(string $url, array $opt): ?string
    {
        $target = $this->viaProxy($url);
        for ($try = 1; $try <= self::HTTP_TRIES; $try++) {
            $ch = curl_init($target);
            curl_setopt_array($ch, $opt + [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_USERAGENT      => 'MallIC/1.0 (+parking-sync)',
            ]);
            $raw = curl_exec($ch);
            $this->lastCode      = $raw === false ? 0 : (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $this->lastRedirect  = (string) (curl_getinfo($ch, CURLINFO_REDIRECT_URL) ?: '');
            $this->lastCurlError = $raw === false ? curl_error($ch) : '';
            unset($ch); // PHP ≥ 8: handle dibebaskan otomatis (curl_close no-op)
            if ($raw !== false && $this->lastCode >= 200 && $this->lastCode < 400) { return $raw; }
            if (! self::isTransient($this->lastCode)) { return null; } // 4xx/500 → jangan ulang
            if ($try < self::HTTP_TRIES) { usleep(1500000); }           // transien → jeda 1.5s, ulang
        }
        return null;
    }

    // ── INTERNAL: util tanggal ──────────────────────────────────

    /** ['Y-m-d', ...] inklusif dari start..end (maks 370 hari sebagai pengaman). */
    private function dateRange(string $start, string $end): array
    {
        $out = [];
        try {
            $d = new \DateTime($start);
            $e = new \DateTime($end);
        } catch (\Throwable $t) {
            return [$start];
        }
        $i = 0;
        while ($d <= $e && $i < 370) {
            $out[] = $d->format('Y-m-d');
            $d->modify('+1 day');
            $i++;
        }
        return $out ?: [$start];
    }

    /** 'Y-m-d' → 'j M Y' (format datepicker income-summary, mis. "1 Jan 2026"). */
    private function fmtDM(string $ymd): string
    {
        try {
            return (new \DateTime($ymd))->format('j M Y');
        } catch (\Throwable $t) {
            return $ymd;
        }
    }

    /** 'Y-m-d' → 'd M Y' (format form casual-parking-data, mis. "01 Sep 2026"). */
    public static function fmtDMY(string $ymd): string
    {
        try {
            return (new \DateTime($ymd))->format('d M Y');
        } catch (\Throwable $t) {
            return $ymd;
        }
    }

    /** Nama bulan Indonesia (yang beda dari Inggris) → Inggris, untuk parsing tanggal. */
    private const ID_MONTHS = [
        'januari' => 'January', 'februari' => 'February', 'maret' => 'March', 'mei' => 'May',
        'juni' => 'June', 'juli' => 'July', 'agustus' => 'August', 'agu' => 'Aug', 'agt' => 'Aug',
        'ags' => 'Aug', 'oktober' => 'October', 'okt' => 'Oct', 'desember' => 'December', 'des' => 'Dec',
    ];

    /**
     * Teks tanggal SPI → 'Y-m-d', atau null bila bukan tanggal (mis. "TOTAL").
     * Menerima: 2026-09-01, 2026-09-01 00:00:00, 01 Sep 2026, 1 Sep 2026, 01-Sep-2026,
     * 01 September 2026, 01/09/2026 (d/m/Y), bulan Indonesia (Agu/Okt/Des/Mei), dan
     * awalan nama hari ("Senin, 01 Sep 2026").
     */
    public static function normalizeDate(string $s): ?string
    {
        $s = trim(preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', $s)));
        if ($s === '' || ! preg_match('/\d/', $s)) { return null; }
        $s = preg_replace('/^[A-Za-z]+,\s*/', '', $s); // buang nama hari
        $s = preg_replace_callback('/[A-Za-z]+/', fn($m) => self::ID_MONTHS[strtolower($m[0])] ?? $m[0], $s);
        $formats = ['Y-m-d', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y/m/d', 'd M Y', 'd-M-Y', 'd F Y', 'd-F-Y',
            'd/m/Y', 'd-m-Y', 'd.m.Y'];
        foreach ($formats as $f) {
            $d = \DateTime::createFromFormat('!' . $f, $s);
            if (! $d) { continue; }
            $err = \DateTime::getLastErrors();
            if ($err && ($err['warning_count'] > 0 || $err['error_count'] > 0)) { continue; }
            $y = (int) $d->format('Y');
            if ($y < 2000 || $y > 2100) { continue; }
            return $d->format('Y-m-d');
        }
        return null;
    }

    /**
     * Nilai rupiah/angka SPI → int, atau null bila bukan angka.
     * Menerima int/float, "1234500", "1.234.500", "1,234,500", "Rp 1.234.500",
     * "1.234.500,00", "12.50" (dibulatkan), "(1.000)"/"-1.000" (negatif); kosong/"-" → 0.
     */
    public static function parseAmount(mixed $v): ?int
    {
        if (is_int($v))   { return $v; }
        if (is_float($v)) { return (int) round($v); }
        if ($v === null)  { return 0; }
        if (! is_string($v)) { return null; }
        $s = str_replace(["\xC2\xA0", ' ', "\t"], '', trim($v));
        $s = preg_replace('/^(rp|idr)\.?/i', '', $s);
        if ($s === '' || $s === '-') { return 0; }
        $neg = false;
        if (preg_match('/^\((.+)\)$/', $s, $m)) { $neg = true; $s = $m[1]; }
        if (str_starts_with($s, '-'))           { $neg = ! $neg; $s = substr($s, 1); }
        if (preg_match('/^\d+$/', $s)) {
            $n = (int) $s;
        } elseif (preg_match('/^\d{1,3}([.,])\d{3}(?:\1\d{3})*$/', $s, $m)) {
            $n = (int) str_replace($m[1], '', $s);                         // pemisah ribuan
        } elseif (preg_match('/^(\d{1,3}(?:([.,])\d{3})*)([.,])(\d{1,2})$/', $s, $m) && ($m[2] ?? '') !== $m[3]) {
            $n = (int) round((float) (str_replace(['.', ','], '', $m[1]) . '.' . $m[4])); // ribuan + desimal
        } elseif (preg_match('/^(\d+)[.,](\d{1,2})$/', $s, $m)) {
            $n = (int) round((float) ($m[1] . '.' . $m[2]));
        } else {
            return null;
        }
        return $neg ? -$n : $n;
    }

    /** Cuplikan teks pendek (tanpa tag) untuk pesan galat. */
    private static function cuplik(string $s, int $max = 80): string
    {
        $t = trim(preg_replace('/\s+/u', ' ', strip_tags($s)));
        return mb_strlen($t) > $max ? mb_substr($t, 0, $max) . '…' : $t;
    }
}

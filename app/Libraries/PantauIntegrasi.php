<?php

namespace App\Libraries;

/**
 * Pemantauan sinkron OpsJobs, FlowStore, e-Sign (KONTRAK-PEMANTAUAN.md).
 *
 * Tiap 5 menit One WBL menanyakan status tiap sistem. Tiga gangguan
 * diperingatkan bila lewat BATAS_DETIK:
 *   jawaban — sistem tidak menjawab dengan sah
 *   data    — sinkron karyawan di sana berjalan tetapi tidak sukses
 *   kiriman — keputusan tautan atau perintah akun tertahan di antrean sini
 *
 * Satu gangguan = satu baris `integrasi_kejadian` = satu kabar saat mulai,
 * diulang tiap 24 jam, dan satu kabar saat pulih. Sinkron yang dimatikan atau
 * belum dipasang hanya tampil di halaman.
 *
 * Bila One WBL sendiri mati, tidak ada yang berjalan di sini; OpsJobs yang
 * memperingatkan.
 */
class PantauIntegrasi
{
    public const BATAS_DETIK = 3600;
    public const ULANG_DETIK = 86400;

    /** Pemeriksaan lebih lama dari ini berarti cron-nya berhenti. */
    public const CRON_MACET_DETIK = 900;

    public const JENIS = ['jawaban' => 'Tidak menjawab', 'data' => 'Data karyawan tidak masuk', 'kiriman' => 'Kiriman macet'];

    public const KEADAAN = ['berjalan', 'mati', 'belum_dipasang'];

    public const HASIL = ['sukses' => 'Sukses', 'ditolak' => 'Ditolak', 'gagal' => 'Gagal'];

    private const TOLERANSI = 60;           // cron tiap 5 menit tidak pernah tepat detiknya

    private int $sekarang;

    public function __construct(private $db, ?int $sekarang = null)
    {
        $this->sekarang = $sekarang ?? time();
    }

    /**
     * Satu putaran untuk semua sistem.
     *
     * @param callable(string,string):void $beritahu (judul, isi) notifikasi dalam aplikasi. Disimpan bersama
     *                                               catatan kejadiannya: gagal salah satu, keduanya batal dan
     *                                               dicoba lagi pada putaran berikutnya.
     *
     * @return array{sistem:array<string,?string>, kabar:list<array{judul:string,isi:string}>} error per sistem yang
     *                                               dipantau, dan kabar yang tersimpan (untuk email)
     */
    public function periksa(callable $beritahu): array
    {
        $out = ['sistem' => [], 'kabar' => []];
        foreach (PenautanIntegrasi::SISTEM as $s => $nama) {
            $k = $this->tanya($s);
            if ($k) $out['sistem'][$s] = $k['error'];

            foreach ($this->nilai($s, $nama, $k) as $jenis => $n) {
                try {
                    if ($kabar = $this->catat($s, $jenis, $n, $beritahu)) $out['kabar'][] = $kabar;
                } catch (\Throwable $e) {
                    log_message('error', "[pantau] {$s} {$jenis}: " . $e->getMessage());
                }
            }
        }

        return $out;
    }

    /** Tanya satu sistem dan simpan jawabannya. Null = kuncinya belum dipasang, tidak dipantau. */
    private function tanya(string $s): ?array
    {
        $tabel = $this->db->table('integrasi_pantau');
        $lama  = $tabel->where('sistem', $s)->get()->getRowArray();
        if (! AkunKlien::siap($s)) {
            if ($lama) $tabel->where('sistem', $s)->delete();

            return null;
        }

        $kini = $this->waktu();
        $k    = ['diperiksa_pada' => $kini] + ($lama ?? ['sistem' => $s, 'dipantau_sejak' => $kini, 'menjawab_pada' => null,
            'menjawab_sejak' => null, 'berjalan_sejak' => null, 'keadaan' => null, 'sukses_terakhir' => null]);
        try {
            $k = self::bacaStatus($s, AkunKlien::status($s)) + $k;
            $k['menjawab_pada']    = $kini;
            $k['menjawab_sejak'] ??= $kini;
            $k['berjalan_sejak']   = $k['keadaan'] === 'berjalan' ? $k['berjalan_sejak'] ?? $kini : null;
            $k['error']            = null;
        } catch (\RuntimeException $e) {
            $k['error']          = mb_substr($e->getMessage(), 0, 255);
            $k['menjawab_sejak'] = null;
        }
        if ($lama) $tabel->where('sistem', $s)->update($k);
        else $tabel->insert($k);

        return $k;
    }

    /** @throws \RuntimeException jawaban di luar kontrak dianggap tidak menjawab */
    private static function bacaStatus(string $s, array $data): array
    {
        $j     = $data['sinkron'] ?? null;
        $hasil = $j['hasil_terakhir'] ?? null;
        $waktu = static function (mixed $w): ?string {
            if ($w === null) return null;
            // Tanpa zona, jamnya bisa berarti tiga waktu yang berbeda.
            if (! is_string($w) || ! preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(\.\d+)?(Z|[+-]\d\d:?\d\d)$/', $w) || ! ($t = strtotime($w))) {
                throw new \RuntimeException('Jawaban status tidak sesuai kontrak');
            }

            return date('Y-m-d H:i:s', $t);
        };
        if (($data['versi'] ?? null) !== 1 || ($data['sistem'] ?? null) !== $s || ! is_array($j)
            || ! in_array($j['keadaan'] ?? null, self::KEADAAN, true) || ($hasil !== null && ! isset(self::HASIL[$hasil]))) {
            throw new \RuntimeException('Jawaban status tidak sesuai kontrak');
        }

        return [
            'keadaan'         => $j['keadaan'],
            'sukses_terakhir' => $waktu($j['sukses_terakhir'] ?? null),
            'coba_terakhir'   => $waktu($j['coba_terakhir'] ?? null),
            'hasil_terakhir'  => $hasil,
            'pesan'           => is_string($j['pesan'] ?? null) && trim($j['pesan']) !== '' ? mb_substr(trim($j['pesan']), 0, 255) : null,
            // Hanya `true` yang sah: sistem yang belum diperbarui tidak mengirimnya dan tetap terkunci.
            'siap_nyala'      => ($data['siap_nyala'] ?? null) === true ? 1 : 0,
            'jumlah_aktif'    => is_int($j['jumlah_aktif'] ?? null) ? max(0, $j['jumlah_aktif']) : null,
        ];
    }

    /**
     * Keadaan tiap jenis gangguan sekarang.
     *   sejak   — mulai kapan bermasalah, null = baik
     *   tahan   — tidak bisa dinilai; kejadian yang terbuka dibiarkan
     *   henti   — tidak lagi dipantau; kejadian yang terbuka ditutup tanpa kabar pulih
     */
    private function nilai(string $s, string $nama, ?array $k): array
    {
        $jawab = $k !== null && $k['menjawab_sejak'] !== null;
        // Sakelar Mati: data dan kiriman memang dihentikan, jadi bukan gangguan.
        $mati  = SakelarIntegrasi::status($this->db, $s) === 'mati';
        $antre = $this->antrean($s);

        // Antrean kosong tetapi jalurnya error (mis. daftar akun gagal ditarik) selagi sistemnya menjawab:
        // tidak tertangkap dua pemeriksaan lain. Dihitung sejak sistem itu menjawab lagi.
        $jalur = $k !== null ? $this->db->table('integrasi_sistem')->where('sistem', $s)->get()->getRowArray() : null;
        $macet = $antre['tertua'];
        if ($jawab && ! empty($jalur['gagal_sejak'])) {
            $sejak = max($jalur['gagal_sejak'], $k['menjawab_sejak']);
            $macet = $macet === null ? $sejak : min($macet, $sejak);
        }
        $isiKiriman = ($antre['jumlah'] ? $antre['jumlah'] . ' kiriman menunggu' : 'Daftar akun atau penautan tertahan')
            . (! empty($jalur['error']) ? '. Penyebab: ' . $jalur['error'] : '');

        return [
            'jawaban' => [
                'sejak' => $k === null || $jawab ? null : $k['menjawab_pada'] ?? $k['dipantau_sejak'],
                'henti' => $k === null,
                'judul' => $nama . ' tidak menjawab',
                'isi'   => ($k['menjawab_pada'] ?? null) ? 'Penyebab: ' . ($k['error'] ?? '') : 'Belum pernah menjawab. Penyebab: ' . ($k['error'] ?? ''),
                'pulih' => $nama . ' menjawab lagi',
            ],
            'data' => [
                'sejak' => ! $mati && $jawab && $k['keadaan'] === 'berjalan' ? $k['sukses_terakhir'] ?? $k['berjalan_sejak'] : null,
                'tahan' => ! $mati && $k !== null && ! $jawab,
                'henti' => $mati || $k === null || $k['keadaan'] !== 'berjalan',
                'judul' => 'Data karyawan tidak masuk ke ' . $nama,
                'isi'   => ($k['sukses_terakhir'] ?? null ? 'Salinan terakhir tetap dipakai' : 'Belum pernah berhasil')
                    . (! empty($k['pesan']) ? '. Pesan ' . $nama . ': ' . $k['pesan'] : ''),
                'pulih' => 'Data karyawan masuk lagi ke ' . $nama,
            ],
            'kiriman' => [
                'sejak' => $mati ? null : $macet,
                'tahan' => ! $mati && $macet === null && $k !== null && ! $jawab,
                'henti' => $mati || $k === null,
                'judul' => 'Kiriman ke ' . $nama . ' macet',
                'isi'   => $isiKiriman,
                'pulih' => 'Kiriman ke ' . $nama . ' lancar lagi',
            ],
        ];
    }

    /**
     * Buka, ulangi, atau tutup satu kejadian. Catatan dan notifikasinya satu
     * transaksi, jadi tidak ada kabar tanpa catatan (dobel) maupun sebaliknya (hilang).
     *
     * @return array{judul:string,isi:string}|null kabar yang baru saja dikirim
     */
    private function catat(string $s, string $jenis, array $n, callable $beritahu): ?array
    {
        if (! empty($n['tahan'])) return null;
        $tabel = fn () => $this->db->table('integrasi_kejadian');
        $buka  = $tabel()->where('sistem', $s)->where('jenis', $jenis)->where('selesai_pada', null)->orderBy('id', 'DESC')->get()->getRowArray();
        $kini  = $this->waktu();

        if ($n['sejak'] === null || strtotime($n['sejak']) >= $this->sekarang - self::BATAS_DETIK) {
            if (! $buka) return null;
            $henti = ! empty($n['henti']);
            $tulis = fn () => $tabel()->where('id', $buka['id'])->update(['selesai_pada' => $kini, 'akhir' => $henti ? 'dihentikan' : 'pulih']);
            $kabar = $henti ? null : ['judul' => $n['pulih'], 'isi' => 'Terganggu sejak ' . self::jam($buka['mulai_pada']) . ', pulih ' . self::jam($kini) . '.'];
        } else {
            if ($buka && strtotime($buka['diberitahu_pada']) > $this->sekarang - self::ULANG_DETIK + self::TOLERANSI) return null;
            $isi   = rtrim($n['isi'], '. ') . '.';
            $baru  = ['keterangan' => mb_substr($isi, 0, 500), 'diberitahu_pada' => $kini];
            $mulai = $buka['mulai_pada'] ?? $n['sejak'];
            $tulis = $buka
                ? fn () => $tabel()->where('id', $buka['id'])->update($baru + ['jumlah_kabar' => (int) $buka['jumlah_kabar'] + 1])
                : fn () => $tabel()->insert($baru + ['sistem' => $s, 'jenis' => $jenis, 'mulai_pada' => $mulai]);
            $kabar = ['judul' => $n['judul'] . ($buka ? ' (belum pulih)' : ''), 'isi' => 'Sejak ' . self::jam($mulai) . '. ' . $isi . ' Terus dicoba otomatis.'];
        }

        $this->db->transBegin();
        try {
            $tulis();
            if ($kabar) $beritahu($kabar['judul'], $kabar['isi']);
            if (! $this->db->transStatus()) throw new \RuntimeException('kejadian gagal disimpan');
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return $kabar;
    }

    /**
     * Yang belum terkirim ke satu sistem: keputusan tautan dan perintah akun.
     * Perintah yang dilewati karena token layanannya belum dipasang dihitung
     * terpisah dan tidak pernah dianggap macet.
     *
     * @return array{jumlah:int, tertua:?string, dilewati:int}
     */
    private function antrean(string $s): array
    {
        $kosong = ['n' => 0, 'tertua' => null];
        $tautan = ! AkunKlien::siap($s) ? $kosong : $this->db->table('integrasi_tautan t')
            ->select('COUNT(*) AS n, MIN(COALESCE(t.antre_sejak, t.diputuskan_pada)) AS tertua', false)
            ->join('integrasi_akun a', 'a.sistem = t.sistem AND a.akun_id = t.akun_id')
            ->where('t.sistem', $s)->where('a.ada', 1)
            ->groupStart()->where('t.status', 'menunggu')
                ->orGroupStart()->where('t.status', 'ditolak')->where('t.kode', PenautanIntegrasi::KODE_ULANG)->groupEnd()
            ->groupEnd()->get()->getRowArray();
        $perintah = array_column($this->db->table('app_sync_queue q')
            ->select('q.status, COUNT(*) AS n, MIN(q.created_at) AS tertua', false)
            ->join('apps p', 'p.id = q.app_id')->where('p.kode', $s)->whereIn('q.status', ['pending', 'skipped'])
            ->groupBy('q.status')->get()->getResultArray(), null, 'status');
        $kirim = $perintah['pending'] ?? $kosong;
        $tertua = array_filter([$tautan['tertua'], $kirim['tertua']]);

        return ['jumlah' => (int) $tautan['n'] + (int) $kirim['n'], 'tertua' => $tertua ? min($tertua) : null, 'dilewati' => (int) ($perintah['skipped']['n'] ?? 0)];
    }

    /** @return array{sistem:array<string,array>, kejadian:list<array>, berhenti:?string} untuk halaman Pemantauan */
    public function muat(int $batas = 50): array
    {
        $pantau = array_column($this->db->table('integrasi_pantau')->get()->getResultArray(), null, 'sistem');
        $buka   = [];
        foreach ($this->db->table('integrasi_kejadian')->where('selesai_pada', null)->get()->getResultArray() as $r) $buka[$r['sistem']][] = $r['jenis'];

        $sistem = $periksa = [];
        foreach (PenautanIntegrasi::SISTEM as $s => $nama) {
            $sistem[$s] = ['nama' => $nama, 'siap' => AkunKlien::siap($s), 'pantau' => $pantau[$s] ?? null, 'antrean' => $this->antrean($s), 'gangguan' => $buka[$s] ?? []];
            if ($sistem[$s]['siap'] && isset($pantau[$s])) $periksa[] = $pantau[$s]['diperiksa_pada'];
        }
        $akhir = $periksa ? max($periksa) : null;

        return [
            'sistem'   => $sistem,
            'kejadian' => $this->db->table('integrasi_kejadian')->orderBy('selesai_pada IS NULL', 'DESC', false)->orderBy('id', 'DESC')->limit($batas)->get()->getResultArray(),
            'berhenti' => $akhir !== null && strtotime($akhir) < $this->sekarang - self::CRON_MACET_DETIK ? $akhir : null,
        ];
    }

    private static function jam(string $w): string
    {
        return date('d/m/Y H.i', strtotime($w));
    }

    private function waktu(): string
    {
        return date('Y-m-d H:i:s', $this->sekarang);
    }
}

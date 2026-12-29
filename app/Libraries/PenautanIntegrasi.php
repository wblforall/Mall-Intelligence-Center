<?php

namespace App\Libraries;

use App\Models\EmployeeModel;

/**
 * Penautan akun OpsJobs, FlowStore, e-Sign ke karyawan (KONTRAK-PENAUTAN-AKUN.md).
 *
 * `integrasi_tautan` adalah keputusan dan sumber kebenaran; `integrasi_akun`
 * hanya salinan daftar akun. Yang memutuskan selalu orang: kelas ini cuma
 * mengusulkan, menyimpan keputusan, lalu mengirimnya sampai diterima.
 *
 * Kapan kiriman diulang:
 *   sistem tidak terjangkau / error  → terus, dengan jeda AntreanSinkron::jeda()
 *   ditolak `karyawan_belum_ada`     → tiap ULANG_DITOLAK detik (menunggu sinkron karyawan di sana)
 *   ditolak dengan kode lain         → tidak; IT membaca alasannya dan memutuskan lagi
 */
class PenautanIntegrasi
{
    public const SISTEM = ['opsjobs' => 'OpsJobs', 'flowstore' => 'FlowStore', 'esign' => 'e-Sign'];

    public const KEPUTUSAN = ['karyawan' => 'Milik karyawan', 'bukan_karyawan' => 'Bukan karyawan', 'minta_tutup' => 'Minta ditutup'];

    /** Akun yang tidak dipakai selama ini ditandai. */
    public const LAMA_HARI = 60;

    public const KODE_ULANG = 'karyawan_belum_ada';

    /** Kode milik One WBL sendiri: keadaan di sistem itu berbeda dari keputusan di sini. */
    public const KODE_BEDA = 'tidak_cocok';

    private const MAKS_BARIS = 200;
    private const TOLERANSI = 60;           // cron tiap 5 menit tidak pernah tepat detiknya
    private const JEDA_TARIK = 3600;
    private const JEDA_TARIK_GAGAL = 600;
    private const ULANG_DITOLAK = 900;

    private int $sekarang;

    public function __construct(private $db, ?int $sekarang = null)
    {
        $this->sekarang = $sekarang ?? time();
    }

    // ── Kirim & tarik ───────────────────────────────────────────────

    /**
     * Satu putaran untuk semua sistem yang kuncinya sudah dipasang.
     *
     * @param bool                               $paksa     abaikan jadwal (tombol Segarkan)
     * @param callable(string,string):void|null  $beritahu  (judul, isi) — sistem gagal lebih dari 1 jam, sekali per gangguan
     *
     * @return array<string,array{error:?string,ditarik:?int,terkirim:int,ditolak:int}>
     */
    public function jalankan(bool $paksa = false, ?callable $beritahu = null): array
    {
        $hasil = [];
        foreach (self::SISTEM as $s => $nama) {
            if (! AkunKlien::siap($s)) continue;
            $k     = $this->keadaan($s);
            $out   = ['error' => null, 'ditarik' => null, 'terkirim' => 0, 'ditolak' => 0];
            $pulih = false;

            if ($paksa || $this->tiba($k['kirim_lagi_pada'])) {
                try {
                    [$out['terkirim'], $out['ditolak']] = $this->kirim($s, $paksa);
                    $pulih = (int) $k['kirim_gagal'] > 0;
                    $k['kirim_gagal']     = 0;
                    $k['kirim_lagi_pada'] = null;
                } catch (\RuntimeException $e) {
                    $out['error'] = $e->getMessage();
                    $k['kirim_gagal']     = (int) $k['kirim_gagal'] + 1;
                    $k['kirim_lagi_pada'] = $this->waktu(AntreanSinkron::jeda($k['kirim_gagal']) * 60);
                }
            }
            // Gagal mengirim tidak menahan tarikan: bisa jadi hanya kirimannya yang bermasalah.
            if ($paksa || $pulih || $this->tiba($k['tarik_lagi_pada'])) {
                try {
                    $out['ditarik'] = $this->tarik($s);
                    $k['ditarik_pada']    = $this->waktu();
                    $k['tarik_lagi_pada'] = $this->waktu(self::JEDA_TARIK);
                } catch (\RuntimeException $e) {
                    $out['error'] ??= $e->getMessage();
                    $k['tarik_lagi_pada'] = $this->waktu(self::JEDA_TARIK_GAGAL);
                }
            }

            if ($out['error'] !== null) {
                $k['error'] = mb_substr($out['error'], 0, 255);
                $k['gagal_sejak'] ??= $this->waktu();
                if ($beritahu && $k['diberitahu_pada'] === null && strtotime($k['gagal_sejak']) <= $this->sekarang - AntreanSinkron::MACET_DETIK) {
                    try {
                        $beritahu($nama . ' tidak terhubung lebih dari 1 jam',
                            'Daftar akun atau penautan tertahan. Penyebab: ' . $out['error'] . '. Terus dicoba otomatis.');
                        $k['diberitahu_pada'] = $this->waktu();
                    } catch (\Throwable $e) {
                        log_message('error', '[penautan] notifikasi gagal: ' . $e->getMessage());
                    }
                }
            } elseif ($out['ditarik'] !== null && (int) $k['kirim_gagal'] === 0) {
                $k['error'] = $k['gagal_sejak'] = $k['diberitahu_pada'] = null;
            }
            $this->simpanKeadaan($k);
            $hasil[$s] = $out;
        }

        return $hasil;
    }

    /** Hanya satu proses kirim/tarik pada satu waktu (cron dan tombol Segarkan). False = sedang ada yang jalan. */
    public static function sendirian($db, callable $kerja): bool
    {
        $kunci = 'mic_penautan_' . md5($db->getDatabase());
        if ((int) ($db->query('SELECT GET_LOCK(?, 0) AS k', [$kunci])->getRowArray()['k'] ?? 0) !== 1) return false;
        try {
            $kerja();
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$kunci]);
        }

        return true;
    }

    /** Ganti salinan daftar akun satu sistem. Balasan yang janggal ditolak seluruhnya. */
    private function tarik(string $s): int
    {
        $akun = self::periksaDaftar($s, AkunKlien::daftarAkun($s));

        $this->db->transStart();
        $punya = array_column($this->db->table('integrasi_akun')->select('id, akun_id')->where('sistem', $s)->get()->getResultArray(), 'id', 'akun_id');
        $this->db->table('integrasi_akun')->where('sistem', $s)->update(['ada' => 0]);
        foreach ($akun as $id => $a) {
            $isi = [
                'nama'           => self::teks($a['nama'] ?? null, 190),
                'nama_pengguna'  => self::teks($a['nama_pengguna'] ?? null, 190),
                'email'          => self::teks($a['email'] ?? null, 190),
                'peran'          => self::teks($a['peran'] ?? null, 120),
                'departemen'     => self::teks($a['departemen'] ?? null, 190),
                'gedung'         => is_array($a['gedung'] ?? null) ? json_encode(array_values($a['gedung'])) : null,
                'aktif'          => empty($a['aktif']) ? 0 : 1,
                'login_terakhir' => is_string($a['login_terakhir'] ?? null) && ($t = strtotime($a['login_terakhir'])) ? date('Y-m-d H:i:s', $t) : null,
                'ada'            => 1,
                'versi_di_sana'  => max(0, (int) ($a['tautan_versi'] ?? 0)),
            ];
            if (isset($punya[$id])) $this->db->table('integrasi_akun')->where('id', $punya[$id])->update($isi);
            else $this->db->table('integrasi_akun')->insert(['sistem' => $s, 'akun_id' => $id] + $isi);
        }
        $this->samakan($s, $akun);
        $this->db->transComplete();
        if (! $this->db->transStatus()) throw new \RuntimeException('Daftar akun gagal disimpan');

        return count($akun);
    }

    /** @return array<int,array> akun_id => akun */
    private static function periksaDaftar(string $s, array $data): array
    {
        $akun = $data['akun'] ?? null;
        if (($data['versi'] ?? null) !== 1 || ($data['sistem'] ?? null) !== $s || ! is_array($akun)) {
            throw new \RuntimeException('Daftar akun tidak sesuai kontrak');
        }
        // Daftar kosong hampir pasti kesalahan di sana, dan akan menghapus seluruh tampilan di sini.
        if (! $akun || ($data['jumlah'] ?? null) !== count($akun)) throw new \RuntimeException('Daftar akun kosong atau terpotong');
        $hasil = [];
        foreach ($akun as $a) {
            $id = is_array($a) ? ($a['id'] ?? null) : null;
            if (! is_int($id) || $id < 1 || isset($hasil[$id])) throw new \RuntimeException('Daftar akun memuat nomor yang tidak sah atau ganda');
            $hasil[$id] = $a;
        }

        return $hasil;
    }

    /**
     * Keputusan yang sudah diterapkan (atau dilewati) tetapi isinya di sana
     * berbeda, mis. salah satu basis data dipulihkan dari cadangan → "tidak
     * cocok", dikirim lagi dengan versi di atas keduanya.
     */
    private function samakan(string $s, array $akun): void
    {
        foreach ($this->db->table('integrasi_tautan')->where('sistem', $s)->where('status', 'diterapkan')->get()->getResultArray() as $t) {
            $a = $akun[(int) $t['akun_id']] ?? null;
            if ($a === null) continue;
            $orang = (int) ($a['karyawan_id'] ?? 0);
            if (($a['keputusan'] ?? null) === $t['keputusan'] && $orang === (int) $t['karyawan_id']) continue;
            $sini = (int) $t['tautan_versi'];
            $this->db->table('integrasi_tautan')->where('id', $t['id'])->where('tautan_versi', $sini)->update([
                'tautan_versi' => max($sini, (int) ($a['tautan_versi'] ?? 0)) + 2,
                'lepas_dulu'   => $orang > 0 ? 1 : 0,
                'status'       => 'menunggu',
                'kode'         => self::KODE_BEDA,
                'alasan'       => null,
            ]);
        }
    }

    /**
     * Kirim keputusan yang belum diterapkan. Urutannya disengaja: pemilik lama
     * dilepas dulu di sana, baru yang baru ditautkan — satu karyawan hanya boleh
     * punya satu akun per sistem.
     *
     * @return array{0:int,1:int} [diterapkan, ditolak]
     */
    private function kirim(string $s, bool $paksa): array
    {
        $rows = $this->db->table('integrasi_tautan t')->select('t.*')
            ->join('integrasi_akun a', 'a.sistem = t.sistem AND a.akun_id = t.akun_id')
            ->where('t.sistem', $s)->where('a.ada', 1)
            ->groupStart()
                ->where('t.status', 'menunggu')
                ->orGroupStart()
                    ->where('t.status', 'ditolak')->where('t.kode', self::KODE_ULANG)
                    ->where('t.dikirim_pada <=', $this->waktu($paksa ? 0 : self::TOLERANSI - self::ULANG_DITOLAK))
                ->groupEnd()
            ->groupEnd()
            ->orderBy('t.id')->get()->getResultArray();

        $dulu = array_filter($rows, static fn ($r) => (int) $r['lepas_dulu'] === 1 && $r['keputusan'] === 'karyawan');
        foreach (array_chunk($dulu, self::MAKS_BARIS) as $potong) {
            AkunKlien::simpanTautan($s, array_map(static fn ($r) => [
                'akun_id' => (int) $r['akun_id'], 'keputusan' => null, 'karyawan_id' => null, 'tautan_versi' => (int) $r['tautan_versi'] - 1,
            ], $potong));
        }

        $jumlah = [0, 0];
        foreach ([false, true] as $milik) {
            $giliran = array_filter($rows, static fn ($r) => ($r['keputusan'] === 'karyawan') === $milik);
            foreach (array_chunk($giliran, self::MAKS_BARIS) as $potong) {
                $balas = AkunKlien::simpanTautan($s, array_map(static fn ($r) => [
                    'akun_id'      => (int) $r['akun_id'],
                    'keputusan'    => $r['keputusan'],
                    'karyawan_id'  => $r['keputusan'] === 'karyawan' ? (int) $r['karyawan_id'] : null,
                    'tautan_versi' => (int) $r['tautan_versi'],
                ], $potong));
                [$a, $b] = $this->catatHasil($potong, $balas);
                $jumlah[0] += $a;
                $jumlah[1] += $b;
            }
        }

        return $jumlah;
    }

    private function catatHasil(array $rows, array $balas): array
    {
        $hasil = [];
        foreach (is_array($balas['hasil'] ?? null) ? $balas['hasil'] : [] as $h) {
            if (is_array($h) && isset($h['akun_id'])) $hasil[(int) $h['akun_id']] = $h;
        }
        $jumlah = [0, 0];
        $hilang = false;
        foreach ($rows as $r) {
            $h = $hasil[(int) $r['akun_id']] ?? [];
            switch ($h['status'] ?? null) {
                case 'diterapkan':
                case 'dilewati':
                    $ubah = ['status' => 'diterapkan', 'kode' => null, 'alasan' => null, 'lepas_dulu' => 0];
                    $jumlah[0]++;
                    break;
                case 'ditolak':
                    $ubah = ['status' => 'ditolak', 'kode' => self::teks($h['kode'] ?? null, 40), 'alasan' => self::teks($h['alasan'] ?? null, 255) ?? 'Tanpa keterangan'];
                    $jumlah[1]++;
                    break;
                default:
                    $hilang = true;
                    continue 2;
            }
            // Versi ikut diperiksa: keputusan bisa berganti selagi kiriman di jalan.
            $this->db->table('integrasi_tautan')->where('id', $r['id'])->where('tautan_versi', $r['tautan_versi'])
                ->update($ubah + ['dikirim_pada' => $this->waktu()]);
        }
        if ($hilang) throw new \RuntimeException('Balasan penautan tidak lengkap');

        return $jumlah;
    }

    // ── Keputusan ───────────────────────────────────────────────────

    /** Simpan satu keputusan dan antrekan kirimannya. Mengembalikan pesan kesalahan, atau null bila tersimpan. */
    public function putuskan(string $sistem, int $akunId, ?string $keputusan, ?int $karyawanId, ?string $catatan, int $oleh): ?string
    {
        if (! isset(self::SISTEM[$sistem]) || ($keputusan !== null && ! isset(self::KEPUTUSAN[$keputusan]))) return 'Pilihan tidak dikenal.';
        $akun = $this->db->table('integrasi_akun')->where('sistem', $sistem)->where('akun_id', $akunId)->get()->getRowArray();
        if (! $akun) return 'Akun tidak ditemukan. Segarkan daftar akun, lalu coba lagi.';
        $catatan = self::teks($catatan, 255);
        $lama    = $this->db->table('integrasi_tautan')->where('sistem', $sistem)->where('akun_id', $akunId)->get()->getRowArray();
        $sebut   = self::sebutAkun($akun);
        $nama    = null;

        if ($keputusan === null && ! $lama) return $sebut . ' memang belum ditautkan.';
        if ($keputusan === 'bukan_karyawan' && $catatan === null) return 'Tulis catatan: akun ini dipakai siapa atau untuk apa.';
        if ($keputusan === 'karyawan') {
            $k = $this->db->table('employees')->select('id, nama')->where('id', (int) $karyawanId)->where('uji', 0)->get()->getRowArray();
            if (! $k) return 'Pilih karyawan dari daftar.';
            $nama = $k['nama'];
            if ($p = $this->pemakai($sistem, (int) $k['id'], $akunId)) {
                return $nama . ' sudah tertaut ke ' . self::sebutAkun($p) . '. Lepas dulu akun itu; satu orang hanya satu akun di ' . self::SISTEM[$sistem] . '.';
            }
        } else {
            $karyawanId = null;
        }

        $baru = [
            'keputusan'       => $keputusan,
            'karyawan_id'     => $karyawanId,
            'catatan'         => $catatan,
            // Naik dua: nomor di antaranya dipakai untuk melepas pemilik lama lebih dulu.
            'tautan_versi'    => max((int) ($lama['tautan_versi'] ?? 0), (int) $akun['versi_di_sana']) + 2,
            'lepas_dulu'      => ($lama['keputusan'] ?? null) === 'karyawan' || (int) ($lama['lepas_dulu'] ?? 0) ? 1 : 0,
            'status'          => 'menunggu',
            'kode'            => null,
            'alasan'          => null,
            'diputuskan_oleh' => $oleh ?: null,
            'diputuskan_pada' => $this->waktu(),
        ];
        try {
            $t  = $this->db->table('integrasi_tautan');
            $ok = $lama ? $t->where('id', $lama['id'])->update($baru) : $t->insert(['sistem' => $sistem, 'akun_id' => $akunId] + $baru);
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException) {
            $ok = false;
        }
        if (! $ok) return 'Tidak tersimpan: akun atau karyawan ini baru saja diputuskan orang lain. Muat ulang halaman.';

        $catat = static fn (array $r) => array_intersect_key($r, array_flip(['keputusan', 'karyawan_id', 'catatan']));
        if ($lama) ActivityLog::captureBefore($catat($lama));
        ActivityLog::captureAfter($catat($baru));
        ActivityLog::write($lama ? 'update' : 'create', 'integrasi_tautan', $sistem . ':' . $akunId,
            self::SISTEM[$sistem] . ' ' . $sebut . ': ' . ($keputusan === null ? 'dilepas' : self::KEPUTUSAN[$keputusan] . ($nama ? ' ' . $nama : '')));

        return null;
    }

    private function pemakai(string $sistem, int $karyawanId, int $kecuali): ?array
    {
        return $this->db->table('integrasi_tautan t')->select('t.akun_id, a.nama, a.nama_pengguna, a.email')
            ->join('integrasi_akun a', 'a.sistem = t.sistem AND a.akun_id = t.akun_id', 'left')
            ->where('t.sistem', $sistem)->where('t.karyawan_id', $karyawanId)->where('t.akun_id !=', $kecuali)
            ->get()->getRowArray();
    }

    // ── Baca untuk layar ────────────────────────────────────────────

    /** @return array{sistem:array<string,array>,akun:list<array>,karyawan:array<int,array>} */
    public function muat(): array
    {
        $karyawan = [];
        foreach ($this->db->table('employees e')
            ->select('e.id, e.nik, e.nama, e.status, e.jabatan, e.dept_id, d.name AS departemen, e.email, e.email_kerja, e.email_akun,
                      e.gedung_tugas, u.email AS email_login')
            ->join('departments d', 'd.id = e.dept_id', 'left')
            ->join('users u', 'u.id = e.user_id', 'left')
            ->where('e.uji', 0)->orderBy('e.nama')->get()->getResultArray() as $k) {
            $k['bekerja'] = in_array($k['status'], EmployeeModel::MASIH_BEKERJA, true);
            $karyawan[(int) $k['id']] = $k;
        }
        $this->usulanEmail($karyawan);

        $tautan = $ringkas = $akun = $belum = $terpakai = [];
        foreach ($this->db->table('integrasi_tautan')->get()->getResultArray() as $t) $tautan[$t['sistem']][(int) $t['akun_id']] = $t;
        foreach (self::SISTEM as $s => $nama) {
            $ringkas[$s] = ['nama' => $nama, 'siap' => AkunKlien::siap($s), 'keadaan' => $this->keadaan($s)]
                + array_fill_keys(['total', 'karyawan', 'bukan_karyawan', 'minta_tutup', 'belum', 'menunggu', 'ditolak'], 0);
            $terpakai[$s] = [];
        }

        $batas = $this->waktu(-self::LAMA_HARI * 86400);
        foreach ($this->db->table('integrasi_akun')->where('ada', 1)->orderBy('nama')->orderBy('akun_id')->get()->getResultArray() as $a) {
            $s = $a['sistem'];
            if (! isset($ringkas[$s])) continue;
            $t   = $tautan[$s][(int) $a['akun_id']] ?? null;
            $kid = (int) ($t['karyawan_id'] ?? 0);
            $k   = $karyawan[$kid] ?? null;
            // Karyawannya dihapus atau ditandai uji: akunnya kembali tanpa pemilik.
            $a['keputusan']   = $t && ($t['keputusan'] !== 'karyawan' || $k) ? $t['keputusan'] : null;
            $a['karyawan_id'] = $a['keputusan'] === 'karyawan' ? $kid : null;
            $a['tautan']      = $t;
            $a['aktif']       = (int) $a['aktif'];
            $a['lama']        = $a['aktif'] && ($a['login_terakhir'] === null || $a['login_terakhir'] < $batas);
            $a += ['usulan' => null, 'cara' => null, 'saran' => [], 'bentrok' => null];

            $ringkas[$s]['total']++;
            $ringkas[$s][$a['keputusan'] ?? 'belum']++;
            if ($t && $t['status'] !== 'diterapkan') $ringkas[$s][$t['status']]++;
            if ($a['karyawan_id']) $terpakai[$s][$kid] = true;
            if ($a['keputusan'] === null) $belum[$s][] = $a;
            $akun[] = $a;
        }

        $usul = [];
        foreach ($belum as $s => $daftar) $usul[$s] = UsulanTautan::cari($daftar, $karyawan, $terpakai[$s]);
        foreach ($akun as &$a) {
            if ($a['keputusan'] === null) $a = array_replace($a, $usul[$a['sistem']][(int) $a['akun_id']]);
            $orang = $karyawan[$a['karyawan_id'] ?? $a['usulan'] ?? $a['bentrok'] ?? 0] ?? null;
            $a['resign'] = $a['aktif'] && $orang && ! $orang['bekerja'];
        }
        unset($a);

        return ['sistem' => $ringkas, 'akun' => $akun, 'karyawan' => $karyawan];
    }

    /**
     * Usulan email akun: email kerja; bila kosong, email pribadi. Alamat yang
     * juga tercatat pada orang lain tidak diusulkan, hanya dilaporkan.
     */
    private function usulanEmail(array &$karyawan): void
    {
        $pemilik = [];
        foreach ($karyawan as $id => $k) {
            foreach (['email_akun', 'email_kerja', 'email', 'email_login'] as $kolom) {
                if (($e = UsulanTautan::rapi($k[$kolom])) !== '') $pemilik[$e][$id] = $k['nama'];
            }
        }
        foreach ($karyawan as $id => &$k) {
            $k['email_usulan'] = $k['email_asal'] = $k['email_bentrok'] = null;
            if (! $k['bekerja'] || UsulanTautan::rapi($k['email_akun']) !== '') continue;
            $kerja = UsulanTautan::rapi($k['email_kerja']);
            $e     = $kerja !== '' ? $kerja : UsulanTautan::rapi($k['email']);
            if ($e === '' || strlen($e) > 150 || ! filter_var($e, FILTER_VALIDATE_EMAIL)) continue;
            if ($lain = array_diff_key($pemilik[$e], [$id => 1])) {
                $k['email_bentrok'] = $e . ' juga milik ' . implode(', ', $lain);
                continue;
            }
            $k['email_usulan'] = $e;
            $k['email_asal']   = $kerja !== '' ? 'kerja' : 'pribadi';
        }
    }

    /** Alamat yang boleh dipilih jadi email akun: alamat => dari mana. $akunnya = akun yang sudah tertaut ke orang ini. */
    public static function pilihanEmail(array $k, array $akunnya): array
    {
        $asal = [[$k['email_kerja'], 'Email kerja'], [$k['email'], 'Email pribadi'], [$k['email_login'], 'Login One WBL']];
        foreach ($akunnya as $a) $asal[] = [$a['email'], self::SISTEM[$a['sistem']]];
        $asal[] = [$k['email_akun'], 'Dipakai sekarang'];
        $hasil = [];
        foreach ($asal as [$e, $dari]) {
            $e = UsulanTautan::rapi($e);
            if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)) $hasil[$e][] = $dari;
        }

        return array_map(static fn ($d) => implode(', ', array_unique($d)), $hasil);
    }

    /**
     * Gedung akun OpsJobs → usulan gedung tugas, atau null.
     *
     * ["*"] tidak pernah jadi usulan: di sana itu bawaan peran (Super Admin),
     * bukan keterangan tempat bertugas. "Semua gedung" harus dipilih orang.
     *
     * @return list<string>|null
     */
    public static function usulanGedung(array $akunnya, array $kodeSah): ?array
    {
        foreach ($akunnya as $a) {
            if ($a['sistem'] !== 'opsjobs') continue;
            $kode = GedungTugas::baca($a['gedung']) ?? [];
            if (in_array(GedungTugas::SEMUA, $kode, true)) return null;

            return array_values(array_intersect($kodeSah, $kode)) ?: null;
        }

        return null;
    }

    /** Akun yang ikut "setujui semua" untuk satu cara ('email' atau 'nama'), di satu sistem atau semuanya (''). */
    public static function daftarUsulan(array $akun, string $cara, string $sistem = ''): array
    {
        return array_values(array_filter($akun, static fn ($a) => $a['usulan'] !== null && $a['cara'] === $cara && ($sistem === '' || $a['sistem'] === $sistem)));
    }

    /** Karyawan yang ikut "setujui semua usulan email". */
    public static function daftarEmail(array $karyawan): array
    {
        return array_values(array_filter($karyawan, static fn ($k) => $k['email_usulan'] !== null));
    }

    /**
     * Sidik daftar usulan. "Setujui semua" hanya jalan bila sidiknya masih sama
     * dengan yang tampil di layar, jadi yang disetujui persis yang dilihat.
     */
    public static function sidik(array $usulan): string
    {
        $isi = array_map(static fn ($u) => isset($u['akun_id']) ? [$u['sistem'], (int) $u['akun_id'], (int) $u['usulan']] : [(int) $u['id'], $u['email_usulan']], $usulan);
        sort($isi);

        return hash('sha256', json_encode($isi));
    }

    public static function sebutAkun(array $a): string
    {
        $nama = trim((string) ($a['nama'] ?? '')) ?: 'Akun ' . $a['akun_id'];
        $id   = trim((string) ($a['email'] ?? '')) ?: trim((string) ($a['nama_pengguna'] ?? ''));

        return $id !== '' && $id !== $nama ? $nama . ' (' . $id . ')' : $nama;
    }

    // ── Bantu ───────────────────────────────────────────────────────

    private function keadaan(string $s): array
    {
        return $this->db->table('integrasi_sistem')->where('sistem', $s)->get()->getRowArray()
            ?? ['sistem' => $s, 'ditarik_pada' => null, 'tarik_lagi_pada' => null, 'kirim_gagal' => 0, 'kirim_lagi_pada' => null,
                'gagal_sejak' => null, 'diberitahu_pada' => null, 'error' => null];
    }

    private function simpanKeadaan(array $k): void
    {
        $ada = $this->db->table('integrasi_sistem')->where('sistem', $k['sistem'])->countAllResults() > 0;
        if ($ada) $this->db->table('integrasi_sistem')->where('sistem', $k['sistem'])->update($k);
        else $this->db->table('integrasi_sistem')->insert($k);
    }

    private function tiba(?string $w): bool
    {
        return $w === null || strtotime($w) <= $this->sekarang + self::TOLERANSI;
    }

    private static function teks(mixed $v, int $maks): ?string
    {
        $v = is_scalar($v) ? trim((string) $v) : '';

        return $v === '' ? null : mb_substr($v, 0, $maks);
    }

    private function waktu(int $geser = 0): string
    {
        return date('Y-m-d H:i:s', $this->sekarang + $geser);
    }
}

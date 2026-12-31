<?php

namespace App\Libraries;

/**
 * Selisih akun tertaut dengan data One WBL: apa yang berubah pada tiap akun
 * bila sistemnya dinyalakan. Hanya membandingkan; tidak mengubah sistem mana pun.
 *
 * Satu isi selisih:
 *   isi    — nama, email, departemen, gedung, status
 *   kurang — data di One WBL belum diisi; tidak bisa ditandai, harus dilengkapi
 *
 * Penyetuju lama dan daftar menu tidak ada di sini karena sistem lain belum
 * mengirimkannya; yang tampil hanya atasan menurut One WBL.
 */
class SelisihIntegrasi
{
    public const ISI = ['nama' => 'Nama', 'email' => 'Email login', 'departemen' => 'Departemen', 'gedung' => 'Gedung', 'status' => 'Status'];

    /** Hanya OpsJobs yang membatasi data menurut gedung. */
    private const PAKAI_GEDUNG = ['opsjobs'];

    public function __construct(private $db)
    {
    }

    /**
     * Semua akun aktif yang tertaut ke karyawan, beserta selisihnya.
     *
     * @param array<string,string> $namaGedung kode => nama
     * @param array|null           $data       hasil PenautanIntegrasi::muat() bila sudah ada
     *
     * @return list<array{sistem:string,akun_id:int,akun:array,karyawan:array,atasan:?array,selisih:list<array>,kurang:bool,
     *                    sidik:string,diperiksa:?array,keadaan:string}> keadaan: sama, kurang, belum, sudah
     */
    public function muat(array $namaGedung, ?array $data = null): array
    {
        $data ??= (new PenautanIntegrasi($this->db))->muat();
        $orang  = $this->struktur();
        $tanda  = [];
        foreach ($this->db->table('integrasi_selisih s')->select('s.*, u.name AS oleh')->join('users u', 'u.id = s.diperiksa_oleh', 'left')
            ->get()->getResultArray() as $t) $tanda[$t['sistem']][(int) $t['akun_id']] = $t;

        $hasil = [];
        foreach ($data['akun'] as $a) {
            $k = $data['karyawan'][$a['karyawan_id'] ?? 0] ?? null;
            if (! $k || ! $a['aktif']) continue;
            $id = (int) $a['karyawan_id'];
            $k['divisi'] = $orang[$id]['divisi'] ?? null;
            $atasan  = self::atasan($id, $orang);
            $selisih = self::banding($a, $k, $namaGedung);
            $sidik   = self::sidik($id, $selisih, $k, $atasan);
            $t       = $tanda[$a['sistem']][(int) $a['akun_id']] ?? null;
            $periksa = $t && hash_equals($t['sidik'], $sidik) ? $t : null;
            $kurang  = in_array(true, array_column($selisih, 'kurang'), true);
            $hasil[] = [
                'sistem' => $a['sistem'], 'akun_id' => (int) $a['akun_id'], 'akun' => $a, 'karyawan' => $k, 'atasan' => $atasan,
                'selisih' => $selisih, 'kurang' => $kurang, 'sidik' => $sidik, 'diperiksa' => $periksa,
                'keadaan' => ! $selisih ? 'sama' : ($kurang ? 'kurang' : ($periksa ? 'sudah' : 'belum')),
            ];
        }
        usort($hasil, static fn ($x, $y) => [mb_strtolower($x['karyawan']['nama']), $x['sistem']] <=> [mb_strtolower($y['karyawan']['nama']), $y['sistem']]);

        return $hasil;
    }

    /** @return list<array{isi:string,lama:string,baru:string,dampak:string,kurang:bool}> */
    public static function banding(array $a, array $k, array $namaGedung): array
    {
        $out  = [];
        $beda = static function (string $isi, ?string $lama, ?string $baru, string $dampak, bool $kurang = false) use (&$out) {
            $out[] = ['isi' => $isi, 'lama' => (string) $lama !== '' ? (string) $lama : 'Kosong', 'baru' => (string) $baru, 'dampak' => $dampak, 'kurang' => $kurang];
        };
        if (! $k['bekerja']) {
            $beda('status', 'Akun aktif', $k['status'] === 'pensiun' ? 'Pensiun' : 'Resign', 'Akun ini harus ditutup.');

            return $out;
        }

        $kunci = static fn (?string $v) => PadananIntegrasi::kunci($v);
        if ($kunci($a['nama']) !== $kunci($k['nama'])) $beda('nama', $a['nama'], $k['nama'], 'Nama yang tampil berganti.');

        $login = trim((string) $a['email']) !== '' ? $a['email'] : $a['nama_pengguna'];
        $email = UsulanTautan::rapi($k['email_akun']);
        if ($email === '') $beda('email', $login, 'Belum diisi', 'Isi email akunnya di Penautan Akun.', true);
        elseif (UsulanTautan::rapi($login) !== $email) $beda('email', $login, $email, 'Login berganti ke email ini.');

        // GM dan deputy langsung di bawah divisi; direksi tidak punya keduanya. Itu bukan data yang kurang.
        $dept = trim((string) $k['departemen']) ?: trim((string) ($k['divisi'] ?? ''));
        if ($dept === '') {
            if ($kunci($a['departemen']) !== '') $beda('departemen', $a['departemen'], 'Tanpa departemen', 'Tidak lagi terikat satu departemen.');
        } elseif ($kunci($a['departemen']) !== $kunci($dept)) $beda('departemen', $a['departemen'], $dept, 'Menu dan data mengikuti departemen baru.');

        if (in_array($a['sistem'], self::PAKAI_GEDUNG, true)) {
            $lama = GedungTugas::baca($a['gedung']) ?? [];
            $baru = GedungTugas::baca($k['gedung_tugas']);
            $teks = static fn (array $g) => GedungTugas::label($g ? json_encode($g) : null, $namaGedung);
            if ($baru === null) $beda('gedung', $teks($lama), GedungTugas::BELUM, 'Isi gedung tugasnya di Penautan Akun.', true);
            elseif (array_diff($lama, $baru) || array_diff($baru, $lama)) $beda('gedung', $teks($lama), $teks($baru), self::dampakGedung($lama, $baru, $namaGedung));
        }

        return $out;
    }

    private static function dampakGedung(array $lama, array $baru, array $nama): string
    {
        $semua = [GedungTugas::SEMUA];
        if ($baru === $semua) return 'Bisa melihat data semua gedung.';
        $sebut = static fn (array $g) => implode(', ', array_map(static fn ($k) => $nama[$k] ?? $k, $g));
        if ($lama === $semua) return 'Hanya bisa melihat data ' . $sebut($baru) . '.';
        $teks = [];
        if ($t = array_diff($baru, $lama)) $teks[] = 'Bertambah: ' . $sebut($t) . '.';
        if ($h = array_diff($lama, $baru)) $teks[] = 'Hilang: ' . $sebut($h) . '.';

        return implode(' ', $teks);
    }

    /** Atasan terdekat yang masih bekerja; yang sudah resign dilewati. */
    public static function atasan(int $id, array $orang): ?array
    {
        $lewat = [$id => true];
        $x = (int) ($orang[$id]['atasan_id'] ?? 0);
        while ($x && isset($orang[$x]) && ! isset($lewat[$x])) {
            if ($orang[$x]['bekerja']) return $orang[$x];
            $lewat[$x] = true;
            $x = (int) $orang[$x]['atasan_id'];
        }

        return null;
    }

    private function struktur(): array
    {
        $orang = [];
        foreach ($this->db->table('employees e')->select('e.id, e.nama, e.jabatan, e.status, e.atasan_id, di.nama AS divisi', false)
            ->join('departments d', 'd.id = e.dept_id', 'left')
            ->join($this->db->prefixTable('divisions') . ' di', 'di.id = COALESCE(d.division_id, e.division_id)', 'left', false)
            ->where('e.uji', 0)->get()->getResultArray() as $o) {
            $o['bekerja'] = in_array($o['status'], \App\Models\EmployeeModel::MASIH_BEKERJA, true);
            $orang[(int) $o['id']] = $o;
        }

        return $orang;
    }

    /** Jabatan dan atasan ikut: keduanya tampil di layar, jadi ikut diperiksa. */
    private static function sidik(int $karyawanId, array $selisih, array $k, ?array $atasan): string
    {
        return hash('sha256', json_encode([$karyawanId, $selisih, $k['jabatan'], $atasan['id'] ?? null]));
    }

    /**
     * Tandai beberapa akun sekaligus. Hanya yang sidiknya masih sama dengan yang dilihat.
     *
     * @param array<string,string> $pilih "sistem:akun_id" => sidik
     *
     * @return array{0:int,1:int} [tersimpan, dilewati]
     */
    public function tandai(array $pilih, array $namaGedung, int $oleh): array
    {
        $jumlah = 0;
        $nama   = [];
        foreach ($this->muat($namaGedung) as $r) {
            $kunci = $r['sistem'] . ':' . $r['akun_id'];
            if ($r['keadaan'] !== 'belum' || ! isset($pilih[$kunci]) || ! hash_equals($r['sidik'], $pilih[$kunci])) continue;
            $isi = ['sidik' => $r['sidik'], 'diperiksa_oleh' => $oleh ?: null, 'diperiksa_pada' => date('Y-m-d H:i:s')];
            $di  = ['sistem' => $r['sistem'], 'akun_id' => $r['akun_id']];
            $ada = $this->db->table('integrasi_selisih')->where($di)->countAllResults() > 0;
            $ok  = $ada ? $this->db->table('integrasi_selisih')->where($di)->update($isi) : $this->db->table('integrasi_selisih')->insert($di + $isi);
            if (! $ok) continue;
            $jumlah++;
            $nama[] = PenautanIntegrasi::SISTEM[$r['sistem']] . ' ' . $r['karyawan']['nama'];
        }
        if ($jumlah) ActivityLog::write('update', 'integrasi_selisih', null, $jumlah . ' selisih diperiksa', ['akun' => $nama]);

        return [$jumlah, count($pilih) - $jumlah];
    }

    public function batalkan(string $sistem, int $akunId): bool
    {
        $di = ['sistem' => $sistem, 'akun_id' => $akunId];
        if (! $this->db->table('integrasi_selisih')->where($di)->countAllResults()) return false;
        $this->db->table('integrasi_selisih')->where($di)->delete();
        ActivityLog::write('delete', 'integrasi_selisih', $sistem . ':' . $akunId, 'Tanda selisih dibatalkan');

        return true;
    }
}

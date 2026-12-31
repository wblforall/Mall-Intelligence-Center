<?php

namespace App\Libraries;

/**
 * Sakelar integrasi per sistem.
 *
 *   mati  — One WBL berhenti mengirim data karyawan dan tautan; salinan terakhir di sana tetap dipakai
 *   uji   — data dikirim, sistem itu tetap memakai cara lama (bawaan)
 *   nyala — sistem itu mengikuti One WBL; terkunci sampai semua syarat lulus
 *
 * Jadwal hanya rencana yang ditampilkan. Tidak ada yang menyala sendiri.
 */
class SakelarIntegrasi
{
    public const STATUS = ['mati' => 'Mati', 'uji' => 'Uji', 'nyala' => 'Nyala'];

    /** Perpindahan yang sah. Dari Mati harus lewat Uji dulu. */
    private const PINDAH = ['mati' => ['uji'], 'uji' => ['mati', 'nyala'], 'nyala' => ['uji']];

    public function __construct(private $db, private ?int $sekarang = null)
    {
        $this->sekarang ??= time();
    }

    public static function status($db, string $sistem): string
    {
        $s = $db->table('integrasi_sakelar')->select('status')->where('sistem', $sistem)->get()->getRowArray()['status'] ?? 'uji';

        return isset(self::STATUS[$s]) ? $s : 'uji';
    }

    /** @return array<string,array{nama:string,status:string,baris:?array,syarat:list<array>,lulus:bool}> */
    public function muat(array $namaGedung): array
    {
        $baris = [];
        foreach ($this->db->table('integrasi_sakelar s')->select('s.*, u.name AS oleh')->join('users u', 'u.id = s.diubah_oleh', 'left')
            ->get()->getResultArray() as $b) $baris[$b['sistem']] = $b;
        $data    = (new PenautanIntegrasi($this->db))->muat();
        $selisih = (new SelisihIntegrasi($this->db))->muat($namaGedung, $data);
        $padanan = (new PadananIntegrasi($this->db))->muat();
        $pantau  = array_column($this->db->table('integrasi_pantau')->get()->getResultArray(), null, 'sistem');

        $out = [];
        foreach (PenautanIntegrasi::SISTEM as $s => $nama) {
            $syarat  = $this->syarat($s, $data, $selisih, $padanan, $pantau[$s] ?? null);
            $out[$s] = ['nama' => $nama, 'status' => self::status($this->db, $s), 'baris' => $baris[$s] ?? null, 'syarat' => $syarat,
                'lulus' => ! in_array(false, array_column($syarat, 'ok'), true)];
        }

        return $out;
    }

    /** @return list<array{ok:bool,teks:string,ket:string,ke:?string}> */
    private function syarat(string $s, array $data, array $selisih, array $padanan, ?array $p): array
    {
        $akun = array_filter($data['akun'], static fn ($a) => $a['sistem'] === $s && $a['aktif']);
        $beda = array_filter($selisih, static fn ($r) => $r['sistem'] === $s);
        $n    = static fn (array $r, callable $f) => count(array_filter($r, $f));
        $isi  = static fn (string $isi) => $n($beda, static fn ($r) => (bool) array_filter($r['selisih'], static fn ($x) => $x['isi'] === $isi && $x['kurang']));

        $segar  = $p && $p['error'] === null && $p['keadaan'] === 'berjalan' && $p['sukses_terakhir'] !== null
            && strtotime($p['sukses_terakhir']) >= $this->sekarang - PantauIntegrasi::BATAS_DETIK;
        $belum  = $n($akun, static fn ($a) => $a['keputusan'] === null);
        $antre  = $data['sistem'][$s]['menunggu'] + $data['sistem'][$s]['ditolak'];
        $nama   = $n($padanan, static fn ($b) => $b['sistem'] === $s && $b['aktif'] > 0 && $b['cara'] === null);
        $email  = $isi('email');
        $gedung = $isi('gedung');
        $periksa = $n($beda, static fn ($r) => $r['keadaan'] === 'belum');
        $tutup  = $n($akun, static fn ($a) => $a['keputusan'] === 'minta_tutup') + $n($beda, static fn ($r) => ! $r['karyawan']['bekerja']);

        $b = static fn (int $jumlah, string $teks, string $kurang, ?string $ke) => ['ok' => $jumlah === 0, 'teks' => $teks, 'ket' => $jumlah ? $jumlah . ' ' . $kurang : '', 'ke' => $ke];
        $hasil = [
            ['ok' => $segar, 'teks' => 'Data karyawan masuk dalam satu jam terakhir', 'ket' => $segar ? '' : 'Lihat Pemantauan', 'ke' => 'integrasi/pemantauan'],
            // Tanpa daftar akun, semua hitungan di bawah nol dan terlihat lulus.
            ['ok' => (bool) $akun, 'teks' => 'Daftar akun sudah ditarik', 'ket' => $akun ? '' : 'Belum ada akun', 'ke' => 'integrasi/penautan-akun'],
            $b($belum, 'Semua akun aktif sudah diputuskan pemiliknya', 'akun belum diputuskan', 'integrasi/penautan-akun?tampil=akun&status=belum&sistem=' . $s),
            $b($antre, 'Semua keputusan sudah diterima sistem ini', 'keputusan belum diterima', 'integrasi/penautan-akun?sistem=' . $s),
            $b($nama, 'Semua departemen lama punya padanan', 'nama belum diputuskan', 'integrasi/padanan?status=belum&sistem=' . $s),
            $b($email, 'Email akun semua pemilik sudah diisi', 'orang belum punya email akun', 'integrasi/selisih?status=kurang&sistem=' . $s),
        ];
        if ($s === 'opsjobs') $hasil[] = $b($gedung, 'Gedung tugas semua pemilik sudah diisi', 'orang belum punya gedung tugas', 'integrasi/selisih?status=kurang&sistem=' . $s);
        $hasil[] = $b($periksa, 'Semua selisih sudah diperiksa', 'akun belum diperiksa', 'integrasi/selisih?status=belum&sistem=' . $s);
        $hasil[] = $b($tutup, 'Akun orang resign dan yang diminta ditutup sudah nonaktif', 'akun masih aktif', 'integrasi/penautan-akun?status=resign&sistem=' . $s);
        $siap = ! empty($p['siap_nyala']);
        $hasil[] = ['ok' => $siap, 'teks' => 'Sistem ini sudah bisa mengikuti One WBL', 'ket' => $siap ? '' : 'Pembaruan sistemnya belum dipasang', 'ke' => null];

        return $hasil;
    }

    /** Pindahkan sakelar. Mengembalikan pesan kesalahan, atau null bila berhasil. */
    public function ubah(string $sistem, string $ke, ?string $alasan, array $namaGedung, int $oleh): ?string
    {
        if (! isset(PenautanIntegrasi::SISTEM[$sistem], self::STATUS[$ke])) return 'Pilihan tidak dikenal.';
        $nama = PenautanIntegrasi::SISTEM[$sistem];
        $dari = self::status($this->db, $sistem);
        if (! in_array($ke, self::PINDAH[$dari], true)) return $nama . ' sekarang ' . self::STATUS[$dari] . ', jadi tidak bisa langsung ' . self::STATUS[$ke] . '. Muat ulang halaman.';
        $alasan = trim(mb_substr((string) $alasan, 0, 255));
        if ($alasan === '' && ($ke === 'mati' || $dari === 'nyala')) return 'Tulis alasannya.';
        if ($ke === 'nyala' && ! $this->muat($namaGedung)[$sistem]['lulus']) return 'Syarat ' . $nama . ' belum lulus semua, jadi belum bisa dinyalakan.';

        $isi = ['status' => $ke, 'alasan' => $alasan !== '' ? $alasan : null, 'diubah_oleh' => $oleh ?: null, 'diubah_pada' => date('Y-m-d H:i:s', $this->sekarang)];
        if (! $this->simpan($sistem, $isi)) return 'Tidak tersimpan. Muat ulang halaman, lalu coba lagi.';
        ActivityLog::captureBefore(['status' => $dari]);
        ActivityLog::captureAfter(['status' => $ke, 'alasan' => $isi['alasan']]);
        ActivityLog::write('update', 'integrasi_sakelar', $sistem, $nama . ': ' . self::STATUS[$dari] . ' ke ' . self::STATUS[$ke]);

        return null;
    }

    /** Satu jadwal untuk ketiganya: pergantiannya memang pada jam yang sama. '' = hapus jadwal. */
    public function jadwalkan(string $waktu, int $oleh): ?string
    {
        $jadwal = null;
        if ($waktu !== '') {
            $t = \DateTime::createFromFormat('!Y-m-d\TH:i', $waktu);
            if (! $t || $t->format('Y-m-d\TH:i') !== $waktu) return 'Tanggal dan jamnya tidak terbaca.';
            if ($t->getTimestamp() <= $this->sekarang) return 'Pilih waktu yang belum lewat.';
            $jadwal = $t->format('Y-m-d H:i:s');
        }
        foreach (array_keys(PenautanIntegrasi::SISTEM) as $s) {
            if (! $this->simpan($s, ['jadwal' => $jadwal])) return 'Tidak tersimpan. Coba lagi.';
        }
        ActivityLog::write('update', 'integrasi_sakelar', null, $jadwal ? 'Rencana pergantian: ' . date('d/m/Y H.i', strtotime($jadwal)) : 'Rencana pergantian dihapus');

        return null;
    }

    private function simpan(string $sistem, array $isi): bool
    {
        $t = $this->db->table('integrasi_sakelar');

        return (bool) ($t->where('sistem', $sistem)->countAllResults() ? $t->where('sistem', $sistem)->update($isi) : $t->insert(['sistem' => $sistem] + $isi));
    }
}

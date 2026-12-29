<?php

namespace App\Libraries;

use App\Models\EmployeeModel;

/**
 * Laporan "Data Kurang": data karyawan yang harus dilengkapi sebelum dipakai
 * bersama oleh OpsJobs, FlowStore, dan e-Sign (integrasi 4 sistem, tahap 0).
 *
 * Hanya karyawan yang masih bekerja (aktif, cuti panjang) dan bukan data uji.
 * NIK dan email ganda dibandingkan juga dengan yang sudah resign.
 */
class DataKurang
{
    /** jenis => [label, ikon] — urutan ini dipakai kartu, badge, dan ekspor. */
    public const JENIS = [
        'email_akun'  => ['Email akun kosong', 'bi-envelope-x'],
        'email_beda'  => ['Email pribadi dan kerja berbeda', 'bi-envelope-exclamation'],
        'email_ganda' => ['Email dipakai orang lain', 'bi-people'],
        'nik'         => ['NIK kosong atau tidak wajar', 'bi-person-badge'],
        'nik_ganda'   => ['NIK ganda', 'bi-files'],
        'atasan'      => ['Tanpa atasan', 'bi-diagram-2'],
        'departemen'  => ['Tanpa departemen', 'bi-building-x'],
        'jabatan'     => ['Tanpa jabatan', 'bi-briefcase'],
        'gedung'      => ['Gedung tugas belum ditentukan', 'bi-geo-alt'],
    ];

    /** Semua karyawan bukan data uji, bahan untuk periksa(). */
    public static function ambil($db): array
    {
        return $db->table('employees e')
            ->select('e.id, e.nik, e.nama, e.status, e.email, e.email_kerja, e.email_akun, e.gedung_tugas,
                      e.dept_id, d.name AS departemen, e.jabatan_id, e.jabatan, j.grade AS level,
                      j.dept_id AS jabatan_dept_id, a.id AS atasan_id, u.email AS akun_email, u.is_active AS akun_aktif', false)
            ->join('departments d', 'd.id = e.dept_id', 'left')
            ->join('jabatans j', 'j.id = e.jabatan_id', 'left')
            ->join('employees a', 'a.id = e.atasan_id', 'left')
            ->join('users u', 'u.id = e.user_id', 'left')
            ->where('e.uji', 0)
            ->orderBy('e.nama')
            ->get()->getResultArray();
    }

    /**
     * Karyawan yang masih bekerja dan datanya kurang, ditambah kunci `kurang`
     * (jenis => keterangan). Yang punya akun One WBL didahulukan.
     */
    public static function periksa(array $semua): array
    {
        $nik = $email = [];
        foreach ($semua as $r) {
            if (self::nikWajar($r['nik'])) $nik[self::kunciNik($r['nik'])][(int) $r['id']] = $r;
            foreach (self::daftarEmail($r) as $e) $email[$e][(int) $r['id']] = $r;
        }

        $hasil = [];
        foreach ($semua as $r) {
            if (! in_array($r['status'], EmployeeModel::MASIH_BEKERJA, true)) continue;
            $id     = (int) $r['id'];
            $kurang = [];

            if (self::rapi($r['email_akun']) === '') {
                $kurang['email_akun'] = 'Belum diisi';
                $pribadi = self::rapi($r['email']);
                $kerja   = self::rapi($r['email_kerja']);
                // Setelah email akun terisi, perbedaan ini sudah diputuskan.
                if ($pribadi !== '' && $kerja !== '' && $pribadi !== $kerja) {
                    $kurang['email_beda'] = 'Pribadi ' . $pribadi . ', kerja ' . $kerja;
                }
            }

            $sama = [];
            foreach (self::daftarEmail($r) as $e) {
                foreach (array_diff_key($email[$e], [$id => 1]) as $lain) $sama[] = $e . ' juga milik ' . self::sebut($lain);
            }
            if ($sama) $kurang['email_ganda'] = implode('; ', $sama);

            if (! self::nikWajar($r['nik'])) {
                $kurang['nik'] = self::rapi($r['nik']) === '' ? 'Belum diisi' : 'Tertulis ' . trim($r['nik']);
            } elseif ($lain = array_diff_key($nik[self::kunciNik($r['nik'])], [$id => 1])) {
                $kurang['nik_ganda'] = 'Sama dengan ' . implode(', ', array_map([self::class, 'sebut'], $lain));
            }

            if (empty($r['atasan_id']) && (int) $r['level'] !== 1) $kurang['atasan'] = 'Belum dipilih';
            // Jabatan setingkat divisi atau direksi memang tidak punya departemen.
            $tanpaDept = ! empty($r['jabatan_id']) && empty($r['jabatan_dept_id']);
            if (empty($r['dept_id']) && ! $tanpaDept) $kurang['departemen'] = 'Belum dipilih';
            if (empty($r['jabatan_id'])) {
                $kurang['jabatan'] = self::rapi($r['jabatan']) === '' ? 'Belum dipilih' : 'Tertulis "' . trim($r['jabatan']) . '", belum dipilih dari daftar';
            }
            if (GedungTugas::baca($r['gedung_tugas']) === null) $kurang['gedung'] = GedungTugas::BELUM;

            if ($kurang) {
                $r['kurang'] = array_replace(array_intersect_key(self::JENIS, $kurang), $kurang);   // urut seperti JENIS
                $hasil[] = $r;
            }
        }

        usort($hasil, static fn ($a, $b) => [self::bobotAkun($a), $a['departemen'] ?? '', $a['nama']]
            <=> [self::bobotAkun($b), $b['departemen'] ?? '', $b['nama']]);

        return $hasil;
    }

    /** jenis => ['jumlah' => n, 'berakun' => n yang punya akun One WBL] */
    public static function ringkas(array $baris): array
    {
        $out = array_fill_keys(array_keys(self::JENIS), ['jumlah' => 0, 'berakun' => 0]);
        foreach ($baris as $r) {
            foreach (array_keys($r['kurang']) as $j) {
                $out[$j]['jumlah']++;
                if (self::punyaAkun($r)) $out[$j]['berakun']++;
            }
        }

        return $out;
    }

    public static function punyaAkun(array $r): bool
    {
        return ! empty($r['akun_email']);
    }

    public static function labelAkun(array $r): string
    {
        if (! self::punyaAkun($r)) return 'Belum ada';

        return $r['akun_email'] . ((int) $r['akun_aktif'] ? '' : ' (nonaktif)');
    }

    /** Lembar kerja untuk SimpleXlsx. */
    public static function lembar(array $baris, array $ringkas, array $gedung, callable $labelDept): array
    {
        $r1 = [['Yang kurang', 'Jumlah karyawan', 'Punya akun One WBL']];
        foreach (self::JENIS as $j => [$label]) $r1[] = [$label, $ringkas[$j]['jumlah'], $ringkas[$j]['berakun']];

        $r2 = [['No', 'ID', 'NIK', 'Nama', 'Departemen', 'Jabatan', 'Status', 'Akun One WBL', 'Email Pribadi',
            'Email Kerja', 'Email Akun', 'Gedung Tugas', 'Yang Kurang', 'Keterangan']];
        foreach ($baris as $i => $r) {
            $ket = [];
            foreach ($r['kurang'] as $j => $isi) $ket[] = self::JENIS[$j][0] . ': ' . $isi;
            $r2[] = [$i + 1, (int) $r['id'], (string) $r['nik'], $r['nama'], $labelDept($r), (string) $r['jabatan'],
                str_replace('_', ' ', $r['status']), self::labelAkun($r), (string) $r['email'], (string) $r['email_kerja'],
                (string) $r['email_akun'], GedungTugas::label($r['gedung_tugas'], $gedung),
                implode(', ', array_map(static fn ($j) => self::JENIS[$j][0], array_keys($r['kurang']))), implode("; ", $ket)];
        }

        return [['name' => 'Ringkasan', 'rows' => $r1], ['name' => 'Daftar', 'rows' => $r2]];
    }

    /** NIK wajar: minimal 4 karakter dan bukan satu angka yang diulang ("1", "00000000"). */
    public static function nikWajar(?string $nik): bool
    {
        $nik = trim((string) $nik);

        return strlen($nik) >= 4 && ! preg_match('/^(.)\1*\z/', $nik);
    }

    /** "0012345" dan "12345 " dianggap NIK yang sama. */
    private static function kunciNik(string $nik): string
    {
        return ltrim(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $nik)), '0');
    }

    /** @return list<string> alamat email karyawan ini, tanpa pengulangan */
    private static function daftarEmail(array $r): array
    {
        $e = array_map([self::class, 'rapi'], [$r['email_akun'], $r['email'], $r['email_kerja']]);

        return array_values(array_unique(array_filter($e, static fn ($v) => $v !== '')));
    }

    private static function rapi(?string $v): string
    {
        return strtolower(trim((string) $v));
    }

    private static function sebut(array $r): string
    {
        return $r['nama'] . (in_array($r['status'], EmployeeModel::MASIH_BEKERJA, true) ? '' : ' (' . $r['status'] . ')');
    }

    private static function bobotAkun(array $r): int
    {
        return self::punyaAkun($r) ? ((int) $r['akun_aktif'] ? 0 : 1) : 2;
    }
}

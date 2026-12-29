<?php

namespace App\Libraries;

/**
 * Mencari pemilik akun untuk SATU sistem. Hanya mengusulkan, tidak menulis.
 *
 *   email — email akun sama dengan email karyawan mana pun (usulan kuat)
 *   nama  — nama sama persis dan tunggal
 *   saran — nama mirip atau tidak tunggal; hanya boleh disetujui satu per satu
 */
class UsulanTautan
{
    private const MAKS_SARAN = 3;

    /**
     * @param array $akun      akun yang belum diputuskan
     * @param array $karyawan  id => baris (tanpa data uji; yang resign ikut, supaya akunnya ketahuan)
     * @param array $terpakai  karyawan_id yang sudah punya akun di sistem ini => true
     *
     * @return array<int,array{usulan:?int,cara:?string,saran:list<int>,bentrok:?int}> akun_id => hasil
     */
    public static function cari(array $akun, array $karyawan, array $terpakai): array
    {
        $email = $nama = $kata = [];
        foreach ($karyawan as $id => $k) {
            foreach (array_unique(array_filter([self::rapi($k['email_akun']), self::rapi($k['email']), self::rapi($k['email_kerja'])])) as $e) {
                $email[$e][] = $id;
            }
            $n = self::nama($k['nama']);
            $nama[$n][] = $id;
            $kata[$id]  = explode(' ', $n);
        }

        $hasil = $klaim = [];
        foreach ($akun as $a) {
            $aid = (int) $a['akun_id'];
            $hasil[$aid] = ['usulan' => null, 'cara' => null, 'saran' => [], 'bentrok' => null];

            $e = $email[self::rapi($a['email'])] ?? $email[self::rapi($a['nama_pengguna'])] ?? [];
            $n = $nama[self::nama($a['nama'])] ?? [];
            if (count($e) === 1)     $klaim[$e[0]][] = ['akun' => $aid, 'cara' => 'email', 'bobot' => (int) $a['aktif'] * 2 + 1];
            elseif (count($e) > 1)   $hasil[$aid]['saran'] = $e;
            elseif (count($n) === 1) $klaim[$n[0]][] = ['akun' => $aid, 'cara' => 'nama', 'bobot' => (int) $a['aktif'] * 2];
            elseif (count($n) > 1)   $hasil[$aid]['saran'] = $n;
            else                     $hasil[$aid]['saran'] = self::mirip($a, $karyawan, $kata, $terpakai);
        }

        // Satu karyawan satu akun per sistem: akun aktif menang atas nonaktif, email atas nama.
        foreach ($klaim as $kid => $daftar) {
            if (isset($terpakai[$kid])) {
                foreach ($daftar as $d) $hasil[$d['akun']]['bentrok'] = $kid;
                continue;
            }
            usort($daftar, static fn ($x, $y) => $y['bobot'] <=> $x['bobot']);
            $seri = isset($daftar[1]) && $daftar[1]['bobot'] === $daftar[0]['bobot'];
            foreach ($daftar as $i => $d) {
                if ($i === 0 && ! $seri) {
                    $hasil[$d['akun']]['usulan'] = $kid;
                    $hasil[$d['akun']]['cara']   = $d['cara'];
                } else {
                    $hasil[$d['akun']]['saran'] = [$kid];
                }
            }
        }

        foreach ($hasil as &$h) {
            $h['saran'] = array_slice(array_values(array_filter($h['saran'], static fn ($id) => ! isset($terpakai[$id]))), 0, self::MAKS_SARAN);
        }

        return $hasil;
    }

    /** Semua kata nama yang lebih pendek ada di nama yang lebih panjang ("Budi S" ~ "Budi Santoso"), atau ejaannya hampir sama. */
    private static function mirip(array $akun, array $karyawan, array $kata, array $terpakai): array
    {
        $n = self::nama($akun['nama']);
        if (strlen($n) < 3) return [];
        $punya = explode(' ', $n);
        $dept  = self::nama($akun['departemen']);

        $nilai = [];
        foreach ($karyawan as $id => $k) {
            if (isset($terpakai[$id])) continue;
            [$pendek, $panjang] = count($punya) <= count($kata[$id]) ? [$punya, $kata[$id]] : [$kata[$id], $punya];
            $cocok = $utuh = 0;
            foreach ($pendek as $p) {
                foreach ($panjang as $i => $q) {
                    if ($p !== $q && ! ((strlen($p) === 1 || strlen($q) === 1) && substr($p, 0, 1) === substr($q, 0, 1))) continue;
                    $cocok++;
                    if ($p === $q && strlen($p) >= 3) $utuh++;
                    unset($panjang[$i]);
                    break;
                }
            }
            similar_text($n, implode(' ', $kata[$id]), $persen);
            if (! ($cocok === count($pendek) && $utuh > 0) && $persen < 85) continue;
            $sama = $dept !== '' && $dept === self::nama($k['departemen'] ?? '');
            $nilai[$id] = $utuh * 100 + ($sama ? 50 : 0) + $persen / 10;
        }
        if (! $nilai) return [];
        arsort($nilai);
        // Nama satu kata yang umum cocok dengan belasan orang: menyebut tiga di antaranya menyesatkan.
        $batas = floor(max($nilai) / 50) * 50;
        $seri  = count(array_filter($nilai, static fn ($v) => $v >= $batas));

        return $seri > self::MAKS_SARAN ? [] : array_keys($nilai);
    }

    public static function rapi(?string $v): string
    {
        return strtolower(trim((string) $v));
    }

    public static function nama(?string $v): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower((string) $v)));
    }
}

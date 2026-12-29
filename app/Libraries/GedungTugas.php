<?php

namespace App\Libraries;

/**
 * Gedung tugas karyawan (`employees.gedung_tugas`).
 *
 * Tiga keadaan yang tidak boleh tertukar:
 *   NULL            → belum ditentukan (bukan semua gedung)
 *   ["*"]           → semua gedung, dipilih dengan sengaja
 *   ["EWALK", ...]  → daftar kode gedung
 */
class GedungTugas
{
    public const SEMUA = '*';

    public const BELUM = 'Belum ditentukan';

    /** @return array<string,string> kode => nama, menurut urutan. Yang nonaktif ikut bila diminta. */
    public static function daftar(bool $denganNonaktif = false): array
    {
        $q = db_connect()->table('gedung_referensi')->orderBy('urutan')->orderBy('nama');
        if (! $denganNonaktif) $q->where('aktif', 1);

        return array_column($q->get()->getResultArray(), 'nama', 'kode');
    }

    /** Kode dari form yang tidak dikenal (kosong bila semuanya sah). */
    public static function takDikenal(mixed $pilihan, array $kodeSah): array
    {
        return array_values(array_diff(self::bersih($pilihan), $kodeSah, [self::SEMUA]));
    }

    /**
     * Pilihan dari form → isi kolom. Urutan mengikuti $kodeSah (E-Walk dulu),
     * jadi pilihan yang sama selalu menghasilkan tulisan yang sama.
     */
    public static function tulis(mixed $pilihan, array $kodeSah): ?string
    {
        $kode = self::bersih($pilihan);
        if (in_array(self::SEMUA, $kode, true)) return json_encode([self::SEMUA]);
        $kode = array_values(array_intersect($kodeSah, $kode));

        return $kode ? json_encode($kode) : null;
    }

    /** Isi kolom → daftar kode, atau null bila belum ditentukan / tidak terbaca. */
    public static function baca(?string $isi): ?array
    {
        $kode = self::bersih(json_decode((string) $isi, true));
        if (in_array(self::SEMUA, $kode, true)) return [self::SEMUA];

        return $kode ?: null;
    }

    /** Teks untuk layar dan ekspor. */
    public static function label(?string $isi, array $nama): string
    {
        $kode = self::baca($isi);
        if ($kode === null) return self::BELUM;
        if ($kode === [self::SEMUA]) return 'Semua gedung';

        return implode(', ', array_map(static fn ($k) => $nama[$k] ?? $k, $kode));
    }

    /** @return list<string> */
    private static function bersih(mixed $v): array
    {
        if (! is_array($v)) return [];
        $v = array_map(static fn ($k) => is_string($k) ? strtoupper(trim($k)) : '', $v);

        return array_values(array_unique(array_filter($v, static fn ($k) => $k !== '')));
    }
}

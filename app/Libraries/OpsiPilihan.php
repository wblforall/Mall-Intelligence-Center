<?php

namespace App\Libraries;

/**
 * Opsi <select> untuk kolom teks bebas yang punya daftar pilihan baku
 * (Agama, Status Kontrak, Project, Status Pernikahan, ...).
 *
 * Data karyawan banyak yang berasal dari impor Excel / persetujuan ESS,
 * sehingga nilainya tidak selalu persis sama dengan pilihan ("KRISTEN" vs
 * "Kristen", "Tetap", "PKWT"). Tanpa penanganan ini <select> jatuh ke "—" dan
 * menekan Simpan diam-diam MENGHAPUS nilai lama.
 *
 * Aturan:
 *  - cocok tanpa beda huruf besar/kecil → pilihan itu terpilih, tetapi
 *    value-nya tetap nilai tersimpan apa adanya (data asli tidak berubah);
 *  - tidak ada di daftar → ditambahkan sebagai opsi terpilih di akhir.
 */
class OpsiPilihan
{
    /**
     * @param list<string> $pilihan
     *
     * @return list<array{value:string,label:string,selected:bool}>
     */
    public static function opsi(array $pilihan, ?string $nilai): array
    {
        $nilai  = (string) $nilai;
        $kunci  = mb_strtolower(trim($nilai));
        $ketemu = false;
        $hasil  = [];

        foreach ($pilihan as $p) {
            $cocok = $kunci !== '' && ! $ketemu && mb_strtolower(trim($p)) === $kunci;
            if ($cocok) {
                $ketemu = true;
            }
            $hasil[] = ['value' => $cocok ? $nilai : $p, 'label' => $p, 'selected' => $cocok];
        }

        if (trim($nilai) !== '' && ! $ketemu) {
            $hasil[] = ['value' => $nilai, 'label' => $nilai, 'selected' => true];
        }

        return $hasil;
    }

    /** Render <option> (tanpa opsi kosong "—"). */
    public static function html(array $pilihan, ?string $nilai): string
    {
        $out = '';
        foreach (self::opsi($pilihan, $nilai) as $o) {
            $out .= '<option value="' . esc($o['value'], 'attr') . '"' . ($o['selected'] ? ' selected' : '') . '>'
                . esc($o['label']) . '</option>';
        }

        return $out;
    }
}

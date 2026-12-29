<?php

namespace App\Libraries;

/**
 * Padanan departemen lama tiap sistem → departemen One WBL.
 *
 * Nama lama diambil dari daftar akun (integrasi_akun) ditambah nama yang sudah
 * tersimpan di integrasi_padanan — nama tanpa akun hanya dikenal dari sana.
 * Yang tersimpan hanya keputusannya; nama dan akses di sistem lain tidak berubah.
 */
class PadananIntegrasi
{
    public const CARA = [
        'departemen' => 'Pindah ke satu departemen',
        'orang'      => 'Ikut departemen tiap orang',
        'tetap'      => 'Tidak diubah',
    ];

    public function __construct(private $db)
    {
    }

    /** Pembanding nama: huruf besar-kecil dan spasi ganda tidak membedakan. */
    public static function kunci(?string $nama): string
    {
        return mb_strtoupper(trim((string) preg_replace('/\s+/u', ' ', (string) $nama)));
    }

    /**
     * Semua nama lama beserta isi akunnya dan keputusannya.
     *
     * @return list<array{sistem:string,nama:string,aktif:int,nonaktif:int,pemilik:array<int,int>,tanpa_dept:int,bukan:int,belum:int,
     *                    cara:?string,dept_id:?int,catatan:?string,hilang:bool}>
     */
    public function muat(): array
    {
        $dept = $this->departemen();
        $baris = [];
        $kosong = static fn (string $s, string $n) => ['sistem' => $s, 'nama' => $n, 'aktif' => 0, 'nonaktif' => 0, 'pemilik' => [], 'tanpa_dept' => 0,
            'bukan' => 0, 'belum' => 0, 'cara' => null, 'dept_id' => null, 'catatan' => null, 'hilang' => false];

        foreach ($this->db->table('integrasi_padanan')->get()->getResultArray() as $p) {
            if (! isset(PenautanIntegrasi::SISTEM[$p['sistem']])) continue;
            $id = $p['dept_id'] !== null ? (int) $p['dept_id'] : null;
            $hilang = $p['cara'] === 'departemen' && ! isset($dept[$id]);
            $baris[$p['sistem'] . '|' . self::kunci($p['nama_lama'])] = [
                'cara' => $hilang ? null : $p['cara'], 'dept_id' => $hilang ? null : $id, 'catatan' => $p['catatan'], 'hilang' => $hilang,
            ] + $kosong($p['sistem'], (string) $p['nama_lama']);
        }
        foreach ($this->db->table('integrasi_akun a')
            ->select('a.sistem, a.departemen, a.aktif, t.keputusan, t.karyawan_id, e.dept_id')
            ->join('integrasi_tautan t', 't.sistem = a.sistem AND t.akun_id = a.akun_id', 'left')
            ->join('employees e', 'e.id = t.karyawan_id', 'left')
            ->where('a.ada', 1)->get()->getResultArray() as $a) {
            if (! isset(PenautanIntegrasi::SISTEM[$a['sistem']])) continue;
            $k = $a['sistem'] . '|' . self::kunci($a['departemen']);
            $baris[$k] ??= $kosong($a['sistem'], trim((string) $a['departemen']));
            if (! (int) $a['aktif']) { $baris[$k]['nonaktif']++; continue; }
            $baris[$k]['aktif']++;
            if ($a['keputusan'] === 'karyawan') {
                $d = (int) $a['dept_id'];
                if (isset($dept[$d])) $baris[$k]['pemilik'][$d] = ($baris[$k]['pemilik'][$d] ?? 0) + 1;
                else $baris[$k]['tanpa_dept']++;
            } elseif ($a['keputusan'] === 'bukan_karyawan') $baris[$k]['bukan']++;
            else $baris[$k]['belum']++;
        }
        foreach ($baris as &$b) arsort($b['pemilik']);
        unset($b);
        $urut = array_flip(array_keys(PenautanIntegrasi::SISTEM));
        usort($baris, static fn ($a, $b) => [$urut[$a['sistem']], $a['nama'] === '' ? 1 : 0, mb_strtolower($a['nama'])]
            <=> [$urut[$b['sistem']], $b['nama'] === '' ? 1 : 0, mb_strtolower($b['nama'])]);

        return $baris;
    }

    /** Departemen tujuan yang sah: semua kecuali data uji. @return array<int,string> */
    public function departemen(): array
    {
        $rows = $this->db->table('departments')->select('id, name')->where('uji', 0)->orderBy('name')->get()->getResultArray();

        return array_column($rows, 'name', 'id');
    }

    /** Simpan satu keputusan ($cara null = batalkan). Mengembalikan pesan kesalahan, atau null bila tersimpan. */
    public function putuskan(string $sistem, string $nama, ?string $cara, ?int $deptId, ?string $catatan, int $oleh): ?string
    {
        if (! isset(PenautanIntegrasi::SISTEM[$sistem]) || ($cara !== null && ! isset(self::CARA[$cara]))) return 'Pilihan tidak dikenal.';
        $baris = null;
        foreach ($this->muat() as $b) {
            if ($b['sistem'] === $sistem && self::kunci($b['nama']) === self::kunci($nama)) { $baris = $b; break; }
        }
        if (! $baris) return 'Nama departemen lama tidak ditemukan. Muat ulang halaman.';
        $dept = $this->departemen();
        if ($cara === 'departemen' && ! isset($dept[(int) $deptId])) return 'Pilih departemen tujuannya.';

        return $this->simpan($sistem, $baris['nama'], $cara, $deptId, $catatan, $oleh, $dept);
    }

    /** Untuk perintah isi awal: nama yang belum punya akun boleh dimasukkan. */
    public function simpan(string $sistem, string $nama, ?string $cara, ?int $deptId, ?string $catatan, int $oleh, ?array $dept = null): ?string
    {
        $dept  ??= $this->departemen();
        $catatan = trim(mb_substr((string) $catatan, 0, 255));
        $baru = [
            'cara' => $cara, 'dept_id' => $cara === 'departemen' ? (int) $deptId : null, 'catatan' => $catatan !== '' ? $catatan : null,
            'diputuskan_oleh' => $oleh ?: null, 'diputuskan_pada' => date('Y-m-d H:i:s'),
        ];
        $lama = null;
        foreach ($this->db->table('integrasi_padanan')->where('sistem', $sistem)->get()->getResultArray() as $r) {
            if (self::kunci($r['nama_lama']) === self::kunci($nama)) { $lama = $r; break; }
        }
        $t  = $this->db->table('integrasi_padanan');
        $ok = $lama ? $t->where('id', $lama['id'])->update($baru) : $t->insert(['sistem' => $sistem, 'nama_lama' => $nama] + $baru);
        if (! $ok) return 'Tidak tersimpan. Muat ulang halaman, lalu coba lagi.';

        $catat = static fn (array $r) => ['cara' => $r['cara'], 'departemen' => $dept[(int) $r['dept_id']] ?? null, 'catatan' => $r['catatan']];
        if ($lama) ActivityLog::captureBefore($catat($lama));
        ActivityLog::captureAfter($catat($baru));
        ActivityLog::write($lama ? 'update' : 'create', 'integrasi_padanan', $sistem . ':' . ($nama ?: '-'),
            PenautanIntegrasi::SISTEM[$sistem] . ' ' . self::sebut($nama) . ': ' . self::hasil($baru, $dept));

        return null;
    }

    public static function sebut(string $nama): string
    {
        return $nama !== '' ? $nama : '(tanpa departemen)';
    }

    /** Hasil keputusan dalam satu kalimat pendek. */
    public static function hasil(array $b, array $dept): string
    {
        return match ($b['cara']) {
            'departemen' => $dept[(int) $b['dept_id']] ?? 'Departemen sudah dihapus',
            null         => 'Belum diputuskan',
            default      => self::CARA[$b['cara']],
        };
    }
}

<?php

namespace App\Libraries;

/**
 * Data karyawan untuk OpsJobs, FlowStore, dan e-Sign: pemeriksaan tanda tangan
 * dan bentuk balasan. Kontrak versi 2 (KONTRAK-DATA-KARYAWAN.md, repo integrasi).
 *
 * Dipisah dari controller supaya aturannya bisa diuji tanpa HTTP.
 */
class KaryawanIntegrasi
{
    public const VERSI = 2;

    public const SISTEM = ['opsjobs', 'flowstore', 'esign'];

    public const JENDELA_DETIK = 300;

    public const KUNCI_MIN = 32;

    /** Jalur yang ditandatangani (tetap, tidak bergantung subfolder/baseURL server). */
    public const JALUR = 'api/integrasi/karyawan';

    public static function tandaTangan(string $kunci, string $sistem, string $waktu, string $nonce): string
    {
        return hash_hmac('sha256', "GET\n" . self::JALUR . "\n{$sistem}\n{$waktu}\n{$nonce}", $kunci);
    }

    /**
     * null = lolos; selain itu sebab penolakan (hanya untuk log, tidak dikirim).
     *
     * @param array{sistem:string,waktu:string,nonce:string,tanda:string,ip:string,aman:bool} $minta
     * @param callable(string):string $pengaturan  nama pengaturan .env → isi ('' bila tidak ada)
     * @param callable(string):bool   $laju        false = melewati batas laju
     * @param callable(string):bool   $nonceBaru   simpan nonce; false = sudah pernah dipakai
     */
    public static function periksa(array $minta, callable $pengaturan, callable $laju, callable $nonceBaru, ?int $sekarang = null): ?string
    {
        $sistem = $minta['sistem'];
        if (! in_array($sistem, self::SISTEM, true)) return 'sistem-tidak-dikenal';

        $kunci = $pengaturan('integrasi.karyawan.kunci.' . $sistem);
        if (strlen($kunci) < self::KUNCI_MIN) return 'kunci-belum-diisi';
        if (! $minta['aman']) return 'bukan-https';

        $izin = array_filter(array_map('trim', explode(',', $pengaturan('integrasi.karyawan.ip.' . $sistem))));
        if (! in_array($minta['ip'], $izin, true)) return 'ip-tidak-diizinkan';
        if (! $laju($sistem)) return 'batas-laju';

        $waktu = $minta['waktu'];
        $nonce = $minta['nonce'];
        $tanda = strtolower($minta['tanda']);
        if (! preg_match('/^\d{1,12}\z/', $waktu) || abs(($sekarang ?? time()) - (int) $waktu) > self::JENDELA_DETIK) return 'waktu';
        if (! preg_match('/^[A-Za-z0-9_-]{16,64}\z/', $nonce)) return 'nonce-format';
        if (! preg_match('/^[0-9a-f]{64}\z/', $tanda)) return 'tanda-format';

        $cocok = false;
        foreach ([$kunci, $pengaturan('integrasi.karyawan.kunci_lama.' . $sistem)] as $k) {
            if (strlen($k) >= self::KUNCI_MIN && hash_equals(self::tandaTangan($k, $sistem, $waktu, $nonce), $tanda)) $cocok = true;
        }
        if (! $cocok) return 'tanda-salah';

        return $nonceBaru($sistem . ':' . $nonce) ? null : 'nonce-terulang';
    }

    /** Baris karyawan (tanpa data uji), sudah berbentuk kontrak. */
    public static function ambil($db): array
    {
        $rows = $db->table('employees e')
            // Divisi mengikuti departemennya; kolom divisi di karyawan hanya untuk yang tanpa departemen.
            ->select('e.id, e.nik, e.nama, e.email_akun, e.status, e.gedung_tugas, e.dept_id, e.jabatan_id,
                      e.created_at, e.updated_at, e.jabatan AS jabatan_teks, j.nama AS jabatan_nama, j.grade AS level,
                      d.name AS departemen, di.id AS divisi_id, di.nama AS divisi, a.id AS atasan_id', false)
            ->join('jabatans j', 'j.id = e.jabatan_id', 'left')
            ->join('departments d', 'd.id = e.dept_id', 'left')
            ->join($db->prefixTable('divisions') . ' di', 'di.id = COALESCE(d.division_id, e.division_id)', 'left', false)
            ->join('employees a', 'a.id = e.atasan_id AND a.uji = 0', 'left')
            ->where('e.uji', 0)
            ->orderBy('e.id')
            ->get()->getResultArray();

        return array_map([self::class, 'bentuk'], $rows);
    }

    public static function bentuk(array $r): array
    {
        $teks  = static fn ($v) => trim((string) $v) !== '' ? trim((string) $v) : null;
        $angka = static fn ($v) => $v !== null ? (int) $v : null;
        $diubah = $r['updated_at'] ?? $r['created_at'] ?? null;

        return [
            'id'            => (int) $r['id'],
            'nik'           => $teks($r['nik']),
            'nama'          => trim((string) $r['nama']),
            'email_akun'    => $r['email_akun'] !== null ? $teks(strtolower($r['email_akun'])) : null,
            'status'        => $r['status'],
            'divisi_id'     => $angka($r['divisi_id']),
            'divisi'        => $teks($r['divisi']),
            'departemen_id' => $angka($r['dept_id']),
            'departemen'    => $teks($r['departemen']),
            'jabatan_id'    => $angka($r['jabatan_id']),
            'jabatan'       => $teks($r['jabatan_nama'] ?? $r['jabatan_teks']),
            'level'         => $angka($r['level']),
            'atasan_id'     => $angka($r['atasan_id']),
            'gedung_tugas'  => GedungTugas::baca($r['gedung_tugas']),
            'diubah'        => $diubah ? date('c', strtotime($diubah)) : null,
        ];
    }

    public static function balasan(array $karyawan, ?int $sekarang = null): array
    {
        return [
            'versi'        => self::VERSI,
            'dibuat'       => date('c', $sekarang ?? time()),
            'jumlah'       => count($karyawan),
            'jumlah_aktif' => count(array_filter($karyawan, static fn ($k) => in_array($k['status'], \App\Models\EmployeeModel::MASIH_BEKERJA, true))),
            'karyawan'     => $karyawan,
        ];
    }
}

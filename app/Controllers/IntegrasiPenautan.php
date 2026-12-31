<?php

namespace App\Controllers;

use App\Libraries\ActivityLog;
use App\Libraries\GedungTugas;
use App\Libraries\PenautanIntegrasi;
use App\Libraries\UsulanTautan;
use App\Models\DepartmentModel;
use App\Models\EmployeeModel;

/**
 * Integrasi > Penautan Akun: IT menentukan akun OpsJobs, FlowStore, dan e-Sign
 * milik siapa, email akun resmi, dan gedung tugas. Tidak ada yang terisi sendiri.
 *
 * Halaman ini tidak mengubah login, email, atau status akun di sistem mana pun.
 */
class IntegrasiPenautan extends BaseController
{
    public const PER_HALAMAN = 50;

    /** Saringan status tiap tampilan: kunci => label. */
    public const STATUS = [
        'karyawan' => [
            'usulan'   => 'Ada usulan akun',
            'belum'    => 'Belum punya akun tertaut',
            'tertaut'  => 'Sudah tertaut',
            'menunggu' => 'Menunggu dikirim',
            'ditolak'  => 'Ditolak sistem',
            'resign'   => 'Resign, akun masih aktif',
            'lama'     => 'Akun lama tidak dipakai',
            'email'    => 'Email akun belum ada',
            'gedung'   => 'Gedung tugas belum ada',
        ],
        'akun' => [
            'belum'    => 'Belum diputuskan',
            'usulan'   => 'Ada usulan pemilik',
            'saran'    => 'Hanya nama mirip',
            'tanpa'    => 'Tidak ada yang cocok',
            'bukan'    => 'Bukan karyawan WBL',
            'tutup'    => 'Minta ditutup',
            'menunggu' => 'Menunggu dikirim',
            'ditolak'  => 'Ditolak sistem',
            'lama'     => 'Lama tidak dipakai',
            'nonaktif' => 'Akun nonaktif',
        ],
    ];

    private const SARINGAN = ['tampil', 'sistem', 'dept', 'status', 'cari', 'hal'];

    public function index()
    {
        if (! $this->canViewMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');

        $f = $this->saringan($this->request->getGet());
        ['sistem' => $sistem, 'akun' => $akun, 'karyawan' => $karyawan] = (new PenautanIntegrasi(db_connect()))->muat();
        $gedung = GedungTugas::daftar();
        $dept   = (new DepartmentModel())->selectable();

        $rows   = $f['tampil'] === 'akun'
            ? $this->saringAkun($akun, $karyawan, $f, $dept)
            : $this->saringKaryawan($akun, $karyawan, $f, array_keys($gedung));
        $jumlah = count($rows);
        $f['hal'] = max(1, min((int) $f['hal'], (int) ceil($jumlah / self::PER_HALAMAN)));

        $usulan = [];
        foreach (['email', 'nama'] as $cara) {
            $d = PenautanIntegrasi::daftarUsulan($akun, $cara, $f['sistem']);
            $usulan[$cara] = ['jumlah' => count($d), 'sidik' => PenautanIntegrasi::sidik($d), 'per' => array_count_values(array_column($d, 'sistem'))];
        }
        // Email akun tidak terikat satu sistem, jadi tidak ditawarkan selagi disaring per sistem.
        $d = $f['sistem'] === '' ? PenautanIntegrasi::daftarEmail($karyawan) : [];
        $usulan['email_akun'] = ['jumlah' => count($d), 'sidik' => PenautanIntegrasi::sidik($d), 'per' => array_count_values(array_column($d, 'email_asal'))];

        $bekerja = array_filter($karyawan, static fn ($k) => $k['bekerja']);

        return view('integrasi/penautan_akun', [
            'user'        => $this->currentUser(),
            'f'           => $f,
            'sistem'      => $sistem,
            'karyawan'    => $karyawan,
            'rows'        => array_slice($rows, ($f['hal'] - 1) * self::PER_HALAMAN, self::PER_HALAMAN),
            'jumlah'      => $jumlah,
            'halaman'     => (int) max(1, ceil($jumlah / self::PER_HALAMAN)),
            'usulan'      => $usulan,
            'gedung'      => $gedung,
            'gedungNama'  => GedungTugas::daftar(true),
            'departments' => $dept,
            'jumlahKerja' => count($bekerja),
            'jumlahEmail' => count(array_filter($bekerja, static fn ($k) => (string) $k['email_akun'] !== '')),
            'jumlahGedung' => count(array_filter($bekerja, static fn ($k) => GedungTugas::baca($k['gedung_tugas']) !== null)),
            'bolehEdit'   => $this->canEditMenu('integrasi'),
        ]);
    }

    public function putuskan()
    {
        if (! $this->canEditMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $p = $this->request->getPost();
        $keputusan = $this->teks($p['keputusan'] ?? null);
        if (! isset(PenautanIntegrasi::KEPUTUSAN[$keputusan]) && $keputusan !== 'lepas') return $this->kembali('error', 'Pilih keputusannya dulu.');

        $err = (new PenautanIntegrasi(db_connect()))->putuskan(
            $this->teks($p['sistem'] ?? null), (int) $this->teks($p['akun_id'] ?? null),
            $keputusan === 'lepas' ? null : $keputusan, (int) $this->teks($p['karyawan_id'] ?? null),
            $this->teks($p['catatan'] ?? null), (int) session()->get('user_id')
        );
        if ($err) return $this->kembali('error', esc($err));

        return $this->kembali('success', $keputusan === 'lepas' ? 'Tautan dilepas. Dikirim paling lama 5 menit lagi.' : 'Keputusan disimpan. Dikirim paling lama 5 menit lagi.');
    }

    public function setujuiSemua()
    {
        if (! $this->canEditMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $cara   = $this->teks($this->request->getPost('cara'));
        $sistem = $this->teks($this->request->getPost('sistem'));
        $sidik  = $this->teks($this->request->getPost('sidik'));
        if (! in_array($cara, ['email', 'nama', 'email_akun'], true)) return $this->kembali('error', 'Pilihan tidak dikenal.');

        $p = new PenautanIntegrasi(db_connect());
        ['akun' => $akun, 'karyawan' => $karyawan] = $p->muat();
        $daftar = $cara === 'email_akun' ? PenautanIntegrasi::daftarEmail($karyawan) : PenautanIntegrasi::daftarUsulan($akun, $cara, $sistem);
        if (! $daftar) return $this->kembali('error', 'Tidak ada usulan yang perlu disetujui.');
        if (! hash_equals(PenautanIntegrasi::sidik($daftar), $sidik)) {
            return $this->kembali('error', 'Daftar usulan berubah sejak halaman dibuka, jadi belum ada yang disetujui. Periksa lagi, lalu ulangi.');
        }

        $oleh = (int) session()->get('user_id');
        $ok = 0;
        $gagal = [];
        foreach ($daftar as $d) {
            $err = $cara === 'email_akun'
                ? $this->ubahKaryawan((int) $d['id'], ['email_akun' => $d['email_usulan']])
                : $p->putuskan($d['sistem'], (int) $d['akun_id'], 'karyawan', (int) $d['usulan'], null, $oleh);
            if ($err === null) $ok++;
            elseif (count($gagal) < 3) $gagal[] = $cara === 'email_akun' ? $err : esc($err);
        }
        $sisa  = count($daftar) - $ok;
        $pesan = $ok . ' usulan disetujui.' . ($cara === 'email_akun' || ! $ok ? '' : ' Dikirim paling lama 5 menit lagi.');

        return $this->kembali($sisa ? 'error' : 'success', $pesan . ($sisa ? ' ' . $sisa . ' tidak tersimpan: ' . implode(' ', $gagal) : ''));
    }

    /** Email akun dan/atau gedung tugas satu karyawan. */
    public function dataKaryawan()
    {
        if (! $this->canEditMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $p  = $this->request->getPost();
        $id = (int) $this->teks($p['id'] ?? null);
        ['akun' => $akun, 'karyawan' => $karyawan] = (new PenautanIntegrasi(db_connect()))->muat();
        $k = $karyawan[$id] ?? null;
        if (! $k) return $this->kembali('error', 'Karyawan tidak ditemukan.');

        $ubah = [];
        if (isset($p['email_akun'])) {
            $e = EmployeeModel::normalEmailAkun($this->teks($p['email_akun']));
            $punya = array_filter($akun, static fn ($a) => $a['karyawan_id'] === $id);
            if ($e !== null && ! isset(PenautanIntegrasi::pilihanEmail($k, $punya)[$e])) {
                return $this->kembali('error', 'Pilih email dari daftar. Alamat lain diisi lewat data karyawan.');
            }
            $ubah['email_akun'] = $e;
        }
        if (! empty($p['gedung_tugas_ada'])) {
            $sah = array_keys(GedungTugas::daftar(true));
            if (GedungTugas::takDikenal($p['gedung_tugas'] ?? [], $sah)) {
                return $this->kembali('error', 'Pilihan gedung tugas tidak dikenal. Muat ulang halaman, lalu pilih lagi.');
            }
            $ubah['gedung_tugas'] = GedungTugas::tulis($p['gedung_tugas'] ?? [], $sah);
        }
        if ($err = $this->ubahKaryawan($id, $ubah)) return $this->kembali('error', $err);

        return $this->kembali('success', 'Data ' . esc($k['nama']) . ' disimpan.');
    }

    public function segarkan()
    {
        if (! $this->canEditMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        set_time_limit(180);
        $db = db_connect();
        $hasil = [];
        $jalan = PenautanIntegrasi::sendirian($db, static function () use ($db, &$hasil) {
            $hasil = (new PenautanIntegrasi($db))->jalankan(true);
        });
        if (! $jalan) return $this->kembali('error', 'Daftar akun sedang disegarkan. Coba lagi sebentar lagi.');
        if (! $hasil) return $this->kembali('error', 'Belum ada sistem yang kuncinya dipasang.');

        $pesan = [];
        foreach ($hasil as $s => $h) {
            $pesan[] = PenautanIntegrasi::SISTEM[$s] . ': ' . ($h['error'] ?? $h['ditarik'] . ' akun, ' . $h['terkirim'] . ' tautan diterapkan'
                . ($h['ditolak'] ? ', ' . $h['ditolak'] . ' ditolak' : ''));
        }
        ActivityLog::write('update', 'integrasi_akun', null, 'Segarkan daftar akun', ['hasil' => $pesan]);

        return $this->kembali(array_filter(array_column($hasil, 'error')) ? 'error' : 'success', esc(implode('. ', $pesan) . '.'));
    }

    // ── Bantu ───────────────────────────────────────────────────────

    /** Validasinya sama dengan form karyawan. Mengembalikan pesan kesalahan (sudah aman untuk layar), atau null. */
    private function ubahKaryawan(int $id, array $ubah): ?string
    {
        $m    = new EmployeeModel();
        $lama = $m->find($id);
        if (! $lama) return 'Karyawan tidak ditemukan.';
        if (isset($ubah['email_akun']) && ($err = $m->periksaEmailAkun($ubah['email_akun'], $id))) return $err;
        $ubah = array_filter($ubah, static fn ($v, $k) => $v !== $lama[$k], ARRAY_FILTER_USE_BOTH);
        if (! $ubah) return null;

        try {
            $ok = $m->update($id, $ubah);
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException) {
            $ok = false;
        }
        if (! $ok) return 'Data ' . esc($lama['nama']) . ' tidak tersimpan. Muat ulang halaman, lalu coba lagi.';
        ActivityLog::captureBefore(array_intersect_key($lama, $ubah));
        ActivityLog::captureAfter($ubah);
        ActivityLog::write('update', 'employee', (string) $id, $lama['nama'], ['via' => 'penautan_akun']);

        return null;
    }

    private function saringan(array $q): array
    {
        $f = [];
        foreach (self::SARINGAN as $k) $f[$k] = $this->teks($q[$k] ?? null);
        if ($f['tampil'] !== 'akun') $f['tampil'] = 'karyawan';
        if (! isset(PenautanIntegrasi::SISTEM[$f['sistem']])) $f['sistem'] = '';
        if (! isset(self::STATUS[$f['tampil']][$f['status']])) $f['status'] = '';
        $f['dept'] = (int) $f['dept'];
        $f['hal']  = max(1, (int) $f['hal']);
        $f['cari'] = mb_substr($f['cari'], 0, 100);

        return $f;
    }

    /** Karyawan beserta akunnya: `akunnya` = sistem => akun yang tertaut atau diusulkan. */
    private function saringKaryawan(array $akun, array $karyawan, array $f, array $kodeGedung): array
    {
        $per = [];
        foreach ($akun as $a) {
            if ($f['sistem'] !== '' && $a['sistem'] !== $f['sistem']) continue;
            $kid = $a['karyawan_id'] ?? $a['usulan'];
            if ($kid !== null) $per[$kid][$a['sistem']] = $a;
        }
        $cari = UsulanTautan::rapi($f['cari']);
        $rows = [];
        foreach ($karyawan as $id => $k) {
            $punya = $per[$id] ?? [];
            if ($f['sistem'] !== '' && $f['status'] !== 'belum' && ! $punya) continue;
            $ada   = static fn (string $kunci, mixed $nilai = true) => in_array($nilai, array_column($punya, $kunci));
            $resign = (bool) array_filter($punya, static fn ($a) => $a['resign']);
            // Yang sudah tidak bekerja hanya perlu tampil bila masih punya akun aktif.
            if (! $k['bekerja'] && ! $resign) continue;
            if ($f['dept'] && (int) $k['dept_id'] !== $f['dept']) continue;
            if ($cari !== '') {
                $isi = implode(' ', [$k['nama'], $k['nik'], $k['email'], $k['email_kerja'], $k['email_akun'], $k['email_login'],
                    ...array_column($punya, 'email'), ...array_column($punya, 'nama_pengguna'), ...array_column($punya, 'nama')]);
                if (! str_contains(strtolower($isi), $cari)) continue;
            }
            $tertaut = array_filter($punya, static fn ($a) => $a['karyawan_id'] !== null);
            $status  = array_map(static fn ($a) => $a['tautan']['status'], $tertaut);
            $cocok = match ($f['status']) {
                'usulan'   => count($tertaut) < count($punya),
                'belum'    => ! $tertaut,
                'tertaut'  => (bool) $tertaut,
                'menunggu' => in_array('menunggu', $status, true),
                'ditolak'  => in_array('ditolak', $status, true),
                'resign'   => $resign,
                'lama'     => $ada('lama'),
                'email'    => $k['bekerja'] && (string) $k['email_akun'] === '',
                'gedung'   => $k['bekerja'] && GedungTugas::baca($k['gedung_tugas']) === null,
                default    => true,
            };
            if (! $cocok) continue;
            $k['akunnya']       = $punya;
            $k['email_pilihan'] = PenautanIntegrasi::pilihanEmail($k, $tertaut);
            $k['gedung_usulan'] = GedungTugas::baca($k['gedung_tugas']) === null ? PenautanIntegrasi::usulanGedung($tertaut, $kodeGedung) : null;
            $rows[] = $k;
        }

        return $rows;
    }

    /** Akun yang tidak tertaut ke karyawan. */
    private function saringAkun(array $akun, array $karyawan, array $f, array $dept): array
    {
        $namaDept = $f['dept'] ? UsulanTautan::nama(array_column($dept, 'name', 'id')[$f['dept']] ?? '') : '';
        $cari     = UsulanTautan::rapi($f['cari']);

        return array_values(array_filter($akun, static function ($a) use ($karyawan, $f, $namaDept, $cari) {
            if ($a['karyawan_id'] !== null || ($f['sistem'] !== '' && $a['sistem'] !== $f['sistem'])) return false;
            if ($f['dept'] && UsulanTautan::nama($a['departemen']) !== $namaDept
                && (int) ($karyawan[$a['usulan'] ?? 0]['dept_id'] ?? 0) !== $f['dept']) return false;
            if ($cari !== '' && ! str_contains(strtolower(implode(' ', [$a['nama'], $a['email'], $a['nama_pengguna'], $a['peran'], $a['departemen'],
                $a['tautan']['catatan'] ?? ''])), $cari)) return false;
            $status = $a['tautan']['status'] ?? '';

            return match ($f['status']) {
                'belum'    => $a['keputusan'] === null,
                'usulan'   => $a['usulan'] !== null,
                'saran'    => $a['usulan'] === null && $a['saran'],
                'tanpa'    => $a['keputusan'] === null && $a['usulan'] === null && ! $a['saran'],
                'bukan'    => $a['keputusan'] === 'bukan_karyawan',
                'tutup'    => $a['keputusan'] === 'minta_tutup',
                'menunggu', 'ditolak' => $status === $f['status'],
                'lama'     => $a['lama'],
                'nonaktif' => ! $a['aktif'],
                default    => true,
            };
        }));
    }

    /** Kembali ke halaman dengan saringan yang sama. */
    private function kembali(string $jenis, string $pesan)
    {
        parse_str($this->teks($this->request->getPost('kembali')), $q);
        $f = array_filter($this->saringan($q));

        return redirect()->to('/integrasi/penautan-akun' . ($f ? '?' . http_build_query($f) : ''))->with($jenis, $pesan);
    }

    private function teks(mixed $v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }
}

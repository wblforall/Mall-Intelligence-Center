<?php

namespace App\Controllers;

use App\Libraries\GedungTugas;
use App\Libraries\PenautanIntegrasi;
use App\Libraries\SelisihIntegrasi;
use App\Libraries\UsulanTautan;

/** Integrasi > Selisih: apa yang berubah pada tiap akun bila sistemnya mengikuti One WBL. */
class IntegrasiSelisih extends BaseController
{
    public const PER_HALAMAN = 50;

    public const STATUS = ['belum' => 'Belum diperiksa', 'kurang' => 'Data belum lengkap', 'sudah' => 'Sudah diperiksa', 'sama' => 'Tidak ada selisih'];

    public function index()
    {
        if (! $this->canViewMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');

        $f     = $this->saringan($this->request->getGet());
        $semua = (new SelisihIntegrasi(db_connect()))->muat(GedungTugas::daftar(true));
        $ringkas = [];
        foreach (PenautanIntegrasi::SISTEM as $s => $nama) {
            $per = array_count_values(array_column(array_filter($semua, static fn ($r) => $r['sistem'] === $s), 'keadaan'));
            $ringkas[$s] = ['nama' => $nama, 'total' => array_sum($per)] + $per + array_fill_keys(array_keys(self::STATUS), 0);
        }
        $cari = UsulanTautan::rapi($f['cari']);
        $rows = array_values(array_filter($semua, static fn ($r) => ($f['sistem'] === '' || $r['sistem'] === $f['sistem'])
            && ($f['status'] === '' ? $r['keadaan'] !== 'sama' : $r['keadaan'] === $f['status'])
            && ($f['isi'] === '' || in_array($f['isi'], array_column($r['selisih'], 'isi'), true))
            && ($cari === '' || str_contains(mb_strtolower(implode(' ', [$r['karyawan']['nama'], $r['karyawan']['nik'], $r['karyawan']['departemen'], $r['akun']['nama'], $r['akun']['email']])), $cari))));
        $jumlah  = count($rows);
        $halaman = (int) max(1, ceil($jumlah / self::PER_HALAMAN));
        $f['hal'] = min($f['hal'], $halaman);

        return view('integrasi/selisih', [
            'user' => $this->currentUser(), 'f' => $f, 'ringkas' => $ringkas, 'jumlah' => $jumlah, 'halaman' => $halaman,
            'rows' => array_slice($rows, ($f['hal'] - 1) * self::PER_HALAMAN, self::PER_HALAMAN),
            'bolehEdit' => $this->canEditMenu('integrasi'),
        ]);
    }

    public function tandai()
    {
        if (! $this->canEditMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $pilih = [];
        foreach ((array) $this->request->getPost('pilih') as $v) {
            if (is_string($v) && preg_match('/^([a-z]+:\d+):([0-9a-f]{64})$/', $v, $m)) $pilih[$m[1]] = $m[2];
        }
        if (! $pilih) return $this->kembali('error', 'Pilih akunnya dulu.');
        [$ok, $lewat] = (new SelisihIntegrasi(db_connect()))->tandai($pilih, GedungTugas::daftar(true), (int) session()->get('user_id'));

        return $this->kembali($lewat ? 'error' : 'success', $ok . ' akun ditandai sudah diperiksa.' . ($lewat ? ' ' . $lewat . ' dilewati karena datanya berubah sejak halaman dibuka. Periksa lagi.' : ''));
    }

    public function batalkan()
    {
        if (! $this->canEditMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $s  = $this->request->getPost('sistem');
        $id = $this->request->getPost('akun_id');
        $ok = is_string($s) && is_string($id) && (new SelisihIntegrasi(db_connect()))->batalkan($s, (int) $id);

        return $this->kembali($ok ? 'success' : 'error', $ok ? 'Tanda sudah diperiksa dibatalkan.' : 'Akun ini memang belum ditandai.');
    }

    private function saringan(array $q): array
    {
        $ambil = static fn (string $k, array $sah) => in_array($q[$k] ?? '', $sah, true) ? $q[$k] : '';
        $cari  = $q['cari'] ?? '';

        return ['sistem' => $ambil('sistem', array_keys(PenautanIntegrasi::SISTEM)), 'status' => $ambil('status', array_keys(self::STATUS)),
            'isi' => $ambil('isi', array_keys(SelisihIntegrasi::ISI)), 'cari' => is_string($cari) ? mb_substr(trim($cari), 0, 100) : '',
            'hal' => max(1, is_scalar($q['hal'] ?? 1) ? (int) ($q['hal'] ?? 1) : 1)];
    }

    private function kembali(string $jenis, string $pesan)
    {
        parse_str(is_string($k = $this->request->getPost('kembali')) ? $k : '', $q);

        return redirect()->to(base_url('integrasi/selisih') . rtrim('?' . http_build_query(array_filter($this->saringan($q))), '?'))->with($jenis, $pesan);
    }
}

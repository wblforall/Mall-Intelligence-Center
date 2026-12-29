<?php

namespace App\Controllers;

use App\Libraries\PadananIntegrasi;
use App\Libraries\PenautanIntegrasi;

/** Integrasi > Padanan Departemen: nama departemen lama tiap sistem masuk ke departemen One WBL yang mana. */
class IntegrasiPadanan extends BaseController
{
    public function index()
    {
        if (! $this->canViewMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');

        $p     = new PadananIntegrasi(db_connect());
        $semua = $p->muat();
        $f     = $this->saringan($this->request->getGet());
        $sistem = [];
        foreach (PenautanIntegrasi::SISTEM as $k => $nama) {
            $r = array_filter($semua, static fn ($b) => $b['sistem'] === $k);
            $sistem[$k] = ['nama' => $nama, 'total' => count($r), 'belum' => count(array_filter($r, static fn ($b) => $b['cara'] === null))];
        }
        $rows = array_values(array_filter($semua, static fn ($b) => ($f['sistem'] === '' || $b['sistem'] === $f['sistem'])
            && ($f['status'] === '' || ($b['cara'] === null) === ($f['status'] === 'belum'))));

        return view('integrasi/padanan', [
            'user' => $this->currentUser(), 'f' => $f, 'sistem' => $sistem, 'rows' => $rows, 'dept' => $p->departemen(),
            'bolehEdit' => $this->canEditMenu('integrasi'),
        ]);
    }

    public function putuskan()
    {
        if (! $this->canEditMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $teks = fn (string $k) => is_string($v = $this->request->getPost($k)) ? trim($v) : '';
        $cara = $teks('cara');
        $err  = $cara === '' ? 'Pilih keputusannya dulu.' : (new PadananIntegrasi(db_connect()))->putuskan(
            $teks('sistem'), $teks('nama'), $cara === 'batal' ? null : $cara, (int) $teks('dept_id'), $teks('catatan'), (int) session()->get('user_id')
        );
        parse_str($teks('kembali'), $q);
        $ke = base_url('integrasi/padanan') . rtrim('?' . http_build_query(array_filter($this->saringan($q))), '?');

        return redirect()->to($ke)->with($err ? 'error' : 'success', $err ? esc($err) : 'Padanan disimpan.');
    }

    private function saringan(array $q): array
    {
        $ambil = static fn (string $k, array $sah) => in_array($q[$k] ?? '', $sah, true) ? $q[$k] : '';

        return ['sistem' => $ambil('sistem', array_keys(PenautanIntegrasi::SISTEM)), 'status' => $ambil('status', ['belum', 'sudah'])];
    }
}

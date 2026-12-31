<?php

namespace App\Controllers;

use App\Libraries\GedungTugas;
use App\Libraries\SakelarIntegrasi;

/** Integrasi > Sakelar. Mengubahnya butuh hak SETUJU pada menu integrasi, bukan hanya hak ubah. */
class IntegrasiSakelar extends BaseController
{
    public function index()
    {
        if (! $this->canViewMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $db     = db_connect();
        $sistem = (new SakelarIntegrasi($db))->muat(GedungTugas::daftar(true));

        return view('integrasi/sakelar', [
            'user'    => $this->currentUser(),
            'sistem'  => $sistem,
            'jadwal'  => max(array_map(static fn ($r) => (string) ($r['baris']['jadwal'] ?? ''), $sistem)),
            'riwayat' => $db->table('activity_logs')->select('user_name, target_label, detail, created_at')->where('module', 'integrasi_sakelar')
                ->orderBy('id', 'DESC')->limit(10)->get()->getResultArray(),
            'boleh'   => $this->canApproveMenu('integrasi'),
        ]);
    }

    public function ubah()
    {
        if (! $this->canApproveMenu('integrasi')) return redirect()->to('/integrasi/sakelar')->with('error', 'Sakelar hanya bisa diubah pemegang hak setuju Integrasi.');
        $ke  = $this->teks('ke');
        $err = (new SakelarIntegrasi(db_connect()))->ubah($this->teks('sistem'), $ke, $this->teks('alasan'), GedungTugas::daftar(true), (int) session()->get('user_id'));

        return redirect()->to('/integrasi/sakelar')->with($err ? 'error' : 'success', $err ? esc($err) : 'Sakelar dipindah ke ' . SakelarIntegrasi::STATUS[$ke] . '.');
    }

    public function jadwal()
    {
        if (! $this->canApproveMenu('integrasi')) return redirect()->to('/integrasi/sakelar')->with('error', 'Rencana hanya bisa diubah pemegang hak setuju Integrasi.');
        $w   = $this->request->getPost('hapus') ? '' : $this->teks('jadwal');
        $err = $w === '' && ! $this->request->getPost('hapus') ? 'Pilih tanggal dan jamnya.' : (new SakelarIntegrasi(db_connect()))->jadwalkan($w, (int) session()->get('user_id'));

        return redirect()->to('/integrasi/sakelar')->with($err ? 'error' : 'success', $err ?? ($w === '' ? 'Rencana dihapus.' : 'Rencana disimpan.'));
    }

    private function teks(string $k): string
    {
        return is_string($v = $this->request->getPost($k)) ? trim($v) : '';
    }
}

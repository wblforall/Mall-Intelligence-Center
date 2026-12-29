<?php

namespace App\Controllers;

use App\Libraries\PantauIntegrasi;

/** Integrasi > Pemantauan: keadaan sinkron tiap sistem dan riwayat gangguannya. Hanya membaca. */
class IntegrasiPemantauan extends BaseController
{
    public function index()
    {
        if (! $this->canViewMenu('integrasi')) return redirect()->to('/events')->with('error', 'Akses ditolak.');

        return view('integrasi/pemantauan', ['user' => $this->currentUser()] + (new PantauIntegrasi(db_connect()))->muat());
    }
}

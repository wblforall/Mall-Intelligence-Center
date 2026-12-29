<?php

/**
 * Tiruan OpsJobs / FlowStore / e-Sign menurut KONTRAK-PENAUTAN-AKUN.md, untuk server bawaan PHP:
 *
 *   TIRUAN_FILE=/lokasi/keadaan.json php -S 127.0.0.1:8102 tests/_support/TiruanSistem.php
 *
 * Isi berkas keadaan: sistem, kunci, karyawan (id yang dikenal), akun (daftar menurut kontrak),
 * sinkron (isi jawaban status),
 * mode (null | 429 | 500 | 404 | "rusak"), nonce, log. Bukan bagian dari aplikasi.
 */
if (PHP_SAPI !== 'cli-server') return;

$berkas = getenv('TIRUAN_FILE');
$d      = json_decode(file_get_contents($berkas), true);
$metode = $_SERVER['REQUEST_METHOD'];
$jalur  = ltrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$badan  = file_get_contents('php://input');
$h      = static fn ($n) => $_SERVER['HTTP_X_INTEGRASI_' . $n] ?? '';
$jawab  = static function (int $kode, ?array $isi) use (&$d, $berkas) {
    file_put_contents($berkas, json_encode($d));
    http_response_code($kode);
    if ($isi !== null) echo json_encode($isi);
    exit;
};

$tanda = hash_hmac('sha256', implode("\n", [$metode, $jalur, $h('SISTEM'), $h('WAKTU'), $h('NONCE'), hash('sha256', $badan)]), $d['kunci']);
if ($h('SISTEM') !== $d['sistem'] || abs(time() - (int) $h('WAKTU')) > 300 || ! preg_match('/^[A-Za-z0-9_-]{16,64}$/', $h('NONCE'))
    || in_array($h('NONCE'), $d['nonce'] ?? [], true) || ! hash_equals($tanda, $h('TANDA'))) {
    $jawab(404, null);
}
$d['nonce'][] = $h('NONCE');
$d['log'][]   = $metode . ($badan !== '' ? ' ' . $badan : '');
if (is_int($d['mode'] ?? null)) $jawab($d['mode'], null);
if (($d['mode'] ?? null) === 'rusak') $jawab(200, ['versi' => 1, 'sistem' => $d['sistem'], 'jumlah' => 9, 'akun' => [], 'hasil' => []]);

if ($metode === 'GET' && $jalur === 'api/integrasi/akun') {
    $jawab(200, ['versi' => 1, 'sistem' => $d['sistem'], 'dibuat' => date('c'), 'jumlah' => count($d['akun']), 'akun' => $d['akun']]);
}
if ($metode === 'GET' && $jalur === 'api/integrasi/status') {
    $jawab(200, ['versi' => 1, 'sistem' => $d['sistem'], 'dibuat' => date('c'), 'sinkron' => $d['sinkron']]);
}
if ($metode !== 'POST' || $jalur !== 'api/integrasi/tautan') $jawab(404, null);

$p = json_decode($badan, true);
if (($p['versi'] ?? null) !== 1 || ! is_array($p['tautan'] ?? null) || count($p['tautan']) > 200) $jawab(422, null);
$hasil = [];
foreach ($p['tautan'] as $t) {
    $tolak = static fn ($kode, $alasan) => ['akun_id' => $t['akun_id'], 'status' => 'ditolak', 'kode' => $kode, 'alasan' => $alasan];
    $i = array_search($t['akun_id'], array_column($d['akun'], 'id'), true);
    if ($i === false) { $hasil[] = $tolak('akun_tidak_ada', 'Akun tidak ada'); continue; }
    if ($t['tautan_versi'] <= $d['akun'][$i]['tautan_versi']) { $hasil[] = ['akun_id' => $t['akun_id'], 'status' => 'dilewati', 'kode' => null, 'alasan' => null]; continue; }
    if ($t['keputusan'] === 'karyawan') {
        if (! in_array($t['karyawan_id'], $d['karyawan'], true)) { $hasil[] = $tolak('karyawan_belum_ada', 'Karyawan belum ada di salinan'); continue; }
        foreach ($d['akun'] as $j => $lain) {
            if ($j !== $i && $lain['karyawan_id'] === $t['karyawan_id']) { $hasil[] = $tolak('karyawan_sudah_punya_akun', 'Karyawan sudah punya akun ' . $lain['id']); continue 2; }
        }
    }
    foreach (['keputusan', 'karyawan_id', 'tautan_versi'] as $k) $d['akun'][$i][$k] = $t[$k];
    $hasil[] = ['akun_id' => $t['akun_id'], 'status' => 'diterapkan', 'kode' => null, 'alasan' => null];
}
$jawab(200, ['hasil' => $hasil]);

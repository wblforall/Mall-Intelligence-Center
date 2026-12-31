<?= $this->extend('layouts/main') ?>
<?= $this->section('styles') ?>
<style>
.taut-sel { min-width: 11rem; max-width: 17rem; }
.taut-badan { min-width: 0; }
.pilih-orang { max-height: 15rem; overflow-y: auto; }
@media (max-width: 575.98px) {
    .taut-sel { min-width: 0; max-width: none; }
    .table-cardify td.taut-sel .taut-badan form, .table-cardify td.taut-sel .taut-badan .d-flex { justify-content: flex-end; }
}
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>

<?php
use App\Controllers\IntegrasiPenautan;
use App\Libraries\GedungTugas;
use App\Libraries\PenautanIntegrasi as P;
use App\Libraries\UsulanTautan;
use App\Models\DepartmentModel;

$dasar   = base_url('integrasi/penautan-akun');
$url     = fn (array $ubah = []) => $dasar . rtrim('?' . http_build_query(array_filter(array_replace($f, ['hal' => 0], $ubah))), '?');
$kembali = '<input type="hidden" name="kembali" value="' . esc(http_build_query(array_filter($f)), 'attr') . '">';
$angka   = static fn (int $n) => number_format($n, 0, ',', '.');
$tanggal = static fn (?string $w) => $w ? date('d/m/Y', strtotime($w)) : null;
$siap    = array_filter($sistem, static fn ($s) => $s['siap']);
$tampilAkun = $f['tampil'] === 'akun';
$kolom   = $f['sistem'] !== '' ? [$f['sistem'] => $sistem[$f['sistem']]] : $sistem;

// Keterangan akun yang perlu dilihat IT.
$tanda = static function (array $a) use ($tanggal): array {
    $t = [];
    if (! $a['aktif']) $t[] = ['Akun nonaktif', 'text-muted'];
    if ($a['resign']) $t[] = ['Pemiliknya sudah tidak bekerja, akun masih aktif', 'text-danger'];
    if ($a['lama']) $t[] = [$a['login_terakhir'] ? 'Terakhir masuk ' . $tanggal($a['login_terakhir']) : 'Tidak ada catatan masuk', 'text-warning'];

    return $t;
};
$kirim = static function (?array $t): string {
    if (! $t || $t['status'] === 'diterapkan') return '';
    if ($t['status'] === 'menunggu') return $t['kode'] === P::KODE_BEDA
        ? '<div class="text-warning">Tidak cocok dengan ' . P::SISTEM[$t['sistem']] . ', dikirim ulang</div>' : '<div class="text-info">Menunggu dikirim</div>';

    return '<div class="text-danger text-break">Ditolak: ' . esc($t['alasan'])
        . ($t['kode'] === P::KODE_ULANG ? '. Dicoba lagi otomatis' : '') . '</div>';
};
$isiAkun = static fn (array $a, string $pemilik = '') => 'data-akun="' . esc(json_encode([
    'sistem' => $a['sistem'], 'namaSistem' => P::SISTEM[$a['sistem']], 'id' => (int) $a['akun_id'], 'sebut' => P::sebutAkun($a),
    'keputusan' => $a['keputusan'], 'karyawan' => $a['karyawan_id'] ?? $a['usulan'] ?? ($a['saran'][0] ?? null),
    'catatan' => $a['tautan']['catatan'] ?? '', 'pemilik' => $pemilik,
]), 'attr') . '"';
$setujui = static function (array $a, int $kid, string $teks, string $gaya = 'btn-outline-primary') use ($dasar, $kembali): string {
    return '<form method="post" action="' . $dasar . '/putuskan" class="d-inline">' . csrf_field() . $kembali
        . '<input type="hidden" name="sistem" value="' . $a['sistem'] . '"><input type="hidden" name="akun_id" value="' . (int) $a['akun_id'] . '">'
        . '<input type="hidden" name="keputusan" value="karyawan"><input type="hidden" name="karyawan_id" value="' . $kid . '">'
        . '<button class="btn btn-sm ' . $gaya . '">' . esc($teks) . '</button></form>';
};
$semua = [
    ['email', 'Email sama', 'usulan akun yang emailnya sama dengan data karyawan'],
    ['nama', 'Nama sama persis', 'usulan akun yang namanya sama persis dengan satu karyawan'],
    ['email_akun', 'Email akun', 'usulan email akun'],
];
?>

<div class="d-flex align-items-start gap-2 mb-3 flex-wrap">
    <div class="me-auto">
        <h4 class="fw-bold mb-0"><i class="bi bi-person-lines-fill me-2"></i>Penautan Akun</h4>
        <small class="text-muted">Akun OpsJobs, FlowStore, dan e-Sign milik siapa. Login dan status akun tidak berubah.</small>
    </div>
    <?php if ($bolehEdit && $siap): ?>
    <form method="post" action="<?= $dasar ?>/segarkan" onsubmit="this.querySelector('button').disabled = true">
        <?= csrf_field() . $kembali ?>
        <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-clockwise me-1"></i>Segarkan</button>
    </form>
    <?php endif; ?>
</div>

<!-- Kemajuan per sistem -->
<div class="row g-3 mb-3">
    <?php foreach ($sistem as $s => $r): $selesai = $r['total'] - $r['belum']; $k = $r['keadaan']; ?>
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body py-3">
            <div class="d-flex align-items-baseline justify-content-between gap-2">
                <span class="fw-semibold"><?= esc($r['nama']) ?></span>
                <span class="small text-muted"><?= $k['ditarik_pada'] ? 'Data ' . date('d/m H.i', strtotime($k['ditarik_pada'])) : '' ?></span>
            </div>
            <?php if (! $r['total']): ?>
                <p class="small text-muted mb-0 mt-2"><?= $r['siap'] ? 'Daftar akun belum pernah ditarik.' : 'Belum terhubung.' ?></p>
            <?php else: ?>
                <div class="fs-4 fw-bold lh-sm mt-1"><?= $angka($selesai) ?><span class="fs-6 fw-normal text-muted"> dari <?= $angka($r['total']) ?> akun diputuskan</span></div>
                <div class="progress my-2" style="height:6px" role="progressbar" aria-label="Kemajuan <?= esc($r['nama']) ?>" aria-valuenow="<?= $selesai ?>" aria-valuemin="0" aria-valuemax="<?= $r['total'] ?>">
                    <div class="progress-bar" style="width:<?= round($selesai / $r['total'] * 100, 1) ?>%"></div>
                </div>
                <div class="small text-muted">
                    <?= $angka($r['karyawan']) ?> milik karyawan, <?= $angka($r['bukan_karyawan']) ?> bukan karyawan WBL, <?= $angka($r['minta_tutup']) ?> minta ditutup
                </div>
                <?php if ($r['menunggu'] || $r['ditolak']): ?>
                <div class="small mt-1">
                    <?php if ($r['menunggu']): ?><span class="text-info me-2"><?= $angka($r['menunggu']) ?> menunggu dikirim</span><?php endif; ?>
                    <?php if ($r['ditolak']): ?><span class="text-danger"><?= $angka($r['ditolak']) ?> ditolak</span><?php endif; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (! $r['siap']): ?>
                <div class="small text-warning mt-1">Kunci belum dipasang di server:
                    <code class="text-break">integrasi.akun.url.<?= $s ?></code> dan <code class="text-break">integrasi.akun.kunci.<?= $s ?></code></div>
            <?php elseif ($k['error']): ?>
                <div class="small text-danger mt-1"><?= esc($k['error']) ?>, sejak <?= date('d/m H.i', strtotime($k['gagal_sejak'])) ?>. Terus dicoba otomatis.</div>
            <?php endif; ?>
        </div></div>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($bolehEdit && array_sum(array_column($usulan, 'jumlah'))): ?>
<div class="card mb-3"><div class="card-body py-3">
    <div class="fw-semibold mb-1">Setujui semua usulan<?= $f['sistem'] !== '' ? ' ' . esc(P::SISTEM[$f['sistem']]) : '' ?></div>
    <p class="small text-muted mb-2">Nama yang hanya mirip dan gedung tugas tidak ikut; itu diputuskan satu per satu.</p>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($semua as [$cara, $label, $sebut]): if (! ($u = $usulan[$cara])['jumlah']) continue;
            $rinci = implode(', ', array_map(static fn ($k, $n) => (P::SISTEM[$k] ?? 'email ' . $k) . ' ' . $n, array_keys($u['per']), $u['per'])); ?>
        <form method="post" action="<?= $dasar ?>/setujui-semua" data-tanya="<?= esc('Setujui ' . $u['jumlah'] . ' ' . $sebut . '? (' . $rinci . ')', 'attr') ?>">
            <?= csrf_field() . $kembali ?>
            <input type="hidden" name="cara" value="<?= $cara ?>">
            <input type="hidden" name="sistem" value="<?= $f['sistem'] ?>">
            <input type="hidden" name="sidik" value="<?= $u['sidik'] ?>">
            <button class="btn btn-sm btn-outline-primary"><?= $label ?> (<?= $u['jumlah'] ?>)</button>
        </form>
        <?php endforeach; ?>
    </div>
</div></div>
<?php endif; ?>

<ul class="nav nav-tabs mb-3">
    <?php foreach (['karyawan' => 'Per karyawan', 'akun' => 'Akun tanpa pemilik'] as $k => $label): ?>
    <li class="nav-item"><a class="nav-link <?= $f['tampil'] === $k ? 'active' : '' ?>" <?= $f['tampil'] === $k ? 'aria-current="page"' : '' ?>
        href="<?= esc($url(['tampil' => $k, 'status' => ''])) ?>"><?= $label ?></a></li>
    <?php endforeach; ?>
</ul>

<form method="get" action="<?= $dasar ?>" class="row g-2 align-items-end mb-3">
    <input type="hidden" name="tampil" value="<?= $f['tampil'] ?>">
    <div class="col-12 col-lg-3">
        <label class="form-label small fw-semibold" for="fCari">Cari</label>
        <input type="search" name="cari" id="fCari" class="form-control form-control-sm" value="<?= esc($f['cari']) ?>" placeholder="Nama atau email">
    </div>
    <div class="col-6 col-lg-2">
        <label class="form-label small fw-semibold" for="fSistem">Sistem</label>
        <select name="sistem" id="fSistem" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua sistem</option>
            <?php foreach (P::SISTEM as $k => $n): ?><option value="<?= $k ?>" <?= $f['sistem'] === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-6 col-lg-3">
        <label class="form-label small fw-semibold" for="fStatus">Status</label>
        <select name="status" id="fStatus" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <?php foreach (IntegrasiPenautan::STATUS[$f['tampil']] as $k => $n): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-12 col-lg-3">
        <label class="form-label small fw-semibold" for="fDept">Departemen</label>
        <select name="dept" id="fDept" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua departemen</option>
            <?php foreach ($departments as $d): ?><option value="<?= $d['id'] ?>" <?= $f['dept'] === (int) $d['id'] ? 'selected' : '' ?>><?= esc($d['label']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto d-flex gap-2">
        <button class="btn btn-sm btn-primary">Cari</button>
        <?php if ($f['cari'] !== '' || $f['sistem'] !== '' || $f['status'] !== '' || $f['dept']): ?>
        <a href="<?= esc($dasar . '?tampil=' . $f['tampil']) ?>" class="btn btn-sm btn-outline-secondary">Hapus saringan</a>
        <?php endif; ?>
    </div>
</form>

<div class="card">
<div class="card-header d-flex align-items-center flex-wrap gap-2">
    <h6 class="mb-0 fw-semibold"><?= $tampilAkun ? 'Akun' : 'Karyawan' ?></h6>
    <span class="badge bg-secondary"><?= $angka($jumlah) ?></span>
    <?php if (! $tampilAkun): ?>
    <span class="small text-muted ms-sm-auto">Email akun <?= $jumlahEmail ?> dari <?= $jumlahKerja ?>, gedung tugas <?= $jumlahGedung ?> dari <?= $jumlahKerja ?></span>
    <?php endif; ?>
</div>
<div class="card-body p-0">
<?php if (! $rows): ?>
<p class="text-muted text-center py-4 px-3 small mb-0">
    <?= $tampilAkun && ! array_sum(array_column($sistem, 'total'))
        ? 'Belum ada daftar akun. Pasang kunci sistemnya di server, lalu tekan Segarkan.'
        : 'Tidak ada yang cocok dengan saringan ini.' ?>
</p>
<?php elseif ($tampilAkun): ?>
<div class="table-responsive">
<table class="table table-hover align-top mb-0 table-cardify">
<thead><tr><th class="ps-3">Akun</th><th>Sistem</th><th>Peran</th><th>Keterangan</th><th>Pemilik</th><th></th></tr></thead>
<tbody>
<?php foreach ($rows as $a): ?>
<tr>
    <td class="ps-3 cardify-title">
        <div class="fw-semibold text-break"><?= esc($a['nama'] ?: 'Akun ' . $a['akun_id']) ?></div>
        <div class="small text-muted text-break"><?= esc($a['email'] ?: $a['nama_pengguna']) ?></div>
    </td>
    <td class="small" data-label="Sistem"><?= P::SISTEM[$a['sistem']] ?></td>
    <td class="small" data-label="Peran"><div class="taut-badan"><?= esc($a['peran'] ?: '—') ?><?php if ($a['departemen']): ?><div class="text-muted"><?= esc($a['departemen']) ?></div><?php endif; ?></div></td>
    <td class="small" data-label="Keterangan"><div class="taut-badan">
        <?php foreach ($t = $tanda($a) as [$teks, $gaya]): ?><div class="<?= $gaya ?>"><?= esc($teks) ?></div><?php endforeach; ?>
        <?php if (! $t): ?>Aktif<?php endif; ?>
    </div></td>
    <td class="small taut-sel" data-label="Pemilik"><div class="taut-badan">
        <?php if ($a['keputusan'] !== null): ?>
            <?= P::KEPUTUSAN[$a['keputusan']] ?>
            <?php if ($a['tautan']['catatan']): ?><div class="text-muted text-break"><?= esc($a['tautan']['catatan']) ?></div><?php endif; ?>
        <?php elseif ($a['usulan'] !== null): $k = $karyawan[$a['usulan']]; ?>
            <?= esc($k['nama']) ?><div class="text-muted"><?= $a['cara'] === 'email' ? 'Email sama' : 'Nama sama persis' ?></div>
            <?php if ($bolehEdit): ?><div class="mt-1"><?= $setujui($a, $a['usulan'], 'Setujui') ?></div><?php endif; ?>
        <?php elseif ($a['bentrok'] !== null): ?>
            Cocok dengan <?= esc($karyawan[$a['bentrok']]['nama']) ?>, yang sudah punya akun lain di sini
        <?php elseif ($a['saran']): ?>
            <div class="text-muted">Nama mirip, periksa dulu</div>
            <?php foreach ($a['saran'] as $kid): $k = $karyawan[$kid]; ?>
            <div class="mt-1"><?php if ($bolehEdit): ?><?= $setujui($a, $kid, $k['nama'], 'btn-outline-secondary text-wrap text-start') ?><?php else: ?><?= esc($k['nama']) ?><?php endif; ?>
                <div class="text-muted"><?= esc($k['departemen'] ?: $k['jabatan'] ?: '') ?><?= $k['bekerja'] ? '' : ' (' . esc(str_replace('_', ' ', $k['status'])) . ')' ?></div></div>
            <?php endforeach; ?>
        <?php else: ?><span class="text-muted">Belum diputuskan</span><?php endif; ?>
        <?= $kirim($a['tautan']) ?>
    </div></td>
    <td class="text-end pe-3 cardify-actions">
        <?php if ($bolehEdit): ?><button type="button" class="btn btn-sm btn-outline-secondary" <?= $isiAkun($a) ?>>Putuskan</button><?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php else: ?>
<div class="table-responsive">
<table class="table table-hover align-top mb-0 table-cardify">
<thead><tr><th class="ps-3">Karyawan</th><?php foreach ($kolom as $s): ?><th><?= $s['nama'] ?></th><?php endforeach; ?><th>Email akun</th><th>Gedung tugas</th></tr></thead>
<tbody>
<?php foreach ($rows as $k): $id = (int) $k['id'];
    $ubah = static fn (string $teks) => '<button type="button" class="btn btn-sm btn-outline-secondary" data-orang="' . esc(json_encode([
        'id' => $id, 'nama' => $k['nama'], 'pilihan' => (object) $k['email_pilihan'], 'email' => (string) $k['email_akun'], 'usulan' => $k['email_usulan'],
        'gedung' => GedungTugas::baca($k['gedung_tugas']) ?? [], 'gedungUsulan' => $k['gedung_usulan'],
    ]), 'attr') . '">' . $teks . '</button>'; ?>
<tr>
    <td class="ps-3 cardify-title">
        <a class="fw-semibold text-decoration-none" href="<?= base_url('people/employees/' . $id) ?>"><?= esc($k['nama']) ?></a>
        <div class="small text-muted"><?= esc(DepartmentModel::label((int) $k['dept_id'], $k['departemen'] ?? '') ?: $k['jabatan'] ?: '—') ?></div>
        <?php if (! $k['bekerja']): ?><span class="badge bg-danger"><?= esc(ucfirst(str_replace('_', ' ', $k['status']))) ?></span><?php endif; ?>
    </td>
    <?php foreach ($kolom as $s => $r): $a = $k['akunnya'][$s] ?? null; ?>
    <td class="small taut-sel" data-label="<?= $r['nama'] ?>"><div class="taut-badan">
        <?php if (! $a): ?><span class="text-muted">—</span>
        <?php else: ?>
            <div class="text-break"><?= esc($a['email'] ?: $a['nama_pengguna'] ?: $a['nama']) ?></div>
            <?php if ($a['nama'] && UsulanTautan::nama($a['nama']) !== UsulanTautan::nama($k['nama'])): ?><div class="text-muted">Nama akun: <?= esc($a['nama']) ?></div><?php endif; ?>
            <?php foreach ($tanda($a) as [$teks, $gaya]): ?><div class="<?= $gaya ?>"><?= esc($teks) ?></div><?php endforeach; ?>
            <?php if ($a['karyawan_id'] === null): ?>
            <div class="text-muted">Usulan: <?= $a['cara'] === 'email' ? 'email sama' : 'nama sama persis' ?></div>
            <?php endif; ?>
            <?= $kirim($a['tautan']) ?>
            <?php if ($bolehEdit): ?>
            <div class="d-flex flex-wrap gap-1 mt-1">
                <?php if ($a['karyawan_id'] === null): ?><?= $setujui($a, $id, 'Setujui') ?><?php endif; ?>
                <button type="button" class="btn btn-sm btn-outline-secondary" <?= $isiAkun($a, $k['nama']) ?>>Ubah</button>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div></td>
    <?php endforeach; ?>
    <td class="small taut-sel" data-label="Email akun"><div class="taut-badan">
        <?php if ((string) $k['email_akun'] !== ''): ?><div class="text-break"><?= esc($k['email_akun']) ?></div>
        <?php elseif ($k['email_usulan']): ?>
            <div class="text-break"><?= esc($k['email_usulan']) ?></div>
            <div class="text-muted">Usulan: email <?= $k['email_asal'] ?></div>
        <?php elseif ($k['email_bentrok']): ?><div class="text-warning text-break"><?= esc($k['email_bentrok']) ?></div>
        <?php else: ?><span class="text-muted"><?= $k['bekerja'] ? 'Belum ada' : '—' ?></span><?php endif; ?>
        <?php if ($bolehEdit && $k['bekerja']): ?>
        <div class="d-flex flex-wrap gap-1 mt-1">
            <?php if ($k['email_usulan']): ?>
            <form method="post" action="<?= $dasar ?>/data-karyawan"><?= csrf_field() . $kembali ?>
                <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="email_akun" value="<?= esc($k['email_usulan']) ?>">
                <button class="btn btn-sm btn-outline-primary">Setujui</button></form>
            <?php endif; ?>
            <?= $ubah('Ubah') ?>
        </div>
        <?php endif; ?>
    </div></td>
    <td class="small" data-label="Gedung tugas"><div class="taut-badan">
        <?php if (GedungTugas::baca($k['gedung_tugas']) !== null): ?><?= esc(GedungTugas::label($k['gedung_tugas'], $gedungNama)) ?>
        <?php elseif (! $k['bekerja']): ?><span class="text-muted">—</span>
        <?php elseif ($k['gedung_usulan']): ?>
            <?= esc(GedungTugas::label(json_encode($k['gedung_usulan']), $gedungNama)) ?><div class="text-muted">Usulan dari OpsJobs</div>
            <?php if ($bolehEdit): ?>
            <form method="post" action="<?= $dasar ?>/data-karyawan" class="mt-1"><?= csrf_field() . $kembali ?>
                <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="gedung_tugas_ada" value="1">
                <?php foreach ($k['gedung_usulan'] as $g): ?><input type="hidden" name="gedung_tugas[]" value="<?= esc($g) ?>"><?php endforeach; ?>
                <button class="btn btn-sm btn-outline-primary">Setujui</button></form>
            <?php endif; ?>
        <?php else: ?><span class="text-muted">Perlu ditentukan</span>
            <?php if ($bolehEdit): ?><div class="mt-1"><?= $ubah('Tentukan') ?></div><?php endif; ?>
        <?php endif; ?>
    </div></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</div>
<?php if ($halaman > 1): ?>
<div class="card-footer d-flex align-items-center justify-content-between gap-2">
    <a class="btn btn-sm btn-outline-secondary <?= $f['hal'] <= 1 ? 'disabled' : '' ?>" href="<?= esc($url(['hal' => $f['hal'] - 1])) ?>">Sebelumnya</a>
    <span class="small text-muted">Halaman <?= $f['hal'] ?> dari <?= $halaman ?></span>
    <a class="btn btn-sm btn-outline-secondary <?= $f['hal'] >= $halaman ? 'disabled' : '' ?>" href="<?= esc($url(['hal' => $f['hal'] + 1])) ?>">Berikutnya</a>
</div>
<?php endif; ?>
</div>

<?php if ($bolehEdit): ?>
<!-- Putuskan satu akun -->
<div class="modal fade" id="modalAkun" tabindex="-1" aria-labelledby="judulAkun" aria-hidden="true">
<div class="modal-dialog modal-dialog-scrollable"><form method="post" action="<?= $dasar ?>/putuskan" class="modal-content">
    <?= csrf_field() . $kembali ?>
    <input type="hidden" name="sistem"><input type="hidden" name="akun_id">
    <div class="modal-header">
        <div class="taut-badan"><h5 class="modal-title" id="judulAkun">Akun ini milik siapa?</h5><div class="small text-muted text-break" data-sebut></div></div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
    </div>
    <div class="modal-body">
        <?php foreach ([
            'karyawan'       => ['Karyawan', ''],
            'bukan_karyawan' => ['Bukan karyawan WBL', 'Karyawan perusahaan lain, akun bersama, vendor, atau akun sistem. Catatan wajib diisi.'],
            'minta_tutup'    => ['Minta ditutup', 'Hanya dicatat. Akunnya tidak ditutup dari sini.'],
            'lepas'          => ['Lepas', 'Keputusan sebelumnya dibatalkan; akun kembali belum diputuskan.'],
        ] as $v => [$label, $ket]): ?>
        <div class="form-check mb-2" data-pilihan="<?= $v ?>">
            <input class="form-check-input" type="radio" name="keputusan" value="<?= $v ?>" id="kp_<?= $v ?>" required>
            <label class="form-check-label" for="kp_<?= $v ?>"><?= $label ?><?php if ($ket): ?><span class="d-block small text-muted"><?= $ket ?></span><?php endif; ?></label>
        </div>
        <?php if ($v === 'karyawan'): ?>
        <div class="ms-4 mb-3" data-bagian="karyawan">
            <input type="search" class="form-control form-control-sm mb-2" placeholder="Cari nama, jabatan, atau departemen" aria-label="Cari karyawan" data-cari-orang>
            <div class="pilih-orang" data-daftar-orang></div>
        </div>
        <?php endif; ?>
        <?php endforeach; ?>
        <div data-bagian="catatan">
            <label class="form-label small fw-semibold" for="catatanAkun">Catatan</label>
            <input type="text" name="catatan" id="catatanAkun" class="form-control form-control-sm" maxlength="255">
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-sm btn-primary">Simpan</button>
    </div>
</form></div>
</div>

<!-- Email akun dan gedung tugas satu karyawan -->
<div class="modal fade" id="modalOrang" tabindex="-1" aria-labelledby="judulOrang" aria-hidden="true">
<div class="modal-dialog modal-dialog-scrollable"><form method="post" action="<?= $dasar ?>/data-karyawan" class="modal-content">
    <?= csrf_field() . $kembali ?>
    <input type="hidden" name="id"><input type="hidden" name="gedung_tugas_ada" value="1">
    <div class="modal-header">
        <h5 class="modal-title text-break" id="judulOrang"></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
    </div>
    <div class="modal-body">
        <div class="form-label small fw-semibold mb-1">Email akun</div>
        <div data-email class="mb-1"></div>
        <p class="form-text small mt-0 mb-3">Alamat lain diisi lewat <a data-tautan-orang href="#">data karyawan</a>.</p>
        <div class="form-label small fw-semibold mb-1">Gedung tugas</div>
        <?php foreach ($gedungNama + ['*' => 'Semua gedung'] as $g => $n): ?>
        <div class="form-check mb-1" <?= $g === '*' || isset($gedung[$g]) ? '' : 'data-nonaktif' ?>>
            <input class="form-check-input" type="checkbox" name="gedung_tugas[]" value="<?= esc($g) ?>" id="gd_<?= $g === '*' ? 'semua' : esc($g) ?>">
            <label class="form-check-label" for="gd_<?= $g === '*' ? 'semua' : esc($g) ?>"><?= esc($n) ?></label>
        </div>
        <?php endforeach; ?>
        <button type="button" class="btn btn-sm btn-outline-secondary mt-1" data-usulan-gedung>Pakai usulan dari OpsJobs</button>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-sm btn-primary">Simpan</button>
    </div>
</form></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const orang = <?= json_encode(array_values(array_map(static fn ($k) => [
        'id' => (int) $k['id'], 'nama' => $k['nama'],
        'ket' => implode(', ', array_filter([$k['jabatan'], $k['departemen']])) . ($k['bekerja'] ? '' : ' (' . str_replace('_', ' ', $k['status']) . ')'),
    ], $karyawan)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    document.querySelectorAll('form[data-tanya]').forEach(f => f.addEventListener('submit', e => { if (! confirm(f.dataset.tanya)) e.preventDefault(); }));

    function buat(tag, kelas, teks) {
        const el = document.createElement(tag);
        el.className = kelas;
        if (teks !== undefined) el.textContent = teks;
        return el;
    }
    /** Satu baris pilihan radio: judul + keterangan kecil. */
    function radio(nama, nilai, judul, ket, dipilih, idx) {
        const kotak = buat('div', 'form-check mb-1');
        const i = buat('input', 'form-check-input');
        i.type = 'radio'; i.name = nama; i.value = nilai; i.id = nama + '_' + idx; i.checked = dipilih;
        const l = buat('label', 'form-check-label text-break', judul);
        l.htmlFor = i.id;
        if (ket) l.append(buat('span', 'd-block small text-muted', ket));
        kotak.append(i, l);
        return kotak;
    }

    // ── Putuskan akun ──
    const mA = document.getElementById('modalAkun'), fA = mA.querySelector('form');
    const cari = mA.querySelector('[data-cari-orang]'), daftar = mA.querySelector('[data-daftar-orang]');
    let terpilih = null;
    function isiDaftar() {
        const kata = cari.value.toLowerCase().split(/\s+/).filter(Boolean);
        const pas  = orang.filter(o => kata.length ? kata.every(k => (o.nama + ' ' + o.ket).toLowerCase().includes(k)) : o.id === terpilih);
        daftar.replaceChildren(...pas.slice(0, 20).map(o => radio('karyawan_id', o.id, o.nama, o.ket, o.id === terpilih, o.id)));
        if (! pas.length) daftar.append(buat('p', 'small text-muted mb-0', kata.length ? 'Tidak ada yang cocok.' : 'Ketik nama untuk mencari.'));
        if (pas.length > 20) daftar.append(buat('p', 'small text-muted mb-0', (pas.length - 20) + ' lainnya, persempit pencarian.'));
    }
    function bagian() {
        const v = fA.elements.keputusan.value;
        mA.querySelector('[data-bagian=karyawan]').hidden = v !== 'karyawan';
        mA.querySelector('[data-bagian=catatan]').hidden = v === 'lepas';
        fA.elements.catatan.required = v === 'bukan_karyawan';
    }
    cari.addEventListener('input', isiDaftar);
    cari.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
    daftar.addEventListener('change', e => { terpilih = Number(e.target.value); });
    fA.addEventListener('change', bagian);
    fA.addEventListener('submit', e => {
        if (fA.elements.keputusan.value === 'karyawan' && ! daftar.querySelector(':checked')) { e.preventDefault(); cari.focus(); }
    });
    document.querySelectorAll('[data-akun]').forEach(b => b.addEventListener('click', function () {
        const a = JSON.parse(b.dataset.akun);
        fA.elements.sistem.value  = a.sistem;
        fA.elements.akun_id.value = a.id;
        fA.elements.catatan.value = a.catatan;
        mA.querySelector('[data-sebut]').textContent = a.namaSistem + ': ' + a.sebut;
        mA.querySelector('[data-pilihan=lepas]').hidden = ! a.keputusan;
        fA.querySelectorAll('[name=keputusan]').forEach(r => { r.checked = r.value === (a.keputusan || 'karyawan'); });
        terpilih = a.karyawan;
        cari.value = '';
        isiDaftar();
        bagian();
        bootstrap.Modal.getOrCreateInstance(mA).show();
    }));

    // ── Email akun & gedung tugas ──
    const mO = document.getElementById('modalOrang'), fO = mO.querySelector('form');
    const kotak = [...fO.querySelectorAll('[name="gedung_tugas[]"]')], semua = kotak.find(k => k.value === '*');
    const pakai = mO.querySelector('[data-usulan-gedung]');
    let usulan = null;
    function centang(kode) {
        kotak.forEach(k => { k.checked = kode.includes(k.value); });
        kunciSemua();
    }
    function kunciSemua() { kotak.forEach(k => { if (k !== semua) k.disabled = semua.checked; }); }
    fO.addEventListener('change', kunciSemua);
    pakai.addEventListener('click', () => centang(usulan));
    document.querySelectorAll('[data-orang]').forEach(b => b.addEventListener('click', function () {
        const o = JSON.parse(b.dataset.orang);
        fO.elements.id.value = o.id;
        document.getElementById('judulOrang').textContent = o.nama;
        mO.querySelector('[data-tautan-orang]').href = <?= json_encode(base_url('people/employees')) ?> + '/' + o.id + '?edit=1';
        const isi = Object.entries(o.pilihan).map(([e, dari], i) => radio('email_akun', e, e, dari + (e === o.usulan ? '. Usulan' : ''), e === o.email, i));
        isi.push(radio('email_akun', '', 'Belum ditentukan', '', o.email === '', 'kosong'));
        mO.querySelector('[data-email]').replaceChildren(...isi);
        mO.querySelectorAll('[data-nonaktif]').forEach(d => { d.hidden = ! o.gedung.includes(d.querySelector('input').value); });
        usulan = o.gedungUsulan;
        pakai.hidden = ! usulan;
        centang(o.gedung);
        bootstrap.Modal.getOrCreateInstance(mO).show();
    }));
});
</script>
<?php endif; ?>

<?= $this->endSection() ?>

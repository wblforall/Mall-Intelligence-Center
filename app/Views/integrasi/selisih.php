<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Controllers\IntegrasiSelisih as C;
use App\Libraries\PenautanIntegrasi as P;
use App\Libraries\SelisihIntegrasi as S;

$dasar   = base_url('integrasi/selisih');
$url     = static fn (array $ubah = []) => $dasar . rtrim('?' . http_build_query(array_filter(array_replace($f, ['hal' => 0], $ubah))), '?');
$kembali = '<input type="hidden" name="kembali" value="' . esc(http_build_query(array_filter($f)), 'attr') . '">';
$warna   = ['belum' => 'text-warning', 'kurang' => 'text-danger', 'sudah' => 'text-success', 'sama' => 'text-muted'];
$adaPilih = $bolehEdit && in_array('belum', array_column($rows, 'keadaan'), true);
$total   = array_sum(array_column($ringkas, 'total'));
?>
<div class="mb-3">
    <h4 class="fw-bold mb-0"><i class="bi bi-arrow-left-right me-2"></i>Selisih</h4>
    <small class="text-muted">Yang akan berubah pada tiap akun bila sistemnya mengikuti One WBL. Belum ada yang berubah di ketiga sistem itu.</small>
</div>

<div class="row g-3 mb-3">
    <?php foreach ($ringkas as $s => $r): ?>
    <div class="col-md-4"><div class="card h-100"><div class="card-body py-3">
        <div class="fw-semibold"><?= esc($r['nama']) ?></div>
        <?php if (! $r['total']): ?><p class="small text-muted mb-0 mt-2">Belum ada akun aktif yang tertaut ke karyawan.</p>
        <?php else: ?>
        <div class="fs-4 fw-bold lh-sm mt-1"><?= $r['belum'] ?><span class="fs-6 fw-normal text-muted"> belum diperiksa</span></div>
        <div class="small text-muted mt-1"><?= $r['kurang'] ?> data belum lengkap, <?= $r['sudah'] ?> sudah diperiksa, <?= $r['sama'] ?> tanpa selisih</div>
        <?php endif; ?>
    </div></div></div>
    <?php endforeach; ?>
</div>

<form method="get" action="<?= $dasar ?>" class="row g-2 align-items-end mb-3">
    <?php foreach ([
        'sistem' => ['Sistem', 'Semua sistem', P::SISTEM], 'status' => ['Status', 'Semua selisih', C::STATUS], 'isi' => ['Yang berubah', 'Semua', S::ISI],
    ] as $k => [$label, $semua, $pilihan]): ?>
    <div class="col-6 col-md-4 col-xl-2">
        <label class="form-label small fw-semibold" for="f_<?= $k ?>"><?= $label ?></label>
        <select name="<?= $k ?>" id="f_<?= $k ?>" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value=""><?= $semua ?></option>
            <?php foreach ($pilihan as $v => $n): ?><option value="<?= $v ?>" <?= $f[$k] === $v ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?>
        </select>
    </div>
    <?php endforeach; ?>
    <div class="col-6 col-md-8 col-xl-3">
        <label class="form-label small fw-semibold" for="f_cari">Cari</label>
        <input type="search" name="cari" id="f_cari" class="form-control form-control-sm" value="<?= esc($f['cari'], 'attr') ?>" placeholder="Nama, NIK, departemen">
    </div>
    <div class="col-auto d-flex gap-2">
        <button class="btn btn-sm btn-primary">Cari</button>
        <?php if (array_filter(array_diff_key($f, ['hal' => 1]))): ?><a href="<?= $dasar ?>" class="btn btn-sm btn-outline-secondary">Hapus saringan</a><?php endif; ?>
    </div>
</form>

<form method="post" action="<?= $dasar ?>/tandai" id="formTandai"><?= csrf_field() . $kembali ?></form>
<div class="card">
<div class="card-header d-flex flex-wrap align-items-center gap-2">
    <h6 class="mb-0 fw-semibold">Akun</h6><span class="badge bg-secondary"><?= $jumlah ?></span>
    <?php if ($adaPilih): ?>
    <div class="ms-auto d-flex align-items-center gap-3">
        <div class="form-check mb-0"><input type="checkbox" class="form-check-input" id="pilihSemua"><label class="form-check-label small" for="pilihSemua">Pilih semua di halaman ini</label></div>
        <button form="formTandai" class="btn btn-sm btn-primary" id="tombolTandai" disabled>Tandai sudah diperiksa</button>
    </div>
    <?php endif; ?>
</div>
<div class="card-body p-0">
<?php if (! $rows): ?>
    <p class="text-muted text-center py-4 px-3 small mb-0"><?php if (! $total): ?>Selisih baru bisa dihitung setelah akun ditautkan ke karyawan. <a href="<?= base_url('integrasi/penautan-akun') ?>">Buka Penautan Akun</a>
        <?php else: ?>Tidak ada yang cocok dengan saringan ini.<?php endif; ?></p>
<?php else: ?>
<div class="table-responsive">
<table class="table align-top mb-0 table-cardify">
<thead><tr><th class="ps-3">Karyawan</th><th>Sistem</th><th>Yang berubah</th><th>Atasan di One WBL</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($rows as $r): $k = $r['karyawan']; $id = $r['sistem'] . ':' . $r['akun_id']; ?>
<tr>
    <td class="ps-3 cardify-title"><div class="d-flex gap-2">
        <?php if ($bolehEdit && $r['keadaan'] === 'belum'): ?><input type="checkbox" class="form-check-input flex-shrink-0" form="formTandai" name="pilih[]" value="<?= $id . ':' . $r['sidik'] ?>" aria-label="Pilih <?= esc($k['nama'], 'attr') ?>, <?= P::SISTEM[$r['sistem']] ?>"><?php endif; ?>
        <div><div class="fw-semibold text-break"><?= esc($k['nama']) ?></div><div class="small text-muted fw-normal"><?= esc($k['jabatan'] ?: 'Jabatan belum diisi') ?></div></div>
    </div></td>
    <td class="small text-nowrap" data-label="Sistem"><?= P::SISTEM[$r['sistem']] ?></td>
    <td class="small" data-label="Yang berubah"><div>
        <?php foreach ($r['selisih'] as $i => $x): ?>
        <div class="<?= $i ? 'mt-2' : '' ?>">
            <span class="fw-semibold"><?= S::ISI[$x['isi']] ?>:</span> <span class="text-muted text-break"><?= esc($x['lama']) ?></span> <span aria-label="menjadi">→</span> <span class="text-break <?= $x['kurang'] ? 'text-danger' : '' ?>"><?= esc($x['baru']) ?></span>
            <div class="text-muted"><?= esc($x['dampak']) ?></div>
        </div>
        <?php endforeach; ?>
        <?php if (! $r['selisih']): ?><span class="text-muted">Tidak ada</span><?php endif; ?>
    </div></td>
    <td class="small" data-label="Atasan di One WBL"><div><?php if ($r['atasan']): ?><?= esc($r['atasan']['nama']) ?><div class="text-muted"><?= esc($r['atasan']['jabatan']) ?></div><?php else: ?><span class="text-muted">Tidak ada</span><?php endif; ?></div></td>
    <td class="small" data-label="Status"><div><span class="<?= $warna[$r['keadaan']] ?>"><?= C::STATUS[$r['keadaan']] ?></span>
        <?php if ($r['keadaan'] === 'sudah'): ?><div class="text-muted"><?= esc($r['diperiksa']['oleh'] ?? '') ?> <?= date('d/m/Y H.i', strtotime($r['diperiksa']['diperiksa_pada'])) ?></div><?php endif; ?></div></td>
    <td class="text-end pe-3 cardify-actions"><?php if ($bolehEdit && $r['keadaan'] === 'sudah'): ?>
        <form method="post" action="<?= $dasar ?>/batalkan"><?= csrf_field() . $kembali ?><input type="hidden" name="sistem" value="<?= $r['sistem'] ?>"><input type="hidden" name="akun_id" value="<?= $r['akun_id'] ?>">
            <button class="btn btn-sm btn-outline-secondary">Batalkan</button></form>
    <?php elseif ($bolehEdit && $r['kurang']): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('integrasi/penautan-akun') ?>?<?= esc(http_build_query(['cari' => $k['nama']]), 'attr') ?>">Lengkapi</a>
    <?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</div></div>
<?php if ($halaman > 1): ?>
<div class="d-flex justify-content-center align-items-center gap-3 mt-3">
    <a class="btn btn-sm btn-outline-secondary <?= $f['hal'] <= 1 ? 'disabled' : '' ?>" href="<?= esc($url(['hal' => $f['hal'] - 1]), 'attr') ?>">Sebelumnya</a>
    <span class="small text-muted">Halaman <?= $f['hal'] ?> dari <?= $halaman ?></span>
    <a class="btn btn-sm btn-outline-secondary <?= $f['hal'] >= $halaman ? 'disabled' : '' ?>" href="<?= esc($url(['hal' => $f['hal'] + 1]), 'attr') ?>">Berikutnya</a>
</div>
<?php endif; ?>
<?php if ($adaPilih): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const semua = document.getElementById('pilihSemua'), tombol = document.getElementById('tombolTandai');
    const kotak = [...document.querySelectorAll('[name="pilih[]"]')];
    function hitung() {
        const n = kotak.filter(k => k.checked).length;
        tombol.disabled = ! n;
        tombol.textContent = n ? 'Tandai ' + n + ' sudah diperiksa' : 'Tandai sudah diperiksa';
        semua.checked = n === kotak.length;
        semua.indeterminate = n > 0 && n < kotak.length;
    }
    semua.addEventListener('change', () => { kotak.forEach(k => { k.checked = semua.checked; }); hitung(); });
    kotak.forEach(k => k.addEventListener('change', hitung));
    hitung();
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>

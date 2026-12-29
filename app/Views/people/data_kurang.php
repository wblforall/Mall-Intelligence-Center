<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
use App\Libraries\DataKurang;

$url = fn (array $ubah = []) => base_url('people/data-kurang') . rtrim('?' . http_build_query(array_filter(
    $ubah + ['dept' => $fDept ?: null, 'jenis' => $fJenis ?: null, 'akun' => $fAkun ?: null],
    static fn ($v) => $v !== null && $v !== ''
)), '?');
?>

<div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
    <a href="<?= base_url('people/employees') ?>" class="btn btn-sm btn-outline-secondary" aria-label="Kembali ke Data Karyawan"><i class="bi bi-arrow-left"></i></a>
    <h4 class="fw-bold mb-0">Data Kurang</h4>
    <a href="<?= $url(['export' => 'xlsx']) ?>" class="btn btn-sm btn-outline-success ms-auto">
        <i class="bi bi-download me-1"></i>Download Excel
    </a>
</div>
<p class="small text-muted mb-4">
    <?= $jumlahKurang ?> dari <?= $jumlahKaryawan ?> karyawan yang masih bekerja perlu dilengkapi.
    <?php if ($jumlahBerakun): ?><?= $jumlahBerakun ?> di antaranya punya akun One WBL dan ditampilkan paling atas.<?php endif; ?>
</p>

<!-- Ringkasan: kartu sekaligus tombol saring -->
<div class="row g-3 mb-4">
    <?php foreach (DataKurang::JENIS as $k => [$label, $ikon]): $n = $ringkas[$k]; ?>
    <div class="col-6 col-lg-4">
        <a href="<?= $url(['jenis' => $fJenis === $k ? null : $k]) ?>" <?= $fJenis === $k ? 'aria-current="true"' : '' ?>
           class="card h-100 text-decoration-none <?= $fJenis === $k ? 'border-primary' : '' ?>">
            <div class="card-body py-3">
                <div class="small text-muted mb-1"><i class="bi <?= $ikon ?> me-1"></i><?= $label ?></div>
                <div class="fs-4 fw-bold <?= $n['jumlah'] ? '' : 'text-success' ?>"><?= $n['jumlah'] ?></div>
                <div class="small text-muted"><?= ! $n['jumlah'] ? 'Tidak ada' : ($n['berakun'] ? $n['berakun'] . ' punya akun One WBL' : 'Belum punya akun One WBL') ?></div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<form method="get" class="row g-2 align-items-end mb-3">
    <?php if ($fJenis): ?><input type="hidden" name="jenis" value="<?= esc($fJenis) ?>"><?php endif; ?>
    <div class="col-sm-6 col-lg-4">
        <label class="form-label small fw-semibold" for="fDept">Departemen</label>
        <select name="dept" id="fDept" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua departemen</option>
            <?php foreach ($departments as $d): ?>
            <option value="<?= $d['id'] ?>" <?= $fDept === (int) $d['id'] ? 'selected' : '' ?>><?= esc($d['label']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-sm-6 col-lg-3">
        <label class="form-label small fw-semibold" for="fAkun">Akun One WBL</label>
        <select name="akun" id="fAkun" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua</option>
            <option value="ada" <?= $fAkun === 'ada' ? 'selected' : '' ?>>Punya akun</option>
            <option value="belum" <?= $fAkun === 'belum' ? 'selected' : '' ?>>Belum punya akun</option>
        </select>
    </div>
    <?php if ($fDept || $fJenis || $fAkun): ?>
    <div class="col-auto"><a href="<?= base_url('people/data-kurang') ?>" class="btn btn-sm btn-outline-secondary">Hapus saringan</a></div>
    <?php endif; ?>
</form>

<div class="card">
<div class="card-header d-flex align-items-center">
    <h6 class="mb-0 fw-semibold"><?= $fJenis ? esc(DataKurang::JENIS[$fJenis][0]) : 'Semua yang kurang' ?></h6>
    <span class="badge bg-secondary ms-2"><?= count($rows) ?></span>
</div>
<div class="card-body p-0">
<?php if (! $rows): ?>
<p class="text-muted text-center py-4 small mb-0">Tidak ada data yang kurang pada saringan ini.</p>
<?php else: ?>
<div class="table-responsive">
<table class="table table-hover align-middle mb-0 table-cardify">
<thead><tr>
    <th class="ps-3">Karyawan</th><th>Departemen</th><th>Akun One WBL</th><th>Yang kurang</th><th></th>
</tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
    <td class="ps-3 cardify-title">
        <div class="fw-semibold"><?= esc($r['nama']) ?></div>
        <div class="small text-muted"><?= esc($r['jabatan'] ?: '—') ?></div>
    </td>
    <td class="small" data-label="Departemen"><?= esc($labelDept($r)) ?></td>
    <td class="small text-break" data-label="Akun One WBL">
        <?php if (DataKurang::punyaAkun($r)): ?><?= esc(DataKurang::labelAkun($r)) ?>
        <?php else: ?><span class="text-muted">Belum ada</span><?php endif; ?>
    </td>
    <td class="small" data-label="Yang kurang">
        <?php if ($fJenis): ?>
        <span class="text-break"><?= esc($r['kurang'][$fJenis]) ?></span>
        <?php else: ?>
        <div><?php foreach ($r['kurang'] as $k => $ket): ?>
            <div class="text-break"><?= esc(DataKurang::JENIS[$k][0]) ?><?php
                if (! in_array($ket, ['Belum diisi', 'Belum dipilih', \App\Libraries\GedungTugas::BELUM], true)): ?><span class="text-muted">: <?= esc($ket) ?></span><?php endif; ?></div>
        <?php endforeach; ?></div>
        <?php endif; ?>
    </td>
    <td class="text-end pe-3 cardify-actions">
        <a href="<?= base_url('people/employees/' . $r['id'] . ($bolehEdit ? '?edit=1' : '')) ?>" class="btn btn-sm btn-outline-secondary text-nowrap">
            <?php if ($bolehEdit): ?><i class="bi bi-pencil me-1"></i>Edit<?php else: ?><i class="bi bi-eye me-1"></i>Lihat<?php endif; ?>
        </a>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</div>
</div>

<?= $this->endSection() ?>

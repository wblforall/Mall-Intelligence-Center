<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\PadananIntegrasi as D;
use App\Libraries\PenautanIntegrasi as P;

$dasar   = base_url('integrasi/padanan');
$kembali = '<input type="hidden" name="kembali" value="' . esc(http_build_query(array_filter($f)), 'attr') . '">';
?>
<div class="mb-3">
    <h4 class="fw-bold mb-0"><i class="bi bi-diagram-2 me-2"></i>Padanan Departemen</h4>
    <small class="text-muted">Departemen lama di OpsJobs, FlowStore, dan e-Sign masuk ke departemen One WBL yang mana. Belum ada yang berubah di ketiga sistem itu.</small>
</div>

<div class="row g-3 mb-3">
    <?php foreach ($sistem as $r): $selesai = $r['total'] - $r['belum']; ?>
    <div class="col-md-4"><div class="card h-100"><div class="card-body py-3">
        <div class="fw-semibold"><?= esc($r['nama']) ?></div>
        <?php if (! $r['total']): ?><p class="small text-muted mb-0 mt-2">Daftar akun belum pernah ditarik.</p>
        <?php else: ?>
        <div class="fs-4 fw-bold lh-sm mt-1"><?= $selesai ?><span class="fs-6 fw-normal text-muted"> dari <?= $r['total'] ?> nama diputuskan</span></div>
        <div class="progress mt-2" style="height:6px" role="progressbar" aria-label="Kemajuan <?= esc($r['nama']) ?>" aria-valuenow="<?= $selesai ?>" aria-valuemin="0" aria-valuemax="<?= $r['total'] ?>">
            <div class="progress-bar" style="width:<?= round($selesai / $r['total'] * 100, 1) ?>%"></div>
        </div>
        <?php endif; ?>
    </div></div></div>
    <?php endforeach; ?>
</div>

<form method="get" action="<?= $dasar ?>" class="row g-2 align-items-end mb-3">
    <div class="col-6 col-lg-3">
        <label class="form-label small fw-semibold" for="fSistem">Sistem</label>
        <select name="sistem" id="fSistem" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua sistem</option>
            <?php foreach (P::SISTEM as $k => $n): ?><option value="<?= $k ?>" <?= $f['sistem'] === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-6 col-lg-3">
        <label class="form-label small fw-semibold" for="fStatus">Status</label>
        <select name="status" id="fStatus" class="form-select form-select-sm" onchange="this.form.submit()">
            <?php foreach (['' => 'Semua status', 'belum' => 'Belum diputuskan', 'sudah' => 'Sudah diputuskan'] as $k => $n): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?>
        </select>
    </div>
    <?php if (array_filter($f)): ?><div class="col-auto"><a href="<?= $dasar ?>" class="btn btn-sm btn-outline-secondary">Hapus saringan</a></div><?php endif; ?>
</form>

<div class="card">
<div class="card-header d-flex align-items-center gap-2"><h6 class="mb-0 fw-semibold">Departemen lama</h6><span class="badge bg-secondary"><?= count($rows) ?></span></div>
<div class="card-body p-0">
<?php if (! $rows): ?><p class="text-muted text-center py-4 px-3 small mb-0">Tidak ada yang cocok dengan saringan ini.</p>
<?php else: ?>
<div class="table-responsive">
<table class="table table-hover align-top mb-0 table-cardify">
<thead><tr><th class="ps-3">Nama lama</th><th>Sistem</th><th>Akun aktif</th><th>Departemen pemilik akun sekarang</th><th>Padanan</th><th></th></tr></thead>
<tbody>
<?php foreach ($rows as $b): ?>
<tr>
    <td class="ps-3 cardify-title fw-semibold text-break"><?= esc(D::sebut($b['nama'])) ?></td>
    <td class="small" data-label="Sistem"><?= P::SISTEM[$b['sistem']] ?></td>
    <td class="small" data-label="Akun aktif"><?= $b['aktif'] ?></td>
    <td class="small" data-label="Pemilik akun"><div>
        <?php foreach ($b['pemilik'] as $d => $n): ?><div><?= esc($dept[$d]) ?> <span class="text-muted">(<?= $n ?>)</span></div><?php endforeach; ?>
        <?php foreach (['tanpa_dept' => 'Langsung di divisi', 'bukan' => 'Bukan karyawan WBL', 'belum' => 'Belum ditautkan'] as $k => $n): if ($b[$k]): ?><div class="text-muted"><?= $n ?> (<?= $b[$k] ?>)</div><?php endif; endforeach; ?>
        <?php if (! $b['aktif']): ?><span class="text-muted">—</span><?php endif; ?>
    </div></td>
    <td class="small" data-label="Padanan"><div>
        <?php if ($b['cara'] === null): ?><span class="text-warning"><?= $b['hilang'] ? 'Departemen tujuannya sudah dihapus, pilih lagi' : 'Belum diputuskan' ?></span>
        <?php else: ?><span class="<?= $b['cara'] === 'departemen' ? 'fw-semibold' : '' ?>"><?= esc(D::hasil($b, $dept)) ?></span><?php endif; ?>
        <?php if ($b['catatan']): ?><div class="text-muted text-break"><?= esc($b['catatan']) ?></div><?php endif; ?>
    </div></td>
    <td class="text-end pe-3 cardify-actions"><?php if ($bolehEdit): ?>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-padanan="<?= esc(json_encode(['sistem' => $b['sistem'], 'nama' => $b['nama'],
            'judul' => P::SISTEM[$b['sistem']] . ': ' . D::sebut($b['nama']), 'cara' => $b['cara'], 'dept' => $b['dept_id'] ?? array_key_first($b['pemilik']), 'catatan' => (string) $b['catatan']]), 'attr') ?>"><?= $b['cara'] === null ? 'Putuskan' : 'Ubah' ?></button>
    <?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</div></div>

<?php if ($bolehEdit): ?>
<div class="modal fade" id="modalPadanan" tabindex="-1" aria-labelledby="judulPadanan" aria-hidden="true">
<div class="modal-dialog modal-dialog-scrollable"><form method="post" action="<?= $dasar ?>/putuskan" class="modal-content">
    <?= csrf_field() . $kembali ?>
    <input type="hidden" name="sistem"><input type="hidden" name="nama">
    <div class="modal-header">
        <h5 class="modal-title text-break" id="judulPadanan"></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
    </div>
    <div class="modal-body">
        <?php foreach ([
            'departemen' => 'Semua akun dan data lamanya masuk ke satu departemen.',
            'orang'      => 'Isinya campuran, jadi tiap akun mengikuti data pemiliknya di One WBL.',
            'tetap'      => 'Akun sistem atau orang luar yang tidak ikut struktur WBL.',
            'batal'      => 'Kembali ke belum diputuskan.',
        ] as $v => $ket): ?>
        <div class="form-check mb-2" data-pilihan="<?= $v ?>">
            <input class="form-check-input" type="radio" name="cara" value="<?= $v ?>" id="cr_<?= $v ?>" required>
            <label class="form-check-label" for="cr_<?= $v ?>"><?= D::CARA[$v] ?? 'Batalkan keputusan' ?><span class="d-block small text-muted"><?= $ket ?></span></label>
        </div>
        <?php if ($v === 'departemen'): ?>
        <div class="ms-4 mb-3" data-tujuan>
            <select name="dept_id" class="form-select form-select-sm" aria-label="Departemen tujuan">
                <option value="">Pilih departemen</option>
                <?php foreach ($dept as $id => $n): ?><option value="<?= $id ?>"><?= esc($n) ?></option><?php endforeach; ?>
            </select>
        </div>
        <?php endif; endforeach; ?>
        <label class="form-label small fw-semibold" for="catatanPadanan">Catatan</label>
        <input type="text" name="catatan" id="catatanPadanan" class="form-control form-control-sm" maxlength="255">
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-sm btn-primary">Simpan</button>
    </div>
</form></div></div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const m = document.getElementById('modalPadanan'), f = m.querySelector('form');
    function tujuan() {
        const ya = f.elements.cara.value === 'departemen';
        m.querySelector('[data-tujuan]').hidden = ! ya;
        f.elements.dept_id.required = ya;
    }
    f.addEventListener('change', tujuan);
    document.querySelectorAll('[data-padanan]').forEach(b => b.addEventListener('click', function () {
        const p = JSON.parse(b.dataset.padanan);
        f.elements.sistem.value = p.sistem;
        f.elements.nama.value = p.nama;
        f.elements.catatan.value = p.catatan;
        f.elements.dept_id.value = p.dept || '';
        document.getElementById('judulPadanan').textContent = p.judul;
        m.querySelector('[data-pilihan=batal]').hidden = ! p.cara;
        f.querySelectorAll('[name=cara]').forEach(r => { r.checked = r.value === (p.cara || 'departemen'); });
        tujuan();
        bootstrap.Modal.getOrCreateInstance(m).show();
    }));
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\SakelarIntegrasi as S;

$dasar = base_url('integrasi/sakelar');
$arti  = [
    'mati'  => 'One WBL tidak mengirim data. Sistem ini memakai salinan terakhir dan cara lama.',
    'uji'   => 'Data dikirim, tetapi sistem ini tetap memakai cara lama.',
    'nyala' => 'Departemen, jabatan, penyetuju, dan akses mengikuti One WBL.',
];
$warna = ['mati' => 'bg-secondary', 'uji' => 'bg-warning text-dark', 'nyala' => 'bg-success'];
$tombol = static fn (string $s, string $nama, string $ke, string $teks, string $kelas, bool $wajib, bool $kunci = false) =>
    '<button type="button" class="btn btn-sm ' . $kelas . '" ' . ($kunci ? 'disabled ' : '') . 'data-sakelar="'
    . esc(json_encode(['sistem' => $s, 'nama' => $nama, 'ke' => $ke, 'teks' => $teks, 'wajib' => $wajib]), 'attr') . '">' . $teks . '</button>';
?>
<div class="mb-3">
    <h4 class="fw-bold mb-0"><i class="bi bi-toggle-on me-2"></i>Sakelar</h4>
    <small class="text-muted">Kapan OpsJobs, FlowStore, dan e-Sign mulai mengikuti One WBL. Ketiganya dinyalakan pada jam yang sama.</small>
</div>

<div class="card mb-3"><div class="card-body py-3 d-flex flex-wrap align-items-end gap-3">
    <div class="me-auto">
        <div class="fw-semibold">Rencana pergantian</div>
        <div class="<?= $jadwal ? 'fs-5 fw-bold' : 'text-muted' ?>"><?= $jadwal ? date('d/m/Y H.i', strtotime($jadwal)) : 'Belum ditentukan' ?></div>
        <div class="small text-muted">Hanya pengingat. Sistem tidak menyala sendiri pada jam ini.</div>
    </div>
    <?php if ($boleh): ?>
    <form method="post" action="<?= $dasar ?>/jadwal" class="d-flex flex-wrap align-items-end gap-2"><?= csrf_field() ?>
        <div><label class="form-label small fw-semibold" for="jadwal">Tanggal dan jam</label>
            <input type="datetime-local" name="jadwal" id="jadwal" class="form-control form-control-sm" value="<?= $jadwal ? date('Y-m-d\TH:i', strtotime($jadwal)) : '' ?>"></div>
        <button class="btn btn-sm btn-primary">Simpan</button>
        <?php if ($jadwal): ?><button class="btn btn-sm btn-outline-secondary" name="hapus" value="1">Hapus</button><?php endif; ?>
    </form>
    <?php endif; ?>
</div></div>

<div class="row g-3 mb-3">
<?php foreach ($sistem as $s => $r): $lulus = count(array_filter(array_column($r['syarat'], 'ok'))); ?>
<div class="col-lg-4"><div class="card h-100">
    <div class="card-body d-flex flex-column">
        <div class="d-flex align-items-center gap-2"><h6 class="fw-semibold mb-0"><?= esc($r['nama']) ?></h6><span class="badge <?= $warna[$r['status']] ?>"><?= S::STATUS[$r['status']] ?></span></div>
        <p class="small text-muted mt-2 mb-0"><?= $arti[$r['status']] ?></p>
        <?php if ($r['baris']['diubah_pada'] ?? null): ?><p class="small text-muted mb-0"><?= esc($r['baris']['oleh'] ?? '') ?>, <?= date('d/m/Y H.i', strtotime($r['baris']['diubah_pada'])) ?><?= $r['baris']['alasan'] ? '. ' . esc($r['baris']['alasan']) : '' ?></p><?php endif; ?>
        <div class="fw-semibold small mt-3 mb-1">Syarat Nyala: <?= $lulus ?> dari <?= count($r['syarat']) ?> lulus</div>
        <ul class="list-unstyled small mb-3">
            <?php foreach ($r['syarat'] as $x): ?>
            <li class="d-flex gap-2 py-1"><i class="bi <?= $x['ok'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle text-danger' ?>" role="img" aria-label="<?= $x['ok'] ? 'Lulus' : 'Belum' ?>"></i>
                <div><?= $x['teks'] ?><?php if (! $x['ok']): ?><div><?php if ($x['ke']): ?><a href="<?= esc(base_url($x['ke']), 'attr') ?>"><?= $x['ket'] ?></a><?php else: ?><span class="text-muted"><?= $x['ket'] ?></span><?php endif; ?></div><?php endif; ?></div></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($boleh): ?><div class="mt-auto d-flex flex-wrap gap-2">
            <?php if ($r['status'] === 'uji'): ?>
                <?= $tombol($s, $r['nama'], 'nyala', 'Nyalakan', 'btn-primary', false, ! $r['lulus']) ?>
                <?= $tombol($s, $r['nama'], 'mati', 'Matikan', 'btn-outline-secondary', true) ?>
            <?php elseif ($r['status'] === 'nyala'): ?><?= $tombol($s, $r['nama'], 'uji', 'Kembalikan ke Uji', 'btn-outline-danger', true) ?>
            <?php else: ?><?= $tombol($s, $r['nama'], 'uji', 'Pindah ke Uji', 'btn-primary', false) ?><?php endif; ?>
        </div><?php endif; ?>
    </div>
</div></div>
<?php endforeach; ?>
</div>
<?php if (! $boleh): ?><p class="small text-muted">Sakelar dan rencana hanya bisa diubah pemegang hak setuju Integrasi.</p><?php endif; ?>

<?php if ($riwayat): ?>
<div class="card"><div class="card-header"><h6 class="mb-0 fw-semibold">Riwayat</h6></div>
<ul class="list-group list-group-flush small">
    <?php foreach ($riwayat as $h): ?><li class="list-group-item d-flex flex-wrap gap-2 justify-content-between"><span><?= esc($h['target_label']) ?></span><span class="text-muted"><?= esc($h['user_name']) ?>, <?= date('d/m/Y H.i', strtotime($h['created_at'])) ?></span></li><?php endforeach; ?>
</ul></div>
<?php endif; ?>

<?php if ($boleh): ?>
<div class="modal fade" id="modalSakelar" tabindex="-1" aria-labelledby="judulSakelar" aria-hidden="true">
<div class="modal-dialog"><form method="post" action="<?= $dasar ?>/ubah" class="modal-content">
    <?= csrf_field() ?><input type="hidden" name="sistem"><input type="hidden" name="ke">
    <div class="modal-header"><h5 class="modal-title" id="judulSakelar"></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body">
        <p id="isiSakelar"></p>
        <label class="form-label small fw-semibold" for="alasan">Alasan <span class="fw-normal text-muted" id="opsional">(boleh kosong)</span></label>
        <input type="text" name="alasan" id="alasan" class="form-control form-control-sm" maxlength="255">
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-sm btn-primary" id="kirimSakelar"></button></div>
</form></div></div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const m = document.getElementById('modalSakelar'), f = m.querySelector('form');
    const isi = {
        nyala: 'Departemen, jabatan, penyetuju, dan akses di sistem ini akan mengikuti One WBL. Pastikan backup keempat sistem sudah ada.',
        mati: 'Data karyawan dan tautan berhenti dikirim. Orang yang resign harus ditutup akunnya secara manual, dan sistem itu akan memperingatkan bahwa datanya tidak masuk.',
        uji: 'Data tetap dikirim, tetapi sistem ini memakai cara lama.',
    };
    document.querySelectorAll('[data-sakelar]').forEach(b => b.addEventListener('click', function () {
        const p = JSON.parse(b.dataset.sakelar);
        f.elements.sistem.value = p.sistem;
        f.elements.ke.value = p.ke;
        f.elements.alasan.value = '';
        f.elements.alasan.required = p.wajib;
        document.getElementById('opsional').hidden = p.wajib;
        document.getElementById('judulSakelar').textContent = p.teks + ': ' + p.nama;
        document.getElementById('isiSakelar').textContent = isi[p.ke];
        document.getElementById('kirimSakelar').textContent = p.teks;
        bootstrap.Modal.getOrCreateInstance(m).show();
    }));
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>

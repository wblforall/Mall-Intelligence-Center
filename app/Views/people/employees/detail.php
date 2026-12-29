<?= $this->extend('layouts/main') ?>
<?= $this->section('styles') ?>
<style>
.emp-photo { width:80px; height:80px; border-radius:50%; object-fit:cover; }
.emp-photo-placeholder { width:80px; height:80px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:2rem; font-weight:700; background:var(--c-avatar-bg); color:var(--c-avatar-fg); }
.emp-photo, .emp-photo-placeholder { flex-shrink:0; }
@media (max-width: 575.98px) { .emp-photo, .emp-photo-placeholder { width:48px; height:48px; font-size:1.25rem; } }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>

<?php
$sc = ['aktif'=>'success','resign'=>'secondary','cuti_panjang'=>'warning','pensiun'=>'info'];
$statusColor = $sc[$employee['status']] ?? 'secondary';
$statusLabel = ucfirst(str_replace('_', ' ', $employee['status']));
?>

<!-- Header -->
<div class="d-flex align-items-center gap-3 mb-4 anim-fade-up" style="animation-delay:.05s">
    <a href="<?= base_url('people/employees') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
    <?php if ($employee['foto']): ?>
    <img src="<?= base_url('people/photo/' . $employee['foto']) ?>" class="emp-photo">
    <?php else: ?>
    <div class="emp-photo-placeholder"><?= strtoupper(substr($employee['nama'], 0, 1)) ?></div>
    <?php endif; ?>
    <div class="flex-grow-1">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h4 class="fw-bold mb-0"><?= esc($employee['nama']) ?></h4>
            <span class="badge bg-<?= $statusColor ?>-subtle text-<?= $statusColor ?>"><?= $statusLabel ?></span>
        </div>
        <div class="text-muted small mt-1 d-flex flex-wrap gap-3">
            <?php if ($employee['nik']): ?><span><i class="bi bi-person-badge me-1"></i><?= esc($employee['nik']) ?></span><?php endif; ?>
            <?php if ($employee['jabatan']): ?><span><i class="bi bi-briefcase me-1"></i><?= esc($employee['jabatan']) ?></span><?php endif; ?>
            <?php if ($employee['dept_name']): ?><span><i class="bi bi-diagram-3 me-1"></i><?= esc(\App\Models\DepartmentModel::label((int) $employee['dept_id'], $employee['dept_name'])) ?></span><?php endif; ?>
            <span><i class="bi bi-calendar-check me-1"></i>Masuk <?= ! empty($employee['tanggal_masuk']) ? date('d M Y', strtotime($employee['tanggal_masuk'])) : '—' ?> · <?= $employee['masa_kerja'] ?></span>
        </div>
    </div>
    <button class="btn btn-sm btn-outline-secondary ms-auto" data-bs-toggle="modal" data-bs-target="#editModal">
        <i class="bi bi-pencil me-1"></i> Edit
    </button>
</div>

<!-- Info Card -->
<div class="card mb-4 anim-fade-up" style="animation-delay:.1s">
<div class="card-header"><h6 class="mb-0 fw-semibold"><i class="bi bi-person me-2"></i>Informasi Karyawan</h6></div>
<div class="card-body">
    <div class="row g-3" style="font-size:.88rem">
        <div class="col-md-4">
            <div class="text-muted small">Jenis Kelamin</div>
            <div><?= $employee['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($employee['jenis_kelamin'] === 'P' ? 'Perempuan' : '—') ?></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">Tanggal Lahir</div>
            <div><?= $employee['tanggal_lahir'] ? date('d M Y', strtotime($employee['tanggal_lahir'])) : '—' ?></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">No. HP</div>
            <div><?= $employee['no_hp'] ? esc($employee['no_hp']) : '—' ?></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">Email Pribadi</div>
            <div><?= $employee['email'] ? esc($employee['email']) : '—' ?></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">Email Kerja</div>
            <div><?= $employee['email_kerja'] ? esc($employee['email_kerja']) : '—' ?></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">Email Akun</div>
            <div><?= ! empty($employee['email_akun']) ? esc($employee['email_akun']) : '—' ?></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">Gedung Tugas</div>
            <div><?= esc(\App\Libraries\GedungTugas::label($employee['gedung_tugas'] ?? null, $gedungNama)) ?></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">Tanggal Masuk</div>
            <div><?= ! empty($employee['tanggal_masuk']) ? date('d M Y', strtotime($employee['tanggal_masuk'])) : '—' ?></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">Masa Kerja</div>
            <div class="fw-semibold"><?= $employee['masa_kerja'] ?></div>
        </div>
        <?php
        $infoRows = [
            'Status Kontrak'     => $employee['status_kontrak'] ?? '',
            'Akhir Kontrak'      => ! empty($employee['tanggal_akhir_kontrak']) ? date('d M Y', strtotime($employee['tanggal_akhir_kontrak'])) : '',
            'Project (Sumber Gaji)' => $employee['project'] ?? '',
            'NIK KTP'            => $employee['nik_ktp'] ?? '',
            'No. Kartu Keluarga' => $employee['no_kk'] ?? '',
            'No. NPWP (15 digit)' => $employee['no_npwp'] ?? '',
            'No. NPWP-16'        => $employee['no_npwp16'] ?? '',
            // Digabung lewat array + implode, bukan sambung string: kalau
            // jenjangnya kosong sementara tahun/IPK terisi, penyambungan
            // langsung meninggalkan "·" menggantung di depan.
            'Pendidikan Terakhir' => implode(' · ', array_filter([
                $employee['pendidikan'] ?? '',
                ! empty($employee['tahun_lulus']) ? 'lulus ' . $employee['tahun_lulus'] : '',
                ! empty($employee['ipk']) ? 'IPK ' . number_format((float) $employee['ipk'], 2) : '',
            ], static fn ($v) => $v !== '')),
            'Sekolah / Perguruan Tinggi' => $employee['institusi'] ?? '',
            'Jurusan / Fakultas' => $employee['jurusan'] ?? '',
            'Status Pernikahan'  => $employee['status_pernikahan'] ?? '',
            'Agama'              => $employee['agama'] ?? '',
            'Jabatan Sebelumnya' => $employee['jabatan_sebelumnya'] ?? '',
        ];
        foreach ($infoRows as $label => $val): ?>
        <div class="col-md-4">
            <div class="text-muted small"><?= $label ?></div>
            <div><?= $val !== '' ? esc($val) : '—' ?></div>
        </div>
        <?php endforeach; ?>
        <?php if (! empty($employee['alamat'])): ?>
        <div class="col-md-6">
            <div class="text-muted small">Alamat (Balikpapan)</div>
            <div><?= esc($employee['alamat']) ?></div>
        </div>
        <?php endif; ?>
        <?php if (! empty($employee['alamat_non_bpn'])): ?>
        <div class="col-md-6">
            <div class="text-muted small">Alamat (Non-Balikpapan)</div>
            <div><?= esc($employee['alamat_non_bpn']) ?></div>
        </div>
        <?php endif; ?>
        <?php if ($employee['catatan']): ?>
        <div class="col-12">
            <div class="text-muted small">Catatan</div>
            <div><?= esc($employee['catatan']) ?></div>
        </div>
        <?php endif; ?>
    </div>
</div>
</div>

<!-- Akun Login -->
<div class="card mb-4 anim-fade-up" id="account" style="animation-delay:.13s">
<div class="card-header"><h6 class="mb-0 fw-semibold"><i class="bi bi-key me-2"></i>Akun Login</h6></div>
<div class="card-body">
<?php if (! empty($linkedUser)): ?>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Terhubung</span>
        <span class="small text-muted text-break" style="min-width:0">Email login: <strong><?= esc($linkedUser['email']) ?></strong> · Role: <strong><?= esc(ucfirst($linkedUser['role'] ?? '-')) ?></strong><?= empty($linkedUser['is_active']) ? ' · <span class="text-danger">nonaktif</span>' : '' ?></span>
    </div>
<?php else: ?>
    <p class="small text-muted mb-3">Karyawan ini belum punya akun untuk login ke sistem. Buatkan akun di bawah — password awal <strong>acak</strong> akan dikirim ke email karyawan & ditampilkan ke Anda, dan wajib diganti saat login pertama.</p>
    <form method="POST" action="<?= base_url('people/employees/'.$employee['id'].'/create-account') ?>" class="row g-2 align-items-end">
        <?= csrf_field() ?>
        <div class="col-md-5">
            <label class="form-label small mb-1">Email login</label>
            <select name="email" class="form-select form-select-sm" required>
                <option value="">— Pilih email —</option>
                <?php if (! empty($employee['email_kerja'])): ?>
                <option value="<?= esc($employee['email_kerja']) ?>" selected>
                    <?= esc($employee['email_kerja']) ?> (kerja)
                </option>
                <?php endif; ?>
                <?php if (! empty($employee['email'])): ?>
                <option value="<?= esc($employee['email']) ?>" <?= empty($employee['email_kerja']) ? 'selected' : '' ?>>
                    <?= esc($employee['email']) ?> (pribadi)
                </option>
                <?php endif; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small mb-1">Role</label>
            <select name="role_id" class="form-select form-select-sm" required>
                <option value="">— Pilih role —</option>
                <?php foreach (($roles ?? []) as $r): ?>
                    <option value="<?= $r['id'] ?>"><?= esc($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-sm btn-primary w-100" onclick="return confirm('Buatkan akun login untuk karyawan ini?')"><i class="bi bi-person-plus me-1"></i>Buatkan Akun</button>
        </div>
    </form>
    <?php if (! empty($unlinkedUsers)): ?>
    <div class="d-flex align-items-center my-3"><hr class="flex-grow-1"><span class="small text-muted px-2">atau tautkan ke akun yang sudah ada</span><hr class="flex-grow-1"></div>
    <form method="POST" action="<?= base_url('people/employees/'.$employee['id'].'/link-account') ?>" class="row g-2 align-items-end">
        <?= csrf_field() ?>
        <div class="col-md-9">
            <label class="form-label small mb-1">Pilih akun user (belum tertaut ke karyawan)</label>
            <select name="user_id" class="form-select form-select-sm" required>
                <option value="">— Pilih akun —</option>
                <?php foreach ($unlinkedUsers as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= esc($u['name']) ?> · <?= esc($u['email']) ?> (<?= esc(ucfirst($u['role'] ?? '-')) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-sm btn-outline-primary w-100" onclick="return confirm('Tautkan karyawan ini ke akun yang dipilih?')"><i class="bi bi-link-45deg me-1"></i>Tautkan</button>
        </div>
    </form>
    <?php endif; ?>
<?php endif; ?>
</div>
</div>

<!-- Akses Aplikasi (Portal) -->
<div class="card mb-4 anim-fade-up" id="app-access" style="animation-delay:.14s">
<div class="card-header"><h6 class="mb-0 fw-semibold"><i class="bi bi-grid-3x3-gap me-2"></i>Akses Aplikasi</h6></div>
<div class="card-body">

<?php /* Peringatan SEBELUM status karyawan diubah. Menonaktifkan akun di
         aplikasi tujuan tidak menyentuh alur persetujuan di sana, jadi dokumen
         yang menunggu orang ini akan berhenti di tempat tanpa tanda apa pun.
         Ditampilkan di sini, bukan setelah menyimpan, karena setelah akunnya
         mati sudah terlambat menolong dokumennya. */ ?>
<?php foreach (($langkahTertahan ?? []) as $kodeApp => $lt): ?>
<div class="alert alert-warning d-flex gap-2 mb-3">
    <i class="bi bi-exclamation-triangle mt-1"></i>
    <div class="small">
        <strong>
            <?= (int) $lt['jumlah'] ?> dokumen di <?= esc($lt['app_nama']) ?>
            akan tertahan bila karyawan ini dinonaktifkan.
        </strong>
        <?php if ((int) $lt['sekarang'] > 0): ?>
            <span class="badge text-bg-danger ms-1"><?= (int) $lt['sekarang'] ?> menunggu sekarang</span>
        <?php endif; ?>
        <?php if ((int) $lt['nanti'] > 0): ?>
            <span class="badge text-bg-secondary ms-1"><?= (int) $lt['nanti'] ?> menunggu di langkah berikutnya</span>
        <?php endif; ?>

        <div class="mt-1" style="font-size:.82rem">
            Menandai karyawan ini <strong>resign</strong> akan menonaktifkan
            akunnya di <?= esc($lt['app_nama']) ?>, dan dokumen berikut berhenti
            karena tidak ada penanda tangan lain yang ditunjuk. Alihkan dulu
            langkahnya di sana, atau minta <?= esc($lt['app_nama']) ?>
            mengubah alur persetujuannya.
        </div>

        <ul class="mb-0 mt-2" style="font-size:.82rem">
        <?php foreach (array_slice($lt['dokumen'], 0, 8) as $d): ?>
            <li>
                <code><?= esc($d['doc_number'] ?? '-') ?></code>
                — <?= esc($d['judul'] ?? '-') ?>
                <?php if (($d['keadaan'] ?? '') === 'current'): ?>
                    <span class="badge text-bg-danger">menunggu sekarang</span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
        <?php if (count($lt['dokumen']) > 8): ?>
            <li class="text-muted">…dan <?= count($lt['dokumen']) - 8 ?> dokumen lainnya</li>
        <?php endif; ?>
        </ul>
    </div>
</div>
<?php endforeach; ?>

<?php $aktifSaja = array_filter($appAccess, fn($r) => (int) $r['aktif'] === 1); ?>
<?php if (empty($aktifSaja)): ?>
    <p class="small text-muted mb-3">Belum ada akses aplikasi khusus untuk karyawan ini — ia mengikuti default departemennya.</p>
<?php else: ?>
    <table class="table table-sm align-middle mb-3">
    <thead><tr><th>Aplikasi</th><th>Peran</th><th>Unit Bisnis</th><th>Diberikan</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($aktifSaja as $r): ?>
        <tr>
            <td><?= esc($r['app_nama']) ?></td>
            <td><span class="badge text-bg-primary-subtle text-primary-emphasis"><?= esc($r['peran_label']) ?></span></td>
            <td><?= esc($r['company_nama'] ?? 'ikut default') ?></td>
            <td><small class="text-muted"><?= date('d M Y', strtotime($r['diberikan_pada'])) ?></small></td>
            <td class="text-end">
                <?php if ($canEditAppAccess): ?>
                <form method="POST" action="<?= base_url('people/employees/'.$employee['id'].'/app-access/revoke') ?>" onsubmit="return confirm('Cabut akses <?= esc($r['app_nama']) ?> untuk karyawan ini?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="app_id" value="<?= $r['app_id'] ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i></button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    </table>
<?php endif; ?>

<?php if ($canEditAppAccess): ?>
<div class="d-flex align-items-center my-2"><hr class="flex-grow-1"><span class="small text-muted px-2">beri / ubah akses</span><hr class="flex-grow-1"></div>
<form method="POST" action="<?= base_url('people/employees/'.$employee['id'].'/app-access/grant') ?>" class="row g-2 align-items-end">
    <?= csrf_field() ?>
    <div class="col-md-3">
        <label class="form-label small mb-1">Aplikasi</label>
        <select name="app_id" id="appAccessAppId" class="form-select form-select-sm" required onchange="appAccessIsiPeran()">
            <option value="">— Pilih —</option>
            <?php foreach ($apps as $a): ?>
                <option value="<?= $a['id'] ?>"><?= esc($a['nama']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label small mb-1">Peran</label>
        <select name="app_role_id" id="appAccessRoleId" class="form-select form-select-sm" required>
            <option value="">— Pilih aplikasi dulu —</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label small mb-1">Unit Bisnis <span class="text-muted">(opsional)</span></label>
        <select name="company_id" class="form-select form-select-sm">
            <option value="">— Ikut default karyawan —</option>
            <?php foreach ($companies as $c): ?>
                <option value="<?= $c['id'] ?>"><?= esc($c['kode']) ?> · <?= esc($c['nama']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label small mb-1">Catatan <span class="text-muted">(opsional)</span></label>
        <input type="text" name="catatan" class="form-control form-control-sm">
    </div>
    <div class="col-md-1">
        <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-check-lg"></i></button>
    </div>
</form>
<script>
const APP_ACCESS_ROLES = <?= json_encode($roleByApp, JSON_HEX_TAG) ?>;
function appAccessIsiPeran() {
    const appId = document.getElementById('appAccessAppId').value;
    const sel = document.getElementById('appAccessRoleId');
    sel.innerHTML = '';
    const roles = APP_ACCESS_ROLES[appId] || [];
    if (! roles.length) {
        sel.innerHTML = '<option value="">— Tidak ada peran terdaftar —</option>';
        return;
    }
    sel.innerHTML = '<option value="">— Pilih peran —</option>' +
        roles.map(r => `<option value="${r.id}">${r.label}</option>`).join('');
}
</script>
<?php endif; ?>
</div>
</div>

<!-- Riwayat Jabatan -->
<div class="card mb-4 anim-fade-up" id="positions" style="animation-delay:.15s">
<div class="card-header d-flex justify-content-between align-items-center">
    <h6 class="mb-0 fw-semibold"><i class="bi bi-briefcase me-2"></i>Riwayat Jabatan</h6>
    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addPositionModal">
        <i class="bi bi-plus-lg me-1"></i> Tambah
    </button>
</div>
<div class="card-body p-0">
<?php if (empty($positions)): ?>
<p class="text-muted text-center py-4 small mb-0">Belum ada riwayat jabatan.</p>
<?php else: ?>
<div class="table-responsive">
<table class="table table-sm align-middle mb-0">
<thead class="table-light">
<tr><th class="ps-3">Jabatan</th><th>Departemen</th><th>Mulai</th><th>Selesai</th><th>Keterangan</th><th></th></tr>
</thead>
<tbody>
<?php foreach ($positions as $p): ?>
<tr>
    <td class="ps-3 fw-semibold small">
        <?= esc($p['jabatan']) ?>
        <?php if (! $p['tanggal_selesai']): ?>
        <span class="badge bg-success-subtle text-success ms-1" style="font-size:.6rem">Sekarang</span>
        <?php endif; ?>
    </td>
    <td class="small text-muted"><?= esc($p['dept_name'] ?? '—') ?></td>
    <td class="small text-nowrap"><?= date('d M Y', strtotime($p['tanggal_mulai'])) ?></td>
    <td class="small text-nowrap"><?= $p['tanggal_selesai'] ? date('d M Y', strtotime($p['tanggal_selesai'])) : '—' ?></td>
    <td class="small text-muted"><?= esc($p['keterangan'] ?? '—') ?></td>
    <td>
        <form method="POST" action="<?= base_url('people/employees/'.$employee['id'].'/positions/'.$p['id'].'/delete') ?>" class="d-inline" onsubmit="return confirm('Hapus riwayat jabatan ini?')">
            <?= csrf_field() ?>
            <button class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-x-circle"></i></button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</div>
</div>

<!-- Sertifikat -->
<div class="card mb-4 anim-fade-up" id="certificates" style="animation-delay:.2s">
<div class="card-header d-flex justify-content-between align-items-center">
    <h6 class="mb-0 fw-semibold"><i class="bi bi-patch-check me-2"></i>Sertifikat</h6>
    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addCertModal">
        <i class="bi bi-plus-lg me-1"></i> Tambah
    </button>
</div>
<div class="card-body p-0">
<?php if (empty($certificates)): ?>
<p class="text-muted text-center py-4 small mb-0">Belum ada sertifikat.</p>
<?php else: ?>
<div class="table-responsive">
<table class="table table-sm align-middle mb-0">
<thead class="table-light">
<tr><th class="ps-3">Nama Sertifikat</th><th>Nomor</th><th>Penerbit</th><th>Terbit</th><th>Kadaluarsa</th><th class="text-center">Status</th><th class="text-center">File</th><th></th></tr>
</thead>
<tbody>
<?php foreach ($certificates as $c): ?>
<tr>
    <td class="ps-3 fw-semibold small"><?= esc($c['nama_sertifikat']) ?></td>
    <td class="small text-muted"><?= esc($c['nomor_sertifikat'] ?? '—') ?></td>
    <td class="small text-muted"><?= esc($c['penerbit'] ?? '—') ?></td>
    <td class="small text-nowrap"><?= $c['tanggal_terbit'] ? date('d M Y', strtotime($c['tanggal_terbit'])) : '—' ?></td>
    <td class="small text-nowrap"><?= $c['tanggal_kadaluarsa'] ? date('d M Y', strtotime($c['tanggal_kadaluarsa'])) : '—' ?></td>
    <td class="text-center">
        <span class="badge bg-<?= $c['status']['color'] ?>-subtle text-<?= $c['status']['color'] ?>" style="font-size:.65rem">
            <?= $c['status']['label'] ?>
        </span>
    </td>
    <td class="text-center">
        <?php if ($c['file_name']): ?>
        <a href="<?= base_url('people/certificates/'.$c['id'].'/view') ?>" target="_blank"
           class="btn btn-sm btn-outline-secondary" title="<?= esc($c['file_original']) ?>">
            <i class="bi bi-file-earmark"></i>
        </a>
        <?php else: ?>
        <span class="text-muted small">—</span>
        <?php endif; ?>
    </td>
    <td>
        <form method="POST" action="<?= base_url('people/employees/'.$employee['id'].'/certificates/'.$c['id'].'/delete') ?>" class="d-inline" onsubmit="return confirm('Hapus sertifikat ini?')">
            <?= csrf_field() ?>
            <button class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-x-circle"></i></button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</div>
</div>

<!-- Dokumen -->
<div class="card mb-4 anim-fade-up" id="documents" style="animation-delay:.22s">
<div class="card-header d-flex align-items-center justify-content-between">
    <h6 class="mb-0 fw-semibold"><i class="bi bi-folder2-open me-2"></i>Dokumen</h6>
    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addDocModal"><i class="bi bi-upload me-1"></i> Upload</button>
</div>
<div class="card-body p-0">
<?php if (empty($documents)): ?>
<p class="text-muted text-center py-4 small mb-0">Belum ada dokumen.</p>
<?php else: ?>
<?php $dsb = ['pending'=>'warning','approved'=>'success','rejected'=>'danger']; ?>
<div class="table-responsive">
<table class="table table-sm align-middle mb-0">
<thead class="table-light"><tr><th class="ps-3">Dokumen</th><th>File</th><th>Status</th><th>Diunggah</th><th></th></tr></thead>
<tbody>
<?php foreach ($documents as $d): ?>
<tr>
    <td class="ps-3 fw-semibold small"><?= esc(\App\Models\EmployeeDocumentModel::jenisLabel($d['jenis'], $d['nama_dokumen'])) ?></td>
    <td class="small"><a href="<?= base_url('people/documents/'.$d['id'].'/view') ?>" target="_blank"><i class="bi bi-file-earmark-text me-1"></i>Lihat</a></td>
    <td><span class="badge bg-<?= $dsb[$d['status']] ?? 'secondary' ?>"><?= ucfirst($d['status']) ?></span><?php if ($d['status']==='rejected' && $d['catatan']): ?><div class="text-muted" style="font-size:.68rem"><?= esc($d['catatan']) ?></div><?php endif; ?></td>
    <td class="small text-nowrap text-muted"><?= date('d M Y', strtotime($d['created_at'])) ?></td>
    <td>
        <form method="POST" action="<?= base_url('people/documents/'.$d['id'].'/delete') ?>" class="d-inline" onsubmit="return confirm('Hapus dokumen ini?')">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-link text-danger p-0"><i class="bi bi-x-circle"></i></button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</div>
</div>

<!-- Training History -->
<div class="card mb-4 anim-fade-up" id="training" style="animation-delay:.25s">
<div class="card-header d-flex align-items-center justify-content-between">
    <h6 class="mb-0 fw-semibold"><i class="bi bi-mortarboard me-2"></i>Riwayat Training</h6>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-secondary"><?= count($trainings) + count($employeeTrainings) ?></span>
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addTrainingModal">
            <i class="bi bi-plus-lg me-1"></i> Tambah
        </button>
    </div>
</div>
<?php if (empty($trainings) && empty($employeeTrainings)): ?>
<div class="card-body text-center py-3 text-muted small">Belum ada riwayat training. Klik <strong>Tambah</strong> untuk input training lama / eksternal.</div>
<?php else: ?>
<div class="table-responsive">
<table class="table table-sm mb-0 align-middle">
    <thead><tr>
        <th>Training</th><th>Tipe</th><th>Penyelenggara</th><th>Tanggal</th>
        <th class="text-center">Keterangan</th><th style="width:36px"></th>
    </tr></thead>
    <tbody>
    <?php /* ── Input manual (eksternal / lama) ── */ ?>
    <?php foreach ($employeeTrainings as $t):
        $tgl = $t['tanggal_mulai'] ? date('d M Y', strtotime($t['tanggal_mulai'])) : '—';
        if ($t['tanggal_selesai'] && $t['tanggal_selesai'] !== $t['tanggal_mulai']) $tgl .= ' – ' . date('d M Y', strtotime($t['tanggal_selesai']));
    ?>
    <tr>
        <td class="fw-medium" style="font-size:.83rem">
            <?= esc($t['nama']) ?>
            <span class="badge bg-light text-secondary border" style="font-size:.6rem">Manual</span>
        </td>
        <td><span class="badge bg-<?= $t['tipe'] === 'internal' ? 'secondary' : 'primary' ?>" style="font-size:.65rem"><?= ucfirst($t['tipe']) ?></span></td>
        <td class="text-muted" style="font-size:.8rem"><?= esc($t['penyelenggara'] ?: '—') ?></td>
        <td style="font-size:.8rem"><?= $tgl ?></td>
        <td class="text-center" style="font-size:.8rem">
            <?php if ($t['sertifikat_file']): ?>
            <a href="<?= base_url('people/trainings/' . $t['id'] . '/view') ?>" target="_blank" class="text-decoration-none"><i class="bi bi-paperclip"></i> Sertifikat</a>
            <?php endif; ?>
            <?php if ($t['catatan']): ?><div class="text-muted" style="font-size:.72rem"><?= esc($t['catatan']) ?></div><?php endif; ?>
            <?php if (! $t['sertifikat_file'] && ! $t['catatan']): ?>—<?php endif; ?>
        </td>
        <td class="text-center">
            <form method="POST" action="<?= base_url('people/employees/' . $employee['id'] . '/trainings/' . $t['id'] . '/delete') ?>" onsubmit="return confirm('Hapus riwayat training ini?')">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-link text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php /* ── Dari program internal (peserta) — read-only ── */ ?>
    <?php foreach ($trainings as $t):
        $kehadiranColor = ['registered'=>'secondary','hadir'=>'success','tidak_hadir'=>'danger','dibatalkan'=>'warning'][$t['status_kehadiran']] ?? 'secondary';
        $kehadiranLabel = ['registered'=>'Terdaftar','hadir'=>'Hadir','tidak_hadir'=>'Tdk Hadir','dibatalkan'=>'Batal'][$t['status_kehadiran']] ?? '-';
    ?>
    <tr>
        <td class="fw-medium" style="font-size:.83rem">
            <?= esc($t['nama']) ?>
            <span class="badge bg-info-subtle text-info-emphasis border" style="font-size:.6rem">Program</span>
        </td>
        <td><span class="badge bg-<?= $t['tipe'] === 'internal' ? 'secondary' : 'primary' ?>" style="font-size:.65rem"><?= ucfirst($t['tipe']) ?></span></td>
        <td class="text-muted" style="font-size:.8rem"><?= esc($t['vendor'] ?? '—') ?></td>
        <td style="font-size:.8rem"><?= $t['tanggal_mulai'] ? date('d M Y', strtotime($t['tanggal_mulai'])) : '—' ?></td>
        <td class="text-center" style="font-size:.8rem">
            <span class="badge bg-<?= $kehadiranColor ?>" style="font-size:.65rem"><?= $kehadiranLabel ?></span>
            <?php if ($t['pre_test'] !== null || $t['post_test'] !== null): ?>
            <div class="text-muted" style="font-size:.72rem">Pre <?= $t['pre_test'] !== null ? $t['pre_test'] : '—' ?> · Post <?= $t['post_test'] !== null ? $t['post_test'] : '—' ?></div>
            <?php endif; ?>
        </td>
        <td></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
</div>

<!-- Add Training Modal -->
<div class="modal fade" id="addTrainingModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST" action="<?= base_url('people/employees/' . $employee['id'] . '/trainings/add') ?>" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="modal-header"><h5 class="modal-title fw-semibold">Tambah Riwayat Training</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-2">
        <label class="form-label small fw-semibold">Nama Training <span class="text-danger">*</span></label>
        <input type="text" name="nama" class="form-control" required placeholder="mis. Excel Advanced, K3 Dasar">
    </div>
    <div class="row g-2">
        <div class="col-6 mb-2">
            <label class="form-label small fw-semibold">Tipe</label>
            <select name="tipe" class="form-select">
                <option value="eksternal" selected>Eksternal</option>
                <option value="internal">Internal</option>
            </select>
        </div>
        <div class="col-6 mb-2">
            <label class="form-label small fw-semibold">Penyelenggara</label>
            <input type="text" name="penyelenggara" class="form-control" placeholder="mis. Great Edu">
        </div>
    </div>
    <div class="row g-2">
        <div class="col-6 mb-2">
            <label class="form-label small fw-semibold">Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" class="form-control">
        </div>
        <div class="col-6 mb-2">
            <label class="form-label small fw-semibold">Tanggal Selesai</label>
            <input type="date" name="tanggal_selesai" class="form-control">
        </div>
    </div>
    <div class="mb-2">
        <label class="form-label small fw-semibold">Sertifikat <span class="text-muted fw-normal">(opsional — PDF/gambar)</span></label>
        <input type="file" name="sertifikat" class="form-control" accept=".pdf,.png,.jpg,.jpeg">
    </div>
    <div class="mb-1">
        <label class="form-label small fw-semibold">Catatan</label>
        <textarea name="catatan" class="form-control" rows="2"></textarea>
    </div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
</form>
</div></div></div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
<form method="POST" action="<?= base_url('people/employees/'.$employee['id'].'/edit') ?>" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="modal-header"><h5 class="modal-title fw-semibold">Edit Karyawan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" name="nama" class="form-control" value="<?= esc($employee['nama']) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">NIK</label>
            <input type="text" name="nik" class="form-control" value="<?= esc($employee['nik'] ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Jenis Kelamin</label>
            <select name="jenis_kelamin" class="form-select">
                <option value="">— Pilih —</option>
                <option value="L" <?= $employee['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                <option value="P" <?= $employee['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir" class="form-control" value="<?= $employee['tanggal_lahir'] ?? '' ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Tanggal Masuk <span class="text-danger">*</span></label>
            <input type="date" name="tanggal_masuk" class="form-control" value="<?= $employee['tanggal_masuk'] ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Departemen</label>
            <select name="dept_id" id="editDeptId" class="form-select" onchange="onDeptChange('editDeptId','editDivId','editJabatanId')">
                <option value="">— Pilih Dept —</option>
                <?php foreach ($departments as $d): ?>
                <option value="<?= $d['id'] ?>" data-division-id="<?= $d['division_id'] ?? '' ?>" <?= $employee['dept_id'] == $d['id'] ? 'selected' : '' ?>><?= esc($d['label'] ?? $d['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Divisi <small class="text-muted fw-normal">(isi jika tanpa dept)</small></label>
            <select name="division_id" id="editDivId" class="form-select" onchange="loadJabatans('editDeptId','editDivId','editJabatanId')">
                <option value="">— Pilih Divisi —</option>
                <?php foreach ($divisions as $dv): ?>
                <option value="<?= $dv['id'] ?>" <?= $currentDivisionId == $dv['id'] ? 'selected' : '' ?>><?= esc($dv['nama']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Jabatan</label>
            <select name="jabatan_id" id="editJabatanId" class="form-select"
                onchange="filterAtasan('editJabatanId','editAtasanId',<?= $employee['id'] ?>)">
                <option value="">— Pilih Jabatan —</option>
            </select>
            <input type="hidden" name="jabatan" value="<?= esc($employee['jabatan'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Atasan Langsung</label>
            <select name="atasan_id" id="editAtasanId" class="form-select">
                <option value="">— Tidak ada —</option>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">No. HP</label>
            <input type="text" name="no_hp" class="form-control" value="<?= esc($employee['no_hp'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Email Pribadi</label>
            <input type="email" name="email" class="form-control" value="<?= esc($employee['email'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Email Kerja</label>
            <input type="email" name="email_kerja" class="form-control" value="<?= esc($employee['email_kerja'] ?? '') ?>" placeholder="nama@wbl-bsb.com">
        </div>
        <?= view('people/employees/_akun_gedung', ['karyawan' => $employee, 'gedung' => $gedung, 'awalan' => 'edit']) ?>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <?php foreach (['aktif','resign','cuti_panjang','pensiun'] as $s): ?>
                <option value="<?= $s ?>" <?= $employee['status'] === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Foto Baru</label>
            <input type="file" name="foto" class="form-control" accept="image/*">
            <?php if ($employee['foto']): ?>
            <div class="form-text">Sudah ada foto. Upload baru untuk mengganti.</div>
            <?php endif; ?>
        </div>
        <?php /* Nilai di luar daftar / beda huruf tetap tampil & terpilih — lihat OpsiPilihan. */ ?>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Status Kontrak</label>
            <select name="status_kontrak" class="form-select">
                <option value="">—</option>
                <?= \App\Libraries\OpsiPilihan::html(['PERMANENT','KONTRAK','KONTRAK I','PROBATION'], $employee['status_kontrak'] ?? null) ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Akhir Kontrak</label>
            <input type="date" name="tanggal_akhir_kontrak" class="form-control" value="<?= esc($employee['tanggal_akhir_kontrak'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Project (Sumber Gaji)</label>
            <select name="project" class="form-select">
                <option value="">—</option>
                <?= \App\Libraries\OpsiPilihan::html(['eWalk','Pentacity','eWalk dan Pentacity'], $employee['project'] ?? null) ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">NIK KTP</label>
            <input type="text" name="nik_ktp" class="form-control" inputmode="numeric" value="<?= esc($employee['nik_ktp'] ?? '') ?>">
            <div class="form-text small">16 digit</div>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">No. Kartu Keluarga</label>
            <input type="text" name="no_kk" class="form-control" inputmode="numeric" value="<?= esc($employee['no_kk'] ?? '') ?>">
            <div class="form-text small">16 digit</div>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">No. NPWP (15 digit)</label>
            <input type="text" name="no_npwp" class="form-control" inputmode="numeric" value="<?= esc($employee['no_npwp'] ?? '') ?>">
            <div class="form-text small">Format lama, bertitik</div>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">No. NPWP-16</label>
            <input type="text" name="no_npwp16" class="form-control" inputmode="numeric" value="<?= esc($employee['no_npwp16'] ?? '') ?>">
            <?php
            // Untuk WNI perorangan NPWP-16 = NIK. Bila berbeda, salah satunya
            // pasti salah ketik — dan itu baru ketahuan saat pelaporan pajak
            // kalau tidak diperiksa di sini.
            $n16 = preg_replace('/\D/', '', (string) ($employee['no_npwp16'] ?? ''));
            $nik = preg_replace('/\D/', '', (string) ($employee['nik_ktp'] ?? ''));
            if ($n16 !== '' && $nik !== '' && $n16 !== $nik): ?>
            <div class="form-text small text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Berbeda dari NIK (<?= esc($nik) ?>) — periksa ulang, salah satu kemungkinan salah ketik.</div>
            <?php else: ?>
            <div class="form-text small">Format baru; untuk WNI biasanya sama dengan NIK</div>
            <?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Pendidikan Terakhir</label>
            <?php $pendOpts = ['SD','SMP','SMA','SMK','D1','D2','D3','D4','S1','S2','S3']; $curPend = $employee['pendidikan'] ?? ''; ?>
            <select name="pendidikan" class="form-select">
                <option value="">—</option>
                <?php foreach ($pendOpts as $o): ?><option <?= $curPend === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?>
                <?php if ($curPend !== '' && ! in_array($curPend, $pendOpts, true)): ?><option selected><?= esc($curPend) ?></option><?php endif; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Nama Sekolah / Perguruan Tinggi</label>
            <input type="text" name="institusi" class="form-control" maxlength="150" value="<?= esc($employee['institusi'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Jurusan / Fakultas</label>
            <input type="text" name="jurusan" class="form-control" value="<?= esc($employee['jurusan'] ?? '') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">IPK</label>
            <input type="text" inputmode="decimal" name="ipk" class="form-control" placeholder="0.00 – 4.00" value="<?= esc($employee['ipk'] ?? '') ?>">
            <div class="form-text small">Hanya tersimpan bila jenjang D1 ke atas.</div>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Tahun Lulus</label>
            <input type="number" name="tahun_lulus" class="form-control" min="1950" max="<?= date('Y') ?>" value="<?= esc($employee['tahun_lulus'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Status Pernikahan</label>
            <select name="status_pernikahan" class="form-select">
                <option value="">—</option>
                <?= \App\Libraries\OpsiPilihan::html(['Belum Menikah','Menikah','Cerai Hidup','Cerai Mati'], $employee['status_pernikahan'] ?? null) ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Agama</label>
            <select name="agama" class="form-select">
                <option value="">—</option>
                <?= \App\Libraries\OpsiPilihan::html(['ISLAM','Kristen','Protestan','Katolik','Hindu','Buddha','Konghucu'], $employee['agama'] ?? null) ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Jabatan Sebelumnya</label>
            <input type="text" name="jabatan_sebelumnya" class="form-control" value="<?= esc($employee['jabatan_sebelumnya'] ?? '') ?>">
        </div>
        <div class="col-12">
            <label class="form-label small fw-semibold">Alamat (Balikpapan)</label>
            <textarea name="alamat" class="form-control" rows="2"><?= esc($employee['alamat'] ?? '') ?></textarea>
        </div>
        <div class="col-12">
            <label class="form-label small fw-semibold">Alamat (Non-Balikpapan)</label>
            <textarea name="alamat_non_bpn" class="form-control" rows="2"><?= esc($employee['alamat_non_bpn'] ?? '') ?></textarea>
        </div>
        <div class="col-12">
            <label class="form-label small fw-semibold">Catatan</label>
            <textarea name="catatan" class="form-control" rows="2"><?= esc($employee['catatan'] ?? '') ?></textarea>
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="submit" form="deleteEmpForm" class="btn btn-outline-danger me-auto"
       onclick="return confirm('Hapus karyawan <?= esc($employee['nama']) ?>? Semua data terkait akan dihapus.')">
        <i class="bi bi-trash me-1"></i> Hapus
    </button>
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
    <button type="submit" class="btn btn-primary">Simpan</button>
</div>
</form>
</div></div></div>
<form id="deleteEmpForm" method="POST" action="<?= base_url('people/employees/'.$employee['id'].'/delete') ?>"><?= csrf_field() ?></form>

<!-- Add Position Modal -->
<div class="modal fade" id="addPositionModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST" action="<?= base_url('people/employees/'.$employee['id'].'/positions/add') ?>">
<?= csrf_field() ?>
<div class="modal-header"><h5 class="modal-title fw-semibold">Tambah Riwayat Jabatan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-3">
        <label class="form-label small fw-semibold">Jabatan <span class="text-danger">*</span></label>
        <input type="text" name="jabatan" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label small fw-semibold">Departemen</label>
        <select name="dept_id" class="form-select">
            <option value="">— Pilih Dept —</option>
            <?php foreach ($departments as $d): ?>
            <option value="<?= $d['id'] ?>" <?= $employee['dept_id'] == $d['id'] ? 'selected' : '' ?>><?= esc($d['label'] ?? $d['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label small fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
        <input type="date" name="tanggal_mulai" class="form-control" required value="<?= date('Y-m-d') ?>">
    </div>
    <div class="mb-3">
        <label class="form-label small fw-semibold">Keterangan</label>
        <input type="text" name="keterangan" class="form-control" placeholder="Promosi, mutasi, dll.">
    </div>
    <div class="alert alert-info small py-2 mb-0">
        <i class="bi bi-info-circle me-1"></i>
        Jabatan aktif sebelumnya akan otomatis ditutup pada hari sebelum tanggal mulai ini.
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
    <button type="submit" class="btn btn-primary">Simpan</button>
</div>
</form>
</div></div></div>

<!-- Add Certificate Modal -->
<div class="modal fade" id="addCertModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST" action="<?= base_url('people/employees/'.$employee['id'].'/certificates/add') ?>" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="modal-header"><h5 class="modal-title fw-semibold">Tambah Sertifikat</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-3">
        <label class="form-label small fw-semibold">Nama Sertifikat <span class="text-danger">*</span></label>
        <input type="text" name="nama_sertifikat" class="form-control" required placeholder="Contoh: Google Analytics, K3, dll.">
    </div>
    <div class="row g-2 mb-3">
        <div class="col-6">
            <label class="form-label small fw-semibold">Nomor Sertifikat</label>
            <input type="text" name="nomor_sertifikat" class="form-control">
        </div>
        <div class="col-6">
            <label class="form-label small fw-semibold">Penerbit</label>
            <input type="text" name="penerbit" class="form-control">
        </div>
    </div>
    <div class="row g-2 mb-3">
        <div class="col-6">
            <label class="form-label small fw-semibold">Tanggal Terbit</label>
            <input type="date" name="tanggal_terbit" class="form-control">
        </div>
        <div class="col-6">
            <label class="form-label small fw-semibold">Tanggal Kadaluarsa</label>
            <input type="date" name="tanggal_kadaluarsa" class="form-control">
            <div class="form-text">Kosongkan jika permanen.</div>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label small fw-semibold">Upload File</label>
        <input type="file" name="file_sertifikat" class="form-control" accept="image/*,.pdf">
        <div class="form-text">JPG, PNG, PDF maks 5MB</div>
    </div>
    <div class="mb-3">
        <label class="form-label small fw-semibold">Catatan</label>
        <input type="text" name="catatan" class="form-control">
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
    <button type="submit" class="btn btn-primary">Simpan</button>
</div>
</form>
</div></div></div>

<!-- Modal Upload Dokumen (HR) -->
<div class="modal fade" id="addDocModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST" action="<?= base_url('people/employees/'.$employee['id'].'/documents/upload') ?>" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="modal-header"><h5 class="modal-title fw-semibold">Upload Dokumen</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-3">
        <label class="form-label small fw-semibold">Jenis Dokumen</label>
        <select name="jenis" class="form-select" required onchange="document.getElementById('hrDocNamaWrap').classList.toggle('d-none', this.value!=='lainnya')">
            <option value="">— pilih —</option>
            <?php foreach ($jenisDok as $k => $lbl): ?><option value="<?= $k ?>"><?= esc($lbl) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3 d-none" id="hrDocNamaWrap">
        <label class="form-label small fw-semibold">Nama Dokumen</label>
        <input type="text" name="nama_dokumen" class="form-control" placeholder="mis. Kontrak Kerja 2026">
    </div>
    <div class="mb-2">
        <label class="form-label small fw-semibold">File</label>
        <input type="file" name="file" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
        <div class="form-text">JPG, PNG, atau PDF · maks 5 MB.</div>
    </div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Upload</button></div>
</form>
</div></div></div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
const jabatanMap = <?= json_encode($jabatanMap) ?>;

const employeeList = <?= json_encode(array_values(array_map(fn($e) => [
    'id'            => (int)$e['id'],
    'nama'          => $e['nama'],
    'jabatan'       => $e['jabatan'] ?? '',
    'jabatan_grade' => $e['jabatan_grade'] !== null ? (int)$e['jabatan_grade'] : null,
    'dept_id'       => ($e['dept_id'] ?? null) !== null ? (int)$e['dept_id'] : null,
], $allEmployees))) ?>;

const jabatanGradeMap = {};
Object.entries(jabatanMap).forEach(([key, val]) => {
    if (key === '_div') {
        Object.values(val).forEach(arr => arr.forEach(j => { jabatanGradeMap[j.id] = j.grade; }));
    } else {
        (val || []).forEach(j => { jabatanGradeMap[j.id] = j.grade; });
    }
});

function filterAtasan(jabSelectId, atasanSelectId, excludeEmpId = 0, selectedAtasanId = 0) {
    const jabId = parseInt(document.getElementById(jabSelectId).value) || 0;
    const grade = jabatanGradeMap[jabId] ?? null;
    const deptEl = document.getElementById(jabSelectId.replace('JabatanId', 'DeptId'));
    const deptId = deptEl ? (parseInt(deptEl.value) || 0) : 0;
    const sel   = document.getElementById(atasanSelectId);
    sel.innerHTML = '<option value="">— Tidak ada —</option>';
    employeeList
        .filter(e => {
            if (e.id === excludeEmpId) return false;
            if (e.id === selectedAtasanId) return true; // atasan tersimpan selalu tampil, agar Simpan tidak menghapusnya
            if (!grade) return false;
            if (e.jabatan_grade !== null && e.jabatan_grade >= grade) return false;
            if (deptId && e.dept_id !== null && e.dept_id !== deptId) return false; // beda dept (non level-divisi) → buang
            return true;
        })
        .sort((a, b) => a.jabatan_grade - b.jabatan_grade || a.nama.localeCompare(b.nama))
        .forEach(e => {
            const opt = document.createElement('option');
            opt.value = e.id;
            opt.textContent = e.nama + (e.jabatan ? ` – ${e.jabatan}` : '');
            if (e.id === selectedAtasanId) opt.selected = true;
            sel.appendChild(opt);
        });
}

function onDeptChange(deptSelectId, divSelectId, jabSelectId) {
    const deptSel = document.getElementById(deptSelectId);
    const divSel  = document.getElementById(divSelectId);
    const divId   = deptSel.options[deptSel.selectedIndex]?.dataset.divisionId ?? '';
    if (divId) {
        divSel.value    = divId;
        divSel.disabled = true;
    } else {
        divSel.value    = '';
        divSel.disabled = false;
    }
    loadJabatans(deptSelectId, divSelectId, jabSelectId);
}

function loadJabatans(deptSelectId, divSelectId, jabSelectId, selectedJabId = 0) {
    const deptId = document.getElementById(deptSelectId).value;
    const divId  = document.getElementById(divSelectId).value;
    const jabSel = document.getElementById(jabSelectId);
    jabSel.innerHTML = '<option value="">— Pilih Jabatan —</option>';
    const deptJabs    = deptId ? (jabatanMap[deptId] ?? []) : [];
    const divJabs     = divId  ? (jabatanMap['_div']?.[divId] ?? []) : [];
    const companyJabs = (!deptId && !divId) ? (jabatanMap['_company'] ?? []) : [];
    const all = [...deptJabs, ...divJabs, ...companyJabs].sort((a,b) => a.grade - b.grade || a.nama.localeCompare(b.nama));
    all.forEach(j => {
        const opt = document.createElement('option');
        opt.value = j.id;
        opt.textContent = `G${j.grade} – ${j.nama}`;
        if (j.id == selectedJabId) opt.selected = true;
        jabSel.appendChild(opt);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const deptSel = document.getElementById('editDeptId');
    const divSel  = document.getElementById('editDivId');
    if (deptSel.value) divSel.disabled = true;
    loadJabatans('editDeptId', 'editDivId', 'editJabatanId', <?= (int)($employee['jabatan_id'] ?? 0) ?>);
    filterAtasan('editJabatanId', 'editAtasanId', <?= $employee['id'] ?>, <?= (int)($employee['atasan_id'] ?? 0) ?>);
    // Datang dari halaman lain untuk mengedit (mis. Data Kurang).
    if (new URLSearchParams(location.search).get('edit') === '1') {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editModal')).show();
    }
});
</script>
<?= view('people/employees/_skrip_form', ['modal' => 'editModal', 'awalan' => 'edit', 'kunci' => 'edit-' . $employee['id'], 'kecuali' => (int) $employee['id']]) ?>
<?= $this->endSection() ?>

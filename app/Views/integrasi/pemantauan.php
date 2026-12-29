<?= $this->extend('layouts/main') ?>
<?= $this->section('styles') ?>
<style>
.pantau-isi { display: grid; grid-template-columns: max-content minmax(0, 1fr); gap: .3rem 1rem; }
.pantau-isi dt { font-weight: 400; }
.pantau-isi dd { margin: 0; text-align: right; overflow-wrap: anywhere; }
.pantau-ket { min-width: 0; overflow-wrap: anywhere; }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>

<?php
use App\Libraries\PantauIntegrasi as P;
use App\Libraries\PenautanIntegrasi;

$jam   = static fn (?string $w, string $kosong = 'Belum pernah') => $w ? date('d/m/Y H.i', strtotime($w)) : $kosong;
$angka = static fn (int $n) => number_format($n, 0, ',', '.');
$lama  = static function (string $dari, ?string $sampai): string {
    $m = max(1, intdiv(strtotime($sampai ?? 'now') - strtotime($dari), 60));

    return $m < 60 ? $m . ' menit' : ($m < 2880 ? intdiv($m, 60) . ' jam' : intdiv($m, 1440) . ' hari');
};
// Lencana satu sistem: [teks, warna]. Gangguan yang sudah diperingatkan didahulukan.
$lencana = static function (array $r): array {
    $p = $r['pantau'];
    if (! $r['siap']) return ['Belum terhubung', 'secondary'];
    foreach (P::JENIS as $jenis => $nama) if (in_array($jenis, $r['gangguan'], true)) return [$nama, 'danger'];
    if (! $p) return ['Belum diperiksa', 'secondary'];
    if ($p['menjawab_sejak'] === null) return ['Belum menjawab', 'warning'];
    if ($p['keadaan'] === 'mati') return ['Sinkron dimatikan', 'secondary'];
    if ($p['keadaan'] === 'belum_dipasang') return ['Sinkron belum dipasang', 'secondary'];

    return $p['hasil_terakhir'] === 'sukses' ? ['Normal', 'success'] : ['Menunggu sinkron', 'warning'];
};
?>

<div class="mb-3">
    <h4 class="fw-bold mb-0"><i class="bi bi-activity me-2"></i>Pemantauan</h4>
    <small class="text-muted">Sinkron data karyawan dan penautan akun ke OpsJobs, FlowStore, dan e-Sign. Diperiksa tiap 5 menit; peringatan dikirim bila terganggu lebih dari 60 menit.</small>
</div>

<?php if ($berhenti): ?>
<div class="alert alert-warning">Pemeriksaan otomatis berhenti sejak <?= $jam($berhenti) ?>, jadi keadaan di bawah bisa sudah berubah. Periksa cron <code>mic:integrasi-pantau</code> di server.</div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <?php foreach ($sistem as $s => $r): $p = $r['pantau']; $a = $r['antrean']; [$teks, $warna] = $lencana($r); ?>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body py-3">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <span class="fw-semibold"><?= esc($r['nama']) ?></span>
                <span class="badge text-bg-<?= $warna ?> text-wrap"><?= $teks ?></span>
            </div>
            <?php if (! $r['siap']): ?>
                <div class="small text-warning">Kunci belum dipasang di server:
                    <code class="text-break">integrasi.akun.url.<?= $s ?></code> dan <code class="text-break">integrasi.akun.kunci.<?= $s ?></code></div>
            <?php elseif (! $p): ?>
                <p class="small text-muted mb-0">Diperiksa pada putaran berikutnya.</p>
            <?php else: ?>
                <?php if ($p['error']): ?><div class="small text-danger mb-2"><?= esc($p['error']) ?>. Keterangan di bawah dari jawaban terakhir.</div><?php endif; ?>
                <dl class="pantau-isi small mb-0">
                    <dt class="text-muted">Jawaban terakhir</dt><dd><?= $jam($p['menjawab_pada']) ?></dd>
                    <dt class="text-muted">Sukses terakhir</dt><dd><?= $jam($p['sukses_terakhir']) ?></dd>
                    <dt class="text-muted">Percobaan terakhir</dt><dd><?= $jam($p['coba_terakhir']) ?></dd>
                    <dt class="text-muted">Hasil terakhir</dt><dd><?= P::HASIL[$p['hasil_terakhir']] ?? 'Belum ada' ?></dd>
                    <?php if ($p['pesan']): ?><dt class="text-muted">Pesan</dt><dd><?= esc($p['pesan']) ?></dd><?php endif; ?>
                    <dt class="text-muted">Karyawan bekerja</dt><dd><?= $p['jumlah_aktif'] === null ? 'Belum ada' : $angka((int) $p['jumlah_aktif']) ?></dd>
                </dl>
            <?php endif; ?>
            <dl class="pantau-isi small mb-0 mt-2 pt-2 border-top">
                <dt class="text-muted">Antrean kiriman</dt>
                <dd><?= $a['jumlah'] ? $angka($a['jumlah']) . ', tertua ' . $jam($a['tertua']) : 'Kosong' ?></dd>
                <?php if ($a['dilewati']): ?><dt class="text-muted">Menunggu token</dt><dd><?= $angka($a['dilewati']) ?> perintah akun</dd><?php endif; ?>
            </dl>
        </div></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
<div class="card-header"><h6 class="mb-0 fw-semibold">Riwayat gangguan</h6></div>
<div class="card-body p-0">
<?php if (! $kejadian): ?>
<p class="text-muted text-center py-4 px-3 small mb-0">Belum ada gangguan yang tercatat.</p>
<?php else: ?>
<div class="table-responsive">
<table class="table table-hover align-top mb-0 table-cardify">
<thead><tr><th class="ps-3">Gangguan</th><th>Sistem</th><th>Mulai</th><th>Selesai</th><th>Lama</th><th class="pe-3">Keterangan</th></tr></thead>
<tbody>
<?php foreach ($kejadian as $k): ?>
<tr>
    <td class="ps-3 cardify-title fw-semibold"><?= P::JENIS[$k['jenis']] ?? esc($k['jenis']) ?></td>
    <td class="small" data-label="Sistem"><?= PenautanIntegrasi::SISTEM[$k['sistem']] ?? esc($k['sistem']) ?></td>
    <td class="small text-nowrap" data-label="Mulai"><?= $jam($k['mulai_pada']) ?></td>
    <td class="small text-nowrap" data-label="Selesai"><?php if ($k['selesai_pada']): ?><?= $jam($k['selesai_pada']) ?><?= $k['akhir'] === 'dihentikan' ? ' (sinkron dihentikan)' : '' ?><?php else: ?><span class="text-danger">Belum pulih</span><?php endif; ?></td>
    <td class="small text-nowrap" data-label="Lama"><?= $lama($k['mulai_pada'], $k['selesai_pada']) ?></td>
    <td class="small pe-3" data-label="Keterangan"><div class="pantau-ket"><?= esc($k['keterangan']) ?><div class="text-muted"><?= (int) $k['jumlah_kabar'] ?> peringatan, terakhir <?= $jam($k['diberitahu_pada']) ?></div></div></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</div>
</div>

<?= $this->endSection() ?>

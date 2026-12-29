<?php
/**
 * Skrip bersama form tambah/edit karyawan: gedung tugas, dan mengisi kembali
 * form yang ditolak supaya isian HR tidak hilang.
 * $modal, $awalan ('add'/'edit'), $kunci (nilai flash `isi_ulang`), $kecuali (id karyawan).
 */
$_lama = session()->getFlashdata('isi_ulang') === $kunci ? (session('_ci_old_input')['post'] ?? null) : null;
$_json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<script>
document.querySelectorAll('[data-gedung-tugas]').forEach(function (grup) {
    const kotak = [...grup.querySelectorAll('input[type=checkbox]')];
    const semua = kotak.find(k => k.value === '*');
    const ket   = grup.querySelector('[data-gedung-ket]');
    function segarkan() {
        kotak.forEach(k => { if (k !== semua) k.disabled = semua.checked; });
        ket.textContent = semua.checked ? 'Bertugas di semua gedung.'
            : (kotak.some(k => k.checked) ? '' : 'Belum ditentukan.');
    }
    grup.addEventListener('change', segarkan);
    segarkan();
});
<?php if ($_lama): ?>
document.addEventListener('DOMContentLoaded', function () {
    const lama  = <?= json_encode($_lama, $_json) ?>;
    const modal = document.getElementById(<?= json_encode($modal) ?>);
    const form  = modal.querySelector('form');
    [...form.elements].forEach(function (el) {
        const nama = (el.name || '').replace('[]', '');
        if (! nama || el.type === 'file' || el.type === 'hidden') return;
        if (el.type === 'checkbox') el.checked = (lama[nama] || []).includes(el.value);
        else if (lama[nama] !== undefined) el.value = lama[nama];
    });
    form.querySelector('[data-gedung-tugas]').dispatchEvent(new Event('change'));

    const pesan = document.createElement('div');
    pesan.className = 'alert alert-danger py-2 small';
    pesan.innerHTML = <?= json_encode((string) session()->getFlashdata('error'), $_json) ?>;
    form.querySelector('.modal-body').prepend(pesan);

    const a = <?= json_encode($awalan) ?>;
    modal.addEventListener('shown.bs.modal', function () {
        const dept = document.getElementById(a + 'DeptId');
        if (dept.value) onDeptChange(a + 'DeptId', a + 'DivId', a + 'JabatanId');
        loadJabatans(a + 'DeptId', a + 'DivId', a + 'JabatanId', parseInt(lama.jabatan_id) || 0);
        filterAtasan(a + 'JabatanId', a + 'AtasanId', <?= (int) $kecuali ?>, parseInt(lama.atasan_id) || 0);
    }, { once: true });
    bootstrap.Modal.getOrCreateInstance(modal).show();
});
<?php endif; ?>
</script>

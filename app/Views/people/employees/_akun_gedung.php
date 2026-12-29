<?php
/**
 * Isian Email akun + Gedung tugas, dipakai form tambah dan edit karyawan.
 * $karyawan (null = tambah), $gedung (kode => nama, sudah urut), $awalan id.
 */
$_kode = \App\Libraries\GedungTugas::baca($karyawan['gedung_tugas'] ?? null) ?? [];
$_semua = $_kode === [\App\Libraries\GedungTugas::SEMUA];
// Gedung yang sudah dinonaktifkan tetap tampil bila orang ini memakainya.
foreach ($_kode as $_k) if ($_k !== '*' && ! isset($gedung[$_k])) $gedung[$_k] = $_k;
?>
        <div class="col-md-6">
            <label class="form-label small fw-semibold" for="<?= $awalan ?>EmailAkun">Email Akun</label>
            <input type="email" name="email_akun" id="<?= $awalan ?>EmailAkun" class="form-control" maxlength="150" value="<?= esc($karyawan['email_akun'] ?? '') ?>">
            <div class="form-text small">Untuk login di semua sistem. Satu email hanya untuk satu orang.</div>
        </div>
        <div class="col-12">
            <input type="hidden" name="gedung_tugas_ada" value="1">
            <fieldset data-gedung-tugas>
                <legend class="form-label small fw-semibold mb-1">Gedung Tugas</legend>
                <div class="d-flex flex-wrap column-gap-4 row-gap-2">
                    <?php foreach ($gedung as $_k => $_n): ?>
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="gedung_tugas[]" value="<?= esc($_k) ?>" id="<?= $awalan ?>Gd<?= esc($_k) ?>" <?= in_array($_k, $_kode, true) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="<?= $awalan ?>Gd<?= esc($_k) ?>"><?= esc($_n) ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="form-check mt-2 mb-0">
                    <input class="form-check-input" type="checkbox" name="gedung_tugas[]" value="*" id="<?= $awalan ?>GdSemua" <?= $_semua ? 'checked' : '' ?>>
                    <label class="form-check-label" for="<?= $awalan ?>GdSemua">Semua gedung</label>
                </div>
                <div class="form-text small" data-gedung-ket></div>
            </fieldset>
        </div>

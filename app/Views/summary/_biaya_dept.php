<?php
/**
 * Biaya departemen untuk event dari baris PO FlowStore yang ditandai di tab FlowStore Budget Departemen (4 Des 2026).
 * Realisasi per dept dibandingkan dengan anggaran dept di Budget event (event_budgets). Hanya tampil bila ada baris bertanda.
 *
 * @var array|null $poDept hasil BiayaEventDept::untukEvent()
 * @var callable   $rp
 */
if (empty($poDept) || ($poDept['total'] ?? 0) <= 0) return;
$adaDiLuar = (bool) array_filter($poDept['dept'], fn ($d) => $d['di_luar']);
?>
<div class="ev-panel-h" style="border-top:1px solid var(--ev-border)" id="biaya-dept">
    <h3 class="ev-panel-t" style="font-size:.85rem"><i class="bi bi-buildings"></i>Biaya departemen (PO FlowStore)</h3>
    <?php if ($adaDiLuar): ?><div class="ev-panel-end"><span class="ev-chip ev-chip-warn"><i class="bi bi-exclamation-triangle"></i>ada di luar anggaran</span></div><?php endif; ?>
</div>
<div class="ev-tablewrap">
<table class="ev-table">
    <thead><tr><th>Departemen</th><th class="r">Anggaran</th><th class="r">Realisasi</th><th class="r">Sisa / Lebih</th></tr></thead>
    <tbody>
    <?php foreach ($poDept['dept'] as $d): $sel = $d['sisa']; ?>
    <tr>
        <td><b><?= esc($d['dept']) ?></b>
            <?php if ($d['di_luar']): ?><span class="ev-chip ev-chip-warn" title="Departemen ini tidak punya anggaran di Budget event ini">di luar anggaran</span><?php endif; ?>
            <?php if ($d['baris']): ?>
            <details class="ev-podetail">
                <summary class="ev-sub"><?= count($d['baris']) ?> baris PO</summary>
                <ul>
                    <?php foreach ($d['baris'] as $b): ?>
                    <li><a href="<?= esc($b['url'], 'attr') ?>" title="Buka baris ini di tab FlowStore Budget Departemen"><?= esc($b['no_po'] ?: $b['no_btb']) ?></a>
                        · <?= esc($b['nama_barang']) ?><?= $b['pos'] ? ' <span class="ev-mute">(' . esc($b['pos']) . ')</span>' : '' ?>
                        <span class="ev-nw">· <?= $rp($b['nilai']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </details>
            <?php endif; ?>
        </td>
        <td class="r ev-nw"><?= $d['anggaran'] > 0 ? $rp($d['anggaran']) : '<span class="ev-mute">—</span>' ?></td>
        <td class="r ev-nw"><?= $d['realisasi'] > 0 ? $rp($d['realisasi']) : '<span class="ev-mute">belum ada</span>' ?></td>
        <td class="r ev-nw <?= $d['anggaran'] <= 0 ? 'ev-mute' : ($sel < 0 ? 'ev-bad' : ($d['realisasi'] > 0 ? 'ev-ok' : 'ev-mute')) ?>">
            <?= $d['anggaran'] <= 0 ? '—' : ($sel < 0 ? '+' . $rp(-$sel) . ' lebih' : $rp($sel) . ' sisa') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td>Total</td><td class="r ev-nw"><?= $rp($poDept['anggaran']) ?></td><td class="r ev-nw"><?= $rp($poDept['total']) ?></td><td></td></tr></tfoot>
</table>
</div>
<div class="ev-sub" style="padding:.4rem .9rem .7rem">Baris PO yang ditandai "Untuk event" oleh departemen di tab FlowStore Budget Departemen. Tetap dibebankan ke pos budget departemen itu; di sini hanya dihitung sebagai biaya event. Anggaran = Budget event per departemen.</div>
<style>
.ev-podetail { margin-top: .2rem; }
.ev-podetail > summary { cursor: pointer; display: inline; color: var(--ev-blue); font-weight: 600; }
.ev-podetail ul { margin: .3rem 0 0; padding-left: 1rem; font-size: .76rem; }
.ev-podetail li { margin: .1rem 0; overflow-wrap: anywhere; }
</style>

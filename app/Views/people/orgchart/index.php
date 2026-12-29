<?= $this->extend('layouts/main') ?>
<?= $this->section('styles') ?>
<style>
/* ── Tree structure ── */
.oc-wrap { overflow: auto; padding: 24px 24px 48px 192px; /* kiri: ruang kolom label level (168px) */ height: 74vh; cursor: grab; overscroll-behavior: none; }
/* Pembungkus seukuran bagan yang tampak (sesudah zoom): area gulir pas, mentok di tepi — tidak ada ruang kosong untuk digeser. */
#ocSizer { margin: 0 auto; overflow: clip; }
.oc-wrap.panning { cursor: grabbing; user-select: none; }
.oc-wrap.panning .oc-node { pointer-events: none; }
.oc-tree, .oc-tree ul { list-style: none; margin: 0; padding: 0; }
.oc-tree { display: flex; flex-direction: column; align-items: center; }

.oc-tree ul {
    display: flex;
    justify-content: center;
    flex-wrap: nowrap;
    padding-top: 14px;
    position: relative;
}

/* Vertical line down from parent to horizontal bar */
.oc-tree ul::before {
    content: '';
    position: absolute;
    top: 0; left: 50%; margin-left: -1.5px;
    border-left: 3px solid #b6c2d2;
    width: 0; height: 14px;
}

.oc-tree li {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 0 10px;
    position: relative;
}

/* Horizontal connectors between siblings */
.oc-tree li::before, .oc-tree li::after {
    content: '';
    position: absolute;
    top: 0;
    border-top: 3px solid #b6c2d2;
    width: 50%; height: 14px;
}
.oc-tree li::before { right: 50%; width: calc(50% + var(--ext-l, 0px)); }
.oc-tree li::after  { left: 50%;  width: calc(50% + var(--ext-r, 0px)); }

/* Remove connectors for only/first/last children */
.oc-tree li:first-child::before,
.oc-tree li:last-child::after,
.oc-tree li:only-child::before,
.oc-tree li:only-child::after { display: none; }

/* Pass-through (level kosong) agar node grade lebih rendah turun ke baris grade-nya.
   Hanya garis vertikal di tengah (node-nya transparan). */
.oc-pass { width: 180px; min-height: 58px; position: relative; }
.oc-pass::before {
    content: ''; position: absolute; left: 50%; top: 0; bottom: 0;
    border-left: 3px solid #b6c2d2; width: 0; margin-left: -1.5px;
}

/* Penjajar baris level G: garis penyambung dari atas ke node yang diturunkan ke barisnya. */
.oc-gspace { width: 0; border-left: 3px solid #b6c2d2; flex-shrink: 0; }
/* Kolom level G di kiri (ikut zoom, tetap terlihat saat digeser) */
#viewport { position: relative; }
#ocRuler { position: absolute; left: 0; top: 0; width: 100%; height: 100%; pointer-events: none; z-index: 0; }
#ocRuler .oc-row { position: absolute; left: 0; right: 0; border-top: 1px dashed rgba(148,163,184,.45); }
[data-bs-theme="dark"] #ocRuler, [data-theme="dark"] #ocRuler { --oc-pita-k: 1.5; }
/* Label level di kolom kiri area bagan — tidak ikut zoom, tetap di tempat saat digeser */
#ocLevels { position: absolute; left: 0; top: 0; bottom: 0; width: 168px; pointer-events: none; z-index: 20; overflow: hidden;
    border-right: 1px solid var(--bs-border-color); }
#ocLevels .oc-lvl { position: absolute; left: 8px; right: 8px; padding: 2px 7px; border-radius: 6px; white-space: nowrap;
    overflow: hidden; text-overflow: ellipsis; border: 1px solid var(--bs-border-color); font-size: .8rem; line-height: 1.5;
    color: var(--bs-secondary-color); }
#ocLevels .oc-lvl b { color: #3b82f6; font-size: .86rem; margin-right: 4px; }
.oc-wrap { padding-left: 182px !important; }
.oc-tree { position: relative; z-index: 1; }
/* ── Node cards ── */
.oc-node {
    position: relative; z-index: 1;
    border-radius: 10px; border: 3px solid transparent;
    text-align: center;
    transition: box-shadow .2s, transform .2s;
}
.oc-node.has-children { cursor: pointer; }
/* Kartu "mengambang": bayangan lembut berlapis, terangkat saat disorot */
.oc-jab, .oc-dept, .oc-div, .oc-company {
    box-shadow: 0 1px 2px rgba(15,23,42,.06), 0 4px 10px rgba(15,23,42,.07), 0 10px 24px -8px rgba(15,23,42,.10); }
[data-bs-theme="dark"] .oc-jab, [data-bs-theme="dark"] .oc-dept, [data-bs-theme="dark"] .oc-div,
[data-theme="dark"] .oc-jab, [data-theme="dark"] .oc-dept, [data-theme="dark"] .oc-div {
    box-shadow: 0 1px 2px rgba(0,0,0,.35), 0 6px 16px rgba(0,0,0,.35); }
.oc-node:hover { box-shadow: 0 2px 4px rgba(15,23,42,.08), 0 10px 22px rgba(15,23,42,.14), 0 18px 36px -12px rgba(15,23,42,.18);
    transform: translateY(-2px); }

/* Company */
.oc-company {
    background: linear-gradient(135deg, #1e3a5f, #2563eb);
    color: #fff; padding: 14px 32px;
    font-size: 1rem; font-weight: 700; border-radius: 12px; white-space: nowrap;
}
.oc-company .sub { font-size: .72rem; opacity: .75; font-weight: 400; margin-top: 2px; }

/* Division */
.oc-div {
    background: #dbeafe; border-color: #60a5fa;
    padding: 10px 18px; min-width: 150px; white-space: nowrap;
    font-weight: 700; font-size: 1rem; color: #1d4ed8;
}
.oc-div .kode { font-size: .65rem; background: #bfdbfe; border-radius: 4px;
    padding: 1px 6px; margin-top: 3px; display: inline-block; }

/* Department */
.oc-dept {
    background: #f0fdf4; border-color: #4ade80;
    padding: 8px 16px; min-width: 140px; white-space: nowrap;
    font-weight: 600; font-size: .95rem; color: #166534;
}

/* Jabatan */
.oc-jab {
    background: #ffffff; border-color: #b6c2d2;   /* padat: tema kaca membuat --bs-body-bg transparan */
    padding: 7px 12px; width: 220px;   /* lebar seragam: garis & jarak antar-kotak harmonis */
    white-space: normal;
}
.oc-jab .jab-name { font-weight: 600; font-size: 1rem; color: var(--bs-body-color); }
[data-bs-theme="dark"] .oc-jab, [data-theme="dark"] .oc-jab { background: #13213f; border-color: #33466f; }
.grade-badge { font-size: .74rem; background: #f1f5f9; color: #64748b;
    border: 1px solid #e2e8f0; border-radius: 4px; padding: 1px 5px;
    margin-bottom: 2px; display: inline-block; }
.oc-jab .emp-list { margin-top: 4px; padding-top: 4px; border-top: 1px solid #e2e8f0; }
/* Daftar nama: satu kolom rata kiri (ikon inisial lurus), kolomnya di tengah kotak. */
.oc-jab .emp-list > .oc-emps { display: flex; flex-direction: column; align-items: flex-start; width: fit-content; max-width: 100%; margin: 0 auto; }
.oc-jab .emp-list > .oc-emps .oc-emp { justify-content: flex-start; text-align: left; }
.oc-emp.rapat { margin-top: 1px; }
.oc-emp.rapat .oc-avatar { width: 18px; height: 18px; font-size: .55rem; }
.oc-emp.rapat .oc-emp-name { font-size: .82rem; line-height: 1.2; }
.oc-emp { display: flex; align-items: center; gap: 5px; margin-top: 3px; justify-content: center; }
.oc-avatar { width: 26px; height: 26px; border-radius: 50%;
    color: #fff; font-size: .7rem; font-weight: 700;
    display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
.oc-emp-name { font-size: .9rem; color: var(--bs-secondary-color, #475569);
    white-space: normal; overflow-wrap: anywhere; line-height: 1.25; text-align: left; }
.oc-vacant { font-size: .85rem; color: #94a3b8; font-style: italic; margin-top: 4px; }

/* Collapse state */
.oc-tree li.collapsed > ul { display: none; }
.collapse-icon { font-size: .75rem; opacity: .5; margin-left: 5px; }

/* Highlight from search */
.oc-jab.oc-highlight { border-color: #6366f1 !important; background: #eef2ff !important; }

/* Controls bar — latar padat (tema kaca membuat tombol pudar di atas foto) */
.oc-controls { background: #ffffff; color: #1e293b; border: 1px solid #dbe3ee; padding: 8px 10px;
    display: flex; align-items: center; gap: 6px; flex-wrap: wrap; position: relative; z-index: 30; }
[data-bs-theme="dark"] .oc-controls, [data-theme="dark"] .oc-controls { background: #0f1b33; color: #e2e8f0; border-color: #24345a; }
.oc-grp { display: inline-flex; align-items: center; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; background: inherit; }
[data-bs-theme="dark"] .oc-grp, [data-theme="dark"] .oc-grp { border-color: #33466f; }
.oc-btn { appearance: none; border: 0; background: transparent; color: inherit; font-size: .85rem; font-weight: 500;
    padding: 5px 10px; display: inline-flex; align-items: center; gap: 5px; line-height: 1.4; white-space: nowrap; cursor: pointer; }
.oc-btn + .oc-btn { border-left: 1px solid #cbd5e1; }
[data-bs-theme="dark"] .oc-btn + .oc-btn, [data-theme="dark"] .oc-btn + .oc-btn { border-left-color: #33466f; }
.oc-btn:hover { background: rgba(59,130,246,.10); }
.oc-btn:disabled { opacity: .45; cursor: default; background: transparent; }
.oc-btn.aktif { background: #2563eb; color: #fff; }
.oc-btn.merah { color: #dc2626; }
[data-bs-theme="dark"] .oc-btn.merah, [data-theme="dark"] .oc-btn.merah { color: #f87171; }
#zoomLabel { min-width: 56px; justify-content: center; font-variant-numeric: tabular-nums; }
.oc-controls select, .oc-controls input { background-color: transparent !important; color: inherit !important; border: 1px solid #cbd5e1 !important;
    border-radius: 8px !important; font-size: .85rem; padding: 4px 8px; height: 32px; }
[data-bs-theme="dark"] .oc-controls select, [data-bs-theme="dark"] .oc-controls input,
[data-theme="dark"] .oc-controls select, [data-theme="dark"] .oc-controls input { border-color: #33466f !important; }
.oc-controls select option, .oc-controls select optgroup { color: #1e293b; background: #fff; }
/* Panah dropdown sendiri (panah bawaan browser menempel ke tepi kanan) */
.oc-controls select { -webkit-appearance: none; appearance: none; padding: 4px 34px 4px 10px !important; cursor: pointer;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%2364748b' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e") !important;
    background-repeat: no-repeat !important; background-position: right 12px center !important; background-size: 12px 12px !important;
    text-overflow: ellipsis; white-space: nowrap; overflow: hidden; }
.oc-cari { display: inline-flex; align-items: center; gap: 4px; }
#cariInfo { font-size: .78rem; min-width: 44px; text-align: center; color: #64748b; font-variant-numeric: tabular-nums; }
.oc-sep { width: 1px; align-self: stretch; background: #dbe3ee; margin: 0 2px; }
[data-bs-theme="dark"] .oc-sep, [data-theme="dark"] .oc-sep { background: #24345a; }
.oc-kbd { font-size: .72rem; color: #94a3b8; margin-left: auto; white-space: nowrap; }
/* Hasil cari: yang cocok ditonjolkan, sisanya diredupkan; hasil aktif diberi cincin */
.oc-tree.mencari .oc-jab:not(.oc-highlight) { opacity: .35; }
.oc-jab.oc-kini { box-shadow: 0 0 0 4px rgba(245,158,11,.75) !important; }
.oc-emp.oc-cocok { background: #fef08a !important; color: #1e293b !important; border-radius: 4px; font-weight: 700; }
/* Fokus per divisi/dept: cabang lain disembunyikan */
.oc-tree li.oc-sembunyi { display: none !important; }
/* Layar penuh */
#ocBox:fullscreen, #ocBox:fullscreen .card, #ocBox:fullscreen .oc-wrap { background: #ffffff !important; backdrop-filter: none !important; }
#ocBox:fullscreen { padding: 0; overflow: hidden; }
#ocBox::backdrop { background: #ffffff; }
[data-bs-theme="dark"] #ocBox:fullscreen, [data-bs-theme="dark"] #ocBox:fullscreen .card, [data-bs-theme="dark"] #ocBox:fullscreen .oc-wrap,
[data-theme="dark"] #ocBox:fullscreen, [data-theme="dark"] #ocBox:fullscreen .card, [data-theme="dark"] #ocBox:fullscreen .oc-wrap { background: #0b1530 !important; }
[data-bs-theme="dark"] #ocBox::backdrop, [data-theme="dark"] #ocBox::backdrop { background: #0b1530; }
#ocBox:fullscreen .oc-wrap { height: calc(100vh - 52px) !important; }
</style>
<?= $this->endSection() ?>

<?php
// ── Rendering helpers ─────────────────────────────────────────────────────────

function jabNode(array $j, bool $hasChildren = false): string
{
    $emps    = $j['employees'] ?? [];
    $search  = strtolower($j['nama']);
    foreach ($emps as $e) $search .= ' ' . strtolower($e['nama']);

    $extra = $hasChildren
        ? ' has-children" onclick="toggleNode(this.parentElement)'
        : '';

    $html  = '<div class="oc-node oc-jab' . $extra . '" data-grade="' . (int) $j['grade'] . '"' . (! empty($j['pendukung']) ? ' data-pendukung="1"' : '') . ' data-search="' . esc($search) . '">';
    $html .= '<div class="grade-badge">G' . (int)$j['grade'] . '</div>';
    $html .= '<div class="jab-name">' . esc($j['nama']) . '</div>';
    if ($hasChildren) $html .= '<i class="bi bi-chevron-down collapse-icon"></i>';
    $html .= '<div class="emp-list">';

    if (empty($emps)) {
        $html .= '<div class="oc-vacant"><i class="bi bi-person-dash me-1"></i>Vacant</div>';
    } else {
        $colors = ['#6366f1','#0ea5e9','#10b981','#f59e0b','#ef4444','#8b5cf6'];
        $rapat = count($emps) > 4;   // banyak pemegang → semua nama tampil, baris lebih rapat
        $html .= '<div class="oc-emps">';
        foreach ($emps as $e) {
            $ini   = implode('', array_map(fn($w) => strtoupper($w[0]),
                            array_slice(array_filter(explode(' ', $e['nama'])), 0, 2)));
            $color = $colors[abs(crc32($e['nama'])) % count($colors)];
            $html .= '<div class="oc-emp' . ($rapat ? ' rapat' : '') . '">'
                   . '<span class="oc-avatar" style="background:' . $color . '">' . esc($ini) . '</span>'
                   . '<span class="oc-emp-name">' . esc($e['nama']) . '</span>'
                   . '</div>';
        }
        $html .= '</div>';
    }

    $html .= '</div></div>';
    return $html;
}

/**
 * Render jabatans as a vertical chain, grouping same-grade as horizontal siblings.
 * Falls back when no parent-child relationships exist in the set.
 */
function jabChain(array $jabs, string $innerHtml = ''): string
{
    if (empty($jabs)) return $innerHtml;

    $groups = [];
    foreach ($jabs as $j) {
        $groups[(int)$j['grade']][] = $j;
    }
    ksort($groups);
    $groups = array_values($groups);

    $result = $innerHtml;
    foreach (array_reverse($groups) as $gradeGroup) {
        if (count($gradeGroup) === 1) {
            $j      = $gradeGroup[0];
            $result = '<ul><li>' . jabNode($j, $result !== '') . $result . '</li></ul>';
        } else {
            $liItems = '';
            foreach ($gradeGroup as $j) {
                $liItems .= '<li>' . jabNode($j, $result !== '') . $result . '</li>';
            }
            $result = '<ul>' . $liItems . '</ul>';
        }
    }

    return $result;
}

/**
 * Recursively render one node and its children (via parent_jabatan_id).
 * Children are grade-chained among themselves; $nextBranch continues at leaf nodes.
 */
function jabTreeRender(array $j, array $childrenOf, string $nextBranch): string
{
    $jid  = (int)$j['id'];
    $kids = $childrenOf[$jid] ?? [];

    // Render anak sebagai sibling langsung sesuai parent_jabatan_id (bukan grade-chain),
    // supaya anak grade rendah yang langsung di bawah node ini tidak ter-duplikasi
    // ke tiap sibling grade lebih tinggi. $nextBranch ditempel di node ini.
    $inner = '';
    $sisip = $GLOBALS['ocSisipDept'][$jid] ?? '';   // dept lain yang puncaknya melapor ke jabatan ini
    if (! empty($kids) || $sisip !== '') {
        $liItems = '';
        foreach ($kids as $kid) {
            $sub = jabTreeRender($kid, $childrenOf, '');
            // Baris per level G diratakan di browser (alignGrades), bukan dengan level kosong.
            $liItems .= '<li>' . $sub . '</li>';
        }
        $inner = '<ul>' . $liItems . $sisip . '</ul>';
    }
    // Anak & cabang lanjutan (mis. dept di bawah GM) dalam SATU <ul> — dua <ul> berurutan membuat
    // cabang lanjutan tergambar seolah di bawah anak terakhir (Sekretaris GM tampak membawahi HR & GA).
    $buka = fn(string $u) => (str_starts_with($u, '<ul>') && str_ends_with($u, '</ul>')) ? substr($u, 4, -5) : '<li>' . $u . '</li>';
    if ($inner !== '' && $nextBranch !== '') $inner = '<ul>' . $buka($inner) . $buka($nextBranch) . '</ul>';
    elseif ($nextBranch !== '') $inner = $nextBranch;
    return jabNode($j, $inner !== '') . $inner;
}

/**
 * Render jabatans using parent_jabatan_id relationships.
 * Roots (no parent in scope) are grade-chained vertically like jabChain;
 * children via parent_jabatan_id appear inline within each node's subtree.
 */
function jabTree(array $jabs, string $innerHtml = ''): string
{
    if (empty($jabs)) return $innerHtml;

    $byId       = array_column($jabs, null, 'id');
    $childrenOf = [];
    $roots      = [];

    foreach ($jabs as $j) {
        $pid = (int)($j['parent_jabatan_id'] ?? 0);
        if ($pid && isset($byId[$pid])) {
            $childrenOf[$pid][] = $j;
        } else {
            $roots[] = $j;
        }
    }

    // Akar yang semuanya melapor ke jabatan di luar cakupan ini (mis. kursi Estate → Corp Chief
    // Engineering) adalah saudara di bawah atasan itu — jangan dirantai per grade, nanti
    // Koordinator Parkir tampak di bawah Junior Chief.
    $lepas = array_filter($roots, fn($j) => (int) ($j['parent_jabatan_id'] ?? 0) > 0);
    if ($roots && count($lepas) === count($roots)) {
        usort($roots, fn($a, $b) => (int) $a['grade'] <=> (int) $b['grade']);
        $liItems = '';
        foreach ($roots as $j) $liItems .= '<li>' . jabTreeRender($j, $childrenOf, '') . '</li>';
        if ($innerHtml !== '') $liItems .= (str_starts_with($innerHtml, '<ul>') && str_ends_with($innerHtml, '</ul>')) ? substr($innerHtml, 4, -5) : '<li>' . $innerHtml . '</li>';
        return '<ul>' . $liItems . '</ul>';
    }

    // Grade-chain roots vertically (same-grade roots become horizontal siblings)
    $rootsByGrade = [];
    foreach ($roots as $j) $rootsByGrade[(int)$j['grade']][] = $j;
    ksort($rootsByGrade);

    $result = $innerHtml;
    foreach (array_reverse($rootsByGrade) as $gradeGroup) {
        $liItems = '';
        if (count($gradeGroup) > 1 && $result !== '') {
            // Beberapa akar selevel: rantai di bawahnya jadi saudara, bukan disalin ke tiap akar
            // (dulu tergambar ganda, mis. SPV Project di bawah tiap Chief).
            foreach ($gradeGroup as $j) $liItems .= '<li>' . jabTreeRender($j, $childrenOf, '') . '</li>';
            $liItems .= (str_starts_with($result, '<ul>') && str_ends_with($result, '</ul>')) ? substr($result, 4, -5) : '<li>' . $result . '</li>';
        } else {
            foreach ($gradeGroup as $j) $liItems .= '<li>' . jabTreeRender($j, $childrenOf, $result) . '</li>';
        }
        $result = '<ul>' . $liItems . '</ul>';
    }

    return $result;
}

/**
 * Choose grade-chain or parent-tree depending on whether parent links exist in this scope.
 */
function jabRender(array $jabs, string $innerHtml = ''): string
{
    if (empty($jabs)) return $innerHtml;

    $ids = array_column($jabs, 'id');
    foreach ($jabs as $j) {
        if (! empty($GLOBALS['ocSisipDept'][(int) $j['id']])) return jabTree($jabs, $innerHtml);
        if (!empty($j['parent_jabatan_id']) && in_array((int)$j['parent_jabatan_id'], $ids)) {
            return jabTree($jabs, $innerHtml);
        }
    }
    return jabChain($jabs, $innerHtml);
}

function deptLi(array $dept): string
{
    $hasJ  = ! empty($dept['jabatans']);
    $click = $hasJ ? ' onclick="toggleNode(this.parentElement)"' : '';
    $icon  = $hasJ ? '<i class="bi bi-chevron-down collapse-icon"></i>' : '';

    $html  = '<li>';
    $html .= '<div class="oc-node oc-dept' . ($hasJ ? ' has-children' : '') . '" data-export="dept-' . (int)$dept['id'] . '"' . $click . '>';
    $html .= '<i class="bi bi-diagram-2 me-1"></i>' . esc($dept['name']) . $icon;
    $html .= '</div>';
    if ($hasJ) $html .= jabRender($dept['jabatans']);
    $html .= '</li>';
    return $html;
}

function divLi(array $div): string
{
    $hasDepts = ! empty($div['departments']);
    $hasDJabs = ! empty($div['jabatans']);
    $hasAny   = $hasDepts || $hasDJabs;

    $click = $hasAny ? ' onclick="toggleNode(this.parentElement)"' : '';
    $icon  = $hasAny ? '<i class="bi bi-chevron-down collapse-icon"></i>' : '';
    $kode  = $div['kode'] ? '<div class="kode">' . esc($div['kode']) . '</div>' : '';

    $html  = '<li>';
    $html .= '<div class="oc-node oc-div' . ($hasAny ? ' has-children' : '') . '" data-export="div-' . (int)$div['id'] . '"' . $click . '>';
    $html .= '<i class="bi bi-building me-1"></i>' . esc($div['nama']) . $kode . $icon;
    $html .= '</div>';

    if ($hasAny) {
        // Departments branch after any division-level jabatan chain
        // Dept yang semua jabatan puncaknya melapor ke jabatan di dept lain divisi ini
        // (mis. CCD & VM → Manager Event & Promosi) digambar di bawah jabatan itu.
        $jabKeDept = [];
        foreach ($div['departments'] as $dept) foreach ($dept['jabatans'] as $j) $jabKeDept[(int) $j['id']] = (int) $dept['id'];
        foreach ($div['jabatans'] as $j) $jabKeDept[(int) $j['id']] = 0;          // jabatan tingkat divisi (GM, Deputy)
        $menumpang = [];                              // dept_id => jabatan induk
        foreach ($div['departments'] as $dept) {
            $did = (int) $dept['id']; $induk = [];
            foreach ($dept['jabatans'] as $j) {
                $pid = (int) ($j['parent_jabatan_id'] ?? 0);
                if (($jabKeDept[$pid] ?? null) === $did) continue;          // induk di dept sendiri
                $induk[] = ($pid && array_key_exists($pid, $jabKeDept)) ? $pid : 0;
            }
            $induk = array_unique($induk);
            if (count($induk) === 1 && $induk[0] !== 0) $menumpang[$did] = $induk[0];
        }
        $byDept = array_column($div['departments'], null, 'id');
        $render = function (int $did, array $jalur = []) use (&$render, $menumpang, $byDept, $jabKeDept): string {
            foreach ($menumpang as $anak => $jabInduk) {                    // isi dulu dept yang menumpang ke dept ini
                if (($jabKeDept[$jabInduk] ?? 0) !== $did || in_array($anak, $jalur, true)) continue;
                $GLOBALS['ocSisipDept'][$jabInduk] = ($GLOBALS['ocSisipDept'][$jabInduk] ?? '') . $render($anak, [...$jalur, $did]);
            }
            return deptLi($byDept[$did]);
        };
        $deptsHtml = '';
        foreach ($div['departments'] as $dept) {
            $did = (int) $dept['id'];
            if (! isset($menumpang[$did])) { $deptsHtml .= $render($did); continue; }
            if (($jabKeDept[$menumpang[$did]] ?? -1) === 0) {          // menempel ke GM/Deputy divisi
                $GLOBALS['ocSisipDept'][$menumpang[$did]] = ($GLOBALS['ocSisipDept'][$menumpang[$did]] ?? '') . $render($did);
            }
        }
        $deptsBranch = $deptsHtml ? '<ul>' . $deptsHtml . '</ul>' : '';
        $html .= jabRender($div['jabatans'], $deptsBranch);
    }

    $html .= '</li>';
    return $html;
}
?>

<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-diagram-3-fill me-2"></i>Struktur Organisasi</h4>
        <small class="text-muted">PT. Wulandari Bangun Laksana Tbk.</small>
    </div>
    <div class="d-flex gap-2 text-center small">
        <div class="px-3 border-end">
            <div class="fw-bold"><?= $stats['divisions'] ?></div>
            <div class="text-muted">Divisi</div>
        </div>
        <div class="px-3 border-end">
            <div class="fw-bold"><?= $stats['depts'] ?></div>
            <div class="text-muted">Dept</div>
        </div>
        <div class="px-3 border-end">
            <div class="fw-bold"><?= $stats['jabatans'] ?></div>
            <div class="text-muted">Jabatan</div>
        </div>
        <div class="px-3">
            <div class="fw-bold text-primary"><?= $stats['employees'] ?></div>
            <div class="text-muted">Karyawan Aktif</div>
        </div>
    </div>
</div>

<div id="ocBox">
<!-- Controls -->
<div class="oc-controls rounded-top" title="Pintasan: + / − zoom · 0 = 100% · F = pas layar · / = cari">
    <div class="oc-grp" title="Zoom (Ctrl/⌘ + scroll, atau tombol + / −)">
        <button class="oc-btn" onclick="zoom(-0.1)" aria-label="Perkecil"><i class="bi bi-dash-lg"></i></button>
        <button class="oc-btn" id="zoomLabel" onclick="setZoom(1)" title="Klik: kembali ke 100%">100%</button>
        <button class="oc-btn" onclick="zoom(0.1)" aria-label="Perbesar"><i class="bi bi-plus-lg"></i></button>
    </div>
    <div class="oc-grp">
        <button class="oc-btn" onclick="fitToView()" title="Pas layar (F)"><i class="bi bi-arrows-angle-contract"></i>Pas</button>
        <button class="oc-btn" id="btnFull" onclick="layarPenuh()" title="Layar penuh"><i class="bi bi-arrows-fullscreen"></i></button>
    </div>
    <div class="oc-sep"></div>
    <select id="exportScope" title="Tampilkan & export: seluruh struktur, satu divisi, atau satu departemen" style="max-width:180px">
        <option value="all">Seluruh struktur</option>
        <optgroup label="Per Divisi">
            <?php foreach ($divisions as $dv): ?>
            <option value="div-<?= (int)$dv['id'] ?>"><?= esc($dv['nama']) ?></option>
            <?php endforeach; ?>
        </optgroup>
        <optgroup label="Per Departemen">
            <?php
            $allDepts = $noDivDepts;
            foreach ($divisions as $dv) foreach ($dv['departments'] as $dp) $allDepts[] = $dp;
            $lbl = \App\Models\DepartmentModel::labelPenuh();
            usort($allDepts, fn($a, $b) => strcmp($lbl[$a['id']] ?? $a['name'], $lbl[$b['id']] ?? $b['name']));
            foreach ($allDepts as $dp): ?>
            <option value="dept-<?= (int)$dp['id'] ?>"><?= esc($lbl[$dp['id']] ?? $dp['name']) ?></option>
            <?php endforeach; ?>
        </optgroup>
    </select>
    <div class="oc-grp" title="Buka bagan sampai tingkat tertentu">
        <button class="oc-btn" data-buka="div" onclick="bukaSampai('div')">Divisi</button>
        <button class="oc-btn" data-buka="dept" onclick="bukaSampai('dept')">Dept</button>
        <button class="oc-btn aktif" data-buka="semua" onclick="bukaSampai('semua')">Semua</button>
    </div>
    <div class="oc-sep"></div>
    <div class="oc-cari">
        <input type="search" id="searchBox" style="width:165px" placeholder="Cari nama / jabatan" title="Cari (tekan / )" autocomplete="off">
        <span id="cariInfo"></span>
        <div class="oc-grp">
            <button class="oc-btn" id="cariPrev" onclick="lompat(-1)" disabled title="Sebelumnya (Shift+Enter)"><i class="bi bi-chevron-up"></i></button>
            <button class="oc-btn" id="cariNext" onclick="lompat(1)" disabled title="Berikutnya (Enter)"><i class="bi bi-chevron-down"></i></button>
        </div>
    </div>
    <div class="oc-sep"></div>
    <div class="oc-grp">
        <button class="oc-btn" id="btnPng" onclick="exportPNG()" title="Gambar PNG resolusi tinggi"><i class="bi bi-file-earmark-image"></i>PNG</button>
        <button class="oc-btn merah" id="btnPdf" onclick="exportPDF()" title="PDF vektor — tetap tajam diperbesar"><i class="bi bi-filetype-pdf"></i>PDF</button>
    </div>
</div>

<!-- Chart -->
<div class="card border-top-0 rounded-top-0" style="position:relative">
<div id="ocLevels" aria-hidden="true"></div>
<div class="oc-wrap">
<div id="ocSizer">
<div id="viewport" style="transform-origin:0 0; transition:transform .2s; display:inline-block; min-width:100%">
<div id="ocRuler" aria-hidden="true"></div>

<ul class="oc-tree">
<li>

<div class="oc-node oc-company has-children" onclick="toggleNode(this.parentElement)">
    PT. Wulandari Bangun Laksana Tbk.
    <div class="sub">eWalk &amp; Pentacity Mall</div>
    <i class="bi bi-chevron-down collapse-icon"></i>
</div>

<?php
// Struktur 2027: Direktur Utama → (jabatan pendukung + divisi milik Dirut + para Direktur);
// tiap Direktur → jabatan di bawahnya (Advisor, Asst Director, Sekretaris) + divisi direktoratnya.
// Jabatan puncak tanpa dept/divisi menempel ke induknya (parent_jabatan_id).
$dirut = null; $direktur = []; $anakTop = [];
foreach ($topJabs as $tj) {
    if ((int) $tj['grade'] === 1 && ! $dirut) { $dirut = $tj; continue; }
    if ((int) $tj['grade'] === 2) { $direktur[] = $tj; continue; }
    $anakTop[(int) ($tj['parent_jabatan_id'] ?? 0)][] = $tj;
}
$divPerDir = [];
foreach ($divisions as $div) $divPerDir[(int) ($div['direktorat_id'] ?? 0)][] = $div;

// Satu jabatan puncak + anak-anaknya (rekursif: mis. Sekretaris di bawah Asst Director)
// + divisi direktoratnya bila ia Dirut/Direktur. Kelompok yang terpakai dicatat agar sisanya tetap tampil.
$dipakaiAnak = []; $dipakaiDir = [];
$cabang = function (array $j, string $tambahan = '') use (&$cabang, &$dipakaiAnak, &$dipakaiDir, $anakTop, $divPerDir): string {
    $isi = '';
    $dipakaiAnak[(int) $j['id']] = true;
    foreach ($anakTop[(int) $j['id']] ?? [] as $a) $isi .= $cabang($a);
    if ((int) $j['grade'] <= 2 && ! empty($j['direktorat_id']) && empty($dipakaiDir[(int) $j['direktorat_id']])) {
        $dipakaiDir[(int) $j['direktorat_id']] = true;
        foreach ($divPerDir[(int) $j['direktorat_id']] ?? [] as $div) $isi .= divLi($div);
    }
    $isi .= $tambahan;
    return '<li>' . jabNode($j, $isi !== '') . ($isi ? '<ul>' . $isi . '</ul>' : '') . '</li>';
};

if ($dirut) {
    $isi = '';
    $dipakaiAnak[(int) $dirut['id']] = true;
    foreach ($anakTop[(int) $dirut['id']] ?? [] as $a) $isi .= $cabang($a);
    if (! empty($dirut['direktorat_id'])) {
        $dipakaiDir[(int) $dirut['direktorat_id']] = true;
        foreach ($divPerDir[(int) $dirut['direktorat_id']] ?? [] as $div) $isi .= divLi($div);
    }
    foreach ($direktur as $d) $isi .= $cabang($d);
    // Sisa yang tak menempel ke mana pun tetap tampil di bawah Dirut, supaya tak ada yang hilang diam-diam.
    foreach ($divPerDir as $dirId => $divs) {
        if ($dirId === 0 || ! empty($dipakaiDir[$dirId])) continue;
        foreach ($divs as $div) $isi .= divLi($div);
    }
    foreach ($divPerDir[0] ?? [] as $div) $isi .= divLi($div);          // divisi belum masuk direktorat
    foreach ($noDivDepts as $dept)        $isi .= deptLi($dept);
    foreach ($anakTop as $induk => $daftar) {
        if ($induk !== 0 && ! empty($dipakaiAnak[$induk])) continue;    // induknya sudah tergambar
        // Jabatan berdivisi sudah digambar di dalam divisinya (divLi) — hanya yang tanpa divisi.
        foreach ($daftar as $a) if (empty($a['division_id']) && empty($dipakaiAnak[(int) $a['id']])) $isi .= $cabang($a);
    }
    echo '<ul><li>' . jabNode($dirut, $isi !== '') . ($isi ? '<ul>' . $isi . '</ul>' : '') . '</li></ul>';
} else {
    // Cadangan (data lama tanpa Direktur Utama): tampilan sebelumnya.
    $branchHtml = '';
    foreach ($divisions  as $div)  $branchHtml .= divLi($div);
    foreach ($noDivDepts as $dept) $branchHtml .= deptLi($dept);
    echo jabRender($topJabs, $branchHtml ? '<ul>' . $branchHtml . '</ul>' : '');
}
?>

</li>
</ul>

</div>
</div><!-- /#ocSizer -->
</div>
</div>
</div><!-- /#ocBox -->

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
const ocWrap = document.querySelector('.oc-wrap');
const ocView = document.getElementById('viewport');
let scale = 1;

// Elemen yang diekspor sesuai pilihan scope (seluruh / divisi / dept)
function scopeTarget() {
    const sel = document.getElementById('exportScope'), v = sel.value;
    const tgl = new Date().toLocaleDateString('sv-SE');                  // 2026-12-23 (urut rapi di folder)
    const node = v === 'all' ? null : ocView.querySelector('[data-export="' + v + '"]');
    // Label dari pilihan dropdown (mis. "Engineering › Estate Management"), bukan isi kotak (ada kode/ikon)
    const label = v === 'all' ? '' : sel.options[sel.selectedIndex].text.trim();
    const bersih = s => s.replace(/\s*›\s*/g, ' - ').replace(/[\\/:*?"<>|]+/g, '').replace(/\s+/g, ' ').trim().slice(0, 80);
    const name = 'Struktur Organisasi WBL' + (label ? ' - ' + bersih(label) : '') + ' - ' + tgl;
    return { el: node ? node.closest('li') : ocView, name, label };
}

async function runExport(btnId, fn) {
    const btn = document.getElementById(btnId);
    const orig = btn.innerHTML;
    btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Membuat…';
    try { await fn(); }
    catch (err) { alert('Gagal export: ' + (err.message || err) + '\\nCoba pilih scope lebih kecil (per divisi/dept).'); }
    finally { btn.disabled = false; btn.innerHTML = orig; }
}

function exportPNG() {
    runExport('btnPng', async () => {
        const { el, name } = scopeTarget();
        const pulihkan = await siapkanCetak();
        try {
            const W = el.offsetWidth, H = el.offsetHeight;
            const isSafari = /^((?!chrome|android|crios|fxios).)*safari/i.test(navigator.userAgent);
            const MAXDIM = isSafari ? 16000 : 16384, AREA = isSafari ? 16e6 : 130e6, MAXS = isSafari ? 2 : 4;
            const s = Math.max(0.2, Math.round(Math.min(MAXS, MAXDIM / (W + 80), MAXDIM / (H + 80), Math.sqrt(AREA / (W * H))) * 100) / 100);
            const canvas = await html2canvas(el, { backgroundColor: '#ffffff', scale: s, width: W, height: H,
                windowWidth: ocView.offsetWidth, windowHeight: ocView.offsetHeight });
            const M = Math.round(40 * s), out = document.createElement('canvas');
            out.width = canvas.width + M * 2; out.height = canvas.height + M * 2;
            const ctx = out.getContext('2d'); ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, out.width, out.height); ctx.drawImage(canvas, M, M);
            await new Promise(res => out.toBlob(blob => {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob); a.download = name + '.png';
                a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 1000); res();
            }, 'image/png'));
        } finally { pulihkan(); }
    });
}

// ── PDF VEKTOR: kotak, garis, dan teks digambar langsung (bukan gambar) → tajam di zoom berapa pun ──
function _rgb(c) {
    const m = (c || '').match(/rgba?\(([^)]+)\)/); if (! m) return null;
    const p = m[1].split(/[\s,\/]+/).filter(Boolean).map(Number);
    const a = p.length > 3 ? p[3] : 1; if (a < 0.05) return null;
    return [0, 1, 2].map(i => Math.round(p[i] * a + 255 * (1 - a)));   // campur ke latar putih
}
async function siapkanCetak() {
    const html = document.documentElement;
    const lama = { bs: html.getAttribute('data-bs-theme'), th: html.getAttribute('data-theme'),
        scale, h: ocWrap.style.height, ov: ocWrap.style.overflow };
    html.setAttribute('data-bs-theme', 'light'); html.setAttribute('data-theme', 'light');   // cetak selalu terang
    const tree = ocView.querySelector('.oc-tree'), sedangCari = tree.classList.contains('mencari');
    tree.classList.remove('mencari'); document.querySelectorAll('.oc-kini').forEach(n => n.classList.add('oc-kini-x'));
    document.querySelectorAll('.oc-kini, .oc-highlight').forEach(n => n.classList.add('oc-tahan'));
    document.querySelectorAll('.oc-tahan').forEach(n => n.classList.remove('oc-kini', 'oc-highlight'));
    document.querySelectorAll('.oc-cocok').forEach(n => n.classList.replace('oc-cocok', 'oc-cocok-x'));
    lama.cari = sedangCari;
    expandAll();
    scale = 1; applyZoom();
    ocWrap.style.height = 'auto'; ocWrap.style.overflow = 'visible';
    ocView.style.width = 'max-content'; ocView.style.minWidth = '0'; ocSizer.style.width = ''; ocSizer.style.height = ''; ocSizer.style.overflow = 'visible';
    await new Promise(r => setTimeout(r, 350));
    alignGrades();
    await new Promise(r => setTimeout(r, 100));
    return () => {
        document.querySelectorAll('.oc-tahan').forEach(n => { n.classList.add('oc-highlight'); if (n.classList.contains('oc-kini-x')) n.classList.add('oc-kini'); n.classList.remove('oc-tahan', 'oc-kini-x'); });
        if (lama.cari) tree.classList.add('mencari');
        document.querySelectorAll('.oc-cocok-x').forEach(n => n.classList.replace('oc-cocok-x', 'oc-cocok'));
        if (lama.bs) html.setAttribute('data-bs-theme', lama.bs);
        if (lama.th) html.setAttribute('data-theme', lama.th);
        ocWrap.style.height = lama.h; ocWrap.style.overflow = lama.ov;
        ocView.style.width = ''; ocView.style.minWidth = ''; ocSizer.style.overflow = '';
        scale = lama.scale; applyZoom();
        if (tingkat !== 'semua') bukaSampai(tingkat); else alignGrades();
    };
}
function exportPDF() {
    runExport('btnPdf', async () => {
        const { el, name, label } = scopeTarget();
        const pulihkan = await siapkanCetak();
        try {
            const R = el.getBoundingClientRect();
            const KOL = 190, M = 36, JUDUL = 56;                 // kolom level kiri, margin, ruang judul (px)
            const W = R.width + KOL + M * 2, H = R.height + M * 2 + JUDUL;
            // halaman PDF maks ±14.400 pt → perkecil seluruhnya bila perlu (tetap vektor, tetap tajam)
            const k = Math.min(1, 14000 / (W * 0.75), 14000 / (H * 0.75)), f = 0.75 * k;
            const X = x => (x - R.left + KOL + M) * f, Y = y => (y - R.top + M + JUDUL) * f;
            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF({ orientation: W >= H ? 'l' : 'p', unit: 'pt', format: [W * f, H * f], compress: true });
            const garis = (warna, tebal) => { pdf.setDrawColor(...warna); pdf.setLineWidth(Math.max(0.3, tebal * f)); };
            const ABU_T = [182, 194, 210];   // garis penghubung tebal (3px), sama dengan layar

            // Judul
            pdf.setFont('helvetica', 'bold'); pdf.setFontSize(26 * f); pdf.setTextColor(30, 58, 95);
            pdf.text('Struktur Organisasi' + (label ? ' — ' + label.replace(/\s*›\s*/g, ' › ') : ''), M * f, (M + 18) * f);
            pdf.setProperties({ title: name, subject: 'Struktur Organisasi PT. Wulandari Bangun Laksana Tbk.', creator: 'One WBL' });
            pdf.setFont('helvetica', 'normal'); pdf.setFontSize(13 * f); pdf.setTextColor(100, 116, 139);
            pdf.text('Dicetak ' + new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }), M * f, (M + 40) * f);

            // Baris level G (garis putus-putus + label di kolom kiri)
            const campur = (c, a) => c.map(v => Math.round(v * a + 255 * (1 - a)));
            const pita = [...document.querySelectorAll('#ocRuler .oc-row')].map(r => ({ g: r.dataset.g, i: +r.dataset.i, y: r.getBoundingClientRect().top + 8 }))
                .filter(p => p.y >= R.top - 4 && p.y <= R.bottom);
            pita.forEach((p, i) => {                                      // arsiran tipis per level
                const y1 = i + 1 < pita.length ? pita[i + 1].y : R.bottom + M / 2;
                if (! pitaAlpha(p.i)) return;
                pdf.setFillColor(...campur(BIRU, pitaAlpha(p.i)));
                pdf.rect(M * f, Y(p.y), (W - M * 2) * f, (y1 - p.y) * f, 'F');
            });
            pdf.setLineDashPattern([3 * f, 3 * f], 0);
            document.querySelectorAll('#ocRuler .oc-row').forEach(r => {
                const y = r.getBoundingClientRect().top + 8;
                if (y < R.top - 4 || y > R.bottom) return;
                garis([226, 232, 240], 1); pdf.line(M * f, Y(y), (W - M) * f, Y(y));
                pdf.setFont('helvetica', 'bold'); pdf.setFontSize(18 * f); pdf.setTextColor(59, 130, 246);
                pdf.text('G' + r.dataset.g, (M + 6) * f, Y(y) + 20 * f);
                pdf.setFont('helvetica', 'normal'); pdf.setFontSize(13 * f); pdf.setTextColor(100, 116, 139);
                pdf.text(NAMA_LEVEL[r.dataset.g] || '', (M + 6) * f, Y(y) + 38 * f);
            });
            pdf.setLineDashPattern([], 0);

            // Garis penghubung (pseudo-elemen CSS dihitung ulang dari struktur ul/li)
            const tampak = n => n.offsetParent !== null && n.getBoundingClientRect().width > 0;
            el.querySelectorAll('ul').forEach(ul => {
                if (! tampak(ul) || ul.parentElement.closest('.oc-tree') === null || ul.classList.contains('oc-tree')) return;
                const u = ul.getBoundingClientRect(), cx = u.left + u.width / 2;
                garis(ABU_T, 3); pdf.line(X(cx), Y(u.top), X(cx), Y(u.top + 14));
                const lis = [...ul.children].filter(li => li.tagName === 'LI' && tampak(li));
                if (lis.length > 1) {
                    const tengah = li => { const b = li.getBoundingClientRect(); return b.left + b.width / 2; };
                    const top = lis[0].getBoundingClientRect().top;
                    garis(ABU_T, 3); pdf.line(X(Math.min(tengah(lis[0]), cx)), Y(top), X(Math.max(tengah(lis[lis.length - 1]), cx)), Y(top));
                }
            });
            el.querySelectorAll('.oc-pass').forEach(p => { if (! tampak(p)) return;
                const b = p.getBoundingClientRect(), cx = b.left + b.width / 2;
                garis(ABU_T, 3); pdf.line(X(cx), Y(b.top), X(cx), Y(b.bottom)); });

            // Kotak & elemen berlatar/berbingkai (node, badge, avatar, penyambung level)
            const semua = [el, ...el.querySelectorAll('*')];
            semua.forEach(n => {
                if (! tampak(n) || n.matches('ul, li, .oc-tree, .oc-pass, #ocRuler, #ocRuler *')) return;
                const cs = getComputedStyle(n), b = n.getBoundingClientRect();
                let isi = _rgb(cs.backgroundColor);
                if (! isi && cs.backgroundImage.includes('gradient')) { const g = cs.backgroundImage.match(/rgba?\([^)]+\)/); isi = g ? _rgb(g[0]) : null; }
                const sisi = ['Top', 'Right', 'Bottom', 'Left'].map(s => {
                    const w = parseFloat(cs['border' + s + 'Width']) || 0;
                    return { w, c: w && cs['border' + s + 'Style'] !== 'none' ? _rgb(cs['border' + s + 'Color']) : null };
                });
                const penuh = sisi.every(s => s.c && s.w === sisi[0].w);
                if (! isi && ! sisi.some(s => s.c)) return;
                const bw = penuh ? sisi[0].w : 0;
                const rad = Math.min(parseFloat(cs.borderTopLeftRadius) || 0, b.width / 2, b.height / 2);
                if (n.matches('.oc-node')) {                       // bayangan lembut kartu (vektor)
                    [[3, [232, 236, 242]], [1.5, [221, 227, 236]]].forEach(([d, c]) => {
                        pdf.setFillColor(...c);
                        pdf.roundedRect(X(b.left) , Y(b.top) + d * 1.6 * f, b.width * f, b.height * f, rad * f, rad * f, 'F');
                    });
                    if (! isi) isi = [255, 255, 255];                 // kartu transparan → putih, menutup bayangan
                }
                if (isi || penuh) {
                    if (isi) pdf.setFillColor(...isi);
                    if (penuh) garis(sisi[0].c, bw);
                    const mode = isi && penuh ? 'FD' : (isi ? 'F' : 'S');
                    if (cs.borderTopLeftRadius.includes('%') && Math.abs(b.width - b.height) < 1) {
                        pdf.circle(X(b.left + b.width / 2), Y(b.top + b.height / 2), b.width / 2 * f, mode);
                    } else if (rad > 0) {
                        pdf.roundedRect(X(b.left + bw / 2), Y(b.top + bw / 2), (b.width - bw) * f, (b.height - bw) * f, rad * f, rad * f, mode);
                    } else {
                        pdf.rect(X(b.left + bw / 2), Y(b.top + bw / 2), (b.width - bw) * f, (b.height - bw) * f, mode);
                    }
                }
                if (! penuh) {                                   // bingkai sebagian (mis. garis atas daftar nama, penyambung level)
                    const [a, k, bwh, ki] = sisi;
                    if (a.c)   { garis(a.c, a.w);   pdf.line(X(b.left), Y(b.top + a.w / 2), X(b.right), Y(b.top + a.w / 2)); }
                    if (bwh.c) { garis(bwh.c, bwh.w); pdf.line(X(b.left), Y(b.bottom - bwh.w / 2), X(b.right), Y(b.bottom - bwh.w / 2)); }
                    if (ki.c)  { garis(ki.c, ki.w); pdf.line(X(b.left + ki.w / 2), Y(b.top), X(b.left + ki.w / 2), Y(b.bottom)); }
                    if (k.c)   { garis(k.c, k.w);   pdf.line(X(b.right - k.w / 2), Y(b.top), X(b.right - k.w / 2), Y(b.bottom)); }
                }
            });

            // Teks: per baris tampilan (dikumpulkan per kata), ukuran & warna mengikuti layar
            const tw = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
            const range = document.createRange();
            for (let t; (t = tw.nextNode());) {
                const s = t.nodeValue; if (! s.trim()) continue;
                const par = t.parentElement; if (! par || ! tampak(par)) continue;
                const cs = getComputedStyle(par);
                const fs = parseFloat(cs.fontSize), tebal = parseInt(cs.fontWeight) >= 600, miring = cs.fontStyle === 'italic';
                const warna = _rgb(cs.color) || [30, 41, 59];
                const baris = [];
                for (const m of s.matchAll(/\S+/g)) {
                    range.setStart(t, m.index); range.setEnd(t, m.index + m[0].length);
                    const b = range.getBoundingClientRect(); if (! b.width) continue;
                    const akhir = baris[baris.length - 1];
                    if (akhir && Math.abs(akhir.top - b.top) < fs * 0.5) { akhir.teks += ' ' + m[0]; akhir.r = b.right; }
                    else baris.push({ teks: m[0], l: b.left, r: b.right, top: b.top, bot: b.bottom });
                }
                pdf.setFont('helvetica', tebal && miring ? 'bolditalic' : tebal ? 'bold' : miring ? 'italic' : 'normal');
                pdf.setTextColor(...warna);
                baris.forEach(bs => {
                    let ukuran = fs * f; pdf.setFontSize(ukuran);
                    const lebar = (bs.r - bs.l) * f, ukur = pdf.getTextWidth(bs.teks);
                    if (ukur > lebar * 1.02) { ukuran *= lebar / ukur; pdf.setFontSize(ukuran); }
                    pdf.text(bs.teks, X((bs.l + bs.r) / 2), Y((bs.top + bs.bot) / 2), { align: 'center', baseline: 'middle' });
                });
            }
            pdf.save(name + '.pdf');
        } finally { pulihkan(); }
    });
}

// Ukuran area gulir = ukuran bagan yang tampak. Tanpa ini, transform scale menyisakan ruang
// kosong (zoom kecil) atau memotong sisi kiri (zoom besar), sehingga bagan masih bisa digeser melewati tepi.
const ocSizer = document.getElementById('ocSizer');
function ukurSizer() {
    if (ocWrap.style.overflow === 'visible') return;          // sedang ekspor: ukuran diatur siapkanCetak()
    const cs = getComputedStyle(ocWrap);
    const lebarArea = ocWrap.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
    ocView.style.minWidth = Math.max(0, lebarArea / scale) + 'px';   // bagan sempit tetap di tengah, tanpa gulir samping
    ocSizer.style.width  = (ocView.offsetWidth  * scale) + 'px';
    ocSizer.style.height = (ocView.offsetHeight * scale) + 'px';
}
new ResizeObserver(() => ukurSizer()).observe(ocView);
window.addEventListener('resize', ukurSizer);
function applyZoom() {
    ocView.style.transform = scale === 1 ? '' : `scale(${scale})`;
    ukurSizer();
    document.getElementById('zoomLabel').textContent = Math.round(scale * 100) + '%';
    if (typeof geserRuler === 'function') { geserRuler(); setTimeout(geserRuler, 250); }
}
// Zoom dengan titik tetap: titik di bawah kursor (atau tengah layar) tidak bergeser.
function setZoom(baru, cx, cy) {
    baru = Math.min(2.5, Math.max(0.15, Math.round(baru * 100) / 100));
    const w = ocWrap.getBoundingClientRect();
    if (cx === undefined) { cx = w.left + w.width / 2; cy = w.top + w.height / 2; }
    const r0 = ocView.getBoundingClientRect();
    const fx = (cx - r0.left) / r0.width, fy = (cy - r0.top) / r0.height;
    ocView.style.transition = 'none';
    scale = baru; applyZoom();
    const r1 = ocView.getBoundingClientRect();
    ocWrap.scrollLeft += (r1.left + fx * r1.width) - cx;
    ocWrap.scrollTop  += (r1.top  + fy * r1.height) - cy;
    requestAnimationFrame(() => { ocView.style.transition = ''; geserRuler(); });
}
function zoom(delta, cx, cy) { setZoom(scale + delta, cx, cy); }
function resetZoom() { setZoom(1); }

// Pas layar: seluruh bagan yang sedang tampak (atau fokus) muat lebar & tinggi area, di tengah.
function fitToView() {
    // Ukur kotak yang benar-benar tampak (bukan lebar tata letak), lalu muatkan & tengahkan.
    ocView.style.transition = 'none';
    scale = 1; applyZoom();
    const nodes = [...ocView.querySelectorAll('.oc-node')].filter(n => n.offsetParent !== null);
    if (! nodes.length) return;
    const v0 = ocView.getBoundingClientRect();
    let l = Infinity, r = -Infinity, b = -Infinity;
    nodes.forEach(n => { const q = n.getBoundingClientRect(); l = Math.min(l, q.left); r = Math.max(r, q.right); b = Math.max(b, q.bottom); });
    const W = r - l + 40, H = b - v0.top + 40;
    const wrapW = ocWrap.clientWidth - 200, wrapH = ocWrap.clientHeight - 40;
    let s = Math.min(1, wrapW / W);
    if (wrapH / H > 0.3) s = Math.min(s, wrapH / H);          // tinggi ikut dimuatkan bila tidak membuat terlalu kecil
    setZoomAt(Math.max(0.15, Math.floor(s * 100) / 100), (l + r) / 2 - v0.left, v0.width);
}
// Zoom lalu geser supaya titik-x tata letak (px dari kiri viewport pada skala 1) berada di tengah area.
function setZoomAt(s, xLayout, lebarLayout) {
    scale = s; applyZoom();
    requestAnimationFrame(() => {
        const v = ocView.getBoundingClientRect(), w = ocWrap.getBoundingClientRect();
        const xLayar = v.left + xLayout * (v.width / lebarLayout);
        ocWrap.scrollLeft += xLayar - (w.left + 168 + (w.width - 168) / 2);
        ocWrap.scrollTop = 0;
        ocView.style.transition = ''; geserRuler();
    });
}
window.addEventListener('load', () => requestAnimationFrame(() => { alignGrades(); fitToView(); }));

// ── Tampilkan: seluruh / satu divisi / satu dept (cabang lain disembunyikan, jalur ke atas tetap) ──
function fokus(v) {
    ocView.querySelectorAll('li.oc-sembunyi').forEach(li => li.classList.remove('oc-sembunyi'));
    if (v !== 'all') {
        const node = ocView.querySelector('[data-export="' + v + '"]');
        let li = node ? node.closest('li') : null;
        while (li && li.parentElement) {
            li.classList.remove('collapsed');
            [...li.parentElement.children].forEach(s => { if (s !== li && s.tagName === 'LI') s.classList.add('oc-sembunyi'); });
            li = li.parentElement.closest('li');
        }
        if (node) node.closest('li').querySelectorAll('li.collapsed').forEach(x => x.classList.remove('collapsed'));
    }
    alignGrades(); fitToView();
    if (document.getElementById('searchBox').value) cari();
}
document.getElementById('exportScope').addEventListener('change', e => fokus(e.target.value));

// ── Drag-to-pan (mouse) — klik biasa tetap bisa collapse node ─────────
let down = null, dragged = false;
ocWrap.addEventListener('mousedown', e => {
    if (e.button !== 0 || e.target.closest('button, input, a')) return;
    down = { x: e.clientX, y: e.clientY, sl: ocWrap.scrollLeft, st: ocWrap.scrollTop };
    dragged = false;
});
window.addEventListener('mousemove', e => {
    if (! down) return;
    const dx = e.clientX - down.x, dy = e.clientY - down.y;
    if (! dragged && Math.hypot(dx, dy) > 4) { dragged = true; ocWrap.classList.add('panning'); }
    if (dragged) { ocWrap.scrollLeft = down.sl - dx; ocWrap.scrollTop = down.st - dy; }
});
window.addEventListener('mouseup', () => {
    if (dragged) ocWrap.addEventListener('click', ev => ev.stopPropagation(), { capture: true, once: true });
    down = null; ocWrap.classList.remove('panning');
});

// ── Zoom: Ctrl/⌘ + scroll ────────────────────────────────────────────
ocWrap.addEventListener('wheel', e => {
    if (e.ctrlKey || e.metaKey) { e.preventDefault(); zoom(e.deltaY < 0 ? 0.08 : -0.08, e.clientX, e.clientY); }
}, { passive: false });

// ── Touch: 1 jari geser, 2 jari pinch-zoom ───────────────────────────
let tPan = null, pinch = null;
const dist = t => Math.hypot(t[0].clientX - t[1].clientX, t[0].clientY - t[1].clientY);
ocWrap.addEventListener('touchstart', e => {
    if (e.touches.length === 1) {
        const t = e.touches[0];
        if (t.target.closest('button, input, a')) return;
        tPan = { x: t.clientX, y: t.clientY, sl: ocWrap.scrollLeft, st: ocWrap.scrollTop };
    } else if (e.touches.length === 2) { pinch = { d: dist(e.touches), s: scale }; }
}, { passive: true });
ocWrap.addEventListener('touchmove', e => {
    if (e.touches.length === 2 && pinch) {
        e.preventDefault();
        scale = Math.min(2.5, Math.max(0.25, Math.round(pinch.s * dist(e.touches) / pinch.d * 100) / 100));
        applyZoom();
    } else if (e.touches.length === 1 && tPan) {
        const t = e.touches[0];
        ocWrap.scrollLeft = tPan.sl - (t.clientX - tPan.x);
        ocWrap.scrollTop  = tPan.st - (t.clientY - tPan.y);
    }
}, { passive: false });
ocWrap.addEventListener('touchend', e => { if (e.touches.length === 0) { tPan = null; pinch = null; } });

// ── Baris level G: semua jabatan selevel diratakan ke satu baris, G1 paling atas ──
// Satu warna (biru), berselang-seling per level: level ganjil berarsir, genap polos — batas jelas tanpa ramai.
// Selang-seling menurut urutan baris yang tampak (bukan nomor G), supaya tetap belang walau ada level kosong.
const BIRU = [59, 130, 246], pitaAlpha = i => (i % 2 ? 0 : .065);
const NAMA_LEVEL = {1:'Direktur Utama',2:'Direktur',3:'General Manager',4:'Deputy GM / Head',5:'Senior Manager',
    6:'Manager',7:'Asst Manager',8:'Supervisor / Koordinator',9:'Staff',10:'Non-Staff / Pelaksana'};
function topOf(el) { let y = 0; while (el && el !== ocView) { y += el.offsetTop; el = el.offsetParent; } return y; }
// Bawahan yang hampir tepat di bawah induknya (meleset ≤ 16px karena induk ditengahkan
// terhadap seluruh deretan bawahan) digeser supaya garisnya lurus; sambungan mendatar diperpanjang.
function luruskanGaris() {
    ocView.querySelectorAll('li[data-geser]').forEach(li => {
        li.style.left = ''; li.style.removeProperty('--ext-l'); li.style.removeProperty('--ext-r'); delete li.dataset.geser; });
    ocView.querySelectorAll('.oc-tree ul').forEach(ul => {
        if (ul.offsetParent === null) return;
        const induk = ul.parentElement.querySelector(':scope > .oc-node'); if (! induk) return;
        const r = induk.getBoundingClientRect(), px = r.left + r.width / 2;
        const anak = [...ul.children].filter(li => li.tagName === 'LI' && li.offsetParent !== null);
        let pilih = null, d = Infinity;
        anak.forEach(li => { const n = li.querySelector(':scope > .oc-node, :scope > .oc-pass'); if (! n) return;
            const b = n.getBoundingClientRect(), dx = px - (b.left + b.width / 2);
            if (Math.abs(dx) < Math.abs(d)) { d = dx; pilih = li; } });
        if (! pilih || Math.abs(d) < 0.5 || Math.abs(d) > 16 * scale) return;
        const geser = d / scale, i = anak.indexOf(pilih);
        pilih.style.position = 'relative'; pilih.style.left = geser + 'px'; pilih.dataset.geser = '1';
        if (geser < 0 && i < anak.length - 1) pilih.style.setProperty('--ext-r', -geser + 'px');
        if (geser > 0 && i > 0) pilih.style.setProperty('--ext-l', geser + 'px');
    });
}
function alignGrades() {
    luruskanGaris();
    ocView.querySelectorAll('.oc-gspace').forEach(s => s.remove());
    ocView.querySelectorAll('.oc-jab').forEach(n => { n.style.minHeight = ''; });
    const ruler = document.getElementById('ocRuler'); ruler.innerHTML = '';
    const rows = {};
    let bawahSebelum = -Infinity;           // tepi bawah baris level sebelumnya
    const JARAK_BARIS = 44;                 // jarak antar-baris level yang seragam
    for (let g = 1; g <= 10; g++) {
        const nodes = [...ocView.querySelectorAll('.oc-jab[data-grade="' + g + '"]')].filter(n => n.offsetParent !== null);
        if (! nodes.length) continue;
        // Semua jabatan sejajar dengan baris level G-nya; baris dibuat ringkas agar garis tetap pendek.
        const ratakan = nodes;
        if (! ratakan.length) continue;
        // Kotak yang punya bawahan (garis turun) disamakan tingginya per baris level → garis turun
        // sama panjang. Kotak tanpa bawahan tetap setinggi isinya (tidak dipanjangkan).
        const induk = ratakan.filter(n => n.classList.contains('has-children') && n.closest('li')?.querySelector(':scope > ul')?.offsetParent);
        const tinggiMaks = induk.length ? Math.max(...induk.map(n => n.offsetHeight)) : Math.max(...ratakan.map(n => n.offsetHeight));
        induk.forEach(n => { if (n.offsetHeight < tinggiMaks) n.style.minHeight = tinggiMaks + 'px'; });
        // Baris tidak boleh naik sejajar baris di atasnya (mis. G7 di samping kotak G6 yang kosong).
        const target = Math.max(...ratakan.map(topOf), bawahSebelum + JARAK_BARIS);
        ratakan.forEach(n => {
            const d = target - topOf(n);
            if (d > 1) { const s = document.createElement('div'); s.className = 'oc-gspace'; s.style.height = d + 'px'; n.before(s); }
        });
        rows[g] = target;
        // Baris berikutnya mulai di bawah kotak tertinggi baris ini (termasuk kotak tanpa bawahan),
        // jadi pita baris level menaungi seluruh kotaknya.
        bawahSebelum = target + Math.max(tinggiMaks, ...ratakan.map(n => n.offsetHeight));
    }
    // Pita baris terakhir berhenti tepat di bawah kotak terbawah (bukan sampai dasar area).
    const semuaKotak = [...ocView.querySelectorAll('.oc-jab')].filter(n => n.offsetParent !== null);
    const dasar = semuaKotak.length ? Math.max(...semuaKotak.map(n => topOf(n) + n.offsetHeight)) + 24 : ocView.scrollHeight;
    const urut = Object.entries(rows), tinggi = Math.min(ocView.scrollHeight, dasar);
    urut.forEach(([g, y], i) => {
        const r = document.createElement('div'); r.className = 'oc-row'; r.style.top = (y - 8) + 'px'; r.dataset.g = g;
        const bawah = i + 1 < urut.length ? urut[i + 1][1] - 8 : tinggi;
        r.style.height = Math.max(0, bawah - (y - 8)) + 'px';
        r.style.background = pitaAlpha(i) ? `rgba(${BIRU},calc(var(--oc-pita-k,1) * ${pitaAlpha(i)}))` : 'transparent'; r.dataset.i = i;
        ruler.appendChild(r);
    });
    geserRuler();
}
// Label level di kolom kiri: posisinya mengikuti garis baris (yang ikut zoom & scroll)
function geserRuler() {
    const box = document.getElementById('ocLevels'); if (! box) return;
    // Latar kartu bisa transparan (tema kaca) → cari warna padat pertama ke atas
    let bg = '', el = box.parentElement;
    while (el) {
        const c = getComputedStyle(el).backgroundColor, m = c.match(/rgba?\(([^)]+)\)/);
        const alpha = m ? (m[1].split(',')[3] ?? 1) * 1 : 0;
        if (alpha >= 0.95) { bg = c; break; }
        el = el.parentElement;
    }
    if (! bg) bg = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? '#0b1530' : '#ffffff';
    box.style.background = bg;
    const atas = box.getBoundingClientRect().top;
    box.innerHTML = '';
    // y = tepi atas pita baris level (label menempel di dalam pitanya, sejajar batas atasnya)
    const baris = [...document.querySelectorAll('#ocRuler .oc-row')].map(r => ({ g: r.dataset.g, y: r.getBoundingClientRect().top - atas + 6 }));
    // Baris berdempet saat diperkecil → label ringkas (kodenya saja) untuk semua, supaya tidak saling menimpa
    const rapat = baris.some((b, i) => i && b.y - baris[i - 1].y < 24);
    let akhir = -999;
    baris.forEach(({ g, y }, i) => {
        if (y < 0 || y > box.clientHeight) return;
        const l = document.createElement('div'); l.className = 'oc-lvl'; l.style.background = bg;
        if (rapat) { y = Math.max(y, akhir + 22); l.style.right = 'auto'; }
        l.style.top = y + 'px'; akhir = y;
        if (pitaAlpha(i)) l.style.background = `linear-gradient(rgba(${BIRU},.10), rgba(${BIRU},.10)), ${bg}`;
        l.innerHTML = '<b>G' + g + '</b>' + (rapat ? '' : NAMA_LEVEL[g]);
        box.appendChild(l);
    });
}
ocWrap.addEventListener('scroll', geserRuler, { passive: true });

function toggleNode(li) {
    li.classList.toggle('collapsed');
    const icon = li.querySelector(':scope > .oc-node .collapse-icon');
    if (icon) icon.className = li.classList.contains('collapsed')
        ? 'bi bi-chevron-right collapse-icon'
        : 'bi bi-chevron-down collapse-icon';
    alignGrades();
}

function expandAll() {
    document.querySelectorAll('.oc-tree li.collapsed').forEach(li => {
        li.classList.remove('collapsed');
        const icon = li.querySelector(':scope > .oc-node .collapse-icon');
        if (icon) icon.className = 'bi bi-chevron-down collapse-icon';
    });
    alignGrades();
}

function ikon(li) {
    const icon = li.querySelector(':scope > .oc-node .collapse-icon');
    if (icon) icon.className = li.classList.contains('collapsed') ? 'bi bi-chevron-right collapse-icon' : 'bi bi-chevron-down collapse-icon';
}
// Buka sampai: 'div' = sampai kotak divisi, 'dept' = sampai kotak departemen, 'semua' = seluruh jabatan
let tingkat = 'semua';
function bukaSampai(t) {
    tingkat = t;
    document.querySelectorAll('[data-buka]').forEach(b => b.classList.toggle('aktif', b.dataset.buka === t));
    document.querySelectorAll('.oc-tree li').forEach(li => {
        const n = li.querySelector(':scope > .oc-node');
        const tutup = n && li.querySelector(':scope > ul') && (
            (t === 'div'  && n.classList.contains('oc-div')) ||
            (t === 'dept' && n.classList.contains('oc-dept')));
        li.classList.toggle('collapsed', !! tutup);
        ikon(li);
    });
    alignGrades(); fitToView();
}
function collapseAll() { bukaSampai('div'); }

// ── Cari: sorot yang cocok, redupkan sisanya, lompat antar-hasil ──
let hasil = [], posisi = -1;
const kotakCari = document.getElementById('searchBox');
function cari() {
    const q = kotakCari.value.trim().toLowerCase();
    const tree = ocView.querySelector('.oc-tree');
    document.querySelectorAll('.oc-jab.oc-highlight, .oc-jab.oc-kini').forEach(n => n.classList.remove('oc-highlight', 'oc-kini'));
    document.querySelectorAll('.oc-emp.oc-cocok').forEach(n => n.classList.remove('oc-cocok'));
    hasil = []; posisi = -1;
    tree.classList.toggle('mencari', !! q);
    if (q) {
        document.querySelectorAll('.oc-jab').forEach(node => {
            if (! (node.dataset.search || '').includes(q) || node.closest('li.oc-sembunyi')) return;
            node.classList.add('oc-highlight'); hasil.push(node);
            node.querySelectorAll('.oc-emp').forEach(e => { if (e.textContent.toLowerCase().includes(q)) e.classList.add('oc-cocok'); });
            for (let li = node.closest('li'); li; li = li.parentElement?.closest('li')) { li.classList.remove('collapsed'); ikon(li); }
        });
        alignGrades();
    }
    document.getElementById('cariInfo').textContent = q ? (hasil.length ? '' : '0 hasil') : '';
    document.getElementById('cariPrev').disabled = document.getElementById('cariNext').disabled = hasil.length < 1;
    if (hasil.length) lompat(1);
}
function lompat(arah) {
    if (! hasil.length) return;
    hasil[posisi]?.classList.remove('oc-kini');
    posisi = (posisi + arah + hasil.length) % hasil.length;
    const n = hasil[posisi]; n.classList.add('oc-kini');
    document.getElementById('cariInfo').textContent = (posisi + 1) + ' / ' + hasil.length;
    if (scale < 0.6) setZoom(0.8);
    const w = ocWrap.getBoundingClientRect(), r = n.getBoundingClientRect();
    ocWrap.scrollTo({ left: ocWrap.scrollLeft + r.left + r.width / 2 - (w.left + 168 + (w.width - 168) / 2),
                      top:  ocWrap.scrollTop  + r.top  + r.height / 2 - (w.top + w.height / 2), behavior: 'smooth' });
    setTimeout(geserRuler, 400);
}
let tundaCari;
kotakCari.addEventListener('input', () => { clearTimeout(tundaCari); tundaCari = setTimeout(cari, 180); });
kotakCari.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); lompat(e.shiftKey ? -1 : 1); }
    if (e.key === 'Escape') { kotakCari.value = ''; cari(); kotakCari.blur(); }
});

// ── Layar penuh ──
function layarPenuh() {
    const box = document.getElementById('ocBox');
    if (document.fullscreenElement) document.exitFullscreen(); else box.requestFullscreen?.();
}
document.addEventListener('fullscreenchange', () => {
    const on = !! document.fullscreenElement;
    document.getElementById('btnFull').innerHTML = on ? '<i class="bi bi-fullscreen-exit"></i>Keluar' : '<i class="bi bi-arrows-fullscreen"></i>';
    setTimeout(() => { alignGrades(); fitToView(); }, 150);
});

// ── Pintasan keyboard (di luar kotak isian) ──
document.addEventListener('keydown', e => {
    if (e.target.closest('input, select, textarea') || e.ctrlKey || e.metaKey || e.altKey) return;
    if (e.key === '+' || e.key === '=') { e.preventDefault(); zoom(0.1); }
    else if (e.key === '-' || e.key === '_') { e.preventDefault(); zoom(-0.1); }
    else if (e.key === '0') { e.preventDefault(); setZoom(1); }
    else if (e.key === 'f' || e.key === 'F') { e.preventDefault(); fitToView(); }
    else if (e.key === '/') { e.preventDefault(); kotakCari.focus(); kotakCari.select(); }
});
</script>
<?= $this->endSection() ?>

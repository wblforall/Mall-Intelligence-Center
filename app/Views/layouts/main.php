<!DOCTYPE html>
<?php
// Tema: dark | light | executive. Executive = tema terang + kulit kaca & foto kawasan (gaya Dashboard Direksi).
$_tema     = (string) (session('user_theme') ?? 'dark');
$_temaDasar = in_array($_tema, ['light', 'executive'], true) ? 'light' : 'dark';   // 'auto' → ditentukan skrip di awal head
?>
<html lang="id" data-bs-theme="<?= $_temaDasar ?>" data-theme="<?= $_temaDasar ?>"<?= $_tema === 'executive' ? ' data-skin="executive"' : '' ?>>
<head>
<?php if ($_tema === 'auto'): ?>
<script>/* Tema Otomatis: ikuti pengaturan terang/gelap perangkat, sebelum halaman dilukis */
(function () { var d = document.documentElement, m = window.matchMedia('(prefers-color-scheme: light)');
  function pasang() { var t = m.matches ? 'light' : 'dark'; d.setAttribute('data-theme', t); d.setAttribute('data-bs-theme', t); }
  pasang(); if (m.addEventListener) m.addEventListener('change', pasang); })();</script>
<?php endif; ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'One WBL ERP' ?></title>
<link rel="icon" type="image/png" href="<?= base_url('img/onewbl-mark-64.png') ?>">
<!-- ── PWA ── -->
<link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">
<meta name="theme-color" content="#091528">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="One WBL ERP">
<link rel="apple-touch-icon" href="<?= base_url('img/onewbl-apple-touch-icon.png') ?>">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= base_url('css/theme.css') ?>?v=<?= @filemtime(FCPATH.'css/theme.css') ?: 1 ?>" rel="stylesheet">
<link href="<?= base_url('css/sidebar-nav.css') ?>?v=<?= @filemtime(FCPATH.'css/sidebar-nav.css') ?: 1 ?>" rel="stylesheet">
<?php if ($_tema === 'executive'): ?>
<!-- Peta otomatis aksen oranye Neo → navy (scripts/petakan_neo_ke_wbl.py); aturan WBL tulisan tangan di bawahnya menang. -->
<link href="<?= base_url('css/skin-executive-peta.css') ?>?v=<?= @filemtime(FCPATH.'css/skin-executive-peta.css') ?: 1 ?>" rel="stylesheet">
<link href="<?= base_url('css/skin-executive.css') ?>?v=<?= @filemtime(FCPATH.'css/skin-executive.css') ?: 1 ?>" rel="stylesheet">
<?php endif; ?>
<style>
body { min-height: 100vh; }

.main-content { min-height: 100vh; position: relative; }   /* margin-left sidebar: public/css/sidebar-nav.css */
.topbar { padding: .6rem 1.5rem; position: sticky; top: 0; z-index: 999; }
/* Bar atas melayang (selaras sidebar melayang): berjarak dari tepi, sudut bulat, garis di keempat sisi */
.topbar { top: 12px; margin: 12px 1.5rem 0; padding: .55rem .7rem .55rem .8rem; border-radius: 20px;
          border: 1px solid var(--tb-line) !important; box-shadow: 0 10px 30px -18px rgba(2,8,20,.55) !important; }
[data-theme="light"] .topbar { box-shadow: 0 10px 30px -20px rgba(15,23,42,.35) !important; }
@media (max-width: 991.98px) { .topbar { margin: 8px 8px 0; top: 8px; } }
.tb-tema { width: 384px; max-width: calc(100vw - 24px); padding: 14px; border-radius: 18px; }
.tb-tema-h { display: flex; flex-direction: column; gap: 2px; margin: 0 2px 12px; }
.tb-tema-h b { font-size: .9rem; color: var(--txt); }
.tb-tema-h small { font-size: .74rem; color: var(--txt-muted); line-height: 1.35; }
.tb-tema-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.tb-tema-card { position: relative; width: 100%; display: flex; flex-direction: column; gap: 8px; padding: 8px; border-radius: 14px;
    border: 1.5px solid var(--tb-line, rgba(140,180,255,.16)); background: color-mix(in srgb, var(--txt) 4%, transparent); color: var(--txt);
    transition: border-color .25s, transform .3s cubic-bezier(.22,1,.36,1), box-shadow .3s; }
.tb-tema-card:hover { transform: translateY(-2px); border-color: rgba(242,193,78,.55); box-shadow: 0 10px 22px -14px rgba(0,0,0,.5); }
.tb-tema-card.on { border-color: #f2c14e; box-shadow: 0 0 0 3px rgba(242,193,78,.18); }
.tb-tema-card:focus-visible { outline: 2px solid #f2c14e; outline-offset: 2px; }
.tb-tema-nm { display: flex; align-items: center; justify-content: center; gap: 6px; font-size: .8rem; font-weight: 600; }
.tb-tema-ok { position: absolute; top: -7px; right: -7px; width: 24px; height: 24px; border-radius: 50%; display: grid; place-items: center;
    background: #f2c14e; color: #0a1534; font-size: .85rem; box-shadow: 0 4px 10px rgba(0,0,0,.25); animation: tbPop .35s cubic-bezier(.34,1.56,.64,1); }
/* pratinjau mini */
.tb-prev { position: relative; display: block; aspect-ratio: 16 / 10; border-radius: 9px; overflow: hidden; border: 1px solid rgba(127,140,170,.25); }
.tb-prev i { position: absolute; display: block; font-style: normal; }
.tb-prev .pv-side { left: 6%; top: 8%; bottom: 8%; width: 18%; border-radius: 6px; }
.tb-prev .pv-side i { position: static; height: 4px; margin: 18% 14% 0; border-radius: 2px; }
.tb-prev .pv-side i:first-child { margin-top: 30%; }
.tb-prev .pv-hero { left: 29%; right: 6%; top: 8%; height: 24%; border-radius: 5px; }
.tb-prev .pv-card { top: 38%; height: 30%; border-radius: 5px; }
.tb-prev .pv-card.a { left: 29%; width: 31%; } .tb-prev .pv-card.b { left: 63%; right: 6%; }
.tb-prev .pv-bar { left: 29%; right: 6%; bottom: 10%; height: 12%; border-radius: 4px; }
.tb-prev-dark { background: #0a1534; } .tb-prev-dark .pv-side { background: #071230; } .tb-prev-dark .pv-side i { background: rgba(159,196,255,.35); }
.tb-prev-dark .pv-side i:first-child { background: #f2c14e; } .tb-prev-dark .pv-hero { background: #13254f; }
.tb-prev-dark .pv-card { background: #12224a; } .tb-prev-dark .pv-bar { background: linear-gradient(90deg, #2b6fd6 55%, #1a2c57 55%); }
.tb-prev-light { background: #f3f1ec; } .tb-prev-light .pv-side { background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.08); } .tb-prev-light .pv-side i { background: #e5e1da; }
.tb-prev-light .pv-side i:first-child { background: #f59e0b; } .tb-prev-light .pv-hero { background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
.tb-prev-light .pv-card { background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.08); } .tb-prev-light .pv-bar { background: linear-gradient(90deg, #f97316 45%, #ece7df 45%); }
.tb-prev-executive { background: linear-gradient(rgba(244,245,248,.45), rgba(244,245,248,.7)), url("<?= base_url('img/latar-bsb.jpg') ?>") center 40% / cover; }
.tb-prev-executive .pv-side { background: rgba(255,255,255,.72); } .tb-prev-executive .pv-side i { background: rgba(10,42,110,.18); }
.tb-prev-executive .pv-side i:first-child { background: #0A2A6E; } .tb-prev-executive .pv-hero { background: linear-gradient(135deg, #0A2A6E, #1F4E8C); }
.tb-prev-executive .pv-card { background: rgba(255,255,255,.9); } .tb-prev-executive .pv-bar { background: linear-gradient(90deg, #E0A000 40%, rgba(255,255,255,.85) 40%); }
.tb-prev-auto { background: #f3f1ec; }
.tb-prev-auto .pv-split { inset: 0; background: #0a1534; clip-path: polygon(62% 0, 100% 0, 100% 100%, 38% 100%); }
.tb-prev-auto .pv-ico { left: 50%; top: 50%; transform: translate(-50%, -50%); font-size: 1.5rem; color: #f2c14e; text-shadow: 0 1px 6px rgba(0,0,0,.35); }

/* ── Animasi halus tombol topbar ── */
.tb-btn, .tb-user { transition: transform .3s cubic-bezier(.22,1,.36,1), box-shadow .3s ease, border-color .25s, color .25s, background .25s; }
.tb-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px -12px rgba(242,193,78,.6); }
.tb-user:hover { transform: translateY(-1px); box-shadow: 0 10px 22px -14px rgba(242,193,78,.55); }
.tb-btn:active, .tb-user:active { transform: translateY(0) scale(.95); transition-duration: .12s; }
.tb-btn i, .tb-avatar, .tb-user::after { transition: transform .45s cubic-bezier(.22,1,.36,1), box-shadow .3s; }
#notifBell:hover i { animation: tbRing .9s cubic-bezier(.36,.07,.19,.97); transform-origin: 50% 8%; }
.tb-btn-tema:hover i { transform: rotate(-22deg) scale(1.08); }
.tb-btn-tema[aria-expanded="true"] i { transform: rotate(-22deg); }
.sb-toggle:hover i { transform: scaleX(-1); }
.tb-user:hover .tb-avatar { box-shadow: 0 0 0 3px rgba(242,193,78,.28); transform: scale(1.04); }
.tb-user[aria-expanded="true"]::after { transform: rotate(180deg); }
.topbar .dropdown-menu.show { animation: tbDrop .18s cubic-bezier(.22,1,.36,1); transform-origin: top right; }
/* pakai properti translate/scale terpisah, BUKAN transform: transform dipakai Popper (Bootstrap) untuk posisi menu → menu sempat lompat */
@keyframes tbDrop { from { opacity: 0; scale: .97; } to { opacity: 1; scale: 1; } }
@keyframes tbRing { 0%,100% { transform: rotate(0); } 15% { transform: rotate(14deg); } 30% { transform: rotate(-12deg); } 45% { transform: rotate(9deg); } 60% { transform: rotate(-6deg); } 75% { transform: rotate(3deg); } }
@keyframes tbPop { from { transform: scale(.4); opacity: 0; } to { transform: scale(1); opacity: 1; } }
@media (prefers-reduced-motion: reduce) {
    .tb-btn, .tb-user, .tb-btn i, .tb-avatar, .tb-tema-card, .topbar .dropdown-menu.show, .tb-tema-ok { animation: none !important; transition: none !important; transform: none !important; }
}
/* ── Tombol topbar (One WBL ERP) ── */
.topbar { --tb-bg: rgba(255,255,255,.04); --tb-line: rgba(140,180,255,.16); }
[data-theme="light"] .topbar { --tb-bg: #fff; --tb-line: rgba(15,23,42,.12); }
.tb-btn { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; padding: 0;
          border-radius: 12px; border: 1px solid var(--tb-line); background: var(--tb-bg); color: var(--txt); font-size: 1.05rem;
          transition: border-color .15s, color .15s, background .15s; }
.tb-btn:hover, .tb-btn[aria-expanded="true"] { border-color: rgba(242,193,78,.55); color: #f2c14e; }
[data-theme="light"] .tb-btn:hover { color: #a16207; }
.tb-btn:focus-visible, .tb-user:focus-visible { outline: 2px solid #f2c14e; outline-offset: 2px; }
.tb-btn #notifBadge { font-size: .6rem; }
.tb-user { display: inline-flex; align-items: center; gap: .6rem; height: 44px; padding: 0 .8rem 0 .3rem; border-radius: 999px;
           border: 1px solid var(--tb-line); background: var(--tb-bg); color: var(--txt); transition: border-color .15s; }
.tb-user:hover, .tb-user[aria-expanded="true"] { border-color: rgba(242,193,78,.55); }
.tb-user::after { margin-left: .15rem; opacity: .6; }
.tb-avatar { flex: none; width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center;
             background: linear-gradient(135deg, #f6d47a, #e2a92b); color: #0a1534; font-weight: 800; font-size: .86rem; }
.tb-user-txt { flex-direction: column; align-items: flex-start; line-height: 1.15; text-align: left; }
.tb-user-txt b { font-size: .84rem; font-weight: 700; max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tb-user-txt small { font-size: .68rem; color: var(--txt-muted); }
.page-content { padding: 1.5rem; }
/* Pesan galat/peringatan tetap terlihat walau halaman diarahkan ke jangkar (#program-…) di bawahnya. */
.page-content > .alert-danger.flash-pin  { background: linear-gradient(rgba(220,53,69,.14), rgba(220,53,69,.14)) #fff !important; }
.page-content > .alert-warning.flash-pin { background: linear-gradient(rgba(255,193,7,.16), rgba(255,193,7,.16)) #fff !important; }
[data-theme="dark"] .page-content > .alert.flash-pin { background-color: #131d38 !important; }
.page-content > .alert.flash-pin { position: sticky; top: var(--flash-top, 3.9rem); z-index: 990; box-shadow: 0 4px 14px rgba(0,0,0,.15); -webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px); }

/* ── KPI cards (always colored) ── */
.kpi-card { border-radius: .75rem; padding: 1.25rem; color: #fff; }
.kpi-card .kpi-label  { font-size: .75rem; opacity: .9; font-weight: 500; }
.kpi-card .kpi-value  { font-size: 1.75rem; font-weight: 700; line-height: 1; }
.kpi-card .kpi-target { font-size: .7rem; opacity: .8; }

/* ── Table sizing ── */
.table th { font-size: .78rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
.table td { font-size: .875rem; vertical-align: middle; }

/* ══ STANDAR ANIMASI MIC (rincian: docs/ANIMASI.md) ═══════════════════════
   1. Masuk halaman: SATU animasi untuk semua halaman, otomatis, tanpa kelas/JS.
      Anak langsung .page-content (dan anak langsung wrapper .page-ev* kecuali
      .ev-head, supaya kepala event diam saat pindah tab) fade + naik 8px,
      .35s ease-out, sekali saat muat. fill-mode "backwards": setelah selesai
      efek dilepas (tak ada opacity:0 permanen / containing block), dan bila
      CSS animasi gagal konten tetap tampil.
   2. .fade-up / .anim-fade-up (warisan, ~41 view) DINETRALKAN: tanpa gerak
      sendiri & tanpa delay berjenjang; yang bergerak hanya animasi standar #1.
   3. Count-up angka: TIDAK ada di halaman operasional/laporan. Hanya Dashboard.
   4. Hover 0.15-0.2s ease; buka-tutup 0.2-0.25s; modal = Bootstrap bawaan.
   5. prefers-reduced-motion & cetak: semua animasi/transisi dimatikan. */
@keyframes micPageIn {
    from { opacity: 0; transform: translateY(8px); }
    to   { opacity: 1; transform: none; }
}
@keyframes fadeUp { /* nama lama dipertahankan agar view lama yang memanggilnya tetap valid */
    from { opacity: 0; transform: translateY(8px); }
    to   { opacity: 1; transform: none; }
}
.page-content > :not([class*="page-ev"]):not(.fade):not(.collapse):not(.modal):not(.offcanvas):not(.toast-container):not(script):not(style),
.page-content > [class*="page-ev"] > :not(.ev-head):not(.fade):not(.collapse):not(.modal):not(.offcanvas):not(.toast-container):not(.ev-cmpbar):not(script):not(style) {
    animation: var(--mic-in, micPageIn .35s ease-out backwards) !important;
    animation-delay: 0s !important;
}
.fade-up, .anim-fade-up, .anim-fade-in, .hr-up { opacity: 1; animation: none; }
@media (prefers-reduced-motion: reduce) {
    :root { --mic-in: none; }
    *, *::before, *::after {
        animation-duration: .001ms !important; animation-delay: 0s !important; animation-iteration-count: 1 !important;
        transition-duration: .001ms !important; transition-delay: 0s !important; scroll-behavior: auto !important;
    }
    .spinner-border, .spinner-grow { animation-duration: .75s !important; animation-iteration-count: infinite !important; }
}
@media print { :root { --mic-in: none; } *, *::before, *::after { animation: none !important; transition: none !important; } }
</style>
<?= $this->renderSection('styles') ?>
<script>try { if (localStorage.getItem('micSidebarMini') === '1') document.documentElement.classList.add('sb-mini'); } catch (e) {}</script>
<?php
// Sambutan setelah login (flash show_greeting dari Auth): layar penuh yang sekaligus jadi transisi masuk.
$_sambut = (bool) session()->getFlashdata('show_greeting');
if ($_sambut) {
    $_jam = (int) date('G');   // zona waktu aplikasi = Asia/Makassar (WITA)
    $_waktu = $_jam < 5 ? 'malam' : ($_jam < 11 ? 'pagi' : ($_jam < 15 ? 'siang' : ($_jam < 18 ? 'sore' : 'malam')));
    // Nama LENGKAP (dari data karyawan bila tertaut). Huruf kapital dirapikan hanya bila semuanya kecil/besar.
    $_nama  = trim((string) (session('user_fullname') ?: session('user_name')));
    if ($_nama === mb_strtolower($_nama) || $_nama === mb_strtoupper($_nama)) { $_nama = mb_convert_case($_nama, MB_CASE_TITLE, 'UTF-8'); }
    $_namaPanjang = mb_strlen($_nama) > 18;
    $_hari  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'][(int) date('w')];
    $_bln   = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][(int) date('n') - 1];
}
?>
<script>/* Transisi dari halaman Login: tanda dipasang saat tombol Login diklik, dipakai sekali di halaman pertama setelah login */
(function () { var d = document.documentElement, gerak = true;
  try { gerak = !matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) {}
  try { if (sessionStorage.getItem('oneLoginTransit') === '1') { sessionStorage.removeItem('oneLoginTransit'); if (gerak) d.classList.add('trans-masuk'); } } catch (e) {}
  <?php if ($_sambut): ?>if (gerak) d.classList.add('trans-masuk', 'ada-sambut');<?php endif; ?>
})();</script>
<style>
/* ══ Transisi masuk aplikasi ══════════════════════════════════════════════════════════
   Isi halaman ditahan (paused) sampai <html> diberi kelas .buka — dipicu saat tirai/sambutan
   selesai, jadi tidak pernah ada dua animasi yang bertabrakan. Hanya opacity/transform (mulus). */
html.trans-masuk #sidebar   { animation: masukKiri .9s cubic-bezier(.22,1,.36,1) backwards; }
html.trans-masuk .topbar    { animation: masukAtas .8s .08s cubic-bezier(.22,1,.36,1) backwards; }
html.trans-masuk .page-content { animation: masukPudar .5s .1s ease backwards; }   /* opacity saja: tak mengurung modal */
html.trans-masuk .page-content > :not(.modal) { animation: masukNaik .9s cubic-bezier(.22,1,.36,1) backwards; }
html.trans-masuk .page-content > :nth-child(2) { animation-delay: .16s; }
html.trans-masuk .page-content > :nth-child(3) { animation-delay: .22s; }
html.trans-masuk .page-content > :nth-child(n+4) { animation-delay: .28s; }
html.trans-masuk:not(.buka) #sidebar, html.trans-masuk:not(.buka) .topbar,
html.trans-masuk:not(.buka) .page-content, html.trans-masuk:not(.buka) .page-content > * { animation-play-state: paused; }
@keyframes masukPudar { from { opacity: 0; } to { opacity: 1; } }
@keyframes masukKiri { from { opacity: 0; transform: translateX(-28px); } to { opacity: 1; transform: none; } }
@keyframes masukAtas { from { opacity: 0; transform: translateY(-18px); } to { opacity: 1; transform: none; } }
@keyframes masukNaik { from { opacity: 0; transform: translateY(28px); } to { opacity: 1; transform: none; } }

/* Tirai logo (tanpa sambutan) */
.trans-tirai, .sambut { display: none; }
html.trans-masuk:not(.ada-sambut) .trans-tirai {
    display: grid; place-items: center; position: fixed; inset: 0; z-index: 10000; pointer-events: none;
    background: radial-gradient(60% 50% at 50% 45%, #0d265c 0%, #071230 55%, #030817 100%);
    animation: layarPergi .7s .75s cubic-bezier(.65,0,.35,1) forwards;
}
.trans-tirai img { width: min(300px, 60vw); height: auto; animation: logoMasuk .7s cubic-bezier(.22,1,.36,1) both; }
@keyframes logoMasuk { from { opacity: 0; transform: scale(.94); } to { opacity: 1; transform: none; } }
@keyframes layarPergi { to { opacity: 0; visibility: hidden; } }

/* ══ Sambutan ══ */
html.ada-sambut .sambut {
    display: grid; place-items: center; position: fixed; inset: 0; z-index: 10000; overflow: hidden; cursor: pointer;
    color: #fff; text-align: center; padding: 1.5rem;
    background: radial-gradient(70% 60% at 50% 110%, var(--s-glow) 0%, transparent 60%),
                radial-gradient(60% 50% at 50% 40%, #0d265c 0%, #071230 55%, #030817 100%);
    transition: opacity .8s cubic-bezier(.65,0,.35,1), visibility 0s .8s;
}
html.ada-sambut.buka .sambut { opacity: 0; visibility: hidden; pointer-events: none; }
html.ada-sambut.buka .sambut-isi { transform: scale(1.04); opacity: 0; }
.sambut[data-waktu="pagi"]  { --s-glow: rgba(245,158,11,.38); --s-aksen: #fbbf24; }
.sambut[data-waktu="siang"] { --s-glow: rgba(56,189,248,.34); --s-aksen: #7dd3fc; }
.sambut[data-waktu="sore"]  { --s-glow: rgba(236,72,153,.32); --s-aksen: #f9a8d4; }
.sambut[data-waktu="malam"] { --s-glow: rgba(99,102,241,.30); --s-aksen: #f2c14e; }
.sambut-isi { display: grid; justify-items: center; gap: .35rem; max-width: 640px; transition: transform .8s cubic-bezier(.65,0,.35,1), opacity .6s ease; }
.sambut-isi > * { opacity: 0; animation: sNaik .8s cubic-bezier(.22,1,.36,1) forwards; }
.sambut-logo  { width: 150px; height: auto; margin-bottom: 1.6rem; animation-delay: .05s !important; }
.sambut-langit{ position: relative; width: 92px; height: 92px; margin-bottom: 1.1rem; animation-delay: .2s !important; }
.sambut-salam { font-size: clamp(1.05rem, 2.2vw, 1.35rem); font-weight: 500; color: rgba(226,234,250,.82); animation-delay: .4s !important; }
.sambut-nama  { font-size: clamp(2.4rem, 6.5vw, 4rem); font-weight: 800; letter-spacing: -.03em; line-height: 1.05; animation-delay: .52s !important;
    background: linear-gradient(100deg, #fff 30%, var(--s-aksen)); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; padding: 0 .06em .08em; }
.sambut-nama.panjang { font-size: clamp(1.55rem, 4.8vw, 2.9rem); line-height: 1.12; text-wrap: balance; overflow-wrap: anywhere; }
.sambut-isi { width: min(640px, 100%); }
.sambut-pesan { min-height: 2.4rem; margin-top: .9rem; display: inline-flex; align-items: center; gap: .55rem; padding: .55rem 1.1rem; border-radius: 999px;
    font-size: .95rem; color: #e2eafa; background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.13); animation-delay: .75s !important; }
.sambut-pesan:empty { visibility: hidden; }
.sambut-tgl   { margin-top: 1.1rem; font-size: .8rem; letter-spacing: .14em; text-transform: uppercase; color: rgba(226,234,250,.55); animation-delay: .85s !important; }
.sambut-bar   { position: absolute; left: 50%; bottom: 2.2rem; width: 160px; height: 3px; margin-left: -80px; border-radius: 3px; background: rgba(255,255,255,.1); overflow: hidden; }
.sambut-bar i { display: block; height: 100%; transform-origin: left; transform: scaleX(0); background: linear-gradient(90deg, #3d8bff, var(--s-aksen)); animation: sBar 3.4s linear .2s forwards; }
.sambut-lewati{ position: absolute; left: 0; right: 0; bottom: .9rem; text-align: center; font-size: .72rem; color: rgba(226,234,250,.45); }
@keyframes sNaik { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
@keyframes sBar  { to { transform: scaleX(1); } }
/* langit sesuai waktu: bulan + bintang (malam) atau matahari (pagi/siang/sore) */
.l-bulan { position: absolute; inset: 10px; border-radius: 50%; box-shadow: inset -18px 8px 0 0 #f6d47a; filter: drop-shadow(0 0 18px rgba(246,212,122,.55)); animation: sAyun 6s ease-in-out infinite; }
.l-bintang { position: absolute; width: 4px; height: 4px; border-radius: 50%; background: #fff; box-shadow: 0 0 6px 1px rgba(255,255,255,.8); animation: sKelip 2.4s ease-in-out infinite; }
.l-matahari { position: absolute; inset: 22px; border-radius: 50%; background: radial-gradient(circle at 40% 35%, #fff7d6, var(--s-aksen) 60%, #f59e0b); box-shadow: 0 0 40px 8px color-mix(in srgb, var(--s-aksen) 55%, transparent); }
.l-sinar { position: absolute; inset: 0; border-radius: 50%; background: repeating-conic-gradient(color-mix(in srgb, var(--s-aksen) 70%, transparent) 0 6deg, transparent 6deg 30deg);
    -webkit-mask: radial-gradient(circle, transparent 42%, #000 44%, #000 60%, transparent 62%); mask: radial-gradient(circle, transparent 42%, #000 44%, #000 60%, transparent 62%); animation: sPutar 18s linear infinite; }
.sambut[data-waktu="sore"] .l-matahari, .sambut[data-waktu="pagi"] .l-matahari { inset: 30px 22px 14px; }
@keyframes sAyun  { 0%,100% { transform: rotate(-6deg); } 50% { transform: rotate(6deg); } }
@keyframes sKelip { 0%,100% { opacity: .25; transform: scale(.7); } 50% { opacity: 1; transform: scale(1); } }
@keyframes sPutar { to { transform: rotate(360deg); } }
@media (prefers-reduced-motion: reduce) { .sambut *, .trans-tirai * { animation-duration: .01s !important; animation-delay: 0s !important; } }
</style>
</head>
<body>
<div class="trans-tirai" aria-hidden="true"><img src="<?= base_url('img/onewbl-logo-lg.webp') ?>" alt=""></div>
<?php if ($_sambut): ?>
<div class="sambut" data-waktu="<?= $_waktu ?>" role="dialog" aria-label="Sambutan">
    <div class="sambut-isi">
        <img class="sambut-logo" src="<?= base_url('img/onewbl-logo-lg.webp') ?>" alt="One WBL ERP">
        <div class="sambut-langit" aria-hidden="true">
            <?php if ($_waktu === 'malam'): ?>
            <span class="l-bulan"></span>
            <i class="l-bintang" style="left:2px;top:12px;animation-delay:.2s"></i>
            <i class="l-bintang" style="right:0;top:4px;animation-delay:1.1s"></i>
            <i class="l-bintang" style="right:6px;bottom:10px;animation-delay:.6s;width:3px;height:3px"></i>
            <?php else: ?>
            <span class="l-sinar"></span><span class="l-matahari"></span>
            <?php endif; ?>
        </div>
        <div class="sambut-salam">Selamat <?= $_waktu ?>,</div>
        <div class="sambut-nama<?= $_namaPanjang ? ' panjang' : '' ?>"><?= esc($_nama) ?></div>
        <div class="sambut-pesan" id="sambutPesan"></div>
        <div class="sambut-tgl"><?= $_hari . ', ' . (int) date('j') . ' ' . $_bln . ' ' . date('Y') ?></div>
    </div>
    <div class="sambut-bar"><i></i></div>
    <div class="sambut-lewati">Klik untuk lanjut</div>
</div>
<?php endif; ?>
<script>
/* Kapan isi halaman boleh masuk: tirai biasa 0,75 dtk; sambutan 3,6 dtk atau saat diklik/tombol ditekan */
(function () {
    var d = document.documentElement;
    if (!d.classList.contains('trans-masuk')) return;
    var sudah = false;
    function buka() { if (sudah) return; sudah = true; d.classList.add('buka');
        setTimeout(function () { d.classList.remove('trans-masuk', 'ada-sambut', 'buka'); var s = document.querySelector('.sambut'); if (s) s.remove(); }, 2200); }
    if (!d.classList.contains('ada-sambut')) { setTimeout(buka, 800); return; }
    setTimeout(buka, 3600);
    document.querySelector('.sambut').addEventListener('click', buka);
    document.addEventListener('keydown', buka, { once: true });
    <?php if ($_sambut): ?>
    // Pesan cuaca Balikpapan (Open-Meteo, maks 1,5 dtk); bila gagal pakai pesan umum
    var waktu = <?= json_encode($_waktu) ?>, el = document.getElementById('sambutPesan');
    function pesanCuaca(c, t) { t = Math.round(t);
        if (c === 0) return ['bi-sun', 'Cerah ' + t + '°C di Balikpapan — semangat!'];
        if (c <= 3)  return ['bi-cloud-sun', 'Berawan ' + t + '°C, semangat tetap cerah'];
        if (c <= 48) return ['bi-cloud-fog2', 'Berkabut ' + t + '°C, hati-hati di jalan'];
        if (c <= 55) return ['bi-cloud-drizzle', 'Gerimis ' + t + '°C, pas kerja sambil ngopi'];
        if (c <= 82) return ['bi-cloud-rain-heavy', 'Hujan ' + t + '°C, aman kerja di dalam ya'];
        if (c >= 95) return ['bi-cloud-lightning-rain', 'Ada petir ' + t + '°C di luar, stay safe'];
        return ['bi-thermometer-half', t + '°C di Balikpapan hari ini'];
    }
    var umum = { pagi: 'Awali hari dengan yang terbaik', siang: 'Tetap fokus, hari masih panjang', sore: 'Sedikit lagi, tuntaskan dengan baik', malam: 'Terima kasih sudah bekerja keras hari ini' };
    function tulis(ikon, teks) { el.innerHTML = '<i class="bi ' + ikon + '"></i>'; el.appendChild(document.createTextNode(teks)); }
    var selesai = false;
    var batas = setTimeout(function () { if (!selesai) { selesai = true; tulis('bi-stars', umum[waktu]); } }, 1500);
    fetch('https://api.open-meteo.com/v1/forecast?latitude=-1.2654&longitude=116.8312&current=weathercode,temperature_2m&timezone=Asia%2FMakassar')
        .then(function (r) { return r.json(); })
        .then(function (j) { if (selesai || !j || !j.current) return; selesai = true; clearTimeout(batas); var p = pesanCuaca(j.current.weathercode, j.current.temperature_2m); tulis(p[0], p[1]); })
        .catch(function () {});
    <?php endif; ?>
})();
</script>

<?php $currentUser = session()->get('user_name') ?? ''; $currentRole = session()->get('user_role') ?? ''; ?>

<div class="sidebar" id="sidebar" data-uid="<?= (int) session()->get('user_id') ?>" aria-label="Navigasi utama">

    <!-- Brand -->
    <div class="sb-brand d-flex align-items-center gap-2">
        <img class="sb-logo-full" src="<?= base_url('img/onewbl-logo.png') ?>" alt="One WBL ERP" width="188" height="84">
        <img class="sb-logo-mark" src="<?= base_url('img/onewbl-mark.png') ?>?v=<?= @filemtime(FCPATH . 'img/onewbl-mark.png') ?>" alt="One WBL ERP" width="40" height="40">
    </div>

    <!-- Cari menu (Ctrl+K atau /) -->
    <div class="sb-search" role="search">
        <button type="button" class="sb-search-btn" id="sbSearchBtn" aria-label="Cari menu" data-tip="Cari menu (Ctrl+K)"><i class="bi bi-search"></i></button>
        <input type="search" id="sbSearchInput" class="sb-search-input" placeholder="Cari menu…" autocomplete="off" spellcheck="false"
               aria-label="Cari menu (Ctrl+K atau /)" aria-controls="sbNav">
        <kbd class="sb-kbd" aria-hidden="true">Ctrl K</kbd>
        <button type="button" class="sb-clear" id="sbSearchClear" aria-label="Bersihkan pencarian" hidden><i class="bi bi-x-lg"></i></button>
    </div>

    <!-- Nav -->
    <nav class="nav-section" id="sbNav" aria-label="Menu">

        <?php
        // Aturan yang sama dengan canViewMenu()/canEditMenu(): MenuAccess::allowed().
        $_navIsAdmin   = session()->get('role_is_admin') || session()->get('user_role') === 'admin';
        $_navUserMenus = session()->get('user_menus');
        $_navDeptMenus = session()->get('dept_menus');
        $navCanView = fn (string $key): bool => \App\Libraries\MenuAccess::allowed((bool) $_navIsAdmin, $_navUserMenus, $_navDeptMenus, $key, 'can_view');
        $navCanEdit = fn (string $key): bool => \App\Libraries\MenuAccess::allowed((bool) $_navIsAdmin, $_navUserMenus, $_navDeptMenus, $key, 'can_edit');
        // Inputter traffic-only (mis. Security: can_edit tanpa can_view) tidak punya akses dashboard.
        $_inputOnly = ! $_navIsAdmin && ! $navCanView('traffic') && $navCanEdit('traffic');
        if (! $_inputOnly):
        ?>
        <div class="nav-label">Main</div>
        <a href="<?= base_url('/') ?>" class="nav-link <?= uri_string() === '' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>
        <?php $_apprBadge = badge_persetujuan(); // di-cache session 5 menit ?>
        <a href="<?= base_url('persetujuan') ?>" class="nav-link <?= str_starts_with(uri_string(), 'persetujuan') ? 'active' : '' ?>">
            <i class="bi bi-check2-square"></i> Kotak Persetujuan
            <?php if ($_apprBadge > 0): ?><span class="badge bg-danger ms-auto"><?= $_apprBadge ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
        <?php
        $_rp = session()->get('role_perms') ?? [];
        if (($_rp['is_admin'] ?? false) || ($_rp['can_view_gantt'] ?? false)):
        ?>
        <a href="<?= base_url('gantt') ?>" class="nav-link <?= str_starts_with(uri_string(), 'gantt') ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-steps"></i> Gantt Timeline
        </a>
        <?php endif; ?>
        <?php
        if ($navCanView('events')):
            $_eventsOpen = str_starts_with(uri_string(), 'events');
        ?>
        <a href="<?= base_url('events') ?>" class="nav-link <?= str_starts_with(uri_string(), 'events') && ! str_starts_with(uri_string(), 'events/monthly-summary') ? 'active' : '' ?>"
           data-sb-toggle="eventsSubmenu" aria-expanded="<?= $_eventsOpen ? 'true' : 'false' ?>">
            <i class="bi bi-calendar-event-fill"></i> Events
            <?php if (!empty($_waitingDataCount)): ?>
            <span class="badge bg-warning text-dark ms-1 rounded-pill" style="font-size:.65rem"><?= $_waitingDataCount ?></span>
            <?php endif; ?>
        </a>
        <div class="sb-sub-src" id="eventsSubmenu">
            <a href="<?= base_url('events') ?>" class="nav-link <?= (uri_string() === 'events' || preg_match('#^events/\d+#', uri_string())) ? 'active' : '' ?>">
                <i class="bi bi-list-ul"></i> Semua Event
            </a>
            <a href="<?= base_url('events/monthly-summary') ?>" class="nav-link <?= str_starts_with(uri_string(), 'events/monthly-summary') ? 'active' : '' ?>">
                <i class="bi bi-calendar-month"></i> Summary Bulanan
            </a>
        </div>
        <?php endif; ?>
        <?php
        if ($navCanView('loyalty_main')):
            $_loyaltyOpen = str_starts_with(uri_string(), 'loyalty') || str_starts_with(uri_string(), 'stock/');
        ?>
        <a href="<?= base_url('loyalty') ?>" class="nav-link"
           data-sb-toggle="loyaltySubmenu" aria-expanded="<?= $_loyaltyOpen ? 'true' : 'false' ?>">
            <i class="bi bi-star-fill"></i> Program Loyalty
        </a>
        <div class="sb-sub-src" id="loyaltySubmenu">
            <a href="<?= base_url('loyalty') ?>" class="nav-link <?= uri_string() === 'loyalty' ? 'active' : '' ?>">
                <i class="bi bi-list-ul"></i> Semua Program
            </a>
            <a href="<?= base_url('loyalty/summary') ?>" class="nav-link <?= str_starts_with(uri_string(), 'loyalty/summary') ? 'active' : '' ?>">
                <i class="bi bi-bar-chart-line"></i> Summary Bulanan
            </a>
            <a href="<?= base_url('loyalty/tenants') ?>" class="nav-link <?= str_starts_with(uri_string(), 'loyalty/tenants') ? 'active' : '' ?>">
                <i class="bi bi-shop"></i> Master Tenant
            </a>
            <a href="<?= base_url('stock/summary') ?>" class="nav-link <?= (uri_string() === 'stock/summary' || str_contains(uri_string(), '/kartu')) ? 'active' : '' ?>">
                <i class="bi bi-clipboard-data"></i> Summary Stok Fisik
            </a>
            <a href="<?= base_url('stock/barang') ?>" class="nav-link <?= (str_starts_with(uri_string(), 'stock/barang') && ! str_contains(uri_string(), '/kartu')) ? 'active' : '' ?>">
                <i class="bi bi-box-seam"></i> Stock Hadiah Fisik
            </a>
            <a href="<?= base_url('stock/voucher') ?>" class="nav-link <?= str_starts_with(uri_string(), 'stock/voucher') ? 'active' : '' ?>">
                <i class="bi bi-ticket-perforated"></i> Stock Voucher Fisik
            </a>
        </div>
        <?php endif; ?>

        <?php
        if ($navCanView('sponsorship_main')):
            $_sponsorOpen = str_starts_with(uri_string(), 'sponsorship');
        ?>
        <a href="<?= base_url('sponsorship') ?>" class="nav-link"
           data-sb-toggle="sponsorSubmenu" aria-expanded="<?= $_sponsorOpen ? 'true' : 'false' ?>">
            <i class="bi bi-trophy-fill"></i> Sponsorship
        </a>
        <div class="sb-sub-src" id="sponsorSubmenu">
            <a href="<?= base_url('sponsorship') ?>" class="nav-link <?= uri_string() === 'sponsorship' ? 'active' : '' ?>">
                <i class="bi bi-list-ul"></i> Semua Program
            </a>
            <a href="<?= base_url('sponsorship/summary') ?>" class="nav-link <?= str_starts_with(uri_string(), 'sponsorship/summary') ? 'active' : '' ?>">
                <i class="bi bi-bar-chart-line"></i> Summary Bulanan
            </a>
        </div>
        <?php endif; ?>

        <?php
        $_creativeMainOpen = (str_starts_with(uri_string(), 'creative') || str_starts_with(uri_string(), 'creative/media-promo')) && !isset($event);
        if ($navCanView('creative_main')):
        ?>
        <a href="<?= base_url('creative') ?>" class="nav-link"
           data-sb-toggle="creativeSubmenu" aria-expanded="<?= $_creativeMainOpen ? 'true' : 'false' ?>">
            <i class="bi bi-vector-pen"></i> Creative &amp; Design
        </a>
        <div class="sb-sub-src" id="creativeSubmenu">
            <a href="<?= base_url('creative') ?>" class="nav-link <?= uri_string() === 'creative' ? 'active' : '' ?>">
                <i class="bi bi-list-ul"></i> Semua Item
            </a>
            <a href="<?= base_url('creative/monthly-summary') ?>" class="nav-link <?= str_starts_with(uri_string(), 'creative/monthly-summary') ? 'active' : '' ?>">
                <i class="bi bi-bar-chart-line"></i> Summary Bulanan
            </a>
            <a href="<?= base_url('creative/media-promo') ?>" class="nav-link <?= uri_string() === 'creative/media-promo' || (str_starts_with(uri_string(), 'creative/media-promo/') && !str_starts_with(uri_string(), 'creative/media-promo/master') && !str_starts_with(uri_string(), 'creative/media-promo/summary') && !str_starts_with(uri_string(), 'creative/media-promo/gantt')) ? 'active' : '' ?>">
                <i class="bi bi-megaphone"></i> Media Promo
            </a>
            <a href="<?= base_url('creative/media-promo/summary') ?>" class="nav-link <?= str_starts_with(uri_string(), 'creative/media-promo/summary') ? 'active' : '' ?>" data-lvl="3">
                <i class="bi bi-graph-up-arrow"></i> Summary
            </a>
            <a href="<?= base_url('creative/media-promo/gantt') ?>" class="nav-link <?= str_starts_with(uri_string(), 'creative/media-promo/gantt') ? 'active' : '' ?>" data-lvl="3">
                <i class="bi bi-calendar3-range"></i> Gantt
            </a>
            <a href="<?= base_url('creative/media-promo/master') ?>" class="nav-link <?= str_starts_with(uri_string(), 'creative/media-promo/master') ? 'active' : '' ?>" data-lvl="3">
                <i class="bi bi-pin-map"></i> Master Titik
            </a>
        </div>
        <?php endif; ?>

        <?php
        $_vmOpen = str_starts_with(uri_string(), 'vm') && ! isset($event);
        if ($navCanView('vm_main')):
        ?>
        <a href="<?= base_url('vm') ?>" class="nav-link"
           data-sb-toggle="vmSubmenu" aria-expanded="<?= $_vmOpen ? 'true' : 'false' ?>">
            <i class="bi bi-palette-fill"></i> Dekorasi &amp; VM
        </a>
        <div class="sb-sub-src" id="vmSubmenu">
            <a href="<?= base_url('vm') ?>" class="nav-link <?= uri_string() === 'vm' ? 'active' : '' ?>">
                <i class="bi bi-list-ul"></i> Semua Item
            </a>
            <a href="<?= base_url('vm/monthly-summary') ?>" class="nav-link <?= str_starts_with(uri_string(), 'vm/monthly-summary') ? 'active' : '' ?>">
                <i class="bi bi-bar-chart-line"></i> Summary Bulanan
            </a>
        </div>
        <?php endif; ?>

        <?php
        $canViewTraffic = $navCanView('traffic');
        $canEditTraffic = $navCanEdit('traffic');
        $canSeeTraffic  = $canViewTraffic || $canEditTraffic; // inputter (edit-only, mis. Security) tetap lihat menu
        if ($canSeeTraffic):
        ?>
        <div class="nav-label">Traffic Pengunjung Mall</div>
        <a href="<?= base_url('traffic') ?>" class="nav-link <?= uri_string() === 'traffic' ? 'active' : '' ?>">
            <i class="bi bi-person-walking"></i> Daily Traffic
        </a>
        <?php if ($canViewTraffic): ?>
        <a href="<?= base_url('traffic/summary') ?>" class="nav-link <?= str_starts_with(uri_string(), 'traffic/summary') ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-line-fill"></i> Summary
        </a>
        <a href="<?= base_url('traffic/compare') ?>" class="nav-link <?= str_starts_with(uri_string(), 'traffic/compare') ? 'active' : '' ?>">
            <i class="bi bi-arrow-left-right"></i> Compare
        </a>
        <?php endif; ?>
        <?php
        $canImportTraffic = session()->get('role_is_admin') || session()->get('user_role') === 'admin'
            || (session()->get('role_perms')['can_import_traffic'] ?? false);
        if ($canImportTraffic): ?>
        <a href="<?= base_url('traffic/import') ?>" class="nav-link <?= str_starts_with(uri_string(), 'traffic/import') ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-arrow-up"></i> Import Excel
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php
        $canViewPkLive = $navCanView('parking_live');
        $canViewPkVeh  = $navCanView('parking_vehicles');
        $canViewPkRev  = $navCanView('parking_revenue');
        $canViewPkData = $canViewPkVeh || $canViewPkRev; // analisa butuh traffic/revenue
        if ($canViewPkLive || $canViewPkData):
        ?>
        <div class="nav-label">Parkir</div>
        <?php if ($canViewPkLive): ?>
        <a href="<?= base_url('parking/live') ?>" class="nav-link <?= uri_string() === 'parking/live' || uri_string() === 'parking' ? 'active' : '' ?>">
            <i class="bi bi-broadcast"></i> Live
        </a>
        <?php endif; ?>
        <?php if ($canViewPkVeh): ?>
        <a href="<?= base_url('parking/vehicles/summary') ?>" class="nav-link <?= uri_string() === 'parking/vehicles/summary' ? 'active' : '' ?>">
            <i class="bi bi-car-front-fill"></i> Kendaraan — Summary
        </a>
        <?php endif; ?>
        <?php if ($canViewPkRev): ?>
        <a href="<?= base_url('parking/revenue/summary') ?>" class="nav-link <?= uri_string() === 'parking/revenue/summary' ? 'active' : '' ?>">
            <i class="bi bi-graph-up-arrow"></i> Revenue — Summary
        </a>
        <?php endif; ?>
        <?php if ($canViewPkData): ?>
        <a href="<?= base_url('parking/compare') ?>" class="nav-link <?= uri_string() === 'parking/compare' ? 'active' : '' ?>">
            <i class="bi bi-arrow-left-right"></i> Compare Periode
        </a>
        <a href="<?= base_url('parking/occupancy') ?>" class="nav-link <?= uri_string() === 'parking/occupancy' ? 'active' : '' ?>">
            <i class="bi bi-activity"></i> Okupansi Intraday
        </a>
        <a href="<?= base_url('parking/recon') ?>" class="nav-link <?= uri_string() === 'parking/recon' ? 'active' : '' ?>">
            <i class="bi bi-clipboard2-data"></i> Rekaman vs SPI
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php
        // Pemantauan AI — pemakaian Claude Code tim, terbuka. Hanya akun di
        // AksesAiMonitor::PEMANTAU yang melihat menu ini (keputusan 23 Nov 2026).
        if (\App\Libraries\AksesAiMonitor::boleh()):
        ?>
        <div class="nav-label">Pemantauan AI</div>
        <a href="<?= base_url('ai-monitor/dashboard') ?>" class="nav-link <?= str_starts_with(uri_string(), 'ai-monitor/dashboard') ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="<?= base_url('ai-monitor') ?>" class="nav-link <?= uri_string() === 'ai-monitor' || str_starts_with(uri_string(), 'ai-monitor/karyawan') || str_starts_with(uri_string(), 'ai-monitor/sesi') ? 'active' : '' ?>">
            <i class="bi bi-robot"></i> Rekap Pemakaian
        </a>
        <a href="<?= base_url('ai-monitor/komputer') ?>" class="nav-link <?= str_starts_with(uri_string(), 'ai-monitor/komputer') ? 'active' : '' ?>">
            <i class="bi bi-pc-display"></i> Rekap per Komputer
        </a>
        <a href="<?= base_url('ai-monitor/perangkat') ?>" class="nav-link <?= str_starts_with(uri_string(), 'ai-monitor/perangkat') ? 'active' : '' ?>">
            <i class="bi bi-laptop"></i> Perangkat &amp; Token
        </a>
        <?php endif; ?>


        <?php
        $_isAdmin   = $_navIsAdmin;
        $_canViewPd = $navCanView('people_dev');
        $_canHr     = $navCanView('hr_main');
        // Data Karyawan, Struktur Organisasi & Pengajuan Data: dipakai HR; bila user PD-only, ditampilkan di section PD agar tetap punya akses.
        ?>

        <?php if ($_canHr): ?>
        <div class="nav-label">Human Resources</div>
        <a href="<?= base_url('people/hr-dashboard') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/hr-dashboard') ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="<?= base_url('people/employees') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/employees') ? 'active' : '' ?>">
            <i class="bi bi-person-vcard-fill"></i> Data Karyawan
        </a>
        <a href="<?= base_url('people/orgchart') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/orgchart') ? 'active' : '' ?>">
            <i class="bi bi-diagram-3-fill"></i> Struktur Organisasi
        </a>
        <a href="<?= base_url('appraisal') ?>" class="nav-link <?= str_starts_with(uri_string(), 'appraisal') && !str_starts_with(uri_string(), 'appraisal/saya') ? 'active' : '' ?>">
            <i class="bi bi-clipboard-data-fill"></i> Appraisal
        </a>
        <a href="<?= base_url('people/data-kurang') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/data-kurang') ? 'active' : '' ?>">
            <i class="bi bi-clipboard-x"></i> Data Kurang
        </a>
        <a href="<?= base_url('people/status-login') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/status-login') ? 'active' : '' ?>">
            <i class="bi bi-door-open"></i> Status Login
        </a>
        <a href="<?= base_url('people/change-requests') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/change-requests') ? 'active' : '' ?>">
            <i class="bi bi-pencil-square"></i> Pengajuan Data
            <?php if (($_changeReqCount ?? 0) > 0): ?><span class="badge bg-danger ms-auto"><?= $_changeReqCount ?></span><?php endif; ?>
        </a>
        <?php endif; ?>

        <?php if ($_canViewPd): ?>
        <div class="nav-label">People Development</div>
        <a href="<?= base_url('people/dashboard') ?>" class="nav-link <?= uri_string() === 'people/dashboard' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="<?= base_url('people/competencies') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/competencies') ? 'active' : '' ?>">
            <i class="bi bi-diagram-2-fill"></i> Competency Framework
        </a>
        <a href="<?= base_url('people/training') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/training') && !str_starts_with(uri_string(), 'people/training/budget') ? 'active' : '' ?>">
            <i class="bi bi-mortarboard-fill"></i> Program Training
        </a>
        <a href="<?= base_url('people/training/budget') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/training/budget') ? 'active' : '' ?>">
            <i class="bi bi-wallet2"></i> Budget Training
        </a>
        <a href="<?= base_url('people/tna') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/tna') ? 'active' : '' ?>">
            <i class="bi bi-clipboard2-pulse-fill"></i> TNA Assessment
        </a>
        <a href="<?= base_url('people/pip') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/pip') && ! str_starts_with(uri_string(), 'people/pip/aspek') ? 'active' : '' ?>">
            <i class="bi bi-arrow-up-circle-fill"></i> PIP
        </a>
        <a href="<?= base_url('people/pip/aspek') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/pip/aspek') ? 'active' : '' ?>">
            <i class="bi bi-list-columns-reverse"></i> Master Aspek PIP
        </a>
        <a href="<?= base_url('people/idp') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/idp') ? 'active' : '' ?>">
            <i class="bi bi-journal-richtext"></i> IDP
        </a>
        <a href="<?= base_url('people/eei') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/eei') ? 'active' : '' ?>">
            <i class="bi bi-heart-pulse-fill"></i> EEI Survey
        </a>
        <?php if (! $_canHr): ?>
        <a href="<?= base_url('people/employees') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/employees') ? 'active' : '' ?>">
            <i class="bi bi-person-vcard-fill"></i> Data Karyawan
        </a>
        <a href="<?= base_url('people/orgchart') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/orgchart') ? 'active' : '' ?>">
            <i class="bi bi-diagram-3-fill"></i> Struktur Organisasi
        </a>
        <a href="<?= base_url('people/data-kurang') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/data-kurang') ? 'active' : '' ?>">
            <i class="bi bi-clipboard-x"></i> Data Kurang
        </a>
        <a href="<?= base_url('people/status-login') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/status-login') ? 'active' : '' ?>">
            <i class="bi bi-door-open"></i> Status Login
        </a>
        <a href="<?= base_url('people/change-requests') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/change-requests') ? 'active' : '' ?>">
            <i class="bi bi-pencil-square"></i> Pengajuan Data
            <?php if (($_changeReqCount ?? 0) > 0): ?><span class="badge bg-danger ms-auto"><?= $_changeReqCount ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php
        // ── Talent Portfolio: akses BUKAN via menu dept — viewer list (admin-managed),
        //    inbox penilai (rantai atasan), atau HR. Link harus tampil utk penilai
        //    walau dept-nya tak punya akses People Development.
        $_talUid    = (int) session()->get('user_id');
        $_talDb     = db_connect();
        $_talViewer = false; $_talInbox = 0;
        $_canHrEdit = $navCanEdit('hr_main');
        if ($_talDb->tableExists('talent_placements')) { // guard: sebelum migrate, jangan fatal-kan layout
            if (! $_isAdmin) {
                $_talViewer = $_talDb->table('talent_viewers')->where('user_id', $_talUid)->countAllResults() > 0;
            }
            $_talInbox = $_talDb->table('talent_placements tp')
                ->join('talent_periods pr', 'pr.id = tp.period_id')
                ->where('tp.current_actor_id', $_talUid)
                ->whereIn('tp.status', ['input', 'in_review'])
                ->where('pr.status', 'active')
                ->countAllResults();
        }
        $_talMap = $_isAdmin || $_talViewer;
        if ($_talMap || $_talInbox > 0 || $_canHrEdit):
        ?>
        <div class="nav-label">Talent</div>
        <?php if ($_talMap): ?>
        <a href="<?= base_url('people/talent') ?>" class="nav-link <?= uri_string() === 'people/talent' ? 'active' : '' ?>">
            <i class="bi bi-grid-3x3-gap-fill"></i> Talent Portfolio
        </a>
        <?php endif; ?>
        <?php if ($_talInbox > 0 || $_canHrEdit): ?>
        <a href="<?= base_url('people/talent/input') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/talent/input') ? 'active' : '' ?>">
            <i class="bi bi-clipboard-check-fill"></i> Penilaian Talent
            <?php if ($_talInbox > 0): ?><span class="badge bg-danger ms-auto"><?= $_talInbox ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
        <?php if ($_canHrEdit): ?>
        <a href="<?= base_url('people/talent/periods') ?>" class="nav-link <?= str_starts_with(uri_string(), 'people/talent/periods') || str_starts_with(uri_string(), 'people/talent/viewers') ? 'active' : '' ?>">
            <i class="bi bi-calendar2-range"></i> Periode Talent
        </a>
        <?php endif; ?>
        <?php endif; ?>
        <?php
        $_canShared = $_canViewPd || $_canHr;
        // "Penilaian Saya" — untuk atasan/penilai (ditentukan org chart), terlepas dari menu key.
        $_apprShow   = $_isAdmin || ($_apprShowMenu ?? false);
        $_apprAuthor = ($_apprIsAuthor ?? false) && ! $_canHr; // dept head/deputy non-HR
        if (($_apprShow || $_apprAuthor) && ! $_canShared): ?><div class="nav-label">Penilaian</div><?php endif; ?>
        <?php if ($_apprShow): ?>
        <a href="<?= base_url('appraisal/saya') ?>" class="nav-link <?= str_starts_with(uri_string(), 'appraisal/saya') ? 'active' : '' ?>">
            <i class="bi bi-clipboard-check-fill"></i> Penilaian Saya
            <?php if (($_apprInboxCount ?? 0) > 0): ?><span class="badge bg-danger ms-auto"><?= $_apprInboxCount ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
        <?php if ($_apprAuthor): ?>
        <a href="<?= base_url('appraisal/templates') ?>" class="nav-link <?= str_starts_with(uri_string(), 'appraisal/templates') ? 'active' : '' ?>">
            <i class="bi bi-bullseye"></i> Template KPI
        </a>
        <?php endif; ?>

        <?php
        if ($navCanView('legal')):
        ?>
        <div class="nav-label">Legal</div>
        <a href="<?= base_url('legal') ?>" class="nav-link <?= uri_string() === 'legal' ? 'active' : '' ?>">
            <i class="bi bi-shield-check"></i> Dashboard Legal
        </a>
        <a href="<?= base_url('legal/permits') ?>" class="nav-link <?= str_starts_with(uri_string(), 'legal/permits') ? 'active' : '' ?>">
            <i class="bi bi-patch-check"></i> Perizinan & Lisensi
        </a>
        <a href="<?= base_url('legal/spk') ?>" class="nav-link <?= str_starts_with(uri_string(), 'legal/spk') ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-text"></i> Review SPK
        </a>
        <a href="<?= base_url('legal/pks') ?>" class="nav-link <?= str_starts_with(uri_string(), 'legal/pks') ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Perjanjian Kerja Sama
        </a>
        <a href="<?= base_url('legal/psm-mall') ?>" class="nav-link <?= str_starts_with(uri_string(), 'legal/psm-mall') ? 'active' : '' ?>">
            <i class="bi bi-shop"></i> PSM Mall
        </a>
        <a href="<?= base_url('legal/psm-developer') ?>" class="nav-link <?= str_starts_with(uri_string(), 'legal/psm-developer') ? 'active' : '' ?>">
            <i class="bi bi-building"></i> PSM Developer
        </a>
        <a href="<?= base_url('legal/psm-gudang') ?>" class="nav-link <?= str_starts_with(uri_string(), 'legal/psm-gudang') ? 'active' : '' ?>">
            <i class="bi bi-box-seam"></i> PSM Gudang
        </a>
        <a href="<?= base_url('legal/kontrak-pameran') ?>" class="nav-link <?= str_starts_with(uri_string(), 'legal/kontrak-pameran') ? 'active' : '' ?>">
            <i class="bi bi-easel"></i> Kontrak Sewa Pameran
        </a>
        <a href="<?= base_url('legal/reviews') ?>" class="nav-link <?= str_starts_with(uri_string(), 'legal/reviews') && !str_starts_with(uri_string(), 'legal/review-file') ? 'active' : '' ?>">
            <i class="bi bi-chat-left-text"></i> Review Dokumen
        </a>
        <?php endif; ?>

        <?php
        if ($navCanView('work_report')):
        ?>
        <div class="nav-label">Progress Report</div>
        <a href="<?= base_url('work-report') ?>" class="nav-link <?= str_starts_with(uri_string(), 'work-report') ? 'active' : '' ?>">
            <i class="bi bi-kanban"></i> Progress Report
        </a>
        <?php endif; ?>

        <?php
        if ($navCanView('budget_dept')):
        ?>
        <div class="nav-label">Budget</div>
        <a href="<?= base_url('budget-dept') ?>" class="nav-link <?= str_starts_with(uri_string(), 'budget-dept') ? 'active' : '' ?>">
            <i class="bi bi-wallet2"></i> Budget Departemen
        </a>
        <?php endif; ?>

        <?php
        if ($navCanView('app_access')):
        ?>
        <div class="nav-label">Portal</div>
        <a href="<?= base_url('app-access') ?>" class="nav-link <?= str_starts_with(uri_string(), 'app-access') ? 'active' : '' ?>">
            <i class="bi bi-grid-3x3-gap"></i> Akses Aplikasi
        </a>
        <a href="<?= base_url('penautan-akun') ?>" class="nav-link <?= str_starts_with(uri_string(), 'penautan-akun') ? 'active' : '' ?>">
            <i class="bi bi-link-45deg"></i> Penautan Akses
        </a>
        <?php endif; ?>

        <?php if ($navCanView('integrasi')): ?>
        <div class="nav-label">Integrasi</div>
        <a href="<?= base_url('integrasi/penautan-akun') ?>" class="nav-link <?= str_starts_with(uri_string(), 'integrasi/penautan-akun') ? 'active' : '' ?>">
            <i class="bi bi-person-lines-fill"></i> Penautan Akun
        </a>
        <a href="<?= base_url('integrasi/padanan') ?>" class="nav-link <?= uri_string() === 'integrasi/padanan' ? 'active' : '' ?>">
            <i class="bi bi-diagram-2"></i> Padanan Departemen
        </a>
        <a href="<?= base_url('integrasi/selisih') ?>" class="nav-link <?= uri_string() === 'integrasi/selisih' ? 'active' : '' ?>">
            <i class="bi bi-arrow-left-right"></i> Selisih
        </a>
        <a href="<?= base_url('integrasi/sakelar') ?>" class="nav-link <?= uri_string() === 'integrasi/sakelar' ? 'active' : '' ?>">
            <i class="bi bi-toggle-on"></i> Sakelar
        </a>
        <a href="<?= base_url('integrasi/pemantauan') ?>" class="nav-link <?= uri_string() === 'integrasi/pemantauan' ? 'active' : '' ?>">
            <i class="bi bi-activity"></i> Pemantauan
        </a>
        <?php endif; ?>

        <?php if (session()->get('role_perms')['can_view_logs'] ?? session()->get('role_is_admin') || session()->get('user_role') === 'admin'): ?>
        <div class="nav-label">System</div>
        <a href="<?= base_url('logs') ?>" class="nav-link <?= str_starts_with(uri_string(), 'logs') ? 'active' : '' ?>">
            <i class="bi bi-journal-text"></i> Activity Log
        </a>
        <?php endif; ?>

        <?php if ($currentRole === 'admin'): ?>
        <div class="nav-label">Admin</div>
        <a href="<?= base_url('departments') ?>" class="nav-link <?= str_starts_with(uri_string(), 'departments') ? 'active' : '' ?>">
            <i class="bi bi-diagram-3-fill"></i> Departemen
        </a>
        <a href="<?= base_url('divisions') ?>" class="nav-link <?= str_starts_with(uri_string(), 'divisions') ? 'active' : '' ?>">
            <i class="bi bi-layers-fill"></i> Divisi
        </a>
        <a href="<?= base_url('admin/clusters') ?>" class="nav-link <?= str_starts_with(uri_string(), 'admin/clusters') ? 'active' : '' ?>">
            <i class="bi bi-collection-fill"></i> Cluster Kompetensi
        </a>
        <a href="<?= base_url('jabatans') ?>" class="nav-link <?= str_starts_with(uri_string(), 'jabatans') ? 'active' : '' ?>">
            <i class="bi bi-person-badge-fill"></i> Master Jabatan
        </a>
        <a href="<?= base_url('users') ?>" class="nav-link <?= str_starts_with(uri_string(), 'users') ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i> Users
        </a>
        <a href="<?= base_url('roles') ?>" class="nav-link <?= str_starts_with(uri_string(), 'roles') ? 'active' : '' ?>">
            <i class="bi bi-shield-fill-check"></i> Roles
        </a>
        <a href="<?= base_url('traffic-doors') ?>" class="nav-link <?= str_starts_with(uri_string(), 'traffic-doors') ? 'active' : '' ?>">
            <i class="bi bi-door-open-fill"></i> Master Pintu
        </a>
        <a href="<?= base_url('event-locations') ?>" class="nav-link <?= str_starts_with(uri_string(), 'event-locations') ? 'active' : '' ?>">
            <i class="bi bi-geo-alt-fill"></i> Master Lokasi Event
        </a>
        <a href="<?= base_url('theme-periods') ?>" class="nav-link <?= str_starts_with(uri_string(), 'theme-periods') ? 'active' : '' ?>">
            <i class="bi bi-stars"></i> Tema Periode
        </a>
        <a href="<?= base_url('admin/holidays') ?>" class="nav-link <?= str_starts_with(uri_string(), 'admin/holidays') ? 'active' : '' ?>">
            <i class="bi bi-calendar-heart-fill"></i> Hari Libur
        </a>
        <a href="<?= base_url('admin/settings') ?>" class="nav-link <?= str_starts_with(uri_string(), 'admin/settings') ? 'active' : '' ?>">
            <i class="bi bi-gear-fill"></i> Pengaturan
        </a>
        <?php elseif (! empty(session()->get('role_perms')['can_manage_users'])): /* izin Kelola User tanpa Full Admin */ ?>
        <div class="nav-label">Admin</div>
        <a href="<?= base_url('users') ?>" class="nav-link <?= str_starts_with(uri_string(), 'users') ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i> Users
        </a>
        <?php endif; ?>

    </nav>

    <!-- Minimize / Expand -->
    <div class="sb-bottom">
        <button type="button" class="sb-collapse" id="sbCollapse" aria-expanded="true" aria-label="Minimize Sidebar" data-tip="Expand Sidebar">
            <span class="sb-ico"><i class="bi bi-chevron-bar-left"></i></span><span class="sb-text">Minimize Sidebar</span>
        </button>
    </div>
    <div class="sb-note visually-hidden" id="sbLive" role="status" aria-live="polite"></div>

    <!-- User footer -->
    <div class="sb-foot d-flex align-items-center gap-2">
        <div class="sb-avatar rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 fw-bold"
             style="width:32px;height:32px;background:var(--c-avatar-bg);color:var(--c-avatar-fg);font-size:.78rem">
            <?= strtoupper(substr($currentUser, 0, 1)) ?>
        </div>
        <div class="sb-user flex-grow-1 min-w-0">
            <div class="sb-user-name text-truncate"><?= esc($currentUser) ?></div>
            <div class="sb-user-role"><?= ucfirst($currentRole) ?></div>
        </div>
        <a href="<?= base_url('profile') ?>" class="sb-act sb-act-profile" title="Profil" aria-label="Profil" data-tip="Profil">
            <i class="bi bi-person-gear"></i>
        </a>
        <a href="<?= base_url('logout') ?>" class="sb-act sb-act-logout" title="Keluar" aria-label="Keluar" data-tip="Keluar">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
    <div class="sb-versi">
        v2.33.0 &nbsp;·&nbsp; © 2026 IT Dept WBL
    </div>

</div>

<div class="sidebar-overlay" id="sbOverlay"></div>
<script src="<?= base_url('js/sidebar-nav.js') ?>?v=<?= @filemtime(FCPATH.'js/sidebar-nav.js') ?: 1 ?>"></script>

<div class="main-content">
    <canvas id="themeCanvas" style="position:absolute;top:0;left:0;width:100%;height:220px;pointer-events:none;z-index:9;opacity:0;transition:opacity .6s"></canvas>
    <nav class="topbar d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="tb-btn d-lg-none" id="sbBurger" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">
                <i class="bi bi-list"></i>
            </button>
            <button type="button" class="tb-btn d-none d-lg-inline-flex sb-toggle" id="sbToggle" title="Minimize / Expand Sidebar" aria-label="Minimize or Expand Sidebar" aria-pressed="false">
                <i class="bi bi-layout-sidebar-inset"></i>
            </button>
            <?php if (isset($event)): ?>
            <nav aria-label="breadcrumb" class="min-w-0 overflow-hidden flex-grow-1">
                <ol class="breadcrumb mb-0 small flex-nowrap">
                    <li class="breadcrumb-item flex-shrink-0"><a href="<?= base_url('events') ?>">Events</a></li>
                    <li class="breadcrumb-item active text-truncate" style="max-width:26vw"><?= esc($event['name']) ?></li>
                </ol>
            </nav>
            <?php endif; ?>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php
            // Lonceng notifikasi in-app (tabel notifications, lintas modul)
            $_notifUnread = 0;
            try {
                $_notifUnread = (int) db_connect()->table('notifications')
                    ->where('user_id', (int) session()->get('user_id'))->where('is_read', 0)->countAllResults();
            } catch (\Throwable $e) { /* tabel belum ada (pre-migrate) — abaikan */ }
            ?>
            <div class="dropdown" id="notifBellWrap">
                <button type="button" class="tb-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" id="notifBell" aria-label="Notifikasi">
                    <i class="bi bi-bell"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifBadge" style="font-size:.6rem; <?= $_notifUnread > 0 ? '' : 'display:none' ?>"><?= $_notifUnread ?></span>
                </button>
                <div class="dropdown-menu dropdown-menu-end p-0" style="width:330px; max-width:90vw">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom border-secondary-subtle">
                        <span class="small fw-semibold">Notifikasi</span>
                        <button class="btn btn-link btn-sm p-0 small" id="notifReadAll" style="font-size:.75rem">Tandai semua dibaca</button>
                    </div>
                    <div id="notifList" style="max-height:360px; overflow-y:auto">
                        <div class="text-center text-muted small py-4">Memuat…</div>
                    </div>
                </div>
            </div>
            <?php $_temaOpsi = ['auto' => ['Otomatis', 'circle-half'], 'light' => ['Terang (Neo)', 'sun'], 'dark' => ['Gelap', 'moon-stars'], 'executive' => ['WBL', 'gem']]; ?>
            <div class="dropdown">
                <button type="button" class="tb-btn tb-btn-tema" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Tema: <?= esc($_temaOpsi[$_tema][0] ?? 'Gelap', 'attr') ?>" title="Tema">
                    <i class="bi bi-<?= $_temaOpsi[$_tema][1] ?? 'moon-stars' ?>"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end tb-tema">
                    <div class="tb-tema-h"><b>Tema tampilan</b><small>Pilih Otomatis untuk mengikuti pengaturan terang/gelap perangkat.</small></div>
                    <div class="tb-tema-grid">
                        <?php foreach ($_temaOpsi as $_tk => [$_tl, $_ti]): $_on = $_tema === $_tk; ?>
                        <form method="POST" action="<?= base_url('profile/theme') ?>" class="m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="theme" value="<?= $_tk ?>">
                            <button type="submit" class="tb-tema-card<?= $_on ? ' on' : '' ?>" aria-pressed="<?= $_on ? 'true' : 'false' ?>">
                                <span class="tb-prev tb-prev-<?= $_tk ?>" aria-hidden="true">
                                    <?php if ($_tk === 'auto'): ?><i class="pv-split"></i><i class="bi bi-arrow-repeat pv-ico"></i>
                                    <?php else: ?><i class="pv-side"><i></i><i></i><i></i></i><i class="pv-hero"></i><i class="pv-card a"></i><i class="pv-card b"></i><i class="pv-bar"></i><?php endif; ?>
                                </span>
                                <span class="tb-tema-nm"><i class="bi bi-<?= $_ti ?>"></i><?= $_tl ?></span>
                                <?php if ($_on): ?><span class="tb-tema-ok"><i class="bi bi-check-lg"></i></span><?php endif; ?>
                            </button>
                        </form>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="dropdown">
                <?php $_tbInit = strtoupper(mb_substr(trim((string) $currentUser) ?: '?', 0, 1)); ?>
                <button type="button" class="tb-user dropdown-toggle" data-bs-toggle="dropdown" aria-label="Menu akun <?= esc($currentUser, 'attr') ?>">
                    <span class="tb-avatar" aria-hidden="true"><?= esc($_tbInit) ?></span>
                    <span class="tb-user-txt d-none d-sm-flex"><b><?= esc($currentUser) ?></b><small><?= esc(ucfirst(str_replace('_', ' ', (string) $currentRole))) ?></small></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= base_url('profile') ?>"><i class="bi bi-person me-2"></i>Profil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?= base_url('logout') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Theme Period Alert Banner (populated by JS) -->
    <div id="themeBanner" style="display:none;padding:.5rem 1.25rem;font-size:.82rem;font-weight:500;border-bottom:1px solid rgba(255,255,255,.08);position:relative;z-index:8">
        <span id="themeBannerText"></span>
        <button onclick="this.parentElement.style.display='none'" style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;opacity:.5;cursor:pointer;font-size:1rem;line-height:1;padding:0;color:inherit">&times;</button>
    </div>

    <div class="page-content">
        <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i><?= session()->getFlashdata('warning') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        <?php if ($errors = session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Terdapat kesalahan:</strong>
            <ul class="mb-0 mt-1">
                <?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
if (typeof Chart !== 'undefined') {
    const _dark = document.documentElement.getAttribute('data-theme') === 'dark';
    Chart.defaults.color                        = _dark ? 'rgba(180,210,255,.6)'  : '#64748b';
    try { if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) Chart.defaults.animation = false; } catch (e) {}
    Chart.defaults.borderColor                  = _dark ? 'rgba(255,255,255,.06)' : 'rgba(99,102,241,.12)';
    Chart.defaults.plugins.legend.labels.color  = _dark ? 'rgba(180,210,255,.7)'  : '#475569';
    Chart.defaults.scale.grid.color             = _dark ? 'rgba(255,255,255,.05)' : 'rgba(99,102,241,.07)';
    Chart.defaults.scale.ticks.color            = _dark ? 'rgba(180,210,255,.45)' : '#64748b';
}
</script>

<style>
/* Tabel responsif: jangan potong scroll-x saat dicetak dari halaman biasa */
@media print { .table-responsive { overflow: visible !important; } }
/* Cetak halaman layar (tombol Print/Cetak): kertas A4 tegak, tanpa sidebar/topbar. */
@page { size: A4 portrait; margin: 12mm; }
@media print {
    html, body { background: #fff !important; }
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .sidebar, .topbar, .sidebar-overlay, .no-print, .btn, .modal, .toast-container, #debug-icon, #debug-bar { display: none !important; }
    .main-content { margin-left: 0 !important; padding: 0 !important; }
    .table tr, .alert { break-inside: avoid; page-break-inside: avoid; }
    .main-content { width: 100% !important; max-width: 100% !important; overflow: visible !important; }
    .table-responsive, .card { overflow: visible !important; max-width: 100% !important; }
    table { width: 100% !important; min-width: 0 !important; }
    td, th { overflow-wrap: anywhere; }
    thead { display: table-header-group; }
    h1, h2, h3, h4, h5, .card-header { break-after: avoid; page-break-after: avoid; }
}
</style>
<script>
/* Auto-bungkus setiap tabel Bootstrap yang belum responsive agar bisa digeser
   horizontal di layar sempit (mobile & iPad portrait). Berlaku global untuk
   semua halaman yang memakai layout ini. */
(function () {
    function wrapTables(root) {
        (root || document).querySelectorAll('table.table').forEach(function (t) {
            if (t.closest('.table-responsive')) return;
            var w = document.createElement('div');
            w.className = 'table-responsive';
            t.parentNode.insertBefore(w, t);
            w.appendChild(t);
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { wrapTables(); });
    } else {
        wrapTables();
    }
    window.wrapResponsiveTables = wrapTables; // bisa dipanggil ulang setelah render tabel via JS
})();
</script>
<script>
/* ── Lonceng notifikasi in-app (lintas modul) ── */
(function () {
    const bell = document.getElementById('notifBell');
    if (!bell) return;
    const list  = document.getElementById('notifList');
    const badge = document.getElementById('notifBadge');
    let nCsrf   = '<?= csrf_hash() ?>';
    const nName = '<?= csrf_token() ?>';
    const BASE  = '<?= rtrim(base_url(), '/') ?>';
    const escN  = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    /* PENTING: Security::$regenerate = true → setiap POST yang lolos validasi
       merotasi token CSRF. Token baru WAJIB ditulis ulang ke seluruh input
       form di halaman, kalau tidak submit form berikutnya ditolak diam-diam
       (hanya di-redirect, aksi hilang). Pola sama dengan traffic/form.php. */
    function syncCsrf(hash) {
        if (!hash) return;
        nCsrf = hash;
        document.querySelectorAll(`input[name="${nName}"]`).forEach(i => { i.value = hash; });
    }

    function setBadge(n) {
        badge.textContent = n;
        badge.style.display = n > 0 ? '' : 'none';
    }
    function icon(type) {
        return { mention: 'at', assigned: 'person-plus', comment: 'chat-left-text', due_soon: 'clock', due_over: 'exclamation-circle' }[type] || 'bell';
    }
    function load() {
        fetch(BASE + '/notifications').then(r => r.json()).then(d => {
            if (!d.success) return;
            syncCsrf(d.csrf);
            setBadge(d.unread);
            if (!d.items.length) {
                list.innerHTML = '<div class="text-center text-muted small py-4">Tidak ada notifikasi.</div>';
                return;
            }
            list.innerHTML = d.items.map(n => `
                <a href="${n.url ? BASE + '/' + n.url : '#'}" class="dropdown-item d-flex gap-2 py-2 notif-item ${+n.is_read ? 'opacity-50' : ''}" data-id="${n.id}" style="white-space:normal">
                    <i class="bi bi-${icon(n.type)} mt-1 flex-shrink-0"></i>
                    <span class="small">
                        <span class="d-block fw-semibold">${escN(n.title)}</span>
                        ${n.body ? '<span class="d-block text-muted" style="font-size:.75rem">' + escN(n.body).substring(0, 90) + '</span>' : ''}
                        <span class="d-block text-muted" style="font-size:.7rem">${escN((n.created_at || '').substring(0, 16))}</span>
                    </span>
                </a>`).join('');
        }).catch(() => {});
    }
    bell.addEventListener('click', load);
    list.addEventListener('click', e => {
        const it = e.target.closest('.notif-item');
        if (!it) return;
        const fd = new FormData();
        fd.append('id', it.dataset.id);
        fd.append(nName, nCsrf);
        /* Pakai fetch+keepalive, BUKAN sendBeacon: beacon tak bisa dibaca
           responsnya sehingga token baru tak bisa disinkronkan. Dengan
           keepalive, permintaan tetap terkirim meski halaman berpindah, dan
           bila pengguna TETAP di halaman (notif tanpa url → href="#")
           token halaman ikut diperbarui. */
        fetch(BASE + '/notifications/read', { method: 'POST', body: fd, keepalive: true })
            .then(r => r.json()).then(d => { syncCsrf(d.csrf); setBadge(d.unread); })
            .catch(() => {});
    });
    document.getElementById('notifReadAll').addEventListener('click', e => {
        e.stopPropagation();
        const fd = new FormData();
        fd.append('all', '1');
        fd.append(nName, nCsrf);
        fetch(BASE + '/notifications/read', { method: 'POST', body: fd })
            .then(r => r.json()).then(d => { syncCsrf(d.csrf); setBadge(0); load(); });
    });
})();
</script>
<?= $this->renderSection('scripts') ?>
<script>
/* Pesan galat/peringatan setelah redirect berjangkar (…#program-…): halaman melompat ke jangkar sehingga pesan di atas tak terlihat.
   Hanya dalam kasus itu pesan "disematkan" di bawah topbar beberapa detik; halaman lain tidak berubah. */
(function () {
    if (!location.hash) return;
    var a = document.querySelector('.page-content > .alert-danger, .page-content > .alert-warning');
    if (!a) return;
    var tb = document.querySelector('.topbar');
    a.style.setProperty('--flash-top', ((tb ? tb.offsetHeight : 56) + 8) + 'px');
    var pin = function () { if (a.getBoundingClientRect().bottom < 0) a.classList.add('flash-pin'); };
    // lompatan ke jangkar terjadi sesudah load (kadang tertunda): cek beberapa kali + saat menggulir, selama 12 dtk
    window.addEventListener('load', function () { [60, 300, 800, 1600].forEach(function (t) { setTimeout(pin, t); }); });
    window.addEventListener('scroll', pin, { passive: true });
    setTimeout(function () { window.removeEventListener('scroll', pin); a.classList.remove('flash-pin'); }, 12000);
})();
</script>

<style>
#themeBanner { animation: none; }
#themeBanner.show { display:block !important; animation: fadeUp .35s ease forwards; }
</style>
<!-- Theme Period Canvas JS below -->
<script>
(function () {
    const canvas = document.getElementById('themeCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    let particles = [], fwBursts = [], fwTimer = 0, currentAnim = null, raf = null;

    function resize() {
        canvas.width  = canvas.offsetWidth;
        canvas.height = canvas.offsetHeight;
    }

    window.addEventListener('scroll', function () {}, { passive: true });

    fetch('<?= base_url('theme-periods/today') ?>')
        .then(r => r.json())
        .then(periods => {
            if (!periods || !periods.length) return;
            const p = periods[0];
            showBanner(p);
            if (p.animation && p.animation !== 'none') {
                resize();
                window.addEventListener('resize', resize);
                canvas.style.opacity = '1';
                startAnimation(p.animation);
            }
        })
        .catch(() => {});

    function showBanner(p) {
        if (!p.pesan) return;
        const _esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const banner  = document.getElementById('themeBanner');
        const bannerT = document.getElementById('themeBannerText');
        const colorMap = { confetti:'#8b5cf6', balloons:'#ec4899', snow:'#38bdf8', fireworks:'#f97316', stars:'#fbbf24', none:'#64748b' };
        const c = colorMap[p.animation] || '#8b5cf6';
        banner.style.background = `linear-gradient(90deg,${c}22,${c}0a)`;
        banner.style.borderBottomColor = c + '44';
        bannerT.innerHTML = `<span style="margin-right:.5rem;font-size:1rem">${_esc(p.emoji || '🎉')}</span>${_esc(p.pesan)}<small class="ms-2" style="opacity:.45">${_esc(p.nama)}</small>`;
        banner.classList.add('show');
    }

    function startAnimation(type) {
        particles = []; fwBursts = []; fwTimer = 0;
        currentAnim = type;
        if (type === 'confetti')  initConfetti();
        if (type === 'balloons')  initBalloons();
        if (type === 'snow')      initSnow();
        if (type === 'fireworks') initFireworks();
        if (type === 'stars')     initStars();
        if (raf) cancelAnimationFrame(raf);
        animate();
    }

    /* ── CONFETTI ─────────────────────────────── */
    function initConfetti() {
        const cols = ['#f43f5e','#f97316','#eab308','#22c55e','#3b82f6','#8b5cf6','#ec4899'];
        for (let i = 0; i < 65; i++) particles.push({
            x: Math.random() * canvas.width,
            y: Math.random() * canvas.height - canvas.height,
            w: Math.random() * 8 + 4, h: Math.random() * 4 + 3,
            color: cols[i % cols.length],
            speed: Math.random() * 2 + 1.5,
            drift: Math.random() * 1.6 - 0.8,
            rot: Math.random() * Math.PI * 2,
            rotS: (Math.random() - 0.5) * 0.1,
        });
    }
    function drawConfetti() {
        particles.forEach(p => {
            p.y += p.speed; p.x += p.drift; p.rot += p.rotS;
            if (p.y > canvas.height) { p.y = -p.h; p.x = Math.random() * canvas.width; }
            ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.rot);
            ctx.fillStyle = p.color; ctx.fillRect(-p.w/2, -p.h/2, p.w, p.h);
            ctx.restore();
        });
    }

    /* ── BALLOONS ─────────────────────────────── */
    function initBalloons() {
        const cols = ['#f43f5e','#f97316','#eab308','#22c55e','#3b82f6','#8b5cf6','#ec4899'];
        for (let i = 0; i < 10; i++) particles.push({
            x: Math.random() * canvas.width,
            y: canvas.height + Math.random() * canvas.height,
            r: Math.random() * 14 + 18,
            color: cols[i % cols.length],
            speed: Math.random() * 0.7 + 0.4,
            phase: Math.random() * Math.PI * 2,
        });
    }
    function drawBalloons() {
        particles.forEach(p => {
            p.y -= p.speed; p.phase += 0.018; p.x += Math.sin(p.phase) * 0.55;
            if (p.y < -p.r * 3) { p.y = canvas.height + p.r; p.x = Math.random() * canvas.width; }
            ctx.save();
            ctx.beginPath();
            ctx.ellipse(p.x, p.y, p.r, p.r * 1.2, 0, 0, Math.PI * 2);
            ctx.fillStyle = p.color + 'bb'; ctx.fill();
            ctx.strokeStyle = p.color; ctx.lineWidth = 1; ctx.stroke();
            ctx.beginPath();
            ctx.ellipse(p.x - p.r*.3, p.y - p.r*.38, p.r*.22, p.r*.15, -0.5, 0, Math.PI*2);
            ctx.fillStyle = 'rgba(255,255,255,.38)'; ctx.fill();
            ctx.beginPath();
            ctx.moveTo(p.x, p.y + p.r * 1.2);
            ctx.bezierCurveTo(p.x+4, p.y+p.r*1.8, p.x-4, p.y+p.r*2.4, p.x, p.y+p.r*3);
            ctx.strokeStyle = p.color + '80'; ctx.lineWidth = 1; ctx.stroke();
            ctx.restore();
        });
    }

    /* ── SNOW ─────────────────────────────────── */
    function initSnow() {
        for (let i = 0; i < 70; i++) particles.push({
            x: Math.random() * canvas.width,
            y: Math.random() * canvas.height,
            r: Math.random() * 3.5 + 1.5,
            speed: Math.random() * 1 + 0.4,
            drift: Math.random() * 0.7 - 0.35,
            op: Math.random() * 0.45 + 0.35,
        });
    }
    function drawSnow() {
        particles.forEach(p => {
            p.y += p.speed; p.x += p.drift;
            if (p.y > canvas.height) { p.y = -p.r; p.x = Math.random() * canvas.width; }
            if (p.x > canvas.width)  p.x = 0;
            if (p.x < 0)             p.x = canvas.width;
            ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI*2);
            ctx.fillStyle = `rgba(255,255,255,${p.op})`; ctx.fill();
        });
    }

    /* ── FIREWORKS ────────────────────────────── */
    function initFireworks() { fwBursts = []; fwTimer = 0; addBurst(); addBurst(); }
    function addBurst() {
        const x = Math.random() * canvas.width;
        const y = Math.random() * canvas.height * 0.75 + 15;
        const cols = ['#f43f5e','#f97316','#eab308','#22c55e','#3b82f6','#8b5cf6','#ec4899','#fff'];
        const color = cols[Math.floor(Math.random() * cols.length)];
        for (let i = 0; i < 30; i++) {
            const a = (i / 30) * Math.PI * 2;
            const s = Math.random() * 3 + 1.5;
            fwBursts.push({ x, y, vx: Math.cos(a)*s, vy: Math.sin(a)*s, color, life: 1, decay: Math.random()*.014+.011 });
        }
    }
    function drawFireworks() {
        fwTimer++;
        if (fwTimer % 95 === 0) addBurst();
        fwBursts = fwBursts.filter(p => p.life > 0);
        fwBursts.forEach(p => {
            p.x += p.vx; p.y += p.vy; p.vy += 0.04; p.vx *= 0.98; p.life -= p.decay;
            const alpha = Math.floor(p.life * 255).toString(16).padStart(2,'0');
            ctx.beginPath(); ctx.arc(p.x, p.y, 2.5, 0, Math.PI*2);
            ctx.fillStyle = p.color + alpha; ctx.fill();
        });
    }

    /* ── STARS ────────────────────────────────── */
    function initStars() {
        const cols = ['#fbbf24','#f9a8d4','#a5f3fc','#d9f99d','#ffffff'];
        for (let i = 0; i < 55; i++) particles.push({
            x: Math.random() * canvas.width,
            y: Math.random() * canvas.height,
            r: Math.random() * 3 + 1.5,
            phase: Math.random() * Math.PI * 2,
            speed: Math.random() * 0.025 + 0.01,
            color: cols[i % cols.length],
        });
    }
    function drawStar(x, y, r, op, color) {
        const pts = 5, outer = r, inner = r * 0.4;
        ctx.beginPath();
        for (let i = 0; i < pts * 2; i++) {
            const a = (i * Math.PI / pts) - Math.PI / 2;
            const d = i % 2 === 0 ? outer : inner;
            i === 0 ? ctx.moveTo(x + d*Math.cos(a), y + d*Math.sin(a))
                    : ctx.lineTo(x + d*Math.cos(a), y + d*Math.sin(a));
        }
        ctx.closePath();
        ctx.fillStyle = color + Math.floor(op*255).toString(16).padStart(2,'0');
        ctx.fill();
    }
    function drawStars() {
        particles.forEach(p => {
            p.phase += p.speed;
            const op = (Math.sin(p.phase) + 1) * 0.45 + 0.1;
            drawStar(p.x, p.y, p.r * 3, op, p.color);
        });
    }

    /* ── LOOP ─────────────────────────────────── */
    function animate() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        if (currentAnim === 'confetti')  drawConfetti();
        if (currentAnim === 'balloons')  drawBalloons();
        if (currentAnim === 'snow')      drawSnow();
        if (currentAnim === 'fireworks') drawFireworks();
        if (currentAnim === 'stars')     drawStars();
        raf = requestAnimationFrame(animate);
    }
})();
</script>

<?php if (session()->get('logged_in')): ?>
<!-- Idle auto-logout (60 menit tanpa aktivitas user; abaikan polling/background) -->
<div id="idle-modal" style="position:fixed;inset:0;z-index:2000;display:none;align-items:center;justify-content:center;background:rgba(15,23,42,.6);backdrop-filter:blur(3px)">
    <div style="background:#1e293b;color:#e2e8f0;border:1px solid rgba(148,163,184,.25);border-radius:1rem;padding:1.6rem 1.8rem;width:min(94%,400px);text-align:center;box-shadow:0 12px 48px rgba(0,0,0,.45)">
        <div style="font-size:2.4rem;line-height:1;margin-bottom:.5rem"><i class="bi bi-clock-history text-warning"></i></div>
        <div class="fw-semibold mb-1">Sesi akan berakhir</div>
        <div class="small text-secondary mb-3">Anda tidak aktif. Otomatis keluar dalam <strong id="idle-count">60</strong> detik.</div>
        <div class="d-flex justify-content-center gap-2">
            <button id="idle-stay" type="button" class="btn btn-sm btn-success"><i class="bi bi-shield-check"></i> Tetap masuk</button>
            <a href="<?= base_url('logout') ?>" class="btn btn-sm btn-outline-secondary">Keluar sekarang</a>
        </div>
    </div>
</div>
<script>
(function () {
    const IDLE_MS = 60 * 60 * 1000;  // 60 menit
    const WARN_MS = 60 * 1000;       // peringatan 1 menit sebelum
    const LOGOUT = '<?= base_url('logout') ?>';
    const modal = document.getElementById('idle-modal');
    const countEl = document.getElementById('idle-count');
    let last = Date.now(), warning = false, cdTimer = null;

    function bump() { if (!warning) last = Date.now(); }
    ['mousemove','mousedown','keydown','scroll','touchstart','click','wheel'].forEach(ev =>
        window.addEventListener(ev, bump, { passive: true }));
    // Aktivitas di tab lain (login sama) ikut reset + batalkan peringatan via localStorage
    window.addEventListener('storage', e => {
        if (e.key !== 'mic_activity') return;
        last = Date.now();
        if (warning) { warning = false; clearInterval(cdTimer); modal.style.display = 'none'; }
    });
    // Tulis tanda aktivitas hanya bila lebih baru daripada yang sudah ada (tab beku/lama tak boleh menimpa yang baru).
    function tulisAktivitas() {
        try {
            const t = parseInt(localStorage.getItem('mic_activity') || '0', 10);
            if (!t || last > t) localStorage.setItem('mic_activity', String(last));
        } catch (e) {}
    }
    setInterval(() => { if (!warning) tulisAktivitas(); }, 15000);
    // Sebelum benar-benar logout, cek tab lain / login baru: bila ada aktivitas dalam batas idle, batalkan.
    function bolehLogout() {
        try {
            const t = parseInt(localStorage.getItem('mic_activity') || '0', 10);
            if (t && (Date.now() - t) < IDLE_MS) {
                last = Math.max(last, t);
                warning = false; clearInterval(cdTimer); modal.style.display = 'none';
                return false;
            }
        } catch (e) {}
        return true;
    }

    function showWarning() {
        warning = true; let left = Math.ceil(WARN_MS / 1000);
        countEl.textContent = left; modal.style.display = 'flex';
        cdTimer = setInterval(() => {
            left--; countEl.textContent = left;
            if (left <= 0) { clearInterval(cdTimer); if (bolehLogout()) window.location.href = LOGOUT; }
        }, 1000);
    }
    document.getElementById('idle-stay').addEventListener('click', () => {
        warning = false; clearInterval(cdTimer); modal.style.display = 'none'; last = Date.now();
        fetch(location.href, { method: 'HEAD', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(() => {}); // refresh session
    });
    setInterval(() => {
        if (warning) return;
        const idle = Date.now() - last;
        if (idle >= IDLE_MS) { if (bolehLogout()) window.location.href = LOGOUT; }
        else if (idle >= IDLE_MS - WARN_MS) { showWarning(); }
    }, 5000);
})();
</script>
<?php endif; ?>
<?php if (time() < strtotime('2027-01-09 00:00:00 +0800')): /* Ucapan Tahun Baru 2027, berhenti sendiri */ ?>
<script src="<?= base_url('js/tahun-baru.js') ?>?v=<?= @filemtime(FCPATH.'js/tahun-baru.js') ?: 1 ?>" data-uid="<?= (int) session()->get('user_id') ?>"></script>
<?php endif; ?>
<!-- ── PWA service worker ── -->
<script>
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('<?= base_url('sw.js') ?>')
        .catch(err => console.warn('SW register gagal:', err));
    });
  }
</script>
</body>
</html>

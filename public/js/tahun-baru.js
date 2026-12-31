(function () {
'use strict';
// Ucapan Tahun Baru 2027: kembang api layar penuh, sekali per akun di tiap perangkat.
// Tampil 1–5 Januari 2027 (WITA) lalu berhenti sendiri; aman dihapus sesudahnya.
// Pratinjau kapan saja: tambahkan ?tahunbaru=1 pada alamat (tidak dihitung sudah dilihat).
const MULAI = Date.parse('2027-01-01T00:00:00+08:00');
const SELESAI = Date.parse('2027-01-06T00:00:00+08:00');
const LAMA_MS = 11000;
const WARNA = ['#f6d47a', '#ffb84d', '#7dd3fc', '#f9a8d4', '#86efac', '#c4b5fd', '#ffffff'];

const GAYA = `
.tb27{position:fixed;inset:0;z-index:10050;display:grid;place-items:center;padding:24px;overflow:hidden;cursor:pointer;color:#fff;text-align:center;
  background:radial-gradient(70% 55% at 50% 108%,rgba(242,193,78,.30),transparent 62%),radial-gradient(70% 60% at 50% 40%,#0d265c 0%,#071230 56%,#030817 100%);
  opacity:0;transition:opacity .6s ease}
.tb27.tampil{opacity:1}
.tb27 canvas{position:absolute;inset:0;width:100%;height:100%}
.tb27-isi{position:relative;max-width:100%}
.tb27-isi>*{margin:0;animation:tb27naik .9s cubic-bezier(.22,1,.36,1) both}
.tb27-atas{font-size:clamp(1.25rem,4.6vw,2.3rem);font-weight:600;line-height:1.2;color:#fff;text-shadow:0 0 14px #071230,0 0 6px #071230,0 1px 3px #071230;animation-delay:.25s!important}
.tb27-tahun{font-size:clamp(5.2rem,25vw,14rem);font-weight:800;line-height:1.02;letter-spacing:-.045em;font-variant-numeric:tabular-nums;padding:0 .06em;animation-delay:.45s!important;
  background:linear-gradient(180deg,#fff6d8 8%,#f6d47a 45%,#d9962b 92%);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;color:#f6d47a}
.tb27-pesan{font-size:clamp(.95rem,2.6vw,1.15rem);line-height:1.5;color:#e2eafa;text-shadow:0 0 12px #071230,0 0 5px #071230;text-wrap:balance;animation-delay:.75s!important}
.tb27-tutup{position:absolute;left:50%;bottom:max(28px,env(safe-area-inset-bottom));transform:translateX(-50%);min-height:44px;padding:0 26px;border-radius:999px;
  border:1px solid rgba(255,255,255,.28);background:rgba(7,18,48,.72);color:#fff;font:inherit;font-size:.95rem;font-weight:600;cursor:pointer}
.tb27-tutup:hover{background:rgba(255,255,255,.16)}
.tb27-tutup:focus-visible{outline:3px solid #f6d47a;outline-offset:3px}
@keyframes tb27naik{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}
@media (max-height:460px){.tb27-tahun{font-size:clamp(4rem,34vh,8rem)}.tb27-tutup{bottom:12px}.tb27-isi{padding-bottom:48px}}
@media (prefers-reduced-motion:reduce){.tb27,.tb27-isi>*{animation:none;transition:none}}
@media print{.tb27{display:none}}`;

function kembangApi(kanvas) {
  const c = kanvas.getContext('2d');
  if (!c) return () => {};
  let l, t, id, roket = [], bara = [], berikut = 0, lalu = performance.now();
  const acak = (a, b) => a + Math.random() * (b - a);
  const ukur = () => {
    const r = Math.min(window.devicePixelRatio || 1, 2);
    l = kanvas.clientWidth; t = kanvas.clientHeight;
    kanvas.width = l * r; kanvas.height = t * r;
    c.setTransform(r, 0, 0, r, 0, 0);
  };
  const ledak = (x, y, warna) => {
    const n = l < 600 ? 54 : 84, kuat = acak(0.75, 1.15) * Math.min(l, 900) * 0.32;
    for (let i = 0; i < n; i++) {
      const s = (i / n) * Math.PI * 2, v = kuat * (i % 3 ? acak(0.85, 1) : acak(0.3, 0.6));
      bara.push({ x, y, vx: Math.cos(s) * v, vy: Math.sin(s) * v, umur: 0, usia: acak(1.1, 1.9), warna: i % 3 ? warna : '#fff6d8' });
    }
  };
  const gambar = (kini) => {
    const d = Math.min((kini - lalu) / 1000, 0.05); lalu = kini;
    c.globalCompositeOperation = 'destination-out';
    c.fillStyle = `rgba(0,0,0,${1 - Math.pow(0.0025, d)})`;
    c.fillRect(0, 0, l, t);
    c.globalCompositeOperation = 'lighter';
    if (kini > berikut) {
      // Layar sempit: ledakan di atas tulisan, bukan di belakangnya.
      const tuju = (l < 700 ? acak(0.08, 0.24) : acak(0.1, 0.38)) * t;
      roket.push({ x: acak(0.12, 0.88) * l, y: t, tuju, v: (t - tuju) / acak(0.75, 1), warna: WARNA[Math.floor(Math.random() * WARNA.length)] });
      berikut = kini + acak(280, 720);
    }
    roket = roket.filter((r) => {
      const asal = r.y; r.y -= r.v * d;
      c.fillStyle = '#ffe9b0'; c.fillRect(r.x - 1, r.y, 2, asal - r.y + 1);
      if (r.y > r.tuju) return true;
      ledak(r.x, r.y, r.warna); return false;
    });
    const rem = Math.pow(0.16, d);
    bara = bara.filter((b) => {
      b.umur += d; if (b.umur > b.usia) return false;
      b.vx *= rem; b.vy = b.vy * rem + 95 * d; b.x += b.vx * d; b.y += b.vy * d;
      c.globalAlpha = 1 - b.umur / b.usia; c.fillStyle = b.warna;
      c.beginPath(); c.arc(b.x, b.y, 1.7, 0, 6.3); c.fill();
      return true;
    });
    c.globalAlpha = 1;
    id = requestAnimationFrame(gambar);
  };
  ukur(); window.addEventListener('resize', ukur); id = requestAnimationFrame(gambar);
  return () => { cancelAnimationFrame(id); window.removeEventListener('resize', ukur); };
}

function ucapanTahunBaru(idAkun) {
  const pratinjau = new URLSearchParams(window.location.search).get('tahunbaru') === '1';
  const kunci = `tahunBaru2027:${idAkun}`;
  if (!pratinjau) {
    const kini = Date.now();
    if (!idAkun || kini < MULAI || kini >= SELESAI) return;
    // Penyimpanan diblokir: jangan tampilkan, supaya tidak muncul di setiap halaman.
    try { if (localStorage.getItem(kunci)) return; localStorage.setItem(kunci, '1'); } catch { return; }
  }
  if (document.querySelector('.tb27')) return;

  const gaya = document.createElement('style'); gaya.textContent = GAYA;
  const layar = document.createElement('div');
  layar.className = 'tb27';
  layar.setAttribute('role', 'dialog'); layar.setAttribute('aria-modal', 'true'); layar.setAttribute('aria-label', 'Selamat Tahun Baru 2027');
  layar.innerHTML = '<canvas aria-hidden="true"></canvas><div class="tb27-isi"><p class="tb27-atas">Selamat Tahun Baru</p><p class="tb27-tahun">2027</p>'
    + '<p class="tb27-pesan">Terima kasih atas kerja kerasnya sepanjang 2026.</p></div><button type="button" class="tb27-tutup">Tutup</button>';
  document.head.append(gaya); document.body.append(layar);

  const fokusLama = document.activeElement, tombol = layar.querySelector('button');
  const diam = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const henti = diam ? () => {} : kembangApi(layar.querySelector('canvas'));
  let selesai = false;
  const tutup = () => {
    if (selesai) return; selesai = true;
    clearTimeout(waktu); document.removeEventListener('keydown', tekan, true);
    layar.classList.remove('tampil'); layar.style.pointerEvents = 'none';
    setTimeout(() => { henti(); layar.remove(); gaya.remove(); }, 650);
    if (fokusLama && fokusLama.focus) fokusLama.focus({ preventScroll: true });
  };
  const tekan = (e) => {
    if (e.key === 'Escape') { e.stopPropagation(); tutup(); } else if (e.key === 'Tab') { e.preventDefault(); tombol.focus(); }
  };
  const waktu = setTimeout(tutup, LAMA_MS);
  document.addEventListener('keydown', tekan, true);
  layar.addEventListener('click', tutup);
  requestAnimationFrame(() => { layar.classList.add('tampil'); tombol.focus({ preventScroll: true }); });
}

// Tunggu tirai/sambutan masuk selesai supaya dua animasi tidak bertabrakan.
const akun = document.currentScript.dataset.uid;
const akar = document.documentElement, awal = Date.now();
(function tunggu() {
  const sibuk = akar.classList.contains('trans-masuk') && !akar.classList.contains('buka');
  if (sibuk && Date.now() - awal < 9000) { setTimeout(tunggu, 200); return; }
  setTimeout(function () { ucapanTahunBaru(akun); }, 900);
})();
})();

# Release Note — One WBL ERP (sebelumnya Mall Intelligence Center)

> Versi saat ini: **v2.33.0** (Desember 2026)

**Dikembangkan oleh:**
IT Department — PT. Wulandari Bangun Laksana Tbk.

| Peran | Nama |
|-------|------|
| Head Developer | Ahmad Affan Ridha |
| Developer | Mochamad Sa'adillah Effendi |
| Implementor | Riky Akbar |

---

## Versi 2.33.0

**Tanggal Rilis:** 4 Desember 2026

### Perubahan dari v2.32.0

#### Biaya event dari departemen lain (PO FlowStore)

- Di **Budget Departemen › FlowStore**, baris barang diterima kini bisa ditandai **"Untuk event"**.
  Usulan event terisi otomatis dari keperluan/keterangan PR/PO; bisa dibiarkan, diganti, atau dikosongkan.
  Baris yang sudah dicatat bisa diberi tanda lewat tombol **Tandai event**.
- Biaya tetap dibebankan ke pos budget departemen masing-masing; tanda ini hanya menghitungnya sebagai biaya event.
- Di event, biaya bertanda masuk Budget Realisasi, margin, **Pengeluaran per penanggung**, Laporan Post Event,
  dan Perbandingan Event. Tabel baru **Biaya departemen** membandingkan realisasi tiap departemen dengan
  anggarannya di Budget event; departemen tanpa anggaran ditandai **di luar anggaran**.
- Event & Promotion dan Visual Merchandiser tetap lewat **Tautkan PO** di Content Event / Dekorasi & VM.
  Loyalty tidak memakai tanda ini.
- Perbaikan: **Total Budget event tidak lagi menghitung anggaran Program Loyalty dua kali**
  (baris salinan "Program Loyalty — Total dari N program" dibuang).

#### Merek One WBL ERP

- Halaman akun (lupa/reset/ganti password), halaman publik (Review Legal pihak kedua, survei EEI, TNA, persetujuan IDP),
  halaman error, offline, dan email (reset password, akun baru, notifikasi) memakai nama dan logo One WBL ERP.
- Kop dan kaki semua laporan cetak serta ekspor Excel kini bertuliskan One WBL ERP.
- PWA: nama aplikasi dan ikon One WBL ERP; cache lama otomatis dibersihkan.
- **Profil › Tampilan** kini berisi 4 tema yang sama dengan pemilih tema di topbar (Otomatis, Terang, Gelap, WBL).
- Tema WBL: sisa warna oranye/ungu di Events, Sponsorship, Media Promo, dan Creative menjadi navy/emas;
  bilah bawah Susun RAB dan detail Activity Log terbaca.
- Cari menu di sidebar kini menampilkan submenu yang cocok.
- Tanggal dan nama bulan tampil dalam format Indonesia (Kotak Persetujuan, Creative, Dekorasi & VM, Exhibitor).
- Angka dan kolom yang terpotong atau bertumpuk di layar 1280 dan HP diperbaiki (Summary event, Summary Bulanan,
  Sponsorship, Compare Traffic, Revenue Parkir, input traffic, tab FlowStore Budget Departemen).
- Tombol pilihan yang sedang aktif kini terbaca di semua tema.

#### Human Resources & People Development

- Tambah Karyawan: Divisi ikut tersimpan.
- Edit Karyawan: Agama, Status Kontrak, Project, dan Status Pernikahan yang ditulis berbeda dari pilihan
  tidak lagi hilang saat Simpan.
- Riwayat training karyawan bisa dihapus.
- IDP/TNA: rekomendasi training muncul lagi (program Dijadwalkan/Berjalan).
- Survei EEI: tautan publik dan survei internal menolak jawaban di luar periode aktif.

#### Appraisal

- Angka template "perlu review" tidak lagi selalu 0.
- Penilaian Saya: kartu *Sudah Diteruskan* ikut menampilkan form yang sudah di tahap HR/final.

#### Progress Report

- Sekretaris GM/CFO tidak lagi dianggap Deputy; saat membuka Progress Report mendapat penjelasan peran.
- Deputy hanya bisa meng-assign program kerja ke departemen di divisinya, dan hanya membuka/mengomentari
  program kerja divisinya sendiri.
- Mengganti departemen tujuan lewat Edit ikut memindahkan pemilik program kerja.
- PIC tampil di detail Dept Head; catatan GM untuk divisi tanpa Deputy tampil di detail program kerja.
- Badge Pesan GM tidak lagi menghitung balasan Deputy sendiri; membalas menandai pesan GM terbaca.
- Teks "Inisiatif" diganti "Program kerja".

#### Administrasi pengguna & akses

- Izin **Kelola User** di Roles kini berlaku: pemegangnya bisa membuka menu Users, tetapi tidak bisa
  membuat/mengubah akun admin atau memasang role admin, dan tidak bisa mengubah role, departemen,
  atau akses menu akunnya sendiri.
- Password yang diisi admin untuk user lain bersifat sementara: user wajib menggantinya saat login berikutnya,
  sesi web dan aplikasi HP-nya diputus.
- Mengubah centang izin di Roles memaksa pemegang role itu login ulang.
- Akun sendiri tidak bisa dihapus (pengaman sebelumnya tidak aktif).
- Teks password awal di Tambah User sesuai kenyataan (acak, tampil sekali setelah Simpan).

#### Legal

- Pihak kedua bisa download dokumen review lewat tautan eksternalnya.
- Tombol Arsipkan berfungsi; reviewer tetap tersimpan saat review diedit; daftar review menampilkan reviewer.
- Riwayat Activity Log modul Legal tercatat dengan modul dan aksi yang benar.

#### Events, Creative, Loyalty, Dekorasi & VM, Budget

- Summary Bulanan Event: event yang belum disetujui hanya tampil untuk approver dan pembuatnya.
- Creative Summary Bulanan: item event hanya tampil di bulan mulai event-nya.
- Program Loyalty: penanda **Lewat periode** di Program Aktif untuk program yang periodenya sudah berakhir tetapi
  belum ditutup; evaluasi "Perlu Perbaikan" tidak lagi tertulis "Gagal".
- Dekorasi & VM: item yang sudah punya realisasi tidak lagi ditandai Lewat deadline.
- Budget Departemen Realisasi: transaksi bagian realisasi Creative ber-PO juga terkunci dari ubah.

#### Parkir

- Okupansi Intraday: arus masuk per jam diturunkan dari statistik keluar + perubahan okupansi
  (statistik jam masuk SPI hanya memuat kendaraan yang masih parkir).
- Rekaman vs SPI: masuk rekaman diambil dari total per jenis kendaraan.
- Tombol Compare di Parkir Live hanya untuk yang punya akses Kendaraan/Revenue.

---

## Versi 2.32.0

**Tanggal Rilis:** 5 November 2026

### Perubahan dari v2.31.1

#### Realisasi Creative bisa menautkan PO FlowStore

- Form **Input realisasi** di tab Creative event dan modul Creative punya tombol **Tautkan PO FlowStore**.
  Isinya barang CCD yang sudah diterima di FlowStore dan belum diproses, dikelompokkan per nomor PO.
- Barang bisa dipilih satu per satu atau satu PO sekaligus. Pos budget tiap barang terisi dari rekomendasi
  dan bisa diganti.
- Nilai dan tanggal realisasi mengikuti BTB (tidak bisa diubah). Catatan dan bukti tetap diisi seperti biasa.
- Saat disimpan, barang tersebut langsung tercatat di Budget Departemen CCD sesuai posnya dan keluar dari
  antrean tab FlowStore, tanpa menekan Catat lagi.
- Entri realisasi menampilkan rincian PO-nya (barang, BTB, pos, nilai).
- Menghapus entri mengembalikan barang PO ke antrean dan menghapus realisasinya di Budget Departemen CCD.
  Transaksi seperti ini tidak bisa dihapus dari Budget Departemen; hapus dari Creative.

#### Summary event: pengeluaran per penanggung

- Realisasi Creative di Summary, Laporan Post Event, dan Perbandingan Event ikut menghitung biaya FlowStore
  yang tertaut ke item Creative event.
- Tabel baru **Pengeluaran per penanggung** di bawah Anggaran vs Realisasi: seluruh pengeluaran event
  dipecah per departemen dan pos budget yang menanggungnya. Budget Departemen tiap dept tetap hanya
  menghitung posnya sendiri, jadi tidak ada angka yang terhitung dua kali.

#### Perbaikan

- Tab FlowStore CCD tidak lagi error saat ada item Creative yang ukurannya ditulis tanpa satuan di akhir.

---

## Versi 2.31.1

**Tanggal Rilis:** 4 November 2026

### Perubahan dari v2.31.0

#### Pest Control dinonaktifkan di MIC

- Pencatatan Pest Control sudah pindah ke **OpsJobs** (riwayat MIC diimpor ke sana 20 Oktober 2026).
- Menu Pest Control dan Master Item Pest dihapus dari sidebar, dan hak menu *Pest Control*
  tidak lagi muncul di pengaturan hak akses.
- Alamat lama (`/pest…`, `/pest-items`) diarahkan ke Laporan Pest di opsjobs.id.
- Data pest lama di MIC tetap tersimpan, tidak dihapus.

---

## Versi 2.31.0

**Tanggal Rilis:** 4 November 2026

### Perubahan dari v2.30.0

**Susun RAB**: RAB Event & Promotion kini bisa disusun dalam bentuk yang biasa dipakai tim,
satu lembar kerja per mal dan bulan. Datanya tetap tersimpan rinci per event.

#### Susun RAB (Budget Departemen → RAB → draf → Susun RAB)

- Tab per **mal × bulan** periode RAB, misalnya eWalk November, Pentacity November, dan seterusnya.
- **Program** = satu event. Kegiatan rutin bulanan menjadi satu program berjenis *Rutin*.
  Program baru otomatis dibuat sebagai event di modul Events dan menunggu persetujuan seperti biasa.
  Event yang sudah ada otomatis muncul di tab bulan yang disentuh jadwalnya.
- **Kelompok** (Opening Ceremony, Competition, Pintu Lobby Utama, …) dan **baris biaya**
  qty × freq × harga satuan. Total dihitung otomatis.
- **Pos budget** dipilih di program; baris ikut pos program kecuali dipilih lain.
- Ringkasan **budget / terisi / sisa per pos** untuk tab yang dibuka, diperbarui saat mengetik.
- Baris dibebankan ke bulan tab tempat ia diketik, termasuk event lintas bulan.
  Jadwal rinci (daftar tanggal, hadiah lomba) ditulis di Remark.
- Event yang belum pasti boleh tanpa baris biaya dan tercetak sebagai info/tbc.
- Pengaman: hanya RAB berstatus draf yang bisa disusun; baris yang tercantum di RAB aktif
  terkunci; baris yang sudah punya realisasi tidak bisa dihapus; dua orang yang menyimpan tab
  yang sama tidak saling menghapus baris baru. Data event (nama, tanggal, lokasi) hanya bisa
  diubah dari sini oleh pembuatnya selama belum disetujui, atau oleh admin/manager.
- Kegiatan *Rutin* tidak mendapat paket item awal Creative; event biasa tetap mendapatkannya.

#### Proyeksi income event di RAB

- Nilai dealing exhibitor (tab **Exhibitor** event, diketik manual) tampil sebagai
  **proyeksi income** di samping biaya event: di lembar kerja, halaman RAB, dan PDF.
- Hanya informasi; tidak mengurangi budget. Nilainya ikut dibekukan saat RAB diajukan.
- Dept Event & Promotion kini bisa mengisi tab Exhibitor.

#### PDF RAB

- Event diurutkan seperti RAB tim: kegiatan rutin dulu, lalu menurut tanggal mulai.
- Kolom Pos tidak lagi terlipat; PDF lebih ringkas.
- Ringkasan mencatat pos yang melebihi budget walau total bulan itu masih cukup.

---

## Versi 2.29.0

**Tanggal Rilis:** 12 Oktober 2026

### Perubahan dari v2.28.0

Modul baru **Budget Departemen**: tiap departemen mencatat budget dan realisasinya sendiri di MIC,
menggantikan Excel budget per departemen. Ini catatan internal departemen. Tidak ada alur
persetujuan dan belum terhubung ke akun Accurate.

#### Akses

- Menu **Budget → Budget Departemen**, diatur lewat hak menu *Budget Departemen* per departemen
  atau per orang.
- Staf dan Dept Head hanya melihat dan mengisi departemennya sendiri.
- **Deputy GM** melihat semua departemen di divisinya, **GM** melihat semua departemen. Keduanya
  hanya melihat (ditandai "hanya lihat"). Mengisi tetap oleh departemen masing-masing.
- Admin bisa memilih dan mengisi semua departemen.
- Deputy dan GM tidak punya departemen, jadi hak menu diberikan per orang.
- Departemen yang belum punya divisi di master data (saat ini Finance & Accounting, HR-GA & Legal,
  Store & Purchasing) hanya terlihat oleh GM dan admin.

#### Pos Budget & Pengaturan

- Tiap departemen punya daftar pos sendiri (mis. "Biaya reimburse poin", "Sponsor") yang bisa
  diurutkan.
- Pos yang sudah punya budget atau realisasi tidak bisa dihapus, hanya dinonaktifkan. Angkanya
  tetap tampil di rekap tahun yang bersangkutan.
- Sakelar **pisah per mal**: bila aktif, budget diisi per eWalk/Pentacity dan rekap bisa dilihat
  gabungan atau per mal.

#### Isi Budget

- Grid 12 bulan per pos (per mal bila dipisah), dengan total baris dan total bulan yang dihitung
  langsung saat mengetik.
- **Rincian per event:** satu bulan bisa dipecah menjadi beberapa baris berketerangan, mis.
  Hari Besar Januari = Tahun Baru + Isra Mi'raj. Posnya tetap satu, nilai sel = jumlah rinciannya.
- Tombol untuk menyamakan Feb–Des dengan angka Januari, dan **salin dari tahun lalu** untuk tahun
  yang masih kosong.

#### Realisasi

- Satu baris per transaksi: tanggal pembebanan, pos, uraian, rincian, nilai, mal, no. memo/PR.
- Mal **Keduanya** dibagi 50:50 ke eWalk dan Pentacity di rekap.
- **Periode asal** opsional untuk tagihan bulan lain (mis. reimburse poin Desember dibayar
  Januari). Transaksinya ditandai "tagihan Des 2025".
- Filter per bulan, per pos, dan pencarian uraian/keterangan/no. memo.

#### Rekap

- Ringkasan budget setahun, budget s.d. bulan pilihan, realisasi, sisa, dan realisasi tahun lalu.
- Tampilan **Ringkas** (per pos, % terpakai terhadap budget s.d. bulan) dan **Per Bulan**
  (budget vs realisasi tiap bulan; sel berincian bisa diarahkan kursor untuk melihat rinciannya).
- Angka yang melewati budget ditandai merah. Pos yang punya realisasi tanpa budget ditandai
  "tanpa budget". Angka realisasi bisa diklik untuk membuka transaksinya.
- Total selalu dijumlah dari baris transaksi dan rincian budget, bukan dari kolom ringkasan.

---

## Versi 2.28.0

**Tanggal Rilis:** 9 Oktober 2026

### Perubahan dari v2.27.0

Pemantauan AI kini bisa menilai **mutu prompt** tiap sesi. Penilaian dikerjakan oleh AI dan
ditujukan untuk **pelatihan**, bukan penilaian kinerja resmi. Rubriknya terbuka bagi semua
pengguna yang login.

#### Skor Mutu Prompt per Sesi

- Setiap sesi diberi skor 0–100 dari lima dimensi (masing-masing 0–20): **tujuan jelas, konteks,
  kriteria hasil, kekhususan, efisiensi iterasi**, lengkap dengan satu saran perbaikan.
- Tingkat: Perlu dilatih (< 40), Cukup (40–69), Baik (70–84), Sangat baik (≥ 85).
- **Hanya AI yang memberi skor.** Tidak ada penilaian cadangan berbasis kata kunci. Bila semua
  provider AI gagal, sesi tampil "Belum dinilai", tidak masuk rata-rata atau tren, dan dicoba
  lagi 2 jam kemudian.
- Sesi **pribadi tidak dinilai**. Sesi dengan kurang dari 2 prompt, atau yang hanya berisi
  "lanjut"/"ok", juga tidak dinilai.
- Prompt dikirim ke provider AI dalam bentuk cuplikan (maks. 6 prompt, rahasia sudah
  disamarkan), sama seperti klasifikasi sesi.
- Perintah `php spark mic:ai-skor --coba|--jalan [--sejak=YYYY-MM-DD] [--batas=N]`. Penilaian
  berjalan lewat cron yang dipasang terpisah.

#### Tampilan

- **Halaman karyawan:** skor rata-rata periode dan tingkatnya, tren 12 minggu, radar lima
  dimensi, serta skor dan saran di tiap sesi. Skor rata-rata baru tampil bila ada minimal 5 sesi
  ternilai.
- **Dashboard:** kartu rata-rata, sebaran tingkat, dan tabel karyawan dengan selisih terhadap
  periode lalu. Tidak ada papan peringkat.
- **Cara Penilaian** (`/ai-monitor/rubrik`): rubrik lengkap, contoh prompt lemah dan kuat, serta
  apa yang tidak dinilai. Dapat dibuka semua pengguna yang login.

#### Model Pemberi Skor Dicatat

- Nama model yang memberi skor tersimpan per sesi (mis. `groq/qwen3.8-27b`), tanpa kunci atau
  alamat lengkap.
- Dashboard memuat tabel **Skor per model**. Bila dua model dengan masing-masing minimal
  10 sesi berselisih rata-rata lebih dari 15 poin, tampil peringatan bahwa tren per karyawan
  dapat dipengaruhi pergantian model.

#### Migrasi

Dua migrasi, hanya menambah kolom di `ai_sessions`: `2026-10-09-000001_AiSessionSkorPrompt` dan
`2026-10-09-000002_AiSessionSkorModel`. Jalankan `php spark migrate` sebelum cron `mic:ai-skor`
diaktifkan.

## Versi 2.27.0

**Tanggal Rilis:** 7 Oktober 2026

### Perubahan dari v2.26.0

Laporan Pest Control kini bisa dibaca dengan cara yang sama seperti laporan Traffic:
rentang tanggal bebas, perbandingan antarperiode, tren, dan pembanding tahun lalu.
Rilis ini juga membetulkan angka 2026 yang selama ini terhitung dua kali.

#### Angka 2026 Tidak Lagi Terhitung Dua Kali

Tahun 2026 punya dua sumber sekaligus: kunjungan harian yang diinput di MIC (1 Jan–30 Sep)
dan rekap Excel bulanan yang diimpor untuk bulan yang sama. Rekap Tahunan dan Laporan
Bulanan selama ini menjumlahkan keduanya.

- Bulan yang **sudah punya kunjungan harian** memakai kunjungan harian saja; rekap Excel
  bulan itu tidak dihitung lagi.
- Rekap Excel tetap dipakai untuk bulan yang **sama sekali tanpa kunjungan** (data 2025).
- Akibatnya angka 2026 di Rekap Tahunan dan Laporan Bulanan **turun** dibanding sebelumnya
  (mis. Rekap Tahunan 2026 eWalk 1.718 → 1.096, Pentacity 2.202 → 1.396).
- Angka kedua sumber memang berbeda (bukan sekadar dobel), jadi kecocokannya perlu
  dikonfirmasi tim Ops.

#### Rekap Periode — Rentang Tanggal Bebas

Menu baru **PestCare → Rekap Periode** (`/pest/rekap`), pola yang sama dengan Traffic Summary.

- Pilih tanggal awal–akhir dan mall; kartu ringkasan total temuan, per mall, per jenis
  hama, dan jumlah kunjungan.
- Pembanding otomatis dengan periode sebelumnya: bulan penuh dibanding bulan penuh
  sebelumnya, selain itu periode sebelumnya dengan jumlah hari sama. Temuan naik
  ditandai merah, turun hijau, tetap netral.
- Rincian otomatis per hari (≤ 31 hari), per minggu (≤ 92 hari), atau per bulan.
- **Cetak / PDF** bertema laporan MIC lengkap dengan tanda tangan Pest Control, dan
  **Export Excel** (angka sebagai bilangan, termasuk daftar semua kunjungan).
- Rekap Excel bulanan tidak dipecah ke hari: bulan utuh dalam rentang tampil sebagai satu
  baris "Rekap impor bulanan"; bulan yang terpotong rentang tidak dihitung dan disebutkan.

#### Compare 2–3 Periode

Menu baru **PestCare → Compare** (`/pest/compare`), pola Traffic Compare: bandingkan
2–3 periode per jenis hama dan per mall, dengan selisih terhadap Periode 1, rata-rata per
hari, dan versi cetak.

#### Laporan Bulanan: Tren 6 Bulan & Tahun Lalu

- Grafik dan angka **tren 6 bulan** terakhir.
- Pembanding **bulan yang sama tahun lalu** (mis. September 2026 vs September 2025), juga
  disebut di Ringkasan Analisa.
- Kalimat untuk bulan yang seluruhnya dari rekap Excel diperbaiki (tidak lagi "0 dari 0
  kunjungan"); perubahan 0% tampil netral; tampilan ponsel dirapikan, cetak tetap A4.

#### Menu PestCare

Tren Mingguan, Kunjungan, **Rekap Periode**, **Compare**, **Rekap Tahunan** (dulu "Rekap &
Laporan"). Hak akses sama dengan halaman Pest lain.

## Versi 2.26.0

**Tanggal Rilis:** 19 September 2026

### Perubahan dari v2.25.0

Rilis ini menambah satu modul baru: **Pest Control**. Pencatatan temuan hama selama
ini hidup di dua berkas Excel yang direkap per bulan. Yang diminta sekarang
pencatatan per minggu, lengkap dengan foto bukti — dan itu tidak bisa dikerjakan
dengan menambah kolom di Excel.

#### Temuan Dicatat per Kunjungan, Bukan per Minggu

Persoalan pertama muncul sebelum satu baris kode ditulis: **tidak semua bulan berisi
4 minggu**, sebagian berisi 5. Kalau tabelnya menyediakan kolom "minggu ke-1" sampai
"minggu ke-5", kalender dipaksa masuk ke slot yang tidak pas — dan minggu yang
menyeberang dua bulan (Senin 28 September sampai Minggu 4 Oktober) tidak punya tempat
yang benar.

Jalan keluarnya: yang disimpan adalah **satu kunjungan pada satu tanggal**. Nomor
minggu tidak pernah disimpan, melainkan dihitung saat ditampilkan. Dengan begitu
pertanyaan "bulan ini 4 atau 5 minggu" tidak pernah perlu dijawab — bulan yang punya
5 minggu memunculkan 5 baris, yang 4 minggu memunculkan 4.

Penomoran minggu memakai **ISO 8601 (Senin–Minggu)**, definisi yang sama dengan yang
sudah dipakai modul Progress Report — jadi satu pengertian "minggu" untuk seluruh
aplikasi, bukan dua.

#### Nol yang Berarti Bersih, Dibedakan dari Belum Diisi

Di Excel lama, angka 0 tidak bisa dibedakan antara *"sudah diperiksa, memang bersih"*
dan *"belum sempat diinput"*. Kecoa eWalk 2026 punya lima bulan bernilai 0, dan sampai
hari ini tidak ada cara mengetahui yang mana.

Sekarang keduanya terpisah. Nol tidak pernah disimpan sebagai angka; yang membuktikan
pemeriksaan benar dilakukan adalah **keberadaan catatan kunjungannya**. Untuk
kunjungan tanpa temuan, tersedia tombol **"Nihil temuan"**. Di halaman tren, minggu
tanpa kunjungan tampil berarsir dengan tanda titik, sedangkan yang nihil tampil
sebagai angka 0.

#### Form Input yang Menyimpan Sendiri

Delapan baris item — Tikus, Kucing, Biawak, Kecoa, Lalat, Ular, Kelelawar, Kupu-kupu
— dengan urutan yang sama seperti Excel lama, jadi tidak ada yang perlu dipelajari
ulang. Angka tersimpan begitu berpindah kolom, tanpa tombol Simpan; baris yang sudah
tersimpan terkunci dan dibuka lewat tombol pensil. Mekanismenya mengikuti input Daily
Traffic yang sudah berjalan, termasuk tata letak kartu untuk ponsel — modul ini
memang dipakai dari lapangan.

**Foto bukti** bisa dilampirkan sampai 5 per item, maksimal 10 MB masing-masing, dan
otomatis dikecilkan setelah diunggah.

Dua item baru ditambahkan mengikuti berkas 2026: **Kelelawar** dan **Kupu-kupu**.
Daftar item kini berupa master yang bisa disunting admin, bukan lagi daftar tetap —
karena terbukti daftarnya memang berubah antar tahun. Item yang sudah punya temuan
tidak bisa dihapus, hanya dinonaktifkan, agar angka historisnya tidak ikut lenyap.

#### Rekap, Pembanding Tahun, dan Laporan Cetak

- **Tren Mingguan** — perbandingan antar minggu ISO, 8 sampai 52 minggu terakhir.
- **Rekap & Laporan** — rekap bulanan satu tahun penuh, plus pembanding tahun ini
  melawan tahun lalu per jenis hama.
- **Laporan Bulanan siap cetak** (A4 landscape) mengikuti pola baku lima modul yang
  sudah ada, dengan tanda tangan Disusun / Diperiksa / Mengetahui yang terisi otomatis
  dari struktur organisasi.

Pada laporan bulanan, rincian mingguan sengaja **dipotong di batas bulan** dan minggu
potongannya ditandai "sebagian", supaya jumlah baris mingguannya selalu sama dengan
total bulan itu. Halaman Tren memakai minggu utuh 7 hari. Dua perlakuan yang berbeda,
masing-masing untuk keperluan yang berbeda, dan keduanya diberi keterangan di layar.

#### Data 2025–2026 Ikut Masuk, Tanpa Angka yang Dikarang

Seluruh isi kedua berkas Excel diimpor: **120 baris temuan, 4.414 ekor**, terverifikasi
sel demi sel sama persis dengan kolom TOTAL di berkas aslinya.

Karena berkas itu rekap **bulanan** dan tidak memuat tanggal kunjungan, barisnya
ditandai sebagai *rekap impor* — ikut dihitung pada rekap bulanan dan pembanding antar
tahun, tetapi **dikecualikan** dari tren mingguan. Tanggal kunjungannya tidak dikarang;
memasukkannya sebagai kunjungan mingguan palsu akan melahirkan tren yang terlihat sahih
padahal fiktif.

Ejaan diperbaiki dari berkas sumber: "Kekelawar" menjadi Kelelawar, "Kupu - Kupu"
menjadi Kupu-kupu.

#### Akses

Modul dimiliki departemen **Operational & Building Maintenance** — departemen yang
sama dengan pemilik Daily Traffic. Master item temuan hanya bisa diubah admin.

#### Catatan untuk Pengembangan Berikutnya

Rincian lokasi/area temuan **belum dibangun** di rilis ini; tabel dan kolomnya sudah
disiapkan sehingga penambahannya nanti tidak menuntut migrasi ulang. Notifikasi
lonjakan temuan juga ditunda sampai ada cukup data mingguan untuk menetapkan ambang
yang masuk akal — ambang yang keliru hanya membuat orang berhenti membaca notifikasi.

---

## Versi 2.25.0

**Tanggal Rilis:** 15 Agustus 2026

### Perubahan dari v2.24.0

Rilis ini menyiapkan MIC untuk **pengkinian data karyawan secara mandiri** menjelang
re-assessment. Intinya satu: karyawan memperbarui datanya sendiri lengkap dengan
buktinya, HR tinggal memverifikasi — bukan mengetik ulang dari berkas yang dikirim
lewat WhatsApp.

#### Data Pendidikan Dipecah Jadi Kolom Terpisah

Kolom pendidikan selama ini berupa teks bebas. Dari 202 karyawan, 177 baris terisi
dengan **120 nilai berbeda** — bercampur antara jenjang, nama sekolah, jurusan, dan
tahun lulus dalam satu tulisan ("S1 Universitas Gajah Mada (2015)", "SMK Listrik",
"UNIBA"). Akibatnya jenjang tak bisa dihitung dengan benar, dan sebagian karyawan
bahkan tak diketahui jenjangnya karena yang tercatat hanya nama kampus.

- Sekarang terpisah: **Jenjang** (dipilih dari daftar SD sampai S3), **Nama Sekolah /
  Perguruan Tinggi**, **Jurusan / Fakultas**, **IPK**, dan **Tahun Lulus**.
- IPK hanya diminta untuk jenjang D1 ke atas — lulusan SMA/SMK tidak dipaksa mengisi
  nilai yang memang tak mereka punya. Bila jenjang diturunkan, IPK ikut dibersihkan
  agar tidak tertinggal sebagai angka yang menyesatkan.
- Data lama **tidak ditebak-tebak**. "UNIBA" tidak bisa dipastikan D3 atau S1, jadi
  pengisiannya diserahkan ke karyawan yang bersangkutan.

#### Nomor Identitas & Dokumen Wajib

- Kolom baru **No. Kartu Keluarga**, **No. NPWP (15 digit)**, dan **No. NPWP-16**.
  Nomor KTP tetap memakai kolom yang sudah ada.
- NPWP lama dan NPWP-16 disimpan **terpisah**, tidak lagi bercampur dalam satu kolom.
  Karena NPWP-16 untuk WNI sama dengan NIK, sistem otomatis menandai bila keduanya
  berbeda — pertanda salah ketik yang selama ini baru ketahuan saat pelaporan pajak.
- **KTP, Kartu Keluarga, dan NPWP kini wajib diunggah.** Kelengkapannya tampil sebagai
  kartu penanda di halaman profil, dan hanya dihitung lengkap setelah HR memverifikasi.
- Setiap dokumen hanya boleh satu per karyawan. Yang sudah diunggah otomatis terkunci
  agar tak ada berkas ganda yang harus ditolak HR satu per satu.

#### Nomor Dibaca Otomatis dari Foto atau PDF

Karyawan cukup melampirkan kartunya — nomor 16 digit dibaca sendiri oleh sistem.

- Seluruh pembacaan berjalan **di perangkat karyawan**. Foto KTP, Kartu Keluarga, dan
  NPWP tidak pernah dikirim ke layanan luar mana pun.
- Mendukung foto maupun PDF. Untuk dokumen terbitan digital yang punya lapisan teks
  (mis. NPWP elektronik dari DJP), nomornya diambil **persis** tanpa risiko salah baca.
- Satu kartu NPWP mengisi dua kolom sekaligus (15 digit dan NPWP-16).
- Hasilnya selalu diperlakukan sebagai **usulan yang wajib dicocokkan** dengan kartu
  asli. Bila sistem tidak yakin, kolomnya dibiarkan kosong — lebih baik daripada
  menyodorkan angka keliru yang terlihat meyakinkan.

#### Sertifikat Keahlian Bisa Diajukan Sendiri

Sebelumnya sertifikat hanya bisa diinput HR. Kini karyawan mengajukan sendiri dan HR
memverifikasi, dengan data yang cukup untuk diolah — bukan sekadar diarsipkan.

- Field baru: **Jenis** (Kompetensi/BNSP, K3, Pelatihan, Profesi, Lisensi, Penghargaan),
  **Bidang Keahlian**, **Level** (Dasar/Menengah/Lanjutan atau KKNI 1–9),
  **URL Verifikasi**, dan **Pembiayaan** (perusahaan atau pribadi).
- Masuk ke Kotak Persetujuan sebagai sumber persetujuan ke-10.
- Penolakan wajib disertai alasan, dan alasannya terbaca oleh karyawan.
- Sertifikat yang sudah diverifikasi tidak bisa dihapus sendiri oleh karyawan.

#### Satu Pintu untuk Data dan Berkasnya

Data dan buktinya kini diajukan bersamaan lewat **Ajukan Perubahan Data** — kartu
dilampirkan tepat di baris nomornya, ijazah dan transkrip di blok pendidikannya.

- Mengubah nomor identitas **wajib** melampirkan kartunya; mengubah data pendidikan
  wajib melampirkan ijazah (dan transkrip untuk D1 ke atas). Sebelumnya HR menyetujui
  klaim pendidikan tanpa pernah melihat berkas apa pun.
- Tidak diminta ulang bila berkasnya sudah ada, sehingga mengoreksi tahun lulus saja
  tak memaksa mengunggah ijazah untuk kedua kalinya.
- Halaman verifikasi HR menyandingkan nomor dengan kartunya, dan menandai bila nomor
  belum diisi padahal kartunya sudah masuk — atau sebaliknya.
- Form unggah menyusut menjadi **Unggah Dokumen Lain**, khusus dokumen di luar daftar
  wajib, supaya tidak ada dua pintu untuk berkas yang sama.
- Dokumen yang ditolak bisa dibersihkan sendiri oleh karyawan setelah alasannya dibaca.

#### Kotak Persetujuan untuk Aplikasi Mobile

- Endpoint `GET /api/approvals` menyatukan seluruh tunggakan persetujuan dalam satu
  panggilan, memakai aturan akses yang sama persis dengan web.
- Ini melengkapi Fase 0 rencana aplikasi mobile di sisi backend. Sisanya tinggal
  penyiapan Firebase untuk push notification.

#### Perbaikan

- Modal **Ajukan Perubahan Data** tidak bisa di-scroll dan tombol kirimnya terpotong di
  layar kecil. Penyebabnya ada sejak modal itu dibuat, hanya belum terlihat selama
  isinya masih muat di layar.
- Tautan "Lihat" pada dokumen yang ditolak mengarah ke berkas yang sudah dihapus.

---

## Versi 2.24.0

**Tanggal Rilis:** 2 Agustus 2026

### Perubahan dari v2.23.0

#### Hak Menyetujui Kini Bisa Diberikan Per Orang

Sebelumnya hak menyetujui hanya menempel pada **role** (mis. izin `can_approve_events`)
atau pada kolom role lama (`admin`/`manager`). Karena satu role dipakai bersama banyak
orang, memberi hak menyetujui ke satu orang otomatis ikut memberikannya ke semua
pemegang role yang sama — tidak cocok dengan kondisi di WBL, di mana jabatan yang sama
belum tentu punya kewenangan yang sama.

- Form **Akses Menu Tambahan** (per user) dan **Akses Menu** (per departemen) kini punya
  kolom ketiga: **Setujui**, di samping Lihat dan Edit.
- Hak ini berlaku di modul Event, Media Promo, PIP, Kontrak/Legal, dan Creative
  (standalone maupun per event).
- Bersifat **tambahan** — semua hak yang sudah berjalan lewat role tidak berubah sama
  sekali; tak ada satu pun user yang kehilangan akses.
- Kotak Persetujuan, badge angka di menu, dan cron pengingat tunggakan ikut membaca hak
  baru ini, jadi tampilannya konsisten dengan halaman modulnya.
- **Notifikasi** pengajuan juga dikirim ke pemegang hak "Setujui" — sebelumnya penerima
  notifikasi hanya diambil dari izin role, sehingga pemegang hak per-orang bisa melihat
  item di Kotak Persetujuan tanpa pernah menerima pemberitahuan.

#### Salin Akses dari User Lain

Menyiapkan akses karyawan baru dari nol mudah ada yang terlewat (kasus tim HR yang
belum diberi akses lengkap). Di halaman Akses Menu Tambahan kini ada pilihan
**"Samakan dengan user lain"** — pilih user yang perannya serupa, akses tersalin
seluruhnya, lalu tinggal disesuaikan. Daftar pilihan menampilkan jumlah menu tiap user
sebagai bahan pertimbangan.

#### Halaman Tinjauan Hak Akses

Menu baru **Tinjau Hak Akses** (`/users/akses`, admin) untuk peninjauan berkala:

- Matriks per menu: departemen mana yang punya, user mana yang dapat grant khusus, dan
  **siapa saja yang boleh menyetujui** di modul itu. Menu tanpa approver ditandai
  "hanya Admin".
- Daftar admin ditampilkan terpisah, karena admin melewati semua pengaturan akses.
- Kode ringkas L/E/S (Lihat/Edit/Setujui); user nonaktif dicoret.
- Bisa dicetak untuk dokumentasi audit.

#### Pembersihan Akses Sisa Saat Pindah Departemen

- Menyimpan perubahan departemen seorang user yang masih memegang akses khusus kini
  mengarahkan admin langsung ke halaman aksesnya, disertai peringatan berisi jumlah
  akses lama yang perlu ditinjau. Sebelumnya akses lama diam-diam ikut terbawa.
- Halaman Tinjauan menandai akses khusus yang **sudah dicakup** akses departemennya
  (biasanya sisa pindah dept) dan menyediakan tombol **Bersihkan** untuk menghapusnya
  sekaligus.

---

## Versi 2.23.0

**Tanggal Rilis:** 2 Agustus 2026

### Perubahan dari v2.22.0

Fokus rilis ini: **MIC menjadi proaktif**. Sebelumnya banyak alur menunggu orang membukanya — komentar, pengajuan, dan peringatan bisa menggantung berhari-hari tanpa ada yang tahu. Sekarang informasi mendatangi orangnya, dan semua yang menunggu keputusan berkumpul di satu tempat.

#### Lonceng Notifikasi (semua halaman)

- Ikon lonceng di kanan atas dengan **jumlah notifikasi belum dibaca**, daftar 20 terbaru, dan "Tandai semua dibaca".
- Klik notifikasi → langsung menuju item yang dimaksud.
- Notifikasi dikelompokkan per jenis: persetujuan masuk, hasil keputusan, komentar, dan pengingat.

#### Notifikasi pada Modul yang Sudah Ada

- **Progress Report** (sebelumnya **tanpa notifikasi sama sekali** — paling rawan terlewat): komentar Dept Head → Deputy, balasan Deputy → Dept Head, program kerja di-flag ke GM, dan catatan GM → Deputy. Divisi tanpa Deputy: komentar otomatis naik ke GM, catatan GM turun ke Dept Head.
- **Persetujuan masuk**: Request Media Promo (ke approver), Template & Form Appraisal (ke HR / penilai berikutnya), Pengajuan perubahan data karyawan (ke HR).
- **Hasil keputusan kembali ke pengaju beserta alasannya**: Media Promo, Event, pengajuan data karyawan, template appraisal, dan rilis hasil penilaian ke karyawan.
- **Pengingat terjadwal** kini juga masuk lonceng (sebelumnya hanya email/log): review PIP H-1, Progress Report belum diperbarui (Senin), dan dokumen Legal mendekati kedaluwarsa.

#### Kotak Persetujuan Terpadu (menu baru)

- Halaman **Kotak Persetujuan** mengumpulkan semua yang menunggu keputusan Anda dari **8 sumber**: Media Promo, Event, Appraisal (template, finalisasi HR, penilaian yang diteruskan ke Anda), Pengajuan data & dokumen karyawan, PIP, IDP, dan Review dokumen Legal.
- Diurutkan **paling lama menunggu di atas**, dengan penanda **"Perlu segera"** untuk yang sudah ≥7 hari menggantung atau yang memang giliran Anda.
- Ringkasan jumlah + sebaran modul, serta filter per modul.
- Isi halaman menyesuaikan hak akses masing-masing pengguna — hanya menampilkan yang memang bisa ditindaklanjuti.

#### Pengingat Persetujuan Menggantung

- Notifikasi saat pengajuan masuk hanya menyala sekali; bila terlewat, item bisa menggantung tanpa ada yang tahu. Kini ada **pengingat harian**: satu rangkuman per penyetuju berisi jumlah tunggakan dan item tertua, dikirim untuk item yang sudah **≥3 hari** menunggu (maksimal satu kali per hari, tidak spam).
- **Eskalasi otomatis**: bila masih menggantung **≥14 hari**, atasan langsung penyetuju ikut diberi tahu.
- **Angka penanda** pada menu Kotak Persetujuan sehingga jumlah yang menunggu terlihat tanpa perlu membuka halamannya.

#### Laporan Post Event — Format Resmi

- **Blok tanda tangan** Disusun / Diperiksa / Mengetahui (Dept Head, Senior Manager & Deputy GM, GM) lengkap dengan tempat dan tanggal — sebelumnya hanya baris "Disusun oleh".
- Ukuran halaman A4 baku, **judul tabel berulang** di tiap halaman cetak, dan identitas laporan di kaki setiap halaman.
- **Seluruh tanggal kini berbahasa Indonesia** (sebelumnya bercampur bahasa Inggris, mis. "Saturday, 02 August 2026" → "Sabtu, 2 Agustus 2026").

#### Perapian Internal

- Tiga laporan bulanan (Loyalty, Sponsorship, Traffic) kini memakai komponen tampilan bersama seperti laporan Parkir — **tampilan tidak berubah sama sekali**, tetapi pemeliharaan jadi satu sumber.
- Perbaikan dropdown **Area Kinerja** pada form template Appraisal yang teksnya terpotong.
- Perbaikan keamanan: token formulir kini ikut diperbarui setelah interaksi notifikasi, sehingga formulir yang sedang dibuka tidak gagal terkirim.

> Catatan modul Boards/Kanban: sempat dibangun pada siklus ini lalu **dibatalkan** karena alurnya tumpang tindih dengan modul yang sudah ada (Progress Report, Media Promo, Sponsorship). Dokumen desainnya disimpan sebagai arsip.

---

## Versi 2.22.0

**Tanggal Rilis:** 20 Juli 2026

### Perubahan dari v2.21.0

#### Laporan Bulanan — 5 Modul (Cetak Resmi)

Laporan bulanan format formal siap cetak (A4 landscape) untuk alur pelaporan **Dept Head → Deputy GM → GM**, masing-masing dengan KPI, **ringkasan analisa otomatis**, grafik tren 6 bulan & harian, dan **kolom tanda tangan otomatis** dari data karyawan:

- **Program Loyalty** (Summary → Laporan Bulanan) — KPI member/voucher/hadiah + nilai realisasi vs budget, rekap program baru per mall, pembanding bulan lalu & kumulatif vs target untuk program multi-bulan.
- **Sponsorship** (Summary → Laporan Bulanan) — sponsor deal, nilai komitmen vs penerimaan (sisa komitmen belum cair), pipeline P/N/K/L/B, capaian target, tabel Support Event.
- **Traffic Pengunjung** (Summary → Laporan Bulanan) — total per mall + komposisi, weekday vs weekend, per jam, per pintu, **traffic selama event berlangsung**, rekap harian.
- **Pendapatan Parkir** dan **Traffic Kendaraan Parkir** (halaman Summary masing-masing) — **dua laporan terpisah sesuai pelapornya**: pendapatan (per jenis, casual vs member, metode pembayaran) dan kendaraan (bayar vs langganan, lama parkir, gate tersibuk). Dilengkapi peringatan otomatis bila ada hari tanpa data SPI.

#### Tanda Tangan Laporan

- Penandatangan ditentukan **dept pemilik modul** (bukan siapa yang mencetak): Disusun = Dept Head, Diperiksa = **Senior Manager divisi & Deputy GM berdampingan** (satu kolom, bila divisi punya Senior Manager), Mengetahui = GM.
- Program loyalty & sponsorship standalone kini punya pilihan **Mall** (eWalk/Pentacity/Keduanya) di form — dasar rekap program per mall di laporan.

#### Navigasi — Sidebar Accordion

- Sidebar kini **accordion per section**: judul section bisa dibuka/tutup, section halaman aktif otomatis terbuka, dan pilihan tiap user diingat browser — daftar menu admin yang semula ~50 baris kini ringkas tanpa scroll.

> Catatan deploy: jalankan `php spark migrate` (2 migrasi kolom `mall` di loyalty & sponsorship).

---

## Versi 2.21.0

**Tanggal Rilis:** 12 Juli 2026

### Perubahan dari v2.20.0

#### Progress Report — Dashboard Rekap

- Halaman baru **Dashboard** (`/work-report/dashboard`) untuk semua peran dengan cakupan sesuai jabatan: Admin & GM melihat semua divisi (bisa filter), Deputy melihat divisinya, Dept Head melihat departemennya.
- Berisi **KPI** (program aktif, status, lewat target, lama tak update), **grafik status per divisi**, **tren update mingguan (12 minggu)**, dan tabel **keaktifan update per departemen**.
- Angka dashboard dijamin konsisten dengan daftar: program yang di-assign Deputy ke sebuah dept ikut terhitung di dashboard Dept Head, dan grafik tren tidak lagi menghitung program yang sudah diarsipkan.

#### Progress Report — Tab Arsip & Dihapus

- Daftar program kerja kini bertab **Aktif | Arsip | Dihapus**. Program berstatus Selesai/Dibatalkan **otomatis diarsipkan setelah 30 hari** sejak update terakhir; tombol **Arsipkan** tersedia untuk arsip manual.
- **Hapus terlacak**: program yang dihapus pindah ke tab Dihapus lengkap dengan nama & waktu penghapus; **Admin dapat memulihkan** dan program kembali ke daftar **Aktif**.
- **Batal Arsip** berlaku juga untuk program yang terarsip otomatis — program benar-benar kembali aktif (tidak langsung tertangkap rule auto lagi) sampai ada update baru.
- **GM mendapat tab Arsip** — program yang pernah ditampilkan Deputy dan sudah selesai tetap dapat ditelusuri GM, tidak hilang diam-diam setelah 30 hari.
- **Notifikasi pesan menjangkau arsip**: titik merah pada tab Arsip dan badge *"pesan baru"* di daftar arsip bila ada komentar GM/Deputy/Dept Head yang belum dibaca pada program terarsip.

#### Progress Report — Foto Bukti Update

- Update progress kini bisa melampirkan **foto bukti** (khusus gambar, maksimal 5 foto @ 5 MB) yang tampil pada riwayat update.
- Penyimpanan dibuat **atomik**: bila upload foto gagal, update tidak tersimpan setengah jadi — pengguna mendapat pesan jelas dan cukup mengulang sekali.

#### Tampilan Mobile — Pola Kartu

- Tabel pada modul Events, Data Karyawan, Stok (barang, voucher, mutasi), Users, dan Progress Report Admin berubah menjadi **kartu** di layar ponsel (≤576 px) agar mudah dibaca tanpa geser horizontal.
- **Checkbox "Bandingkan Event" tetap tersedia di mobile** (menempel di pojok kartu) — fitur compare tidak lagi hilang di ponsel.
- Polish kecil menyeluruh: header halaman menyesuaikan lebar, breadcrumb dipangkas rapi, kolom sekunder disembunyikan di layar kecil.

#### Activity Log

- Perbaikan pencatatan log modul **Legal** (argumen tertukar membuat kolom aksi kosong) termasuk perbaikan data lama.
- Kolom aksi dilonggarkan (ENUM → VARCHAR) sehingga aksi seperti *approve, reject, submit, export, upload, send email* tercatat benar — lengkap dengan **badge warna** dan **opsi filter** barunya di halaman Activity Log.

#### Keandalan & Performa

- Penghitungan jumlah tab (Aktif/Arsip/Dihapus) dan pemuatan riwayat update dioptimalkan (query ringan & batch) — halaman daftar Progress Report lebih hemat query.
- Dashboard menolak akun Deputy yang belum terhubung ke divisi (sebelumnya berpotensi menampilkan data seluruh divisi).

> Catatan deploy: jalankan `php spark migrate` (5 migrasi baru) dan pastikan folder `public/uploads/work_report/` writable.

---

## Versi 2.20.0

**Tanggal Rilis:** 11 Juli 2026

### Perubahan dari v2.19.0

#### Progress Report — Eskalasi ke GM tanpa Deputy

- Program kerja dari **divisi yang belum punya Deputy GM** kini **otomatis tampil di halaman GM** (ditandai *"Otomatis · divisi tanpa Deputy"*), sehingga laporan tak lagi "nyangkut" saat sebuah divisi belum memiliki Deputy GM.
- Divisi yang sudah punya Deputy GM tetap melalui proses kurasi seperti biasa (Deputy yang memilih/flag program kerja mana yang ditampilkan ke GM). Perilaku lama tidak berubah.

#### Progress Report — Perbaikan Tampilan Mobile

- Seluruh halaman Progress Report (Dept Head, Deputy GM, GM) dirapikan untuk layar ponsel: tombol aksi (Tambah Program Kerja, Pilih Semua, Salin Laporan, Flag, Komentar, Detail) tak lagi berdesakan/terpotong, dan kartu program kerja lebih lega dibaca.

#### Dokumentasi & Perencanaan

- Disusun **dokumen desain modul "Boards"** (papan tugas kolaboratif ala Trello) beserta diagram ERD, sebagai fondasi pengembangan mendatang. Modul ini dirancang berdiri sendiri dan tidak memengaruhi modul yang sudah ada.

### Perubahan dari v2.18.0

#### Progress Report — Akses Manajer Divisi (tanpa departemen)

- Karyawan yang membawahi **divisi tanpa departemen** (mis. Senior Manager pembina divisi) kini otomatis mendapat **tampilan Progress Report se-divisi** — melihat seluruh program kerja dari semua departemen di bawah divisinya, sebelumnya tidak punya halaman yang sesuai (selalu ditolak "belum terhubung ke departemen").
- Manajer divisi tersebut dapat **melihat dan berkomentar**, tetapi **tidak dapat mem-flag** program kerja ke GM — flag tetap hak **Deputy GM** karena flag adalah status bersama per-program kerja (agar tidak saling menimpa). Bagi manajer divisi, tombol flag diganti indikator status **"Tampil di GM"** yang bersifat baca-saja.

#### Progress Report — Komunikasi Dua Arah Dept Head ↔ Deputy

- **Dept Head kini bisa membalas/berkomentar kepada Deputy GM**, tidak lagi hanya membaca. Panel di halaman detail program kerja menjadi **"Komunikasi dengan Deputy"** dengan kolom kirim komentar; komentar milik sendiri ditandai **"(Anda)"**.
- Deputy GM menerima **badge notifikasi "balasan Dept"** pada halaman divisi saat Dept Head mengirim komentar baru; badge otomatis hilang setelah thread dibuka.
- Perhitungan notifikasi diperbaiki agar komentar milik sendiri tidak terhitung sebagai pesan belum dibaca.

### Perubahan dari v2.17.0

#### People — Talent Portfolio 9-Box

- Fitur baru **Talent Portfolio** berbasis matriks **9-Box (Performance × Potential)** — penilaian posisi karyawan pada skala 1–3 untuk dua dimensi, menghasilkan 9 kuadran (mis. Star, Core, Low Performer).
- Input talent berjenjang: **atasan langsung** mengisi penilaian karyawan di bawahnya, menggunakan rantai atasan yang sama dengan appraisal. Admin dapat melihat seluruh peta talent.
- Inbox berjenjang: notifikasi karyawan belum dinilai muncul di dashboard atasan masing-masing.
- Akses halaman talent dikelola via `talent_viewers` (role admin).

#### People — Perbaikan Input Karyawan

- **Fix dropdown jabatan** tidak menampilkan posisi company-level (General Manager, Direktur, Sekretaris GM) saat tambah/edit karyawan. Posisi tanpa dept/divisi kini muncul otomatis di dropdown bila dept & divisi tidak dipilih, dan tersembunyi bila dept/divisi dipilih.

#### People — Perbaikan Manajemen Akun

- **Fix akun tidak bisa dibuat ulang** setelah akun karyawan dihapus dari menu Users. Sebelumnya `user_id` di tabel `employees` tidak di-clear saat akun dihapus, sehingga sistem menganggap karyawan masih punya akun.
- **Fix email notifikasi akun**: `setFrom()` kini dipanggil eksplisit agar header pengirim konsisten, ditambah log debug bila SMTP gagal kirim.
- Teks email notifikasi: dihapus frasa "oleh HR" — cukup "Akun login Anda untuk sistem Mall Intelligence Center telah dibuat."

---

## Versi 2.17.0

**Tanggal Rilis:** 3 Juli 2026

### Perubahan dari v2.16.0

#### People — Riwayat Training per Karyawan

- Fitur baru **input riwayat training langsung di profil karyawan** — untuk training **eksternal** atau training **lama** yang terjadi sebelum modul Training (berbasis program) dibuat. Tidak perlu membuat program dulu.
- Di profil karyawan, kartu **Riwayat Training** kini punya tombol **Tambah**: isi nama training, tipe (eksternal/internal), penyelenggara, tanggal, unggah **sertifikat** (opsional), dan catatan.
- Kartu Riwayat Training **menggabungkan dua sumber**: peserta **program internal** (dari modul Training, badge "Program", read-only + kehadiran & nilai pre/post) dan **input manual** (badge "Manual", bisa dihapus, sertifikat bisa dibuka).

#### Perbaikan — Simpan Data Karyawan

- Fix **crash "Whoops!"** saat menambah/mengedit karyawan bila form tidak mengirim salah satu field (mis. dropdown **Divisi** kosong/nonaktif pada departemen tanpa divisi). Sebelumnya proses simpan gagal total — termasuk field lain seperti Email Kerja ikut tak tersimpan. Kini seluruh input ditangani dengan aman.

---

## Versi 2.16.0

**Tanggal Rilis:** 3 Juli 2026

### Perubahan dari v2.15.0

#### Laporan Post Event — Section Traffic & Perbaikan KPI

- Section baru **"Performa Event — Traffic & Kendaraan"** di Laporan Post Event: total/rata-rata/puncak pengunjung + tabel harian pengunjung dan kendaraan per jenis. Data mengikuti pemetaan tanggal & mall event (konsisten dengan halaman Summary).
- **Fix KPI Budget Realisasi**: realisasi Dekorasi/VM sebelumnya terlewat dari total (padahal Total Budget sudah termasuk VM) — kini ikut dihitung, angka tidak lagi under-report.
- **Margin Profit** kini dihitung dari biaya **realisasi (aktual)**, bukan budget rencana — sesuai sifat laporan pasca-event. Diterapkan konsisten di **Laporan Post Event** dan **Summary Event**. Label diperjelas "Revenue − Realisasi". Ringkasan bulanan (`monthly`) tetap basis budget rencana.

#### Traffic Kendaraan — Otomatis dari SPI

- Menu **Input Kendaraan manual dihapus**. Tabel `daily_vehicles` (sumber data kendaraan di Event Summary) kini **dicerminkan otomatis** dari data parkir SPI (`spi_vehicle_daily`) setiap kali sinkronisasi berjalan.
- Command `mic:spi-sync` menambah opsi **`--mirror-only`** untuk backfill historis dari salinan lokal tanpa menarik ulang dari server SPI (instan).

#### Revenue Parkir — Anti-Hang

- Halaman **Revenue Parkir** kini murni membaca dari database (read-only), tidak lagi melakukan *fetch live* ke server SPI saat data bulan berjalan belum tersync. Menghilangkan gejala halaman "loading" berkepanjangan saat SPI lambat/tidak responsif.

#### Hak Akses — Penyederhanaan

- Klasifikasi menu (standalone vs per-event) dipusatkan di `SectionConfig` sebagai **sumber tunggal** — mengurangi duplikasi saat menambah menu baru.
- Saat akses departemen diubah, notifikasi kini menyebut **berapa user yang harus login ulang** agar perubahan berlaku.

#### PWA — Perbaikan Keamanan Cache

- Service worker **berhenti menyimpan (cache) halaman HTML** hasil navigasi. Sebelumnya halaman ter-autentikasi bisa tersimpan di cache browser dan berpotensi tampil ke pengguna lain pada perangkat bersama. Kini navigasi selalu mengambil dari jaringan; offline hanya menampilkan halaman offline.
- Versi service worker mengikuti versi rilis agar cache lama otomatis dibersihkan tiap update.

#### Perbaikan Lain

- **Fix: Email Kerja karyawan** tidak tersimpan saat tambah/edit karyawan (field tidak terbaca oleh controller meskipun kolom & konfigurasi model sudah benar). Kini tersimpan pada create maupun edit.
- **Bersih-bersih**: menghapus kode lama yang sudah tidak terpakai (modul baseline/tracking per-section yang tak lagi memiliki rute dan memanggil fungsi yang sudah tidak ada).

---

## Versi 2.15.0

**Tanggal Rilis:** 30 Juni 2026

### Perubahan dari v2.14.0

#### Progress Report — Penyempurnaan UX

- Field **Perkembangan Minggu Ini** dan **Hambatan** diubah menjadi `textarea` 3 baris — mendukung teks multi-baris dengan Enter.
- Field persentase progres dilengkapi tanda **%** (input-group addon) agar lebih jelas satuannya.
- Istilah "inisiatif" diganti seragam menjadi **"program kerja"** di seluruh tampilan (index, division, deputy, GM, admin) dan user guide.
- **Checkbox per kartu** untuk memilih program kerja yang akan disalin ke clipboard — default tidak tercentang, ada tombol "Pilih Semua / Batal Pilih".
- **Toast notifikasi** muncul di kanan bawah saat laporan berhasil disalin.
- Format salin laporan (WhatsApp) dikelompokkan per divisi → per departemen, mencantumkan status, progres %, catatan, hambatan, dan target.
- Data salin dibaca dari `data-*` attribute DOM (lebih reliable daripada PHP JSON embed yang sebelumnya selalu kosong).
- Fallback `document.execCommand('copy')` ditambahkan untuk lingkungan HTTP yang tidak mendukung `navigator.clipboard`.
- Fix indentasi baris ke-2 dan seterusnya pada teks multi-baris saat disalin (baris pertama `"   "`, baris lanjutan juga konsisten `"   "`).
- Fix: `deptView()` di `WorkReportController` mengembalikan redirect jika akun tidak terhubung ke data karyawan (sebelumnya throw error).

#### PWA — Aplikasi Dapat Diinstall

- MIC kini mendukung **Progressive Web App (PWA)** — dapat diinstall langsung dari browser tanpa App Store/Play Store.
- Platform yang didukung: Chrome/Edge di desktop (Windows/Mac), Chrome di Android, Safari di iOS/iPadOS.
- Komponen: `manifest.webmanifest` (name, icons, theme color, display standalone), `sw.js` (service worker network-first untuk navigasi, stale-while-revalidate untuk aset statis), halaman `offline.html` branded dengan auto-reconnect.
- Icon lengkap: 192px, 512px, 512px maskable (adaptive icon Android), apple-touch-icon.
- **User Guide PWA** baru — `UserGuide_PWA.pdf` — mencakup langkah install per platform, fitur offline, update otomatis, sesi, dan cara uninstall.

#### Fix Sidebar — Akses Menu

- Pengguna tanpa departemen (`dept_menus = null`) tidak lagi melihat link menu yang seharusnya tersembunyi.
- Perbaikan 9 kondisi null yang terbalik di `app/Views/layouts/main.php` — dari pola `|| $var === null` (salah, malah membuka akses) ke `|| ($var !== null && (...))`.

#### Fix Legal

- `LegalSpkController`: ganti `$this->db` → `db_connect()` sesuai pola CI4 (sebelumnya null reference error).
- `LegalReviewModel`: kolom `dept_id` → `department_id` di query (nama kolom yang benar di tabel `users`).
- Navigasi PKS: icon `bi-handshake` diganti `bi-people` (Bootstrap Icons 1.11.3 tidak memiliki `bi-handshake`).

---

## Versi 2.14.0

**Tanggal Rilis:** 28 Juni 2026

### Perubahan dari v2.13.0

#### Modul Legal — Restrukturisasi Sub-modul

Menggantikan sub-modul generik (Lease & Contract) dengan 6 entitas legal spesifik sesuai kebutuhan operasional PT. WBL:

- **Review SPK** (`/legal/spk`): Surat Perintah Kerja ke vendor — nomor SPK, nama vendor, deskripsi pekerjaan, nilai, PIC internal, tanggal terbit & selesai, status (draft/aktif/selesai/batal).
- **Perjanjian Kerja Sama** (`/legal/pks`): PKS dengan pihak eksternal — nomor PKS, pihak kedua, ruang lingkup, nilai, tanggal mulai & berakhir, expiry tracking.
- **PSM Mall** (`/legal/psm-mall`): Perjanjian Sewa Menyewa area mall — tenant, unit/lokasi, luas m², nilai sewa, periode bayar, per-mall (eWalk/Pentacity).
- **PSM Developer** (`/legal/psm-developer`): Perjanjian dengan pemilik/developer gedung — nama developer, objek perjanjian, nilai, pilihan per-mall atau keduanya.
- **PSM Gudang** (`/legal/psm-gudang`): Perjanjian sewa gudang — nama penyewa, lokasi, luas m², nilai sewa, expiry tracking.
- **Kontrak Sewa Pameran** (`/legal/kontrak-pameran`): Kontrak event/pameran — penyelenggara, nama event, lokasi area, per-mall, tanggal mulai–selesai, nilai sewa.

Sub-modul **Perizinan & Lisensi** dan **Review Dokumen** tetap ada tanpa perubahan.

#### Infrastruktur Legal

- Tabel lama `legal_leases` dan `legal_contracts` direname ke `_bak` (data historis aman).
- ENUM `legal_documents.entity_type` dan `legal_reviews.entity_type` diperluas untuk mendukung semua 6 tipe baru — upload dokumen dan Review workflow bisa di-link ke semua sub-modul.
- Dashboard Legal (`/legal`) diperbarui: 7 summary card (aktif + badge segera berakhir), tabel expiring mencakup semua sub-modul termasuk Kontrak Pameran.
- Sidebar navigasi diperbarui dengan 8 link baru.
- `legal:check-expiry` cron diperluas mencakup semua 7 entitas (termasuk Kontrak Pameran via `tanggal_selesai`).
- Semua `delete()` controller menggunakan database transaction — file fisik dihapus hanya setelah DB commit berhasil.

---

## Versi 2.13.0

**Tanggal Rilis:** 7 Juni 2026

### Perubahan dari v2.12.0

#### Modul Parkir — Split Jenis Kendaraan

- **Pintu masuk per jenis** (Live & Occupancy): panel aktivitas pintu masuk kini dibagi dua kolom — Motor (M01–M05, hijau) dan Mobil (M06–M09, cyan). Mapping gate ke jenis kendaraan disimpan sebagai konstanta di `SpiReportingService` (`GATE_MOTOR_MASUK`, `GATE_MOBIL_MASUK`).
- **Heatmap Mobil & Motor terpisah** (Occupancy): tambah dua heatmap baru dari `spi_live_snapshot.mobil_in` dan `motor_in` — rata-rata kepadatan per hari × jam untuk masing-masing jenis. Empat heatmap kini tampil sekaligus (Motor | Mobil baris atas, Arus Masuk | Total Okupansi baris bawah).
- **Sel heatmap diperbesar**: lebar 22px → 34px, font .6rem → .7rem agar angka 5 karakter (mis. `1,943`) terbaca penuh tanpa overflow.

#### Fix Import Traffic

- Tambah alias `'pintu flying tiger'` di `DOOR_MAP['pentacity']` untuk mengakomodasi perubahan nama pada file SPI PSV terbaru (sebelumnya `Pintu GF Flying Tiger`).

---

## Versi 2.12.0

**Tanggal Rilis:** 21 Juni 2026

Modul **Parkir (integrasi SPI)** — dashboard read-only data parkir Balikpapan Superblock dari sistem SPI Web Reporting, plus perekam data live independen untuk analisa & rekonsiliasi. Tambahan keamanan: auto-logout idle.

### Perubahan dari v2.11.0

#### Modul Parkir — Dashboard (read-only dari SPI)
- **Live** (`/parking/live`): okupansi real-time (kendaraan di dalam, slot tersedia mobil/motor terpisah), diperbarui tiap 15 detik via AJAX dengan overlay loading; alert merah saat sisa slot ≤ 200; panel aktivitas per-pintu (kumulatif hari ini).
- **Kendaraan — Summary**: tren harian per jenis, komposisi, Bayar (casual) vs Langganan (member), distribusi lama parkir, KPI (rata²/hari, hari puncak, weekday Sen–Kam vs weekend Jum–Min).
- **Revenue — Summary**: income Casual/Member/Total per periode, tren bulanan sejak 2023, income tahunan + statistik harian, rincian metode pembayaran.
- **Compare Periode**: banding MoM/YoY/custom — traffic & revenue, avg/hari, weekday/weekend, free/paid, ARPU, mix metode pembayaran (Δ share).
- **DB-first**: semua halaman histori baca dari arsip lokal (cepat), bukan live SPI; live hanya untuk halaman Live.

#### Modul Parkir — Perekam data live (cron, independen sesi)
- Command `mic:spi-snapshot` merekam snapshot live tiap ~10 menit (okupansi) + dashboard `/home` tiap ~30 menit (arus/pintu/jenis/payment) — jalan di server, tak tergantung user login.
- **Okupansi Intraday** (`/parking/occupancy`): grafik kepadatan per jam (mobil/motor/lainnya/total), income berjalan, arus Masuk vs Keluar per jam, heatmap 3-mode (Okupansi/Masuk/Keluar), per-pintu, rekonsiliasi EOD vs final SPI.
- **Rekaman vs SPI Final** (`/parking/recon`): analisa terpisah membandingkan data yang kita rekam dengan data final SPI (kendaraan masuk, income, metode pembayaran, per jenis) — selisih %, hanya untuk tanggal yang sudah final SPI (±H-3).

#### Sinkronisasi & Akses
- Command `mic:spi-sync` (backfill 2023→kini + cron harian) mengisi arsip lokal: qty/income harian & bulanan, payment, durasi, free per jenis.
- Tombol **"Tarik Data Terbaru"** di tiap halaman parkir — sync SPI on-demand dengan overlay progress & status (data baru / diperbarui / tidak ada).
- Hak akses parkir terpisah: **`parking_live`** (Live), **`parking_vehicles`** (traffic), **`parking_revenue`** (income) — bisa diatur per-departemen & per-user lewat Menu Access.

#### Keamanan
- **Auto-logout idle 60 menit** berbasis aktivitas user nyata (mouse/keyboard/scroll) — polling background tidak dihitung; peringatan modal 1 menit sebelum logout; sinkron antar-tab.

---

## Versi 2.11.0

**Tanggal Rilis:** 20 Juni 2026

Perbaikan tampilan responsif — fokus tablet (iPad portrait) & mobile.

### Perubahan dari v2.10.0

#### Tabel (global)
- **Semua tabel** otomatis dibungkus `table-responsive` (geser horizontal) lewat satu skrip di layout — menutup 30+ halaman bertabel (Stock, ROI, VM, Exhibitors, Competencies, EEI, Logs, dll) tanpa terpotong. Guard cetak agar laporan tidak ikut terpotong.

#### Dashboard Utama
- **Card "Shortcuts" dihapus**; **KPI Events** jadi full-width (2 kartu/baris di HP, 4/baris di tablet & desktop).
- Kolom **Market Intelligence** (Kurs/Makro · BBM · Indeks-Berita) kini stack di iPad portrait (yang sidebar-nya masih tampil → area konten ~570px), 3-kolom hanya di ≥992px.
- **Cuaca 7-hari**, **strip angka kunci ekonomi**, dan **tab Market Intelligence** jadi geser horizontal di layar ≤991px (tidak gepeng / tidak turun baris berantakan).

#### Traffic
- **Summary**: header & tombol preset filter membungkus rapi; panel Weekday/Weekend & per-pintu stack di HP dengan garis pemisah yang benar.
- **Compare**: header membungkus rapi; tabel perbandingan lebar geser horizontal.

#### Stock
- **Stock Barang** & **Stock Voucher**: header tombol membungkus; **header tiap batch voucher** (badge stok + tombol Edit/Import/Hapus) tidak lagi jebol di layar sempit.

---

## Versi 2.10.0

**Tanggal Rilis:** 20 Juni 2026

Rilis besar — modul HR/ESS, appraisal, org chart, dashboard utama lintas-dept, sinkronisasi hari libur otomatis, dan hardening keamanan menyeluruh.

### Human Resources & Employee Self-Service
- **ESS di halaman Profil** (kanan atas): karyawan lihat data pribadi & riwayat penilaian, **ajukan perubahan data** (approval HR), dan **upload dokumen** KTP/NPWP/KK/Ijazah (approval HR).
- **Buatkan Akun Login** dari data karyawan: password awal acak + **email onboarding** (logo MIC, kredensial, link login); bisa juga **tautkan ke akun user yang sudah ada**.
- **Dashboard Karyawan (HR)** khusus: grafik dengan **drill-down klik-grafik** ke daftar, chart per-project, panel **kontrak mendekati habis**, dan masa kerja >15 tahun.
- Navbar **dipisah** Human Resources vs People Development.
- Data karyawan: field profil baru (status kontrak, project/payroll, NIK KTP, pendidikan dropdown), **export CSV**, deteksi diskrepansi dokumen.

### Appraisal (Penilaian Kinerja)
- KPI + kompetensi **per jabatan**; penyusun template per dept head & deputy divisi.
- **Salin template**, **periode khusus per-orang**, **rilis** ke karyawan, catatan wajib saat kembalikan template.

### Org Chart
- **Export PNG & PDF** per divisi/dept, resolusi adaptif per browser, nama lengkap, pan/zoom.

### Dashboard Utama (lintas-dept)
- **Prakiraan cuaca 7 hari** Balikpapan (Open-Meteo) + **feels-like**, highlight **merah ≥38°**, dan breakdown **per jam hari ini** (auto-scroll ke jam sekarang).
- Disusun ulang jadi papan info bersama: **"Hari Ini di Mall"**, **"Hari Libur Terdekat"**, dan **Market Intelligence** sebagai segment tersendiri (tab Kondisi/Insight/Daya Beli/Segmen) + **strip angka kunci** ekonomi yang selalu terlihat lintas tab.

### Hari Libur Nasional
- **Sinkronisasi otomatis** dari feed kalender Google: tombol **"Tarik dari API"** di Admin + command cron **`mic:holidays-sync`** (jalan tiap awal bulan, sync tahun ini + tahun depan, dedup otomatis).

### Keamanan (hardening menyeluruh)
- **Paksa ganti password awal** di semua halaman; password awal **acak**.
- **File PII** (dokumen/foto/sertifikat karyawan, file legal & sponsorship) dipindah ke folder writable + **serve ber-auth**; akses publik langsung ditutup.
- **Akses menu per-user (override)** di atas akses departemen; **force-logout** otomatis saat akses user diubah atau akun dinonaktifkan.
- **GET→POST + CSRF** untuk seluruh aksi hapus/toggle (master admin, user, karyawan, event/ops, dll).
- Cookie **auto-Secure** saat HTTPS; gate rilis appraisal.

### Audit
- **ActivityLog menyeluruh**: Loyalty/Creative/Content event, Tema Periode, Stock Voucher, Legal review, Dashboard makro/BBM, dan ubah profil.

### Mobile
- **Scaffolding API mobile** (token auth + endpoint dashboard/events/approval).

---

## Versi 2.9.4

**Tanggal Rilis:** 13 Juni 2026

- **Realisasi loyalty**: foto bukti **wajib hanya untuk barang & voucher fisik** (item ber-`batch_id`); **e-voucher tidak perlu foto**. Berlaku di loyalty standalone & event. Hadiah/barang tetap selalu wajib foto.

---

## Versi 2.9.3

**Tanggal Rilis:** 12 Juni 2026

- **Daily Traffic (Security/input-only)**: panel read-only **Total per Pintu per Mall — Hari Ini** di halaman utama Traffic. Tetap patuh skema hanya data hari ini (tidak bisa lihat tanggal lain / Summary).

---

## Versi 2.9.2

**Tanggal Rilis:** 11 Juni 2026

- **Kartu Stok voucher**: kolom Referensi tampilkan **nama program** (bukan kode/id) + kolom **"Oleh"** (user pelaku mutasi); Kartu Stok barang juga ada kolom "Oleh".
- **Daftar Stock Voucher**: kode ter-assign menampilkan **user yang mendistribusikan**.
- **Loyalty standalone**: program yang **di-lock otomatis pindah ke tab Closed** (status nonaktif); unlock mengaktifkan kembali.
- **Sponsorship**: tampilkan tanggal input sponsor → tanggal realisasi terpenuhi + **durasi (hari)** sampai nilai deal tercapai.

---

## Versi 2.9.1

**Tanggal Rilis:** 11 Juni 2026

- Sponsor pada program sponsorship: capture & tampilkan **PIC** (user yang menambahkan).
- **Backfill** mutasi voucher fisik dari data kode lama (import/assign sebelum fitur log) agar Kartu Stok & Summary menampilkan riwayat yang sudah ada.

---

## Versi 2.9

**Tanggal Rilis:** 11 Juni 2026

### Stok Fisik — Summary & Kartu Stok

- Halaman **Summary Stok Fisik** (`stock/summary`): rekap gabungan barang & voucher fisik — stok tersedia, masuk/keluar (voucher + retur) per periode, nilai stok, dengan link ke Kartu Stok tiap item. Link di sidebar.
- **Kartu Stok per item** (barang & voucher): riwayat mutasi kronologis + saldo berjalan, filter periode.
- **Log mutasi voucher** baru (`stock_voucher_log`): tercatat otomatis saat import (masuk), distribusi manual/ via program (keluar), deassign/batal program (retur), hapus kode.
- Halaman Stock Voucher kini menampilkan **nama program** (bukan kode/id).

### Voucher — Batalkan Distribusi Manual + Permission

- Tombol **Batalkan** pada kode voucher yang didistribusi manual → kembali ke stok tersedia (untuk dialokasikan via program). Dikontrol permission baru **`can_deassign_voucher`** (per role).

### Loyalty & Sponsorship — Nama Pengisi + Foto Bukti

- **Nama pengisi** ditampilkan di semua entri realisasi loyalty (member, hadiah, voucher — standalone & event) dan realisasi **sponsorship** (PIC), otomatis dari user yang menginput.
- Realisasi **barang & voucher fisik** kini **wajib upload foto bukti** sebelum bisa disimpan (standalone & event); foto tampil sebagai thumbnail.
- Pencarian program di halaman Loyalty (cari lintas tab).

---

## Versi 2.8

**Tanggal Rilis:** 11 Juni 2026

### Creative & Design — Tanggal & Status Selesai Item

- Setiap item creative kini punya field **Tanggal** (berlaku semua tipe, termasuk master design/cetak/influencer) — penentu item masuk bulan apa di Summary Bulanan. Item digital tetap pakai `tanggal_take` sebagai fallback.
- Penanda **Selesai/Close** per item (checkbox + tanggal close otomatis), tampil sebagai badge di halaman Creative, summary, dan laporan cetak.
- **Summary Bulanan Creative** kini menyaring item standalone **per bulan** (berdasarkan tanggal item, atau bila ada aktivitas bulan itu) — item tanpa tanggal seperti master design tidak lagi "hilang"/salah bulan.
- (Migration: kolom `tanggal`, `is_closed`, `closed_at` pada `creative_items`.)

### Summary Loyalty — Filter Program per Bulan

- Summary Bulanan Loyalty (layar & cetak) hanya menampilkan program yang **relevan dengan bulan terpilih** (rentang tanggal program overlap bulan itu, atau ada aktivitas member/voucher/hadiah di bulan itu). Sebelumnya program bulan lain (mis. Mei) ikut tampil di bulan Juni.

---

## Versi 2.7

**Tanggal Rilis:** 11 Juni 2026

### Perbaikan

- **Event pembuat tidak hilang**: user pembuat event kini tetap melihat event buatannya sendiri di daftar Event walau masih berstatus `pending` (menunggu persetujuan). Sebelumnya event `pending` hanya tampil bagi user yang bisa approve, sehingga event terlihat "hilang" oleh pembuatnya. Pembuat tetap tidak melihat event `pending` milik orang lain; ringkasan finansial per periode tetap menghitung event `approved` saja.

---

## Versi 2.6

**Tanggal Rilis:** 11 Juni 2026

### Perubahan dari v2.5

#### Summary Bulanan Creative & Design

- **KPI baru**: Engagement (likes+comments+shares+saves) + **engagement rate**, **CPM** (biaya per 1.000 impresi) & cost-per-reach, serta **serapan budget kumulatif** (realisasi s/d bulan ini ÷ budget).
- **Delta vs bulan lalu** pada KPI realisasi/reach/impressions, **grafik tren 6 bulan** (reach/impressions/engagement/realisasi), dan highlight **konten terbaik bulan ini**.
- **Analisa Otomatis** — narasi ringkas otomatis dari data (tren, engagement, serapan, efisiensi, rekomendasi). Tampil di layar & laporan cetak. (Berbasis aturan; disiapkan untuk di-upgrade ke analisa AI di kemudian hari.)
- Kolom **Engagement** per item di tabel digital; perbaikan label grafik "Budget vs Realisasi Bulan Ini (per Item)".
- **Laporan cetak disamakan** dengan tampilan layar (serapan, engagement, CPM, analisa).

#### Perbaikan

- **Tombol "Buat Event"**: kini menghormati permission **`can_create_event`**. Sebelumnya tombol hanya muncul untuk role admin/manager dan permission tersebut tidak berefek. Sekarang user dengan izin buat event (atau akses edit Content) melihat tombol dan dapat membuat event.
- **KPI Kendaraan** di Summary Bulanan (event) yang sebelumnya selalu menampilkan 0 (salah key) — diperbaiki.

---

## Versi 2.5

**Tanggal Rilis:** 10 Juni 2026

### Perubahan dari v2.4

#### Parameter Kendaraan Traffic

- Parameter kendaraan diubah menjadi: **Mobil, Motor, Box, Truk, Bus, Mobil Free, Motor Free**. Taxi dihapus; "Mobil Box" → "Box", "Truck" → "Truk"; ditambah **Mobil Free** & **Motor Free**.
- Berlaku di form input kendaraan, KPI & grafik summary, laporan cetak, export Excel, serta halaman compare. (Migration: kolom `total_taxi` dihapus, `total_mobil_free` & `total_motor_free` ditambah.)

#### Halaman User — Filter

- Ditambah filter di halaman User Management: pencarian nama/email (live), serta filter Role, Departemen, dan Status (Aktif/Nonaktif), dengan penghitung hasil dan tombol Reset. Berjalan client-side (instan).

---

## Versi 2.4

**Tanggal Rilis:** 10 Juni 2026

### Perubahan dari v2.3

#### Summary Loyalty — Analisa per Program

- **Analisa per program (per bulan)** — tiap program di halaman Summary Bulanan kini punya kotak analisa yang bisa diisi & disimpan langsung (AJAX), dengan badge status **terisi / belum diisi**.
- **Peringatan sebelum cetak** — bila masih ada program tanpa analisa, muncul peringatan jumlahnya dan konfirmasi saat menekan "Cetak Laporan" (tetap boleh lanjut).
- **Laporan cetak** kini menampilkan analisa di bawah ringkasan tiap program (atau "(belum diisi)").
- Disimpan di tabel baru `loyalty_summary_analysis`; perubahan tercatat di Activity Log.

#### Input Traffic — Mode Hari Ini untuk Security

- Department input-only (akses Daily Traffic **Edit tanpa View**, mis. Security) kini **hanya melihat input hari ini** — tanggal sebelumnya disembunyikan, filter bulan dihilangkan, dan form tanggal lampau dialihkan otomatis ke hari ini. Berlaku sama di tampilan desktop maupun mobile. User dengan akses View tetap melihat seluruh tanggal seperti biasa.

---

## Versi 2.3

**Tanggal Rilis:** 10 Juni 2026

### Perubahan dari v2.2

#### Input Traffic — Tampilan Mobile

- **Layout per-jam di HP** — pada layar ≤991px, form input traffic berubah dari tabel lebar (pintu × jam) menjadi kartu per-jam: tiap kartu = satu jam berisi semua pintu, dengan input besar ramah-sentuhan dan keypad angka (`inputmode="numeric"`). Desktop tetap memakai grid tabel seperti semula.
- **Bar Simpan menempel** di bawah layar saat mode mobile, menampilkan total berjalan. Deteksi via CSS viewport (bukan user-agent) sehingga otomatis menyesuaikan saat orientasi berubah.
- Input satu set tersinkron antar layout; layout tersembunyi dinonaktifkan saat submit sehingga data tidak terkirim ganda.

#### Activity Log — Pelacakan Perubahan & Label Modul

- **Diff nilai per-sel input traffic** — log perubahan traffic kini mencatat hanya sel (pintu·jam) yang berubah, lengkap nilai lama → baru.
- **Diff antar modul** — perubahan nilai yang sebelumnya tidak terlacak kini tercatat before→after: target Exhibition, assignment & target kompetensi, budget training, stok barang (tambah/realisasi), distribusi voucher; serta status before→after untuk aksi toggle/lock/unlock, approve/reject (Loyalty, Sponsorship, Media Promo, PIP, TNA, EEI, User, dll).
- **Label modul ramah-baca** — filter, badge, dan modal detail Activity Log kini menampilkan nama modul yang mudah dibaca (mis. "Assign Kompetensi (Dept)", "Request Media Promo") menggantikan nama tabel internal.

#### Summary Bulanan Loyalty

- **Benefit Tersalurkan (Rp)** — KPI baru: nilai realisasi rupiah dari voucher terpakai × nilai + hadiah dibagikan × nilai, beserta **% serapan budget** (berwarna sesuai tingkat serapan).
- **Delta vs bulan sebelumnya** — indikator naik/turun % pada kartu KPI (akurat lintas pergantian tahun).
- **Perbaikan**: grafik & tabel tren kini mengikuti tahun dari bulan yang dipilih (bukan selalu tahun berjalan); label bulan pada grafik tren kini berbahasa Indonesia.

---

## Versi 2.2

**Tanggal Rilis:** 9 Juni 2026

### Perubahan dari v2.1

#### Akses Department Security (Input Traffic Only)

- **Department input-only** — department dengan akses `can_edit` tanpa `can_view` pada menu Traffic (mis. tim Security outsource) kini hanya bisa menginput traffic pengunjung harian, tanpa bisa melihat Summary, Compare, Export, atau modul lain.
- **Penguncian halaman** — `Traffic::index()` boleh diakses inputter untuk masuk ke form input; Summary/Compare/Export/Print serta Input Kendaraan tetap memerlukan `can_view`.
- **Sidebar adaptif** — user input-only hanya melihat menu "Daily Traffic"; label Main beserta link Dashboard disembunyikan. Setelah login langsung diarahkan ke halaman input traffic (`Dashboard::index` redirect ke `/traffic`).
- **Form akses menu** — baris Traffic dikecualikan dari coupling otomatis "edit → view", sehingga admin bisa men-set department sebagai input-only. Modul lain tetap mengunci edit mengikuti view.

#### Department Outsource

- **Flag `is_outsource`** — kolom baru pada tabel `departments`. Department yang ditandai outsource (mis. Security) disembunyikan dari seluruh dropdown People Development & struktur organisasi (Employees, Org Chart, PIP, IDP, TNA/EEI, Competencies, Training, Divisi, Jabatan, Other Cost) via `DepartmentModel::selectable()`.
- **Admin tetap penuh** — manajemen Users & Departments tetap menampilkan semua department termasuk outsource.
- **Checkbox di form** — opsi "Departemen outsource" tersedia saat menambah maupun mengedit department.

---

## Versi 2.1

**Tanggal Rilis:** 29 Mei 2026

### Perubahan dari v2.0

#### Modul Baru — Legal

- **Dashboard Legal** (`/legal`) — ringkasan 3 sub-modul arsip dengan kartu jumlah aktif, draft, dan expired per modul; tabel terpadu dokumen yang akan berakhir dalam 30 hari (H-30/H-7).
- **Perjanjian Sewa** (`/legal/leases`) — CRUD perjanjian sewa tenant: nomor kontrak, nama tenant, nomor unit, jenis sewa (tahunan/bulanan/harian), nilai sewa, periode pembayaran, tanggal mulai–berakhir, status (active/draft/expired/terminated), catatan. Upload/download dokumen (scan fisik/PDF).
- **Perizinan & Lisensi** (`/legal/permits`) — CRUD izin dan lisensi operasional mall: nama izin, nomor, instansi penerbit, tanggal terbit, tanggal berakhir (opsional = berlaku tetap), status, catatan. Upload/download dokumen.
- **Kontrak Vendor** (`/legal/contracts`) — CRUD kontrak vendor/supplier: nama vendor, nomor kontrak, jenis kontrak, nilai kontrak, mall terkait (eWalk / Pentacity / keduanya), tanggal mulai–berakhir, status, catatan. Upload/download dokumen.
- **Dokumen Polimorfik** — satu tabel `legal_documents` melayani ketiga entitas (lease/permit/contract) via `entity_type` + `entity_id`. Upload PDF/scan, download, delete dengan hapus fisik otomatis.
- **Expiry Badge** — badge warna otomatis: merah "H-X hari" (≤7 hari), kuning "H-X hari" (8–30 hari), hijau "Berlaku", abu "Berlaku Tetap" (tanpa tanggal berakhir).
- **Spark Command `legal:check-expiry`** — cron command harian yang mengecek semua entitas Legal yang akan berakhir ≤30 hari dan menulis peringatan ke `activity_logs` dengan level KRITIS (H-7) atau PERINGATAN (H-30). Skip duplikat pada hari yang sama.

#### Modul Baru — Review Kontrak

- **Index Review** (`/legal/reviews`) — daftar review dengan 4 tab: Semua, Perlu Tindakan Saya, Di-assign ke Saya, Saya Buat. Badge status (Draft/In Review/Perlu Revisi/Final/Signed).
- **Buat Review** — form buat review baru dengan upload dokumen v1 wajib, deskripsi, nama pihak kedua, dan pilih reviewer internal (multi-select). Versi pertama otomatis ter-assign.
- **Alur Bolak-Balik** — reviewer bisa Minta Revisi (status → `revision`) atau Finalisasi (status → `final`). Drafter upload versi baru (status → `in_review`). Semua aksi dicatat sebagai komentar berjenis `request_revision` / `mark_final` di thread.
- **Versioning Dokumen** — riwayat versi lengkap per review (versi ke-N, uploader, tanggal, catatan perubahan). Versi terkini selalu tampil di panel kiri; riwayat versi (>1) ditampilkan di card terpisah.
- **Thread Komentar** — diskusi internal berupa komentar bersarang (reply). Komentar internal dan komentar aksi (revisi/finalisasi) dibedakan secara visual.
- **Share Link Eksternal** — generate token 64-char (`bin2hex(random_bytes(32))`). Pihak kedua mengakses `/legal/ext/{token}` tanpa login: download dokumen terkini + baca thread + kirim komentar dengan nama. Link bisa diaktifkan/nonaktifkan kapan saja; otomatis nonaktif saat status `signed`.
- **Tandai Signed** — setelah Final, dokumen bisa ditandai Signed. Ext link otomatis dinonaktifkan.
- **Arsipkan ke Legal** — review berstatus Final/Signed bisa diarsipkan langsung ke salah satu sub-modul arsip (Perizinan, Kontrak Vendor, atau Perjanjian Sewa).
- **Migrations:** `legal_leases`, `legal_permits`, `legal_contracts`, `legal_documents`, `legal_reviews`, `legal_review_versions`, `legal_review_comments`, `legal_review_assignees`

#### Role & Akses

- **Permission `can_approve_legal`** — permission baru di sistem role. Hanya user dengan izin ini (atau admin) yang bisa menekan tombol Finalisasi dan Tandai Signed pada review kontrak. Tampil di tabel dan modal tambah/edit Role Management.
- **Menu `legal` di Department Access** — kunci `legal` ditambahkan ke `SectionConfig::MENU_LABELS` (grup Standalone) dan `$standaloneKeys` di halaman edit departemen. Dept Legal (id=5) mendapat akses default `can_view + can_edit`.

#### Perbaikan Bug

- **Fix: `section('content')` tidak ditutup sebelum `section('scripts')` di `reviews/show.php`** — `endSection()` eksplisit untuk content section ditambahkan; extra `endSection()` di akhir file dihapus.

---

## Versi 2.0

**Tanggal Rilis:** 26 Mei 2026

### Perubahan dari v1.9

#### Modul Baru — IDP (Individual Development Plan)

- **IDP Plan** — buat dan kelola rencana pengembangan individu per karyawan: goal, periode, kompetensi target, status (draft → aktif → selesai / dibatalkan), dan catatan penolakan.
- **IDP Items** — daftar kegiatan pengembangan per plan: jenis kegiatan, deskripsi, target penyelesaian, dan status progress per item.
- **Approval via Token** — generate link approval publik yang dikirim ke atasan langsung. Atasan bisa menyetujui atau menolak (dengan alasan) tanpa perlu login ke sistem.
- **Email Notifikasi** — saat token di-generate, sistem otomatis mengirim email ke atasan berisi link approval berformat HTML branded MIC.
- **Import dari TNA** — tombol "Buat IDP" di halaman hasil TNA untuk langsung membuat plan baru berbasis hasil penilaian kompetensi karyawan.
- **Cetak IDP** — laporan IDP per karyawan dalam format print-friendly.
- **Sidebar nav** — link IDP ditambahkan di submenu People Development setelah Master Aspek PIP.
- **Handout People Development** — diperbarui ke v1.4, menambahkan halaman IDP (status, alur 6 langkah, field header & goal, token approval flow, prerequisite rekomendasi training) beserta entri Quick Reference dan Troubleshooting.
- **Migrations:** `idp_plans`, `idp_items`

#### Loyalty — Master Tenant & Pemisahan Jenis Program

- **Jenis Program** — field `jenis` baru (ENUM `internal` / `tenant`) pada `loyalty_programs` untuk memisahkan program internal loyalty dari program kerjasama tenant.
- **Master Tenant** — tabel `tenants` baru: nama, kategori, lantai, nomor unit, contact person, no HP, email, catatan, status.
- **CRUD Tenant** — halaman `/loyalty/tenants` untuk tambah, edit, hapus tenant. Hapus diblokir jika masih ada program terkait.
- **Histori Kerjasama** — halaman `/loyalty/tenants/{id}` menampilkan semua program yang pernah dilakukan dengan tenant tersebut, dipisah antara aktif dan closed.
- **Sidebar** — link "Master Tenant" ditambahkan di submenu Program Loyalty.
- **Tab Closed** — tab keempat di halaman Program Loyalty yang mengumpulkan semua program inactive dari semua jenis (Internal, Kerjasama Tenant, Dari Event) dalam satu tempat.
- **Dropdown Tenant** — field input nama tenant di modal Add/Edit Program diubah dari teks bebas menjadi dropdown yang terhubung ke master tenant.
- **Migrations:** tambah kolom `jenis` & `tenant_id` ke `loyalty_programs`, buat tabel `tenants`, drop kolom `nama_tenant` (lama).

#### Creative — Gantt Media Promo

- **Scrollbar horizontal kustom** — bar navigasi kiri-kanan di bawah tabel Gantt (menggantikan tombol chevron), sinkron dua arah dengan scroll tabel. Lebar thumb proporsional terhadap rentang tanggal.
- **Scrollbar vertikal dalam container** — Gantt diberi `max-height: calc(100vh - 260px)` sehingga bisa di-scroll secara mandiri tanpa harus scroll halaman penuh terlebih dahulu.
- **Sticky header dua baris** — baris bulan (`top: 0`) dan baris tanggal (`top: tinggi baris bulan`, diukur JS) keduanya sticky saat scroll vertikal.
- **Warna hari ini** — diubah dari amber ke hijau (`#16a34a` header, `#dcfce7` body).
- **Warna akhir pekan** — diubah dari abu ke merah (`#991b1b` header, `#fee2e2` body).
- **Fix: Badge tipe titik media** — badge di halaman Master Titik hanya menampilkan "T-Banner" atau "Hanging Banner"; sekarang menggunakan map lengkap sehingga `sticker_lift` menampilkan "Sticker Lift" dan `totem_stainless` menampilkan "Totem Stainless".

---

## Versi 1.9

**Tanggal Rilis:** 22 Mei 2026

### Perubahan dari v1.8

#### Media Promo — Summary Page

- **Halaman Summary Bulanan** (`/creative/media-promo/summary`) — halaman analitik khusus Media Promo terpisah dari Creative monthly summary, dapat diakses via link "Summary" di sidebar.
- **4 KPI Card** — Total Request, Approved/Done, Pending Approval, dan Ditolak untuk bulan yang dipilih.
- **Breakdown Sumber Materi** — distribusi request berdasarkan Internal Manajemen, Tenant Mall, dan External Client.
- **Status Biaya** — jumlah request berbayar vs gratis.
- **Breakdown per Tipe Media** — T-Banner, Hanging, Sticker Lift, Totem Stainless, Digital.
- **Breakdown per Departemen** — jumlah request per dept pemohon.
- **Occupancy Chart** — bar chart horizontal (Chart.js) menampilkan persentase occupancy top-20 titik media.
- **Tabel Occupancy Detail** — semua titik aktif dengan progress bar color-coded: hijau (<50%), kuning (50–79%), merah (≥80%).
- **Navigasi bulan** — tombol prev/next dan month-picker, mendukung perbandingan antar bulan.

#### Media Promo — Sumber & Berbayar

- **Field `sumber`** — ENUM `internal` / `tenant` / `external` baru pada tabel `promo_media_usage` (Migration `2026-05-22-000002`). Wajib diisi saat buat/edit request, defaultnya Internal.
- **Field `is_berbayar`** — toggle switch di form request. Default gratis.
- **Tampil di semua view** — badge sumber dan status biaya muncul di tabel My Request, halaman pending approval, dan form edit.

#### Media Promo — Cetak Availability Check

- **Dynamic disable checkbox** — saat user memilih tanggal mulai & selesai di form request media cetak, sistem otomatis memeriksa ketersediaan setiap titik via endpoint `GET /creative/media-promo/spots/check-cetak`.
- **Badge status real-time** — titik yang sudah terpakai (ada booking pending/approved di rentang tanggal tersebut) ditandai badge merah "Terpakai" dan checkbox-nya dinonaktifkan; titik tersedia ditandai badge hijau "Tersedia".

#### Performa

- **Kompresi logo** — file logo utama dikompres dari 1.1MB → 7KB (sidebar) dan dari ~1.1MB → 130KB (login & print), mengurangi waktu muat halaman secara signifikan.

#### Perbaikan Bug

- **Fix: Dropdown arrow tidak terlihat** — `background:` (shorthand CSS) pada `.form-control, .form-select` di `theme.css` diganti menjadi `background-color:` di 4 rule (dark + light, normal + focus). Shorthand menimpa `background-image` milik Bootstrap yang berisi SVG panah dropdown, sehingga panah tidak tampil. Perbaikan ini berlaku global untuk semua `form-select` di seluruh aplikasi.
- **Fix: `bg-outline` bukan class Bootstrap valid** — dihapus dari badge di `my_usage.php`, diganti `badge border text-muted`.
- **Fix: `$sumberLabel`/`$sumberBadge` dideklarasi ulang di dalam loop** — dipindah ke luar `foreach` untuk menghindari redeclaration per iterasi.
- **Fix: Timezone `date()` menampilkan jam UTC** — `date_default_timezone_set('Asia/Makassar')` ditambahkan di `public/index.php`; `$appTimezone` di `App.php` juga diubah ke `Asia/Makassar`. CI4's `appTimezone` tidak mempengaruhi fungsi native PHP `date()`.
- **Fix: Tombol Edit di My Request tidak berfungsi** — tombol berada di dalam `<form>` tanpa atribut `type`, sehingga browser memperlakukannya sebagai `type="submit"`. Ditambahkan `type="button"` eksplisit.
- **Fix: Icon sidebar Gantt Media Promo tidak tampil** — `bi-bar-chart-gantt` tidak tersedia di versi Bootstrap Icons yang digunakan. Diganti dengan `bi-calendar3-range`.

#### Media Promo — Cetak Laporan

- **Booking Sheet** (`/creative/media-promo/print?bulan=`) — print A4 landscape semua booking bulan yang dipilih, dikelompokkan per tipe media. Kolom: kode, nama titik, slot (digital), area, dept pemohon, materi, periode, sumber, biaya, status, catatan.
- **Laporan Bulanan** (`/creative/media-promo/print-summary?bulan=`) — print A4 landscape dengan 4 KPI card, distribusi sumber/biaya/tipe/dept, tabel occupancy semua titik aktif (termasuk yang kosong), dan blok tanda tangan.
- **Sidebar Media Promo** — sub-link Gantt ditambahkan di sidebar dengan icon `bi-calendar3-range`.
- **Hapus tombol Gantt & Tambah Titik** dari header halaman index Media Promo.

#### Creative Monthly — Cetak Laporan

- **Laporan Bulanan Creative** (`/creative/monthly-summary/print?bulan=`) — print A4 landscape dengan 5 KPI card (total item, budget, realisasi, reach, impressions/followers), status strip (Draft/Review/Approved/Revision), tabel per tipe (Print & Digital) terpisah, highlight row aktif, dan blok tanda tangan.

#### Loyalty — Cetak Laporan

- **Laporan Bulanan Loyalty** (`/loyalty/summary/print?bulan=`) — print A4 landscape dengan 5 KPI card (Member Baru, Member Aktif, Voucher Tersebar, Terpakai, Hadiah), dua seksi program (Standalone & Support Event), tabel per program, % penyerapan voucher, dan blok tanda tangan.

#### Activity Log — Audit Trail Before/After

- **`ActivityLog::captureBefore()`** dan **`ActivityLog::captureAfter()`** — dua static method baru di `ActivityLog` untuk menyimpan snapshot data sebelum dan sesudah operasi update. Data disimpan sebagai key `_before` dan `_after` di kolom `detail` (JSON) yang sudah ada, tanpa mengubah signature `write()`.
- **Diff view di halaman Log** — fungsi `renderDetail()` di `logs/index.php` diperbarui: jika `_before`/`_after` terdeteksi, ditampilkan tabel side-by-side (merah = sebelum, hijau = sesudah). Field yang berubah ditampilkan prominent; field tidak berubah disembunyikan dalam `<details>` collapsed.
- **Semua controller data-edit** sudah ditambahkan `captureBefore`/`captureAfter` — mencakup seluruh controller yang melakukan operasi update pada data pengguna, kecuali: Auth (password/token), TnaFill (submit formulir anonim via token), dan EventCompletion (flag mark/unmark).

---

## Versi 1.8

**Tanggal Rilis:** 16 Mei 2026

### Perubahan dari v1.7

#### Gantt Chart — Visual & Akses

- **Weekend Highlight** — kolom Sabtu & Minggu ditampilkan dengan overlay abu-abu semi-transparan untuk membedakan hari kerja dari akhir pekan.
- **Hari Libur Nasional** — kolom hari libur ditampilkan dengan overlay merah, teks nama hari libur diputar vertikal di atas kolom (Day view).
- **Today Highlight** — kolom hari ini diberi warna hijau semi-transparan agar mudah ditemukan.
- **Pemisah Antar Bulan** — garis vertikal tegas ditampilkan di antara akhir dan awal bulan untuk memperjelas batas periode.
- **Label Bulan di Atas** — label nama bulan dipindah ke baris paling atas header (tidak lagi sejajar dengan label hari).
- **Akses Berbasis Role** — halaman Gantt sekarang dibatasi oleh permission `can_view_gantt`. User tanpa permission diarahkan ke `/events`.
- **Menu Gantt Tersembunyi** — link Gantt Timeline di sidebar hanya muncul bagi user dengan `is_admin` atau `can_view_gantt`.

#### Role Management

- **Permission `can_view_gantt`** — permission baru untuk mengontrol akses halaman Gantt. Tampil di tabel Role Management dan tersedia di modal tambah/edit role.
- **Fix: `can_approve_pip` tidak tersimpan** — checkbox Approve PIP di modal role tidak pernah menyimpan nilainya ke database karena kolom tidak ada di array `store()` dan `update()`. Sudah diperbaiki.

---

## Versi 1.7

**Tanggal Rilis:** 16 Mei 2026

### Perubahan dari v1.6

#### Fitur Baru

- **Gantt Chart Module** — halaman `/gantt` menampilkan semua program dan event dengan rentang tanggal dalam satu timeline interaktif. Data diambil dari: Events, TNA Periods, PIP Plans, Training Programs, EEI Periods, Sponsorship Programs, Loyalty Programs, dan VM Deadline per item.
- **Akses Berbasis Departemen** — tiap user hanya melihat data dari modul yang departemennya memiliki akses. Admin melihat semua.
- **Theme Period Overlay** — periode tema ditampilkan sebagai blok background kuning semi-transparan di Gantt. Notice period (sebelum mulai) ditampilkan dengan warna lebih muda. Label nama tema muncul di dalam blok.
- **Hari Libur di Gantt** — hari libur nasional ditampilkan sebagai garis vertikal merah di atas timeline chart.
- **View Mode** — chart bisa diganti antara mode Bulanan / Mingguan / Harian via dropdown.
- **Popup Detail** — klik bar untuk lihat nama, rentang tanggal, dan modul asal.
- **Admin: Manajemen Hari Libur** — halaman `/admin/holidays` untuk tambah/hapus hari libur per tanggal. Support import massal via teks (satu baris = satu hari libur dengan format `YYYY-MM-DD Nama|jenis`).
- **Migrasi 016** — tabel `public_holidays` (`tanggal`, `nama`, `jenis`: nasional/bersama/lokal).

#### Perubahan Sidebar

- Tambah link **Gantt Timeline** di section Main (terlihat oleh semua user login).
- Tambah link **Hari Libur** di section Admin.
- Update versi di footer sidebar dari v1.6 → v1.7.

---

## Versi 1.6

**Tanggal Rilis:** 16 Mei 2026

### Perubahan dari v1.5

#### Fitur Baru

- **PIP — Approval Head People Development** — status baru `menunggu_persetujuan`: PIP yang dibuat masuk status ini terlebih dahulu. User dengan permission `can_approve_pip` (dikonfigurasi per role) dapat menyetujui PIP, mengubah statusnya ke `aktif` dan mencatat approver di `approved_by_user_id`.
- **PIP — Frekuensi Review** — field `frekuensi_review` (mingguan / 2 mingguan / bulanan) menentukan jadwal review berikutnya. Tanggal review berikutnya tampil di index dan detail PIP dengan badge status (due / overdue).
- **PIP — Atasan Langsung Otomatis** — nama, jabatan, dan no HP atasan langsung ditarik dari kolom `atasan_id` di tabel employees. Tampil di info card detail PIP dan di blok tanda tangan print-out.
- **PIP — Print Out** — tanda tangan print-out menampilkan nama atasan langsung dan nama Head People Development (approver), bukan creator.
- **PIP — Email Approval Otomatis** — saat PIP dibuat, sistem otomatis men-generate token dan mengirim email approval ke atasan langsung dan karyawan (jika email tersedia di master karyawan), tanpa perlu generate link manual.
- **Sistem Email Notifikasi** — library `EmailNotifier` dengan template HTML branded MIC untuk: approval PIP atasan, approval PIP karyawan, reminder review PIP, link formulir TNA, dan traffic summary harian.
- **Spark Command: `mic:pip-review-reminder`** — cron command harian yang menemukan PIP aktif/diperpanjang dengan review jatuh tempo besok dan mengirim email pengingat ke atasan langsung.
- **Spark Command: `mic:traffic-summary-email`** — cron command yang mengirim rekap traffic pengunjung harian (total per mall) ke daftar penerima yang dikonfigurasi admin.
- **TNA — Kirim Email Formulir** — tombol envelope per karyawan dan tombol "Kirim Semua" di halaman periode TNA untuk mengirim link formulir penilaian langsung ke email karyawan.
- **Admin → Pengaturan** — halaman baru `/admin/settings` untuk mengelola daftar email penerima Traffic Summary, tombol kirim tes email, dan panduan cron job (jadwal & perintah).

#### Auth & Manajemen User

- **Force Change Password** — user baru otomatis mendapat password `123456` tanpa input dari form. Saat login pertama, diwajibkan mengganti password dengan validasi kekuatan (min 8 karakter, kombinasi huruf besar/kecil, angka, dan simbol) disertai real-time strength indicator.
- **Reset Password via Email** — fitur lupa password: kirim link reset ke email terdaftar, token berlaku 1 jam. Halaman reset menggunakan validasi kekuatan password yang sama.
- **Login Lockout** — akun dikunci otomatis selama 15 menit setelah 5 kali percobaan login gagal. Admin dapat membuka kunci manual dari halaman Users.
- **Role: `can_approve_pip`** — permission baru di sistem role untuk kontrol siapa yang dapat menyetujui PIP, tampil di UI Role Management.

#### Keamanan

- **XSS** — `esc()` ditambahkan pada `data-nama`, `data-nik` (employees) dan `data-grade` (jabatans) yang sebelumnya output tanpa escaping.
- **Session Fixation** — `session()->regenerate(true)` dipanggil setelah login berhasil untuk mencegah session fixation attack.
- **File Upload Validation** — `validateUpload()` dan `safeExt()` helper di BaseController diterapkan ke seluruh 8 controller upload. Validasi MIME type dari konten file (bukan client-provided extension), nama file di-random menggunakan `bin2hex(random_bytes())`, batas ukuran per tipe file.
- **Block PHP Execution di Uploads** — `public/uploads/.htaccess` ditambahkan untuk mencegah eksekusi script PHP yang terupload.
- **Brute Force Reset Password** — throttle 5 menit per session untuk endpoint `/forgot-password`.

#### Dev & Ops

- **SMTP Email** — konfigurasi email via `.env` menggunakan server `mail.wbl-bsb.com` dengan akun `no-reply@mic.wbl-bsb.com`.
- **`app_settings` table** — tabel key-value baru untuk konfigurasi dinamis aplikasi (saat ini digunakan untuk daftar email penerima traffic summary).

---

## Versi 1.5

**Tanggal Rilis:** 16 Mei 2026

### Perubahan dari v1.4

#### Fitur Baru

- **Theme Periods** — sistem tema visual berbasis periode kalender (CRUD admin). Mendukung 5 tipe animasi layar: confetti, balon, salju, kembang api, dan bintang. Animasi muncul otomatis saat tanggal hari ini berada dalam periode aktif.
- **Greeting Post-Login & Weather Widget** — popup sapaan muncul setelah login dengan data cuaca real-time dari Open-Meteo (suhu, kondisi, angin). Widget cuaca juga ditampilkan permanen di header dashboard. Reminder period aktif ditampilkan di widget terpisah.
- **Dashboard — Indikator Ekonomi** — blok indikator makro baru di dashboard:
  - BBM (Pertalite, Pertamax, Pertamax Turbo) — auto-fetch harian dari MyPertamina API dengan cache lock
  - GDP Nasional & PDRB Balikpapan — input manual via admin modal, tersimpan ke DB
  - BI Rate & Inflasi — async fetch dari BI.go.id dengan fallback graceful
  - Kurs USD — date-based fetch via jsDelivr, fallback ke @latest
  - Segmen Pengunjung Prospektif — 6 segmen dinamis berdasarkan kombinasi indikator makro
  - Badge LIVE/MANUAL dan tanggal update per indikator
- **Traffic — Merge Pintu Bernomor (Funstation & XXI)** — pintu bernomor (mis. Funstation 1–3, XXI 1–2) digabung menjadi satu baris di halaman Summary Traffic dan Compare Traffic, memperjelas pembacaan data per lokasi pintu.

#### Perbaikan Bug

- **Fix: Total deal sponsor barang** — perhitungan total deal untuk sponsor jenis Barang kini mengalikan `qty × nilai` per item (sebelumnya hanya menjumlahkan nilai tanpa qty). Cash dan Barang juga dipisahkan dalam kalkulasi total di kedua modul (event & standalone).
- **Fix: Sel kosong EEI matrix di dark mode** — background `#f8f9fa` diganti `var(--bs-secondary-bg)` agar konsisten di semua tema.
- **Fix: Table row warna di dark mode** — `table-warning`, `table-info`, `table-danger` pada halaman Events diubah ke `rgba` agar tidak memblokir teks di dark mode.
- **Fix: Traffic card overflow di dark mode** — tambah `overflow:hidden` pada card traffic untuk memperbaiki sudut kotak yang patah.
- **Fix: DB charset utf8 → utf8mb4** — charset database diperbarui untuk mendukung emoji dan karakter Unicode 4-byte.

#### Animasi & UX

- **Global fadeUp animation** — animasi entrance `fadeUp` ditambahkan ke `layouts/main.php` sehingga berlaku di seluruh halaman aplikasi.
- **Stagger entrance** — animasi stagger tambahan pada halaman: Traffic, Traffic Doors, Event Locations, Users, Departments, Roles, Logs, Admin (Clusters, Divisions, Jabatans), dan EEI.
- **EEI dim-bar** — bar indikator EEI kini animate dari 0 ke nilai aktual saat halaman pertama kali render.

#### Dev & Ops

- **Production deployment ke Rumahweb** — aplikasi kini dapat diakses publik di `mic.wbl-bsb.com` (LiteSpeed shared hosting).
- **Autobackup via Cron Job** — backup otomatis database dan uploads 2× sehari (08.00 & 18.00 WITA), disimpan ke `/home/wblc8418/backups/`, auto-clean setelah 30 hari.
- **`.htaccess` per-environment** — file `.htaccess` (root & public) dikeluarkan dari git tracking; konfigurasi lokal (Apache/XAMPP) dan production (LiteSpeed) dikelola terpisah.

---

## Versi 1.4

**Tanggal Rilis:** 12 Mei 2026

### Perubahan dari v1.3

#### Fitur Baru

- **Traffic Summary — Weekday vs Weekend Breakdown** — kartu breakdown tambahan di halaman Summary Traffic yang memisahkan total & rata-rata pengunjung harian antara Weekdays (Senin–Kamis) dan Weekend (Jumat–Minggu), lengkap dengan breakdown per mall (eWalk / Pentacity) dan jumlah hari aktif masing-masing segmen.
- **Traffic Summary — Event dalam Periode** — badge pills di bagian bawah halaman Summary Traffic menampilkan semua event yang berlangsung pada periode yang dipilih, mencakup nama event dan rentang tanggalnya.
- **Traffic Compare — KPI Kendaraan di Baris Terpisah** — KPI card kendaraan (Mobil, Motor, Total Kendaraan) dipindah ke baris kedua terpisah dari KPI pengunjung, memperjelas pemisahan kategori metrik.
- **Traffic Compare — Weekday vs Weekend per Periode** — tabel perbandingan Weekday vs Weekend per periode yang di-compare, menampilkan total dan rata-rata harian untuk masing-masing segmen dan masing-masing periode.
- **Traffic Compare — Event per Periode** — setiap periode yang di-compare menampilkan badge event yang berlangsung dalam rentang tanggal tersebut.
- **Print Summary Traffic — Weekday/Weekend & Events** — halaman cetak standalone summary traffic kini menyertakan kotak Weekday vs Weekend (sebelum tabel harian) dan daftar event dalam periode (setelah tabel per pintu).
- **Print Compare Traffic** — halaman cetak standalone baru (`/traffic/print-compare`) untuk modul Compare Traffic. Menampilkan: KPI pengunjung & kendaraan antar periode, tabel Weekday vs Weekend, event per periode, chart harian (bar) dan per jam (line), serta tabel per pintu eWalk dan Pentacity — semua dalam layout landscape A4, dengan auto-print saat halaman dimuat.

#### Perbaikan Bug

- **Fix: Function redeclaration fatal error** — fungsi PHP `pctDiff()`, `diffBadge()`, `kpiCard()` di `compare.php` dan `pctDiffPrint()`, `diffCell()` di `print_compare.php` kini dibungkus guard `if (! function_exists(...))` untuk mencegah error "Cannot redeclare" jika view di-render lebih dari sekali dalam satu request.
- **Fix: `$hasVehicleData` used before definition** — definisi `$hasVehicleData` dipindah ke blok awal PHP di `compare.php` agar tersedia saat render baris KPI kendaraan.

---

## Versi 1.3

**Tanggal Rilis:** 10 Mei 2026

### Perubahan dari v1.2

#### Fitur Baru

- **Modul Sponsorship Standalone** — modul baru untuk mengelola program sponsorship di luar event, mengikuti pola kerja Loyalty Standalone.
  - **Program** — buat program sponsorship dengan target sponsor, target nilai, tanggal, status aktif/nonaktif, dan lock/unlock (admin only).
  - **Deal Sponsor** — kelola sponsor per program: nama, kategori (Platinum/Gold/Silver/Bronze/Media Partner/In-kind/Lainnya), jenis (Cash / Barang), status deal (Prospek → Negosiasi → Terkonfirmasi → Lunas / Batal), detail, catatan.
  - **Rincian Barang** — untuk jenis Barang/In-kind, input item per baris (deskripsi, qty, nilai); nilai deal dihitung otomatis dari total item.
  - **Realisasi** — catat penerimaan aktual per sponsor (tanggal, nilai, catatan, upload bukti). Mendukung realisasi parsial (multiple entries).
  - **Budget Auto-Sync** — budget program dihitung otomatis dari total nilai sponsor berstatus Terkonfirmasi dan Lunas.
  - **KPI Dashboard** — 4 KPI card: Program Aktif, Sponsor Konfirmasi, Nilai Deal, Total Terkumpul beserta progress vs target.
  - **Collection Rate** — progress bar persentase realisasi vs nilai deal konfirmasi per program.
  - **Halaman Summary Bulanan** — trend realisasi bulanan (tahun berjalan), chart realisasi harian (Chart.js bar), tabel breakdown per program (target nilai, dikonfirmasi, bulan ini, all-time, progress bar), dan breakdown status deal per program.

#### UX & Tampilan

- **Thousand separator otomatis** — semua input nilai Rp di modul Sponsorship (target nilai, nilai deal, nilai item barang, nilai realisasi) menampilkan separator ribuan titik secara real-time saat mengetik. Nilai juga diformat saat modal edit dibuka.
- **Indikator realisasi parsial** — kolom Terkumpul pada tabel sponsor menampilkan persentase pencapaian (mis. `67%`) untuk realisasi parsial, dan badge ✓ hijau saat realisasi sudah mencapai atau melewati nilai deal.
- **Edit sponsor barang** — modal Edit Sponsor kini mendukung rincian barang: item yang sudah tersimpan ditampilkan dan bisa diubah, ditambah, atau dihapus. Toggle otomatis antara field Nilai (cash) dan tabel items (barang).
- **Urutan kategori sponsor** diperbaiki: Platinum → Gold → Silver → Bronze → Media Partner → In-kind → Lainnya.

#### Perbaikan Bug

- **Fix: badge Cash/Barang dan badge item barang tidak terbaca di dark mode** — `bg-light text-dark` diganti dengan warna eksplisit (`#e2e8f0 / #334155`) agar konsisten di semua tema.
- **Fix: double-highlight nav parent + child** — link toggle sidebar (Sponsorship, Loyalty, Creative & Design, Dekorasi & VM) tidak lagi mendapat class `active` bersamaan dengan item submenu yang aktif.

---

## Versi 1.2

**Tanggal Rilis:** Mei 2026

### Perubahan dari v1.1

#### Fitur Baru

- **VM Deadline** — field `Tanggal Deadline` ditambahkan pada item Dekorasi & VM, tersedia di halaman event VM maupun standalone. Jika sudah melewati deadline, ditampilkan badge merah **Lewat Deadline** di samping tanggal. Kolom Deadline juga ditambahkan di tabel Summary Bulanan VM.
- **Sort Event berdasarkan Start Date** — daftar event kini diurutkan berdasarkan `start_date ASC` (event terlama di atas) menggantikan `created_at DESC`.

#### Animasi & UX

- **Animasi halaman Events** — entrance animation `fadeUp` pada baris tabel dengan stagger per baris (capped 8 baris), serta slide compare bar.
- **Animasi halaman Summary Event** — KPI cards fade-up bertahap, count-up angka Rp untuk nilai budget, realisasi, revenue, dan profit.
- **Animasi halaman Content Event** — header, description card, KPI row, section header, dan item card stagger via JavaScript (program & biaya cards masing-masing stagger terpisah).

#### Activity Log

- `ActivityLog::write()` ditambahkan ke controller yang sebelumnya belum mencatat operasi write:
  - **Departments** — create, update, delete
  - **LoyaltyCtrl** — 16 operasi: hadiah item, hadiah realisasi, voucher item, voucher realisasi, program (create/update/delete), toggleStatus, lock, unlock, realisasi member
  - **EventTracking** — create, update, delete
  - **EventTenants** — store, update, delete, saveImpact
  - **EventBaseline** — save
  - **EventInputs** — save (create & update path)

#### Dev & Ops

- **Git versioning** — repository diinisialisasi dengan `git init`, `.gitignore` dikonfigurasi (exclude `vendor/`, `writable/`, `public/uploads/`, `.env`, file referensi besar).
- **DEPLOY.html** — panduan deploy lengkap untuk transfer via USB ke server lokal: export DB, copy kode, git pull, migrate, serta prosedur update rutin.
- **Versi & copyright** ditampilkan di sidebar footer aplikasi.

---

## Versi 1.1

**Tanggal Rilis:** Mei 2026

### Perubahan dari v1.0

#### Fitur Baru

- **Exhibition Target** — dapat menetapkan target jumlah exhibitor dan target nilai dealing per event. Tombol "Set Target" tersedia di halaman Exhibition; progress bar pencapaian ditampilkan di summary strip. Target juga muncul di Summary Event dan Print Post Event.
- **Achievement Badge — Summary Bulanan Loyalty** — strip agregat di atas per-program section menampilkan berapa program yang fully achieved, partial, atau belum mencapai target bulan tersebut. Setiap card program juga menampilkan badge pencapaian individual.
- **Redesign Summary Bulanan Loyalty** — tampilan per-program diubah dari tabel kompak menjadi card grid yang detail. Section dibagi dua: **Program Loyalty Standalone** dan **Support Event**. Setiap card menampilkan member stats (baru + aktif), voucher (sebar + terpakai), hadiah, progress bar vs target, dan link ke halaman detail.
- **Target Penyerapan Voucher di Summary Bulanan** — kolom `target_penyerapan` per item voucher kini ditampilkan di tabel List Voucher pada halaman Summary Bulanan Loyalty.
- **Nama Program & Event di List Voucher/Hadiah** — list voucher dan hadiah di Summary Bulanan Loyalty kini mencantumkan nama program serta nama event asal (untuk program yang berasal dari event), ditampilkan dengan warna pembeda.
- **Lokasi Event di Summary Event** — lokasi event (titik-titik dalam mall) kini ditampilkan di baris metadata header halaman Summary Event.
- **e-Voucher tampil di Program Loyalty** — program dengan `target_type = evoucher` yang menyimpan config voucher di level program (bukan per item) kini menampilkan informasi nilai, jumlah diterbitkan, dan target penyerapan di halaman Program Loyalty.

#### Perbaikan Bug

- **Fix: `$totalDealing` undefined di Print Post Event** — blok kalkulasi exhibition target dipindah ke setelah variabel `$totalDealing` didefinisikan, menghilangkan error saat mencetak laporan post event.
- **Fix: `Undefined array key 'deskripsi'` di Print Technical Meeting** — tiga titik akses array tanpa null-coalescing di view technical meeting (`$r['deskripsi']`, `$sp['deskripsi']`, `$ci['deskripsi']`) sudah diperbaiki dengan `?? null` / `?? ''`.

#### Perbaikan & Peningkatan Kualitas Kode

- **Database Transaction pada operasi hapus multi-tabel** — semua operasi delete yang menyentuh lebih dari satu tabel kini dibungkus transaction, mencegah data inconsistency jika terjadi kegagalan di tengah proses. Berlaku di modul: Loyalty, VM, Creative, Sponsorship, Content.
- **File fisik hanya dihapus setelah DB berhasil** — urutan unlink file dipindah ke setelah `transComplete()` pada semua modul yang memiliki upload file.
- **EventFinanceService** — service baru untuk agregasi budget, revenue, traffic, dan kendaraan secara bulk query, menghilangkan N+1 query di halaman Summary Bulanan.
- **Duplikasi kalkulasi budget dieliminasi** — seluruh perhitungan total budget event kini terpusat di `EventFinanceService::getBudgetTotal()`.
- **Logic grouping & filtering dipindah dari view ke controller** — data transformasi (grouping array, filter, agregasi) tidak lagi dilakukan di layer view. Berlaku pada 8 controller/view: Loyalty, VM, Sponsors, Content, Creative, EventSummary (index, technicalMeeting, postEvent).
- **Fix: $trafficModel undefined di Summary Bulanan** — model traffic & vehicle tidak diinstansiasi di method monthly(), sudah diperbaiki.

#### Halaman Budget Event — Redesign & Perbaikan

- **Redesign halaman Budget Event** — tampilan diubah total: 4 KPI card (Total Budget dengan breakdown per kategori, Revenue, Profit/Loss, ROI dengan progress bar), stacked allocation bar berwarna per kategori, dan tabel detail per modul (Departemen, Loyalty, VM, Content, Creative) dalam satu halaman penuh.
- **Fix: Creative budget tidak terhitung di total** — `$creativeBudget` dari `EventCreativeItemModel::getTotalBudget()` kini disertakan dalam kalkulasi `$totalBudget`, menyamakan angka dengan `EventFinanceService::getBudgetTotal()`.
- **Revenue & Profit/ROI ditampilkan di Budget page** — controller kini mengambil `EventFinanceService::getRevenueTotal()` dan mengirimkannya ke view, sehingga konteks finansial (profit dan ROI) tersedia langsung di halaman budget.
- **Detail Budget Content Event & Creative** — item-item dari `event_content_items` dan `event_creative_items` kini ditampilkan sebagai tabel detail di halaman Budget, melengkapi tabel Loyalty dan VM yang sudah ada sebelumnya.
- **Hapus form input budget departemen** — form "Budget Departemenku", method `saveBudget()`, dan route POST budget dihapus; halaman Budget kini murni read-only summary. Variabel unused (`$myBudgets`, `$canEdit`, `$deptId`) dibersihkan dari controller.

---

## Versi 1.0

**Tanggal Rilis:** Mei 2026

### Deskripsi
Rilis perdana Mall Intelligence Center — sistem manajemen dan monitoring event terpadu untuk eWalk Simply FUNtastic dan Pentacity Shopping Venue. Sistem ini mencakup seluruh siklus event dari perencanaan, pelaksanaan, hingga laporan post-event, dengan akses berbasis departemen.

---

### Fitur yang Tersedia

#### 🔐 Autentikasi & Manajemen User
- Login & logout dengan session management
- Manajemen user (admin)
- Role-based access control (Admin, Dept User)
- Akses menu berbasis departemen — tiap dept hanya melihat modul yang relevan
- Activity log — seluruh aktivitas user tercatat otomatis

#### 📅 Manajemen Event
- Buat, edit, dan hapus event
- Status event otomatis: Draft → Active → Waiting Data → Completed
- Informasi event: nama, tema, mall, tanggal mulai, durasi hari
- Perbandingan antar event
- Gallery foto per event
- Lokasi event (multi-titik dalam mall)

#### 📊 Summary Event
- Halaman summary per event: KPI budget, revenue, profit margin
- Chart traffic pengunjung harian & kendaraan harian
- Detail exhibition, sponsorship, loyalty, VM, content, creative dalam satu halaman
- Status penyelesaian data per modul
- Print Technical Meeting
- Print Laporan Post Event
- **Summary Bulanan** — agregat semua event dalam satu bulan dengan chart budget vs revenue

#### 💰 Budget Event
- Input rencana budget per departemen per event
- Breakdown budget: departemen, loyalty, VM, content, creative
- Tracking realisasi budget vs rencana

#### 🚶 Traffic Pengunjung & Kendaraan
- Input traffic harian per pintu masuk per jam (eWalk & Pentacity)
- Input kendaraan harian (mobil & motor)
- Master pintu — konfigurasi pintu masuk per mall
- Summary traffic dengan filter periode
- Perbandingan traffic antar periode
- Import data traffic (bulk)

#### ⭐ Program Loyalty
- **Standalone** — program loyalty di luar event
- **Per event** — program loyalty terikat event tertentu
- Tipe program: member, voucher, hadiah
- Manajemen voucher: penerbitan, sebaran, pemakaian
- Manajemen hadiah: stok, distribusi
- Realisasi member per program
- Lock/unlock program
- Summary bulanan program loyalty

#### 🏪 Exhibition (Casual Leasing)
- Manajemen exhibitor per event (kategori, lokasi booth, nilai dealing)
- Program per exhibitor (jadwal, jam, lokasi)
- Total dealing otomatis per event

#### 🏆 Sponsorship
- Manajemen sponsor per event (cash & in-kind)
- Detail item sponsor in-kind (deskripsi, qty)
- Realisasi sponsor
- Total cash & in-kind otomatis

#### 🎨 Visual Merchandising (VM)
- Manajemen item VM per event (nama, deskripsi referensi, budget)
- Input realisasi per item (nilai, foto bukti pemasangan)
- Tracking budget vs realisasi VM

#### 📹 Content Event
- Manajemen item content per event (tipe: program/biaya, jenis, jadwal, lokasi, PIC)
- Input realisasi per item
- Rundown event — penjadwalan program per hari
- Print rundown

#### ✏️ Creative & Design
- Manajemen item creative per event:
  - Master Design (dengan status: draft, review, approved, revision)
  - Digital (jadwal take, PIC)
  - Cetak
  - Influencer
  - Media Prescon
- Upload file per item creative
- Input realisasi per item
- Input insight digital (views, reach, impressions, likes, shares, followers)
- Tracking serah terima & bukti terpasang

#### ⚙️ Sistem & Admin
- Manajemen departemen
- Manajemen role & hak akses menu per departemen
- Master traffic doors per mall
- Master lokasi event

---

### Teknologi
- **Framework:** CodeIgniter 4
- **Database:** MySQL
- **Frontend:** Bootstrap 5.3, Bootstrap Icons, Chart.js
- **Server:** Apache (XAMPP)

---

*© 2026 IT Department — PT. Wulandari Bangun Laksana Tbk. All rights reserved.*

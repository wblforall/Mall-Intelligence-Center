<?php

namespace App\Libraries;

class SectionConfig
{
    // ── SUMBER TUNGGAL daftar menu ───────────────────────────────
    // Menu key → label. Klasifikasi standalone vs per-event ditentukan
    // oleh array mana sebuah key berada — tidak boleh di-hardcode ulang di
    // tempat lain (view/sidebar). Untuk daftar key gunakan standaloneKeys()
    // / perEventKeys(). Tambah menu baru = cukup edit salah satu array ini.

    // Standalone (Main Sidebar)
    const STANDALONE_MENUS = [
        'events'             => 'Daftar Event',
        'loyalty_main'       => 'Loyalty — Standalone',
        'creative_main'      => 'Creative — Standalone',
        'vm_main'            => 'VM — Standalone',
        'sponsorship_main'   => 'Sponsorship — Standalone',
        'people_dev'         => 'People Development',
        'hr_main'            => 'HR (Karyawan, Org Chart, Appraisal)',
        'traffic'            => 'Daily Traffic',
        'parking_live'       => 'Parkir — Live (real-time)',
        'parking_vehicles'   => 'Parkir — Traffic Kendaraan',
        'parking_revenue'    => 'Parkir — Revenue',
        // pest_control dicabut 4 Nov 2026 — modul pindah ke OpsJobs.
        'legal'              => 'Legal',
        'work_report'        => 'Progress Report',
        // Catatan internal budget & realisasi tiap departemen (bukan anggaran
        // resmi — itu modul Keuangan WBL One). Pengguna hanya melihat dept-nya.
        'budget_dept'        => 'Budget Departemen',
        // RAB Event & Promotion: tingkat "menyetujui" = admin E&P yang mengunggah PDF
        // RAB / laporan realisasi yang sudah lengkap tanda tangan e-Sign-nya.
        'rab'                => 'RAB — unggah berkas bertanda tangan',
        // Pemantauan AI TIDAK lagi diatur lewat hak menu: hanya akun di
        // App\Libraries\AksesAiMonitor::PEMANTAU (keputusan 23 Nov 2026).
        // Label menyebut "lintas sistem" dengan sengaja: inilah izin yang
        // menentukan siapa boleh memberi orang akses ke PAM e-Sign, CLARA,
        // FlowStore, dan OpsJobs — termasuk peran `unit_admin` yang bisa
        // mengubah template alur persetujuan di sana. Nama yang terlalu
        // jinak membuatnya diberikan tanpa dipikir saat menyusun izin.
        'app_access'         => 'Akses Aplikasi & Penautan Akses (lintas sistem)',
        // Menentukan akun mana milik siapa di tiga sistem. Tanpa bawaan ke
        // departemen mana pun: hanya admin sistem sampai diberikan per orang.
        // Pemegangnya juga menerima peringatan saat sinkron terganggu (mic:integrasi-pantau).
        'integrasi'          => 'Integrasi — Penautan Akun, Selisih, Sakelar & Pemantauan OpsJobs, FlowStore, e-Sign',
    ];

    // Per-Event (Event Sub-menu)
    const PER_EVENT_MENUS = [
        'summary'       => 'Event Summary',
        'content'       => 'Content & Rundown',
        'loyalty'       => 'Loyalty — Per Event',
        'creative'      => 'Creative — Per Event',
        'vm'            => 'VM — Per Event',
        'exhibitors'    => 'Exhibition',
        'sponsors'      => 'Sponsorship',
        'budget'        => 'Budget',
    ];

    // Peta lengkap (standalone dulu, lalu per-event) — turunan, jangan diedit langsung.
    const MENU_LABELS = self::STANDALONE_MENUS + self::PER_EVENT_MENUS;

    /** Daftar key menu standalone (main sidebar). */
    public static function standaloneKeys(): array
    {
        return array_keys(self::STANDALONE_MENUS);
    }

    /** Daftar key menu per-event (sub-menu event). */
    public static function perEventKeys(): array
    {
        return array_keys(self::PER_EVENT_MENUS);
    }

    /** True jika $key adalah menu standalone. */
    public static function isStandalone(string $key): bool
    {
        return isset(self::STANDALONE_MENUS[$key]);
    }

    // Section labels (for traffic filtering — kept for future use)
    const SECTION_LABELS = [
        'all' => 'Semua Data',
    ];

    // Mall options
    const MALL_OPTIONS = [
        'ewalk'     => 'eWalk',
        'pentacity' => 'Pentacity',
        'keduanya'  => 'eWalk & Pentacity',
    ];
}

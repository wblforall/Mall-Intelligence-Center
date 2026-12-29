<?php

namespace App\Libraries;

class ActivityLog
{
    private static ?array $_before = null;
    private static ?array $_after  = null;

    /** Pelaku untuk konteks tanpa sesi (CLI/cron). Lihat sebagai(). */
    private static ?array $_aktor  = null;

    // Peta module key (nama tabel internal) → label ramah-baca untuk Activity Log
    public const MODULE_LABELS = [
        'auth'                          => 'Login / Autentikasi',
        'app_settings'                  => 'Pengaturan Aplikasi',
        'user'                          => 'User',
        'role'                          => 'Role / Hak Akses',
        'department'                    => 'Departemen',
        'division'                      => 'Divisi',
        'jabatan'                       => 'Jabatan',
        'public_holiday'                => 'Hari Libur Nasional',
        // Event
        'event'                         => 'Event',
        'event_config'                  => 'Konfigurasi Event',
        'event_baseline'                => 'Baseline Event',
        'event_location'                => 'Lokasi Event',
        'event_tracking'                => 'Tracking Harian Event',
        'event_tenant'                  => 'Tenant Event',
        'event_tenant_impact'           => 'Dampak Tenant Event',
        'completion'                    => 'Penyelesaian Modul Event',
        'content'                       => 'Content & Rundown',
        'content_realisasi'             => 'Realisasi Content',
        'exhibitor'                     => 'Exhibition',
        'exhibitor_program'             => 'Program Exhibition',
        'exhibitor_target'              => 'Target Exhibition',
        'sponsor'                       => 'Sponsor (Event)',
        'sponsor_realisasi'             => 'Realisasi Sponsor (Event)',
        'other_cost'                    => 'Biaya Lain-lain',
        // Creative / VM
        'creative'                      => 'Creative (Event)',
        'creative_standalone'           => 'Creative — Standalone',
        'creative_standalone_insight'   => 'Insight Creative Standalone',
        'creative_standalone_realisasi' => 'Realisasi Creative Standalone',
        'creative_tema'                 => 'Tema Creative',
        'creative_turunan'              => 'Turunan Creative',
        'creative_paket'                => 'Paket Item Awal Creative',
        'creative_cetak'                => 'Media Cetak Creative (Titik)',
        'creative_digital'              => 'Konten Digital Creative (Status & Titik Layar)',
        'vm'                            => 'VM (Event)',
        'vm_realisasi'                  => 'Realisasi VM (Event)',
        'vm_standalone'                 => 'VM — Standalone',
        'vm_standalone_realisasi'       => 'Realisasi VM Standalone',
        // Media Promo
        'promo_media_spots'             => 'Titik Media Promo',
        'promo_media_usage'             => 'Request Media Promo',
        // Loyalty
        'loyalty'                       => 'Loyalty',
        'loyalty_program'               => 'Program Loyalty',
        'loyalty_realisasi'             => 'Realisasi Loyalty',
        'loyalty_hadiah'                => 'Hadiah Loyalty',
        'loyalty_hadiah_item'           => 'Item Hadiah Loyalty',
        'loyalty_hadiah_realisasi'      => 'Realisasi Hadiah Loyalty',
        'loyalty_voucher'               => 'Voucher Loyalty',
        'loyalty_voucher_item'          => 'Item Voucher Loyalty',
        'loyalty_voucher_realisasi'     => 'Realisasi Voucher Loyalty',
        'tenant'                        => 'Master Tenant',
        'loyalty_analisa'               => 'Analisa Summary Loyalty',
        // Sponsorship (standalone)
        'sponsorship_program'           => 'Program Sponsorship',
        'sponsorship_sponsor'           => 'Sponsor (Sponsorship)',
        'sponsorship_realisasi'         => 'Realisasi Sponsorship',
        // Stock
        'stock_barang'                  => 'Stok Barang',
        'stock_voucher_batch'           => 'Batch Voucher',
        // Traffic
        'traffic'                       => 'Daily Traffic',
        'vehicles'                      => 'Traffic Kendaraan',
        'door'                          => 'Master Pintu',
        // People Development
        'employee'                      => 'Karyawan',
        'employee_certificate'          => 'Sertifikat Karyawan',
        'employee_position'             => 'Riwayat Jabatan Karyawan',
        'competency'                    => 'Kompetensi',
        'competency_cluster'            => 'Cluster Kompetensi',
        'competency_question'           => 'Pertanyaan Kompetensi',
        'competency_question_levels'    => 'Level Pertanyaan Kompetensi',
        'competency_import'             => 'Import Kompetensi',
        'competency_dept_map'           => 'Assign Kompetensi (Dept)',
        'competency_jabatan_map'        => 'Assign Kompetensi (Jabatan)',
        'competency_targets'            => 'Target Kompetensi',
        'tna_period'                    => 'Periode TNA',
        'tna_assessment'                => 'Penilaian TNA',
        'eei_period'                    => 'Periode EEI',
        'eei_period_activate'           => 'Aktivasi Periode EEI',
        'eei_dimension'                 => 'Dimensi EEI',
        'eei_question'                  => 'Pertanyaan EEI',
        'eei_response'                  => 'Respon EEI',
        'pip_plan'                      => 'PIP',
        'pip_review'                    => 'Review PIP',
        'pip_aspek_master'             => 'Master Aspek PIP',
        'idp_plan'                      => 'IDP',
        'idp_item'                      => 'Item IDP',
        'training_program'              => 'Program Training',
        'training_participant'          => 'Peserta Training',
        'training_budget'               => 'Budget Training',
        'rab'                           => 'RAB Event & Promotion',
        'sponsorship_dobel'              => 'Sponsor Dobel (Sponsorship)',
        'rab_laporan'                   => 'Laporan Realisasi RAB',
        'budget_fs'                     => 'Penautan FlowStore (Budget)',
        'talent_placement'              => 'Penempatan Talent',
        'talent_period'                 => 'Periode Talent',
        'talent_viewer'                 => 'Viewer Talent',
        // Lainnya
        'theme_period'                  => 'Tema Periode',
        'stock_voucher'                 => 'Stok Voucher (Kode)',
        'legal_review'                  => 'Review Kontrak Legal',
        'legal_pks'                     => 'PKS (Legal)',
        'legal_spk'                     => 'Review SPK (Legal)',
        'legal_psm_mall'                => 'PSM Mall (Legal)',
        'legal_psm_gudang'              => 'PSM Gudang (Legal)',
        'legal_psm_developer'           => 'PSM Developer (Legal)',
        'legal_kontrak_pameran'         => 'Kontrak Pameran (Legal)',
        'dashboard'                     => 'Dashboard Utama',
        'profile'                       => 'Profil Akun',
        'work_initiative'               => 'Progress Report',
        // Portal — Akses Aplikasi
        'company'                       => 'Unit Bisnis',
        'department_app_access'         => 'Akses Aplikasi Departemen',
        'employee_app_access'           => 'Akses Aplikasi Karyawan',
        'app_sync'                      => 'Kiriman ke Aplikasi Lain',
        'integrasi_tautan'              => 'Penautan Akun (Integrasi)',
        'integrasi_akun'                => 'Daftar Akun (Integrasi)',
        'integrasi_padanan'             => 'Padanan Departemen (Integrasi)',
    ];

    // Label ramah-baca untuk sebuah module key; fallback humanize bila tak terdaftar
    public static function moduleLabel(string $key): string
    {
        return self::MODULE_LABELS[$key] ?? ucwords(str_replace('_', ' ', $key));
    }

    /**
     * Tetapkan pelaku secara eksplisit, untuk konteks yang TIDAK punya sesi.
     *
     * Perintah CLI dan cron tidak punya sesi, jadi write() akan mencatat
     * "System" — padahal impor akses dijalankan atas tanggung jawab orang
     * tertentu, dan jejak audit yang berbunyi "System" untuk 48 penautan
     * tidak bisa dipakai menjawab "siapa menautkan ini".
     *
     * Sesi tetap menang bila ada: ini hanya mengisi yang kosong.
     */
    public static function sebagai(?int $userId): void
    {
        if ($userId === null) {
            self::$_aktor = null;

            return;
        }

        $u = db_connect()->table('users')->select('id, name, role')
            ->where('id', $userId)->get()->getRowArray();

        self::$_aktor = $u ? [
            'user_id'   => (int) $u['id'],
            'user_name' => (string) $u['name'],
            'user_role' => (string) ($u['role'] ?? ''),
        ] : null;
    }

    public static function captureBefore(mixed $data): void
    {
        self::$_before = is_array($data) ? $data : null;
    }

    public static function captureAfter(array $data): void
    {
        self::$_after = $data;
    }

    public static function write(
        string  $action,
        string  $module,
        ?string $targetId    = null,
        ?string $targetLabel = null,
        array   $detail      = []
    ): void {
        if (self::$_before !== null) {
            $detail['_before'] = self::$_before;
            self::$_before = null;
        }
        if (self::$_after !== null) {
            $detail['_after'] = self::$_after;
            self::$_after = null;
        }

        $session = session();
        $ip      = service('request')->getIPAddress();

        // Sesi lebih diutamakan; aktor eksplisit hanya mengisi konteks CLI.
        $aktorId   = $session->get('user_id')   ?? (self::$_aktor['user_id']   ?? null);
        $aktorNama = $session->get('user_name') ?? (self::$_aktor['user_name'] ?? 'System');
        $aktorRole = $session->get('user_role') ?? (self::$_aktor['user_role'] ?? '');

        $loopback = ['127.0.0.1', '::1', '0:0:0:0:0:0:0:1'];
        $computerName = in_array($ip, $loopback) ? 'localhost' : $ip;

        db_connect()->table('activity_logs')->insert([
            'user_id'      => $aktorId,
            'user_name'    => $aktorNama,
            'user_role'    => $aktorRole,
            'action'       => $action,
            'module'       => $module,
            'target_id'    => $targetId,
            'target_label' => $targetLabel,
            'detail'       => !empty($detail) ? json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : null,
            'ip_address'    => $ip,
            'computer_name' => $computerName,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }
}

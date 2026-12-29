<?php

namespace App\Controllers;

use App\Models\EmployeeModel;
use App\Models\EmployeePositionModel;
use App\Models\EmployeeCertificateModel;
use App\Models\EmployeeTrainingModel;
use App\Models\TrainingProgramModel;
use App\Models\DepartmentModel;
use App\Models\DivisionModel;
use App\Models\JabatanModel;
use App\Models\UserModel;
use App\Models\RoleModel;
use App\Models\EmployeeChangeRequestModel;
use App\Models\EmployeeDocumentModel;
use App\Models\AppModel;
use App\Models\AppRoleModel;
use App\Models\CompanyModel;
use App\Models\EmployeeAppAccessModel;
use App\Libraries\ActivityLog;
use App\Libraries\AppSync;
use App\Libraries\DataKurang;
use App\Libraries\GedungTugas;
use App\Libraries\SimpleXlsx;

class PeopleEmployees extends BaseController
{
    public function index()
    {
        if (! $this->canViewMenu('people_dev') && ! $this->canViewMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $employees = (new EmployeeModel())->getWithDept();

        foreach ($employees as &$e) {
            $e['masa_kerja'] = EmployeeModel::getMasaKerja($e['tanggal_masuk']);
        }

        return view('people/employees/index', [
            'user'        => $this->currentUser(),
            'employees'   => $employees,
            'departments' => (new DepartmentModel())->selectable(),
            'divisions'   => (new DivisionModel())->aktif(array_column($employees, 'division_id')),
            'jabatanMap'  => (new JabatanModel())->getAllAsMap(),
            'allEmployees'=> $employees,
            'gedung'      => GedungTugas::daftar(),
        ]);
    }

    /** "3,45" → "3.45", di luar rentang 0–4 dibuang. Null bila kosong/bukan angka. */
    private function normalIpk(?string $v): ?string
    {
        if ($v === null || trim($v) === '') return null;
        $v = str_replace(',', '.', trim($v));
        if (! is_numeric($v)) return null;
        $n = (float) $v;
        return ($n < 0 || $n > 4) ? null : number_format($n, 2, '.', '');
    }

    /**
     * Validasi field pendidikan dari form HR. Mengembalikan pesan galat, atau
     * null bila lolos. Aturannya sengaja disamakan dengan jalur ESS
     * (Users::validasiFieldPengajuan) supaya HR dan karyawan tidak tunduk pada
     * batasan yang berbeda untuk data yang sama.
     */
    private function validasiDataHr(array $post, int $karyawanId = 0): ?string
    {
        if ($err = (new EmployeeModel())->periksaEmailAkun($post['email_akun'] ?? null, $karyawanId)) return $err;
        if (GedungTugas::takDikenal($post['gedung_tugas'] ?? [], array_keys(GedungTugas::daftar(true)))) {
            return 'Pilihan gedung tugas tidak dikenal. Muat ulang halaman, lalu pilih lagi.';
        }

        // Nomor identitas: aturan sama persis dengan jalur ESS.
        foreach (['nik_ktp', 'no_kk', 'no_npwp', 'no_npwp16'] as $f) {
            $v = trim($post[$f] ?? '');
            if ($v === '') continue;
            if ($err = Users::validasiNomorIdentitas($f, $v)) return $err;
        }

        $M   = \App\Models\EmployeeChangeRequestModel::class;
        $jen = trim($post['pendidikan'] ?? '');
        $ipk = trim($post['ipk'] ?? '');
        $thn = trim($post['tahun_lulus'] ?? '');

        if ($ipk !== '') {
            if (! $M::jenjangPunyaIpk($jen)) {
                return 'IPK hanya berlaku untuk jenjang D1 ke atas. Pilih jenjang yang sesuai atau kosongkan IPK.';
            }
            $n = str_replace(',', '.', $ipk);
            if (! is_numeric($n))            return 'IPK harus berupa angka, contoh: 3.45.';
            if ((float) $n < 0 || (float) $n > 4) return 'IPK harus berada di rentang 0,00 sampai 4,00.';
        }

        if ($thn !== '') {
            if (! ctype_digit($thn)) return 'Tahun lulus harus berupa angka 4 digit, contoh: 2015.';
            $th = (int) $thn;
            if ($th < 1950 || $th > (int) date('Y')) {
                return 'Tahun lulus harus antara 1950 sampai ' . date('Y') . '.';
            }
        }

        return null;
    }

    // Field profil tambahan (status kontrak, project/payroll, dll) dari form
    private function profileData(array $post): array
    {
        $f = fn($k) => trim($post[$k] ?? '') ?: null;
        $data = [
            'email_kerja'        => $f('email_kerja'),
            'nik_ktp'            => $f('nik_ktp'),
            'no_kk'              => $f('no_kk'),
            'no_npwp'            => $f('no_npwp'),
            'no_npwp16'          => $f('no_npwp16'),
            'status_kontrak'     => $f('status_kontrak'),
            'tanggal_akhir_kontrak' => $f('tanggal_akhir_kontrak'),
            'project'            => $f('project'),
            'pendidikan'         => $f('pendidikan'),
            'institusi'          => $f('institusi'),
            'jurusan'            => $f('jurusan'),
            'tahun_lulus'        => $f('tahun_lulus'),
            'status_pernikahan'  => $f('status_pernikahan'),
            'agama'              => $f('agama'),
            'jabatan_sebelumnya' => $f('jabatan_sebelumnya'),
            'alamat'             => $f('alamat'),
            'alamat_non_bpn'     => $f('alamat_non_bpn'),
        ];

        // IPK ditentukan oleh jenjang, dengan satu pengecualian penting:
        // bila jenjang masih berupa teks lama hasil impor ("UNIBA", "SMU"),
        // kita TIDAK tahu apakah IPK relevan — kolomnya sengaja tidak disentuh
        // agar penyuntingan field lain tidak menghapus IPK yang sudah benar.
        $M   = \App\Models\EmployeeChangeRequestModel::class;
        $jen = $f('pendidikan');
        if ($M::jenjangPunyaIpk($jen)) {
            $data['ipk'] = $this->normalIpk($f('ipk'));
        } elseif ($jen !== null && in_array(strtoupper($jen), $M::JENJANG, true)) {
            $data['ipk'] = null;   // jenjang dikenal dan memang tidak ber-IPK
        }

        // Hanya bila isiannya memang ada di form yang dikirim — halaman yang
        // terbuka sejak sebelum rilis tidak boleh mengosongkan keduanya.
        if (array_key_exists('email_akun', $post)) {
            $data['email_akun'] = EmployeeModel::normalEmailAkun($post['email_akun']);
        }
        if (! empty($post['gedung_tugas_ada'])) {
            $data['gedung_tugas'] = GedungTugas::tulis($post['gedung_tugas'] ?? [], array_keys(GedungTugas::daftar(true)));
        }

        return $data;
    }

    // Buatkan akun login untuk karyawan (link employees.user_id ke users)
    public function createAccount(int $id)
    {
        if (! $this->canEditMenu('people_dev') && ! $this->canEditMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $emp = (new EmployeeModel())->find($id);
        if (! $emp) return redirect()->to('/people/employees')->with('error', 'Karyawan tidak ditemukan.');
        if (! empty($emp['user_id'])) return redirect()->to('/people/employees/' . $id)->with('error', 'Karyawan ini sudah punya akun login.');

        $email  = trim($this->request->getPost('email') ?? '') ?: trim($emp['email'] ?? '');
        $roleId = (int) $this->request->getPost('role_id');
        if ($email === '') return redirect()->to('/people/employees/' . $id)->with('error', 'Email wajib diisi untuk membuat akun.');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) return redirect()->to('/people/employees/' . $id)->with('error', 'Format email tidak valid.');
        if ((new UserModel())->where('email', $email)->first()) return redirect()->to('/people/employees/' . $id)->with('error', 'Email sudah dipakai akun lain.');
        $role = (new RoleModel())->find($roleId);
        if (! $role) return redirect()->to('/people/employees/' . $id)->with('error', 'Role wajib dipilih.');
        if (($role['slug'] ?? '') === 'admin') {
            return redirect()->to('/people/employees/' . $id)->with('error', 'Role Admin tidak dapat diberikan dari sini. Buat akun Admin lewat menu Users.');
        }

        $pass = bin2hex(random_bytes(4)); // password awal acak (8 char), wajib diganti saat login pertama
        $userId = (new UserModel())->insert([
            'name'                 => $emp['nama'],
            'email'                => $email,
            'password'             => password_hash($pass, PASSWORD_BCRYPT),
            'role'                 => $role['slug'],
            'role_id'              => $roleId,
            'department_id'        => $emp['dept_id'] ?: null,
            'is_active'            => 1,
            'must_change_password' => 1,
        ]);
        (new EmployeeModel())->update($id, ['user_id' => $userId]);
        ActivityLog::write('create', 'user', (string) $userId, $emp['nama'], ['dari_karyawan' => $id, 'email' => $email, 'role' => $role['slug']]);

        // Kirim email pemberitahuan akun + kredensial awal ke karyawan (gagal kirim tak membatalkan pembuatan akun).
        $mailOk = $this->sendAccountEmail($email, $emp['nama'], $pass);
        $mailNote = $mailOk ? ' Email pemberitahuan terkirim ke karyawan.' : ' ⚠️ Email gagal dikirim — sampaikan kredensial secara manual.';

        return redirect()->to('/people/employees/' . $id)
            ->with('success', "Akun login dibuat — Email: {$email} · Password awal: {$pass} (wajib diganti saat login pertama)." . $mailNote);
    }

    // Kirim email onboarding akun (kredensial awal + link login). Return true jika terkirim.
    private function sendAccountEmail(string $to, string $nama, string $pass): bool
    {
        try {
            $loginUrl = base_url('login');
            $logoUrl  = base_url('img/onewbl-logo.png');
            $html = '<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;color:#1e293b;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden">'
                . '<div style="background:#ffffff;text-align:center;padding:22px 0;border-bottom:3px solid #f2c14e">'
                . '<img src="' . $logoUrl . '" alt="One WBL ERP" style="height:60px;object-fit:contain">'
                . '</div>'
                . '<div style="padding:24px">'
                . '<h2 style="color:#0f172a;margin-top:0">Akun Login Anda</h2>'
                . '<p>Halo <strong>' . esc($nama) . '</strong>,</p>'
                . '<p>Akun login Anda untuk sistem <strong>One WBL ERP</strong> telah dibuat. Berikut kredensial awal Anda:</p>'
                . '<table style="border-collapse:collapse;margin:12px 0">'
                . '<tr><td style="padding:6px 12px;background:#f1f5f9"><strong>Email</strong></td><td style="padding:6px 12px;background:#f8fafc">' . esc($to) . '</td></tr>'
                . '<tr><td style="padding:6px 12px;background:#f1f5f9"><strong>Password awal</strong></td><td style="padding:6px 12px;background:#f8fafc"><code>' . esc($pass) . '</code></td></tr>'
                . '</table>'
                . '<p style="color:#b45309"><strong>Penting:</strong> demi keamanan, Anda akan diminta <strong>mengganti password</strong> saat login pertama.</p>'
                . '<p style="margin:20px 0"><a href="' . $loginUrl . '" style="background:#0f2a4f;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none">Masuk ke Sistem</a></p>'
                . '<p style="font-size:12px;color:#64748b">Atau buka: ' . $loginUrl . '<br>Jika Anda merasa tidak seharusnya menerima email ini, abaikan saja.</p>'
                . '</div>'   // tutup padding content
                . '</div>';  // tutup kartu luar

            $cfg = config('Email');
            $emailer = \Config\Services::email();
            $emailer->setFrom($cfg->fromEmail, $cfg->fromName);
            $emailer->setTo($to);
            $emailer->setSubject('Akun Login Anda — One WBL ERP');
            $emailer->setMailType('html');
            $emailer->setMessage($html);
            $ok = (bool) $emailer->send();
            if (! $ok) {
                log_message('error', 'Gagal kirim email akun ke ' . $to . ': ' . $emailer->printDebugger(['headers', 'subject', 'body']));
            }
            return $ok;
        } catch (\Throwable $e) {
            log_message('error', 'Gagal kirim email akun: ' . $e->getMessage());
            return false;
        }
    }

    // Tautkan karyawan ke akun user yang SUDAH ADA (bukan buat baru)
    public function linkAccount(int $id)
    {
        if (! $this->canEditMenu('people_dev') && ! $this->canEditMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $emp = (new EmployeeModel())->find($id);
        if (! $emp) return redirect()->to('/people/employees')->with('error', 'Karyawan tidak ditemukan.');
        if (! empty($emp['user_id'])) return redirect()->to('/people/employees/' . $id)->with('error', 'Karyawan ini sudah punya akun.');

        $userId = (int) $this->request->getPost('user_id');
        $user = $userId ? (new UserModel())->find($userId) : null;
        if (! $user) return redirect()->to('/people/employees/' . $id)->with('error', 'Akun tidak valid.');
        // Pastikan akun belum tertaut ke karyawan lain
        if ((new EmployeeModel())->where('user_id', $userId)->where('id !=', $id)->first()) {
            return redirect()->to('/people/employees/' . $id)->with('error', 'Akun ini sudah tertaut ke karyawan lain.');
        }

        (new EmployeeModel())->update($id, ['user_id' => $userId]);
        ActivityLog::write('update', 'employee', (string) $id, $emp['nama'], ['tautkan_akun' => $user['email']]);
        return redirect()->to('/people/employees/' . $id . '#account')->with('success', 'Karyawan ditautkan ke akun ' . esc($user['email']) . '.');
    }

    // ── Pengajuan Perubahan Data (approval HR) ──────────────────────────
    private function canManageRequests(): bool
    {
        return $this->canEditMenu('people_dev') || $this->canEditMenu('hr_main');
    }

    public function changeRequests()
    {
        if (! $this->canManageRequests()) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $model       = new EmployeeChangeRequestModel();
        $docModel    = new EmployeeDocumentModel();
        $pending     = $model->inbox('pending');
        $pendingDocs = $docModel->pendingInbox();

        // Nomor identitas dan kartunya diajukan lewat dua jalur terpisah.
        // Disandingkan di sini supaya HR bisa memutuskan tanpa berpindah
        // bagian — dan supaya nomor yang belum diisi ketahuan saat kartunya
        // diverifikasi.
        $idKaryawan = array_merge(
            array_column($pending, 'employee_id'),
            array_column($pendingDocs, 'employee_id')
        );
        $dokIdentitas = $docModel->identitasUntukKaryawan($idKaryawan);

        $nomorIdentitas = [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $idKaryawan))));
        if ($ids) {
            foreach ((new EmployeeModel())
                ->select('id, ' . implode(', ', EmployeeDocumentModel::PASANGAN_NOMOR))
                ->whereIn('id', $ids)->findAll() as $e) {
                $nomorIdentitas[(int) $e['id']] = $e;
            }
        }

        return view('people/change_requests', [
            'user'        => $this->currentUser(),
            'pending'     => $pending,
            'processed'   => array_merge($model->inbox('approved'), $model->inbox('rejected')),
            'pendingDocs' => $pendingDocs,
            'jenisDok'    => EmployeeDocumentModel::JENIS,
            'pendingCerts'=> (new EmployeeCertificateModel())->pendingInbox(),
            'jenisSert'   => EmployeeCertificateModel::JENIS,
            'levelSert'   => EmployeeCertificateModel::LEVEL,
            'dokIdentitas'   => $dokIdentitas,
            'nomorIdentitas' => $nomorIdentitas,
        ]);
    }

    /**
     * Status Login Karyawan — memantau siapa yang sudah benar-benar memakai
     * MIC setelah didaftarkan. Dibuat untuk masa pengkinian data: membuat
     * ratusan akun tak ada gunanya bila tak ada yang tahu siapa yang belum
     * pernah masuk.
     */
    public function statusLogin()
    {
        if (! $this->canViewMenu('people_dev') && ! $this->canViewMenu('hr_main')) {
            return redirect()->to('/events')->with('error', 'Akses ditolak.');
        }

        $model = new EmployeeModel();
        $semua = $model->statusLogin();          // satu kali saja untuk seluruh halaman

        // Penyaringan BERTINGKAT, dan urutannya penting.
        // Kartu ringkasan bukan sekadar angka — ia juga tombol filter keadaan.
        // Karena itu kartu dihitung dari data yang sudah disaring DEPARTEMEN
        // saja: kalau ikut tersaring keadaan, kartu lain jadi nol dan filternya
        // mengunci diri sendiri — tak ada lagi jalan berpindah keadaan.
        $dept = (int) $this->request->getGet('dept');
        $rows = $dept > 0
            ? array_values(array_filter($semua, static fn ($r) => (int) $r['dept_id'] === $dept))
            : $semua;

        $rekap = EmployeeModel::rekapStatusLogin($rows);

        $keadaan = (string) $this->request->getGet('keadaan');
        if ($keadaan !== '' && isset($rekap['per_keadaan'][$keadaan])) {
            $rows = array_values(array_filter($rows, static fn ($r) => $r['keadaan'] === $keadaan));
        }

        // Yang bermasalah ditaruh di atas — itu yang perlu ditindaklanjuti.
        $bobot = ['belum_akun' => 0, 'akun_nonaktif' => 1, 'belum_login' => 2, 'belum_ganti' => 3, 'aktif' => 4];
        usort($rows, static fn ($a, $b) =>
            [$bobot[$a['keadaan']], $a['dept_name'] ?? '', $a['nama']]
            <=> [$bobot[$b['keadaan']], $b['dept_name'] ?? '', $b['nama']]);

        if ($this->request->getGet('export') === 'csv') {
            return $this->exportStatusLogin($rows);
        }

        return view('people/status_login', [
            'user'        => $this->currentUser(),
            'rows'        => $rows,
            'rekap'       => $rekap,
            'departments' => (new DepartmentModel())->selectable(),
            'fDept'       => $dept,
            'fKeadaan'    => $keadaan,
        ]);
    }

    private function exportStatusLogin(array $rows)
    {
        $label = [
            'belum_akun'    => 'Belum dibuatkan akun',
            'akun_nonaktif' => 'Akun dinonaktifkan',
            'belum_login'   => 'Belum pernah login',
            'belum_ganti'   => 'Login, belum ganti password',
            'aktif'         => 'Aktif',
        ];
        $esc = fn ($v) => '"' . str_replace('"', '""', (string) ($v ?? '')) . '"';
        $csv = "\xEF\xBB\xBF" . implode(',', array_map($esc,
            ['No', 'Departemen', 'Nama', 'Email Login', 'Status', 'Login Terakhir', 'Umur Akun (hari)'])) . "\r\n";

        $i = 1;
        foreach ($rows as $r) {
            $csv .= implode(',', array_map($esc, [
                $i++, $r['dept_name'] ?: '(tanpa departemen)', $r['nama'],
                $r['email_login'] ?: '', $label[$r['keadaan']],
                $r['last_login_at'] ?: '', $r['umur_akun'] ?? '',
            ])) . "\r\n";
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="status_login_karyawan_' . date('Ymd') . '.csv"')
            ->setBody($csv);
    }

    /**
     * Data Kurang — data karyawan yang harus dilengkapi sebelum dipakai bersama
     * oleh sistem lain. Hak akses sama dengan Data Karyawan.
     */
    public function dataKurang()
    {
        if (! $this->canViewMenu('people_dev') && ! $this->canViewMenu('hr_main')) {
            return redirect()->to('/events')->with('error', 'Akses ditolak.');
        }

        $dept  = (int) $this->request->getGet('dept');
        $jenis = (string) $this->request->getGet('jenis');
        $akun  = (string) $this->request->getGet('akun');
        if (! isset(DataKurang::JENIS[$jenis])) $jenis = '';
        if (! in_array($akun, ['ada', 'belum'], true)) $akun = '';

        // Kartu dihitung sebelum disaring per jenis, supaya tetap bisa berpindah jenis.
        $diDept = static fn ($r) => (! $dept || (int) $r['dept_id'] === $dept)
            && ($akun === '' || DataKurang::punyaAkun($r) === ($akun === 'ada'));
        $semua   = DataKurang::ambil(db_connect());
        $rows    = array_values(array_filter(DataKurang::periksa($semua), $diDept));
        $ringkas = DataKurang::ringkas($rows);
        $jumlahKurang  = count($rows);
        $jumlahBerakun = count(array_filter($rows, [DataKurang::class, 'punyaAkun']));
        if ($jenis !== '') $rows = array_values(array_filter($rows, static fn ($r) => isset($r['kurang'][$jenis])));

        $labelDept = static fn (array $r) => DepartmentModel::label((int) $r['dept_id'], $r['departemen'] ?? '') ?: '—';

        if ($this->request->getGet('export') === 'xlsx') {
            return $this->response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="data-karyawan-kurang-' . date('Ymd') . '.xlsx"')
                ->setBody(SimpleXlsx::build(DataKurang::lembar($rows, $ringkas, GedungTugas::daftar(true), $labelDept), [
                    'Ringkasan' => [36, 18, 22],
                    'Daftar'    => [6, 8, 14, 32, 30, 32, 14, 32, 32, 32, 32, 26, 48, 70],
                ]));
        }

        return view('people/data_kurang', [
            'user'           => $this->currentUser(),
            'rows'           => $rows,
            'ringkas'        => $ringkas,
            'jumlahKurang'   => $jumlahKurang,
            'jumlahBerakun'  => $jumlahBerakun,
            'jumlahKaryawan' => count(array_filter($semua, static fn ($r) => $diDept($r)
                && in_array($r['status'], EmployeeModel::MASIH_BEKERJA, true))),
            'departments'    => (new DepartmentModel())->selectable(),
            'labelDept'      => $labelDept,
            'bolehEdit'      => $this->canEditMenu('people_dev') || $this->canEditMenu('hr_main'),
            'fDept'          => $dept,
            'fJenis'         => $jenis,
            'fAkun'          => $akun,
        ]);
    }

    // Serve file sertifikat karyawan lewat auth (HR/People Dev atau karyawan pemilik).
    public function viewCertificate(int $id)
    {
        $cert = (new EmployeeCertificateModel())->find($id);
        if (! $cert || empty($cert['file_name'])) return $this->response->setStatusCode(404)->setBody('Tidak ditemukan.');

        $allowed = $this->canManageRequests();
        if (! $allowed) {
            $emp = (new EmployeeModel())->find($cert['employee_id']);
            $allowed = $emp && ! empty($emp['user_id']) && (int) $emp['user_id'] === (int) session()->get('user_id');
        }
        if (! $allowed) return $this->response->setStatusCode(403)->setBody('Akses ditolak.');

        $path = WRITEPATH . 'uploads/certificates/' . basename($cert['file_name']);
        if (! is_file($path)) return $this->response->setStatusCode(404)->setBody('File tidak ditemukan.');

        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][$ext] ?? 'application/octet-stream';
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($cert['file_name']) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($path));
    }

    // Serve foto karyawan lewat auth (tidak publik). Akses cukup login (foto wajah, sensitivitas rendah).
    public function viewPhoto(string $name)
    {
        $name = basename($name); // cegah path traversal
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return $this->response->setStatusCode(404)->setBody('Not found.');
        }
        $path = WRITEPATH . 'uploads/photos/' . $name;
        if (! is_file($path)) return $this->response->setStatusCode(404)->setBody('Not found.');

        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif'][$ext] ?? 'application/octet-stream';
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Cache-Control', 'private, max-age=86400')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($path));
    }

    // Serve file dokumen lewat auth (PII — tidak boleh diakses publik langsung).
    public function viewDocument(int $id)
    {
        $doc = (new EmployeeDocumentModel())->find($id);
        if (! $doc) return $this->response->setStatusCode(404)->setBody('Dokumen tidak ditemukan.');

        // Akses: HR/People Dev (boleh semua) atau karyawan pemilik dokumen.
        $allowed = $this->canManageRequests();
        if (! $allowed) {
            $emp = (new EmployeeModel())->find($doc['employee_id']);
            $allowed = $emp && ! empty($emp['user_id']) && (int) $emp['user_id'] === (int) session()->get('user_id');
        }
        if (! $allowed) return $this->response->setStatusCode(403)->setBody('Akses ditolak.');

        $path = WRITEPATH . 'uploads/docs/' . basename($doc['file_name']);
        if (! is_file($path)) return $this->response->setStatusCode(404)->setBody('File tidak ditemukan.');

        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][$ext] ?? 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($doc['file_name']) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($path));
    }

    // ── Dokumen Karyawan (upload HR langsung + verifikasi) ───────────────
    public function uploadDocument(int $employeeId)
    {
        if (! $this->canManageRequests()) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        if (! (new EmployeeModel())->find($employeeId)) return redirect()->to('/people/employees')->with('error', 'Karyawan tidak ditemukan.');

        $jenis = $this->request->getPost('jenis');
        if (! array_key_exists($jenis, EmployeeDocumentModel::JENIS)) return redirect()->to('/people/employees/' . $employeeId)->with('error', 'Jenis dokumen tidak valid.');
        $nama = trim((string) $this->request->getPost('nama_dokumen')) ?: null;
        if ($jenis === 'lainnya' && ! $nama) return redirect()->to('/people/employees/' . $employeeId)->with('error', 'Sebutkan nama dokumen untuk jenis "Lainnya".');

        $file = $this->request->getFile('file');
        if (! $file || ! $file->isValid() || $file->hasMoved()) return redirect()->to('/people/employees/' . $employeeId)->with('error', 'File tidak valid.');
        $ext = strtolower($file->getExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'], true)) return redirect()->to('/people/employees/' . $employeeId)->with('error', 'Hanya file JPG, PNG, atau PDF.');
        if ($file->getSize() > 5 * 1024 * 1024) return redirect()->to('/people/employees/' . $employeeId)->with('error', 'Ukuran file maksimal 5 MB.');

        $dir = WRITEPATH . 'uploads/docs/';
        if (! is_dir($dir)) mkdir($dir, 0775, true);
        $newName = 'doc_' . $employeeId . '_' . time() . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $file->move($dir, $newName);
        \App\Libraries\ImageCompressor::compress($dir . '/' . $newName);

        (new EmployeeDocumentModel())->insert([
            'employee_id'  => $employeeId, 'jenis' => $jenis, 'nama_dokumen' => $nama,
            'file_name'    => $newName, 'file_asli' => $file->getClientName(),
            'status'       => 'approved', 'uploaded_by' => session()->get('user_id'),
            'reviewed_by'  => session()->get('user_id'), 'reviewed_at' => date('Y-m-d H:i:s'),
        ]);
        ActivityLog::write('create', 'employee_document', (string) $employeeId, EmployeeDocumentModel::jenisLabel($jenis, $nama), ['oleh' => 'HR']);
        return redirect()->to('/people/employees/' . $employeeId . '#documents')->with('success', 'Dokumen diunggah.');
    }

    public function approveDocument(int $id)
    {
        if (! $this->canManageRequests()) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $m = new EmployeeDocumentModel();
        $doc = $m->find($id);
        if (! $doc || $doc['status'] !== 'pending') return redirect()->to('/people/change-requests')->with('error', 'Dokumen tidak valid.');
        $m->update($id, ['status' => 'approved', 'reviewed_by' => session()->get('user_id'), 'reviewed_at' => date('Y-m-d H:i:s')]);
        ActivityLog::write('update', 'employee_document', (string) $doc['employee_id'], EmployeeDocumentModel::jenisLabel($doc['jenis'], $doc['nama_dokumen']), ['status' => 'approved']);

        // Notifikasi hasil ke karyawan pengunggah
        \App\Libraries\Notify::send(
            [(int) ($doc['uploaded_by'] ?? 0)], (int) session()->get('user_id'), 'hr', 'result',
            'Dokumen diverifikasi: ' . EmployeeDocumentModel::jenisLabel($doc['jenis'], $doc['nama_dokumen']),
            null, 'employee_document', $id, 'profile'
        );

        return redirect()->to('/people/change-requests')->with('success', 'Dokumen diverifikasi.');
    }

    public function rejectDocument(int $id)
    {
        if (! $this->canManageRequests()) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $catatan = trim((string) $this->request->getPost('catatan'));
        if ($catatan === '') return redirect()->to('/people/change-requests')->with('error', 'Alasan penolakan wajib diisi.');
        $m = new EmployeeDocumentModel();
        $doc = $m->find($id);
        if (! $doc || $doc['status'] !== 'pending') return redirect()->to('/people/change-requests')->with('error', 'Dokumen tidak valid.');
        // Hapus file yang ditolak. `file_name` ikut dikosongkan — kalau tidak,
        // tautan "Lihat" tetap muncul di daftar karyawan dan berujung 404.
        $path = WRITEPATH . 'uploads/docs/' . $doc['file_name'];
        if (is_file($path)) @unlink($path);
        $m->update($id, ['status' => 'rejected', 'file_name' => null, 'reviewed_by' => session()->get('user_id'), 'reviewed_at' => date('Y-m-d H:i:s'), 'catatan' => $catatan]);
        ActivityLog::write('update', 'employee_document', (string) $doc['employee_id'], EmployeeDocumentModel::jenisLabel($doc['jenis'], $doc['nama_dokumen']), ['status' => 'rejected']);

        // Notifikasi hasil + alasan ke karyawan pengunggah (file sudah dihapus,
        // jadi pemberitahuan ini satu-satunya cara dia tahu harus unggah ulang)
        \App\Libraries\Notify::send(
            [(int) ($doc['uploaded_by'] ?? 0)], (int) session()->get('user_id'), 'hr', 'result',
            'Dokumen ditolak: ' . EmployeeDocumentModel::jenisLabel($doc['jenis'], $doc['nama_dokumen']),
            'Alasan: ' . $catatan . ' — silakan unggah ulang.', 'employee_document', $id, 'profile'
        );

        return redirect()->to('/people/change-requests')->with('success', 'Dokumen ditolak.');
    }

    public function deleteDocument(int $id)
    {
        if (! $this->canManageRequests()) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $m = new EmployeeDocumentModel();
        $doc = $m->find($id);
        if (! $doc) return redirect()->to('/people/employees')->with('error', 'Dokumen tidak ditemukan.');
        $path = WRITEPATH . 'uploads/docs/' . $doc['file_name'];
        if (is_file($path)) @unlink($path);
        $m->delete($id);
        ActivityLog::write('delete', 'employee_document', (string) $doc['employee_id'], EmployeeDocumentModel::jenisLabel($doc['jenis'], $doc['nama_dokumen']));
        return redirect()->to('/people/employees/' . $doc['employee_id'] . '#documents')->with('success', 'Dokumen dihapus.');
    }

    public function approveChange(int $id)
    {
        if (! $this->canManageRequests()) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $model = new EmployeeChangeRequestModel();
        $req = $model->find($id);
        if (! $req || $req['status'] !== 'pending') return redirect()->to('/people/change-requests')->with('error', 'Pengajuan tidak valid.');
        // Defense-in-depth: hanya field whitelist yang boleh ditulis ke employees.
        if (! array_key_exists($req['field'], EmployeeChangeRequestModel::EDITABLE)) {
            return redirect()->to('/people/change-requests')->with('error', 'Field tidak diizinkan.');
        }

        $empModel = new EmployeeModel();
        $emp = $empModel->find($req['employee_id']);
        if (! $emp) return redirect()->to('/people/change-requests')->with('error', 'Karyawan tidak ditemukan.');

        // Foto: bersihkan file lama setelah commit nilai baru
        if ($req['field'] === 'foto') {
            $dir = WRITEPATH . 'uploads/photos/';
            if (! empty($emp['foto']) && file_exists($dir . $emp['foto'])) @unlink($dir . $emp['foto']);
        }

        // Setiap field disetujui terpisah, jadi aturan yang berlaku saat
        // pengajuan dibuat belum tentu masih berlaku saat disetujui. Tanpa
        // pemeriksaan ulang di sini, menyetujui IPK tapi menolak jenjangnya
        // menghasilkan kombinasi mustahil seperti "SMA · IPK 4.00".
        $M    = EmployeeChangeRequestModel::class;
        $tulis = [$req['field'] => $req['value_new']];

        if ($req['field'] === 'ipk' && ! $M::jenjangPunyaIpk($emp['pendidikan'] ?? '')) {
            return redirect()->to('/people/change-requests')->with('error',
                'Jenjang pendidikan karyawan saat ini "' . ($emp['pendidikan'] ?: '—')
                . '" tidak mengenal IPK. Setujui dulu pengajuan Pendidikan Terakhir-nya, baru IPK ini bisa disetujui.');
        }

        // Jenjang turun ke tingkat tanpa IPK → IPK lama ikut dibersihkan,
        // kalau tidak angkanya tertinggal dan tampil sebagai "SMA · IPK 3.45".
        if ($req['field'] === 'pendidikan'
            && ! $M::jenjangPunyaIpk($req['value_new'])
            && ($emp['ipk'] ?? null) !== null) {
            $tulis['ipk'] = null;
        }

        $empModel->update($req['employee_id'], $tulis);

        // Jika email berubah & karyawan punya akun login → email login ikut berubah
        if ($req['field'] === 'email' && ! empty($emp['user_id'])) {
            $userModel = new UserModel();
            $clash = $userModel->where('email', $req['value_new'])->where('id !=', $emp['user_id'])->first();
            if (! $clash) {
                $userModel->update($emp['user_id'], ['email' => $req['value_new']]);
            }
        }

        $model->update($id, ['status' => 'approved', 'reviewed_by' => session()->get('user_id'), 'reviewed_at' => date('Y-m-d H:i:s')]);
        ActivityLog::write('update', 'employee', (string) $req['employee_id'], $emp['nama'], ['field' => $req['field'], 'dari' => $req['value_old'], 'jadi' => $req['value_new'], 'via' => 'pengajuan_karyawan']);

        // Notifikasi hasil ke karyawan pengaju
        \App\Libraries\Notify::send(
            [(int) $req['requested_by']], (int) session()->get('user_id'), 'hr', 'result',
            'Pengajuan data disetujui: ' . $req['label'], null, 'employee_change_request', $id, 'profile'
        );

        return redirect()->to('/people/change-requests')->with('success', 'Pengajuan disetujui & data diperbarui.');
    }

    public function rejectChange(int $id)
    {
        if (! $this->canManageRequests()) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $catatan = trim((string) $this->request->getPost('catatan'));
        if ($catatan === '') return redirect()->to('/people/change-requests')->with('error', 'Alasan penolakan wajib diisi.');

        $model = new EmployeeChangeRequestModel();
        $req = $model->find($id);
        if (! $req || $req['status'] !== 'pending') return redirect()->to('/people/change-requests')->with('error', 'Pengajuan tidak valid.');

        // Foto ditolak → hapus file yang sudah terupload
        if ($req['field'] === 'foto') {
            $dir = WRITEPATH . 'uploads/photos/';
            if (! empty($req['value_new']) && file_exists($dir . $req['value_new'])) @unlink($dir . $req['value_new']);
        }

        $model->update($id, ['status' => 'rejected', 'reviewed_by' => session()->get('user_id'), 'reviewed_at' => date('Y-m-d H:i:s'), 'catatan' => $catatan]);
        ActivityLog::write('update', 'employee_change_request', (string) $id, $req['label'], ['status' => 'rejected']);

        // Notifikasi hasil + alasan ke karyawan pengaju
        \App\Libraries\Notify::send(
            [(int) $req['requested_by']], (int) session()->get('user_id'), 'hr', 'result',
            'Pengajuan data ditolak: ' . $req['label'], 'Alasan: ' . $catatan, 'employee_change_request', $id, 'profile'
        );

        return redirect()->to('/people/change-requests')->with('success', 'Pengajuan ditolak.');
    }

    // Export seluruh data karyawan ke CSV (buka di Excel)
    public function export()
    {
        if (! $this->canViewMenu('people_dev') && ! $this->canViewMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $employees = (new EmployeeModel())->getWithDept();

        $cols = ['No', 'NIK', 'NIK KTP', 'No. KK', 'No. NPWP', 'No. NPWP-16', 'Nama', 'Jenis Kelamin', 'Tanggal Lahir', 'Tanggal Masuk', 'Masa Kerja',
                 'Departemen', 'Divisi', 'Jabatan', 'Grade', 'Atasan', 'Status Kontrak', 'Project (Sumber Gaji)',
                 'Pendidikan', 'Sekolah/Perguruan Tinggi', 'Jurusan/Fakultas', 'IPK', 'Tahun Lulus',
                 'Status Pernikahan', 'Agama', 'Jabatan Sebelumnya',
                 'No HP', 'Email', 'Alamat', 'Alamat Non-BPN', 'Status', 'Catatan', 'Email Akun', 'Gedung Tugas'];
        $gedung = GedungTugas::daftar(true);
        $esc = fn($v) => '"' . str_replace('"', '""', (string) ($v ?? '')) . '"';

        $csv = "\xEF\xBB\xBF" . implode(',', array_map($esc, $cols)) . "\r\n";
        $i = 1;
        foreach ($employees as $e) {
            $row = [
                $i++, $e['nik'] ?? '', $e['nik_ktp'] ?? '', $e['no_kk'] ?? '', $e['no_npwp'] ?? '', $e['no_npwp16'] ?? '', $e['nama'] ?? '',
                ($e['jenis_kelamin'] === 'P' ? 'Perempuan' : ($e['jenis_kelamin'] === 'L' ? 'Laki-laki' : '')),
                $e['tanggal_lahir'] ?? '', $e['tanggal_masuk'] ?? '',
                EmployeeModel::getMasaKerja($e['tanggal_masuk'] ?? null),
                $e['dept_name'] ?? '', $e['division_nama'] ?? '',
                $e['jabatan'] ?? '', $e['jabatan_grade'] ?? '', $e['atasan_nama'] ?? '',
                $e['status_kontrak'] ?? '', $e['project'] ?? '',
                $e['pendidikan'] ?? '', $e['institusi'] ?? '', $e['jurusan'] ?? '', $e['ipk'] ?? '', $e['tahun_lulus'] ?? '',
                $e['status_pernikahan'] ?? '', $e['agama'] ?? '', $e['jabatan_sebelumnya'] ?? '',
                $e['no_hp'] ?? '', $e['email'] ?? '', $e['alamat'] ?? '', $e['alamat_non_bpn'] ?? '', $e['status'] ?? '', $e['catatan'] ?? '',
                $e['email_akun'] ?? '', GedungTugas::label($e['gedung_tugas'] ?? null, $gedung),
            ];
            $csv .= implode(',', array_map($esc, $row)) . "\r\n";
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="data-karyawan-' . date('Ymd') . '.csv"')
            ->setBody($csv);
    }

    public function show(int $id)
    {
        if (! $this->canViewMenu('people_dev') && ! $this->canViewMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $employee = (new EmployeeModel())->findWithDept($id);
        if (! $employee) return redirect()->to('/people/employees')->with('error', 'Karyawan tidak ditemukan.');

        $employee['masa_kerja'] = EmployeeModel::getMasaKerja($employee['tanggal_masuk']);

        $positions    = (new EmployeePositionModel())->getByEmployee($id);
        $certificates = (new EmployeeCertificateModel())->getByEmployee($id);

        foreach ($certificates as &$c) {
            $c['status'] = EmployeeCertificateModel::getCertStatus($c['tanggal_kadaluarsa']);
        }

        $allEmployees = (new EmployeeModel())->getWithDept();
        $departments  = (new DepartmentModel())->selectable();
        // Departemen karyawan ini harus selalu ada di pilihan (mis. departemen
        // outsource, yang tidak ada di selectable()). Kalau tidak, menyimpan
        // form apa adanya diam-diam mengosongkan departemen dan jabatannya.
        if ($employee['dept_id'] && ! in_array((int) $employee['dept_id'], array_map('intval', array_column($departments, 'id')), true)
            && ($dept = (new DepartmentModel())->find($employee['dept_id']))) {
            $departments[] = $dept + ['label' => DepartmentModel::label((int) $dept['id'], $dept['name'])];
        }

        // Derive current division for the edit form — employees.division_id takes precedence (Deputy case)
        $currentDivisionId = $employee['division_id'] ?? null;
        if (! $currentDivisionId && $employee['dept_id']) {
            foreach ($departments as $d) {
                if ($d['id'] == $employee['dept_id']) {
                    $currentDivisionId = $d['division_id'] ?? null;
                    break;
                }
            }
        }

        return view('people/employees/detail', [
            'user'              => $this->currentUser(),
            'employee'          => $employee,
            'positions'         => $positions,
            'certificates'      => $certificates,
            'trainings'         => (new TrainingProgramModel())->getByEmployee($id),
            'employeeTrainings' => (new EmployeeTrainingModel())->getByEmployee($id),
            'departments'       => $departments,
            'divisions'         => (new DivisionModel())->aktif([(int) ($employee['division_id'] ?? 0)]),
            'jabatanMap'        => (new JabatanModel())->getAllAsMap(),
            'allEmployees'      => $allEmployees,
            'currentDivisionId' => $currentDivisionId,
            'roles'             => (new RoleModel())->where('slug !=', 'admin')->orderBy('name')->findAll(),
            'linkedUser'        => $employee['user_id'] ? (new UserModel())->find($employee['user_id']) : null,
            'unlinkedUsers'     => $employee['user_id'] ? [] : (new UserModel())
                ->select('users.id, users.name, users.email, users.role')
                ->where('users.is_active', 1)
                ->where("users.id NOT IN (SELECT user_id FROM employees WHERE user_id IS NOT NULL)", null, false)
                ->orderBy('users.name')->findAll(),
            'documents'         => (new EmployeeDocumentModel())->forEmployee($id),
            'jenisDok'          => EmployeeDocumentModel::JENIS,
            'appAccess'         => (new EmployeeAppAccessModel())->riwayatByEmployee($id),
            'apps'              => (new AppModel())->aktifSaja(),
            'roleByApp'         => (new AppRoleModel())->semuaDikelompokkan(),
            'companies'         => (new CompanyModel())->aktifSaja(),
            // HANYA 'app_access'. Sebelumnya 'people_dev' dan 'hr_main' juga
            // membuka pintu ini — artinya siapa pun yang boleh mengubah data
            // karyawan bisa memberi akses lintas aplikasi, termasuk HR. Padahal
            // pemberian akses itu bisa memberi orang peran `unit_admin` di PAM
            // e-Sign (mengubah template alur persetujuan) dan, setelah Fase 6,
            // memindahkan kredensialnya. HR tetap MELIHAT bagian ini —
            // hanya tidak bisa mengubahnya.
            'canEditAppAccess'  => $this->canEditMenu('app_access'),
            'gedung'            => GedungTugas::daftar(),
            'gedungNama'        => GedungTugas::daftar(true),
            'langkahTertahan'   => $this->langkahTertahanTerkait($id, $employee['status'] ?? ''),
        ]);
    }

    /**
     * Dokumen di aplikasi lain yang akan MACET bila karyawan ini dinonaktifkan.
     *
     * Menonaktifkan akun di aplikasi tujuan tidak menyentuh alur persetujuan
     * di sana — tidak ada satu pun pemeriksaan status akun di model dokumennya.
     * Jadi dokumen yang langkah berikutnya menunggu orang ini akan berhenti di
     * tempat: ia tidak bisa masuk untuk menandatangani, dan tidak ada apa pun
     * yang menandai atau mengalihkan. Peringatan ini muncul SEBELUM HR
     * mengubah statusnya, karena setelah akunnya mati sudah terlambat menolong
     * dokumennya.
     *
     * Dilewati untuk karyawan yang statusnya sudah bukan aktif: peringatannya
     * tidak lagi bisa mencegah apa pun, dan halaman tidak perlu memanggil
     * jaringan untuk itu.
     *
     * @return array<string, array<string,mixed>>  kode aplikasi => laporan
     */
    private function langkahTertahanTerkait(int $employeeId, string $status): array
    {
        if ($status !== 'aktif') return [];

        $tautan = db_connect()->table('employee_app_access x')
            ->select('a.kode, a.nama, x.id_lokal')
            ->join('apps a', 'a.id = x.app_id')
            ->where('x.employee_id', $employeeId)
            ->where('x.aktif', 1)
            ->where('x.id_lokal IS NOT NULL')
            ->get()->getResultArray();

        $hasil = [];
        foreach ($tautan as $t) {
            $laporan = AppSync::langkahTertahan($t['kode'], (string) $t['id_lokal']);
            if (! $laporan['ok'] || $laporan['jumlah'] === 0) continue;

            $laporan['app_nama'] = $t['nama'];
            $hasil[$t['kode']] = $laporan;
        }

        return $hasil;
    }

    /**
     * Beri/ubah akses seorang karyawan ke satu aplikasi — dari profil karyawan.
     *
     * Pintunya sama dengan layar Akses Aplikasi dan Penautan Akun: izin
     * 'app_access'. Ketiganya lewat EmployeeAppAccessModel::grant() yang sama,
     * jadi jejak siapa-melakukan-apa konsisten terlepas dari pintunya —
     * dan tidak ada satu pintu pun yang syaratnya lebih longgar.
     */
    public function grantAppAccess(int $id)
    {
        // Lihat catatan di detail(): mengelola akses aplikasi menuntut izin
        // 'app_access' sendiri, bukan izin mengubah data karyawan.
        if (! $this->canEditMenu('app_access')) {
            return redirect()->to('/events')->with('error', 'Akses ditolak.');
        }
        $employee = (new EmployeeModel())->find($id);
        if (! $employee) return redirect()->to('/people/employees')->with('error', 'Karyawan tidak ditemukan.');

        $appId     = (int) $this->request->getPost('app_id');
        $appRoleId = (int) $this->request->getPost('app_role_id');
        $companyId = (int) $this->request->getPost('company_id') ?: null;
        $catatan   = trim($this->request->getPost('catatan') ?? '') ?: null;

        if (! $appId || ! $appRoleId) {
            return redirect()->to('/people/employees/'.$id)->with('error', 'Aplikasi dan peran wajib dipilih.');
        }

        (new EmployeeAppAccessModel())->grant($id, $appId, $appRoleId, $companyId, (int) $this->currentUser()['id'], $catatan);

        return redirect()->to('/people/employees/'.$id)->with('success', 'Akses aplikasi disimpan.');
    }

    /** Cabut akses seorang karyawan ke satu aplikasi. Riwayatnya tetap tersimpan, hanya ditandai nonaktif. */
    public function revokeAppAccess(int $id)
    {
        // Lihat catatan di detail(): mengelola akses aplikasi menuntut izin
        // 'app_access' sendiri, bukan izin mengubah data karyawan.
        if (! $this->canEditMenu('app_access')) {
            return redirect()->to('/events')->with('error', 'Akses ditolak.');
        }
        $appId = (int) $this->request->getPost('app_id');
        $ok = (new EmployeeAppAccessModel())->revoke($id, $appId, (int) $this->currentUser()['id']);

        return redirect()->to('/people/employees/'.$id)
            ->with($ok ? 'success' : 'error', $ok ? 'Akses aplikasi dicabut.' : 'Tidak ada akses aktif untuk dicabut.');
    }

    public function store()
    {
        if (! $this->canEditMenu('people_dev') && ! $this->canEditMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $post = $this->request->getPost();
        if ($err = $this->validasiDataHr($post)) {
            return redirect()->to('/people/employees')->withInput()->with('error', $err)->with('isi_ulang', 'tambah');
        }
        $model = new EmployeeModel();

        $fotoName = null;
        $file = $this->request->getFile('foto');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            if ($err = $this->validateUpload($file, self::MIME_IMAGE, 5)) {
                return redirect()->back()->with('error', $err);
            }
            $uploadPath = WRITEPATH . 'uploads/photos/';
            if (! is_dir($uploadPath)) mkdir($uploadPath, 0755, true);
            $fotoName = 'emp_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $this->safeExt($file);
            $file->move($uploadPath, $fotoName);
            \App\Libraries\ImageCompressor::compress($uploadPath . '/' . $fotoName);
        }

        $jabatanId = ($post['jabatan_id'] ?? '') !== '' ? (int)$post['jabatan_id'] : null;
        $atasanId  = ($post['atasan_id'] ?? '')  !== '' ? (int)$post['atasan_id']  : null;
        $jabatanNama = trim($post['jabatan'] ?? '') ?: null;
        if ($jabatanId) {
            $jab = (new JabatanModel())->find($jabatanId);
            if ($jab) $jabatanNama = $jab['nama'];
        }

        $newId = $model->insert(array_merge([
            'nik'           => trim($post['nik'] ?? '') ?: null,
            'nama'          => trim($post['nama'] ?? ''),
            'jenis_kelamin' => ($post['jenis_kelamin'] ?? '') ?: null,
            'tanggal_lahir' => ($post['tanggal_lahir'] ?? '') ?: null,
            'tanggal_masuk' => $post['tanggal_masuk'] ?? null,
            'dept_id'       => ($post['dept_id'] ?? '') ?: null,
            'division_id'   => ($post['division_id'] ?? '') ?: null,
            'jabatan'       => $jabatanNama,
            'jabatan_id'    => $jabatanId,
            'atasan_id'     => $atasanId,
            'no_hp'         => trim($post['no_hp'] ?? '') ?: null,
            'email'         => trim($post['email'] ?? '') ?: null,
            'status'        => $post['status'] ?? 'aktif',
            'foto'          => $fotoName,
            'catatan'       => trim($post['catatan'] ?? '') ?: null,
        ], $this->profileData($post)));

        // Catat posisi awal jika jabatan diisi
        if ($jabatanNama) {
            (new EmployeePositionModel())->insert([
                'employee_id'   => $newId,
                'jabatan'       => $jabatanNama,
                'dept_id'       => ($post['dept_id'] ?? '') ?: null,
                'tanggal_mulai' => $post['tanggal_masuk'] ?? null,
            ]);
        }

        ActivityLog::write('create', 'employee', (string)$newId, trim($post['nama'] ?? ''));
        return redirect()->to('/people/employees/' . $newId)->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        if (! $this->canEditMenu('people_dev') && ! $this->canEditMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $post = $this->request->getPost();
        if ($err = $this->validasiDataHr($post, $id)) {
            return redirect()->to('/people/employees/' . $id)->withInput()->with('error', $err)->with('isi_ulang', 'edit-' . $id);
        }
        $model = new EmployeeModel();
        $employee = $model->find($id);
        if (! $employee) return redirect()->to('/people/employees')->with('error', 'Karyawan tidak ditemukan.');

        $fotoName = $employee['foto'];
        $file = $this->request->getFile('foto');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            if ($err = $this->validateUpload($file, self::MIME_IMAGE, 5)) {
                return redirect()->back()->with('error', $err);
            }
            $uploadPath = WRITEPATH . 'uploads/photos/';
            if (! is_dir($uploadPath)) mkdir($uploadPath, 0755, true);
            if ($fotoName && file_exists($uploadPath . $fotoName)) unlink($uploadPath . $fotoName);
            $fotoName = 'emp_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $this->safeExt($file);
            $file->move($uploadPath, $fotoName);
            \App\Libraries\ImageCompressor::compress($uploadPath . '/' . $fotoName);
        }

        $jabatanId = ($post['jabatan_id'] ?? '') !== '' ? (int)$post['jabatan_id'] : null;
        $atasanId  = ($post['atasan_id'] ?? '')  !== '' ? (int)$post['atasan_id']  : null;
        $jabatanNama = trim($post['jabatan'] ?? '') ?: null;
        if ($jabatanId) {
            $jab = (new JabatanModel())->find($jabatanId);
            if ($jab) $jabatanNama = $jab['nama'];
        }

        ActivityLog::captureBefore($employee);
        $employeeData = [
            'nik'           => trim($post['nik'] ?? '') ?: null,
            'nama'          => trim($post['nama'] ?? ''),
            'jenis_kelamin' => ($post['jenis_kelamin'] ?? '') ?: null,
            'tanggal_lahir' => ($post['tanggal_lahir'] ?? '') ?: null,
            'tanggal_masuk' => $post['tanggal_masuk'] ?? null,
            'dept_id'       => ($post['dept_id'] ?? '') ?: null,
            'division_id'   => ($post['division_id'] ?? '') ?: null,
            'jabatan'       => $jabatanNama,
            'jabatan_id'    => $jabatanId,
            'atasan_id'     => $atasanId,
            'no_hp'         => trim($post['no_hp'] ?? '') ?: null,
            'email'         => trim($post['email'] ?? '') ?: null,
            'status'        => $post['status'] ?? 'aktif',
            'foto'          => $fotoName,
            'catatan'       => trim($post['catatan'] ?? '') ?: null,
        ] + $this->profileData($post);
        // Struktur 2027: jabatan menentukan departemen & divisi (bila jabatannya punya dept).
        if (! empty($jab['dept_id'])) {
            $employeeData['dept_id']     = (int) $jab['dept_id'];
            $employeeData['division_id'] = $jab['division_id'] ?? (db_connect()->table('departments')->select('division_id')
                ->where('id', (int) $jab['dept_id'])->get()->getRowArray()['division_id'] ?? $employeeData['division_id']);
        }
        $model->update($id, $employeeData);
        ActivityLog::captureAfter($employeeData);
        $this->sinkronDeptAkun($id, $employee['dept_id'] ?? null);

        ActivityLog::write('update', 'employee', (string)$id, trim($post['nama'] ?? ''));

        $pesan = 'Data karyawan diperbarui.';
        $pesan .= $this->antreSinkronAksesBilaStatusBerubah($id, $employee['status'] ?? null, $employeeData['status'] ?? null);

        return redirect()->to('/people/employees/' . $id)->with('success', $pesan);
    }

    /**
     * Antrekan penyesuaian akses di aplikasi lain begitu status kepegawaian
     * berpindah — DUA ARAH.
     *
     * Keluar dari `aktif`  → antrekan pencabutan.
     * Kembali ke `aktif`   → antrekan pembukaan.
     *
     * Arah kedua bukan pelengkap: resign bisa salah input, dan tanpa jalur
     * otomatis pembatalannya harus dikerjakan tangan di tiap aplikasi — persis
     * saat orangnya sedang tidak bisa bekerja.
     *
     * SENGAJA hanya mengantrekan, tidak memanggil aplikasi tujuan di sini —
     * lihat AppSync dan migrasi `app_sync_queue`. Penandaan resign-nya sendiri
     * sudah benar dan harus tetap tersimpan meski PAM e-Sign sedang mati.
     *
     * Yang belum punya `id_lokal` dilaporkan ke user, karena aplikasi tujuan
     * tidak bisa tahu akun mana yang dimaksud tanpa itu — dan diam-diam
     * melewatinya berarti orang menyangka aksesnya sudah dicabut padahal belum.
     *
     * @return string tambahan untuk pesan sukses (kosong bila tak ada apa-apa)
     */
    private function antreSinkronAksesBilaStatusBerubah(int $employeeId, ?string $statusLama, ?string $statusBaru): string
    {
        if ($statusBaru === null || $statusBaru === $statusLama) return '';

        $keluar = ($statusLama === 'aktif' && $statusBaru !== 'aktif');
        $kembali = ($statusLama !== 'aktif' && $statusBaru === 'aktif');

        if (! $keluar && ! $kembali) return '';

        $hasil = \App\Libraries\AppSync::antreSemuaAplikasi(
            $employeeId,
            $keluar ? \App\Libraries\AppSync::AKSI_NONAKTIFKAN
                    : \App\Libraries\AppSync::AKSI_AKTIFKAN,
            'status di MIC berubah menjadi ' . $statusBaru
        );

        $pesan = '';
        if ($hasil['diantre'] > 0) {
            $pesan .= $keluar
                ? ' Pencabutan akses di ' . $hasil['diantre'] . ' aplikasi masuk antrian dan akan diproses otomatis.'
                : ' Pembukaan kembali akses di ' . $hasil['diantre'] . ' aplikasi masuk antrian dan akan diproses otomatis.';
        }
        if ($hasil['tanpa_tautan'] > 0) {
            $pesan .= $keluar
                ? ' PERHATIAN: ' . $hasil['tanpa_tautan'] . ' akses aplikasi belum tertaut ke akun tujuan, jadi harus dicabut manual.'
                : ' PERHATIAN: ' . $hasil['tanpa_tautan'] . ' akses aplikasi belum tertaut ke akun tujuan, jadi harus dibuka manual.';
        }

        return $pesan;
    }

    public function delete(int $id)
    {
        if (! $this->canEditMenu('people_dev') && ! $this->canEditMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $model    = new EmployeeModel();
        $employee = $model->find($id);
        if (! $employee) return redirect()->to('/people/employees')->with('error', 'Karyawan tidak ditemukan.');

        $db = db_connect();
        $db->transStart();
        (new EmployeePositionModel())->where('employee_id', $id)->delete();
        $certs = (new EmployeeCertificateModel())->where('employee_id', $id)->findAll();
        (new EmployeeCertificateModel())->where('employee_id', $id)->delete();
        $model->delete($id);
        $db->transComplete();

        if ($db->transStatus()) {
            if ($employee['foto'] && is_file(WRITEPATH . 'uploads/photos/' . $employee['foto']))
                unlink(WRITEPATH . 'uploads/photos/' . $employee['foto']);
            foreach ($certs as $c) {
                if ($c['file_name'] && is_file(WRITEPATH . 'uploads/certificates/' . $c['file_name']))
                    unlink(WRITEPATH . 'uploads/certificates/' . $c['file_name']);
            }
        }

        ActivityLog::write('delete', 'employee', (string)$id, $employee['nama']);
        return redirect()->to('/people/employees')->with('success', 'Karyawan berhasil dihapus.');
    }

    public function storePosition(int $id)
    {
        if (! $this->canEditMenu('people_dev') && ! $this->canEditMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $post = $this->request->getPost();
        $posModel = new EmployeePositionModel();

        // Tutup posisi lama yang masih aktif
        $db = db_connect();
        $db->table('employee_positions')
            ->where('employee_id', $id)
            ->where('tanggal_selesai IS NULL', null, false)
            ->update(['tanggal_selesai' => date('Y-m-d', strtotime($post['tanggal_mulai'] . ' -1 day'))]);

        $posModel->insert([
            'employee_id'   => $id,
            'jabatan'       => trim($post['jabatan']),
            'dept_id'       => $post['dept_id'] ?: null,
            'tanggal_mulai' => $post['tanggal_mulai'],
            'keterangan'    => trim($post['keterangan'] ?? '') ?: null,
        ]);

        // Sync jabatan & dept di tabel employees
        $deptLama = (new EmployeeModel())->find($id)['dept_id'] ?? null;
        (new EmployeeModel())->update($id, [
            'jabatan' => trim($post['jabatan']),
            'dept_id' => $post['dept_id'] ?: null,
        ]);

        $this->sinkronDeptAkun($id, $deptLama);
        ActivityLog::write('create', 'employee_position', (string)$id, trim($post['jabatan']));
        return redirect()->to('/people/employees/' . $id . '#positions')->with('success', 'Riwayat jabatan ditambahkan.');
    }

    /**
     * Departemen akun (users.department_id — dasar hak menu per dept) mengikuti
     * departemen karyawannya. Sebelumnya hanya diisi saat akun dibuat, sehingga
     * orang yang pindah dept tetap memegang menu dept lamanya.
     * Hanya bila departemen karyawan BERUBAH pada penyimpanan ini — departemen akun
     * yang sengaja dibedakan admin di menu Users tidak tertimpa oleh edit biasa.
     */
    private function sinkronDeptAkun(int $empId, $deptLama): void
    {
        $db  = db_connect();
        $emp = $db->table('employees')->select('user_id, dept_id')->where('id', $empId)->get()->getRowArray();
        if (! $emp || empty($emp['user_id']) || empty($emp['dept_id'])) return;
        if ((int) $deptLama === (int) $emp['dept_id']) return;
        $u = $db->table('users')->select('department_id')->where('id', (int) $emp['user_id'])->get()->getRowArray();
        if ($u && (int) $u['department_id'] !== (int) $emp['dept_id']) {
            $db->table('users')->where('id', (int) $emp['user_id'])
                ->update(['department_id' => (int) $emp['dept_id'], 'perms_changed_at' => date('Y-m-d H:i:s')]);
            ActivityLog::write('update', 'user', (string) $emp['user_id'], 'Departemen akun mengikuti data karyawan', ['dept_id' => (int) $emp['dept_id']]);
        }
    }

    public function deletePosition(int $id, int $pid)
    {
        if (! $this->canEditMenu('people_dev') && ! $this->canEditMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        (new EmployeePositionModel())->delete($pid);
        ActivityLog::write('delete', 'employee_position', (string)$pid, '', ['employee_id' => $id]);
        return redirect()->to('/people/employees/' . $id . '#positions')->with('success', 'Riwayat jabatan dihapus.');
    }

    public function storeCertificate(int $id)
    {
        if (! $this->canEditMenu('people_dev') && ! $this->canEditMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');

        // HR menginput langsung → sudah terverifikasi, tak perlu antre lagi.
        $res = (new \App\Services\EmployeeCertificateService())->simpan(
            $id, $this->request->getPost(), $this->request->getFile('file_sertifikat'),
            (int) session()->get('user_id'), 'approved'
        );
        if (! $res['ok']) return redirect()->back()->withInput()->with('error', $res['msg']);

        ActivityLog::write('create', 'employee_certificate', (string) $id, trim((string) $this->request->getPost('nama_sertifikat')));
        return redirect()->to('/people/employees/' . $id . '#certificates')->with('success', $res['msg']);
    }

    /** Setujui sertifikat yang diajukan karyawan lewat ESS. */
    public function approveCertificate(int $cid)
    {
        if (! $this->canManageRequests()) return redirect()->to('/events')->with('error', 'Akses ditolak.');

        $m    = new EmployeeCertificateModel();
        $cert = $m->find($cid);
        if (! $cert || $cert['status'] !== 'pending') {
            return redirect()->to('/people/change-requests')->with('error', 'Sertifikat tidak valid atau sudah diproses.');
        }

        $m->update($cid, [
            'status'      => 'approved',
            'reviewed_by' => session()->get('user_id'),
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);

        $emp = (new EmployeeModel())->find($cert['employee_id']);
        ActivityLog::write('update', 'employee_certificate', (string) $cid, $cert['nama_sertifikat'],
            ['employee_id' => $cert['employee_id'], 'aksi' => 'verifikasi', 'via' => 'pengajuan_karyawan']);

        $this->kabariPengajuSertifikat($cert, 'Sertifikat diverifikasi: ' . $cert['nama_sertifikat'], null);

        return redirect()->to('/people/change-requests')->with('success', 'Sertifikat diverifikasi.');
    }

    /** Tolak sertifikat yang diajukan karyawan. Alasan wajib. */
    public function rejectCertificate(int $cid)
    {
        if (! $this->canManageRequests()) return redirect()->to('/events')->with('error', 'Akses ditolak.');

        $catatan = trim((string) $this->request->getPost('catatan'));
        if ($catatan === '') return redirect()->to('/people/change-requests')->with('error', 'Alasan penolakan wajib diisi.');

        $m    = new EmployeeCertificateModel();
        $cert = $m->find($cid);
        if (! $cert || $cert['status'] !== 'pending') {
            return redirect()->to('/people/change-requests')->with('error', 'Sertifikat tidak valid atau sudah diproses.');
        }

        // Baris DIPERTAHANKAN (bukan dihapus) supaya karyawan bisa melihat
        // alasan penolakannya; berkasnya dibuang karena tak lagi dipakai.
        $m->update($cid, [
            'status'         => 'rejected',
            'reviewed_by'    => session()->get('user_id'),
            'reviewed_at'    => date('Y-m-d H:i:s'),
            'catatan_review' => $catatan,
        ]);
        (new \App\Services\EmployeeCertificateService())->hapusBerkas($cert['file_name']);
        $m->update($cid, ['file_name' => null]);

        ActivityLog::write('update', 'employee_certificate', (string) $cid, $cert['nama_sertifikat'],
            ['employee_id' => $cert['employee_id'], 'aksi' => 'tolak', 'alasan' => $catatan]);

        $this->kabariPengajuSertifikat($cert, 'Sertifikat ditolak: ' . $cert['nama_sertifikat'], 'Alasan: ' . $catatan);

        return redirect()->to('/people/change-requests')->with('success', 'Sertifikat ditolak.');
    }

    /** Beri tahu karyawan pengaju atas hasil verifikasi sertifikatnya. */
    private function kabariPengajuSertifikat(array $cert, string $judul, ?string $isi): void
    {
        if (empty($cert['uploaded_by'])) return;
        \App\Libraries\Notify::send(
            [(int) $cert['uploaded_by']], (int) session()->get('user_id'), 'hr', 'result',
            $judul, $isi, 'employee_certificate', (int) $cert['id'], 'profile'
        );
    }

    public function deleteCertificate(int $id, int $cid)
    {
        if (! $this->canEditMenu('people_dev') && ! $this->canEditMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $cert = (new EmployeeCertificateModel())->find($cid);
        (new EmployeeCertificateModel())->delete($cid);

        if ($cert && $cert['file_name']) {
            $path = WRITEPATH . 'uploads/certificates/' . $cert['file_name'];
            if (file_exists($path)) unlink($path);
        }

        ActivityLog::write('delete', 'employee_certificate', (string)$cid, $cert['nama_sertifikat'] ?? '', ['employee_id' => $id]);
        return redirect()->to('/people/employees/' . $id . '#certificates')->with('success', 'Sertifikat dihapus.');
    }

    // ── Riwayat Training manual (eksternal / lama) ──────────────────────────
    public function storeTraining(int $id)
    {
        if (! $this->canEditMenu('people_dev') && ! $this->canEditMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $post = $this->request->getPost();
        $nama = trim($post['nama'] ?? '');
        if ($nama === '') return redirect()->back()->with('error', 'Nama training wajib diisi.');

        $fileName = null;
        $fileOrig = null;
        $file = $this->request->getFile('sertifikat');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            if ($err = $this->validateUpload($file, self::MIME_DOC, 10)) {
                return redirect()->back()->with('error', $err);
            }
            $uploadPath = WRITEPATH . 'uploads/certificates/';
            if (! is_dir($uploadPath)) mkdir($uploadPath, 0755, true);
            $fileName = 'train_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $this->safeExt($file);
            $fileOrig = $file->getClientName();
            $file->move($uploadPath, $fileName);
            \App\Libraries\ImageCompressor::compress($uploadPath . '/' . $fileName);
        }

        (new EmployeeTrainingModel())->insert([
            'employee_id'         => $id,
            'nama'                => $nama,
            'tipe'                => ($post['tipe'] ?? '') === 'internal' ? 'internal' : 'eksternal',
            'penyelenggara'       => trim($post['penyelenggara'] ?? '') ?: null,
            'tanggal_mulai'       => ($post['tanggal_mulai'] ?? '') ?: null,
            'tanggal_selesai'     => ($post['tanggal_selesai'] ?? '') ?: null,
            'sertifikat_file'     => $fileName,
            'sertifikat_original' => $fileOrig,
            'catatan'             => trim($post['catatan'] ?? '') ?: null,
        ]);

        ActivityLog::write('create', 'employee_training', (string)$id, $nama);
        return redirect()->to('/people/employees/' . $id . '#training')->with('success', 'Riwayat training ditambahkan.');
    }

    public function deleteTraining(int $id, int $tid)
    {
        if (! $this->canEditMenu('people_dev') && ! $this->canEditMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $model = new EmployeeTrainingModel();
        $row   = $model->find($tid);
        if (! $row || (int) $row['employee_id'] !== $id) {
            return redirect()->to('/people/employees/' . $id . '#training')->with('error', 'Riwayat training tidak ditemukan.');
        }
        $model->delete($tid);

        if ($row && $row['sertifikat_file']) {
            $path = WRITEPATH . 'uploads/certificates/' . $row['sertifikat_file'];
            if (file_exists($path)) unlink($path);
        }

        ActivityLog::write('delete', 'employee_training', (string)$tid, $row['nama'] ?? '', ['employee_id' => $id]);
        return redirect()->to('/people/employees/' . $id . '#training')->with('success', 'Riwayat training dihapus.');
    }

    public function viewTraining(int $tid)
    {
        $row = (new EmployeeTrainingModel())->find($tid);
        if (! $row || empty($row['sertifikat_file'])) return $this->response->setStatusCode(404)->setBody('Tidak ditemukan.');

        $allowed = $this->canManageRequests();
        if (! $allowed) {
            $emp = (new EmployeeModel())->find($row['employee_id']);
            $allowed = $emp && ! empty($emp['user_id']) && (int) $emp['user_id'] === (int) session()->get('user_id');
        }
        if (! $allowed) return $this->response->setStatusCode(403)->setBody('Akses ditolak.');

        $path = WRITEPATH . 'uploads/certificates/' . basename($row['sertifikat_file']);
        if (! is_file($path)) return $this->response->setStatusCode(404)->setBody('File tidak ditemukan.');

        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][$ext] ?? 'application/octet-stream';
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($row['sertifikat_file']) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($path));
    }
}

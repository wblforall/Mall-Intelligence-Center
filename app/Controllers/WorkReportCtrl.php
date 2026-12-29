<?php

namespace App\Controllers;

use App\Libraries\ActivityLog;
use App\Models\WorkInitiativeModel;
use App\Models\WorkInitiativeUpdateModel;
use App\Models\WorkInitiativeCommentModel;

class WorkReportCtrl extends BaseController
{
    private WorkInitiativeModel       $m;
    private WorkInitiativeUpdateModel $mu;
    private WorkInitiativeCommentModel $mc;

    public function __construct()
    {
        $this->m  = new WorkInitiativeModel();
        $this->mu = new WorkInitiativeUpdateModel();
        $this->mc = new WorkInitiativeCommentModel();
    }

    // ── Routing entry point ──────────────────────────────────────────────
    // Redirect ke view yang sesuai jabatan
    public function index(): \CodeIgniter\HTTP\RedirectResponse|string
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        // Admin → admin overview
        if ($this->isAdmin()) {
            return redirect()->to('/work-report/admin');
        }

        $emp = $this->currentEmployee();

        // GM → GM view
        if ($emp && $this->isGm($emp)) {
            return redirect()->to('/work-report/gm');
        }

        // Deputy → Deputy view
        if ($emp && $this->isDeputy($emp)) {
            return redirect()->to('/work-report/division');
        }

        // Dept Head / User biasa → Dept Head view
        return $this->deptView();
    }

    // ── Dept Head View ───────────────────────────────────────────────────
    private function deptView(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $emp = $this->currentEmployee();
        if (! $emp || ! $emp['dept_id']) {
            return redirect()->to('/')->with('error', self::pesanTanpaPeran($emp));
        }

        $deptId  = (int) $emp['dept_id'];
        $cakupan = $this->deptCakupan($emp);            // dept sendiri + sub-departemen bila kepala
        $tab    = (string) $this->request->getGet('tab');
        $scope  = in_array($tab, ['archived', 'deleted'], true) ? $tab : 'active';
        $items  = $this->m->forDeptHead($cakupan, $scope);
        $counts = $this->m->scopeCountsForDeptHead($cakupan);
        $db     = \Config\Database::connect();

        $deptInfo  = $db->table('departments')->where('id', $deptId)->get()->getRowArray();
        $employees = $db->table('employees')
            ->whereIn('dept_id', $cakupan)
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get()->getResultArray();

        // Load history semua update — hanya scope aktif (tab Arsip/Dihapus tidak merendernya)
        $histories = $scope === 'active'
            ? $this->mu->historiesForMany(array_column($items, 'id'))
            : [];

        // Badge unread: komentar dari Deputy (dept_deputy) yang belum Dept Head baca.
        // Kecualikan komentar Dept Head sendiri (thread dua-arah) agar tak jadi badge sendiri.
        // Dihitung atas SEMUA item dept (aktif + arsip) agar komentar pada program
        // yang sudah auto-arsip tetap memunculkan notifikasi.
        $initiativeIds = array_column(
            $db->table('work_initiatives')->select('id')
                ->where('is_active', 1)
                ->groupStart()->whereIn('dept_id', $cakupan)->orWhereIn('assigned_to_dept_id', $cakupan)->groupEnd()
                ->get()->getResultArray(),
            'id'
        );
        $myEmpId       = (int) $emp['id'];
        $commentUnread = [];
        if ($initiativeIds) {
            $uid = (int) session()->get('user_id');
            $reads = $db->table('work_initiative_reads')
                ->whereIn('initiative_id', $initiativeIds)
                ->where('user_id', $uid)
                ->get()->getResultArray();
            $readMap = array_column($reads, 'last_read_comment_at', 'initiative_id');

            $rows = $db->table('work_initiative_comments')
                ->select('initiative_id, MAX(created_at) AS latest_at, COUNT(*) AS total')
                ->where('visibility', 'dept_deputy')
                ->where('author_id !=', $myEmpId)
                ->whereIn('initiative_id', $initiativeIds)
                ->groupBy('initiative_id')
                ->get()->getResultArray();
            foreach ($rows as $r) {
                $lastRead = $readMap[$r['initiative_id']] ?? null;
                if (! $lastRead || $r['latest_at'] > $lastRead) {
                    $commentUnread[$r['initiative_id']] = $lastRead
                        ? $db->table('work_initiative_comments')
                            ->where('initiative_id', $r['initiative_id'])
                            ->where('visibility', 'dept_deputy')
                            ->where('author_id !=', $myEmpId)
                            ->where('created_at >', $lastRead)
                            ->countAllResults()
                        : (int) $r['total'];
                }
            }
        }

        // Titik merah di tab Arsip bila ada pesan belum dibaca pada program terarsip.
        $tabAlerts = [];
        if ($scope === 'active') {
            $activeIdSet   = array_flip(array_column($items, 'id'));
            $archivedUnread = 0;
            foreach ($commentUnread as $iid => $c) {
                if (! isset($activeIdSet[$iid])) $archivedUnread += $c;
            }
            if ($archivedUnread) $tabAlerts['archived'] = $archivedUnread;
        }

        return view('work_report/index', [
            'items'          => $items,
            'histories'      => $histories,
            'commentUnread'  => $commentUnread,
            'deptInfo'       => $deptInfo,
            'employees'      => $employees,
            'empId'          => (int) $emp['id'],
            'scope'          => $scope,
            'scopeCounts'    => $counts,
            'tabAlerts'      => $tabAlerts,
        ]);
    }

    // ── Store inisiatif baru (Dept Head) ─────────────────────────────────
    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp = $this->currentEmployee();
        if (! $emp) return redirect()->to('/work-report')->with('error', 'Akun belum terhubung ke karyawan.');

        $data = [
            'dept_id'         => (int) $emp['dept_id'],
            'divisi_id'       => $emp['divisi_id'] ?? null,
            'judul'           => trim($this->request->getPost('judul')),
            'deskripsi'       => trim($this->request->getPost('deskripsi') ?? ''),
            'pic_employee_id' => $this->request->getPost('pic_employee_id') ?: null,
            'target_mulai'    => $this->request->getPost('target_mulai') ?: null,
            'target_selesai'  => $this->request->getPost('target_selesai') ?: null,
            'created_by'      => (int) $emp['id'],
            'is_active'       => 1,
        ];

        if ($data['judul'] === '') {
            return redirect()->to('/work-report')->with('error', 'Judul wajib diisi.');
        }

        $id = $this->m->insert($data);
        ActivityLog::write('create', 'work_initiative', (string) $id, $data['judul']);

        return redirect()->to('/work-report')->with('success', 'Program kerja berhasil ditambahkan.');
    }

    // ── Edit inisiatif ───────────────────────────────────────────────────
    public function edit(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp  = $this->currentEmployee();
        $item = $this->m->find($id);
        if (! $item) return redirect()->to('/work-report')->with('error', 'Program kerja tidak ditemukan.');

        // Hanya boleh edit jika: inisiatif milik dept sendiri ATAU di-assign ke deptnya
        if (! $this->canAccessItem($item, $emp)) {
            return redirect()->to('/work-report')->with('error', 'Akses ditolak.');
        }

        $judul = trim($this->request->getPost('judul'));
        if ($judul === '') return redirect()->to('/work-report')->with('error', 'Judul wajib diisi.');

        ActivityLog::captureBefore($item);
        $this->m->update($id, [
            'judul'           => $judul,
            'deskripsi'       => trim($this->request->getPost('deskripsi') ?? ''),
            'pic_employee_id' => $this->request->getPost('pic_employee_id') ?: null,
            'target_mulai'    => $this->request->getPost('target_mulai') ?: null,
            'target_selesai'  => $this->request->getPost('target_selesai') ?: null,
        ]);
        ActivityLog::captureAfter($this->m->find($id));
        ActivityLog::write('update', 'work_initiative', (string) $id, $judul);

        return redirect()->to('/work-report')->with('success', 'Program kerja diperbarui.');
    }

    // ── Delete inisiatif ─────────────────────────────────────────────────
    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp  = $this->currentEmployee();
        $item = $this->m->find($id);
        if (! $item) return redirect()->to('/work-report')->with('error', 'Program kerja tidak ditemukan.');

        // Hanya boleh hapus jika created_by user ini
        if ((int) $item['created_by'] !== (int) ($emp['id'] ?? 0) && ! $this->isAdmin()) {
            return redirect()->to('/work-report')->with('error', 'Hanya pembuat program kerja yang bisa menghapus.');
        }

        $this->m->update($id, [
            'is_active'  => 0,
            'deleted_at' => date('Y-m-d H:i:s'),
            'deleted_by' => (int) session()->get('user_id'),
        ]);
        ActivityLog::write('delete', 'work_initiative', (string) $id, $item['judul'], [
            'dihapus_oleh' => session()->get('name'),
        ]);

        return redirect()->to('/work-report')->with('success', 'Program kerja dipindahkan ke tab Dihapus.');
    }

    // ── Arsip / batal arsip / pulihkan ───────────────────────────────────
    public function archive(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->setArchived($id, true);
    }

    public function unarchive(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        return $this->setArchived($id, false);
    }

    private function setArchived(int $id, bool $archive): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $item = $this->m->find($id);
        if (! $item || ! $item['is_active']) {
            return redirect()->back()->with('error', 'Program kerja tidak ditemukan.');
        }
        if (! $this->canManageItem($item)) {
            return redirect()->back()->with('error', 'Anda tidak berhak mengarsipkan program kerja ini.');
        }

        // Batal arsip juga men-set auto_archive_exempt agar item yang memenuhi
        // rule auto-arsip (done/cancelled >30 hari) benar-benar kembali aktif —
        // tanpa ini unarchive jadi no-op dan item terkunci di tab Arsip.
        $this->m->update($id, [
            'archived_at'         => $archive ? date('Y-m-d H:i:s') : null,
            'archived_by'         => $archive ? (int) session()->get('user_id') : null,
            'auto_archive_exempt' => $archive ? 0 : 1,
        ]);
        ActivityLog::write($archive ? 'archive' : 'unarchive', 'work_initiative', (string) $id, $item['judul']);

        return redirect()->back()->with('success', $archive ? 'Program kerja diarsipkan.' : 'Program kerja dikembalikan dari arsip.');
    }

    // Pulihkan program yang dihapus (admin only) — kembali ke daftar aktif.
    public function restore(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdmin()) {
            return redirect()->to('/work-report')->with('error', 'Hanya admin yang bisa memulihkan.');
        }

        $item = $this->m->find($id);
        if (! $item || $item['is_active']) {
            return redirect()->back()->with('error', 'Program kerja tidak ditemukan di tab Dihapus.');
        }

        // Bersihkan juga status arsip (manual & auto) — janji "Pulihkan" = kembali
        // ke daftar AKTIF, bukan mendarat di tab Arsip.
        $this->m->update($id, [
            'is_active'           => 1,
            'deleted_at'          => null,
            'deleted_by'          => null,
            'archived_at'         => null,
            'archived_by'         => null,
            'auto_archive_exempt' => 1,
        ]);
        ActivityLog::write('restore', 'work_initiative', (string) $id, $item['judul']);

        return redirect()->back()->with('success', 'Program kerja dipulihkan.');
    }

    // Boleh kelola arsip: admin, pembuat, dept head pemilik program, atau
    // Deputy/manajer divisi untuk program di divisinya.
    private function canManageItem(array $item): bool
    {
        if ($this->isAdmin()) return true;
        $emp = $this->currentEmployee();
        if (! $emp) return false;
        if ((int) $item['created_by'] === (int) $emp['id']) return true;
        if ($this->canAccessItem($item, $emp)) return true;
        return $this->isDeputy($emp)
            && (int) ($item['divisi_id'] ?? 0) === (int) ($emp['divisi_id'] ?? 0)
            && (int) ($item['divisi_id'] ?? 0) !== 0;
    }

    // ── Tambah update status (Senin report) ──────────────────────────────
    public function addUpdate(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp  = $this->currentEmployee();
        $item = $this->m->find($id);
        if (! $item || ! $this->canAccessItem($item, $emp)) {
            return redirect()->to('/work-report')->with('error', 'Akses ditolak.');
        }

        $status = $this->request->getPost('status');
        $valid  = ['on_track', 'at_risk', 'delayed', 'done', 'cancelled'];
        if (! in_array($status, $valid)) {
            return redirect()->to('/work-report')->with('error', 'Status tidak valid.');
        }

        // Validasi foto bukti dulu (khusus gambar) sebelum ada yang disimpan.
        $images = array_filter(
            $this->request->getFileMultiple('images') ?? [],
            fn($f) => $f && $f->getError() !== UPLOAD_ERR_NO_FILE
        );
        if (count($images) > 5) {
            return redirect()->to('/work-report')->with('error', 'Maksimal 5 foto per update.');
        }
        foreach ($images as $file) {
            if ($err = $this->validateUpload($file, self::MIME_IMAGE, 5)) {
                return redirect()->to('/work-report')->with('error', 'Foto bukti: ' . $err);
            }
        }

        // Simpan foto ke disk DULU (sebelum ada tulisan DB) agar kegagalan
        // mkdir/move tidak meninggalkan row update tanpa foto + error 500
        // (yang memancing submit ulang → update ganda).
        $savedFiles = [];   // [nama_file => original_name]
        $uploadPath = FCPATH . 'uploads/work_report/' . $id . '/';
        if ($images) {
            if (! is_dir($uploadPath) && ! @mkdir($uploadPath, 0755, true)) {
                return redirect()->to('/work-report')
                    ->with('error', 'Folder upload tidak dapat dibuat — hubungi admin (uploads/work_report).');
            }
            try {
                foreach ($images as $file) {
                    $name = 'upd_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $this->safeExt($file);
                    $file->move($uploadPath, $name);
                    $name = \App\Libraries\ImageCompressor::normalizeUpload($uploadPath, $name);
                    $savedFiles[$name] = $file->getClientName();
                }
            } catch (\Throwable $e) {
                foreach (array_keys($savedFiles) as $name) @unlink($uploadPath . $name);
                log_message('error', 'work_report addUpdate: gagal simpan foto — ' . $e->getMessage());
                return redirect()->to('/work-report')
                    ->with('error', 'Gagal menyimpan foto bukti — update TIDAK tersimpan, silakan ulangi.');
            }
        }

        // Baris update + baris foto dalam satu transaksi.
        $db  = \Config\Database::connect();
        $pct = $this->request->getPost('progress_pct');
        $db->transStart();
        $updateId = $this->mu->insert([
            'initiative_id' => $id,
            'status'        => $status,
            'progress_pct'  => ($pct !== '' && $pct !== null) ? max(0, min(100, (int) $pct)) : null,
            'catatan'       => trim($this->request->getPost('catatan') ?? ''),
            'hambatan'      => trim($this->request->getPost('hambatan') ?? ''),
            'updated_by'    => (int) $emp['id'],
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        foreach ($savedFiles as $name => $originalName) {
            $db->table('work_initiative_update_images')->insert([
                'update_id'     => (int) $updateId,
                'initiative_id' => $id,
                'file_name'     => $name,
                'original_name' => $originalName,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        }
        // Update baru me-reset penanda Batal Arsip — rule auto-arsip berjalan
        // normal lagi dari tanggal update terbaru.
        if (! empty($item['auto_archive_exempt'])) {
            $this->m->update($id, ['auto_archive_exempt' => 0]);
        }
        $db->transComplete();

        if ($db->transStatus() === false) {
            foreach (array_keys($savedFiles) as $name) @unlink($uploadPath . $name);
            return redirect()->to('/work-report')->with('error', 'Gagal menyimpan update — silakan ulangi.');
        }

        ActivityLog::write('update', 'work_initiative', (string) $id, 'Update status: ' . $status,
            $savedFiles ? ['foto' => count($savedFiles)] : []);

        return redirect()->to('/work-report')->with('success', 'Update progress disimpan.');
    }

    // ── Komentar Dept Head → Deputy (thread dua-arah dept_deputy) ────────
    public function addComment(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp  = $this->currentEmployee();
        $item = $this->m->find($id);
        if (! $item || ! $this->canAccessItem($item, $emp)) {
            return redirect()->to('/work-report')->with('error', 'Akses ditolak.');
        }

        $body = trim($this->request->getPost('body') ?? '');
        if ($body === '') {
            return redirect()->to('/work-report/' . $id . '/detail')->with('error', 'Komentar tidak boleh kosong.');
        }

        $this->mc->insert([
            'initiative_id' => $id,
            'parent_id'     => null,
            'body'          => $body,
            'author_id'     => (int) $emp['id'],
            'visibility'    => 'dept_deputy',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        ActivityLog::write('create', 'work_initiative', (string) $id, 'Komentar ke Deputy: ' . $item['judul']);

        // Notifikasi ke Deputy GM divisi pemilik inisiatif.
        // Divisi tanpa Deputy → naik ke GM (konsisten dengan aturan v2.20:
        // program kerja divisi tanpa Deputy otomatis tampil di halaman GM).
        $depJalur         = ! empty($item['dept_id']) ? \App\Libraries\OrgTree::untukDept((int) $item['dept_id'], \App\Libraries\OrgTree::DEPUTY) : null;
        $penerimaKomentar = ($depJalur ? \App\Libraries\OrgTree::userIds([$depJalur]) : [])
            ?: \App\Libraries\OrgRecipients::deputy((int) $item['divisi_id'])
            ?: \App\Libraries\OrgRecipients::gm((int) $item['divisi_id']);
        \App\Libraries\Notify::send(
            $penerimaKomentar,
            (int) session()->get('user_id'), 'work_report', 'comment',
            ($emp['nama'] ?? 'Dept Head') . ' berkomentar: ' . $item['judul'],
            mb_substr($body, 0, 200), 'work_initiative', $id, 'work-report/division#initiative-' . $id
        );

        return redirect()->to('/work-report/' . $id . '/detail#komentar')->with('success', 'Komentar terkirim ke Deputy.');
    }

    // ── Detail: history update + komentar Deputy ─────────────────────────
    public function detail(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp  = $this->currentEmployee();
        $item = $this->m->find($id);
        if (! $item || ! $this->canAccessItem($item, $emp)) {
            return redirect()->to('/work-report')->with('error', 'Akses ditolak.');
        }

        $db       = \Config\Database::connect();
        $deptInfo = $db->table('departments')->where('id', $item['dept_id'])->get()->getRowArray();
        $history  = $this->mu->historyFor($id);
        $comments = $this->mc->deptDeputyComments($id);

        // find() tidak membawa nama PIC — ambil terpisah agar baris PIC tampil.
        $item['pic_name'] = ! empty($item['pic_employee_id'])
            ? ($db->table('employees')->select('nama')->where('id', (int) $item['pic_employee_id'])->get()->getRowArray()['nama'] ?? null)
            : null;

        // Mark komentar Deputy sebagai terbaca
        $uid = (int) session()->get('user_id');
        $now = date('Y-m-d H:i:s');
        $existing = $db->table('work_initiative_reads')
            ->where('initiative_id', $id)->where('user_id', $uid)->get()->getRowArray();
        if ($existing) {
            $db->table('work_initiative_reads')
                ->where('initiative_id', $id)->where('user_id', $uid)
                ->update(['last_read_comment_at' => $now]);
        } else {
            $db->table('work_initiative_reads')
                ->insert(['initiative_id' => $id, 'user_id' => $uid, 'last_read_comment_at' => $now]);
        }

        // Divisi tanpa Deputy: catatan GM dikirim langsung ke Dept Head (lihat
        // WorkReportGmCtrl::addNote), jadi harus bisa dibaca di sini. Bila divisi
        // punya Deputy, thread GM ↔ Deputy tetap tertutup bagi Dept Head.
        $gmThread = in_array((int) ($item['divisi_id'] ?? 0), $this->m->divisionsWithDeputy(), true)
            ? []
            : $this->mc->gmDeputyThread($id);

        return view('work_report/detail', [
            'item'     => $item,
            'deptInfo' => $deptInfo,
            'history'  => $history,
            'comments' => $comments,
            'gmThread' => $gmThread,
            'empId'    => (int) ($emp['id'] ?? 0), // admin bisa tanpa record employee
        ]);
    }

    // ── Admin Overview ───────────────────────────────────────────────────
    public function admin(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdmin()) {
            return redirect()->to('/work-report')->with('error', 'Akses ditolak.');
        }

        $db      = \Config\Database::connect();
        $divisiId = (int) ($this->request->getGet('divisi_id') ?? 0) ?: null;
        $deptId   = (int) ($this->request->getGet('dept_id') ?? 0) ?: null;
        $tab      = (string) $this->request->getGet('tab');
        $scope    = in_array($tab, ['archived', 'deleted'], true) ? $tab : 'active';

        $items    = $this->m->forAdmin($divisiId, $deptId, $scope);
        $counts   = $this->m->scopeCountsForAdmin($divisiId, $deptId);
        $divisis  = $db->table('divisions')->orderBy('nama')->get()->getResultArray();
        $depts    = $db->table('departments')->where('is_outsource', 0)->orderBy('name')->get()->getResultArray();

        // Kelompokkan per divisi → dept (hanya dipakai tampilan scope aktif).
        $grouped = [];
        if ($scope === 'active') {
            foreach ($items as $item) {
                $grouped[$item['divisi_name'] ?? 'Tanpa Divisi'][] = $item;
            }
            ksort($grouped);
            $grouped = array_map([WorkInitiativeModel::class, 'groupByDept'], $grouped);
        }

        return view('work_report/admin', [
            'items'       => $items,
            'grouped'     => $grouped,
            'divisis'     => $divisis,
            'depts'       => $depts,
            'filterDiv'   => $divisiId,
            'filterDept'  => $deptId,
            'total'       => count($items),
            'scope'       => $scope,
            'scopeCounts' => $counts,
        ]);
    }

    // ── Dashboard rekap (admin & GM semua divisi; Deputy divisinya) ──────
    public function dashboard(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp      = $this->currentEmployee();
        $isAdmin  = $this->isAdmin();
        $isGm     = $emp && $this->isGm($emp);
        $isDeputy = $emp && $this->isDeputy($emp);
        $isDeptHead = $emp && ! empty($emp['dept_id']);
        if (! $isAdmin && ! $isGm && ! $isDeputy && ! $isDeptHead) {
            return redirect()->to('/')->with('error', self::pesanTanpaPeran($emp));
        }

        // Scope: admin & GM semua divisi (bisa filter); Deputy divisinya; Dept Head dept-nya.
        $divisiId = null;
        $deptId   = null;
        if ($isAdmin || $isGm) {
            $divisiId = (int) ($this->request->getGet('divisi_id') ?? 0) ?: null;
        } elseif ($isDeputy) {
            // Tanpa guard ini, divisi_id NULL → 0 → forAdmin tanpa filter →
            // Deputy melihat data SEMUA divisi (kebocoran scope).
            $divisiId = (int) ($emp['divisi_id'] ?? 0);
            if ($divisiId <= 0) {
                return redirect()->to('/work-report')
                    ->with('error', 'Akun Deputy belum terhubung ke divisi — hubungi admin.');
            }
        } else {
            $deptId = $this->deptCakupan($emp);
        }

        $items = $this->m->forAdmin($divisiId, $deptId, 'active');
        $today = date('Y-m-d');

        // ── Stat & agregat per divisi + freshness per dept — sekali loop ──
        $stat = ['total' => count($items), 'on_track' => 0, 'at_risk' => 0, 'delayed' => 0,
                 'done' => 0, 'cancelled' => 0, 'no_update' => 0, 'overdue' => 0, 'stale7' => 0];
        $byDivisi = [];
        $byDept   = [];
        foreach ($items as $it) {
            $st = $it['latest_status'] ?? null;
            if ($st === null) $stat['no_update']++;
            elseif (isset($stat[$st])) $stat[$st]++;

            $overdue = ! empty($it['target_selesai']) && $it['target_selesai'] < $today
                && $st !== 'done' && $st !== 'cancelled';
            if ($overdue) $stat['overdue']++;

            $stale7 = ! empty($it['latest_updated_at'])
                && strtotime($it['latest_updated_at']) < strtotime('-7 days')
                && $st !== 'done' && $st !== 'cancelled';
            if ($stale7) $stat['stale7']++;

            $dv = $it['divisi_name'] ?? 'Tanpa Divisi';
            if (! isset($byDivisi[$dv])) {
                $byDivisi[$dv] = ['on_track' => 0, 'at_risk' => 0, 'delayed' => 0, 'done' => 0, 'cancelled' => 0, 'no_update' => 0];
            }
            $byDivisi[$dv][$st !== null && isset($byDivisi[$dv][$st]) ? $st : 'no_update']++;

            $dpKey = ($it['divisi_name'] ?? '—') . ' · ' . ($it['dept_name'] ?? WorkInitiativeModel::DIVISION_LEVEL_LABEL);
            if (! isset($byDept[$dpKey])) {
                $byDept[$dpKey] = ['divisi' => $it['divisi_name'] ?? '—',
                                   'dept' => $it['dept_name'] ?? WorkInitiativeModel::DIVISION_LEVEL_LABEL,
                                   'total' => 0, 'last_update' => null, 'overdue' => 0];
            }
            $byDept[$dpKey]['total']++;
            if ($overdue) $byDept[$dpKey]['overdue']++;
            if (! empty($it['latest_updated_at'])
                && ($byDept[$dpKey]['last_update'] === null || $it['latest_updated_at'] > $byDept[$dpKey]['last_update'])) {
                $byDept[$dpKey]['last_update'] = $it['latest_updated_at'];
            }
        }
        ksort($byDivisi);
        ksort($byDept);

        // ── Tren mingguan: update yang dilaporkan per minggu (12 minggu) ──
        // Via model agar scope-nya (exclude arsip) & filter dept konsisten dgn KPI.
        $db        = \Config\Database::connect();
        $trendRows = $this->m->weeklyUpdateTrend(
            $divisiId, $deptId, date('Y-m-d', strtotime('monday this week -11 weeks'))
        );

        $trendMap = [];
        foreach ($trendRows as $r) $trendMap[$r['yw']][$r['status']] = (int) $r['c'];

        $weeks = [];
        for ($i = 11; $i >= 0; $i--) {
            $mon = strtotime("monday this week -{$i} weeks");
            $yw  = date('oW', $mon); // ISO year+week, sama dengan YEARWEEK(...,1)
            $weeks[] = ['label' => date('d M', $mon), 'data' => $trendMap[$yw] ?? []];
        }

        $divisis = ($isAdmin || $isGm)
            ? $db->table('divisions')->orderBy('nama')->get()->getResultArray()
            : [];

        $scopedLabel = null;
        if (! $isAdmin && ! $isGm) {
            $scopedLabel = $isDeputy
                ? ($emp['divisi_name'] ?? '')
                : ($emp['dept_name'] ?? '');
        }

        return view('work_report/dashboard', [
            'stat'      => $stat,
            'byDivisi'  => $byDivisi,
            'byDept'    => $byDept,
            'weeks'     => $weeks,
            'divisis'   => $divisis,
            'filterDiv' => $divisiId,
            'scopedDiv' => $scopedLabel,
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────
    private function currentEmployee(): ?array
    {
        $uid = session()->get('user_id');
        if (! $uid) return null;
        return \Config\Database::connect()
            ->table('employees')
            ->select('employees.*,
                d.name AS dept_name,
                COALESCE(dv_direct.id, dv_dept.id) AS divisi_id,
                COALESCE(dv_direct.nama, dv_dept.nama) AS divisi_name,
                j.grade, j.pendukung, j.nama AS jabatan_nama')
            ->join('departments d', 'd.id = employees.dept_id', 'left')
            ->join('divisions dv_dept', 'dv_dept.id = d.division_id', 'left')
            ->join('divisions dv_direct', 'dv_direct.id = employees.division_id', 'left')
            ->join('jabatans j', 'j.id = employees.jabatan_id', 'left')
            ->where('employees.user_id', $uid)
            ->get()->getRowArray();
    }

    /**
     * Pesan bagi akun yang tak punya peran Progress Report (bukan GM, Deputy, atau
     * anggota departemen). Sekretaris GM/CFO (jabatan pendukung, tanpa dept) bukan Deputy —
     * dikenali lewat WorkInitiativeModel::jabatanSekretaris() — jadi bukan "belum
     * terhubung", melainkan memang di luar peran.
     */
    public static function pesanTanpaPeran(?array $emp): string
    {
        if (! $emp) {
            return 'Akun belum terhubung ke data karyawan. Hubungi HR atau admin.';
        }
        if (\App\Models\WorkInitiativeModel::jabatanSekretaris($emp['jabatan_nama'] ?? $emp['jabatan'] ?? null)) {
            return 'Progress Report dikelola GM, Deputy, dan Kepala Departemen. Jabatan '
                . ($emp['jabatan_nama'] ?? 'Anda') . ' tidak mengelola program kerja.';
        }
        return 'Akun belum terhubung ke departemen. Hubungi HR atau admin.';
    }

    private function isGm(array $emp): bool
    {
        return \App\Libraries\OrgTree::adalahGm($emp); // GM (grade 3) atau merangkap kursi GM (Struktur 2027)
    }

    private function isDeputy(array $emp): bool
    {
        // Deputy GM (grade 4, bukan pendukung/sekretaris) ATAU manajer tingkat divisi: punya
        // divisi tapi tanpa departemen → view se-divisi. Lihat WorkInitiativeModel::deputy().
        return WorkInitiativeModel::deputy($emp);
    }

    private function canAccessItem(array $item, ?array $emp): bool
    {
        if ($this->isAdmin() || ! $emp) return $this->isAdmin();
        $cakupan = $this->deptCakupan($emp);
        return in_array((int) $item['dept_id'], $cakupan, true) || in_array((int) ($item['assigned_to_dept_id'] ?? 0), $cakupan, true);
    }

    /**
     * Departemen yang dipegang Dept Head: dept sendiri, ditambah sub-departemennya bila ia
     * kepala dept induk (mis. Manager E&P → CCD & VM). Struktur 2027.
     */
    private function deptCakupan(array $emp): array
    {
        $deptId = (int) ($emp['dept_id'] ?? 0);
        if ($deptId <= 0) return [];
        if (! \App\Libraries\OrgTree::kepalaDeptAdalah($deptId, (int) ($emp['id'] ?? 0))) return [$deptId];
        return array_merge([$deptId], \App\Models\DepartmentModel::subIds($deptId));
    }
}

<?php

namespace App\Controllers;

use App\Libraries\ActivityLog;
use App\Models\WorkInitiativeModel;
use App\Models\WorkInitiativeUpdateModel;
use App\Models\WorkInitiativeFlagModel;
use App\Models\WorkInitiativeCommentModel;

class WorkReportDeputyCtrl extends BaseController
{
    private WorkInitiativeModel        $m;
    private WorkInitiativeUpdateModel  $mu;
    private WorkInitiativeFlagModel    $mf;
    private WorkInitiativeCommentModel $mc;

    public function __construct()
    {
        $this->m  = new WorkInitiativeModel();
        $this->mu = new WorkInitiativeUpdateModel();
        $this->mf = new WorkInitiativeFlagModel();
        $this->mc = new WorkInitiativeCommentModel();
    }

    // ── Halaman utama Deputy ─────────────────────────────────────────────
    public function index(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp = $this->currentEmployee();
        if (! $emp || ! $this->isDeputy($emp)) {
            return redirect()->to('/work-report')->with('error', 'Halaman ini hanya untuk Deputy.');
        }

        $db      = \Config\Database::connect();
        $divisi  = $db->table('divisions')->where('id', $emp['divisi_id'])->get()->getRowArray();
        $depts   = $db->table('departments')
            ->where('division_id', $emp['divisi_id'])
            ->where('is_outsource', 0)
            ->orderBy('name')
            ->get()->getResultArray();

        $tab   = (string) $this->request->getGet('tab');
        $scope = in_array($tab, ['archived', 'deleted'], true) ? $tab : 'active';
        $items = $this->m->forDivision((int) $emp['divisi_id'], $scope);
        $scopeCounts = $this->m->scopeCountsForDivision((int) $emp['divisi_id']);

        // Badge "Pesan GM": cek komentar gm_deputy yang lebih baru dari last_read_gm_at.
        // Dihitung atas SEMUA item divisi (aktif + arsip) agar catatan GM pada
        // program yang sudah auto-arsip tetap memunculkan notifikasi.
        $initiativeIds = array_column(
            $db->table('work_initiatives')->select('id')
                ->where('divisi_id', (int) $emp['divisi_id'])
                ->where('is_active', 1)
                ->get()->getResultArray(),
            'id'
        );
        $gmUnread = [];
        if ($initiativeIds) {
            // Waktu baca terakhir per inisiatif untuk user ini
            $reads = $db->table('work_initiative_reads')
                ->whereIn('initiative_id', $initiativeIds)
                ->where('user_id', session()->get('user_id'))
                ->get()->getResultArray();
            $readMap = array_column($reads, 'last_read_gm_at', 'initiative_id');

            // Komentar GM yang belum dibaca per inisiatif — balasan Deputy sendiri
            // (thread gm_deputy dua arah) tidak dihitung sebagai pesan GM.
            $myEmpIdGm = (int) $emp['id'];
            $rows = $db->table('work_initiative_comments')
                ->select('initiative_id, MAX(created_at) AS latest_at, COUNT(*) AS total')
                ->where('visibility', 'gm_deputy')
                ->where('author_id !=', $myEmpIdGm)
                ->whereIn('initiative_id', $initiativeIds)
                ->groupBy('initiative_id')
                ->get()->getResultArray();
            foreach ($rows as $r) {
                $lastRead = $readMap[$r['initiative_id']] ?? null;
                if (! $lastRead || $r['latest_at'] > $lastRead) {
                    // Hitung hanya yang belum dibaca
                    $unreadCount = $lastRead
                        ? $db->table('work_initiative_comments')
                            ->where('initiative_id', $r['initiative_id'])
                            ->where('visibility', 'gm_deputy')
                            ->where('author_id !=', $myEmpIdGm)
                            ->where('created_at >', $lastRead)
                            ->countAllResults()
                        : (int) $r['total'];
                    $gmUnread[$r['initiative_id']] = $unreadCount;
                }
            }
        }

        // Badge "Balasan Dept Head": komentar dept_deputy dari SELAIN Deputy sendiri
        // (mis. balasan Dept Head) yang lebih baru dari last_read_comment_at Deputy.
        $deptReplyUnread = [];
        if ($initiativeIds) {
            $myEmpId  = (int) $emp['id'];
            $readsC   = $db->table('work_initiative_reads')
                ->whereIn('initiative_id', $initiativeIds)
                ->where('user_id', session()->get('user_id'))
                ->get()->getResultArray();
            $readMapC = array_column($readsC, 'last_read_comment_at', 'initiative_id');

            $rowsC = $db->table('work_initiative_comments')
                ->select('initiative_id, MAX(created_at) AS latest_at, COUNT(*) AS total')
                ->where('visibility', 'dept_deputy')
                ->where('author_id !=', $myEmpId)
                ->whereIn('initiative_id', $initiativeIds)
                ->groupBy('initiative_id')
                ->get()->getResultArray();
            foreach ($rowsC as $r) {
                $lastRead = $readMapC[$r['initiative_id']] ?? null;
                if (! $lastRead || $r['latest_at'] > $lastRead) {
                    $deptReplyUnread[$r['initiative_id']] = $lastRead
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

        // Gabungan unread per item (badge tab & daftar arsip) + titik merah tab Arsip.
        $unreadCombined = [];
        foreach ([$gmUnread, $deptReplyUnread] as $map) {
            foreach ($map as $iid => $c) $unreadCombined[$iid] = ($unreadCombined[$iid] ?? 0) + $c;
        }
        $tabAlerts = [];
        if ($scope === 'active') {
            $activeIdSet    = array_flip(array_column($items, 'id'));
            $archivedUnread = 0;
            foreach ($unreadCombined as $iid => $c) {
                if (! isset($activeIdSet[$iid])) $archivedUnread += $c;
            }
            if ($archivedUnread) $tabAlerts['archived'] = $archivedUnread;
        }

        // Kelompokkan per dept — program level divisi (tanpa dept) paling atas.
        $grouped = $scope === 'active' ? WorkInitiativeModel::groupByDept($items) : [];

        return view('work_report/division', [
            'items'           => $items,
            'grouped'         => $grouped,
            'depts'           => $depts,
            'employees'       => $this->karyawanDivisi((int) $emp['divisi_id'], $depts),
            'divisi'          => $divisi,
            'emp'             => $emp,
            'gmUnread' => $gmUnread,
            'deptReplyUnread' => $deptReplyUnread,
            'scopeUnread'     => $unreadCombined,
            'canFlag'  => $this->isCurator($emp),
            'scope'       => $scope,
            'scopeCounts' => $scopeCounts,
            'tabAlerts'   => $tabAlerts,
        ]);
    }


    /** Karyawan aktif di divisi Deputy (semua dept divisi + yang langsung di divisi), untuk pilihan PIC. */
    private function karyawanDivisi(int $divisiId, array $depts, int $picSaatIni = 0): array
    {
        $deptIds = array_map('intval', array_column($depts, 'id'));
        $b = \Config\Database::connect()->table('employees')
            ->select('employees.id, employees.nama, employees.dept_id, d.name AS dept_name')
            ->join('departments d', 'd.id = employees.dept_id', 'left')
            ->where('employees.status', 'aktif')
            ->groupStart()
                ->where('employees.division_id', $divisiId);
        if ($deptIds) $b->orWhereIn('employees.dept_id', $deptIds);
        $list = $b->groupEnd()->orderBy('d.name')->orderBy('employees.nama')->get()->getResultArray();

        // PIC yang sudah tersimpan tapi tak masuk daftar (non-aktif / di luar divisi) tetap ditawarkan,
        // supaya menyimpan Edit tidak diam-diam menghapus PIC-nya.
        if ($picSaatIni > 0 && ! in_array($picSaatIni, array_map('intval', array_column($list, 'id')), true)) {
            $cur = \Config\Database::connect()->table('employees')
                ->select('employees.id, employees.nama, employees.dept_id, d.name AS dept_name')
                ->join('departments d', 'd.id = employees.dept_id', 'left')
                ->where('employees.id', $picSaatIni)->get()->getRowArray();
            if ($cur) {
                $cur['dept_name'] = trim(($cur['dept_name'] ?? '') . ' (saat ini)');
                $list[] = $cur;
            }
        }
        return $list;
    }

    /** ID departemen (non-outsource) milik satu divisi — sama dengan pilihan "Assign ke Dept". */
    private function deptIdsDivisi(int $divisiId): array
    {
        if ($divisiId <= 0) return [];
        return array_map('intval', array_column(\Config\Database::connect()->table('departments')
            ->select('id')->where('division_id', $divisiId)->where('is_outsource', 0)
            ->get()->getResultArray(), 'id'));
    }

    /**
     * Dept tujuan sah? Kosong = program level divisi (sah); selain itu harus dept
     * divisi program. Nilai lama yang tidak diubah tetap diterima agar data lama
     * tak menghalangi Simpan.
     */
    public static function assignDeptSah(?int $deptBaru, array $deptIdsDivisi, ?int $deptLama = null): bool
    {
        if (! $deptBaru) return true;
        if ($deptLama && $deptBaru === $deptLama) return true;
        return in_array($deptBaru, array_map('intval', $deptIdsDivisi), true);
    }

    // ── Store inisiatif oleh Deputy ───────────────────────────────────────
    public function store(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp = $this->currentEmployee();
        if (! $emp || ! $this->isDeputy($emp)) {
            return redirect()->to('/work-report/division')->with('error', 'Akses ditolak.');
        }

        $db          = \Config\Database::connect();
        $assignDeptId = $this->request->getPost('assigned_to_dept_id') ?: null;
        if (! self::assignDeptSah((int) $assignDeptId, $this->deptIdsDivisi((int) $emp['divisi_id']))) {
            return redirect()->to('/work-report/division')->with('error', 'Departemen tujuan harus departemen di divisi Anda.');
        }

        // Tentukan dept_id: jika di-assign ke dept → pakai dept itu; jika tidak → pakai dept Deputy sendiri
        $deptId = $assignDeptId
            ? (int) $assignDeptId
            : (int) ($emp['dept_id'] ?? 0);

        $judul = trim($this->request->getPost('judul'));
        if ($judul === '') {
            return redirect()->to('/work-report/division')->with('error', 'Judul wajib diisi.');
        }

        $data = [
            'dept_id'             => $deptId,
            'divisi_id'           => (int) $emp['divisi_id'],
            'judul'               => $judul,
            'deskripsi'           => trim($this->request->getPost('deskripsi') ?? ''),
            'pic_employee_id'     => $this->request->getPost('pic_employee_id') ?: null,
            'target_mulai'        => $this->request->getPost('target_mulai') ?: null,
            'target_selesai'      => $this->request->getPost('target_selesai') ?: null,
            'assigned_to_dept_id' => $assignDeptId ? (int) $assignDeptId : null,
            'created_by'          => (int) $emp['id'],
            'is_active'           => 1,
        ];

        $id = $this->m->insert($data);
        ActivityLog::write('create', 'work_initiative', (string) $id, $judul . ($assignDeptId ? ' [assign ke dept #' . $assignDeptId . ']' : ''));

        return redirect()->to('/work-report/division')->with('success', 'Program kerja ditambahkan.');
    }

    // ── Edit inisiatif (Deputy bisa edit inisiatifnya sendiri) ────────────
    public function edit(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp  = $this->currentEmployee();
        $item = $this->m->find($id);
        if (! $item) return redirect()->to('/work-report/division')->with('error', 'Tidak ditemukan.');

        // Deputy hanya bisa edit inisiatif buatannya sendiri atau dalam divisinya
        if (! $this->isAdmin() && (int) $item['divisi_id'] !== (int) $emp['divisi_id']) {
            return redirect()->to('/work-report/division')->with('error', 'Akses ditolak.');
        }
        if (! self::assignDeptSah((int) $this->request->getPost('assigned_to_dept_id'),
            $this->deptIdsDivisi((int) $item['divisi_id']), (int) ($item['assigned_to_dept_id'] ?? 0))) {
            return redirect()->to('/work-report/division')->with('error', 'Departemen tujuan harus departemen di divisi program kerja ini.');
        }

        $judul = trim($this->request->getPost('judul'));
        if ($judul === '') return redirect()->to('/work-report/division')->with('error', 'Judul wajib diisi.');

        ActivityLog::captureBefore($item);
        $upd = [
            'judul'               => $judul,
            'deskripsi'           => trim($this->request->getPost('deskripsi') ?? ''),
            'target_mulai'        => $this->request->getPost('target_mulai') ?: null,
            'target_selesai'      => $this->request->getPost('target_selesai') ?: null,
            'assigned_to_dept_id' => $this->request->getPost('assigned_to_dept_id') ?: null,
        ];
        // Pindah dept tujuan → pemilik program (dept_id) ikut pindah, seperti saat store().
        $deptBaru = WorkInitiativeModel::deptSetelahAssign(
            $item, (int) ($upd['assigned_to_dept_id'] ?? 0), (int) ($emp['dept_id'] ?? 0)
        );
        if ($deptBaru !== null) {
            $upd['dept_id'] = $deptBaru;
        }
        // PIC hanya diubah bila formulir memang mengirim kolomnya (formulir Detail tidak punya kolom PIC).
        if (array_key_exists('pic_employee_id', $this->request->getPost() ?? [])) {
            $upd['pic_employee_id'] = $this->request->getPost('pic_employee_id') ?: null;
        }
        $this->m->update($id, $upd);
        ActivityLog::captureAfter($this->m->find($id));
        ActivityLog::write('update', 'work_initiative', (string) $id, $judul);

        return redirect()->to('/work-report/division')->with('success', 'Program kerja diperbarui.');
    }

    // ── Flag / Unflag untuk GM ────────────────────────────────────────────
    public function flag(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp  = $this->currentEmployee();
        $item = $this->m->find($id);
        // Flag = state bersama per-program kerja → hanya Deputy GM asli (grade 4) /
        // admin yang boleh. Manajer divisi (view-only Deputy) tidak boleh flag.
        if (! $item || ! $this->isCurator($emp)) {
            return redirect()->to('/work-report/division')->with('error', 'Hanya Deputy GM yang dapat mem-flag program kerja ke GM.');
        }

        if ((int) $item['divisi_id'] !== (int) $emp['divisi_id'] && ! $this->isAdmin()) {
            return redirect()->to('/work-report/division')->with('error', 'Program kerja bukan dari divisi Anda.');
        }

        $uid     = session()->get('user_id');
        $flagged = $this->mf->toggle($id, $uid);
        ActivityLog::write('update', 'work_initiative', (string) $id,
            ($flagged ? 'Flag ke GM: ' : 'Unflag dari GM: ') . $item['judul']);

        // Notifikasi ke GM saat program kerja dinaikkan ke radar beliau
        if ($flagged) {
            \App\Libraries\Notify::send(
                \App\Libraries\OrgRecipients::gm((int) $item['divisi_id']), (int) $uid, 'work_report', 'flag',
                'Program kerja diangkat ke Anda: ' . $item['judul'],
                ($emp['nama'] ?? 'Deputy') . ' menandai program ini untuk perhatian GM.',
                'work_initiative', $id, 'work-report/gm#initiative-' . $id
            );
        }

        return redirect()->to('/work-report/division')->with('success',
            $flagged ? 'Program kerja ditampilkan di halaman GM.' : 'Program kerja disembunyikan dari GM.');
    }

    // ── Komentar Deputy → Dept ────────────────────────────────────────────
    public function addComment(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp  = $this->currentEmployee();
        $item = $this->m->find($id);
        if (! $item || ! $this->isDeputy($emp) || ! $this->divisiSendiri($item, $emp)) {
            return redirect()->to('/work-report/division')->with('error', 'Akses ditolak.');
        }

        $body = trim($this->request->getPost('body') ?? '');
        if ($body === '') return redirect()->to('/work-report/division')->with('error', 'Komentar tidak boleh kosong.');

        $this->mc->insert([
            'initiative_id' => $id,
            'parent_id'     => null,
            'body'          => $body,
            'author_id'     => (int) $emp['id'],
            'visibility'    => 'dept_deputy',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        // Notifikasi balik ke Dept Head pemilik program kerja
        \App\Libraries\Notify::send(
            \App\Libraries\OrgRecipients::deptHead((int) $item['dept_id']),
            (int) session()->get('user_id'), 'work_report', 'comment',
            ($emp['nama'] ?? 'Deputy') . ' membalas: ' . $item['judul'],
            mb_substr($body, 0, 200), 'work_initiative', $id, 'work-report/' . $id . '/detail#komentar'
        );

        return redirect()->to('/work-report/division#initiative-' . $id)->with('success', 'Komentar dikirim.');
    }

    // ── Balas catatan GM ──────────────────────────────────────────────────
    public function replyGm(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp  = $this->currentEmployee();
        $item = $this->m->find($id);
        if (! $item || ! $this->isDeputy($emp) || ! $this->divisiSendiri($item, $emp)) {
            return redirect()->to('/work-report/division')->with('error', 'Akses ditolak.');
        }

        $body     = trim($this->request->getPost('body') ?? '');
        $parentId = $this->request->getPost('parent_id') ?: null;
        if ($body === '') return redirect()->to('/work-report/division')->with('error', 'Balasan tidak boleh kosong.');

        $this->mc->insert([
            'initiative_id' => $id,
            'parent_id'     => $parentId,
            'body'          => $body,
            'author_id'     => (int) $emp['id'],
            'visibility'    => 'gm_deputy',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        // Membalas = sudah membaca catatan GM sebelumnya (balasan bisa dikirim dari
        // halaman Divisi tanpa membuka Detail) → tandai terbaca agar kartu
        // "Pesan GM belum dibalas" hilang.
        $db  = \Config\Database::connect();
        $uid = (int) session()->get('user_id');
        $now = date('Y-m-d H:i:s');
        if ($db->table('work_initiative_reads')->where('initiative_id', $id)->where('user_id', $uid)->countAllResults()) {
            $db->table('work_initiative_reads')->where('initiative_id', $id)->where('user_id', $uid)
                ->update(['last_read_gm_at' => $now]);
        } else {
            $db->table('work_initiative_reads')->insert(['initiative_id' => $id, 'user_id' => $uid, 'last_read_gm_at' => $now]);
        }

        // Notifikasi balasan Deputy ke GM
        \App\Libraries\Notify::send(
            \App\Libraries\OrgRecipients::gm((int) $item['divisi_id']), (int) session()->get('user_id'), 'work_report', 'comment',
            ($emp['nama'] ?? 'Deputy') . ' membalas catatan Anda: ' . $item['judul'],
            mb_substr($body, 0, 200), 'work_initiative', $id, 'work-report/gm#initiative-' . $id
        );

        return redirect()->to('/work-report/division#initiative-' . $id)->with('success', 'Balasan dikirim ke GM.');
    }

    // ── Detail inisiatif (Deputy) ─────────────────────────────────────────
    public function detail(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->canViewMenu('work_report')) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $emp  = $this->currentEmployee();
        $item = $this->m->find($id);
        if (! $item || ! $this->isDeputy($emp) || ! $this->divisiSendiri($item, $emp)) {
            return redirect()->to('/work-report/division')->with('error', 'Akses ditolak.');
        }

        $db       = \Config\Database::connect();
        $history  = $this->mu->historyFor($id);
        $deptComments = $this->mc->deptDeputyComments($id);
        $gmThread     = $this->mc->gmDeputyThread($id);
        $isFlagged    = $this->mf->isFlagged($id);
        // Pilihan "Assign ke Departemen" = dept divisi program (sama dengan validasi edit());
        // dept tujuan lama di luar daftar tetap ditampilkan agar Simpan tak menghapusnya.
        $depts        = $db->table('departments')
            ->where('division_id', (int) ($item['divisi_id'] ?: $emp['divisi_id']))
            ->where('is_outsource', 0)
            ->orderBy('name')
            ->get()->getResultArray();
        $deptPilihan = $depts;
        $assignLama  = (int) ($item['assigned_to_dept_id'] ?? 0);
        if ($assignLama && ! in_array($assignLama, array_map('intval', array_column($depts, 'id')), true)) {
            $lama = $db->table('departments')->where('id', $assignLama)->get()->getRowArray();
            if ($lama) {
                $lama['name'] .= ' (saat ini)';
                $deptPilihan[] = $lama;
            }
        }

        // Tandai terbaca: thread GM ↔ Deputy DAN komunikasi dept ↔ Deputy (balasan Dept Head).
        $uid = (int) session()->get('user_id');
        $now = date('Y-m-d H:i:s');
        $existing = $db->table('work_initiative_reads')
            ->where('initiative_id', $id)->where('user_id', $uid)->get()->getRowArray();
        if ($existing) {
            $db->table('work_initiative_reads')
                ->where('initiative_id', $id)->where('user_id', $uid)
                ->update(['last_read_gm_at' => $now, 'last_read_comment_at' => $now]);
        } else {
            $db->table('work_initiative_reads')
                ->insert(['initiative_id' => $id, 'user_id' => $uid, 'last_read_gm_at' => $now, 'last_read_comment_at' => $now]);
        }

        return view('work_report/deputy_detail', [
            'item'         => $item,
            'history'      => $history,
            'deptComments' => $deptComments,
            'gmThread'     => $gmThread,
            'isFlagged'    => $isFlagged,
            'emp'          => $emp,
            'depts'        => $deptPilihan,
            'employees'    => $this->karyawanDivisi((int) $emp['divisi_id'], $depts, (int) ($item['pic_employee_id'] ?? 0)),
            'canFlag'      => $this->isCurator($emp),
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────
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

    // View se-divisi + komentar: Deputy GM (grade 4) ATAU manajer divisi (punya
    // divisi, tanpa dept).
    private function isDeputy(?array $emp): bool
    {
        // Sekretaris GM/CFO (jabatan pendukung) dikecualikan — lihat WorkInitiativeModel::deputy().
        return WorkInitiativeModel::deputy($emp);
    }

    // Program kerja harus milik divisi user (admin bebas) — tanpa ini Deputy
    // divisi lain bisa membaca/mengomentari program lewat ID di URL.
    private function divisiSendiri(array $item, ?array $emp): bool
    {
        if ($this->isAdmin()) return true;
        return $emp && ! empty($emp['divisi_id']) && (int) $item['divisi_id'] === (int) $emp['divisi_id'];
    }

    // Kurator (boleh flag ke GM): HANYA Deputy GM asli (grade 4). Manajer divisi
    // view-only tidak mengubah flag karena flag = state bersama per-program kerja.
    private function isCurator(?array $emp): bool
    {
        return WorkInitiativeModel::deputyGm($emp);
    }
}

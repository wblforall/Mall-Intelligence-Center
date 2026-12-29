<?php

namespace App\Controllers;

use App\Models\DivisionModel;
use App\Models\DepartmentModel;

class PeopleOrgChart extends BaseController
{
    public function index()
    {
        if (! $this->canViewMenu('people_dev') && ! $this->canViewMenu('hr_main')) return redirect()->to('/events')->with('error', 'Akses ditolak.');
        $db = db_connect();

        $divisions = (new DivisionModel())->aktif();
        // Data uji (akun uji devmic) tidak digambar di bagan.
        $adaUji = fn(string $tabel) => $db->fieldExists('uji', $tabel);
        $depts     = (new DepartmentModel())->selectable();
        if ($adaUji('departments')) $depts = array_values(array_filter($depts, fn($d) => empty($d['uji'])));
        // Dept outsource (mis. Security) tetap digambar bila ada jabatan internal di dalamnya (Chief Security).
        $adaIds = array_map('intval', array_column($depts, 'id'));
        foreach ($db->query('SELECT DISTINCT d.* FROM departments d JOIN jabatans j ON j.dept_id = d.id'
            . ($adaUji('departments') ? ' WHERE d.uji = 0' : ''))->getResultArray() as $d) {
            if (! in_array((int) $d['id'], $adaIds, true)) $depts[] = $d;
        }

        $qJab = $db->table('jabatans');
        if ($adaUji('jabatans')) $qJab->where('uji', 0);
        $jabatans  = $qJab
            ->orderBy('grade')->orderBy('nama')
            ->get()->getResultArray();

        $qEmp = $db->table('employees')
            ->select('id, nama, jabatan_id, dept_id, foto')
            ->where('status', 'aktif');
        if ($adaUji('employees')) $qEmp->where('uji', 0);
        $employees = $qEmp
            ->orderBy('nama')
            ->get()->getResultArray();

        // Map employees by jabatan_id
        $empByJab = [];
        foreach ($employees as $e) {
            if ($e['jabatan_id']) {
                $empByJab[(int)$e['jabatan_id']][] = $e;
            }
        }

        // Attach employees to jabatans, bucket by level
        $topJabs  = []; // no dept_id, no division_id (company-level)
        $divJabs  = []; // division_id only
        $deptJabs = []; // dept_id only

        $empById = array_column($employees, null, 'id');
        foreach ($jabatans as $j) {
            $j['employees'] = $empByJab[(int)$j['id']] ?? [];
            // Kursi tanpa pemegang tetap yang dirangkap orang lain (Struktur 2027).
            if (! $j['employees'] && ! empty($j['dirangkap_oleh']) && isset($empById[(int) $j['dirangkap_oleh']])) {
                $r = $empById[(int) $j['dirangkap_oleh']];
                $r['nama'] .= ' (rangkap)';
                $j['employees'] = [$r];
            }
            if (! $j['dept_id'] && ! $j['division_id']) {
                $topJabs[] = $j;
            } elseif ($j['division_id'] && ! $j['dept_id']) {
                $divJabs[(int)$j['division_id']][] = $j;
            } elseif ($j['dept_id']) {
                $deptJabs[(int)$j['dept_id']][] = $j;
            }
        }

        // Attach jabatans + depts to divisions
        $divMap = [];
        foreach ($divisions as $div) {
            $div['jabatans']    = $divJabs[(int)$div['id']] ?? [];
            $div['departments'] = [];
            $divMap[(int)$div['id']] = $div;
        }

        $noDivDepts = [];
        foreach ($depts as $d) {
            $d['jabatans'] = $deptJabs[(int)$d['id']] ?? [];
            if ($d['division_id'] && isset($divMap[(int)$d['division_id']])) {
                $divMap[(int)$d['division_id']]['departments'][] = $d;
            } else {
                $noDivDepts[] = $d;
            }
        }

        return view('people/orgchart/index', [
            'user'       => $this->currentUser(),
            'topJabs'    => $topJabs,
            'divisions'  => array_values($divMap),
            'noDivDepts' => $noDivDepts,
            'stats'      => [
                'employees' => count($employees),
                'depts'     => count($depts),
                'jabatans'  => count($jabatans),
                'divisions' => count($divisions),
            ],
        ]);
    }
}

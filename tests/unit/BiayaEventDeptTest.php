<?php

use App\Libraries\BiayaEventDept as B;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Tanda event pada baris PO FlowStore (4 Des 2026) — tanpa DB. Teks & event diambil dari data produksi (tarikan 1 Des).
 *
 * @internal
 */
final class BiayaEventDeptTest extends CIUnitTestCase
{
    private function events(): array
    {
        return [
            ['id' => 15, 'name' => 'One7E1even Anniversary e-Walk', 'start_date' => '2026-09-04', 'event_days' => 10, 'mall' => 'ewalk'],
            ['id' => 16, 'name' => 'One7E1even Anniversary Pentacity', 'start_date' => '2026-10-09', 'event_days' => 3, 'mall' => 'pentacity'],
            ['id' => 36, 'name' => 'Beautyverse', 'start_date' => '2026-10-28', 'event_days' => 5, 'mall' => 'ewalk'],
            ['id' => 35, 'name' => 'Regular Event eWalk November 2026', 'start_date' => '2026-11-01', 'event_days' => 30, 'mall' => 'ewalk'],
            ['id' => 41, 'name' => 'BSB Wedding Expo', 'start_date' => '2026-11-04', 'event_days' => 5, 'mall' => 'pentacity'],
            ['id' => 43, 'name' => 'Travel Fair Umrah', 'start_date' => '2026-11-26', 'event_days' => 4, 'mall' => 'pentacity'],
            ['id' => 48, 'name' => 'Beauty Fair X Luna Cosmetics', 'start_date' => '2026-12-01', 'event_days' => 6, 'mall' => 'pentacity'],
            ['id' => 45, 'name' => 'Christmas is Calling', 'start_date' => '2026-12-07', 'event_days' => 28, 'mall' => 'ewalk'],
            ['id' => 99, 'name' => 'Christmas is Calling', 'start_date' => '2025-12-07', 'event_days' => 28, 'mall' => 'ewalk'],   // tahun lalu
        ];
    }

    private function f(string $kep, string $tgl): array
    {
        return ['keperluan' => $kep, 'keterangan_pr' => $kep, 'keterangan_po' => null, 'tanggal_diterima' => $tgl];
    }

    // ── Saran otomatis ───────────────────────────────────────────────

    public function testSaranAnniversaryPentacityBukanEwalk(): void
    {
        $s = B::saran($this->f('UNTUK KEPERLUAN PERLENGKAPAN EVENT ANNIVERSARY PENTACITY RAB BULAN SEPTEMBER - OKTOBER 2026', '2026-10-02'), $this->events());
        $this->assertSame(16, $s['event_id']);
        // Engineering: teks tanpa kata "EVENT", diterima sesudah event selesai
        $s = B::saran($this->f('PEMASANGAN STOP KONTAK DI ATRIUM GF ANNIVERSARY PENTACITY WO CL-00280', '2026-10-22'), $this->events());
        $this->assertSame(16, $s['event_id']);
    }

    public function testSaranKataGabunganDanNamaTerpotong(): void
    {
        $this->assertSame(36, B::saran($this->f('UNTUK KEPERLUAN MATERIAL DEKORASI SUPPORT EVENT BEAUTY VERSE 2026 GF MAIN ATRIUM EWALK MALL, URGENT', '2026-10-14'), $this->events())['event_id']);
        $this->assertSame(36, B::saran($this->f('UNTUK PEMASANGAN BOX MCB EVENT BEAUTYVERSE DI DEPAN ATRIUM --- URGENT (REF. WO-CL00342)', '2026-10-26'), $this->events())['event_id']);
        $this->assertSame(41, B::saran($this->f('UNTUK KEPERLUAN MATERIAL DEKORASI SUPPORT EVENT BSB WEDDING EXPO 2026 GF MAIN ATRIUM PENTACITY MALL', '2026-10-26'), $this->events())['event_id']);
        $this->assertSame(41, B::saran($this->f('UNTUK KEPERLUAN MATERIAL DEKORASI SUPPORT EVENT WEDDING EXPO , URGENT', '2026-10-16'), $this->events())['event_id']);
    }

    public function testSaranChristmasMemilihTahunYangMasukAkal(): void
    {
        $s = B::saran($this->f('UNTUK KEPERLUAN HIASAN DEKORASI SUPPORT EVENT CHRISTMAS E.WALK MALL 2026', '2026-10-23'), $this->events());
        $this->assertSame(45, $s['event_id']);
        $this->assertStringContainsString('CHRISTMAS', $s['alasan']);
        $this->assertSame(45, B::saran($this->f('DEKORASI CHRISTMAS IS CALLING', '2026-11-20'), $this->events())['event_id']);
    }

    public function testTanpaSaranBilaMalBerbedaAtauTakAdaNama(): void
    {
        // Christmas Pentacity: satu-satunya event Christmas ada di eWalk → kata cocok separuh, mal berbeda → tidak diusulkan
        $this->assertNull(B::saran($this->f('UNTUK KEPERLUAN MATERIAL DEKORASI SUPPORT EVENT CHRISTMAS 2026 PENTACITY MALL, URGENT', '2026-10-10'), $this->events()));
        $this->assertNull(B::saran($this->f('PENGGANTIAN LAMPU TL KORIDOR LANTAI 2', '2026-11-03'), $this->events()));
        $this->assertNull(B::saran($this->f('', '2026-11-03'), $this->events()));
        // kata umum saja ("FAIR") tidak cukup
        $ev = array_merge($this->events(), [
            ['id' => 50, 'name' => 'Pop Joy (tbc)', 'start_date' => '2026-12-14', 'event_days' => 18, 'mall' => 'pentacity'],
            ['id' => 39, 'name' => 'Gaikindo Jakarta - Auto Week', 'start_date' => '2026-11-23', 'event_days' => 7, 'mall' => 'ewalk'],
        ]);
        $this->assertNull(B::saran($this->f('UNTUK GANTI POP UP WASTAFEL TOILET LG PRIA NO. 1 YANG RUSAK (WO-OPL00368)', '2026-11-11'), $ev), 'kata pendek "POP"');
        $this->assertNull(B::saran($this->f('BIAYA KIRIM BATU ANDESIT DARI BATU ALAM JAKARTA E.WALK', '2026-10-30'), $ev), 'nama kota saja');
        $this->assertSame(39, B::saran($this->f('SUPPORT EVENT GAIKINDO AUTO WEEK', '2026-11-10'), $ev)['event_id']);
        $this->assertNull(B::saran($this->f('BOOTH FAIR LANTAI DASAR', '2026-11-20'), $this->events()));
    }

    public function testBulanDiNamaEventWajibDisebut(): void
    {
        $this->assertNull(B::saran($this->f('UNTUK KEPERLUAN MONEYGRAM REGULAR EVENT MALL RAB BULAN SEPTEMBER - OKTOBER 2026', '2026-10-06'), $this->events()));
        $this->assertSame(35, B::saran($this->f('PERLENGKAPAN REGULAR EVENT EWALK NOVEMBER 2026', '2026-10-28'), $this->events())['event_id']);
    }

    public function testDiLuarJendelaTanggalTidakDiusulkan(): void
    {
        // diterima Juni: Christmas Desember masih > 100 hari lagi
        $this->assertNull(B::saran($this->f('DEKORASI CHRISTMAS E.WALK', '2026-06-01'), $this->events()));
    }

    // ── Larangan hitung ganda ────────────────────────────────────────

    public function testBarisTertautModulTidakBolehDitandai(): void
    {
        $this->assertNotNull(B::alasanTolak(['status' => 'dicatat', 'tautan_modul' => 'vm', 'tautan_id' => 5]));
        $this->assertStringContainsString('Content Event', B::alasanTolak(['status' => 'dicatat', 'tautan_modul' => 'content']));
        $this->assertStringContainsString('Creative', B::alasanTolak(['status' => 'dicatat', 'creative_scope' => 'event', 'creative_item_id' => 12]));
        $this->assertNotNull(B::alasanTolak(['status' => 'dicatat', 'creative_realisasi_id' => 3]));
        $this->assertNotNull(B::alasanTolak(['status' => 'diabaikan']));
        // creative_item_id 0 = dipilih "tidak terkait Creative" → boleh
        $this->assertNull(B::alasanTolak(['status' => 'dicatat', 'creative_item_id' => 0, 'tautan_modul' => null]));
        $this->assertNull(B::alasanTolak(['status' => 'baru']));
    }

    private function baris(array $x): array
    {
        static $n = 100;
        return $x + ['dept_id' => 14, 'dept' => 'Engineering', 'pos' => 'Perbaikan Gedung', 'nilai' => '100000.00', 'status' => 'dicatat',
            'realisasi_id' => ++$n, 'event_id' => 16, 'tautan_modul' => null, 'creative_item_id' => null, 'creative_realisasi_id' => null,
            'id_btb_item' => $n, 'no_po' => 'PO-' . $n, 'no_btb' => 'BTB-' . $n, 'nama_barang' => 'Barang ' . $n, 'nama_supplier' => 'S', 'tanggal_diterima' => '2026-10-19'];
    }

    public function testRangkumMengabaikanBarisTertautModulDanBelumDicatat(): void
    {
        $r = B::rangkum([
            $this->baris(['nilai' => '2300000.00']),
            $this->baris(['nilai' => '209475.00']),
            $this->baris(['dept_id' => 12, 'dept' => 'Visual Merchandiser', 'tautan_modul' => 'vm', 'nilai' => '9600000.00']),   // sudah masuk lewat VM
            $this->baris(['dept_id' => 3, 'dept' => 'Creative Concept & Design', 'creative_item_id' => 7, 'nilai' => '500000.00']), // lewat Creative
            $this->baris(['status' => 'baru', 'realisasi_id' => null, 'nilai' => '1000000.00']),                                    // draf, belum dicatat
            $this->baris(['event_id' => 0, 'nilai' => '1000000.00']),                                                               // "bukan untuk event"
        ], []);
        $this->assertSame(2509475, $r['total']);
        $this->assertCount(1, $r['dept']);
        $this->assertSame('Engineering', $r['dept'][0]['dept']);
        $this->assertCount(2, $r['dept'][0]['baris']);
    }

    // ── Total realisasi, penanggung & "di luar anggaran" ─────────────

    public function testDiLuarAnggaranDanPasanganAnggaran(): void
    {
        $r = B::rangkum([
            $this->baris(['nilai' => '2300000.00']),
            $this->baris(['dept_id' => 16, 'dept' => 'Store & Purchasing', 'pos' => 'ATK', 'nilai' => '450000.00']),
            $this->baris(['dept_id' => 16, 'dept' => 'Store & Purchasing', 'pos' => 'ATK', 'nilai' => '50000.00']),
        ], [16 => 400000, 15 => 1000000], [15 => 'HR-GA & Legal', 16 => 'Store & Purchasing']);

        $per = array_column($r['dept'], null, 'dept');
        $this->assertSame(2800000, $r['total']);
        $this->assertTrue($per['Engineering']['di_luar'], 'Engineering tak punya anggaran di event → di luar anggaran');
        $this->assertSame(0, $per['Engineering']['anggaran']);
        $this->assertFalse($per['Store & Purchasing']['di_luar']);
        $this->assertSame(-100000, $per['Store & Purchasing']['sisa'], 'lebih 100rb dari anggaran');
        $this->assertFalse($per['HR-GA & Legal']['di_luar'], 'punya anggaran tanpa realisasi bukan "di luar"');
        $this->assertSame(1000000, $per['HR-GA & Legal']['sisa']);
        $this->assertSame(1400000, $r['anggaran']);

        $pg = B::barisPenanggung($r);
        $this->assertSame(2800000, array_sum(array_column($pg, 'nilai')), 'penanggung = total realisasi PO bertanda');
        $atk = array_values(array_filter($pg, fn ($x) => $x['penanggung'] === 'Store & Purchasing'));
        $this->assertCount(1, $atk, 'dua baris pos sama digabung');
        $this->assertSame(500000, $atk[0]['nilai']);
        $eng = array_values(array_filter($pg, fn ($x) => $x['penanggung'] === 'Engineering'))[0];
        $this->assertTrue($eng['di_luar']);
        $this->assertStringContainsString('di luar anggaran', $eng['sumber']);
    }

    public function testDeptLoyaltyEpVmTidakMemakaiTandaEvent(): void
    {
        $this->assertSame('larang', B::aturanDept('Loyalty Program & Sponsorship')['jenis']);
        $this->assertSame('larang', B::aturanDept('Customer Relation Management')['jenis']);
        $this->assertSame('content', B::aturanDept('Event & Promotion')['modul']);
        $this->assertSame('vm', B::aturanDept('Visual Merchandiser')['modul']);
        $this->assertNull(B::aturanDept('Creative Concept & Design'), 'CCD tetap boleh');
        $this->assertNull(B::aturanDept('Engineering'));
        // tanda yang tertinggal di dept terlarang tidak ikut dihitung
        $r = B::rangkum([
            $this->baris(['nilai' => '100000.00']),
            $this->baris(['dept_id' => 1, 'dept' => 'Loyalty Program & Sponsorship', 'nilai' => '900000.00']),
            $this->baris(['dept_id' => 2, 'dept' => 'Event & Promotion', 'nilai' => '800000.00']),
            $this->baris(['dept_id' => 12, 'dept' => 'Visual Merchandiser', 'nilai' => '700000.00']),
        ], []);
        $this->assertSame(100000, $r['total']);
        $this->assertSame(['Engineering'], array_column($r['dept'], 'dept'));
    }

    public function testRangkumKosong(): void
    {
        $r = B::rangkum([], []);
        $this->assertSame(0, $r['total']);
        $this->assertSame([], $r['dept']);
        $this->assertSame([], B::barisPenanggung($r));
    }
}

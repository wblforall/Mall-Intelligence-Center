<?php

use App\Controllers\LoyaltyCtrl;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Penanda "Lewat periode" di tab Program Aktif Loyalty.
 *
 * @internal
 */
final class LoyaltyLewatPeriodeTest extends CIUnitTestCase
{
    private const HARI_INI = '2026-12-04';

    public function testStandaloneLewatTanggalSelesai(): void
    {
        $p = ['source' => 'standalone', 'status' => 'active', 'locked' => 0, 'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-12-03'];
        $this->assertTrue(LoyaltyCtrl::lewatPeriode($p, self::HARI_INI));
        $p['tanggal_selesai'] = '2026-12-04';   // hari terakhir masih berjalan
        $this->assertFalse(LoyaltyCtrl::lewatPeriode($p, self::HARI_INI));
    }

    public function testStandaloneTanpaSelesaiMemakaiTanggalMulai(): void
    {
        $p = ['source' => 'standalone', 'status' => 'active', 'tanggal_mulai' => '2026-11-30', 'tanggal_selesai' => null];
        $this->assertTrue(LoyaltyCtrl::lewatPeriode($p, self::HARI_INI));
        $this->assertFalse(LoyaltyCtrl::lewatPeriode(['source' => 'standalone', 'status' => 'active'], self::HARI_INI));
    }

    public function testTerkunciAtauNonaktifBukanLewatPeriode(): void
    {
        $p = ['source' => 'standalone', 'status' => 'active', 'locked' => 1, 'tanggal_selesai' => '2026-01-01'];
        $this->assertFalse(LoyaltyCtrl::lewatPeriode($p, self::HARI_INI));
        $p = ['source' => 'standalone', 'status' => 'inactive', 'locked' => 0, 'tanggal_selesai' => '2026-01-01'];
        $this->assertFalse(LoyaltyCtrl::lewatPeriode($p, self::HARI_INI));
    }

    public function testProgramEventMemakaiHariTerakhirEvent(): void
    {
        $p = ['source' => 'event', 'status' => 'active', 'event_end_date' => '2026-12-03'];
        $this->assertTrue(LoyaltyCtrl::lewatPeriode($p, self::HARI_INI));
        $p['event_end_date'] = '2026-12-06';
        $this->assertFalse(LoyaltyCtrl::lewatPeriode($p, self::HARI_INI));
    }
}

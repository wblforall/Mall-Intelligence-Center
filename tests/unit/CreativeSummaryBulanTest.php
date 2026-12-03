<?php

use App\Controllers\CreativeCtrl;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Summary Bulanan Creative: item event hanya milik bulan mulai event-nya.
 *
 * @internal
 */
final class CreativeSummaryBulanTest extends CIUnitTestCase
{
    public function testItemEventMemakaiBulanMulaiEvent(): void
    {
        $item = ['_source' => 'e', 'event_start' => '2026-11-28', 'tanggal_take' => '2026-12-02'];
        $this->assertSame('2026-11', CreativeCtrl::bulanItemSummary($item));
    }

    public function testItemEventTanpaEventMemakaiTanggalTake(): void
    {
        $item = ['_source' => 'e', 'event_start' => null, 'tanggal_take' => '2026-10-05'];
        $this->assertSame('2026-10', CreativeCtrl::bulanItemSummary($item));
    }

    public function testItemStandaloneMemakaiTanggalLaluTanggalTake(): void
    {
        $this->assertSame('2026-09', CreativeCtrl::bulanItemSummary(['_source' => 's', 'tanggal' => '2026-09-30', 'tanggal_take' => '2026-10-01']));
        $this->assertSame('2026-10', CreativeCtrl::bulanItemSummary(['_source' => 's', 'tanggal' => '', 'tanggal_take' => '2026-10-01']));
        $this->assertSame('', CreativeCtrl::bulanItemSummary(['_source' => 's']));
    }
}

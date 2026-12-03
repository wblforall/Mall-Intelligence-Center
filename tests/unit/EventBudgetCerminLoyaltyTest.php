<?php

use App\Models\EventBudgetModel as M;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Total Budget event tidak lagi menghitung anggaran Loyalty dua kali: hanya baris cermin otomatis yang dikenali & dibuang.
 *
 * @internal
 */
final class EventBudgetCerminLoyaltyTest extends CIUnitTestCase
{
    public function testHanyaBarisCerminOtomatis(): void
    {
        // baris nyata di DB (event #13, #15, #41)
        $this->assertTrue(M::cerminLoyalty(['kategori' => 'Program Loyalty', 'keterangan' => 'Total dari 1 program', 'jumlah' => 11310000]));
        $this->assertTrue(M::cerminLoyalty(['kategori' => 'Program Loyalty', 'keterangan' => 'Total dari 2 program', 'jumlah' => 3850000]));
        // Other Cost yang diketik manual tetap dihitung
        $this->assertFalse(M::cerminLoyalty(['kategori' => 'Program Loyalty', 'keterangan' => 'Hadiah tambahan doorprize']));
        $this->assertFalse(M::cerminLoyalty(['kategori' => 'Program Loyalty', 'keterangan' => null]));
        $this->assertFalse(M::cerminLoyalty(['kategori' => 'Konsumsi', 'keterangan' => 'Total dari 1 program']));
    }

    public function testMigrasiMemakaiPolaYangSama(): void
    {
        $src = file_get_contents(APPPATH . 'Database/Migrations/2026-12-04-000002_HapusBudgetLoyaltyGanda.php');
        $this->assertStringContainsString("kategori = '" . M::KATEGORI_CERMIN_LOYALTY . "'", $src);
        $this->assertStringContainsString("'^Total dari [0-9]+ program$'", $src);
    }
}

<?php

use App\Models\EeiPeriodModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Survei EEI (termasuk tautan publik) hanya menerima jawaban saat periode
 * aktif DAN hari ini di dalam rentang tanggalnya.
 *
 * @internal
 */
final class EeiPeriodeTerbukaTest extends CIUnitTestCase
{
    private array $p = ['is_active' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-15'];

    public function testAktifDanDalamRentang(): void
    {
        $this->assertTrue(EeiPeriodModel::terbuka($this->p, '2026-12-01'));
        $this->assertTrue(EeiPeriodModel::terbuka($this->p, '2026-12-15'));
    }

    public function testNonaktifDitolak(): void
    {
        $this->assertFalse(EeiPeriodModel::terbuka(['is_active' => 0] + $this->p, '2026-12-05'));
        $this->assertFalse(EeiPeriodModel::terbuka(null, '2026-12-05'));
    }

    public function testLewatAtauBelumMulaiDitolak(): void
    {
        $this->assertFalse(EeiPeriodModel::terbuka($this->p, '2026-12-16'));
        $this->assertFalse(EeiPeriodModel::terbuka($this->p, '2026-11-30'));
    }
}

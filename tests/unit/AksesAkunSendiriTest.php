<?php

use App\Libraries\AksesAkunSendiri;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Kelola User: tindakan terhadap akun sendiri.
 *
 * @internal
 */
final class AksesAkunSendiriTest extends CIUnitTestCase
{
    public function testAkunSendiriDikenaliWalauTipeBerbeda(): void
    {
        // Session menyimpan user_id sebagai string dari DB, ID rute int.
        $this->assertTrue(AksesAkunSendiri::akunSendiri(5, '5'));
        $this->assertTrue(AksesAkunSendiri::akunSendiri(5, 5));
        $this->assertFalse(AksesAkunSendiri::akunSendiri(5, '6'));
    }

    public function testTanpaSessionBukanAkunSendiri(): void
    {
        $this->assertFalse(AksesAkunSendiri::akunSendiri(0, null));
        $this->assertFalse(AksesAkunSendiri::akunSendiri(0, ''));
    }

    public function testNonAdminTakBolehMengubahAksesAkunSendiri(): void
    {
        $this->assertFalse(AksesAkunSendiri::bolehUbahAkses(false, 7, '7'));
        $this->assertTrue(AksesAkunSendiri::bolehUbahAkses(false, 8, '7'));
    }

    public function testFullAdminBolehMengubahAksesSiapaPun(): void
    {
        $this->assertTrue(AksesAkunSendiri::bolehUbahAkses(true, 7, '7'));
        $this->assertTrue(AksesAkunSendiri::bolehUbahAkses(true, 8, '7'));
    }
}

<?php

use App\Libraries\KelolaUser;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Izin "Kelola User" berlaku untuk non-admin, tanpa bisa membuat/menaikkan
 * atau menyentuh akun admin.
 *
 * @internal
 */
final class KelolaUserTest extends CIUnitTestCase
{
    public function testHalamanUsersTerbukaUntukAdminAtauPemegangIzin(): void
    {
        $this->assertTrue(KelolaUser::bolehBuka(true, []));
        $this->assertTrue(KelolaUser::bolehBuka(false, ['can_manage_users' => true]));
        $this->assertFalse(KelolaUser::bolehBuka(false, ['can_manage_users' => false]));
        $this->assertFalse(KelolaUser::bolehBuka(false, []));
    }

    public function testNonAdminTakBolehMembuatAtauMenaikkanKeAdmin(): void
    {
        $this->assertFalse(KelolaUser::boleh(false, false, true));
        $this->assertTrue(KelolaUser::boleh(false, false, false));
    }

    public function testNonAdminTakBolehMenyentuhAkunAdmin(): void
    {
        $this->assertFalse(KelolaUser::boleh(false, true, false));
    }

    public function testFullAdminTidakDibatasi(): void
    {
        $this->assertTrue(KelolaUser::boleh(true, true, true));
    }

    public function testRoleAdminDikenaliLewatIsAdminAtauSlug(): void
    {
        $this->assertTrue(KelolaUser::roleAdmin(['is_admin' => 1, 'slug' => 'x']));
        // slug 'admin' dianggap admin oleh AuthFilter (user_role === 'admin').
        $this->assertTrue(KelolaUser::roleAdmin(['is_admin' => 0, 'slug' => 'admin']));
        $this->assertFalse(KelolaUser::roleAdmin(['is_admin' => 0, 'slug' => 'operator']));
        $this->assertTrue(KelolaUser::roleAdmin(null, 'admin'));
        $this->assertFalse(KelolaUser::roleAdmin(null, 'operator'));
    }

    public function testAkunAdminLewatSlugLama(): void
    {
        $this->assertTrue(KelolaUser::akunAdmin(['role' => 'admin', 'role_id' => null]));
        $this->assertFalse(KelolaUser::akunAdmin(null));
        $this->assertFalse(KelolaUser::akunAdmin(['role' => 'operator', 'role_id' => null]));
    }
}

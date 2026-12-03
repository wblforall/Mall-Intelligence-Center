<?php

use App\Controllers\ParkingOccupancy;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Okupansi Intraday: masuk per jam diturunkan dari keluar per jam + perubahan
 * okupansi (chart SPI "Statistik Jam Masuk" hanya memuat kendaraan yang masih parkir).
 *
 * @internal
 */
final class ParkirMasukPerJamTest extends CIUnitTestCase
{
    public function testMasukSamaDenganKeluarDitambahPerubahanOkupansi(): void
    {
        // 10:00 okupansi 100, 11:00 150, direkam 11:30 dengan okupansi 170.
        $m = ParkingOccupancy::turunkanMasukPerJam([10 => 40, 11 => 30], [10 => 100, 11 => 150], 11, 170, null);
        $this->assertSame([10 => 90, 11 => 50], $m);
    }

    public function testJamTanpaRekamanOkupansiTidakDitebak(): void
    {
        $m = ParkingOccupancy::turunkanMasukPerJam([8 => 10, 9 => 20, 10 => 5], [8 => 0, 10 => 50], 10, 60, null);
        $this->assertNull($m[8]);   // okupansi awal jam 9 tidak ada
        $this->assertNull($m[9]);
        $this->assertSame(15, $m[10]);
    }

    public function testKendaraanMenginapDikoreksiDariJamPalingPagi(): void
    {
        // Okupansi reset 00:00 → 0; 100 kendaraan menginap keluar jam 0–1 tanpa mengurangi okupansi.
        $keluar = [0 => 80, 1 => 30, 2 => 50];
        $occ    = [0 => 0, 1 => 5, 2 => 15];
        // Mentah: 85, 40, 50+(25-15)=60 → 185; total pintu masuk 85 → kelebihan 100.
        $m = ParkingOccupancy::turunkanMasukPerJam($keluar, $occ, 2, 25, 85);
        $this->assertSame([0 => 5, 1 => 20, 2 => 60], $m);
        $this->assertSame(85, array_sum($m));
    }

    public function testJamResetDiisiSisaTotalPintuMasuk(): void
    {
        // Reset ±00:30: okupansi 600 → 20 dalam jam 0 (turun melebihi keluar) → jam 0 = sisa.
        $keluar = [0 => 100, 1 => 10, 2 => 10];
        $occ    = [0 => 600, 1 => 20, 2 => 40];
        $m = ParkingOccupancy::turunkanMasukPerJam($keluar, $occ, 2, 50, 70);
        // jam1 = 10+20 = 30, jam2 = 10+10 = 20 → jam0 = 70 − 50 = 20.
        $this->assertSame([0 => 20, 1 => 30, 2 => 20], $m);
    }

    public function testTanpaTotalPintuJamResetTetapNull(): void
    {
        $m = ParkingOccupancy::turunkanMasukPerJam([0 => 100, 1 => 10], [0 => 600, 1 => 20], 1, 30, null);
        $this->assertNull($m[0]);
        $this->assertSame(20, $m[1]);
    }
}

<?php

use App\Libraries\OpsiPilihan;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Edit Karyawan: nilai lama yang tak persis sama dengan pilihan tidak boleh
 * jatuh ke "—" (lalu terhapus saat Simpan).
 *
 * @internal
 */
final class OpsiPilihanTest extends CIUnitTestCase
{
    private array $agama = ['ISLAM', 'Kristen', 'Protestan', 'Katolik'];

    private function terpilih(array $opsi): array
    {
        return array_values(array_filter($opsi, static fn ($o) => $o['selected']));
    }

    public function testBedaHurufTetapTerpilihDanValueTidakBerubah(): void
    {
        $sel = $this->terpilih(OpsiPilihan::opsi($this->agama, 'KRISTEN'));
        $this->assertCount(1, $sel);
        $this->assertSame('Kristen', $sel[0]['label']);
        $this->assertSame('KRISTEN', $sel[0]['value'], 'Value harus nilai tersimpan apa adanya');

        $sel = $this->terpilih(OpsiPilihan::opsi($this->agama, 'Islam'));
        $this->assertSame('Islam', $sel[0]['value']);
        $this->assertSame('ISLAM', $sel[0]['label']);
    }

    public function testNilaiDiLuarDaftarDitambahkanSebagaiOpsiTerpilih(): void
    {
        $opsi = OpsiPilihan::opsi(['PERMANENT', 'KONTRAK'], 'PKWT');
        $this->assertCount(3, $opsi);
        $this->assertSame(['value' => 'PKWT', 'label' => 'PKWT', 'selected' => true], end($opsi));
        $this->assertCount(1, $this->terpilih($opsi));
    }

    public function testKosongTidakMemilihApaPun(): void
    {
        $this->assertCount(0, $this->terpilih(OpsiPilihan::opsi($this->agama, null)));
        $this->assertCount(0, $this->terpilih(OpsiPilihan::opsi($this->agama, '')));
        $this->assertCount(4, OpsiPilihan::opsi($this->agama, ''));
    }

    public function testCocokPersisTetapSeperti(): void
    {
        $opsi = OpsiPilihan::opsi($this->agama, 'Protestan');
        $this->assertCount(4, $opsi);
        $this->assertSame('Protestan', $this->terpilih($opsi)[0]['value']);
    }

    public function testHtmlMengEscapeNilai(): void
    {
        $html = OpsiPilihan::html(['A'], '"><b>x');
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString(' selected', $html);
    }
}

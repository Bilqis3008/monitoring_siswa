<?php

namespace Tests\Unit;

use App\Models\Absensi;
use App\Models\Admin;
use App\Models\Guru;
use App\Models\Pembimbing;
use App\Models\Pimpinan;
use App\Models\Siswa;
use App\Policies\AbsensiPolicy;
use Tests\TestCase;

/**
 * Test siapa yang boleh melihat foto absensi.
 * Semua model dibuat di memori (tidak disimpan), jadi tidak butuh database.
 * Data di bawah adalah data dummy.
 */
class AbsensiPolicyTest extends TestCase
{
    private AbsensiPolicy $policy;

    private Absensi $absensi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new AbsensiPolicy;

        $siswa = (new Siswa)->forceFill(['nisn' => '0011223344', 'id_guru' => 7, 'id_pembimbing' => 3]);

        $this->absensi = (new Absensi)->forceFill(['id_absensi' => 1, 'nisn' => '0011223344', 'foto_masuk' => 'absensi/masuk/x.jpg']);
        $this->absensi->setRelation('siswa', $siswa);
    }

    public function test_siswa_boleh_lihat_foto_sendiri(): void
    {
        $pemilik = (new Siswa)->forceFill(['nisn' => '0011223344']);

        $this->assertTrue($this->policy->lihatFoto($pemilik, $this->absensi));
    }

    public function test_siswa_lain_tidak_boleh(): void
    {
        $lain = (new Siswa)->forceFill(['nisn' => '9999999999']);

        $this->assertFalse($this->policy->lihatFoto($lain, $this->absensi));
    }

    public function test_pembimbing_hanya_siswa_bimbingannya(): void
    {
        $pembimbingnya = (new Pembimbing)->forceFill(['id_pembimbing' => 3]);
        $pembimbingLain = (new Pembimbing)->forceFill(['id_pembimbing' => 4]);

        $this->assertTrue($this->policy->lihatFoto($pembimbingnya, $this->absensi));
        $this->assertFalse($this->policy->lihatFoto($pembimbingLain, $this->absensi));
    }

    public function test_guru_hanya_siswanya(): void
    {
        $gurunya = (new Guru)->forceFill(['id_guru' => 7]);
        $guruLain = (new Guru)->forceFill(['id_guru' => 8]);

        $this->assertTrue($this->policy->lihatFoto($gurunya, $this->absensi));
        $this->assertFalse($this->policy->lihatFoto($guruLain, $this->absensi));
    }

    public function test_admin_boleh_dan_pimpinan_tidak(): void
    {
        $this->assertTrue($this->policy->lihatFoto((new Admin)->forceFill(['id_admin' => 1]), $this->absensi));
        $this->assertFalse($this->policy->lihatFoto((new Pimpinan)->forceFill(['id_pimpinan' => 1]), $this->absensi));
    }

    public function test_siswa_tanpa_pembimbing_tidak_bisa_dilihat_pembimbing_manapun(): void
    {
        $this->absensi->siswa->id_pembimbing = null;

        $this->assertFalse($this->policy->lihatFoto((new Pembimbing)->forceFill(['id_pembimbing' => 3]), $this->absensi));
    }

    public function test_foto_url_lewat_route_bukan_storage_publik(): void
    {
        $url = $this->absensi->fotoUrl('masuk');

        $this->assertStringContainsString('/absensi/1/foto/masuk', $url);
        $this->assertStringNotContainsString('/storage/', $url);
        $this->assertNull($this->absensi->fotoUrl('pulang'));
    }
}

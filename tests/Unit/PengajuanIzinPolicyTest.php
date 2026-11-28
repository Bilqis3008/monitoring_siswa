<?php

namespace Tests\Unit;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\PengajuanIzin;
use App\Models\Pembimbing;
use App\Models\Pimpinan;
use App\Models\Siswa;
use App\Policies\PengajuanIzinPolicy;
use Tests\TestCase;

/**
 * Test akses lampiran izin dan siapa yang boleh memproses.
 * Model dibuat di memori (tanpa database), data dummy.
 */
class PengajuanIzinPolicyTest extends TestCase
{
    private PengajuanIzinPolicy $policy;

    private PengajuanIzin $izin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new PengajuanIzinPolicy;

        $siswa = (new Siswa)->forceFill(['nisn' => '0011223344', 'id_guru' => 7, 'id_pembimbing' => 3]);

        $this->izin = (new PengajuanIzin)->forceFill([
            'id_pengajuan_izin' => 5,
            'nisn' => '0011223344',
            'lampiran' => 'izin/surat.pdf',
            'status' => 'pending',
        ]);
        $this->izin->setRelation('siswa', $siswa);
    }

    public function test_lampiran_hanya_untuk_yang_berhak(): void
    {
        $this->assertTrue($this->policy->lihatLampiran((new Siswa)->forceFill(['nisn' => '0011223344']), $this->izin));
        $this->assertFalse($this->policy->lihatLampiran((new Siswa)->forceFill(['nisn' => '5555555555']), $this->izin));
        $this->assertTrue($this->policy->lihatLampiran((new Pembimbing)->forceFill(['id_pembimbing' => 3]), $this->izin));
        $this->assertFalse($this->policy->lihatLampiran((new Pembimbing)->forceFill(['id_pembimbing' => 9]), $this->izin));
        $this->assertTrue($this->policy->lihatLampiran((new Guru)->forceFill(['id_guru' => 7]), $this->izin));
        $this->assertTrue($this->policy->lihatLampiran((new Admin)->forceFill(['id_admin' => 1]), $this->izin));
        $this->assertFalse($this->policy->lihatLampiran((new Pimpinan)->forceFill(['id_pimpinan' => 1]), $this->izin));
    }

    public function test_hanya_admin_yang_boleh_memproses(): void
    {
        $this->assertTrue($this->policy->proses((new Admin)->forceFill(['id_admin' => 1]), $this->izin));
        $this->assertFalse($this->policy->proses((new Siswa)->forceFill(['nisn' => '0011223344']), $this->izin));
        $this->assertFalse($this->policy->proses((new Pembimbing)->forceFill(['id_pembimbing' => 3]), $this->izin));
    }

    public function test_izin_yang_sudah_diproses_tidak_bisa_diproses_lagi(): void
    {
        $this->izin->status = 'disetujui';

        $this->assertFalse($this->policy->proses((new Admin)->forceFill(['id_admin' => 1]), $this->izin));
    }
}

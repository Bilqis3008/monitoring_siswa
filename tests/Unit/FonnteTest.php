<?php

namespace Tests\Unit;

use App\Services\WhatsApp\Fonnte;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Test mode pengiriman WA. Semua request HTTP dipalsukan (Http::fake),
 * jadi tidak ada pesan yang benar-benar terkirim. Nomor & token dummy.
 */
class FonnteTest extends TestCase
{
    private const TUJUAN = '081200000001';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests(); // request yang tidak dipalsukan akan error
        config([
            'services.wa.url' => 'https://api.fonnte.com/send',
            'services.wa.key' => 'token-dummy',
            'whatsapp.test_number' => '081299999999',
        ]);
    }

    public function test_mode_log_tidak_memanggil_fonnte(): void
    {
        config(['whatsapp.mode' => 'log']);
        Http::fake();

        $hasil = (new Fonnte)->kirim(self::TUJUAN, 'Halo');

        $this->assertSame('dilewati', $hasil['status']);
        Http::assertNothingSent();
    }

    public function test_mode_test_mengalihkan_ke_nomor_developer(): void
    {
        config(['whatsapp.mode' => 'test']);
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true, 'detail' => 'success! message in queue'])]);

        $hasil = (new Fonnte)->kirim(self::TUJUAN, 'Halo', 'ortu');

        $this->assertSame('terkirim', $hasil['status']);
        Http::assertSent(fn (Request $r) => $r['target'] === '6281299999999'
            && $r['countryCode'] === '62'
            && str_contains($r['message'], '[UJI SiMagang')
            && $r->hasHeader('Authorization', 'token-dummy'));
    }

    public function test_mode_test_tanpa_nomor_uji_gagal_dan_tidak_mengirim(): void
    {
        config(['whatsapp.mode' => 'test', 'whatsapp.test_number' => null]);
        Http::fake();

        $this->assertSame('gagal', (new Fonnte)->kirim(self::TUJUAN, 'Halo')['status']);
        Http::assertNothingSent();
    }

    public function test_mode_live_mengirim_ke_nomor_tujuan(): void
    {
        config(['whatsapp.mode' => 'live']);
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true, 'detail' => 'success! message in queue'])]);

        (new Fonnte)->kirim(self::TUJUAN, 'Halo');

        Http::assertSent(fn (Request $r) => $r['target'] === '6281200000001' && $r['message'] === 'Halo');
    }

    public function test_penolakan_fonnte_dicatat_gagal_dan_tidak_diulang(): void
    {
        config(['whatsapp.mode' => 'live']);
        // Contoh dokumentasi memakai "Status" (S besar)
        Http::fake(['api.fonnte.com/*' => Http::response(['Status' => false, 'reason' => 'token invalid'])]);

        $hasil = (new Fonnte)->kirim(self::TUJUAN, 'Halo');

        $this->assertSame('gagal', $hasil['status']);
        $this->assertStringContainsString('token invalid', $hasil['keterangan']);
        $this->assertFalse($hasil['sementara']);
    }

    public function test_error_server_dianggap_sementara(): void
    {
        config(['whatsapp.mode' => 'live']);
        Http::fake(['api.fonnte.com/*' => Http::response('Bad Gateway', 502)]);

        $hasil = (new Fonnte)->kirim(self::TUJUAN, 'Halo');

        $this->assertSame('gagal', $hasil['status']);
        $this->assertTrue($hasil['sementara']);
    }

    public function test_token_kosong_tidak_mengirim(): void
    {
        config(['whatsapp.mode' => 'live', 'services.wa.key' => null]);
        Http::fake();

        $this->assertSame('gagal', (new Fonnte)->kirim(self::TUJUAN, 'Halo')['status']);
        Http::assertNothingSent();
    }

    public function test_nomor_tujuan_kosong_dilewati(): void
    {
        config(['whatsapp.mode' => 'live']);
        Http::fake();

        $this->assertSame('dilewati', (new Fonnte)->kirim(null, 'Halo')['status']);
        Http::assertNothingSent();
    }
}

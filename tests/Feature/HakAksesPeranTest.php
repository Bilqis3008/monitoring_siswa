<?php

namespace Tests\Feature;

use App\Http\Middleware\PastikanPeran;
use App\Models\Admin;
use App\Models\Pembimbing;
use App\Models\Pimpinan;
use App\Models\Siswa;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Hak akses per peran. Sengaja tanpa database: penolakan terjadi sebelum controller.
 */
class HakAksesPeranTest extends TestCase
{
    private const PERAN = [
        'siswa' => Siswa::class,
        'pembimbing' => Pembimbing::class,
        'admin' => Admin::class,
        'pimpinan' => Pimpinan::class,
    ];

    public static function permintaanTerlarang(): array
    {
        return [
            'siswa memberi predikat' => ['siswa', 'post', '/pembimbing/siswa/123/nilai-sertifikat'],
            'siswa memvalidasi absensi' => ['siswa', 'post', '/pembimbing/absensi/1/validasi'],
            'siswa menilai evaluasi' => ['siswa', 'post', '/pembimbing/evaluasi'],
            'siswa membuka logbook teman' => ['siswa', 'get', '/pembimbing/siswa/123/logbook'],
            'siswa mengubah teks sertifikat' => ['siswa', 'put', '/admin/konfigurasi-laporan'],
            'siswa menambah lokasi absen' => ['siswa', 'post', '/admin/lokasi'],
            'siswa menambah sekolah' => ['siswa', 'post', '/admin/sekolah'],
            'siswa membuka master data' => ['siswa', 'get', '/admin/master-data'],
            'pembimbing membuka master data' => ['pembimbing', 'get', '/admin/master-data'],
            'pembimbing membuka halaman siswa' => ['pembimbing', 'get', '/siswa/profil'],
            'admin membuka halaman siswa' => ['admin', 'get', '/siswa/absensi'],
            'admin membuka halaman pembimbing' => ['admin', 'get', '/pembimbing/siswa'],
            'siswa membuka akun pimpinan' => ['siswa', 'get', '/pimpinan/admin'],
        ];
    }

    #[DataProvider('permintaanTerlarang')]
    public function test_peran_yang_salah_ditolak(string $peran, string $metode, string $alamat): void
    {
        $this->actingAs($this->pengguna($peran))->{$metode}($alamat)->assertForbidden();
    }

    public function test_tamu_tetap_diarahkan_ke_login(): void
    {
        $this->get('/admin/master-data')->assertRedirect(route('login'));
    }

    public function test_setiap_route_berawalan_peran_hanya_meloloskan_peran_itu(): void
    {
        $diperiksa = 0;

        foreach (Route::getRoutes() as $route) {
            $awalan = explode('/', $route->uri())[0];
            if (! isset(self::PERAN[$awalan])) {
                continue;
            }

            foreach (array_keys(self::PERAN) as $peran) {
                $laporanPimpinan = $peran === 'pimpinan' && in_array($route->getName(), [
                    'admin.rekap.jurnal', 'admin.rekap.absensi', 'admin.rekap.kelompok',
                    'admin.rekap.nilaiPembimbing', 'admin.rekap.laporanAkhir', 'admin.rekap.sertifikat',
                ], true);

                $this->assertSame(
                    $peran === $awalan || $laporanPimpinan,
                    $this->lolos($peran, $route),
                    "$peran pada {$route->methods()[0]} {$route->uri()}"
                );
                $diperiksa++;
            }
        }

        $this->assertGreaterThan(400, $diperiksa);
    }

    public function test_route_bersama_tidak_dibatasi(): void
    {
        foreach (['absensi.foto', 'izin.lampiran', 'modul.banner', 'logout'] as $nama) {
            $route = Route::getRoutes()->getByName($nama);

            foreach (array_keys(self::PERAN) as $peran) {
                $this->assertTrue($this->lolos($peran, $route), "$peran pada $nama");
            }
        }
    }

    private function pengguna(string $peran): Authenticatable
    {
        $kelas = self::PERAN[$peran];

        return new $kelas;
    }

    private function lolos(string $peran, \Illuminate\Routing\Route $route): bool
    {
        $alamat = preg_replace('/\{[^}]+\}/', '1', $route->uri());
        $request = Request::create('/'.$alamat, $route->methods()[0]);
        $request->setRouteResolver(fn () => $route);
        $request->setUserResolver(fn () => $this->pengguna($peran));

        try {
            (new PastikanPeran)->handle($request, fn () => response('ok'));
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());

            return false;
        }

        return true;
    }
}

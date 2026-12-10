<?php

namespace App\Providers;

use App\Auth\MultiRoleUserProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Di server, isi public/ terpisah dari folder aplikasi (lihat deploy/PANDUAN.md)
        if ($publik = config('app.public_path')) {
            $this->app->usePublicPath($publik);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('multi_role', function ($app) {
            return new MultiRoleUserProvider($app['hash']);
        });

        // HTTPS di server berhenti di depan PHP, sehingga permintaan terlihat sebagai HTTP.
        // Tanpa ini alamat CSS, halaman berikutnya, dan pengalihan dibuat dengan http://.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
            $this->app['request']->server->set('HTTPS', 'on');
        }

        // PDF hanya boleh membaca berkas dari folder aplikasi dan folder publik
        if (config('app.public_path')) {
            config([
                'dompdf.public_path' => public_path(),
                'dompdf.options.chroot' => [base_path(), public_path()],
            ]);
        }
    }
}

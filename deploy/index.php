<?php

// Pintu masuk di server: public_html/simagangv2/index.php
// Folder aplikasinya sengaja di LUAR public_html supaya .env dan kode tidak bisa dibuka lewat web.

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$aplikasi = __DIR__.'/../../simagangv2_app';

if (file_exists($maintenance = $aplikasi.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $aplikasi.'/vendor/autoload.php';

(require_once $aplikasi.'/bootstrap/app.php')->handleRequest(Request::capture());
